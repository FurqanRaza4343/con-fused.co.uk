<!-- abdullah fayyaz -->
# Con-Fused: sitemap aur content audit (Phase 1)

Source: live site `https://con-fused.co.uk/` (read-only scrape, `scripts/fetch_content.py`) + public WP REST API.
Result: **126 URLs**, 240 images, saved in `content/` (file name = URL path, `/` replaced by `__`).

## 1. Kitna content hai
| Type | Count | URL pattern |
|---|---|---|
| Pages | 88 | `/`, `/electrical/...`, `/fire-and-security/...`, hubs + area pages, utility pages |
| Blog posts | 14 | `/{slug}/` (13 in sitemap, 1 hidden, 1 shadowed, neeche dekhein) |
| Locations (CPT `locations`) | 15 | `/locations/electrician-{town}/` |
| Case studies (CPT `case_study`) | 10 | `/case_study/{slug}/` |
| Total unique URLs | 126 | `/eicr/` page aur post same URL hain |

Pehli list (CLAUDE.md) mein sirf ~35 pages thay. Asli site mein **47 "service x area" pages** aur 9 hub pages hain jo wahan nahi thay.

## 2. Service-area families (user decision: template + data se rebuild, same URLs)
| Hub | Area pages | Areas |
|---|---|---|
| `/pat-testing/` | 14 | barnet, bexley, bromley, chelmsford, croydon, ealing, enfield, essex, harlow, harrow, kent, lewisham, london, maidstone |
| `/fire-alarm-installation/` | 9 | colchester, croydon, ealing, essex, harrow, kent, london, maidstone, medway |
| `/epc/` | 6 | bromley, croydon, hackney, hammersmith, harrow, islington |
| `/ev-charger-installation/` | 5 | bexley, camden, colchester, essex, redbridge |
| `/eicr/` | 3 | croydon, essex, harrow |
| `/commercial-electricians/` | 3 | essex, kent, london |
| `/electricians/` (emergency) | 4 | bromley, chelmsford, maidstone, southend |
| `/rewiring/` | 2 | basildon, london |
| `/fixed-wire-testing/` | 1 | london |
| **Total** | **47** | |

Hubs `/epc/`, `/ev-charger-installation/`, `/fire-alarm-installation/`, `/fixed-wire-testing/`, `/commercial-electricians/`,
`/electricians/` sirf ~180-230 words ke hain (area list). Naye build mein inhein mazboot landing pages banayenge.
Area pages ~860-1370 words ke hain aur ek doosre se ~30% hi milte hain (copy-paste nahi), to rewrite karte waqt unique rakhna hai.

## 3. Page inventory (naya template ke hisaab se)
Sab URL **same rahenge** (CLAUDE.md rule). Sirf `docs/redirects.csv` wali rows badlengi.

| Template | Pages (current URL) |
|---|---|
| **Home** | `/` |
| **Service hub** | `/electrical/`, `/fire-and-security/`, `/commercial-work/` |
| **Service** (Electrical) | `/electrical/emergency-electrician/`, `/electrical/commercial-electricians/`, `/electrical/electrical-re-wiring/`, `/electrical/electrical-alterations/`, `/electrical/electrical-wire-replacements/`, `/electrical/electrical-consumer-units/`, `/electrical/ev-chargers/`, `/electrical/fixed-wire-testing/`, `/electrical/electrical-safety-inspections/`, `/electrical/pat-testing/`, `/electrical/landlord-electrical-safety-certificate/` |
| **Service** (Fire & Security) | `/fire-and-security/emergency-lighting/`, `/fire-and-security/fire-protection/`, `/fire-and-security/security/` |
| **Service (SEO landing)** | `/domestic-electrical-services/`, `/electrical-wiring/`, `/commercial-electrical-certificate/`, `/commercial-pat-testing/`, `/commercial-fire-alarm-installation/`, `/home-car-charger/` (post) |
| **Service hub + Service-area** | 9 hubs + 47 area pages (section 2) |
| **Location** (CPT) | 15 `/locations/electrician-{barking, basildon, benfleet, billericay, braintree, brentwood, bromley, chelmsford, colchester, dagenham, ilford, leigh-on-sea, romford, southend}/` (+ duplicate `-2`) |
| **Case study** (CPT) | 10 `/case_study/...` |
| **Blog / advice** | `/blog/` + posts (section 5) |
| **Areas index** | `/areas-covered/` |
| **About / Gallery / Contact** | `/about/`, `/gallery/`, `/contact/` |
| **Utility** | `/privacy-policy/`, `/sitemap/` (HTML sitemap), `/booking/`, `/thank-you/` (noindex), 404 (naya) |

## 4. Proposed navigation
Top bar: logo | **Electrical** (Emergency, Rewiring, Consumer units, Alterations, Wire replacements, EICR & inspections, Landlord certificate, PAT testing, EV chargers) | **Fire & Security** (Emergency lighting, Fire protection, Fire alarms, Security) | **Commercial** | **Areas** | **Projects** | **Advice** | About | Contact | Call button + Get a quote.
Mobile: sticky Call / Quote bar. Footer: services, top areas, company details, reg. no. 10691425.

