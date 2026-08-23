/**
 * ScrollFX Studio — hero block editor component.
 *
 * The block is dynamic: the server renders the real markup via the shared
 * renderer. The editor shows a faithful ServerSideRender preview (poster
 * frame + overlay) and exposes display settings in the inspector.
 */
import { useSelect } from '@wordpress/data';
import { useBlockProps, InspectorControls, ColorPalette } from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
	ToggleControl,
	Button,
} from '@wordpress/components';
import { ServerSideRender } from '@wordpress/server-side-render';
import { __ } from '@wordpress/i18n';

const EASING_OPTIONS = [
	{ label: __('Linear', 'scrollfx-studio'), value: 'linear' },
	{ label: __('Ease in', 'scrollfx-studio'), value: 'easeIn' },
	{ label: __('Ease out', 'scrollfx-studio'), value: 'easeOut' },
	{ label: __('Ease in-out', 'scrollfx-studio'), value: 'easeInOut' },
];

const ANIMATION_OPTIONS = [
	{ label: __('None', 'scrollfx-studio'), value: 'none' },
	{ label: __('Fade up', 'scrollfx-studio'), value: 'fadeUp' },
	{ label: __('Word rise', 'scrollfx-studio'), value: 'wordRise' },
	{ label: __('Blur focus', 'scrollfx-studio'), value: 'blurFocus' },
	{ label:__('Falling blocks', 'scrollfx-studio'), value: 'fall' },
];

const FONT_OPTIONS = [
	{ label: __('Theme font', 'scrollfx-studio'), value: '' },
	{ label: __('System UI', 'scrollfx-studio'), value: 'system' },
	{ label: __('Serif', 'scrollfx-studio'), value: 'serif' },
	{ label: __('Monospace', 'scrollfx-studio'), value: 'mono' },
	{ label: __('Heavy display', 'scrollfx-studio'), value: 'display' },
	{ label: __('Rounded', 'scrollfx-studio'), value: 'rounded' },
	{ label: __('Elegant', 'scrollfx-studio'), value: 'elegant' },
];

const WEIGHT_OPTIONS = [
	{ label: __('Theme default', 'scrollfx-studio'), value: '' },
	{ label: '300 · Light', value: '300' },
	{ label: '400 · Regular', value: '400' },
	{ label: '500 · Medium', value: '500' },
	{ label: '600 · Semibold', value: '600' },
	{ label: '700 · Bold', value: '700' },
	{ label: '800 · Extrabold', value: '800' },
	{ label: '900 · Black', value: '900' },
];

const ALIGN_OPTIONS = [
	{ label: __('Left', 'scrollfx-studio'), value: 'left' },
	{ label: __('Center', 'scrollfx-studio'), value: 'center' },
	{ label: __('Right', 'scrollfx-studio'), value: 'right' },
];

const V_POSITION_OPTIONS = [
	{ label: __('Top', 'scrollfx-studio'), value: 'top' },
	{ label: __('Center', 'scrollfx-studio'), value: 'center' },
	{ label: __('Bottom', 'scrollfx-studio'), value: 'bottom' },
];

const CTA_STYLE_OPTIONS = [
	{ label: __('Primary (accent fill)', 'scrollfx-studio'), value: 'primary' },
	{ label: __('Ghost (outline)', 'scrollfx-studio'), value: 'ghost' },
	{ label: __('Pill', 'scrollfx-studio'), value: 'pill' },
];

const TEMPLATE_OPTIONS = [
	{ label: __('Custom (manual settings)', 'scrollfx-studio'), value: '' },
	...(window.SCFX_TEMPLATES || []).map((t) => ({
		label: t.label,
		value: t.slug,
	})),
];

const COLOR_PALETTE = [
	{ name: __('White', 'scrollfx-studio'), color: '#ffffff' },
	{ name: __('Black', 'scrollfx-studio'), color: '#111111' },
	{ name: __('Cream', 'scrollfx-studio'), color: '#f5efe0' },
	{ name: __('Sky', 'scrollfx-studio'), color: '#7fb4ff' },
	{ name: __('Mint', 'scrollfx-studio'), color: '#7fe0c3' },
	{ name: __('Coral', 'scrollfx-studio'), color: '#ff7f6e' },
	{ name: __('Amber', 'scrollfx-studio'), color: '#ffb84d' },
];

