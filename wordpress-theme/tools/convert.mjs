/**
 * Static to WordPress converter for the Pak Qurtuba Travels theme.
 *
 * Reads the approved static pages in static-frontend/src/pages and writes:
 *   theme/templates/page-{slug}.php           one page template per page
 *   theme/template-parts/sections/{name}.php  one part per section (identical sections share a part)
 *   theme/acf-json/group_*.json               ACF field groups (a tab per section, show toggle first)
 *   tools/data/pages.json                     values to seed into ACF, forms, images, SEO meta
 *
 * The markup of every section is kept exactly as it is in the static site. Only text,
 * links, images, icons and forms are swapped for ACF values. Run: node tools/convert.mjs
 */
import { readFile, writeFile, mkdir, readdir } from 'node:fs/promises';
import path from 'node:path';
import { createHash } from 'node:crypto';
import { fileURLToPath } from 'node:url';

const HERE = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(HERE, '../..');
const SRC = path.join(ROOT, 'static-frontend/src');
const THEME = path.join(ROOT, 'wordpress-theme/pakqurtubatravels');
const DATA = path.join(HERE, 'data');

const site = JSON.parse(await readFile(path.join(SRC, 'data/site.json'), 'utf8'));
const iconIds = [...(await readFile(path.join(SRC, 'partials/icons.html'), 'utf8')).matchAll(/id="i-([a-z-]+)"/g)].map((m) => m[1]);

/* ---------------- HTML parsing ---------------- */

const VOID = new Set(['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr']);
const RAW = new Set(['script', 'style']);

function parse(html) {
  const root = { type: 'root', tag: '#root', attrs: [], children: [] };
  const stack = [root];
  const re = /<!--[\s\S]*?-->|<\/([a-zA-Z][\w:-]*)\s*>|<([a-zA-Z][\w:-]*)((?:\s+[^\s=>\/]+(?:\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+))?)*)\s*(\/?)>/g;
  let last = 0;
  let m;
  const top = () => stack[stack.length - 1];
  while ((m = re.exec(html))) {
    if (m.index > last) top().children.push({ type: 'text', text: html.slice(last, m.index) });
    last = re.lastIndex;
    if (m[0].startsWith('<!--')) continue;
    if (m[1]) {
      const tag = m[1].toLowerCase();
      for (let i = stack.length - 1; i > 0; i--) if (stack[i].tag === tag) { stack.length = i; break; }
      continue;
    }
    const tag = m[2].toLowerCase();
    const attrs = [];
    for (const a of m[3].matchAll(/([^\s=]+)(?:\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s>]+)))?/g)) attrs.push([a[1], a[2] ?? a[3] ?? a[4] ?? null]);
    const el = { type: 'el', tag, attrs, children: [], selfClose: !!m[4] };
    top().children.push(el);
    if (RAW.has(tag)) {
      const end = html.indexOf(`</${tag}>`, last);
      el.children.push({ type: 'text', text: html.slice(last, end) });
      last = re.lastIndex = end + tag.length + 3;
      continue;
    }
    if (!VOID.has(tag) && !m[4]) stack.push(el);
  }
  if (last < html.length) top().children.push({ type: 'text', text: html.slice(last) });
  return root;
}

const attr = (el, n) => el.attrs?.find((a) => a[0] === n)?.[1];
const hasAttr = (el, n) => !!el.attrs?.some((a) => a[0] === n);
const classes = (el) => (attr(el, 'class') || '').split(/\s+/).filter(Boolean);
const hasClass = (el, c) => classes(el).includes(c);
const elKids = (el) => el.children.filter((c) => c.type === 'el');
const isIcon = (n) => n.type === 'el' && n.tag === 'svg' && hasClass(n, 'icon');
const isBlankText = (n) => n.type === 'text' && !n.text.trim();

function textOf(n) {
  if (n.type === 'text') return n.text;
  if (n.tag === 'svg' || n.tag === 'script' || n.tag === 'style') return '';
  return n.children.map(textOf).join('');
}
const cleanText = (s) => s.replace(/\s+/g, ' ').trim();

/* ---------------- tokens and URLs ---------------- */

const SITE_TOKENS = {
  'site.founded': site.founded, 'site.name': site.name, 'site.phone.display': site.phone.display,
  'site.whatsapp.display': site.whatsapp.display, 'site.email.display': site.email.display,
  'site.hours': site.hours, 'site.address.line1': site.address.line1, 'site.address.city': site.address.city,
  'site.url': site.url,
};
const URL_TOKENS = {
  'site.whatsapp.href': '{whatsapp}', 'site.phone.href': '{phone}', 'site.email.href': '{email}',
  'site.social.facebook': '{facebook}', 'site.social.instagram': '{instagram}', 'site.social.youtube': '{youtube}', 'site.social.tiktok': '{tiktok}',
};

function tokens(s) {
  return s.replace(/\{\{\s*([\w.]+)\s*\}\}/g, (all, k) => {
    if (k in SITE_TOKENS) return SITE_TOKENS[k];
    if (k === 'year') return '2026';
    if (k === 'yearsActive') return String(2026 - Number(site.founded));
    if (k in URL_TOKENS) return URL_TOKENS[k];
    if (k === 'root') return '{{ root }}';
    throw new Error('Unknown token ' + all);
  });
}

