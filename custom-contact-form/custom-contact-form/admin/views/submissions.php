<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$view_id = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : 0; // phpcs:ignore

/* ----------------------------------------------------------------------
 * Single submission
 * -------------------------------------------------------------------- */
if ( $view_id ) {
	$sub = CCF_DB::get_submission( $view_id );
	if ( ! $sub ) {
		wp_safe_redirect( CCF_Admin::url( 'ccf-submissions', array( 'ccf_msg' => 'notfound' ) ) );
		exit;
	}
	if ( ! $sub['is_read'] ) {
		CCF_DB::set_read( array( $view_id ), true );
	}
	$entries = json_decode( (string) $sub['data'], true );
	$entries = is_array( $entries ) ? $entries : array();

	CCF_Admin::header(
		'Submission #' . (int) $sub['id'],
		$sub['form_title'],
		'<a class="ccf-btn ccf-btn-light" href="' . esc_url( CCF_Admin::url( 'ccf-submissions' ) ) . '">&larr; All submissions</a>'
	);
	?>
	<div class="ccf-layout">
		<div class="ccf-main">
			<div class="ccf-card">
				<div class="ccf-card-h"><h2>Message</h2></div>
				<table class="ccf-table ccf-kv">
					<?php foreach ( $entries as $e ) : ?>
						<tr><th><?php echo esc_html( $e['label'] ); ?></th><td><?php echo nl2br( esc_html( $e['value'] ) ); ?></td></tr>
					<?php endforeach; ?>
				</table>
			</div>
		</div>
		<aside class="ccf-side">
			<div class="ccf-card">
				<div class="ccf-card-h"><h2>Details</h2></div>
				<div class="ccf-card-b ccf-details">
					<div><span>Received</span><strong><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $sub['created_at'] ) ); ?></strong></div>
					<div><span>IP address</span><strong><?php echo esc_html( $sub['ip'] ); ?></strong></div>
					<div><span>Page</span><strong><?php echo esc_html( $sub['page_url'] ); ?></strong></div>
					<div><span>Browser</span><strong><?php echo esc_html( $sub['user_agent'] ); ?></strong></div>
					<div><span>Email delivery</span>
						<span class="ccf-badge <?php echo 'sent' === $sub['mail_status'] ? 'ccf-badge-green' : ( 'failed' === $sub['mail_status'] ? 'ccf-badge-red' : 'ccf-badge-gray' ); ?>"><?php echo esc_html( ucfirst( $sub['mail_status'] ) ); ?></span>
						<?php if ( $sub['mail_error'] ) : ?><small class="ccf-err-text"><?php echo esc_html( $sub['mail_error'] ); ?></small><?php endif; ?>
					</div>
					<div class="ccf-form-actions">
						<a class="ccf-btn ccf-btn-danger" data-confirm="Delete this submission permanently?" href="<?php echo esc_url( CCF_Admin::action_url( 'delete_submission', $sub['id'] ) ); ?>">Delete</a>
					</div>
				</div>
			</div>
		</aside>
	</div>
	<?php
	CCF_Admin::footer();
	return;
}

/* ----------------------------------------------------------------------
 * List
 * -------------------------------------------------------------------- */
$form_id  = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0; // phpcs:ignore
$status   = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore
$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore
$paged    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore
$per_page = 20;

$args  = array(
	'form_id' => $form_id,
	'status'  => $status,
	'search'  => $search,
);
$total = CCF_DB::count_submissions( $args );
$rows  = CCF_DB::get_submissions( array_merge( $args, array( 'per_page' => $per_page, 'paged' => $paged ) ) );
$pages = max( 1, (int) ceil( $total / $per_page ) );
$forms = CCF_DB::get_forms();

$export_url = CCF_Admin::action_url( 'export_csv', 0, array( 'form_id' => $form_id ) );

CCF_Admin::header(
	'Submissions',
	$total . ' message' . ( 1 === $total ? '' : 's' ) . ' found',
	'<a class="ccf-btn ccf-btn-light" href="' . esc_url( $export_url ) . '"><span class="dashicons dashicons-download"></span> Export CSV</a>'
);
?>

