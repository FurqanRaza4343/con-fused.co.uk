# abdullah fayyaz
"""Zip theme/confused into dist/confused-theme.zip, ready for Appearance > Themes > Add New > Upload.
Usage: python scripts/package_theme.py   (rebuilds minified assets first if esbuild is available)"""
import pathlib, shutil, subprocess, sys, zipfile

ROOT = pathlib.Path(__file__).resolve().parent.parent
THEME = ROOT / "theme" / "confused"
OUT = ROOT / "dist" / "confused-theme.zip"
PAIRS = [("assets/css/main.css", "assets/css/main.min.css"), ("assets/js/main.js", "assets/js/main.min.js")]

def build_assets():
    sh = ROOT / "scripts" / "build_assets.sh"
    # On Windows the first "bash" on PATH can be the WSL launcher, so try Git Bash too.
    candidates = [shutil.which("bash"), r"C:\Program Files\Git\bin\bash.exe", r"C:\Program Files\Git\usr\bin\bash.exe"]
    for b in [c for c in candidates if c and pathlib.Path(c).exists()]:
        try:
            subprocess.run([b, str(sh)], check=True, capture_output=True, cwd=ROOT)
            return True
        except Exception as e:
            last = e
    print("minify skipped:", locals().get("last", "no bash found"))
    return False

def stale():
    """Readable source newer than its minified copy: the theme then serves the source, which is safe but slower."""
    return [m for s, m in PAIRS if (THEME / s).stat().st_mtime > (THEME / m).stat().st_mtime + 1]

def main():
    build_assets()
    old = stale()
    if old:
        print("WARNING: minified file older than its source:", ", ".join(old), "(the theme will use the source file)")
    OUT.parent.mkdir(exist_ok=True)
    n = 0
    with zipfile.ZipFile(OUT, "w", zipfile.ZIP_DEFLATED) as z:
        for p in sorted(THEME.rglob("*")):
            if p.is_file() and "__pycache__" not in p.parts and p.suffix != ".pyc":
                z.write(p, pathlib.PurePosixPath("confused", *p.relative_to(THEME).parts))
                n += 1
    print(f"{n} files, {OUT.stat().st_size / 1e6:.1f} MB -> {OUT}")

if __name__ == "__main__":
    sys.exit(main())
