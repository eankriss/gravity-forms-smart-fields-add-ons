<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Consent checkbox that is checked by default on the initial render.
 */
class GFSF_Field_Consent extends GFSF_Field_Base {
	public $type = 'gfsf_consent';

	/**
	 * @return string
	 */
	public function get_form_editor_field_title() {
		return esc_attr__( 'Smart Consent', 'gravity-forms-smart-fields' );
	}

	/**
	 * @return array
	 */
	public function get_form_editor_field_settings() {
		return array(
			'conditional_logic_field_setting',
			'error_message_setting',
			'label_setting',
			'gfsf_icon_setting',
			'label_placement_setting',
			'admin_label_setting',
			'rules_setting',
			'visibility_setting',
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
		$form_id = (int) rgar( $form, 'id' );
		$attrs   = $this->get_input_attributes( $form_id, 'checkbox' );
		$posted  = ! $this->is_form_editor() && ! empty( $_POST[ 'is_submit_' . $form_id ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$checked = $this->is_form_editor() || ( ! $posted && null === $entry ) || '1' === (string) $value;
		$copy    = ! empty( $this->label )
			? $this->label
			: esc_html__( 'I agree to the collection and processing of my information.', 'gravity-forms-smart-fields' );

		$shield_icon = '<svg viewBox="0 0 24 24" focusable="false"><path d="M12 2 4 5v6c0 5.1 3.4 9.8 8 11 4.6-1.2 8-5.9 8-11V5l-8-3Zm0 2.2L18 6.5V11c0 4-2.5 7.8-6 8.9C8.5 18.8 6 15 6 11V6.5l6-2.3Zm-1.1 10.9 5-5-1.4-1.4-3.6 3.6-1.7-1.7L7.8 12l3.1 3.1Z"/></svg>';
		$icon_html   = $this->render_optional_icon( $shield_icon );

		return sprintf(
			'<div class="ginput_container ginput_container_consent gfsf-consent-control%1$s">'
			. '%2$s'
			. '<input type="checkbox" id="%3$s" name="%4$s" value="1" class="gfield-choice-input gfsf-consent-input" data-gfsf-consent="1"%5$s%6$s%7$s%8$s %9$s />'
			. '<label class="gfield_consent_label gfsf-consent-label" for="%3$s">%10$s</label>'
			. '</div>',
			$this->should_show_icon() ? ' gfsf-has-icon' : '',
			$icon_html,
			esc_attr( $attrs['input_id'] ),
			esc_attr( $attrs['name'] ),
			$checked ? ' checked="checked"' : '',
			$attrs['disabled'],
			$attrs['required'],
			$attrs['invalid'],
			$this->get_tabindex(),
			wp_kses_post( $copy )
		);
	}

	/**
	 * Save only an explicit checked state.
	 *
	 * @param string $value   Submitted value.
	 * @param int    $form_id Form ID.
	 * @return string
	 */
	public function sanitize_entry_value( $value, $form_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		return '1' === (string) $value ? '1' : '';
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
		return '1' === (string) $value
			? esc_html__( 'Agreed', 'gravity-forms-smart-fields' )
			: esc_html__( 'Not agreed', 'gravity-forms-smart-fields' );
	}

	/**
	 * Display a readable consent status in entries and notifications.
	 *
	 * @param string $value    Stored value.
	 * @param string $currency Currency.
	 * @param bool   $use_text Use text.
	 * @param string $format   Output format.
	 * @param string $media    Output media.
	 * @return string
	 */
	public function get_value_entry_detail( $value, $currency = '', $use_text = false, $format = 'html', $media = 'screen' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$status = '1' === (string) $value
			? esc_html__( 'Agreed', 'gravity-forms-smart-fields' )
			: esc_html__( 'Not agreed', 'gravity-forms-smart-fields' );

		return 'html' === $format ? esc_html( $status ) : $status;
	}

	/**
	 * @param array  $entry    Entry object.
	 * @param string $input_id Input ID.
	 * @param bool   $use_text Use choice text.
	 * @param bool   $is_csv   CSV export.
	 * @return string
	 */
	public function get_value_export( $entry, $input_id = '', $use_text = false, $is_csv = false ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$value = rgar( $entry, $input_id );
		return '1' === (string) $value
			? esc_html__( 'Agreed', 'gravity-forms-smart-fields' )
			: esc_html__( 'Not agreed', 'gravity-forms-smart-fields' );
	}

	/**
	 * Set a pre-checked, required consent field by default.
	 *
	 * @return string
	 */
	public function get_form_editor_inline_script_on_page_render() {
		$label = wp_json_encode( esc_html__( 'I agree to the collection and processing of my information.', 'gravity-forms-smart-fields' ) );

		return "function SetDefaultValues_{$this->type}(field){field.label={$label};field.description='';field.labelPlacement='hidden_label';field.isRequired=true;field.gfsfShowIcon=false;}";
	}
}
