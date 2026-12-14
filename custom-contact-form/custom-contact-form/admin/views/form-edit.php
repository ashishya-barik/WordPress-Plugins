<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$id   = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore
$form = $id ? CCF_DB::get_form( $id ) : null;

if ( $id && ! $form ) {
	wp_safe_redirect( CCF_Admin::url( 'ccf-forms', array( 'ccf_msg' => 'notfound' ) ) );
	exit;
}

if ( ! $form ) {
	$form = array(
		'id'       => 0,
		'title'    => '',
		'status'   => 'active',
		'fields'   => array(
			array( 'type' => 'text',  'name' => 'your_name',  'label' => 'Your Name',  'placeholder' => '', 'required' => 1, 'options' => '', 'width' => 'half' ),
			array( 'type' => 'email', 'name' => 'your_email', 'label' => 'Your Email', 'placeholder' => '', 'required' => 1, 'options' => '', 'width' => 'half' ),
			array( 'type' => 'textarea', 'name' => 'your_message', 'label' => 'Your Message', 'placeholder' => '', 'required' => 1, 'options' => '', 'width' => 'full' ),
		),
		'settings' => CCF_DB::default_form_settings(),
	);
	$templates = CCF_DB::get_templates();
	if ( $templates ) {
		$form['settings']['template_id'] = (int) $templates[0]['id'];
	}
}

$s         = $form['settings'];
$templates = CCF_DB::get_templates();
$shortcode = $form['id'] ? '[custom_contact_form id="' . $form['id'] . '"]' : '';

CCF_Admin::header(
	$form['id'] ? 'Edit form' : 'New form',
	$form['id'] ? 'Shortcode: ' . $shortcode : 'The shortcode is generated automatically when you save.',
	'<a class="ccf-btn ccf-btn-light" href="' . esc_url( CCF_Admin::url( 'ccf-forms' ) ) . '">&larr; All forms</a>'
);

if ( ! function_exists( 'ccf_tpl_options' ) ) {
	function ccf_tpl_options( $templates, $selected, $empty_label ) {
		echo '<option value="0">' . esc_html( $empty_label ) . '</option>';
		foreach ( $templates as $t ) {
			printf( '<option value="%d"%s>%s</option>', (int) $t['id'], selected( (int) $selected, (int) $t['id'], false ), esc_html( $t['name'] ) );
		}
	}
}
?>

