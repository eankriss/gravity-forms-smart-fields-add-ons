<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * International phone field with a configurable country selector.
 */
class GFSF_Field_Phone extends GFSF_Field_Base {
	public $type = 'gfsf_phone';

	/** @var string */
	public $gfsfPhoneCountryMode = 'all';

	/** @var string */
	public $gfsfPhoneDefaultCountry = 'us';

	/**
	 * @return string
	 */
	public function get_form_editor_field_title() {
		return esc_attr__( 'Smart Phone', 'gravity-forms-smart-fields' );
	}

	/**
	 * @return array
	 */
	public function get_form_editor_field_settings() {
		return array(
			'conditional_logic_field_setting',
			'prepopulate_field_setting',
			'error_message_setting',
			'label_setting',
			'gfsf_icon_setting',
			'gfsf_phone_country_setting',
			'label_placement_setting',
			'admin_label_setting',
			'size_setting',
			'rules_setting',
			'visibility_setting',
			'duplicate_setting',
			'default_value_setting',
			'placeholder_setting',
			'description_setting',
			'css_class_setting',
		);
	}

	/**
	 * @param array      $form  Form object.
	 * @param string     $value Current value.
	 * @param array|null $entry Entry object.
	 * @return string
	 */
	public function get_field_input( $form, $value = '', $entry = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$attrs       = $this->get_input_attributes( rgar( $form, 'id' ), 'tel' );
		$value       = is_scalar( $value ) ? (string) $value : '';
		$mode        = in_array( $this->gfsfPhoneCountryMode, array( 'all', 'single' ), true ) ? $this->gfsfPhoneCountryMode : 'all';
		$country_iso = strtolower( sanitize_key( (string) $this->gfsfPhoneDefaultCountry ) );
		$country     = GFSF_Country_Data::get_country( $country_iso );

		if ( ! $country ) {
			$country_iso = 'us';
			$country     = GFSF_Country_Data::get_country( 'us' );
		}

		$placeholder        = ! empty( $this->placeholder ) ? (string) $this->placeholder : '(201) 555-0123';
		$custom_placeholder = ! empty( $this->placeholder ) ? '1' : '0';
		$button_disabled    = $this->is_form_editor() || 'single' === $mode ? ' disabled="disabled"' : '';
		$icon_svg           = '<svg viewBox="0 0 24 24" focusable="false"><path d="M6.6 10.8c1.6 3.2 3.9 5.5 7.1 7.1l2.4-2.4c.3-.3.8-.4 1.2-.2 1.3.4 2.7.7 4.1.7.7 0 1.2.5 1.2 1.2V21c0 .7-.5 1.2-1.2 1.2C10.7 22.2 1.8 13.3 1.8 2.6c0-.7.5-1.2 1.2-1.2h3.9c.7 0 1.2.5 1.2 1.2 0 1.4.2 2.8.7 4.1.1.4 0 .9-.3 1.2l-1.9 1.9z"/></svg>';
		$icon_html          = $this->render_optional_icon( $icon_svg );
		$flag_html          = $this->get_flag_html( $country_iso );
		$normalized_value   = $this->normalize_phone_value( $value );

		return sprintf(
			'<div class="ginput_container gfsf-control gfsf-phone-control%1$s" data-gfsf-phone-control="1" data-country-mode="%2$s" data-default-country="%3$s">'
			. '%4$s'
			. '<button type="button" class="gfsf-country-button" aria-haspopup="listbox" aria-expanded="false" aria-label="%5$s"%6$s>'
			. '<span class="gfsf-country-flag" data-gfsf-country-flag="1" aria-hidden="true">%7$s</span>'
			. '<span class="gfsf-country-dial" data-gfsf-country-dial="1">+%8$s</span>'
			. '<span class="gfsf-country-chevron" aria-hidden="true"></span>'
			. '</button>'
			. '<input type="tel" id="%9$s" name="%17$s" value="" class="%10$s gfsf-input gfsf-phone-input" placeholder="%11$s" autocomplete="tel-national" inputmode="numeric" pattern="[0-9() .-]*" maxlength="24" data-gfsf-phone="1" data-custom-placeholder="%12$s"%13$s%14$s%15$s %16$s />'
			. '<input type="hidden" id="%9$s_value" value="%18$s" data-gfsf-phone-value="1" />'
			. '<span class="gfsf-control__status" aria-hidden="true"></span>'
			. '<div class="gfsf-country-dropdown" data-gfsf-country-dropdown="1" hidden></div>'
			. '</div>',
			$this->should_show_icon() ? ' gfsf-has-icon' : '',
			esc_attr( $mode ),
			esc_attr( $country_iso ),
			$icon_html,
			esc_attr__( 'Choose a phone country', 'gravity-forms-smart-fields' ),
			$button_disabled,
			$flag_html,
			esc_html( $country['dial'] ),
			esc_attr( $attrs['input_id'] ),
			esc_attr( $attrs['size'] ),
			esc_attr( $placeholder ),
			esc_attr( $custom_placeholder ),
			$attrs['disabled'],
			$attrs['required'],
			$attrs['invalid'],
			$this->get_tabindex(),
			esc_attr( $attrs['name'] ),
			esc_attr( $normalized_value )
		);
	}

