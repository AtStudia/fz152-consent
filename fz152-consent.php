<?php
/**
 * Plugin Name:       Согласие 152-ФЗ
 * Description:       Баннер согласия на использование cookie и Яндекс.Метрики и обязательное согласие на обработку персональных данных в формах.
 * Version:           1.2.21
 * Update URI:        https://github.com/AtStudia/fz152-consent
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            АТ студия
 * Author URI:        https://atstudia.ru/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       fz152-consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FZ152_VERSION', '1.2.21' );
define( 'FZ152_FILE', __FILE__ );
define( 'FZ152_DIR', plugin_dir_path( __FILE__ ) );
define( 'FZ152_URL', plugin_dir_url( __FILE__ ) );

require_once FZ152_DIR . 'includes/class-fz152-settings.php';
require_once FZ152_DIR . 'includes/class-fz152-text.php';
require_once FZ152_DIR . 'includes/class-fz152-documents.php';
require_once FZ152_DIR . 'includes/class-fz152-admin.php';
require_once FZ152_DIR . 'includes/class-fz152-frontend.php';
require_once FZ152_DIR . 'includes/class-fz152-blocker.php';
require_once FZ152_DIR . 'includes/class-fz152-forms.php';
require_once FZ152_DIR . 'includes/class-fz152-updater.php';

/**
 * Bootstraps the plugin.
 */
function fz152_init() {
	FZ152_Documents::maybe_upgrade_templates();
	FZ152_Settings::maybe_upgrade_data_categories();
	FZ152_Settings::maybe_upgrade_form_text();
	FZ152_Settings::maybe_upgrade_footer_text();
	FZ152_Settings::maybe_upgrade_banner_defaults();
	FZ152_Text::init();
	FZ152_Forms::init();
	FZ152_Updater::init();

	if ( is_admin() ) {
		FZ152_Admin::init();
	} else {
		FZ152_Frontend::init();
		FZ152_Blocker::init();
	}
}
add_action( 'plugins_loaded', 'fz152_init' );
register_activation_hook( __FILE__, array( 'FZ152_Documents', 'activate' ) );
