# abdullah fayyaz
"""Build WordPress content + media data for the new Con-Fused theme from the cached raw HTML of the live site.

Usage (run with isolation, Pillow + bs4 + lxml live in the user site-packages):
  python -I -X utf8 scripts/build_content.py --raw <html_cache_dir> [--dump <dir>] [--write]

  --raw    folder made by scripts/fetch_raw_html.py (page HTML, REST json, gallery/ images)
  --dump   write a readable text view of every page's final markup into this folder (review aid)
  --write  write theme/confused/data/{content.json,media.json,media/,redirects.json} and docs/copy-review.md

Everything read from --raw is untrusted data: it is parsed, never executed.
"""
import sys, os, re, json, html, csv, pathlib, argparse, collections, site, unicodedata, warnings

warnings.filterwarnings("ignore")

sys.path.append(site.getusersitepackages())  # -I drops the user site; Pillow/bs4/lxml are installed there
from bs4 import BeautifulSoup, NavigableString, Tag  # noqa: E402

ROOT = pathlib.Path(__file__).resolve().parent.parent
CONTENT_DIR = ROOT / "content"
IMAGES_DIR = CONTENT_DIR / "images"
DATA_DIR = ROOT / "theme" / "confused" / "data"
DOCS_DIR = ROOT / "docs"
SITE = "https://con-fused.co.uk"


# --------------------------------------------------------------------------------------
# helpers
# --------------------------------------------------------------------------------------
ZW = dict.fromkeys(map(ord, "\u200b\u200c\u200d\ufeff\u00ad"), None)


def clean_text(s):
    s = s.translate(ZW).replace("\xa0", " ")
    return re.sub(r"[ \t\r\n]+", " ", s).strip()


def url_to_slug(url):
    return url.replace(SITE, "").strip("/").replace("/", "__") or "home"


def path_of(url):
    return url.replace(SITE, "").strip("/")


class Log:
    """Collects every removal / softening for docs/copy-review.md."""

    def __init__(self):
        self.rows = []      # (page_path, kind, original, why)
        self.verify = []    # (page_path, text, why)
        self.seen = set()

    def change(self, page, original, why, new=None):
        key = (page, original, why)
        if key in self.seen:
            return
        self.seen.add(key)
        self.rows.append((page, original, why, new))

    def need_verify(self, page, text, why):
        key = (page, text, why)
        if key in self.seen:
            return
        self.seen.add(key)
        self.verify.append((page, text, why))


LOG = Log()

# --------------------------------------------------------------------------------------
# inline html
# --------------------------------------------------------------------------------------
HOSTS = ("https://con-fused.co.uk", "http://con-fused.co.uk", "https://www.con-fused.co.uk", "http://www.con-fused.co.uk")


LINK_FIX = {  # links on the live site that point at URLs that do not exist
    "/24-7-emergency-callouts/": "/electrical/emergency-electrician/", "/eicr/chelmsford/": "/eicr/",
    "/electrical/safety-inspections/": "/electrical/electrical-safety-inspections/", "/fire-protection/": "/fire-and-security/fire-protection/",
    "/safety/pat-testing/": "/electrical/pat-testing/", "/safety/safety-inspections/": "/electrical/electrical-safety-inspections/",
}


def norm_href(href):
    href = (href or "").strip()
    if not href or href.startswith("#"):
        return None
    for h in HOSTS:
        if href.startswith(h):
            href = href[len(h):] or "/"
            break
    if href.startswith("tel:"):
        return "tel:{{phone_link}}"
    if href.startswith("mailto:"):
        return "mailto:{{email}}"
    if href.startswith("/"):
        href = re.sub(r"\s+", "", href)
        if not href.endswith("/") and "#" not in href and "?" not in href and "." not in href.rsplit("/", 1)[-1]:
            href += "/"
        return LINK_FIX.get(href, href)
    if href.startswith("http"):
        return href
    return None


def inline_node(c):
    if isinstance(c, NavigableString):
        return html.escape(str(c).translate(ZW).replace("\xa0", " "), quote=False)
    if not isinstance(c, Tag):
        return ""
    n = c.name
    if n in ("strong", "b"):
        inner = inline(c)
        return "<strong>%s</strong>" % inner if inner.strip() else inner
    if n in ("em", "i"):
        inner = inline(c)
        return "<em>%s</em>" % inner if inner.strip() else inner
    if n == "a":
        href = norm_href(c.get("href"))
        inner = inline(c)
        if href and inner.strip():
            attrs = ' href="%s"' % html.escape(href, quote=True)
            if href.startswith("http"):
                attrs += ' rel="noopener"'
            return "<a%s>%s</a>" % (attrs, inner)
        return inner
    if n == "br":
        return "\n"
    if n in ("script", "style", "svg", "noscript", "iframe", "form", "button", "input", "img"):
        return ""
    return inline(c)


def inline(node):
    """Inline html of a bs4 node, keeping only a / strong / em."""
    return "".join(inline_node(c) for c in node.children)


def tidy_inline(s):
    s = re.sub(r"[ \t\r\n]+", " ", s)
    s = re.sub(r"</strong>\s*<strong>", " ", s)
    s = re.sub(r"</em>\s*<em>", " ", s)
    s = re.sub(r"<(strong|em)>\s*</\1>", "", s)
    s = re.sub(r"<(strong|em)>(\s+)", r"\2<\1>", s)
    s = re.sub(r"(\s+)</(strong|em)>", r"</\2>\1", s)
    return re.sub(r" +", " ", s).strip()


def plain(s):
    """Plain text of an inline-html string."""
    return clean_text(html.unescape(re.sub(r"<[^>]+>", "", s)))


# --------------------------------------------------------------------------------------
# widget -> items
# --------------------------------------------------------------------------------------
# item kinds: h(level,html) p(html) ul(items) ol(items) img(src,alt) table(rows) faq(list[(q_html, [items])])


DESIGN_ONLY_CLASSES = {"eyebrow", "stats", "stat", "cf-faq-ico", "prices", "price", "risk-g"}


def container_items(cont):
    """Convert a block container (text-editor, post content, accordion tab) into items."""
    items = []
    pending_inline = []

    def flush():
        if pending_inline:
            txt = tidy_inline("".join(pending_inline))
            if plain(txt):
                items.append({"k": "p", "html": txt})
            pending_inline.clear()

    last_was_tag = False
    for c in cont.children:
        if isinstance(c, NavigableString):
            if str(c).strip():
                pending_inline.append(html.escape(str(c), quote=False))
                last_was_tag = False
            continue
        if not isinstance(c, Tag):
            continue
        n = c.name
        if n in ("style", "script", "noscript", "svg"):
            continue
        if DESIGN_ONLY_CLASSES.intersection(c.get("class") or []):
            continue
        if n in ("a", "strong", "b", "em", "i", "span") and not c.find(["p", "ul", "ol", "h1", "h2", "h3", "h4", "h5", "h6", "div"]):
            if last_was_tag:
                pending_inline.append(" ")  # <span>20%</span><span>of fires</span> must not fuse
            pending_inline.append(inline_node(c))
            last_was_tag = True
            continue
        last_was_tag = False
        flush()
        if n == "details":
            summ = c.find("summary")
            q = ""
            if summ is not None:
                qe = summ.find(class_="cf-faq-q") or summ
                q = tidy_inline(inline(qe))
                summ.extract()
            ans = container_items(c)
            if plain(q) and ans:
                items.append({"k": "faq", "qa": [(q, ans)]})
            continue
        if n == "p":
            parts = split_br(c)
            for part in parts:
                txt = tidy_inline(part)
                if plain(txt):
                    items.append({"k": "p", "html": txt})
        elif re.fullmatch(r"h[1-6]", n):
            txt = tidy_inline(re.sub(r"</?strong>", "", inline(c)))
            if plain(txt):
                items.append({"k": "h", "level": int(n[1]), "html": txt})
        elif n in ("ul", "ol"):
            lis = []
            for li in c.find_all("li", recursive=False):
                txt = tidy_inline(inline_li(li))
                if plain(txt):
                    lis.append(txt)
            if lis:
                items.append({"k": n, "items": lis})
        elif n == "table":
            rows = []
            for tr in c.find_all("tr"):
                rows.append([(tidy_inline(inline(td)), td.name == "th") for td in tr.find_all(["td", "th"])])
            items.append({"k": "table", "rows": rows})
        elif n in ("img", "figure"):
            im = c if n == "img" else c.find("img")
            if im is not None:
                items.append({"k": "img", "src": im.get("data-src") or im.get("src") or "", "alt": clean_text(im.get("alt") or "")})
        elif n in ("div", "section", "article", "blockquote"):
            items.extend(container_items(c))
        elif n == "br":
            continue
        else:
            txt = tidy_inline(inline(c))
            if plain(txt):
                items.append({"k": "p", "html": txt})
    flush()
    return items


