<?php
/**
 * Removes plugin data on uninstall.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wl_perfectum_settings' );
delete_option( 'wl_perfectum_forms' );
delete_option( 'wl_perfectum_log' );
