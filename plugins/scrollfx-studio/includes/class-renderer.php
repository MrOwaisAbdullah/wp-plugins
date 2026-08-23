<?php
/**
 * Shared server-side markup renderer for scroll-scrubbed heroes.
 *
 * @package ScrollFX_Studio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single source of truth for hero markup.
 *
 * The Gutenberg block, the Elementor widget, and the shortcode all delegate
 * here so every output path renders identical HTML and enqueues identical
 * assets exactly once per page load.
 */
class ScrollFX_Renderer {

	/**
	 * Renders a sequence's hero markup.
	 *
	 * @param int   $sequence_id Sequence post ID.
	 * @param array $args        Display overrides.
	 * @return string Rendered HTML, or an empty string when the sequence is
	 *                missing or not fully generated.
	 */
	public static function render( int $sequence_id, array $args = array() ): string {
		$sequence = self::get_sequence( $sequence_id );

		if ( null === $sequence ) {
			return '';
		}

		$args = self::parse_args( $args );

		ScrollFX_Assets::enqueue();

		$config = array(
			'mode'             => 'frames',
			'baseUrl'          => $sequence['base_url'],
			'frameCount'       => $sequence['frame_count'],
			'framePad'         => 3,
			'frameExt'         => $sequence['frame_ext'],
			'disablePinMobile' => $args['disable_pin_mobile'],
			'mobileZoom'       => $args['mobile_zoom'],
			'easing'           => $args['easing'],
			'reverse'          => $args['reverse'],
			'mobileStride'     => $args['mobile_stride'],
			'textAnimation'    => $args['text_animation'],
		);

		$first_frame  = $sequence['base_url'] . '001.' . $sequence['frame_ext'];
		$overlay_html = self::render_overlay( $args );

		$style_vars = '';
		if ( 100 !== (int) $args['height_vh'] ) {
			$style_vars .= sprintf( '--scfx-height:%1$svh;', esc_attr( $args['height_vh'] ) );
		}
		$style_vars .= sprintf( '--scfx-scroll:%s;', esc_attr( $args['scroll_length'] ) );

		if ( '' !== $args['text_color'] ) {
			$style_vars .= '--scfx-text-color:' . esc_attr( $args['text_color'] ) . ';';
		}
		if ( '' !== $args['accent_color'] ) {
			$style_vars .= '--scfx-accent:' . esc_attr( $args['accent_color'] ) . ';';
			$style_vars .= '--scfx-accent-contrast:' . esc_attr( self::contrast_color( $args['accent_color'] ) ) . ';';
		}
		if ( '' !== $args['heading_font'] ) {
			$style_vars .= '--scfx-font:' . esc_attr( self::font_stack( $args['heading_font'] ) ) . ';';
		}
		if ( '' !== $args['heading_font_custom'] ) {
			$style_vars .= "--scfx-font:'" . esc_attr( str_replace( array( "'", '"' ), '', $args['heading_font_custom'] ) ) . "',sans-serif;";
		}
		if ( $args['heading_size'] > 0 ) {
			$style_vars .= '--scfx-heading-size:' . esc_attr( $args['heading_size'] ) . esc_attr( $args['heading_size_unit'] ) . ';';
		}
		if ( '' !== $args['sub_size'] && (int) $args['sub_size'] > 0 ) {
			$style_vars .= '--scfx-sub-size:' . esc_attr( (int) $args['sub_size'] ) . 'px;';
		}
		if ( '' !== $args['heading_weight'] ) {
			$style_vars .= '--scfx-heading-weight:' . esc_attr( $args['heading_weight'] ) . ';';
		}
		if ( 0.0 !== (float) $args['heading_tracking'] ) {
			$style_vars .= '--scfx-tracking:' . esc_attr( (float) $args['heading_tracking'] ) . 'em;';
		}

		ob_start();
		?>
<link rel="preload" as="image" href="<?php echo esc_url( $first_frame ); ?>" fetchpriority="high">
<section
	class="scfx-hero<?php echo $args['disable_pin_mobile'] ? ' scfx-hero--static-mobile' : ''; ?>"
	style="<?php echo esc_attr( $style_vars ); ?>"
	data-scfx="<?php echo esc_attr( wp_json_encode( $config ) ); ?>"
>
	<div class="scfx-hero__pin">
		<div class="scfx-hero__sticky">
			<img
				class="scfx-hero__poster"
				src="<?php echo esc_url( $first_frame ); ?>"
				alt="<?php echo esc_attr( $args['heading'] ); ?>"
				decoding="async"
			>
			<canvas class="scfx-hero__canvas" aria-hidden="true"></canvas>
			<noscript>
				<style>.scfx-hero__canvas{display:none!important}</style>
			</noscript>
			<?php if ( $args['scrim'] > 0 ) : ?>
			<div class="scfx-hero__scrim" style="opacity:<?php echo esc_attr( $args['scrim'] / 100 ); ?>"></div>
			<?php endif; ?>
			<?php echo $overlay_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside render_overlay(). ?>
		</div>
	</div>
</section>
		<?php

		return (string) ob_get_clean();
	}

