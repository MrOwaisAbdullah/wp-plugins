<?php
/**
 * [speedline_track] shortcode.
 *
 * @package SpeedLine_Tracking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Phase 2: registers `[speedline_track]` and conditionally enqueues
 * tracking.js / tracking.css only on pages that use the shortcode.
 *
 * @see docs/speedline--tracking-plugin-plan.md
 */
class SpeedLine_Tracking_Shortcode {

	const NONCE_ACTION = 'sl_track_lookup';

	public function __construct() {
		add_shortcode( 'speedline_track', array( $this, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
	}

	/**
	 * Enqueues tracking.js/tracking.css only on singular pages/posts whose
	 * content contains the shortcode — per the Phase 2 spec's has_shortcode()
	 * check, not on every page.
	 */
	public function maybe_enqueue_assets(): void {
		if ( ! is_singular() ) {
			return;
		}

		$post = get_post();
		if ( ! $post || ! has_shortcode( $post->post_content, 'speedline_track' ) ) {
			return;
		}

		wp_enqueue_style(
			'speedline-tracking',
			SPEEDLINE_TRACKING_URL . 'assets/tracking.css',
			array(),
			SPEEDLINE_TRACKING_VERSION
		);
		$this->maybe_add_appearance_overrides();

		wp_enqueue_script(
			'speedline-tracking',
			SPEEDLINE_TRACKING_URL . 'assets/tracking.js',
			array(),
			SPEEDLINE_TRACKING_VERSION,
			true
		);

		wp_localize_script(
			'speedline-tracking',
			'speedlineTracking',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
				'i18n'    => array(
					'loading'           => __( 'Looking up your shipment…', 'speedline-tracking' ),
					'error'             => __( 'Something went wrong. Please try again.', 'speedline-tracking' ),
					'stepRegistered'    => __( 'Registered', 'speedline-tracking' ),
					'stepChina'         => __( 'China', 'speedline-tracking' ),
					'stepPakistan'      => __( 'Pakistan', 'speedline-tracking' ),
					'lastUpdatedPrefix' => __( 'Last updated', 'speedline-tracking' ),
					'justNow'           => __( 'just now', 'speedline-tracking' ),
					'ago'               => __( 'ago', 'speedline-tracking' ),
					'minute'            => __( 'minute', 'speedline-tracking' ),
					'minutes'           => __( 'minutes', 'speedline-tracking' ),
					'hour'              => __( 'hour', 'speedline-tracking' ),
					'hours'             => __( 'hours', 'speedline-tracking' ),
					'day'               => __( 'day', 'speedline-tracking' ),
					'days'              => __( 'days', 'speedline-tracking' ),
					'trackingLabel'     => __( 'Tracking', 'speedline-tracking' ),
					'arrivedLabel'      => __( 'Arrived', 'speedline-tracking' ),
					'notesLabel'        => __( 'Notes', 'speedline-tracking' ),
					'summaryPending'    => __( 'Your shipment has been registered and is awaiting pickup.', 'speedline-tracking' ),
					'summaryChina'      => __( 'Your shipment has arrived in China warehouse and is being processed for the next leg.', 'speedline-tracking' ),
					'summaryPakistan'   => __( 'Your shipment has arrived in Pakistan warehouse.', 'speedline-tracking' ),
					'rateLimitPrefix'   => __( 'Try again in', 'speedline-tracking' ),
					'rateLimitReady'    => __( 'You can look up your shipment again now.', 'speedline-tracking' ),
					'tryAgain'          => __( 'Try Again', 'speedline-tracking' ),
				),
			)
		);
	}

	/**
	 * Emits an inline CSS override for the accent color / border radius /
	 * button width custom properties, but only when the admin actually
	 * configured them. Left unset, tracking.css's own var() fallback chain
	 * picks up the active theme's colors/radius/default button sizing
	 * instead — this function has nothing to add in that case, so it adds
	 * nothing.
	 */
	private function maybe_add_appearance_overrides(): void {
		$accent       = get_option( 'sl_accent_color', '' );
		$radius       = get_option( 'sl_border_radius', '' );
		$button_width = get_option( 'sl_button_width', '' );

		if ( ! $accent && '' === $radius && '' === $button_width ) {
			return;
		}

		// All three option values are already validated at the point they
		// were saved (sanitize_hex_color() / clamped absint()s), so nothing
		// further needs escaping here — see class-admin.php's sanitize
		// callbacks for sl_accent_color / sl_border_radius / sl_button_width.
		$declarations = array();
		if ( $accent ) {
			$declarations[] = '--sl-accent:' . $accent . ';';
		}
		if ( '' !== $radius ) {
			$declarations[] = '--sl-radius:' . (int) $radius . 'px;';
		}
		if ( '' !== $button_width ) {
			$declarations[] = '--sl-button-width:' . (int) $button_width . '%;';
		}

		wp_add_inline_style( 'speedline-tracking', '.sl-tracking{' . implode( '', $declarations ) . '}' );
	}

	/**
	 * Renders the [speedline_track] shortcode: lookup form, an (initially
	 * empty) results container the JS populates, and a "Last updated"
	 * footer note pulled from sl_last_sync.
	 */
	public function render(): string {
		$last_sync = (int) get_option( 'sl_last_sync', 0 );

		ob_start();
		?>
		<div class="sl-tracking">
			<form class="sl-tracking__form">
				<label for="sl-tracking-number" class="screen-reader-text">
					<?php esc_html_e( 'Tracking number', 'speedline-tracking' ); ?>
				</label>
				<input
					type="text"
					id="sl-tracking-number"
					class="sl-tracking__input"
					placeholder="<?php esc_attr_e( 'Enter your tracking number', 'speedline-tracking' ); ?>"
					required
				/>
				<button type="submit" class="sl-tracking__submit">
					<?php esc_html_e( 'Track', 'speedline-tracking' ); ?>
				</button>
			</form>

			<div class="sl-tracking__result" aria-live="polite"></div>

			<?php if ( $last_sync ) : ?>
				<p class="sl-tracking__updated" data-last-sync="<?php echo esc_attr( $last_sync ); ?>">
					<?php
					// Initial paint, before JS runs (and the no-JS fallback) —
					// accurate as of this request. tracking.js takes over after
					// load and re-computes this from data-last-sync on an
					// interval, since this string would otherwise stay frozen
					// at page-load time for as long as the tab stays open.
					printf(
						/* translators: %s: human-readable time difference, e.g. "12 minutes". */
						esc_html__( 'Last updated %s ago.', 'speedline-tracking' ),
						esc_html( human_time_diff( $last_sync, time() ) )
					);
					?>
				</p>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
