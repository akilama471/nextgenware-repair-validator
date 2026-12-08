=== NexErp365 Reapir Validator ===
Contributors: akilama471
Tags: repair tracker, erp, qr code, status checker
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Lightweight ERP Repair Status Tracker with QR code auto-fill/auto-submit and Nextgenware Admin API settings.

== Description ==
NexErp365 Reapir Validator connects your WordPress `/repair-status/` page to your NexErp365 ERP API.
Customers can scan a QR code on their printed receipt (`?job_id=R123456`) to auto-fill and auto-submit their repair job status lookup.

== Installation ==
1. Upload the `nexerp365-repair-validator` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **Nextgenware → Repair Validator** to set your ERP API URL and API Key, then click **Test Connection**.
4. Add `[nexerp365_repair_validator]` to your `/repair-status/` page.
