/**
 * Image pipeline (run manually: `npm run images`).
 *
 * Reads original photos from assets-src/images/<group>/<name>.jpg and writes
 * responsive AVIF + WebP variants to assets/img/<group>/<name>-<width>.<ext>.
 * A manifest (assets/img/manifest.json) records intrinsic size, available
 * widths and a placeholder colour; the HTML build uses it to generate
 * <picture> markup, so swapping a photo never requires touching templates.
 *
 * Also produces the brand assets (transparent mark, badge, favicons, OG image)
 * from assets-src/brand/logo-original.jpeg.
 *
 * Generated files are committed, so the production build does not need sharp.
 */
import sharp from 'sharp';
import { readdir, mkdir, writeFile, stat } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const SRC = path.join(root, 'assets-src/images');
const OUT = path.join(root, 'assets/img');
const BRAND_SRC = path.join(root, 'assets-src/brand/logo-original.jpeg');
const BRAND_OUT = path.join(OUT, 'brand');

const WIDTHS = [480, 800, 1200, 1800];
const AVIF = { quality: 52, effort: 6 };
const WEBP = { quality: 74, effort: 5 };

async function walk(dir) {
  const entries = await readdir(dir, { withFileTypes: true });
  const files = await Promise.all(entries.map((e) => {
    const p = path.join(dir, e.name);
    return e.isDirectory() ? walk(p) : [p];
  }));
  return files.flat();
}

const toHex = ({ r, g, b }) => '#' + [r, g, b].map((v) => v.toString(16).padStart(2, '0')).join('');

async function newer(src, out) {
  try {
    const [a, b] = await Promise.all([stat(src), stat(out)]);
    return a.mtimeMs > b.mtimeMs;
  } catch {
    return true;
  }
}

async function processPhotos() {
  const manifest = {};
  const files = (await walk(SRC)).filter((f) => /\.(jpe?g|png)$/i.test(f));
  for (const file of files) {
    const key = path.relative(SRC, file).replace(/\\/g, '/').replace(/\.(jpe?g|png)$/i, '');
    const img = sharp(file).rotate();
    const meta = await img.metadata();
    const { dominant } = await img.stats();
    const widths = WIDTHS.filter((w) => w <= meta.width);
    if (!widths.length) widths.push(meta.width);
    const outDir = path.join(OUT, path.dirname(key));
    await mkdir(outDir, { recursive: true });
    const base = path.join(OUT, key);
    await Promise.all(widths.flatMap((w) => {
      const resized = () => sharp(file).rotate().resize({ width: w, withoutEnlargement: true });
      const jobs = [];
      const avif = `${base}-${w}.avif`;
      const webp = `${base}-${w}.webp`;
      jobs.push(newer(file, avif).then((n) => n && resized().avif(AVIF).toFile(avif)));
      jobs.push(newer(file, webp).then((n) => n && resized().webp(WEBP).toFile(webp)));
      return jobs;
    }));
    manifest[key] = { width: meta.width, height: meta.height, widths, color: toHex(dominant) };
    console.log(`  ${key}  ${widths.join(', ')}`);
  }
  await writeFile(path.join(OUT, 'manifest.json'), JSON.stringify(manifest, null, 2) + '\n');
  console.log(`Wrote manifest with ${Object.keys(manifest).length} images`);
}

/** Convert white to transparency (colour-to-alpha), keeping anti-aliased edges clean. */
async function whiteToAlpha(input) {
  const { data, info } = await input.ensureAlpha().raw().toBuffer({ resolveWithObject: true });
  for (let i = 0; i < data.length; i += 4) {
    const r = data[i], g = data[i + 1], b = data[i + 2];
    let a = 1 - Math.min(r, g, b) / 255;
    if (a < 0.07) a = 0;
    if (a === 0) { data[i + 3] = 0; continue; }
    const un = (c) => Math.max(0, Math.min(255, Math.round((c - 255 * (1 - a)) / a)));
    data[i] = un(r); data[i + 1] = un(g); data[i + 2] = un(b);
    data[i + 3] = Math.round(a * 255);
  }
  return sharp(data, { raw: info });
}

