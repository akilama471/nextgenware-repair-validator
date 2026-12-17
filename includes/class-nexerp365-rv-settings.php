<?php
/**
 * Admin menu, Settings API registration, AJAX settings handlers, and tabbed Admin UI.
 *
 * @package NexErp365_Repair_Validator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NexErp365_RV_Settings {

	/**
	 * Option group name.
	 */
	const OPTION_GROUP = 'nexerp365_rv_settings';

	/**
	 * Top-level parent menu slug.
	 */
	const MENU_SLUG = 'nextgenware';

	/**
	 * Plugin-specific submenu page slug.
	 */
	const SUBMENU_SLUG = 'nexerp365-repair-validator';

	/**
	 * Allowed tracker stages.
	 *
	 * @return array
	 */
	public static function get_allowed_stages() {
		return [ 'Received', 'Inspecting', 'Repairing', 'Ready' ];
	}

	/**
	 * Default store & UI settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return [
			'nexerp365_api_url'           => '',
			'nexerp365_api_key'           => '',
			'nexerp365_cache_ttl'         => 60,
			'nexerp365_api_timeout'       => 12,
			'nexerp365_brand_tag'         => 'SIRIWARDANA MOBILE SERVICE',
			'nexerp365_phone_display'     => '077 385 8083',
			'nexerp365_phone_call'        => '0773858083',
			'nexerp365_phone_secondary'   => '037 226 8955',
			'nexerp365_whatsapp'          => '94773858083',
			'nexerp365_store_location'    => 'Siriwardana Mobile - Wariyapola, Kurunegala',
			'nexerp365_enable_qr_scanner' => 1,
			'nexerp365_status_mappings'   => [],
		];
	}

	/**
	 * Register admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', [ __CLASS__, 'register_menu' ], 20 );
		add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );

		add_action( 'wp_ajax_nexerp365_save_api_settings', [ __CLASS__, 'ajax_save_api_settings' ] );
		add_action( 'wp_ajax_nexerp365_save_ui_settings', [ __CLASS__, 'ajax_save_ui_settings' ] );
		add_action( 'wp_ajax_nexerp365_save_status_mapping', [ __CLASS__, 'ajax_save_status_mapping' ] );
		add_action( 'wp_ajax_nexerp365_delete_status_mapping', [ __CLASS__, 'ajax_delete_status_mapping' ] );

		if ( defined( 'NEXERP365_RV_BASENAME' ) ) {
			add_filter( 'plugin_action_links_' . NEXERP365_RV_BASENAME, [ __CLASS__, 'add_plugin_action_links' ] );
		}

		if ( ! defined( 'NEXTGENWARE_PLUGINS_TAB_REGISTERED' ) ) {
			define( 'NEXTGENWARE_PLUGINS_TAB_REGISTERED', true );
			add_filter( 'views_plugins', [ __CLASS__, 'add_nextgenware_plugins_tab' ] );
			add_action( 'pre_current_active_plugins', [ __CLASS__, 'filter_nextgenware_plugins_list' ] );
		}
	}

	/**
	 * Add "Dashboard" link (left of Deactivate) and social icon links (right of Deactivate) on Plugins page.
	 *
	 * @param array $actions Existing plugin action links.
	 * @return array
	 */
	public static function add_plugin_action_links( $actions ) {
		$dashboard_url  = admin_url( 'admin.php?page=' . self::SUBMENU_SLUG );
		$dashboard_link = '<a href="' . esc_url( $dashboard_url ) . '">' . esc_html__( 'Dashboard', 'nexerp365-repair-validator' ) . '</a>';

		$icon_style   = 'display:inline-flex;align-items:center;vertical-align:middle;text-decoration:none;';
		$social_links = [
			'ngw_web'    => '<a href="' . esc_url( 'https://akilama471.github.io' ) . '" target="_blank" rel="noopener noreferrer" title="' . esc_attr__( 'Website', 'nexerp365-repair-validator' ) . '" aria-label="' . esc_attr__( 'Website', 'nexerp365-repair-validator' ) . '" style="' . esc_attr( $icon_style ) . '"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></a>',
			'ngw_github' => '<a href="' . esc_url( 'https://github.com/akilama471' ) . '" target="_blank" rel="noopener noreferrer" title="' . esc_attr__( 'GitHub', 'nexerp365-repair-validator' ) . '" aria-label="' . esc_attr__( 'GitHub', 'nexerp365-repair-validator' ) . '" style="' . esc_attr( $icon_style ) . '"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg></a>',
		];

		return array_merge( [ 'dashboard' => $dashboard_link ], $actions, $social_links );
	}

	/**
	 * Add "Nextgenware" custom tab to the Plugins screen using views_plugins.
	 *
	 * @param array $views Existing plugin list views.
	 * @return array
	 */
	public static function add_nextgenware_plugins_tab( $views ) {
		if ( isset( $views['nextgenware'] ) ) {
			return $views;
		}

		$all_plugins = function_exists( 'get_plugins' ) ? get_plugins() : [];
		$count       = 0;

		foreach ( $all_plugins as $plugin_file => $plugin_data ) {
			if ( self::is_nextgenware_plugin( $plugin_file, $plugin_data ) ) {
				++$count;
			}
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current = isset( $_GET['plugin_status'] ) && 'nextgenware' === sanitize_key( wp_unslash( $_GET['plugin_status'] ) );
		$class   = $current ? ' class="current" aria-current="page"' : '';
		$url     = admin_url( 'plugins.php?plugin_status=nextgenware' );

		$views['nextgenware'] = sprintf(
			'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
			esc_url( $url ),
			$class,
			esc_html__( 'Nextgenware', 'nexerp365-repair-validator' ),
			$count
		);

		return $views;
	}

	/**
	 * Filter the Plugins list table when the "Nextgenware" tab is active.
	 */
	public static function filter_nextgenware_plugins_list() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['plugin_status'] ) || 'nextgenware' !== sanitize_key( wp_unslash( $_GET['plugin_status'] ) ) ) {
			return;
		}

		global $wp_list_table;
		if ( ! is_object( $wp_list_table ) || empty( $wp_list_table->items ) || ! is_array( $wp_list_table->items ) ) {
			return;
		}

		$wp_list_table->items = array_filter(
			$wp_list_table->items,
			function ( $plugin_data, $plugin_file ) {
				return self::is_nextgenware_plugin( $plugin_file, $plugin_data );
			},
			ARRAY_FILTER_USE_BOTH
		);
	}

	/**
	 * Check whether a plugin belongs to Nextgenware / Akila Madhushanka.
	 *
	 * @param string $plugin_file Plugin basename.
	 * @param array  $plugin_data Plugin header data.
	 * @return bool
	 */
	private static function is_nextgenware_plugin( $plugin_file, $plugin_data ) {
		if ( defined( 'NEXERP365_RV_BASENAME' ) && NEXERP365_RV_BASENAME === $plugin_file ) {
			return true;
		}

		$haystack = strtolower(
			(string) ( $plugin_data['Author'] ?? '' ) . ' ' .
			(string) ( $plugin_data['AuthorURI'] ?? '' ) . ' ' .
			(string) ( $plugin_data['PluginURI'] ?? '' )
		);

		return false !== strpos( $haystack, 'nextgenware' ) || false !== strpos( $haystack, 'akilama471' );
	}

	/**
	 * Register "Nextgenware" top-level menu (if missing) and "Repair Validator" submenu.
	 */
	public static function register_menu(): void {
		$parent_slug = self::MENU_SLUG;
		$is_new_menu = empty( menu_page_url( $parent_slug, false ) );

		if ( $is_new_menu ) {
			$svg_icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M4.5 16V4h2.6l5.8 8.1V4h2.6v12h-2.6L7.1 7.9V16H4.5z" fill="#2271b1"/></svg>';
			$icon_url = 'data:image/svg+xml;base64,' . base64_encode( $svg_icon ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

			add_menu_page(
				__( 'Nextgenware', 'nexerp365-repair-validator' ),
				__( 'Nextgenware', 'nexerp365-repair-validator' ),
				'manage_options',
				$parent_slug,
				[ __CLASS__, 'render_page' ],
				$icon_url,
				58
			);
		}

		add_submenu_page(
			$parent_slug,
			__( 'Repair Validator', 'nexerp365-repair-validator' ),
			__( 'Repair Validator', 'nexerp365-repair-validator' ),
			'manage_options',
			self::SUBMENU_SLUG,
			[ __CLASS__, 'render_page' ]
		);

		if ( $is_new_menu ) {
			remove_submenu_page( $parent_slug, $parent_slug );
		}
	}

	/**
	 * Register plugin settings via WordPress Settings API.
	 */
	public static function register_settings() {
		$defaults = self::get_defaults();

		register_setting( self::OPTION_GROUP, 'nexerp365_api_url', [
			'type'              => 'string',
			'sanitize_callback' => 'esc_url_raw',
			'default'           => $defaults['nexerp365_api_url'],
		] );

		register_setting( self::OPTION_GROUP, 'nexerp365_api_key', [
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => $defaults['nexerp365_api_key'],
		] );

		register_setting( self::OPTION_GROUP, 'nexerp365_cache_ttl', [
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
			'default'           => $defaults['nexerp365_cache_ttl'],
		] );

		register_setting( self::OPTION_GROUP, 'nexerp365_api_timeout', [
			'type'              => 'integer',
			'sanitize_callback' => [ __CLASS__, 'sanitize_timeout' ],
			'default'           => $defaults['nexerp365_api_timeout'],
		] );

		register_setting( self::OPTION_GROUP, 'nexerp365_brand_tag', [
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => $defaults['nexerp365_brand_tag'],
		] );

		register_setting( self::OPTION_GROUP, 'nexerp365_phone_display', [
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => $defaults['nexerp365_phone_display'],
		] );

		register_setting( self::OPTION_GROUP, 'nexerp365_phone_call', [
			'type'              => 'string',
			'sanitize_callback' => [ __CLASS__, 'sanitize_phone_digits' ],
			'default'           => $defaults['nexerp365_phone_call'],
		] );

		register_setting( self::OPTION_GROUP, 'nexerp365_phone_secondary', [
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => $defaults['nexerp365_phone_secondary'],
		] );

		register_setting( self::OPTION_GROUP, 'nexerp365_whatsapp', [
			'type'              => 'string',
			'sanitize_callback' => [ __CLASS__, 'sanitize_phone_digits' ],
			'default'           => $defaults['nexerp365_whatsapp'],
		] );

		register_setting( self::OPTION_GROUP, 'nexerp365_store_location', [
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => $defaults['nexerp365_store_location'],
		] );

		register_setting( self::OPTION_GROUP, 'nexerp365_enable_qr_scanner', [
			'type'              => 'integer',
			'sanitize_callback' => [ __CLASS__, 'sanitize_checkbox' ],
			'default'           => $defaults['nexerp365_enable_qr_scanner'],
		] );

		register_setting( self::OPTION_GROUP, 'nexerp365_status_mappings', [
			'type'              => 'array',
			'sanitize_callback' => [ __CLASS__, 'sanitize_status_mappings' ],
			'default'           => [],
		] );
	}

	/**
	 * Sanitize timeout value between 3 and 30 seconds.
	 *
	 * @param mixed $val Raw value.
	 * @return int
	 */
	public static function sanitize_timeout( $val ) {
		$num = absint( $val );
		return max( 3, min( 30, $num ) );
	}

	/**
	 * Sanitize phone/WhatsApp number to digits and optional leading +.
	 *
	 * @param mixed $val Raw value.
	 * @return string
	 */
	public static function sanitize_phone_digits( $val ) {
		return preg_replace( '/[^0-9+]/', '', sanitize_text_field( (string) $val ) );
	}

	/**
	 * Sanitize checkbox to 1 or 0.
	 *
	 * @param mixed $val Raw value.
	 * @return int
	 */
	public static function sanitize_checkbox( $val ) {
		return ! empty( $val ) ? 1 : 0;
	}

	/**
	 * Sanitize status mappings array.
	 *
	 * @param mixed $raw Raw mappings array.
	 * @return array Associative array keyed by integer status ID.
	 */
	public static function sanitize_status_mappings( $raw ) {
		if ( ! is_array( $raw ) ) {
			return [];
		}

		$allowed_stages = self::get_allowed_stages();
		$clean          = [];

		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['status'] ) || ! is_numeric( $row['status'] ) ) {
				continue;
			}
			$status = (int) $row['status'];
			if ( $status < 0 ) {
				continue;
			}
			$label = isset( $row['label'] ) ? sanitize_text_field( (string) $row['label'] ) : '';
			$stage = isset( $row['stage'] ) ? sanitize_text_field( (string) $row['stage'] ) : '';

			if ( '' === $label || ! in_array( $stage, $allowed_stages, true ) ) {
				continue;
			}

			$clean[ $status ] = [
				'status' => $status,
				'label'  => $label,
				'stage'  => $stage,
			];
		}

		ksort( $clean, SORT_NUMERIC );
		return $clean;
	}

	/**
	 * Get all saved status mappings sorted by status ID ascending.
	 *
	 * @return array
	 */
	public static function get_status_mappings() {
		$raw = get_option( 'nexerp365_status_mappings', [] );
		return self::sanitize_status_mappings( $raw );
	}

	/**
	 * Helper to get an option with its plugin default.
	 *
	 * @param string $key Option name.
	 * @return mixed
	 */
	public static function get_option( $key ) {
		$defaults = self::get_defaults();
		$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
		return get_option( $key, $default );
	}

	/**
	 * AJAX: Save API Configuration tab options without page reload.
	 */
	public static function ajax_save_api_settings() {
		check_ajax_referer( 'nexerp365_rv_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'nexerp365-repair-validator' ) ], 403 );
		}

		$api_url     = isset( $_POST['nexerp365_api_url'] ) ? esc_url_raw( wp_unslash( $_POST['nexerp365_api_url'] ) ) : '';
		$api_key     = isset( $_POST['nexerp365_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['nexerp365_api_key'] ) ) : '';
		$cache_ttl   = isset( $_POST['nexerp365_cache_ttl'] ) ? min( 3600, absint( wp_unslash( $_POST['nexerp365_cache_ttl'] ) ) ) : 60;
		$api_timeout = isset( $_POST['nexerp365_api_timeout'] ) ? self::sanitize_timeout( wp_unslash( $_POST['nexerp365_api_timeout'] ) ) : 12;

		if ( '' === $api_url ) {
			wp_send_json_error( [ 'message' => __( 'Please enter a valid ERP API URL.', 'nexerp365-repair-validator' ) ], 400 );
		}

		update_option( 'nexerp365_api_url', $api_url );
		update_option( 'nexerp365_api_key', $api_key );
		update_option( 'nexerp365_cache_ttl', $cache_ttl );
		update_option( 'nexerp365_api_timeout', $api_timeout );

		wp_send_json_success( [
			'message' => __( 'API settings saved successfully.', 'nexerp365-repair-validator' ),
		] );
	}

	/**
	 * AJAX: Save Store & Tracker UI Settings tab options without page reload.
	 */
	public static function ajax_save_ui_settings() {
		check_ajax_referer( 'nexerp365_rv_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'nexerp365-repair-validator' ) ], 403 );
		}

		$brand_tag       = isset( $_POST['nexerp365_brand_tag'] ) ? sanitize_text_field( wp_unslash( $_POST['nexerp365_brand_tag'] ) ) : '';
		$phone_display   = isset( $_POST['nexerp365_phone_display'] ) ? sanitize_text_field( wp_unslash( $_POST['nexerp365_phone_display'] ) ) : '';
		$phone_call      = isset( $_POST['nexerp365_phone_call'] ) ? self::sanitize_phone_digits( wp_unslash( $_POST['nexerp365_phone_call'] ) ) : '';
		$phone_secondary = isset( $_POST['nexerp365_phone_secondary'] ) ? sanitize_text_field( wp_unslash( $_POST['nexerp365_phone_secondary'] ) ) : '';
		$whatsapp        = isset( $_POST['nexerp365_whatsapp'] ) ? self::sanitize_phone_digits( wp_unslash( $_POST['nexerp365_whatsapp'] ) ) : '';
		$store_location  = isset( $_POST['nexerp365_store_location'] ) ? sanitize_text_field( wp_unslash( $_POST['nexerp365_store_location'] ) ) : '';
		$enable_qr       = ! empty( $_POST['nexerp365_enable_qr_scanner'] ) ? 1 : 0;

		update_option( 'nexerp365_brand_tag', $brand_tag );
		update_option( 'nexerp365_phone_display', $phone_display );
		update_option( 'nexerp365_phone_call', $phone_call );
		update_option( 'nexerp365_phone_secondary', $phone_secondary );
		update_option( 'nexerp365_whatsapp', $whatsapp );
		update_option( 'nexerp365_store_location', $store_location );
		update_option( 'nexerp365_enable_qr_scanner', $enable_qr );

		wp_send_json_success( [
			'message' => __( 'UI settings saved successfully.', 'nexerp365-repair-validator' ),
		] );
	}

	/**
	 * AJAX: Add or update a Status mapping row without page reload.
	 */
	public static function ajax_save_status_mapping() {
		check_ajax_referer( 'nexerp365_rv_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'nexerp365-repair-validator' ) ], 403 );
		}

		$raw_status = isset( $_POST['status'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['status'] ) ) ) : '';
		$label      = isset( $_POST['label'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['label'] ) ) ) : '';
		$stage      = isset( $_POST['stage'] ) ? sanitize_text_field( wp_unslash( $_POST['stage'] ) ) : '';
		$orig_raw   = isset( $_POST['original_status'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['original_status'] ) ) ) : '';

		if ( '' === $raw_status || ! preg_match( '/^\d+$/', $raw_status ) ) {
			wp_send_json_error( [ 'message' => __( 'Status must be a whole number (0 or greater).', 'nexerp365-repair-validator' ) ], 400 );
		}

		$status = (int) $raw_status;
		if ( '' === $label ) {
			wp_send_json_error( [ 'message' => __( 'Label is required.', 'nexerp365-repair-validator' ) ], 400 );
		}

		if ( ! in_array( $stage, self::get_allowed_stages(), true ) ) {
			wp_send_json_error( [ 'message' => __( 'Please select a valid Stage.', 'nexerp365-repair-validator' ) ], 400 );
		}

		$mappings   = self::get_status_mappings();
		$is_editing = '' !== $orig_raw && preg_match( '/^\d+$/', $orig_raw );
		$orig_id    = $is_editing ? (int) $orig_raw : null;

		if ( isset( $mappings[ $status ] ) && ( ! $is_editing || $orig_id !== $status ) ) {
			wp_send_json_error( [
				'message' => sprintf(
					/* translators: %d: status number */
					__( 'Status number %d already exists. Duplicate status numbers are not allowed.', 'nexerp365-repair-validator' ),
					$status
				),
			], 409 );
		}

		if ( $is_editing && null !== $orig_id && $orig_id !== $status ) {
			unset( $mappings[ $orig_id ] );
		}

		$mappings[ $status ] = [
			'status' => $status,
			'label'  => $label,
			'stage'  => $stage,
		];
		ksort( $mappings, SORT_NUMERIC );

		update_option( 'nexerp365_status_mappings', $mappings );

		wp_send_json_success( [
			'message'  => __( 'Status saved successfully.', 'nexerp365-repair-validator' ),
			'mappings' => array_values( $mappings ),
		] );
	}

	/**
	 * AJAX: Delete a Status mapping row without page reload.
	 */
	public static function ajax_delete_status_mapping() {
		check_ajax_referer( 'nexerp365_rv_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'nexerp365-repair-validator' ) ], 403 );
		}

		$raw_status = isset( $_POST['status'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['status'] ) ) ) : '';
		if ( '' === $raw_status || ! preg_match( '/^\d+$/', $raw_status ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid status number.', 'nexerp365-repair-validator' ) ], 400 );
		}

		$status   = (int) $raw_status;
		$mappings = self::get_status_mappings();

		if ( isset( $mappings[ $status ] ) ) {
			unset( $mappings[ $status ] );
			update_option( 'nexerp365_status_mappings', $mappings );
		}

		wp_send_json_success( [
			'message'  => __( 'Status deleted.', 'nexerp365-repair-validator' ),
			'mappings' => array_values( $mappings ),
		] );
	}

	/**
	 * Render Admin Settings & API Connection Test Page with AJAX Tabs (Api, UI, Status).
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$api_url         = self::get_option( 'nexerp365_api_url' );
		$api_key         = self::get_option( 'nexerp365_api_key' );
		$cache_ttl       = self::get_option( 'nexerp365_cache_ttl' );
		$api_timeout     = self::get_option( 'nexerp365_api_timeout' );
		$brand_tag       = self::get_option( 'nexerp365_brand_tag' );
		$phone_display   = self::get_option( 'nexerp365_phone_display' );
		$phone_call      = self::get_option( 'nexerp365_phone_call' );
		$phone_secondary = self::get_option( 'nexerp365_phone_secondary' );
		$whatsapp        = self::get_option( 'nexerp365_whatsapp' );
		$store_location  = self::get_option( 'nexerp365_store_location' );
		$enable_qr       = self::get_option( 'nexerp365_enable_qr_scanner' );
		$status_mappings = array_values( self::get_status_mappings() );
		$stages          = self::get_allowed_stages();
		$admin_nonce     = wp_create_nonce( 'nexerp365_rv_admin' );
		$test_nonce      = wp_create_nonce( 'nexerp365_rv_test_api' );
		?>
		<div class="wrap nexerp365-rv-admin">
			<h1><?php esc_html_e( 'NexErp365 Repair Validator', 'nexerp365-repair-validator' ); ?></h1>
			<p>
				<?php
				printf(
					/* translators: 1: shortcode, 2: page slug */
					esc_html__( 'Configure your NexErp365 ERP API endpoint, UI branding, and status mappings. Use shortcode %1$s on your %2$s page.', 'nexerp365-repair-validator' ),
					'<code>[nexerp365_repair_validator]</code>',
					'<code>/repair-status/</code>'
				);
				?>
			</p>
			<p><strong><?php esc_html_e( 'QR Code URL Format:', 'nexerp365-repair-validator' ); ?></strong> <code><?php echo esc_html( home_url( '/repair-status/?job_id=R123456' ) ); ?></code></p>

			<nav class="nav-tab-wrapper nexerp365-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Plugin Settings Tabs', 'nexerp365-repair-validator' ); ?>">
				<button type="button" class="nav-tab nav-tab-active" data-tab="api" role="tab" aria-selected="true"><?php esc_html_e( 'Api', 'nexerp365-repair-validator' ); ?></button>
				<button type="button" class="nav-tab" data-tab="ui" role="tab" aria-selected="false"><?php esc_html_e( 'UI', 'nexerp365-repair-validator' ); ?></button>
				<button type="button" class="nav-tab" data-tab="status" role="tab" aria-selected="false"><?php esc_html_e( 'Status', 'nexerp365-repair-validator' ); ?></button>
				<button type="button" class="nav-tab" data-tab="about" role="tab" aria-selected="false"><?php esc_html_e( 'About', 'nexerp365-repair-validator' ); ?></button>
			</nav>

			<div id="nexerp365-admin-notice" class="notice" style="display:none;margin:14px 0 0;"><p></p></div>

			<!-- TAB 1: API -->
			<div id="nexerp365-tab-api" class="nexerp365-tab-panel is-active" role="tabpanel">
				<form id="nexerp365-api-form">
					<h2><?php esc_html_e( 'API Configuration', 'nexerp365-repair-validator' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="nexerp365_api_url"><?php esc_html_e( 'ERP API URL', 'nexerp365-repair-validator' ); ?></label></th>
							<td>
								<input type="url" id="nexerp365_api_url" name="nexerp365_api_url" value="<?php echo esc_attr( $api_url ); ?>" class="regular-text" placeholder="https://erp.siriwardanamobile.cc/api/v1/repair/status/guest/check" required />
								<p class="description"><?php esc_html_e( 'Full API endpoint URL. Job Number will be passed as ?job_number=...', 'nexerp365-repair-validator' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="nexerp365_api_key"><?php esc_html_e( 'ERP API Key', 'nexerp365-repair-validator' ); ?></label></th>
							<td>
								<input type="password" id="nexerp365_api_key" name="nexerp365_api_key" value="<?php echo esc_attr( $api_key ); ?>" class="regular-text" autocomplete="off" />
								<button type="button" class="button button-secondary" id="nexerp365-toggle-key"><?php esc_html_e( 'Show', 'nexerp365-repair-validator' ); ?></button>
								<p class="description"><?php esc_html_e( 'Sent securely from WordPress backend via Authorization: Bearer and X-API-Key headers.', 'nexerp365-repair-validator' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="nexerp365_cache_ttl"><?php esc_html_e( 'Response Cache (seconds)', 'nexerp365-repair-validator' ); ?></label></th>
							<td>
								<input type="number" id="nexerp365_cache_ttl" name="nexerp365_cache_ttl" value="<?php echo esc_attr( $cache_ttl ); ?>" min="0" max="3600" class="small-text" />
								<p class="description"><?php esc_html_e( 'Caches lookup responses per Job Number to reduce ERP load. Set to 0 to disable caching.', 'nexerp365-repair-validator' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="nexerp365_api_timeout"><?php esc_html_e( 'Request Timeout (seconds)', 'nexerp365-repair-validator' ); ?></label></th>
							<td>
								<input type="number" id="nexerp365_api_timeout" name="nexerp365_api_timeout" value="<?php echo esc_attr( $api_timeout ); ?>" min="3" max="30" class="small-text" />
								<p class="description"><?php esc_html_e( 'HTTP timeout for ERP requests (3–30 seconds).', 'nexerp365-repair-validator' ); ?></p>
							</td>
						</tr>
					</table>
					<p class="submit">
						<button type="submit" class="button button-primary" id="nexerp365-save-api-btn"><?php esc_html_e( 'Save API Settings', 'nexerp365-repair-validator' ); ?></button>
					</p>
				</form>

				<hr />
				<h2><?php esc_html_e( 'Test API Connection', 'nexerp365-repair-validator' ); ?></h2>
				<p>
					<label for="nexerp365-sample-job" class="screen-reader-text"><?php esc_html_e( 'Optional Sample Job Number', 'nexerp365-repair-validator' ); ?></label>
					<input type="text" id="nexerp365-sample-job" class="regular-text" placeholder="<?php esc_attr_e( 'Optional Sample Job Number (e.g., JOB-0001)', 'nexerp365-repair-validator' ); ?>" style="max-width:280px;margin-right:8px;" />
					<button type="button" id="nexerp365-test-btn" class="button button-secondary"><?php esc_html_e( 'Test Connection', 'nexerp365-repair-validator' ); ?></button>
					<span id="nexerp365-test-result" style="margin-left:12px;font-weight:600;"></span>
				</p>
				<pre id="nexerp365-test-preview" style="display:none;background:#f8fafc;border:1px solid #cbd5e1;padding:12px;border-radius:6px;max-width:720px;max-height:260px;overflow:auto;"></pre>
			</div>

			<!-- TAB 2: UI -->
			<div id="nexerp365-tab-ui" class="nexerp365-tab-panel" role="tabpanel" style="display:none;">
				<form id="nexerp365-ui-form">
					<h2><?php esc_html_e( 'Store & Tracker UI Settings', 'nexerp365-repair-validator' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="nexerp365_brand_tag"><?php esc_html_e( 'Brand Tag', 'nexerp365-repair-validator' ); ?></label></th>
							<td>
								<input type="text" id="nexerp365_brand_tag" name="nexerp365_brand_tag" value="<?php echo esc_attr( $brand_tag ); ?>" class="regular-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="nexerp365_phone_display"><?php esc_html_e( 'Primary Phone (Display)', 'nexerp365-repair-validator' ); ?></label></th>
							<td>
								<input type="text" id="nexerp365_phone_display" name="nexerp365_phone_display" value="<?php echo esc_attr( $phone_display ); ?>" class="regular-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="nexerp365_phone_call"><?php esc_html_e( 'Primary Phone (tel: Link)', 'nexerp365-repair-validator' ); ?></label></th>
							<td>
								<input type="text" id="nexerp365_phone_call" name="nexerp365_phone_call" value="<?php echo esc_attr( $phone_call ); ?>" class="regular-text" />
								<p class="description"><?php esc_html_e( 'Digits only (or with +country code) used for the clickable Call button.', 'nexerp365-repair-validator' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="nexerp365_phone_secondary"><?php esc_html_e( 'Secondary Phone (Display)', 'nexerp365-repair-validator' ); ?></label></th>
							<td>
								<input type="text" id="nexerp365_phone_secondary" name="nexerp365_phone_secondary" value="<?php echo esc_attr( $phone_secondary ); ?>" class="regular-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="nexerp365_whatsapp"><?php esc_html_e( 'WhatsApp Number', 'nexerp365-repair-validator' ); ?></label></th>
							<td>
								<input type="text" id="nexerp365_whatsapp" name="nexerp365_whatsapp" value="<?php echo esc_attr( $whatsapp ); ?>" class="regular-text" placeholder="94773858083" />
								<p class="description"><?php esc_html_e( 'International format without spaces or + (e.g., 94773858083).', 'nexerp365-repair-validator' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="nexerp365_store_location"><?php esc_html_e( 'Store Location', 'nexerp365-repair-validator' ); ?></label></th>
							<td>
								<input type="text" id="nexerp365_store_location" name="nexerp365_store_location" value="<?php echo esc_attr( $store_location ); ?>" class="regular-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'In-Page QR Camera Scanner', 'nexerp365-repair-validator' ); ?></th>
							<td>
								<label for="nexerp365_enable_qr_scanner">
									<input type="checkbox" id="nexerp365_enable_qr_scanner" name="nexerp365_enable_qr_scanner" value="1" <?php checked( 1, (int) $enable_qr ); ?> />
									<?php esc_html_e( 'Show a "Scan QR" button in the tracker search bar (supported browsers).', 'nexerp365-repair-validator' ); ?>
								</label>
							</td>
						</tr>
					</table>
					<p class="submit">
						<button type="submit" class="button button-primary" id="nexerp365-save-ui-btn"><?php esc_html_e( 'Save UI Settings', 'nexerp365-repair-validator' ); ?></button>
					</p>
				</form>
			</div>

			<!-- TAB 3: STATUS -->
			<div id="nexerp365-tab-status" class="nexerp365-tab-panel" role="tabpanel" style="display:none;">
				<div class="nexerp365-status-toolbar">
					<div>
						<h2 style="margin:0 0 4px;"><?php esc_html_e( 'Status & Stage Mapping', 'nexerp365-repair-validator' ); ?></h2>
						<p class="description" style="margin:0;"><?php esc_html_e( 'Map ERP current_status_id numbers to custom frontend CURRENT STATUS labels and progress stages.', 'nexerp365-repair-validator' ); ?></p>
					</div>
					<button type="button" id="nexerp365-add-status-btn" class="button button-primary"><?php esc_html_e( 'Add Status', 'nexerp365-repair-validator' ); ?></button>
				</div>

				<table class="wp-list-table widefat fixed striped nexerp365-status-table" id="nexerp365-status-table">
					<thead>
						<tr>
							<th scope="col" style="width:120px;"><?php esc_html_e( 'Status', 'nexerp365-repair-validator' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Label', 'nexerp365-repair-validator' ); ?></th>
							<th scope="col" style="width:180px;"><?php esc_html_e( 'Stage', 'nexerp365-repair-validator' ); ?></th>
							<th scope="col" style="width:190px;"><?php esc_html_e( 'Action', 'nexerp365-repair-validator' ); ?></th>
						</tr>
					</thead>
					<tbody id="nexerp365-status-tbody"></tbody>
				</table>
			</div>

			<div id="nexerp365-tab-about" class="nexerp365-tab-panel" style="display:none;">
				<div style="max-width:720px;">
					<h2><?php echo esc_html( sprintf( 'Nextgenware Repair Validator v%s', NEXERP365_RV_VERSION ) ); ?></h2>
					<p class="description"><?php esc_html_e( 'Free & Open-Source Lightweight ERP Repair Status Tracker with QR Scanner.', 'nexerp365-repair-validator' ); ?></p>

					<table class="widefat striped" style="margin:16px 0;">
						<tbody>
							<tr><th><?php esc_html_e( 'Plugin Name', 'nexerp365-repair-validator' ); ?></th><td>Nextgenware Repair Validator</td></tr>
							<tr><th><?php esc_html_e( 'Version', 'nexerp365-repair-validator' ); ?></th><td><?php echo esc_html( NEXERP365_RV_VERSION ); ?></td></tr>
							<tr><th><?php esc_html_e( 'Developer', 'nexerp365-repair-validator' ); ?></th><td>H.G Akila Madhushanka</td></tr>
							<tr><th><?php esc_html_e( 'Portfolio', 'nexerp365-repair-validator' ); ?></th><td><a href="https://akilama471.github.io" target="_blank" rel="noopener noreferrer">akilama471.github.io</a></td></tr>
							<tr><th><?php esc_html_e( 'GitHub', 'nexerp365-repair-validator' ); ?></th><td><a href="https://github.com/akilama471" target="_blank" rel="noopener noreferrer">https://github.com/akilama471</a></td></tr>
							<tr><th><?php esc_html_e( 'Email', 'nexerp365-repair-validator' ); ?></th><td><a href="mailto:developer.akila5@gmail.com">developer.akila5@gmail.com</a></td></tr>
							<tr><th><?php esc_html_e( 'Organization', 'nexerp365-repair-validator' ); ?></th><td>Nextgenware</td></tr>
							<tr><th><?php esc_html_e( 'Organization Website', 'nexerp365-repair-validator' ); ?></th><td><a href="https://nextgenware.lk" target="_blank" rel="noopener noreferrer">https://nextgenware.lk</a></td></tr>
							<tr><th><?php esc_html_e( 'License', 'nexerp365-repair-validator' ); ?></th><td>GNU GPLv3</td></tr>
						</tbody>
					</table>

					<h3><?php esc_html_e( 'Why This Plugin Was Created', 'nexerp365-repair-validator' ); ?></h3>
					<p><?php esc_html_e( 'Created to provide a fast, lightweight, 100% free and open-source ERP repair status tracker with QR auto-fill and caching without paid subscriptions or bloat.', 'nexerp365-repair-validator' ); ?></p>
				</div>
			</div>
		</div>

		<style>
			.nexerp365-tabs { margin-top: 12px; }
			.nexerp365-tabs .nav-tab { cursor: pointer; }
			.nexerp365-tab-panel { padding-top: 12px; }
			.nexerp365-status-toolbar {
				display: flex;
				justify-content: space-between;
				align-items: center;
				gap: 12px;
				margin: 12px 0 14px;
			}
			.nexerp365-status-table input[type="number"],
			.nexerp365-status-table input[type="text"],
			.nexerp365-status-table select {
				width: 100%;
				max-width: 100%;
			}
			.nexerp365-stage-pill {
				display: inline-block;
				padding: 3px 10px;
				border-radius: 999px;
				font-size: 12px;
				font-weight: 600;
				background: #e2e8f0;
				color: #0f172a;
			}
			.nexerp365-row-actions { display: flex; gap: 6px; flex-wrap: wrap; }
		</style>

		<script>
		(function () {
			var adminNonce = '<?php echo esc_js( $admin_nonce ); ?>';
			var testNonce = '<?php echo esc_js( $test_nonce ); ?>';
			var allowedStages = <?php echo wp_json_encode( $stages ); ?>;
			var statusMappings = <?php echo wp_json_encode( $status_mappings ); ?>;

			var noticeEl = document.getElementById('nexerp365-admin-notice');
			function showNotice(message, isSuccess) {
				if (!noticeEl) {
					return;
				}
				noticeEl.className = 'notice ' + (isSuccess ? 'notice-success' : 'notice-error');
				noticeEl.querySelector('p').textContent = message;
				noticeEl.style.display = 'block';
			}

			function hideNotice() {
				if (noticeEl) {
					noticeEl.style.display = 'none';
				}
			}

			// Tab switching without page refresh.
			var tabButtons = document.querySelectorAll('.nexerp365-tabs .nav-tab');
			var tabPanels = document.querySelectorAll('.nexerp365-tab-panel');
			function activateTab(tabName) {
				tabButtons.forEach(function (btn) {
					var active = btn.getAttribute('data-tab') === tabName;
					btn.classList.toggle('nav-tab-active', active);
					btn.setAttribute('aria-selected', active ? 'true' : 'false');
				});
				tabPanels.forEach(function (panel) {
					panel.style.display = panel.id === 'nexerp365-tab-' + tabName ? 'block' : 'none';
				});
				hideNotice();
			}

			tabButtons.forEach(function (btn) {
				btn.addEventListener('click', function () {
					var tab = btn.getAttribute('data-tab');
					activateTab(tab);
					if (window.history && window.history.replaceState) {
						window.history.replaceState(null, '', '#tab=' + tab);
					}
				});
			});

			if (window.location.hash && window.location.hash.indexOf('#tab=') === 0) {
				var hashTab = window.location.hash.replace('#tab=', '');
				if (document.getElementById('nexerp365-tab-' + hashTab)) {
					activateTab(hashTab);
				}
			}

			// API Key Show/Hide toggle.
			var toggleBtn = document.getElementById('nexerp365-toggle-key');
			var keyInput = document.getElementById('nexerp365_api_key');
			if (toggleBtn && keyInput) {
				toggleBtn.addEventListener('click', function () {
					var isPass = keyInput.type === 'password';
					keyInput.type = isPass ? 'text' : 'password';
					toggleBtn.textContent = isPass ? '<?php echo esc_js( __( 'Hide', 'nexerp365-repair-validator' ) ); ?>' : '<?php echo esc_js( __( 'Show', 'nexerp365-repair-validator' ) ); ?>';
				});
			}

			// Save API Settings via AJAX.
			var apiForm = document.getElementById('nexerp365-api-form');
			if (apiForm) {
				apiForm.addEventListener('submit', function (e) {
					e.preventDefault();
					var btn = document.getElementById('nexerp365-save-api-btn');
					btn.disabled = true;
					hideNotice();

					var data = new FormData(apiForm);
					data.append('action', 'nexerp365_save_api_settings');
					data.append('nonce', adminNonce);

					fetch(ajaxurl, { method: 'POST', body: data })
						.then(function (r) { return r.json(); })
						.then(function (res) {
							showNotice(
								(res.data && res.data.message) ? res.data.message : 'Unexpected response.',
								Boolean(res.success)
							);
						})
						.catch(function (err) {
							showNotice('Request failed: ' + err.message, false);
						})
						.finally(function () {
							btn.disabled = false;
						});
				});
			}

			// Save UI Settings via AJAX.
			var uiForm = document.getElementById('nexerp365-ui-form');
			if (uiForm) {
				uiForm.addEventListener('submit', function (e) {
					e.preventDefault();
					var btn = document.getElementById('nexerp365-save-ui-btn');
					btn.disabled = true;
					hideNotice();

					var data = new FormData(uiForm);
					data.append('action', 'nexerp365_save_ui_settings');
					data.append('nonce', adminNonce);

					fetch(ajaxurl, { method: 'POST', body: data })
						.then(function (r) { return r.json(); })
						.then(function (res) {
							showNotice(
								(res.data && res.data.message) ? res.data.message : 'Unexpected response.',
								Boolean(res.success)
							);
						})
						.catch(function (err) {
							showNotice('Request failed: ' + err.message, false);
						})
						.finally(function () {
							btn.disabled = false;
						});
				});
			}

			// Test API Connection.
			var testBtn = document.getElementById('nexerp365-test-btn');
			if (testBtn) {
				testBtn.addEventListener('click', function () {
					var out = document.getElementById('nexerp365-test-result');
					var preview = document.getElementById('nexerp365-test-preview');
					var sampleJob = (document.getElementById('nexerp365-sample-job').value || '').trim();

					testBtn.disabled = true;
					out.style.color = '#475569';
					out.textContent = '<?php echo esc_js( __( 'Testing connection...', 'nexerp365-repair-validator' ) ); ?>';
					preview.style.display = 'none';
					preview.textContent = '';

					var data = new FormData();
					data.append('action', 'nexerp365_test_api');
					data.append('nonce', testNonce);
					if (sampleJob) {
						data.append('sample_job_id', sampleJob);
					}

					fetch(ajaxurl, { method: 'POST', body: data })
						.then(function (r) { return r.json(); })
						.then(function (res) {
							out.style.color = res.success ? '#15803d' : '#b91c1c';
							out.textContent = (res.data && res.data.message) ? res.data.message : 'Unexpected response.';
							if (res.data && res.data.preview) {
								preview.textContent = res.data.preview;
								preview.style.display = 'block';
							}
						})
						.catch(function (err) {
							out.style.color = '#b91c1c';
							out.textContent = 'Request failed: ' + err.message;
						})
						.finally(function () {
							testBtn.disabled = false;
						});
				});
			}

			// Status Tab Table Logic.
			var tbody = document.getElementById('nexerp365-status-tbody');
			var addStatusBtn = document.getElementById('nexerp365-add-status-btn');

			function buildStageSelect(selectedStage) {
				var sel = document.createElement('select');
				var placeholder = document.createElement('option');
				placeholder.value = '';
				placeholder.textContent = '<?php echo esc_js( __( 'Select Stage', 'nexerp365-repair-validator' ) ); ?>';
				sel.appendChild(placeholder);

				allowedStages.forEach(function (st) {
					var opt = document.createElement('option');
					opt.value = st;
					opt.textContent = st;
					if (st === selectedStage) {
						opt.selected = true;
					}
					sel.appendChild(opt);
				});
				return sel;
			}

			function buildEditableRow(rowData, isNew) {
				var tr = document.createElement('tr');
				tr.setAttribute('data-editing', '1');
				if (!isNew && rowData) {
					tr.setAttribute('data-original-status', String(rowData.status));
				}

				// Column 1: Status (Number >= 0)
				var tdStatus = document.createElement('td');
				var statusInput = document.createElement('input');
				statusInput.type = 'number';
				statusInput.min = '0';
				statusInput.step = '1';
				statusInput.required = true;
				statusInput.placeholder = '0';
				statusInput.value = (!isNew && rowData) ? String(rowData.status) : '';
				tdStatus.appendChild(statusInput);

				// Column 2: Label (Text required)
				var tdLabel = document.createElement('td');
				var labelInput = document.createElement('input');
				labelInput.type = 'text';
				labelInput.required = true;
				labelInput.placeholder = '<?php echo esc_js( __( 'e.g., Job Created', 'nexerp365-repair-validator' ) ); ?>';
				labelInput.value = (!isNew && rowData) ? rowData.label : '';
				tdLabel.appendChild(labelInput);

				// Column 3: Stage (Dropdown)
				var tdStage = document.createElement('td');
				var stageSelect = buildStageSelect((!isNew && rowData) ? rowData.stage : '');
				tdStage.appendChild(stageSelect);

				// Column 4: Action (Save + Cancel)
				var tdAction = document.createElement('td');
				var actionsWrap = document.createElement('div');
				actionsWrap.className = 'nexerp365-row-actions';

				var saveBtn = document.createElement('button');
				saveBtn.type = 'button';
				saveBtn.className = 'button button-primary button-small';
				saveBtn.textContent = '<?php echo esc_js( __( 'Save', 'nexerp365-repair-validator' ) ); ?>';

				var cancelBtn = document.createElement('button');
				cancelBtn.type = 'button';
				cancelBtn.className = 'button button-secondary button-small';
				cancelBtn.textContent = '<?php echo esc_js( __( 'Cancel', 'nexerp365-repair-validator' ) ); ?>';

				saveBtn.addEventListener('click', function () {
					hideNotice();
					var rawStatus = (statusInput.value || '').trim();
					var labelVal = (labelInput.value || '').trim();
					var stageVal = stageSelect.value;

					if (!/^\d+$/.test(rawStatus)) {
						showNotice('<?php echo esc_js( __( 'Status must be a whole number (0 or greater).', 'nexerp365-repair-validator' ) ); ?>', false);
						statusInput.focus();
						return;
					}
					var numStatus = parseInt(rawStatus, 10);
					var origStatus = tr.getAttribute('data-original-status');
					var isDuplicate = statusMappings.some(function (m) {
						return m.status === numStatus && (origStatus === null || parseInt(origStatus, 10) !== numStatus);
					});
					if (isDuplicate) {
						showNotice('<?php echo esc_js( __( 'Duplicate Status number is not allowed.', 'nexerp365-repair-validator' ) ); ?>', false);
						statusInput.focus();
						return;
					}
					if (!labelVal) {
						showNotice('<?php echo esc_js( __( 'Label is required.', 'nexerp365-repair-validator' ) ); ?>', false);
						labelInput.focus();
						return;
					}
					if (!stageVal) {
						showNotice('<?php echo esc_js( __( 'Please select a Stage.', 'nexerp365-repair-validator' ) ); ?>', false);
						stageSelect.focus();
						return;
					}

					saveBtn.disabled = true;
					var data = new FormData();
					data.append('action', 'nexerp365_save_status_mapping');
					data.append('nonce', adminNonce);
					data.append('status', String(numStatus));
					data.append('label', labelVal);
					data.append('stage', stageVal);
					if (origStatus !== null) {
						data.append('original_status', origStatus);
					}

					fetch(ajaxurl, { method: 'POST', body: data })
						.then(function (r) { return r.json(); })
						.then(function (res) {
							if (res.success && res.data && Array.isArray(res.data.mappings)) {
								statusMappings = res.data.mappings;
								renderStatusTable();
								showNotice(res.data.message || 'Saved.', true);
							} else {
								showNotice((res.data && res.data.message) ? res.data.message : 'Error saving status.', false);
								saveBtn.disabled = false;
							}
						})
						.catch(function (err) {
							showNotice('Request failed: ' + err.message, false);
							saveBtn.disabled = false;
						});
				});

				cancelBtn.addEventListener('click', function () {
					hideNotice();
					renderStatusTable();
				});

				actionsWrap.appendChild(saveBtn);
				actionsWrap.appendChild(cancelBtn);
				tdAction.appendChild(actionsWrap);

				tr.appendChild(tdStatus);
				tr.appendChild(tdLabel);
				tr.appendChild(tdStage);
				tr.appendChild(tdAction);
				return tr;
			}

			function buildReadonlyRow(rowData) {
				var tr = document.createElement('tr');

				var tdStatus = document.createElement('td');
				var strong = document.createElement('strong');
				strong.textContent = String(rowData.status);
				tdStatus.appendChild(strong);

				var tdLabel = document.createElement('td');
				tdLabel.textContent = rowData.label;

				var tdStage = document.createElement('td');
				var pill = document.createElement('span');
				pill.className = 'nexerp365-stage-pill';
				pill.textContent = rowData.stage;
				tdStage.appendChild(pill);

				var tdAction = document.createElement('td');
				var actionsWrap = document.createElement('div');
				actionsWrap.className = 'nexerp365-row-actions';

				var editBtn = document.createElement('button');
				editBtn.type = 'button';
				editBtn.className = 'button button-secondary button-small';
				editBtn.textContent = '<?php echo esc_js( __( 'Edit', 'nexerp365-repair-validator' ) ); ?>';
				editBtn.addEventListener('click', function () {
					hideNotice();
					var editableTr = buildEditableRow(rowData, false);
					tr.parentNode.replaceChild(editableTr, tr);
				});

				var deleteBtn = document.createElement('button');
				deleteBtn.type = 'button';
				deleteBtn.className = 'button button-link-delete button-small';
				deleteBtn.textContent = '<?php echo esc_js( __( 'Delete', 'nexerp365-repair-validator' ) ); ?>';
				deleteBtn.addEventListener('click', function () {
					hideNotice();
					deleteBtn.disabled = true;

					var data = new FormData();
					data.append('action', 'nexerp365_delete_status_mapping');
					data.append('nonce', adminNonce);
					data.append('status', String(rowData.status));

					fetch(ajaxurl, { method: 'POST', body: data })
						.then(function (r) { return r.json(); })
						.then(function (res) {
							if (res.success && res.data && Array.isArray(res.data.mappings)) {
								statusMappings = res.data.mappings;
								renderStatusTable();
								showNotice(res.data.message || 'Deleted.', true);
							} else {
								showNotice((res.data && res.data.message) ? res.data.message : 'Error deleting status.', false);
								deleteBtn.disabled = false;
							}
						})
						.catch(function (err) {
							showNotice('Request failed: ' + err.message, false);
							deleteBtn.disabled = false;
						});
				});

				actionsWrap.appendChild(editBtn);
				actionsWrap.appendChild(deleteBtn);
				tdAction.appendChild(actionsWrap);

				tr.appendChild(tdStatus);
				tr.appendChild(tdLabel);
				tr.appendChild(tdStage);
				tr.appendChild(tdAction);
				return tr;
			}

			function renderStatusTable() {
				if (!tbody) {
					return;
				}
				tbody.innerHTML = '';

				if (!statusMappings.length) {
					var emptyTr = document.createElement('tr');
					emptyTr.className = 'nexerp365-empty-row';
					var emptyTd = document.createElement('td');
					emptyTd.colSpan = 4;
					emptyTd.textContent = '<?php echo esc_js( __( 'No custom status mappings configured yet. Click "Add Status" to add one.', 'nexerp365-repair-validator' ) ); ?>';
					emptyTr.appendChild(emptyTd);
					tbody.appendChild(emptyTr);
					return;
				}

				statusMappings.forEach(function (row) {
					tbody.appendChild(buildReadonlyRow(row));
				});
			}

			if (addStatusBtn) {
				addStatusBtn.addEventListener('click', function () {
					hideNotice();
					var emptyRow = tbody.querySelector('.nexerp365-empty-row');
					if (emptyRow) {
						emptyRow.remove();
					}
					var newRow = buildEditableRow(null, true);
					tbody.appendChild(newRow);
					var firstInput = newRow.querySelector('input[type="number"]');
					if (firstInput) {
						firstInput.focus();
					}
				});
			}

			renderStatusTable();
		})();
		</script>
		<?php
	}
}
