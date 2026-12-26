#!/usr/bin/env python3
# abdullah fayyaz
"""Turn the flat "FAQs" blocks in theme/confused/data/content.json into a structured `faqs` list.

Before: <h2>Frequently Asked Questions</h2><h3>Question</h3><p>Answer</p> ... inside `content`.
After:  page["faqs"] = [{"q": "...", "a": "<p>...</p>"}], and those blocks are removed from `content`.

Run with the Python that has no special deps:  python scripts/extract_faqs.py
Idempotent: pages that already have `faqs` are skipped. A backup is written next to the data file once.
"""
import json
import re
import shutil
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
DATA = ROOT / "theme" / "confused" / "data" / "content.json"

BLOCK = re.compile(r"<!-- wp:(\S+?)(?: (\{.*?\}))? -->(.*?)<!-- /wp:\1 -->", re.S)
FAQ_TITLE = re.compile(r"^(faqs?|frequently asked questions)(\s*\(faqs?\))?\s*:?$", re.I)
CTA_TITLE = re.compile(r"^(book|get|contact|call|request|speak|ready)\b", re.I)


def text_of(html):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", "", html)).strip()


def heading_level(b):
    m = re.match(r"\s*<h([1-6])", b.group(3))
    return int(m.group(1)) if b.group(1) == "heading" and m else 0


def extract(content):
    """Return (new_content, faqs). faqs is [] when no FAQ section is found."""
    blocks = list(BLOCK.finditer(content))
    start = None
    for i, b in enumerate(blocks):
        lvl = heading_level(b)
        if lvl in (2, 3) and FAQ_TITLE.match(text_of(b.group(3))):
            start = i
            break
    if start is None:
        return content, []

    faqs, cur, intro_done = [], None, False
    end = start
    for j in range(start + 1, len(blocks)):
        b = blocks[j]
        lvl = heading_level(b)
        if lvl == 3:
            if cur:
                faqs.append(cur)
            cur = {"q": text_of(b.group(3)), "a": ""}
            end = j
        elif lvl in (1, 2):
            break
        elif cur is not None:
            cur["a"] += re.sub(r"<!--.*?-->", "", b.group(0), flags=re.S).strip() + "\n"
            end = j
        else:
            # intro paragraph between the FAQ heading and the first question: dropped
            end = j
    if cur:
        faqs.append(cur)
    if not faqs:
        return content, []

    cut_to = blocks[end].end()
    # a closing "Book your ... today" CTA directly after the FAQs is redundant with the page CTA band
    if end + 1 < len(blocks) and heading_level(blocks[end + 1]) == 2 and CTA_TITLE.match(text_of(blocks[end + 1].group(3))):
        cut_to = blocks[end + 1].end()
        if end + 2 < len(blocks) and blocks[end + 2].group(1) == "paragraph":
            cut_to = blocks[end + 2].end()
    new = content[: blocks[start].start()].rstrip() + "\n\n" + content[cut_to:].lstrip()
    for f in faqs:
        f["a"] = f["a"].strip()
    return new.strip() + "\n", faqs


def main():
    data = json.loads(DATA.read_text(encoding="utf-8"))
    bak = ROOT / "scripts" / "content.json.pre-faq.bak"  # kept outside the theme so it is not shipped
    if not bak.exists():
        shutil.copy(DATA, bak)
    pages = total = 0
    for kind in ("pages", "posts", "locations", "case_studies"):
        for item in data.get(kind, []):
            if item.get("faqs"):
                continue
            new, faqs = extract(item.get("content", ""))
            if faqs:
                item["content"] = new
                item["faqs"] = faqs
                pages += 1
                total += len(faqs)
    DATA.write_text(json.dumps(data, ensure_ascii=False, indent=1), encoding="utf-8")
    print(f"{pages} items now carry structured FAQs ({total} questions)")
    return 0


if __name__ == "__main__":
    sys.exit(main())
