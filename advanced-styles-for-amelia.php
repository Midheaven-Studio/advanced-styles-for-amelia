<?php
/**
 * Plugin Name:       Advanced Styles for Amelia
 * Plugin URI:        https://github.com/Midheaven-Studio/advanced-styles-for-amelia
 * Description:       Style every part of the Amelia booking forms, not just the parts Amelia's customiser covers. Brand colours, fonts, buttons and extra layout options for the step booking form, events calendar, events list and customer panel.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Midheaven
 * Author URI:        https://midheaven.co.uk
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       advanced-styles-for-amelia
 * Domain Path:       /languages
 * Update URI:        https://api.midheaven.co.uk/advanced-styles-for-amelia
 *
 * RELEASING AN UPDATE - CHECKLIST
 * 1. Update 'Version:' above, PLUGIN_VERSION below, and 'Stable tag' and
 *    the changelog in readme.txt.
 * 2. Build the zip from the release commit:
 *    git archive --format=zip --prefix=advanced-styles-for-amelia/ -o advanced-styles-for-amelia-{version}.zip HEAD
 * 3. On the licence server, update latest_version and changelog in
 *    FREE_PLUGINS (includes/class-free-plugin-updates.php), upload the zip
 *    to the downloads folder on api.midheaven.co.uk, and deploy.
 * 4. Attach the same zip to a GitHub release.
 *
 * Advanced Styles for Amelia is an independent add-on and is not affiliated
 * with or endorsed by the makers of Amelia.
 */

namespace Midheaven\AdvancedStylesForAmelia;

defined( 'ABSPATH' ) || exit;

const PLUGIN_VERSION   = '1.0.0';
const PLUGIN_MAIN_FILE = __FILE__;
const TEXT_DOMAIN      = 'advanced-styles-for-amelia';

require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-frontend-styles.php';
require_once __DIR__ . '/includes/class-admin-settings-page.php';
require_once __DIR__ . '/includes/class-update-checker.php';

/**
 * Boots the plugin on `init`. Translations must not load earlier than this
 * (WordPress 6.7+ warns if they do), and every hook registered below fires
 * after `init`.
 */
function start_plugin(): void {
	load_plugin_textdomain( TEXT_DOMAIN, false, dirname( plugin_basename( PLUGIN_MAIN_FILE ) ) . '/languages' );

	$plugin_settings = new Settings();

	( new Frontend_Styles( $plugin_settings ) )->register_hooks();

	// Outside is_admin(): WordPress also checks for updates from cron.
	( new Update_Checker() )->register_hooks();

	if ( is_admin() ) {
		( new Admin_Settings_Page( $plugin_settings ) )->register_hooks();
	}

	/**
	 * Fires once the plugin has loaded. Add-ons such as a Pro version hook
	 * in here to know the free plugin is active, and which version
	 * (Midheaven\AdvancedStylesForAmelia\PLUGIN_VERSION).
	 *
	 * @param Settings $plugin_settings
	 */
	do_action( 'advanced_styles_for_amelia_loaded', $plugin_settings );
}

add_action( 'init', __NAMESPACE__ . '\\start_plugin' );
