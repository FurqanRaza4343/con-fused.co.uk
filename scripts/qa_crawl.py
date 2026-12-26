# abdullah fayyaz
"""Crawl a running copy of the site (local Playground, CI, staging) and fail when something is broken.

    python scripts/qa_crawl.py --base http://127.0.0.1:9400
    python scripts/qa_crawl.py --base https://staging.example.com --allow /wp-sitemap.xml

For every page in data/content.json it checks: HTTP 200, no PHP errors, exactly one <h1>, no leftover {{tokens}}.
Then it fetches EVERY same-site image that any page points to (img src/srcset, preload, og:image, JSON-LD) and
requires HTTP 200 with an image content type. That last part is what catches a wrong uploads path, for example the
multisite "/uploads/sites/547/" bug, where the page looks fine in the HTML and only the pictures are empty.
Also checks: the header menu is not empty, and each redirect in data/redirects.json answers 301 to the right place.
Standard library only.
"""
import argparse
import concurrent.futures as cf
import http.cookiejar
import json
import pathlib
import re
import sys
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = pathlib.Path(__file__).resolve().parent.parent
DATA = ROOT / "theme" / "confused" / "data"

ap = argparse.ArgumentParser()
ap.add_argument("--base", default="http://127.0.0.1:9400")
ap.add_argument("--content", default=str(DATA / "content.json"))
ap.add_argument("--redirects", default=str(DATA / "redirects.json"))
ap.add_argument("--allow", default="", help="comma separated paths that may be non-200 (for example /wp-sitemap.xml on noindex staging)")
ap.add_argument("--no-images", action="store_true")
ap.add_argument("--min-menu-items", type=int, default=20)
ap.add_argument("--workers", type=int, default=4)
args = ap.parse_args()

base = args.base.rstrip("/")
# Accept "/wp-sitemap.xml", "wp-sitemap.xml", or the path Git Bash on Windows rewrites it into ("C:/Program Files/Git/wp-sitemap.xml").
allow = {"/" + a.strip().replace("\\", "/").split("/Git/")[-1].lstrip("/") for a in args.allow.split(",") if a.strip()}
content = json.load(open(args.content, encoding="utf-8"))
redirects = json.load(open(args.redirects, encoding="utf-8")) if pathlib.Path(args.redirects).exists() else []

urls = ["/" + p["path"] + "/" if p["path"] else "/" for p in content["pages"]]
urls += ["/" + p["slug"] + "/" for p in content["posts"]]
urls += ["/locations/" + p["slug"] + "/" for p in content["locations"]]
urls += ["/case_study/" + p["slug"] + "/" for p in content["case_studies"]]
urls += ["/blog/", "/?s=rewiring", "/robots.txt", "/wp-sitemap.xml"]
urls = list(dict.fromkeys(urls))

jar = http.cookiejar.CookieJar()
opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar), urllib.request.ProxyHandler({}))
opener.addheaders = [("User-Agent", "confused-qa-crawl/1.0")]


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


opener_nr = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar), urllib.request.ProxyHandler({}), NoRedirect)
opener_nr.addheaders = opener.addheaders

# First request: Playground answers with an auto-login redirect and a cookie; a normal host just returns the home page.
opener.open(base + "/", timeout=180).read()
site_host = urllib.parse.urlsplit(base).netloc.split(":")[0]
same_hosts = {site_host, "127.0.0.1", "localhost"} if site_host in {"127.0.0.1", "localhost"} else {site_host}

IMG_ATTR = re.compile(r'<img\b[^>]*>', re.I)
URL_IN_ATTR = re.compile(r'(?:src|data-src|srcset|data-srcset)\s*=\s*"([^"]+)"', re.I)
PRELOAD = re.compile(r'<link\b[^>]*rel="preload"[^>]*as="image"[^>]*>', re.I)
OGIMG = re.compile(r'<meta\b[^>]*property="og:image"[^>]*content="([^"]+)"', re.I)
JSONLD = re.compile(r'"(?:image|logo|url)"\s*:\s*"(https?:[^"]+\.(?:webp|png|jpe?g|svg|gif))"', re.I)


def image_urls(html, page_url):
    found = set()
    for tag in IMG_ATTR.findall(html) + PRELOAD.findall(html):
        for v in URL_IN_ATTR.findall(tag) + re.findall(r'href="([^"]+)"', tag):
            for piece in v.split(","):
                u = piece.strip().split(" ")[0]
                if u and not u.startswith("data:"):
                    found.add(urllib.parse.urljoin(page_url, u))
    found.update(OGIMG.findall(html))
    found.update(m for m in JSONLD.findall(html))
    out = set()
    for u in found:
        parts = urllib.parse.urlsplit(u)
        if parts.hostname in same_hosts or not parts.hostname:
            out.add(urllib.parse.urlunsplit((urllib.parse.urlsplit(base).scheme, urllib.parse.urlsplit(base).netloc, parts.path, parts.query, "")))
    return out


