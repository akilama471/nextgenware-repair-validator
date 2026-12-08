# NexErp365 Reapir Validator

Lightweight WordPress plugin for tracking repair job statuses via the NexErp365 ERP API, with QR code auto-fill and auto-submit support.

## Features
- **Nextgenware Admin Menu:** Configure ERP API URL and API Key under **Nextgenware → Repair Validator**.
- **API Connection Tester:** Built-in **Test Connection** button in the admin dashboard.
- **Secure Backend Proxy:** API Key is never exposed to the browser; lookups are proxied through WordPress AJAX.
- **QR Code Auto-Fill & Auto-Submit:** Visiting `/repair-status/?job_id=R123456` automatically fills and submits the repair job lookup.
- **Shortcode:** `[nexerp365_repair_validator]`

## Author
- **H.G Akila Madhushanka**
- Website: https://www.nextgenware.lk
- GitHub: https://github.com/akilama471
- Portfolio: https://akilama471.github.io