async function processBrand() {
  await mkdir(BRAND_OUT, { recursive: true });
  const src = () => sharp(BRAND_SRC);

  // Bird mark only (used next to the HTML wordmark in the header).
  const mark = await whiteToAlpha(src().extract({ left: 236, top: 300, width: 780, height: 450 }));
  const markPng = await mark.png().toBuffer();
  const trimmed = sharp(markPng).trim({ threshold: 1 });
  const trimmedBuf = await trimmed.png().toBuffer();
  for (const w of [96, 192]) {
    await sharp(trimmedBuf).resize({ width: w }).png({ compressionLevel: 9, palette: false }).toFile(path.join(BRAND_OUT, `mark-${w}.png`));
    await sharp(trimmedBuf).resize({ width: w }).webp({ quality: 90, alphaQuality: 100 }).toFile(path.join(BRAND_OUT, `mark-${w}.webp`));
  }

  // Full lockup (birds + wordmark), transparent background.
  const lockup = await whiteToAlpha(src().extract({ left: 236, top: 300, width: 790, height: 640 }));
  const lockupBuf = await sharp(await lockup.png().toBuffer()).trim({ threshold: 1 }).png().toBuffer();
  for (const w of [320, 640]) {
    await sharp(lockupBuf).resize({ width: w }).webp({ quality: 90, alphaQuality: 100 }).toFile(path.join(BRAND_OUT, `lockup-${w}.webp`));
    await sharp(lockupBuf).resize({ width: w }).png({ compressionLevel: 9 }).toFile(path.join(BRAND_OUT, `lockup-${w}.png`));
  }

  // Circular badge (original artwork with gold ring) cropped to a circle.
  const size = 1100;
  const circle = Buffer.from(`<svg width="${size}" height="${size}"><circle cx="${size / 2}" cy="${size / 2}" r="${size / 2}" fill="#fff"/></svg>`);
  const badge = await src().extract({ left: 77, top: 77, width: size, height: size })
    .composite([{ input: circle, blend: 'dest-in' }]).png().toBuffer();
  for (const w of [160, 320]) {
    await sharp(badge).resize({ width: w }).webp({ quality: 88 }).toFile(path.join(BRAND_OUT, `badge-${w}.webp`));
    await sharp(badge).resize({ width: w }).png({ compressionLevel: 9 }).toFile(path.join(BRAND_OUT, `badge-${w}.png`));
  }

  // Favicons: mark on white rounded square for legibility on any tab colour.
  const iconBase = async (s, pad) => {
    const inner = Math.round(s * (1 - pad * 2));
    const m = await sharp(trimmedBuf).resize({ width: inner, height: inner, fit: 'contain', background: { r: 0, g: 0, b: 0, alpha: 0 } }).png().toBuffer();
    return sharp({ create: { width: s, height: s, channels: 4, background: '#ffffff' } })
      .composite([{ input: m, gravity: 'center' }]).png();
  };
  await (await iconBase(32, 0.06)).toFile(path.join(BRAND_OUT, 'favicon-32.png'));
  await (await iconBase(180, 0.12)).toFile(path.join(BRAND_OUT, 'apple-touch-icon.png'));
  await (await iconBase(512, 0.14)).toFile(path.join(BRAND_OUT, 'icon-512.png'));

  // Open Graph share image: navy field with the badge.
  const og = await sharp(badge).resize({ width: 470 }).png().toBuffer();
  const bg = Buffer.from(`<svg width="1200" height="630" xmlns="http://www.w3.org/2000/svg">
    <defs><radialGradient id="g" cx="50%" cy="45%" r="70%"><stop offset="0" stop-color="#0a3a86"/><stop offset="1" stop-color="#061a3f"/></radialGradient></defs>
    <rect width="1200" height="630" fill="url(#g)"/></svg>`);
  await sharp(bg).composite([{ input: og, gravity: 'center' }]).jpeg({ quality: 86 }).toFile(path.join(BRAND_OUT, 'og-image.jpg'));
  console.log('Brand assets written');
}

console.log('Processing photos…');
await processPhotos();
console.log('Processing brand…');
await processBrand();
