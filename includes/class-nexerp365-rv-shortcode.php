<?php
/**
 * Shortcode rendering and frontend asset registration.
 *
 * @package NexErp365_Repair_Validator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NexErp365_RV_Shortcode {

	/**
	 * Register shortcode and asset hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'register_assets' ] );
		add_shortcode( 'nexerp365_repair_validator', [ __CLASS__, 'render' ] );
	}

	/**
	 * Register frontend CSS/JS and pre-enqueue if the current post uses the shortcode.
	 */
	public static function register_assets() {
		wp_register_style(
			'nexerp365-repair-validator',
			NEXERP365_RV_URL . 'assets/repair-validator.css',
			[],
			NEXERP365_RV_VERSION
		);

		wp_register_script(
			'nexerp365-repair-validator',
			NEXERP365_RV_URL . 'assets/repair-validator.js',
			[],
			NEXERP365_RV_VERSION,
			true
		);

		global $post;
		if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'nexerp365_repair_validator' ) ) {
			self::enqueue_assets();
		}
	}

	/**
	 * Enqueue frontend CSS/JS and localize configuration.
	 */
	private static function enqueue_assets() {
		wp_enqueue_style( 'nexerp365-repair-validator' );
		wp_enqueue_script( 'nexerp365-repair-validator' );

		wp_localize_script(
			'nexerp365-repair-validator',
			'NexErp365RV',
			[
				'restUrl'   => esc_url_raw( rest_url( 'nexerp365/v1/repair-status' ) ),
				'ajaxUrl'   => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'nonce'     => wp_create_nonce( 'nexerp365_rv_lookup' ),
				'qrEnabled' => (bool) NexErp365_RV_Settings::get_option( 'nexerp365_enable_qr_scanner' ),
				'i18n'      => [
					'emptyJob'       => __( 'කරුණාකර Job Number එක ඇතුළත් කරන්න.', 'nexerp365-repair-validator' ),
					'notFound'       => __( 'Repair job not found', 'nexerp365-repair-validator' ),
					'networkError'   => __( 'Server සමඟ සම්බන්ධ වීමට නොහැකි විය.', 'nexerp365-repair-validator' ),
					'tracking'       => __( 'Checking...', 'nexerp365-repair-validator' ),
					'trackBtn'       => __( 'Track Status', 'nexerp365-repair-validator' ),
					'qrUnsupported'  => __( 'මෙම බ්‍රව්සරය QR කැමරා ස්කෑනරයට සහය නොදක්වයි. කරුණාකර ඔබගේ දුරකථනයේ Camera App එක භාවිතා කර QR කේතය ස්කෑන් කරන්න.', 'nexerp365-repair-validator' ),
					'qrCameraDenied' => __( 'කැමරාවට ප්‍රවේශ වීමට නොහැකි විය. කරුණාකර Camera permission ලබා දෙන්න.', 'nexerp365-repair-validator' ),
					'qrScanning'     => __( 'QR කේතය කැමරාව ඉදිරියේ තබන්න...', 'nexerp365-repair-validator' ),
					'labelDevice'    => __( 'Device', 'nexerp365-repair-validator' ),
					'labelCustomer'  => __( 'Customer', 'nexerp365-repair-validator' ),
					'labelNotes'     => __( 'Notes', 'nexerp365-repair-validator' ),
					'labelCost'      => __( 'Est. Cost', 'nexerp365-repair-validator' ),
					'labelTech'      => __( 'Technician', 'nexerp365-repair-validator' ),
					'labelUpdated'   => __( 'Last Updated', 'nexerp365-repair-validator' ),
				],
			]
		);
	}

	/**
	 * Render [nexerp365_repair_validator] shortcode.
	 *
	 * @return string
	 */
	public static function render() {
		self::enqueue_assets();

		$brand_tag       = NexErp365_RV_Settings::get_option( 'nexerp365_brand_tag' );
		$phone_display   = NexErp365_RV_Settings::get_option( 'nexerp365_phone_display' );
		$phone_call      = NexErp365_RV_Settings::get_option( 'nexerp365_phone_call' );
		$phone_secondary = NexErp365_RV_Settings::get_option( 'nexerp365_phone_secondary' );
		$whatsapp        = NexErp365_RV_Settings::get_option( 'nexerp365_whatsapp' );
		$store_location  = NexErp365_RV_Settings::get_option( 'nexerp365_store_location' );
		$enable_qr       = (bool) NexErp365_RV_Settings::get_option( 'nexerp365_enable_qr_scanner' );

		ob_start();
		?>
		<div class="sm-page-container">
			<div class="sm-repair-card">
				<div class="sm-repair-header">
					<?php if ( '' !== $brand_tag ) : ?>
						<span class="sm-brand-tag"><?php echo esc_html( $brand_tag ); ?></span>
					<?php endif; ?>
					<h2><?php esc_html_e( 'Repair Status Tracker', 'nexerp365-repair-validator' ); ?></h2>
					<p>ඔබගේ දුරකථන අලුත්වැඩියාවේ පවත්නා තත්ත්වය (Live Status) පහසුවෙන් බලාගන්න.</p>
				</div>

				<div class="sm-search-box">
					<div class="sm-input-group">
						<label for="smJobNumber" class="screen-reader-text"><?php esc_html_e( 'Job Number', 'nexerp365-repair-validator' ); ?></label>
						<input type="text" id="smJobNumber" placeholder="Rxxxxxxxxxxx" autocomplete="off" />
					</div>
					<?php if ( $enable_qr ) : ?>
						<button type="button" id="smQrScanBtn" class="sm-qr-btn" style="display:none;" aria-label="<?php esc_attr_e( 'Scan QR Code', 'nexerp365-repair-validator' ); ?>" title="<?php esc_attr_e( 'Scan QR Code', 'nexerp365-repair-validator' ); ?>">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
								<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/>
								<rect x="7" y="7" width="4" height="4" rx="0.5"/>
								<rect x="13" y="7" width="4" height="4" rx="0.5"/>
								<rect x="7" y="13" width="4" height="4" rx="0.5"/>
								<path d="M13 13h4v4h-4z"/>
							</svg>
							<span>Scan QR</span>
						</button>
					<?php endif; ?>
					<button type="button" id="smSearchBtn" class="sm-search-btn">
						<span class="sm-btn-label"><?php esc_html_e( 'Track Status', 'nexerp365-repair-validator' ); ?></span>
						<span class="sm-btn-spinner" aria-hidden="true"></span>
						<svg class="sm-btn-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
					</button>
				</div>

				<div class="sm-input-hint">
					💡 <strong>සැලකිය යුතුයි:</strong> ඔබට ලබා දුන් Receipt පතෙහි ඇති <strong>'R'</strong> අකුරින් පටන් ගන්නා Job Number එක ඇතුළත් කරන්න.
				</div>

				<div id="smMessage" class="sm-message" role="alert" aria-live="polite" style="display:none;"></div>

				<div id="smResultCard" class="sm-result-card" aria-live="polite" style="display:none;">
					<div class="sm-result-header">
						<div>
							<span class="sm-meta-label">JOB NUMBER</span>
							<h3 id="resJobNo" class="sm-meta-val">-</h3>
						</div>
						<div class="sm-text-right">
							<span class="sm-meta-label">CURRENT STATUS</span>
							<span id="resStatusBadge" class="sm-status-badge" data-tone="received">-</span>
						</div>
					</div>

					<div id="smTrackerWrap" class="sm-tracker-wrap">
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

					<div id="smDetailsGrid" class="sm-details-grid" style="display:none;"></div>

					<?php if ( '' !== $phone_secondary || '' !== $phone_display ) : ?>
						<div class="sm-result-footer">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
							<span>
								වැඩිදුර විස්තර සඳහා අමතන්න:
								<?php if ( '' !== $phone_secondary ) : ?>
									<strong><?php echo esc_html( $phone_secondary ); ?></strong>
								<?php endif; ?>
								<?php if ( '' !== $phone_secondary && '' !== $phone_display ) : ?>
									/
								<?php endif; ?>
								<?php if ( '' !== $phone_display ) : ?>
									<strong><?php echo esc_html( $phone_display ); ?></strong>
								<?php endif; ?>
							</span>
						</div>
					<?php endif; ?>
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
						<?php if ( '' !== $phone_call && '' !== $phone_display ) : ?>
							<a class="sm-btn-call" href="<?php echo esc_url( 'tel:' . $phone_call ); ?>">📞 <?php echo esc_html( $phone_display ); ?></a>
						<?php endif; ?>
						<?php if ( '' !== $whatsapp ) : ?>
							<a class="sm-btn-wa" href="<?php echo esc_url( 'https://wa.me/' . rawurlencode( $whatsapp ) ); ?>" target="_blank" rel="noopener">💬 WhatsApp</a>
						<?php endif; ?>
					</div>
					<?php if ( '' !== $store_location ) : ?>
						<div class="sm-store-loc">📍 <?php echo esc_html( $store_location ); ?></div>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<?php if ( $enable_qr ) : ?>
			<dialog id="smQrDialog" class="sm-qr-dialog" aria-labelledby="smQrDialogTitle">
				<div class="sm-qr-dialog-header">
					<h4 id="smQrDialogTitle"><?php esc_html_e( 'Scan Receipt QR Code', 'nexerp365-repair-validator' ); ?></h4>
					<button type="button" id="smQrCloseBtn" class="sm-qr-close" aria-label="<?php esc_attr_e( 'Close', 'nexerp365-repair-validator' ); ?>">&times;</button>
				</div>
				<div class="sm-qr-video-wrap">
					<video id="smQrVideo" playsinline muted></video>
					<div class="sm-qr-reticle" aria-hidden="true"></div>
				</div>
				<p id="smQrStatus" class="sm-qr-status"></p>
			</dialog>
		<?php endif; ?>
		<?php
		return ob_get_clean();
	}
}
