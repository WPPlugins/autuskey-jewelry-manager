<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package    Autuskey_Jewelry_Manager
 * @subpackage Autuskey_Jewelry_Manager/uninstall
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Clean up plugin data on uninstall
 *
 * Note: This will only run if the user has chosen to delete plugin data
 * Consider making this optional via settings
 */

// Remove plugin options.
delete_option( 'autuskey_jlm_metal_types' );
delete_option( 'autuskey_jlm_purity_options' );
delete_option( 'autuskey_jlm_making_charge_type' );
delete_option( 'autuskey_jlm_making_charge_value' );

// Clean transients.
delete_transient( 'autuskey_jlm_cache' );

// Note: We don't remove product meta data as that would be destructive.
// Product meta data is preserved even after plugin uninstall.
// Users can manually clean this if needed.
