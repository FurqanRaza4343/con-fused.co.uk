#!/usr/bin/env python3
# abdullah fayyaz
"""One-off data pass over theme/confused/data/content.json (idempotent, safe to re-run).

  1. Tidies FAQ questions (sentence case, doubled words) on every item that has `faqs`.
  2. Adds home-page FAQs (written only from facts already published on the live site).
  3. Adds the /faq/ page: every unique FAQ, grouped by topic, location-specific duplicates left out.
  4. Puts the client's own site photos into heroes and on top of the gallery.
  5. Adds a short third-party-content note to the privacy policy.

Run after scripts/extract_faqs.py:   python scripts/enrich_content.py
"""
import json
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
DATA = ROOT / "theme" / "confused" / "data" / "content.json"
KEEP_UPPER = {"EICR", "PAT", "EPC", "EV", "NICEIC", "UK", "C1", "C2", "C3", "FI", "EAWR", "I", "I'M", "LED", "RCD", "AC", "DC", "CCTV"}
KEEP_CAP = {"Con-Fused", "Essex", "London", "Kent", "England", "Benfleet"}


def sentence_case(q):
    words = q.split(" ")
    letters = [w for w in words if w[:1].isalpha()]
    if len(letters) < 3:
        return q
    caps = sum(1 for w in letters if w[0].isupper())
    if caps / len(letters) < 0.6:
        return q  # already sentence case
    out = []
    for i, w in enumerate(words):
        core = re.sub(r"[^\w'’-]", "", w)
        if core.upper() in KEEP_UPPER or core in KEEP_CAP:
            out.append(w)
        elif i == 0:
            out.append(w[:1].upper() + w[1:].lower())
        else:
            out.append(w.lower())
    return " ".join(out)


DOUBLES = [
    (r"\bqualified, experienced, and qualified\b", "qualified and experienced"),
    (r"\bqualified and qualified\b", "qualified"),
    (r"\bqualified, and qualified\b", "qualified"),
    (r"\b(\w+) \1\b", r"\1"),
]


def fix_text(t):
    for pat, rep in DOUBLES:
        t = re.sub(pat, rep, t)
    return t


# Scraped PAT answers that contradict each other or overstate the law (the brief says: never call PAT testing mandatory).
DROP = {
    "what is the legal penalty for not meeting the quality of appliances", "who is answerable for the quality of electrical appliances",
    "am i eligible for pat testing", "who needs to have their appliances pat tested", "how long is a pat test certificate valid",
    "what should be the frequency of conducting pat testing for a commercial company", "what happens if you dont do the pat test",
    "who is responsible for pat testing", "how often do my electrical appliances need testing", "how often should i test electrical appliances",
    "how often should i get pat testing done", "is pat testing service essential for home electrical appliances",
    "how much does pat testing cost", "what is the average cost for pat testing", "how long does a pat test last",
    "are your services insured", "is your company insured", "is your company niceicapproved", "are you an insured service",
    "are you providing emergency electrical services", "how can i request an estimate for my electrical project",
    "what if i cannot pay the total service charges at once", "can i pay your service charges in installments",
    "what if i am having an electrical issue in the middle of the night", "is the electrician fully qualified",
    "how long is an energy performance certificate epc valid", "what is the validity of the electrical safety certificate",
    "how much duration is required to conduct eicr testing", "how long does an eicr take to finish", "who can issue an eicr report",
    "what is the validity of the eicr report",
}
RENAME = {"is this certificate legally required": "Is a landlord electrical safety certificate legally required?"}
PAT_HUB = ["Is PAT testing a legal requirement?", "How often should appliances be PAT tested?", "Does a PAT test certificate expire?",
           "What happens if an appliance fails the PAT test?", "Can I perform PAT testing myself?"]
