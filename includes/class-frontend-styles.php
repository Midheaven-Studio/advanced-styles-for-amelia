<?php
/**
 * Loads the stylesheets on the front end, plus the inline CSS generated from
 * the settings page.
 *
 * WHEN THE STYLES LOAD
 * Two checks, so the styles reach every Amelia form without loading on pages
 * that don't need them:
 *
 *   1. Before the page renders, the current post is scanned for Amelia
 *      shortcodes, blocks or Elementor widgets. If found, the styles go in
 *      the <head> as normal.
 *   2. As a fallback, if an Amelia shortcode or block renders anywhere else
 *      (a theme builder template, a widget, a footer), the styles are added
 *      at that moment and WordPress prints them in the footer. Amelia mounts
 *      its forms with JavaScript after the page loads, so footer styles are
 *      in place before the form appears.
 *
 * "Load on every page" in the settings skips both checks.
 *
 * LOAD ORDER
 *   brand tokens → form stylesheets → add-on stylesheets → brand overrides
 *   from settings (inline, straight after the tokens) → layout extras,
 *   add-on CSS and custom CSS (inline, last).
 *
 * @package Midheaven\AdvancedStylesForAmelia
 */

namespace Midheaven\AdvancedStylesForAmelia;

defined( 'ABSPATH' ) || exit;

final class Frontend_Styles {

	private const BRAND_TOKENS_HANDLE    = 'advanced-styles-for-amelia-brand-tokens';
	private const FINAL_OVERRIDES_HANDLE = 'advanced-styles-for-amelia-overrides';

	/**
	 * Form stylesheets: handle suffix => [file name, settings that load it].
	 * A stylesheet loads if any of its settings is ticked.
	 */
	private const FORM_STYLESHEETS = array(
		'step-booking'    => array(
			'file_name'                => '01-amelia-step-booking.css',
			'enabled_by_setting_ids'   => array( 'style_step_booking_form' ),
		),
		'events-calendar' => array(
			'file_name'                => '02-amelia-events-calendar.css',
			// The events list uses the same booking popup as the calendar.
			'enabled_by_setting_ids'   => array( 'style_events_calendar_form', 'style_events_list_form' ),
		),
		'events-list'     => array(
			'file_name'                => '03-amelia-events-list.css',
			'enabled_by_setting_ids'   => array( 'style_events_list_form' ),
		),
		'customer-panel'  => array(
			'file_name'                => '04-amelia-customer-panel.css',
			'enabled_by_setting_ids'   => array( 'style_customer_panel' ),
		),
	);

	/**
	 * CSS for each "Layout extras" checkbox. These mirror the commented-out
	 * OPTIONAL EXTRAS blocks at the bottom of each stylesheet.
	 */
	private const LAYOUT_EXTRAS_CSS = array(
		'hide_events_calendar_sidebar'        => '.amelia-v2-booking #amelia-container .am-ecs__side{display:none!important}.amelia-v2-booking #amelia-container .am-ecs__main{width:100%!important}',
		'single_colour_calendar_events'       => '.amelia-v2-booking #amelia-container .am-ecs .am-evt-block{background:var(--ev-calendar-event-background,#1f2933)!important}.amelia-v2-booking #amelia-container .am-ecs .am-evt-time,.amelia-v2-booking #amelia-container .am-ecs .am-evt-text{color:var(--ev-calendar-event-text-color,#ffffff)!important}',
		'hide_events_calendar_month_arrows'   => '.amelia-v2-booking #amelia-container .am-button.am-button--small.is-icon-only{display:none!important}',
		'hide_event_spaces_left'              => '.amelia-v2-booking #amelia-container .am-ecs .am-evt-spots-left,.amelia-v2-booking #amelia-container .am-ec__info-capacity{display:none!important}',
		'hide_event_popup_close_button'       => '.amelia-v2-booking #amelia-container .am-button.am-button--plain{display:none!important}',
		'fix_event_information_header_height' => '.amelia-v2-booking #amelia-container .am-el__header-inner{height:80px!important}',
		'hide_step_booking_congrats_image'    => '.amelia-v2-booking #amelia-container .am-fs__congrats-main img{display:none!important}',
		'fix_customer_panel_dialog_heights'   => '.amelia-v2-booking #amelia-container .am-slide-popup__block-inner.am-position-center{height:180px!important;left:50%!important}.amelia-v2-booking #amelia-container .am-slide-popup__block-inner.am-position-center:has(div.am-csd__inner>div.am-csd__content>div.am-fs-dt__calendar){height:500px!important}',
	);

	/** @var Settings */
	private $plugin_settings;

	/** @var bool */
	private $styles_already_enqueued = false;

	public function __construct( Settings $plugin_settings ) {
		$this->plugin_settings = $plugin_settings;
	}