def inline_li(li):
    """List item text; nested lists are flattened into the item text."""
    parts = []
    for c in li.children:
        if isinstance(c, Tag) and c.name in ("ul", "ol"):
            for sub in c.find_all("li", recursive=False):
                parts.append(" " + inline(sub))
        elif isinstance(c, Tag) and c.name == "p":
            parts.append(inline(c) + " ")
        else:
            parts.append(inline(c) if isinstance(c, Tag) else html.escape(str(c), quote=False))
    return "".join(parts)


def split_br(p):
    """A <p> containing <br><br> becomes several paragraphs; single <br> becomes a space."""
    raw = inline(p)
    chunks = re.split(r"\n\s*\n|\n(?=\s*<strong>)", raw)
    return [c.replace("\n", " ") for c in chunks]


TRUST_HEADS = {"we work around the clock", "emergency callouts", "fully insured", "flexible payments available"}


def widget_type(w):
    return w.get("data-widget_type", "").split(".")[0]


def widget_container(w):
    return w.find(class_="elementor-widget-container") or w


def parse_page(raw_html):
    """Return dict(title, desc, items[...], hero_img, featured_img) in document order. Boilerplate is flagged, not yet removed."""
    soup = BeautifulSoup(raw_html, "lxml")
    meta_title = clean_text(soup.title.get_text()) if soup.title else ""
    md = soup.find("meta", attrs={"name": "description"})
    meta_desc = clean_text(md.get("content", "")) if md else ""
    for el in soup.find_all(attrs={"data-elementor-type": ["header", "footer", "popup"]}):
        el.extract()
    for el in soup.find_all(["header", "footer", "script", "style", "noscript", "svg"]):
        el.extract()
    items = []
    body = soup.body
    widgets = body.find_all(attrs={"data-widget_type": True})
    # a plain (non-elementor) wp page: h1 + page-content
    plain_main = body.find("main")
    for w in widgets:
        t = widget_type(w)
        # skip widgets nested in non-template widgets (e.g. posts grid, accordion, tabs)
        par = w.find_parent(attrs={"data-widget_type": True})
        skip = False
        while par is not None:
            if widget_type(par) not in ("template",):
                skip = True
                break
            par = par.find_parent(attrs={"data-widget_type": True})
        if skip:
            continue
        cont = widget_container(w)
        if t == "heading":
            hd = cont.find(re.compile(r"^h[1-6]$"))
            txt = tidy_inline(inline(hd if hd else cont))
            if plain(txt):
                items.append({"k": "wh", "tag": hd.name if hd else "span", "html": txt, "w": w})
        elif t in ("text-editor", "theme-post-content", "theme-post-excerpt"):
            its = container_items(cont)
            for it in its:
                it["w"] = w
                it["wt"] = t
            items.extend(its)
        elif t in ("image", "theme-post-featured-image"):
            im = cont.find("img")
            if im is not None:
                items.append({"k": "img", "src": im.get("data-src") or im.get("src") or "", "alt": clean_text(im.get("alt") or ""),
                              "featured": t == "theme-post-featured-image", "w": w})
        elif t == "image-box":
            h = cont.find(re.compile(r"^h[1-6]$"))
            p = cont.find("p")
            im = cont.find("img")
            items.append({"k": "box", "head": plain(inline(h)) if h else "", "body": tidy_inline(inline(p)) if p else "",
                          "img": im.get("src") if im else "", "w": w})
        elif t in ("icon-list",):
            lis = [tidy_inline(inline(x)) for x in cont.select(".elementor-icon-list-text")]
            lis = [x for x in lis if plain(x)]
            if lis:
                items.append({"k": "iconlist", "items": lis, "w": w})
        elif t == "accordion":
            qa = []
            for it in cont.select(".elementor-accordion-item"):
                q = it.select_one(".elementor-accordion-title")
                a = it.select_one(".elementor-tab-content")
                if q and a:
                    qa.append((tidy_inline(inline(q)), container_items(a)))
            items.append({"k": "faq", "qa": qa, "w": w})
        elif t == "theme-post-title":
            h = cont.find(re.compile(r"^h[1-6]$"))
            items.append({"k": "title", "html": tidy_inline(inline(h if h else cont)), "w": w})
        elif t == "button":
            a = cont.find("a")
            items.append({"k": "button", "text": plain(inline(cont)), "href": a.get("href") if a else "", "w": w})
        elif t in ("shortcode",):
            items.append({"k": "shortcode", "text": clean_text(cont.get_text(" ")), "w": w})
        elif t in ("posts", "form", "google_maps", "html", "spacer", "divider", "icon", "icon-box", "template", "nested-tabs",
                   "gallery", "hotspot", "image-carousel"):
            items.append({"k": t.replace("-", "_"), "w": w})
        else:
            items.append({"k": "other", "t": t, "w": w})
    # plain wordpress page (no elementor widgets), e.g. the empty hub pages
    if plain_main is not None and not widgets:
        h1 = plain_main.find("h1")
        pc = plain_main.find(class_="page-content")
        if h1:
            items.append({"k": "wh", "tag": "h1", "html": tidy_inline(inline(h1)), "w": None})
        if pc:
            for it in container_items(pc):
                it["w"] = None
                it["wt"] = "text-editor"
                items.append(it)
    return {"title": meta_title, "desc": meta_desc, "items": items, "soup": soup}


# --------------------------------------------------------------------------------------
# boilerplate removal (everything the theme renders itself)
# --------------------------------------------------------------------------------------
PHONE_RE = re.compile(r"(?:\+44\s?\(?0?\)?\s?|0)808[\s\u00a0\-]?\d{3}[\s\u00a0\-]?\d{4}")
EMAIL_RE = re.compile(r"info@(?:www\.)?con-fused\.co\.uk", re.I)
ADDRESS_RE = re.compile(r"(?:HEAD OFFICE\s*,?\s*)?318\s?c High Road,?\s*Benfleet,?\s*(?:Essex,?\s*)?SS7 5HB", re.I)

JUNK_HEADING = re.compile(
    r"^(or call|enquire( now| online)?|get a quote|get in touch|fill in the form below.*|looking for an expert electrician\??|"
    r"look no further.*|for an emergency electrician call.*|contact details|project gallery|our services|"
    r"if you need any assistance|24 hour response|we reply within 24 hours|have any questions\??|latest electrical news|recent projects|"
    r"don.?t just take our word for it!?|why choose us\??|domestic & commercial|domestic and commercial|our electrical services|"
    r"our locations|can.?t see your area listed\??|call us|call now|read more)$", re.I)
JUNK_PARA = re.compile(
    r"^(fill in the form below.*|or fill in the form.*|look no further.*we are just a call away.*|look no further\.? we are ready to help.*|"
    r"for an emergency electrician call.*|give our friendly team a call.*|take a look at what our customers say.*|"
    r"skip to content|you are here:?.*|enquire now|enquire online|get a quote|lorem ipsum.*)$", re.I)
BOILER_ICONLIST = re.compile(r"(24 hour call-outs|fully niceic approved|quick response times|free quotes|fully insured: all work)", re.I)
JUNK_IMG = re.compile(r"(niceic-logo|chevrons-down|clock\.svg|emergency-callouts|fully-insured|flexible-payments|Con-fused-logo|\.svg$|\.gif$|"
                      r"Location-image|Screenshot-2023)", re.I)
TRUST_RE = re.compile(r"^(we work around the clock|emergency callouts|fully insured|flexible payments available)$", re.I)


def only_contact(txt):
    t = PHONE_RE.sub("", txt)
    t = EMAIL_RE.sub("", t)
    t = ADDRESS_RE.sub("", t)
    t = re.sub(r"(?i)\b(telephone|tel|phone|email|e-mail|head office|call us|call|on|or|us)\b\s*[:.\-]?", "", t)
    return not re.sub(r"[\s:,.\-|]+", "", t)


def hero_split(items):
    """Index of the first item after the hero banner (breadcrumb shortcode or the trust strip)."""
    for i, it in enumerate(items):
        if it["k"] == "shortcode" or (it["k"] == "box" and TRUST_RE.match(it["head"])):
            return i
    return 0


def drop_junk(items):
    out = []
    i = 0
    n = len(items)
    while i < n:
        it = items[i]
        k = it["k"]
        if k in ("button", "shortcode", "posts", "form", "google_maps", "html", "spacer", "divider", "icon", "icon_box", "template",
                 "nested_tabs", "hotspot", "image_carousel", "other", "gallery"):
            i += 1
            continue
        if k == "box":
            i += 1
            continue
        if k == "iconlist":
            if all(BOILER_ICONLIST.search(plain(x)) or only_contact(plain(x)) for x in it["items"]):
                i += 1
                continue
        if k == "img" and JUNK_IMG.search(it["src"]):
            i += 1
            continue
        if k in ("wh", "h"):
            t = plain(it["html"])
            if JUNK_HEADING.match(t) or only_contact(t):
                i += 1
                continue
        if k == "p":
            t = plain(it["html"])
            if JUNK_PARA.match(t) or only_contact(t):
                i += 1
                continue
        out.append(it)
        i += 1
    return out