REPLACE = {
    "is pat testing a legal requirement": "<p>No. There is no law that says appliances must be PAT tested. Employers do have a legal duty to keep electrical equipment safe (the Electricity at Work Regulations 1989), and regular inspection and testing is a common way to show that duty is being met.</p>",
    "is pat testing required by law": "<p>No. There is no law that says appliances must be PAT tested. Employers do have a legal duty to keep electrical equipment safe (the Electricity at Work Regulations 1989), and regular inspection and testing is a common way to show that duty is being met.</p>",
    "how often should appliances be pat tested": "<p>There is no fixed interval in law. It depends on the type of appliance, how it is used and where, so hand-held and heavily used equipment is checked more often than a desk lamp. We will recommend a sensible interval for your premises.</p>",
    "can i perform pat testing myself": "<p>Testing has to be done by a competent person: someone with the right training, a calibrated tester and the knowledge to read the results. Many businesses use a qualified contractor for that reason.</p>",
}
PAT_EXTRA = [
    {"q": "Does a PAT test certificate expire?", "a": "<p>There is no set expiry date. A PAT test records the condition of an appliance on the day it was tested, and the retest interval is set by the risk, not by the certificate.</p>"},
    {"q": "Is PAT testing needed for home appliances?", "a": "<p>It is not a legal requirement for the appliances in your own home, but testing is a sensible way to spot faults early and keep appliances in safe working order. Landlords often have the appliances they supply tested.</p>"},
    {"q": "How much does PAT testing cost?", "a": "<p>It depends on how many appliances need testing, the type of equipment and where the premises are. Tell us roughly what you have and we will give you a free quote.</p>"},
]

HOME_FAQS = [
    {"q": "Are you fully insured and NICEIC approved?",
     "a": "<p>Yes. Con-Fused is fully insured and NICEIC approved, and our electricians, fire and security engineers are directly employed by us.</p>"},
    {"q": "Do you offer an emergency electrician service?",
     "a": "<p>Yes. Our certified electricians offer a 24/7 service that includes emergency call-outs for the most urgent situations. Call <a href=\"tel:{{phone_link}}\">{{phone}}</a> at any hour.</p>"},
    {"q": "How do I get a quote?",
     "a": "<p>Call us on {{phone}}, email {{email}} or send the quote form. Quotes are free with no obligation, and we agree a fixed rate before we start.</p>"},
    {"q": "Can I pay in instalments?",
     "a": "<p>On larger jobs we can arrange phased (instalment) payments. Tell us about the work when you get in touch and we will talk it through.</p>"},
    {"q": "Is your work guaranteed?",
     "a": "<p>Yes. Our work comes with a 12-month warranty on parts and labour.</p>"},
    {"q": "Do landlords need an EICR?",
     "a": "<p>Yes. Since June 2020, landlords in England must make sure the electrical installation in a privately rented home is inspected and tested at least every 5 years, and give tenants a copy of the report. We carry out the inspection and can quote for any remedial work it finds.</p>"},
    {"q": "Which areas do you cover?",
     "a": "<p>We are based in Benfleet, Essex, and cover Essex, London and Kent for domestic and commercial customers. See the Areas page for the towns we work in, or call and ask.</p>"},
]

GROUPS = [
    ("About Con-Fused", None),
    ("EICR, inspections and landlords", ("eicr", "electrical/fixed-wire-testing", "electrical/electrical-safety-inspections", "electrical/landlord", "fixed-wire-testing")),
    ("PAT testing", ("pat-testing",)),
    ("EPC certificates", ("epc",)),
    ("Emergency electricians", ("electricians",)),
    ("Wiring and rewiring", ("electrical-wiring", "rewiring")),
    ("Commercial electrical work", ("commercial-electricians",)),
    ("EV chargers", ("ev-charger-installation",)),
    ("Fire alarms and smoke detectors", ("fire-alarm-installation",)),
]


def group_of(path):
    if path.startswith("domestic-electrical-services"):
        return GROUPS[0][0]
    for name, prefixes in GROUPS:
        if prefixes and any(path == p or path.startswith(p + "/") or path.startswith(p) for p in prefixes):
            return name
    return "About Con-Fused"