/** Static link to its WordPress path: {{ root }}umrah-packages.html#x -> /umrah-packages/#x */
function mapUrl(href) {
  if (href == null) return href;
  const t = href.match(/^\{\{\s*([\w.]+)\s*\}\}$/);
  if (t && URL_TOKENS[t[1]]) return URL_TOKENS[t[1]];
  let r = href.match(/^\{\{\s*root\s*\}\}(.*)$/);
  if (!r && /^[\w/-]+\.html(#.*)?$/.test(href)) r = [href, href];
  if (!r) return tokens(href);
  let [p, hash] = r[1].split('#');
  p = p.replace(/\.html$/, '');
  let out;
  if (p === '' || p === 'index') out = '/';
  else if (p.startsWith('blog/')) out = '/' + p.slice(5) + '/';
  else out = '/' + p + '/';
  return hash ? out + '#' + hash : out;
}

/** HTML from the static source with tokens and links converted (for HTML stored in fields). */
function mapHtml(html) {
  return tokens(html.replace(/href="([^"]*)"/g, (_, h) => `href="${mapUrl(h)}"`)).replace(/\{\{ root \}\}/g, '/');
}

/* ---------------- serialisation ---------------- */

const esc = (s) => String(s).replace(/'/g, "\\'");

function startTag(el, override = {}) {
  let s = '<' + el.tag;
  for (const [n, v] of el.attrs) {
    if (n in override) { if (override[n] != null) s += override[n]; continue; }
    s += v == null ? ` ${n}` : ` ${n}="${tokens(v).replace(/\{\{ root \}\}/g, '')}"`;
  }
  if (override.__extra) s += override.__extra;
  return s + (el.selfClose ? '/>' : '>');
}
const endTag = (el) => (VOID.has(el.tag) || el.selfClose ? '' : `</${el.tag}>`);

function rawSrc(n) {
  if (n.type === 'text') return n.text;
  if (n.type !== 'el') return '';
  let t = '<' + n.tag;
  for (const [k, v] of n.attrs) t += v == null ? ` ${k}` : ` ${k}="${v}"`;
  t += n.selfClose ? '/>' : '>';
  return t + n.children.map(rawSrc).join('') + endTag(n);
}

function rawHtml(n) {
  if (n.type === 'text') return n.text;
  if (n.type !== 'el') return '';
  return startTag(n) + n.children.map(rawHtml).join('') + endTag(n);
}

/* ---------------- naming ---------------- */

const TAG_ROLE = {
  h1: 'title', h2: 'title', h3: 'heading', h4: 'subheading', h5: 'subheading', p: 'text', li: 'item', a: 'link',
  span: 'text', strong: 'label', em: 'text', figcaption: 'caption', blockquote: 'quote', td: 'cell', th: 'column',
  dt: 'term', dd: 'detail', summary: 'question', button: 'label', small: 'note', label: 'label', cite: 'cite',
  time: 'date', b: 'label', legend: 'legend', div: 'text', caption: 'caption',
};
const CLASS_ROLE = { eyebrow: 'eyebrow', lead: 'intro', note: 'note', btn: 'button', 'arrow-link': 'link', 'text-link': 'link' };

const slug = (s) => cleanText(s).toLowerCase().replace(/&[a-z]+;/g, '').replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
const human = (s) => s.replace(/[_-]+/g, ' ').replace(/\s+/g, ' ').trim().replace(/\b\w/g, (c) => c.toUpperCase());

function roleOf(el, hint) {
  for (const c of classes(el)) if (CLASS_ROLE[c]) return CLASS_ROLE[c];
  for (const c of classes(el)) if (c.includes('__')) {
    const [block, elem] = c.split('--')[0].split('__');
    const GENERIC = new Set(['title', 'text', 'body', 'head', 'label', 'link', 'item', 'meta', 'desc', 'value', 'note']);
    const b = block.split('-').pop();
    return GENERIC.has(elem) && !['card', 'section', 'page', 'hero'].includes(b) ? slug(b + '_' + elem) : slug(elem);
  }
  if (hint && !classes(el).length) return hint;
  if (el.tag === 'a' && classes(el).some((c) => c.startsWith('btn'))) return 'button';
  return TAG_ROLE[el.tag] || slug(el.tag);
}

const ITEM_NOUN = { li: 'Item', tr: 'Row', details: 'Question', figure: 'Photo', a: 'Link', article: 'Card', dl: 'Group', p: 'Paragraph', button: 'Tab' };
function itemNoun(el) {
  const c = classes(el).find((x) => !x.includes('--') && !x.startsWith('is-') && x !== 'card' ? true : x === 'card');
  if (c) {
    const base = c.split('__').pop().split('--')[0];
    const words = base.split('-');
    const w = words[words.length - 1];
    const MAP = { dest: 'Destination', pk: 'Package', faq: 'Question', exp: 'Review', sx: 'Service', li: 'Item', col: 'Column' };
    return MAP[w] || human(w);
  }
  return ITEM_NOUN[el.tag] || 'Item';
}
const plural = (s) => (/[^aeiou]y$/.test(s) ? s.slice(0, -1) + 'ies' : /(s|x|ch|sh)$/.test(s) ? s + 'es' : s + 's');

/* ---------------- classification ---------------- */

const INLINE = new Set(['strong', 'em', 'b', 'i', 'br', 'small', 'span', 'a', 'abbr', 'sup', 'sub', 'time', 'code', 'mark', 'u', 's', 'q', 'cite', 'bdi', 'kbd']);

function allInline(n) {
  if (n.type === 'text') return true;
  if (n.type !== 'el') return true;
  if (isIcon(n)) return true;
  if (!INLINE.has(n.tag)) return false;
  return n.children.every(allInline);
}
/** A leaf holds text and only inline markup (icons allowed at the edges). */
function isLeaf(el) {
  if (el.type !== 'el' || el.tag === 'x-picture' || el.tag === 'form' || isIcon(el)) return false;
  if (!cleanText(textOf(el))) return false;
  if (!el.children.every(allInline)) return false;
  // several inline elements and no text of its own (e.g. a row of buttons): a container, not a leaf
  const ownText = el.children.some((c) => c.type === 'text' && c.text.trim());
  const els = el.children.filter((c) => c.type === 'el' && !isIcon(c));
  return ownText || els.length <= 1;
}

const PROSE_TAGS = new Set(['p', 'h2', 'h3', 'h4', 'ul', 'ol', 'blockquote', 'table', 'dl']);
function isProse(el) {
  const kids = elKids(el);
  if (kids.length < 4) return false;
  if (!kids.every((k) => PROSE_TAGS.has(k.tag))) return false;
  if (!kids.some((k) => k.tag === 'h2' || k.tag === 'h3')) return false;
  if (kids.some((k) => hasClass(k, 'eyebrow'))) return false;
  const html = rawHtml(el);
  return !/<svg|<x-picture|<form/.test(html) && el.children.every((c) => c.type === 'el' || isBlankText(c));
}

/** Structure signature, ignoring text, link targets, images, icons and attribute values. */
function sig(n) {
  if (n.type === 'text') return n.text.trim() ? 'T' : '';
  if (n.type !== 'el') return '';
  if (n.tag === 'x-picture') return 'PIC';
  if (isIcon(n)) return 'ICON';
  const cls = classes(n).filter((c) => !c.includes('--') && !c.startsWith('is-')).sort().join('.');
  if (isLeaf(n)) {
    const FORMAT = new Set(['strong', 'em', 'b', 'i', 'br', 'small', 'mark', 'abbr', 'sup', 'sub', 'code', 'u', 's']);
    const parts = n.children.filter((c) => !isBlankText(c)).map((c) => (c.type === 'text' ? 'T' : isIcon(c) ? 'I' : FORMAT.has(c.tag) ? 'T' : sig(c)));
    return `${n.tag}.${cls}{${parts.join(',').replace(/T(,T)+/g, 'T')}}`;
  }
  return `${n.tag}.${cls}[${n.children.map(sig).filter(Boolean).join(',')}]`;
}

/* ---------------- field generation ---------------- */

const ID_ATTRS = new Set(['id', 'aria-labelledby', 'aria-controls', 'aria-describedby', 'for']);

class Scope {
  constructor(kind, v, label, parent) {
    this.kind = kind; // 'top' | 'row'
    this.v = v; // row variable
    this.label = label; // label prefix for fields
    this.fields = [];
    this.names = new Set();
    this.values = {};
    this.parent = parent;
    this.diff = null; // Map(pathKey -> Set(attr)) inside repeaters
    this.collect = false; // only collect values (repeater rows after the first)
    this.fieldOrder = 0;
  }
  name(base) {
    let n = base || 'text';
    let i = 2;
    while (this.names.has(n)) n = `${base}_${i++}`;
    this.names.add(n);
    return n;
  }
  access(n) { return this.kind === 'top' ? `pq_f($p, '${n}')` : `${this.v}['${n}']`; }
  add(field, value) {
    if (!this.collect) this.fields.push(field);
    this.values[field.name] = value;
  }
}

const DESCRIBE = {
  eyebrow: 'Small label shown above the heading.',
  title: 'Heading text. Wrap words in &lt;em&gt; and &lt;/em&gt; to show them in the gold italic style.',
  heading: 'Heading for this item.',
  subheading: 'Small heading.',
  intro: 'Introduction paragraph shown under the heading.',
  note: 'Short note text.',
  button: 'Button text and link. Use {whatsapp}, {phone} or {email} as the URL to use the details from Theme Options.',
  link: 'Link text and URL. Use {whatsapp}, {phone} or {email} as the URL to use the details from Theme Options.',
  question: 'The question, as the customer would ask it.',
  answer: 'The answer shown when the question is opened.',
  caption: 'Caption text.',
  quote: 'Quote text.',
  item: 'Text of this list item. Bold (&lt;strong&gt;) and links are allowed.',
};

const labelFor = (scope, role) => {
  const r = human(role);
  const l = r.toLowerCase().startsWith(scope.label.toLowerCase()) ? r : `${scope.label} ${r}`;
  return l.replace(/^(\w+) \1\b/, '$1 Text').replace(/\s+/g, ' ').trim();
};

function fieldFor(scope, role, type, extra = {}) {
  const name = scope.name(role);
  const f = { name, label: labelFor(scope, name), type, instructions: extra.instructions || DESCRIBE[role] || describeType(type), ...extra };
  delete f.instructions_;
  return f;
}
function describeType(type) {
  return {
    text: 'Text shown on the page. Basic HTML such as &lt;strong&gt; and &lt;em&gt; is allowed.',
    textarea: 'Paragraph text. Basic HTML such as &lt;strong&gt;, &lt;em&gt; and links is allowed.',
    link: 'Link text and URL. Use {whatsapp}, {phone} or {email} as the URL to use the details from Theme Options.',
    image: 'Image for this spot. Upload WebP, compressed. Alt text is taken from the Media Library.',
    select: 'Icon from the site icon set.',
    wysiwyg: 'Main content. Use the editor toolbar for headings, lists and links.',
    post_object: 'Contact Form 7 form shown here. Every submission is saved under Leads in the dashboard.',
    repeater: 'Add, remove or drag rows to reorder.',
  }[type] || '';
}

const ICON_CHOICES = Object.fromEntries(iconIds.map((i) => [i, human(i)]));

/**
 * Walks a node and returns PHP. Text, links, pictures, icons, forms and prose become ACF fields.
 * ctx: { scope, path, args (section id args), page, section, forms[], crumbs }
 */
function gen(n, ctx, hint) {
  if (n.type === 'text') return tokens(n.text);
  if (n.type !== 'el') return '';
  const { scope } = ctx;

  if (n.tag === 'script' && hasAttr(n, 'data-source-only')) return '';
  if (n.tag === 'nav' && hasClass(n, 'breadcrumbs')) {
    ctx.page.crumbs = [...n.querySelectorAllLi()];
    return '<?php pq_breadcrumbs(); ?>';
  }
  if (n.tag === 'x-picture') return genPicture(n, ctx);
  if (isIcon(n)) return genIcon(n, ctx);
  if (n.tag === 'svg' || n.tag === 'canvas' || n.tag === 'video' || n.tag === 'template' || n.tag === 'script') return startTagCtx(n, ctx) + n.children.map(rawHtml).join('') + endTag(n);
  if (n.tag === 'form') return genForm(n, ctx);
  if (n.tag === 'a') return genLink(n, ctx, hint);
  if (isLeaf(n)) return genLeaf(n, ctx, hint);
  if (isProse(n)) {
    const f = fieldFor(scope, 'content', 'wysiwyg', { tabs: 'all', toolbar: 'full', media_upload: 1, delay: 0 });
    scope.add(f, mapHtml(n.children.map(rawSrc).join('')).trim());
    return startTagCtx(n, ctx) + `\n<?php pq_h(${scope.access(f.name)}); ?>\n` + endTag(n);
  }
  // Repeater?
  const kids = elKids(n);
  if (kids.length >= 2 && n.children.every((c) => c.type === 'el' || isBlankText(c))) {
    const s0 = sig(kids[0]);
    if (kids.every((k) => sig(k) === s0)) return startTagCtx(n, ctx) + genRepeater(n, kids, ctx) + endTag(n);
  }
  // Container: a single inline child with no own text can pass on its role hint.
  const childHint = kids.length === 1 && !n.children.some((c) => c.type === 'text' && c.text.trim()) ? roleOf(n, hint) : undefined;
  let out = startTagCtx(n, ctx);
  n.children.forEach((c, i) => {
    if (c.type === 'text' && c.text.trim()) console.warn(`  ! loose text kept static in ${ctx.page.slug}: "${cleanText(c.text).slice(0, 50)}"`);
    out += gen(c, { ...ctx, path: ctx.path + '/' + i }, childHint);
  });
  return out + endTag(n);
}

/** Start tag with id attributes passed as section args, and attributes that vary between repeater rows as fields. */
function startTagCtx(el, ctx, override = {}) {
  const { scope } = ctx;
  const o = { ...override };
  const varying = scope.diff?.get(ctx.path);
  let extra = '';
  if (varying) {
    for (const n of [...varying].sort()) {
      if (n in o) continue;
      const f = fieldFor(scope, slug(roleOf(el)) + '_' + slug(n.replace(/^data-/, '').replace(/^aria-/, 'aria ')), 'text', {
        instructions: `Design value (${n}). Leave as it is unless you are changing the layout.`,
      });
      const v = attr(el, n);
      scope.add(f, v == null ? '' : tokens(v));
      const acc = scope.access(f.name);
      const out = `<?php if (isset(${acc}) && ${acc} !== '') echo ' ${n}="' . esc_attr(${acc}) . '"'; ?>`;
      if (hasAttr(el, n)) o[n] = out;
      else extra += out;
    }
  }
  for (const [n, v] of el.attrs) {
    if (n in o) continue;
    if (scope.kind === 'top' && v != null && (ID_ATTRS.has(n) || (ctx.isRoot && el === ctx.root && n === 'class'))) {
      const k = 'a' + ctx.args.length;
      ctx.args.push(v);
      o[n] = ` ${n}="<?php echo esc_attr($a['${k}']); ?>"`;
    }
  }
  if (extra) o.__extra = (o.__extra || '') + extra;
  return startTag(el, o);
}

function genPicture(n, ctx) {
  const { scope } = ctx;
  const f = fieldFor(scope, 'image', 'image', { return_format: 'id', preview_size: 'medium', library: 'all', mime_types: 'webp,jpg,jpeg,png' });
  const alt = attr(n, 'alt') ?? '';
  scope.add(f, { $image: attr(n, 'src'), alt });
  ctx.page.images.push({ key: attr(n, 'src'), alt });
  const varying = scope.diff?.get(ctx.path) || new Set();
  const args = [];
  for (const [k, v] of n.attrs) {
    if (k === 'src') continue;
    if (k === 'alt') { if (!alt) args.push(`'alt' => ''`); continue; }
    if (varying.has(k)) {
      const af = fieldFor(scope, 'image_' + slug(k), 'text', { instructions: `Image ${k} setting. Leave as it is.` });
      scope.add(af, v ?? '');
      args.push(`'${k}' => ${scope.access(af.name)}`);
    } else args.push(`'${k}' => '${esc(v ?? '')}'`);
  }
  // attributes present only on some rows
  for (const k of varying) if (!hasAttr(n, k) && k !== 'src' && k !== 'alt') {
    const af = fieldFor(scope, 'image_' + slug(k), 'text', { instructions: `Image ${k} setting. Leave as it is.` });
    scope.add(af, '');
    args.push(`'${k}' => ${scope.access(af.name)}`);
  }
  return `<?php pq_picture(${scope.access(f.name)}, [${args.join(', ')}]); ?>`;
}

function genIcon(n, ctx) {
  const { scope } = ctx;
  const use = elKids(n)[0];
  const usePath = ctx.path + '/0';
  if (scope.diff?.get(usePath)?.has('href')) {
    const f = fieldFor(scope, 'icon', 'select', { choices: ICON_CHOICES, return_format: 'value', ui: 1, allow_null: 0 });
    scope.add(f, attr(use, 'href').replace('#i-', ''));
    return startTagCtx(n, ctx) + `<use href="#i-<?php echo esc_attr(${scope.access(f.name)}); ?>"/>` + '</svg>';
  }
  if (scope.diff?.get(ctx.path)) return startTagCtx(n, ctx) + n.children.map(rawHtml).join('') + endTag(n);
  return rawHtml(n);
}

/** Splits inline content into leading icons, the editable middle and trailing icons. */
function splitEdges(children) {
  let a = 0;
  let b = children.length;
  const isEdge = (c) => isIcon(c) || isBlankText(c);
  while (a < b && isEdge(children[a])) a++;
  while (b > a && isEdge(children[b - 1])) b--;
  return { lead: children.slice(0, a), mid: children.slice(a, b), tail: children.slice(b) };
}

function edgeHtml(nodes, ctx, base) {
  return nodes.map((c) => (isIcon(c) ? genIcon(c, { ...ctx, path: ctx.path + '/' + base(c) }) : tokens(c.text ?? ''))).join('');
}

function genLeaf(n, ctx, hint) {
  const { scope } = ctx;
  const { lead, mid, tail } = splitEdges(n.children);
  const idx = (c) => n.children.indexOf(c);
  const midEls = mid.filter((c) => c.type === 'el');
  // One inline element and no own text: descend (e.g. <h3><a>..</a></h3> or <p><svg/><span>..</span></p>).
  if (midEls.length === 1 && mid.length === 1) {
    const child = midEls[0];
    return startTagCtx(n, ctx) + edgeHtml(lead, ctx, idx)
      + gen(child, { ...ctx, path: ctx.path + '/' + idx(child) }, roleOf(n, hint)) + edgeHtml(tail, ctx, idx) + endTag(n);
  }
  const html = mid.map(rawSrc).join('');
  const text = cleanText(textOf({ type: 'el', tag: 'x', children: mid }));
  const role = roleOf(n, hint);
  const long = text.length > 90;
  const f = fieldFor(scope, role, long ? 'textarea' : 'text', long ? { rows: 3, new_lines: '' } : {});
  scope.add(f, mapHtml(html).replace(/\s+/g, ' ').trim());
  // keep the whitespace around the text exactly as it was
  const ws = html.match(/^\s*/)[0];
  const we = html.match(/\s*$/)[0];
  return startTagCtx(n, ctx) + edgeHtml(lead, ctx, idx) + ws + `<?php pq_h(${scope.access(f.name)}); ?>` + we + edgeHtml(tail, ctx, idx) + endTag(n);
}

function genLink(n, ctx, hint) {
  const { scope } = ctx;
  const role = roleOf(n, hint);
  const f = fieldFor(scope, role, 'link', { return_format: 'array' });
  const href = mapUrl(attr(n, 'href'));
  const target = attr(n, 'target') || '';
  const override = { href: null, target: null, rel: null, __extra: `<?php pq_link_attrs(${scope.access(f.name)}); ?>` };
  const tagOpen = startTagCtx(n, ctx, override);
  const inlineOnly = n.children.every(allInline);
  if (!inlineOnly || !cleanText(textOf(n))) {
    // Card style link wrapping other content: only the URL is editable here, the content has its own fields.
    f.instructions = 'Where this card links to. Only the URL and "open in new tab" are used.';
    scope.add(f, { url: href, title: '', target });
    let out = tagOpen;
    n.children.forEach((c, i) => { out += gen(c, { ...ctx, path: ctx.path + '/' + i }); });
    return out + endTag(n);
  }
  const { lead, mid, tail } = splitEdges(n.children);
  const idx = (c) => n.children.indexOf(c);
  let pre = '';
  let post = '';
  let middle = mid;
  // <a><svg/><span class="x">Text</span></a>: keep the span, edit its text
  if (mid.length === 1 && mid[0].type === 'el' && mid[0].children.every((c) => c.type === 'text')) {
    pre = startTag(mid[0]);
    post = endTag(mid[0]);
    middle = mid[0].children;
  }
  const html = middle.map(rawSrc).join('');
  scope.add(f, { url: href, title: mapHtml(html).replace(/\s+/g, ' ').trim(), target });
  const ws = html.match(/^\s*/)[0];
  const we = html.match(/\s*$/)[0];
  return tagOpen + edgeHtml(lead, ctx, idx) + pre + ws + `<?php pq_link_title(${scope.access(f.name)}); ?>` + we + post + edgeHtml(tail, ctx, idx) + endTag(n);
}

function genForm(n, ctx) {
  const { scope } = ctx;
  const f = fieldFor(scope, 'form', 'post_object', { post_type: ['wpcf7_contact_form'], return_format: 'id', allow_null: 0, ui: 1 });
  let body = mapHtml(n.children.map(rawSrc).join(''));
  const attrs = n.attrs.map(([k, v]) => [k, v == null ? null : tokens(v)]);
  // Parts that change from page to page become variables, so identical forms are stored once:
  //   {{p}} id prefix, {{heading}} the heading inside the form, {{subject}} the WhatsApp/email subject.
  const vars = [];
  const ids = [...body.matchAll(/<(?:input|select|textarea)\b[^>]*\bid="([a-z0-9]+)-[^"]*"/g)].map((m) => m[1]);
  if (ids.length && ids.every((x) => x === ids[0])) {
    const k = 'a' + ctx.args.length;
    ctx.args.push(ids[0]);
    body = body.replace(new RegExp(`(\\b(?:id|for|aria-labelledby|aria-describedby|aria-controls|list)=")${ids[0]}-`, 'g'), '$1{{p}}-');
    vars.push(`'p' => $a['${k}']`);
  }
  const h = body.match(/(<h[2-4]\b[^>]*>)([\s\S]*?)(<\/h[2-4]>)/);
  if (h) {
    const hf = fieldFor(scope, 'form_heading', 'text', { instructions: 'Heading shown at the top of the form.' });
    scope.add(hf, h[2].replace(/\s+/g, ' ').trim());
    const ws = h[2].match(/^\s*/)[0] + '{{heading}}' + h[2].match(/\s*$/)[0];
    body = body.replace(h[0], h[1] + ws + h[3]);
    vars.push(`'heading' => ${scope.access(hf.name)}`);
  }
  const subj = attrs.find((a) => a[0] === 'data-subject');
  if (subj) {
    const sf = fieldFor(scope, 'form_subject', 'text', { instructions: 'Subject of the WhatsApp message and email for this form.' });
    scope.add(sf, subj[1]);
    subj[1] = '{{subject}}';
    vars.push(`'subject' => ${scope.access(sf.name)}`);
  }
  const key = 'f' + createHash('md5').update(JSON.stringify([attrs, body])).digest('hex').slice(0, 10);
  ctx.page.forms.push({ key, title: `${ctx.page.title.split('|')[0].split(':')[0].trim()}: ${ctx.section.label} form`, label: ctx.section.label, attrs, body });
  scope.add(f, { $form: key });
  return `<?php pq_form(${scope.access(f.name)}${vars.length ? ', [' + vars.join(', ') + ']' : ''}); ?>`;
}

function pathKeyDiffs(items) {
  // positions (paths) where attribute values differ between rows
  const diff = new Map();
  const walk = (nodes, p) => {
    const first = nodes[0];
    if (first.type !== 'el') return;
    const names = new Set(nodes.flatMap((x) => x.attrs.map((a) => a[0])));
    for (const nm of names) {
      if (nm === 'src' && first.tag === 'x-picture') continue;
      if (nm === 'alt' && first.tag === 'x-picture') continue;
      if (nm === 'href' && first.tag === 'a') continue;
      if ((nm === 'target' || nm === 'rel') && first.tag === 'a') continue;
      const vals = nodes.map((x) => attr(x, nm) ?? '\u0000');
      if (new Set(vals).size > 1) {
        if (!diff.has(p)) diff.set(p, new Set());
        diff.get(p).add(nm);
      }
    }
    if (first.tag === 'x-picture') return;
    first.children.forEach((c, i) => {
      if (c.type !== 'el') return;
      const others = nodes.map((x) => x.children[i]);
      if (others.every((o) => o && o.type === 'el' && o.tag === c.tag)) walk(others, p + '/' + i);
    });
  };
  walk(items, '');
  return diff;
}

let rowDepth = 0;
function genRepeater(parent, items, ctx) {
  const { scope } = ctx;
  const noun = itemNoun(items[0]);
  const f = fieldFor(scope, slug(plural(noun)), 'repeater', { layout: 'block', button_label: `Add ${noun.toLowerCase()}`, sub_fields: [] });
  rowDepth++;
  const v = rowDepth === 1 ? '$row' : `$row${rowDepth}`;
  const iv = rowDepth === 1 ? '$i' : `$i${rowDepth}`;
  const diff = pathKeyDiffs(items);
  const rows = [];
  let php = '';
  items.forEach((item, idx) => {
    const sub = new Scope('row', v, noun, scope);
    sub.diff = diff;
    sub.collect = idx > 0;
    const body = gen(item, { ...ctx, scope: sub, path: '' });
    if (idx === 0) {
      f.sub_fields = sub.fields;
      php = body;
    }
    rows.push(sub.values);
  });
  rowDepth--;
  if (!f.sub_fields.length) {
    // nothing editable inside (decorative markup): keep it static
    scope.names.delete(f.name);
    return items.map((it) => '').join('') + parent.children.map(rawHtml).join('');
  }
  f.label = `${scope.label} ${plural(noun)}`.trim();
  scope.add(f, rows);
  // whitespace between rows as in the source
  const gap = parent.children.find((c, i) => i > 0 && isBlankText(c))?.text ?? '';
  return `${gap.startsWith('\n') ? gap : ''}<?php foreach (pq_rows(${scope.access(f.name)}) as ${iv} => ${v}) : ?>${gap.startsWith('\n') ? gap : ''}${php}<?php endforeach; ?>${trailingWs(parent)}`;
}
const trailingWs = (el) => {
  const last = el.children[el.children.length - 1];
  return isBlankText(last || {}) ? last.text : '';
};

/* ---------------- sections ---------------- */

function sectionLabel(el, i) {
  if (hasClass(el, 'page-hero') || hasClass(el, 'hero')) return 'Hero';
  if (hasClass(el, 'error-page')) return 'Error';
  const find = (pred) => {
    const st = [el];
    while (st.length) {
      const x = st.shift();
      if (x.type === 'el') { if (pred(x)) return x; st.push(...x.children); }
    }
    return null;
  };
  const eb = find((x) => hasClass(x, 'eyebrow'));
  const h = find((x) => x.tag === 'h2');
  const ebText = eb ? cleanText(tokens(textOf(eb))) : '';
  if (ebText && ebText.split(' ').length <= 4) return ebText;
  if (h) return cleanText(tokens(textOf(h))).split(' ').slice(0, 5).join(' ');
  if (ebText) return ebText.split(' ').slice(0, 5).join(' ');
  const al = attr(el, 'aria-label');
  if (al) return al;
  return `Section ${i + 1}`;
}
const shortLabel = (s) => {
  const words = s.replace(/[^A-Za-z0-9 ]/g, ' ').split(/\s+/).filter(Boolean);
  const stop = new Set(['the', 'a', 'an', 'and', 'of', 'for', 'to', 'in', 'on', 'your', 'our', 'we', 'you', 'with', 'what', 'how', 'is', 'are', 'it']);
  const keep = words.filter((w) => !stop.has(w.toLowerCase()));
  return (keep.length ? keep : words).slice(0, 3).join(' ');
};

function convertPage(file, html, opts = {}) {
  const fm = html.match(/^<!---?\s*\n([\s\S]*?)\n-?-->|^---\n([\s\S]*?)\n---/);
  const meta = {};
  if (fm) for (const line of (fm[1] ?? fm[2]).split('\n')) { const m = line.match(/^(\w+):\s*(.*)$/); if (m) meta[m[1]] = m[2].trim(); }
  const body = fm ? html.slice(fm[0].length) : html;
  const tree = parse(body);
  const rel = path.relative(path.join(SRC, 'pages'), file).replace(/\\/g, '/').replace(/\.html$/, '');
  const pageSlug = opts.slug || (rel === 'index' ? 'home' : rel.split('/').pop());
  const page = {
    file: rel, slug: pageSlug, title: meta.title || '', description: meta.description || '', bodyClass: meta.bodyClass || '',
    nav: meta.nav || '', images: [], forms: [], crumbs: null, sections: [],
  };
  const used = new Set();
  const tops = tree.children.filter((c) => c.type === 'el' && c.tag !== 'script');
  tops.forEach((el, i) => {
    const full = sectionLabel(el, i).replace(/[^A-Za-z0-9 ]/g, ' ').replace(/\s+/g, ' ').trim();
    let label = opts.labels?.[i] || human(full.toLowerCase());
    if (/^\d/.test(label)) label = 'Policy Content';
    if (/^Section \d+$/.test(label) && rawSrc(el).includes('class="note"')) label = 'Note';
    let prefix = opts.prefixes?.[i] || (['Policy Content', 'Note'].includes(label) ? slug(label) : slug(shortLabel(full))) || `section_${i + 1}`;
    let k = 2;
    while (used.has(prefix)) prefix = `${slug(label)}_${k++}`;
    used.add(prefix);
    const scope = new Scope('top', null, label);
    const section = { label, prefix };
    const ctx = { scope, path: '', args: [], page, section, root: el, isRoot: true };
    rowDepth = 0;
    const php = gen(el, ctx);
    page.sections.push({ ...section, php, fields: scope.fields, values: scope.values, args: ctx.args, rootClass: classes(el)[0] || el.tag });
  });
  // breadcrumbs (Home > ... > current)
  return page;
}

// Small helper used for breadcrumbs: list of [label, url]
Object.defineProperty(Object.prototype, 'querySelectorAllLi', {
  value: function* () {
    const st = [this];
    while (st.length) {
      const x = st.shift();
      if (x.type === 'el' && x.tag === 'li') {
        const a = x.children.find((c) => c.type === 'el');
        yield [cleanText(tokens(textOf(x))), a && a.tag === 'a' ? mapUrl(attr(a, 'href')) : null];
        continue;
      }
      if (x.children) st.push(...x.children);
    }
  },
  enumerable: false,
});

/* ---------------- ACF JSON ---------------- */

const fkey = (...p) => 'field_' + createHash('md5').update(p.join('|')).digest('hex').slice(0, 13);

function acfField(f, ns) {
  const key = fkey(ns, f.name);
  const base = { key, label: f.label, name: f.name, type: f.type, instructions: f.instructions || '', required: 0, wrapper: { width: '', class: '', id: '' } };
  switch (f.type) {
    case 'text': return { ...base, default_value: '', placeholder: '', maxlength: '' };
    case 'textarea': return { ...base, rows: f.rows || 3, new_lines: '', default_value: '', placeholder: '', maxlength: '' };
    case 'wysiwyg': return { ...base, tabs: 'all', toolbar: 'full', media_upload: 1, delay: 0, default_value: '' };
    case 'link': return { ...base, return_format: 'array' };
    case 'image': return { ...base, return_format: 'id', preview_size: 'medium', library: 'all', mime_types: 'webp, jpg, jpeg, png, svg' };
    case 'select': return { ...base, choices: f.choices, return_format: 'value', ui: 1, allow_null: 0, multiple: 0, ajax: 0, default_value: false };
    case 'post_object': return { ...base, post_type: f.post_type, return_format: 'id', allow_null: 0, multiple: 0, ui: 1, taxonomy: '', bidirectional: 0 };
    case 'true_false': return { ...base, message: '', default_value: 1, ui: 1, ui_on_text: 'Show', ui_off_text: 'Hide' };
    case 'message': return { ...base, name: '', message: f.message, new_lines: 'wpautop', esc_html: 0 };
    case 'tab': return { ...base, name: '', placement: 'top', endpoint: 0, selected: 0 };
    case 'repeater': {
      const subs = f.sub_fields.map((s) => acfField(s, key));
      const firstText = subs.find((s) => s.type === 'text' || s.type === 'textarea');
      return { ...base, layout: 'block', button_label: f.button_label, min: 0, max: 0, collapsed: firstText ? firstText.key : '', pagination: 0, rows_per_page: 20, sub_fields: subs };
    }
    default: return base;
  }
}

function fieldGroup(page, groupKey, title, location, sections, order = 0) {
  const fields = [];
  for (const s of sections) {
    fields.push(acfField({ name: '', label: s.label, type: 'tab', instructions: '' }, `${groupKey}|tab|${s.prefix}`));
    fields.push(acfField({ name: `show_${s.prefix}_section`, label: `Show ${s.label} Section`, type: 'true_false', instructions: 'Turn off to hide this whole section on the page.' }, groupKey));
    for (const f of s.fields) fields.push(acfField({ ...f, name: `${s.prefix}_${f.name}` }, groupKey));
  }
  return {
    key: groupKey, title, fields, location, menu_order: order, position: 'normal', style: 'default', label_placement: 'top',
    instruction_placement: 'label', hide_on_screen: ['the_content', 'excerpt', 'discussion', 'comments', 'author', 'format', 'send-trackbacks'],
    active: true, description: `Content of the ${title.replace(/^Page: /, '')} page, one tab per section.`, show_in_rest: 0,
  };
}

/* ---------------- output ---------------- */

async function walk(dir) {
  const out = [];
  for (const e of await readdir(dir, { withFileTypes: true })) {
    const p = path.join(dir, e.name);
    if (e.isDirectory()) out.push(...(await walk(p)));
    else if (e.name.endsWith('.html')) out.push(p);
  }
  return out;
}

const parts = new Map(); // php -> part name
const partNames = new Set();

function partFor(section, pageSlug) {
  const php = section.php;
  if (parts.has(php)) return parts.get(php);
  let name = `${pageSlug}-${section.prefix.replace(/_/g, '-')}`;
  parts.set(php, name);
  partNames.add(name);
  return name;
}

function partFile(php, users) {
  return `<?php
/**
 * Section template. Used by: ${users.join(', ')}.
 * Markup is identical to the approved static design. Content comes from ACF fields
 * named {prefix}_{field}; $a holds the section's id attributes.
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
$prefix = $args['prefix'];
$p = $prefix . '_';
$a = $args['a'] ?? [];
if (!pq_section_on($prefix)) return;
?>
${php.trim()}
`;
}

async function main() {
  const files = (await walk(path.join(SRC, 'pages'))).filter((f) => !/[\\/](blog|packages)[\\/]/.test(f) && !/404\.html$/.test(f));
  const pages = [];
  for (const f of files) pages.push(convertPage(f, await readFile(f, 'utf8')));
  const pkgFiles = (await walk(path.join(SRC, 'pages/packages')));
  const PKG_PREFIX = ['hero', 'at_glance', 'day_by_day', 'inclusions', 'hotels', 'documents', 'enquiry', 'compare', 'cta'];
  const PKG_LABEL = ['Hero', 'At a Glance', 'Day by Day', 'Inclusions', 'Hotels and Distance', 'Documents', 'Enquiry', 'Compare Packages', 'Call to Action'];
  const packages = [];
  for (const f of pkgFiles) packages.push(convertPage(f, await readFile(f, 'utf8'), { prefixes: PKG_PREFIX, labels: PKG_LABEL }));

  // Package sections with an Umrah and a Hajj layout get their own prefix (and tab) per layout.
  packages[0].sections.forEach((s0, i) => {
    const seen = [];
    for (const p of packages) {
      const sec = p.sections[i];
      let v = seen.indexOf(sec.php);
      if (v < 0) { seen.push(sec.php); v = seen.length - 1; }
      sec.base = s0.prefix;
      if (v > 0) {
        const tag = /hajj/.test(p.slug) ? 'hajj' : 'v' + (v + 1);
        sec.prefix = `${s0.prefix}_${tag}`;
        sec.label = `${sec.label} (${human(tag)})`;
      }
    }
  });

  // Content that comes from post types instead of page repeaters.
  const OVERRIDES = [
    { page: 'home', field: 'testimonials_cards', call: "pq_review_rows('slider')", note: 'Reviews are added and edited under Reviews in the dashboard menu. The slider shows all of them in their order.' },
    { page: 'testimonials', field: 'their_words_reviews', call: "pq_review_rows('list')", note: 'Reviews are added and edited under Reviews in the dashboard menu.' },
    { page: 'umrah-packages', field: 'packages_cards', call: "pq_package_rows('umrah')", note: 'Package cards come from Packages in the dashboard menu (Package Type: Umrah). Edit the card text on each package.' },
    { page: 'hajj-packages', field: 'packages_cards', call: "pq_package_rows('hajj')", note: 'Package cards come from Packages in the dashboard menu (Package Type: Hajj). Edit the card text on each package.' },
    { page: 'blog', field: 'all_guides_cards', call: 'pq_post_rows()', note: 'Guide cards come from Posts. Add a new post to add a guide here.' },
  ];
  const moved = {};
  for (const o of OVERRIDES) {
    const pg = pages.find((x) => x.slug === o.page);
    const sec = pg.sections.find((x) => o.field.startsWith(x.prefix + '_') && x.fields.some((f) => `${x.prefix}_${f.name}` === o.field));
    if (!sec) throw new Error('Override not found: ' + o.page + ' ' + o.field);
    const local = o.field.slice(sec.prefix.length + 1);
    const before = sec.php;
    sec.php = sec.php.replace(`pq_rows(pq_f($p, '${local}'))`, o.call);
    if (before === sec.php) throw new Error('Override call not replaced: ' + o.field);
    const idx = sec.fields.findIndex((f) => f.name === local);
    sec.fields.splice(idx, 1, { name: local + '_info', label: `${sec.label} ${human(local)}`, type: 'message', message: o.note, instructions: '' });
    moved[`${o.page}:${o.field}`] = sec.values[local];
    delete sec.values[local];
  }

  // Dedupe section parts across pages (identical PHP -> one shared part).
  const usage = new Map();
  const all = [...pages.map((p) => [p, p.slug]), ...packages.map((p) => [p, 'package'])];
  for (const [pg] of all) for (const s of pg.sections) {
    const list = usage.get(s.php) || [];
    list.push(`${pg.slug}:${s.prefix}`);
    usage.set(s.php, list);
  }
  const nameOf = new Map();
  const taken = new Set();
  for (const [php, users] of usage) {
    const [firstPage, firstPrefix] = users[0].split(':');
    const sec = all.flatMap(([pg]) => pg.sections.map((s) => [pg, s])).find(([pg, s]) => s.php === php)[1];
    let name;
    if (users.length > 1 || /^package-/.test(firstPage)) {
      const isPkg = users.every((u) => packages.some((p) => p.slug === u.split(':')[0]));
      name = isPkg ? `package-${firstPrefix.replace(/_/g, '-')}` : `shared-${sec.rootClass}-${firstPrefix.replace(/_/g, '-')}`;
    } else name = `${firstPage}-${firstPrefix.replace(/_/g, '-')}`;
    let n = name;
    let k = 2;
    while (taken.has(n)) n = `${name}-${k++}`;
    taken.add(n);
    nameOf.set(php, n);
  }

  await mkdir(path.join(THEME, 'template-parts/sections'), { recursive: true });
  await mkdir(path.join(THEME, 'templates'), { recursive: true });
  await mkdir(path.join(THEME, 'acf-json'), { recursive: true });
  await mkdir(DATA, { recursive: true });

  for (const [php, users] of usage) await writeFile(path.join(THEME, 'template-parts/sections', nameOf.get(php) + '.php'), partFile(php, users));

  const callFor = (s) => {
    const a = s.args.length ? `, 'a' => [${s.args.map((v, i) => `'a${i}' => '${esc(tokens(v))}'`).join(', ')}]` : '';
    return `get_template_part('template-parts/sections/${nameOf.get(s.php)}', null, ['prefix' => '${s.prefix}'${a}]);`;
  };

  // Page templates and field groups
  for (const pg of pages) {
    const tplName = { home: 'Home', faq: 'FAQ', testimonials: 'Customer Reviews', blog: 'Travel Guides' }[pg.slug] || human(pg.slug.replace(/-/g, ' '));
    const tpl = `<?php
/**
 * Template Name: ${tplName}
 * Template Post Type: page
 *
 * Sections are edited in the "Page: ${tplName}" field group (one tab per section).
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
${pg.sections.map((s) => '\t' + callFor(s)).join('\n')}
endwhile;
get_footer();
`;
    await writeFile(path.join(THEME, `templates/page-${pg.slug}.php`), tpl);
    const groupKey = 'group_pq_page_' + pg.slug.replace(/-/g, '_');
    const group = fieldGroup(pg, groupKey, `Page: ${tplName}`, [[{ param: 'page_template', operator: '==', value: `templates/page-${pg.slug}.php` }]], pg.sections);
    await writeFile(path.join(THEME, 'acf-json', groupKey + '.json'), JSON.stringify(group, null, 2));
    pg.groupKey = groupKey;
    pg.template = `templates/page-${pg.slug}.php`;
  }

  // Packages: one template and one field group. Where packages use a different layout for a
  // section (Umrah vs Hajj), each package stores its layout name and the field group holds both sets of fields.
  const pk0 = packages[0];
  if (!packages.every((p) => p.sections.length === pk0.sections.length)) throw new Error('Package pages differ in section count');
  const lines = pk0.sections.map((s, i) => {
    const variants = new Set(packages.map((p) => nameOf.get(p.sections[i].php) + '|' + p.sections[i].prefix));
    const argsDiffer = new Set(packages.map((p) => JSON.stringify(p.sections[i].args))).size > 1;
    const def = nameOf.get(s.php);
    const a = s.args.length ? `[${s.args.map((v, k) => `'a${k}' => '${esc(tokens(v))}'`).join(', ')}]` : '[]';
    if (variants.size === 1 && !argsDiffer) return '\t' + callFor(s);
    return `\tpq_package_section('${s.base}', '${def}', ${a});`;
  });
  for (const p of packages) {
    p.meta = {};
    p.sections.forEach((s, i) => {
      p.meta[`_pq_part_${s.base}`] = nameOf.get(s.php);
      p.meta[`_pq_prefix_${s.base}`] = s.prefix;
      p.meta[`_pq_args_${s.base}`] = JSON.stringify(Object.fromEntries(s.args.map((v, k) => ['a' + k, tokens(v)])));
    });
  }
  await writeFile(path.join(THEME, 'single-package.php'), `<?php
/**
 * Single package (Umrah and Hajj package details). Content is edited in the
 * "Package Details" field group on each package.
 *
 * @package PakQurtubaTravels
 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
	the_post();
${lines.join('\n')}
endwhile;
get_footer();
`);
  // every layout of every section gets its own tab
  const merged = [];
  pk0.sections.forEach((s0, i) => {
    const done = new Set();
    for (const p of packages) {
      const sec = p.sections[i];
      if (done.has(sec.prefix)) continue;
      done.add(sec.prefix);
      merged.push(sec);
    }
  });
  const pkgGroup = fieldGroup(pk0, 'group_pq_package', 'Package Details', [[{ param: 'post_type', operator: '==', value: 'package' }]], merged);
  await writeFile(path.join(THEME, 'acf-json', 'group_pq_package.json'), JSON.stringify(pkgGroup, null, 2));

  // one CF7 form per distinct form
  const formUsers = new Map();
  for (const pg of [...pages, ...packages]) for (const f of pg.forms) {
    if (!formUsers.has(f.key)) formUsers.set(f.key, { ...f, users: [] });
    formUsers.get(f.key).users.push(pg.slug);
  }
  // Clear admin names: what the form is, then where it is used
  const pageName = (slug) => { const p = [...pages, ...packages].find((x) => x.slug === slug); return p ? p.title.split('|')[0].split(/[:,]/)[0].trim() : slug; };
  for (const f of formUsers.values()) {
    const allPkg = f.users.every((u) => packages.some((p) => p.slug === u));
    const label = f.label.replace(/\bform$/i, '').trim();
    f.title = allPkg ? (/name="hajj"/.test(f.body) ? 'Hajj Package Enquiry (all Hajj package pages)' : 'Umrah Package Enquiry (all Umrah package pages)')
      : `${label} (${f.users.map(pageName).join(', ')})`;
  }
  for (const pg of [...pages, ...packages]) pg.forms = [];
  pages[0].forms = [...formUsers.values()].map(({ users, ...f }) => f);
  console.log(`  ${formUsers.size} Contact Form 7 forms`);

  const strip = (pg) => ({
    file: pg.file, slug: pg.slug, title: pg.title, description: pg.description, bodyClass: pg.bodyClass, nav: pg.nav,
    template: pg.template, groupKey: pg.groupKey, meta: pg.meta || {}, crumbs: pg.crumbs, images: pg.images, forms: pg.forms,
    values: Object.fromEntries(pg.sections.flatMap((s) => [[`show_${s.prefix}_section`, 1], ...Object.entries(s.values).map(([k, v]) => [`${s.prefix}_${k}`, v])])),
  });
  const posts = [];
  for (const f of await walk(path.join(SRC, 'pages/blog'))) posts.push(convertPost(f, await readFile(f, 'utf8')));
  await writeFile(path.join(DATA, 'pages.json'), JSON.stringify({ pages: pages.map(strip), packages: packages.map(strip), moved, posts }, null, 1));
  await writeStaticGroups();
  console.log(`Converted ${pages.length} pages and ${packages.length} packages into ${usage.size} section parts.`);
  for (const [php, users] of usage) if (users.length > 1) console.log('  shared:', nameOf.get(php), '<-', users.join(', '));
}

/* ---------------- blog posts ---------------- */

function find(el, pred) {
  const st = [el];
  while (st.length) {
    const x = st.shift();
    if (x.type === 'el' && pred(x)) return x;
    if (x.children) st.push(...x.children);
  }
  return null;
}
const inner = (el) => (el ? mapHtml(el.children.map(rawSrc).join('')).replace(/\s+/g, ' ').trim() : '');

function convertPost(file, html) {
  const fm = html.match(/^<!---?\s*\n([\s\S]*?)\n-?-->/);
  const meta = {};
  for (const line of fm[1].split('\n')) { const m = line.match(/^(\w+):\s*(.*)$/); if (m) meta[m[1]] = m[2].trim(); }
  const tree = parse(html.slice(fm[0].length));
  const pic = find(tree, (x) => x.tag === 'x-picture');
  const article = find(tree, (x) => x.tag === 'article' && hasClass(x, 'post-body'));
  const side = find(tree, (x) => hasClass(x, 'side-card--dark'));
  const cta = find(tree, (x) => hasClass(x, 'cta-band'));
  const ctaLinks = cta ? elKids(find(cta, (x) => hasClass(x, 'cta-band__actions'))) : [];
  const sideBtn = side && find(side, (x) => x.tag === 'a' && hasClass(x, 'btn'));
  const link = (a) => a && { url: mapUrl(attr(a, 'href')), title: cleanText(tokens(textOf(a))), target: attr(a, 'target') || '' };
  const crumbs = [...find(tree, (x) => hasClass(x, 'breadcrumbs')).querySelectorAllLi()];
  return {
    slug: path.basename(file, '.html'),
    title: meta.title, description: meta.description,
    heading: inner(find(tree, (x) => x.tag === 'h1')),
    date: attr(find(tree, (x) => x.tag === 'time'), 'datetime'),
    image: { $image: attr(pic, 'src'), alt: attr(pic, 'alt') },
    content: mapHtml(article.children.map(rawSrc).join('')).trim(),
    crumbs,
    side_title: inner(find(side, (x) => x.tag === 'h2')), side_text: inner(find(side, (x) => x.tag === 'p')), side_button: link(sideBtn),
    cta_title: inner(find(cta, (x) => x.tag === 'h2')), cta_text: inner(find(cta, (x) => x.tag === 'p')),
    cta_button: link(ctaLinks[0]), cta_button_2: link(ctaLinks[1]),
  };
}

/* ---------------- fixed field groups (options, post types, menus) ---------------- */

async function writeStaticGroups() {
  const T = (label) => ({ name: '', label, type: 'tab' });
  const txt = (name, label, instructions, type = 'text') => ({ name, label, type, instructions, rows: 3 });
  const lnk = (name, label, instructions) => ({ name, label, type: 'link', instructions });
  const img = (name, label, instructions) => ({ name, label, type: 'image', instructions });
  const cf7 = (name, label, instructions) => ({ name, label, type: 'post_object', post_type: ['wpcf7_contact_form'], instructions });
  const icon = (name, label, instructions) => ({ name, label, type: 'select', choices: ICON_CHOICES, instructions });
  const group = (key, title, fields, location, extra = {}) => ({
    key, title, fields: fields.map((f) => acfField(f, key + (f.type === 'tab' ? '|tab|' + f.label : ''))), location, menu_order: 0, position: 'normal', style: 'default',
    label_placement: 'top', instruction_placement: 'label', hide_on_screen: [], active: true, description: '', show_in_rest: 0, ...extra,
  });
  const groups = [
    group('group_pq_theme_options', 'Theme Options', [
      T('Header'),
      img('header_logo', 'Header Logo', 'Logo mark shown in the header and mobile menu (about 96 x 55 px). Leave empty to use the built in logo.'),
      txt('header_brand_name', 'Header Brand Name', 'First line of the name next to the logo.'),
      txt('header_brand_subtitle', 'Header Brand Subtitle', 'Second line of the name next to the logo.'),
      txt('header_topbar_text', 'Header Top Bar Text', 'Short line at the very top of the page.'),
      txt('header_market_codes', 'Header Country Codes', 'Country codes shown in the top bar, separated by spaces.'),
      txt('header_markets_label', 'Header Countries Label', 'Full country names read out by screen readers for the codes above.'),
      txt('header_bookings_label', 'Header My Bookings Label', 'Text of the "My bookings" button that opens the bookings popup.'),
      lnk('header_quote_button', 'Header Quote Button', 'The gold button in the header and the mobile menu.'),
      txt('header_drawer_whatsapp_label', 'Header Mobile Menu WhatsApp Label', 'WhatsApp button text in the mobile menu.'),
      img('header_promo_image', 'Header Services Promo Image', 'Image in the wide Services dropdown.'),
      txt('header_promo_title', 'Header Services Promo Title', 'Bold line in the Services dropdown promo.'),
      txt('header_promo_text', 'Header Services Promo Text', 'Second line in the Services dropdown promo.'),
      lnk('header_promo_link', 'Header Services Promo Link', 'Where the Services dropdown promo links to.'),
      T('Footer'),
      img('footer_logo', 'Footer Logo', 'Round badge logo in the footer (160 x 160 px). Leave empty to use the built in badge.'),
      txt('footer_about_text', 'Footer About Text', 'Short line under the footer logo.', 'textarea'),
      txt('footer_packages_title', 'Footer Packages Column Title', 'Title above the Packages links. Links: Appearance > Menus.'),
      txt('footer_services_title', 'Footer Services Column Title', 'Title above the Services links.'),
      txt('footer_company_title', 'Footer Company Column Title', 'Title above the Company links.'),
      txt('footer_contact_title', 'Footer Contact Column Title', 'Title above the contact details.'),
      txt('footer_countries', 'Footer Countries', 'Countries listed in the footer, separated by commas.'),
      txt('footer_copyright_text', 'Footer Copyright Text', 'Shown after "© year Pak Qurtuba Travels."'),
      txt('footer_watermark_text', 'Footer Moving Text', 'Large moving text at the bottom of the footer.'),
      T('Contact Details'),
      txt('contact_phone_number', 'Contact Phone Number', 'Office phone with country code, e.g. +92 3701449631. Used for every call button on the site.'),
      txt('contact_whatsapp_number', 'Contact WhatsApp Number', 'WhatsApp number with country code. Every WhatsApp button and every form uses it.'),
      txt('contact_email', 'Contact Email', 'Public email address shown on the site.'),
      txt('contact_hours', 'Contact Office Hours', 'Office hours, e.g. Monday to Saturday, 10:00 to 19:00 (PKT).'),
      txt('contact_address', 'Contact Address', 'Street address of the office.'),
      txt('contact_city', 'Contact City', 'City and country.'),
      txt('contact_founded', 'Contact Founded Year', 'Year the company started.'),
      T('Social Links'),
      txt('social_facebook', 'Social Facebook URL', 'Full link to the Facebook page. Use # to hide the link target.'),
      txt('social_instagram', 'Social Instagram URL', 'Full link to the Instagram profile.'),
      txt('social_youtube', 'Social YouTube URL', 'Full link to the YouTube channel.'),
      txt('social_tiktok', 'Social TikTok URL', 'Full link to the TikTok profile.'),
      T('Floating Buttons and Chat'),
      txt('chat_title', 'Chat Title', 'Name of the travel assistant.'),
      txt('chat_subtitle', 'Chat Subtitle', 'Line under the assistant name.'),
      txt('chat_notice', 'Chat Notice', 'Note shown at the top of the chat.', 'textarea'),
      txt('chat_placeholder', 'Chat Input Placeholder', 'Hint text in the chat box.'),
      txt('chat_button_hint', 'Chat Button Hint', 'Small hint next to the floating chat button.'),
      T('Bookings Popup'),
      txt('bookings_title', 'Bookings Popup Title', 'Title of the "My bookings" popup.'),
      txt('bookings_text', 'Bookings Popup Text', 'Text under the popup title.', 'textarea'),
      cf7('bookings_form', 'Bookings Popup Form', 'Contact Form 7 form in the popup. Submissions are saved under Leads.'),
      txt('bookings_note', 'Bookings Popup Note', 'Small note under the form.', 'textarea'),
      T('404 Page'),
      txt('error_eyebrow', '404 Eyebrow', 'Small label above the heading.'),
      txt('error_title', '404 Title', 'Heading. Wrap words in &lt;em&gt; and &lt;/em&gt; for the gold italic style.'),
      txt('error_text', '404 Text', 'Text under the heading.', 'textarea'),
      lnk('error_button', '404 Button', 'First button.'),
      lnk('error_button_2', '404 WhatsApp Button', 'Second button. Use {whatsapp} as the URL for the WhatsApp number.'),
    ], [[{ param: 'options_page', operator: '==', value: 'pq-theme-options' }]], { description: 'Header, footer, contact details and other site wide settings.' }),
    group('group_pq_review', 'Review Details', [
      txt('review_text', 'Review Text', 'What the customer said, exactly as they wrote it.', 'textarea'),
      txt('review_service', 'Review Service', 'Service the customer used, e.g. Umrah package. Shown as "Umrah package customer".'),
      lnk('review_service_link', 'Review Service Link', 'Page of that service (used on the Customer Reviews page).'),
      icon('review_icon', 'Review Icon', 'Icon shown with the review on the homepage.'),
    ], [[{ param: 'post_type', operator: '==', value: 'review' }]], { description: 'Customer review. Only add genuine reviews.' }),
    group('group_pq_package_card', 'Package Card', [
      txt('package_card_kicker', 'Package Card Label', 'Small line above the package name on listing cards, e.g. 15 nights · Economy.'),
      txt('package_card_text', 'Package Card Text', 'Short description on the listing card.', 'textarea'),
    ], [[{ param: 'post_type', operator: '==', value: 'package' }]], { position: 'side', description: 'Card shown on the Umrah or Hajj packages page. The card image is the Featured Image.' }),
    group('group_pq_guide', 'Travel Guide Details', [
      T('Heading'),
      txt('guide_heading', 'Guide Heading', 'Main heading (H1). Wrap words in &lt;em&gt; and &lt;/em&gt; for the gold italic style. Leave empty to use the post title.'),
      txt('guide_author', 'Guide Author', 'Shown as "By ..." under the heading.'),
      T('Card'),
      txt('guide_card_kicker', 'Guide Card Label', 'Small line on guide cards, e.g. Umrah · 7 minute read.'),
      txt('guide_card_title', 'Guide Card Title', 'Title on guide cards. Leave empty to use the post title.'),
      T('Sidebar'),
      txt('guide_side_title', 'Guide Sidebar Title', 'Title of the dark contact card next to the article.'),
      txt('guide_side_text', 'Guide Sidebar Text', 'Text of the contact card.', 'textarea'),
      lnk('guide_side_button', 'Guide Sidebar Button', 'Button at the bottom of the contact card.'),
      T('Call to Action'),
      txt('guide_cta_title', 'Guide Call to Action Title', 'Heading of the closing band. Wrap words in &lt;em&gt; and &lt;/em&gt; for the gold italic style.'),
      txt('guide_cta_text', 'Guide Call to Action Text', 'Text of the closing band.'),
      lnk('guide_cta_button', 'Guide Call to Action WhatsApp Button', 'Green WhatsApp button. Use {whatsapp} as the URL.'),
      lnk('guide_cta_button_2', 'Guide Call to Action Button', 'Gold button.'),
    ], [[{ param: 'post_type', operator: '==', value: 'post' }]], { description: 'Heading, cards, sidebar and closing call to action of a travel guide. The article itself is the post content.' }),
    group('group_pq_menu_item', 'Menu Item', [
      icon('menu_icon', 'Menu Icon', 'Icon shown in header dropdown menus.'),
    ], [[{ param: 'nav_menu_item', operator: '==', value: 'all' }]], { description: 'Icon for header dropdown links.' }),
  ];
  for (const g of groups) {
    for (const f of g.fields) if (f.type === 'select') { f.allow_null = 1; }
    await writeFile(path.join(THEME, 'acf-json', g.key + '.json'), JSON.stringify(g, null, 2));
  }
}

await main();
