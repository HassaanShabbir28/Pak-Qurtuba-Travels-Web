# Pak Qurtuba Travels: Project Summary

This file records what has been done, the decisions taken and what comes next. It is updated after every task. The project rules are in `claude.md`. This file never changes those rules.

Last updated: 23 December 2026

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
  - phone and WhatsApp: +92 3701449631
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
