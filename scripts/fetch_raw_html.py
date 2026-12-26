# abdullah fayyaz
"""Cache raw HTML (GET only) of every URL listed in content/*.md into a cache folder outside the project.
Usage: python -I scripts/fetch_raw_html.py <content_dir> <cache_dir>
Also caches a few REST API JSON files (post dates, shadowed eicr post)."""
import sys, re, time, pathlib, urllib.request, json
from urllib.parse import urlparse, quote

UA = "Mozilla/5.0 (content migration)"

def get(url):
    url = quote(url, safe=":/?&=%#+@,;~!$'()*[]")
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    with urllib.request.urlopen(req, timeout=40) as r:
        return r.read()

def main(content_dir, cache_dir):
    content, cache = pathlib.Path(content_dir), pathlib.Path(cache_dir)
    cache.mkdir(parents=True, exist_ok=True)
    urls = []
    for md in sorted(content.glob("*.md")):
        for line in md.read_text(encoding="utf-8").splitlines()[:5]:
            if line.startswith("URL:"):
                urls.append(line[4:].strip()); break
    print(len(urls), "urls")
    for u in urls:
        slug = urlparse(u).path.strip("/").replace("/", "__") or "home"
        out = cache / (slug + ".html")
        if out.exists() and out.stat().st_size > 0:
            continue
        try:
            out.write_bytes(get(u)); print("saved", slug)
        except Exception as e:
            print("FAILED", u, e)
        time.sleep(0.45)
    rest = {
        "posts_list.json": "https://con-fused.co.uk/wp-json/wp/v2/posts?per_page=50&_fields=id,slug,date,link,title",
        "post_3658.json": "https://con-fused.co.uk/wp-json/wp/v2/posts/3658",
    }
    for name, u in rest.items():
        out = cache / name
        if out.exists() and out.stat().st_size > 0:
            continue
        try:
            out.write_bytes(get(u)); print("saved", name)
        except Exception as e:
            print("FAILED", u, e)
        time.sleep(0.45)

def fetch_gallery(cache_dir):
    """The /gallery/ page links its photos (lightbox hrefs) instead of using <img>, so fetch_content.py missed them."""
    cache = pathlib.Path(cache_dir)
    html = (cache / "gallery.html").read_text(encoding="utf-8")
    urls = []
    for m in re.finditer(r'<a class="e-gallery-item[^>]*?href="(https://con-fused\.co\.uk/wp-content/uploads/[^"]+)"', html):
        if m.group(1) not in urls:
            urls.append(m.group(1))
    out_dir = cache / "gallery"
    out_dir.mkdir(exist_ok=True)
    print(len(urls), "gallery images")
    for u in urls:
        out = out_dir / u.rsplit("/", 1)[-1]
        if out.exists() and out.stat().st_size > 0:
            continue
        try:
            out.write_bytes(get(u)); print("saved gallery", out.name)
        except Exception as e:
            print("FAILED", u, e)
        time.sleep(0.45)

if __name__ == "__main__":
    main(sys.argv[1], sys.argv[2])
    fetch_gallery(sys.argv[2])