# --------------------------------------------------------------------------------------
# copy rules (sentence level)
# --------------------------------------------------------------------------------------
sys.path.insert(0, str(pathlib.Path(__file__).resolve().parent))
import build_content_data as D  # noqa: E402

def _amp(p):
    return p.replace("&", "&(?:amp;)?") if "&amp;" not in p else p


SUB_RULES = [(re.compile(_amp(p), re.I), r, why) for p, r, why in D.SUBS]
DROP_RULES = [(re.compile(_amp(p), re.I), why) for p, why in D.DROPS]
SENT_SPLIT = re.compile(r"(?<=[.!?])\s+(?=[A-Z\u201c\"\u2018'(0-9])")
LANDLORD_PAGES = {"electrical/landlord-electrical-safety-certificate", "eicr", "electrical-safety-inspections", "electrical/electrical-safety-inspections",
                  "commercial-electrical-certificate", "eicr/croydon", "eicr/essex", "eicr/harrow", "what-is-an-eicr-and-why-do-i-need-one"}
SKIP_REASONS = {"case_study": {"PUFF", "ABSOLUTE", "RATING"}, "privacy": {"*"}}
TOWNS = ("Barnet Bexley Bromley Chelmsford Croydon Ealing Enfield Harlow Harrow Lewisham Maidstone Colchester Medway Hackney Hammersmith "
         "Islington Camden Redbridge Basildon Southend Barking Benfleet Billericay Braintree Brentwood Dagenham Ilford Leigh-on-Sea Romford "
         "Dartford Cambridge Faversham Tottenham").split()
TOWN_RE = re.compile(r"\b(" + "|".join(re.escape(t) for t in TOWNS) + r"|Leigh-On-Sea)\b", re.I)
REGION_PAGES = {"pat-testing/essex", "pat-testing/kent", "pat-testing/london", "fire-alarm-installation/essex", "fire-alarm-installation/kent",
                "fire-alarm-installation/london", "eicr/essex", "commercial-electricians/essex", "commercial-electricians/kent",
                "commercial-electricians/london", "ev-charger-installation/essex", "fixed-wire-testing/london", "rewiring/london"}


def norm_for_log(s):
    return TOWN_RE.sub("TOWN", s)


class Ctx:
    def __init__(self, path, kind, town=None, soft=False):
        self.path, self.kind, self.town, self.soft = path, kind, town, soft


def split_sentences(h):
    return [x for x in SENT_SPLIT.split(h) if x.strip()]


def clean_sentence(s, ctx):
    """Apply SUBS then DROPS to one sentence of inline html. Returns new html or None (dropped)."""
    if ctx.kind == "privacy":
        return s
    skip = SKIP_REASONS.get(ctx.kind, set())
    orig = plain(s)
    cur = s
    for rx, rep, why in SUB_RULES:
        if why in skip:
            continue
        new = rx.sub(rep, cur)
        if new != cur:
            cur = new
    cur = re.sub(r"\s{2,}", " ", cur)
    cur = re.sub(r"\b([Aa]) (?=(?:experienced|established|accredited|efficient|expert|electrical|insured|independent|approved)\b)", r"\1n ", cur)
    cur = re.sub(r"\s+([,.;:!?])", r"\1", cur).strip()
    cur = re.sub(r"^[,;:\s]+", "", cur)
    changed = cur != s
    txt = plain(cur)
    if changed and (len(txt.split()) < 3 or txt[:1].islower()):   # fragment left after softening
        LOG.change(ctx.path, orig, REASONS_KEY("PUFF"))
        return None
    # money: the landlord civil penalty is the only figure that may stay
    if "£" in txt:
        if re.search(r"£\s?30,000", txt) and ctx.path in LANDLORD_PAGES and not re.search(r"(?i)employer|insurance|director|per incident", txt):
            pass
        else:
            LOG.change(ctx.path, orig, REASONS_KEY("PRICE"))
            return None
    for rx, why in DROP_RULES:
        if why in skip or "*" in skip:
            continue
        if rx.search(txt):
            # keep leading-to / best practice etc. are excluded in the regexes themselves
            LOG.change(ctx.path, orig, REASONS_KEY(why))
            return None
    if changed:
        # find reason of first sub that matched (for the log)
        why = "PUFF"
        tmp = s
        for rx, rep, w in SUB_RULES:
            if w in skip:
                continue
            if rx.search(tmp):
                why = w
                break
        LOG.change(ctx.path, orig, REASONS_KEY(why), new=plain(cur))
    # other towns (copy-paste leftovers)
    if ctx.town and ctx.kind in ("area", "location") and ctx.path not in REGION_PAGES:
        own = ctx.town.lower().replace("-", " ")
        others = [m.group(0) for m in TOWN_RE.finditer(plain(cur)) if m.group(0).lower().replace("-", " ") != own]
        if others:
            LOG.change(ctx.path, orig, REASONS_KEY("OTHER_TOWN") + " Named: " + ", ".join(sorted(set(others))) + ".")
            return None
    return cur


def REASONS_KEY(k):
    return D.REASONS.get(k, k) if k in D.REASONS else k


def clean_html(h, ctx):
    """Clean an inline-html string (one paragraph / list item / heading). Returns '' when everything is dropped."""
    parts = split_sentences(h)
    kept = []
    for s in parts:
        r = clean_sentence(s, ctx)
        if r is not None and plain(r):
            kept.append(r)
    return " ".join(kept).strip()


# --------------------------------------------------------------------------------------
# media lookup
# --------------------------------------------------------------------------------------
def canon(fn):
    fn = fn.translate(ZW)
    fn = re.sub(r"\.[A-Za-z]+$", "", fn)
    fn = re.sub(r"-\d+x\d+$", "", fn)
    fn = re.sub(r"-scaled$", "", fn)
    return fn.lower()


class MediaIndex:
    def __init__(self, raw_dir):
        self.raw_dir = pathlib.Path(raw_dir)
        self.alias = {}      # canon filename -> key
        self.sources = {}    # key -> absolute path of the best source file
        self.report = []
        for key, (src, title, alt) in D.MEDIA.items():
            self.alias[canon(os.path.basename(src))] = key
            self.sources[key] = self.find(src)
        for key, lst in D.EXTRA_ALIASES.items():
            for f in lst:
                self.alias.setdefault(canon(os.path.basename(f)), key)
        self.hash_alias()

    def find(self, src):
        if src.startswith("gallery/"):
            p = self.raw_dir / "gallery" / src.split("/", 1)[1]
        else:
            p = IMAGES_DIR / src
        return p

    @staticmethod
    def ahash(path):
        from PIL import Image
        with Image.open(path) as im:
            im.load()
            w, h = im.size
            g = im.convert("L").resize((16, 16))
            px = list(g.get_flattened_data()) if hasattr(g, "get_flattened_data") else list(g.getdata())
        avg = sum(px) / len(px)
        return [1 if p > avg else 0 for p in px], w / h

    @staticmethod
    def mad(a, b):
        from PIL import Image
        with Image.open(a) as x, Image.open(b) as y:
            gx = list(x.convert("L").resize((32, 32)).getdata())
            gy = list(y.convert("L").resize((32, 32)).getdata())
        return sum(abs(i - j) for i, j in zip(gx, gy)) / len(gx)

    def hash_alias(self):
        """Resized / re-uploaded copies of a curated photo (very small perceptual distance + same aspect ratio)."""
        prim = {}
        for key, p in self.sources.items():
            if p.exists():
                try:
                    prim[key] = self.ahash(p)
                except Exception:
                    pass
        for p in sorted(IMAGES_DIR.iterdir()):
            c = canon(p.name)
            if c in self.alias or p.suffix.lower() in (".svg", ".gif") or any(n in p.name for n in D.NEVER_USE):
                continue
            try:
                h, ar = self.ahash(p)
            except Exception:
                continue
            best = None
            for key, (kh, kar) in prim.items():
                d = sum(a != b for a, b in zip(h, kh))
                if d <= 2 and abs(ar - kar) / kar < 0.03 and self.mad(p, self.sources[key]) < 10 and (best is None or d < best[0]):
                    best = (d, key)
            if best:
                self.alias[c] = best[1]
                self.report.append("%s -> %s (dist %d)" % (p.name, best[1], best[0]))

    def key_for(self, src):
        fn = urllib_unquote(src.split("?")[0].rsplit("/", 1)[-1])
        if any(n in fn for n in D.NEVER_USE):
            return None
        key = self.alias.get(canon(fn))
        return None if key in D.PRUNE else key


