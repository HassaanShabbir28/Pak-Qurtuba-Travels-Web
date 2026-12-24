#!/bin/sh
# Vercel preview build: copies the static site and keeps the preview out of search engines.
set -e
rm -rf public
cp -r static-frontend public
rm -rf public/src public/scripts public/assets-src public/node_modules public/assets/css public/assets/js public/README.md public/package.json public/package-lock.json
printf 'User-agent: *\nDisallow: /\n' > public/robots.txt
rm -f public/sitemap.xml
