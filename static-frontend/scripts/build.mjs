/**
 * Static site build (no dependencies).
 *
 *   node scripts/build.mjs            build once
 *   node scripts/build.mjs --watch    rebuild on change
 *   node scripts/build.mjs --serve    also start the local server (with live reload)
 *
 * Output (committed, so the site works by double-clicking index.html):
 *   ./<page>.html            generated pages, one per file in src/pages
 *   ./assets/build/site.css  bundled + minified stylesheet (from assets/css/main.css)
 *   ./assets/build/site.js   bundled classic script (JS_FILES below, in order)
 *
 * Every URL in the output is relative, so pages work from file:// as well as
 * from a web server. Don't edit generated files; edit src/ and assets/ instead.
 *
 * Templating, deliberately small:
 *   front matter     <!---\nkey: value\n---> at the top of a page
 *   <script data-source-only>  removed from the output (sends a template opened directly to its built page)
 *   {{> partial}}    include src/partials/partial.html (nested includes allowed)
 *   {{ key.path }}   HTML-escaped value from the page context (site, page, root, year)
 *   {{{ key.path }}} raw value
 *   {{ root }}       relative prefix to the site root ("" or "../"); put it before every
 *                    internal link and asset path, e.g. href="{{ root }}contact.html"
 *   {{asset "assets/build/site.css"}}  root-relative path plus a content hash
 *   <x-picture src="group/name" alt="" sizes="" class="" loading=""></x-picture>
 *                    responsive AVIF/WebP <picture> built from assets/img/manifest.json
 *   data-nav="key"   receives aria-current="page" when the page front matter has nav: key
 *   absolute: true   (front matter) use "/" as root, for pages served at any depth (404)
 */
import { readFile, writeFile, mkdir, readdir } from 'node:fs/promises';
import { watch } from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const SRC = path.join(ROOT, 'src');
const PAGES = path.join(SRC, 'pages');
const PARTIALS = path.join(SRC, 'partials');
const ASSETS = path.join(ROOT, 'assets');
const BUILD = path.join(ASSETS, 'build');
const args = new Set(process.argv.slice(2));

/** Script bundle order: namespace and helpers first, entry point last. */
const JS_FILES = [
  'core/pq.js',
  'core/dom.js',
  'core/reveal.js',
  'core/modules.js',
  'data/chatbot-script.js',
  'data/routes.js',
  'data/world-dots.js',
  'components/tabs.js',
  'components/forms.js',
  'components/header.js',
  'components/hero.js',
  'components/inquiry.js',
  'components/counters.js',
  'components/services-index.js',
  'components/route-map.js',
  'components/testimonials.js',
  'components/chatbot.js',
  'components/account.js',
  'components/toc.js',
  'main.js',
];

const hash = (s) => crypto.createHash('sha1').update(s).digest('hex').slice(0, 10);
const escapeHtml = (v) => String(v)
  .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
const get = (obj, dotted) => dotted.split('.').reduce((o, k) => (o == null ? undefined : o[k]), obj);

async function walk(dir) {
  const entries = await readdir(dir, { withFileTypes: true });
  const out = await Promise.all(entries.map((e) => {
    const p = path.join(dir, e.name);
    return e.isDirectory() ? walk(p) : [p];
  }));
  return out.flat();
}