	/**
	 * Loads and validates a sequence's stored metadata.
	 *
	 * @param int $sequence_id Sequence post ID.
	 * @return array|null Sequence data or null when unavailable.
	 */
	public static function get_sequence( int $sequence_id ): ?array {
		if ( $sequence_id < 1 ) {
			return null;
		}

		$post = get_post( $sequence_id );

		if ( ! $post || ScrollFX_Post_Types::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return null;
		}

		$frame_count = (int) get_post_meta( $sequence_id, '_scfx_frame_count', true );
		$frame_ext   = (string) get_post_meta( $sequence_id, '_scfx_frame_ext', true );

		if ( $frame_count < 1 || ! in_array( $frame_ext, array( 'webp', 'jpeg' ), true ) ) {
			return null;
		}

		return array(
			'id'          => $sequence_id,
			'title'       => get_the_title( $post ),
			'frame_count' => $frame_count,
			'frame_ext'   => $frame_ext,
			'width'       => (int) get_post_meta( $sequence_id, '_scfx_width', true ),
			'height'      => (int) get_post_meta( $sequence_id, '_scfx_height', true ),
			'total_bytes' => (int) get_post_meta( $sequence_id, '_scfx_total_bytes', true ),
			'base_url'    => ScrollFX_Post_Types::get_frames_url_base( $sequence_id ),
		);
	}