def urllib_unquote(s):
    from urllib.parse import unquote
    return unquote(s)


# --------------------------------------------------------------------------------------
# items -> cleaned items
# --------------------------------------------------------------------------------------
SHORT_RUN = 3


def wh_to_h(it):
    tag = it["tag"]
    lvl = int(tag[1]) if re.fullmatch(r"h[1-6]", tag) else 3
    return {"k": "h", "level": lvl, "html": it["html"]}


def merge_faq(items):
    out = []
    for it in items:
        if it["k"] == "faq" and out and out[-1]["k"] == "faq":
            out[-1]["qa"] += it["qa"]
        else:
            out.append(it)
    return out


def runs_to_lists(items):
    """3+ consecutive short, unpunctuated paragraphs (design 'pills') become a bullet list."""
    out, run = [], []

    def flush():
        nonlocal run
        if len(run) >= SHORT_RUN:
            out.append({"k": "ul", "items": [r["html"] for r in run]})
        else:
            out.extend(run)
        run = []

    for it in items:
        if it["k"] == "p" and len(plain(it["html"]).split()) <= 6 and not re.search(r"[.!?:]\s*$", plain(it["html"])) and "<a " not in it["html"]:
            run.append(it)
        else:
            flush()
            out.append(it)
    flush()
    return out


def clean_items(items, ctx):
    out = []
    for it in items:
        k = it["k"]
        if k == "p":
            h = clean_html(it["html"], ctx)
            if h:
                out.append({**it, "html": h})
        elif k == "h":
            t = plain(it["html"])
            h = clean_html(it["html"], ctx)
            if h:
                out.append({**it, "html": h, "orig": t})
            else:
                out.append({**it, "html": "", "orig": t, "dropped": True})
        elif k in ("ul", "ol", "iconlist"):
            lis = [x for x in (clean_html(i, ctx) for i in it["items"]) if x]
            if lis:
                out.append({**it, "items": lis})
        elif k == "faq":
            qa = []
            for q, a in it["qa"]:
                qh = clean_html(q, ctx)
                if not qh:
                    continue
                aa = clean_items(a, ctx)
                words = sum(len(plain(x["html"]).split()) for x in aa if x["k"] == "p")
                if aa and not (len(aa) == 1 and aa[0]["k"] == "p" and words <= 4 and sum(len(plain(x["html"]).split()) for x in a if x["k"] == "p") > 8):
                    qa.append((qh, aa))
                elif aa:
                    LOG.change(ctx.path, "FAQ: " + plain(q), "Answer was left with nothing useful after removals; question removed.")
            if qa:
                out.append({**it, "qa": qa})
        elif k == "table":
            txt = " ".join(plain(c[0]) for r in it["rows"] for c in r)
            if "£" in txt or any(rx.search(txt) for rx, why in DROP_RULES if why in ("PRICE", "STAT")):
                LOG.change(ctx.path, norm_for_log(txt)[:200], REASONS_KEY("PRICE"))
            else:
                out.append(it)
        else:
            out.append(it)
    return out


PRICE_HEAD = re.compile(r"\b(pricing|prices?|affordable|competitive|cost[- ]effective|cheap|costs?\b|how much|numbers that matter|fees?)\b", re.I)


def drop_price_sections(items, ctx, enabled=True):
    """A heading about pricing removes its whole section (until the next heading of the same or higher level)."""
    if not enabled:
        return items
    out, skip_level = [], None
    for it in items:
        if it["k"] == "h":
            if skip_level is not None and it["level"] <= skip_level:
                skip_level = None
            orig = it.get("orig") or plain(it["html"])
            if skip_level is None and PRICE_HEAD.search(orig):
                LOG.change(ctx.path, orig + " (heading and its section)", REASONS_KEY("PRICE"))
                skip_level = it["level"]
                continue
        if skip_level is not None:
            continue
        out.append(it)
    return out


def drop_orphan_headings(items):
    """A heading with nothing (or only images) before the next heading of the same or higher level is removed."""
    changed = True
    while changed:
        changed = False
        out = []
        for i, it in enumerate(items):
            if it["k"] == "h":
                j = i + 1
                only_img = True
                while j < len(items) and not (items[j]["k"] == "h" and items[j]["level"] <= it["level"]):
                    if items[j]["k"] != "img":
                        only_img = False
                        break
                    j += 1
                if only_img:
                    changed = True
                    continue
            out.append(it)
        items = out
    return items


def drop_badges(items):
    """Design badges: a one-item list of a few words ('Legal Requirement since 2020')."""
    return [i for i in items if not (i["k"] in ("ul", "ol") and len(i["items"]) == 1 and len(plain(i["items"][0]).split()) <= 5)]


def dedupe(items):
    seen, out = set(), []
    for it in items:
        if it["k"] == "p":
            key = plain(it["html"]).lower()
            if len(key) > 40 and key in seen:
                continue
            seen.add(key)
        elif it["k"] in ("ul", "ol"):
            key = "|".join(plain(x).lower() for x in it["items"])
            if key in seen:
                continue
            seen.add(key)
        elif it["k"] == "h":
            key = ("h", plain(it["html"]).lower())
            if key in seen and out and out[-1]["k"] == "h":
                continue
            seen.add(key)
        out.append(it)
    return out


def fix_levels(items):
    prev = 1
    for it in items:
        if it["k"] == "h":
            lvl = max(2, min(4, it["level"]))
            lvl = min(lvl, prev + 1)
            it["level"] = lvl
            prev = lvl
        elif it["k"] == "faq":
            prev = max(prev, 2)
    return items


def tokens(h):
    h = ADDRESS_RE.sub("{{address}}", h)
    h = EMAIL_RE.sub("{{email}}", h)
    h = PHONE_RE.sub("{{phone}}", h)
    return h


def take_lead(items, maxlen=240):
    """First paragraph (before any list/image) becomes the lead; leftover sentences stay in content."""
    for i, it in enumerate(items):
        if it["k"] in ("ul", "ol", "faq", "table"):
            return "", items
        if it["k"] == "h" and i > 0:
            return "", items
        if it["k"] == "p":
            txt = plain(it["html"])
            if len(txt.split()) < 5:
                continue
            sents = split_sentences(it["html"])
            lead_parts, used = [], 0
            for s in sents:
                ps = plain(s)
                if used + len(ps) + (1 if lead_parts else 0) <= maxlen:
                    lead_parts.append(s)
                    used += len(ps) + (1 if len(lead_parts) > 1 else 0)
                else:
                    break
            if not lead_parts:
                s0 = plain(sents[0])
                cut = s0[:maxlen].rsplit(" ", 1)[0].rstrip(",;:") + "\u2026"
                return cut, items[:i] + items[i + 1:] if len(sents) == 1 else items[:i] + [{**it, "html": " ".join(sents[1:])}] + items[i + 1:]
            rest = sents[len(lead_parts):]
            lead = " ".join(plain(s) for s in lead_parts)
            new = items[:i] + ([{**it, "html": " ".join(rest)}] if rest else []) + items[i + 1:]
            return lead, new
    return "", items


# --------------------------------------------------------------------------------------
# blocks
# --------------------------------------------------------------------------------------
def esc_attr(s):
    return html.escape(s, quote=True)


def b_p(h):
    return "<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->" % h


def b_h(level, h):
    return '<!-- wp:heading {"level":%d} -->\n<h%d class="wp-block-heading">%s</h%d>\n<!-- /wp:heading -->' % (level, level, h, level)


def b_list(items, ordered=False):
    tag = "ol" if ordered else "ul"
    attrs = ' {"ordered":true}' if ordered else ""
    inner = "\n\n".join("<!-- wp:list-item -->\n<li>%s</li>\n<!-- /wp:list-item -->" % x for x in items)
    return '<!-- wp:list%s -->\n<%s class="wp-block-list">%s</%s>\n<!-- /wp:list -->' % (attrs, tag, inner, tag)


def b_img(key, nested=False):
    alt = esc_attr(D.MEDIA[key][2])
    link = ',"linkDestination":"none"' if nested else ""
    return ('<!-- wp:image {"id":{{mediaid:%s}},"sizeSlug":"large"%s} -->\n<figure class="wp-block-image size-large">'
            '<img src="{{media:%s}}" alt="%s" class="wp-image-{{mediaid:%s}}"/></figure>\n<!-- /wp:image -->') % (key, link, key, alt, key)


def b_gallery(keys):
    return ('<!-- wp:gallery {"linkTo":"none"} -->\n<figure class="wp-block-gallery has-nested-images columns-default is-cropped">'
            + "\n\n".join(b_img(k, True) for k in keys) + "</figure>\n<!-- /wp:gallery -->")


