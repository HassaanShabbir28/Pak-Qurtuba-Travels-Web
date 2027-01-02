# Pak Qurtuba Travels: Project Summary

This file records what has been done, the decisions taken and what comes next. It is updated after every task. The project rules are in `claude.md`. This file never changes those rules.

Last updated: 2 January 2027

## START HERE (for a new Claude session on any computer)

If you are a new Claude session: read this section, then `claude.md`, then the latest dated entries at the end of this file, then continue. Do not redo finished work.

### Where things are
| Item | Value |
|---|---|
| Repo | github.com/HassaanShabbir28/Pak-Qurtuba-Travels-Web, branch `main` (never force push) |
| WordPress theme | `wordpress-theme/pakqurtubatravels/` (ACF Pro, CF7, Yoast) |
| CRM plugin | `wordpress-plugins/pqt-crm/` (v0.7.2 on live and staging, own login at /crm/login/, not WordPress users) |
| CRM tests | `wordpress-plugins/pqt-crm/tests/test-v04..v10.php` (run on staging only) |
| Static approved design | `static-frontend/` (backup, never edit or move) |
| Live site | https://pakqurtubatravels.com (CRM at /crm/) |
| Staging | https://staging.pakqurtubatravels.com (noindex; opens without a password by the owner's decision, 2 Jan 2027; wp-admin has its own login) |
| Hosting | Hostinger shared, account u982826216, plan ends 2027-12-23 |
| Docs | `docs/architecture/` (CRM-Architecture-Audit.md), `docs/guides/` (PDF guides), `docs/requirements/` (package-calculator.md, Phase-2 plan, CRM fix prompt). `docs/guides/CRM-User-Guide.pdf` is kept OFF GitHub on purpose (screenshots show staff emails and IPs) |
| Private (not on GitHub) | `private/pqtl-creds.txt` (never read or commit). Copy `private/` and the off-GitHub docs by hand to a new computer |
| Poster sources | `assets/ramadan-2027/`, `assets/umrah-2026/` (used by `wordpress-theme/tools/*-media.mjs`) |

