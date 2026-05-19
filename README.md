# WP Smart Lead Form

WP Smart Lead Form is a lightweight WordPress plugin that provides a clean AJAX-powered lead capture form with server-side storage, spam protection, and a native admin interface for reviewing leads.

## Features

- Stores leads in a custom database table (`{prefix}smart_leads`).
- AJAX form submission using vanilla JavaScript (no jQuery dependency).
- Spam protection via a honeypot field and WordPress nonces.
- Optional webhook integration: forward lead data as JSON to a configured URL.
- Admin dashboard to view leads with pagination, mark-as-read, and delete actions.

## Requirements

- WordPress 5.8 or newer
- PHP 7.4 or newer

## Installation

1. Copy the plugin folder (`wp-smart-lead-form`) into your site's `wp-content/plugins/` directory.
2. Activate the plugin in the WordPress admin at **Plugins → Installed Plugins**.
3. On activation the plugin will create the required database table (`{prefix}smart_leads`).

## Usage

- Place the shortcode `[smart_lead_form]` anywhere on a page or post to display the lead capture form.
- Example: create a page titled "Contact" and add the shortcode to show the form to visitors.

### Shortcode options

The shortcode accepts optional attributes:

- `title` — Form heading (default: "Contact Us").
- `submit_text` — Submit button text (default: "Send").

Example:

```
[smart_lead_form title="Get a Quote" submit_text="Request"]
```

## Admin: Settings and Leads

After activation, an admin menu item **Lead Forms** is available under the main admin menu. The admin page provides:

- A small **Settings** section at the top to configure an optional **Webhook URL**. When set, each lead will be POSTed to that URL as JSON immediately after it's saved.
- A paginated table of leads (20 per page) with columns: Name, Email, Phone, Message, Source Page, Date, and Status.
- Per-row actions: **Mark as Read** and **Delete** (both protected by nonces). Deleting prompts for confirmation.

## Webhook configuration

1. Go to **Lead Forms** in the WordPress admin.
2. Enter the webhook endpoint URL in the **Webhook URL** field and click **Save Settings**.

The plugin will send a single `POST` request with a JSON body containing the lead fields (id, name, email, phone, message, source_page, submitted_at). No retries or queuing is performed by default — ensure your endpoint responds quickly (timeout is small).

## Security & Data

- Submissions are protected with a WordPress nonce and a honeypot field named `website` to deter simple bots.
- Server-side code sanitizes and validates input before insertion. Email addresses are validated using `is_email()`.
- The plugin stores lead data in the WordPress database. Ensure your site follows GDPR/data handling policies as appropriate.

## Screenshots

### 1. Admin leads list (placeholder)
![Admin leads list](./screenshots/admin_page.png)

### 2. Frontend form (placeholder)
![Frontend form](./screenshots/form_example.png)

## Development

- Main plugin file: `wp-smart-lead-form.php`
- Includes: `includes/class-db-manager.php`, `includes/class-form-handler.php`, `includes/class-admin-page.php`
- Assets: `assets/style.css`, `assets/script.js`

## License

This plugin is released under the GNU General Public License v2.0 (GPL-2.0).
