<?php
/**
 * WP admin page and manual sync controls.
 *
 * @package SpeedLine_Tracking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Phase 1: admin menu page (last sync time, next scheduled sync, cached
 * shipment count, shipments table, "Sync Now" button) plus a settings
 * sub-page for CSV URL, cache duration, and debug logging toggle.
 *
 * @see docs/speedline--tracking-plugin-plan.md
 */
class SpeedLine_Tracking_Admin {

	const CAPABILITY = 'manage_options';

	const PAGE_SLUG = 'speedline-tracking';

	const SETTINGS_SLUG = 'speedline-tracking-settings';

	const HELP_SLUG = 'speedline-tracking-help';

	/**
	 * Hook suffix for the Shipments dashboard page specifically, captured
	 * from add_submenu_page()'s return value in register_menu() — the
	 * reliable way to target admin_enqueue_scripts at exactly this one
	 * screen (not Settings, not Help, not the rest of wp-admin), rather
	 * than guessing at the hook suffix string WP generates.
	 *
	 * @var string
	 */
	private $dashboard_hook_suffix = '';

	/**
	 * Hook suffixes for the Settings and Help pages — captured the same way
	 * as $dashboard_hook_suffix above, so admin-common.css (shared styling
	 * previously done via inline style="" attributes) can be enqueued on
	 * exactly these three screens and nowhere else in wp-admin.
	 *
	 * @var string
	 */
	private $settings_hook_suffix = '';

