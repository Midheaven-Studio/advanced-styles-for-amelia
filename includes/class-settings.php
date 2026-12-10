<?php
/**
 * Plugin settings: what can be configured, the defaults, and how saved values
 * are cleaned before they're stored.
 *
 * All settings live in a single option (an associative array) so the plugin
 * adds just one row to wp_options.
 *
 * @package Midheaven\AdvancedStylesForAmelia
 */

namespace Midheaven\AdvancedStylesForAmelia;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION_NAME = 'advanced_styles_for_amelia_settings';

	public const FIELD_TYPE_CHECKBOX  = 'checkbox';
	public const FIELD_TYPE_COLOUR    = 'colour';
	public const FIELD_TYPE_CSS_VALUE = 'css_value';
	public const FIELD_TYPE_PIXELS    = 'pixels';
	public const FIELD_TYPE_SELECT    = 'select';
	public const FIELD_TYPE_CSS_CODE  = 'css_code';

	/** @var array<string, mixed>|null Saved settings merged with defaults, cached per request. */
	private $cached_settings_with_defaults = null;

	/**
	 * Every configurable setting, grouped into the sections shown on the
	 * settings page. The settings page, the defaults and the sanitiser are
	 * all generated from this one list, so a new setting only needs adding
	 * here (plus wherever it's used).
	 *
	 * Field keys:
	 *   type          One of the FIELD_TYPE_* constants.
	 *   label         Shown next to the field.
	 *   description   Help text under the field (optional).
	 *   default       Value used until the user saves something else.
	 *   css_variable  Brand fields only: the --amx- token this field overrides.
	 *   placeholder   Brand fields only: what an empty field means (usually
	 *                 Amelia's own setting), shown greyed out.
	 *   choices       Select fields only: value => label.
	 *
	 * @return array<string, array{title: string, description: string, fields: array<string, array<string, mixed>>}>
	 */
	public function get_settings_sections(): array {
		$settings_sections = array(

			'forms_to_style'  => array(
				'title'       => __( 'Forms to style', 'advanced-styles-for-amelia' ),
				'description' => __( 'Only the stylesheets for the forms you tick are loaded.', 'advanced-styles-for-amelia' ),
				'fields'      => array(
					'style_step_booking_form'     => array(
						'type'    => self::FIELD_TYPE_CHECKBOX,
						'label'   => __( 'Step-by-step booking form', 'advanced-styles-for-amelia' ),
						'default' => true,
					),
					'style_events_calendar_form'  => array(
						'type'    => self::FIELD_TYPE_CHECKBOX,
						'label'   => __( 'Events calendar', 'advanced-styles-for-amelia' ),
						'default' => true,
					),
					'style_events_list_form'      => array(
						'type'        => self::FIELD_TYPE_CHECKBOX,
						'label'       => __( 'Events list', 'advanced-styles-for-amelia' ),
						'description' => __( 'Also loads the events calendar styles, because both use the same booking popup.', 'advanced-styles-for-amelia' ),
						'default'     => true,
					),
					'style_customer_panel'        => array(
						'type'    => self::FIELD_TYPE_CHECKBOX,
						'label'   => __( 'Customer panel', 'advanced-styles-for-amelia' ),
						'default' => true,
					),
					'load_styles_on_every_page'   => array(
						'type'        => self::FIELD_TYPE_CHECKBOX,
						'label'       => __( 'Load on every page', 'advanced-styles-for-amelia' ),
						'description' => __( 'By default the styles only load on pages that show an Amelia form. Tick this if a form ever appears unstyled, for example inside a page builder template.', 'advanced-styles-for-amelia' ),
						'default'     => false,
					),
				),
			),

			'brand'           => array(
				'title'       => __( 'Brand', 'advanced-styles-for-amelia' ),
				'description' => __( 'Colours and fonts follow Amelia → Customize until you fill a field in. Fill one in to override Amelia\'s setting everywhere, including the parts the customiser can\'t reach. Sizes and button shape here are added on top of the customiser.', 'advanced-styles-for-amelia' ),
				'fields'      => array(
					'colour_text'                 => array(
						'type'         => self::FIELD_TYPE_COLOUR,
						'label'        => __( 'Text', 'advanced-styles-for-amelia' ),
						'description'  => __( 'Main text on the form background.', 'advanced-styles-for-amelia' ),
						'css_variable' => '--amx-color-text',
						'placeholder'  => '',
						'default'      => '',
					),
					'colour_text_inverse'         => array(
						'type'         => self::FIELD_TYPE_COLOUR,
						'label'        => __( 'Text on dark areas', 'advanced-styles-for-amelia' ),
						'description'  => __( 'Sidebar headings.', 'advanced-styles-for-amelia' ),
						'css_variable' => '--amx-color-text-inverse',
						'placeholder'  => '',
						'default'      => '',
					),
					'colour_accent'               => array(
						'type'         => self::FIELD_TYPE_COLOUR,
						'label'        => __( 'Accent', 'advanced-styles-for-amelia' ),
						'description'  => __( 'Prices, availability, highlights and ticks.', 'advanced-styles-for-amelia' ),
						'css_variable' => '--amx-color-accent',
						'placeholder'  => '',
						'default'      => '',
					),
					'colour_surface'              => array(
						'type'         => self::FIELD_TYPE_COLOUR,
						'label'        => __( 'Popup and card background', 'advanced-styles-for-amelia' ),
						'description'  => __( 'Event popup, footer bar, appointment cards and popovers. Text here uses the Text colour above, so keep the two readable together.', 'advanced-styles-for-amelia' ),
						'css_variable' => '--amx-color-surface',
						'placeholder'  => '',
						'default'      => '',
					),
					'colour_surface_dark'         => array(
						'type'         => self::FIELD_TYPE_COLOUR,
						'label'        => __( 'Dark background', 'advanced-styles-for-amelia' ),
						'description'  => __( 'Cart icon, and calendar events when "Single colour for calendar events" is on.', 'advanced-styles-for-amelia' ),
						'css_variable' => '--amx-color-surface-dark',
						'placeholder'  => '',
						'default'      => '',
					),
					'colour_surface_darkest'      => array(
						'type'         => self::FIELD_TYPE_COLOUR,
						'label'        => __( 'Darkest background', 'advanced-styles-for-amelia' ),
						'description'  => __( 'Checkboxes and package price badges.', 'advanced-styles-for-amelia' ),
						'css_variable' => '--amx-color-surface-darkest',
						'placeholder'  => '',
						'default'      => '',
					),
					'button_background'           => array(
						'type'         => self::FIELD_TYPE_CSS_VALUE,
						'label'        => __( 'Button background', 'advanced-styles-for-amelia' ),
						'description'  => __( 'A colour, a gradient such as linear-gradient(135deg, #b87333, #e0a96d), or an image such as url("/wp-content/uploads/texture.jpg") center / cover. Empty uses Amelia\'s primary button colour.', 'advanced-styles-for-amelia' ),
						'css_variable' => '--amx-button-background',
						'placeholder'  => __( 'Amelia button colour', 'advanced-styles-for-amelia' ),
						'default'      => '',
					),
					'button_text_colour'          => array(
						'type'         => self::FIELD_TYPE_COLOUR,
						'label'        => __( 'Button text', 'advanced-styles-for-amelia' ),
						'css_variable' => '--amx-button-text-color',
						'placeholder'  => '',
						'default'      => '',
					),
					'button_text_transform'       => array(
						'type'         => self::FIELD_TYPE_SELECT,
						'label'        => __( 'Button lettering', 'advanced-styles-for-amelia' ),
						'css_variable' => '--amx-button-text-transform',
						'choices'      => array(
							''          => __( 'Stylesheet default (as typed)', 'advanced-styles-for-amelia' ),
							'none'      => __( 'As typed', 'advanced-styles-for-amelia' ),
							'uppercase' => __( 'ALL CAPS', 'advanced-styles-for-amelia' ),
						),
						'default'      => '',
					),
					'button_border_radius'        => array(
						'type'         => self::FIELD_TYPE_PIXELS,
						'label'        => __( 'Button corner rounding', 'advanced-styles-for-amelia' ),
						'description'  => __( 'In pixels. 0 for square corners.', 'advanced-styles-for-amelia' ),
						'css_variable' => '--amx-button-border-radius',
						'placeholder'  => '4',
						'default'      => '',
					),
					'container_border_radius'     => array(
						'type'         => self::FIELD_TYPE_PIXELS,
						'label'        => __( 'Form and popup corner rounding', 'advanced-styles-for-amelia' ),
						'description'  => __( 'In pixels.', 'advanced-styles-for-amelia' ),
						'css_variable' => '--amx-container-border-radius',
						'placeholder'  => '6',
						'default'      => '',
					),
					'font_heading'                => array(
						'type'         => self::FIELD_TYPE_CSS_VALUE,
						'label'        => __( 'Heading font', 'advanced-styles-for-amelia' ),
						'description'  => __( 'A font your site already loads, e.g. "Playfair Display", serif. Empty uses the font set in Amelia → Customize.', 'advanced-styles-for-amelia' ),
						'css_variable' => '--amx-font-heading',
						'placeholder'  => __( 'Amelia font', 'advanced-styles-for-amelia' ),
						'default'      => '',
					),
					'font_body'                   => array(
						'type'         => self::FIELD_TYPE_CSS_VALUE,
						'label'        => __( 'Body font', 'advanced-styles-for-amelia' ),
						'css_variable' => '--amx-font-body',
						'placeholder'  => __( 'Amelia font', 'advanced-styles-for-amelia' ),
						'default'      => '',
					),
					'font_person_name'            => array(
						'type'         => self::FIELD_TYPE_CSS_VALUE,
						'label'        => __( 'Font for people\'s names', 'advanced-styles-for-amelia' ),
						'description'  => __( 'Employee and event organiser names.', 'advanced-styles-for-amelia' ),
						'css_variable' => '--amx-font-person-name',
						'placeholder'  => __( 'Amelia font', 'advanced-styles-for-amelia' ),
						'default'      => '',
					),
				),
			),

			'layout_extras'   => array(
				'title'       => __( 'Layout extras', 'advanced-styles-for-amelia' ),
				'description' => __( 'Changes Amelia\'s customiser can\'t make.', 'advanced-styles-for-amelia' ),
				'fields'      => array(
					'hide_events_calendar_sidebar'         => array(
						'type'        => self::FIELD_TYPE_CHECKBOX,
						'label'       => __( 'Full-width events calendar', 'advanced-styles-for-amelia' ),
						'description' => __( 'Hides the events calendar sidebar so the calendar fills the space.', 'advanced-styles-for-amelia' ),
						'default'     => false,
					),
					'single_colour_calendar_events'        => array(
						'type'        => self::FIELD_TYPE_CHECKBOX,
						'label'       => __( 'Single colour for calendar events', 'advanced-styles-for-amelia' ),
						'description' => __( 'Every event on the calendar uses the Dark background colour with light text, instead of each event\'s own colour.', 'advanced-styles-for-amelia' ),
						'default'     => false,
					),
					'hide_events_calendar_month_arrows'    => array(
						'type'    => self::FIELD_TYPE_CHECKBOX,
						'label'   => __( 'Hide the previous/next month arrows on the events calendar', 'advanced-styles-for-amelia' ),
						'default' => false,
					),
					'hide_event_spaces_left'               => array(
						'type'    => self::FIELD_TYPE_CHECKBOX,
						'label'   => __( 'Hide how many places are left on events', 'advanced-styles-for-amelia' ),
						'default' => false,
					),
					'hide_event_popup_close_button'        => array(
						'type'        => self::FIELD_TYPE_CHECKBOX,
						'label'       => __( 'Hide the event popup close button', 'advanced-styles-for-amelia' ),
						'description' => __( 'Visitors can still close it by clicking outside it or pressing Esc.', 'advanced-styles-for-amelia' ),
						'default'     => false,
					),
					'fix_event_information_header_height'  => array(
						'type'        => self::FIELD_TYPE_CHECKBOX,
						'label'       => __( 'Fixed-height header on the event "Your information" step', 'advanced-styles-for-amelia' ),
						'description' => __( 'Stops the header jumping in size with tall display fonts.', 'advanced-styles-for-amelia' ),
						'default'     => false,
					),
					'hide_step_booking_congrats_image'     => array(
						'type'        => self::FIELD_TYPE_CHECKBOX,
						'label'       => __( 'Hide the illustration on the booking confirmation step', 'advanced-styles-for-amelia' ),
						'default'     => false,
					),
					'fix_customer_panel_dialog_heights'    => array(
						'type'        => self::FIELD_TYPE_CHECKBOX,
						'label'       => __( 'Fixed heights for the customer panel cancel and reschedule popups', 'advanced-styles-for-amelia' ),
						'description' => __( 'Use if larger fonts make these popups cut off their content.', 'advanced-styles-for-amelia' ),
						'default'     => false,
					),
				),
			),

			'custom_css'      => array(
				'title'       => __( 'Custom CSS', 'advanced-styles-for-amelia' ),
				'description' => __( 'Loaded last, so it overrides everything above. Any variable from the stylesheets can be set here, e.g. :root { --sb-footer-background: #000; }. See the comments in the plugin\'s assets/css folder for the full list.', 'advanced-styles-for-amelia' ),
				'fields'      => array(
					'custom_css_overrides' => array(
						'type'    => self::FIELD_TYPE_CSS_CODE,
						'label'   => __( 'Your CSS', 'advanced-styles-for-amelia' ),
						'default' => '',
					),
				),
			),
		);

		/**
		 * Filters the settings page sections and their fields. Add-ons such as
		 * a Pro version add their own sections or fields here. Their values
		 * are saved in the same option, sanitised by field type, and any field
		 * with a css_variable is written to the :root override block on the
		 * front end automatically.
		 *
		 * For a field type not listed in the FIELD_TYPE_* constants, also hook
		 * advanced_styles_for_amelia_sanitise_field and
		 * advanced_styles_for_amelia_render_field.
		 *
		 * @param array<string, array{title: string, description: string, fields: array<string, array<string, mixed>>}> $settings_sections
		 */
		return (array) apply_filters( 'advanced_styles_for_amelia_settings_sections', $settings_sections );
	}

	/**
	 * Flat list of every field, keyed by field ID.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function get_all_field_definitions(): array {
		$all_field_definitions = array();

		foreach ( $this->get_settings_sections() as $settings_section ) {
			$all_field_definitions += $settings_section['fields'];
		}

		return $all_field_definitions;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_default_values(): array {
		return array_map(
			static function ( array $field_definition ) {
				return $field_definition['default'];
			},
			$this->get_all_field_definitions()
		);
	}

	/**
	 * Saved settings, with defaults filled in for anything not yet saved.
	 *
	 * @return array<string, mixed>
	 */
	public function get_all_values(): array {
		if ( null === $this->cached_settings_with_defaults ) {
			$saved_settings = get_option( self::OPTION_NAME, array() );

			$this->cached_settings_with_defaults = array_merge(
				$this->get_default_values(),
				is_array( $saved_settings ) ? $saved_settings : array()
			);
		}

		return $this->cached_settings_with_defaults;
	}

	/**
	 * @return mixed
	 */
	public function get_value( string $field_id ) {
		$all_values = $this->get_all_values();

		return $all_values[ $field_id ] ?? null;
	}

	public function is_enabled( string $checkbox_field_id ): bool {
		return (bool) $this->get_value( $checkbox_field_id );
	}

	/**
	 * Cleans submitted values before they're saved. Registered as the
	 * sanitize_callback for the option.
	 *
	 * Every value ends up inside a <style> tag on the front end, so anything
	 * that could close a CSS rule or the tag itself is removed.
	 *
	 * @param mixed $submitted_values Raw values from the settings form.
	 * @return array<string, mixed>
	 */
	public function sanitise_submitted_values( $submitted_values ): array {
		$submitted_values = is_array( $submitted_values ) ? $submitted_values : array();
		$sanitised_values = array();

		foreach ( $this->get_all_field_definitions() as $field_id => $field_definition ) {
			$submitted_value = isset( $submitted_values[ $field_id ] ) ? wp_unslash( $submitted_values[ $field_id ] ) : null;

			switch ( $field_definition['type'] ) {
				case self::FIELD_TYPE_CHECKBOX:
					// Unticked checkboxes aren't submitted at all.
					$sanitised_values[ $field_id ] = ! empty( $submitted_value );
					break;

				case self::FIELD_TYPE_COLOUR:
					$sanitised_values[ $field_id ] = self::sanitise_colour( (string) $submitted_value );
					break;

				case self::FIELD_TYPE_CSS_VALUE:
					$sanitised_values[ $field_id ] = self::sanitise_single_css_value( (string) $submitted_value );
					break;

				case self::FIELD_TYPE_PIXELS:
					$trimmed_value                 = trim( (string) $submitted_value );
					$sanitised_values[ $field_id ] = ( '' === $trimmed_value || ! is_numeric( $trimmed_value ) )
						? ''
						: (string) max( 0, (int) $trimmed_value );
					break;

				case self::FIELD_TYPE_SELECT:
					$sanitised_values[ $field_id ] = array_key_exists( (string) $submitted_value, $field_definition['choices'] )
						? (string) $submitted_value
						: $field_definition['default'];
					break;

				case self::FIELD_TYPE_CSS_CODE:
					$sanitised_values[ $field_id ] = self::sanitise_css_code( (string) $submitted_value );
					break;

				default:
					/**
					 * Sanitises a field of a type added by an add-on. Without a
					 * callback the value is discarded, so nothing unchecked is
					 * ever saved.
					 *
					 * @param mixed                $sanitised_value  Default ''.
					 * @param mixed                $submitted_value  Raw submitted value.
					 * @param array<string, mixed> $field_definition
					 * @param string               $field_id
					 */
					$sanitised_values[ $field_id ] = apply_filters( 'advanced_styles_for_amelia_sanitise_field', '', $submitted_value, $field_definition, $field_id );
					break;
			}
		}

		$this->cached_settings_with_defaults = null;

		return $sanitised_values;
	}

	/*
	 * The sanitisers below are public so add-ons can reuse them for their
	 * own field types.
	 */

	/**
	 * Accepts hex colours and rgb()/rgba()/hsl()/hsla() values. Anything else
	 * is discarded, which means "use the stylesheet default".
	 */
	public static function sanitise_colour( string $submitted_colour ): string {
		$submitted_colour = trim( $submitted_colour );

		$hex_colour_pattern      = '/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i';
		$function_colour_pattern = '/^(?:rgb|rgba|hsl|hsla)\(\s*[0-9.,%\s\/deg]+\)$/i';

		if ( preg_match( $hex_colour_pattern, $submitted_colour ) || preg_match( $function_colour_pattern, $submitted_colour ) ) {
			return $submitted_colour;
		}

		return '';
	}

	/**
	 * For free-text values such as fonts, gradients and url() backgrounds.
	 * Removes characters that could end the declaration or the <style> tag.
	 */
	public static function sanitise_single_css_value( string $submitted_css_value ): string {
		$css_value_without_tags = wp_strip_all_tags( $submitted_css_value );
		$characters_that_could_break_out = array( ';', '{', '}', '<', '>', '\\' );

		return trim( str_replace( $characters_that_could_break_out, '', $css_value_without_tags ) );
	}

	/**
	 * For the custom CSS box. Full CSS is allowed, but HTML is stripped so the
	 * code can't close the <style> tag it's printed in.
	 */
	public static function sanitise_css_code( string $submitted_css_code ): string {
		$css_code_without_tags = wp_strip_all_tags( $submitted_css_code );

		return trim( str_ireplace( '</style', '', $css_code_without_tags ) );
	}
}
