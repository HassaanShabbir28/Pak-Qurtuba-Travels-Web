/**
 * Minimal local static server that mirrors the Vercel setup (clean URLs, 404 page).
 *   node scripts/serve.mjs [port]
 * When started from build.mjs --serve it also injects a live-reload client.
 */
import http from 'node:http';
import { readFile, stat } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const TYPES = {
  '.html': 'text/html; charset=utf-8', '.css': 'text/css; charset=utf-8', '.js': 'text/javascript; charset=utf-8',
  '.json': 'application/json', '.webmanifest': 'application/manifest+json', '.svg': 'image/svg+xml',
  '.png': 'image/png', '.jpg': 'image/jpeg', '.jpeg': 'image/jpeg', '.webp': 'image/webp', '.avif': 'image/avif',
  '.woff2': 'font/woff2', '.mp4': 'video/mp4', '.webm': 'video/webm', '.txt': 'text/plain', '.xml': 'application/xml',
  '.ico': 'image/x-icon',
};
const LIVE = '<script>new EventSource("/__live").onmessage=()=>location.reload()</script>';

async function resolveFile(dir, urlPath) {
  const clean = path.normalize(decodeURIComponent(urlPath)).replace(/^([/\\])+/, '');
  const base = path.join(dir, clean);
  if (!base.startsWith(dir)) return null;
  for (const candidate of [base, `${base}.html`, path.join(base, 'index.html')]) {
    try {
      if ((await stat(candidate)).isFile()) return candidate;
    } catch { /* try next */ }
  }
  return null;
}

export function startServer({ dir, port = Number(process.env.PORT) || 4321, live = false }) {
  const clients = new Set();
  const server = http.createServer(async (req, res) => {
    const url = new URL(req.url, 'http://localhost');
    if (live && url.pathname === '/__live') {
      res.writeHead(200, { 'Content-Type': 'text/event-stream', 'Cache-Control': 'no-cache', Connection: 'keep-alive' });
      res.write('\n');
      clients.add(res);
      req.on('close', () => clients.delete(res));
      return;
    }
    let file = await resolveFile(dir, url.pathname);
    let status = 200;
    if (!file) { file = path.join(dir, '404.html'); status = 404; }
    try {
      let body = await readFile(file);
      const type = TYPES[path.extname(file)] || 'application/octet-stream';
      if (live && type.startsWith('text/html')) body = body.toString().replace('</body>', `${LIVE}</body>`);
      res.writeHead(status, { 'Content-Type': type, 'Cache-Control': 'no-store' });
      res.end(body);
    } catch {
      res.writeHead(404, { 'Content-Type': 'text/plain' });
      res.end('Not found');
    }
  });
  server.listen(port, () => console.log(`Serving ${path.relative(process.cwd(), dir) || dir} at http://localhost:${port}`));
  return { reload: () => clients.forEach((c) => c.write('data: reload\n\n')) };
}

if (process.argv[1] && fileURLToPath(import.meta.url) === path.resolve(process.argv[1])) {
  const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
  startServer({ dir: path.join(root, 'dist'), port: Number(process.argv[2]) || undefined });
}
