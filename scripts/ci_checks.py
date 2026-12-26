# abdullah fayyaz
"""Fast static checks for the Con-Fused theme. Standard library only, so it runs on any machine and in CI.

    python scripts/ci_checks.py          # exit code 1 when something is wrong

What it protects against (each one has bitten this project or is a project rule):
  * data files that are not valid JSON, or media that points to a file that does not exist;
  * {{media:KEY}} tokens in the starter content that no media key answers to;
  * style.css and functions.php disagreeing about the theme version;
  * the "abdullah fayyaz" author comment / meta tag rule from CLAUDE.md;
  * top-level templates overwriting a WordPress global. Templates run in the global scope, so
    `$blog_id = ...` silently changed the current blog on multisite and broke every image URL on /blog/;
  * secrets or passwords committed by accident;
  * the theme folder shipping junk (backup files) or huge files an FTP host will refuse.
"""
import json
import pathlib
import re
import sys

ROOT = pathlib.Path(__file__).resolve().parent.parent
THEME = ROOT / "theme" / "confused"
errors = []
notes = []


def err(msg):
    errors.append(msg)


def rel(p):
    return p.relative_to(ROOT).as_posix()


def load_json(path):
    try:
        return json.loads(path.read_text(encoding="utf-8"))
    except Exception as e:  # noqa: BLE001
        err(f"{rel(path)}: not valid JSON ({e})")
        return None


# 1. data files --------------------------------------------------------------------------------------
content = load_json(THEME / "data" / "content.json")
media = load_json(THEME / "data" / "media.json")
redirects = load_json(THEME / "data" / "redirects.json")

if isinstance(media, dict):
    for key, m in media.items():
        f = THEME / "data" / "media" / m.get("file", "")
        if not m.get("file") or not f.is_file():
            err(f"media.json: '{key}' points to a missing file ({m.get('file')})")
        elif f.stat().st_size > 9_500_000:
            err(f"media '{key}' is {f.stat().st_size / 1e6:.1f} MB; free FTP hosts refuse files over 10 MB")
        if f.suffix == ".webp" and not (m.get("alt") or "").strip():
            err(f"media.json: '{key}' has no alt text")
    files = [m.get("file") for m in media.values()]
    if len(files) != len(set(f.lower() for f in files)):
        err("media.json: two keys use the same file name")
    on_disk = {p.name for p in (THEME / "data" / "media").glob("*") if p.is_file()}
    unused = on_disk - set(files)
    if unused:
        notes.append(f"{len(unused)} file(s) in data/media/ are not listed in media.json: {sorted(unused)[:4]}")

if isinstance(content, dict) and isinstance(media, dict):
    blob = json.dumps(content)
    missing = sorted({k for k in re.findall(r"\{\{media(?:id)?:([a-z0-9-]+)\}\}", blob) if k not in media})
    if missing:
        err(f"content.json uses media keys that do not exist: {missing[:8]}")
    for key in ("pages", "posts", "locations", "case_studies"):
        slugs = [p.get("path", p.get("slug")) for p in content.get(key, [])]
        dup = {s for s in slugs if slugs.count(s) > 1}
        if dup:
            err(f"content.json {key}: duplicate slug/path {sorted(dup)[:5]}")
    # Rules from CLAUDE.md: no claim that PAT testing is mandatory.
    for m in re.finditer(r"PAT[^.]{0,80}(?:is|are)\s+(?:a\s+)?(?:legally\s+)?(?:mandatory|required by law|a legal requirement)", blob, re.I):
        err("content.json says PAT testing is mandatory: " + m.group(0)[:100])

if isinstance(redirects, list):
    for r in redirects:
        if not (isinstance(r, dict) and str(r.get("from", "")).startswith("/") and r.get("to")):
            err(f"redirects.json: bad entry {r}")

# 2. theme version -----------------------------------------------------------------------------------
fn = (THEME / "functions.php").read_text(encoding="utf-8", errors="replace")
css = (THEME / "style.css").read_text(encoding="utf-8", errors="replace")
v_fn = re.search(r"define\('CF_VERSION',\s*'([^']+)'", fn)
v_css = re.search(r"^Version:\s*(\S+)", css, re.M)
if not v_fn or not v_css:
    err("could not read the theme version from functions.php / style.css")
elif v_fn.group(1) != v_css.group(1):
    err(f"theme version differs: functions.php {v_fn.group(1)} vs style.css {v_css.group(1)}")
else:
    notes.append(f"theme version {v_fn.group(1)}")

# 3. author rule ---------------------------------------------------------------------------------------
SOURCE_EXT = {".php", ".css", ".js"}
for p in sorted(THEME.rglob("*")):
    if not p.is_file() or p.suffix not in SOURCE_EXT or ".min." in p.name or "data" in p.relative_to(THEME).parts:
        continue
    head = p.read_text(encoding="utf-8", errors="replace")
    if "abdullah fayyaz" not in head:
        err(f"{rel(p)}: missing the 'abdullah fayyaz' comment")
