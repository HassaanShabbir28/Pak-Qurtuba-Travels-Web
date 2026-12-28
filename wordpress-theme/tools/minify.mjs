// Minifies the theme's CSS and JS into *.min.* files that functions.php loads.
// The original files stay as they are. Run: node tools/minify.mjs (from wordpress-theme)
import { transform } from 'esbuild';
import { readFile, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
const THEME = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../pakqurtubatravels');
const files = ['assets/build/site.js', 'assets/build/site.css', 'assets/wp/wp.css', 'assets/wp/cf7-bridge.js', 'assets/wp/calculator.css', 'assets/wp/calculator.js', 'assets/wp/popup.js'];
for (const f of files) {
  const src = await readFile(path.join(THEME, f), 'utf8');
  const loader = f.endsWith('.css') ? 'css' : 'js';
  const { code } = await transform(src, { loader, minify: true, target: loader === 'js' ? 'es2019' : undefined, legalComments: 'none' });
  const out = f.replace(/\.(css|js)$/, '.min.$1');
  await writeFile(path.join(THEME, out), code);
  console.log(`${out}  ${(src.length / 1024).toFixed(1)}KB -> ${(code.length / 1024).toFixed(1)}KB`);
}
