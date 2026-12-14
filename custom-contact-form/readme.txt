=== Custom Contact Form ===
Contributors: ashishya-barik
Tags: contact form, smtp, email, form builder, email templates
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build contact forms, design HTML emails and deliver every message through your own SMTP server. Submissions are stored in the plugin's own database tables.

== Description ==

Custom Contact Form is a Contact Form 7 style plugin with a modern admin interface and built-in SMTP.

Features:

* Form builder with 10 field types: text, email, phone, number, URL, date, textarea, dropdown, radio buttons, checkboxes and a consent checkbox.
* A shortcode is generated automatically for every form.
* SMTP settings page: host, port, encryption (None / SSL / TLS), authentication, username and password. The password is stored encrypted.
* One-click presets for Gmail, Outlook / Microsoft 365, Zoho, Brevo, SendGrid and Hostinger.
* HTML email template designer with live preview, ready-made presets and merge tags.
* Admin notification, CC, BCC and Reply-To (taken from the visitor's email field).
* Automatic reply to the visitor.
* Submissions inbox with filters, search, read/unread, bulk actions and CSV export, plus the email delivery status of every message (Sent / Failed / Pending).
* Built-in connection diagnostics and a test-email button.
* Spam protection: honeypot field, timing check, per-IP rate limit and WordPress nonce.
* Own database tables: nothing is mixed into wp_posts or wp_options.
* Optional auto-delete of old submissions.

== Installation ==

= Method 1: upload in WordPress =
1. Download the plugin as a .zip file. The zip must contain one folder named "custom-contact-form" with custom-contact-form.php inside it.
2. In WordPress go to Plugins > Add New > Upload Plugin.
3. Choose the zip, click Install Now, then Activate.

= Method 2: FTP / file manager =
1. Unzip the file.
2. Upload the "custom-contact-form" folder to /wp-content/plugins/.
3. Go to Plugins in WordPress and click Activate.

= What happens on activation =
* Four database tables are created: ccf_forms, ccf_templates, ccf_submissions and ccf_settings (prefixed with your WordPress table prefix).
* A sample "Contact Us" form and three starter email templates are added.
* A "Custom Contact Form" menu appears in the WordPress admin.

== Quick start (5 steps) ==

1. Open Custom Contact Form > SMTP Settings and enter your mail server details (see below).
2. Click Save SMTP settings, then Send test email.
3. Open Contact Forms, edit the sample form or add a new one, and set the recipient on the Email tab.
4. Copy the shortcode, e.g. [custom_contact_form id="1"], and paste it into any page, post or widget.
5. Visit the page, submit the form, and check the Submissions screen.

== 1. Dashboard ==

Screenshot 1. Shows forms, submissions, unread messages and emails sent / failed, the latest submissions, and the status of SMTP and the database.
The Plugin settings box lets you set:

* Spam protection: maximum submissions per IP in 10 minutes (default 5, set 0 to disable).
* Auto-delete submissions older than N days (0 keeps them forever). Runs daily.
* "Delete all plugin tables and data when the plugin is deleted". Leave unticked to keep your data if you ever remove the plugin.

== 2. SMTP Settings ==

Screenshot 2. Go to Custom Contact Form > SMTP Settings.

1. Turn on "Enable SMTP". When it is off, WordPress uses its normal mail function.
2. Optional: click a provider under Quick setup to fill in host, port and encryption.
3. SMTP Host: your mail server, for example smtp.example.com.
4. SMTP Port and Encryption: use TLS with port 587 (recommended), or SSL with port 465. Use None / 25 only if your provider requires it.
5. Authentication: keep it on for almost every provider. Enter the full SMTP username (usually the full email address) and the password. The password is encrypted before it is saved. When you come back later the field shows "saved"; leave it blank to keep the saved password.
6. From email and From name: the sender shown to your visitors. Use an address that belongs to your SMTP account. Keep "Force From address" on, because most providers reject other sender addresses.
7. Click Save SMTP settings.
8. In the Send a test email box enter your address and click Send test email.
9. If the test fails, click Run connection diagnostics (see Troubleshooting).

= Settings for common providers =
* Gmail: smtp.gmail.com, port 587, TLS. Username is your full Gmail address. The password must be an App Password (Google account > Security > 2-Step Verification > App passwords), not your normal password. Paste it without spaces.
* Outlook / Microsoft 365: smtp.office365.com, port 587, TLS. SMTP AUTH must be enabled for the mailbox; an app password may be needed.
* Zoho: smtp.zoho.com, port 587 TLS (or 465 SSL).
* Brevo: smtp-relay.brevo.com, port 587, TLS. Use your Brevo SMTP login and SMTP key.
* SendGrid: smtp.sendgrid.net, port 587, TLS. Username is "apikey", password is your API key.
* Your own hosting (cPanel): use the mail server name shown in cPanel > Email Accounts > Connect Devices, port 587 TLS, with the full mailbox address as username and as From email.

Always check the exact values in your provider's documentation.

== 3. Contact Form Builder ==

Screenshot 3. Go to Custom Contact Form > Contact Forms > Add new.

1. Form title: shown in the admin and available in emails as {form_title}.
2. Use the tabs: Fields (build the form), Email (recipients, CC, BCC, template, Reply-To), Auto-reply (confirmation to the visitor), Form settings (button text, success and error messages, redirect, save to database).
3. Add fields: click a field type to add it.
4. Edit fields: click a field to change its label, merge-tag name, placeholder, width, required flag and options. Use the arrows to reorder and the bin icon to remove it.
5. Set Status to Active and click Save form.
6. Copy the Shortcode and paste it into any page, post or widget. Both [custom_contact_form id="N"] and [ccf id="N"] work.
7. The Merge tags box lists every tag for this form. Click one to copy it.

== 4. Email Templates ==

Screenshots 4 and 5. Go to Custom Contact Form > Email Templates.

* Three starter templates are installed: admin notification, friendly auto-reply and minimal.
* Add new template, or use Duplicate to copy one. Delete removes a template; forms that used it fall back to a plain default.
* In the editor: set the template name and subject, optionally Load a preset, then write the email as HTML with inline CSS.
* Click a merge tag to insert it at the cursor. The Live preview updates as you type.
* Click Save template, then select it in a form's Email or Auto-reply tab.

= Merge tags =
* {all_fields} - every submitted field in a table
* {field_name} - any field of the form, e.g. {your_name}, {your_email}, {your_message}
* {form_title}, {site_name}, {site_url}
* {date}, {time}, {ip}, {page_url}, {user_agent}

Merge tags work in the subject as well as the body.

== 5. Submissions ==

Screenshot 6. Go to Custom Contact Form > Submissions.

1. Filter by form or status (unread, read, email failed) or search the text.
2. Export CSV downloads the submissions for the selected form.
3. Bulk actions: tick rows, then mark read, mark unread or delete.
4. Unread messages carry a "New" badge.
5. The Mail column shows Sent, Failed or Pending.
6. View opens the full message, date, page URL and any mail error.

== Troubleshooting ==

= The test email fails with "Could not connect to SMTP host" or "Connection refused" / "Network is unreachable" =
Many hosts block outgoing SMTP to other providers (Gmail, Titan, etc.). Click Run connection diagnostics. It tests ports 587, 465, 2525 and 25 and tells you which are blocked. If they are blocked, either ask your host to open them, or use the mail server provided by your host.

= "Peer certificate CN=... did not match expected CN=smtp.gmail.com" =
Your host is redirecting outgoing SMTP to its own mail server. Use that mail server instead (host name from cPanel, port 587, TLS, full mailbox address as username and as From email). Do not disable certificate checks.

= "Authentication failed" / 535 =
* Use the full email address as the username.
* Gmail and Microsoft need an App Password, not the account password.
* Retype the password. Browsers sometimes autofill the wrong one.
* Make sure the From email belongs to the SMTP account.

= Emails arrive in spam =
Use a From address on your own domain and set up SPF, DKIM and DMARC for that domain at your DNS provider.

= The form shows but nothing is saved =
Check that the form Status is Active and that "Save to database" is on in Form settings. If you use a page cache, exclude the form page or make sure the plugin script is not blocked.

= I get "Too many submissions" while testing =
Raise or disable the per-IP limit on the Dashboard (Plugin settings).

== Frequently Asked Questions ==

= Does it need an external service? =
No. It only needs an SMTP account (or your host's mail server).

= Where is the SMTP password stored? =
In the ccf_settings table, encrypted with AES-256-CBC using your WordPress salts. If you change the salts in wp-config.php you must re-enter the password.

= Does it use the default wp_mail()? =
Yes. When SMTP is enabled, the plugin configures PHPMailer for wp_mail(). When SMTP is disabled, WordPress sends mail as usual.

= Is it GDPR friendly? =
You control the data: use the consent checkbox, auto-delete old submissions, and delete messages from the Submissions screen. Add the legal text that applies to your site.

= What happens when I deactivate or delete the plugin? =
Deactivating keeps all data. Deleting the plugin removes its tables only if "Delete all plugin tables and data" was ticked on the Dashboard.

== For developers ==

Actions and filters:

* do_action( 'ccf_after_submission', $form, $entries, $result, $submission_id ); runs after a message is stored and mailed.
* apply_filters( 'ccf_client_ip', $ip ); change how the visitor IP is detected (useful behind proxies).

Shortcodes: [custom_contact_form id="1"] and [ccf id="1"].

== Screenshots ==

1. Dashboard: statistics, recent submissions, status and plugin settings.
2. SMTP Settings: server, encryption, authentication, sender, test email and diagnostics.
3. Contact Form Builder: fields, email tabs, publish box, shortcode and merge tags.
4. Email Templates: list of templates with edit, duplicate and delete.
5. Email Template Editor: HTML editor, merge tags and live preview.
6. Submissions: filters, bulk actions, delivery status and CSV export.

== Changelog ==

= 1.0.0 =
* First public release.

== Upgrade Notice ==

= 1.0.0 =
First release.
