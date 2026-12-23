# Pak Qurtuba Travels: website (Phase 1, static)

Static public website for Pak Qurtuba Travels. Plain HTML, CSS and JavaScript with a small build step that has no dependencies.

**Status:** the homepage design is up for review. The other pages will be built after the homepage is approved.

## Quick start

Requires Node.js 20 or newer.

```bash
npm run dev      # build, watch for changes and serve at http://localhost:4321 with live reload
npm run build    # build the pages (index.html, 404.html, ...) and assets/build/
npm run serve    # serve the built site
```

The built pages sit in this folder (`index.html` and so on) and use relative links, so they also work when opened straight from disk: double-click `index.html`. The files in `src/pages/` are templates and will not display correctly on their own. After changing anything in `src/` or `assets/css`/`assets/js`, run `npm run build` and commit the built files too.

## Folder structure

```
Static Frontend/
├── src/                      Source templates (edit these)
│   ├── pages/                One file per page. Front matter at the top sets title, description, nav.
│   ├── partials/             Shared parts: layout, header, footer, icons, floating chat, account modal
│   └── data/site.json        Business details (phone, WhatsApp, email, address, socials)
├── index.html, 404.html      Built pages (generated from src/pages, do not edit by hand)
├── assets/
│   ├── css/
│   │   ├── main.css          Entry file; the build bundles and minifies its @imports
│   │   ├── base/             Tokens (colours, type, spacing), fonts, reset, typography, utilities
│   │   ├── layout/           Containers and sections, header and navigation, footer
│   │   ├── components/       Buttons, forms, tabs, accordion, badges, modal, floating chat
│   │   └── pages/            Styles used by only one page
│   ├── js/
│   │   ├── main.js           Entry point; starts the page
│   │   ├── core/             PQ namespace, component starter, scroll reveal, DOM helpers
│   │   ├── components/       One file per interactive component ([data-module="name"])
│   │   └── data/             Chatbot script, map data, route list
│   ├── build/                site.css and site.js bundles (generated)
│   ├── img/                  Generated responsive images (AVIF + WebP) and brand assets
│   └── fonts/                Self-hosted variable fonts (Plus Jakarta Sans, Fraunces; SIL OFL)
├── assets-src/               Original images and logo (inputs to the image pipeline)
├── scripts/
│   ├── build.mjs             Templating, CSS and JS bundling, robots.txt and sitemap
│   ├── serve.mjs             Local server with live reload and a 404 page
│   └── images.mjs            Image pipeline (uses sharp, a dev dependency)
├── .vercelignore             Keeps sources and tooling out of the deployment
└── vercel.json               Vercel settings, cache and security headers
```

## Templating

| Syntax | Meaning |
| --- | --- |
| `{{> header}}` | Include `src/partials/header.html` |
| `{{ site.phone.display }}` | Escaped value from `site.json`, the page front matter (`page.*`) or `year` |
| `{{ root }}` | Relative path back to the site root (`""` or `../`), used in every internal link: `{{ root }}umrah-packages.html` |
| `{{asset "assets/build/site.css"}}` | Relative path with a content hash for cache busting |
| `<x-picture src="destinations/dubai" alt="…" sizes="…"></x-picture>` | Responsive `<picture>` built from the image manifest |
| `data-nav="umrah"` | Gets `aria-current="page"` when the page front matter says `nav: umrah` |

Adding a page: create `src/pages/<name>.html` with front matter. The build writes `<name>.html` next to `index.html`.

## JavaScript

Browsers block ES modules on `file://`, so the scripts are plain files that register on a global `PQ` namespace. The build joins them in the order listed in `JS_FILES` in `scripts/build.mjs` into `assets/build/site.js`, which loads with `defer`. To add a component, create `assets/js/components/name.js` that sets `PQ.components['name'] = function (el) { ... }`, add it to `JS_FILES`, and put `data-module="name"` on an element. It starts when the element nears the viewport. Internal links built in JS use `PQ.url('page#hash')`.

## Replacing temporary content

- **Business details:** edit `src/data/site.json`. Every value marked `placeholder: true` must be replaced before launch.
- **Photos:** put the original in `assets-src/images/<group>/<name>.jpg` (keep the same name to replace one) and run `npm run images`. Templates refer to images by `group/name`, so no HTML changes are needed.
- **Logo:** replace `assets-src/brand/logo-original.jpeg` and run `npm run images`. A vector (SVG) logo from the company would give sharper results.
- **Testimonials:** the homepage reviews are clearly labelled samples. Replace them with real customer reviews (with permission) and remove the notice.
- **Packages:** cards are labelled "Sample package" and show "Price on request". Replace them with approved packages.
- **Chatbot replies:** `assets/js/data/chatbot-script.js`.

## Demonstration features (Phase 1)

- Forms validate and show a clear "design preview, not sent" message. Nothing leaves the browser. The submit hook for the future CRM is `submitHandler` in `assets/js/components/forms.js`.
- The assistant uses pre-written replies through an engine interface (`reply(text) → { html, chips }`) in `assets/js/components/chatbot.js`, so a real AI service can be connected later without UI changes.
- Sign in, Create account and My bookings open a labelled portal preview (Phase 3).

## Deployment (Vercel)

Set the Vercel project's **Root Directory** to `Static Frontend`. The site is committed already built, so Vercel only serves the files (no build or install step). `.vercelignore` leaves out sources and tooling. URLs end in `.html` for now so that links behave the same on disk and online; the final URL scheme will follow the SEO redirect map.

When the production domain is known, set `url` in `site.json` to enable canonical links and `sitemap.xml`.

## Image credits

Temporary photographs are from Unsplash under the Unsplash License. See `assets-src/images/CREDITS.md`.
