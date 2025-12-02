# React + Vite

This template provides a minimal setup to get React working in Vite with HMR and some ESLint rules.

Currently, two official plugins are available:

- [@vitejs/plugin-react](https://github.com/vitejs/vite-plugin-react/blob/main/packages/plugin-react) uses [Babel](https://babeljs.io/) (or [oxc](https://oxc.rs) when used in [rolldown-vite](https://vite.dev/guide/rolldown)) for Fast Refresh
- [@vitejs/plugin-react-swc](https://github.com/vitejs/vite-plugin-react/blob/main/packages/plugin-react-swc) uses [SWC](https://swc.rs/) for Fast Refresh

## React Compiler

The React Compiler is not enabled on this template because of its impact on dev & build performances. To add it, see [this documentation](https://react.dev/learn/react-compiler/installation).

## Expanding the ESLint configuration

If you are developing a production application, we recommend using TypeScript with type-aware lint rules enabled. Check out the [TS template](https://github.com/vitejs/vite/tree/main/packages/create-vite/template-react-ts) for information on how to integrate TypeScript and [`typescript-eslint`](https://typescript-eslint.io) in your project.


## Deploying to cPanel (shared hosting with PHP)

These steps assume you have a cPanel account that serves files from `public_html` and supports PHP (most do).

1. Build the frontend

If this is a Vite project, build the production bundle first:

```bash
npm install
npm run build
```

This will produce a `dist` (or `build`) folder depending on your setup. Some projects put the final site in a folder called `drones-website` — confirm which directory contains your `index.html` after build.

2. Prepare files to upload

You need the following items on the server (in the same directory level under `public_html`):

- The built frontend files (contents of `dist` or your production folder). Place these at `public_html/` or in a subfolder if you prefer.
- The `server/` directory (or at minimum `server/blogs_api.php`) must be uploaded into `public_html/server/` so the PHP interpreter executes it. Do NOT place it under a location that serves files as static downloads.
- The `data/blogs/` JSON files must be uploaded to `public_html/data/blogs/` so the PHP API can read them.

Directory layout on cPanel (example):

```
public_html/
	index.html        <-- built frontend
	assets/           <-- built assets
	server/
		blogs_api.php
	data/
		blogs/
			blog187590.json
			...
```

3. Why this layout matters

`server/blogs_api.php` uses a relative path to `../data/blogs` to find the JSON files. When `blogs_api.php` is located at `public_html/server/blogs_api.php`, the code will resolve `__DIR__ . '/../data/blogs'` to `public_html/data/blogs`, which is correct.

4. Permissions

Ensure the JSON files are readable by the web server user (typical permissions: 644 for files, 755 for directories).

5. Security / errors

On the server-side we've disabled printing PHP errors to the response (the API file sets `display_errors = 0`) to prevent PHP notices/warnings from corrupting JSON output. Errors will be logged instead.

6. Test on the server

- Using your browser: visit `https://your-domain.tld/server/blogs_api.php` and you should see JSON.
- From the site frontend the code fetches `/server/blogs_api.php`. If you uploaded everything under `public_html/` this path should work as-is.

7. Troubleshooting

- If you see raw PHP source when visiting `blogs_api.php`, that means PHP is not enabled on your host or the file was uploaded to a place served as static text. Contact your host or ensure files are in `public_html` where PHP is enabled.
- If JSON parse still fails, check the server error logs (cPanel -> Metrics -> Errors or Logs) for PHP errors being logged.


If you'd like, I can:
- Add a small deploy script (zip + upload instructions) to make the process smoother, or
- Add a check endpoint that returns a tiny JSON health-check to confirm the API is executed.

Tell me which of those you'd like me to add.
