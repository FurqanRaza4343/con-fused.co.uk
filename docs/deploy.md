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
4. **Con-Fused > Import starter content** > **Start import** dabayein (pages, posts, locations, case studies, images, menus bante hain). Import chhote steps mein chalta hai aur har item ke baad apni jagah save karta hai: agar host beech mein rok de to **Continue import** dabayein, kuch dobara upload nahi hota. Pehle se maujood images ko dobara upload nahi karta (key ya file name se pehchanta hai). Agar dobara chalayen to "Overwrite" tick na karein, warna wp-admin ki edits mit jayengi.
   - Agar purane (crashed) imports ki wajah se Media Library mein ek hi image ki bohat copies hain: import poora hone ke **baad** isi page par **Remove duplicate images > Check > Delete** chalayein (har image ki ek copy rehti hai, aap ki apni uploads nahi chhuti, aur jo copy kisi page/featured image/logo mein use ho wo kabhi delete nahi hoti).
   - Import ke baad agar page ka link 404 de to page ek warning dikhata hai: **Settings > Permalinks > Save Changes** dabayein; phir bhi 404 ho to us warning mein diya gaya `.htaccess` block htdocs ke `.htaccess` mein lagayein (multisite par WordPress ye file khud nahi likh sakta).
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

## F. Free shared hosting (InfinityFree wagera) par test
- Free hosts PHP ko ~30 second par rok dete hain, isliye importer 20 second se kam ke steps leta hai aur har image/page ke baad progress save karta hai. Import beech mein ruk jaye to **Continue import**; "server did not answer" aaye to page khud chhote step ke saath dobara koshish karta hai.
- Theme upload: ab automatic hai, `docs/cicd.md` dekhein (GitHub par push karte hi sirf badli hui files staging par chali jati hain). `scripts\deploy-ftp.ps1` sirf haath se upload ke liye fallback hai.
- Import ke baad sirf `data/content.json`, `data/media.json` aur `data/media/` ki zarurat khatam hoti hai (starter text + 9 MB images). **`data/redirects.json` ko delete na karein**: theme har request par purane URLs ke 301 us se leta hai. Pipeline ye safai khud karti hai: repo variable `KEEP_IMPORT_DATA` ko `false` kar dein (docs/cicd.md).
- Multisite install par site admin ke paas `unfiltered_html` nahi hota; importer apne trusted text ke liye kses filter import ke dauran hata kar baad mein wapas laga deta hai.
- Staging par **Settings > Reading > Discourage search engines** tick rakhein.

## G. Free plugins (zarurat ke hisaab se)
FluentSMTP (email), Redirection (301 manage), hosting ka cache plugin. Theme ko Elementor, ACF, Rank Math ya paid plugin ki zarurat nahi.
