# Custom Contact Form

A contact form plugin for WordPress with its own database tables, SMTP delivery, designable HTML email templates and auto-generated shortcodes.

- **Author:** Ashishya Barik — [Creosoft](https://creosoft.in/)
- **GitHub:** https://github.com/ashishya-barik
- **Email:** ashishyaabarik@gmail.com
- **Phone:** +91 7377266338
- **Requires:** WordPress 5.8+, PHP 7.4+

## Install

1. Upload the `custom-contact-form` folder to `wp-content/plugins/` (or upload the zip via **Plugins → Add New → Upload Plugin**).
2. Click **Activate**. Four tables are created automatically and a sample "Contact Us" form is added.
3. Open **Custom Contact Form → SMTP Settings**, enter your mail server details and send a test email.
4. Open **Contact Forms**, copy the shortcode, paste it into any page.

## Menu

| Page | Purpose |
|------|---------|
| Dashboard | Stats, recent submissions, spam / retention / uninstall settings |
| Contact Forms | Form builder. Each form gets `[custom_contact_form id="N"]` automatically |
| Email Templates | HTML email designer with live preview and presets |
| SMTP Settings | Host, port, encryption (None / SSL / TLS), authentication, username, password, test email |
| Submissions | Inbox with unread badge, search, bulk actions, CSV export |

## Database tables

| Table | Contents |
|-------|----------|
| `{prefix}ccf_forms` | Form definitions (fields and settings as JSON) |
| `{prefix}ccf_templates` | Email templates |
| `{prefix}ccf_submissions` | Stored messages + delivery status |
| `{prefix}ccf_settings` | SMTP and general settings (SMTP password is encrypted) |

Deactivating keeps all data. Deleting the plugin removes the tables only if **"Delete all plugin tables and data when the plugin is deleted"** is ticked on the Dashboard.

## Merge tags (email templates)

`{all_fields}` `{form_title}` `{site_name}` `{site_url}` `{date}` `{time}` `{ip}` `{page_url}` `{user_agent}` and `{field_name}` for every field in the form (for example `{your_name}`).

## Spam protection

Honeypot field, minimum-fill-time check, WordPress nonce and a per-IP rate limit (configurable on the Dashboard).

## Hooks

- `do_action( 'ccf_after_submission', $form, $entries, $result, $submission_id )` — runs after every accepted submission.
- `apply_filters( 'ccf_client_ip', $ip )` — change how the visitor IP is detected (for example behind Cloudflare).

## Front-end styling

Override the CSS variables on `.ccf-wrapper` (`--ccf-accent`, `--ccf-radius`, ...) or add a custom CSS class in the form's settings.
