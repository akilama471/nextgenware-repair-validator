# NexErp365 Repair Validator

Lightweight WordPress plugin for tracking repair job statuses via the NexErp365 ERP API, with QR code auto-fill/auto-submit, an optional in-page QR camera scanner, response caching, and configurable store branding.

## Features
- **Nextgenware Admin Menu:** Configure ERP API URL, API Key, cache TTL, timeout, and store contact/branding under **Nextgenware → Repair Validator**.
- **Enhanced API Connection Tester:** Test base connectivity or look up a sample Job ID with response timing and JSON preview.
- **Page-Cache-Safe Lookup + Rate Limiting:** Uses a WordPress REST endpoint (`/wp-json/nexerp365/v1/repair-status`) with AJAX fallback, transient caching, and per-IP rate limiting. API Key stays on the server.
- **Rich Status UI:** Color-coded status badges, 4-step progress tracker, loading spinner, and automatic display of optional ERP fields (device, customer, notes, estimated cost, technician, last updated).
- **QR Code Auto-Fill, Auto-Submit & Camera Scanner:** Visiting `/repair-status/?job_id=R123456` automatically fills and submits the lookup, and supported browsers can scan receipt QR codes directly on the page.
- **Shortcode:** `[nexerp365_repair_validator]`

## Author
- **H.G Akila Madhushanka**
- Website: https://www.nextgenware.lk
- GitHub: https://github.com/akilama471
- Portfolio: https://akilama471.github.io
