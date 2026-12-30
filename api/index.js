/**
 * Vercel Serverless Function — runs the PHP 8.2 application inside PHP-WASM.
 *
 * Netlify and Vercel do not ship a native PHP runtime. This adapter boots PHP
 * 8.2 (WebAssembly) once per warm serverless instance, copies the project's
 * PHP/HTML/CSS/JS files into its virtual filesystem, and forwards HTTP requests
 * via PHPRequestHandler. Application state travels in a signed HTTP-only cookie
 * (see includes/init.php), so no persistent server storage is required.
 */
const path = require("node:path");
const fs = require("node:fs/promises");
const { PHP, PHPRequestHandler } = require("@php-wasm/universal");
const { loadNodeRuntime } = require("@php-wasm/node");

// On Vercel, process.cwd() is the project root; locally fall back to __dirname/..
const ROOT = process.env.VERCEL ? process.cwd() : path.resolve(__dirname, "..");
const DOC_ROOT = "/var/www/html";

const PROJECT_FILES = [
  "index.php",
  "personal-details.php",
  "academic-details.php",
  "confirmation.php",
  "download.php",
  "includes/init.php",
  "assets/css/styles.css",
  "assets/js/app.js",
];

exports.config = { api: { bodyParser: false } };

let handlerPromise = null;

async function createHandler() {
  const runtimeId = await loadNodeRuntime("8.2", {
    emscriptenOptions: { processId: 1 },
  });
  const php = new PHP(runtimeId);
  php.mkdirTree(DOC_ROOT);

  for (const rel of PROJECT_FILES) {
    const bytes = await fs.readFile(path.join(ROOT, rel));
    const target = DOC_ROOT + "/" + rel;
    php.mkdirTree(path.posix.dirname(target));
    php.writeFile(target, new Uint8Array(bytes));
  }

  return new PHPRequestHandler({
    php,
    documentRoot: DOC_ROOT,
    absoluteUrl: "https://localhost",
    cookieStore: false,
  });
}

function getHandler() {
  if (!handlerPromise) {
    handlerPromise = createHandler();
  }
  return handlerPromise;
}

async function readRawBody(req) {
  const chunks = [];
  for await (const chunk of req) {
    chunks.push(Buffer.isBuffer(chunk) ? chunk : Buffer.from(chunk));
  }
  return Buffer.concat(chunks);
}

function cleanHeaders(req) {
  const headers = {};
  for (const [key, value] of Object.entries(req.headers || {})) {
    if (typeof value === "string") {
      headers[key.toLowerCase()] = value;
    } else if (Array.isArray(value)) {
      headers[key.toLowerCase()] = value.join(", ");
    }
  }
  return headers;
}

module.exports = async function handler(req, res) {
  try {
    const phpHandler = await getHandler();
    const headers = cleanHeaders(req);
    let url = req.url || "/";
    if (url.startsWith("/api/index")) {
      url = "/index.php";
    }

    const request = {
      method: (req.method || "GET").toUpperCase(),
      url,
      headers,
    };
    if (request.method !== "GET" && request.method !== "HEAD") {
      request.body = new Uint8Array(await readRawBody(req));
    }

    const response = await phpHandler.request(request);

    for (const [name, values] of Object.entries(response.headers || {})) {
      const lower = name.toLowerCase();
      if (lower === "set-cookie" || lower === "location" || lower === "content-type") {
        res.setHeader(name, values);
      }
    }
    res.statusCode = response.httpStatusCode || 200;
    res.end(Buffer.from(response.bytes));
  } catch (error) {
    console.error("PHP-WASM request failed:", error);
    res.statusCode = 500;
    res.end("PHP runtime error: " + (error && error.message ? error.message : String(error)));
  }
};
