<?php
/*
Plugin Name: Integration CF7 to Perfectum CRM
Description: Synchronizes Contact Form 7 submissions with Perfectum CRM REST API. Includes admin panel for form configuration.
Author: Eugene Mazuryk <mazuryk.e@weblorem.com>
Version: 4.1.3
Author URI: https://mazuryk-e.weblorem.com/
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: integration-cf7-to-perfectum-crm
Domain Path: /languages
Requires at least: 5.0
Requires PHP: 7.4
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WPCF7_VERSION' ) ) {
	return;
}

define( 'WL_PERFECTUM_VERSION', '4.1.3' );
define( 'WL_PERFECTUM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WL_PERFECTUM_PLUGIN_FILE', __FILE__ );
define( 'WL_PERFECTUM_OPTION_SETTINGS', 'wl_perfectum_settings' );
define( 'WL_PERFECTUM_OPTION_FORMS', 'wl_perfectum_forms' );

/**
 * Load plugin text domain.
 *
 * Domain MUST match:
 *  - Text Domain header
 *  - all __() / esc_html_e() calls
 *  - language file name: integration-cf7-to-perfectum-crm-{locale}.mo
 */
add_action(
	'plugins_loaded',
	function () {
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Required for self-hosted installs.
		load_plugin_textdomain(
			'integration-cf7-to-perfectum-crm',
			false,
			dirname( plugin_basename( WL_PERFECTUM_PLUGIN_FILE ) ) . '/languages'
		);
	},
	1
);

require_once WL_PERFECTUM_PLUGIN_DIR . 'includes/api.php';
require_once WL_PERFECTUM_PLUGIN_DIR . 'includes/handler.php';
require_once WL_PERFECTUM_PLUGIN_DIR . 'includes/admin.php';
