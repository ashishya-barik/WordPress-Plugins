<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public side: [custom_contact_form id="1"] shortcode, assets and AJAX submission.
 */
class CCF_Frontend {

	private static $instance = 0;

	public static function init() {
		add_shortcode( 'custom_contact_form', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'ccf', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'wp_ajax_ccf_submit', array( __CLASS__, 'handle_submit' ) );
		add_action( 'wp_ajax_nopriv_ccf_submit', array( __CLASS__, 'handle_submit' ) );
	}

	public static function register_assets() {
		wp_register_style( 'ccf-frontend', CCF_URL . 'assets/css/frontend.css', array(), CCF_VERSION );
		wp_register_script( 'ccf-frontend', CCF_URL . 'assets/js/frontend.js', array(), CCF_VERSION, true );
		wp_localize_script(
			'ccf-frontend',
			'CCF_Public',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'sending' => __( 'Sending...', 'custom-contact-form' ),
				'generic' => __( 'Something went wrong. Please try again.', 'custom-contact-form' ),
			)
		);
	}

	public static function parse_options( $text ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$out[] = $line;
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------
	 * Rendering
	 * ---------------------------------------------------------------- */

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'custom_contact_form' );
		$form = CCF_DB::get_form( absint( $atts['id'] ) );

		if ( ! $form || 'active' !== $form['status'] ) {
			if ( current_user_can( 'manage_options' ) ) {
				return '<p class="ccf-admin-note">' . esc_html__( 'Custom Contact Form: this form does not exist or is inactive.', 'custom-contact-form' ) . '</p>';
			}
			return '';
		}

		wp_enqueue_style( 'ccf-frontend' );
		wp_enqueue_script( 'ccf-frontend' );

		++self::$instance;
		return self::render_form( $form, self::$instance );
	}

	private static function render_form( $form, $inst ) {
		$s     = $form['settings'];
		$fid   = (int) $form['id'];
		$ts    = time();
		$token = $ts . '.' . wp_hash( 'ccf' . $fid . $ts );

		$classes = 'ccf-wrapper';
		if ( ! empty( $s['css_class'] ) ) {
			$classes .= ' ' . implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', $s['css_class'] ) ) );
		}

		ob_start();
		?>
		<div class="<?php echo esc_attr( $classes ); ?>">
			<form class="ccf-form" method="post" action="#" data-form-id="<?php echo esc_attr( $fid ); ?>">
				<input type="hidden" name="action" value="ccf_submit">
				<input type="hidden" name="form_id" value="<?php echo esc_attr( $fid ); ?>">
				<input type="hidden" name="_ccf_nonce" value="<?php echo esc_attr( wp_create_nonce( 'ccf_submit' ) ); ?>">
				<input type="hidden" name="ccf_token" value="<?php echo esc_attr( $token ); ?>">
				<div class="ccf-hp" aria-hidden="true">
					<label>Website <input type="text" name="ccf_website" value="" tabindex="-1" autocomplete="off"></label>
				</div>

				<div class="ccf-grid">
					<?php
					foreach ( $form['fields'] as $f ) {
						self::render_field( $f, $fid, $inst );
					}
					?>
				</div>

				<div class="ccf-actions">
					<button type="submit" class="ccf-submit"><?php echo esc_html( $s['button_text'] ); ?></button>
				</div>
				<div class="ccf-response" role="alert" aria-live="polite"></div>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	private static function render_field( $f, $fid, $inst ) {
		$name     = $f['name'];
		$type     = $f['type'];
		$id       = 'ccf-' . $fid . '-' . $inst . '-' . $name;
		$required = ! empty( $f['required'] );
		$col      = ( isset( $f['width'] ) && 'half' === $f['width'] ) ? 'ccf-col-6' : 'ccf-col-12';
		$ph       = isset( $f['placeholder'] ) ? $f['placeholder'] : '';
		$req_mark = $required ? ' <span class="ccf-req" aria-hidden="true">*</span>' : '';
		$input    = 'ccf[' . $name . ']';
		$options  = self::parse_options( isset( $f['options'] ) ? $f['options'] : '' );

		echo '<div class="ccf-field ' . esc_attr( $col ) . ' ccf-type-' . esc_attr( $type ) . '">';

		switch ( $type ) {
			case 'textarea':
				echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . $req_mark . '</label>'; // phpcs:ignore
				echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $input ) . '" rows="5" placeholder="' . esc_attr( $ph ) . '"' . ( $required ? ' required' : '' ) . '></textarea>';
				break;

			case 'select':
				echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . $req_mark . '</label>'; // phpcs:ignore
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $input ) . '"' . ( $required ? ' required' : '' ) . '>';
				echo '<option value="">' . esc_html( $ph ? $ph : __( 'Select...', 'custom-contact-form' ) ) . '</option>';
				foreach ( $options as $opt ) {
					echo '<option value="' . esc_attr( $opt ) . '">' . esc_html( $opt ) . '</option>';
				}
				echo '</select>';
				break;

			case 'radio':
			case 'checkbox':
				echo '<fieldset class="ccf-choices"><legend>' . esc_html( $f['label'] ) . $req_mark . '</legend>'; // phpcs:ignore
				foreach ( $options as $i => $opt ) {
					$oid   = $id . '-' . $i;
					$iname = 'checkbox' === $type ? $input . '[]' : $input;
					echo '<label class="ccf-choice" for="' . esc_attr( $oid ) . '"><input type="' . esc_attr( $type ) . '" id="' . esc_attr( $oid ) . '" name="' . esc_attr( $iname ) . '" value="' . esc_attr( $opt ) . '"' . ( 'radio' === $type && $required ? ' required' : '' ) . '> <span>' . esc_html( $opt ) . '</span></label>';
				}
				echo '</fieldset>';
				break;

			case 'acceptance':
				echo '<label class="ccf-choice" for="' . esc_attr( $id ) . '"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $input ) . '" value="1"' . ( $required ? ' required' : '' ) . '> <span>' . esc_html( $f['label'] ) . $req_mark . '</span></label>'; // phpcs:ignore
				break;

			default:
				$html_type = in_array( $type, array( 'email', 'tel', 'number', 'url', 'date' ), true ) ? $type : 'text';
				echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . $req_mark . '</label>'; // phpcs:ignore
				echo '<input type="' . esc_attr( $html_type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $input ) . '" placeholder="' . esc_attr( $ph ) . '"' . ( $required ? ' required' : '' ) . '>';
		}

		echo '<span class="ccf-error" data-for="' . esc_attr( $name ) . '"></span>';
		echo '</div>';
	}

	/* ------------------------------------------------------------------
	 * Submission
	 * ---------------------------------------------------------------- */

	private static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return apply_filters( 'ccf_client_ip', $ip );
	}

	/** Returns true if the visitor is allowed to submit, false if rate limited. */
	private static function rate_limit_ok( $ip ) {
		$limit = (int) CCF_DB::general_settings()['rate_limit'];
		if ( $limit < 1 ) {
			return true;
		}
		$window = 10 * MINUTE_IN_SECONDS;
		$key    = 'ccf_rl_' . md5( $ip );
		$d      = get_transient( $key );
		if ( ! is_array( $d ) ) {
			$d = array(
				'c' => 0,
				't' => time(),
			);
		}
		if ( $d['c'] >= $limit ) {
			return false;
		}
		++$d['c'];
		set_transient( $key, $d, max( 1, $window - ( time() - $d['t'] ) ) );
		return true;
	}

	private static function clip( $v, $max ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $max ) : substr( $v, 0, $max );
	}

	/** Validates + sanitizes the posted values against the form definition. */
	private static function collect( $form ) {
		$raw     = ( isset( $_POST['ccf'] ) && is_array( $_POST['ccf'] ) ) ? wp_unslash( $_POST['ccf'] ) : array(); // phpcs:ignore
		$entries = array();
		$errors  = array();

		foreach ( $form['fields'] as $f ) {
			$name    = $f['name'];
			$type    = $f['type'];
			$in      = isset( $raw[ $name ] ) ? $raw[ $name ] : '';
			$value   = '';
			$options = self::parse_options( isset( $f['options'] ) ? $f['options'] : '' );

			switch ( $type ) {
				case 'email':
					$value = is_array( $in ) ? '' : sanitize_email( $in );
					if ( '' !== $value && ! is_email( $value ) ) {
						$errors[ $name ] = __( 'Please enter a valid email address.', 'custom-contact-form' );
					} elseif ( '' === $value && ! is_array( $in ) && '' !== trim( (string) $in ) ) {
						$errors[ $name ] = __( 'Please enter a valid email address.', 'custom-contact-form' );
					}
					break;

				case 'url':
					$value = is_array( $in ) ? '' : esc_url_raw( trim( $in ) );
					if ( '' !== $value && ! filter_var( $value, FILTER_VALIDATE_URL ) ) {
						$errors[ $name ] = __( 'Please enter a valid URL.', 'custom-contact-form' );
					}
					break;

				case 'number':
					$value = is_array( $in ) ? '' : trim( $in );
					if ( '' !== $value && ! is_numeric( $value ) ) {
						$errors[ $name ] = __( 'Please enter a valid number.', 'custom-contact-form' );
					}
					break;

				case 'tel':
					$value = is_array( $in ) ? '' : trim( self::clip( preg_replace( '/[^0-9+\-\s().]/', '', $in ), 30 ) );
					break;

				case 'date':
					$value = is_array( $in ) ? '' : trim( $in );
					if ( '' !== $value ) {
						$ok = preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
						if ( ! $ok ) {
							$errors[ $name ] = __( 'Please enter a valid date.', 'custom-contact-form' );
							$value           = '';
						}
					}
					break;

				case 'textarea':
					$value = is_array( $in ) ? '' : self::clip( sanitize_textarea_field( $in ), 5000 );
					break;

				case 'select':
				case 'radio':
					$value = is_array( $in ) ? '' : sanitize_text_field( $in );
					if ( '' !== $value && ! in_array( $value, $options, true ) ) {
						$errors[ $name ] = __( 'Please choose a valid option.', 'custom-contact-form' );
						$value           = '';
					}
					break;

				case 'checkbox':
					$picked = array();
					foreach ( (array) $in as $item ) {
						$item = is_array( $item ) ? '' : sanitize_text_field( $item );
						if ( in_array( $item, $options, true ) ) {
							$picked[] = $item;
						}
					}
					$value = implode( ', ', array_unique( $picked ) );
					break;

				case 'acceptance':
					$value = ( ! is_array( $in ) && '' !== $in ) ? __( 'Yes', 'custom-contact-form' ) : '';
					break;

				default: // text.
					$value = is_array( $in ) ? '' : self::clip( sanitize_text_field( $in ), 500 );
			}

			if ( ! empty( $f['required'] ) && '' === $value && ! isset( $errors[ $name ] ) ) {
				$errors[ $name ] = __( 'This field is required.', 'custom-contact-form' );
			}

			$entries[] = array(
				'name'  => $name,
				'label' => $f['label'],
				'value' => $value,
			);
		}

		return array( $entries, $errors );
	}

	public static function handle_submit() {
		if ( ! check_ajax_referer( 'ccf_submit', '_ccf_nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session has expired. Please refresh the page and try again.', 'custom-contact-form' ) ), 403 );
		}

		$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
		$form    = CCF_DB::get_form( $form_id );
		if ( ! $form || 'active' !== $form['status'] ) {
			wp_send_json_error( array( 'message' => __( 'This form is not available.', 'custom-contact-form' ) ), 404 );
		}
		$s = $form['settings'];

		$success = array(
			'message'  => $s['success_message'],
			'redirect' => $s['redirect_url'] ? esc_url_raw( $s['redirect_url'] ) : '',
		);

		// Honeypot: bots fill the hidden field. Pretend success, do nothing.
		if ( ! empty( $_POST['ccf_website'] ) ) {
			wp_send_json_success( $success );
		}

		// Timing check: humans need more than 2 seconds to fill a form.
		$token = isset( $_POST['ccf_token'] ) ? sanitize_text_field( wp_unslash( $_POST['ccf_token'] ) ) : '';
		$parts = explode( '.', $token );
		if ( 2 !== count( $parts ) || ! hash_equals( wp_hash( 'ccf' . $form_id . (int) $parts[0] ), (string) $parts[1] ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page and try again.', 'custom-contact-form' ) ), 403 );
		}
		if ( time() - (int) $parts[0] < 2 ) {
			wp_send_json_success( $success );
		}

		$ip = self::client_ip();
		if ( ! self::rate_limit_ok( $ip ) ) {
			wp_send_json_error( array( 'message' => __( 'Too many submissions. Please wait a few minutes and try again.', 'custom-contact-form' ) ), 429 );
		}

		list( $entries, $errors ) = self::collect( $form );
		if ( $errors ) {
			wp_send_json_error(
				array(
					'message' => __( 'Please fix the highlighted fields.', 'custom-contact-form' ),
					'errors'  => $errors,
				),
				422
			);
		}

		$referer = wp_get_referer();
		$meta    = array(
			'ip'         => $ip,
			'user_agent' => isset( $_SERVER['HTTP_USER_AGENT'] ) ? self::clip( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 255 ) : '',
			'page_url'   => $referer ? esc_url_raw( $referer ) : '',
		);

		$sub_id = 0;
		if ( ! empty( $s['save_submissions'] ) ) {
			$sub_id = CCF_DB::insert_submission( $form, $entries, $meta );
		}

		$result = CCF_Mailer::dispatch( $form, $entries, $meta );

		if ( $sub_id ) {
			CCF_DB::update_submission(
				$sub_id,
				array(
					'mail_status' => $result['ok'] ? 'sent' : 'failed',
					'mail_error'  => $result['error'],
				)
			);
		}

		do_action( 'ccf_after_submission', $form, $entries, $result, $sub_id );

		if ( ! $result['ok'] ) {
			wp_send_json_error( array( 'message' => $s['error_message'] ), 500 );
		}

		wp_send_json_success( $success );
	}
}
