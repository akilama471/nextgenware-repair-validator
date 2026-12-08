<?php
/**
 * Plugin Name:       NexErp365 Reapir Validator
 * Plugin URI:        https://github.com/akilama471
 * Description:       Lightweight ERP Repair Status Tracker with QR code auto-fill/auto-submit and Nextgenware Admin API settings.
 * Version:           1.0.0
 * Author:            H.G Akila Madhushanka
 * Author URI:        https://github.com/akilama471
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Text Domain:       nexerp365-repair-validator
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NEXERP365_RV_VERSION', '1.0.0' );
define( 'NEXERP365_RV_DIR', plugin_dir_path( __FILE__ ) );
define( 'NEXERP365_RV_URL', plugin_dir_url( __FILE__ ) );

/**
 * Add author & social links to the Plugins page row meta.
 */
add_filter( 'plugin_row_meta', function ( $links, $file ) {
	if ( plugin_basename( __FILE__ ) === $file ) {
		$links['ngw_web']    = '<a href="' . esc_url( 'https://www.nextgenware.lk' ) . '" target="_blank" rel="noopener">Nextgenware</a>';
		$links['ngw_github'] = '<a href="' . esc_url( 'https://github.com/akilama471' ) . '" target="_blank" rel="noopener">GitHub</a>';
		$links['ngw_port']   = '<a href="' . esc_url( 'https://akilama471.github.io' ) . '" target="_blank" rel="noopener">Portfolio</a>';
	}
	return $links;
}, 10, 2 );

/**
 * Register "Nextgenware" top-level menu and "NexErp365 Repair Validator" submenu.
 */
add_action( 'admin_menu', function () {
	global $menu;
	$parent_slug = 'nextgenware';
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
			'nexerp365_rv_render_admin_page',
			'dashicons-admin-tools',
			58
		);
	}

	add_submenu_page(
		$parent_slug,
		'NexErp365 Repair Validator',
		'Repair Validator',
		'manage_options',
		$parent_slug,
		'nexerp365_rv_render_admin_page'
	);
} );

/**
 * Register plugin settings.
 */
add_action( 'admin_init', function () {
	register_setting( 'nexerp365_rv_settings', 'nexerp365_api_url', [
		'type'              => 'string',
		'sanitize_callback' => 'esc_url_raw',
		'default'           => '',
	] );
	register_setting( 'nexerp365_rv_settings', 'nexerp365_api_key', [
		'type'              => 'string',
		'sanitize_callback' => 'sanitize_text_field',
		'default'           => '',
	] );
} );

/**
 * Render Admin Settings & API Connection Test Page.
 */
function nexerp365_rv_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$api_url    = get_option( 'nexerp365_api_url', '' );
	$api_key    = get_option( 'nexerp365_api_key', '' );
	$test_nonce = wp_create_nonce( 'nexerp365_rv_test_api' );
	?>
	<div class="wrap">
		<h1>NexErp365 Repair Validator</h1>
		<p>Configure your NexErp365 ERP API endpoint and key. Use shortcode <code>[nexerp365_repair_validator]</code> on your <code>/repair-status/</code> page.</p>
		<p><strong>QR Code URL Format:</strong> <code><?php echo esc_html( home_url( '/repair-status/?job_id=R123456' ) ); ?></code></p>

		<form method="post" action="options.php">
			<?php settings_fields( 'nexerp365_rv_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="nexerp365_api_url">ERP API URL</label></th>
					<td>
						<input type="url" id="nexerp365_api_url" name="nexerp365_api_url" value="<?php echo esc_attr( $api_url ); ?>" class="regular-text" placeholder="https://erp.example.com/api/repair-status" required />
						<p class="description">Full API endpoint URL. Job ID will be passed as <code>?job_id=...</code>.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="nexerp365_api_key">ERP API Key</label></th>
					<td>
						<input type="password" id="nexerp365_api_key" name="nexerp365_api_key" value="<?php echo esc_attr( $api_key ); ?>" class="regular-text" autocomplete="off" />
						<p class="description">Sent securely from WordPress backend via <code>Authorization: Bearer</code> and <code>X-API-Key</code> headers.</p>
					</td>
				</tr>
			</table>
			<?php submit_button( 'Save Settings' ); ?>
		</form>

		<hr />
		<h2>Test API Connection</h2>
		<p>
			<button type="button" id="nexerp365-test-btn" class="button button-secondary">Test Connection</button>
			<span id="nexerp365-test-result" style="margin-left:12px;font-weight:600;"></span>
		</p>

		<hr />
		<h2>Developer &amp; Social Links</h2>
		<p>
			Developed by <strong>H.G Akila Madhushanka</strong> &mdash;
			<a href="https://www.nextgenware.lk" target="_blank" rel="noopener">Website</a> |
			<a href="https://github.com/akilama471" target="_blank" rel="noopener">GitHub</a> |
			<a href="https://akilama471.github.io" target="_blank" rel="noopener">Portfolio</a>
		</p>
	</div>
	<script>
	document.getElementById('nexerp365-test-btn').addEventListener('click', function () {
		var btn = this;
		var out = document.getElementById('nexerp365-test-result');
		btn.disabled = true;
		out.style.color = '#475569';
		out.textContent = 'Testing connection...';

		var data = new FormData();
		data.append('action', 'nexerp365_test_api');
		data.append('nonce', '<?php echo esc_js( $test_nonce ); ?>');

		fetch(ajaxurl, { method: 'POST', body: data })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				out.style.color = res.success ? '#15803d' : '#b91c1c';
				out.textContent = (res.data && res.data.message) ? res.data.message : 'Unexpected response.';
			})
			.catch(function (err) {
				out.style.color = '#b91c1c';
				out.textContent = 'Request failed: ' + err.message;
			})
			.finally(function () {
				btn.disabled = false;
			});
	});
	</script>
	<?php
}