	/** @var string */
	private $help_hook_suffix = '';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'maybe_enqueue_admin_assets' ) );
		add_action( 'admin_post_sl_sync_now', array( $this, 'handle_sync_now' ) );
		add_action( 'admin_post_sl_export_csv', array( $this, 'handle_export_csv' ) );
	}

	/**
	 * Registers the top-level dashboard page and the Settings sub-page.
	 */
	public function register_menu(): void {
		add_menu_page(
			__( 'SpeedLine Tracking', 'speedline-tracking' ),
			__( 'SpeedLine Tracking', 'speedline-tracking' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render_dashboard_page' ),
			self::menu_icon()
		);

		// Renames the auto-created first submenu item (which would otherwise
		// duplicate the top-level "SpeedLine Tracking" label) — the documented
		// way to do this is add_submenu_page() with the same slug as the parent.
		$this->dashboard_hook_suffix = add_submenu_page(
			self::PAGE_SLUG,
			__( 'SpeedLine Tracking', 'speedline-tracking' ),
			__( 'Shipments', 'speedline-tracking' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render_dashboard_page' )
		);

		$this->settings_hook_suffix = add_submenu_page(
			self::PAGE_SLUG,
			__( 'SpeedLine Tracking Settings', 'speedline-tracking' ),
			__( 'Settings', 'speedline-tracking' ),
			self::CAPABILITY,
			self::SETTINGS_SLUG,
			array( $this, 'render_settings_page' )
		);

		$this->help_hook_suffix = add_submenu_page(
			self::PAGE_SLUG,
			__( 'SpeedLine Tracking Help', 'speedline-tracking' ),
			__( 'Help', 'speedline-tracking' ),
			self::CAPABILITY,
			self::HELP_SLUG,
			array( $this, 'render_help_page' )
		);
	}

	/**
	 * Base64 SVG data URI for the admin menu icon — a single flat shape
	 * (tilted map pin, checkmark cut out as true transparency via an SVG
	 * mask, not a colour-matched knockout) so it reads correctly against
	 * every wp-admin colour scheme, not just the default dark sidebar.
	 * Fill is the same neutral grey (#a7aaad) WP's own dashicons use;
	 * wp-admin applies its own opacity for the current/hover states.
	 *
	 * @return string
	 */
	private static function menu_icon(): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">'
			. '<mask id="sl-pin-mask">'
			. '<rect width="20" height="20" fill="black"/>'
			. '<g transform="translate(10,8.83) scale(0.13)">'
			. '<path d="M 0,-60 C 25.4,-60 46,-39.4 46,-14 C 46,20 20,50 0,78 '
			. 'C -20,50 -46,20 -46,-14 C -46,-39.4 -25.4,-60 0,-60 Z" fill="white"/>'
			. '<path d="M -20,-12 L -6,2 L 24,-30" fill="none" stroke="black" '
			. 'stroke-width="11" stroke-linecap="round" stroke-linejoin="round"/>'
			. '</g></mask>'
			. '<rect width="20" height="20" fill="#a7aaad" mask="url(#sl-pin-mask)"/>'
			. '</svg>';

		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	/**
	 * Enqueues admin-common.css on all three of this plugin's own screens
	 * (Shipments/Settings/Help) — shared styling that used to be a handful
	 * of one-off inline style="" attributes — plus the Shipments page's own
	 * search/sort script and styling, scoped to that screen alone.
	 *
	 * @param string $hook_suffix The current admin screen's hook suffix, as
	 *                            WordPress passes it to admin_enqueue_scripts.
	 */
	public function maybe_enqueue_admin_assets( string $hook_suffix ): void {
		$own_pages = array( $this->dashboard_hook_suffix, $this->settings_hook_suffix, $this->help_hook_suffix );
		if ( ! in_array( $hook_suffix, $own_pages, true ) ) {
			return;
		}

		wp_enqueue_style(
			'speedline-tracking-admin-common',
			SPEEDLINE_TRACKING_URL . 'assets/admin-common.css',
			array(),
			SPEEDLINE_TRACKING_VERSION
		);

		if ( $hook_suffix !== $this->dashboard_hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'speedline-tracking-admin',
			SPEEDLINE_TRACKING_URL . 'assets/admin-shipments.css',
			array( 'speedline-tracking-admin-common' ),
			SPEEDLINE_TRACKING_VERSION
		);

		wp_enqueue_script(
			'speedline-tracking-admin',
			SPEEDLINE_TRACKING_URL . 'assets/admin-shipments.js',
			array(),
			SPEEDLINE_TRACKING_VERSION,
			true
		);
	}

	/**
	 * Registers the CSV URL, cache duration, and debug-logging settings via
	 * the Settings API.
	 */
	public function register_settings(): void {
		register_setting(
			'sl_settings',
			'sl_csv_url',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'esc_url_raw',
				'default'           => '',
			)
		);

		register_setting(
			'sl_settings',
			'sl_cache_duration',
			array(
				'type'              => 'integer',
				'sanitize_callback' => array( $this, 'sanitize_cache_duration' ),
				'default'           => 30,
			)
		);

		register_setting(
			'sl_settings',
			'sl_debug_logging',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => false,
			)
		);

		register_setting(
			'sl_settings',
			'sl_accent_color',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_accent_color' ),
				'default'           => '',
			)
		);

		register_setting(
			'sl_settings',
			'sl_border_radius',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_border_radius' ),
				'default'           => '',
			)
		);

		register_setting(
			'sl_settings',
			'sl_button_width',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_button_width' ),
				'default'           => '',
			)
		);

		add_settings_section(
			'sl_settings_main',
			__( 'Sync Settings', 'speedline-tracking' ),
			'__return_false',
			self::SETTINGS_SLUG
		);

		add_settings_field(
			'sl_csv_url',
			__( 'Published CSV URL', 'speedline-tracking' ),
			array( $this, 'render_csv_url_field' ),
			self::SETTINGS_SLUG,
			'sl_settings_main'
		);

		add_settings_field(
			'sl_cache_duration',
			__( 'Cache Duration', 'speedline-tracking' ),
			array( $this, 'render_cache_duration_field' ),
			self::SETTINGS_SLUG,
			'sl_settings_main'
		);

		add_settings_field(
			'sl_debug_logging',
			__( 'Debug Logging', 'speedline-tracking' ),
			array( $this, 'render_debug_logging_field' ),
			self::SETTINGS_SLUG,
			'sl_settings_main'
		);

		add_settings_section(
			'sl_settings_appearance',
			__( 'Tracking Widget Appearance', 'speedline-tracking' ),
			array( $this, 'render_appearance_section_intro' ),
			self::SETTINGS_SLUG
		);

		add_settings_field(
			'sl_accent_color',
			__( 'Accent Color', 'speedline-tracking' ),
			array( $this, 'render_accent_color_field' ),
			self::SETTINGS_SLUG,
			'sl_settings_appearance'
		);

		add_settings_field(
			'sl_border_radius',
			__( 'Border Radius', 'speedline-tracking' ),
			array( $this, 'render_border_radius_field' ),
			self::SETTINGS_SLUG,
			'sl_settings_appearance'
		);

		add_settings_field(
			'sl_button_width',
			__( 'Button Width', 'speedline-tracking' ),
			array( $this, 'render_button_width_field' ),
			self::SETTINGS_SLUG,
			'sl_settings_appearance'
		);
	}

	/**
	 * Restricts the cache-duration setting to the three values the settings
	 * UI offers, falling back to the 30-minute default for anything else.
	 *
	 * @param mixed $value Raw submitted value.
	 */
	public function sanitize_cache_duration( $value ): int {
		$value   = absint( $value );
		$allowed = array( 15, 30, 60 );
		return in_array( $value, $allowed, true ) ? $value : 30;
	}

	/**
	 * Empty stays empty (means "use the theme's own color, no override"),
	 * a valid hex color is kept, anything else is discarded rather than
	 * stored as garbage — sanitize_hex_color() already implements exactly
	 * that contract.
	 *
	 * @param mixed $value Raw submitted value.
	 */
	public function sanitize_accent_color( $value ): string {
		return (string) ( sanitize_hex_color( trim( (string) $value ) ) ?? '' );
	}

	/**
	 * Empty stays empty ("use the theme's own radius"); otherwise clamp to
	 * 0-50px. Deliberately not absint()-by-itself: absint('') would coerce
	 * an unset field to "0", which is a real, different, valid radius value
	 * (square corners) — that ambiguity is exactly what "empty stays empty"
	 * avoids.
	 *
	 * @param mixed $value Raw submitted value.
	 */
	public function sanitize_border_radius( $value ): string {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		return (string) min( 50, absint( $value ) );
	}

	/**
	 * Empty stays empty ("size the button to its label, like a normal
	 * button"); otherwise clamp to 10-90%. A button under 10% would likely
	 * clip its own label; over 90% would leave the input too cramped to be
	 * usable — both ends are a technical floor/ceiling, not an opinion on
	 * what ratio looks best.
	 *
	 * @param mixed $value Raw submitted value.
	 */
	public function sanitize_button_width( $value ): string {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		return (string) max( 10, min( 90, absint( $value ) ) );
	}

	public function render_appearance_section_intro(): void {
		echo '<p>';
		esc_html_e( 'Leave any field blank to inherit the active theme\'s own colors, corner style, or default button sizing instead of overriding them.', 'speedline-tracking' );
		echo '</p>';
	}

	public function render_accent_color_field(): void {
		$value = get_option( 'sl_accent_color', '' );
		printf(
			'<input type="text" class="regular-text" name="sl_accent_color" value="%1$s" placeholder="%2$s" pattern="^#[0-9A-Fa-f]{6}$" />',
			esc_attr( $value ),
			esc_attr__( '#2271b1 (leave blank to match your theme)', 'speedline-tracking' )
		);
	}

	public function render_border_radius_field(): void {
		$value = get_option( 'sl_border_radius', '' );
		printf(
			'<input type="number" min="0" max="50" name="sl_border_radius" value="%1$s" placeholder="%2$s" /> px',
			esc_attr( $value ),
			esc_attr__( 'e.g. 4 (leave blank to match your theme)', 'speedline-tracking' )
		);
	}

	public function render_button_width_field(): void {
		$value = get_option( 'sl_button_width', '' );
		printf(
			'<input type="number" min="10" max="90" name="sl_button_width" value="%1$s" placeholder="%2$s" /> %%',
			esc_attr( $value ),
			esc_attr__( 'e.g. 20 (leave blank for auto width)', 'speedline-tracking' )
		);
		echo '<p class="description">';
		esc_html_e( 'How much of the form\'s width the Track button takes up. The tracking number field fills the rest.', 'speedline-tracking' );
		echo '</p>';
	}

	public function render_csv_url_field(): void {
		$value = get_option( 'sl_csv_url', '' );
		printf(
			'<input type="url" class="regular-text" name="sl_csv_url" value="%s" placeholder="%s" />',
			esc_attr( $value ),
			esc_attr__( 'https://docs.google.com/spreadsheets/d/e/.../pub?output=csv', 'speedline-tracking' )
		);
	}

	public function render_cache_duration_field(): void {
		$value = (int) get_option( 'sl_cache_duration', 30 );
		?>
		<select name="sl_cache_duration">
			<?php foreach ( array( 15, 30, 60 ) as $minutes ) : ?>
				<option value="<?php echo esc_attr( $minutes ); ?>" <?php selected( $value, $minutes ); ?>>
					<?php
					printf(
						/* translators: %d: number of minutes. */
						esc_html__( '%d minutes', 'speedline-tracking' ),
						absint( $minutes )
					);
					?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	public function render_debug_logging_field(): void {
		$value = (bool) get_option( 'sl_debug_logging', false );
		?>
		<label>
			<input type="checkbox" name="sl_debug_logging" value="1" <?php checked( $value ); ?> />
			<?php esc_html_e( 'Log sync errors and header mismatches to the debug log', 'speedline-tracking' ); ?>
		</label>
		<?php
	}

	public function render_settings_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'SpeedLine Tracking Settings', 'speedline-tracking' ); ?></h1>
			<?php settings_errors(); ?>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'sl_settings' );
				do_settings_sections( self::SETTINGS_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Renders the Help page: setup guide and how syncing works. Static
	 * content only — no forms, no settings, nothing to save.
	 */
	public function render_help_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$settings_url = esc_url( admin_url( 'admin.php?page=' . self::SETTINGS_SLUG ) );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'SpeedLine Tracking — Help', 'speedline-tracking' ); ?></h1>

			<h2><?php esc_html_e( '1. Set up the Google Sheet', 'speedline-tracking' ); ?></h2>
			<p><?php esc_html_e( 'Create a Google Sheet with exactly these column headers, in this order, in row 1:', 'speedline-tracking' ); ?></p>
			<p><code>S.No, Inbound Date, Client Name, China Tracking, Status, Vendors</code></p>
			<p><?php esc_html_e( 'The status column must be one of: pending, china, pakistan.', 'speedline-tracking' ); ?></p>
			<p><?php esc_html_e( 'Then publish it as CSV:', 'speedline-tracking' ); ?></p>
			<ol>
				<li><?php esc_html_e( 'File → Share → Publish to web', 'speedline-tracking' ); ?></li>
			</ol>
			<p>
				<img
					src="<?php echo esc_url( SPEEDLINE_TRACKING_URL . 'assets/images/help-publish-menu.png' ); ?>"
					alt="<?php esc_attr_e( 'Google Sheets File menu showing Share → Publish to web', 'speedline-tracking' ); ?>"
					class="sl-admin-help-img"
				/>
			</p>
			<ol start="2">
				<li><?php esc_html_e( 'Under the Link tab, select the specific sheet tab (not "Entire Document") and choose "Comma-separated values (.csv)" as the format', 'speedline-tracking' ); ?></li>
				<li><strong><?php esc_html_e( 'Make sure "Automatically republish when changes are made" is checked.', 'speedline-tracking' ); ?></strong> <?php esc_html_e( 'It\'s on by default, but confirm it — without it, editing the sheet later does nothing until someone manually clicks Republish, and the cron sync will just keep re-fetching the same frozen snapshot forever.', 'speedline-tracking' ); ?></li>
			</ol>
			<p>
				<img
					src="<?php echo esc_url( SPEEDLINE_TRACKING_URL . 'assets/images/help-publish-dialog.png' ); ?>"
					alt="<?php esc_attr_e( 'Publish to web dialog with Sheet1, CSV format, and Automatically republish checked', 'speedline-tracking' ); ?>"
					class="sl-admin-help-img"
				/>
			</p>
			<ol start="4">
				<li><?php esc_html_e( 'Click Publish, then copy the resulting URL', 'speedline-tracking' ); ?></li>
			</ol>
			<p>
				<?php
				printf(
					/* translators: %s: link to the plugin's Settings page. */
					wp_kses(
						__( 'Paste that URL into <a href="%s">Settings</a> → Published CSV URL.', 'speedline-tracking' ),
						array( 'a' => array( 'href' => array() ) )
					),
					$settings_url // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already esc_url()'d above.
				);
				?>
			</p>
			<h2><?php esc_html_e( '2. Protect the sheet against bad data (optional, recommended)', 'speedline-tracking' ); ?></h2>
			<p><?php esc_html_e( 'Anyone with edit access to the sheet can accidentally rename a header, edit an existing tracking number, enter a duplicate, or typo a status — the plugin can only detect that kind of damage after the fact (by refusing to sync against a broken header) and can\'t fix it. A small Google Apps Script, run once directly in the sheet, closes off most of that at the source instead:', 'speedline-tracking' ); ?></p>
			<ul>
				<li><?php esc_html_e( 'Locks the header row so it can\'t be edited at all', 'speedline-tracking' ); ?></li>
				<li><?php esc_html_e( 'Blocks edits to an existing tracking number (deleting the row and re-adding it still works — new rows are unaffected)', 'speedline-tracking' ); ?></li>
				<li><?php esc_html_e( 'Rejects a duplicate tracking number at entry time, matched the same case/space/hyphen-insensitive way the front-end lookup matches them', 'speedline-tracking' ); ?></li>
				<li><?php esc_html_e( 'Restricts the status column to a pending / china / pakistan dropdown', 'speedline-tracking' ); ?></li>
				<li><?php esc_html_e( 'Emails you once a day if something still slipped through (a bulk paste, an edit made outside the UI) — silent on a clean day', 'speedline-tracking' ); ?></li>
			</ul>
			<p><strong><?php esc_html_e( 'Once this is set up, here\'s what staff can and can\'t do in the sheet:', 'speedline-tracking' ); ?></strong></p>
			<table class="widefat striped sl-admin-help-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Column / area', 'speedline-tracking' ); ?></th>
						<th><?php esc_html_e( 'Can it be edited?', 'speedline-tracking' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><?php esc_html_e( 'Header row (row 1)', 'speedline-tracking' ); ?></td>
						<td><?php esc_html_e( 'No — always reverts, for anyone, including you.', 'speedline-tracking' ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'S.No', 'speedline-tracking' ); ?></td>
						<td><?php esc_html_e( 'Yes — internal reference number.', 'speedline-tracking' ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Inbound Date', 'speedline-tracking' ); ?></td>
						<td><?php esc_html_e( 'Yes — date arrived at China warehouse.', 'speedline-tracking' ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Client Name', 'speedline-tracking' ); ?></td>
						<td><?php esc_html_e( 'Yes — freely editable customer name.', 'speedline-tracking' ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'China Tracking — a new row', 'speedline-tracking' ); ?></td>
						<td><?php esc_html_e( 'Yes — this is the customer-facing tracking number. Expect a warning confirmation popup from Google (click OK).', 'speedline-tracking' ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'China Tracking — an existing row', 'speedline-tracking' ); ?></td>
						<td><?php esc_html_e( 'No — reverts. Delete the whole row and re-add it instead.', 'speedline-tracking' ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'China Tracking — a duplicate', 'speedline-tracking' ); ?></td>
						<td><?php esc_html_e( 'No — rejected on entry. Tracking numbers must be unique.', 'speedline-tracking' ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Status', 'speedline-tracking' ); ?></td>
						<td><?php esc_html_e( 'Yes, but only to pending / china / pakistan via dropdown.', 'speedline-tracking' ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Vendors', 'speedline-tracking' ); ?></td>
						<td><?php esc_html_e( 'Yes — freely editable vendor name.', 'speedline-tracking' ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Deleting an entire row', 'speedline-tracking' ); ?></td>
						<td><?php esc_html_e( 'Yes — this is the supported way to fix a wrong tracking number (delete, then re-add as a new row).', 'speedline-tracking' ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Inserting a new row anywhere', 'speedline-tracking' ); ?></td>
						<td><?php esc_html_e( 'Yes — the guards follow the actual cells, not fixed row numbers.', 'speedline-tracking' ); ?></td>
					</tr>
				</tbody>
			</table>
			<p><?php esc_html_e( 'One limitation worth knowing: if Google doesn\'t report what a China Tracking cell contained before a blocked edit (this happens for some edit methods, like clearing the cell before retyping), the guard can\'t automatically restore it. It will tell you plainly when that happens and to press Ctrl+Z — Google Sheets\' own undo history isn\'t affected by anything this script does, so that always works even when the automatic restore can\'t.', 'speedline-tracking' ); ?></p>
			<p><?php esc_html_e( 'Setup (done once, directly in the Google Sheet — nothing to do in WordPress for this part):', 'speedline-tracking' ); ?></p>
			<ol>
				<li><?php esc_html_e( 'In the sheet: Extensions → Apps Script', 'speedline-tracking' ); ?></li>
				<li><?php esc_html_e( 'Delete any starter code in the editor', 'speedline-tracking' ); ?></li>
				<li><?php esc_html_e( 'Copy the full contents of the plugin\'s apps-script/sheet-guards.gs file and paste it in', 'speedline-tracking' ); ?></li>
				<li><?php esc_html_e( 'Near the top of the pasted script, change ADMIN_EMAIL from the placeholder to a real address', 'speedline-tracking' ); ?></li>
				<li><?php esc_html_e( 'Save the project (any name is fine)', 'speedline-tracking' ); ?></li>
				<li><?php esc_html_e( 'Using the function picker at the top of the editor, run each of these once: setupProtectedRanges, then setupStatusDropdown, then createDailyIntegrityTrigger', 'speedline-tracking' ); ?></li>
				<li><?php esc_html_e( 'The first run will prompt you to authorize the script against your Google account — approve it (click through the "unverified app" warning, since this is your own script). This only happens once, not once per function.', 'speedline-tracking' ); ?></li>
			</ol>
			<p><?php esc_html_e( 'A small toast notification confirms each step. After that, the header lock and tracking-number guard are live immediately, and the daily check runs on its own schedule — nothing further to do.', 'speedline-tracking' ); ?></p>

			<h2><?php esc_html_e( '3. How syncing works', 'speedline-tracking' ); ?></h2>
			<p><?php esc_html_e( 'Once a CSV URL is configured, the plugin fetches it automatically every 30 minutes via WP-Cron. WP-Cron only checks its schedule when someone visits the site, so on a quiet site the sync can run a little later than exactly 30 minutes — this is normal WordPress behavior, not a bug.', 'speedline-tracking' ); ?></p>
			<p><?php esc_html_e( 'To sync immediately instead of waiting, go to the Shipments page and click "Sync Now".', 'speedline-tracking' ); ?></p>
			<p><?php esc_html_e( 'If the sheet\'s column headers don\'t match the expected schema exactly, the sync is aborted and the last successfully synced data is kept as-is — nothing is overwritten with bad data. Turn on Debug Logging in Settings to have mismatches and fetch errors written to the PHP error log.', 'speedline-tracking' ); ?></p>
			<p><?php esc_html_e( 'The Shipments page shows a Sync Health indicator: green means the last successful sync is recent enough to trust, amber means it\'s running later than expected (often just a quiet site — see the WP-Cron note above), red means it hasn\'t succeeded in a long time or has never run. After 3 sync failures in a row, an email is sent to the site\'s admin address automatically — you don\'t need to keep checking this page to notice a real problem.', 'speedline-tracking' ); ?></p>
			<p><?php esc_html_e( '"Export CSV" on the Shipments page downloads whatever is currently cached as a plain CSV file — useful as a manual backup, or if the Google Sheet is ever temporarily unreachable and you need a snapshot of the last known-good data.', 'speedline-tracking' ); ?></p>
					<p><?php esc_html_e( 'The shipments table has a search box (matches tracking number, client name, status, vendor, or inbound date — anything in the row) and sortable columns — click a column header to sort by it, click again to reverse the order. Both run instantly in your browser against the currently cached data; neither triggers a sync or touches the Google Sheet.', 'speedline-tracking' ); ?></p>

			<h2><?php esc_html_e( '4. Cache duration', 'speedline-tracking' ); ?></h2>
			<p><?php esc_html_e( 'The cache duration setting (15/30/60 minutes) controls how long synced data is kept before the next scheduled sync is expected to refresh it. It does not change how often WP-Cron checks — that interval is fixed at 30 minutes.', 'speedline-tracking' ); ?></p>

			<h2><?php esc_html_e( '5. Let customers track their own shipment', 'speedline-tracking' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: %s: the [speedline_track] shortcode. */
					esc_html__( 'Add the %s shortcode to any page or post. It shows a tracking-number input; customers get a 3-step progress indicator (Registered → China → Pakistan) with the inbound date and vendor displayed, looked up live from the most recently synced data.', 'speedline-tracking' ),
					'<code>[speedline_track]</code>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded literal, not translator/user content.
				);
				?>
			</p>
			<p><?php esc_html_e( 'The lookup only ever reads the cached data from the last sync — it never contacts the Google Sheet directly, so customer traffic can never slow down or hit your sheet\'s publish limits.', 'speedline-tracking' ); ?></p>
			<p>
				<?php
				printf(
					/* translators: %d: max lookups allowed per hour. */
					esc_html__( 'To prevent abuse, lookups are limited to %d per visitor per hour. This is tracked by IP address, not by browser or session — everyone behind the same network connection (an office, a shared Wi-Fi) shares one limit. The window is fixed: it starts on someone\'s first lookup and resets exactly an hour later, however many more attempts they make in between. If someone is blocked, the tracking page shows them a live countdown to when they can try again, rather than leaving them guessing.', 'speedline-tracking' ),
					SpeedLine_Tracking_Ajax::RATE_LIMIT
				);
				?>
			</p>
			<p><?php esc_html_e( 'Tracking numbers are matched regardless of case, spaces, or hyphens — "dpk212654261638", "DPK 2126 5426 1638", and "DPK-2126-5426-1638" all find the same shipment.', 'speedline-tracking' ); ?></p>

			<h2><?php esc_html_e( '6. Customize the widget\'s look', 'speedline-tracking' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: %s: link to the plugin's Settings page. */
					wp_kses(
						__( 'By default the tracking widget on the front end inherits your active theme\'s own colors, corner style, and button sizing — nothing to configure, and it has no fixed width of its own, so it fills whatever column or container your page builder (Gutenberg, Elementor, etc.) places it in. To override the colors/corners/button width, set them under <a href="%s">Settings</a> → Tracking Widget Appearance. Leave any field blank to go back to matching the theme.', 'speedline-tracking' ),
						array( 'a' => array( 'href' => array() ) )
					),
					$settings_url // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already esc_url()'d above.
				);
				?>
			</p>

		</div>
		<?php
	}

	/**
	 * A small colored pill for the health status SpeedLine_Tracking_Sync::health()
	 * returns ('green'/'amber'/'red'). Inline styles, matching this file's
	 * existing convention for the handful of one-off styles on this page
	 * rather than enqueueing a whole admin stylesheet for three color states.
	 *
	 * @param string $status 'green', 'amber', or 'red'.
	 */
	private function health_badge_html( string $status ): string {
		$colors = array(
			'green' => array( '#00a32a', __( 'Healthy', 'speedline-tracking' ) ),
			'amber' => array( '#dba617', __( 'Delayed', 'speedline-tracking' ) ),
			'red'   => array( '#d63638', __( 'Not syncing', 'speedline-tracking' ) ),
		);
		$color = $colors[ $status ] ?? $colors['red'];

		return sprintf(
			'<span style="display:inline-block;width:0.7em;height:0.7em;border-radius:50%%;background:%1$s;margin-right:0.4em;"></span>%2$s',
			esc_attr( $color[0] ),
			esc_html( $color[1] )
		);
	}

	/**
	 * Renders the dashboard page: sync status, cached count, shipments
	 * table, and the "Sync Now" button.
	 */
	public function render_dashboard_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$last_sync      = (int) get_option( 'sl_last_sync', 0 );
		$next_scheduled = wp_next_scheduled( SpeedLine_Tracking_Cron::HOOK );
		$shipments      = get_transient( SpeedLine_Tracking_Sync::TRANSIENT );
		$shipments      = is_array( $shipments ) ? $shipments : array();
		$health         = SpeedLine_Tracking_Sync::health();
		$fail_count     = (int) get_option( 'sl_sync_fail_count', 0 );
		$last_error     = get_option( 'sl_last_sync_error', '' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'SpeedLine Tracking', 'speedline-tracking' ); ?></h1>

			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag from a redirect; no privileged action reads it.
			if ( isset( $_GET['synced'] ) ) :
				?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Sync ran. See the shipment table and last-sync time below.', 'speedline-tracking' ); ?></p>
				</div>
			<?php endif; ?>

			<table class="widefat sl-admin-summary-table">
				<tbody>
					<tr>
						<th><?php esc_html_e( 'Last sync', 'speedline-tracking' ); ?></th>
						<td>
							<?php
							if ( $last_sync ) {
								echo esc_html(
									sprintf(
										/* translators: %s: human-readable time difference, e.g. "5 minutes". */
										__( '%s ago', 'speedline-tracking' ),
										human_time_diff( $last_sync, time() )
									)
								);
							} else {
								esc_html_e( 'Never', 'speedline-tracking' );
							}
							?>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Next scheduled sync', 'speedline-tracking' ); ?></th>
						<td>
							<?php
							echo $next_scheduled
								? esc_html( human_time_diff( time(), $next_scheduled ) )
								: esc_html__( 'Not scheduled', 'speedline-tracking' );
							?>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Cached shipments', 'speedline-tracking' ); ?></th>
						<td><?php echo esc_html( (string) count( $shipments ) ); ?></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Sync health', 'speedline-tracking' ); ?></th>
						<td>
							<?php
							// Not wp_kses_post() — that strips the style attribute
							// (needs unfiltered_html, which a manage_options user
							// doesn't necessarily have), which would silently drop
							// this badge's color. Safe to output directly: every
							// dynamic piece already went through esc_attr()/esc_html()
							// inside health_badge_html(); nothing here is user input.
							echo $this->health_badge_html( $health ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- see comment above.
							?>
						</td>
					</tr>
					<?php if ( $fail_count > 0 ) : ?>
						<tr>
							<th><?php esc_html_e( 'Consecutive failures', 'speedline-tracking' ); ?></th>
							<td>
								<?php echo esc_html( (string) $fail_count ); ?>
								<?php if ( $last_error ) : ?>
									— <?php echo esc_html( $last_error ); ?>
								<?php endif; ?>
							</td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sl-admin-inline-form">
				<input type="hidden" name="action" value="sl_sync_now" />
				<?php wp_nonce_field( 'sl_sync_now' ); ?>
				<?php submit_button( __( 'Sync Now', 'speedline-tracking' ), 'primary', 'submit', false ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sl-admin-inline-form sl-admin-inline-form--spaced">
				<input type="hidden" name="action" value="sl_export_csv" />
				<?php wp_nonce_field( 'sl_export_csv' ); ?>
				<?php submit_button( __( 'Export CSV', 'speedline-tracking' ), 'secondary', 'submit', false ); ?>
			</form>

			<?php if ( ! empty( $shipments ) ) : ?>
				<p>
					<label for="sl-shipments-search" class="screen-reader-text">
						<?php esc_html_e( 'Search shipments', 'speedline-tracking' ); ?>
					</label>
					<input
						type="search"
						id="sl-shipments-search"
						class="regular-text"
						placeholder="<?php esc_attr_e( 'Search by tracking no., client, status, vendor…', 'speedline-tracking' ); ?>"
					/>
					<span id="sl-shipments-search-status" class="screen-reader-text" role="status" aria-live="polite"></span>
				</p>
			<?php endif; ?>

			<table class="widefat striped" id="sl-shipments-table">
				<thead>
					<tr>
						<th data-sort-key="s_no" tabindex="0" role="button" aria-sort="none"><?php esc_html_e( 'S.No', 'speedline-tracking' ); ?></th>
						<th data-sort-key="client_name" tabindex="0" role="button" aria-sort="none"><?php esc_html_e( 'Client', 'speedline-tracking' ); ?></th>
						<th data-sort-key="china_tracking" tabindex="0" role="button" aria-sort="none"><?php esc_html_e( 'China Tracking', 'speedline-tracking' ); ?></th>
						<th data-sort-key="status" tabindex="0" role="button" aria-sort="none"><?php esc_html_e( 'Status', 'speedline-tracking' ); ?></th>
						<th data-sort-key="vendors" tabindex="0" role="button" aria-sort="none"><?php esc_html_e( 'Vendors', 'speedline-tracking' ); ?></th>
						<th data-sort-key="inbound_date" tabindex="0" role="button" aria-sort="none"><?php esc_html_e( 'Inbound Date', 'speedline-tracking' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $shipments ) ) : ?>
						<tr>
							<td colspan="6"><?php esc_html_e( 'No cached shipments yet — configure the CSV URL in Settings, then Sync Now.', 'speedline-tracking' ); ?></td>
						</tr>
					<?php else : ?>
						<?php foreach ( $shipments as $shipment ) : ?>
							<tr data-row="1">
								<td data-col="s_no"><?php echo esc_html( $shipment['s_no'] ?? '' ); ?></td>
								<td data-col="client_name"><?php echo esc_html( $shipment['client_name'] ?? '' ); ?></td>
								<td data-col="china_tracking"><?php echo esc_html( $shipment['china_tracking'] ?? '' ); ?></td>
								<td data-col="status"><?php echo esc_html( $shipment['status'] ?? '' ); ?></td>
								<td data-col="vendors"><?php echo esc_html( $shipment['vendors'] ?? '' ); ?></td>
								<td data-col="inbound_date"><?php echo esc_html( $shipment['inbound_date'] ?? '' ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
			<p id="sl-shipments-no-results" class="description" hidden>
				<?php esc_html_e( 'No shipments match your search.', 'speedline-tracking' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Handles the "Sync Now" admin-post action: verify, sync, redirect.
	 */
	public function handle_sync_now(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'speedline-tracking' ) );
		}

		check_admin_referer( 'sl_sync_now' );

		SpeedLine_Tracking_Sync::run();

		wp_safe_redirect(
			esc_url_raw( add_query_arg( 'synced', '1', admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ) )
		);
		exit;
	}

	/**
	 * Handles the "Export CSV" admin-post action: streams the currently
	 * cached shipment data back out as a downloadable CSV — useful if the
	 * source Google Sheet is ever unavailable and a snapshot is needed, per
	 * the Phase 4 spec. This is the reverse direction of the
	 * google-sheets-csv skill's scope (writing a CSV from cached data, not
	 * fetching one from Google), which is exactly why that skill explicitly
	 * left it out — plain PHP file generation, no Google-specific concerns.
	 */
	public function handle_export_csv(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'speedline-tracking' ) );
		}

		check_admin_referer( 'sl_export_csv' );

		$shipments = get_transient( SpeedLine_Tracking_Sync::TRANSIENT );
		$shipments = is_array( $shipments ) ? $shipments : array();

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="speedline-tracking-export-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$output = fopen( 'php://output', 'w' );
		fputcsv( $output, SpeedLine_Tracking_Sync::EXPECTED_HEADERS );
		foreach ( $shipments as $shipment ) {
			fputcsv(
				$output,
				array(
					$shipment['s_no'] ?? '',
					$shipment['inbound_date'] ?? '',
					$shipment['client_name'] ?? '',
					$shipment['china_tracking'] ?? '',
					$shipment['status'] ?? '',
					$shipment['vendors'] ?? '',
				)
			);
		}
		fclose( $output );
		exit;
	}
}
