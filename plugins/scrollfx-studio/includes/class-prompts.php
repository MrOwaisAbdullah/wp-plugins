<?php
/**
 * Video-prompt library admin page.
 *
 * A curated, searchable set of AI video-generation prompts organized by
 * industry, with one-click copy. Pure client-side filtering over a localized
 * dataset; no DB writes.
 *
 * @package ScrollFX_Studio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Prompts submenu and renders its app shell.
 */
class ScrollFX_Prompts {

	/**
	 * Our screen's hook suffix, captured at registration.
	 *
	 * @var string
	 */
	private string $hook_suffix = '';

	/**
	 * Hooks registration.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Adds the page under the Scroll Sequence menu.
	 */
	public function register_page(): void {
		$this->hook_suffix = add_submenu_page(
			'edit.php?post_type=' . ScrollFX_Post_Types::POST_TYPE,
			__( 'Video Prompts', 'scrollfx-studio' ),
			__( 'Video Prompts', 'scrollfx-studio' ),
			'upload_files',
			'scfx-prompts',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Assets only on our screen (exact hook-suffix match).
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue( string $hook ): void {
		if ( $hook !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'scfx-prompts',
			SCFX_PLUGIN_URL . 'assets/prompts.css',
			array(),
			ScrollFX_Assets::version( 'assets/prompts.css' )
		);

		wp_enqueue_script(
			'scfx-prompts',
			SCFX_PLUGIN_URL . 'assets/prompts.js',
			array(),
			ScrollFX_Assets::version( 'assets/prompts.js' ),
			true
		);

		wp_localize_script( 'scfx-prompts', 'SCFX_PROMPTS_DATA', array(
			'prompts'   => self::prompts(),
			'copyLabel' => __( 'Copy', 'scrollfx-studio' ),
			'copiedLabel' => __( 'Copied!', 'scrollfx-studio' ),
			'searchPlaceholder' => __( 'Search prompts…', 'scrollfx-studio' ),
			'allLabel'  => __( 'All industries', 'scrollfx-studio' ),
			'emptyLabel' => __( 'No prompts match your filters.', 'scrollfx-studio' ),
		) );
	}

	/**
	 * The curated prompt dataset.
	 *
	 * Each prompt describes a start frame and end frame for AI image generation,
	 * plus a video-generation prompt to animate between them. Designed for
	 * image-to-video tools (Runway, Kling, Pika, etc.) and scroll-scrubbed heroes.
	 *
	 * @return array List of { title, industry, startFrame, endFrame, text } entries.
	 */
	public static function prompts(): array {
		return apply_filters(
			'scrollfx_studio_video_prompts',
			array(
				// Real Estate.
				array(
					'title'      => 'Penthouse golden hour reveal',
					'industry'   => 'Real Estate',
					'startFrame' => 'Interior of a luxury penthouse at golden hour, floor-to-ceiling windows, warm sunlight on marble floors, empty room, shallow depth of field, photorealistic, 4K.',
					'endFrame'   => 'Same penthouse angle, now the camera has pushed forward to reveal a stunning city skyline through the windows, sun flaring across the glass, golden light flooding the space.',
					'text'       => 'Generate a video: slow cinematic dolly-in through a luxury penthouse at golden hour, camera pushing forward to reveal the city skyline through floor-to-ceiling windows, sunlight flaring across marble floors, shallow depth of field, smooth gimbal motion.',
				),
				array(
					'title'      => 'Villa infinity pool dusk',
					'industry'   => 'Real Estate',
					'startFrame' => 'Modern hillside villa with infinity pool at dusk, wide aerial view, warm interior glow through glass walls, palm trees still, mirror-still pool water.',
					'endFrame'   => 'Same villa, closer aerial angle, pool now reflecting the purple-orange sky, lights fully on inside, palm fronds gently swaying, dusk deepening.',
					'text'       => 'Generate a video: slow aerial orbit around a modern hillside villa with infinity pool at dusk, warm interior glow through glass walls, palm trees swaying, pool reflecting the fading sky, cinematic real estate videography.',
				),

				// Product / E-commerce.
				array(
					'title'      => 'Sneaker floating reveal',
					'industry'   => 'E-commerce',
					'startFrame' => 'A single sneaker suspended in mid-air against a dark gradient background, dramatic rim lighting from above, fabric particles frozen in space, studio product photography.',
					'endFrame'   => 'Same sneaker now slowly rotating, light gliding across textures, particles drifting, fabric detail visible, seamless gradient background, commercial advertising quality.',
					'text'       => 'Generate a video: a premium sneaker rotating slowly on a invisible pedestal, dramatic rim lighting, fabric particles floating in air, seamless gradient background, macro detail on stitching, commercial advertising quality.',
				),
				array(
					'title'      => 'Watch macro light sweep',
					'industry'   => 'E-commerce',
					'startFrame' => 'Extreme macro of a luxury watch face, sapphire crystal catching a single highlight, brushed steel case, dark moody background, studio lighting.',
					'endFrame'   => 'Same watch, light now sweeping across the dial revealing all indices and hands, reflection traveling across the crystal, moody background unchanged.',
					'text'       => 'Generate a video: light sweeping across a luxury watch face, reflection traveling over sapphire crystal and brushed steel, macro close-up, dark moody background, premium product film.',
				),

				// Food & Beverage.
				array(
					'title'      => 'Coffee pour crema bloom',
					'industry'   => 'Food & Beverage',
					'startFrame' => 'Empty ceramic cup on a dark surface, steam wisps rising, warm cafe lighting from the side, macro lens, shallow depth of field.',
					'endFrame'   => 'Same cup now full of espresso, thick crema blooming on top, steam rising in backlit haze, condensation on the cup, artisan coffee aesthetic.',
					'text'       => 'Generate a video: espresso pouring into a ceramic cup, crema blooming on top, steam rising in backlit haze, warm cafe tones, macro lens, condensation beads forming, artisan coffee shop commercial.',
				),
				array(
					'title'      => 'Burger stack assembly',
					'industry'   => 'Food & Beverage',
					'startFrame' => 'Individual gourmet burger ingredients separated on a dark slate surface: patty, cheese slice, lettuce, tomato, bun top, dramatic side lighting.',
					'endFrame'   => 'Fully assembled gourmet burger, cheese melting down the patty, steam rising, all layers visible, dark slate background, appetizing hero shot.',
					'text'       => 'Generate a video: gourmet burger layers assembling in mid-air, cheese dripping in slow motion, dramatic side light, dark slate background, appetizing steam, fast-food hero ad.',
				),

				// Automotive.
				array(
					'title'      => 'Sports car neon night',
					'industry'   => 'Automotive',
					'startFrame' => 'Low angle front view of a sports car on a wet city street at night, neon signs reflecting on wet asphalt, headlights off, moody blue-purple palette.',
					'endFrame'   => 'Same car angle, headlights now on cutting through mist, neon reflections intensified on wet road, anamorphic lens flares, cinematic automotive ad.',
					'text'       => 'Generate a video: low angle tracking shot of a sports car gliding through neon-lit city streets at night, wet asphalt reflections, headlights cutting through mist, anamorphic lens flares, cinematic automotive ad.',
				),
				array(
					'title'      => 'Car detail light glide',
					'industry'   => 'Automotive',
					'startFrame' => 'Close-up of a glossy car body panel, studio-black environment, single light source creating a sharp reflection line along the curve.',
					'endFrame'   => 'Same panel, light now gliding along the full body line, reflections rippling across the paintwork, revealing the alloy wheel and badge in the distance.',
					'text'       => 'Generate a video: slow gimbal glide along a glossy car body line, reflections rippling across paintwork, macro pass over alloy wheel and badge, studio-black environment, precision engineering showcase.',
				),

				// Technology.
				array(
					'title'      => 'Device weightless showcase',
					'industry'   => 'Technology',
					'startFrame' => 'A sleek laptop floating in a bright white void, screen showing a dark interface, soft studio lighting, minimal shadows, clean and minimal.',
					'endFrame'   => 'Same laptop now surrounded by hovering UI panels and holographic interface elements, screen brighter, light panels glowing, product launch keynote style.',
					'text'       => 'Generate a video: a sleek laptop rotating weightlessly in a bright void, UI panels sliding out and hovering around it, soft studio lighting, minimal shadows, product launch keynote style.',
				),
				array(
					'title'      => 'Code to interface morph',
					'industry'   => 'Technology',
					'startFrame' => 'Dark IDE screen with lines of code typing themselves, green and blue syntax highlighting, cursor blinking, developer workspace.',
					'endFrame'   => 'Same screen now showing a polished mobile app interface, bright UI with cards and buttons, smooth transition from code to product, developer tool marketing.',
					'text'       => 'Generate a video: lines of code typing themselves then morphing into a polished mobile app interface, dark IDE background transitioning to bright UI, smooth camera push, developer tool marketing.',
				),

				// Travel.
				array(
					'title'      => 'Iceland waterfall rise',
					'industry'   => 'Travel',
					'startFrame' => 'Low angle at the base of a massive Icelandic waterfall, mist rising, mossy cliffs, turbulent water, moody overcast sky, raw natural power.',
					'endFrame'   => 'Drone now high above the waterfall, revealing the full landscape, rainbow in the mist, god rays breaking through clouds, epic scale revealed.',
					'text'       => 'Generate a video: drone rising over a massive Icelandic waterfall with rainbow mist, mossy cliffs framing the shot, moody clouds parting to god rays, epic scale, travel documentary cinematography.',
				),
				array(
					'title'      => 'Tokyo alley neon walk',
					'industry'   => 'Travel',
					'startFrame' => 'Entrance of a narrow Tokyo alley at night, glowing kanji signage, wet pavement reflecting lights, steam rising, empty alley, cyberpunk palette.',
					'endFrame'   => 'Same alley now with a figure walking through, neon reflections in puddles deepening, steam from ramen stalls more visible, immersive night atmosphere.',
					'text'       => 'Generate a video: first-person walk through a rainy Tokyo alley at night, glowing kanji signage reflecting in puddles, steam from ramen stall vents, cyberpunk palette, immersive travel vlog energy.',
				),

				// Fitness.
				array(
					'title'      => 'Sunrise coastal run',
					'industry'   => 'Fitness',
					'startFrame' => 'Coastal path at sunrise, empty trail overlooking the ocean, golden light on the water, mist on the horizon, peaceful and empty.',
					'endFrame'   => 'Same path, runner now in frame mid-stride, ocean spray hitting rocks below, lens flare through silhouette, motivational energy.',
					'text'       => 'Generate a video: tracking shot alongside a runner on a coastal path at sunrise, rhythmic stride, ocean spray hitting rocks below, lens flare through silhouette, motivational sportswear ad energy.',
				),

				// Beauty.
				array(
					'title'      => 'Serum droplet splash',
					'industry'   => 'Beauty',
					'startFrame' => 'A golden serum droplet suspended above a pool of white cream, extreme macro, pearl-white background with soft pink accents, luxurious cosmetic aesthetic.',
					'endFrame'   => 'Droplet now making contact, crown splash forming in extreme slow motion, ripples spreading through the cream, golden liquid mixing with white.',
					'text'       => 'Generate a video: golden serum droplet falling into a pool of cream, crown splash in extreme slow motion, pearl-white set with soft pink accents, luxurious cosmetic texture film.',
				),

				// General / Creative.
				array(
					'title'      => 'Abstract particle galaxy',
					'industry'   => 'Creative',
					'startFrame' => 'Dark void with a few scattered glowing particles, deep blue and cyan palette, minimal, abstract, cinematic.',
					'endFrame'   => 'Particles now forming a galaxy-like structure, network nodes connected by light trails, dense and vibrant, seamless loop potential.',
					'text'       => 'Generate a video: glowing particles forming abstract galaxy structures, data streams flowing between network nodes, deep blue and cyan palette, seamless loop, enterprise tech brand film.',
				),
			)
		);
	}

	/**
	 * Renders the app shell; JS builds the grid from localized data.
	 */
	public function render_page(): void {
		?>
		<div class="wrap scfx-prompts-wrap">
			<h1 class="scfx-prompts-title"><?php esc_html_e( 'Video Prompts', 'scrollfx-studio' ); ?></h1>
			<p class="scfx-prompts-sub">
				<?php esc_html_e( 'Curated AI video-generation prompts. Filter by industry, search, click to copy into your generator, then upload the result as a Scroll Sequence.', 'scrollfx-studio' ); ?>
			</p>

			<div class="scfx-prompts-guide">
				<strong><?php esc_html_e( 'How to use this page:', 'scrollfx-studio' ); ?></strong>
				<ol>
					<li><?php esc_html_e( 'Pick a prompt and generate the Start Frame image in your AI image generator (Midjourney, DALL-E, Stable Diffusion, etc.).', 'scrollfx-studio' ); ?></li>
					<li><?php esc_html_e( 'Generate the End Frame image using the same tool.', 'scrollfx-studio' ); ?></li>
					<li><?php esc_html_e( 'Copy the video prompt and paste it into an image-to-video generator (Runway, Kling, Pika, etc.) with both frames.', 'scrollfx-studio' ); ?></li>
					<li><?php esc_html_e( 'Upload the result:', 'scrollfx-studio' ); ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=scfx-dashboard#/new' ) ); ?>"><?php esc_html_e( 'New Sequence', 'scrollfx-studio' ); ?></a>
						→ <?php esc_html_e( 'choose the file → Generate frames.', 'scrollfx-studio' ); ?></li>
				</ol>
			</div>

			<div id="scfx-prompts-app" class="scfx-prompts-app"></div>
		</div>
		<?php
	}
}
