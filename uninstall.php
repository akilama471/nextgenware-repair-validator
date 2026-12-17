<?php
/**
 * Uninstall cleanup for NexErp365 Repair Validator.
 *
 * @package NexErp365_Repair_Validator
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$options = [
	'nexerp365_api_url',
	'nexerp365_api_key',
	'nexerp365_cache_ttl',
	'nexerp365_api_timeout',
	'nexerp365_brand_tag',
	'nexerp365_phone_display',
	'nexerp365_phone_call',
	'nexerp365_phone_secondary',
	'nexerp365_whatsapp',
	'nexerp365_store_location',
	'nexerp365_enable_qr_scanner',
	'nexerp365_status_mappings',
];

foreach ( $options as $option ) {
	delete_option( $option );
}

global $wpdb;
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_nexerp365_rv_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_nexerp365_rv_' ) . '%'
	)
);