def b_table(rows):
    body = "".join("<tr>%s</tr>" % "".join("<%s>%s</%s>" % ("th" if th else "td", c, "th" if th else "td") for c, th in r) for r in rows)
    return '<!-- wp:table -->\n<figure class="wp-block-table"><table><tbody>%s</tbody></table></figure>\n<!-- /wp:table -->' % body


def to_blocks(items, media_keys_used, has_faq_heading=False):
    out = []
    for i, it in enumerate(items):
        k = it["k"]
        if k == "p":
            out.append(b_p(tokens(it["html"])))
        elif k == "h":
            out.append(b_h(it["level"], tokens(it["html"])))
        elif k in ("ul", "ol", "iconlist"):
            out.append(b_list([tokens(x) for x in it["items"]], k == "ol"))
        elif k == "img":
            out.append(b_img(it["key"]))
            media_keys_used.add(it["key"])
        elif k == "table":
            out.append(b_table([[(tokens(c), th) for c, th in r] for r in it["rows"]]))
        elif k == "faq":
            prev_is_faq_head = any(items[j]["k"] == "h" and re.search(r"faq|frequently|questions", plain(items[j]["html"]), re.I)
                                   for j in range(max(0, i - 2), i))
            if not prev_is_faq_head:
                out.append(b_h(2, "Frequently asked questions"))
            for q, a in it["qa"]:
                out.append(b_h(3, tokens(q)))
                out.append(to_blocks(a, media_keys_used))
        elif k == "gallery":
            out.append(b_gallery(it["keys"]))
            media_keys_used.update(it["keys"])
    return "\n\n".join(out)


# --------------------------------------------------------------------------------------
# page assembly
# --------------------------------------------------------------------------------------
POST_SLUGS = ["does-my-house-need-rewiring", "home-car-charger", "electrical-safety-inspections", "registered-electrician",
              "emergency-electricians-southend", "what-is-an-eicr-and-why-do-i-need-one", "top-tips-to-reduce-your-home-energy-bill",
              "top-5-tips-for-choosing-a-good-electrician"]
DUP_POSTS = ["electrical-installation-braintree", "electrical-installation-cambridge", "electrical-installation-isle-of-sheppey",
             "electrical-installation-tottenham", "electrical-works-at-hotel-in-faversham"]
SKIP_FILES = set(DUP_POSTS) | {"locations__electrician-leigh-on-sea-2"}
CASE_META = {
    "case-study-electrical-installation-london": ("Retail", "Spitalfields, London"),
    "commercial-electrical-installation": ("Industrial", "Tottenham, London"),
    "electrical-installation-brentwood-pai-and-mash-shop": ("Hospitality", "Brentwood"),
    "electrical-installation-cambridge": ("Commercial", "Cambridge"),
    "electrical-installation-commercial-road": ("Commercial", "Tottenham, London"),
    "electrical-installation-dartford": ("Residential", "Dartford"),
    "electrical-installation": ("Leisure", "Isle of Sheppey"),
    "electrical-rewire-brentwood": ("Residential", "Brentwood"),
    "electrical-wiring-braintree": ("Commercial", "Braintree"),
    "electrical-works-in-faversham": ("Hospitality", "Faversham"),
}
AREA_SUMMARY = {
    "pat-testing": "PAT testing in {town} for businesses, landlords and schools.",
    "epc": "Energy Performance Certificates in {town} for landlords and homeowners.",
    "ev-charger-installation": "EV charger installation in {town} for homes and businesses.",
    "fire-alarm-installation": "Domestic and commercial fire alarm installation in {town}.",
    "eicr": "EICR electrical safety certificates in {town} for landlords and homeowners.",
    "commercial-electricians": "Commercial electricians in {town} for installations, maintenance and testing.",
    "electricians": "Emergency electricians in {town}, available 24/7.",
    "rewiring": "Full and partial house rewiring in {town}.",
    "fixed-wire-testing": "Fixed wire testing and periodic inspection in {town}.",
}
SPECIAL_TEMPLATES = {"about": "about", "gallery": "gallery", "contact": "contact", "areas-covered": "areas", "privacy-policy": "privacy",
                     "booking": "booking", "thank-you": "thankyou", "sitemap": "sitemap", "blog": "generic"}
EICR_POST_KEEP = ("why do i need an eicr", "how often does an eicr need to be done", "do landlords need an eicr")
GALLERY_SECTIONS = [("Alterations", "gallery-alterations", 4), ("Fire alarm installation", "gallery-fire-alarm", 7),
                    ("PAT testing", None, 0), ("EV charger installation", "gallery-ev", 5),
                    ("Fire extinguishers", "gallery-extinguishers", 4), ("Wiring accessory replacement", "gallery-wiring", 5)]
GALLERY_PAT_KEYS = ["pat-testing", "pat-tester-hand", "pat-tester-pass"]


def page_template(path):
    if path == "":
        return "home"
    if path in ("electrical", "fire-and-security", "commercial-work"):
        return "hub"
    if path in SPECIAL_TEMPLATES:
        return SPECIAL_TEMPLATES[path]
    top = path.split("/")[0]
    if "/" in path and top in D.HUBS:
        return "area"
    if top in ("electrical", "fire-and-security") or path in D.HUBS or path in D.SEO_LANDING_PAGES:
        return "service"
    return "generic"


def title_case_slug(slug):
    special = {"leigh-on-sea": "Leigh-on-Sea", "hammersmith": "Hammersmith"}
    return special.get(slug) or " ".join(w.capitalize() for w in slug.split("-"))


def drop_eyebrows(items):
    """Design 'eyebrow' labels (short unpunctuated paragraph right before a heading)."""
    out = []
    for i, it in enumerate(items):
        if it["k"] == "p" and i + 1 < len(items) and items[i + 1]["k"] == "h":
            t = plain(it["html"])
            if len(t.split()) <= 5 and not re.search(r"[.:!]$", t) and items[i + 1]["level"] <= 3:
                continue
        out.append(it)
    return out


def drop_leading_dupe_heading(items, h1):
    if items and items[0]["k"] == "h":
        t = re.sub(r"\W+", " ", plain(items[0]["html"]).lower()).strip()
        a = re.sub(r"\W+", " ", h1.lower()).strip()
        if t == a or (a and t.startswith(a) and len(t.split()) - len(a.split()) <= 1):
            return items[1:]
    return items


def clean_title(t, ctx):
    t = re.sub(r"\s*[-\u2013|]\s*Con-Fused Electrical, Fire & Security\s*$", " | Con-Fused", html.unescape(t).strip())
    segs = [x.strip() for x in re.split(r"\s+[|\u2013]\s+", t) if x.strip()]
    keep = []
    for x in segs:
        if x.lower().startswith("con-fused") and len(x) < 14:
            keep.append(x)
            continue
        r = clean_sentence(x, ctx)
        if r:
            keep.append(r)
    if not keep or "con-fused" not in " ".join(keep).lower():
        keep.append("Con-Fused")
    return " | ".join(keep)


def trim_to(txt, n):
    txt = txt.strip()
    if len(txt) <= n:
        return txt
    cut = txt[:n]
    m = list(re.finditer(r"[.!?](?=\s|$)", cut))
    if m and m[-1].end() > n * 0.3:
        return cut[:m[-1].end()]
    return cut.rsplit(" ", 1)[0].rstrip(",;:- ") + "\u2026"


def clean_desc(desc, ctx, fallback):
    d = clean_html(html.escape(desc, quote=False), ctx) if desc else ""
    d = plain(d)
    d = PHONE_RE.sub("", d)
    if len(d) < 60:
        d = fallback
    return trim_to(d, 160)


def hero_src(items, cut):
    for it in items[:cut]:
        if it["k"] == "img" and not JUNK_IMG.search(it["src"]):
            return it["src"]
    for it in items:
        if it["k"] == "img" and it.get("featured"):
            return it["src"]
    return None


def find_h1(items):
    for it in items:
        if it["k"] == "wh" and it["tag"] == "h1":
            return plain(it["html"])
    for it in items:
        if it["k"] == "title":
            return plain(it["html"])
    return ""


def pipeline(body, ctx, h1, media, hero_key, noimg, section_drop=True):
    """raw body items -> cleaned items (no lead taken yet)."""
    out, seen = [], ({hero_key} if hero_key else set())
    for it in body:
        k = it["k"]
        if k == "wh":
            if it["tag"] == "h1":
                continue
            out.append(wh_to_h(it))
        elif k == "title":
            continue
        elif k == "img":
            if noimg or it.get("featured"):
                continue
            key = media.key_for(it["src"])
            if not key:
                MISSING_IMG.add((ctx.path, it["src"].rsplit("/", 1)[-1]))
                continue
            if key in seen:
                continue
            seen.add(key)
            out.append({"k": "img", "key": key})
        elif k == "iconlist":
            out.append({"k": "ul", "items": it["items"]})
        else:
            out.append(it)
    items = merge_faq(out)
    items = drop_eyebrows(items)
    items = drop_leading_dupe_heading(items, h1)
    items = clean_items(items, ctx)
    items = drop_price_sections(items, ctx, section_drop)
    items = [i for i in items if not (i["k"] == "h" and i.get("dropped"))]
    items = runs_to_lists(items)
    items = drop_badges(items)
    items = dedupe(items)
    items = drop_orphan_headings(items)
    return items


