/**
 * Prepares the images for the WordPress Media Library: WebP, compressed, descriptive file names.
 * Source: static-frontend/assets-src/images. Output: tools/media (not part of the theme).
 * Also writes the theme screenshot.png from the logo. Run: node tools/media.mjs
 */
import { createRequire } from 'node:module';
import { mkdir, readFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const HERE = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(HERE, '../..');
const require = createRequire(path.join(ROOT, 'static-frontend/package.json'));
const sharp = require('sharp');

export const NAMES = {
  'about/terminal': 'airport-terminal-travellers',
  'makkah/makkah-night': 'kaaba-makkah-night',
  'madinah/madinah-green-dome': 'green-dome-masjid-nabawi-madinah',
  'makkah/hero-makkah': 'masjid-al-haram-makkah-pilgrims',
  'destinations/skardu': 'skardu-valley-northern-pakistan',
  'destinations/hunza': 'hunza-valley-northern-pakistan',
  'madinah/madinah-courtyard': 'masjid-nabawi-courtyard-madinah',
  'umrah/umrah-ihram': 'umrah-pilgrims-ihram-tawaf',
  'hajj/hajj-crowd': 'hajj-pilgrims-arafat',
  'destinations/istanbul': 'istanbul-mosque-old-city-turkey',
  'destinations/dubai': 'dubai-skyline-burj-khalifa',
  'destinations/london': 'london-big-ben-westminster',
  'destinations/baku': 'baku-flame-towers-azerbaijan',
  'destinations/kuala-lumpur': 'kuala-lumpur-petronas-towers',
  'flights/flight-wing': 'airplane-wing-international-flight',
  'services/hotel': 'hotel-room-reservation',
  'services/airport': 'airport-travellers-luggage',
  'services/visa': 'passport-visa-application',
  'services/transport': 'airport-transfer-car',
};

const out = path.join(HERE, 'media');
await mkdir(out, { recursive: true });
for (const [key, name] of Object.entries(NAMES)) {
  const src = path.join(ROOT, 'static-frontend/assets-src/images', key + '.jpg');
  const info = await sharp(src).resize({ width: 1800, withoutEnlargement: true }).webp({ quality: 62, effort: 6 }).toFile(path.join(out, name + '.webp'));
  console.log(name.padEnd(40), info.width + 'x' + info.height, Math.round(info.size / 1024) + ' KB');
}

// Theme screenshot (1200 x 900): logo on the brand navy
const logo = await sharp(path.join(ROOT, 'static-frontend/assets/img/brand/lockup-640.png')).resize({ width: 760 }).toBuffer();
await sharp({ create: { width: 1200, height: 900, channels: 4, background: '#061a3f' } })
  .composite([{ input: logo, gravity: 'center' }])
  .png()
  .toFile(path.join(ROOT, 'wordpress-theme/pakqurtubatravels/screenshot.png'));
console.log('screenshot.png written');
