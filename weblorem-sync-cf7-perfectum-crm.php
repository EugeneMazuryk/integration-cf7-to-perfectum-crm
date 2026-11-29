<?php
/*
Plugin Name: WebLorem Sync for Contact Form 7 with Perfectum CRM
Description: Synchronizes Contact Form 7 submissions with Perfectum CRM REST API. Includes admin panel for form configuration.
Author: Eugene Mazuryk <eugen.mazuryk@gmail.com>
Version: 4.1.4
Author URI: https://mazuryk-e.weblorem.com/
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: weblorem-sync-cf7-perfectum-crm
Domain Path: /languages
Requires at least: 5.0
Requires PHP: 7.4
Requires Plugins: contact-form-7
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WL_PERFECTUM_VERSION', '4.1.4' );
define( 'WL_PERFECTUM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WL_PERFECTUM_PLUGIN_FILE', __FILE__ );
define( 'WL_PERFECTUM_OPTION_SETTINGS', 'wl_perfectum_settings' );
define( 'WL_PERFECTUM_OPTION_FORMS', 'wl_perfectum_forms' );
define( 'WL_PERFECTUM_OPTION_LOG', 'wl_perfectum_log' );

// Load after all plugins, so it does not depend on the plugin load order.
add_action(
	'plugins_loaded',
	function () {
		if ( ! defined( 'WPCF7_VERSION' ) ) {
			return;
		}

		require_once WL_PERFECTUM_PLUGIN_DIR . 'includes/api.php';
		require_once WL_PERFECTUM_PLUGIN_DIR . 'includes/handler.php';
		require_once WL_PERFECTUM_PLUGIN_DIR . 'includes/admin.php';
	}
);
