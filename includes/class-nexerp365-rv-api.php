<?php
/**
 * ERP API client, caching, rate limiting, and REST/AJAX endpoints.
 *
 * @package NexErp365_Repair_Validator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NexErp365_RV_API {

	/**
	 * Rate limit window in seconds.
	 */
	const RATE_LIMIT_WINDOW = 60;

	/**
	 * Maximum requests per IP within the rate limit window.
	 */
	const RATE_LIMIT_MAX = 20;

	/**
	 * Register REST and AJAX hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', [ __CLASS__, 'register_rest_routes' ] );
		add_action( 'wp_ajax_nexerp365_check_repair', [ __CLASS__, 'ajax_check_repair' ] );
		add_action( 'wp_ajax_nopriv_nexerp365_check_repair', [ __CLASS__, 'ajax_check_repair' ] );
		add_action( 'wp_ajax_nexerp365_test_api', [ __CLASS__, 'ajax_test_api' ] );
	}

	/**
	 * Register public REST API route for page-cache-safe repair lookups.
	 */
	public static function register_rest_routes() {
		register_rest_route(
			'nexerp365/v1',
			'/repair-status',
			[
				'methods'             => [ 'GET', 'POST' ],
				'callback'            => [ __CLASS__, 'rest_check_repair' ],
				'permission_callback' => '__return_true',
				'args'                => [
					'job_id' => [
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => [ __CLASS__, 'sanitize_job_id' ],
					],
				],
			]
		);
	}

	/**
	 * Sanitize a Job ID input.
	 *
	 * @param mixed $raw_job_id Raw job ID value.
	 * @return string
	 */
	public static function sanitize_job_id( $raw_job_id ) {
		$job_id = sanitize_text_field( wp_unslash( (string) $raw_job_id ) );
		return trim( $job_id );
	}

	/**
	 * Validate a sanitized Job ID format.
	 *
	 * @param string $job_id Sanitized job ID.
	 * @return true|WP_Error
	 */
	public static function validate_job_id( $job_id ) {
		if ( '' === $job_id ) {
			return new WP_Error(
				'missing_job_id',
				__( 'කරුණාකර Job Number එක ඇතුළත් කරන්න.', 'nexerp365-repair-validator' ),
				[ 'status' => 400 ]
			);
		}

		$len = strlen( $job_id );
		if ( $len < 2 || $len > 50 || ! preg_match( '/^[A-Za-z0-9\-_\/]+$/', $job_id ) ) {
			return new WP_Error(
				'invalid_job_id',
				__( 'වලංගු Job Number එකක් ඇතුළත් කරන්න (උදා: R123456).', 'nexerp365-repair-validator' ),
				[ 'status' => 400 ]
			);
		}

		return true;
	}

	/**
	 * REST endpoint handler for repair status lookup.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_check_repair( WP_REST_Request $request ) {
		$rate_check = self::check_rate_limit();
		if ( is_wp_error( $rate_check ) ) {
			return $rate_check;
		}

		$job_id = self::sanitize_job_id( $request->get_param( 'job_id' ) );
		$result = self::lookup_repair_status( $job_id );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response( $result );
	}

	/**
	 * AJAX fallback handler for repair status lookup.
	 */
	public static function ajax_check_repair() {
		check_ajax_referer( 'nexerp365_rv_lookup', 'nonce' );

		$rate_check = self::check_rate_limit();
		if ( is_wp_error( $rate_check ) ) {
			wp_send_json_error( [ 'message' => $rate_check->get_error_message() ], 429 );
		}

		$job_id = isset( $_POST['job_id'] ) ? self::sanitize_job_id( $_POST['job_id'] ) : '';
		$result = self::lookup_repair_status( $job_id );

		if ( is_wp_error( $result ) ) {
			$data   = $result->get_error_data();
			$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 400;
			wp_send_json_error( [ 'message' => $result->get_error_message() ], $status );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Admin AJAX handler to test ERP API connectivity and optionally test a sample Job ID.
	 */
	public static function ajax_test_api() {
		check_ajax_referer( 'nexerp365_rv_test_api', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'nexerp365-repair-validator' ) ], 403 );
		}

		$api_url        = get_option( 'nexerp365_api_url', '' );
		$api_key        = get_option( 'nexerp365_api_key', '' );
		$timeout        = self::get_timeout();
		$sample_job_id  = isset( $_POST['sample_job_id'] ) ? self::sanitize_job_id( $_POST['sample_job_id'] ) : '';

		if ( empty( $api_url ) ) {
			wp_send_json_error( [ 'message' => __( 'Please save an ERP API URL first.', 'nexerp365-repair-validator' ) ] );
		}

		$request_url = '' !== $sample_job_id
			? add_query_arg( [ 'job_number' => $sample_job_id ], $api_url )
			: $api_url;

		$start    = microtime( true );
		$response = wp_remote_get(
			$request_url,
			[
				'timeout' => $timeout,
				'headers' => self::build_headers( $api_key ),
			]
		);
		$elapsed_ms = (int) round( ( microtime( true ) - $start ) * 1000 );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( [
				'message' => sprintf(
					/* translators: %s: error message */
					__( 'Connection error: %s', 'nexerp365-repair-validator' ),
					$response->get_error_message()
				),
			] );
		}

		$code     = (int) wp_remote_retrieve_response_code( $response );
		$raw_body = wp_remote_retrieve_body( $response );
		$decoded  = json_decode( $raw_body, true );

		$preview = '';
		if ( '' !== $sample_job_id ) {
			if ( is_array( $decoded ) ) {
				$preview = wp_json_encode( $decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
			} else {
				$preview = substr( wp_strip_all_tags( $raw_body ), 0, 500 );
			}
		}

		if ( $code >= 200 && $code < 400 ) {
			$msg = sprintf(
				/* translators: 1: HTTP status code, 2: response time in ms */
				__( 'Connected successfully (HTTP %1$d in %2$d ms).', 'nexerp365-repair-validator' ),
				$code,
				$elapsed_ms
			);

			if ( '' !== $sample_job_id && is_array( $decoded ) ) {
				$parsed = self::apply_status_mapping( self::normalize_erp_payload( $sample_job_id, $decoded ) );
				if ( '' !== $parsed['status'] || null !== $parsed['status_id'] ) {
					$id_note = null !== $parsed['status_id'] ? ' (ID: ' . $parsed['status_id'] . ( '' !== $parsed['stage'] ? ', Stage: ' . $parsed['stage'] : '' ) . ')' : '';
					$msg    .= ' ' . sprintf(
						/* translators: %s: parsed repair status */
						__( 'Resolved status: "%s"%s.', 'nexerp365-repair-validator' ),
						$parsed['status'],
						$id_note
					);
				} else {
					$msg .= ' ' . __( 'Connected, but no "status" field was found in the JSON response.', 'nexerp365-repair-validator' );
				}
			}

			wp_send_json_success( [
				'message' => $msg,
				'preview' => $preview,
			] );
		}

		wp_send_json_error( [
			'message' => sprintf(
				/* translators: 1: HTTP status code, 2: response time in ms */
				__( 'API responded with HTTP %1$d (%2$d ms).', 'nexerp365-repair-validator' ),
				$code,
				$elapsed_ms
			),
			'preview' => $preview,
		] );
	}

	/**
	 * Look up repair status from cache or ERP API.
	 *
	 * @param string $job_id Sanitized job ID.
	 * @return array|WP_Error Normalized payload or WP_Error.
	 */
	public static function lookup_repair_status( $job_id ) {
		$valid = self::validate_job_id( $job_id );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		$api_url = get_option( 'nexerp365_api_url', '' );
		$api_key = get_option( 'nexerp365_api_key', '' );

		if ( empty( $api_url ) ) {
			return new WP_Error(
				'api_not_configured',
				__( 'ERP API is not configured.', 'nexerp365-repair-validator' ),
				[ 'status' => 503 ]
			);
		}

		$cache_ttl = absint( get_option( 'nexerp365_cache_ttl', 60 ) );
		$cache_key = 'nexerp365_rv_job_' . md5( strtolower( $job_id ) . '|' . $api_url );

		if ( $cache_ttl > 0 ) {
			$cached = get_transient( $cache_key );
			if ( is_array( $cached ) && ( ! empty( $cached['status'] ) || null !== ( $cached['status_id'] ?? null ) ) ) {
				$cached           = self::apply_status_mapping( $cached );
				$cached['cached'] = true;
				return $cached;
			}
		}

		$request_url = add_query_arg( [ 'job_number' => $job_id ], $api_url );
		$response    = wp_remote_get(
			$request_url,
			[
				'timeout' => self::get_timeout(),
				'headers' => self::build_headers( $api_key ),
			]
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'erp_unreachable',
				__( 'Repair job not found', 'nexerp365-repair-validator' ),
				[ 'status' => 502 ]
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( in_array( $code, [ 401, 403, 404, 422, 429, 500 ], true ) || $code >= 400 || ! is_array( $body ) ) {
			return new WP_Error(
				'repair_job_not_found',
				__( 'Repair job not found', 'nexerp365-repair-validator' ),
				[ 'status' => 404 ]
			);
		}

		$payload = self::normalize_erp_payload( $job_id, $body );

		if ( '' === $payload['status'] && null === $payload['status_id'] ) {
			return new WP_Error(
				'repair_job_not_found',
				__( 'Repair job not found', 'nexerp365-repair-validator' ),
				[ 'status' => 404 ]
			);
		}

		if ( $cache_ttl > 0 ) {
			set_transient( $cache_key, $payload, $cache_ttl );
		}

		$payload           = self::apply_status_mapping( $payload );
		$payload['cached'] = false;
		return $payload;
	}

	/**
	 * Apply Admin Status Mapping (Label & Stage) to a normalized payload.
	 *
	 * @param array $payload Normalized ERP payload.
	 * @return array
	 */
	public static function apply_status_mapping( array $payload ) {
		$status_id = isset( $payload['status_id'] ) ? $payload['status_id'] : null;
		if ( null !== $status_id && class_exists( 'NexErp365_RV_Settings' ) ) {
			$mappings = NexErp365_RV_Settings::get_status_mappings();
			if ( isset( $mappings[ $status_id ] ) ) {
				$payload['status'] = $mappings[ $status_id ]['label'];
				$payload['stage']  = $mappings[ $status_id ]['stage'];
				return $payload;
			}
		}

		if ( '' === $payload['status'] && null !== $status_id ) {
			$payload['status'] = (string) $status_id;
		}
		if ( ! isset( $payload['stage'] ) ) {
			$payload['stage'] = '';
		}

		return $payload;
	}

	/**
	 * Normalize ERP response JSON into a consistent, sanitized structure.
	 *
	 * @param string $job_id Job ID.
	 * @param array  $body   Decoded JSON array from ERP.
	 * @return array
	 */
	public static function normalize_erp_payload( $job_id, array $body ) {
		$source = isset( $body['data'] ) && is_array( $body['data'] )
			? array_merge( $body, $body['data'] )
			: $body;

		$resolved_job   = self::pick_first_field( $source, [ 'job_number', 'job number', 'job_id' ] );
		$status_id      = null;
		if ( isset( $source['current_status_id'] ) && is_numeric( $source['current_status_id'] ) ) {
			$status_id = (int) $source['current_status_id'];
		} elseif ( isset( $source['status_id'] ) && is_numeric( $source['status_id'] ) ) {
			$status_id = (int) $source['status_id'];
		}

		$status         = self::pick_first_field( $source, [ 'current_status_label', 'current_status', 'current status', 'status', 'repair_status', 'job_status' ] );
		$device         = self::pick_first_field( $source, [ 'device', 'device_model', 'model', 'item', 'product' ] );
		$customer       = self::pick_first_field( $source, [ 'customer_name', 'customer', 'client_name' ] );
		$notes          = self::pick_first_field( $source, [ 'notes', 'remarks', 'description', 'issue', 'fault' ] );
		$estimated_cost = self::pick_first_field( $source, [ 'estimated_cost', 'total_amount', 'amount', 'cost', 'price' ] );
		$updated_at     = self::pick_first_field( $source, [ 'updated_at', 'last_updated', 'date', 'created_at' ] );
		$technician     = self::pick_first_field( $source, [ 'technician', 'assigned_to' ] );

		return [
			'job_id'         => '' !== $resolved_job ? $resolved_job : $job_id,
			'status_id'      => $status_id,
			'status'         => $status,
			'stage'          => '',
			'device'         => $device,
			'customer'       => $customer,
			'notes'          => $notes,
			'estimated_cost' => $estimated_cost,
			'updated_at'     => $updated_at,
			'technician'     => $technician,
		];
	}

	/**
	 * Return the first non-empty scalar field from an array of candidate keys.
	 *
	 * @param array $source Associative array.
	 * @param array $keys   Candidate keys.
	 * @return string
	 */
	private static function pick_first_field( array $source, array $keys ) {
		foreach ( $keys as $key ) {
			if ( isset( $source[ $key ] ) && is_scalar( $source[ $key ] ) ) {
				$val = sanitize_text_field( (string) $source[ $key ] );
				if ( '' !== $val ) {
					return $val;
				}
			}
		}
		return '';
	}

	/**
	 * Build HTTP headers for ERP requests.
	 *
	 * @param string $api_key API key.
	 * @return array
	 */
	private static function build_headers( $api_key ) {
		$headers = [ 'Accept' => 'application/json' ];
		if ( ! empty( $api_key ) ) {
			$headers['Authorization'] = 'Bearer ' . $api_key;
			$headers['X-API-Key']     = $api_key;
		}
		return $headers;
	}

	/**
	 * Get configured request timeout within safe bounds.
	 *
	 * @return int
	 */
	private static function get_timeout() {
		$timeout = absint( get_option( 'nexerp365_api_timeout', 12 ) );
		return max( 3, min( 30, $timeout ) );
	}

	/**
	 * Enforce simple per-IP rate limiting using WordPress transients.
	 *
	 * @return true|WP_Error
	 */
	private static function check_rate_limit() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$parts = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
			if ( ! empty( $parts[0] ) ) {
				$ip = trim( $parts[0] );
			}
		}

		$key   = 'nexerp365_rv_rl_' . md5( $ip );
		$count = (int) get_transient( $key );

		if ( $count >= self::RATE_LIMIT_MAX ) {
			return new WP_Error(
				'rate_limited',
				__( 'ඉල්ලීම් ප්‍රමාණය ඉක්මවා ඇත. කරුණාකර මිනිත්තුවකින් නැවත උත්සාහ කරන්න.', 'nexerp365-repair-validator' ),
				[ 'status' => 429 ]
			);
		}

		if ( 0 === $count ) {
			set_transient( $key, 1, self::RATE_LIMIT_WINDOW );
		} else {
			set_transient( $key, $count + 1, self::RATE_LIMIT_WINDOW );
		}

		return true;
	}
}
