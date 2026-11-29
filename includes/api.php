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

	if ( '' === trim( (string) $base_url ) || '' === trim( (string) $api_token ) ) {
		$error = new WP_Error( 'perfectum_not_configured', 'Perfectum CRM API URL or API key is not configured.' );
		wl_perfectum_log_error( $endpoint, $error->get_error_message() );

		return $error;
	}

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
			'timeout'     => (int) apply_filters( 'wl_perfectum_request_timeout', 15 ),
			// Never follow redirects: they would re-send the API key to another host.
			'redirection' => 0,
		)
	);

	if ( is_wp_error( $response ) ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( sprintf( '[Perfectum API] HTTP Error on %s: %s', $endpoint, $response->get_error_message() ) );
		}

		wl_perfectum_log_error( $endpoint, $response->get_error_message() );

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

	wl_perfectum_log_error( $endpoint, 'HTTP ' . $status_code . ' ' . mb_substr( wp_strip_all_tags( $body ), 0, 200 ) );

	return new WP_Error(
		'perfectum_api_error',
		'API Request failed with status code ' . $status_code,
		array(
			'status' => $status_code,
			'body'   => $body,
		)
	);
}

/**
 * Stores the latest failed requests so the admin can see why a lead was not created.
 *
 * @param string $endpoint API endpoint.
 * @param string $message  Short error description (no personal data).
 */
function wl_perfectum_log_error( string $endpoint, string $message ): void {
	$log = get_option( WL_PERFECTUM_OPTION_LOG, array() );
	if ( ! is_array( $log ) ) {
		$log = array();
	}

	array_unshift(
		$log,
		array(
			'time'     => time(),
			'endpoint' => $endpoint,
			'message'  => $message,
		)
	);

	update_option( WL_PERFECTUM_OPTION_LOG, array_slice( $log, 0, 20 ), false );
}

/**
 * Normalizes an API endpoint to a safe relative path like "/leads".
 *
 * @param string $endpoint Raw endpoint.
 *
 * @return string
 */
function wl_perfectum_sanitize_endpoint( string $endpoint ): string {
	$endpoint = preg_replace( '#[^A-Za-z0-9_\-/]#', '', $endpoint );
	$endpoint = '/' . trim( (string) preg_replace( '#/+#', '/', (string) $endpoint ), '/' );

	return '/' === $endpoint ? '/leads' : $endpoint;
}