### Owner's standing rules (from past sessions)
- Talk to the owner in English or Roman Urdu mixed with English. Never Hindi-style words.
- Never edit, stage or commit `claude.md`. Update this `summary.md` after every task and push it.
- Never commit `private/pqtl-creds.txt` (never read it either), `docs/requirements/~$*.docx`, `docs/requirements/PQT_CRM_*.docx`, or the owner's edits to `docs/requirements/Phase-2-Plan*.docx`. `.gitignore` covers `private/`. No passwords, keys or private customer data in the repo.
- End commits with: `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- Nothing paid: no card, no subscription, no paid API without the owner's written OK. Protect the company WhatsApp number from bans.
- Hostinger: ask before any hosting change (files, DB, cron, DNS, SSL, security, payments). Read-only checks are fine.
- Every change goes to staging first, then to live only after the owner says so. Never use Hostinger's one-click "Publish staging" (it overwrites the live database). Copy only changed files.
- Keep live and staging in sync once the owner approves a change.
- CRM UI: never hide tabs or pages; add short descriptions instead. Staff are non-technical.
- CRM business rules: anyone can hand a lead to anyone with a comment. When a member leaves, their open leads go to an active Admin (not the Supervisor). Admins can create Admins; only the Supervisor edits or deletes Admins.
- Never delete the owner's staging CRM accounts (ids 1, 36, 37, 38, 39). Delete any test account or test lead you create when done.
- Outreach: only people who publicly ask for these services; no fake profiles, no bulk messages, no unofficial WhatsApp automation.

### How deploys are done (Hostinger MCP plugin)
1. Make a tar of the changed files locally.
2. `hosting_files_start-upload` (path `backups/x.tar`, exact size), then send it with curl PATCH using the returned token (expect HTTP 204).
3. `hosting_shell_run` in `domains/pakqurtubatravels.com/public_html/staging` (live is `.../public_html`): extract into `wp-content/themes` or `wp-content/plugins`, then `wp litespeed-purge all`.
4. For live, copy the same files from `staging/wp-content/...` after the owner approves.
- Shell calls time out at about 13 seconds; use nohup for long jobs. `proc_open` is disabled, so `wp db export` fails: use mysqldump with `wp config get`.
- Cron (system, every minute): staging worker and live worker run `wp-content/plugins/pqt-crm/bin/worker.php`. wp-cron runs every 5 minutes.
- Staging has Wordfence with "lock out invalid usernames" on. The staging WordPress admin username is `pakqurtubatravels` (CRM usernames do not work on wp-login). A lockout is cleared by deleting type 7 rows from the `wfblocks7` table.

### Live CRM state (2 Jan 2027)
- CRM **0.6.5 is LIVE**, the same code as staging (checksums equal). To undo 0.6.5: extract `~/backups/pre065-live.tgz` into live `wp-content` (staging: `pre065-staging.tgz`) and purge the cache. Older backups: `~/backups/live-db-20261231.sql` (full DB) and `~/backups/live-pqt-crm-0.6.1-20261231.tar`.
- Accounts: Supervisor (owner) and one Admin "PQT Admin". New leads go to Admins in turn; fallback owner is PQT Admin.
- **Outbound discovery runs automatically on LIVE only:**
  - Serper (Google results), every 2 hours, 3 searches per run, at most 36 a day, using the owner's 110 keywords and 69 exclude phrases.
  - Free one-time quota of 2,500 searches (no monthly reset), about 2 months at this rate. Warn the owner before it runs out. Paid only with the owner's OK.
  - **Staging search is OFF** on purpose, so credits are not used twice. Keep it off.
- Outbound tabs: New, Opened, Given to me, Commented, Leads, Not relevant, Filtered out (ads).
  - The panel stays open after every action.
  - Make lead goes to the person the post was given to, then to the assignment rules, then to the person who clicked.
  - The buyer-vs-seller classifier is `pqt_crm_intent_classify`: free and rule-based, reads English, Urdu, Roman Urdu and Arabic.
  - Google results are limited to the past week, and posts that only name past years are skipped.
- Reddit direct search is built but OFF: Reddit returns 403 to our server. Reddit posts come in through Google.
- Automation messaging is off and test mode is on; no channels connected. Staff reminders and follow-up tasks are on. Office hours Mon to Sat 10:00 to 21:00.
- The theme is the same on live and staging (the Ramadan 2027 packages and calculator are live).
- The staging dummy data was removed on 31 Dec (backup at `~/backups/staging-db-before-cleanup-20261231.sql`). Only the owner's accounts 1, 36, 37, 38 and 39 remain.

### Next (waiting on the owner)
0. **Checked on live, 2 Jan 2027:** 0 leads in the CRM; 168 found posts waiting, only 3 opened; no WhatsApp, Meta, Google Ads or AI keys saved. Advice given: (a) staff work the found posts daily, (b) connect Meta and WhatsApp, (c) then ads, (d) Phase 3 customer portal only after the owner approves it.
1. **Company access:** Google Business Profile Gmail, Meta (Business Suite, Page, Instagram), the WhatsApp Business phone for one setup session, one Meta verification document. The owner logs in himself; Claude never types passwords.
   - Order: Google Business Profile, then Facebook and Instagram, then the WhatsApp API.
   - Then it becomes automatic: own-page comment replies, Messenger, Instagram DM, WhatsApp AI replies, Lead Ads into the CRM.
   - Comments in other people's Facebook groups stay manual (Meta Groups API closed).
   - Ads: Claude prepares them; the owner approves the budget and launches.
2. The owner is to test the "Facebook search" button while logged in to Facebook. If it still shows "Not Found", remove that button (the Facebook groups button via Google works).
3. Open questions:
   - Calculator child and infant prices.
   - Wordfence "lock out invalid usernames" on staging?
   - Make a company Reddit account for the official API (commercial use needs Reddit approval)?
4. The owner decided **no paid AI for now**. The 4 GPT extras: Arabic is done, Reddit full text is blocked by Reddit, paid AI is not done, and global markets are done (Pakistan first).

### Setting up a new computer
- Root files must stay at the root: `claude.md` (rules, read by Claude Code), `summary.md`, `vercel.json`, `vercel-build.sh`, `.gitignore`, `.gitattributes`.
- Clone the repo, open the folder in VS Code with Claude Code.
- Connect the Hostinger plugin (MCP) again and sign in; the owner must approve.
- Git: set a repo-local identity `HassaanShabbir28` with the GitHub no-reply email.
- For PDFs and screenshots: Node with Playwright (`npm i playwright`, `npx playwright install chromium`).
- Local WordPress (optional): XAMPP at `E:/xampp/htdocs/pakqurtubatravels`, theme linked by a junction.

## Quick facts

| Item | Value |
|---|---|
| Repository | https://github.com/HassaanShabbir28/Pak-Qurtuba-Travels-Web (branch `main`) |
| Preview site | https://pak-qurtuba-travels-web.vercel.app (Vercel deploys automatically on every push) |
| Website source | `static-frontend/` |
| Current phase | Phase 1 (static website). Waiting for the owner's approval. |

## Phase 1: static website (complete, awaiting approval)

### What was built
- **27 pages** in HTML, CSS and JavaScript, plus a custom 404 page:
  - **Main pages (18):** Home, About, Services, Umrah Packages, Hajj Packages, International Flights, Domestic Flights, Visa Services, Hotel Reservations, Transportation, Holiday Packages, Testimonials, Gallery, FAQ, Blog, Contact, Privacy Policy, Terms and Conditions.
  - **Package detail pages (5):** Umrah Essentials, Family Umrah, Premium Umrah, Standard Hajj, Premium Hajj.
  - **Blog posts (3):** Umrah Checklist, Choosing a Hotel in Makkah, Umrah from the UK.
- **Build tool:** written in Node with no outside packages (`static-frontend/scripts/build.mjs`). It handles:
  - shared header, footer and layout partials
  - asset hashing
  - AVIF/WebP images
  - sitemap.xml and robots.txt
- **Hosting:** the site works when opened straight from disk (file://) and on Vercel. The root `vercel.json` copies the built site into `public/`.
- **SEO** (checked by script on every page):
  - one H1 per page
  - titles of 50 to 60 characters, descriptions of 140 to 160 characters
  - canonical tags and Open Graph tags
  - breadcrumbs and schema (Organization, WebSite, BreadcrumbList, Article)
  - alt text and width/height on every image
  - the hero image loads first; images further down load lazily
  - tap targets at least 48px
  - no broken links or anchors
- **Features:**
  - two-step quote form on the homepage
  - all inquiry forms send the details to WhatsApp
  - if the customer picks "Phone call", the form starts a call instead
  - demo chatbot with predefined answers, ready for real AI later
  - "My bookings" entry point (booking status request through WhatsApp)
  - table of contents that highlights the current section
  - moving footer marquee
  - animated route map canvas
- **Responsive:** checked at 320, 390, 768, 1024, 1366 and 1920px. No horizontal scrolling and no console errors.

### Content and media
- All copy is original and written for the company. No invented awards, numbers or partnerships.
- 6 customer reviews were supplied by the owner and confirmed as genuine. They are shown as "<Service> customer", with no names or star ratings.
- All 19 images are from Unsplash. Credits are in `static-frontend/assets-src/images/CREDITS.md`. Nothing was taken from competitor sites.
- Contact details are the owner's **testing** details:
  - email: mhshabbir19@gmail.com
  - phone and WhatsApp: (the old test number)
  - address: 89 Tulip Commercial Plaza, Near 3rd Round About, Park View City, Lahore
  - Facebook: facebook.com/pqtlhe
  - Instagram, YouTube and TikTok links are "#" for now
- Site-wide details live in `static-frontend/src/data/site.json`.

### Owner feedback already applied
- smaller fonts
- no "sample", "demo" or "placeholder" wording anywhere
- hero form fits the screen
- consistent inner pages
- no underlined links; gold colour on hover
- gold highlight on the active table of contents entry
- FAQ layout matches the homepage
- review cards of equal height
- footer marquee
- spacing fixes
- broken destination links on Holiday Packages fixed

## Decisions and recommendations so far (not final until the owner approves)

- **Website platform:** convert the approved static design into a custom **WordPress + ACF** theme. The SEO team's rules require WordPress (Rank Math/Yoast, `/%postname%/`).
- **CRM (Phase 2) and booking portal (Phase 3):** a separate **MERN** app on subdomains (`crm.` and `portal.`), connected to WordPress through an API. If the CRM is down, WordPress keeps the lead and syncs it later.
- **Hosting:**
  - one **Hostinger VPS KVM 2** (24 months, Ubuntu 24.04) for all three systems
  - a **.com domain** from Hostinger if it comes free, otherwise from Cloudflare
  - Cloudflare free plan in front
  - no separate hosting plan and no paid add-ons
  - AWS, Azure and GoDaddy were compared and not recommended (cost or complexity)
- **Automation:** runs on the VPS around the clock (PM2, cron/queues), not on office computers.
- **Lead sources** (legal and platform compliant):
  1. Google and Meta intent ads, plus retargeting (automatic)
  2. website forms, chatbot, WhatsApp, FB/Instagram DMs, Google Business Profile
  3. auto DM to people who comment on the company's own posts
  4. a lead discovery screen: the system finds public inquiry posts and scores them with AI; staff reply in one click from their own accounts
- **Not allowed:**
  - auto DMs to strangers
  - scraping Facebook groups
  - WhatsApp messages without permission (claude.md rule and platform bans)
- **Auto outreach after a lead arrives:**
  - instant WhatsApp and email reply
  - qualification questions
  - Hot / Warm / Cold rating
  - assignment to staff and call scheduling
  - reminders and limited follow-ups
- **Timeline discussed:**
  - by 1 January 2027: WordPress site live, plus working versions (MVP) of the CRM and portal
  - full automation (WhatsApp API, AI) in January, after Meta approval
  - this depends on approvals and access arriving on time

## Waiting on the owner

1. Approval of Phase 1, and explicit permission to start Phases 2 and 3.
2. Approval of the technology: WordPress + ACF, MERN, Hostinger VPS.
3. Purchase of a Hostinger KVM 2 VPS and a .com domain. Access will be through an SSH key, never a password in chat.
4. Meta Business Manager setup and **business verification** (start first, this takes the longest).
5. A new mobile number for the WhatsApp Business API.
6. Google Business Profile, plus GA4 and Search Console (free).
7. Staff list and roles, lead assignment rules, package rates, office hours, approved answers for the bot.
8. Final contact details, social links, logo file, genuine photos and videos.
9. Ad budget, and decisions on paid AI and email services (nothing paid is switched on without approval).

## Session log

### Session 1 (up to 23 December 2026)
- Built and deployed the full Phase 1 static website (23 commits on `main`, latest `17b58fb`).
- Answered planning questions:
  - WordPress vs MERN
  - hosting, VPS sizing, provider comparison
  - required accounts and costs
  - how automated leads and outreach would work
- Created this `summary.md`.

### Session 2 (23 December 2026): WordPress conversion, preparation
- Owner added WordPress conversion rules to claude.md and set up local WordPress:
  - path: `E:\xampp\htdocs\pakqurtubatravels`
  - WordPress 7.1.4, PHP 8.3
  - plugins: ACF Pro, Classic Editor, CF7, SVG Support
  - theme folder `pakqurtubatravels` is empty
- Checked the setup and confirmed my understanding of the rules. Waiting for the owner's answers before Step 1:
  - SEO plugin
  - page-by-page or full run
  - form behaviour
  - custom post types
  - Git for the theme

### Session 2, continued (23 December 2026): WordPress conversion built
**Read this section first if you are resuming on a new device or in a new Claude chat.**

**Where things are**
- Theme: `wordpress-theme/pakqurtubatravels/`. It is linked into local WordPress at `E:\xampp\htdocs\pakqurtubatravels\wp-content\themes\pakqurtubatravels` with a Windows junction (`mklink /J`).
- Local site: http://localhost/pakqurtubatravels/ (XAMPP, PHP 8.3, database `pakqurtubatravels`).
- Plugins: ACF Pro, Classic Editor, Contact Form 7, SVG Support, Yoast SEO.

**Rebuild steps** (run from `wordpress-theme/`)
1. `node tools/media.mjs` creates the WebP images and `screenshot.png`.
2. `node tools/convert.mjs` reads the static pages and writes `templates/`, `template-parts/sections/`, `acf-json/` and `tools/data/pages.json`.
3. `E:/xampp/php/php.exe tools/seed.php "E:/xampp/htdocs/pakqurtubatravels"` uploads the media and creates the forms, ACF groups, pages, packages, reviews, posts, Theme Options, menus and Yoast meta. It is safe to run again.

**Decisions approved by the owner**
- Yoast SEO
- Custom post types: Packages (grouped by Package Type, Umrah and Hajj), Reviews, Leads
- Blog uses the default Posts
- `.html` removed from URLs, slugs unchanged; old `.html` links 301 to the new URLs
- ACF tabs placed at the top. Every section has its own tab, a show/hide toggle and field descriptions.
- Identical forms are shared instead of one form per page:
  - the 5 package enquiry forms became 2 (Umrah Package Enquiry, Hajj Package Enquiry)
  - the service pages keep separate forms because their fields differ
- Test email for forms: mhshabbir19@gmail.com
- Theme lives in this repo, separate from `static-frontend/`, which stays untouched

**What was built**
- Theme Options tabs: Header, Footer, Contact Details, Social Links, Floating Buttons and Chat, Bookings Popup, 404 Page.
- Menus are managed in Appearance > Menus.
- Forms: Contact Form 7 with the exact static markup. CF7 adds no `<p>` or `<div>` tags.
  - `assets/wp/cf7-bridge.js` sends each submission to CF7 after the design's own JS handles it.
  - CF7 sends the email and saves a copy under the **Leads** sidebar menu.
- Leads dashboard: each entry stores all details, the form name, the page and the time. A repeat submission becomes a new entry. Leads can be filtered by form and exported to CSV.

**Checks**
- `<main>` markup was compared with the static build on all 26 pages.
  - Text, structure and punctuation match.
  - The only differences are the order of attributes inside a tag, which has no effect.
- Header and footer differences are intentional: the footer column titles and the popup title are `<p>` instead of `<h2>`, as the SEO rule requires. They look the same.

**Next**
1. Run a browser check for JS errors and layout at every width.
2. Submit a test form and confirm the entry appears under Leads.
3. Owner reviews the site in the WordPress dashboard.
4. After approval: live server, then Phase 2.

**Chat history:** the Claude Code chat for this session is saved locally at `C:\Users\CP\.claude\projects\e--pak-qurtuba-all-data\` (`.jsonl` files). On the same PC, run `claude --resume` to reopen it. On a new device, open this repo and ask Claude to read `claude.md` and `summary.md`.

### Session 2, continued (23 December 2026): full test, SEO and speed
- **Forms**
  - Package enquiry forms are now actually shared. The field id prefix had not been turned into a variable, so each package page still had its own form.
  - The total is now 16 forms. The rest stay separate because their fields really differ (for example visa has nationality and residence, flights have from, to and class).
  - Merging them would change the approved design.
  - Admin names now read "Form (page)", for example "Umrah Package Enquiry (all Umrah package pages)".
  - The default "Contact form 1" was removed.
- **Form test**
  - Forms were submitted in headless Chrome on the Family Umrah package, Contact and Visa pages.
  - Each showed the success message and saved a lead with the form name and page URL.
  - No JS errors.
  - The test leads were deleted afterwards.
  - Email cannot be sent locally because XAMPP has no SMTP; it will work on the live server with an SMTP plugin.
- **SEO**
  - Yoast SEO activated; `seed.php` now activates all required plugins.
  - Schema:
    - Organization + TravelAgency, with the logo in the Media Library
    - WebSite and BreadcrumbList on every page
    - Article on blog posts
    - FAQPage on the FAQ page, built from its ACF questions
  - Sitemap: `/sitemap_index.xml` (`/sitemap.xml` 301s to it).
  - `robots.txt` comes from Yoast and blocks no CSS or JS. On localhost it cannot be served because WordPress sits in a subfolder; on the live domain it works.
- **Speed**
  - `tools/minify.mjs` (esbuild) writes `.min` CSS and JS; the theme loads the `.min` files. `site.js` went from 51KB to 30KB.
  - `wp.css` is inlined, and WordPress global and block styles were removed.
  - Images were recompressed:
    - most are at most 145KB at 1600px
    - 3 detailed photos are 160 to 200KB at 1400px
    - mobile loads the 480 or 800px copies (30 to 80KB)
  - Unused WordPress image sizes are not generated.
  - Checked on the main page types: home, Umrah packages, a Hajj package, a blog post and the gallery.
    - Every image has alt, width and height.
    - Only the hero has `fetchpriority="high"` and a preload; the rest are lazy loaded.
    - One H1 per page.
- **Checks**
  - The `<main>` markup of all 26 pages still matches static. The only difference is attribute order inside a few tags, which is not visible.
  - Horizontal overflow shows only on the wide tables and the home search tabs, which scroll sideways on purpose.
- **For launch, needs the owner's OK**
  - a page cache plugin (free LiteSpeed Cache or WP Super Cache)
  - an SMTP plugin for email
  - GA4 and Search Console
  - then a PageSpeed report on the live domain
- **Rebuild steps now:** `node tools/media.mjs`, `node tools/convert.mjs`, `node tools/minify.mjs` (run `npm i` once in `tools/`), then `seed.php`.
- **Plugins installed (owner approved, 23 December 2026):**
  - **WP Super Cache** is on (`WP_CACHE` set in `wp-config.php`). Pages are cached for visitors who are not logged in, and `seed.php` clears the cache after seeding.
  - **WP Mail SMTP** is active but not set up yet. The owner enters the SMTP or Gmail details under WP Mail SMTP > Settings (never in chat or in the repo).
- **Note box spacing (23 December 2026):**
  - Blue `.note` boxes now have 1.5rem space above them when they follow other content.
  - Affects the Hotel, Hajj and Umrah pages, in both static and WordPress.
  - The rule is in `static-frontend/assets/css/pages/inner.css`, copied to the theme and minified.
  - Vercel will update after the push.
- **SMTP:** the owner must enter the Gmail App Password in WP Mail SMTP themselves. Claude does not handle passwords.
- **Spacing fixes (23 December 2026):**
  - Added space after card grids and lists when text, a link or a note follows (for example the Umrah page "Read our guide" link and the Holiday page).
  - Added space between the stacked sidebar cards on blog guides.
  - An automatic check of all 26 pages at 1366px and 390px now finds no blocks sitting with no space between them.
  - Rules are in `inner.css`, in static and the theme.
- **Planning question (23 December 2026):** the owner asked about building all phases locally and buying the VPS and domain at the end.
  - Advice given: build locally, but buy the domain now (Meta business verification, a business email, Search Console and SMTP all need it).
  - The VPS can be bought just before Phase 2 testing, because WhatsApp API webhooks and lead sources need a public HTTPS address.
  - The 1 January 2027 target is not realistic for all three phases if every purchase waits until the end.
  - Awaiting the owner's decision.
- **Owner decision (23 December 2026):** the VPS and domain will be bought only after the Phase 2 and 3 UI is built and tested locally. Not now.
- **Database question (23 December 2026):**
  - Recommended MongoDB Community Server (free): installed locally now, and on the same Hostinger VPS later.
  - Daily backups (`mongodump`) are to be kept off the server.
  - WordPress keeps its own MySQL database.
  - Awaiting the owner's OK.
- **VPS plan question (23 December 2026):**
  - Recommended Hostinger KVM 2: 2 vCPU, 8GB RAM, 100GB NVMe. On the screenshot it was $8.99/mo, or $215.76 for 24 months, renewing at $14.99/mo.
  - The VPS does not include a domain; the .com is bought separately for about $10 to $15 a year.
  - Purchase is still deferred until the Phase 2 and 3 UI is tested.
- **Hostinger cart (23 December 2026):** KVM 2, 24 months, $215.76.
  - It includes a free domain for one year (chosen after purchase) and free domain privacy.
  - Advised: leave Daily auto-backup ($6/mo) off, choose a France/Netherlands or India server, choose plain Ubuntu 24.04.
  - The owner is purchasing it themselves.
- **Architecture question (23 December 2026):** the owner asked about doing all three phases in WordPress instead of MERN.
  - Advice given: this is workable at this scale, as one custom plugin (`pqt-crm`) with its own database tables, roles and front-end dashboards, plus real server cron for automation.
  - Awaiting the owner's final decision.
- **Follow-up Q&A (23 December 2026):**
  - **Separate dashboards:** WordPress can give each role its own (Admin, Auto Leads, Team Member, Customer).
  - **Hosting:** if everything is WordPress, Hostinger Business or Cloud Startup shared hosting (with a free domain and server cron) is enough to start, and cheaper than a VPS. Upgrade later if needed. Hold the VPS purchase until the owner decides.
  - **Automation:** runs on the server around the clock even when office PCs are off. Lead finding is limited to legal sources: forms, Meta lead ads and comment-to-DM, WhatsApp, Google lead forms. No scraping.
- **Confirmed to the owner:** automation keeps running on shared hosting with the laptop off, through an hPanel cron job every 5 minutes, with work done in small batches.
- **Hosting recommendation (23 December 2026):**
  - Hostinger **Business Web Hosting**, 24 or 48 months, with the free domain. It has daily backups, cron and SSL.
  - Cloud Startup only if more power is needed.
  - Do not buy the VPS; if it was already paid, use the 30-day refund.
  - The owner is buying it now, which replaces the earlier decision to buy later.
- **Plan choice (23 December 2026):**
  - Hostinger now names its plans Premium, Unlimited and Pro.
  - Recommended **Unlimited** ($3.99/mo on the 48-month plan): daily backups, CDN, free domain, unlimited mailboxes.
  - Upgrade to Pro when the CRM goes live with staff, if resources get tight.
- **Domain and period (23 December 2026):**
  - Recommended domain: `pakqurtubatravels.com`. Backups: `pakqurtuba.com`, then `qurtubatravels.com`. No hyphens; .com over .pk.
  - Recommended period: 48 months (lowest rate, locked longest), or 24 months if the budget is tight.
- **Hosting purchased (23 December 2026):**
  - The owner bought Hostinger hosting (1 year, per their message) and claimed `pakqurtubatravels.com` as the free domain.
  - At the time it showed "Not registered". Next: click Set up, fill the contact profile, verify the ICANN email, turn on auto-renew.
- **24 December 2026:**
  - `pakqurtubatravels.com` is Active, expires 2027-12-23, auto-renew on.
  - hPanel still shows "Claim your free domain": either the domain was paid separately (ask support to apply the free-domain credit or refund it) or the checklist has not updated.
- **Invoice checked (24 December 2026):**
  - Unlimited Web Hosting, 1 year: $59.88. The renewal list price is $203.88 a year, so check for multi-year deals before 2027-12-23.
  - Domain and ICANN fee: $0. The free domain was applied, so the "Claim free domain" card is only stale.
  - Daily Backup is included.
  - Next: SSH key access for deployment (needs the owner's OK).
- **Hostinger connected (24 December 2026):**
  - The `hostinger@hostinger` Claude Code plugin is installed (MCP: mcp.hostinger.com, auto-update on).
  - Sign-in is pending: restart Claude Code, then sign in in the browser.
  - **Owner rule:** no change in the hosting without explicit permission, especially payments, paid add-ons and security.
- **Hostinger connection verified (24 December 2026, read-only):**
  - 0 websites so far.
  - Domains: `pakqurtubatravels.com` active until 2027-12-23.
  - One unused `free_domain` credit is still listed as pending_setup. It may be leftover, since the .com invoice was $0. Leave it alone unless the owner wants a second domain.
- **Hostinger website created (24 December 2026, owner approved):**
  - Empty website `pakqurtubatravels.com` on hosting account u982826216, datacenter India (Mumbai). Setup completed.
  - No WordPress installed yet: the local site will be migrated (archive + SQL) so no new admin password is created.
- **Live import (24 December 2026, owner approved):**
  - The local site was imported to Hostinger (archive + SQL through the WordPress import). Admin user, ACF key, content and media came across.
  - Prepared before upload: root `.htaccess`, WP Super Cache removed (use LiteSpeed Cache on Hostinger), `readme.html` and `license.txt` removed.
  - Checks:
    - all pages 200
    - https on, and http and www 301 to https://pakqurtubatravels.com
    - old .html URLs 301
    - wp-config, xmlrpc and .sql/.zip files return 403
    - the stray `database.sql` was emptied and blocked
  - Staging guard: mu-plugin `wp-content/mu-plugins/pqt-staging.php` forces noindex (meta + X-Robots-Tag). **Delete it at launch.**
  - Pending (needs SSH, owner permission asked):
    - `wp search-replace` for a few http:// links
    - shuffle salts
    - LiteSpeed Cache
    - server cron (DISABLE_WP_CRON)
    - password-protect staging
- **Live security and fixes (24 December 2026, owner approved):**
  - SSH turned on. A DB backup is kept in `~/backups` (chmod 600, outside public_html).
  - `wp search-replace`: http to https (1707 replacements) and mhshabbir19@gmail.com to **pakqurtubatravels@gmail.com** (47). Theme default and seed updated to match.
  - Salts shuffled. `DISALLOW_FILE_EDIT` and `DISABLE_WP_CRON` set. Server cron runs `wp-cron.php` every 5 minutes.
  - **LiteSpeed Cache** (free): page cache on; its minify, combine and lazy-load are off because the theme already handles them.
  - **Wordfence** (free): alerts go to the official email, locks out after 5 failed logins.
  - Security headers added: HSTS, nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy.
  - Official agency number from the domain WHOIS: **+92 311 1276454**. The site keeps the test number (the old test number) for now, at the owner's request.
  - The owner says the site is approved. Noindex mu-plugin still in place pending the launch decision.
  - SMTP: not configured. Claude does not create or share passwords; the owner sets the mailbox password or Gmail App Password.
- **Launch (24 December 2026, owner: "official site live"):**
  - Official number **+92 3111276454** replaced the test number on the live site: 52 text replacements, tel: and wa.me links updated.
  - Theme default, convert.mjs and the seed updated to match.
  - Staging noindex mu-plugin removed and `blog_public` set to 1. The site is now indexable: robots `index, follow`, sitemap at /sitemap_index.xml.
  - Next: GA4 + Search Console (owner), sitemap submit, PageSpeed report, SMTP App Password (owner).
- **Email plan (24 December 2026):**
  - The Hostinger mailbox is free for the first year only (per the plan page); check the renewal price before 2027-12-23.
  - Use `info@pakqurtubatravels.com` only as the SMTP sender. Leads are stored in the WordPress Leads/CRM database and notifications go to pakqurtubatravels@gmail.com (and staff emails in Phase 2).
- **Subscriptions check (24 December 2026, read-only):**
  - **Starter Business Email:** trial, auto-renew ON, renews $7.08/yr on 2027-12-24.
  - **Ecommerce Growth:** trial add-on, not needed, auto-renew ON, renews $23.88/yr on 2027-12-23. Recommend turning auto-renew off (asked the owner).
  - **Hosting:** renews $203.88 on 2027-12-09.
  - **.COM:** renews $20.19 on 2027-11-26.
  - Mailbox `info@pakqurtubatravels.com` created by the owner.
  - WP Mail SMTP not configured yet: mailer is still the default PHP mail and no password is set.
- **Auto-renew off (24 December 2026, owner approved):** Ecommerce Growth (unneeded). It ends 2027-12-23 with no charge. Email, hosting and domain stay on auto-renew because they are needed.
- **24 December 2026:**
  - SMTP live test passed: the test email and a test lead both reached the official Gmail Inbox, sent from the info@ mailbox. The test lead was deleted.
  - The Vercel preview is now noindex (X-Robots-Tag header; its sitemap is removed at build). The live site is pakqurtubatravels.com.
  - SSH is kept on at the owner's choice, for the next phases.

## WhatsApp message made professional
- Website forms now open WhatsApp with a proper message: a greeting, the service, "Trip details" and "Contact details" sections with bullet points, a polite closing, and the site name.
- Labels were fixed (Travellers instead of "Umrah details", "(optional)" removed), and dates are shown in a readable format.
- Tested in headless Chrome on the static build (hero quote form and contact form). Static and theme bundles were rebuilt and minified.
- Uploaded to the live site (site.min.js) after owner approval; LiteSpeed cache purged; the live file is confirmed served with the new version.

## Staging site
- Free Hostinger staging created at staging.pakqurtubatravels.com (files in public_html/staging, separate database). No new subscription or charge appeared in billing.
- Staging has "Discourage search engines" on (pages show noindex, nofollow; robots.txt disallows all). It uses the owner's test phone and email; WP login credentials are the same as live.
- Live is unchanged: index,follow and the official number.
- Workflow from now on: every change goes to staging first. After the owner approves, only the changed files go to live. Hostinger's one-click publish is never used, because it would overwrite live leads and the official contacts.

## Form bot protection (free, no third-party service)
- Every CF7 form now has a hidden honeypot field (pq_website). The site's own script adds a token, and a submission sent less than 2 seconds after the page loads is refused. Failed checks are marked as spam, so no email is sent and no lead is saved.
- Files: inc/forms.php and assets/wp/cf7-bridge.js (plus .min). There is no visible UI change.
- Tested on staging first, then put live on the owner's instruction. Live results: a direct bot POST got "spam", and a real browser submission got "mail_sent". The test lead was deleted.
- Staging email is not sending: WP Mail SMTP on staging cannot authenticate, because the copied password does not decrypt there. The owner needs to re-enter the mailbox password in WP Mail SMTP on staging.

## Google Analytics (GA4)
- GA4 gtag.js G-N0FEFVL9C3 (gtag config) was added in inc/seo.php (async, in the head). It is printed only when the site is public and the visitor is not logged in, so staging, local copies and admins are not counted. It is live and verified.

## Vercel preview noindex fixed
- Vercel deploys had been failing because buildCommand was longer than the 256-character limit. The build now runs from vercel-build.sh. The deploy succeeds, and the preview serves X-Robots-Tag: noindex, nofollow and a robots.txt that disallows all.
- Also done today: Search Console was verified with a DNS TXT record, and the CDN security level was set to off by the owner.

## Phase 2 plan document
- docs/Phase-2-Plan-Lead-Generation-CRM.docx covers lead sources and their limits, the lead flow, the three dashboards, outreach rules, the build approach and security, what is needed from the company, a four-stage work plan, and the decisions the owner needs to make. It is waiting for owner approval; Phase 2 has not started.

## Owner decisions on the Phase 2 plan
- Build inside the current WordPress site and hosting (no MERN or n8n). Keep the official WhatsApp number (no new number). The chatbot gets more free fixed answers for now; paid AI comes later. Phase 2 must not start until the owner says so after reading the document.
- Owner added: build all dashboards first (frontend and backend) on staging. Nothing paid. Use the owner's own number for testing and protect it (no bulk, minimal sends). Contact only people who are publicly seeking these services: one WhatsApp message if they shared a number, plus agency comments or DMs drafted for posts. Not started yet.

## Lead details fix
- Bot-check fields (pq_human, pq_elapsed) were showing in the Lead details. They are now skipped when a lead is saved, and travel months show as words (January 2027 instead of 2027-01). The fix is in inc/leads.php, deployed to staging and live (with owner approval). Existing leads were cleaned: 2645 on live, and 3 test leads on staging.

## Phase 2 Step 1: CRM login and roles (staging)
- New plugin at wordpress-plugins/pqt-crm, kept separate from the theme. It runs only on /crm/ requests, so the public site is untouched. To go live: copy the folder and activate it.
- Roles:
  - Supervisor: the WP administrator. Full site + CRM. The only role that can create CRM Admins.
  - CRM Admin, e.g. CEO: CRM only. Can add staff, but not other CRM Admins.
  - Manager.
  - Team Member.
  - Auto Leads Operator.
  - Every page and action checks capabilities on the server. CRM-only users are redirected away from wp-admin and get no admin bar. Self-registration stays off.
- Pages: branded /crm/login/, Overview (role, access list, activity, team counts), Team (add a member; they set their own password from the email link; change role; deactivate signs them out everywhere), Activity log, My account, and the access-denied and 404 states.
- Security:
  - Nonces on every form.
  - 5 failed sign-ins → 15-minute lock.
  - Deactivated accounts are blocked everywhere.
  - Sign-ins, failed sign-ins and team changes are logged (table wp_pqt_activity).
  - Pages are noindex and never cached.
- Design: same colours, fonts and logo as the website. Subtle animations that respect reduced motion. Mobile drawer.
- Floating "CRM help" assistant: free and rule-based. It only explains pages and actions the user's role allows, and is built to swap in AI later.
- Tested on staging: the role matrix was checked server-side (CEO, Agent, Supervisor), and desktop and mobile were checked visually. Test accounts test.ceo@example.com and test.agent@example.com exist on staging only.

## 2026-12-24 — CRM Step 1 revisions (v0.2, staging)
- Login wave no longer overlaps text; modern "Back to website" link.
- Forgot password now sends a request to Supervisor/Admins (shown on Team page); they set a new password.
- Team page: full-width table, add-member form below with username, password (Generate), role and photo; credentials shown once with Copy.
- Member page: edit details/photo, set new password, role, deactivate, Move to Bin; Bin page with Restore / Delete permanently.
- View someone's dashboard (Supervisor and Admins; nobody can view the Supervisor), logged.
- Roles renamed: "CRM Supervisor", "Admin - PQT CRM". Admins can now create other Admins (owner decision).
- Assistant answers updated. Existing passwords cannot be viewed, only reset (they are encrypted).

## 2026-12-24 — CRM v0.3 (staging)
- "View their dashboard" is now read only: Supervisor/Admin stay signed in as themselves; forms are off while viewing; Return just closes the view.
- Activity log: filter by team member.
- My account: everyone can change their own photo and password, and see their password.
- Passwords: kept encrypted (AES-256-GCM, key from wp-config salts) so the member, Supervisor and Admins can press Show (owner decision). Website administrator passwords are never kept. Old passwords show "Not saved yet" until changed.
- Login page: wave sits under the headline, no page scroll on desktop.

## 2026-12-28 — CRM paused
- CRM work paused at the owner's request. Created an empty package-calculator.md for the owner's site-work prompt.

## 2026-12-28 — Ramadan 2027 packages + Package Calculator (staging, waiting for approval)
- Prompt: package-calculator.md. Posters saved in assets/ramadan-2027 (WebP copies in wordpress-theme/tools/media/ramadan-2027, uploaded to staging media).
- Owner decisions: prices are per person in PKR; logos/claims on the poster are genuine; children and infants use the adult rate for now (editable in ACF); use current company name/numbers.
- New: Theme Options > Package Calculator (10 tabs, options id pq_calc) is the single source for packages, prices, child rules, charges, texts. Theme Options gets a "Ramadan Promotional Popup" tab.
- New pages: /package-calculator/ and /packages/ramadan-umrah-2027-{value,gold,diamond,platinum}/. Ramadan section + comparison on /umrah-packages/ (#ramadan-2027), homepage calculator section, homepage popup (5s, once per session), menu + footer links.
- Calculator links use ?pkg=code (WordPress reserves ?package=).
- Tests passed on staging: 305,000 / 960,000 / 1,500,000 / 1,920,000 / 2,050,000; mixed rooms; caps; popup centred desktop/mobile, Esc closes; price change in ACF shows on all pages (then restored).
- Open: Platinum Sharing 340,000 is lower than Diamond Sharing; confirm with owner. Backups: ~/backups/staging-*-20261228.
- Seed: wordpress-theme/tools/seed-calculator.php (safe to re-run, never overwrites prices).
- Update (28 Dec): phone number moved to the top bar; "Package Calculator" is now a button beside "Get a quote" (removed from the menu links); Umrah is a dropdown with All Umrah packages, the 4 Ramadan packages and the calculator (header + mobile); estimate box sticks while scrolling; popup shows on every homepage load (Theme Options > popup frequency), image never cropped. Script: tools/seed-menu-umrah.php.
- 2026-12-28: Calculator print/PDF fix: no blank pages (only the estimate prints), logo waits to load. Staging.
- 2026-12-28: Calculator, Ramadan 2027 packages, popup, header changes deployed to LIVE (backups: ~/backups/live-theme-20261228.tgz, live-db-20261228.sql). Platinum Sharing 340,000 confirmed by owner.
- 2026-12-28: WhatsApp icon fixed site-wide (icon--fill) and popup delay 5s -> 3s, staging + live.

## CRM v0.4 (28 Dec 2026, staging only, waiting for owner approval)
Owner reported Step 1 not approved: WP admin was auto "CRM Supervisor", "View their dashboard" leaked into every page, passwords could be revealed.
- Root causes: roles.php made every WordPress Administrator `pqt_super`; CRM accounts were WP users signing in with wp_signon; viewas.php kept a site-wide cookie so pqt_crm_subject() swapped the account on every page; vault.php kept an AES copy of each password and the UI decrypted it.
- Fix: CRM has its own tables (`{prefix}pqt_crm_accounts`, `pqt_crm_sessions`, `pqt_crm_tokens`; activity log kept with actor_name/subject_id/legacy). Argon2id hashes, random session tokens stored as SHA-256, `__Host-` HttpOnly Secure SameSite=Lax cookie, per-session CSRF, login rate limits, generic errors, no-store headers. WordPress login gives no CRM access and CRM login gives no wp-admin access.
- Roles: CRM Supervisor (exactly one, owner) > Admin > Manager > Team Member / Auto Leads Operator. Only the Supervisor creates Admins. Nobody can see a saved password.
- Preview: /crm/member-dashboard/?id=N, read-only, scoped per request, logged (actor + subject). POST is rejected. Supervisor previews anyone, Admin previews Manager and below, Manager previews Team Members/Operators.
- Ownership transfer: My account > Transfer CRM ownership (current password + confirm), emailed single-use link (48h), recipient sets own password, atomic swap under a DB lock, sessions revoked, audit + emails; cancel and decline supported.
- Server commands: `wp pqt-crm status`, `wp pqt-crm migrate --owner-email=... --yes`, `wp pqt-crm recover-owner --email=... --yes` (documented company recovery, needs hosting access).
- Staging migrated: Hassaan (mhshabbir19) is the only Supervisor, setup link emailed; demo WP users (Test Agent, Test CEO, old Hassaan WP user) deleted; 1 reversible password copy removed; old WP CRM roles/caps removed.
- Backups: ~/backups/staging-crm-plugin-v03-20261228.tgz, ~/backups/staging-db-pre-crm04-20261228.sql. Rollback = restore both.
- 2026-12-28: Staging email fixed (WP Mail SMTP user/from had become info@staging..., password copied from live server-side). CRM setup link re-sent to the Supervisor.

- CRM staging fix: password-link form no longer tied to IP; failed password set attempts now logged.
- CRM: account page now shows a new photo/name right after saving (stale signed-in data fixed).
- CRM: reloading a page after saving a form no longer shows the "Confirm Form Resubmission" prompt.

## CRM v0.5: Lead foundation (staging only, 28 Dec 2026)
- New: Leads list (My / Unassigned / Inbound / Outbound / Qualified / All open / Closed, filters), lead page with 14-stage sales pipeline, qualification, notes, calls, history, follow-ups, contact permission and opt-out.
- Handover: anyone who works leads can pass their own lead to anyone with a required comment; anyone can take an unassigned lead; managers and above assign any lead.
- My tasks, unified Inbox (structure ready, channels not connected yet), Outbound discovery (add found public enquiries, suggested reply, convert to lead, duplicate-link check).
- Automation settings (Supervisor/Admins): General, Inbound, Outbound, Channels, AI, Follow-ups, Assignment, Security, plus Emergency stop. Connection keys are Supervisor-only, encrypted, never shown again. Everything that sends starts OFF with test mode ON.
- Single capture function for every future source: duplicate merge by phone/email, webhook idempotency, opt-out suppression list (hashed), auto-assignment (manual / round robin / by service, returning customers to the previous owner). AI and automation actions are never attributed to an employee.
- Tests: 77/77 pass on staging, test data removed. Backups: staging-crm-plugin-v04-20261228.tgz, staging-db-pre-crm05-20261228.sql. Live untouched.

- CRM architecture audit written: docs/CRM-Architecture-Audit.md (48 questions answered, options A/B/C compared, findings C1-L3, recommendation: keep plugin + DB queue + cron CLI worker; no n8n/VPS yet). No CRM code changed.

## CRM v0.6: architecture audit fixes (staging only, 2026-12-28)
- Public website pages no longer load CRM code. Only /crm/, the CRM REST hooks, cron and CLI load it (C1).
- Database job queue with a separate PHP worker. Staging system cron runs it every minute. The job queue has:
  - atomic claim, leases, back-off retries and a dead-letter list with a Retry button;
  - daily purge and an hourly health check with email alert (C2, H2).
- Signed webhooks: Meta (HMAC signature) and Google Ads lead forms (key). Each event is stored once, answered fast (about 350 ms) and processed by the worker.
- Channel layer: WhatsApp Cloud API, Messenger, Instagram and email. Every send is queued and checked twice: emergency stop, opt-out, channel switch, takeover, 24h window and consent.
  - Test mode simulates sends.
  - Delivery reconciliation: a timeout or a worker crash gives "not confirmed". The message is never resent automatically.
- Dedicated encryption key PQT_CRM_SECRET_KEY, set in staging wp-config. It was generated on the server and never shown. Old keys can still be read, so it can be rotated (H3).
- Two-step sign-in (authenticator app with 8 backup codes) under My account. The Supervisor can switch it off for a person who lost their phone, or run `wp pqt-crm mfa-reset` (H5).
- Contacts table (one person, many enquiries), lock during capture to prevent duplicates, migrations with a version number, and lead list pagination.
- Regression tests are in the repo in pqt-crm/tests. Staging: v0.4 102/102, v0.5 77/77, v0.6 54/54. Test data was cleaned and the owner's 5 accounts were kept. A README was added.
- Backups: ~/backups/staging-crm-plugin-v05-20261228.tgz and staging-db-pre-crm06-20261228.sql.
- Deferred: views still contain some logic (M6). Load testing and a restore drill come next, before production automation.

## 2026-12-29 — Umrah 2026 packages (poster, January 2027 departures), staging only
- Checked against the Ramadan 2027 packages. All 6 are different (season, dates, prices), so nothing is duplicated.
- New season "Umrah 2026", 6 packages: PKR 282,000 to 390,000 Sharing, plus Quad/Triple/Double as on the poster.
  - Saudia from Lahore. Departures 18, 19, 21 and 22 January 2027, returning 7 to 11 February, 21 days (12 nights Makkah, 8 nights Madinah).
  - Children and infants pay the adult rate (as for Ramadan). The packages hide automatically after 22 January 2027 (valid to).
- 6 package pages: /packages/umrah-2026-…/ with Yoast titles (55 characters) and descriptions (149 to 157 characters).
- New ACF field "Package seasons" (Package Calculator > Package Management). Each season sets its order, link name, eyebrow, heading and text.
  - The Umrah packages page (#ramadan-2027 then #umrah-2026), calculator step 1 and the comparison tables are now grouped by season.
  - Package pages compare only within their own season.
- The owner asked to keep Ramadan highlighted: Ramadan 2027 is shown first everywhere, its poster is the first popup slide, and the popup's main button still says "View Ramadan Packages".
- Popup is a carousel: Ramadan 2027 poster, then the Umrah 2026 poster (WebP 149KB).
- Seed: wordpress-theme/tools/seed-umrah-2026.php (safe to re-run, never overwrites prices).
- Backups: ~/backups/staging-theme-20261229.tgz and staging-db-pre-umrah2026-20261229.sql.
- Waiting for owner approval before live.
- 2026-12-29 (later): The owner approved staging. Deployed to LIVE (backups: ~/backups/live-theme-20261229.tgz and live-db-pre-umrah2026-20261229.sql).
  - Expired packages: once a package's "valid to" date has passed, its page shows a clear message ("departure dates have passed") with a "See current Umrah packages" button. Its prices, calculator button and comparison are hidden, and it drops out of the calculator and Umrah page automatically. The text can be edited in ACF (Calculator Content tab). Tested on staging by back-dating one package, then restored.
  - Popup arrows were covered by the poster image, so they could not be clicked. They are now on both sides of the image.
  - Calculator: fixed a JS error when a count is typed and Tab is pressed (pre-existing).
  - Playwright browser test on staging and live, desktop 1366 and mobile 390: 12 of 12 calculator totals correct (new and Ramadan packages), popup carousel works with Ramadan first, 0 JS errors.
- 2026-12-29: Chat assistant knows every live package (new inc/chat-packages.php).
  - Answers are built from the calculator data, so prices always match ACF, and expired packages drop out by themselves. Nothing is typed into the chatbot script by hand.
  - It understands: season lists ("Ramadan packages", "ramzan", "umrah 2026", "january package 3"), each package (hotels, distances, all room prices, dates, inclusions, links), hotel names (which packages use them), price questions in Roman Urdu ("kitne ka", "qeemat", "price please"), and the calculator.
  - Tested in a browser with Playwright on staging: all answers correct, 0 JS errors.
  - Deployed to LIVE with the owner's OK. Playwright test on live: all answers correct, 0 JS errors.

## 2026-12-29: Chat assistant common questions
- Chat now answers "tell me prices" with every current package price, read from the calculator data.
- Added about 23 everyday questions (English and Roman Urdu): office, hours, contact, booking, payment, inclusions, meals, ziyarat, children, rooms, flights, dates, visa time, passport, women travellers, elderly, groups, insurance, discount, Hajj price, greetings and thanks.
- Fixed a PHP 8 error that briefly broke staging. Tested 15 questions on staging, with no errors. Live deploy is waiting for approval.

## 2026-12-29: Floating WhatsApp and chat buttons
- They now appear with an animation as soon as the page opens. They hide only while they would cover a field or button of the hero enquiry form (on mobile, until you scroll a little past it). On staging and live.
- Homepage popup now opens with focus on the dialog, so the close button no longer shows a focus ring on open (Tab still reaches it). On staging and live.

## 2026-12-29: Eight new travel guides, load more, calculator section
- 8 SEO guides added as posts (staging and live), seeded by wordpress-theme/tools/seed-blogs-2026.php: Umrah package price, Ramadan Umrah, how to perform Umrah, Umrah visa from Pakistan, Umrah with elderly parents, Umrah for women, ziyarat places, best time for Umrah. Each has a unique Yoast title (53 to 60 characters) and description (147 to 160), one H1, a table of contents, internal links and common questions.
- The blog page shows the newest 6 guides with a Load more guides button. All cards stay in the HTML for crawlers.
- Homepage calculator section: the text sits at the top and stays in view (sticky) on desktop instead of being vertically centred.

## 2026-12-29: CRM inbound intake (staging)
- Website forms (Contact Form 7) now also create CRM leads. Each lead records the service, travel month, passengers, consent, contact preference, the first landing page, UTM and Google or Facebook click, and the page it was sent from. Repeat enquiries merge into the same lead.
- The chatbot "Talk to a person" reply and a new "call me back" reply show a short call-back form. It sends the name, phone and chat transcript to the CRM as a high-priority lead.
- New leads are assigned automatically when Settings > Assignment is set to round robin or service (it is currently manual). The assigned person gets a call task due in one hour and an email without customer details.
- A thank-you email goes only with consent, and only when automation and the email channel are on. Both are currently off.
- Tests: v07 64/64, v04 102/102, v05 77/77, v06 53/54 (the one failure was a leftover QA lead from a manual test, now removed).
- CRM sidebar menu now scrolls. Chat form buttons and inputs are at least 48px.

## 2026-12-29: WhatsApp popup instead of new tab
- Website forms (contact, enquiry, quote stepper, calculator) no longer open WhatsApp in a new tab after submit.
- A small in-page popup now shows the ready message with "Send on WhatsApp" and "Copy message". The enquiry is still saved through CF7 either way.
- Tested on staging and live, desktop and mobile: popup opens, no new tab, Escape closes, no JS errors. Theme files only; the CRM is still staging only.

## 2026-12-29: CRM UI fixes (staging)
- Leads list: Asana-style "Assign" picker in the Owner column (search, pick person, short note, Assign). Tested: hand-over saved with comment.
- Fixed the picker panel opening off screen on the right (card animation kept a transform; now it clears after the animation).
- Lead page no longer scrolls sideways on mobile (long text wraps). Simple 5-step progress, "Add lead" form folded by default, sidebar scrolls.

## 2026-12-29: Whole CRM UI pass, every role, three screen sizes (staging)
- Tested by logging in as Admin (same screens as Supervisor, incl. Automation settings), Manager, Team Member and Auto Leads Operator at 1366, 768 and 390 px: every page 200, no PHP or JS errors, no sideways scroll.
- Overview: "Your access" folded into "What I can do here", technical "What comes next" removed, recent activity shows real work (no sign-in noise). Sidebar "Coming next" box removed.
- Team: status/role badges on one line, search and Add member side by side, buttons no longer break, add-member form folded, member cards on mobile.
- Automation settings: Lead assignment table no longer widens the page on mobile/tablet.
- Lead page: "Reason" and "Booking value" only show when needed (hidden attribute fix).
- Discovery: add form folded; shorter plain help text. Inbox: website chat badge updated. Activity log: IP on one line; "handed over a lead" wording.
- Checked functions: Team Member updates progress and notes on own lead, is blocked from other leads and Team page; Auto Leads Operator adds a found enquiry; picker hand-over works.

## 2026-12-29: CRM made self-explanatory (staging)
- Leaving members: when someone is deactivated or moved to the Bin, their open leads move automatically to an active Admin (unassigned if no Admin), with a note in the lead history. No more "Former member".
- Admins can now create other Admins. Only the Supervisor can edit, deactivate or delete an Admin.
- Every page has one plain line under the title saying what it is for. Leads tabs show what each tab means.
- Lead page: click a step in the progress bar to update it (Booked asks first); a line explains the current step; "Booking value" says it is a company record only, never sent to the customer; every card has a short description; automatic history folded behind "Show automatic history"; spacing fixed; Delete lead moved to the left, away from the CRM help button; contact permission card no longer breaks.
- Tests: v04 102/102 (updated for the new Admin rule), v05 77/77, v06 54/54, v07 64/64. Sweep as Admin at 1366/768/390: 19 pages, no errors, no sideways scroll.

## 2026-12-29: Tasks for every hand-over, Booked tab (staging)
- Whenever a lead is given to someone (by hand with the picker or Hand over, or automatically), a "contact the customer" call appears in their My tasks. Open calls on that lead move with it to the new person, so nothing is duplicated or left behind.
- Leads has a new Booked tab for confirmed bookings; Closed now holds only Lost, Closed and Opted out.
- My tasks page explains that leads themselves are in Leads > My leads.
- Tested in the browser (hand-over and take-back, one open task only) and v04-v07 all pass.

## Duplicate enquiry alerts and WP Leads link (staging)
- When a customer enquires again with the same phone or email, the existing lead gets a repeat entry in its history (always visible), an "Asked again" badge in the leads list for 7 days, and a call-back task for the owner (only one open at a time). If the lead has no active owner, it is marked for action now.
- WP dashboard Leads (pq_lead) now say they are backup copies only, with an "Open in CRM" link in the row and in a side box. This only shows where the CRM plugin is active (staging for now).
- Tests: v04 102/102, v05 77/77, v06 54/54, v07 64/64. Test lead 174 removed.

## New leads go to Admins in turn (staging)
- New assignment option "Admins in turn" in Automation settings > Assignment: each new lead without an owner goes to one active Admin, taking turns. New Admins join automatically, away Admins are skipped. Returning customers still go to their earlier handler.
- Staging is set to this option. Lead L-00198 was given to Admin Copy. Tests: all four suites pass.

## Package calculator leads (staging)
- The calculator summary now has an optional name and phone box. When the visitor fills the phone and presses "Send estimate on WhatsApp" or "Request booking confirmation", the estimate goes to the CRM as a lead (source Website form, detail Package calculator, with package and passengers), then assigned like other leads. Without a phone number nothing is sent.
- New CRM route pqt-crm/v1/calc-lead (bot trap, 5 per hour per address). The box only shows where the CRM plugin is active.
- Browser checked at 1366 and 390: lead created and assigned to an Admin, no errors, no side scroll. Test lead removed.
- Changed after feedback: the number box is no longer inside the estimate (it made the page long). It now opens as a small popup when the visitor presses WhatsApp or booking, with Continue and Skip, asked once per visit. Checked at 1366 and 390.
- The two calculator buttons now do different things. "Send estimate on WhatsApp" opens WhatsApp (the number is asked once, with Skip). "Request booking confirmation" opens a request popup that needs a name and number (no Skip) and sends the request to the CRM; the team calls to confirm. Print and Copy also ask once, with Skip. Without the CRM (live today) the booking button works as before.
- A repeat enquiry now names where it came from in the history and the call-back task, for example "(Package calculator: booking request)".
- Lead page: a calculator estimate now shows as a clean table (package, dates, travellers, each price, bold total, "estimate only" note) instead of one long paragraph. The text sent from the calculator no longer carries the disclaimer and site link.
- Lead header badges (stage, qualification, service, High priority) now share one size and shape.
- Cleanup: all 8 dummy CRM leads on staging (28, 54-57, 198, 222, 225) deleted with their tasks, history, conversations and opt-out rows, plus the 2 WP Leads backup copies. Live had no leads. Staff accounts kept.
- Second cleanup: 2 more test leads (227, 228) and their WP backup copy deleted, test account t8qa removed with its 30 sessions. Staging now has 0 leads and only the owner's 5 accounts.

## My bookings form is no longer a sales lead (staging)
- The "My bookings" form (Theme Options bookings_form) is for customers who already booked. If their phone or email is in the CRM (any stage, booked first), the request joins that lead as a "Booking status request" history line and the owner gets a reply task "send the customer their booking status". If the number is not in the CRM, a lead is made marked "Booking status request" so the team can look it up. Tested with two test customers (removed after); v05 77/77, v07 64/64.

## CRM live on pakqurtubatravels.com (2026-12-29, owner approved)
- Backups first: ~/backups/live-wpcontent-20261229-1111.tgz and ~/backups/live-db-precrm-20261229-1111.sql.
- Copied the pqt-crm plugin from staging (without the tests folder) and the staging theme fixes (calculator popup and CSS/JS, chat call-back form, WP Leads "Open in CRM"). The live acf-json file was newer than staging, so it was left alone.
- Activated the plugin and flushed permalinks: /crm/login/ is live with noindex. Website pages checked at 1366 and 390: no errors, no side scroll.
- Only one CRM account: the Supervisor (@mhshabbir19). No password was made; the set-password email was sent to the owner.
- Settings: automation off, test mode on, all messaging channels off, thank-you email off, Google/Meta ads off. Website forms, chatbot and calculator capture on. Assignment "Admins in turn" with the Supervisor as fallback, so while there is no Admin every lead goes to the Supervisor with a call task.
- Server test: a test form lead was created, assigned to the Supervisor with a call task, no message sent; then deleted. Live CRM has 0 leads.
- WhatsApp stays as it is on the live site (normal number and buttons, no API).

## Leads accounts guide
- docs/Leads-Accounts-Setup-Guide.pdf: step-by-step guide in Roman Urdu for the owner: what is free and what is paid (only ads, company-first WhatsApp messages and paid AI cost money), documents for Meta verification, Meta Business, WhatsApp coexistence, developer app, Google Ads and One Tap, and what to share and never share.
- docs/Company-Requirements-for-CRM-Integrations.pdf: English list for the company of documents, account access (Admin access, not passwords, with reasons) and management decisions needed for the Meta, WhatsApp and Google connections.

## Staff reminders for late calls and the live worker (staging and live)
- New background job every 15 minutes: an open call or follow-up that is 2 hours late emails its owner once; at 24 hours late the Supervisor and active Admins get one email listing such calls. Only Monday to Saturday, 10:00 to 19:00 Pakistan time. Staff only, nothing goes to customers. Hours and on/off are in Automation settings > Lead assignment.
- A red "calls are late" bar shows at the top of every CRM page (except My tasks) for the person whose calls are late.
- The "new lead" email setting now says plainly that the person gets an email.
- Tested on staging with a test lead (owner email, no repeat, escalation email, no repeat), then removed. Browser check of the bar was not possible without a test login.
- Live: server cron added for the CRM worker (every minute). First run: 6 jobs done, 0 failed. Staging already had its worker.

## WhatsApp and call click counts, more chatbot answers (staging and live)
- Every WhatsApp and call button click on the website is counted: day, kind, page and place only (header, footer, chat, popup, page), no personal data, at most 60 an hour per address. New table pqt_crm_clicks (plugin 0.6.1). Overview shows a card for Supervisor, Admin and Manager: WhatsApp clicks and call clicks in the last 7 days, WhatsApp today, and the top pages.
- Chatbot: 15 new fixed answers in English with Roman Urdu keywords: ticket date change and refund, baggage, flight quotes, hotel only, transport and pickups, holiday tours, visit visas, Hajj registration, Umrah preparation and Ihram, money and cards, SIM and internet, customers living abroad, booking status, complaints, jobs. Short risky keywords were avoided (the matcher matches inside words).
- Tested on staging and live: click beacons counted (test counts cleared after), 11 sample questions matched the right answers, no JS errors.

## 2026-12-29: Office hours 10:00 to 21:00
- Office closes at 9pm, so every "10:00 to 19:00" is now "10:00 to 21:00": contact hours option, page texts (21 DB rows on live and staging), chatbot callback text, CRM ack email, CRM settings help.
- Staff late call reminders now run until 21:00. CRM business hours end default is 21:00.
- Live and staging both updated, cache purged.

## 2026-12-29: Requirements PDF, Google Business Profile
- Added item 10 (Google Business Profile Manager access) and a "If some documents are not available" box to docs/Company-Requirements-for-CRM-Integrations.pdf.

## 2026-12-29: Find us on Google link
- Footer: "Find us on Google" link under the address, to the Google Maps listing (cid link). Editable in Theme Options > Contact: Contact Google Maps Link and Link Text.
- Organization schema now has hasMap and sameAs with the Maps link.
- Live and staging updated.

## 2026-12-29: Address links to Maps, outbound search helper, automatic follow-ups
- Footer address itself now links to Google Maps (tooltip "Find us on Google"); the extra line is removed.
- Outbound discovery: "Search for new enquiries" card with ready-made searches per keyword (Google past week, Facebook posts, Facebook groups, Reddit). Added posts are read automatically: service, relevance score, dates/passengers/city/budget, adverts and excluded words flagged, stale posts flagged, suggested reply. Duplicate check also by text.
- Follow-ups: hourly job gives the lead owner a follow-up task when a worked lead has no open task and no contact for 24h, then every 72h, at most 3, office hours only. Never for opted-out, lost, closed or booked leads. No message to customers. Tested on staging and cleaned up.

## 2026-12-29: CRM Reports page, chatbot cheapest and closest hotel
- New CRM page Reports (Supervisor, Admin, Manager): period 7/30/90/365 days; enquiries inbound vs outbound, bookings, conversion; pipeline funnel; sources with bookings; services; outbound discovery results; WhatsApp/call clicks; team performance (leads, contacted, booked, closed, tasks done, late now); running costs (Rs 0 while no paid service is on).
- Chatbot: "cheapest" answer (5 lowest priced packages) and "closest hotel" answer (Makkah hotels nearest the Haram), both from the live package data. Discount answer no longer catches "sasta" or "cheap".

## 2026-12-29: CRM user guide PDF
- docs/CRM-User-Guide.pdf (English, with live screenshots) made for the owner: roles, sign-in, every CRM page, settings tabs, daily routine, what waits for company access. Kept on this computer only, not pushed, because the Team and Activity screenshots show staff emails and IP addresses.
- Guide updated: new section "The lead page, step by step" with 5 screenshots of a test lead, plus the leads list and My tasks with that lead. The test lead (L-00004, "Sample Customer (guide test)") and its task and history were deleted from live afterwards. PDF still kept locally only.

## 2026-12-29: GPT audit prompt reviewed
- Reviewed the GPT implementation prompt against the code. Already built: queue, worker, cron, channel adapters, webhooks, MFA, ownership transfer, attribution. Waiting on access: Meta channels, Lead Ads, Google Ads, Google Business Profile API. Missed and buildable now: automatic scheduled outbound search, AI assistant engine, automatic customer follow-up messages (with mock tests). Waiting for the owner to approve starting them.

## 2026-12-31: Folder organised
- Nothing deleted. Moved: audit to `docs/architecture/`, PDF guides to `docs/guides/`, package-calculator.md and the .docx files to `docs/requirements/`, the credentials file to `private/` (added to .gitignore with the off-GitHub guide). README link updated. `claude.md`, `summary.md` and the Vercel files stay at the root because tools need them there.

## 2026-12-31: 3 automation items built on staging (not on live yet)
- New `pqt-crm/includes/automation.php` (loaded after webhooks), mock fixtures in `pqt-crm/data/mock-search.json`.
- **Automatic outbound search:** providers Test data (mock, test mode only), Brave Search, Google Programmable Search. Takes a few phrases in turn per run, daily limit, scores with the existing analyser, stores relevant finds for review (never auto-answered). Scheduled through the queue by Settings > Outbound frequency. "Run discovery now" button on Settings > Outbound. New Connections group "Outbound search" (Brave key + the Google search key/engine id moved there).
- **AI assistant:** free built-in engine (English, Urdu, Roman Urdu; fills empty lead fields, sets qualification, one question at a time, live calculator prices) or Anthropic Claude with a key (model setting, default claude-haiku-5-5, daily cap, falls back to built-in). Safety check: no booking confirmation, no price not in approved data. Handover replies first, then pauses AI and adds a call task. Runs on every customer message when AI is on. "Test AI response" box on Settings > AI (sends nothing).
- **Customer follow-up messages:** optional switch in Settings > Follow-ups with message text ({name}, STOP line) and optional WhatsApp template; sent through the normal send rules (opt-out, consent, 24 h window, emergency stop, test mode simulates).
- Tested on staging: mock search added 5 finds, second run 0 (duplicates), job post and old post filtered; AI tests in all 3 languages; handover pauses AI; paused chat, opt-out and emergency stop all block sends. Test lead removed, settings restored. The 5 "[Mock test data]" finds stay on staging Outbound for the owner to see; delete at final cleanup.

- Same day: Outbound demo posts now show "Test post, it has no real link" instead of a broken link. Outbound and AI settings descriptions rewritten in plain words (what demo posts, Brave and Google mean; AI assistant is for WhatsApp/Facebook/Instagram/email replies, not the website chatbot; private Facebook groups cannot be searched).

## 2026-12-31: Real outbound search working (Serper.dev)
- Google Custom Search JSON API is closed to new users (403), so added a Serper.dev provider (Google results, free 2,500 searches, no card). Company account created on serper.dev with the company Gmail; owner entered the password and the key in CRM himself (Messaging channels > Connection keys > Outbound search).
- New Outbound setting "Search only these websites": facebook.com, instagram.com, x.com, threads.net, reddit.com, quora.com, linkedin.com/posts, tiktok.com.
- Stronger advert filter (agency offers, price lists, phone numbers without a question). First real runs on staging: 24 relevant public posts kept, ads removed. Demo posts deleted.
- Google Programmable Search engine cx kept but unused; Google Cloud "My First Project" has Custom Search API enabled, no billing.
- Outbound discovery page now shows 10 posts per page with Previous/Next.
- Outbound quick reply: "Copy reply & open post" (copies reply, opens the post; staff pastes with Ctrl+V) and "WhatsApp them" when the post has a Pakistani mobile number (opens wa.me with the reply typed; staff presses Send). Human always sends.
- Outbound page (v0.6.2): new columns assigned_to and viewed_at. Tabs: New, Given to me, Seen not answered, Answered, They replied, Became leads, Not relevant/closed. Filters by place (Facebook group, Facebook page, Instagram, X, Threads, TikTok, LinkedIn, Reddit, Quora, forum) and service. "Who handles this post" dropdown gives a post to any team member; converting makes them the lead owner. Opening a post marks it seen. Sorted by relevance. "How it works" box folded.
- Outbound post opens as a right side panel (Asana style; close with X, dark area or Esc). Opening updates New/Seen counts and removes the New label without refresh. Manual search buttons: no exact quotes, Google past month, marked optional.
- Outbound side panel redesigned: navy header, post card, steps 1 Reply / 2 What happened (I replied, They replied, Not relevant, Duplicate) / 3 Team (give to, Make lead now, optional phone/email). "They replied" and "Make lead now" create the lead in one click; owner = person the post was given to, else normal assignment (Admins in turn).
- Outbound panel saves without page reload (fetch + toast message); giving a post to someone keeps the panel open; finishing a post removes it from the list smoothly. Button renamed "Open details". Tested in browser on staging: give to, Make lead now (test lead L-00257 deleted, posts 39 and 43 reset).

## 2026-12-31 — Outbound discovery SQA rework (CRM v0.6.3, staging only)
- Tabs cut to 6: To do, Given to me, Commented, Leads, Not relevant, Filtered out. Each tab has a short help line.
- The side panel stays open after every action. After saving, the post is read again (`?only=ID`), so status, buttons and the lead link are always current. A post leaves the list only when its panel is closed.
- Step 2 now has 3 buttons: I commented, Make lead, Not relevant. The current status is highlighted (navy with a tick). "They replied" and "Duplicate" were removed.
- Make lead goes to the person the post was given to, then to the assignment rules. If nobody gets it (manual mode), the person who pressed the button keeps it, so a lead is never left unassigned.
- Opening a post removes the New badge. The post stays in To do until someone acts on it.
- New free buyer-vs-seller classifier `pqt_crm_intent_classify` (leads.php). It reads English, Urdu and Roman Urdu, normalises spellings, and sorts posts into customer, recommendation, quote, discussion, agency_ad, competitor, spam or ambiguous. Adverts that open with a question are caught. The reason and the matched signals are stored in the new columns intent, intent_reason and signals.
- Adverts, competitor posts and spam go to "Filtered out", where a "Not an advert, put back" button restores a post. New setting: "Other travel agencies" (competitor list).
- Tests:
  - All 24 existing posts were classified.
  - Browser test as Admin Copy: I commented and Make lead both passed, and the panel stayed open. The test lead L-00260 was deleted and post 47 was reset.
  - Every page was checked for 5 roles, with no PHP errors. Team Member is blocked from discovery, reports and settings. Operator is blocked from reports and settings. Manager is blocked from settings and Bin. Temporary test sessions were removed.
- Waiting for the owner's decision on 4 GPT extras: Arabic, paid AI classification, fetching the full post text, more countries.

## 2026-12-31 — Outbound v0.6.4 (staging only)
- "To do" is now split into **New** (nobody has opened it yet, newest first) and **Opened** (someone opened it but nobody acted on it). Opening a post in New moves it to Opened when its panel is closed. Hovering over the time shows the exact date and time the post was found.
- **Arabic** support in the service, ask and buyer-vs-seller checks. More Urdu words were added, and Roman Urdu ad phrases (booking jari, rabta karein and similar).
- **Reddit:** the full public post text is read from Reddit's own JSON view, cached for a day, skipping adult or removed posts. Facebook and the other sites still use the search snippet only.
- **Countries:** any country is accepted. Posts from Pakistan get +10 relevance and the main markets get +5. "From UK/USA/Canada/..." is picked up as the departure country.
- Search frequency can now be every 30 minutes, every hour or every 2 hours. Staging is set to every hour, 3 searches per run, at most 72 a day. The free Serper quota of 2,500 searches lasts about a month at this rate.
- The owner's keyword list (110 search phrases) and exclude list (69 phrases) are saved on staging. Search phrase limits were raised to 12,000 and 6,000 characters.
- Adverts found by a search are now kept in "Filtered out" instead of being thrown away. Test run: 28 found, 11 added, 4 filtered out as adverts.

## 2026-12-31 — Search pace and Reddit (staging)
- Serper now runs every 2 hours, 3 searches per run, at most 36 a day. The free one-time quota of 2,500 searches lasts about 2 months at this rate. Serper credits do not reset every month.
- Pakistan first: search phrases in Urdu or Roman Urdu, or naming Pakistan or its cities, now come up twice as often in the rotation.
- A direct Reddit search was built (`pqt_crm_reddit_search`), but Reddit returns HTTP 403 to the Hostinger server for anonymous requests, so the setting is off.
- Reddit posts still arrive through Google (Serper with site:reddit.com). The official route would be a Reddit API app (OAuth), but commercial use needs Reddit's approval. Not done; this needs an owner decision.

## 2026-12-31 — SQA done, CRM 0.6.4 LIVE (owner approved)
- **SQA on staging, as Admin Copy in the browser:**
  - Outbound: giving a post to someone and Make lead both worked; the lead went to the person the post was given to.
  - Lead page, all passed: details, qualification, note, task, message, consent, stage, handover, AI pause, opt-out.
  - Leads list: all 8 tabs open.
  - Inbox, reports, activity, team and overview pages load.
- **Role tests:** all 5 roles were checked with temporary sessions, which were removed afterwards. A Team Member cannot post a note on someone else's lead: the attempt was blocked and no event was saved.
- **Bug fixed:** opting out a customer who has booked used to change the stage to "Opted out". Now the booking stays and only messages stop.
- **Old posts:**
  - Google now only gives results from the past week (it was the past month).
  - A post that only names past years (e.g. "Hajj 2024") counts as old and is skipped.
  - A post with no date shows "Post date unknown".
- **More advert signals:** deal, winning, giveaway, "fast approaching", ALL CAPS headlines, "2.7M" price headlines, and agent-rate posts.
- **Live deploy:**
  - Backups first: ~/backups/live-db-20261231.sql (full database) and ~/backups/live-pqt-crm-0.6.1-20261231.tar (old plugin).
  - Plugin 0.6.4 copied to live and the database upgraded.
  - Outbound settings, the 110 keywords and 69 excludes, and the Serper key were moved to live server-side. The key was never shown.
  - 47 posts were copied from staging (33 New, 14 Filtered out).
  - Live search: every 2 hours, 3 searches per run, at most 36 a day. The live worker runs every minute. The first live run added 3 posts and filtered out 3 adverts.
  - **Staging search is OFF**, so the free Serper searches are only used by live.
  - Live test mode stays ON, so no automatic customer messages are sent. Messaging needs the company accounts (Meta, WhatsApp) first.
- **Rollback:** restore the plugin tar into wp-content/plugins/pqt-crm and import the SQL backup.

- Discovery number boxes now match the tabs: Found in total, New, Opened, Commented, Became leads, Ads filtered out (hover shows what each means). Owner asked why 64 total vs 47 to review: the difference was 17 filtered-out adverts.

- Manual search buttons fixed: Google past week, Facebook groups (via Google), Facebook search (/search/top, needs Facebook login), Reddit via Google (site:reddit.com). Keyword table shows the first 10 with a search box for all 110. Schedule text now shows "every 2 hours".

- Theme check: live already has the Ramadan 2027 packages and calculator (live acf-json is newer than staging), so nothing to deploy.
- Staging dummy cleanup (owner asked), after a backup at ~/backups/staging-db-before-cleanup-20261231.sql: deleted all 5 test leads (251, 256, 258, 259, 261) with their 12 events, 2 tasks and 2 contacts, plus all 48 staging outbound posts (copies are on live). The owner accounts 1, 36, 37, 38 and 39 were kept.

- Owner asked what will be automatic once the Meta, WhatsApp and Google accounts come:
  - Automatic: replies to comments on our own page and Instagram posts (plus private replies); AI replies on Messenger, Instagram DM and WhatsApp; Lead Ads into the CRM with a WhatsApp first message when the customer consents; qualification, assignment, follow-ups and human handover.
  - Still manual: comments in other people's Facebook groups. Meta closed the Groups API in 2024, so a person comments there.
  - Ads: Claude can prepare the full campaign set-up, but the owner approves the budget and launches it.
  - Meta verification and app review take days to weeks. WhatsApp first-contact template messages cost a small amount per message and need approval.

## 2027-01-01: New computer set up, live and staging checked (nothing changed on either site)
- Installed Git and Node.js LTS on the new computer. The repo is in sync with GitHub.
- Checked 21 pages on live and staging in headless Edge at 1366 and 390 px: no JS errors, no broken images, no sideways scroll, one H1 each. Website titles and descriptions are inside the SEO limits.
- The CRM and theme CSS/JS on both sites match this repo. PHP files and the signed-in CRM screens were not checked (no Hostinger or Chrome connection in this session).
- **Staging opens without a password.** It is noindex. The owner decided on 2 January that no password is needed.
- Staging's homepage can show Hostinger's "Checking your browser" page (403) to automated browsers first, then it loads.
- The live popup opens about a second before its poster image arrives. Preloading the poster would fix it. Not done.
- The Umrah 2026 packages hide by themselves after 22 January 2027, but check that their popup poster is removed then too.
- Platinum Sharing 340,000: the 28 December entry says the owner confirmed it, so the open question in START HERE looks out of date.

## 2027-01-01: Hostinger plugin installed, CRM code review (no code or site changes)
- Hostinger plugin `hostinger@hostinger` 1.4.25 installed for Claude Code (user scope, auto-update on). Still to do by the owner: reload plugins and approve the sign-in.
- Playwright can use the owner's own Chrome through its remote debugging setting. Hostinger is signed in there; the live and staging CRMs were not. Switch the setting off when the work is finished.
- Read line by line: all CRM `includes/` files and the theme's calculator, forms, seo, setup and leads files. Not read yet: CRM templates, CRM JS and CSS, tests, the other theme files.
- Found by reading the code, not yet reproduced or fixed (waiting for the owner's OK):
  1. Closing a task from the lead page does not check that the task belongs to that lead. Fix first.
  2. The last AI reply before a handover is queued, then the chat is paused, so the send check will block it. AI is off now.
  3. Follow-up and thank-you messages say "Reply STOP", but nothing reads STOP automatically. Staff must opt the customer out by hand. Must be fixed before messaging is switched on.
  4. WhatsApp: with permission but outside the 24-hour window, normal text is allowed through; Meta only accepts an approved template there. WhatsApp is off now.

## 2027-01-02: Full browser test of the website and CRM (no code, settings or server files changed)
GitHub sign-in now works on this computer, so pushes go through.

**How it was tested**
- Staging CRM: through the owner's Chrome, signed in as Admin, with 4 temporary accounts (Manager, 2 Team Members, Operator). All were deleted for good afterwards. Test leads 263 to 269 were deleted. Staging is back to the owner's 5 accounts and 0 leads.
- Live CRM: look only, as Supervisor. Every tab loaded. The session then ended, so **role and action tests were not run on live**.
- Left behind on staging, because the CRM has no delete for them: 2 "CLAUDE TEST post" rows in Outbound discovery, 1 fictional number in the opt-out list, and activity log entries.
- **Still to delete:** the WordPress copies of the "CLAUDE TEST form" enquiries (staging wp-admin > Leads, one or two entries). wp-admin was signed out, so they could not be removed.
- The Contact form was sent twice on staging, so one or two "CLAUDE TEST form" emails may be in the company mailbox.

**Passed**
- CRM: menus and page permissions for Admin, Manager, Team Member and Operator; every tab at 1366, and every page at 768 and 390 px; adding, merging, editing, moving, closing, reopening, handing over, taking and deleting leads; notes, calls, messages, tasks; permission and opt-out; the whole Outbound discovery flow; emergency stop on and off; account, password, two-step set-up (not full activation); deactivate, reactivate, role change, Bin. Phone numbers are hidden from people who may not open a lead. Open leads go to an Admin when someone leaves.
- Website, live and staging: menus, mobile menu, popup, calculator (10 packages), chatbot (English and Roman Urdu), empty and wrong form entries, FAQ, load more, 404. All 59 internal links return 200. All 49 live pages checked at 320, 768 and 1366 px.
- Contact form on staging: lead created, source recorded, given to an Admin, a repeat joined the same lead.

**Bugs found (1 to 8 and 11 are now FIXED on staging and live, see the next entry; 9 and 10 wait for the owner)**
1. CRM: a Team Member can close or cancel another person's task by sending its number with their own lead. **Reproduced on staging**; live runs the same version. `pqt_crm_finish_task()` in `lead-actions.php`.
2. Website: sideways scroll on tablets, 761 to about 910 px wide, on the calculator, Umrah packages and all 10 dated package pages (4 Ramadan 2027, 6 Umrah 2026). Cause: hidden labels inside the comparison table. Fix tried in the browser and works: `.pqc-compare { position: relative; }` in `assets/wp/calculator.css`, then rebuild the min file.
3. CRM help still answers some lead and report questions with "the next steps being built". Old duplicate `leads` entry in `crm.js`.
4. Calculator: after Skip, the WhatsApp popup still says "Your details are already with us". Text in `forms.js`, also in the built file.
5. Dashboard preview (`member-dashboard.php`) still says lead figures come "in the next steps".
6. SEO: the 4 blog category pages have no meta description and short titles, but are indexed and in the sitemap.
7. SEO: some buttons and fields are 44 px high or less; the SEO rule says 48.
8. Desktop menu: hovering opens a dropdown and a click then closes it.
9. Instagram, YouTube and TikTok icons go nowhere ("#"). Needs the owner's links.
10. The homepage popup is set to "always", so it opens on every homepage visit. Owner's choice in Theme Options.
11. The 3 automation issues from 1 January (handover reply, STOP replies, WhatsApp 24-hour rule) still stand. They matter only once messaging is switched on.

**Not tested:** live CRM roles and actions, Supervisor-only actions (ownership transfer, keys), photo upload, real emails and reset links, full two-step sign-in, saving most settings tabs, calculator and chat lead forms, `tests/test-v04..v07.php` (needs server access).

**Code reading:** the main CRM page templates, `crm.js`, and the theme core files are now read. Still unread: small CRM sign-in templates, CRM CSS, worker, test files, most theme page templates and sections, ACF JSON and tools.

## 2027-01-02: Bugs fixed, tested on staging and deployed to live (CRM 0.6.5)
The owner approved staging and live, and gave hosting access for this. Rule from the owner: always use the Chrome signed in with the company Gmail.

**Fixed**
1. CRM: a task can no longer be closed through another lead (`pqt_crm_finish_task`).
2. Tablets: no sideways scroll at 761, 768, 820, 900 and 1000 px.
3. CRM help: old "being built" answer removed, a Reports answer added. Wording "To do" changed to New in Outbound discovery.
4. Calculator: after Skip, the WhatsApp popup no longer says the details are saved. It also corrects itself if saving fails.
5. Dashboard preview shows real figures: open, qualified, booked, tasks, overdue.
6. Blog categories (umrah, visas, flights, hotels): Yoast titles of 57 to 59 characters and descriptions of 151 to 153. Stored in the database by `wordpress-theme/tools/seed-category-seo.php`, editable in wp-admin > Posts > Categories.
7. Phones and tablets (up to 1023 px): buttons, fields and tabs are at least 48 px. Desktop is unchanged. The footer social icons were off-centre on phones; fixed too.
8. Desktop menu: the first click after hovering keeps the dropdown open, the second closes it. Keyboard and Esc work.
9. Messaging (automation stays OFF on live):
   - The AI's handover message reaches the customer. A person taking over still stops it.
   - STOP, unsubscribe or "message band karo" on WhatsApp, Messenger or Instagram opts the customer out at once.
   - WhatsApp outside 24 hours needs an approved template and recorded permission.
   - Email STOP replies are **not** read by the CRM: staff must mark the opt-out by hand.

**Tests**
- Staging server tests v04 to v07: 102, 77, 74 and 64 passed, none failed (20 new checks in v06).
- Browser checks of the website fixes passed on staging and live. CRM screens checked on staging as a temporary Admin.
- Live CRM: page permissions right for Manager, Team Member and Operator (view only). No test Admin on live, because it would receive real leads. Actions were not run on live; the code is identical to staging.
- All test accounts, test leads 263 to 269, the 2 test posts, the 2 WordPress form copies and the made-up opt-out number are deleted. Only activity log lines remain. One or two "CLAUDE TEST form" emails may be in the company mailbox.

**Owner decided (2 Jan 2027):** there are no Instagram, YouTube or TikTok links yet, so the icons stay as `#`. The homepage popup stays on every visit. Do not ask about either again.

