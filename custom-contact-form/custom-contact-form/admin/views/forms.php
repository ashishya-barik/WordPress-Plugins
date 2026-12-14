<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$forms  = CCF_DB::get_forms();
$counts = CCF_DB::submission_counts_by_form();

CCF_Admin::header(
	'Contact Forms',
	'Every form gets its own shortcode automatically.',
	'<a class="ccf-btn ccf-btn-light" href="' . esc_url( CCF_Admin::url( 'ccf-forms', array( 'action' => 'new' ) ) ) . '">+ Add new form</a>'
);
?>

<div class="ccf-card">
	<?php if ( ! $forms ) : ?>
		<div class="ccf-empty">
			<span class="dashicons dashicons-forms"></span>
			<p>You have not created any form yet.</p>
			<a class="ccf-btn ccf-btn-primary" href="<?php echo esc_url( CCF_Admin::url( 'ccf-forms', array( 'action' => 'new' ) ) ); ?>">Create your first form</a>
		</div>
	<?php else : ?>
		<table class="ccf-table">
			<thead>
				<tr><th>Title</th><th>Shortcode</th><th>Fields</th><th>Submissions</th><th>Status</th><th>Updated</th><th class="ccf-right">Actions</th></tr>
			</thead>
			<tbody>
			<?php
			foreach ( $forms as $f ) :
				$shortcode = '[custom_contact_form id="' . $f['id'] . '"]';
				$edit      = CCF_Admin::url( 'ccf-forms', array( 'action' => 'edit', 'id' => $f['id'] ) );
				?>
				<tr>
					<td><a href="<?php echo esc_url( $edit ); ?>"><strong><?php echo esc_html( $f['title'] ); ?></strong></a><div class="ccf-muted">ID #<?php echo (int) $f['id']; ?></div></td>
					<td>
						<span class="ccf-code"><?php echo esc_html( $shortcode ); ?></span>
						<button type="button" class="ccf-icon-btn" data-copy="<?php echo esc_attr( $shortcode ); ?>" title="Copy shortcode"><span class="dashicons dashicons-admin-page"></span></button>
					</td>
					<td><?php echo (int) count( $f['fields'] ); ?></td>
					<td><a href="<?php echo esc_url( CCF_Admin::url( 'ccf-submissions', array( 'form_id' => $f['id'] ) ) ); ?>"><?php echo (int) ( isset( $counts[ $f['id'] ] ) ? $counts[ $f['id'] ] : 0 ); ?></a></td>
					<td><span class="ccf-badge <?php echo 'active' === $f['status'] ? 'ccf-badge-green' : 'ccf-badge-gray'; ?>"><?php echo esc_html( ucfirst( $f['status'] ) ); ?></span></td>
					<td class="ccf-muted"><?php echo esc_html( mysql2date( get_option( 'date_format' ), $f['updated_at'] ) ); ?></td>
					<td class="ccf-right ccf-actions-cell">
						<a class="ccf-btn ccf-btn-secondary ccf-btn-sm" href="<?php echo esc_url( $edit ); ?>">Edit</a>
						<a class="ccf-btn ccf-btn-ghost ccf-btn-sm" href="<?php echo esc_url( CCF_Admin::action_url( 'duplicate_form', $f['id'] ) ); ?>">Duplicate</a>
						<a class="ccf-btn ccf-btn-danger ccf-btn-sm" data-confirm="Delete this form? Stored submissions are kept." href="<?php echo esc_url( CCF_Admin::action_url( 'delete_form', $f['id'] ) ); ?>">Delete</a>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>

<?php CCF_Admin::footer(); ?>