	/**
	 * Normalizes and clamps display arguments.
	 *
	 * @param array $args Raw arguments.
	 * @return array Safe arguments.
	 */
	private static function parse_args( array $args ): array {
		// Merge order: hard defaults ← template preset ← explicit args.
		$defaults = array(
			'height_vh'          => 100,
			'scroll_length'      => 3,
			'heading'            => '',
			'subheading'         => '',
			'heading_tag'        => 'h2',
			'disable_pin_mobile' => false,
			'mobile_zoom'        => false,
			'easing'             => 'linear',
			'reverse'            => false,
			'mobile_stride'      => 1,
			'text_animation'     => 'fadeUp',
			'text_color'         => '',
			'accent_color'       => '',
			'heading_font'       => '',
			'heading_font_custom' => '',
			'heading_size'       => 0,
			'heading_size_unit'  => 'px',
			'sub_size'           => 0,
			'heading_weight'     => '',
			'heading_tracking'   => 0.0,
			'heading_uppercase'  => false,
			'text_shadow'        => false,
			'overlay_align'      => 'center',
			'overlay_v_position' => 'bottom',
			'kicker'             => '',
			'scrim'              => 0,
			'cta_text'           => '',
			'cta_url'            => '',
			'cta_new_tab'        => false,
			'cta_nofollow'       => false,
			'cta_style'          => 'primary',
			'cta2_text'          => '',
			'cta2_url'           => '',
			'cta2_new_tab'       => false,
			'cta2_nofollow'      => false,
			'cta2_style'         => 'ghost',
		);

		$template_slug = isset( $args['template'] ) ? (string) $args['template'] : '';
		$template      = '' !== $template_slug ? ScrollFX_Templates::get( $template_slug ) : null;

		if ( $template ) {
			foreach ( $template['args'] as $preset_key => $preset_value ) {
				// Callers (block/shortcode/Elementor) always pass a full arg
				// set, so "untouched default" is treated as "not set" and
				// the preset fills it. Explicit values always win.
				if ( ! isset( $args[ $preset_key ] ) || $args[ $preset_key ] === $defaults[ $preset_key ] ) {
					$args[ $preset_key ] = $preset_value;
				}
			}
		}

		$parsed = wp_parse_args( $args, $defaults );

		$parsed['height_vh']     = min( 100, max( 40, (int) $parsed['height_vh'] ) );
		$parsed['scroll_length'] = min( 6, max( 0.5, (float) $parsed['scroll_length'] ) );
		$parsed['heading']       = sanitize_text_field( (string) $parsed['heading'] );
		$parsed['subheading']    = sanitize_text_field( (string) $parsed['subheading'] );

		if ( ! in_array( $parsed['heading_tag'], array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span' ), true ) ) {
			$parsed['heading_tag'] = 'h2';
		}

		$easings = array( 'linear', 'easeIn', 'easeOut', 'easeInOut' );
		if ( ! in_array( $parsed['easing'], $easings, true ) ) {
			$parsed['easing'] = 'linear';
		}

		$animations = array( 'none', 'fadeUp', 'wordRise', 'blurFocus', 'fall' );
		if ( ! in_array( $parsed['text_animation'], $animations, true ) ) {
			$parsed['text_animation'] = 'fadeUp';
		}

		$parsed['mobile_stride'] = min( 3, max( 1, (int) $parsed['mobile_stride'] ) );

		foreach ( array( 'text_color', 'accent_color' ) as $color_key ) {
			$color = sanitize_hex_color( (string) $parsed[ $color_key ] );
			$parsed[ $color_key ] = $color ? $color : '';
		}

		$fonts = array_keys( self::fonts() );
		if ( '' !== $parsed['heading_font'] && ! in_array( $parsed['heading_font'], $fonts, true ) ) {
			$parsed['heading_font'] = '';
		}

		$parsed['heading_size']     = min( 40, max( 0, (float) $parsed['heading_size'] ) );
		$parsed['heading_size_unit'] = 'vw' === $parsed['heading_size_unit'] ? 'vw' : 'px';
		if ( 'px' === $parsed['heading_size_unit'] ) {
			$parsed['heading_size'] = min( 200, $parsed['heading_size'] );
		}
		$parsed['sub_size']         = min( 80, max( 0, (int) $parsed['sub_size'] ) );
		$parsed['heading_tracking'] = min( 0.3, max( -0.05, (float) $parsed['heading_tracking'] ) );
		$parsed['kicker']           = sanitize_text_field( (string) $parsed['kicker'] );
		$parsed['scrim']            = min( 100, max( 0, (int) $parsed['scrim'] ) );

		$weights = array( '', '300', '400', '500', '600', '700', '800', '900' );
		if ( ! in_array( (string) $parsed['heading_weight'], $weights, true ) ) {
			$parsed['heading_weight'] = '';
		}

		if ( ! in_array( $parsed['overlay_align'], array( 'left', 'center', 'right' ), true ) ) {
			$parsed['overlay_align'] = 'center';
		}
		if ( ! in_array( $parsed['overlay_v_position'], array( 'top', 'center', 'bottom' ), true ) ) {
			$parsed['overlay_v_position'] = 'bottom';
		}

		foreach ( array( 1 => 'cta', 2 => 'cta2' ) as $_idx => $prefix ) {
			$parsed[ $prefix . '_text' ] = sanitize_text_field( (string) $parsed[ $prefix . '_text' ] );
			$parsed[ $prefix . '_url' ]  = esc_url_raw( (string) $parsed[ $prefix . '_url' ] );
			$parsed[ $prefix . '_new_tab' ] = (bool) $parsed[ $prefix . '_new_tab' ];
			$parsed[ $prefix . '_nofollow' ] = (bool) ( $parsed[ $prefix . '_nofollow' ] ?? false );
			if ( ! in_array( $parsed[ $prefix . '_style' ], array( 'primary', 'ghost', 'pill' ), true ) ) {
				$parsed[ $prefix . '_style' ] = 2 === $_idx ? 'ghost' : 'primary';
			}
			// A CTA without both text and URL renders nothing.
			if ( '' === $parsed[ $prefix . '_text' ] || '' === $parsed[ $prefix . '_url' ] ) {
				$parsed[ $prefix . '_text' ] = '';
				$parsed[ $prefix . '_url' ]  = '';
			}
		}

		$parsed['heading_font_custom'] = sanitize_text_field( (string) $parsed['heading_font_custom'] );

		$parsed['disable_pin_mobile'] = (bool) $parsed['disable_pin_mobile'];
		$parsed['mobile_zoom']        = (bool) $parsed['mobile_zoom'];
		$parsed['reverse']            = (bool) $parsed['reverse'];
		$parsed['heading_uppercase']  = (bool) $parsed['heading_uppercase'];
		$parsed['text_shadow']        = (bool) $parsed['text_shadow'];

		return $parsed;
	}

	/**
	 * Available font stacks.
	 *
	 * @return array Key => CSS font-family stack.
	 */
	public static function fonts(): array {
		return array(
			''           => '',
			'system'     => "system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif",
			'serif'      => "Georgia, 'Times New Roman', serif",
			'mono'       => "'SF Mono', 'Cascadia Code', Consolas, monospace",
			'display'    => "'Arial Black', 'Avenir Next Heavy', sans-serif",
			'rounded'    => "'Trebuchet MS', 'Segoe UI', Verdana, sans-serif",
			'elegant'    => "'Didot', 'Bodoni MT', 'Playfair Display', Georgia, serif",
		);
	}

	/**
	 * Resolves a font key to its CSS stack.
	 *
	 * @param string $key Font key.
	 * @return string CSS font-family value.
	 */
	private static function font_stack( string $key ): string {
		$fonts = self::fonts();
		return isset( $fonts[ $key ] ) ? $fonts[ $key ] : '';
	}

	/**
	 * Returns readable text (#111111 or #ffffff) for a given hex background.
	 *
	 * @param string $hex Hex color like #ffb84d or #fff.
	 * @return string Contrast color hex.
	 */
	private static function contrast_color( string $hex ): string {
		$hex = ltrim( $hex, '#' );

		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return '#111111';
		}

		$r = hexdec( substr( $hex, 0, 2 ) ) / 255;
		$g = hexdec( substr( $hex, 2, 2 ) ) / 255;
		$b = hexdec( substr( $hex, 4, 2 ) ) / 255;

		// WCAG relative luminance with sRGB linearization.
		foreach ( array( 'r', 'g', 'b' ) as $c ) {
			${$c} = ${$c} <= 0.03928 ? ${$c} / 12.92 : pow( ( ${$c} + 0.055 ) / 1.055, 2.4 );
		}

		$luminance = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;

		return $luminance > 0.35 ? '#111111' : '#ffffff';
	}

