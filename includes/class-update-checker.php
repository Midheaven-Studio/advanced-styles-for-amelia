<?php
/**
 * One-click updates from Midheaven's update server (api.midheaven.co.uk),
 * the same server that updates Event Package Manager. The plugin is free,
 * so no licence key is involved.
 *
 * HOW IT HOOKS IN
 * The plugin header's "Update URI: https://api.midheaven.co.uk/..." tells
 * WordPress (5.8+) not to look for this plugin on wordpress.org, and to ask
 * the update_plugins_api.midheaven.co.uk filter instead. That filter calls
 * the server, and WordPress then lists and installs updates as normal on
 * the Plugins and Dashboard → Updates screens.
 *
 * WHAT IS SENT
 * The site's home URL and the installed plugin version, about twice a day
 * (cached for 12 hours). The server uses them to send the right update and
 * to count active installs. Return false from the
 * advanced_styles_for_amelia_check_for_updates filter to switch checks off.
 *
 * @package Midheaven\AdvancedStylesForAmelia
 */

namespace Midheaven\AdvancedStylesForAmelia;

defined( 'ABSPATH' ) || exit;

final class Update_Checker {

	private const UPDATE_SERVER_URL      = 'https://api.midheaven.co.uk/wp-json/midheaven/v1/free-plugin-update';
	private const UPDATE_SERVER_HOSTNAME = 'api.midheaven.co.uk';
	private const PLUGIN_SLUG            = 'advanced-styles-for-amelia';

	private const CACHED_UPDATE_DATA_KEY       = 'advanced_styles_for_amelia_update_data';
	private const CACHE_LIFETIME_AFTER_SUCCESS = 12 * HOUR_IN_SECONDS;
	// After a failed check, wait an hour rather than retrying on every page.
	private const CACHE_LIFETIME_AFTER_FAILURE = HOUR_IN_SECONDS;

