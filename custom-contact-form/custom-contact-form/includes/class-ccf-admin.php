<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin side: menus, page routing, form/template/SMTP/submission handlers.
 */
class CCF_Admin {

	const CAP = 'manage_options';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );

		$actions = array(
			'save_form',
			'delete_form',
			'duplicate_form',
			'save_template',
			'delete_template',
			'duplicate_template',
			'save_smtp',
			'save_general',
			'submissions_bulk',
			'delete_submission',
			'export_csv',
		);
		foreach ( $actions as $a ) {
			add_action( 'admin_post_ccf_' . $a, array( __CLASS__, $a ) );
		}
		add_action( 'wp_ajax_ccf_test_email', array( __CLASS__, 'ajax_test_email' ) );
		add_action( 'wp_ajax_ccf_diagnose', array( __CLASS__, 'ajax_diagnose' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CCF_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/* ------------------------------------------------------------------
	 * Menu + assets
	 * ---------------------------------------------------------------- */

	public static function menu() {
		$unread = CCF_DB::count_submissions( array( 'status' => 'unread' ) );
		$badge  = $unread ? ' <span class="awaiting-mod">' . (int) $unread . '</span>' : '';

		add_menu_page( 'Custom Contact Form', 'Custom Contact Form', self::CAP, 'ccf', array( __CLASS__, 'page_dashboard' ), 'dashicons-email-alt', 26 );
		add_submenu_page( 'ccf', 'Dashboard', 'Dashboard', self::CAP, 'ccf', array( __CLASS__, 'page_dashboard' ) );
		add_submenu_page( 'ccf', 'Contact Forms', 'Contact Forms', self::CAP, 'ccf-forms', array( __CLASS__, 'page_forms' ) );
		add_submenu_page( 'ccf', 'Email Templates', 'Email Templates', self::CAP, 'ccf-templates', array( __CLASS__, 'page_templates' ) );
		add_submenu_page( 'ccf', 'SMTP Settings', 'SMTP Settings', self::CAP, 'ccf-smtp', array( __CLASS__, 'page_smtp' ) );
		add_submenu_page( 'ccf', 'Submissions', 'Submissions' . $badge, self::CAP, 'ccf-submissions', array( __CLASS__, 'page_submissions' ) );
	}

	public static function is_plugin_screen() {
		return isset( $_GET['page'] ) && 0 === strpos( sanitize_key( wp_unslash( $_GET['page'] ) ), 'ccf' ); // phpcs:ignore
	}

	public static function assets() {
		if ( ! self::is_plugin_screen() ) {
			return;
		}
		wp_enqueue_style( 'ccf-admin', CCF_URL . 'assets/css/admin.css', array(), CCF_VERSION );
		wp_enqueue_script( 'ccf-admin', CCF_URL . 'assets/js/admin.js', array(), CCF_VERSION, true );

		$presets = array();
		foreach ( CCF_Template_Library::all() as $key => $p ) {
			$presets[] = array(
				'key'     => $key,
				'name'    => $p['name'],
				'subject' => $p['subject'],
				'body'    => $p['body'],
			);
		}

		wp_localize_script(
			'ccf-admin',
			'CCF',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'ccf_admin' ),
				'fieldTypes' => self::field_types(),
				'presets'    => $presets,
				'siteName'   => get_bloginfo( 'name' ),
				'siteUrl'    => home_url(),
			)
		);
	}

	public static function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=ccf-forms' ) ) . '">' . esc_html__( 'Forms', 'custom-contact-form' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=ccf-smtp' ) ) . '">' . esc_html__( 'SMTP', 'custom-contact-form' ) . '</a>'
		);
		return $links;
	}

	public static function field_types() {
		return array(
			'text'       => 'Text',
			'email'      => 'Email',
			'tel'        => 'Phone',
			'number'     => 'Number',
			'url'        => 'URL',
			'date'       => 'Date',
			'textarea'   => 'Textarea',
			'select'     => 'Dropdown',
			'radio'      => 'Radio buttons',
			'checkbox'   => 'Checkboxes',
			'acceptance' => 'Consent checkbox',
		);
	}

	/* ------------------------------------------------------------------
	 * Page callbacks (views)
	 * ---------------------------------------------------------------- */

	private static function view( $file ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'custom-contact-form' ), 403 );
		}
		include CCF_PATH . 'admin/views/' . $file . '.php';
	}

	public static function page_dashboard() {
		self::view( 'dashboard' );
	}

	public static function page_forms() {
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore
		self::view( in_array( $action, array( 'new', 'edit' ), true ) ? 'form-edit' : 'forms' );
	}

	public static function page_templates() {
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore
		self::view( in_array( $action, array( 'new', 'edit' ), true ) ? 'template-edit' : 'templates' );
	}

	public static function page_smtp() {
		self::view( 'smtp' );
	}

	public static function page_submissions() {
		self::view( 'submissions' );
	}

	/* ------------------------------------------------------------------
	 * Layout helpers (used by views)
	 * ---------------------------------------------------------------- */

	public static function url( $page, $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . $page ) );
	}

	/** Nonce-protected admin-post.php link. */
	public static function action_url( $action, $id = 0, $extra = array() ) {
		$args = array_merge(
			array(
				'action' => 'ccf_' . $action,
				'id'     => $id,
			),
			$extra
		);
		return wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), 'ccf_' . $action . '_' . $id );
	}

	public static function header( $title, $subtitle = '', $actions = '' ) {
		$current = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'ccf'; // phpcs:ignore
		$tabs    = array(
			'ccf'             => array( 'Dashboard', 'dashicons-dashboard' ),
			'ccf-forms'       => array( 'Contact Forms', 'dashicons-forms' ),
			'ccf-templates'   => array( 'Email Templates', 'dashicons-email' ),
			'ccf-smtp'        => array( 'SMTP Settings', 'dashicons-admin-generic' ),
			'ccf-submissions' => array( 'Submissions', 'dashicons-database' ),
		);
		?>
		<div class="wrap ccf-wrap">
			<h1 class="screen-reader-text"><?php echo esc_html( $title ); ?></h1>
			<div class="ccf-hero">
				<div class="ccf-hero-text">
					<span class="ccf-hero-icon dashicons dashicons-email-alt"></span>
					<div>
						<div class="ccf-hero-title"><?php echo esc_html( $title ); ?></div>
						<?php if ( $subtitle ) : ?>
							<div class="ccf-hero-sub"><?php echo esc_html( $subtitle ); ?></div>
						<?php endif; ?>
					</div>
				</div>
				<div class="ccf-hero-actions"><?php echo $actions; // phpcs:ignore ?></div>
			</div>
			<nav class="ccf-nav">
				<?php foreach ( $tabs as $slug => $t ) : ?>
					<a href="<?php echo esc_url( self::url( $slug ) ); ?>" class="<?php echo $slug === $current ? 'is-active' : ''; ?>">
						<span class="dashicons <?php echo esc_attr( $t[1] ); ?>"></span> <?php echo esc_html( $t[0] ); ?>
					</a>
				<?php endforeach; ?>
			</nav>
		<?php
		self::notices();
	}

	public static function footer() {
		?>
			<div class="ccf-footer">
				Custom Contact Form v<?php echo esc_html( CCF_VERSION ); ?> &middot; Developed by
				<a href="<?php echo esc_url( CCF_AUTHOR_COMPANY_URL ); ?>" target="_blank" rel="noopener"><?php echo esc_html( CCF_AUTHOR_NAME ); ?> (Creosoft)</a>
			</div>
		</div>
		<?php
	}

	private static function notices() {
		$code = isset( $_GET['ccf_msg'] ) ? sanitize_key( wp_unslash( $_GET['ccf_msg'] ) ) : ''; // phpcs:ignore
		if ( ! $code ) {
			return;
		}
		$map = array(
			'saved'     => array( 'success', 'Saved successfully.' ),
			'deleted'   => array( 'success', 'Deleted successfully.' ),
			'duplicated' => array( 'success', 'Duplicated successfully.' ),
			'updated'   => array( 'success', 'Updated successfully.' ),
			'notfound'  => array( 'error', 'The requested item could not be found.' ),
			'noitems'   => array( 'error', 'Please select at least one item.' ),
		);
		if ( ! isset( $map[ $code ] ) ) {
			return;
		}
		printf( '<div class="ccf-alert ccf-alert-%s">%s</div>', esc_attr( $map[ $code ][0] ), esc_html( $map[ $code ][1] ) );
	}

	/* ------------------------------------------------------------------
	 * Handler helpers
	 * ---------------------------------------------------------------- */

	private static function guard( $nonce_action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'custom-contact-form' ), 403 );
		}
		check_admin_referer( $nonce_action );
	}

	private static function go( $page, $args = array() ) {
		wp_safe_redirect( self::url( $page, $args ) );
		exit;
	}

	private static function sanitize_emails( $text ) {
		return implode( ', ', CCF_Mailer::split_emails( $text ) );
	}

	/* ------------------------------------------------------------------
	 * Forms
	 * ---------------------------------------------------------------- */

	private static function sanitize_fields( $raw ) {
		$allowed = array_keys( self::field_types() );
		$out     = array();
		$used    = array();
		if ( ! is_array( $raw ) ) {
			return $out;
		}
		foreach ( $raw as $i => $f ) {
			if ( ! is_array( $f ) || empty( $f['type'] ) || ! in_array( $f['type'], $allowed, true ) ) {
				continue;
			}
			$label = isset( $f['label'] ) ? sanitize_text_field( $f['label'] ) : '';
			$name  = isset( $f['name'] ) ? str_replace( '-', '_', sanitize_key( $f['name'] ) ) : '';
			if ( '' === $name ) {
				$name = 'field_' . ( $i + 1 );
			}
			$base = $name;
			$n    = 2;
			while ( in_array( $name, $used, true ) ) {
				$name = $base . '_' . $n++;
			}
			$used[] = $name;

			$out[] = array(
				'type'        => $f['type'],
				'name'        => $name,
				'label'       => '' !== $label ? $label : ucfirst( str_replace( '_', ' ', $name ) ),
				'placeholder' => isset( $f['placeholder'] ) ? sanitize_text_field( $f['placeholder'] ) : '',
				'required'    => empty( $f['required'] ) ? 0 : 1,
				'options'     => isset( $f['options'] ) ? sanitize_textarea_field( $f['options'] ) : '',
				'width'       => ( isset( $f['width'] ) && 'half' === $f['width'] ) ? 'half' : 'full',
			);
		}
		return $out;
	}

	private static function sanitize_form_settings( $in ) {
		$d = CCF_DB::default_form_settings();
		$g = function ( $k ) use ( $in ) {
			return isset( $in[ $k ] ) && ! is_array( $in[ $k ] ) ? $in[ $k ] : '';
		};
		return array(
			'to'                    => self::sanitize_emails( $g( 'to' ) ),
			'cc'                    => self::sanitize_emails( $g( 'cc' ) ),
			'bcc'                   => self::sanitize_emails( $g( 'bcc' ) ),
			'from_name'             => sanitize_text_field( $g( 'from_name' ) ),
			'from_email'            => sanitize_email( $g( 'from_email' ) ),
			'reply_to_field'        => sanitize_key( $g( 'reply_to_field' ) ),
			'subject'               => sanitize_text_field( $g( 'subject' ) ),
			'template_id'           => absint( $g( 'template_id' ) ),
			'autoreply_enabled'     => empty( $in['autoreply_enabled'] ) ? 0 : 1,
			'autoreply_template_id' => absint( $g( 'autoreply_template_id' ) ),
			'autoreply_email_field' => sanitize_key( $g( 'autoreply_email_field' ) ),
			'success_message'       => '' !== trim( $g( 'success_message' ) ) ? sanitize_text_field( $g( 'success_message' ) ) : $d['success_message'],
			'error_message'         => '' !== trim( $g( 'error_message' ) ) ? sanitize_text_field( $g( 'error_message' ) ) : $d['error_message'],
			'redirect_url'          => esc_url_raw( $g( 'redirect_url' ) ),
			'button_text'           => '' !== trim( $g( 'button_text' ) ) ? sanitize_text_field( $g( 'button_text' ) ) : $d['button_text'],
			'save_submissions'      => empty( $in['save_submissions'] ) ? 0 : 1,
			'css_class'             => sanitize_text_field( $g( 'css_class' ) ),
		);
	}

	public static function save_form() {
		self::guard( 'ccf_save_form' );

		$id       = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0; // phpcs:ignore
		$title    = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : ''; // phpcs:ignore
		$title    = '' !== $title ? $title : 'Untitled form';
		$fields   = self::sanitize_fields( json_decode( isset( $_POST['fields_json'] ) ? wp_unslash( $_POST['fields_json'] ) : '[]', true ) ); // phpcs:ignore
		$settings = self::sanitize_form_settings( isset( $_POST['settings'] ) ? (array) wp_unslash( $_POST['settings'] ) : array() ); // phpcs:ignore
		$status   = ( isset( $_POST['status'] ) && 'inactive' === $_POST['status'] ) ? 'inactive' : 'active'; // phpcs:ignore

		$id = CCF_DB::save_form( $id, $title, $fields, $settings, $status );
		self::go(
			'ccf-forms',
			array(
				'action'  => 'edit',
				'id'      => $id,
				'ccf_msg' => 'saved',
			)
		);
	}

	public static function delete_form() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore
		self::guard( 'ccf_delete_form_' . $id );
		CCF_DB::delete_form( $id );
		self::go( 'ccf-forms', array( 'ccf_msg' => 'deleted' ) );
	}

	public static function duplicate_form() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore
		self::guard( 'ccf_duplicate_form_' . $id );
		$form = CCF_DB::get_form( $id );
		if ( ! $form ) {
			self::go( 'ccf-forms', array( 'ccf_msg' => 'notfound' ) );
		}
		CCF_DB::save_form( 0, $form['title'] . ' (Copy)', $form['fields'], $form['settings'], 'inactive' );
		self::go( 'ccf-forms', array( 'ccf_msg' => 'duplicated' ) );
	}

	/* ------------------------------------------------------------------
	 * Templates
	 * ---------------------------------------------------------------- */

	public static function save_template() {
		self::guard( 'ccf_save_template' );

		$id      = isset( $_POST['template_id'] ) ? absint( $_POST['template_id'] ) : 0; // phpcs:ignore
		$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : ''; // phpcs:ignore
		$subject = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : ''; // phpcs:ignore
		$body    = isset( $_POST['body'] ) ? wp_unslash( $_POST['body'] ) : ''; // phpcs:ignore
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			$body = wp_kses_post( $body );
		}
		$name = '' !== $name ? $name : 'Untitled template';

		$id = CCF_DB::save_template( $id, $name, $subject, $body );
		self::go(
			'ccf-templates',
			array(
				'action'  => 'edit',
				'id'      => $id,
				'ccf_msg' => 'saved',
			)
		);
	}

	public static function delete_template() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore
		self::guard( 'ccf_delete_template_' . $id );
		CCF_DB::delete_template( $id );
		self::go( 'ccf-templates', array( 'ccf_msg' => 'deleted' ) );
	}

	public static function duplicate_template() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore
		self::guard( 'ccf_duplicate_template_' . $id );
		$t = CCF_DB::get_template( $id );
		if ( ! $t ) {
			self::go( 'ccf-templates', array( 'ccf_msg' => 'notfound' ) );
		}
		CCF_DB::save_template( 0, $t['name'] . ' (Copy)', $t['subject'], $t['body'] );
		self::go( 'ccf-templates', array( 'ccf_msg' => 'duplicated' ) );
	}

	/* ------------------------------------------------------------------
	 * SMTP + general settings
	 * ---------------------------------------------------------------- */

	public static function save_smtp() {
		self::guard( 'ccf_save_smtp' );

		$old = CCF_DB::smtp_settings();
		$p   = wp_unslash( $_POST ); // phpcs:ignore

		$enc = isset( $p['encryption'] ) && in_array( $p['encryption'], array( 'none', 'ssl', 'tls' ), true ) ? $p['encryption'] : 'tls';
		$port = isset( $p['port'] ) ? absint( $p['port'] ) : 587;
		if ( $port < 1 || $port > 65535 ) {
			$port = 587;
		}

		// Blank password field = keep the stored one.
		$password = $old['password'];
		if ( isset( $p['password'] ) && '' !== $p['password'] ) {
			$password = CCF_Crypto::encrypt( trim( (string) $p['password'] ) );
		}

		CCF_DB::set_setting(
			'smtp',
			array(
				'enabled'    => empty( $p['enabled'] ) ? 0 : 1,
				'mailer'     => ( isset( $p['mailer'] ) && 'phpmailer' === $p['mailer'] ) ? 'phpmailer' : 'smtp',
				'host'       => isset( $p['host'] ) ? sanitize_text_field( $p['host'] ) : '',
				'port'       => $port,
				'encryption' => $enc,
				'auth'       => empty( $p['auth'] ) ? 0 : 1,
				'username'   => isset( $p['username'] ) ? sanitize_text_field( $p['username'] ) : '',
				'password'   => $password,
				'from_email' => isset( $p['from_email'] ) ? sanitize_email( $p['from_email'] ) : '',
				'from_name'  => isset( $p['from_name'] ) ? sanitize_text_field( $p['from_name'] ) : '',
				'force_from' => empty( $p['force_from'] ) ? 0 : 1,
			)
		);
		self::go( 'ccf-smtp', array( 'ccf_msg' => 'saved' ) );
	}

	public static function save_general() {
		self::guard( 'ccf_save_general' );
		$p = wp_unslash( $_POST ); // phpcs:ignore
		CCF_DB::set_setting(
			'general',
			array(
				'remove_data_on_uninstall' => empty( $p['remove_data_on_uninstall'] ) ? 0 : 1,
				'rate_limit'               => isset( $p['rate_limit'] ) ? min( 100, absint( $p['rate_limit'] ) ) : 5,
				'retention_days'           => isset( $p['retention_days'] ) ? min( 3650, absint( $p['retention_days'] ) ) : 0,
			)
		);
		self::go( 'ccf', array( 'ccf_msg' => 'saved' ) );
	}

	/** Tries to open a TCP connection; returns a one-line result. */
	private static function probe( $ip, $port ) {
		$target = false !== strpos( $ip, ':' ) ? '[' . $ip . ']' : $ip;
		$errno  = 0;
		$errstr = '';
		$start  = microtime( true );
		$fp     = @stream_socket_client( 'tcp://' . $target . ':' . $port, $errno, $errstr, 3 ); // phpcs:ignore
		$ms     = (int) round( ( microtime( true ) - $start ) * 1000 );
		if ( ! $fp ) {
			$why = $errno ? $errstr . ' (' . $errno . ')' : 'timed out (firewall is silently dropping the connection)';
			return array( false, 'FAILED  ' . $why . ' [' . $ms . ' ms]' );
		}
		$banner = '';
		if ( 465 !== (int) $port ) { // 465 speaks TLS immediately, so there is no plain-text greeting.
			stream_set_timeout( $fp, 2 );
			$banner = trim( (string) @fgets( $fp, 200 ) ); // phpcs:ignore
		}
		fclose( $fp );
		return array( true, 'OPEN    [' . $ms . ' ms]' . ( $banner ? '  ' . $banner : '' ) );
	}

	public static function ajax_diagnose() {
		check_ajax_referer( 'ccf_admin', 'nonce' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
		}
		$host = isset( $_POST['host'] ) ? strtolower( trim( sanitize_text_field( wp_unslash( $_POST['host'] ) ) ) ) : ''; // phpcs:ignore
		if ( ! preg_match( '/^(?=.{1,253}$)([a-z0-9]([a-z0-9\-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $host ) ) {
			wp_send_json_error( array( 'message' => 'Enter a valid SMTP host name first.' ) );
		}
		if ( ! function_exists( 'stream_socket_client' ) ) {
			wp_send_json_error( array( 'message' => 'stream_socket_client() is disabled on this server, so SMTP cannot work at all. Ask your host to enable it.' ) );
		}
		@set_time_limit( 90 ); // phpcs:ignore

		$v4 = array();
		$v6 = array();
		if ( function_exists( 'dns_get_record' ) ) {
			foreach ( (array) @dns_get_record( $host, DNS_A ) as $r ) { // phpcs:ignore
				if ( ! empty( $r['ip'] ) ) {
					$v4[] = $r['ip'];
				}
			}
			foreach ( (array) @dns_get_record( $host, DNS_AAAA ) as $r ) { // phpcs:ignore
				if ( ! empty( $r['ipv6'] ) ) {
					$v6[] = $r['ipv6'];
				}
			}
		}
		if ( ! $v4 ) {
			$v4 = (array) @gethostbynamel( $host ); // phpcs:ignore
		}
		// Only probe public addresses (this tool must never be usable to scan an internal network).
		$flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
		$v4    = array_slice( array_values( array_filter( array_unique( $v4 ), function ( $ip ) use ( $flags ) { return filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | $flags ); } ) ), 0, 1 );
		$v6    = array_slice( array_values( array_filter( array_unique( $v6 ), function ( $ip ) use ( $flags ) { return filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 | $flags ); } ) ), 0, 1 );

		$out   = array();
		$out[] = 'Host: ' . $host;
		$out[] = 'IPv4 address: ' . ( $v4 ? $v4[0] : 'NONE FOUND' );
		$out[] = 'IPv6 address: ' . ( $v6 ? $v6[0] : 'none' );
		$out[] = '';

		if ( ! $v4 && ! $v6 ) {
			$out[] = 'RESULT: DNS lookup failed. Your server cannot resolve this host name. Check the spelling of the SMTP host, or ask your host about DNS / resolver settings.';
			wp_send_json_success( array( 'report' => implode( "\n", $out ) ) );
		}

		$open4 = array();
		$open6 = array();
		foreach ( array( 587, 465, 2525, 25 ) as $port ) {
			if ( $v4 ) {
				$r      = self::probe( $v4[0], $port );
				$out[]  = 'IPv4  port ' . str_pad( $port, 4 ) . ' ' . $r[1];
				if ( $r[0] ) {
					$open4[] = $port;
				}
			}
			if ( $v6 ) {
				$r      = self::probe( $v6[0], $port );
				$out[]  = 'IPv6  port ' . str_pad( $port, 4 ) . ' ' . $r[1];
				if ( $r[0] ) {
					$open6[] = $port;
				}
			}
		}

		$out[] = '';
		if ( $open4 ) {
			$out[] = 'RESULT: this server CAN reach ' . $host . ' over IPv4 on port(s) ' . implode( ', ', $open4 ) . '.';
			$out[] = 'Use one of those ports (587 = TLS, 465 = SSL). If sending still fails, the problem is the login, not the network.';
		} elseif ( $open6 ) {
			$out[] = 'RESULT: only IPv6 works. Make sure the plugin has the IPv4 change removed, or ask your host to fix IPv4 outbound.';
		} else {
			$out[] = 'RESULT: this server CANNOT reach ' . $host . ' on any SMTP port. The problem is your hosting, not the plugin or your password.';
			$out[] = 'Your host is blocking outgoing SMTP (very common on shared hosting / VPS firewalls). Ask them to open outbound ports 587/465, or use the SMTP server they provide for your domain.';
		}
		wp_send_json_success( array( 'report' => implode( "\n", $out ) ) );
	}

	public static function ajax_test_email() {
		check_ajax_referer( 'ccf_admin', 'nonce' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
		}
		$to = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : ''; // phpcs:ignore
		if ( ! is_email( $to ) ) {
			wp_send_json_error( array( 'message' => 'Please enter a valid email address.' ) );
		}

		CCF_Mailer::$debug     = true;
		CCF_Mailer::$debug_log = '';
		$body                  = '<div style="font-family:Arial,sans-serif;font-size:15px;color:#111827;"><h2 style="margin:0 0 8px;">SMTP test successful &#10003;</h2><p>This test email was sent from <strong>' . esc_html( get_bloginfo( 'name' ) ) . '</strong> using the Custom Contact Form plugin.</p></div>';
		$ok                    = CCF_Mailer::send( $to, 'SMTP test from ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $body );

		$payload = array(
			'message' => $ok ? 'Test email sent to ' . $to . '. Check your inbox (and spam folder).' : 'Sending failed: ' . ( CCF_Mailer::$last_error ?: 'unknown error' ),
			'log'     => CCF_Mailer::$debug_log,
		);
		$ok ? wp_send_json_success( $payload ) : wp_send_json_error( $payload );
	}

	/* ------------------------------------------------------------------
	 * Submissions
	 * ---------------------------------------------------------------- */

	public static function submissions_bulk() {
		self::guard( 'ccf_bulk' );
		$action = isset( $_POST['bulk_action'] ) ? sanitize_key( wp_unslash( $_POST['bulk_action'] ) ) : ''; // phpcs:ignore
		$ids    = isset( $_POST['ids'] ) ? array_map( 'absint', (array) $_POST['ids'] ) : array(); // phpcs:ignore
		if ( ! $ids || ! $action ) {
			self::go( 'ccf-submissions', array( 'ccf_msg' => 'noitems' ) );
		}
		if ( 'delete' === $action ) {
			CCF_DB::delete_submissions( $ids );
			self::go( 'ccf-submissions', array( 'ccf_msg' => 'deleted' ) );
		}
		if ( 'read' === $action || 'unread' === $action ) {
			CCF_DB::set_read( $ids, 'read' === $action );
			self::go( 'ccf-submissions', array( 'ccf_msg' => 'updated' ) );
		}
		self::go( 'ccf-submissions' );
	}

	public static function delete_submission() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore
		self::guard( 'ccf_delete_submission_' . $id );
		CCF_DB::delete_submissions( array( $id ) );
		self::go( 'ccf-submissions', array( 'ccf_msg' => 'deleted' ) );
	}

	private static function csv_cell( $value ) {
		$value = (string) $value;
		// Neutralise spreadsheet formula injection.
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			$value = "'" . $value;
		}
		return $value;
	}

	public static function export_csv() {
		self::guard( 'ccf_export_0' );
		$form_id = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0; // phpcs:ignore
		$rows    = CCF_DB::get_submissions(
			array(
				'form_id'  => $form_id,
				'per_page' => 0,
			)
		);

		$columns = array();
		if ( $form_id ) {
			$form = CCF_DB::get_form( $form_id );
			if ( $form ) {
				foreach ( $form['fields'] as $f ) {
					$columns[ $f['name'] ] = $f['label'];
				}
			}
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=ccf-submissions-' . gmdate( 'Y-m-d' ) . '.csv' );

		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM so Excel reads unicode correctly.

		$head = array( 'ID', 'Date', 'Form', 'IP', 'Page URL', 'Mail status' );
		if ( $columns ) {
			$head = array_merge( $head, array_values( $columns ) );
		} else {
			$head[] = 'Data';
		}
		fputcsv( $out, $head );

		foreach ( $rows as $r ) {
			$entries = json_decode( (string) $r['data'], true );
			$entries = is_array( $entries ) ? $entries : array();
			$line    = array( $r['id'], $r['created_at'], $r['form_title'], $r['ip'], self::csv_cell( $r['page_url'] ), $r['mail_status'] );
			if ( $columns ) {
				$map = array();
				foreach ( $entries as $e ) {
					$map[ $e['name'] ] = $e['value'];
				}
				foreach ( array_keys( $columns ) as $name ) {
					$line[] = self::csv_cell( isset( $map[ $name ] ) ? $map[ $name ] : '' );
				}
			} else {
				$parts = array();
				foreach ( $entries as $e ) {
					$parts[] = $e['label'] . ': ' . $e['value'];
				}
				$line[] = self::csv_cell( implode( ' | ', $parts ) );
			}
			fputcsv( $out, $line );
		}
		fclose( $out );
		exit;
	}
}