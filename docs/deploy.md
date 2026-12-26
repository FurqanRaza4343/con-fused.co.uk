<!-- abdullah fayyaz -->
# Con-Fused theme: staging se launch tak

Theme: `theme/confused/` (zip: `python scripts/package_theme.py` -> `dist/confused-theme.zip`).
Live site ko haath nahi lagana jab tak client explicitly OK na kare. Staging **noindex** rahegi.

## A. Local preview (Windows)
1. Node.js 20+ install ho (PHP/MySQL ki zarurat nahi).
2. `powershell -ExecutionPolicy Bypass -File scripts\start-local.ps1`
3. Pehli start par content import hota hai (2-4 minute). Phir `http://127.0.0.1:9400/` (admin auto-login, user `admin`).
4. Har restart par site fresh banti hai (Playground "server" mode); apni edits wp-admin mein sirf us session ke liye hain.

## B. Staging par upload
1. Hosting par subdomain banayein (jaise `staging.con-fused.co.uk`) aur fresh WordPress 6.4+ / PHP 8.1+ install karein.
2. **Settings > Reading > "Discourage search engines"** tick rakhein (theme is par noindex header + meta lagata hai aur tracking band rakhta hai).
3. Appearance > Themes > Add New > Upload: `confused-theme.zip` > Activate.
4. **Con-Fused > Import starter content** dabayein (pages, posts, locations, case studies, images, menus bante hain). Agar dobara chalayen to "Overwrite" tick na karein, warna wp-admin ki edits mit jayengi.
5. **Con-Fused > Settings** bharein:
   - Phone (sahi number / call-tracking number), email, address, company number.
   - GoHighLevel webhook URL (client se), "Send enquiries to" email.
   - Booking calendar embed URL (agar chahiye).
   - GTM / Facebook Pixel / Hotjar IDs: **staging par khali chhoden**, sirf launch par bharein (IDs neeche).
6. Settings > Permalinks > "Post name" (Save dabayein).
7. Email delivery: free SMTP plugin (jaise FluentSMTP, jo live site par pehle se hai) lagayein aur test enquiry bhejein.
8. Test enquiry: form bhejein; **Con-Fused > Enquiries** mein nazar aani chahiye, GHL mein contact banna chahiye, email aani chahiye.

## C. Launch se pehle checklist
- [ ] Client ne phone number, claims, NICEIC logo/contractor number confirm kiye (docs/copy-review.md ki list).
- [ ] Con-Fused > Settings > **Reviews and trust badges**: ReputationHub iframe/script addresses check karein, **Trustpilot profile address** client se lein (live site par nahi hai, theme mein sirf tab dikhta hai jab bhara ho), NICEIC enrolment number (optional).
- [ ] Reviews widget third-party hai (cookies set kar sakta hai): Privacy policy mein "Customer reviews on this website" note aa chuka hai, client confirm kare. Agar reviews cookie-accept ke baad hi load karwane hon to batayein.
- [ ] `/faq/` aur har page ke FAQs client ko dikhayein (PAT wale jawab sahi kiye gaye hain, docs/copy-review.md "Round 3").
- [ ] Full backup (files + database) live site ka, hosting panel ya All-in-One WP Migration se. Backup ko download karke alag jagah rakhein.
- [ ] 301 redirects: theme `data/redirects.json` (5 duplicate posts, Leigh-on-Sea duplicate). Baqi ke liye Redirection plugin.
- [ ] `www` ko non-www par 301 (server level). Apache `.htaccess`:
  `RewriteCond %{HTTP_HOST} ^www\.con-fused\.co\.uk$ [NC]` / `RewriteRule ^(.*)$ https://con-fused.co.uk/$1 [R=301,L]`. Nginx: separate `server_name www...` block `return 301`.
- [ ] HTTPS active, mixed content nahi.
- [ ] Cache plugin / hosting cache on (SiteGround Optimizer ya LiteSpeed Cache; "combine JS" band rakhein).
- [ ] Lighthouse mobile: LCP < 2.5s, CLS < 0.1, INP < 200ms; axe/WAVE: no AA failures.
- [ ] Naye URL list (`/wp-sitemap.xml`) purani sitemap se match karti hai. Note: jab tak "Discourage search engines" on hai (staging par hamesha), WordPress `/wp-sitemap.xml` ko 404 deta hai. Ye theek hai aur expected hai: sitemap sirf live hone ke baad (step D.3 ke baad) check karein.

## D. Launch (sirf client ke explicit OK ke baad)
1. Maintenance window chunein. Live site ka backup dobara lein.
2. Theme live site par upload karke activate karein ya staging ko live domain par move karein (hosting ka staging "push to live").
3. **Settings > Reading > "Discourage search engines" UNTICK karein.**
4. Con-Fused > Settings mein GTM / Pixel / Hotjar IDs daalein. Live site par abhi ye IDs hain: GTM `GTM-KXLCG3TM`, Facebook Pixel, Hotjar (client se IDs aur call-tracking ki tasdeeq lein; ID repo mein store nahi hui).
5. Google Search Console mein `https://con-fused.co.uk/wp-sitemap.xml` submit karein.
6. Elementor / Hello Elementor / `im-child` theme aur Elementor plugins ab zarurat nahi: backup ke baad deactivate, 2-4 hafte baad delete.
7. Pehle 48 ghante Search Console ke crawl errors aur 404 dekhein.

## E. Rollback
Backup se files + database restore karein, ya purani theme (`im-child` + Elementor) dobara activate karein (jab tak delete na hui ho).

## F. Free plugins (zarurat ke hisaab se)
FluentSMTP (email), Redirection (301 manage), hosting ka cache plugin. Theme ko Elementor, ACF, Rank Math ya paid plugin ki zarurat nahi.
