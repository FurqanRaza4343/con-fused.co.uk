# abdullah fayyaz
"""Save text and images of every page listed in the live site's sitemap into content/. Read-only, stdlib only."""
import re, time, pathlib, urllib.request
from html.parser import HTMLParser
from urllib.parse import urljoin, urlparse, quote

BASE = "https://con-fused.co.uk/"
OUT = pathlib.Path(__file__).resolve().parent.parent / "content"

def get(url):
    url = quote(url, safe=":/?&=%#+@,;~!$'()*[]")  # encode hidden/non-ASCII chars (e.g. U+200B) in image URLs
    req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0 (content migration)"})
    with urllib.request.urlopen(req, timeout=30) as r:
        return r.read()

def sitemap_urls(url, seen=None):
    seen = set() if seen is None else seen
    seen.add(url)
    pages = []
    for loc in re.findall(r"<loc>\s*(?:<!\[CDATA\[)?(.*?)(?:\]\]>)?\s*</loc>", get(url).decode("utf-8", "replace")):
        if urlparse(loc).netloc != urlparse(BASE).netloc:
            continue
        if loc.endswith(".xml"):
            if loc not in seen:
                pages += sitemap_urls(loc, seen)
        else:
            pages.append(loc)
    return pages

def rest_urls():
    """Public WP REST list of published content; catches pages that the SEO plugin leaves out of the sitemap."""
    import json
    found = []
    for kind in ("pages", "posts", "locations", "case_study"):
        n = 1
        while True:
            try:
                data = json.loads(get(f"{BASE}wp-json/wp/v2/{kind}?per_page=100&page={n}&_fields=link"))
            except Exception:
                break
            found += [d["link"] for d in data]
            if len(data) < 100: break
            n += 1
    return found

class Page(HTMLParser):
    SKIP = {"script", "style", "noscript", "svg", "nav", "header", "footer"}
    def __init__(self, url):
        super().__init__()
        self.url, self.skip, self.lines, self.images, self.meta, self.prefix = url, 0, [], [], [], ""
        self.in_title = False
    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag in self.SKIP: self.skip += 1
        if tag == "title" and not self.skip: self.in_title = True
        if tag == "meta" and a.get("name") == "description": self.meta.append("Description: " + (a.get("content") or ""))
        if tag == "img":
            src = a.get("data-src") or a.get("src") or ""
            if "/wp-content/uploads/" in src:
                self.images.append((urljoin(self.url, src), a.get("alt") or ""))
        if re.fullmatch(r"h[1-6]", tag): self.prefix = "#" * int(tag[1]) + " "
        if tag == "li": self.prefix = "- "
    def handle_endtag(self, tag):
        if tag in self.SKIP and self.skip: self.skip -= 1
        if tag == "title": self.in_title = False
    def handle_data(self, data):
        text = " ".join(data.split())
        if not text: return
        if self.in_title: self.meta.append("Title: " + text)
        elif not self.skip:
            self.lines.append(self.prefix + text); self.prefix = ""

def main():
    for name in ("sitemap_index.xml", "wp-sitemap.xml", "sitemap.xml"):
        try:
            urls = sorted(set(sitemap_urls(BASE + name)))
        except Exception as e:
            print(name, "failed:", e); continue
        if urls: break
    else:
        raise SystemExit("No sitemap found")
    urls = sorted(set(urls) | set(u for u in rest_urls() if urlparse(u).netloc == urlparse(BASE).netloc))
    (OUT / "images").mkdir(parents=True, exist_ok=True)
    images = {}
    for url in urls:
        try:
            p = Page(url); p.feed(get(url).decode("utf-8", "replace"))
        except Exception as e:
            print("FAILED", url, e); continue
        slug = urlparse(url).path.strip("/").replace("/", "__") or "home"
        body = ["<!-- abdullah fayyaz -->", "URL: " + url, *p.meta, "", *p.lines, "", "## Images"]
        body += [f"- {s} | {alt}" for s, alt in p.images]
        (OUT / f"{slug}.md").write_text("\n".join(body), encoding="utf-8")
        images.update(dict(p.images))
        print("saved", slug); time.sleep(0.5)
    for src in images:
        target = OUT / "images" / urlparse(src).path.split("/wp-content/uploads/")[-1].replace("/", "__")
        try:
            if not target.exists(): target.write_bytes(get(src))
        except Exception as e:
            print("FAILED", src, e)
    print(len(urls), "pages,", len(images), "images")

if __name__ == "__main__":
    main()