/**
 * Admin AJAX: Test ERP API Connection.
 */
add_action( 'wp_ajax_nexerp365_test_api', function () {
	check_ajax_referer( 'nexerp365_rv_test_api', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( [ 'message' => 'Unauthorized.' ], 403 );
	}

	$api_url = get_option( 'nexerp365_api_url', '' );
	$api_key = get_option( 'nexerp365_api_key', '' );

	if ( empty( $api_url ) ) {
		wp_send_json_error( [ 'message' => 'Please save an ERP API URL first.' ] );
	}

	$headers = [ 'Accept' => 'application/json' ];
	if ( ! empty( $api_key ) ) {
		$headers['Authorization'] = 'Bearer ' . $api_key;
		$headers['X-API-Key']     = $api_key;
	}

	$response = wp_remote_get( $api_url, [
		'timeout' => 10,
		'headers' => $headers,
	] );

	if ( is_wp_error( $response ) ) {
		wp_send_json_error( [ 'message' => 'Connection error: ' . $response->get_error_message() ] );
	}

	$code = wp_remote_retrieve_response_code( $response );
	if ( $code >= 200 && $code < 400 ) {
		wp_send_json_success( [ 'message' => 'Connected successfully (HTTP ' . $code . ').' ] );
	}

	wp_send_json_error( [ 'message' => 'API responded with HTTP ' . $code . '.' ] );
} );

/**
 * Frontend AJAX: Proxy Repair Status Lookup to ERP API.
 */
function nexerp365_rv_ajax_check_repair() {
	check_ajax_referer( 'nexerp365_rv_lookup', 'nonce' );

	$job_id = isset( $_POST['job_id'] ) ? sanitize_text_field( wp_unslash( $_POST['job_id'] ) ) : '';
	if ( empty( $job_id ) ) {
		wp_send_json_error( [ 'message' => 'කරුණාකර Job Number එක ඇතුළත් කරන්න.' ] );
	}

	$api_url = get_option( 'nexerp365_api_url', '' );
	$api_key = get_option( 'nexerp365_api_key', '' );

	if ( empty( $api_url ) ) {
		wp_send_json_error( [ 'message' => 'ERP API is not configured.' ] );
	}

	$request_url = add_query_arg( [ 'job_id' => $job_id ], $api_url );
	$headers     = [ 'Accept' => 'application/json' ];
	if ( ! empty( $api_key ) ) {
		$headers['Authorization'] = 'Bearer ' . $api_key;
		$headers['X-API-Key']     = $api_key;
	}

	$response = wp_remote_get( $request_url, [
		'timeout' => 12,
		'headers' => $headers,
	] );

	if ( is_wp_error( $response ) ) {
		wp_send_json_error( [ 'message' => 'Server සමඟ සම්බන්ධ වීමට නොහැකි විය. කරුණාකර පසුව උත්සාහ කරන්න.' ] );
	}

	$code = wp_remote_retrieve_response_code( $response );
	$body = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( $code >= 400 || ! is_array( $body ) ) {
		wp_send_json_error( [ 'message' => 'මෙම Job Number එක සඳහා දත්ත හමු නොවීය.' ] );
	}

	$status = '';
	if ( isset( $body['status'] ) ) {
		$status = sanitize_text_field( $body['status'] );
	} elseif ( isset( $body['data']['status'] ) ) {
		$status = sanitize_text_field( $body['data']['status'] );
	}

	if ( empty( $status ) ) {
		wp_send_json_error( [ 'message' => 'Repair status හමු නොවීය.' ] );
	}

	wp_send_json_success( [
		'job_id' => $job_id,
		'status' => $status,
	] );
}
add_action( 'wp_ajax_nexerp365_check_repair', 'nexerp365_rv_ajax_check_repair' );
add_action( 'wp_ajax_nopriv_nexerp365_check_repair', 'nexerp365_rv_ajax_check_repair' );