**Still not tested:** photo upload, real emails and reset links, full two-step setup in the browser, saving most settings tabs, ownership transfer.

## 2027-01-02: WhatsApp first (owner's choice), plan and findings
The owner wants WhatsApp connected first, with the CRM's AI answering. Checked against Meta's own pages and our code. Nothing was changed.
- **Coexistence** (same number in the WhatsApp Business app and the API) needs a Solution Partner or Tech Provider. A business that owns its own Meta app is refused in the forum reports, with no official answer. Advice: use a **new SIM number** for the API and keep the current number in the app.
- **Pricing since 1 Oct 2026:** replies inside 24 hours (service messages) are free only for the first 1,000 a month per number, then charged. Templates are always charged, except within the free window after a Click-to-WhatsApp ad. Third-party sources give Pakistan about $0.015 per service message and $0.047 per marketing message.
- **To build before go-live:** staff replies from the CRM (today the lead page only logs a message, it does not send), voice notes and images (today saved as "[audio]" and so on), customers with a WhatsApp username and no phone number, a newer Graph API version (now v21.0).
- **AI:** the free engine is rule-based. Real AI (Claude, already coded) needs a paid API key and the owner's OK.
- Posts found by Outbound discovery have no phone number, so they cannot be messaged on WhatsApp first. Staff reply on the post with our WhatsApp link.
- **Waiting for the owner:** a new SIM, Meta Business account status, which document is available, the free or paid AI choice, the OK to build the missing parts on staging.