	/**
	 * Validate the normalized international value.
	 *
	 * @param string $value Submitted value.
	 * @param array  $form  Form object.
	 * @return void
	 */
	public function validate( $value, $form ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$value = trim( (string) $value );
		if ( '' === $value && ! $this->isRequired ) {
			return;
		}

		$normalized = $this->normalize_phone_value( $value );
		$digits     = preg_replace( '/\D+/', '', $normalized );
		$length     = strlen( $digits );

		if ( $length < 7 || $length > 15 ) {
			$this->failed_validation  = true;
			$this->validation_message = $this->get_validation_message(
				esc_html__( 'Please enter a valid international phone number containing 7 to 15 digits.', 'gravity-forms-smart-fields' )
			);
			return;
		}

		$mode = in_array( $this->gfsfPhoneCountryMode, array( 'all', 'single' ), true ) ? $this->gfsfPhoneCountryMode : 'all';
		if ( 'single' === $mode ) {
			$country = GFSF_Country_Data::get_country( $this->gfsfPhoneDefaultCountry );
			if ( $country && 0 !== strpos( $digits, (string) $country['dial'] ) ) {
				$this->failed_validation  = true;
				$this->validation_message = $this->get_validation_message(
					sprintf(
						/* translators: %s is a country name. */
						esc_html__( 'Please enter a phone number for %s.', 'gravity-forms-smart-fields' ),
						esc_html( $country['name'] )
					)
				);
			}
		}
	}

	/**
	 * Sanitize before entry storage.
	 *
	 * @param string $value   Submitted value.
	 * @param int    $form_id Form ID.
	 * @return string
	 */
	public function sanitize_entry_value( $value, $form_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		return $this->normalize_phone_value( sanitize_text_field( (string) $value ) );
	}

	/**
	 * Convert an international or national value to E.164-like storage.
	 * National values use the field's configured default country as fallback.
	 *
	 * @param string $value Phone number.
	 * @return string
	 */
	private function normalize_phone_value( $value ) {
		$raw = trim( (string) $value );
		if ( '' === $raw ) {
			return '';
		}

		$digits = preg_replace( '/\D+/', '', $raw );
		if ( '' === $digits ) {
			return '';
		}

		if ( 0 === strpos( $raw, '+' ) ) {
			return '+' . $digits;
		}

		$country = GFSF_Country_Data::get_country( $this->gfsfPhoneDefaultCountry );
		if ( ! $country ) {
			$country = GFSF_Country_Data::get_country( 'us' );
		}

		$dial = $country ? (string) $country['dial'] : '1';

		// If the value already starts with the configured calling code and is longer
		// than a typical national number, treat it as an international value.
		if ( 0 === strpos( $digits, $dial ) && strlen( $digits ) > 10 ) {
			return '+' . $digits;
		}

		// Remove one local trunk prefix before adding the international calling code.
		if ( '0' === substr( $digits, 0, 1 ) ) {
			$digits = substr( $digits, 1 );
		}

		return '+' . $dial . $digits;
	}

	/**
	 * Build a Unicode flag using numeric entities so no image assets are required.
	 *
	 * @param string $iso2 ISO-2 country code.
	 * @return string
	 */
	private function get_flag_html( $iso2 ) {
		$iso2 = strtoupper( (string) $iso2 );
		if ( 2 !== strlen( $iso2 ) || ! ctype_alpha( $iso2 ) ) {
			return '&#x1F310;';
		}

		return sprintf(
			'&#x%X;&#x%X;',
			ord( $iso2[0] ) + 127397,
			ord( $iso2[1] ) + 127397
		);
	}

	/**
	 * Set sensible defaults when inserted into a form.
	 *
	 * @return string
	 */
	public function get_form_editor_inline_script_on_page_render() {
		$label = wp_json_encode( esc_html__( 'Phone', 'gravity-forms-smart-fields' ) );

		return "function SetDefaultValues_{$this->type}(field){field.label={$label};field.placeholder='';field.size='large';field.gfsfShowIcon=false;field.gfsfPhoneCountryMode='all';field.gfsfPhoneDefaultCountry='us';}";
	}
}
