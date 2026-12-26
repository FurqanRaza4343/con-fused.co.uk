<!-- abdullah fayyaz -->
# Project: new Con-Fused website (custom WordPress)

Client: Con-Fused Installations Ltd (company no. 10691425), electrical, fire and security contractor, Essex.
Current site: https://con-fused.co.uk/ (WordPress, Elementor Pro, Hello Elementor child theme).
Goal: a completely NEW, full multi-page website with much better UI/UX and animation. Reuse facts and content
from the current site, not its design. WordPress is required. Hosting is NOT GoHighLevel WordPress.

Reply to the user in Roman Urdu. Website copy is UK English.

## Sources, in order of trust
1. This file.
2. content/ (scraped from the live site).
3. docs/client-brief.txt: background only. Its GoHighLevel hosting and "Cowork build prompt" steps are
   superseded. Its ratings, review counts and insurance figures are unverified: do not publish them.
4. design/homepage-v1.html: approved-pending design direction for the look and interactions.

## Build
- Custom standalone theme in theme/confused/. Client must be able to edit text and images in wp-admin
  (block editor / custom fields). No paid plugin dependency.
- Carry over from the design: night/yellow palette, Archivo + Source Sans 3 (self-host the fonts), the
  breaker-board house hero, circuit-schedule service list, landlord EICR band, mobile Call/Quote bar.
- Animation: purposeful CSS/JS, respect prefers-reduced-motion, no heavy video.
- Responsive, WCAG AA, visible focus, LCP < 2.5s, CLS < 0.1, WebP images with alt text.
- Local preview: WordPress Playground CLI (npx @wp-playground/cli, check its current docs) or LocalWP.
- Add <meta name="author" content="abdullah fayyaz"> in the head and an "abdullah fayyaz" comment in every
  document and theme file you create.

## Phases (stop for the user's OK after each)
1. `python3 scripts/fetch_content.py`, review content/, write docs/sitemap.md and docs/redirects.csv.
2. Theme foundation: header, footer, homepage.
3. Templates: service, location, project/blog, about, gallery, contact, privacy, 404.
4. Fill all pages. Keep existing URL slugs; add a 301 for any that change.
5. Forms to GoHighLevel CRM (webhook or LeadConnector form; ask the user for the URL), spam protection,
   cookie consent, keep existing analytics/call tracking (ask which).
6. SEO titles/descriptions, LocalBusiness + Breadcrumb + Article schema, sitemap.
7. QA on mobile and desktop, then zip the theme and write docs/deploy.md for staging.

## Pages seen on the live site (confirm against its sitemap)
/ , /electrical/ , /electrical/{emergency-electrician, commercial-electricians, electrical-re-wiring,
electrical-alterations, electrical-wire-replacements, electrical-consumer-units, ev-chargers,
fixed-wire-testing, electrical-safety-inspections, pat-testing, landlord-electrical-safety-certificate}/ ,
/fire-and-security/ with emergency-lighting, fire-protection, security; commercial work, locations
(Barking, Basildon, Benfleet, Billericay, Braintree, Brentwood, Bromley, Chelmsford, Colchester, Dagenham,
Ilford, Leigh-on-Sea, Romford, Southend), blog, about, gallery, contact, privacy policy.

## Facts to confirm before publishing
- Phone: live site showed 0808 253 0071 and 0808 175 7156; brief has 0808 196 0615 and 0808 304 4060.
  Likely call tracking. Keep it as one editable setting.
- Email info@con-fused.co.uk. Address in brief: 318C High Road, Benfleet SS7 5HB.
- Claims on current site: 24/7, NICEIC approved, fully insured, 12-month warranty on parts and labour,
  fixed rate, phased payments, directly employed engineers. No invented reviews, numbers or claims.
- Landlords in England: electrical inspection at least every 5 years. Do not say PAT testing is mandatory.

## Rules
- Never edit, deploy to or change DNS for the live site without the user's explicit approval.
- Staging must be noindex. Back up before any launch.
- Never store passwords or keys in this folder.
