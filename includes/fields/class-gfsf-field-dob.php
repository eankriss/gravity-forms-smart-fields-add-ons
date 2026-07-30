<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Date of Birth field with a custom month/year drill-down calendar.
 */
class GFSF_Field_DOB extends GFSF_Field_Base {
	public $type = 'gfsf_dob';

	/**
	 * @return string
	 */
	public function get_form_editor_field_title() {
		return esc_attr__( 'Date of Birth', 'gravity-forms-smart-fields' );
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
			'label_placement_setting',
			'admin_label_setting',
			'size_setting',
			'rules_setting',
			'visibility_setting',
			'duplicate_setting',
			'default_value_setting',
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
		$attrs = $this->get_input_attributes( rgar( $form, 'id' ), 'text' );
		$value = is_scalar( $value ) ? (string) $value : '';

		$today_object = new DateTimeImmutable( 'now', wp_timezone() );
		$today        = $today_object->format( 'Y-m-d' );
		$min_date     = $today_object->modify( '-125 years' )->format( 'Y-m-d' );
		$display      = $this->format_date_for_display( $value );
		$button_state = $this->is_form_editor() ? ' disabled="disabled"' : '';
		$icon_svg     = '<svg viewBox="0 0 24 24" focusable="false"><path d="M19 4h-1V2h-2v2H8V2H6v2H5c-1.7 0-3 1.3-3 3v12c0 1.7 1.3 3 3 3h14c1.7 0 3-1.3 3-3V7c0-1.7-1.3-3-3-3zm1 15c0 .6-.4 1-1 1H5c-.6 0-1-.4-1-1v-8h16v8zm0-10H4V7c0-.6.4-1 1-1h1v2h2V6h8v2h2V6h1c.6 0 1 .4 1 1v2z"/></svg>';
		$icon_html    = $this->render_optional_icon( $icon_svg );
		$calendar_svg = '<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M7 2v2H5a3 3 0 0 0-3 3v12a3 3 0 0 0 3 3h14a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3h-2V2h-2v2H9V2H7Zm12 7H5V7a1 1 0 0 1 1-1h1v2h2V6h6v2h2V6h1a1 1 0 0 1 1 1v2Zm0 2v8a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-8h14Z"/></svg>';

		return sprintf(
			'<div class="ginput_container gfsf-control gfsf-dob-control%1$s" data-gfsf-dob-control="1" data-min-date="%2$s" data-max-date="%3$s">'
			. '%4$s'
			. '<input type="text" id="%5$s" name="%12$s" value="%6$s" class="%7$s gfsf-input gfsf-dob-input" placeholder="MM/DD/YYYY" inputmode="numeric" pattern="[0-9/]*" autocomplete="bday" maxlength="10" data-gfsf-dob="1"%8$s%9$s%10$s %11$s />'
			. '<input type="hidden" id="%5$s_value" value="%13$s" data-gfsf-dob-value="1" />'
			. '<button type="button" class="gfsf-calendar-trigger" aria-label="%14$s" aria-expanded="false"%15$s>%16$s</button>'
			. '<div class="gfsf-datepicker" data-gfsf-datepicker="1" role="dialog" aria-modal="false" aria-label="%17$s" hidden></div>'
			. '</div>',
			$this->should_show_icon() ? ' gfsf-has-icon' : '',
			esc_attr( $min_date ),
			esc_attr( $today ),
			$icon_html,
			esc_attr( $attrs['input_id'] ),
			esc_attr( $display ),
			esc_attr( $attrs['size'] ),
			$attrs['disabled'],
			$attrs['required'],
			$attrs['invalid'],
			$this->get_tabindex(),
			esc_attr( $attrs['name'] ),
			esc_attr( $this->normalize_date( $value ) ),
			esc_attr__( 'Open date of birth calendar', 'gravity-forms-smart-fields' ),
			$button_state,
			$calendar_svg,
			esc_attr__( 'Choose a date of birth', 'gravity-forms-smart-fields' )
		);
	}

