<?php
/**
 * Plugin Name:       Custom Contact Form
 * Plugin URI:        https://creosoft.in/
 * Description:       A powerful contact form plugin with a drag-free form builder, auto-generated shortcodes, SMTP configuration, designable HTML email templates, auto-reply and its own database tables.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Ashishya Barik
 * Author URI:        https://creosoft.in/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       custom-contact-form
 * Domain Path:       /languages
 *
 * Author Email:      ashishyaabarik@gmail.com
 * Author GitHub:     https://github.com/ashishya-barik
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CCF_VERSION', '1.0.0' );
define( 'CCF_DB_VERSION', '1.0.0' );
define( 'CCF_FILE', __FILE__ );
define( 'CCF_PATH', plugin_dir_path( __FILE__ ) );
define( 'CCF_URL', plugin_dir_url( __FILE__ ) );

define( 'CCF_AUTHOR_NAME', 'Ashishya Barik' );
define( 'CCF_AUTHOR_COMPANY_URL', 'https://creosoft.in/' );
define( 'CCF_AUTHOR_GITHUB', 'https://github.com/ashishya-barik' );
define( 'CCF_AUTHOR_PHONE', '+91 7377266338' );
define( 'CCF_AUTHOR_EMAIL', 'ashishyaabarik@gmail.com' );

require_once CCF_PATH . 'includes/class-ccf-crypto.php';
require_once CCF_PATH . 'includes/class-ccf-db.php';
require_once CCF_PATH . 'includes/class-ccf-template-library.php';
require_once CCF_PATH . 'includes/class-ccf-activator.php';
require_once CCF_PATH . 'includes/class-ccf-deactivator.php';
require_once CCF_PATH . 'includes/class-ccf-mailer.php';
require_once CCF_PATH . 'includes/class-ccf-frontend.php';
require_once CCF_PATH . 'includes/class-ccf-admin.php';

register_activation_hook( __FILE__, array( 'CCF_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'CCF_Deactivator', 'deactivate' ) );

add_action(
	'plugins_loaded',
	function () {
		load_plugin_textdomain( 'custom-contact-form', false, dirname( plugin_basename( CCF_FILE ) ) . '/languages' );

		CCF_Activator::maybe_upgrade();
		CCF_Mailer::init();
		CCF_Frontend::init();

		if ( is_admin() ) {
			CCF_Admin::init();
		}

		add_action( 'ccf_daily_cleanup', array( 'CCF_DB', 'purge_old_submissions' ) );
	}
);