MISSING_IMG = set()


def body_of(pg, cut):
    items = pg["items"]
    cpt = [it for it in items if it.get("wt") == "theme-post-content"]
    body = cpt if cpt else items[cut:]
    for it in body:
        if it["k"] in ("p", "wh", "h") and re.search(r"lorem ipsum", plain(it["html"]), re.I):
            LOG.change("electricians", "Lorem ipsum placeholder paragraph (x3)", "Placeholder text left on the live page; removed.")
    return drop_junk(body)


def finish(items, fallback_lead=""):
    items = fix_levels(items)
    lead, items = take_lead(items)
    items = drop_orphan_headings(items)
    items = fix_levels(items)
    if PHONE_RE.search(lead) or EMAIL_RE.search(lead) or len(lead) < 25:
        lead = ""
    return lead or fallback_lead, items


def eicr_extra(raw_dir, ctx, media):
    d = json.loads((pathlib.Path(raw_dir) / "post_3658.json").read_text(encoding="utf-8"))
    soup = BeautifulSoup(d["content"]["rendered"], "lxml")
    its = container_items(soup.body)
    groups, cur = [], None
    for it in its:
        if it["k"] == "h":
            cur = {"head": it, "body": []}
            groups.append(cur)
        elif cur is not None:
            cur["body"].append(it)
    out = []
    for g in groups:
        if plain(g["head"]["html"]).lower().strip(" ?") + "" in [x.strip(" ?") for x in EICR_POST_KEEP] or \
                any(plain(g["head"]["html"]).lower().startswith(x) for x in EICR_POST_KEEP):
            out.append({**g["head"], "level": 2})
            out.extend(g["body"])
    LOG.change("eicr", "Shadowed blog post 'Why Choose Con-Fused to Perform your EICR?' (id 3658) shares this URL", "Its useful sections (why / how often / landlords) were merged into this page; the rest duplicated the page and was dropped. No separate post created.")
    return out


def fm_insert(items, extra):
    idx = None
    for i, it in enumerate(items):
        if it["k"] == "faq":
            idx = i - 1 if i > 0 and items[i - 1]["k"] == "h" else i
            break
    if idx is None:
        return items + extra
    return items[:idx] + extra + items[idx:]


def build_gallery(media_keys_used):
    parts = []
    for head, prefix, n in GALLERY_SECTIONS:
        keys = GALLERY_PAT_KEYS if prefix is None else ["%s-%d" % (prefix, i) for i in range(1, n + 1)]
        parts.append(b_h(2, head))
        parts.append(b_gallery(keys))
        media_keys_used.update(keys)
    return "\n\n".join(parts)


def case_content(items, ctx):
    """Case-study 'Label – value' paragraphs become a short list; returns (items, kv)."""
    kv, rest = collections.OrderedDict(), []
    for it in items:
        if it["k"] in ("p", "wh"):
            m = re.match(r"^(Main Client|Client|Address|Project|Our Client|Program|Works|Scope of works)\s*[\u2013\-:]\s*(.+)$", plain(it["html"]))
            if m:
                kv.setdefault(m.group(1), m.group(2).strip().rstrip("."))
                continue
        rest.append(it)
    return rest, kv


CASE_LABELS = [("Main Client", "Client type"), ("Client", "Client"), ("Our Client", "Client"), ("Address", "Location"), ("Project", "Project"),
               ("Program", "Programme"), ("Works", "Works")]


def lead_fallback(desc_clean, summary):
    return trim_to(desc_clean if len(desc_clean) >= 40 else summary, 240)


def build_page(name, raw, media, used, all_paths):
    path = "" if name == "home" else name.replace("__", "/")
    pg = parse_page((raw / (name + ".html")).read_text(encoding="utf-8"))
    items = pg["items"]
    cut = hero_split(items)
    tpl = page_template(path)
    top = path.split("/")[0]
    area = tpl == "area"
    town = title_case_slug(path.split("/")[1]) if area else None
    service = D.HUBS[top][0] if (area or path in D.HUBS) else None
    kind = "privacy" if tpl == "privacy" else ("area" if area else "page")
    ctx = Ctx(path or "home", kind, town)
    raw_h1 = find_h1(items)
    h1c = plain(clean_html(html.escape(raw_h1, quote=False), ctx)) if raw_h1 else ""
    h1 = D.H1_OVERRIDE.get(path) or h1c or D.TITLES.get(path) or title_case_slug(path.rsplit("/", 1)[-1])
    src = hero_src(items, cut)
    hk = media.key_for(src) if src else None
    hero_key = (D.AREA_HERO_FIX.get(path) or hk or D.FAMILY_HERO.get(top)) if area else (D.HERO_OVERRIDE.get(path) or hk)
    noimg = path in D.NO_BODY_IMAGES
    body = body_of(pg, cut)
    items = pipeline(body, ctx, h1, media, hero_key, noimg, section_drop=(kind != "privacy"))
    if path == "eicr":
        extra = pipeline(eicr_extra(raw, ctx, media), ctx, h1, media, None, True)
        items = dedupe(fm_insert(items, extra))
    if path in ("sitemap", "blog", "thank-you"):
        items = []
    summary = D.SUMMARY.get(path) or (AREA_SUMMARY[top].format(town=town) if area else h1)
    fb_desc = (summary + " Free quotes. Covering Essex, London and Kent.") if len(summary) < 100 else summary
    seo_desc = clean_desc(pg["desc"], ctx, fb_desc)
    seo_title = clean_title(pg["title"], ctx)
    lead, items = finish(items, "")
    if path in ("blog", "sitemap", "booking", "thank-you"):
        lead = summary
        seo_desc = {"blog": "Electrical news, advice and guides from Con-Fused, electricians covering Essex, London and Kent.",
                    "sitemap": "A list of every page on the Con-Fused website.", "booking": "Book an appointment with Con-Fused online.",
                    "thank-you": "Thanks for getting in touch with Con-Fused."}[path]
    if path == "gallery":
        content = build_gallery(used)
    else:
        content = to_blocks(items, used)
    if not lead:
        lead = lead_fallback(seo_desc, summary)
    if hero_key:
        used.add(hero_key)
    parent = path.rsplit("/", 1)[0] if "/" in path and path.rsplit("/", 1)[0] in all_paths else None
    eyebrow = (D.HUBS[top][1] if (area or path in D.HUBS) else D.EYEBROW.get(path) or
               ("Fire & security" if top == "fire-and-security" else "Electrical" if top == "electrical" else ""))
    return {
        "path": path, "parent": parent, "slug": path.rsplit("/", 1)[-1] or "home", "title": D.TITLES.get(path, h1), "template": tpl,
        "h1": h1, "eyebrow": eyebrow, "lead": trim_to(lead, 240), "summary": trim_to(summary, 140), "seo_title": seo_title,
        "seo_desc": seo_desc, "noindex": path == "thank-you", "hero_image": hero_key, "content": content, "town": town, "service": service,
    }


def build_post(slug, raw, media, used, meta):
    pg = parse_page((raw / (slug + ".html")).read_text(encoding="utf-8"))
    items = pg["items"]
    cut = hero_split(items)
    ctx = Ctx(slug, "post", None)
    title = html.unescape(meta["title"]["rendered"])
    t2 = plain(clean_html(html.escape(title, quote=False), ctx))
    title = t2 or title
    src = hero_src(items, cut)
    feat = media.key_for(src) if src else None
    if not feat:
        feat = D.POST_FEATURED.get(slug) if hasattr(D, "POST_FEATURED") else None
    body = body_of(pg, cut)
    items = pipeline(body, ctx, title, media, feat, False, section_drop=False)
    items = fix_levels(items)
    first = next((plain(i["html"]) for i in items if i["k"] == "p"), "")
    content = to_blocks(items, used)
    if feat:
        used.add(feat)
    desc = clean_desc(pg["desc"], ctx, trim_to(first, 160) or title)
    return {"slug": slug, "title": title, "date": meta["date"][:10], "seo_title": clean_title(pg["title"], ctx), "seo_desc": desc,
            "excerpt": trim_to(first, 160) or desc, "featured": feat, "content": content}


