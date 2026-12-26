# abdullah fayyaz
# Note: GitHub Actions passes an unset variable as an empty string, so every environment default below uses `or`.
"""Incremental FTP deploy of the theme folder. Standard library only: runs the same on Windows and in GitHub Actions.

    set FTP_PASS=...            (the password is read from the environment, never from the command line or a file)
    python scripts/ftp_sync.py --host ftpupload.net --user if0_XXXX --remote-dir /htdocs/wp-content/themes/confused

How it works
  * It hashes every file in --src and compares with a manifest (.cf-deploy-manifest.json) stored in the remote folder by
    the previous deploy. Only new or changed files are uploaded, so a one-file fix is a few seconds, not 9 MB.
  * Each file is uploaded under a temporary name, its size is checked, then it is renamed into place, so a visitor never
    gets a half-written PHP file. PHP files go last, and functions.php / style.css after everything else.
  * The manifest is written only after every file succeeded. If a run is interrupted, the next run simply redoes the diff.
  * Connection drops are retried with back-off and a fresh login.
  * --delete removes remote files that an earlier deploy put there and that no longer exist locally. It never touches a
    file it did not upload itself (so wp-content/uploads or plugins are safe, they are outside the theme folder anyway).
  * --purge PATH deletes a remote file or folder (relative to --remote-dir), for example the starter-content files that are
    no longer needed once the import has run. A missing path is not an error.
  * --full ignores the manifest and uploads everything (use it if somebody deleted files on the server by hand).
  * --tls auto tries encrypted FTP first and only falls back to plain FTP with a warning (free hosts often have no FTPS).
Exit code 0 = deployed (or nothing to do), 1 = failed.
"""
import argparse
import fnmatch
import hashlib
import io
import json
import os
import pathlib
import ssl
import sys
import time
import ftplib

MANIFEST = ".cf-deploy-manifest.json"
PART = ".cfpart"
DEFAULT_EXCLUDES = ["__pycache__/*", "*.pyc", "*.bak", "*.orig", "*.swp", "*.log", ".git*", ".DS_Store", "Thumbs.db", MANIFEST]
LAST = ("style.css", "functions.php")


def log(*a):
    print(*a, flush=True)


def sha256(path):
    h = hashlib.sha256()
    with open(path, "rb") as f:
        for chunk in iter(lambda: f.read(1 << 20), b""):
            h.update(chunk)
    return h.hexdigest()


def build_manifest(src, excludes):
    out = {}
    for p in sorted(src.rglob("*")):
        if not p.is_file():
            continue
        rel = p.relative_to(src).as_posix()
        if any(fnmatch.fnmatch(rel, pat) or fnmatch.fnmatch(p.name, pat) for pat in excludes):
            continue
        out[rel] = {"size": p.stat().st_size, "sha256": sha256(p)}
    return out


def upload_order(paths):
    def key(rel):
        name = rel.rsplit("/", 1)[-1]
        if rel in LAST:
            return (3, LAST.index(rel), rel)
        return (2 if rel.endswith(".php") else 1, 0, rel)
    return sorted(paths, key=key)