## 5. Blog / case-study duplicates
- 5 blog posts case studies ki **near-duplicate** hain (71-81% same text):
  `/electrical-installation-braintree/`, `/electrical-installation-cambridge/`, `/electrical-works-at-hotel-in-faversham/`, `/electrical-installation-isle-of-sheppey/`, `/electrical-installation-tottenham/`.
  Proposal: case_study CPT rakhein, posts ko 301 (redirects.csv, status `needs-ok`).
- `/locations/electrician-leigh-on-sea-2/` ka text `/locations/electrician-leigh-on-sea/` se **100% same**: 301.
- `/eicr/`: page (id 4629) aur ek post "Why Choose Con-Fused to Perform your EICR?" (id 3658) ka same URL hai; page jeet raha hai, post ka text kabhi nazar nahi aata. Post ke useful hisse page mein merge honge.
- `/does-my-house-need-rewiring/`: live aur indexable hai lekin sitemap mein nahi, aur uska canonical galti se `/top-5-tips-for-choosing-a-good-electrician/` par hai. Naye site par apna URL + sahi canonical.
- `/electrical/landlord-electrical-safety-certificate/`: live hai, sitemap mein nahi, canonical `www.` host par. Naye site par sahi canonical (non-www).
- Overlap (alag text, 18-46% milta hai) isliye URL **rakhe** gaye, lekin Phase 6 mein internal linking/canonical se cannibalisation dekhni hai:
  EICR cluster (`/eicr/`, `/electrical/electrical-safety-inspections/`, `/electrical-safety-inspections/`, `/electrical/fixed-wire-testing/`, `/fixed-wire-testing/`, `/electrical/landlord-electrical-safety-certificate/`, `/what-is-an-eicr-and-why-do-i-need-one/`);
  PAT (`/pat-testing/`, `/electrical/pat-testing/`); rewiring (`/rewiring/`, `/electrical/electrical-re-wiring/`, `/electrical-wiring/`); EV (`/ev-charger-installation/`, `/electrical/ev-chargers/`, `/home-car-charger/`).

## 6. Facts jo content se mile (aur CLAUDE.md se alag hain)
**Phone numbers (live site par):**
| Number | Kahan | Pages |
|---|---|---|
| 0808 304 8329 | body, contact, footer | har page (121 mein se 121, pehli scrape ke waqt) |
| 0808 196 0615 | header "Enquire Now or call" | 112 (pehli scrape ke waqt) |
| 0808 175 1250 | kuch pages ke andar | 16 |
| 0808 304 4060 | (brief wala number) | 12 |

CLAUDE.md mein likhe `0808 253 0071` aur `0808 175 7156` **live site ke text mein kahin nahi** mile. Ye call-tracking numbers lagte hain
(alag pages par alag number). Theme mein **ek hi editable setting** hogi; client se confirm karna hai ke asli/primary number kaunsa hai
aur tracking rakhni hai ya nahi.

**Address / email (confirmed):** HEAD OFFICE, 318c High Road, Benfleet, SS7 5HB; info@con-fused.co.uk.

**Reviews / ratings:** "4.97", "279 reviews" ya koi star rating live site ke text mein nahi hai. Publish nahi karna jab tak client proof/widget na de.

**Risky copy jo rewrite chahiye (43 pages):** "guarantees", "guaranteed", "pinnacle of tranquillity", "meticulous... guarantees the utmost safety".
ASA ke hisaab se compliance language use hogi ("we work to BS 7671").
**Prices (15 pages):** jaise "rewiring in London approx £2000", "EV charger £500-£1,500", "PAT £1.25 per appliance", "up to £30,000 penalties" (landlords).
Ye sab client se verify karne hain warna hata diye jayenge.

**"NICEIC" 91 pages mein hai.** Contractor number aur logo ki permission chahiye (START-HERE.md).

## 7. Site infrastructure notes
- `www.con-fused.co.uk` aur non-www **dono 200 dete hain** (redirect nahi); canonical mixed hain. Naye site par ek hi host (non-www, https) + 301.
- Booking page `/booking/` GoHighLevel appointment widget embed karta hai: `ghl.electricalmarketers.co.uk/widget/appointment/con-fused`. Ye kisi agency ke white-label GHL account se hai. Client se poochna hai ke GHL kaun manage karta hai.
- Contact form: GHL form `msgsndr.com/widget/form/lU01BKraH3M2YAGZcXJL`; fields: Name, Phone, Email, Type of Property, Bedrooms, Message.
- Tracking: GTM `GTM-KXLCG3TM`, Facebook Pixel, Hotjar (Phase 5 mein client se confirm).
- Cookie banner "Ok" wala hai (consent nahi, sirf notice): Phase 5 mein asli consent banner.
- `areas-covered` mein har town ke neeche **same** generic paragraph hai; naye build mein har area ka apna short text.

## 8. Thin / weak pages
`/electrical/` (287w), `/fire-and-security/` (267w), `/gallery/` (203w), `/contact/` (315w), 6 service hubs (~180-230w).

## 9. Phase 2 se pehle jawab chahiye
1. 5 duplicate posts ko 301 karna theek hai? (redirects.csv `needs-ok`)
2. Primary phone number kaunsa aur call tracking jari rakhni hai?
3. Prices wali lines (section 6) hata dein ya client se verify karwayein?
4. GHL / booking widget kaun manage karta hai?

## Added after the first build

- `/faq/` (new page, template FAQs): every unique FAQ grouped by topic. Linked from Footer company. No redirect needed (new URL).
