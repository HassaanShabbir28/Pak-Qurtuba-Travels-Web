/**
 * Static site build (no dependencies).
 *
 *   node scripts/build.mjs            one-off production build into dist/
 *   node scripts/build.mjs --watch    rebuild on change
 *   node scripts/build.mjs --serve    also start the local server (with live reload)
 *
 * Templating, deliberately small:
 *   front matter     ---\nkey: value\n--- at the top of a page
 *   {{> partial}}    include src/partials/partial.html (nested includes allowed)
 *   {{ key.path }}   HTML-escaped value from the page context (site, page, year)
 *   {{{ key.path }}} raw value
 *   {{asset "/assets/css/main.css"}}  path with a content hash for cache busting
 *   <x-picture src="group/name" alt="" sizes="" class="" loading=""></x-picture>
 *                    responsive AVIF/WebP <picture> built from assets/img/manifest.json
 *   data-nav="key"   receives aria-current="page" when the page front matter has nav: key
 */
import { readFile, writeFile, mkdir, readdir, rm, cp } from 'node:fs/promises';
import { watch } from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const SRC = path.join(root, 'src');
const PAGES = path.join(SRC, 'pages');
const PARTIALS = path.join(SRC, 'partials');
const ASSETS = path.join(root, 'assets');
const DIST = path.join(root, 'dist');
const args = new Set(process.argv.slice(2));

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
  const m = text.match(/^---\r?\n([\s\S]*?)\r?\n---\r?\n?/);
  if (!m) return { data: {}, body: text };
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
  return { data, body: text.slice(m[0].length) };
}

/* ---------- CSS bundling ---------- */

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

/* ---------- Templating ---------- */

function createRenderer(ctx, assetHashes, manifest) {
  const cache = new Map();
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
      .replace(/\{\{asset\s+"([^"]+)"\}\}/g, (_, p) => (assetHashes[p] ? `${p}?v=${assetHashes[p]}` : p))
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
      const set = (ext) => img.widths.map((w) => `/assets/img/${a.src}-${w}.${ext} ${w}w`).join(', ');
      const fallbackW = img.widths.find((w) => w >= 1200) ?? img.widths.at(-1);
      const loading = a.loading || 'lazy';
      const pc = a['picture-class'] ? ` class="${a['picture-class']}"` : '';
      return `<picture${pc}>`
        + `<source type="image/avif" srcset="${set('avif')}" sizes="${sizes}">`
        + `<source type="image/webp" srcset="${set('webp')}" sizes="${sizes}">`
        + `<img src="/assets/img/${a.src}-${fallbackW}.webp" alt="${a.alt ?? ''}" width="${img.width}" height="${img.height}"`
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

  await rm(DIST, { recursive: true, force: true });
  await mkdir(path.join(DIST, 'assets/css'), { recursive: true });

  // Static assets
  const filter = (src) => !src.endsWith('manifest.json');
  await Promise.all(['img', 'fonts', 'js', 'video'].map((d) =>
    cp(path.join(ASSETS, d), path.join(DIST, 'assets', d), { recursive: true, filter }).catch(() => {})));

  // CSS bundle
  const css = minifyCss(await bundleCss(path.join(ASSETS, 'css/main.css')));
  await writeFile(path.join(DIST, 'assets/css/main.css'), css);

  const assetHashes = { '/assets/css/main.css': hash(css) };
  for (const f of await walk(path.join(ASSETS, 'js'))) {
    const rel = '/' + path.relative(root, f).replace(/\\/g, '/');
    assetHashes[rel] = hash(await readFile(f));
  }

  // Pages
  const pageFiles = (await walk(PAGES)).filter((f) => f.endsWith('.html'));
  const layout = await readFile(path.join(PARTIALS, 'layout.html'), 'utf8');
  const urls = [];
  for (const file of pageFiles) {
    const rel = path.relative(PAGES, file).replace(/\\/g, '/');
    const { data, body } = parseFrontMatter(await readFile(file, 'utf8'));
    const urlPath = data.path || '/' + rel.replace(/(index)?\.html$/, '');
    const page = {
      ...data,
      path: urlPath,
      canonical: site.url ? site.url.replace(/\/$/, '') + urlPath : '',
      bodyClass: data.bodyClass || '',
    };
    const year = new Date().getFullYear();
    const ctx = { site, page, year, yearsActive: year - Number(site.founded) };
    const r = createRenderer(ctx, assetHashes, manifest);
    ctx.content = await r.render(body);
    let html = r.pictures(await r.render(layout));
    if (page.nav) html = html.replaceAll(`data-nav="${page.nav}"`, `data-nav="${page.nav}" aria-current="page"`);
    if (!page.canonical) html = html.replace(/\s*<link rel="canonical" href="">/, '').replace(/\s*<meta property="og:url" content="">/, '');
    const out = path.join(DIST, rel);
    await mkdir(path.dirname(out), { recursive: true });
    await writeFile(out, html);
    if (!data.noindex) urls.push(urlPath);
  }

  // Root files
  const robots = ['User-agent: *', 'Allow: /'];
  if (site.url) {
    robots.push(`Sitemap: ${site.url.replace(/\/$/, '')}/sitemap.xml`);
    const items = urls.map((u) => `  <url><loc>${site.url.replace(/\/$/, '')}${u}</loc></url>`).join('\n');
    await writeFile(path.join(DIST, 'sitemap.xml'),
      `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n${items}\n</urlset>\n`);
  }
  await writeFile(path.join(DIST, 'robots.txt'), robots.join('\n') + '\n');
  await writeFile(path.join(DIST, 'site.webmanifest'), JSON.stringify({
    name: site.name,
    short_name: site.shortName,
    start_url: '/',
    display: 'standalone',
    background_color: '#ffffff',
    theme_color: '#061a3f',
    icons: [
      { src: '/assets/img/brand/apple-touch-icon.png', sizes: '180x180', type: 'image/png' },
      { src: '/assets/img/brand/icon-512.png', sizes: '512x512', type: 'image/png' },
    ],
  }, null, 2));

  console.log(`Built ${pageFiles.length} page(s) in ${Math.round(performance.now() - t0)} ms`);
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
  notify = startServer({ dir: DIST, live: true }).reload;
}

if (args.has('--watch')) {
  let timer;
  const rebuild = () => {
    clearTimeout(timer);
    timer = setTimeout(async () => {
      try { await build(); notify(); } catch (err) { console.error(err.message); }
    }, 120);
  };
  for (const dir of [SRC, ASSETS]) watch(dir, { recursive: true }, rebuild);
  console.log('Watching src/ and assets/ for changes');
}
