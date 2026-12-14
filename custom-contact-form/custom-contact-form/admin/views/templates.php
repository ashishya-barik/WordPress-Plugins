<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$templates = CCF_DB::get_templates();

CCF_Admin::header(
	'Email Templates',
	'Design the HTML emails sent to you and to your visitors.',
	'<a class="ccf-btn ccf-btn-light" href="' . esc_url( CCF_Admin::url( 'ccf-templates', array( 'action' => 'new' ) ) ) . '">+ Add new template</a>'
);
?>

<div class="ccf-card">
	<?php if ( ! $templates ) : ?>
		<div class="ccf-empty">
			<span class="dashicons dashicons-email"></span>
			<p>No templates yet.</p>
			<a class="ccf-btn ccf-btn-primary" href="<?php echo esc_url( CCF_Admin::url( 'ccf-templates', array( 'action' => 'new' ) ) ); ?>">Create a template</a>
		</div>
	<?php else : ?>
		<table class="ccf-table">
			<thead><tr><th>Name</th><th>Subject</th><th>Updated</th><th class="ccf-right">Actions</th></tr></thead>
			<tbody>
			<?php
			foreach ( $templates as $t ) :
				$edit = CCF_Admin::url( 'ccf-templates', array( 'action' => 'edit', 'id' => $t['id'] ) );
				?>
				<tr>
					<td><a href="<?php echo esc_url( $edit ); ?>"><strong><?php echo esc_html( $t['name'] ); ?></strong></a><div class="ccf-muted">ID #<?php echo (int) $t['id']; ?></div></td>
					<td><?php echo esc_html( $t['subject'] ); ?></td>
					<td class="ccf-muted"><?php echo esc_html( mysql2date( get_option( 'date_format' ), $t['updated_at'] ) ); ?></td>
					<td class="ccf-right ccf-actions-cell">
						<a class="ccf-btn ccf-btn-secondary ccf-btn-sm" href="<?php echo esc_url( $edit ); ?>">Edit &amp; preview</a>
						<a class="ccf-btn ccf-btn-ghost ccf-btn-sm" href="<?php echo esc_url( CCF_Admin::action_url( 'duplicate_template', $t['id'] ) ); ?>">Duplicate</a>
						<a class="ccf-btn ccf-btn-danger ccf-btn-sm" data-confirm="Delete this template? Forms using it will fall back to the plain default." href="<?php echo esc_url( CCF_Admin::action_url( 'delete_template', $t['id'] ) ); ?>">Delete</a>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>

<?php CCF_Admin::footer(); ?>