	public function register_hooks(): void {
		// Late priority so these come after most theme and plugin styles.
		// Amelia prints its own stylesheet later still, so the rules rely on
		// matching Amelia's specificity plus !important, not on load order.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles_if_page_needs_them' ), 100 );

		// Fallbacks for forms the page scan couldn't see.
		add_filter( 'do_shortcode_tag', array( $this, 'enqueue_styles_when_amelia_shortcode_renders' ), 10, 2 );
		add_filter( 'render_block', array( $this, 'enqueue_styles_when_amelia_block_renders' ), 10, 2 );
	}

	public function enqueue_styles_if_page_needs_them(): void {
		if ( $this->current_page_needs_styles() ) {
			$this->enqueue_styles();
		}
	}

	/**
	 * @param string|mixed $shortcode_output
	 * @return string|mixed Unchanged output.
	 */
	public function enqueue_styles_when_amelia_shortcode_renders( $shortcode_output, string $shortcode_tag ) {
		if ( 0 === strpos( $shortcode_tag, 'amelia' ) ) {
			$this->enqueue_styles();
		}

		return $shortcode_output;
	}

	/**
	 * @param string            $block_output
	 * @param array<string,mixed> $block
	 */
	public function enqueue_styles_when_amelia_block_renders( $block_output, $block ) {
		$block_name = is_array( $block ) && isset( $block['blockName'] ) ? (string) $block['blockName'] : '';

		if ( 0 === strpos( $block_name, 'amelia/' ) ) {
			$this->enqueue_styles();
		}

		return $block_output;
	}

	private function current_page_needs_styles(): bool {
		$page_needs_styles = $this->plugin_settings->is_enabled( 'load_styles_on_every_page' )
			|| $this->current_post_contains_amelia_form();

		/**
		 * Filters whether the Amelia styles load in the <head> of the current page.
		 * Return true to force them on (e.g. for a custom template), false to stop them.
		 *
		 * @param bool $page_needs_styles
		 */
		return (bool) apply_filters( 'advanced_styles_for_amelia_load_on_current_page', $page_needs_styles );
	}

	private function current_post_contains_amelia_form(): bool {
		if ( ! is_singular() ) {
			return false;
		}

		$current_post = get_post();

		if ( ! $current_post ) {
			return false;
		}

		$post_content = (string) $current_post->post_content;

		$has_amelia_shortcode = false !== strpos( $post_content, '[amelia' );
		$has_amelia_block     = false !== strpos( $post_content, '<!-- wp:amelia/' );

		// Elementor stores its layout in post meta rather than post_content.
		$elementor_layout_data = (string) get_post_meta( $current_post->ID, '_elementor_data', true );
		$has_amelia_elementor_widget = '' !== $elementor_layout_data && false !== stripos( $elementor_layout_data, 'amelia' );

		return $has_amelia_shortcode || $has_amelia_block || $has_amelia_elementor_widget;
	}

	/**
	 * Registers and enqueues everything. Safe to call more than once per
	 * request; only the first call does anything.
	 */
	private function enqueue_styles(): void {
		if ( $this->styles_already_enqueued ) {
			return;
		}

		$enabled_form_stylesheets = $this->get_enabled_form_stylesheets();

		if ( empty( $enabled_form_stylesheets ) ) {
			return;
		}

		$this->styles_already_enqueued = true;

		$stylesheets_folder_url = plugins_url( 'assets/css/', PLUGIN_MAIN_FILE );

		wp_enqueue_style(
			self::BRAND_TOKENS_HANDLE,
			$stylesheets_folder_url . '00-amelia-brand-tokens.css',
			array(),
			self::get_cache_busting_version( '00-amelia-brand-tokens.css' )
		);

		$brand_overrides_css = $this->build_brand_overrides_css();
		if ( '' !== $brand_overrides_css ) {
			wp_add_inline_style( self::BRAND_TOKENS_HANDLE, $brand_overrides_css );
		}

		$all_enqueued_handles = array( self::BRAND_TOKENS_HANDLE );

		foreach ( $enabled_form_stylesheets as $handle_suffix => $file_name ) {
			$stylesheet_handle = 'advanced-styles-for-amelia-' . $handle_suffix;

			wp_enqueue_style(
				$stylesheet_handle,
				$stylesheets_folder_url . $file_name,
				array( self::BRAND_TOKENS_HANDLE ),
				self::get_cache_busting_version( $file_name )
			);

			$all_enqueued_handles[] = $stylesheet_handle;
		}

		/**
		 * Filters extra stylesheets to load after the form stylesheets, e.g.
		 * from a Pro add-on. Each item: handle, src (full URL) and version.
		 * They load after the brand tokens, so they can use every variable.
		 *
		 * @param array<int, array{handle: string, src: string, version?: string}> $extra_stylesheets
		 * @param Settings $plugin_settings
		 */
		$extra_stylesheets = (array) apply_filters( 'advanced_styles_for_amelia_extra_stylesheets', array(), $this->plugin_settings );

		foreach ( $extra_stylesheets as $extra_stylesheet ) {
			if ( empty( $extra_stylesheet['handle'] ) || empty( $extra_stylesheet['src'] ) ) {
				continue;
			}

			wp_enqueue_style(
				(string) $extra_stylesheet['handle'],
				(string) $extra_stylesheet['src'],
				array( self::BRAND_TOKENS_HANDLE ),
				isset( $extra_stylesheet['version'] ) ? (string) $extra_stylesheet['version'] : PLUGIN_VERSION
			);

			$all_enqueued_handles[] = (string) $extra_stylesheet['handle'];
		}

		/**
		 * Filters CSS added after the layout extras and before the user's
		 * Custom CSS, so add-ons can generate CSS from their settings and the
		 * user's own CSS still wins.
		 *
		 * @param string   $extra_css
		 * @param Settings $plugin_settings
		 */
		$extra_css = (string) apply_filters( 'advanced_styles_for_amelia_extra_css', '', $this->plugin_settings );

		$final_overrides_css = $this->build_layout_extras_css() . $extra_css . $this->get_custom_css();

		if ( '' !== $final_overrides_css ) {
			// A handle with no file, used only to print inline CSS after
			// every stylesheet above.
			wp_register_style( self::FINAL_OVERRIDES_HANDLE, false, $all_enqueued_handles, PLUGIN_VERSION );
			wp_enqueue_style( self::FINAL_OVERRIDES_HANDLE );
			wp_add_inline_style( self::FINAL_OVERRIDES_HANDLE, $final_overrides_css );
		}

		/**
		 * Fires once the styles are enqueued, e.g. for an add-on to load fonts.
		 *
		 * @param string[] $all_enqueued_handles
		 * @param Settings $plugin_settings
		 */
		do_action( 'advanced_styles_for_amelia_styles_enqueued', $all_enqueued_handles, $this->plugin_settings );
	}

