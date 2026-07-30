<?php
/**
 * Plugin Name: Gravity Forms Smart Fields
 * Description: Adds modern Smart Phone, Date of Birth, and pre-checked Consent fields to Gravity Forms.
 * Version: 1.2.1
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Custom Development
 * Text Domain: gravity-forms-smart-fields
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GFSF_VERSION', '1.2.1' );
define( 'GFSF_FILE', __FILE__ );
define( 'GFSF_PATH', plugin_dir_path( __FILE__ ) );
define( 'GFSF_URL', plugin_dir_url( __FILE__ ) );

add_action( 'gform_loaded', array( 'GFSF_Bootstrap', 'load' ), 5 );
add_action( 'admin_notices', array( 'GFSF_Bootstrap', 'dependency_notice' ) );

final class GFSF_Bootstrap {
	/**
	 * Load the field classes after Gravity Forms is ready.
	 *
	 * @return void
	 */
	public static function load() {
		if ( ! class_exists( 'GF_Field' ) || ! class_exists( 'GF_Fields' ) ) {
			return;
		}

		require_once GFSF_PATH . 'includes/class-gfsf-country-data.php';
		require_once GFSF_PATH . 'includes/fields/class-gfsf-field-base.php';
		require_once GFSF_PATH . 'includes/fields/class-gfsf-field-phone.php';
		require_once GFSF_PATH . 'includes/fields/class-gfsf-field-dob.php';
		require_once GFSF_PATH . 'includes/fields/class-gfsf-field-consent.php';

		GF_Fields::register( new GFSF_Field_Phone() );
		GF_Fields::register( new GFSF_Field_DOB() );
		GF_Fields::register( new GFSF_Field_Consent() );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_frontend_assets' ), 20 );
		add_action( 'gform_enqueue_scripts', array( __CLASS__, 'enqueue_form_assets' ), 10, 2 );
		add_action( 'gform_field_standard_settings', array( __CLASS__, 'render_field_settings' ), 10, 2 );
		add_action( 'gform_editor_js', array( __CLASS__, 'render_editor_script' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_editor_assets' ) );
		add_filter( 'gform_tooltips', array( __CLASS__, 'add_tooltips' ) );
	}

	/**
	 * Load the runtime on frontend pages so dynamically inserted popup forms work.
	 *
	 * @return void
	 */
	public static function enqueue_frontend_assets() {
		if ( is_admin() ) {
			return;
		}

		// Elementor and other popup builders can inject a Gravity Form after the
		// initial page render. Loading the small runtime globally ensures the
		// fields also initialize in that dynamically inserted popup markup.
		self::enqueue_assets();
	}

	/**
	 * Enqueue assets when Gravity Forms renders a form normally.
	 *
	 * @param array $form    Gravity Forms form object.
	 * @param bool  $is_ajax Whether the form uses AJAX.
	 * @return void
	 */
	public static function enqueue_form_assets( $form, $is_ajax ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( empty( $form['fields'] ) || ! is_array( $form['fields'] ) ) {
			return;
		}

		$smart_types     = array( 'gfsf_phone', 'gfsf_dob', 'gfsf_consent' );
		$has_smart_field = false;

		foreach ( $form['fields'] as $field ) {
			if ( isset( $field->type ) && in_array( $field->type, $smart_types, true ) ) {
				$has_smart_field = true;
				break;
			}
		}

		if ( $has_smart_field ) {
			self::enqueue_assets();
		}
	}

	/**
	 * Register the shared frontend assets once.
	 *
	 * @return void
	 */
	private static function enqueue_assets() {
		wp_enqueue_style(
			'gfsf-smart-fields',
			GFSF_URL . 'assets/css/smart-fields.css',
			array(),
			GFSF_VERSION
		);

		wp_enqueue_script(
			'gfsf-smart-fields',
			GFSF_URL . 'assets/js/smart-fields.js',
			array(),
			GFSF_VERSION,
			true
		);

		static $localized = false;

		if ( ! $localized ) {
			wp_localize_script(
				'gfsf-smart-fields',
				'GFSFData',
				array(
					'countries' => GFSF_Country_Data::get_countries(),
					'i18n'      => array(
						'searchCountries' => __( 'Search countries', 'gravity-forms-smart-fields' ),
						'noCountries'     => __( 'No countries found.', 'gravity-forms-smart-fields' ),
						'chooseCountry'   => __( 'Choose a country', 'gravity-forms-smart-fields' ),
						'previous'        => __( 'Previous', 'gravity-forms-smart-fields' ),
						'next'            => __( 'Next', 'gravity-forms-smart-fields' ),
					),
				)
			);

			$localized = true;
		}
	}

	/**
	 * Load the field styling in the Gravity Forms form editor preview.
	 *
	 * @return void
	 */
	public static function enqueue_editor_assets() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'gf_edit_forms' !== $page ) {
			return;
		}

		wp_enqueue_style(
			'gfsf-smart-fields',
			GFSF_URL . 'assets/css/smart-fields.css',
			array(),
			GFSF_VERSION
		);
	}

	/**
	 * Add settings shared by the custom fields to the Gravity Forms editor.
	 *
	 * @param int $position Settings insertion position.
	 * @param int $form_id  Current form ID.
	 * @return void
	 */
	public static function render_field_settings( $position, $form_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( 25 === (int) $position ) {
			?>
			<li class="gfsf_icon_setting field_setting">
				<input type="checkbox" id="gfsf_show_icon" onclick="SetFieldProperty('gfsfShowIcon', this.checked);" />
				<label for="gfsf_show_icon" class="inline">
					<?php esc_html_e( 'Show a decorative icon on the left', 'gravity-forms-smart-fields' ); ?>
					<?php gform_tooltip( 'form_field_gfsf_show_icon' ); ?>
				</label>
			</li>
			<?php
		}

		if ( 50 === (int) $position ) {
			$countries = GFSF_Country_Data::get_countries();
			?>
			<li class="gfsf_phone_country_setting field_setting">
				<label for="gfsf_phone_country_mode" class="section_label">
					<?php esc_html_e( 'Phone country options', 'gravity-forms-smart-fields' ); ?>
					<?php gform_tooltip( 'form_field_gfsf_phone_country' ); ?>
				</label>
				<select id="gfsf_phone_country_mode" onchange="SetFieldProperty('gfsfPhoneCountryMode', this.value); GFSFUpdateCountrySettingVisibility();">
					<option value="all"><?php esc_html_e( 'All countries — show dropdown', 'gravity-forms-smart-fields' ); ?></option>
					<option value="single"><?php esc_html_e( 'One country only — hide dropdown', 'gravity-forms-smart-fields' ); ?></option>
				</select>
				<div id="gfsf_phone_default_country_wrap" style="margin-top:12px;">
					<label for="gfsf_phone_default_country">
						<?php esc_html_e( 'Default country', 'gravity-forms-smart-fields' ); ?>
					</label>
					<select id="gfsf_phone_default_country" onchange="SetFieldProperty('gfsfPhoneDefaultCountry', this.value);">
						<?php foreach ( $countries as $country ) : ?>
							<option value="<?php echo esc_attr( $country['iso2'] ); ?>">
								<?php echo esc_html( $country['name'] . ' (+' . $country['dial'] . ')' ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<p class="description" style="margin-top:8px;">
					<?php esc_html_e( 'United States is selected by default. Choose “One country only” to restrict the field to the selected country.', 'gravity-forms-smart-fields' ); ?>
				</p>
			</li>
			<?php
		}
	}

	/**
	 * Initialize and save custom field properties in the form editor.
	 *
	 * @return void
	 */
	public static function render_editor_script() {
		?>
		<script type="text/javascript">
			(function($) {
				'use strict';

				window.GFSFUpdateCountrySettingVisibility = function() {
					var mode = $('#gfsf_phone_country_mode').val() || 'all';
					$('#gfsf_phone_default_country_wrap').toggle(true);
					$('#gfsf_phone_default_country_wrap label').text(
						mode === 'single' ? <?php echo wp_json_encode( __( 'Allowed country', 'gravity-forms-smart-fields' ) ); ?> : <?php echo wp_json_encode( __( 'Default country', 'gravity-forms-smart-fields' ) ); ?>
					);
				};

				$(document).on('gform_load_field_settings', function(event, field) {
					var showIcon = typeof field.gfsfShowIcon === 'undefined' ? false : Boolean(field.gfsfShowIcon);
					$('#gfsf_show_icon').prop('checked', showIcon);

					if (field.type === 'gfsf_phone') {
						$('#gfsf_phone_country_mode').val(field.gfsfPhoneCountryMode || 'all');
						$('#gfsf_phone_default_country').val(field.gfsfPhoneDefaultCountry || 'us');
						window.GFSFUpdateCountrySettingVisibility();
					}
				});
			})(jQuery);
		</script>
		<?php
	}

	/**
	 * Add help text for custom settings.
	 *
	 * @param array $tooltips Existing tooltips.
	 * @return array
	 */
	public static function add_tooltips( $tooltips ) {
		$tooltips['form_field_gfsf_show_icon'] = '<h6>' . esc_html__( 'Left icon', 'gravity-forms-smart-fields' ) . '</h6>' . esc_html__( 'Adds a decorative icon at the far left of the field. Functional controls, such as the calendar button and country selector, remain visible.', 'gravity-forms-smart-fields' );
		$tooltips['form_field_gfsf_phone_country'] = '<h6>' . esc_html__( 'Phone country options', 'gravity-forms-smart-fields' ) . '</h6>' . esc_html__( 'Allow visitors to select from all countries, or lock the field to one configured country.', 'gravity-forms-smart-fields' );
		return $tooltips;
	}

	/**
	 * Display a dependency notice when Gravity Forms is not active.
	 *
	 * @return void
	 */
	public static function dependency_notice() {
		if ( class_exists( 'GFForms' ) ) {
			return;
		}

		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'Gravity Forms Smart Fields requires Gravity Forms to be installed and activated.', 'gravity-forms-smart-fields' );
		echo '</p></div>';
	}
}