	/**
	 * Builds safe inner HTML for the heading: escapes text, applies the
	 * two-tone "|" segment split (second segment uses the accent color),
	 * and optionally splits into per-word animation spans.
	 *
	 * @param string $heading Raw heading text.
	 * @param bool   $split   Whether the animation splits words.
	 * @param string $anim    Animation slug (for fall blocks).
	 * @return string Safe HTML.
	 */
	private static function render_heading_inner( string $heading, bool $split, string $anim = '' ): string {
		$segments = array_map( 'trim', explode( '|', $heading ) );

		if ( ! $split ) {
			$parts = array( esc_html( $segments[0] ) );
			if ( isset( $segments[1] ) && '' !== $segments[1] ) {
				$parts[] = '<span class="scfx-accent-text">' . esc_html( $segments[1] ) . '</span>';
			}
			return implode( ' ', $parts );
		}

		$out = array();
		$idx = 0;

		foreach ( $segments as $seg_index => $segment ) {
			if ( '' === $segment ) {
				continue;
			}

			foreach ( explode( ' ', $segment ) as $word ) {
				$alt   = 0 !== $seg_index ? ' scfx-w--alt' : '';
				$span  = '<span class="scfx-w' . esc_attr( $alt ) . '" style="--wi:' . (int) $idx . '">' . esc_html( $word );
				if ( 'fall' === $anim ) {
					$span .= '<span class="scfx-w__block" aria-hidden="true"></span>';
				}
				$span .= '</span>';
				$out[] = $span;
				$idx++;
			}
		}

		return implode( ' ', $out );
	}