class Remote:
    def __init__(self, host, port, user, password, tls, timeout, retries):
        self.host, self.port, self.user, self.password = host, port, user, password
        self.tls, self.timeout, self.retries = tls, timeout, retries
        self.ftp = None
        self.encrypted = False
        self.made = set()
        self.connect()

    def connect(self):
        self.close()
        if self.tls in ("auto", "on"):
            try:
                ftp = ftplib.FTP_TLS(timeout=self.timeout)
                ftp.connect(self.host, self.port)
                ftp.login(self.user, self.password)
                ftp.prot_p()
                self.ftp, self.encrypted = ftp, True
            except ftplib.all_errors + (ssl.SSLError,) as e:
                if self.tls == "on":
                    raise
                log(f"  note: encrypted FTP not available ({type(e).__name__}); using plain FTP. The password travels unencrypted.")
        if self.ftp is None:
            ftp = ftplib.FTP(timeout=self.timeout)
            ftp.connect(self.host, self.port)
            ftp.login(self.user, self.password)
            self.ftp = ftp
        self.ftp.set_pasv(True)

    def close(self):
        if self.ftp is not None:
            try:
                self.ftp.quit()
            except Exception:  # noqa: BLE001
                try:
                    self.ftp.close()
                except Exception:  # noqa: BLE001
                    pass
        self.ftp = None

    def run(self, fn, *a):
        """Run fn(ftp, *a). Permanent errors (5xx) go to the caller; dropped connections and 4xx are retried."""
        for attempt in range(self.retries + 1):
            try:
                return fn(self.ftp, *a)
            except ftplib.error_perm:
                raise
            except ftplib.all_errors + (EOFError,) as e:
                if attempt == self.retries:
                    raise
                wait = min(30, 2 ** attempt)
                log(f"  retry {attempt + 1}/{self.retries} after {type(e).__name__}: {e} (waiting {wait}s)")
                time.sleep(wait)
                try:
                    self.connect()
                except Exception as ce:  # noqa: BLE001
                    log(f"  reconnect failed: {ce}")

    # --- helpers -------------------------------------------------------------------------------------
    def mkdirs(self, path):
        parts = [p for p in path.split("/") if p]
        cur = ""
        for p in parts:
            cur += "/" + p
            if cur in self.made:
                continue
            try:
                self.run(lambda f, d: f.mkd(d), cur)
            except ftplib.error_perm:
                pass  # already exists (550)
            self.made.add(cur)

    def read(self, path):
        buf = io.BytesIO()
        try:
            self.run(lambda f, p: f.retrbinary("RETR " + p, buf.write), path)
        except ftplib.error_perm:
            return None
        return buf.getvalue()

    def put(self, local_path, remote_path, size):
        def _put(f, lp, rp, sz):
            part = rp + PART
            with open(lp, "rb") as fh:
                f.storbinary("STOR " + part, fh, blocksize=65536)
            try:
                got = f.size(part)
            except ftplib.error_perm:
                got = None
            if got is not None and got != sz:
                raise ftplib.error_temp(f"size mismatch for {rp}: sent {sz} bytes, server has {got}")
            try:
                f.rename(part, rp)
            except ftplib.error_perm:
                try:
                    f.delete(rp)
                except ftplib.error_perm:
                    pass
                f.rename(part, rp)
        self.run(_put, local_path, remote_path, size)

    def put_bytes(self, data, remote_path):
        def _put(f, d, rp):
            part = rp + PART
            f.storbinary("STOR " + part, io.BytesIO(d), blocksize=65536)
            try:
                f.rename(part, rp)
            except ftplib.error_perm:
                try:
                    f.delete(rp)
                except ftplib.error_perm:
                    pass
                f.rename(part, rp)
        self.run(_put, data, remote_path)

    def delete(self, remote_path):
        try:
            self.run(lambda f, p: f.delete(p), remote_path)
            return True
        except ftplib.error_perm:
            return False

    def is_dir(self, path):
        def _cwd(f, p):
            here = f.pwd()
            try:
                f.cwd(p)
                return True
            except ftplib.error_perm:
                return False
            finally:
                try:
                    f.cwd(here)
                except ftplib.all_errors:
                    pass
        return self.run(_cwd, path)

    def rm_tree(self, path):
        """Delete a remote file or folder. Returns the number of files removed."""
        if not self.is_dir(path):
            return 1 if self.delete(path) else 0
        removed = 0
        try:
            names = self.run(lambda f, p: f.nlst(p), path)
        except ftplib.error_perm:
            names = []
        for n in names:
            base = n.rstrip("/").rsplit("/", 1)[-1]
            if base in ("", ".", ".."):
                continue
            removed += self.rm_tree(path.rstrip("/") + "/" + base)
        try:
            self.run(lambda f, p: f.rmd(p), path)
        except ftplib.error_perm:
            pass
        return removed


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    root = pathlib.Path(__file__).resolve().parent.parent
    ap.add_argument("--host", default=os.environ.get("FTP_HOST") or None)
    ap.add_argument("--user", default=os.environ.get("FTP_USER") or None)
    ap.add_argument("--port", type=int, default=int(os.environ.get("FTP_PORT") or "21"))
    ap.add_argument("--src", default=str(root / "theme" / "confused"))
    ap.add_argument("--remote-dir", default=os.environ.get("FTP_DIR") or "/htdocs/wp-content/themes/confused")
    ap.add_argument("--tls", choices=["auto", "on", "off"], default=os.environ.get("FTP_TLS") or "auto")
    ap.add_argument("--exclude", action="append", default=[], help="glob relative to --src, repeatable")
    ap.add_argument("--purge", action="append", default=[], help="remote path (relative to --remote-dir) to delete, repeatable")
    ap.add_argument("--delete", action="store_true", help="remove remote files that an earlier deploy uploaded and that are gone locally")
    ap.add_argument("--full", action="store_true", help="ignore the remote manifest and upload everything")
    ap.add_argument("--dry-run", action="store_true")
    ap.add_argument("--timeout", type=int, default=45)
    ap.add_argument("--retries", type=int, default=4)
    args = ap.parse_args()

    password = os.environ.get("FTP_PASS", "")
    if not (args.host and args.user and password):
        log("Need --host, --user (or FTP_HOST / FTP_USER) and the FTP_PASS environment variable.")
        return 1
    src = pathlib.Path(args.src)
    if not (src / "style.css").is_file():
        log(f"{src} does not look like the theme folder (no style.css).")
        return 1
    rdir = "/" + args.remote_dir.strip("/")
    if (args.delete or args.purge) and "/wp-content/themes/" not in rdir + "/":
        log(f"Refusing --delete/--purge: {rdir} is not inside wp-content/themes/.")
        return 1
    for pg in args.purge:
        if pg.strip("/") in ("", ".", "..") or ".." in pg.split("/"):
            log(f"Refusing unsafe --purge path: {pg!r}")
            return 1

    excludes = DEFAULT_EXCLUDES + args.exclude
    local = build_manifest(src, excludes)
    log(f"local: {len(local)} files, {sum(v['size'] for v in local.values()) / 1e6:.1f} MB")

    try:
        remote = Remote(args.host, args.port, args.user, password, args.tls, args.timeout, args.retries)
    except Exception as e:  # noqa: BLE001
        log(f"DEPLOY FAILED: could not connect/login to {args.host}:{args.port} ({type(e).__name__}: {e})")
        return 1
    log(f"connected to {args.host} ({'encrypted' if remote.encrypted else 'plain FTP'}), folder {rdir}")
    try:
        old = None
        if not args.full:
            raw = remote.read(rdir + "/" + MANIFEST)
            if raw:
                try:
                    old = json.loads(raw.decode("utf-8")).get("files")
                except ValueError:
                    old = None
        if old is None:
            log("no usable manifest on the server: uploading everything" if not args.full else "--full: uploading everything")
            old = {}
        changed = [p for p, v in local.items() if old.get(p, {}).get("sha256") != v["sha256"]]
        gone = [p for p in old if p not in local] if args.delete else []
        log(f"to upload: {len(changed)}   unchanged: {len(local) - len(changed)}   to delete: {len(gone)}   to purge: {len(args.purge)}")
        if args.dry_run:
            for p in upload_order(changed)[:60]:
                log("  would upload", p)
            for p in gone:
                log("  would delete", p)
            for p in args.purge:
                log("  would purge", p)
            return 0

        remote.mkdirs(rdir)
        t0 = time.time()
        sent = 0
        for i, rel in enumerate(upload_order(changed), 1):
            rp = rdir + "/" + rel
            remote.mkdirs(rp.rsplit("/", 1)[0])
            remote.put(str(src / rel), rp, local[rel]["size"])
            sent += local[rel]["size"]
            if len(changed) <= 40 or i % 20 == 0 or i == len(changed):
                log(f"  [{i}/{len(changed)}] {rel}")
        for rel in gone:
            ok = remote.delete(rdir + "/" + rel)
            log(f"  deleted {rel}" if ok else f"  (already gone) {rel}")
        for pg in args.purge:
            n = remote.rm_tree(rdir + "/" + pg.strip("/"))
            log(f"  purged {pg}: {n} file(s) removed" if n else f"  purge {pg}: nothing there")
        manifest = {"deployed": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()), "files": local}
        remote.put_bytes(json.dumps(manifest, indent=0, sort_keys=True).encode("utf-8"), rdir + "/" + MANIFEST)
        log(f"done: {len(changed)} uploaded ({sent / 1e6:.1f} MB) in {time.time() - t0:.0f}s")
        return 0
    except Exception as e:  # noqa: BLE001
        log(f"DEPLOY FAILED: {type(e).__name__}: {e}")
        log("Nothing is lost: run it again, it resumes by re-checking what is already on the server.")
        return 1
    finally:
        remote.close()


if __name__ == "__main__":
    sys.exit(main())