function parseFrontMatter(text) {
  // Front matter sits in an HTML comment (<!--- ... --->) so it stays hidden if the
  // template is opened in a browser; plain --- ... --- is accepted too.
  const m = text.match(/^(?:<!)?---\r?\n([\s\S]*?)\r?\n---(?:>)?\r?\n?/);
  if (!m) return { data: {}, body: stripSourceOnly(text) };
  const data = {};
  for (const line of m[1].split(/\r?\n/)) {
    const i = line.indexOf(':');
    if (i < 1) continue;
    const key = line.slice(0, i).trim();
    let value = line.slice(i + 1).trim();
    if (/^(\[|\{|true$|false$|-?\d+(\.\d+)?$)/.test(value)) {
      try { value = JSON.parse(value); } catch { /* keep as string */ }
    }
    data[key] = value;
  }
  return { data, body: stripSourceOnly(text.slice(m[0].length)) };
}

/** Removes <script data-source-only> blocks: they only redirect a template opened directly to its built page. */
function stripSourceOnly(body) {
  return body.replace(/<script data-source-only>[\s\S]*?<\/script>\r?\n?/g, '');
}

/* ---------- CSS ---------- */

async function bundleCss(file, seen = new Set()) {
  if (seen.has(file)) return '';
  seen.add(file);
  const css = await readFile(file, 'utf8');
  const parts = [];
  let last = 0;
  const re = /@import\s+(?:url\()?["']([^"']+)["']\)?\s*;/g;
  for (const m of css.matchAll(re)) {
    parts.push(css.slice(last, m.index));
    parts.push(await bundleCss(path.resolve(path.dirname(file), m[1]), seen));
    last = m.index + m[0].length;
  }
  parts.push(css.slice(last));
  return parts.join('');
}

function minifyCss(css) {
  return css
    .replace(/\/\*[\s\S]*?\*\//g, '')
    .replace(/\s+/g, ' ')
    .replace(/\s*([{};,>])\s*/g, '$1')
    .replace(/:\s+/g, ':')
    .replace(/;}/g, '}')
    .trim();
}

/* ---------- JS ---------- */

async function bundleJs() {
  const parts = [];
  for (const rel of JS_FILES) {
    const code = await readFile(path.join(ASSETS, 'js', rel), 'utf8');
    parts.push(`/* ${rel} */\n${code.trim()}\n;`);
  }
  return `/* Generated by scripts/build.mjs from assets/js. Do not edit. */\n${parts.join('\n\n')}\n`;
}

/* ---------- Templating ---------- */

function createRenderer(ctx, assetHashes, manifest) {
  const cache = new Map();
  const root = ctx.root;
  const loadPartial = async (name) => {
    if (!cache.has(name)) cache.set(name, await readFile(path.join(PARTIALS, `${name}.html`), 'utf8'));
    return cache.get(name);
  };

  async function render(tpl, depth = 0) {
    if (depth > 12) throw new Error('Partial nesting too deep');
    const includeRe = /\{\{>\s*([\w\-/]+)\s*\}\}/g;
    const names = [...new Set([...tpl.matchAll(includeRe)].map((m) => m[1]))];
    const rendered = {};
    for (const n of names) rendered[n] = await render(await loadPartial(n), depth + 1);
    return tpl
      .replace(includeRe, (_, n) => rendered[n])
      .replace(/\{\{asset\s+"([^"]+)"\}\}/g, (_, p) => `${root}${p}${assetHashes[p] ? `?v=${assetHashes[p]}` : ''}`)
      .replace(/\{\{\{\s*([\w.]+)\s*\}\}\}/g, (_, k) => String(get(ctx, k) ?? ''))
      .replace(/\{\{\s*([\w.]+)\s*\}\}/g, (_, k) => escapeHtml(get(ctx, k) ?? ''));
  }

  function pictures(html) {
    return html.replace(/<x-picture\s([^>]*)>\s*<\/x-picture>/g, (_, attrStr) => {
      const a = {};
      for (const m of attrStr.matchAll(/([\w-]+)(?:="([^"]*)")?/g)) a[m[1]] = m[2] ?? '';
      const img = manifest[a.src];
      if (!img) throw new Error(`x-picture: "${a.src}" is not in assets/img/manifest.json (run npm run images)`);
      const sizes = a.sizes || '100vw';
      const base = `${root}assets/img/${a.src}`;
      const set = (ext) => img.widths.map((w) => `${base}-${w}.${ext} ${w}w`).join(', ');
      const fallbackW = img.widths.find((w) => w >= 1200) ?? img.widths.at(-1);
      const loading = a.loading || 'lazy';
      const pc = a['picture-class'] ? ` class="${a['picture-class']}"` : '';
      return `<picture${pc}>`
        + `<source type="image/avif" srcset="${set('avif')}" sizes="${sizes}">`
        + `<source type="image/webp" srcset="${set('webp')}" sizes="${sizes}">`
        + `<img src="${base}-${fallbackW}.webp" alt="${a.alt ?? ''}" width="${img.width}" height="${img.height}"`
        + ` loading="${loading}" decoding="${loading === 'eager' ? 'sync' : 'async'}"`
        + (a.fetchpriority ? ` fetchpriority="${a.fetchpriority}"` : '')
        + (a.class ? ` class="${a.class}"` : '')
        + ` style="background-color:${img.color}">`
        + `</picture>`;
    });
  }

  return { render, pictures };
}

/* ---------- Build ---------- */

async function build() {
  const t0 = performance.now();
  const site = JSON.parse(await readFile(path.join(SRC, 'data/site.json'), 'utf8'));
  const manifest = JSON.parse(await readFile(path.join(ASSETS, 'img/manifest.json'), 'utf8'));
  await mkdir(BUILD, { recursive: true });

  const css = `/* Generated by scripts/build.mjs from assets/css/main.css. Do not edit. */\n`
    + minifyCss(await bundleCss(path.join(ASSETS, 'css/main.css')));
  const js = await bundleJs();
  await writeFile(path.join(BUILD, 'site.css'), css);
  await writeFile(path.join(BUILD, 'site.js'), js);
  const assetHashes = {
    'assets/build/site.css': hash(css),
    'assets/build/site.js': hash(js),
  };

  const pageFiles = (await walk(PAGES)).filter((f) => f.endsWith('.html'));
  const layout = await readFile(path.join(PARTIALS, 'layout.html'), 'utf8');
  const urls = [];
  for (const file of pageFiles) {
    const rel = path.relative(PAGES, file).replace(/\\/g, '/');
    const { data, body } = parseFrontMatter(await readFile(file, 'utf8'));
    const depth = rel.split('/').length - 1;
    const urlPath = data.path || '/' + rel.replace(/(^|\/)index\.html$/, '$1'); // keeps .html: the host serves files as they are
    const page = {
      ...data,
      path: urlPath,
      source: `src/pages/${rel}`,
      canonical: site.url ? site.url.replace(/\/$/, '') + urlPath : '',
      bodyClass: data.bodyClass || '',
    };
    const year = new Date().getFullYear();
    const ctx = {
      site,
      page,
      year,
      yearsActive: year - Number(site.founded),
      root: data.absolute ? '/' : '../'.repeat(depth),
    };
    const r = createRenderer(ctx, assetHashes, manifest);
    ctx.content = await r.render(body);
    let html = r.pictures(await r.render(layout));
    if (page.nav) html = html.replaceAll(`data-nav="${page.nav}"`, `data-nav="${page.nav}" aria-current="page"`);
    if (!page.canonical) html = html.replace(/\s*<link rel="canonical" href="">/, '').replace(/\s*<meta property="og:url" content="">/, '');
    const out = path.join(ROOT, rel);
    await mkdir(path.dirname(out), { recursive: true });
    await writeFile(out, html);
    if (!data.noindex) urls.push(urlPath);
  }

  const robots = ['User-agent: *', 'Allow: /'];
  if (site.url) {
    robots.push(`Sitemap: ${site.url.replace(/\/$/, '')}/sitemap.xml`);
    const items = urls.map((u) => `  <url><loc>${site.url.replace(/\/$/, '')}${u}</loc></url>`).join('\n');
    await writeFile(path.join(ROOT, 'sitemap.xml'),
      `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n${items}\n</urlset>\n`);
  }
  await writeFile(path.join(ROOT, 'robots.txt'), robots.join('\n') + '\n');

  console.log(`Built ${pageFiles.length} page(s), site.css ${(css.length / 1024).toFixed(1)} KB, site.js ${(js.length / 1024).toFixed(1)} KB in ${Math.round(performance.now() - t0)} ms`);
}

/* ---------- Entry ---------- */

let notify = () => {};
try {
  await build();
} catch (err) {
  console.error(err);
  if (!args.has('--watch')) process.exit(1);
}

if (args.has('--serve')) {
  const { startServer } = await import('./serve.mjs');
  notify = startServer({ dir: ROOT, live: true }).reload;
}

if (args.has('--watch')) {
  let timer;
  const rebuild = (_event, filename) => {
    // Ignore the build's own output to avoid a rebuild loop.
    if (filename && filename.replace(/\\/g, '/').startsWith('build/')) return;
    clearTimeout(timer);
    timer = setTimeout(async () => {
      try { await build(); notify(); } catch (err) { console.error(err.message); }
    }, 120);
  };
  for (const dir of [SRC, ASSETS]) watch(dir, { recursive: true }, rebuild);
  console.log('Watching src/ and assets/ for changes');
}
