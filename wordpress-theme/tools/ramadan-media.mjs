// Converts the Ramadan 2027 posters (repo assets/ramadan-2027) to compressed WebP for the media library.
import { createRequire } from 'node:module';
const sharp = createRequire(new URL('../../static-frontend/package.json', import.meta.url))('sharp');
import { readdirSync, statSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
const src = fileURLToPath(new URL('../../assets/ramadan-2027/', import.meta.url));
const out = fileURLToPath(new URL('./media/ramadan-2027/', import.meta.url));
mkdirSync(out, { recursive: true });
for (const f of readdirSync(src).filter((f) => f.endsWith('.jpg'))) {
  const dest = join(out, f.replace(/\.jpg$/, '.webp'));
  let q = 82;
  for (;;) {
    await sharp(join(src, f)).resize({ width: 1100, withoutEnlargement: true }).webp({ quality: q }).toFile(dest);
    if (statSync(dest).size <= 150 * 1024 || q <= 46) break;
    q -= 6;
  }
  const m = await sharp(dest).metadata();
  console.log(f, '->', m.width + 'x' + m.height, Math.round(statSync(dest).size / 1024) + 'KB', 'q' + q);
}