header = (THEME / "header.php").read_text(encoding="utf-8", errors="replace")
setup = (THEME / "inc" / "setup.php").read_text(encoding="utf-8", errors="replace")
if 'name="author" content="abdullah fayyaz"' not in header + setup:
    err('no <meta name="author" content="abdullah fayyaz"> found in header.php or inc/setup.php')

# 4. global-scope collisions in templates ------------------------------------------------------------
# Templates (not inc/, not template-parts/, which run inside functions) share the global scope with WordPress.
# Only globals that core reads while rendering, or that decide which site/post is current. Legacy query-var globals such
# as $p, $s or $cat are not listed: core never reads them back after the query has run.
WP_GLOBALS = {
    "blog_id", "site_id", "current_blog", "current_site", "current_user", "user_ID", "userdata", "post", "posts", "page",
    "pages", "paged", "wp_query", "wp_the_query", "wp_rewrite", "wp", "wpdb", "authordata", "more", "numpages", "multipage",
    "pagenow", "wp_version", "wp_locale", "wp_scripts", "wp_styles", "wp_admin_bar", "wp_meta_boxes", "menu", "submenu",
    "content_width", "comment", "comments", "withcomments", "hook_suffix", "current_screen", "typenow", "wp_post_types",
    "wp_taxonomies", "allowedposttags", "shortcode_tags", "wp_filter", "wp_actions", "wp_current_filter", "template",
}
top_level = [p for p in THEME.glob("*.php") if p.name != "functions.php"] + list((THEME / "templates").glob("*.php"))
assign = re.compile(r"(?<![\w$>:])\$([A-Za-z_]\w*)\s*(?:=(?!=)|\.=|\+=|-=|\?\?=)")
foreach = re.compile(r"\bas\s+(?:\$\w+\s*=>\s*)?&?\$([A-Za-z_]\w*)")
for p in sorted(top_level):
    inside_fn = 0
    for n, line in enumerate(p.read_text(encoding="utf-8", errors="replace").splitlines(), 1):
        code = re.sub(r"(//|#).*$", "", line)
        if re.search(r"\bfunction\b[^;]*\{", code) or re.search(r"\bfn\s*\(", code):
            inside_fn += 1
        names = assign.findall(code) + foreach.findall(code)
        for name in names:
            if name in WP_GLOBALS and not inside_fn:
                err(f"{rel(p)}:{n}: assigns to ${name}, a WordPress global (rename it, for example ${'cf_' + name})")
        if inside_fn and code.count("}") > code.count("{"):
            inside_fn = max(0, inside_fn - 1)
# `$id = get_the_ID();` stays allowed: WordPress sets the same value in its own $id.

# 5. secrets and junk --------------------------------------------------------------------------------------
SECRET = [
    (r"ghp_[A-Za-z0-9]{30,}", "GitHub token"), (r"github_pat_[A-Za-z0-9_]{30,}", "GitHub token"),
    (r"AKIA[0-9A-Z]{16}", "AWS key"), (r"-----BEGIN (?:RSA |OPENSSH |EC |)PRIVATE KEY-----", "private key"),
    (r"(?i)\b(?:ftp|db|wp)[_-]?pass(?:word)?\s*[:=]\s*['\"]?[^\s'\"$<{%(]{6,}", "password assignment"),
]
SKIP_DIRS = {".git", "node_modules", "dist", "content", "__pycache__"}
for p in ROOT.rglob("*"):
    if not p.is_file() or SKIP_DIRS & set(p.relative_to(ROOT).parts) or p.suffix in {".webp", ".png", ".jpg", ".zip", ".woff2", ".mp4", ".svg"}:
        continue
    if p.stat().st_size > 2_000_000 or p.name in {"ci_checks.py", "docs/client-brief.txt"}:
        continue
    try:
        text = p.read_text(encoding="utf-8", errors="ignore")
    except OSError:
        continue
    for pat, what in SECRET:
        if re.search(pat, text):
            err(f"{rel(p)}: looks like it contains a {what}")
for p in THEME.rglob("*"):
    if p.is_file() and (p.suffix in {".bak", ".orig", ".swp", ".log"} or p.name.startswith(".")):
        err(f"{rel(p)}: junk file inside the theme folder (it would be uploaded)")

# 6. built assets exist ---------------------------------------------------------------------------------
for f in ("assets/css/main.min.css", "assets/js/main.min.js"):
    if not (THEME / f).is_file():
        notes.append(f"{f} missing (CI builds it with scripts/build_assets.sh)")

for n in notes:
    print("note:", n)
if errors:
    print(f"\n{len(errors)} problem(s):")
    for e in errors:
        print(" -", e)
    sys.exit(1)
print("static checks passed")
