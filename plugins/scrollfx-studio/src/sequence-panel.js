/**
 * ScrollFX Studio — sequence generation panel.
 *
 * Shown in the block-editor sidebar while editing a Scroll Sequence post.
 * Runs the in-browser extractor against a picked video, uploads each frame
 * sequentially, then finalizes (server verifies, stores meta, publishes).
 */
import { useState } from '@wordpress/element';
import { useSelect } from '@wordpress/data';
import { registerPlugin } from '@wordpress/plugins';
import { Button, RangeControl, SelectControl } from '@wordpress/components';
// WP 7.x moved the media components out of @wordpress/components; their
// canonical home is now @wordpress/block-editor (wp.editor carries
// deprecated shims that warn and are slated for removal).
import { MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

// PluginDocumentSettingPanel moved from @wordpress/edit-post to
// @wordpress/editor in WP 6.5 and was later removed from edit-post.
// Support both locations so the panel works across core versions.
import * as editorPackage from '@wordpress/editor';
import * as editPostPackage from '@wordpress/edit-post';

const PluginDocumentSettingPanel =
	editorPackage.PluginDocumentSettingPanel ||
	editPostPackage.PluginDocumentSettingPanel;

// Degrade to a plain container instead of crashing the whole editor
// (React error #130) if the panel component is ever unavailable.
function FallbackPanel({ title, children }) {
	return (
		<div className="scfx-panel-fallback">
			<p><strong>{title}</strong></p>
			{children}
		</div>
	);
}

if (!PluginDocumentSettingPanel) {
	console.error(
		'[ScrollFX Studio] PluginDocumentSettingPanel not found in wp.editor or wp.editPost — using fallback container.'
	);
}

const PanelComponent = PluginDocumentSettingPanel || FallbackPanel;
const hasRealPanel = Boolean(PluginDocumentSettingPanel);

const NAMESPACE = 'scrollfx-studio/v1';

function formatBytes(bytes) {
	if (!bytes) {
		return '—';
	}
	const mb = bytes / (1024 * 1024);
	return mb >= 1 ? `${mb.toFixed(1)} MB` : `${Math.round(bytes / 1024)} KB`;
}

function SequencePanel() {
	const { postId, postType, postTitle, meta } = useSelect((select) => {
		const store = select('core/editor');
		return {
			postId: store.getCurrentPostId(),
			postType: store.getCurrentPostType(),
			postTitle: store.getEditedPostAttribute('title'),
			meta: store.getEditedPostAttribute('meta') || {},
		};
	}, []);

	const [videoFile, setVideoFile] = useState(null);
	const [frameCount, setFrameCount] = useState(60);
	const [targetWidth, setTargetWidth] = useState(1280);
	const [quality, setQuality] = useState(82);
	const [phase, setPhase] = useState('');
	const [progress, setProgress] = useState(null);
	const [error, setError] = useState('');
	const [result, setResult] = useState(null);

	if ('scfx_sequence' !== postType) {
		return null;
	}

	const existingFrames = parseInt(meta._scfx_frame_count, 10) || 0;
	const busy = '' !== phase;

	async function generate() {
		setError('');
		setResult(null);

		try {
			setPhase(__('Extracting frames…', 'scrollfx-studio'));
			setProgress(0);

			// MediaUpload's onSelect yields a media-library object ({ id, url,
			// filename, … }); the extractor accepts its URL directly. A raw
			// File (no .url) is passed as-is for object-URL handling.
			const extracted = await window.SCFX_Extractor.extract(
				videoFile.url || videoFile,
				{ frameCount, targetWidth, quality },
				{
					onPhase: (label) => setPhase(label),
					onProgress: (done, total) => setProgress(Math.round((done / total) * 100)),
					shouldCancel: () => false,
				}
			);

			setPhase(__('Uploading frames…', 'scrollfx-studio'));

			for (const frame of extracted.frames) {
				await apiFetch({
					path: `${NAMESPACE}/sequences/${postId}/frame?index=${frame.index}`,
					method: 'POST',
					body: frame.blob,
					headers: { 'Content-Type': 'application/octet-stream' },
				});
				setProgress(Math.round((frame.index / extracted.frames.length) * 100));
			}

			setPhase(__('Finalizing…', 'scrollfx-studio'));

			const summary = await apiFetch({
				path: `${NAMESPACE}/sequences/${postId}/finalize`,
				method: 'POST',
				data: {
					frame_count: extracted.frames.length,
					width: extracted.width,
					height: extracted.height,
				},
			});

			setResult(summary);
			setPhase('');
			setVideoFile(null);
		} catch (e) {
			setError('cancelled' === e.message ? __('Cancelled.', 'scrollfx-studio') : e.message);
			setPhase('');
		}
	}

	return (
		<PanelComponent
			title={__('ScrollFX Frames', 'scrollfx-studio')}
			{...(hasRealPanel ? { icon: 'images-alt2', name: 'scfx-sequence-panel' } : {})}
		>
			{existingFrames > 0 && !result && (
				<p className="scfx-panel-summary">
					{`${existingFrames} frames · ${formatBytes(parseInt(meta._scfx_total_bytes, 10))}`}
					<br />
					{__('Generating again replaces these frames.', 'scrollfx-studio')}
				</p>
			)}

			{result && (
				<p className="scfx-panel-summary">
					<strong>{__('Sequence published.', 'scrollfx-studio')}</strong>
					<br />
					{`${result.frame_count} frames · ${result.width}×${result.height} · ${formatBytes(result.total_bytes)}`}
					{result.total_bytes > 5 * 1024 * 1024 && (
						<>
							<br />
							{__('Warning: above the ~5 MB performance budget.', 'scrollfx-studio')}
						</>
					)}
				</p>
			)}

			<MediaUploadCheck>
				<MediaUpload
					onSelect={(media) => setVideoFile(media)}
					allowedTypes={['video']}
					value={videoFile ? videoFile.id : 0}
					render={({ open }) => (
						<Button variant="secondary" onClick={open} disabled={busy}>
							{videoFile ? __('Choose different video', 'scrollfx-studio') : __('Choose source video', 'scrollfx-studio')}
						</Button>
					)}
				/>
			</MediaUploadCheck>

			{videoFile && (
				<p className="scfx-panel-file">{videoFile.filename}</p>
			)}

			<RangeControl
				label={__('Frame count', 'scrollfx-studio')}
				help={__(
					'More frames = smoother scrub but larger download. 40–80 suits most heroes.',
					'scrollfx-studio'
				)}
				value={frameCount}
				onChange={setFrameCount}
				min={20}
				max={120}
				step={5}
				disabled={busy}
			/>

			<SelectControl
				label={__('Output width', 'scrollfx-studio')}
				value={targetWidth}
				options={[
					{ label: '1280 px', value: 1280 },
					{ label: '1600 px', value: 1600 },
				]}
				onChange={(value) => setTargetWidth(parseInt(value, 10))}
				disabled={busy}
			/>

			<RangeControl
				label={__('WebP quality', 'scrollfx-studio')}
				value={quality}
				onChange={setQuality}
				min={60}
				max={95}
				disabled={busy}
			/>

			<Button
				variant="primary"
				onClick={generate}
				disabled={busy || !videoFile}
				style={{ width: '100%', justifyContent: 'center' }}
			>
				{existingFrames > 0 ? __('Regenerate frames', 'scrollfx-studio') : __('Generate frames', 'scrollfx-studio')}
			</Button>

			{busy && (
				<div className="scfx-panel-progress">
					<div
						className="scfx-panel-progress__bar"
						style={{ width: `${progress || 2}%` }}
					/>
				</div>
			)}

			{busy && <p className="scfx-panel-phase">{phase}</p>}

			{error && <p className="scfx-panel-error">{error}</p>}
		</PanelComponent>
	);
}

registerPlugin('scfx-sequence-panel', { render: SequencePanel });