def norm(q):
    return re.sub(r"[^a-z0-9 ]", "", q.lower()).strip()


STOP = set("a an the is are do does did i my me you your we our to of for in on at be it its this that can will what how who which when where if or and with by as from not have has had".split())


def toks(q):
    return {w for w in norm(q).split() if w not in STOP}


def similar(a, b):
    ta, tb = toks(a), toks(b)
    if not ta or not tb:
        return False
    return len(ta & tb) / len(ta | tb) >= 0.6


def main():
    data = json.loads(DATA.read_text(encoding="utf-8"))
    pages = data["pages"]
    town_names = {p["town"] for p in pages if p.get("town")} | {l["town"] for l in data.get("locations", []) if l.get("town")}

    # 1. tidy every FAQ on every item
    for kind in ("pages", "posts", "locations", "case_studies"):
        for it in data.get(kind, []):
            keep = []
            for f in it.get("faqs", []) or []:
                f["q"] = fix_text(sentence_case(f["q"].strip())).replace("a Landlord electrical", "a landlord electrical")
                for t in town_names:
                    f["q"] = re.sub(r"\b" + re.escape(t) + r"\b", t, f["q"], flags=re.I)
                if norm(f["q"]) in RENAME:
                    f["q"] = RENAME[norm(f["q"])]
                f["a"] = fix_text(f["a"])
                n = norm(f["q"])
                if n in REPLACE:
                    f["a"] = REPLACE[n]
                if n in DROP and not (n == "how much does pat testing cost" and f["a"].startswith("<p>It depends")):
                    # page-level PAT pages keep one clean cost answer (added below)
                    continue
                keep.append(f)
            if it.get("faqs") is not None:
                it["faqs"] = keep

    towns = set()
    for p in pages:
        if p.get("town"):
            towns.add(p["town"].lower())
    for l in data.get("locations", []):
        if l.get("town"):
            towns.add(l["town"].lower())
    towns |= {"london", "essex", "kent"}

    pool = {}
    for p in pages:
        for f in p.get("faqs", []) or []:
            pool.setdefault(norm(f["q"]), f)
    for f in PAT_EXTRA:
        pool.setdefault(norm(f["q"]), f)
    pool[norm("Is PAT testing a legal requirement?")] = {"q": "Is PAT testing a legal requirement?", "a": REPLACE["is pat testing a legal requirement"]}
    for p in pages:
        if p["path"] in ("pat-testing", "electrical/pat-testing"):
            p["faqs"] = [dict(pool[norm(q)]) for q in PAT_HUB if norm(q) in pool]
    home = next(p for p in pages if p["path"] == "")
    home["faqs"] = HOME_FAQS

    # 3. /faq/ page
    seen, grouped = set(), []
    for q in HOME_FAQS:
        seen.add(norm(q["q"]))
        grouped.append({"q": q["q"], "a": q["a"], "g": GROUPS[0][0]})
    for p in pages:
        if p["path"] in ("", "faq") or not p.get("faqs"):
            continue
        g = group_of(p["path"])
        for f in p["faqs"]:
            n = norm(f["q"])
            if n in seen or any(similar(f["q"], x["q"]) for x in grouped) or any(re.search(r"\b" + re.escape(t) + r"\b", f["q"].lower()) for t in towns):
                continue
            seen.add(n)
            grouped.append({"q": f["q"], "a": f["a"], "g": g})
    for f in PAT_EXTRA:
        if not any(similar(f["q"], x["q"]) for x in grouped):
            grouped.append({"q": f["q"], "a": f["a"], "g": "PAT testing"})
    order = {name: i for i, (name, _) in enumerate(GROUPS)}
    grouped.sort(key=lambda f: order[f["g"]])
    faq_page = {
        "path": "faq", "parent": None, "slug": "faq", "title": "FAQs", "template": "faq",
        "h1": "Frequently asked questions", "eyebrow": "Help and advice",
        "lead": "Straight answers on EICRs, PAT testing, emergency call-outs, rewiring, EV chargers and more. Cannot find yours? Call {{phone}} and ask.",
        "summary": "Answers to common questions about electrical safety testing, emergency electricians, rewiring and more.",
        "seo_title": "Electrician FAQs: EICR, PAT Testing, Rewiring and More | Con-Fused",
        "seo_desc": "Answers to common electrical questions: EICR for landlords, PAT testing, emergency electricians, rewiring, EV chargers and fire alarms. Con-Fused, Essex, London and Kent.",
        "noindex": False, "hero_image": "site-extension-conduit", "content": "", "town": None, "service": None, "faqs": grouped,
    }
    pages[:] = [p for p in pages if p["path"] != "faq"]
    pages.append(faq_page)

    # 4. photos
    def page(path):
        return next(p for p in pages if p["path"] == path)

    page("about")["hero_image"] = "site-cable-pull-beam"
    page("electrical/electrical-re-wiring")["hero_image"] = "site-cable-run-joists"
    page("electrical/electrical-alterations")["hero_image"] = "site-extension-conduit"

    g = page("gallery")
    marker = "<!-- cf:onsite -->"
    if marker not in g["content"]:
        items = [
            ("site-cable-labelling", "Electrician labelling cable ends with a marker at a brick wall during a first-fix installation"),
            ("site-back-box-fixing", "Electrician fixing a back box to a blockwork wall while the cable drops are prepared"),
            ("site-cable-run-joists", "Electrician running cable along ceiling joists above a blockwork wall in an extension"),
            ("site-extension-conduit", "Electrician pulling conduit and cable across an extension with roof lights and bi-fold doors"),
            ("site-cable-pull-beam", "Con-Fused engineer in a company T-shirt pulling cables above a steel beam in a brick-walled room"),
        ]
        imgs = "\n\n".join(
            '<!-- wp:image {"id":{{mediaid:%s}},"sizeSlug":"large","linkDestination":"none"} -->\n'
            '<figure class="wp-block-image size-large"><img src="{{media:%s}}" alt="%s" class="wp-image-{{mediaid:%s}}"/></figure>\n'
            '<!-- /wp:image -->' % (k, k, a, k) for k, a in items)
        block = (
            marker + "\n"
            '<!-- wp:heading {"level":2} -->\n<h2 class="wp-block-heading">On site with our engineers</h2>\n<!-- /wp:heading -->\n\n'
            '<!-- wp:paragraph -->\n<p>Recent first-fix work from our own jobs: cable runs, back boxes and containment going in before the plaster.</p>\n<!-- /wp:paragraph -->\n\n'
            '<!-- wp:gallery {"linkTo":"none"} -->\n<figure class="wp-block-gallery has-nested-images columns-default is-cropped">' + imgs +
            '</figure>\n<!-- /wp:gallery -->\n\n')
        g["content"] = block + g["content"]

    # 5. privacy note
    pp = page("privacy-policy")
    note = "<!-- cf:reviews-note -->"
    if note not in pp["content"]:
        pp["content"] += (
            "\n\n" + note + "\n"
            '<!-- wp:heading {"level":2} -->\n<h2 class="wp-block-heading">Customer reviews on this website</h2>\n<!-- /wp:heading -->\n\n'
            '<!-- wp:paragraph -->\n<p>Our customer reviews are shown by a third-party review service (ReputationHub, part of the LeadConnector platform) in a frame on the page. '
            'When the reviews load, that service may set its own cookies or collect technical information such as your IP address, under its own privacy policy. '
            'The reviews are loaded only when you scroll to them.</p>\n<!-- /wp:paragraph -->\n')

    DATA.write_text(json.dumps(data, ensure_ascii=False, indent=1), encoding="utf-8")
    n_items = sum(1 for k in ("pages", "posts") for it in data.get(k, []) if it.get("faqs"))
    print(f"faq page: {len(grouped)} unique questions in {len({f['g'] for f in grouped})} groups; {n_items} items carry FAQs")
    return 0


if __name__ == "__main__":
    sys.exit(main())
