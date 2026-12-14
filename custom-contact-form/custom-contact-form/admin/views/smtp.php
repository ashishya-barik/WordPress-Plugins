<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$s            = CCF_DB::smtp_settings();
$has_password = '' !== $s['password'];
$pass_len     = $has_password ? strlen( CCF_Crypto::decrypt( $s['password'] ) ) : 0;

CCF_Admin::header( 'SMTP Settings', 'Send every email through your own mail server for reliable delivery.' );
?>

<div class="ccf-layout">
	<div class="ccf-main">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ccf-card" id="ccf-smtp-form" autocomplete="off">
			<input type="hidden" name="action" value="ccf_save_smtp">
			<?php wp_nonce_field( 'ccf_save_smtp' ); ?>

			<div class="ccf-card-h"><h2>Server configuration</h2></div>
			<div class="ccf-card-b">

				<label class="ccf-switch-row">
					<span class="ccf-switch"><input type="checkbox" name="enabled" value="1" <?php checked( $s['enabled'], 1 ); ?>><span class="ccf-slider"></span></span>
					<span><strong>Enable SMTP</strong> &mdash; when off, WordPress uses its default mail function.</span>
				</label>

				<div class="ccf-label">Quick setup</div>
				<div class="ccf-chips" id="ccf-providers">
					<button type="button" class="ccf-chip" data-host="smtp.gmail.com" data-port="587" data-enc="tls">Gmail</button>
					<button type="button" class="ccf-chip" data-host="smtp.office365.com" data-port="587" data-enc="tls">Outlook / Microsoft 365</button>
					<button type="button" class="ccf-chip" data-host="smtp.zoho.com" data-port="465" data-enc="ssl">Zoho</button>
					<button type="button" class="ccf-chip" data-host="smtp-relay.brevo.com" data-port="587" data-enc="tls">Brevo</button>
					<button type="button" class="ccf-chip" data-host="smtp.sendgrid.net" data-port="587" data-enc="tls" data-user="apikey">SendGrid</button>
					<button type="button" class="ccf-chip" data-host="smtp.hostinger.com" data-port="465" data-enc="ssl">Hostinger</button>
				</div>
				<p class="ccf-help">Gmail and Microsoft accounts with 2-step verification need an <em>app password</em>, not your normal password.</p>

				<div class="ccf-row">
					<div class="ccf-col">
						<label class="ccf-label" for="smtp_host">SMTP Host</label>
						<input type="text" class="ccf-input" id="smtp_host" name="host" value="<?php echo esc_attr( $s['host'] ); ?>" placeholder="smtp.example.com">
					</div>
					<div class="ccf-col ccf-col-sm">
						<label class="ccf-label" for="smtp_port">SMTP Port</label>
						<input type="number" class="ccf-input" id="smtp_port" name="port" min="1" max="65535" value="<?php echo esc_attr( $s['port'] ); ?>">
					</div>
				</div>

				<div class="ccf-label">Encryption</div>
				<div class="ccf-radio-cards">
					<?php
					$encs = array(
						'none' => array( 'None', 'No encryption (port 25)' ),
						'ssl'  => array( 'SSL', 'Implicit SSL (port 465)' ),
						'tls'  => array( 'TLS', 'STARTTLS (port 587) - Recommended' ),
					);
					foreach ( $encs as $val => $e ) :
						?>
						<label class="ccf-radio-card">
							<input type="radio" name="encryption" value="<?php echo esc_attr( $val ); ?>" <?php checked( $s['encryption'], $val ); ?>>
							<span><strong><?php echo esc_html( $e[0] ); ?></strong><small><?php echo esc_html( $e[1] ); ?></small></span>
						</label>
					<?php endforeach; ?>
				</div>
				<p class="ccf-help">For most servers TLS is the recommended option. If your SMTP provider offers both SSL and TLS options, we recommend using TLS.</p>

				<label class="ccf-switch-row">
					<span class="ccf-switch"><input type="checkbox" name="auth" id="smtp_auth" value="1" <?php checked( $s['auth'], 1 ); ?>><span class="ccf-slider"></span></span>
					<span><strong>Authentication</strong> &mdash; my server requires a username and password.</span>
				</label>

				<div id="ccf-auth-fields" class="ccf-row">
					<div class="ccf-col">
						<label class="ccf-label" for="smtp_user">SMTP Username</label>
						<input type="text" class="ccf-input" id="smtp_user" name="username" value="<?php echo esc_attr( $s['username'] ); ?>" autocomplete="off">
					</div>
					<div class="ccf-col">
						<label class="ccf-label" for="smtp_pass">SMTP Password</label>
						<div class="ccf-input-group">
							<input type="password" class="ccf-input" id="smtp_pass" name="password" value="" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="<?php echo $has_password ? esc_attr( '•••••••• (' . $pass_len . ' characters saved - leave blank to keep)' ) : ''; ?>">
							<button type="button" class="ccf-btn ccf-btn-secondary" id="ccf-toggle-pass">Show</button>
						</div>
						<p class="ccf-help">Stored encrypted in the database.</p>
					</div>
				</div>

				

				<div class="ccf-divider"></div>

				<div class="ccf-row">
					<div class="ccf-col">
						<label class="ccf-label" for="smtp_from">From email</label>
						<input type="email" class="ccf-input" id="smtp_from" name="from_email" value="<?php echo esc_attr( $s['from_email'] ); ?>" placeholder="no-reply@yourdomain.com">
					</div>
					<div class="ccf-col">
						<label class="ccf-label" for="smtp_from_name">From name</label>
						<input type="text" class="ccf-input" id="smtp_from_name" name="from_name" value="<?php echo esc_attr( $s['from_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					</div>
				</div>
				<label class="ccf-switch-row">
					<span class="ccf-switch"><input type="checkbox" name="force_from" value="1" <?php checked( $s['force_from'], 1 ); ?>><span class="ccf-slider"></span></span>
					<span>Force From address on all emails (recommended - most providers reject other sender addresses)</span>
				</label>

				<div class="ccf-form-actions"><button type="submit" class="ccf-btn ccf-btn-primary">Save SMTP settings</button></div>
			</div>
		</form>
	</div>

	<aside class="ccf-side">
		<div class="ccf-card">
			<div class="ccf-card-h"><h2>Send a test email</h2></div>
			<div class="ccf-card-b">
				<p class="ccf-help" style="margin-top:0">Save your settings first, then send a test to confirm everything works.</p>
				<label class="ccf-label" for="ccf-test-to">Send to</label>
				<input type="email" class="ccf-input" id="ccf-test-to" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>">
				<div class="ccf-form-actions"><button type="button" class="ccf-btn ccf-btn-primary ccf-btn-block" id="ccf-test-btn">Send test email</button></div>
				<button type="button" class="ccf-btn ccf-btn-ghost ccf-btn-block" id="ccf-diag-btn" style="margin-top:10px">Run connection diagnostics</button>
				<pre id="ccf-diag-out" hidden style="margin-top:12px;max-height:340px;overflow:auto;background:#111827;color:#d1fae5;padding:12px;border-radius:8px;font-size:11.5px;white-space:pre-wrap"></pre>
				<div id="ccf-test-result" class="ccf-test-result" hidden></div>
				<details id="ccf-test-log-wrap" hidden>
					<summary>Connection log</summary>
					<pre id="ccf-test-log"></pre>
				</details>
			</div>
		</div>

		<div class="ccf-card">
			<div class="ccf-card-h"><h2>Troubleshooting</h2></div>
			<div class="ccf-card-b ccf-tips">
				<ul>
					<li>Use TLS with port <strong>587</strong>, or SSL with port <strong>465</strong>.</li>
					<li>Make the From email the same as (or an alias of) your SMTP account.</li>
					<li>Some hosts block outgoing SMTP ports - ask your host if the test times out.</li>
					<li>Check the spam folder for the first test.</li>
				</ul>
			</div>
		</div>
	</aside>
</div>

<?php CCF_Admin::footer(); ?>