<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data layer. Every query for the plugin lives here.
 *
 * Tables (all prefixed with $wpdb->prefix):
 *   ccf_forms        - form definitions (fields + settings as JSON)
 *   ccf_templates    - HTML email templates
 *   ccf_submissions  - stored form submissions + mail delivery status
 *   ccf_settings     - key/value plugin settings (SMTP, general)
 */
class CCF_DB {

	private static $settings_cache = null;

	public static function t( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'ccf_' . $name;
	}

	/* ------------------------------------------------------------------
	 * Settings
	 * ---------------------------------------------------------------- */

	public static function all_settings() {
		if ( null === self::$settings_cache ) {
			global $wpdb;
			self::$settings_cache = array();
			$rows                 = $wpdb->get_results( 'SELECT option_key, option_value FROM ' . self::t( 'settings' ), ARRAY_A ); // phpcs:ignore
			if ( is_array( $rows ) ) {
				foreach ( $rows as $row ) {
					self::$settings_cache[ $row['option_key'] ] = maybe_unserialize( $row['option_value'] );
				}
			}
		}
		return self::$settings_cache;
	}

	public static function get_setting( $key, $default = '' ) {
		$all = self::all_settings();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	public static function set_setting( $key, $value ) {
		global $wpdb;
		$table  = self::t( 'settings' );
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE option_key = %s", $key ) ); // phpcs:ignore
		if ( $exists ) {
			$wpdb->update( $table, array( 'option_value' => maybe_serialize( $value ) ), array( 'option_key' => $key ) );
		} else {
			$wpdb->insert(
				$table,
				array(
					'option_key'   => $key,
					'option_value' => maybe_serialize( $value ),
				)
			);
		}
		self::$settings_cache = null;
	}

	public static function general_settings() {
		return wp_parse_args(
			(array) self::get_setting( 'general', array() ),
			array(
				'remove_data_on_uninstall' => 0,
				'rate_limit'               => 5,
				'retention_days'           => 0,
			)
		);
	}

	public static function smtp_defaults() {
		return array(
			'enabled'    => 0,
			'mailer'     => 'smtp',
			'host'       => '',
			'port'       => 587,
			'encryption' => 'tls',
			'auth'       => 1,
			'username'   => '',
			'password'   => '', // stored encrypted.
			'from_email' => '',
			'from_name'  => '',
			'force_from' => 1,
		);
	}

	public static function smtp_settings() {
		return wp_parse_args( (array) self::get_setting( 'smtp', array() ), self::smtp_defaults() );
	}

	/* ------------------------------------------------------------------
	 * Forms
	 * ---------------------------------------------------------------- */

	public static function default_form_settings() {
		return array(
			'to'                    => get_option( 'admin_email' ),
			'cc'                    => '',
			'bcc'                   => '',
			'from_name'             => get_bloginfo( 'name' ),
			'from_email'            => '',
			'reply_to_field'        => '',
			'subject'               => '',
			'template_id'           => 0,
			'autoreply_enabled'     => 0,
			'autoreply_template_id' => 0,
			'autoreply_email_field' => '',
			'success_message'       => 'Thank you! Your message has been sent successfully.',
			'error_message'         => 'Sorry, something went wrong while sending your message. Please try again later.',
			'redirect_url'          => '',
			'button_text'           => 'Send Message',
			'save_submissions'      => 1,
			'css_class'             => '',
		);
	}

	private static function hydrate_form( $row ) {
		if ( ! $row ) {
			return null;
		}
		$fields           = json_decode( (string) $row['fields'], true );
		$settings         = json_decode( (string) $row['settings'], true );
		$row['id']        = (int) $row['id'];
		$row['fields']    = is_array( $fields ) ? $fields : array();
		$row['settings']  = wp_parse_args( is_array( $settings ) ? $settings : array(), self::default_form_settings() );
		return $row;
	}

	public static function get_forms() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . self::t( 'forms' ) . ' ORDER BY id DESC', ARRAY_A ); // phpcs:ignore
		return array_map( array( __CLASS__, 'hydrate_form' ), is_array( $rows ) ? $rows : array() );
	}

	public static function get_form( $id ) {
		global $wpdb;
		$table = self::t( 'forms' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore
		return self::hydrate_form( $row );
	}

	public static function count_forms() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::t( 'forms' ) ); // phpcs:ignore
	}

	public static function save_form( $id, $title, $fields, $settings, $status ) {
		global $wpdb;
		$data = array(
			'title'      => $title,
			'fields'     => wp_json_encode( $fields, JSON_UNESCAPED_UNICODE ),
			'settings'   => wp_json_encode( $settings, JSON_UNESCAPED_UNICODE ),
			'status'     => $status,
			'updated_at' => current_time( 'mysql' ),
		);
		if ( $id ) {
			$wpdb->update( self::t( 'forms' ), $data, array( 'id' => $id ) );
			return (int) $id;
		}
		$data['created_at'] = current_time( 'mysql' );
		$wpdb->insert( self::t( 'forms' ), $data );
		return (int) $wpdb->insert_id;
	}

	public static function delete_form( $id ) {
		global $wpdb;
		$wpdb->delete( self::t( 'forms' ), array( 'id' => $id ), array( '%d' ) );
	}

	/* ------------------------------------------------------------------
	 * Templates
	 * ---------------------------------------------------------------- */

	public static function get_templates() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . self::t( 'templates' ) . ' ORDER BY id ASC', ARRAY_A ); // phpcs:ignore
		return is_array( $rows ) ? $rows : array();
	}

	public static function get_template( $id ) {
		global $wpdb;
		$table = self::t( 'templates' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore
	}

	public static function save_template( $id, $name, $subject, $body ) {
		global $wpdb;
		$data = array(
			'name'       => $name,
			'subject'    => $subject,
			'body'       => $body,
			'updated_at' => current_time( 'mysql' ),
		);
		if ( $id ) {
			$wpdb->update( self::t( 'templates' ), $data, array( 'id' => $id ) );
			return (int) $id;
		}
		$data['created_at'] = current_time( 'mysql' );
		$wpdb->insert( self::t( 'templates' ), $data );
		return (int) $wpdb->insert_id;
	}

	public static function delete_template( $id ) {
		global $wpdb;
		$wpdb->delete( self::t( 'templates' ), array( 'id' => $id ), array( '%d' ) );
	}

	/* ------------------------------------------------------------------
	 * Submissions
	 * ---------------------------------------------------------------- */

	private static function submission_where( $a ) {
		global $wpdb;
		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $a['form_id'] ) ) {
			$where[]  = 'form_id = %d';
			$params[] = absint( $a['form_id'] );
		}
		if ( 'unread' === $a['status'] ) {
			$where[] = 'is_read = 0';
		} elseif ( 'read' === $a['status'] ) {
			$where[] = 'is_read = 1';
		} elseif ( 'failed' === $a['status'] ) {
			$where[] = "mail_status = 'failed'";
		}
		if ( '' !== $a['search'] ) {
			$like     = '%' . $wpdb->esc_like( $a['search'] ) . '%';
			$where[]  = '(data LIKE %s OR ip LIKE %s)';
			$params[] = $like;
			$params[] = $like;
		}
		return array( implode( ' AND ', $where ), $params );
	}

	public static function get_submissions( $args = array() ) {
		global $wpdb;
		$a = wp_parse_args(
			$args,
			array(
				'form_id'  => 0,
				'status'   => '',
				'search'   => '',
				'per_page' => 20,
				'paged'    => 1,
				'limit'    => 0,
			)
		);
		list( $where, $params ) = self::submission_where( $a );
		$table = self::t( 'submissions' );
		$sql   = "SELECT * FROM {$table} WHERE {$where} ORDER BY id DESC";
		if ( $a['limit'] ) {
			$sql     .= ' LIMIT %d';
			$params[] = (int) $a['limit'];
		} elseif ( $a['per_page'] > 0 ) {
			$sql     .= ' LIMIT %d OFFSET %d';
			$params[] = (int) $a['per_page'];
			$params[] = max( 0, ( (int) $a['paged'] - 1 ) * (int) $a['per_page'] );
		}
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A ); // phpcs:ignore
		return is_array( $rows ) ? $rows : array();
	}

	public static function count_submissions( $args = array() ) {
		global $wpdb;
		$a = wp_parse_args(
			$args,
			array(
				'form_id' => 0,
				'status'  => '',
				'search'  => '',
			)
		);
		list( $where, $params ) = self::submission_where( $a );
		$table = self::t( 'submissions' );
		$sql   = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
		if ( $params ) {
			$sql = $wpdb->prepare( $sql, $params ); // phpcs:ignore
		}
		return (int) $wpdb->get_var( $sql ); // phpcs:ignore
	}

	public static function count_by_mail_status( $status ) {
		global $wpdb;
		$table = self::t( 'submissions' );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE mail_status = %s", $status ) ); // phpcs:ignore
	}

	public static function submission_counts_by_form() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT form_id, COUNT(*) AS c FROM ' . self::t( 'submissions' ) . ' GROUP BY form_id', ARRAY_A ); // phpcs:ignore
		$out  = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $r ) {
				$out[ (int) $r['form_id'] ] = (int) $r['c'];
			}
		}
		return $out;
	}

	public static function get_submission( $id ) {
		global $wpdb;
		$table = self::t( 'submissions' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore
	}

	public static function insert_submission( $form, $entries, $meta ) {
		global $wpdb;
		$wpdb->insert(
			self::t( 'submissions' ),
			array(
				'form_id'     => (int) $form['id'],
				'form_title'  => $form['title'],
				'data'        => wp_json_encode( $entries, JSON_UNESCAPED_UNICODE ),
				'ip'          => $meta['ip'],
				'user_agent'  => $meta['user_agent'],
				'page_url'    => $meta['page_url'],
				'is_read'     => 0,
				'mail_status' => 'pending',
				'created_at'  => current_time( 'mysql' ),
			)
		);
		return (int) $wpdb->insert_id;
	}

	public static function update_submission( $id, $data ) {
		global $wpdb;
		$wpdb->update( self::t( 'submissions' ), $data, array( 'id' => $id ) );
	}

	public static function set_read( $ids, $read ) {
		global $wpdb;
		$ids = array_filter( array_map( 'absint', (array) $ids ) );
		if ( ! $ids ) {
			return;
		}
		$table        = self::t( 'submissions' );
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET is_read = %d WHERE id IN ({$placeholders})", array_merge( array( $read ? 1 : 0 ), $ids ) ) ); // phpcs:ignore
	}

	public static function delete_submissions( $ids ) {
		global $wpdb;
		$ids = array_filter( array_map( 'absint', (array) $ids ) );
		if ( ! $ids ) {
			return;
		}
		$table        = self::t( 'submissions' );
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE id IN ({$placeholders})", $ids ) ); // phpcs:ignore
	}

	public static function purge_old_submissions() {
		$days = (int) self::general_settings()['retention_days'];
		if ( $days < 1 ) {
			return;
		}
		global $wpdb;
		$table  = self::t( 'submissions' );
		$cutoff = wp_date( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) ); // phpcs:ignore
	}
}