	/**
	 * Version string added to each stylesheet URL (?ver=...). Includes the
	 * file's last-modified time, so browsers and caches fetch the new file
	 * whenever it changes, even if the plugin version number hasn't.
	 */
	private static function get_cache_busting_version( string $stylesheet_file_name ): string {
		$stylesheet_path          = dirname( PLUGIN_MAIN_FILE ) . '/assets/css/' . $stylesheet_file_name;
		$stylesheet_last_modified = file_exists( $stylesheet_path ) ? (string) filemtime( $stylesheet_path ) : '';

		return '' === $stylesheet_last_modified ? PLUGIN_VERSION : PLUGIN_VERSION . '.' . $stylesheet_last_modified;
	}

	/**
	 * @return array<string, string> Handle suffix => file name, for every form stylesheet that should load.
	 */
	private function get_enabled_form_stylesheets(): array {
		$enabled_form_stylesheets = array();

		foreach ( self::FORM_STYLESHEETS as $handle_suffix => $stylesheet_details ) {
			foreach ( $stylesheet_details['enabled_by_setting_ids'] as $setting_id ) {
				if ( $this->plugin_settings->is_enabled( $setting_id ) ) {
					$enabled_form_stylesheets[ $handle_suffix ] = $stylesheet_details['file_name'];
					break;
				}
			}
		}

		return $enabled_form_stylesheets;
	}

	/**
	 * Turns the filled-in Brand fields into a :root block that overrides the
	 * matching --amx- tokens. Empty fields are skipped, so the stylesheet
	 * default stays in place.
	 */
	private function build_brand_overrides_css(): string {
		$css_variable_declarations = array();

		foreach ( $this->plugin_settings->get_all_field_definitions() as $field_id => $field_definition ) {
			if ( empty( $field_definition['css_variable'] ) ) {
				continue;
			}

			$saved_value = (string) $this->plugin_settings->get_value( $field_id );

			if ( '' === $saved_value ) {
				continue;
			}

			if ( Settings::FIELD_TYPE_PIXELS === $field_definition['type'] ) {
				$saved_value .= 'px';
			}

			$css_variable_declarations[] = $field_definition['css_variable'] . ':' . $saved_value . ';';
		}

		if ( empty( $css_variable_declarations ) ) {
			return '';
		}

		return ':root{' . implode( '', $css_variable_declarations ) . '}';
	}

	private function build_layout_extras_css(): string {
		$layout_extras_css = '';

		foreach ( self::LAYOUT_EXTRAS_CSS as $setting_id => $extra_css ) {
			if ( $this->plugin_settings->is_enabled( $setting_id ) ) {
				$layout_extras_css .= $extra_css;
			}
		}

		return $layout_extras_css;
	}

	private function get_custom_css(): string {
		return (string) $this->plugin_settings->get_value( 'custom_css_overrides' );
	}
}