	/**
	 * Renders the optional text overlay.
	 *
	 * @param array $args Parsed arguments.
	 * @return string Overlay HTML (escaped) or empty string.
	 */
	private static function render_overlay( array $args ): string {
		$has_ctas = ( '' !== $args['cta_text'] && '' !== $args['cta_url'] )
			|| ( '' !== $args['cta2_text'] && '' !== $args['cta2_url'] );

		if ( '' === $args['heading'] && '' === $args['subheading'] && ! $has_ctas ) {
			return '';
		}

		$tag   = $args['heading_tag'];
		$anim  = $args['text_animation'];
		$split = in_array( $anim, array( 'wordRise', 'fall' ), true );

		$classes = array( 'scfx-hero__overlay' );
		if ( 'none' !== $anim && ( '' !== $args['heading'] || $has_ctas ) ) {
			$classes[] = 'scfx-anim scfx-anim--' . $anim;
		}
		$classes[] = 'scfx-hero__overlay--' . $args['overlay_align'];
		$classes[] = 'scfx-hero__overlay--v-' . $args['overlay_v_position'];
		if ( $args['heading_uppercase'] ) {
			$classes[] = 'scfx-hero__overlay--uppercase';
		}
		if ( $args['text_shadow'] ) {
			$classes[] = 'scfx-hero__overlay--shadow';
		}

		$out = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">';

		if ( '' !== $args['kicker'] ) {
			$out .= '<p class="scfx-hero__kicker">' . esc_html( $args['kicker'] ) . '</p>';
		}

		if ( '' !== $args['heading'] ) {
			$out .= sprintf(
				'<%1$s class="scfx-hero__heading">%2$s</%1$s>',
				esc_html( $tag ),
				self::render_heading_inner( $args['heading'], $split, $anim ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts in render_heading_inner().
			);
		}

		if ( '' !== $args['subheading'] ) {
			$out .= '<p class="scfx-hero__subheading">' . esc_html( $args['subheading'] ) . '</p>';
		}

		$ctas = self::render_ctas( $args );
		if ( '' !== $ctas ) {
			$out .= $ctas;
		}

		$out .= '</div>';

		return $out;
	}

	/**
	 * Renders the CTA button row (empty when no usable CTAs).
	 *
	 * @param array $args Parsed arguments.
	 * @return string HTML or empty string.
	 */
	private static function render_ctas( array $args ): string {
		$buttons = '';

		foreach ( array( 'cta', 'cta2' ) as $prefix ) {
			if ( '' === $args[ $prefix . '_text' ] || '' === $args[ $prefix . '_url' ] ) {
				continue;
			}

			$attrs = sprintf(
				' class="scfx-hero__cta scfx-hero__cta--%1$s" href="%2$s"',
				esc_attr( $args[ $prefix . '_style' ] ),
				esc_url( $args[ $prefix . '_url' ] )
			);

			$rel = array();
			if ( $args[ $prefix . '_new_tab' ] ) {
				$attrs .= ' target="_blank"';
				$rel[]  = 'noopener';
			}
			if ( $args[ $prefix . '_nofollow' ] ) {
				$rel[] = 'nofollow';
			}
			if ( $rel ) {
				$attrs .= ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"';
			}

			$buttons .= '<a' . $attrs . '>' . esc_html( $args[ $prefix . '_text' ] ) . '</a>';
		}

		if ( '' === $buttons ) {
			return '';
		}

		return '<span class="scfx-hero__ctas">' . $buttons . '</span>';
	}
}