def fetch_page(path):
    t = time.time()
    try:
        r = opener.open(base + path, timeout=180)
        body, code = r.read().decode("utf-8", "replace"), r.status
    except urllib.error.HTTPError as e:
        code, body = e.code, e.read().decode("utf-8", "replace")
    except Exception as e:  # noqa: BLE001
        return path, "ERR", str(e), set(), 0, ""
    problems = []
    if code != 200 and path not in allow:
        problems.append(f"HTTP {code}")
    if code == 200:
        php = re.findall(r"(?:Warning|Fatal error|Notice|Deprecated|Parse error)</b>:[^<]{0,140}|(?:Warning|Fatal error|Notice|Deprecated|Parse error): [^<\n]{0,140}", body)
        if php:
            problems.append("PHP: " + php[0])
        if not path.startswith(("/wp-sitemap", "/robots")) and not path.startswith("/?s="):
            h1 = len(re.findall(r"<h1[ >]", body))
            if h1 != 1:
                problems.append(f"h1 count {h1}")
        left = re.findall(r"\{\{[a-z_:]+\}\}", body)
        if left:
            problems.append(f"{len(left)} unreplaced token(s) {left[0]}")
    imgs = image_urls(body, base + path) if code == 200 and not args.no_images else set()
    return path, code, problems, imgs, round(time.time() - t, 1), body


flagged = []
images = {}  # url -> first page that uses it
home_html = ""
with cf.ThreadPoolExecutor(args.workers) as ex:
    for path, code, problems, imgs, secs, body in ex.map(fetch_page, urls):
        if code == "ERR":
            flagged.append((path, [f"request failed: {problems}"]))
            continue
        if path == "/":
            home_html = body
        if problems:
            flagged.append((path, problems))
        for u in imgs:
            images.setdefault(u, path)
print(f"pages: {len(urls)} checked, {len(flagged)} flagged")

# Header menu must not be empty (an empty menu was one of the first symptoms of a failed import).
menu_items = len(re.findall(r'class="[^"]*\bmenu-item\b', home_html))
print(f"menu items on the home page: {menu_items}")
if menu_items < args.min_menu_items:
    flagged.append(("/", [f"only {menu_items} menu items (expected at least {args.min_menu_items}): menus not built?"]))

# Every image must really load.
bad_images = []
if not args.no_images:
    def check_image(u):
        try:
            r = opener.open(urllib.request.Request(u, headers={"Accept": "image/*"}), timeout=120)
            data = r.read(2048)
            ctype = r.headers.get("Content-Type", "")
            ok = r.status == 200 and ("image" in ctype or u.lower().endswith(".svg")) and len(data) > 0
            return u, ok, f"HTTP {r.status} {ctype}"
        except urllib.error.HTTPError as e:
            return u, False, f"HTTP {e.code}"
        except Exception as e:  # noqa: BLE001
            return u, False, str(e)

    with cf.ThreadPoolExecutor(args.workers + 2) as ex:
        for u, ok, why in ex.map(check_image, sorted(images)):
            if not ok:
                bad_images.append((u, why, images[u]))
    print(f"images: {len(images)} unique same-site image URLs checked, {len(bad_images)} broken")
    for u, why, page in bad_images[:25]:
        print(f"  BROKEN IMAGE {u} ({why}) first used on {page}")
    sites = [u for u in images if re.search(r"/uploads/sites/\d+/", u)]
    if sites and not bad_images:
        print(f"  note: {len(sites)} image URLs use /uploads/sites/N/ (normal only for non-main multisite sub-sites)")

# Redirects.
bad_redirects = []
for r in redirects:
    try:
        opener_nr.open(base + r["from"], timeout=60)
        bad_redirects.append((r["from"], "did not redirect"))
    except urllib.error.HTTPError as e:
        loc = e.headers.get("Location", "")
        want = "/" + r["to"].strip("/") + "/" if not r["to"].startswith("http") else r["to"]
        if e.code != 301 or not urllib.parse.urlsplit(loc).path.rstrip("/").endswith(urllib.parse.urlsplit(want).path.rstrip("/")):
            bad_redirects.append((r["from"], f"{e.code} -> {loc} (wanted 301 to {want})"))
print(f"redirects: {len(redirects)} checked, {len(bad_redirects)} wrong")
for f, why in bad_redirects:
    print("  REDIRECT", f, why)

for path, problems in flagged:
    print("FLAG", path, "; ".join(problems))
if flagged or bad_images or bad_redirects:
    print("QA CRAWL FAILED")
    sys.exit(1)
print("QA CRAWL PASSED")
