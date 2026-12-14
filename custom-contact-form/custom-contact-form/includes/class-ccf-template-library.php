<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ready-made email template designs. Used to seed the database on activation
 * and as "presets" inside the template designer.
 *
 * Available merge tags: {all_fields} {form_title} {site_name} {site_url}
 * {date} {time} {ip} {page_url} {user_agent} and {field_name} for every field.
 */
class CCF_Template_Library {

	public static function all() {
		return array(
			'modern_admin' => array(
				'name'    => 'Modern - Admin notification',
				'subject' => '[{site_name}] New message from {your_name}',
				'body'    => self::modern_admin(),
			),
			'autoreply'    => array(
				'name'    => 'Friendly - Auto reply',
				'subject' => 'Thanks for contacting {site_name}',
				'body'    => self::autoreply(),
			),
			'minimal'      => array(
				'name'    => 'Minimal - Clean & simple',
				'subject' => 'New enquiry: {form_title}',
				'body'    => self::minimal(),
			),
		);
	}

	private static function modern_admin() {
		return <<<'HTML'
<div style="background:#f3f4f6;padding:32px 16px;font-family:'Segoe UI',Arial,sans-serif;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;">
    <tr>
      <td style="background-color:#4f46e5;padding:28px 32px;color:#ffffff;">
        <div style="font-size:12px;letter-spacing:1px;text-transform:uppercase;opacity:.85;">New message received</div>
        <div style="font-size:22px;font-weight:700;margin-top:6px;">{form_title}</div>
      </td>
    </tr>
    <tr>
      <td style="padding:28px 32px;color:#111827;font-size:15px;line-height:1.6;">
        <p style="margin:0 0 18px;">You have received a new submission from <strong>{site_name}</strong>.</p>
        {all_fields}
      </td>
    </tr>
    <tr>
      <td style="padding:16px 32px;background-color:#f9fafb;color:#6b7280;font-size:12px;line-height:1.6;">
        Sent on {date} at {time} &middot; IP {ip}<br>
        Page: {page_url}
      </td>
    </tr>
  </table>
</div>
HTML;
	}

	private static function autoreply() {
		return <<<'HTML'
<div style="background:#eef2ff;padding:32px 16px;font-family:'Segoe UI',Arial,sans-serif;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;">
    <tr>
      <td style="padding:36px 36px 8px;text-align:center;">
        <div style="width:56px;height:56px;line-height:56px;margin:0 auto 14px;border-radius:50%;background-color:#4f46e5;color:#ffffff;font-size:26px;">&#10003;</div>
        <div style="font-size:22px;font-weight:700;color:#111827;">Thank you, {your_name}!</div>
      </td>
    </tr>
    <tr>
      <td style="padding:12px 36px 32px;color:#374151;font-size:15px;line-height:1.7;text-align:center;">
        We have received your message and a member of our team will get back to you shortly.
        <br><br>
        <span style="color:#6b7280;font-size:13px;">Your message</span><br>
        <em style="color:#111827;">{your_message}</em>
      </td>
    </tr>
    <tr>
      <td style="padding:18px 36px;background-color:#f9fafb;color:#6b7280;font-size:12px;text-align:center;">
        &copy; {site_name} &middot; {site_url}
      </td>
    </tr>
  </table>
</div>
HTML;
	}

	private static function minimal() {
		return <<<'HTML'
<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;color:#111827;line-height:1.6;max-width:620px;">
  <h2 style="margin:0 0 12px;font-size:20px;">{form_title}</h2>
  <p style="margin:0 0 16px;color:#6b7280;">Submitted on {date} at {time}</p>
  {all_fields}
  <p style="margin:20px 0 0;color:#9ca3af;font-size:12px;">{site_name} &middot; {site_url}</p>
</div>
HTML;
	}
}
