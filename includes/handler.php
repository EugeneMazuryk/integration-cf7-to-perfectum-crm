<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles CF7 submission and routes to Perfectum CRM based on admin-configured mappings.
 *
 * @param  WPCF7_ContactForm  $cf7
 */
function wl_perfectum_handle_cf7_submission( $cf7 ): void {
	$submission = WPCF7_Submission::get_instance();
	if ( ! $submission ) {
		return;
	}

	$form_id     = (int) $cf7->id();
	$forms       = get_option( WL_PERFECTUM_OPTION_FORMS, array() );
	$forms       = is_array( $forms ) ? $forms : array();
	$form_config = null;

	foreach ( $forms as $config ) {
		if ( (int) ( $config['form_id'] ?? 0 ) === $form_id && ! empty( $config['enabled'] ) ) {
			$form_config = $config;
			break;
		}
	}

	// Also allow legacy code-based mappers via filter for backwards compatibility
	$legacy_mappers = apply_filters( 'wl_perfectum_cf7_form_mappers', array() );
	if ( null === $form_config && isset( $legacy_mappers[ $form_id ] ) && is_callable( $legacy_mappers[ $form_id ] ) ) {
		$posted_data   = $submission->get_posted_data();
		$mapped_config = call_user_func( $legacy_mappers[ $form_id ], $posted_data );

		if ( ! empty( $mapped_config['data'] ) && ! empty( $mapped_config['endpoint'] ) ) {
			wl_perfectum_api_request( $mapped_config['endpoint'], $mapped_config['data'] );
		}

		return;
	}

	if ( null === $form_config ) {
		return;
	}

	$posted_data = $submission->get_posted_data();
	$endpoint    = wl_perfectum_sanitize_endpoint( (string) ( $form_config['endpoint'] ?? '/leads' ) );
	$field_map   = $form_config['field_map'] ?? array();
	$static      = $form_config['static_fields'] ?? array();

	// Build payload from field mappings
	$payload = array();

	foreach ( $field_map as $mapping ) {
		$crm_field = sanitize_key( $mapping['crm_field'] ?? '' );
		$cf7_field = $mapping['cf7_field'] ?? '';
		$is_custom = ! empty( $mapping['is_custom'] );

		if ( empty( $crm_field ) ) {
			continue;
		}

		$value = '';

		if ( ! empty( $cf7_field ) ) {
			$value = $posted_data[ $cf7_field ] ?? '';
		}

		// Checkboxes / multiselect arrive as arrays.
		if ( is_array( $value ) ) {
			$value = implode( ', ', array_map( 'strval', array_filter( $value, 'is_scalar' ) ) );
		}
		$value = is_string( $value ) ? trim( $value ) : $value;

		if ( $is_custom ) {
			// Custom field — store under custom_fields[leads][crm_field]
			$entity = $form_config['custom_field_entity'] ?? 'leads';
			if ( ! isset( $payload['custom_fields'] ) ) {
				$payload['custom_fields'] = array();
			}
			if ( ! isset( $payload['custom_fields'][ $entity ] ) ) {
				$payload['custom_fields'][ $entity ] = array();
			}
			$payload['custom_fields'][ $entity ][ $crm_field ] = $value;
		} else {
			$payload[ $crm_field ] = $value;
		}
	}

	// Merge static fields (source, status, display_name, etc.)
	foreach ( $static as $key => $value ) {
		if ( '' !== trim( (string) $value ) ) {
			$payload[ sanitize_key( $key ) ] = $value;
		}
	}

	// display_name prefix support
	if ( ! empty( $form_config['display_name_prefix'] ) ) {
		$page_title              = $posted_data['page_title'] ?? '';
		$payload['display_name'] = trim( $form_config['display_name_prefix'] . ' ' . $page_title );
	}

	if ( empty( $payload ) ) {
		return;
	}

	wl_perfectum_api_request( $endpoint, $payload );
}

add_action( 'wpcf7_mail_sent', 'wl_perfectum_handle_cf7_submission' );