<div class="ccf-card">
	<form method="get" class="ccf-filters">
		<input type="hidden" name="page" value="ccf-submissions">
		<select name="form_id" class="ccf-input ccf-input-sm">
			<option value="0">All forms</option>
			<?php foreach ( $forms as $f ) : ?>
				<option value="<?php echo (int) $f['id']; ?>" <?php selected( $form_id, $f['id'] ); ?>><?php echo esc_html( $f['title'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="status" class="ccf-input ccf-input-sm">
			<option value="">Any status</option>
			<option value="unread" <?php selected( $status, 'unread' ); ?>>Unread</option>
			<option value="read" <?php selected( $status, 'read' ); ?>>Read</option>
			<option value="failed" <?php selected( $status, 'failed' ); ?>>Email failed</option>
		</select>
		<input type="search" name="s" class="ccf-input ccf-input-sm" placeholder="Search messages..." value="<?php echo esc_attr( $search ); ?>">
		<button type="submit" class="ccf-btn ccf-btn-secondary ccf-btn-sm">Filter</button>
	</form>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="ccf_submissions_bulk">
		<?php wp_nonce_field( 'ccf_bulk' ); ?>

		<?php if ( ! $rows ) : ?>
			<div class="ccf-empty"><span class="dashicons dashicons-database"></span><p>No submissions found.</p></div>
		<?php else : ?>
			<div class="ccf-bulkbar">
				<select name="bulk_action" class="ccf-input ccf-input-sm">
					<option value="">Bulk actions</option>
					<option value="read">Mark as read</option>
					<option value="unread">Mark as unread</option>
					<option value="delete">Delete</option>
				</select>
				<button type="submit" class="ccf-btn ccf-btn-secondary ccf-btn-sm" data-confirm-select="delete" data-confirm="Delete the selected submissions permanently?">Apply</button>
			</div>
			<table class="ccf-table">
				<thead><tr><th class="ccf-check-col"><input type="checkbox" id="ccf-check-all"></th><th>Form</th><th>Message</th><th>IP</th><th>Mail</th><th>Date</th><th></th></tr></thead>
				<tbody>
				<?php
				foreach ( $rows as $r ) :
					$entries = json_decode( (string) $r['data'], true );
					$entries = is_array( $entries ) ? $entries : array();
					$bits    = array();
					foreach ( array_slice( $entries, 0, 3 ) as $e ) {
						if ( '' !== $e['value'] ) {
							$bits[] = $e['value'];
						}
					}
					$view = CCF_Admin::url( 'ccf-submissions', array( 'view' => $r['id'] ) );
					?>
					<tr class="<?php echo $r['is_read'] ? '' : 'is-unread'; ?>">
						<td class="ccf-check-col"><input type="checkbox" name="ids[]" value="<?php echo (int) $r['id']; ?>"></td>
						<td><a href="<?php echo esc_url( $view ); ?>"><strong><?php echo esc_html( $r['form_title'] ); ?></strong></a> <?php echo $r['is_read'] ? '' : '<span class="ccf-badge ccf-badge-blue">New</span>'; ?></td>
						<td><?php echo esc_html( wp_trim_words( implode( ' · ', $bits ), 14 ) ); ?></td>
						<td class="ccf-muted"><?php echo esc_html( $r['ip'] ); ?></td>
						<td><span class="ccf-badge <?php echo 'sent' === $r['mail_status'] ? 'ccf-badge-green' : ( 'failed' === $r['mail_status'] ? 'ccf-badge-red' : 'ccf-badge-gray' ); ?>"><?php echo esc_html( ucfirst( $r['mail_status'] ) ); ?></span></td>
						<td class="ccf-muted"><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $r['created_at'] ) ); ?></td>
						<td class="ccf-right"><a class="ccf-btn ccf-btn-secondary ccf-btn-sm" href="<?php echo esc_url( $view ); ?>">View</a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</form>

	<?php if ( $pages > 1 ) : ?>
		<div class="ccf-pagination">
			<?php
			echo wp_kses_post(
				paginate_links(
					array(
						'base'      => add_query_arg( 'paged', '%#%' ),
						'format'    => '',
						'current'   => $paged,
						'total'     => $pages,
						'prev_text' => '&laquo;',
						'next_text' => '&raquo;',
					)
				)
			);
			?>
		</div>
	<?php endif; ?>
</div>

<?php CCF_Admin::footer(); ?>
