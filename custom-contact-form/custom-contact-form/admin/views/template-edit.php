<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$id  = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore
$tpl = $id ? CCF_DB::get_template( $id ) : null;

if ( $id && ! $tpl ) {
	wp_safe_redirect( CCF_Admin::url( 'ccf-templates', array( 'ccf_msg' => 'notfound' ) ) );
	exit;
}
if ( ! $tpl ) {
	$lib = CCF_Template_Library::all();
	$tpl = array(
		'id'      => 0,
		'name'    => '',
		'subject' => $lib['modern_admin']['subject'],
		'body'    => $lib['modern_admin']['body'],
	);
}

CCF_Admin::header(
	$tpl['id'] ? 'Edit template' : 'New template',
	'Write HTML with inline CSS. Use merge tags such as {your_name} or {all_fields}.',
	'<a class="ccf-btn ccf-btn-light" href="' . esc_url( CCF_Admin::url( 'ccf-templates' ) ) . '">&larr; All templates</a>'
);
?>

<form id="ccf-template-editor" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="ccf_save_template">
	<input type="hidden" name="template_id" value="<?php echo (int) $tpl['id']; ?>">
	<?php wp_nonce_field( 'ccf_save_template' ); ?>

	<div class="ccf-split">
		<div class="ccf-card">
			<div class="ccf-card-h"><h2>Design</h2>
				<div class="ccf-inline">
					<select id="ccf-preset" class="ccf-input ccf-input-sm"><option value="">Load a preset...</option></select>
					<button type="button" id="ccf-preset-btn" class="ccf-btn ccf-btn-secondary ccf-btn-sm">Load</button>
				</div>
			</div>
			<div class="ccf-card-b">
				<label class="ccf-label" for="ccf-tpl-name">Template name</label>
				<input type="text" class="ccf-input" id="ccf-tpl-name" name="name" value="<?php echo esc_attr( $tpl['name'] ); ?>" placeholder="e.g. Admin notification" required>

				<label class="ccf-label" for="ccf-tpl-subject">Email subject</label>
				<input type="text" class="ccf-input" id="ccf-tpl-subject" name="subject" value="<?php echo esc_attr( $tpl['subject'] ); ?>">

				<label class="ccf-label" for="ccf-tpl-body">HTML body</label>
				<textarea class="ccf-input ccf-code-area" id="ccf-tpl-body" name="body" rows="18" spellcheck="false"><?php echo esc_textarea( $tpl['body'] ); ?></textarea>

				<div class="ccf-label" style="margin-top:14px">Insert merge tag</div>
				<div class="ccf-chips" id="ccf-tpl-tags"></div>

				<div class="ccf-form-actions"><button type="submit" class="ccf-btn ccf-btn-primary">Save template</button></div>
			</div>
		</div>

		<div class="ccf-card">
			<div class="ccf-card-h"><h2>Live preview</h2><span class="ccf-muted">Sample data</span></div>
			<div class="ccf-card-b ccf-preview-wrap">
				<div class="ccf-preview-subject"><span>Subject</span> <strong id="ccf-preview-subject"></strong></div>
				<iframe id="ccf-preview" title="Email preview" sandbox=""></iframe>
			</div>
		</div>
	</div>
</form>

<?php CCF_Admin::footer(); ?>