export default function Edit({ attributes, setAttributes }) {
	const sequences = useSelect(
		(select) =>
			select('core').getEntityRecords('postType', 'scfx_sequence', {
				status: 'publish',
				per_page: 100,
			}) || [],
		[]
	);

	const options = sequences.map((sequence) => ({
		label: sequence.title?.rendered || `#${sequence.id}`,
		value: String(sequence.id),
	}));

	const blockProps = useBlockProps();

	return (
		<>
			<InspectorControls>
				<PanelBody title={__('Sequence', 'scrollfx-studio')}>
					<SelectControl
						label={__('Template', 'scrollfx-studio')}
						help={__('Presets fill every setting; your own values always win.', 'scrollfx-studio')}
						value={attributes.template}
						options={TEMPLATE_OPTIONS}
						onChange={(value) => setAttributes({ template: value })}
					/>
					<SelectControl
						label={__('Scroll Sequence', 'scrollfx-studio')}
						value={String(attributes.sequenceId || '')}
						options={[
							{ label: __('— Select a sequence —', 'scrollfx-studio'), value: '' },
							...options,
						]}
						onChange={(value) => setAttributes({ sequenceId: parseInt(value, 10) || 0 })}
					/>
					<Button
						variant="secondary"
						href="/wp-admin/post-new.php?post_type=scfx_sequence"
						target="_blank"
						style={{ width: '100%', justifyContent: 'center' }}
					>
						{__('Create new sequence', 'scrollfx-studio')}
					</Button>
				</PanelBody>

				<PanelBody title={__('Display', 'scrollfx-studio')} initialOpen={false}>
					<RangeControl
						label={__('Hero height', 'scrollfx-studio')}
						help={__('Viewport height of the pinned hero.', 'scrollfx-studio')}
						value={attributes.heightVh}
						onChange={(value) => setAttributes({ heightVh: value })}
						min={40}
						max={100}
					/>
					<RangeControl
						label={__('Scroll length', 'scrollfx-studio')}
						help={__(
							'How many viewport-heights of scrolling the scrub takes.',
							'scrollfx-studio'
						)}
						value={attributes.scrollLength}
						onChange={(value) => setAttributes({ scrollLength: value })}
						min={1}
						max={6}
						step={0.5}
					/>
				</PanelBody>

				<PanelBody title={__('Overlay text', 'scrollfx-studio')} initialOpen={false}>
					<TextControl
						label={__('Kicker (eyebrow line)', 'scrollfx-studio')}
						value={attributes.kicker}
						onChange={(value) => setAttributes({ kicker: value })}
					/>
					<TextControl
						label={__('Heading', 'scrollfx-studio')}
						help={__('Use | to split into an accent-colored second tone.', 'scrollfx-studio')}
						value={attributes.heading}
						onChange={(value) => setAttributes({ heading: value })}
					/>
					<TextControl
						label={__('Subheading', 'scrollfx-studio')}
						value={attributes.subheading}
						onChange={(value) => setAttributes({ subheading: value })}
					/>
					<SelectControl
						label={__('Heading tag', 'scrollfx-studio')}
						value={attributes.headingTag}
						options={['h1', 'h2', 'h3', 'h4'].map((tag) => ({
							label: tag.toUpperCase(),
							value: tag,
						}))}
						onChange={(value) => setAttributes({ headingTag: value })}
					/>
					<SelectControl
						label={__('Text animation', 'scrollfx-studio')}
						value={attributes.textAnimation}
						options={ANIMATION_OPTIONS}
						onChange={(value) => setAttributes({ textAnimation: value })}
					/>
					{'fall' === attributes.textAnimation && (
						<>
							<p>{__('Falling block color', 'scrollfx-studio')}</p>
							<ColorPalette
								colors={COLOR_PALETTE}
								value={attributes.accentColor}
								onChange={(value) => setAttributes({ accentColor: value || '' })}
								clearable
							/>
						</>
					)}
					<SelectControl
						label={__('Horizontal alignment', 'scrollfx-studio')}
						value={attributes.overlayAlign}
						options={ALIGN_OPTIONS}
						onChange={(value) => setAttributes({ overlayAlign: value })}
					/>
					<SelectControl
						label={__('Vertical position', 'scrollfx-studio')}
						value={attributes.overlayVPosition}
						options={V_POSITION_OPTIONS}
						onChange={(value) => setAttributes({ overlayVPosition: value })}
					/>
				</PanelBody>

				<PanelBody title={__('Call to action', 'scrollfx-studio')} initialOpen={false}>
					<TextControl
						label={__('Button text', 'scrollfx-studio')}
						value={attributes.ctaText}
						onChange={(value) => setAttributes({ ctaText: value })}
					/>
					<TextControl
						label={__('Button link', 'scrollfx-studio')}
						type="url"
						placeholder="https://"
						value={attributes.ctaUrl}
						onChange={(value) => setAttributes({ ctaUrl: value })}
					/>
					<SelectControl
						label={__('Button style', 'scrollfx-studio')}
						value={attributes.ctaStyle}
						options={CTA_STYLE_OPTIONS}
						onChange={(value) => setAttributes({ ctaStyle: value })}
					/>
					<ToggleControl
						label={__('Open in new tab', 'scrollfx-studio')}
						checked={attributes.ctaNewTab}
						onChange={(value) => setAttributes({ ctaNewTab: value })}
					/>

					<hr style={{ borderTop: '1px solid rgba(0,0,0,0.1)', margin: '1.5em 0' }} />

					<TextControl
						label={__('Second button text', 'scrollfx-studio')}
						value={attributes.cta2Text}
						onChange={(value) => setAttributes({ cta2Text: value })}
					/>
					<TextControl
						label={__('Second button link', 'scrollfx-studio')}
						type="url"
						placeholder="https://"
						value={attributes.cta2Url}
						onChange={(value) => setAttributes({ cta2Url: value })}
					/>
					<SelectControl
						label={__('Second button style', 'scrollfx-studio')}
						value={attributes.cta2Style}
						options={CTA_STYLE_OPTIONS}
						onChange={(value) => setAttributes({ cta2Style: value })}
					/>
					<ToggleControl
						label={__('Open in new tab', 'scrollfx-studio')}
						checked={attributes.cta2NewTab}
						onChange={(value) => setAttributes({ cta2NewTab: value })}
					/>
				</PanelBody>

				<PanelBody title={__('Typography', 'scrollfx-studio')} initialOpen={false}>
					<SelectControl
						label={__('Font family', 'scrollfx-studio')}
						value={attributes.headingFont}
						options={FONT_OPTIONS}
						onChange={(value) => setAttributes({ headingFont: value })}
					/>
					<SelectControl
						label={__('Font weight', 'scrollfx-studio')}
						value={attributes.headingWeight}
						options={WEIGHT_OPTIONS}
						onChange={(value) => setAttributes({ headingWeight: value })}
					/>
					<RangeControl
						label={__('Heading size (px)', 'scrollfx-studio')}
						help={__('0 uses the theme-responsive default.', 'scrollfx-studio')}
						value={attributes.headingSize}
						onChange={(value) => setAttributes({ headingSize: value })}
						min={0}
						max={200}
						marks={[
							{ value: 0, label: __('Auto', 'scrollfx-studio') },
						]}
					/>
					<RangeControl
						label={__('Subheading size (px)', 'scrollfx-studio')}
						value={attributes.subSize}
						onChange={(value) => setAttributes({ subSize: value })}
						min={0}
						max={80}
					/>
					<RangeControl
						label={__('Letter spacing (em)', 'scrollfx-studio')}
						value={attributes.headingTracking}
						onChange={(value) => setAttributes({ headingTracking: value })}
						min={-0.05}
						max={0.3}
						step={0.01}
					/>
					<ToggleControl
						label={__('Uppercase heading', 'scrollfx-studio')}
						checked={attributes.headingUppercase}
						onChange={(value) => setAttributes({ headingUppercase: value })}
					/>
					<ToggleControl
						label={__('Stronger text shadow', 'scrollfx-studio')}
						help={__('Improves readability over bright footage.', 'scrollfx-studio')}
						checked={attributes.textShadow}
						onChange={(value) => setAttributes({ textShadow: value })}
					/>
					<p>{__('Text color', 'scrollfx-studio')}</p>
					<ColorPalette
						colors={COLOR_PALETTE}
						value={attributes.textColor}
						onChange={(value) => setAttributes({ textColor: value || '' })}
						clearable
					/>
				</PanelBody>

				<PanelBody title={__('Motion', 'scrollfx-studio')} initialOpen={false}>
					<SelectControl
						label={__('Scroll easing', 'scrollfx-studio')}
						help={__('Shapes how frames map to scroll position.', 'scrollfx-studio')}
						value={attributes.easing}
						options={EASING_OPTIONS}
						onChange={(value) => setAttributes({ easing: value })}
					/>
					<ToggleControl
						label={__('Reverse playback', 'scrollfx-studio')}
						help={__('Scrubs from the last frame to the first.', 'scrollfx-studio')}
						checked={attributes.reverse}
						onChange={(value) => setAttributes({ reverse: value })}
					/>
					<RangeControl
						label={__('Mobile frame stride', 'scrollfx-studio')}
						help={__(
							'Loads every Nth frame on phones — 2 halves the download.',
							'scrollfx-studio'
						)}
						value={attributes.mobileStride}
						onChange={(value) => setAttributes({ mobileStride: value })}
						min={1}
						max={3}
						step={1}
						marks={[
							{ value: 1, label: __('All', 'scrollfx-studio') },
							{ value: 2, label: '1/2' },
							{ value: 3, label: '1/3' },
						]}
					/>
				</PanelBody>

				<PanelBody title={__('Mobile', 'scrollfx-studio')} initialOpen={false}>
					<ToggleControl
						label={__('Disable pin on mobile', 'scrollfx-studio')}
						help={__(
							'Shows a static poster below 768px instead of pinning and scrubbing.',
							'scrollfx-studio'
						)}
						checked={attributes.disablePinMobile}
						onChange={(value) => setAttributes({ disablePinMobile: value })}
					/>
					<ToggleControl
						label={__('Zoom in on mobile', 'scrollfx-studio')}
						help={__('Scales the frames 1.3x so subjects read larger on phones.', 'scrollfx-studio')}
						checked={attributes.mobileZoom}
						onChange={(value) => setAttributes({ mobileZoom: value })}
					/>
				</PanelBody>
			</InspectorControls>

			<div {...blockProps}>
				{attributes.sequenceId ? (
					<ServerSideRender
						block="scrollfx-studio/hero"
						attributes={attributes}
					/>
				) : (
					<p style={{ padding: '3rem 1rem', textAlign: 'center', border: '1px dashed currentColor' }}>
						{__('Select a Scroll Sequence to display.', 'scrollfx-studio')}
					</p>
				)}
			</div>
		</>
	);
}
