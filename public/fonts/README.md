Place Saudi Sans font files here so the app can load them via /fonts/ paths.

Recommended filenames (used by CSS in src/index.css):
- SaudiSans-Regular.woff2   (regular weight)
- SaudiSans-VF.woff2        (variable font with weight axis)

If you have other formats (.woff, .ttf) you may update the @font-face src urls in src/index.css accordingly.

License and distribution:
- Ensure you have the right to self-host and distribute Saudi Sans fonts. Some vendor/distributor licenses may restrict hosting.
- If you can't self-host, consider using an official CDN or webfont provider and update the HTML/CSS to load from that source.

How to test:
1. Add the font files to this directory.
2. Run the dev server: `npm run dev` (or the project's usual start command).
3. Switch the language to Arabic in the app. The page should use the Saudi Sans font.

If you'd like, I can also add an external CDN loader instead of self-hosting if you provide a URL or confirm that's acceptable.
