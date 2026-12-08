<?php
/**
 * Admin menu, Settings API registration, and settings page UI.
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
		];
	}

	/**
	 * Register admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', [ __CLASS__, 'register_menu' ], 20 );
		add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );

		if ( defined( 'NEXERP365_RV_BASENAME' ) ) {
			add_filter( 'plugin_action_links_' . NEXERP365_RV_BASENAME, [ __CLASS__, 'add_plugin_action_links' ] );
		}
	}

	/**
	 * Add "Dashboard" action link to the left of "Deactivate" on the Plugins page.
	 *
	 * @param array $actions Existing plugin action links.
	 * @return array
	 */
	public static function add_plugin_action_links( $actions ) {
		$dashboard_url  = admin_url( 'admin.php?page=' . self::SUBMENU_SLUG );
		$dashboard_link = '<a href="' . esc_url( $dashboard_url ) . '">' . esc_html__( 'Dashboard', 'nexerp365-repair-validator' ) . '</a>';

		return array_merge( [ 'dashboard' => $dashboard_link ], $actions );
	}

	/**
	 * Register "Nextgenware" top-level menu (if missing) and "Repair Validator" submenu.
	 */
	public static function register_menu() {
		global $menu;
		$parent_slug = self::MENU_SLUG;
		$menu_exists = false;

		if ( is_array( $menu ) ) {
			foreach ( $menu as $item ) {
				if ( isset( $item[2] ) && $item[2] === $parent_slug ) {
					$menu_exists = true;
					break;
				}
			}
		}

		if ( ! $menu_exists ) {
			add_menu_page(
				'Nextgenware',
				'Nextgenware',
				'manage_options',
				$parent_slug,
				[ __CLASS__, 'render_page' ],
				'dashicons-admin-tools',
				58
			);
		}

		add_submenu_page(
			$parent_slug,
			__( 'NexErp365 Repair Validator', 'nexerp365-repair-validator' ),
			__( 'Repair Validator', 'nexerp365-repair-validator' ),
			'manage_options',
			self::SUBMENU_SLUG,
			[ __CLASS__, 'render_page' ]
		);

		if ( ! $menu_exists ) {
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
	 * Render Admin Settings & API Connection Test Page.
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
		$test_nonce      = wp_create_nonce( 'nexerp365_rv_test_api' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'NexErp365 Repair Validator', 'nexerp365-repair-validator' ); ?></h1>
			<p>
				<?php
				printf(
					/* translators: 1: shortcode, 2: page slug */
					esc_html__( 'Configure your NexErp365 ERP API endpoint, caching, and store branding. Use shortcode %1$s on your %2$s page.', 'nexerp365-repair-validator' ),
					'<code>[nexerp365_repair_validator]</code>',
					'<code>/repair-status/</code>'
				);
				?>
			</p>
			<p><strong><?php esc_html_e( 'QR Code URL Format:', 'nexerp365-repair-validator' ); ?></strong> <code><?php echo esc_html( home_url( '/repair-status/?job_id=R123456' ) ); ?></code></p>

			<form method="post" action="options.php">
				<?php settings_fields( self::OPTION_GROUP ); ?>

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
							<p class="description"><?php esc_html_e( 'Caches lookup responses per Job ID to reduce ERP load. Set to 0 to disable caching.', 'nexerp365-repair-validator' ); ?></p>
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

				<hr />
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

				<?php submit_button( __( 'Save Settings', 'nexerp365-repair-validator' ) ); ?>
			</form>

			<hr />
			<h2><?php esc_html_e( 'Test API Connection', 'nexerp365-repair-validator' ); ?></h2>
			<p>
				<label for="nexerp365-sample-job" class="screen-reader-text"><?php esc_html_e( 'Optional Sample Job ID', 'nexerp365-repair-validator' ); ?></label>
				<input type="text" id="nexerp365-sample-job" class="regular-text" placeholder="<?php esc_attr_e( 'Optional Sample Job ID (e.g., R123456)', 'nexerp365-repair-validator' ); ?>" style="max-width:260px;margin-right:8px;" />
				<button type="button" id="nexerp365-test-btn" class="button button-secondary"><?php esc_html_e( 'Test Connection', 'nexerp365-repair-validator' ); ?></button>
				<span id="nexerp365-test-result" style="margin-left:12px;font-weight:600;"></span>
			</p>
			<pre id="nexerp365-test-preview" style="display:none;background:#f8fafc;border:1px solid #cbd5e1;padding:12px;border-radius:6px;max-width:720px;max-height:260px;overflow:auto;"></pre>

			<hr />
			<h2><?php esc_html_e( 'Developer & Social Links', 'nexerp365-repair-validator' ); ?></h2>
			<p>
				Developed by <strong>H.G Akila Madhushanka</strong> &mdash;
				<a href="https://www.nextgenware.lk" target="_blank" rel="noopener">Website</a> |
				<a href="https://github.com/akilama471" target="_blank" rel="noopener">GitHub</a> |
				<a href="https://akilama471.github.io" target="_blank" rel="noopener">Portfolio</a>
			</p>
		</div>
		<script>
		(function () {
			var toggleBtn = document.getElementById('nexerp365-toggle-key');
			var keyInput = document.getElementById('nexerp365_api_key');
			if (toggleBtn && keyInput) {
				toggleBtn.addEventListener('click', function () {
					var isPass = keyInput.type === 'password';
					keyInput.type = isPass ? 'text' : 'password';
					toggleBtn.textContent = isPass ? '<?php echo esc_js( __( 'Hide', 'nexerp365-repair-validator' ) ); ?>' : '<?php echo esc_js( __( 'Show', 'nexerp365-repair-validator' ) ); ?>';
				});
			}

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
					data.append('nonce', '<?php echo esc_js( $test_nonce ); ?>');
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
		})();
		</script>
		<?php
	}
}
