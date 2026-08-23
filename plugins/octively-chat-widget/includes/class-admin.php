<?php
/**
 * WP admin settings page for the embed key.
 *
 * @package Octively_Chat_Widget
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A single settings screen: paste the embed key, see whether the widget is
 * currently active, and a short how-to plus troubleshooting list adapted
 * from the main app's own docs/embed-installation.md. One field doesn't
 * justify splitting Settings/Help into separate submenu pages the way a
 * bigger plugin would.
 */
class Octively_Admin {

	const CAPABILITY = 'manage_options';

	const PAGE_SLUG = 'octively-chat-widget';

	const SETTINGS_GROUP = 'octively_settings';

	/**
	 * Hook suffix for this plugin's own settings page, captured from
	 * add_menu_page()'s return value — the reliable way to scope
	 * admin_enqueue_scripts to exactly this screen.
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'maybe_redirect_after_activation' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'maybe_enqueue_admin_assets' ) );
	}

	public function register_menu(): void {
		$this->hook_suffix = add_menu_page(
			__( 'Octively', 'octively-chat-widget' ),
			__( 'Octively', 'octively-chat-widget' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' ),
			self::menu_icon()
		);
	}

	/**
	 * Base64 SVG data URI for the admin menu icon — a simplified,
	 * single-color version of Octively's own compass-burst brand mark
	 * (public/favicon.svg in the main app repo: 8 blades radiating from a
	 * hub). The full mark alternates blade opacity for depth, but that
	 * detail turns to mud at the ~20px this renders at, so every blade is
	 * flattened to one solid fill here — same neutral grey (#a7aaad)
	 * WP's own dashicons use, so it reads correctly against every
	 * wp-admin color scheme, not just the default dark sidebar.
	 *
	 * @return string
	 */
	private static function menu_icon(): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">'
			. '<path fill="#a7aaad" d="M 46.00,36.00 L 50.00,4.00 L 54.00,36.00 Z"/>'
			. '<path fill="#a7aaad" d="M 57.07,37.27 L 82.53,17.47 L 62.73,42.93 Z"/>'
			. '<path fill="#a7aaad" d="M 64.00,46.00 L 96.00,50.00 L 64.00,54.00 Z"/>'
			. '<path fill="#a7aaad" d="M 62.73,57.07 L 82.53,82.53 L 57.07,62.73 Z"/>'
			. '<path fill="#a7aaad" d="M 54.00,64.00 L 50.00,96.00 L 46.00,64.00 Z"/>'
			. '<path fill="#a7aaad" d="M 42.93,62.73 L 17.47,82.53 L 37.27,57.07 Z"/>'
			. '<path fill="#a7aaad" d="M 36.00,54.00 L 4.00,50.00 L 36.00,46.00 Z"/>'
			. '<path fill="#a7aaad" d="M 37.27,42.93 L 17.47,17.47 L 42.93,37.27 Z"/>'
			. '<circle cx="50" cy="50" r="6" fill="#a7aaad"/>'
			. '</svg>';

		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	/**
	 * Sends a first-time install straight to Settings instead of leaving
	 * the admin on the bare Plugins screen. Skipped on bulk/network
	 * activation and for anyone who couldn't reach the page anyway, per
	 * WordPress.org's guidance against surprising redirects in those cases.
	 */
	public function maybe_redirect_after_activation(): void {
		if ( ! get_transient( 'octively_activation_redirect' ) ) {
			return;
		}

		delete_transient( 'octively_activation_redirect' );

		if ( wp_doing_ajax() || isset( $_GET['activate-multi'] ) || ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) );
		exit;
	}

	public function maybe_enqueue_admin_assets( string $hook_suffix ): void {
		if ( $hook_suffix !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'octively-admin',
			OCTIVELY_URL . 'assets/admin.css',
			array(),
			OCTIVELY_VERSION
		);

		wp_enqueue_script(
			'octively-admin',
			OCTIVELY_URL . 'assets/admin.js',
			array(),
			OCTIVELY_VERSION,
			true
		);

		wp_localize_script(
			'octively-admin',
			'octivelyAdmin',
			array(
				'widgetConfigUrl' => Octively_Widget_Embed::WIDGET_CONFIG_URL,
				'i18n'            => array(
					'testKey'          => __( 'Test key', 'octively-chat-widget' ),
					'testing'          => __( 'Testing…', 'octively-chat-widget' ),
					'enterKeyFirst'    => __( 'Paste a key above first.', 'octively-chat-widget' ),
					'keyInvalid'       => __( '✗ No bot found for this key.', 'octively-chat-widget' ),
					'testFailed'       => __( 'Could not reach Octively — try again.', 'octively-chat-widget' ),
					// %s / %1$s / %2$s below are replaced client-side (String.replace), not via PHP printf.
					'keyValidNoDomain' => __( '✓ Valid — bot: %s. ⚠ No Store URL set, so this key isn\'t domain-locked yet.', 'octively-chat-widget' ),
					'keyValidMatch'    => __( '✓ Valid and domain-matched — bot: %s', 'octively-chat-widget' ),
					'keyValidMismatch' => __( '⚠ Valid key, but bot "%1$s" is locked to %2$s, not this site — the widget won\'t load here.', 'octively-chat-widget' ),
				),
			)
		);
	}

	public function register_settings(): void {
		register_setting(
			self::SETTINGS_GROUP,
			Octively_Widget_Embed::OPTION_EMBED_KEY,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_embed_key' ),
				'default'           => '',
			)
		);

		add_settings_section(
			'octively_settings_main',
			__( 'Embed Key', 'octively-chat-widget' ),
			array( $this, 'render_section_intro' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			Octively_Widget_Embed::OPTION_EMBED_KEY,
			__( 'Embed Key', 'octively-chat-widget' ),
			array( $this, 'render_embed_key_field' ),
			self::PAGE_SLUG,
			'octively_settings_main'
		);
	}

	/**
	 * A malformed value is rejected rather than stored — the widget script
	 * only ever enqueues with a key that already passes this same check, so
	 * saving garbage here would otherwise silently take the widget offline
	 * with no visible error on the front end.
	 *
	 * @param mixed $value Raw submitted value.
	 */
	public function sanitize_embed_key( $value ): string {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return '';
		}

		if ( ! Octively_Widget_Embed::is_valid_key( $value ) ) {
			add_settings_error(
				Octively_Widget_Embed::OPTION_EMBED_KEY,
				'octively_invalid_key',
				__( 'That doesn’t look like a valid Octively embed key — it should start with "pk_". The previous value was kept.', 'octively-chat-widget' )
			);

			return (string) get_option( Octively_Widget_Embed::OPTION_EMBED_KEY, '' );
		}

		return $value;
	}

	public function render_section_intro(): void {
		echo '<p>';
		esc_html_e( 'Paste the embed key from your Octively dashboard to put the chat widget on every page of this site — no theme editing required.', 'octively-chat-widget' );
		echo '</p>';
	}

	public function render_embed_key_field(): void {
		$value = get_option( Octively_Widget_Embed::OPTION_EMBED_KEY, '' );
		printf(
			'<input type="text" class="regular-text code" name="%1$s" id="octively-embed-key-input" value="%2$s" placeholder="%3$s" autocomplete="off" spellcheck="false" />',
			esc_attr( Octively_Widget_Embed::OPTION_EMBED_KEY ),
			esc_attr( $value ),
			esc_attr__( 'pk_xxxxxxxxxxxxxxxxxxxxxxxx', 'octively-chat-widget' )
		);
		echo '&nbsp;';
		printf(
			'<button type="button" id="octively-test-key" class="button">%s</button> <span id="octively-test-key-result"></span>',
			esc_html__( 'Test key', 'octively-chat-widget' )
		);
		echo '<p class="description">';
		esc_html_e( 'Find it on your bot\'s Overview page in the Octively dashboard, then click "Copy key" next to the Embed Script.', 'octively-chat-widget' );
		echo '</p>';
		echo '<p class="description">';
		esc_html_e( 'This key is public by design (it has to sit in your page\'s HTML for the widget to load), same as how a Stripe publishable key or Google Analytics ID works. It\'s protected by your bot\'s Store URL setting in Octively — without that set, anyone who copies this key from your page source could reuse it on an unrelated site. Using Connect below instead of pasting a key here avoids this: it requires your real Octively login and sets your Store URL automatically.', 'octively-chat-widget' );
		echo '</p>';
	}

	public function render_settings_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$key    = get_option( Octively_Widget_Embed::OPTION_EMBED_KEY, '' );
		$active = Octively_Widget_Embed::is_valid_key( $key );
		?>
		<div class="wrap octively-settings-wrap">
			<h1><?php esc_html_e( 'Octively', 'octively-chat-widget' ); ?></h1>

			<div class="octively-columns">
			<div class="octively-main-col">

			<?php $this->render_getting_started( $key ); ?>

			<?php settings_errors(); ?>
			<?php $this->render_connect_notice(); ?>

			<div class="octively-status-card octively-status-card--<?php echo $active ? 'active' : 'inactive'; ?>">
				<?php if ( $active ) : ?>
					<p>
						<strong><?php esc_html_e( 'Widget active', 'octively-chat-widget' ); ?></strong>
						<?php esc_html_e( 'The chat widget will load on every front-end page of this site.', 'octively-chat-widget' ); ?>
					</p>
				<?php else : ?>
					<p>
						<strong><?php esc_html_e( 'Not configured yet', 'octively-chat-widget' ); ?></strong>
						<?php esc_html_e( 'Paste your embed key below to turn the widget on.', 'octively-chat-widget' ); ?>
					</p>
				<?php endif; ?>
			</div>

			<form method="post" action="options.php">
				<?php
				settings_fields( self::SETTINGS_GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>

			<hr />

			<?php $this->render_bot_status_section(); ?>

			<hr />

			<h2><?php esc_html_e( 'If the widget doesn’t appear', 'octively-chat-widget' ); ?></h2>
			<ul class="octively-help-list">
				<li>
					<strong><?php esc_html_e( 'Domain lock:', 'octively-chat-widget' ); ?></strong>
					<?php esc_html_e( 'each bot is tied to the Store URL set in its Octively settings — the widget only runs on that exact domain, so double-check this site’s domain matches it.', 'octively-chat-widget' ); ?>
				</li>
				<li>
					<strong><?php esc_html_e( 'Wrong key:', 'octively-chat-widget' ); ?></strong>
					<?php esc_html_e( 'confirm the embed key above matches the one shown in your Octively dashboard.', 'octively-chat-widget' ); ?>
				</li>
				<li>
					<strong><?php esc_html_e( 'Caching:', 'octively-chat-widget' ); ?></strong>
					<?php esc_html_e( 'clear your site or CDN cache, or hard-refresh the page (Ctrl/Cmd + Shift + R).', 'octively-chat-widget' ); ?>
				</li>
				<li>
					<strong><?php esc_html_e( 'Console errors:', 'octively-chat-widget' ); ?></strong>
					<?php esc_html_e( 'open the browser console (F12) and look for messages prefixed with "octively".', 'octively-chat-widget' ); ?>
				</li>
			</ul>

			</div>
			<?php $this->render_sidebar(); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Sidebar column — quick links out to Octively itself, plus the plugin
	 * version. Deliberately static (no API calls) so it renders instantly
	 * regardless of connection state; the main column already covers
	 * anything that needs live data.
	 */
	private function render_sidebar(): void {
		?>
		<div class="octively-sidebar">
			<div class="octively-sidebar-box">
				<h3><?php esc_html_e( 'Quick links', 'octively-chat-widget' ); ?></h3>
				<ul>
					<li><a href="https://admin.octively.com/dashboard/bots" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Octively dashboard', 'octively-chat-widget' ); ?> ↗</a></li>
					<li><a href="https://octively.com" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'octively.com', 'octively-chat-widget' ); ?> ↗</a></li>
				</ul>
			</div>
			<div class="octively-sidebar-box">
				<h3><?php esc_html_e( 'Need help?', 'octively-chat-widget' ); ?></h3>
				<p><?php esc_html_e( 'Open "New here? Start in 3 steps" at the top of this page, or the troubleshooting list below the Bot Status & Control section.', 'octively-chat-widget' ); ?></p>
			</div>
			<div class="octively-sidebar-box octively-sidebar-box--muted">
				<p><?php printf( /* translators: %s: plugin version. */ esc_html__( 'Octively plugin v%s', 'octively-chat-widget' ), esc_html( OCTIVELY_VERSION ) ); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * A short, always-answerable "what do I do" guide for someone landing on
	 * this page with zero context — collapsed automatically once the plugin
	 * is actually configured (native <details>, no JS needed), so it doesn't
	 * linger in the way for anyone past the first-run state.
	 *
	 * @param string $key Current embed key option value (empty = not configured).
	 */
	private function render_getting_started( string $key ): void {
		$connected     = '' !== get_option( Octively_OAuth::OPTION_STATUS_TOKEN, '' );
		$configured    = '' !== $key || $connected;
		?>
		<details class="octively-getting-started" <?php echo $configured ? '' : 'open'; ?>>
			<summary><?php esc_html_e( 'New here? Start in 3 steps', 'octively-chat-widget' ); ?></summary>
			<ol>
				<li>
					<?php
					printf(
						/* translators: %s: link to octively.com */
						wp_kses(
							__( 'No Octively account yet? <a href="%s" target="_blank" rel="noopener noreferrer">Create one free</a> — no credit card, first bot included.', 'octively-chat-widget' ),
							array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) )
						),
						'https://octively.com'
					);
					?>
				</li>
				<li><?php esc_html_e( 'In your Octively dashboard, create a bot (or use an existing one) — the Embed Script section is right there on its Overview page.', 'octively-chat-widget' ); ?></li>
				<li>
					<?php
					esc_html_e( 'Back here: either click "Connect to Octively" below the Bot Status & Control section (recommended — also sets this site as the bot\'s Store URL automatically), or click "Copy key" in the dashboard and paste it into the Embed Key field below.', 'octively-chat-widget' );
					?>
				</li>
			</ol>
		</details>
		<?php
	}

	/**
	 * Feedback after a Connect/callback round-trip or a toggle — read from
	 * the query string the relevant admin-post handlers redirect back to,
	 * display-only, never used to gate anything privileged.
	 */
	private function render_connect_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag from a redirect; no privileged action reads it.
		$connect = isset( $_GET['octively_connect'] ) ? sanitize_key( wp_unslash( $_GET['octively_connect'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- same as above.
		$toggled = isset( $_GET['octively_toggled'] );

		$messages = array(
			'success'        => array( 'success', __( 'Connected — your bot\'s status now shows below.', 'octively-chat-widget' ) ),
			'state_mismatch' => array( 'error', __( 'Connect didn\'t complete — the request didn\'t check out. Try again.', 'octively-chat-widget' ) ),
			'exchange_failed' => array( 'error', __( 'Couldn\'t finish connecting to Octively. Try again in a moment.', 'octively-chat-widget' ) ),
			'https_required' => array( 'error', __( 'Connect requires this site to be served over HTTPS. Use the embed key field above instead, or enable SSL for this site.', 'octively-chat-widget' ) ),
		);

		if ( $connect && isset( $messages[ $connect ] ) ) {
			list( $type, $text ) = $messages[ $connect ];
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $type ), esc_html( $text ) );
		}

		if ( $toggled ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Bot status updated.', 'octively-chat-widget' ) . '</p></div>';
		}
	}

	/**
	 * The new Connect / Connected wizard section (ADR-0005). Entirely
	 * additive to the embed-key section above it — a site that only wants
	 * the widget, not the status card, can ignore this whole section.
	 */
	private function render_bot_status_section(): void {
		?>
		<h2><?php esc_html_e( 'Bot Status & Control', 'octively-chat-widget' ); ?></h2>
		<?php
		$token = get_option( Octively_OAuth::OPTION_STATUS_TOKEN, '' );

		if ( '' === $token ) {
			$this->render_connect_step();
			return;
		}

		$status = Octively_Status::fetch();

		if ( null === $status ) {
			$this->render_connection_error_step();
			return;
		}

		$this->render_connected_step( $status );
	}

	/** Step 1 of 2 — not yet connected. */
	private function render_connect_step(): void {
		$is_https = str_starts_with( home_url( '/' ), 'https://' );
		?>
		<p class="description">
			<?php esc_html_e( 'Step 1 of 2 — connect your Octively account to see this bot\'s status and turn it on or off right here, without opening the dashboard.', 'octively-chat-widget' ); ?>
		</p>
		<?php if ( ! $is_https ) : ?>
			<p class="description"><em><?php esc_html_e( 'This site needs to be served over HTTPS to use Connect. The embed key field above still works without it.', 'octively-chat-widget' ); ?></em></p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="octively_connect" />
				<?php wp_nonce_field( 'octively_connect' ); ?>
				<?php submit_button( __( 'Connect to Octively', 'octively-chat-widget' ), 'primary', 'submit', false ); ?>
			</form>
		<?php endif; ?>
		<?php
	}

	/** Connected, but the last status fetch failed (revoked, network error, etc.). */
	private function render_connection_error_step(): void {
		?>
		<p class="description">
			<?php esc_html_e( 'Connected, but the last status check failed — this could be a temporary network issue, or the connection may have been revoked from your Octively dashboard.', 'octively-chat-widget' ); ?>
		</p>
		<?php $this->render_disconnect_form(); ?>
		<?php
	}

	/**
	 * Step 2 of 2 — connected. Status card, the toggle (client-side
	 * confirmed via assets/admin.js before it ever submits — flipping this
	 * affects every site this bot is embedded on, not just this one), the
	 * "View full details" dashboard deep link, and Disconnect.
	 *
	 * @param array{botName:string,active:bool,storeUrl:string,conversationsToday:int,leadsToday:int,dashboardUrl:string,conversationsUrl:string,leadsUrl:string} $status
	 */
	private function render_connected_step( array $status ): void {
		$confirm_message = $status['active']
			? __( 'Turn this bot OFF? This turns the chat widget off on every site using this bot, not just this one.', 'octively-chat-widget' )
			: __( 'Turn this bot back on?', 'octively-chat-widget' );
		?>
		<p class="description"><?php esc_html_e( 'Step 2 of 2 — connected.', 'octively-chat-widget' ); ?></p>

		<div class="octively-status-card octively-status-card--<?php echo $status['active'] ? 'active' : 'inactive'; ?>">
			<p>
				<strong><?php echo esc_html( $status['botName'] ); ?></strong>
				— <?php echo $status['active'] ? esc_html__( 'Active', 'octively-chat-widget' ) : esc_html__( 'Inactive', 'octively-chat-widget' ); ?>
			</p>
			<p>
				<?php
				printf(
					/* translators: 1: conversation count, 2: lead count. */
					esc_html__( '%1$d conversations · %2$d leads in the last 24 hours', 'octively-chat-widget' ),
					absint( $status['conversationsToday'] ),
					absint( $status['leadsToday'] )
				);
				?>
			</p>
			<p>
				<?php if ( ! empty( $status['storeUrl'] ) ) : ?>
					<?php
					printf(
						/* translators: %s: the bot's Store URL. */
						esc_html__( 'Domain-locked to: %s', 'octively-chat-widget' ),
						esc_html( $status['storeUrl'] )
					);
					?>
				<?php else : ?>
					<span style="color:#dba617;">
						<?php esc_html_e( 'No Store URL set — this bot is not domain-locked. Reconnect to sync it automatically.', 'octively-chat-widget' ); ?>
					</span>
				<?php endif; ?>
			</p>
		</div>

		<p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="octively-toggle-form" data-confirm="<?php echo esc_attr( $confirm_message ); ?>" style="display:inline-block;margin-right:8px;">
				<input type="hidden" name="action" value="octively_toggle_active" />
				<input type="hidden" name="active" value="<?php echo $status['active'] ? '0' : '1'; ?>" />
				<?php wp_nonce_field( 'octively_toggle_active' ); ?>
				<?php submit_button( $status['active'] ? __( 'Turn off', 'octively-chat-widget' ) : __( 'Turn on', 'octively-chat-widget' ), $status['active'] ? 'secondary' : 'primary', 'submit', false ); ?>
			</form>
			<a href="<?php echo esc_url( $status['dashboardUrl'] ); ?>" target="_blank" rel="noopener noreferrer" class="button">
				<?php esc_html_e( 'View full details', 'octively-chat-widget' ); ?> ↗
			</a>
		</p>

		<?php if ( ! empty( $status['conversationsUrl'] ) && ! empty( $status['leadsUrl'] ) ) : ?>
			<p>
				<a href="<?php echo esc_url( $status['conversationsUrl'] ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'View recent conversations', 'octively-chat-widget' ); ?> ↗
				</a>
				&nbsp;·&nbsp;
				<a href="<?php echo esc_url( $status['leadsUrl'] ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'View leads', 'octively-chat-widget' ); ?> ↗
				</a>
			</p>
			<p class="description">
				<?php esc_html_e( 'These open your Octively dashboard — actual conversation and lead content never leaves Octively or gets stored in WordPress.', 'octively-chat-widget' ); ?>
			</p>
		<?php endif; ?>

		<?php $this->render_disconnect_form(); ?>
		<?php
	}

	private function render_disconnect_form(): void {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="octively_disconnect" />
			<?php wp_nonce_field( 'octively_disconnect' ); ?>
			<button type="submit" class="button-link" style="color:#a00;">
				<?php esc_html_e( 'Disconnect', 'octively-chat-widget' ); ?>
			</button>
		</form>
		<?php
	}
}
