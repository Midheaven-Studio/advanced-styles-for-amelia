<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes the
 * plugin's settings and its cached update details.
 *
 * @package Midheaven\AdvancedStylesForAmelia
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'advanced_styles_for_amelia_settings' );
delete_site_transient( 'advanced_styles_for_amelia_update_data' );