### Update, same day: the owner wants the existing official number
The number on the live site is a WhatsApp Business app number, and the owner wants the CRM on that same number (no new SIM). So the plan is **coexistence through a partner**.
- **Suggested partner: YCloud, Free plan** ($0 a month, 1 team member, 2 channels, no card needed to start, no markup). Its docs list coexistence, an API, webhooks, and a webhook for messages sent from the phone app. That the API works on the Free plan comes from a third-party page: confirm it after sign-up.
- Rates for Pakistan, from YCloud's page: service $0.015 after the first 1,000 a month per number, utility $0.015, marketing $0.0473. Messages sent by hand from the phone app stay free.
- Connect with "Connect with Facebook" (the number stays in the company's own Meta portfolio). Needs app version 2.24.17 or later, a chat backup, a Facebook login, a company document and the website.
- After connecting: broadcast lists stop working; disappearing and view-once messages and live location are off in 1-to-1 chats; WhatsApp for Windows is not supported. To disconnect fully, the number is moved to normal WhatsApp and back.
- Not confirmed: Pakistan is not named in any source. Meta's sign-up screen shows it for certain.
- Customer chats would pass through YCloud: the owner must agree, and the privacy policy should mention it.
- **CRM work before connecting (staging first):** a YCloud adapter (send and webhook), staff replies from the CRM, AI pauses when staff reply from the phone, AI answers only new enquiries (not old customers or suppliers), voice notes and images, customers without a phone number.
- The owner thinks the company already has a Meta Business account, because ads are run from it. To check at business.facebook.com: who has full control, the verification status, and whether a WhatsApp account is listed. The owner asked why not Meta directly: Meta allows app plus API on one number only through a partner or Tech Provider; going direct with this number means removing it from the phone app. The owner then approved YCloud (see below).

## 2027-01-02: CRM 0.7.0, WhatsApp through YCloud, on STAGING ONLY
The owner approved YCloud and the build on staging. **Live is unchanged (0.6.5). No number is connected, no YCloud account exists yet, and no real WhatsApp message was sent.**
- **Built:** new `includes/whatsapp.php` and the webhook `/hook/ycloud` (signature checked, each event stored once); sending through YCloud; "Send reply" on the lead page; "Check WhatsApp connection" button, provider choice, "AI answers new customers only" switch and "Trial numbers" box in Settings > Messaging channels.
- **Rules:** a staff reply from the phone or the CRM pauses the AI for that customer. People from old chats, people staff wrote to first and booked customers get no AI reply: ordinary chat stays on the phone, a travel question becomes a lead for the team. Voice notes and pictures get a short honest answer and go to a person. Customers with a hidden number are kept by their WhatsApp user id. Reactions are ignored. STOP still opts out.
- **Limits:** voice notes and pictures are not stored or played in the CRM: staff open them on the phone. Greeting and away messages in the phone app may look like a staff reply and stop the AI, so they must be off. If the history is not shared when connecting, old contacts are not recognised and the AI would answer them: use the trial numbers first.
- **Data:** new table `crm_wa_known` (keyed hashes only, old chat text is never stored) and column `crm_conversations.wa_user`. Do not name a column `user_id`: WordPress forces it to a number (this bug was found by the tests and fixed).
- **Tests on staging:** v04 102/102, v05 77/77, v06 74/74, v07 64/64, v08 39/39, all run on the final code, with YCloud's answers imitated. Browser check of settings, inbox, lead and reply form on desktop, settings and lead on mobile: passed. The key entry form is Supervisor-only and was not checked in the browser. The test account and leads were deleted and the staging settings restored.
- **Backup:** `~/backups/staging-pqt-crm-before-070.tar`.
- **Security answer given to the owner:** encrypted in transit, but not end-to-end between only the company and the customer: Meta's Cloud API and YCloud process the messages.

**To connect, in this order (each step with the owner):** 1) owner checks business.facebook.com (business name, full control, verification, WhatsApp accounts); 2) phone app updated, chats backed up, greeting and away messages off, broadcast lists considered; 3) owner creates the free YCloud account; 4) privacy policy text about YCloud and the AI; 5) owner approves 0.7.0 on live; 6) Supervisor saves the API key and adds the webhook BEFORE the number is connected (the old chats are sent once only); 7) connect the number with history sharing on; 8) trial with the owner's own number, test mode off; 9) open to all new customers.
**Still undecided:** free built-in AI or paid Claude.

