<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes the one
 * option the plugin stores.
 *
 * @package Midheaven\AdvancedStylesForAmelia
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'advanced_styles_for_amelia_settings' );