	public function register_hooks(): void {
		/**
		 * Filters whether the plugin checks api.midheaven.co.uk for updates.
		 *
		 * @param bool $should_check_for_updates
		 */
		if ( ! apply_filters( 'advanced_styles_for_amelia_check_for_updates', true ) ) {
			return;
		}

		add_filter( 'update_plugins_' . self::UPDATE_SERVER_HOSTNAME, array( $this, 'provide_update_details' ), 10, 3 );
		add_filter( 'plugins_api', array( $this, 'provide_plugin_information' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'keep_installed_folder_name' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( $this, 'clear_cached_update_data' ) );
	}

	/**
	 * Tells WordPress about the latest version. WordPress compares the
	 * version itself and only offers an update when it's newer.
	 *
	 * @param array<string, mixed>|false $existing_update_details
	 * @param array<string, mixed>       $plugin_header_data
	 * @param string                     $plugin_file
	 * @return array<string, mixed>|false
	 */
	public function provide_update_details( $existing_update_details, $plugin_header_data, $plugin_file ) {
		if ( plugin_basename( PLUGIN_MAIN_FILE ) !== $plugin_file ) {
			return $existing_update_details;
		}

		$update_data = $this->get_update_data();

		if ( empty( $update_data['new_version'] ) ) {
			return $existing_update_details;
		}

		return array(
			'slug'         => self::PLUGIN_SLUG,
			'version'      => (string) $update_data['new_version'],
			'url'          => (string) ( $update_data['info_url'] ?? '' ),
			'package'      => (string) ( $update_data['download_url'] ?? '' ),
			'requires'     => (string) ( $update_data['requires'] ?? '' ),
			'requires_php' => (string) ( $update_data['requires_php'] ?? '' ),
			'tested'       => (string) ( $update_data['tested'] ?? '' ),
		);
	}

	/**
	 * Fills the "View details" popup on the Plugins screen.
	 *
	 * @param false|object|array<string, mixed> $existing_result
	 * @param string                            $requested_action
	 * @param object                            $request_arguments
	 * @return false|object|array<string, mixed>
	 */
	public function provide_plugin_information( $existing_result, $requested_action, $request_arguments ) {
		if ( 'plugin_information' !== $requested_action || ! isset( $request_arguments->slug ) || self::PLUGIN_SLUG !== $request_arguments->slug ) {
			return $existing_result;
		}

		$plugin_information = $this->request_from_update_server( 'plugin_info' );

		if ( empty( $plugin_information['name'] ) ) {
			return $existing_result;
		}

		return (object) array(
			'name'          => (string) $plugin_information['name'],
			'slug'          => self::PLUGIN_SLUG,
			'version'       => (string) ( $plugin_information['new_version'] ?? '' ),
			'author'        => esc_html( (string) ( $plugin_information['author'] ?? '' ) ),
			'homepage'      => esc_url_raw( (string) ( $plugin_information['homepage'] ?? '' ) ),
			'requires'      => (string) ( $plugin_information['requires'] ?? '' ),
			'requires_php'  => (string) ( $plugin_information['requires_php'] ?? '' ),
			'tested'        => (string) ( $plugin_information['tested'] ?? '' ),
			'download_link' => esc_url_raw( (string) ( $plugin_information['download_url'] ?? '' ) ),
			'sections'      => array(
				'description' => wp_kses_post( (string) ( $plugin_information['description'] ?? '' ) ),
				'changelog'   => wp_kses_post( (string) ( $plugin_information['changelog'] ?? '' ) ),
			),
		);
	}

	/**
	 * Keeps the plugin in the folder it's installed in when it updates.
	 *
	 * Release zips contain an "advanced-styles-for-amelia" folder, but a copy
	 * installed from GitHub's "Download ZIP" lives in a folder such as
	 * "advanced-styles-for-amelia-main". Without this, an update would move
	 * it to a new folder and WordPress would deactivate it.
	 *
	 * @param string|\WP_Error     $extracted_source_folder
	 * @param string               $remote_source_folder
	 * @param \WP_Upgrader         $upgrader
	 * @param array<string, mixed> $upgrade_details
	 * @return string|\WP_Error
	 */
	public function keep_installed_folder_name( $extracted_source_folder, $remote_source_folder, $upgrader, $upgrade_details = array() ) {
		global $wp_filesystem;

		if ( is_wp_error( $extracted_source_folder ) || ! $wp_filesystem ) {
			return $extracted_source_folder;
		}

		$plugin_being_updated = $upgrade_details['plugin'] ?? '';

		if ( plugin_basename( PLUGIN_MAIN_FILE ) !== $plugin_being_updated ) {
			return $extracted_source_folder;
		}

		$installed_folder_name   = dirname( $plugin_being_updated );
		$extracted_folder_name   = basename( untrailingslashit( $extracted_source_folder ) );

		if ( $installed_folder_name === $extracted_folder_name || '.' === $installed_folder_name ) {
			return $extracted_source_folder;
		}

		$renamed_source_folder = trailingslashit( trailingslashit( $remote_source_folder ) . $installed_folder_name );

		if ( $wp_filesystem->move( $extracted_source_folder, $renamed_source_folder, true ) ) {
			return $renamed_source_folder;
		}

		return $extracted_source_folder;
	}

	public function clear_cached_update_data(): void {
		delete_site_transient( self::CACHED_UPDATE_DATA_KEY );
	}

	/**
	 * Latest-version details, from the 12-hour cache where possible.
	 * "Check again" on Dashboard → Updates skips the cache.
	 *
	 * @return array<string, mixed>
	 */
	private function get_update_data(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flag set by WordPress core's own link.
		$is_forced_check = is_admin() && isset( $_GET['force-check'] );

		$cached_update_data = $is_forced_check ? false : get_site_transient( self::CACHED_UPDATE_DATA_KEY );

		if ( is_array( $cached_update_data ) ) {
			return $cached_update_data;
		}

		$update_data = $this->request_from_update_server( 'check_update' );

		set_site_transient(
			self::CACHED_UPDATE_DATA_KEY,
			$update_data,
			empty( $update_data ) ? self::CACHE_LIFETIME_AFTER_FAILURE : self::CACHE_LIFETIME_AFTER_SUCCESS
		);

		return $update_data;
	}

	/**
	 * @return array<string, mixed> The decoded response, or an empty array if the request failed.
	 */
	private function request_from_update_server( string $requested_action ): array {
		$server_response = wp_remote_post(
			self::UPDATE_SERVER_URL,
			array(
				'timeout' => 10,
				'body'    => array(
					'action'          => $requested_action,
					'plugin_slug'     => self::PLUGIN_SLUG,
					'current_version' => PLUGIN_VERSION,
					'site_url'        => home_url(),
				),
			)
		);

		if ( is_wp_error( $server_response ) || 200 !== wp_remote_retrieve_response_code( $server_response ) ) {
			return array();
		}

		$decoded_response = json_decode( wp_remote_retrieve_body( $server_response ), true );

		return is_array( $decoded_response ) ? $decoded_response : array();
	}
}
