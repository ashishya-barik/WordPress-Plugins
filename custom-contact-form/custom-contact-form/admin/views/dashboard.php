<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$forms_total = CCF_DB::count_forms();
$subs_total  = CCF_DB::count_submissions();
$subs_unread = CCF_DB::count_submissions( array( 'status' => 'unread' ) );
$mail_sent   = CCF_DB::count_by_mail_status( 'sent' );
$mail_failed = CCF_DB::count_by_mail_status( 'failed' );
$smtp        = CCF_DB::smtp_settings();
$general     = CCF_DB::general_settings();
$recent      = CCF_DB::get_submissions( array( 'limit' => 6 ) );

CCF_Admin::header( 'Custom Contact Form', 'Build forms, design emails and deliver them through your own SMTP server.' );
?>

<div class="ccf-stats">
	<div class="ccf-stat"><span class="ccf-stat-ico dashicons dashicons-forms"></span><div><div class="ccf-stat-num"><?php echo (int) $forms_total; ?></div><div class="ccf-stat-lbl">Forms</div></div></div>
	<div class="ccf-stat"><span class="ccf-stat-ico dashicons dashicons-database"></span><div><div class="ccf-stat-num"><?php echo (int) $subs_total; ?></div><div class="ccf-stat-lbl">Submissions</div></div></div>
	<div class="ccf-stat"><span class="ccf-stat-ico dashicons dashicons-bell"></span><div><div class="ccf-stat-num"><?php echo (int) $subs_unread; ?></div><div class="ccf-stat-lbl">Unread</div></div></div>
	<div class="ccf-stat"><span class="ccf-stat-ico ccf-ok dashicons dashicons-yes-alt"></span><div><div class="ccf-stat-num"><?php echo (int) $mail_sent; ?></div><div class="ccf-stat-lbl">Emails sent</div></div></div>
	<div class="ccf-stat"><span class="ccf-stat-ico ccf-bad dashicons dashicons-warning"></span><div><div class="ccf-stat-num"><?php echo (int) $mail_failed; ?></div><div class="ccf-stat-lbl">Emails failed</div></div></div>
</div>

