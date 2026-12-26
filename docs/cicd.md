<!-- abdullah fayyaz -->
# CI/CD: push karo, baaki khud ho

Ab har baar `deploy-ftp.ps1` chalane ya FTP se files bhejne ki zarurat nahi. GitHub Actions (`.github/workflows/ci-cd.yml`) ye sab khud karta hai:

| Kab | Kya hota hai |
|---|---|
| Har push / pull request | **checks**: project ke rules, data JSON, secrets scan, PHP syntax (8.1 aur 8.3), CSS/JS build, theme zip.<br>**wordpress**: bilkul fresh WordPress par theme lagakar starter content import hota hai, phir har page, har image (200 check), menu aur 301 redirects crawl hote hain. |
| `main` par push (aur `DEPLOY_STAGING=true`) | Checks pass hon to **staging par sirf badli hui files** FTP se upload hoti hain (ek file ka fix = kuch second). |
| Tag `v1.2.0` | Theme zip ke saath GitHub **Release** banta hai (client ke asli host ke liye). |
| Actions > CI/CD > Run workflow | Haath se deploy, option "Upload every file again" ke saath. |

Client ki **live site (con-fused.co.uk) is pipeline ka target nahi hai.** Wahan deploy aap ki explicit manzoori se hi hoga (Release zip upload karke, ya baad mein ek `production` environment jis mein "required reviewers" lage hon).

## Ek baar ka setup (10 minute)
1. **Workflow files push karna**: GitHub token ko `workflow` scope chahiye. Apne terminal mein ek baar:
   `gh auth refresh -s workflow` (browser mein approve karein), phir `git push`.
2. **Secrets**: Is repo mein ye teen secrets ek *environment* ke andar hain jiska naam `FTP_HOST` hai (Settings > Environments > FTP_HOST), aur workflow wahi environment use karta hai. Naya environment/secret banana ho to naam yahi rakhein, ya workflow ki `environment:` line badlein. (Repository-level secrets bhi chalte hain.) Password kabhi chat/file mein na likhein; terminal se aise dein, wo sirf prompt par type hota hai:
   ```
   gh secret set FTP_HOST      # jaise ftpupload.net  (InfinityFree dashboard > FTP Details)
   gh secret set FTP_USER      # jaise if0_43781893
   gh secret set FTP_PASS      # FTP password (prompt par paste karein)
   ```
   Agar password chat mein share ho chuka hai to pehle InfinityFree mein usay badal lein.
3. **Variables** (usi page par Variables tab, ya `gh variable set NAME`):
   - `DEPLOY_STAGING` = `true` (isse pehle deploy off rehta hai).
   - `FTP_DIR` = `/htdocs/wp-content/themes/confused` (optional, yehi default hai).
   - `KEEP_IMPORT_DATA` = `true` jab tak pehla import nahi hua. Import poora hone ke baad `false` kar dein: agla deploy `data/content.json`, `data/media.json`, `data/media/` server se hata dega. `data/redirects.json` hamesha rehti hai.
4. (Optional) Settings > Environments > `FTP_HOST`: yahan "required reviewers" lagakar har deploy par apni manzoori le sakte hain.

## Rozana kaam
```
git checkout -b fix-blog-images
# ... code badlein ...
python scripts/ci_checks.py          # 2 second, isi tarah CI bhi chalata hai (optional)
git commit -am "Fix blog images" && git push -u origin fix-blog-images
# GitHub par pull request kholein > checks green > Merge
```
Merge ke baad `main` par pipeline chalti hai aur staging update ho jati hai. Actions tab mein har step ka log dikhta hai. Agar staging par purana PHP dikhe to host ke admin bar ke **Page Cache / Opcode Cache** menu se cache purge karein.

## Jo automatic NAHI hai (aur kyun)
- **Content import** (Con-Fused > Import starter content): sirf pehli baar, ya jab `content.json` badle. Theme ka code badalne par import dobara nahi chalana. Ye wp-admin login chahta hai, aur InfinityFree script/bot requests ko block karta hai (browser ke bina HTTP check nahi chalte), isliye ise browser se aap (ya browser wala assistant) chalate hain. Import dobara chalane se images dobara upload nahi hoti.
- **Staging par crawl**: CI apni fresh WordPress copy par crawl karta hai (wahi code, wahi data). InfinityFree ka bot-block staging URL par script ko rokta hai, to wahan ka crawl haath se: `python scripts/qa_crawl.py --base https://con-fused.xo.je --allow /wp-sitemap.xml` kisi normal (non-blocking) host par chalega.
- **Multisite ka test**: free test host multisite hai, lekin Playground (local aur CI) par multisite chal nahi saki (WordPress multisite sirf port 80 par chalti hai aur Playground ka multisite host-redirect mein phans jata hai), is liye CI single-site WordPress par chalta hai. Multisite-only bug (jaise `$blog_id` wala) se bachao do cheezon se hai: `ci_checks.py` ka global-variable lint, aur crawl ka "har image 200 deti hai" check. Deploy ke baad staging par `/blog/` aur ek service page ki images browser mein ek nazar dekh lein.
- **Live site**: ooper dekhein, hamesha manzoori ke saath.

## Rollback
Galat deploy ho jaye to `git revert <commit>` + push: pipeline purani files wapas bhej deti hai (sirf badli hui). Server par kisi ne files haath se delete ki hon to Run workflow > "Upload every file again".

## Developer ke liye rules (CI inhein check karta hai)
- Theme ke top-level templates (`index.php`, `single*.php`, `templates/*.php`, `footer.php`...) WordPress ke global scope mein chalte hain. Aise variable naam jo WordPress ke globals hain (`$blog_id`, `$post`, `$more`, `$menu`, `$page`, `$wpdb`...) **kabhi assign na karein**: `cf_` prefix lagayein. Isi bug se multisite par `/blog/` ki saari images ka path `uploads/sites/547/...` ban raha tha (Blog page ki ID 547 `$blog_id` bhi ban gayi thi). `scripts/ci_checks.py` isay pakadta hai.
- Har theme file mein `abdullah fayyaz` comment, aur `<meta name="author" content="abdullah fayyaz">` header mein.
- `style.css` ka `Version:` aur `functions.php` ka `CF_VERSION` ek hi hon. Deploy ke baad `…/wp-content/themes/confused/style.css` kholkar version dekh sakte hain ke naya code pahuncha ya nahi.
- Koi password/key repo mein nahi. Secrets sirf GitHub Secrets mein.

## Local par wahi checks
```
python scripts/ci_checks.py
python scripts/qa_crawl.py --base http://127.0.0.1:9400 --allow /wp-sitemap.xml     # local Playground chal raha ho
FTP_PASS=... python scripts/ftp_sync.py --host ... --user ... --dry-run            # kya upload hoga, dekhne ke liye
```
