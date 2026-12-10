<?php
/**
 * The settings page at Settings → Amelia Styles.
 *
 * Built with the WordPress Settings API. Sections and fields come from
 * Settings::get_settings_sections(), so this class only handles rendering.
 *
 * @package Midheaven\AdvancedStylesForAmelia
 */

namespace Midheaven\AdvancedStylesForAmelia;

defined( 'ABSPATH' ) || exit;

final class Admin_Settings_Page {

	private const PAGE_SLUG          = 'advanced-styles-for-amelia';
	private const SETTINGS_GROUP     = 'advanced_styles_for_amelia';
	private const REQUIRED_CAPABILITY = 'manage_options';
	private const MIDHEAVEN_URL      = 'https://midheaven.co.uk';

	/** @var Settings */
	private $plugin_settings;

	/** @var string Hook suffix WordPress assigns to the page, used to load assets only there. */
	private $settings_page_hook_suffix = '';

	public function __construct( Settings $plugin_settings ) {
		$this->plugin_settings = $plugin_settings;
	}

	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'add_settings_page_to_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings_sections_and_fields' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_settings_page_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PLUGIN_MAIN_FILE ), array( $this, 'add_settings_link_to_plugins_list' ) );
	}

	public function add_settings_page_to_menu(): void {
		$this->settings_page_hook_suffix = (string) add_options_page(
			__( 'Advanced Styles for Amelia', 'advanced-styles-for-amelia' ),
			__( 'Amelia Styles', 'advanced-styles-for-amelia' ),
			self::REQUIRED_CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	public function register_settings_sections_and_fields(): void {
		register_setting(
			self::SETTINGS_GROUP,
			Settings::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this->plugin_settings, 'sanitise_submitted_values' ),
				'default'           => $this->plugin_settings->get_default_values(),
			)
		);

		foreach ( $this->plugin_settings->get_settings_sections() as $section_id => $settings_section ) {
			$section_description = $settings_section['description'];

			add_settings_section(
				$section_id,
				$settings_section['title'],
				static function () use ( $section_description ): void {
					echo '<p>' . esc_html( $section_description ) . '</p>';
				},
				self::PAGE_SLUG
			);

			foreach ( $settings_section['fields'] as $field_id => $field_definition ) {
				add_settings_field(
					$field_id,
					$field_definition['label'],
					array( $this, 'render_field' ),
					self::PAGE_SLUG,
					$section_id,
					array(
						'field_id'         => $field_id,
						'field_definition' => $field_definition,
						'label_for'        => $this->get_field_html_id( $field_id ),
					)
				);
			}
		}
	}

	public function enqueue_settings_page_assets( string $current_admin_hook_suffix ): void {
		if ( $current_admin_hook_suffix !== $this->settings_page_hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style(
			'advanced-styles-for-amelia-admin',
			plugins_url( 'assets/admin/settings-page.css', PLUGIN_MAIN_FILE ),
			array(),
			PLUGIN_VERSION
		);
		wp_enqueue_script(
			'advanced-styles-for-amelia-admin',
			plugins_url( 'assets/admin/settings-page.js', PLUGIN_MAIN_FILE ),
			array( 'jquery', 'wp-color-picker' ),
			PLUGIN_VERSION,
			true
		);
	}

	/**
	 * @param array<int|string, string> $existing_action_links
	 * @return array<int|string, string>
	 */
	public function add_settings_link_to_plugins_list( array $existing_action_links ): array {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=' . self::PAGE_SLUG ) ),
			esc_html__( 'Settings', 'advanced-styles-for-amelia' )
		);

		array_unshift( $existing_action_links, $settings_link );

		return $existing_action_links;
	}

	public function render_settings_page(): void {
		if ( ! current_user_can( self::REQUIRED_CAPABILITY ) ) {
			return;
		}
		?>
		<div class="wrap advanced-styles-for-amelia-settings">
			<h1><?php esc_html_e( 'Advanced Styles for Amelia', 'advanced-styles-for-amelia' ); ?></h1>

			<div class="advanced-styles-for-amelia-settings__layout">
				<form method="post" action="options.php" class="advanced-styles-for-amelia-settings__form">
					<?php
					settings_fields( self::SETTINGS_GROUP );
					do_settings_sections( self::PAGE_SLUG );
					submit_button();
					?>
				</form>

				<aside class="advanced-styles-for-amelia-settings__sidebar">
					<?php
					/**
					 * Fires at the top of the settings page sidebar, e.g. for a
					 * Pro add-on's licence box.
					 */
					do_action( 'advanced_styles_for_amelia_settings_sidebar' );

					/**
					 * Filters whether to show the "More for Amelia" card. A Pro
					 * add-on can turn it off.
					 *
					 * @param bool $show_more_for_amelia_card
					 */
					if ( apply_filters( 'advanced_styles_for_amelia_show_more_for_amelia_card', true ) ) :
						?>
					<div class="advanced-styles-for-amelia-settings__card">
						<h2><?php esc_html_e( 'More for Amelia', 'advanced-styles-for-amelia' ); ?></h2>
						<p><?php esc_html_e( 'Made by Midheaven, a small studio building add-ons that extend Amelia, such as Event Package Manager for selling bundles of event places.', 'advanced-styles-for-amelia' ); ?></p>
						<p>
							<a href="<?php echo esc_url( self::MIDHEAVEN_URL ); ?>" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'See our Amelia add-ons', 'advanced-styles-for-amelia' ); ?>
							</a>
						</p>
					</div>

					<?php endif; ?>

					<div class="advanced-styles-for-amelia-settings__card">
						<h2><?php esc_html_e( 'Found a part you can\'t style?', 'advanced-styles-for-amelia' ); ?></h2>
						<p><?php esc_html_e( 'Open an issue or a pull request on GitHub and we\'ll add it.', 'advanced-styles-for-amelia' ); ?></p>
						<p>
							<a href="https://github.com/Midheaven-Studio/advanced-styles-for-amelia" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'View on GitHub', 'advanced-styles-for-amelia' ); ?>
							</a>
						</p>
					</div>
				</aside>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders one field. Callback for add_settings_field().
	 *
	 * @param array{field_id: string, field_definition: array<string, mixed>} $field_arguments
	 */
	public function render_field( array $field_arguments ): void {
		$field_id         = $field_arguments['field_id'];
		$field_definition = $field_arguments['field_definition'];
		$saved_value      = $this->plugin_settings->get_value( $field_id );
		$field_html_id    = $this->get_field_html_id( $field_id );
		$field_html_name  = Settings::OPTION_NAME . '[' . $field_id . ']';
		$placeholder      = $field_definition['placeholder'] ?? '';

		switch ( $field_definition['type'] ) {
			case Settings::FIELD_TYPE_CHECKBOX:
				printf(
					'<input type="checkbox" id="%s" name="%s" value="1" %s />',
					esc_attr( $field_html_id ),
					esc_attr( $field_html_name ),
					checked( (bool) $saved_value, true, false )
				);
				break;

			case Settings::FIELD_TYPE_COLOUR:
				// data-default-color gives the picker a "Default" button that
				// resets to the stylesheet's colour. "Clear" empties the field,
				// which also means "use the default".
				printf(
					'<input type="text" id="%s" name="%s" value="%s" class="advanced-styles-for-amelia-colour-field" data-default-color="%s" />',
					esc_attr( $field_html_id ),
					esc_attr( $field_html_name ),
					esc_attr( (string) $saved_value ),
					esc_attr( $placeholder )
				);
				break;

			case Settings::FIELD_TYPE_CSS_VALUE:
				printf(
					'<input type="text" id="%s" name="%s" value="%s" placeholder="%s" class="regular-text code" />',
					esc_attr( $field_html_id ),
					esc_attr( $field_html_name ),
					esc_attr( (string) $saved_value ),
					esc_attr( $placeholder )
				);
				break;

			case Settings::FIELD_TYPE_PIXELS:
				printf(
					'<input type="number" min="0" step="1" id="%s" name="%s" value="%s" placeholder="%s" class="small-text" /> px',
					esc_attr( $field_html_id ),
					esc_attr( $field_html_name ),
					esc_attr( (string) $saved_value ),
					esc_attr( $placeholder )
				);
				break;

			case Settings::FIELD_TYPE_SELECT:
				printf( '<select id="%s" name="%s">', esc_attr( $field_html_id ), esc_attr( $field_html_name ) );
				foreach ( $field_definition['choices'] as $choice_value => $choice_label ) {
					printf(
						'<option value="%s" %s>%s</option>',
						esc_attr( (string) $choice_value ),
						selected( (string) $saved_value, (string) $choice_value, false ),
						esc_html( $choice_label )
					);
				}
				echo '</select>';
				break;

			case Settings::FIELD_TYPE_CSS_CODE:
				printf(
					'<textarea id="%s" name="%s" rows="12" class="large-text code" spellcheck="false">%s</textarea>',
					esc_attr( $field_html_id ),
					esc_attr( $field_html_name ),
					esc_textarea( (string) $saved_value )
				);
				break;

			default:
				/**
				 * Renders a field of a type added by an add-on.
				 *
				 * @param string               $field_id
				 * @param array<string, mixed> $field_definition
				 * @param mixed                $saved_value
				 * @param string               $field_html_name  Use as the input's name attribute.
				 * @param string               $field_html_id    Use as the input's id attribute.
				 */
				do_action( 'advanced_styles_for_amelia_render_field', $field_id, $field_definition, $saved_value, $field_html_name, $field_html_id );
				break;
		}

		if ( ! empty( $field_definition['description'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $field_definition['description'] ) );
		}
	}

	private function get_field_html_id( string $field_id ): string {
		return 'advanced-styles-for-amelia-' . str_replace( '_', '-', $field_id );
	}
}