<form id="ccf-form-editor" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="ccf_save_form">
	<input type="hidden" name="form_id" value="<?php echo (int) $form['id']; ?>">
	<input type="hidden" name="fields_json" id="ccf-fields-json" value="">
	<?php wp_nonce_field( 'ccf_save_form' ); ?>

	<div class="ccf-layout">
		<div class="ccf-main">
			<div class="ccf-card">
				<div class="ccf-card-b">
					<label class="ccf-label" for="ccf-title">Form title</label>
					<input type="text" class="ccf-input ccf-input-lg" id="ccf-title" name="title" value="<?php echo esc_attr( $form['title'] ); ?>" placeholder="e.g. Contact Us" required>
				</div>
			</div>

			<div class="ccf-tabs" role="tablist">
				<button type="button" class="is-active" data-ccf-tab="fields"><span class="dashicons dashicons-editor-table"></span> Fields</button>
				<button type="button" data-ccf-tab="mail"><span class="dashicons dashicons-email"></span> Email</button>
				<button type="button" data-ccf-tab="autoreply"><span class="dashicons dashicons-undo"></span> Auto-reply</button>
				<button type="button" data-ccf-tab="settings"><span class="dashicons dashicons-admin-settings"></span> Form settings</button>
			</div>

			<!-- FIELDS -->
			<div class="ccf-card" data-ccf-panel="fields">
				<div class="ccf-card-h"><h2>Form fields</h2></div>
				<div class="ccf-card-b">
					<p class="ccf-help" style="margin-top:0">Click a field type to add it. Expand a field to edit its label, merge-tag name, width and options.</p>
					<div class="ccf-addbar" id="ccf-addbar"></div>
					<div id="ccf-builder" data-fields="<?php echo esc_attr( wp_json_encode( $form['fields'] ) ); ?>">
						<div id="ccf-field-list" class="ccf-field-list"></div>
					</div>
				</div>
			</div>

			<!-- MAIL -->
			<div class="ccf-card" data-ccf-panel="mail" hidden>
				<div class="ccf-card-h"><h2>Admin notification email</h2></div>
				<div class="ccf-card-b">
					<div class="ccf-row">
						<div class="ccf-col">
							<label class="ccf-label" for="s_to">Send to</label>
							<input type="text" class="ccf-input" id="s_to" name="settings[to]" value="<?php echo esc_attr( $s['to'] ); ?>" placeholder="admin@example.com, sales@example.com">
							<p class="ccf-help">Separate multiple addresses with commas.</p>
						</div>
						<div class="ccf-col">
							<label class="ccf-label" for="s_template">Email template</label>
							<select class="ccf-input" id="s_template" name="settings[template_id]"><?php ccf_tpl_options( $templates, $s['template_id'], '- Plain default -' ); ?></select>
							<p class="ccf-help"><a href="<?php echo esc_url( CCF_Admin::url( 'ccf-templates' ) ); ?>">Manage templates</a></p>
						</div>
					</div>
					<div class="ccf-row">
						<div class="ccf-col">
							<label class="ccf-label" for="s_cc">CC</label>
							<input type="text" class="ccf-input" id="s_cc" name="settings[cc]" value="<?php echo esc_attr( $s['cc'] ); ?>">
						</div>
						<div class="ccf-col">
							<label class="ccf-label" for="s_bcc">BCC</label>
							<input type="text" class="ccf-input" id="s_bcc" name="settings[bcc]" value="<?php echo esc_attr( $s['bcc'] ); ?>">
						</div>
					</div>
					<div class="ccf-row">
						<div class="ccf-col">
							<label class="ccf-label" for="s_from_name">From name</label>
							<input type="text" class="ccf-input" id="s_from_name" name="settings[from_name]" value="<?php echo esc_attr( $s['from_name'] ); ?>">
						</div>
						<div class="ccf-col">
							<label class="ccf-label" for="s_from_email">From email</label>
							<input type="email" class="ccf-input" id="s_from_email" name="settings[from_email]" value="<?php echo esc_attr( $s['from_email'] ); ?>">
						</div>
					</div>
					<p class="ccf-help">If "Force From address" is on in <a href="<?php echo esc_url( CCF_Admin::url( 'ccf-smtp' ) ); ?>">SMTP Settings</a>, the SMTP From address overrides these two values (recommended for deliverability).</p>
					<div class="ccf-row">
						<div class="ccf-col">
							<label class="ccf-label" for="s_reply">Reply-To (visitor's email field)</label>
							<select class="ccf-input" id="s_reply" name="settings[reply_to_field]" data-field-select="email" data-selected="<?php echo esc_attr( $s['reply_to_field'] ); ?>"></select>
						</div>
						<div class="ccf-col">
							<label class="ccf-label" for="s_subject">Subject (optional override)</label>
							<input type="text" class="ccf-input" id="s_subject" name="settings[subject]" value="<?php echo esc_attr( $s['subject'] ); ?>" placeholder="Leave empty to use the template subject">
						</div>
					</div>
				</div>
			</div>

			<!-- AUTO REPLY -->
			<div class="ccf-card" data-ccf-panel="autoreply" hidden>
				<div class="ccf-card-h"><h2>Auto-reply to the visitor</h2></div>
				<div class="ccf-card-b">
					<label class="ccf-switch-row">
						<span class="ccf-switch"><input type="checkbox" name="settings[autoreply_enabled]" value="1" <?php checked( $s['autoreply_enabled'], 1 ); ?>><span class="ccf-slider"></span></span>
						<span>Send a confirmation email to the person who submitted the form</span>
					</label>
					<div class="ccf-row">
						<div class="ccf-col">
							<label class="ccf-label" for="s_ar_field">Visitor's email field</label>
							<select class="ccf-input" id="s_ar_field" name="settings[autoreply_email_field]" data-field-select="email" data-selected="<?php echo esc_attr( $s['autoreply_email_field'] ); ?>"></select>
						</div>
						<div class="ccf-col">
							<label class="ccf-label" for="s_ar_tpl">Auto-reply template</label>
							<select class="ccf-input" id="s_ar_tpl" name="settings[autoreply_template_id]"><?php ccf_tpl_options( $templates, $s['autoreply_template_id'], '- Select a template -' ); ?></select>
						</div>
					</div>
				</div>
			</div>

			<!-- SETTINGS -->
			<div class="ccf-card" data-ccf-panel="settings" hidden>
				<div class="ccf-card-h"><h2>Form settings</h2></div>
				<div class="ccf-card-b">
					<div class="ccf-row">
						<div class="ccf-col">
							<label class="ccf-label" for="s_btn">Submit button text</label>
							<input type="text" class="ccf-input" id="s_btn" name="settings[button_text]" value="<?php echo esc_attr( $s['button_text'] ); ?>">
						</div>
						<div class="ccf-col">
							<label class="ccf-label" for="s_class">Extra CSS class</label>
							<input type="text" class="ccf-input" id="s_class" name="settings[css_class]" value="<?php echo esc_attr( $s['css_class'] ); ?>">
						</div>
					</div>
					<label class="ccf-label" for="s_ok">Success message</label>
					<input type="text" class="ccf-input" id="s_ok" name="settings[success_message]" value="<?php echo esc_attr( $s['success_message'] ); ?>">
					<label class="ccf-label" for="s_err">Error message</label>
					<input type="text" class="ccf-input" id="s_err" name="settings[error_message]" value="<?php echo esc_attr( $s['error_message'] ); ?>">
					<label class="ccf-label" for="s_redirect">Redirect after success (optional)</label>
					<input type="url" class="ccf-input" id="s_redirect" name="settings[redirect_url]" value="<?php echo esc_attr( $s['redirect_url'] ); ?>" placeholder="https://example.com/thank-you">
					<label class="ccf-switch-row" style="margin-top:16px">
						<span class="ccf-switch"><input type="checkbox" name="settings[save_submissions]" value="1" <?php checked( $s['save_submissions'], 1 ); ?>><span class="ccf-slider"></span></span>
						<span>Save submissions in the database (Submissions page)</span>
					</label>
				</div>
			</div>
		</div>

		<aside class="ccf-side">
			<div class="ccf-card">
				<div class="ccf-card-h"><h2>Publish</h2></div>
				<div class="ccf-card-b">
					<label class="ccf-label" for="ccf-status">Status</label>
					<select class="ccf-input" id="ccf-status" name="status">
						<option value="active" <?php selected( $form['status'], 'active' ); ?>>Active</option>
						<option value="inactive" <?php selected( $form['status'], 'inactive' ); ?>>Inactive (hidden)</option>
					</select>
					<div class="ccf-form-actions"><button type="submit" class="ccf-btn ccf-btn-primary ccf-btn-block">Save form</button></div>
				</div>
			</div>

			<div class="ccf-card">
				<div class="ccf-card-h"><h2>Shortcode</h2></div>
				<div class="ccf-card-b">
					<?php if ( $shortcode ) : ?>
						<div class="ccf-shortcode-box">
							<span class="ccf-code"><?php echo esc_html( $shortcode ); ?></span>
							<button type="button" class="ccf-btn ccf-btn-secondary ccf-btn-sm" data-copy="<?php echo esc_attr( $shortcode ); ?>">Copy</button>
						</div>
						<p class="ccf-help">Paste it into any page, post or widget.</p>
					<?php else : ?>
						<p class="ccf-help" style="margin:0">Save the form to generate its shortcode.</p>
					<?php endif; ?>
				</div>
			</div>

			<div class="ccf-card">
				<div class="ccf-card-h"><h2>Merge tags</h2></div>
				<div class="ccf-card-b">
					<p class="ccf-help" style="margin-top:0">Click a tag to copy it, then paste it into an email template.</p>
					<div id="ccf-tags" class="ccf-chips"></div>
				</div>
			</div>
		</aside>
	</div>
</form>

<?php CCF_Admin::footer(); ?>