	/**
	 * Ensure the DOB is a valid, non-future date within a realistic range.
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

		$value = $this->normalize_date( $value );
		$date  = DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
		$valid = $date && $date->format( 'Y-m-d' ) === $value;

		if ( ! $valid ) {
			$this->failed_validation  = true;
			$this->validation_message = $this->get_validation_message(
				esc_html__( 'Please enter a valid date of birth in MM/DD/YYYY format.', 'gravity-forms-smart-fields' )
			);
			return;
		}

		$today    = new DateTimeImmutable( 'today', wp_timezone() );
		$earliest = $today->modify( '-125 years' );

		if ( $date > $today || $date < $earliest ) {
			$this->failed_validation  = true;
			$this->validation_message = $this->get_validation_message(
				esc_html__( 'Date of birth cannot be in the future and must be within the last 125 years.', 'gravity-forms-smart-fields' )
			);
		}
	}

	/**
	 * @param string $value   Submitted value.
	 * @param int    $form_id Form ID.
	 * @return string
	 */
	public function sanitize_entry_value( $value, $form_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		return $this->normalize_date( sanitize_text_field( (string) $value ) );
	}

	/**
	 * Display MM/DD/YYYY in entries and notifications.
	 *
	 * @param string $value    Stored value.
	 * @param string $currency Currency.
	 * @param bool   $use_text Use text.
	 * @param string $format   Output format.
	 * @param string $media    Output media.
	 * @return string
	 */
	public function get_value_entry_detail( $value, $currency = '', $use_text = false, $format = 'html', $media = 'screen' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		return esc_html( $this->format_date_for_display( $value ) );
	}

	/**
	 * @param string $value    Stored value.
	 * @param array  $entry    Entry object.
	 * @param string $field_id Field ID.
	 * @param array  $columns  Columns.
	 * @param array  $form     Form object.
	 * @return string
	 */
	public function get_value_entry_list( $value, $entry, $field_id, $columns, $form ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		return esc_html( $this->format_date_for_display( $value ) );
	}

	/**
	 * @param array  $entry    Entry object.
	 * @param string $input_id Input ID.
	 * @param bool   $use_text Use text.
	 * @param bool   $is_csv   CSV export.
	 * @return string
	 */
	public function get_value_export( $entry, $input_id = '', $use_text = false, $is_csv = false ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		return $this->format_date_for_display( rgar( $entry, $input_id ) );
	}

	/**
	 * Normalize supported date formats to Y-m-d.
	 *
	 * @param string $value Date value.
	 * @return string
	 */
	private function normalize_date( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}

		foreach ( array( '!Y-m-d', '!m/d/Y' ) as $format ) {
			$date = DateTimeImmutable::createFromFormat( $format, $value );
			if ( $date ) {
				$expected = '!Y-m-d' === $format ? $date->format( 'Y-m-d' ) : $date->format( 'm/d/Y' );
				if ( $expected === $value ) {
					return $date->format( 'Y-m-d' );
				}
			}
		}

		return '';
	}

	/**
	 * Format a stored date for the field and entry UI.
	 *
	 * @param string $value Stored date.
	 * @return string
	 */
	private function format_date_for_display( $value ) {
		$normalized = $this->normalize_date( $value );
		if ( '' === $normalized ) {
			return '';
		}

		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $normalized );
		return $date ? $date->format( 'm/d/Y' ) : '';
	}

	/**
	 * Set default label and appearance.
	 *
	 * @return string
	 */
	public function get_form_editor_inline_script_on_page_render() {
		$label = wp_json_encode( esc_html__( 'Date of Birth', 'gravity-forms-smart-fields' ) );

		return "function SetDefaultValues_{$this->type}(field){field.label={$label};field.description='';field.size='large';field.gfsfShowIcon=false;}";
	}
}