/**
 * Shortcode: [nexerp365_repair_validator]
 */
add_shortcode( 'nexerp365_repair_validator', function () {
	wp_enqueue_style(
		'nexerp365-repair-validator',
		NEXERP365_RV_URL . 'assets/repair-validator.css',
		[],
		NEXERP365_RV_VERSION
	);

	$ajax_url = admin_url( 'admin-ajax.php' );
	$nonce    = wp_create_nonce( 'nexerp365_rv_lookup' );

	ob_start();
	?>
	<div class="sm-page-container">
		<div class="sm-repair-card">
			<div class="sm-repair-header">
				<span class="sm-brand-tag">SIRIWARDANA MOBILE SERVICE</span>
				<h2>Repair Status Tracker</h2>
				<p>ඔබගේ දුරකථන අලුත්වැඩියාවේ පවත්නා තත්ත්වය (Live Status) පහසුවෙන් බලාගන්න.</p>
			</div>

			<div class="sm-search-box">
				<div class="sm-input-group">
					<input type="text" id="smJobNumber" placeholder="Rxxxxxxxxxxx" autocomplete="off" />
				</div>
				<button type="button" id="smSearchBtn" onclick="nexerpCheckRepairStatus()">
					Track Status
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
				</button>
			</div>

			<div class="sm-input-hint">
				💡 <strong>සැලකිය යුතුයි:</strong> ඔබට ලබා දුන් Receipt පතෙහි ඇති <strong>'R'</strong> අකුරින් පටන් ගන්නා Job Number එක ඇතුළත් කරන්න.
			</div>

			<div id="smMessage" class="sm-message" style="display:none;"></div>

			<div id="smResultCard" class="sm-result-card" style="display:none;">
				<div class="sm-result-header">
					<div>
						<span class="sm-meta-label">JOB NUMBER</span>
						<h3 id="resJobNo" class="sm-meta-val">-</h3>
					</div>
					<div class="sm-text-right">
						<span class="sm-meta-label">CURRENT STATUS</span>
						<span id="resStatusBadge" class="sm-status-badge">-</span>
					</div>
				</div>

				<div class="sm-tracker-wrap">
					<div class="sm-tracker-step" data-step="1">
						<div class="sm-step-icon">1</div>
						<span>Received</span>
					</div>
					<div class="sm-tracker-line" data-line="1"></div>
					<div class="sm-tracker-step" data-step="2">
						<div class="sm-step-icon">2</div>
						<span>Inspecting</span>
					</div>
					<div class="sm-tracker-line" data-line="2"></div>
					<div class="sm-tracker-step" data-step="3">
						<div class="sm-step-icon">3</div>
						<span>Repairing</span>
					</div>
					<div class="sm-tracker-line" data-line="3"></div>
					<div class="sm-tracker-step" data-step="4">
						<div class="sm-step-icon">4</div>
						<span>Ready</span>
					</div>
				</div>

				<div class="sm-result-footer">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
					<span>වැඩිදුර විස්තර සඳහා අමතන්න: <strong>037 226 8955</strong> / <strong>077 385 8083</strong></span>
				</div>
			</div>
		</div>

		<div class="sm-guide-section">
			<h3 class="sm-section-title">අලුත්වැඩියා තත්ත්වය පරීක්ෂා කරන්නේ කෙසේද?</h3>
			<div class="sm-steps-grid">
				<div class="sm-step-card">
					<div class="sm-step-num">01</div>
					<h4>Receipt එක පරීක්ෂා කරන්න</h4>
					<p>ඔබට ලබාදුන් Receipt පතෙහි උඩින් ඇති 'R' අකුර සහිත Job ID අංකය සොයාගන්න.</p>
				</div>
				<div class="sm-step-card">
					<div class="sm-step-num">02</div>
					<h4>Job ID එක ඇතුළත් කරන්න</h4>
					<p>ඉහත Input Box එකෙහි එම අංකය නිවැරදිව සටහන් කර Track Status මත ක්ලික් කරන්න.</p>
				</div>
				<div class="sm-step-card">
					<div class="sm-step-num">03</div>
					<h4>Live Status එක බලන්න</h4>
					<p>ඔබගේ ෆෝන් එක ඇති මට්ටම (Inspecting, Repairing, Ready) ක්ෂණිකව බලාගන්න.</p>
				</div>
			</div>
		</div>

		<div class="sm-bottom-grid">
			<div class="sm-info-card">
				<div class="sm-badge-item">
					<div class="sm-badge-icon">🛡️</div>
					<div>
						<h5>100% Genuine Parts</h5>
						<p>ඉහළම ගුණාත්මකභාවයෙන් යුතු උපාංග භාවිතය.</p>
					</div>
				</div>
				<div class="sm-badge-item">
					<div class="sm-badge-icon">⚡</div>
					<div>
						<h5>Fast &amp; Reliable Repair</h5>
						<p>පළපුරුදු තාක්ෂණික ශිල්පීන්ගේ කඩිනම් සේවාව.</p>
					</div>
				</div>
				<div class="sm-badge-item">
					<div class="sm-badge-icon">🔒</div>
					<div>
						<h5>Data Privacy Guaranteed</h5>
						<p>ඔබගේ පෞද්ගලික දත්තවල පූර්ණ ආරක්ෂාව.</p>
					</div>
				</div>
			</div>

			<div class="sm-support-card">
				<h4>අප හා සම්බන්ධ වන්න</h4>
				<p>අලුත්වැඩියාව පිළිබඳව ගැටලුවක් තිබේද? අපගේ කණ්ඩායම අමතන්න.</p>
				<div class="sm-contact-btns">
					<a class="sm-btn-call" href="tel:0372268955">📞 0773858083</a>
					<a class="sm-btn-wa" href="https://wa.me/94773858083" target="_blank" rel="noopener">💬 WhatsApp</a>
				</div>
				<div class="sm-store-loc">📍 <strong>Siriwardana Mobile</strong> - Wariyapola, Kurunegala</div>
			</div>
		</div>
	</div>

	<script>
	function nexerpUpdateProgress(statusText) {
		var s = (statusText || '').toLowerCase();
		var activeStep = 1;
		if (s.indexOf('ready') !== -1 || s.indexOf('complete') !== -1 || s.indexOf('done') !== -1) {
			activeStep = 4;
		} else if (s.indexOf('repair') !== -1 || s.indexOf('progress') !== -1) {
			activeStep = 3;
		} else if (s.indexOf('inspect') !== -1 || s.indexOf('check') !== -1) {
			activeStep = 2;
		}

		document.querySelectorAll('.sm-tracker-step').forEach(function (el) {
			var step = parseInt(el.getAttribute('data-step'), 10);
			el.classList.remove('active', 'completed');
			if (step < activeStep) {
				el.classList.add('completed');
			} else if (step === activeStep) {
				el.classList.add('active');
			}
		});

		document.querySelectorAll('.sm-tracker-line').forEach(function (el) {
			var line = parseInt(el.getAttribute('data-line'), 10);
			el.classList.toggle('active', line < activeStep);
		});
	}

	function nexerpCheckRepairStatus() {
		var input = document.getElementById('smJobNumber');
		var btn = document.getElementById('smSearchBtn');
		var msg = document.getElementById('smMessage');
		var card = document.getElementById('smResultCard');
		var jobId = (input.value || '').trim();

		msg.style.display = 'none';
		if (!jobId) {
			msg.className = 'sm-message error';
			msg.textContent = 'කරුණාකර Job Number එක ඇතුළත් කරන්න.';
			msg.style.display = 'block';
			card.style.display = 'none';
			return;
		}

		btn.disabled = true;
		var data = new FormData();
		data.append('action', 'nexerp365_check_repair');
		data.append('nonce', '<?php echo esc_js( $nonce ); ?>');
		data.append('job_id', jobId);

		fetch('<?php echo esc_url( $ajax_url ); ?>', { method: 'POST', body: data })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (res.success && res.data) {
					document.getElementById('resJobNo').textContent = res.data.job_id;
					document.getElementById('resStatusBadge').textContent = res.data.status;
					nexerpUpdateProgress(res.data.status);
					card.style.display = 'block';
				} else {
					card.style.display = 'none';
					msg.className = 'sm-message error';
					msg.textContent = (res.data && res.data.message) ? res.data.message : 'දත්ත හමු නොවීය.';
					msg.style.display = 'block';
				}
			})
			.catch(function () {
				card.style.display = 'none';
				msg.className = 'sm-message error';
				msg.textContent = 'Server සමඟ සම්බන්ධ වීමට නොහැකි විය.';
				msg.style.display = 'block';
			})
			.finally(function () {
				btn.disabled = false;
			});
	}

	document.addEventListener('DOMContentLoaded', function () {
		var input = document.getElementById('smJobNumber');
		if (input) {
			input.addEventListener('keydown', function (e) {
				if (e.key === 'Enter') {
					e.preventDefault();
					nexerpCheckRepairStatus();
				}
			});
		}

		var params = new URLSearchParams(window.location.search);
		var qrJob = params.get('job_id') || params.get('job') || params.get('id');
		if (qrJob && input) {
			input.value = qrJob.trim();
			nexerpCheckRepairStatus();
		}
	});
	</script>
	<?php
	return ob_get_clean();
} );
