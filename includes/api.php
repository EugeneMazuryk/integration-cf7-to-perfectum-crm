<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends a POST request to Perfectum CRM REST API.
 *
 * Priority of credentials:
 *  1. wp-config.php constants (PERFECTUM_API_URL / PERFECTUM_API_KEY)
 *  2. Admin settings saved in wp_options
 *
 * @param  string  $endpoint  API endpoint (e.g., '/leads')
 * @param  array  $payload  Data array to be sent
 *
 * @return array|WP_Error
 */
function wl_perfectum_api_request( string $endpoint, array $payload ) {
	$settings = get_option( WL_PERFECTUM_OPTION_SETTINGS, array() );

	$base_url = defined( 'PERFECTUM_API_URL' )
		? PERFECTUM_API_URL
		: ( $settings['api_url'] ?? '' );

	$api_token = defined( 'PERFECTUM_API_KEY' )
		? PERFECTUM_API_KEY
		: ( $settings['api_key'] ?? '' );

	$url = rtrim( $base_url, '/' ) . '/' . ltrim( $endpoint, '/' );

	$response = wp_remote_post(
		$url,
		array(
			'method'      => 'POST',
			'headers'     => array(
				'APIKEY'       => $api_token,
				'Accept'       => 'application/json',
				'Content-Type' => 'application/json',
			),
			'body'        => wp_json_encode( $payload ),
			'data_format' => 'body',
			'timeout'     => 15,
		)
	);

	if ( is_wp_error( $response ) ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( sprintf( '[Perfectum API] HTTP Error on %s: %s', $endpoint, $response->get_error_message() ) );
		}

		return $response;
	}

	$status_code = wp_remote_retrieve_response_code( $response );
	$body        = wp_remote_retrieve_body( $response );

	if ( $status_code >= 200 && $status_code < 300 ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( sprintf( '[Perfectum API] Success [%d] on %s: %s', $status_code, $endpoint, $body ) );
		}

		return json_decode( $body, true );
	}

	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( sprintf( '[Perfectum API] Failed [%d] on %s: %s', $status_code, $endpoint, $body ) );
	}

	return new WP_Error(
		'perfectum_api_error',
		'API Request failed with status code ' . $status_code,
		array(
			'status' => $status_code,
			'body'   => $body,
		)
	);
}
