<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs when the plugin is activated: creates every custom table the plugin
 * needs, seeds starter data and schedules the cleanup job.
 */
class CCF_Activator {

	public static function activate() {
		self::create_tables();
		self::seed();
		self::schedule();
		update_option( 'ccf_db_version', CCF_DB_VERSION );
	}

	/** Re-runs table creation when the plugin is updated. */
	public static function maybe_upgrade() {
		if ( get_option( 'ccf_db_version' ) !== CCF_DB_VERSION ) {
			self::create_tables();
			update_option( 'ccf_db_version', CCF_DB_VERSION );
		}
		self::schedule();
	}

	public static function schedule() {
		if ( ! wp_next_scheduled( 'ccf_daily_cleanup' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ccf_daily_cleanup' );
		}
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$forms   = CCF_DB::t( 'forms' );
		$tpls    = CCF_DB::t( 'templates' );
		$subs    = CCF_DB::t( 'submissions' );
		$sets    = CCF_DB::t( 'settings' );

		$sql_forms = "CREATE TABLE {$forms} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  title varchar(200) NOT NULL DEFAULT '',
  fields longtext NULL,
  settings longtext NULL,
  status varchar(20) NOT NULL DEFAULT 'active',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY status (status)
) {$charset};";

		$sql_tpls = "CREATE TABLE {$tpls} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(200) NOT NULL DEFAULT '',
  subject varchar(255) NOT NULL DEFAULT '',
  body longtext NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id)
) {$charset};";

		$sql_subs = "CREATE TABLE {$subs} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  form_id bigint(20) unsigned NOT NULL DEFAULT 0,
  form_title varchar(200) NOT NULL DEFAULT '',
  data longtext NULL,
  ip varchar(64) NOT NULL DEFAULT '',
  user_agent varchar(255) NOT NULL DEFAULT '',
  page_url text NULL,
  is_read tinyint(1) NOT NULL DEFAULT 0,
  mail_status varchar(20) NOT NULL DEFAULT 'pending',
  mail_error text NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY form_id (form_id),
  KEY is_read (is_read),
  KEY mail_status (mail_status),
  KEY created_at (created_at)
) {$charset};";

		$sql_sets = "CREATE TABLE {$sets} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  option_key varchar(100) NOT NULL,
  option_value longtext NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY option_key (option_key)
) {$charset};";

		dbDelta( $sql_forms );
		dbDelta( $sql_tpls );
		dbDelta( $sql_subs );
		dbDelta( $sql_sets );
	}

	/** Starter templates + one sample form, created only once. */
	private static function seed() {
		if ( get_option( 'ccf_seeded' ) ) {
			return;
		}

		$ids = array();
		foreach ( CCF_Template_Library::all() as $key => $tpl ) {
			$ids[ $key ] = CCF_DB::save_template( 0, $tpl['name'], $tpl['subject'], $tpl['body'] );
		}

		if ( 0 === CCF_DB::count_forms() ) {
			$fields = array(
				array( 'type' => 'text',     'name' => 'your_name',    'label' => 'Your Name',    'placeholder' => 'John Doe',          'required' => 1, 'options' => '', 'width' => 'half' ),
				array( 'type' => 'email',    'name' => 'your_email',   'label' => 'Your Email',   'placeholder' => 'you@example.com',   'required' => 1, 'options' => '', 'width' => 'half' ),
				array( 'type' => 'tel',      'name' => 'your_phone',   'label' => 'Phone',        'placeholder' => '+91 00000 00000',   'required' => 0, 'options' => '', 'width' => 'half' ),
				array( 'type' => 'text',     'name' => 'your_subject', 'label' => 'Subject',      'placeholder' => 'How can we help?',  'required' => 0, 'options' => '', 'width' => 'half' ),
				array( 'type' => 'textarea', 'name' => 'your_message', 'label' => 'Your Message', 'placeholder' => 'Write your message', 'required' => 1, 'options' => '', 'width' => 'full' ),
			);

			$settings                          = CCF_DB::default_form_settings();
			$settings['template_id']           = $ids['modern_admin'];
			$settings['autoreply_template_id'] = $ids['autoreply'];
			$settings['autoreply_email_field'] = 'your_email';
			$settings['reply_to_field']        = 'your_email';

			CCF_DB::save_form( 0, 'Contact Us', $fields, $settings, 'active' );
		}

		update_option( 'ccf_seeded', 1 );
	}
}