<div class="ccf-layout">
	<div class="ccf-main">
		<div class="ccf-card">
			<div class="ccf-card-h"><h2>Recent submissions</h2><a class="ccf-btn ccf-btn-ghost ccf-btn-sm" href="<?php echo esc_url( CCF_Admin::url( 'ccf-submissions' ) ); ?>">View all</a></div>
			<?php if ( ! $recent ) : ?>
				<div class="ccf-empty"><span class="dashicons dashicons-email-alt"></span><p>No submissions yet. Place a form shortcode on any page and the messages will show up here.</p></div>
			<?php else : ?>
				<table class="ccf-table">
					<thead><tr><th>Form</th><th>Preview</th><th>Mail</th><th>Date</th></tr></thead>
					<tbody>
					<?php
					foreach ( $recent as $r ) :
						$entries = json_decode( (string) $r['data'], true );
						$first   = is_array( $entries ) && $entries ? $entries[0]['value'] : '';
						?>
						<tr>
							<td><a href="<?php echo esc_url( CCF_Admin::url( 'ccf-submissions', array( 'view' => $r['id'] ) ) ); ?>"><strong><?php echo esc_html( $r['form_title'] ); ?></strong></a> <?php echo $r['is_read'] ? '' : '<span class="ccf-badge ccf-badge-blue">New</span>'; ?></td>
							<td><?php echo esc_html( wp_trim_words( $first, 8 ) ); ?></td>
							<td><span class="ccf-badge <?php echo 'sent' === $r['mail_status'] ? 'ccf-badge-green' : ( 'failed' === $r['mail_status'] ? 'ccf-badge-red' : 'ccf-badge-gray' ); ?>"><?php echo esc_html( ucfirst( $r['mail_status'] ) ); ?></span></td>
							<td class="ccf-muted"><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $r['created_at'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>

		<div class="ccf-card">
			<div class="ccf-card-h"><h2>Plugin settings</h2></div>
			<form class="ccf-card-b" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ccf_save_general">
				<?php wp_nonce_field( 'ccf_save_general' ); ?>
				<div class="ccf-row">
					<div class="ccf-col">
						<label class="ccf-label" for="rate_limit">Spam protection: max submissions per IP / 10 min</label>
						<input type="number" min="0" max="100" class="ccf-input" id="rate_limit" name="rate_limit" value="<?php echo esc_attr( $general['rate_limit'] ); ?>">
						<p class="ccf-help">Set 0 to disable. A honeypot field and timing check are always active.</p>
					</div>
					<div class="ccf-col">
						<label class="ccf-label" for="retention_days">Auto-delete submissions older than (days)</label>
						<input type="number" min="0" max="3650" class="ccf-input" id="retention_days" name="retention_days" value="<?php echo esc_attr( $general['retention_days'] ); ?>">
						<p class="ccf-help">Set 0 to keep submissions forever. Runs daily.</p>
					</div>
				</div>
				<label class="ccf-check"><input type="checkbox" name="remove_data_on_uninstall" value="1" <?php checked( $general['remove_data_on_uninstall'], 1 ); ?>> <span>Delete all plugin tables and data when the plugin is deleted</span></label>
				<div class="ccf-form-actions"><button class="ccf-btn ccf-btn-primary" type="submit">Save settings</button></div>
			</form>
		</div>
	</div>

	<aside class="ccf-side">
		<div class="ccf-card">
			<div class="ccf-card-h"><h2>Status</h2></div>
			<div class="ccf-card-b">
				<div class="ccf-status-row"><span>SMTP</span>
					<?php if ( ! empty( $smtp['enabled'] ) && $smtp['host'] ) : ?>
						<span class="ccf-badge ccf-badge-green">Enabled &middot; <?php echo esc_html( $smtp['host'] ); ?></span>
					<?php else : ?>
						<span class="ccf-badge ccf-badge-amber">Not configured</span>
					<?php endif; ?>
				</div>
				<div class="ccf-status-row"><span>Database</span><span class="ccf-badge ccf-badge-green">4 tables ready</span></div>
				<div class="ccf-status-row"><span>Version</span><span class="ccf-badge ccf-badge-gray"><?php echo esc_html( CCF_VERSION ); ?></span></div>
				<div class="ccf-form-actions">
					<a class="ccf-btn ccf-btn-primary" href="<?php echo esc_url( CCF_Admin::url( 'ccf-forms', array( 'action' => 'new' ) ) ); ?>">+ New form</a>
					<a class="ccf-btn ccf-btn-secondary" href="<?php echo esc_url( CCF_Admin::url( 'ccf-smtp' ) ); ?>">SMTP setup</a>
				</div>
			</div>
		</div>

		<div class="ccf-card">
			<div class="ccf-card-h"><h2>About the developer</h2></div>
			<div class="ccf-card-b ccf-about">
				<div class="ccf-avatar">AB</div>
				<div>
					<strong><?php echo esc_html( CCF_AUTHOR_NAME ); ?></strong>
					<div class="ccf-muted">Creosoft</div>
				</div>
				<ul>
					<li><span class="dashicons dashicons-admin-site-alt3"></span> <a href="<?php echo esc_url( CCF_AUTHOR_COMPANY_URL ); ?>" target="_blank" rel="noopener">creosoft.in</a></li>
					<li><span class="dashicons dashicons-editor-code"></span> <a href="<?php echo esc_url( CCF_AUTHOR_GITHUB ); ?>" target="_blank" rel="noopener">github.com/ashishya-barik</a></li>
					<li><span class="dashicons dashicons-email"></span> <a href="mailto:<?php echo esc_attr( CCF_AUTHOR_EMAIL ); ?>"><?php echo esc_html( CCF_AUTHOR_EMAIL ); ?></a></li>
					<li><span class="dashicons dashicons-phone"></span> <a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', CCF_AUTHOR_PHONE ) ); ?>"><?php echo esc_html( CCF_AUTHOR_PHONE ); ?></a></li>
				</ul>
			</div>
		</div>
	</aside>
</div>

<?php CCF_Admin::footer(); ?>