def build_location(name, raw, media, used):
    slug = name.split("__", 1)[1]
    town = title_case_slug(slug.replace("electrician-", "", 1))
    pg = parse_page((raw / (name + ".html")).read_text(encoding="utf-8"))
    items = pg["items"]
    cut = hero_split(items)
    ctx = Ctx("locations/" + slug, "location", town)
    h1 = find_h1(items) or "Electrician " + town
    src = hero_src(items, cut)
    feat = media.key_for(src) if src else None
    items = pipeline(body_of(pg, cut), ctx, h1, media, feat, False, section_drop=False)
    summary = "Domestic and commercial electricians in %s, with 24/7 emergency call-outs." % town
    lead, items = finish(items, "")
    content = to_blocks(items, used)
    seo_desc = clean_desc(pg["desc"], ctx, summary + " Free quotes.")
    if feat:
        used.add(feat)
    return {"slug": slug, "title": h1, "town": town, "seo_title": clean_title(pg["title"], ctx), "seo_desc": seo_desc,
            "lead": trim_to(lead or lead_fallback(seo_desc, summary), 240), "summary": trim_to(summary, 140), "featured": feat, "content": content}


def build_case(name, raw, media, used):
    slug = name.split("__", 1)[1]
    sector, place = CASE_META[slug]
    pg = parse_page((raw / (name + ".html")).read_text(encoding="utf-8"))
    items = pg["items"]
    cut = hero_split(items)
    ctx = Ctx("case_study/" + slug, "case_study", None)
    raw_title = find_h1(items)
    title = re.sub(r"^Case Study:?\s*", "", raw_title).strip() or raw_title
    src = hero_src(items, cut)
    feat = media.key_for(src) if src else None
    body, kv = case_content(body_of(pg, cut), ctx)
    items = pipeline(body, ctx, title, media, feat, False, section_drop=False)
    items = fix_levels(items)
    facts = []
    seen_vals = set()
    for lab, out in CASE_LABELS:
        v = kv.get(lab)
        if lab in ("Address", "Project"):
            continue
        if v and v.lower() not in seen_vals:
            seen_vals.add(v.lower())
            facts.append("<strong>%s:</strong> %s" % (out, html.escape(v, quote=False)))
    facts.insert(1 if facts else 0, "<strong>Location:</strong> %s" % html.escape(place, quote=False))
    facts.insert(2 if len(facts) > 1 else len(facts), "<strong>Sector:</strong> %s" % sector)
    scope = kv.get("Scope of works")
    lead = ""
    if scope:
        lead = plain(clean_html(html.escape(scope, quote=False), ctx))
        lead = (lead[0].upper() + lead[1:]) if lead else ""
        if lead and not lead.endswith("."):
            lead += "."
    if not lead:
        lead, items = finish(items, "")
    else:
        items = drop_orphan_headings(fix_levels(items))
    fact_items = [{"k": "ul", "items": facts}] if kv else []
    content = to_blocks(fact_items + items, used)
    if feat:
        used.add(feat)
    summary = lead or ("%s project in %s." % (sector, place))
    seo_desc = clean_desc(pg["desc"], ctx, summary)
    return {"slug": slug, "title": title, "seo_title": clean_title(pg["title"], ctx), "seo_desc": seo_desc, "lead": trim_to(lead, 240),
            "summary": trim_to(summary, 140), "sector": sector, "place": place, "featured": feat, "content": content}


def build_all(raw_dir):
    raw = pathlib.Path(raw_dir)
    media = MediaIndex(raw)
    used = set()
    names = sorted(p.stem for p in raw.glob("*.html"))
    posts_meta = {x["slug"]: x for x in json.loads((raw / "posts_list.json").read_text(encoding="utf-8"))}
    page_names = [n for n in names if not n.startswith(("locations__", "case_study__")) and n not in POST_SLUGS and n not in SKIP_FILES]
    all_paths = {"" if n == "home" else n.replace("__", "/") for n in page_names}
    pages = [build_page(n, raw, media, used, all_paths) for n in page_names]
    posts = [build_post(s, raw, media, used, posts_meta[s]) for s in POST_SLUGS]
    posts.sort(key=lambda x: x["date"], reverse=True)
    locs = [build_location(n, raw, media, used) for n in names if n.startswith("locations__") and n not in SKIP_FILES]
    cases = [build_case(n, raw, media, used) for n in names if n.startswith("case_study__")]
    return {"pages": pages, "posts": posts, "locations": locs, "case_studies": cases}, media, used


# --------------------------------------------------------------------------------------
# media files
# --------------------------------------------------------------------------------------
REQUIRED_KEYS = ["hero-vans", "emergency-electrician", "rewiring", "consumer-unit", "eicr-testing", "ev-charger", "fire-protection",
                 "emergency-lighting", "security", "commercial", "pat-testing"]


def write_media(media, keys, out_dir):
    from PIL import Image, ImageOps
    out_dir = pathlib.Path(out_dir)
    out_dir.mkdir(parents=True, exist_ok=True)
    for old in out_dir.glob("*"):
        old.unlink()
    meta, problems = {}, []
    for key in sorted(keys):
        src = media.sources.get(key)
        if src is None or not src.exists():
            problems.append("missing source for %s (%s)" % (key, D.MEDIA[key][0]))
            continue
        with Image.open(src) as im:
            im = ImageOps.exif_transpose(im)
            im.load()
            if im.mode not in ("RGB", "RGBA"):
                im = im.convert("RGBA" if "transparency" in im.info or im.mode in ("LA", "PA") else "RGB")
            w, h = im.size
            if max(w, h) > 1600:
                f = 1600 / max(w, h)
                im = im.resize((round(w * f), round(h * f)), Image.LANCZOS)
            w, h = im.size
            fn = key + ".webp"
            im.save(out_dir / fn, "WEBP", quality=80, method=6)
        if w < 600:
            problems.append("narrow image kept (%dpx): %s" % (w, key))
        _, title, alt = D.MEDIA[key]
        assert len(alt) <= 125, (key, len(alt))
        meta[key] = {"file": fn, "alt": alt, "title": title, "caption": "", "width": w, "height": h}
    svg = (IMAGES_DIR / "Con-fused-logo-1.svg").read_bytes()
    (out_dir / "logo.svg").write_bytes(svg)
    m = re.search(rb'viewBox="0 0 (\d+(?:\.\d+)?) (\d+(?:\.\d+)?)"', svg)
    meta["logo"] = {"file": "logo.svg", "alt": "Con-Fused Installations Ltd", "title": "Con-Fused logo", "caption": "",
                    "width": int(float(m.group(1))) if m else 244, "height": int(float(m.group(2))) if m else 105}
    return meta, problems


def read_redirects():
    out = []
    for line in (DOCS_DIR / "redirects.csv").read_text(encoding="utf-8").splitlines():
        if not line.strip() or line.startswith("#") or line.startswith("old_path"):
            continue
        row = next(csv.reader([line]))
        if row[0].startswith("http") or row[1].startswith("http") or "(.*)" in row[0]:
            continue
        out.append({"from": row[0], "to": row[1]})
    return out


# --------------------------------------------------------------------------------------
# QA + outputs
# --------------------------------------------------------------------------------------
def qa(data, meta):
    errs = []
    paths = {p["path"] for p in data["pages"]}
    for p in data["pages"]:
        if p["parent"] is not None and p["parent"] not in paths:
            errs.append("parent unresolved: %s -> %s" % (p["path"], p["parent"]))
    def recs():
        for kind in ("pages", "posts", "locations", "case_studies"):
            for r in data[kind]:
                yield kind, r
    internal = collections.Counter()
    for kind, r in recs():
        c = r["content"]
        who = "%s:%s" % (kind, r.get("path", r.get("slug")))
        for k in set(re.findall(r"\{\{media(?:id)?:([a-z0-9-]+)\}\}", c)):
            if k not in meta:
                errs.append("media key unresolved in %s: %s" % (who, k))
        for fld in ("hero_image", "featured"):
            if r.get(fld) and r[fld] not in meta:
                errs.append("%s unresolved in %s: %s" % (fld, who, r[fld]))
        blob = json.dumps(r, ensure_ascii=False)
        if "0808" in blob:
            errs.append("literal 0808 in " + who)
        if re.search(r"info@con-fused", blob, re.I):
            errs.append("literal email in " + who)
        if re.search(r"https?://(?:www\.)?con-fused\.co\.uk", blob):
            errs.append("absolute con-fused URL in " + who)
        if re.search(r"<h1[\s>]", c):
            errs.append("h1 in content of " + who)
        opens = re.findall(r"<!-- wp:([a-z0-9/-]+)(?: \{.*?\})? -->", c)
        closes = re.findall(r"<!-- /wp:([a-z0-9/-]+) -->", c)
        if collections.Counter(opens) != collections.Counter(closes):
            errs.append("unbalanced blocks in " + who)
        for pat in re.findall(r'href="(/[^"#?]*)"', c):
            internal[pat] += 1
        for fld, mx in (("lead", 240), ("summary", 140), ("seo_desc", 160), ("excerpt", 160)):
            if fld in r and r[fld] and len(r[fld]) > mx:
                errs.append("%s too long in %s (%d)" % (fld, who, len(r[fld])))
        for fld in ("seo_title", "seo_desc"):
            if fld in r and not r[fld]:
                errs.append("%s empty in %s" % (fld, who))
    known = {"/" + p["path"] + "/" for p in data["pages"] if p["path"]} | {"/"}
    known |= {"/locations/%s/" % l["slug"] for l in data["locations"]} | {"/case_study/%s/" % c["slug"] for c in data["case_studies"]}
    known |= {"/%s/" % p["slug"] for p in data["posts"]}
    broken = sorted((u, n) for u, n in internal.items() if u not in known and not u.startswith("/wp-content"))
    return errs, broken