### Update, same day: YCloud account created
The owner created the YCloud account (Free plan, 1 of 1 users, 0 of 2 channels, $0.50 in the wallet, no top-up). **The WhatsApp number is not connected yet, on purpose.** Next: the owner looks for Developers > API Keys (shows whether the Free plan includes the API), saves a key in the staging CRM and presses "Check WhatsApp connection"; reports the Meta Business details; then privacy policy text and 0.7.0 on live, both waiting for the owner's OK.

### Update, same day: YCloud key works on staging
The owner sent the API key in chat and asked Claude to add it. It is saved encrypted in the **staging** CRM only, with the official number from the live site; the WhatsApp channel is off and test mode is on. Read-only check: the key is accepted on the Free plan (phone numbers, webhooks and balance all answer 200); no number and no webhook exist in YCloud yet. Sending on the Free plan is still unproven. **Because the key was sent in chat, make a new key for live and delete this one.** Owner's rule: the number must never get banned. Waiting for the owner: OK to put 0.7.0 and the privacy text on live, and the Meta Business details. The number is connected to the LIVE CRM, not staging, because old chats are shared only once.

### Update, same day: trial on a separate number
The owner added a personal number to Trial numbers on staging and wants no test data on the official number. Plan: connect that **test number** (not the official one) to YCloud and the staging CRM, and write to it from a second phone; the second phone's number then goes in Trial numbers. YCloud Free has 2 channels, so the official number still fits later. Providers say a number needs about 7 days of use in the WhatsApp Business app before coexistence (third-party sources). Waiting for the owner: is the test number on WhatsApp Business or normal WhatsApp, since when, and which second number will act as the customer. Nothing is connected yet; WhatsApp is off on staging.

