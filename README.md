# Online Application / Registration Portal — Programming Assignment 2

A three-step web application built with **HTML, CSS, JavaScript, jQuery and PHP** that accepts an online application/registration form, validates it on both client and server, and prints/displays a neatly formatted styled confirmation summary on successful submission.

[![Deploy to Vercel](https://vercel.com/button)](https://vercel.com/new/clone?repository-url=https%3A%2F%2Fgithub.com%2FSamuelhenry0307%2Fonline-registration-portal)

> **Hosting note:** Vercel and Netlify do not ship a native PHP runtime, so this repo includes a PHP 8.2 WebAssembly serverless adapter (`api/index.js`) that runs the real PHP files on Vercel. Application state is stored in a signed, HTTP-only cookie so it works on stateless serverless functions. For a traditional Apache + PHP 8.2 deployment, the repo also includes a `Dockerfile` and `render.yaml` blueprint.

## Folder Structure
```
online-registration-portal/
├── api/
│   └── index.js                # Vercel serverless PHP-WASM adapter
├── assets/
│   ├── css/styles.css
│   └── js/app.js               # jQuery validation & UX
├── includes/
│   └── init.php                # Bootstrap, signed cookie state, CSRF, upload checks
├── storage/uploads/            # Uploaded documents (when host FS is writable)
├── .htaccess                   # Apache directory protection
├── Dockerfile                  # PHP 8.2 + Apache (Render / Docker)
├── render.yaml                 # Render deployment blueprint
├── vercel.json                 # Vercel routing
├── package.json
├── index.php                   # Welcome / landing page
├── personal-details.php        # Step 1 — Personal Information
├── academic-details.php        # Step 2 — Academic Details & Document Upload
├── confirmation.php            # Step 3 — Formatted Confirmation Receipt
├── download.php                # Secure download of uploaded document
└── README.md
```

## Steps
1. **Landing (`index.php`)** — overview and 3-step progress tracker.
2. **Step 1 (`personal-details.php`)** — full name, date of birth, gender, nationality, email, phone and address.
3. **Step 2 (`academic-details.php`)** — course, qualification, institution, passing year, CGPA/percentage, skills and a PDF/JPG/PNG document (≤ 2 MB, MIME verified with `finfo`).
4. **Step 3 (`confirmation.php`)** — formatted confirmation receipt with reference ID, all submitted details, document metadata and a **Print / Save Summary** button.

## Security & Architecture
- CSRF tokens on every form
- Signed HMAC-SHA256 cookie state (no server session files needed)
- Server-side validation plus live jQuery client-side validation
- `finfo` MIME + extension + size checks on uploads
- Post/Redirect/Get (PRG) flow to prevent duplicate submissions
- Optional `APP_SECRET` environment variable for signing cookie state

## Run locally
```bash
php -S 127.0.0.1:8000
# open http://127.0.0.1:8000/index.php
```

## Deploy to Vercel
Click the **Deploy to Vercel** button above, or import this repository in Vercel. No build command is needed; Vercel installs `package.json` dependencies and routes all requests to `api/index.js`.

Built for Web Technology Lab (BCSL504).
