<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles SMTP configuration (via phpmailer_init), merge-tag rendering and
 * dispatching of the admin notification + auto-reply emails.
 */
class CCF_Mailer {

	public static $last_error = '';
	public static $debug      = false;
	public static $debug_log  = '';

	public static function init() {
		add_action( 'phpmailer_init', array( __CLASS__, 'configure_phpmailer' ), 20 );
		add_action( 'wp_mail_failed', array( __CLASS__, 'capture_error' ) );
		add_filter( 'wp_mail_from', array( __CLASS__, 'filter_from_email' ), 20 );
		add_filter( 'wp_mail_from_name', array( __CLASS__, 'filter_from_name' ), 20 );
	}

	/* ------------------------------------------------------------------
	 * SMTP
	 * ---------------------------------------------------------------- */

	public static function smtp() {
		$s             = CCF_DB::smtp_settings();
		$s['password'] = CCF_Crypto::decrypt( $s['password'] );
		return $s;
	}

	public static function configure_phpmailer( $phpmailer ) {
		$s = self::smtp();
		if ( empty( $s['enabled'] ) || '' === trim( (string) $s['host'] ) ) {
			return;
		}

		$phpmailer->isSMTP();
		// Prefer IPv4: many servers have no working IPv6 route ("Network is unreachable (101)").
		$host = trim( $s['host'] );
		$ipv4 = gethostbyname( $host );
		if ( $ipv4 !== $host && filter_var( $ipv4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$phpmailer->Host        = $ipv4;
			$phpmailer->SMTPOptions = array(
				'ssl' => array(
					'peer_name'        => $host,
					'SNI_server_name'  => $host,
					'verify_peer_name' => true,
				),
			);
		} else {
			$phpmailer->Host = $host;
		}
		$phpmailer->Port    = (int) $s['port'];
		$phpmailer->Timeout = 20;

		switch ( $s['encryption'] ) {
			case 'ssl':
				$phpmailer->SMTPSecure  = 'ssl';
				$phpmailer->SMTPAutoTLS = false;
				break;
			case 'tls':
				$phpmailer->SMTPSecure  = 'tls';
				$phpmailer->SMTPAutoTLS = true;
				break;
			default:
				$phpmailer->SMTPSecure  = '';
				$phpmailer->SMTPAutoTLS = false;
		}

		if ( ! empty( $s['auth'] ) ) {
			$phpmailer->SMTPAuth = true;
			$phpmailer->Username = $s['username'];
			$phpmailer->Password = $s['password'];
		} else {
			$phpmailer->SMTPAuth = false;
		}

		if ( self::$debug ) {
			$phpmailer->SMTPDebug   = 2;
			$phpmailer->Debugoutput = function ( $str ) {
				$str = preg_replace( '/(AUTH (?:PLAIN|LOGIN|XOAUTH2)) \S+/', '$1 [hidden]', $str );
				if ( preg_match( '/CLIENT -> SERVER: [A-Za-z0-9+\/=]{8,}\s*$/', $str ) ) {
					$str = 'CLIENT -> SERVER: [credentials hidden]';
				}
				CCF_Mailer::$debug_log .= trim( $str ) . "\n";
			};
		}
	}

	public static function filter_from_email( $email ) {
		$s = CCF_DB::smtp_settings();
		if ( ! empty( $s['enabled'] ) && ! empty( $s['force_from'] ) && is_email( $s['from_email'] ) ) {
			return $s['from_email'];
		}
		return $email;
	}

	public static function filter_from_name( $name ) {
		$s = CCF_DB::smtp_settings();
		if ( ! empty( $s['enabled'] ) && ! empty( $s['force_from'] ) && '' !== trim( (string) $s['from_name'] ) ) {
			return $s['from_name'];
		}
		return $name;
	}

	public static function capture_error( $wp_error ) {
		self::$last_error = $wp_error instanceof WP_Error ? $wp_error->get_error_message() : 'Unknown mail error';
	}

	/** Low level send. Returns bool, error text is in self::$last_error. */
	public static function send( $to, $subject, $body, $headers = array() ) {
		self::$last_error = '';
		$headers[]        = 'Content-Type: text/html; charset=UTF-8';
		return (bool) wp_mail( $to, $subject, $body, $headers );
	}

	/* ------------------------------------------------------------------
	 * Template rendering
	 * ---------------------------------------------------------------- */

	public static function fields_table_html( $entries ) {
		$rows = '';
		foreach ( $entries as $e ) {
			$rows .= '<tr>'
				. '<td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;background-color:#f9fafb;width:32%;font-weight:600;color:#374151;vertical-align:top;">' . esc_html( $e['label'] ) . '</td>'
				. '<td style="padding:10px 12px;border-bottom:1px solid #e5e7eb;color:#111827;vertical-align:top;">' . nl2br( esc_html( $e['value'] ) ) . '</td>'
				. '</tr>';
		}
		return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #e5e7eb;border-collapse:collapse;font-size:14px;">' . $rows . '</table>';
	}

	public static function fields_text( $entries ) {
		$out = '';
		foreach ( $entries as $e ) {
			$out .= $e['label'] . ': ' . $e['value'] . "\n";
		}
		return trim( $out );
	}

	public static function build_vars( $form, $entries, $meta ) {
		$vars = array();
		foreach ( $entries as $e ) {
			$vars[ $e['name'] ] = $e['value'];
		}
		// System tags are added last so a form field can never overwrite them.
		$vars['all_fields']      = self::fields_table_html( $entries );
		$vars['all_fields_text'] = self::fields_text( $entries );
		$vars['form_title']      = $form['title'];
		$vars['site_name']       = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$vars['site_url']        = home_url();
		$vars['date']            = wp_date( get_option( 'date_format' ) );
		$vars['time']            = wp_date( get_option( 'time_format' ) );
		$vars['ip']              = $meta['ip'];
		$vars['page_url']        = $meta['page_url'];
		$vars['user_agent']      = $meta['user_agent'];
		return $vars;
	}

	/**
	 * Replace {tags}. HTML mode escapes values; plain mode (subjects) strips line breaks
	 * so submitted data can never inject extra mail headers.
	 */
	public static function render( $template, $vars, $html = true ) {
		return preg_replace_callback(
			'/\{([a-zA-Z0-9_\-]+)\}/',
			function ( $m ) use ( $vars, $html ) {
				$key = $m[1];
				if ( 'all_fields' === $key ) {
					return $html ? $vars['all_fields'] : $vars['all_fields_text'];
				}
				if ( ! array_key_exists( $key, $vars ) || 'all_fields_text' === $key ) {
					return '';
				}
				$value = (string) $vars[ $key ];
				if ( $html ) {
					return nl2br( esc_html( $value ) );
				}
				return trim( preg_replace( '/[\r\n]+/', ' ', $value ) );
			},
			(string) $template
		);
	}

	public static function split_emails( $list ) {
		$out = array();
		foreach ( preg_split( '/[,;\s]+/', (string) $list ) as $e ) {
			$e = sanitize_email( $e );
			if ( $e && is_email( $e ) ) {
				$out[] = $e;
			}
		}
		return array_values( array_unique( $out ) );
	}

	private static function fallback_template() {
		return array(
			'subject' => 'New message from {site_name}',
			'body'    => '<p>{all_fields}</p>',
		);
	}

	private static function from_header( $s ) {
		if ( is_email( $s['from_email'] ) ) {
			$name = trim( str_replace( array( '"', "\r", "\n", '<', '>' ), '', (string) $s['from_name'] ) );
			return 'From: ' . ( $name ? '"' . $name . '" ' : '' ) . '<' . $s['from_email'] . '>';
		}
		return '';
	}

	/**
	 * Sends the admin notification (and the auto-reply if enabled).
	 *
	 * @return array{ok:bool,error:string}
	 */
	public static function dispatch( $form, $entries, $meta ) {
		$s    = $form['settings'];
		$vars = self::build_vars( $form, $entries, $meta );

		$tpl = $s['template_id'] ? CCF_DB::get_template( (int) $s['template_id'] ) : null;
		if ( ! $tpl ) {
			$tpl = self::fallback_template();
		}

		$subject_tpl = '' !== trim( (string) $s['subject'] ) ? $s['subject'] : $tpl['subject'];
		$subject     = self::render( $subject_tpl, $vars, false );
		$body        = self::render( $tpl['body'], $vars, true );

		$to = self::split_emails( $s['to'] );
		if ( ! $to ) {
			$to = array( get_option( 'admin_email' ) );
		}

		$headers = array();
		$from    = self::from_header( $s );
		if ( $from ) {
			$headers[] = $from;
		}
		if ( ! empty( $s['reply_to_field'] ) && ! empty( $vars[ $s['reply_to_field'] ] ) && is_email( $vars[ $s['reply_to_field'] ] ) ) {
			$headers[] = 'Reply-To: ' . $vars[ $s['reply_to_field'] ];
		}
		foreach ( self::split_emails( $s['cc'] ) as $cc ) {
			$headers[] = 'Cc: ' . $cc;
		}
		foreach ( self::split_emails( $s['bcc'] ) as $bcc ) {
			$headers[] = 'Bcc: ' . $bcc;
		}

		$ok    = self::send( $to, $subject, $body, $headers );
		$error = $ok ? '' : ( self::$last_error ?: 'wp_mail() returned false.' );

		// Auto reply (a failure here never fails the main message).
		if ( $ok && ! empty( $s['autoreply_enabled'] ) && ! empty( $s['autoreply_email_field'] ) ) {
			$visitor = isset( $vars[ $s['autoreply_email_field'] ] ) ? $vars[ $s['autoreply_email_field'] ] : '';
			$atpl    = $s['autoreply_template_id'] ? CCF_DB::get_template( (int) $s['autoreply_template_id'] ) : null;
			if ( $atpl && is_email( $visitor ) ) {
				$a_headers = array();
				if ( $from ) {
					$a_headers[] = $from;
				}
				if ( ! self::send( $visitor, self::render( $atpl['subject'], $vars, false ), self::render( $atpl['body'], $vars, true ), $a_headers ) ) {
					$error = 'Auto-reply failed: ' . ( self::$last_error ?: 'unknown error' );
				}
			}
		}

		return array(
			'ok'    => $ok,
			'error' => $error,
		);
	}
}