### Update, same day: staging ready for the WhatsApp trial
- Two numbers are used, neither is the official one: a test number already on the WhatsApp Business app acts as the company, a second one acts as the customer. Both are private, so they are only in the staging CRM settings, not in this file.
- **Privacy rule added** (0.7.0, staging host only): while Trial numbers is filled, webhook events about anyone else are dropped before anything is stored. Trial numbers are treated as new customers even if they have an old chat. v08 is now 43/43.
- One YCloud webhook now points to staging (4 events). A signed probe was accepted, a wrongly signed one refused.
- Staging: WhatsApp on, AI on (free engine), **test mode still on**, so nothing is sent yet. Switch it off only after the test number is connected.
- **Before the official number is connected to live:** remove the staging webhook, or the official chats may also reach staging.
- Next: the owner connects the test number in YCloud.
- YCloud's documented path: WhatsApp accounts > Create Channel > WhatsApp Business APP Coexistence, then "Connect by QR code" (no Facebook login; for the test number) or "Connect with Facebook" (own Meta portfolio; for the official number). Meta's business verification still applies. For the test number, old chats are not shared.

## 2027-01-02: CRM 0.7.0 on LIVE, official number next
The owner changed the plan: no trial on the private test number, go straight to the official number on live, with one private number as the trial customer.
- **Live:** 0.7.0 deployed (backup `~/backups/live-pqt-crm-065-before-070.tar`), code identical to staging, database upgrade done. WhatsApp switched on with the official number, trial customer number saved, "new customers only" on, YCloud key and webhook secret saved encrypted. The live webhook exists in YCloud and was checked with a signed and a wrongly signed probe. **Automation off, AI off, test mode on: nothing is sent yet.** The number is not connected yet.
- **Staging:** same numbers saved, WhatsApp off. The staging webhook was deleted, so the official chats reach live only. The old test number was also removed from the staging website contact settings.
- **Privacy policy:** new part "WhatsApp messages and our automatic assistant" (Meta, YCloud, automatic replies, STOP) on STAGING only, waiting for the owner's OK for live. The earlier text is kept in post meta `_claude_backup_policy` on staging.
- The live key is the one sent in chat: replace it with a new one after the trial.
- **Next:** the owner connects the official number in YCloud with "Connect with Facebook" and shares the chat history. Then check the connection and that old contacts were remembered, switch on automation and the AI, switch off test mode, and test from the trial number. Empty Trial numbers only when the owner says so.

