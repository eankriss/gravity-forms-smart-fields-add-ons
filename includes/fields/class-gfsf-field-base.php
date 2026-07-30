<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared functionality for all Smart Fields.
 */
abstract class GFSF_Field_Base extends GF_Field {
	/**
	 * Whether to display the optional decorative icon.
	 *
	 * @var bool
	 */
	public $gfsfShowIcon = false;

	/**
	 * Place the field in the custom Smart Fields group.
	 *
	 * @return array
	 */
	public function get_form_editor_button() {
		return array(
			'group' => 'gfsf_smart_fields',
			'text'  => $this->get_form_editor_field_title(),
		);
	}

	/**
	 * Ensure the custom field group exists before adding the button.
	 *
	 * @param array $field_groups Existing editor field groups.
	 * @return array
	 */
	public function add_button( $field_groups ) {
		$group_exists = false;

		foreach ( $field_groups as $field_group ) {
			if ( isset( $field_group['name'] ) && 'gfsf_smart_fields' === $field_group['name'] ) {
				$group_exists = true;
				break;
			}
		}

		if ( ! $group_exists ) {
			$field_groups[] = array(
				'name'   => 'gfsf_smart_fields',
				'label'  => esc_html__( 'Smart Fields', 'gravity-forms-smart-fields' ),
				'fields' => array(),
			);
		}

		return parent::add_button( $field_groups );
	}

	/**
	 * Support Gravity Forms conditional logic.
	 *
	 * @return bool
	 */
	public function is_conditional_logic_supported() {
		return true;
	}

	/**
	 * Build commonly used HTML attributes.
	 *
	 * @param int|string $form_id Form ID.
	 * @param string     $type    Input type.
	 * @return array
	 */
	protected function get_input_attributes( $form_id, $type ) {
		$field_id = (int) $this->id;
		$input_id = $this->is_form_editor() || 0 === (int) $form_id
			? 'input_' . $field_id
			: 'input_' . (int) $form_id . '_' . $field_id;

		return array(
			'field_id' => $field_id,
			'input_id' => $input_id,
			'name'     => 'input_' . $field_id,
			'type'     => $type,
			'disabled' => $this->is_form_editor() ? ' disabled="disabled"' : '',
			'required' => $this->isRequired ? ' aria-required="true" required="required"' : ' aria-required="false"',
			'invalid'  => $this->failed_validation ? ' aria-invalid="true"' : ' aria-invalid="false"',
			'size'     => in_array( $this->size, array( 'small', 'medium', 'large' ), true ) ? $this->size : 'large',
		);
	}

	/**
	 * Determine whether the optional icon should be rendered.
	 *
	 * @return bool
	 */
	protected function should_show_icon() {
		return true === $this->gfsfShowIcon || '1' === (string) $this->gfsfShowIcon;
	}

	/**
	 * Render a decorative icon wrapper when enabled.
	 *
	 * @param string $svg SVG markup.
	 * @return string
	 */
	protected function render_optional_icon( $svg ) {
		if ( ! $this->should_show_icon() ) {
			return '';
		}

		return '<span class="gfsf-control__icon" aria-hidden="true">' . $svg . '</span>';
	}

	/**
	 * Return a field-specific error message when configured, otherwise fallback.
	 *
	 * @param string $fallback Default message.
	 * @return string
	 */
	protected function get_validation_message( $fallback ) {
		return ! empty( $this->errorMessage ) ? $this->errorMessage : $fallback;
	}
}