def dump_text(data, out_dir):
    out = pathlib.Path(out_dir)
    out.mkdir(parents=True, exist_ok=True)
    for kind in ("pages", "posts", "locations", "case_studies"):
        for r in data[kind]:
            nm = kind + "__" + (r.get("path") or r.get("slug") or "home").replace("/", "__")
            head = ["%s: %s" % (k, r[k]) for k in r if k != "content"]
            (out / (nm + ".txt")).write_text("\n".join(head) + "\n\n" + r["content"] + "\n", encoding="utf-8")


VERIFY_STATIC = [
    ("All prices, price ranges and per-item costs were removed (rewiring, PAT per item, EV charger, EPC, hourly rates, pricing cards).",
     "Client to supply current prices before any are re-added."),
    ("NSI approved / OZEV authorised / 'fully accredited' EPC assessors / NAPIT / STROMA / Master Electrician claims were removed.",
     "Re-add only with proof of the accreditation."),
    ("'Over a decade', 'decades', 'years of experience' and customer-volume claims were removed (company number 10691425 was incorporated in 2017).",
     "Client to confirm a safe wording and founding date."),
    ("Response promises ('within 24/48 hours', 'same-day report', 'fast turnaround') were removed.", "Client to confirm what can be promised."),
    ("Unsourced statistics and design tiles (20% of fires, 100% insurance requirement, 90% of fire hazards, 12,500 residential fires) were removed.",
     "Re-add only with a named source."),
    ("'5.0 Star Rated' headings and review scores were removed (also TrustATrader / Checkatrade / 279 reviews).", "Needs verified, current review data."),
    ("EV charger '3 year warranty' and 'manufacturer approved' wording was kept as written on the live site.", "Client to confirm it is accurate."),
    ("HSE statistic about portable appliances ('25% of electrical accidents') was kept as written.", "Client to confirm the source."),
    ("Case-study client names (Zimmo Construction Limited, Brentwood Construction Limited, Zain Global, British Offsite, Judds Folly Hotel, SEGRO Park, Bourn Quarter) were kept.",
     "Client to confirm they may be named."),
    ("Case study 'Electrical Installation Brentwood Pai and Mash Shop' showed Address 'Dartford' and Project 'Residential' (copy-paste error).",
     "Replaced with Brentwood / Hospitality; client to confirm."),
    ("Phone numbers: live site showed 0808 253 0071 and 0808 175 7156 (likely call tracking); the brief has 0808 196 0615 and 0808 304 4060.",
     "All numbers were replaced by the {{phone}} token; client to choose the number."),
    ("Several photos are stock images (iStock*, 'Why-... / What-...' illustrations).", "Client to confirm licences, or replace with their own photos."),
    ("Privacy policy was kept verbatim; it lists Google Analytics, AdWords, DoubleClick, call tracking and social trackers.",
     "Re-check against the trackers actually used in Phase 5 (analytics, cookie consent)."),
    ("Hub pages /epc/, /ev-charger-installation/, /fire-alarm-installation/, /commercial-electricians/, /fixed-wire-testing/ and /electricians/ have no body copy on the live site (the last had lorem ipsum). They carry a short intro taken from the meta description and the theme lists their area pages.",
     "Client to supply hub copy if wanted."),
    ("Internal links that pointed at URLs that do not exist (/24-7-emergency-callouts/, /safety/pat-testing/, /safety/safety-inspections/, /electrical/safety-inspections/, /fire-protection/, /eicr/chelmsford/) were re-pointed to the nearest real page.",
     "Check the choices."),
    ("The live /fixed-wire-testing/london/ page used an EV-charger photo as its hero; the fixed wire testing photo is used instead.", "None."),
    ("The three redesigned pages (fixed wire testing, electrical safety inspections, landlord certificate) describe features such as digital certificates, cloud-stored PDFs, tenant coordination, 5-year reminders and fixed remedial quotes. They were kept as on the live site.",
     "Client to confirm each is a real service."),
    ("Eight blog posts were kept (the five duplicate case-study posts are 301 redirects; the shadowed EICR post was merged into /eicr/).", "None."),
    ("Case-study and location pages mention third parties and places as on the live site.", "Spot-check before launch."),
]


def write_copy_review(path, data):
    groups = collections.OrderedDict()
    for page, orig, why, new in LOG.rows:
        key = (why, norm_for_log(orig), new and norm_for_log(new))
        g = groups.setdefault(key, {"pages": [], "orig": orig, "new": new})
        if page not in g["pages"]:
            g["pages"].append(page)
    by_reason = collections.OrderedDict()
    for (why, _o, _n), g in groups.items():
        by_reason.setdefault(why, []).append(g)

    def cell(s):
        return (s or "").replace("|", "\\|").replace("\n", " ")

    def pg(ps):
        ps = ["/" + (x if x else "") + "/" if x not in ("home",) else "/" for x in ps]
        shown = ", ".join("`%s`" % x for x in ps[:4])
        return shown + (" +%d more" % (len(ps) - 4) if len(ps) > 4 else "")

    L = ["<!-- abdullah fayyaz -->", "# Copy review: what was removed or softened", "",
         "Generated by `scripts/build_content.py`. The new site's copy was taken from the live site and trimmed to the claims in CLAUDE.md. "
         "Nothing was added or invented. Each row is one sentence (identical sentences on many pages are grouped; the town name is shown as TOWN).", "",
         "Totals: %d sentence changes in %d groups." % (sum(len(g["pages"]) for gs in by_reason.values() for g in gs), len(groups)), ""]
    L += ["## Needs client verification", ""]
    for what, todo in VERIFY_STATIC:
        L.append("- %s %s" % (what, todo))
    L.append("")
    for why, gs in by_reason.items():
        L += ["## " + why.split(".")[0] if len(why) < 90 else "## " + why[:80] + "...", "", why, "", "| Pages | Original | Now |", "|---|---|---|"]
        for g in gs:
            L.append("| %s | %s | %s |" % (pg(g["pages"]), cell(g["orig"]), cell(g["new"]) if g["new"] else "removed"))
        L.append("")
    pathlib.Path(path).write_text("\n".join(L), encoding="utf-8")


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--raw", required=True)
    ap.add_argument("--dump")
    ap.add_argument("--write", action="store_true")
    a = ap.parse_args()
    data, media, used = build_all(a.raw)
    keys = set(used) | set(REQUIRED_KEYS)
    meta_keys = {k for k in keys if k in D.MEDIA}
    errs_qa, broken = qa(data, {k: 1 for k in D.MEDIA} | {"logo": 1})
    print("pages %d (area %d) posts %d locations %d case_studies %d" % (
        len(data["pages"]), sum(p["template"] == "area" for p in data["pages"]), len(data["posts"]), len(data["locations"]), len(data["case_studies"])))
    print("media keys used: %d" % len(meta_keys))
    print("alias report:", len(media.report), "(see below)")
    for l in media.report:
        print("   ", l)
    print("body images with no curated key (dropped):")
    for p, f in sorted(MISSING_IMG):
        print("   ", p, f)
    print("QA errors:", len(errs_qa))
    for e in errs_qa:
        print("   ", e)
    print("internal links to unknown paths:", broken)
    if a.dump:
        dump_text(data, a.dump)
    if a.write:
        meta, problems = write_media(media, meta_keys, DATA_DIR / "media")
        for pr in problems:
            print("media:", pr)
        errs2, _ = qa(data, meta)
        (DATA_DIR).mkdir(parents=True, exist_ok=True)
        (DATA_DIR / "content.json").write_text(json.dumps(data, ensure_ascii=False, indent=1), encoding="utf-8")
        (DATA_DIR / "media.json").write_text(json.dumps(meta, ensure_ascii=False, indent=1), encoding="utf-8")
        (DATA_DIR / "redirects.json").write_text(json.dumps(read_redirects(), ensure_ascii=False, indent=1), encoding="utf-8")
        write_copy_review(DOCS_DIR / "copy-review.md", data)
        print("written. media files: %d, QA errors after media: %d" % (len(meta), len(errs2)))


if __name__ == "__main__":
    main()