### Update, same day: privacy policy live
The owner approved it: the "WhatsApp messages and our automatic assistant" part is on the live privacy policy (earlier text in post meta `_claude_backup_policy`), dated 2 January 2027. YCloud's docs: history sharing covers **only the last six months**, so older customers look new and the AI would answer them once Trial numbers is emptied. Connect with Facebook needs a Facebook login with control of the company portfolio, the registration documents and the website. **Next: the owner connects the official number.**
- The owner's Facebook login shows two Meta businesses: "Pak Qurtuba Travels" (1 ad account, 2 Pages, 3 people) and "Pak Qurtuba Travels2" (1 ad account, 1 Page, 1 person). Suggested the first. To check in both before connecting: full control, verification, and whether the official number is already under WhatsApp accounts.
- Checked: the login in use has Full access to the "Pak Qurtuba Travels" portfolio. Still to check: WhatsApp accounts in both portfolios, and the verification status.
- **Number mismatch:** the "Pak Qurtuba Travels" portfolio already lists one WhatsApp account, ending in 1276**424** and "Unverified". The website and the CRM use the number ending in 1276**454**. The owner must say whether these are two numbers or one is a mistake, before anything is connected. Nothing was changed in Meta.
- Owner: both are company numbers and the one ending in **454** is the official one. So the website and CRM are right, the 424 account in Meta stays untouched, and 454 is the one to connect, into the "Pak Qurtuba Travels" portfolio. Still to check first: whether 454 is listed in "Pak Qurtuba Travels2", and Business info.
- The company Facebook also shows the 454 number, so it is confirmed twice. That Facebook login is a personal profile in the company name and controls the Meta portfolio: suggest a second admin with a real personal profile later, so access is not lost if it is ever restricted.
- **YCloud sign-up paused (2 January 2027, 2:29 pm):** in Meta's window the official 454 number is already in the list as "PAK QURTUBA TRAVELS PVT LTD., Registered" and the 424 one is "Ineligible". So 454 may already belong to a messaging account (API) in the portfolio, perhaps through another provider. The owner was told not to press Next until we see Business settings > Messaging accounts and its Partners. YCloud shows no account or number yet, and live automation is still off.
- Messaging accounts checked: the official number's account ("PAK QURTUBA TRAVELS PVT LTD.") has the type **WhatsApp Business App**, status Approved, no currency set, owned by the right portfolio. So it looks like a normal app account and not an API account of another provider. The company is **not verified** with Meta (Start verification is offered). The owner was told to check that Partners is empty, then pick the 454 entry in YCloud's sign-up and stop if any screen speaks of removing the number from the app.
- Meta partners checked: one partner called "unknown" with access to **0 assets**, so it does not block the connection. Ask the owner later who it is, and remove it if nobody knows. Next: the phone check (Settings > Account > Business Platform), then YCloud sign-up.

## 2027-01-02, 2:46 pm: official WhatsApp number CONNECTED to the live CRM
- The owner connected the official 454 number through YCloud (coexistence, "on business app: true", status Connected, limit 250 customers a day for messages we start, quality not rated yet). The live webhook is active. Old chats started arriving at once: 275 hashes stored, no chat text.
- **Trial is running on live:** automation on, test mode off, free built-in AI on. Automatic WhatsApp replies go only to the one trial number. Other customers' messages become leads but get no automatic reply. Email, Messenger, Instagram and follow-ups to customers stay off.
- To stop everything: Automation settings > Stop all automation.
- **Next:** test from the trial phone (Umrah question, voice note, staff reply from the phone, reply from the CRM, STOP last). Before opening to everyone: a way to import older customers' numbers (history covers 6 months only), a new YCloud key, Meta business verification, and the owner's OK to empty Trial numbers.
- YCloud shows "Your business is not verified yet". Not needed for answering customers in the trial. To do after the trial, in Meta, with the company registration documents.
- Website forms, explained to the owner: a form always makes a CRM lead, but sends no automatic WhatsApp message by itself (none is built; WhatsApp needs an approved template for a first message, about $0.015 each, and thank-you emails are off). If the visitor presses "Send on WhatsApp" in the popup after the form, that message reaches the CRM and the AI answers (trial number only for now). Offered to the owner: an automatic WhatsApp template after the form.

## 2027-01-02: CRM 0.7.1 on STAGING, a WhatsApp message after every enquiry form
The owner wants every person who fills a website form to become a lead **and** get a WhatsApp message from us, whether or not they press "Send on WhatsApp". Built on staging; live is still 0.7.0.
- **How it works** (`includes/form-message.php`): enquiry, lead, 2 minutes, one approved WhatsApp template to the number entered, then the AI answers the reply in the same lead. Skipped when the customer already wrote to us, opted out, or left no usable mobile number. Limits: one message per lead, 50 a day (setting), 5 people per visitor per day. Trial numbers, emergency stop and test mode apply. Every send and skip is in the lead history.
- **Settings > Inbound sources:** "WhatsApp message after a form" (off by default), the text with its approval status, "Send the message for approval", "Check approval", daily limit, "Also after Facebook, Instagram and Google lead forms" (only when the ad form mentions WhatsApp).
- **Template `enquiry_received_v1` has NOT been sent to Meta.** The owner must approve the text first. Cost about 1.5 US cents each, up to about 4.7 if Meta calls it marketing.
- **Permission:** the chat and calculator forms now show a sentence instead of an optional tick box. The Contact, Home (top) and Services forms had no consent text at all, so the same sentence was added there (form backup in post meta `_claude_backup_form_071`; script `~/backups/forms71.php`, run with `live` on live). Staging privacy policy has one more paragraph (backup `_claude_backup_policy_071`; script `~/backups/policy71.php`, same way). The feedback form and My bookings send no message.
- **Bug fixed:** the Home page form always became a "Hajj" lead, also for Umrah, flights, visa, hotels and holidays, because its name contains both words. The service now comes from what the customer chose. **This bug is still on live until 0.7.1 goes there.**
- **Tests on staging:** v04 102/102, v05 77/77, v06 74/74, v07 64/64, v08 43/43, v09 30/30. Browser: Contact, Home, chat and calculator forms made leads and a simulated message; settings page on desktop and mobile. Test leads and the test account were deleted, settings restored.
- **To put 0.7.1 on live (needs the owner's OK):** back up, copy the plugin and the 4 theme files from staging, run the two scripts with `live`, purge the cache, send the template for approval, switch the message on (trial number only at first).
- **Meta ads:** a click gives no name or number, so nobody can message a person who only clicked. Click-to-WhatsApp ads: the customer writes first and the AI answers (works through the official number). Lead form ads: needs the Meta app connection. Messenger ads: needs the Messenger connection. To ask the owner: which type of ads is running now.

### Update, same day: CRM 0.7.1 LIVE, message text sent to Meta
- The owner approved the text and the live deploy. Live has the same plugin code as staging (backup `~/backups/live-before-071.tar`), the consent sentence on the Contact, Home and Services forms, and the privacy policy paragraph. The Home form "always Hajj" bug is fixed on live too.
- Template `enquiry_received_v1` was sent to Meta: **PENDING**, category utility. Until it is approved, a form makes a lead and the history says why no message went. The CRM notices the approval by itself.
- "WhatsApp message after a form" is ON on live, still only for the trial number.
- **Meta ads:** the owner's ads are Facebook posts with a WhatsApp button, so the customer writes first and the AI answers; no template needed. Only a person who sends the message can be answered, not one who only taps. Not confirmed yet which of the two company numbers that button opens.
- The CRM has received no WhatsApp message since the number was connected (only old-chat hashes, 493). **Next:** the owner taps the WhatsApp button on that post from the trial phone and sends a message. If it reaches the CRM, ask for the OK to empty Trial numbers so everyone gets answers.
- The Facebook Page links to pakqurtuba.com.pk, which did not open from our checks. Suggested changing it to pakqurtubatravels.com.

## 2027-01-02, 3:33 pm: first real ad message answered, then CRM 0.7.2
The owner tapped the WhatsApp button on the Facebook post from the trial phone. It opened the official number, the lead was made with the source "Ad", and the AI answered at once. Two things were fixed:
- **Two messages:** the first one is the greeting of the **WhatsApp Business app** on the office phone (Business tools > Greeting message), not ours. The CRM took it for a reply typed by staff and **stopped the AI for that customer after one answer**. 0.7.2 recognises such an automatic text (long, within 10 seconds of the customer's message), remembers it, and lets the AI continue. A real staff reply still stops the AI. The owner was asked to switch the greeting and the away message off in the app.
- **Better replies** (`includes/ai-replies.php`): Ramadan questions get all four packages with hotels, distances, all room prices, dates and inclusions; January questions get the six January packages; "Gold" or "package 3" gets that package in full with its page link. English, Roman Urdu and Urdu. All data comes from the website calculator.
- **To confirm with the owner:** Platinum Sharing is 340,000, lower than Diamond Sharing (405,000), and the next Platinum room is 480,000. It is the same on the owner's poster, so it may be a typing mistake there.
- Tests on staging: v04 102/102, v05 77/77, v06 74/74, v07 64/64, v08 43/43, v09 30/30, v10 25/25.
- **0.7.2 is on STAGING only, waiting for the owner's OK for live.** With it on live: store the greeting text in `pqt_crm_wa_auto_texts` and un-pause lead L-5 (the trial lead), which the greeting had stopped.

### Update, 4:00 pm: the trial phone got no answers
The owner wrote 3 more times from the trial phone and the AI stayed silent: lead L-5 was still paused by the phone app's greeting (the bug above). The pause was removed on live with a note in the lead history; the 3 messages were not answered afterwards. Live still has the old code, so a **new** customer hits the same problem while the app's greeting is on.
- Added to 0.7.2 on staging: Meta's default ad text ("Hello! Can I get more info on this?") now gets the packages of that ad (the service is read from the ad's own text), "pkg", "info" and "detail" count as a package question, and an old contact who comes from an ad becomes a lead for the team instead of being ignored.
- **Owner's rule: the AI keeps answering until the team writes.** A question about booking, discount, a call or a voice note used to stop it; now it makes one call task for the team and goes on. Only a reply from the office phone or the CRM, "Take over from AI", STOP or the emergency stop end it. The same assistant answers everybody on WhatsApp: ads, people who reply to the message after a website form, and direct messages.
- Tests on staging with this rule: v04 102/102, v05 77/77, v06 74/74, v07 64/64, v08 43/43, v09 30/30, v10 31/31.

### Update, same day: CRM 0.7.2 LIVE
- The owner said yes. Live and staging have identical plugin files. Backup: `~/backups/live-before-072.tar`. The greeting text is stored as automatic, lead L-5 is not paused, and the live pages load.
- The owner switched off the greeting message in the WhatsApp Business app.
- The template `enquiry_received_v1` is still PENDING at Meta (utility). The owner asked how it was sent: through YCloud's official template API with the company's key, text only, no customer data.
- **Next:** the owner tests from the trial phone (several messages in a row, "Gold", "discount", then a staff reply from the office phone, which must stop the AI). Then the owner's OK to empty Trial numbers, and the right Platinum Sharing rate.
