/**
 * ScrollFX Studio — dashboard React app.
 * Mounted on the scfx-dashboard admin screen; talks to the REST API with
 * the localized nonce. Views: Library, New Sequence, Templates, Settings.
 */
import { useState, useEffect } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

const D = window.SCFXD || {};
const T = D.i18n || {};
const NS = 'scrollfx-studio/v1';

function formatBytes(bytes) {
	if (!bytes) {
		return '—';
	}
	const mb = bytes / (1024 * 1024);
	return mb >= 1 ? `${mb.toFixed(1)} MB` : `${Math.round(bytes / 1024)} KB`;
}

async function fetchSequences() {
	try {
		return await apiFetch({ path: `${NS}/sequences?status=any&per_page=100` });
	} catch (e) {
		throw e;
	}
}

/* ---------- Library ---------- */

function Library({ goNew }) {
	const [items, setItems] = useState(null);
	const [error, setError] = useState('');
	const [copiedId, setCopiedId] = useState(0);

	useEffect(() => {
		fetchSequences()
			.then(setItems)
			.catch((e) => setError(e.message || String(e)));
	}, []);

	async function remove(id) {
		if (!window.confirm(`Delete this sequence? Its frame files are removed too.`)) {
			return;
		}
		try {
			await apiFetch({ path: `${NS}/sequences/${id}`, method: 'DELETE' });
			setItems((list) => list.filter((s) => s.id !== id));
		} catch (e) {
			window.alert(e.message || String(e));
		}
	}

	function copyShortcode(id) {
		copyToClipboard(`[scrollfx_hero id="${id}"]`).then((ok) => {
			if (!ok) {
				return;
			}
			setCopiedId(id);
			setTimeout(() => setCopiedId(0), 1600);
		});
	}

	/* At-a-glance stats, derived from the fetched list so they stay
	   accurate after deletes (Elementor Home / emcp dashboard style). */
	const live = items ? items.filter((s) => s.status === 'publish') : [];
	const totalFrames = items
		? items.reduce((n, s) => n + (s.frame_count || 0), 0)
		: 0;
	const totalBytes = items
		? items.reduce((n, s) => n + (s.total_bytes || 0), 0)
		: 0;
	const warnBytes = (D.settings?.warn_mb || 5) * 1024 * 1024;
	const overBytes = (D.settings?.over_mb || 10) * 1024 * 1024;
	const overCount = live.filter((s) => s.total_bytes > overBytes).length;
	const heavyCount = live.filter(
		(s) => s.total_bytes > warnBytes && s.total_bytes <= overBytes)
		.length;

	return (
		<>
			<h1 className="scfxd-h1">{T.library || 'Library'}</h1>
			<p className="scfxd-sub">{error ? '' : items ? '' : 'Loading sequences…'}</p>

			{items && items.length > 0 && (
				<div className="scfxd-stats">
					<div className="scfxd-stat">
						<span className="scfxd-stat-num">{items.length}</span>
						<span className="scfxd-stat-label">
							{live.length === items.length
								? 'Sequences'
								: `Sequences · ${live.length} live`}
						</span>
					</div>
					<div className="scfxd-stat">
						<span className="scfxd-stat-num">{totalFrames}</span>
						<span className="scfxd-stat-label">Frames</span>
					</div>
					<div className="scfxd-stat">
						<span className="scfxd-stat-num">{formatBytes(totalBytes)}</span>
						<span className="scfxd-stat-label">Frame storage</span>
					</div>
					<div
						className={
							'scfxd-stat' + (overCount > 0 ? ' is-over' : heavyCount > 0 ? ' is-warn' : '')
						}
					>
						<span className="scfxd-stat-num">
							{overCount > 0 ? overCount : heavyCount > 0 ? heavyCount : '✓'}
						</span>
						<span className="scfxd-stat-label">
							{overCount > 0
								? 'over budget'
								: heavyCount > 0
								? 'heavy sequences'
								: 'within budget'}
						</span>
					</div>
				</div>
			)}

			{error && (
				<div className="scfxd-empty" style={{ color: '#ff8f7f' }}>
					Failed to load sequences: {error}
				</div>
			)}

			{items && items.length === 0 && (
				<div className="scfxd-empty">
					<p>No sequences yet.</p>
					<div className="scfxd-actions" style={{ justifyContent: 'center' }}>
						<button className="scfxd-btn scfxd-btn--primary" onClick={goNew}>
							Create your first sequence
						</button>
					</div>
				</div>
			)}

			{items && items.length > 0 && (
				<div className="scfxd-grid">
					{items.map((s) => {
						const over5 = s.total_bytes > 5 * 1024 * 1024;
						const over10 = s.total_bytes > 10 * 1024 * 1024;
						const badgeClass =
							s.status !== 'publish' ? ' is-draft' : over10 ? ' is-over' : '';
						const badgeText =
							s.status !== 'publish'
								? 'Draft'
								: over10
								? 'Over budget'
								: over5
								? 'Heavy'
								: '';
						return (
							<article className="scfxd-card" key={s.id}>
								<div className="scfxd-thumb">
									{s.frame_count > 0 ? (
										<img
											src={`${s.base_url}001.${s.frame_ext}`}
											alt=""
											loading="lazy"
										/>
									) : (
										'🎞'
									)}
									{badgeText && (
										<span className={`scfxd-badge${badgeClass}`}>{badgeText}</span>
									)}
								</div>
								<div className="scfxd-body">
									<h3 className="scfxd-title">{s.title || `#${s.id}`}</h3>
									<div className="scfxd-meta">
										<span>{s.frame_count} frames</span>
										<span>·</span>
										<span>{formatBytes(s.total_bytes)}</span>
										{s.width > 0 && (
											<>
												<span>·</span>
												<span>
													{s.width}×{s.height}
												</span>
											</>
										)}
									</div>
								</div>
								<div className="scfxd-card-actions">
								<a
									className="scfxd-btn scfxd-btn--ghost"
									href={`#/edit/${s.id}`}
								>
										Edit
									</a>
									<button
										className="scfxd-btn scfxd-btn--ghost"
										onClick={() => copyShortcode(s.id)}
									>
										{copiedId === s.id ? '✓ Copied' : 'Copy shortcode'}
									</button>
									<button
										className="scfxd-btn scfxd-btn--danger"
										onClick={() => remove(s.id)}
									>
										Delete
									</button>
								</div>
							</article>
						);
					})}
				</div>
			)}
		</>
	);
}

/* Clipboard works on https/localhost; http://speedline.local needs the
   legacy execCommand path, so always provide it. */
function legacyCopy(text) {
	const ta = document.createElement('textarea');
	ta.value = text;
	ta.style.position = 'fixed';
	ta.style.opacity = '0';
	document.body.appendChild(ta);
	ta.select();
	let ok = false;
	try {
		ok = document.execCommand('copy');
	} catch (e) {
		ok = false;
	}
	document.body.removeChild(ta);
	return ok;
}

function copyToClipboard(text) {
	if (navigator.clipboard?.writeText) {
		return navigator.clipboard
			.writeText(text)
			.then(() => true)
			.catch(() => legacyCopy(text));
	}
	return Promise.resolve(legacyCopy(text));
}

/* ---------- Edit Sequence ---------- */

function EditSequence({ seqId, goLibrary }) {
	const [seq, setSeq] = useState(null);
	const [title, setTitle] = useState('');
	const [status, setStatus] = useState('publish');
	const [saving, setSaving] = useState(false);
	const [msg, setMsg] = useState('');

	useEffect(() => {
		if (!seqId) return;
		setMsg('Loading…');
		apiFetch({ path: `/${NS}/sequences/${seqId}` })
			.then((data) => {
				setSeq(data);
				setTitle(data.title || '');
				setStatus(data.status || 'publish');
				setMsg('');
			})
			.catch((e) => setMsg('Failed to load sequence: ' + (e.message || e)));
	}, [seqId]);

	function save() {
		setSaving(true);
		setMsg('');
		apiFetch({
			path: `/${NS}/sequences/${seqId}`,
			method: 'POST',
			data: { title, status },
		})
			.then((data) => {
				setSeq(data);
				setSaving(false);
				setMsg('Saved.');
			})
			.catch((e) => {
				setSaving(false);
				setMsg('Save failed: ' + (e.message || e));
			});
	}

	if (!seqId) return <p>Invalid sequence.</p>;

	return (
		<>
			<h1 className="scfxd-h1">{T.editSequence || 'Edit Sequence'}</h1>
			<p className="scfxd-sub">
				<a href="#/library" className="scfxd-link">
					← Back to Library
				</a>
			</p>

			{msg && (
				<div className={'scfxd-notice' + (msg.includes('ailed') ? ' is-error' : '')}>
					{msg}
				</div>
			)}

			{seq && (
				<div className="scfxd-edit-grid">
					<div className="scfxd-edit-form">
						<div className="scfxd-field">
							<label className="scfxd-label">Title</label>
							<input
								className="scfxd-input"
								value={title}
								onChange={(e) => setTitle(e.target.value)}
							/>
						</div>

						<div className="scfxd-field">
							<label className="scfxd-label">Status</label>
							<select
								className="scfxd-input"
								value={status}
								onChange={(e) => setStatus(e.target.value)}
							>
								<option value="publish">Published</option>
								<option value="draft">Draft</option>
							</select>
						</div>

						<div className="scfxd-field">
							<label className="scfxd-label">Shortcode</label>
							<code className="scfxd-code">
								[scrollfx_hero id="{seqId}"]
							</code>
						</div>

						<div className="scfxd-field">
							<label className="scfxd-label">Created</label>
							<span className="scfxd-readonly">
								{seq.created_at
									? new Date(seq.created_at).toLocaleString()
									: '—'}
							</span>
						</div>

						<button
							className="scfxd-btn scfxd-btn--primary"
							onClick={save}
							disabled={saving}
						>
							{saving ? 'Saving…' : 'Save changes'}
						</button>
					</div>

					<div className="scfxd-edit-preview">
						{seq.poster_url && (
							<img
								className="scfxd-edit-poster"
								src={seq.poster_url}
								alt="Sequence poster"
							/>
						)}
						<div className="scfxd-edit-meta">
							<div className="scfxd-meta-row">
								<span className="scfxd-meta-label">Frames</span>
								<span className="scfxd-meta-value">{seq.frame_count}</span>
							</div>
							<div className="scfxd-meta-row">
								<span className="scfxd-meta-label">Dimensions</span>
								<span className="scfxd-meta-value">
									{seq.width}×{seq.height}
								</span>
							</div>
							<div className="scfxd-meta-row">
								<span className="scfxd-meta-label">Storage</span>
								<span className="scfxd-meta-value">
									{formatBytes(seq.total_bytes)}
								</span>
							</div>
						</div>
					</div>
				</div>
			)}
		</>
	);
}

/* ---------- Templates ---------- */

function Templates() {
	const templates = Object.entries(D.templates || {});
	const [copied, setCopied] = useState('');

	function copySnippet(slug) {
		copyToClipboard(`[scrollfx_hero template="${slug}" id="YOUR_SEQUENCE_ID"]`).then(
			(ok) => {
				setCopied(ok ? slug : 'failed');
				setTimeout(() => setCopied(''), 1800);
			}
		);
	}

	function previewStyle(t) {
		const a = t.args || {};
		return {
			background:
				a.text_color === '#2b2b2b' || a.scrim === 0 ? '#e9e4da' : '#15181f',
			color: a.text_color === '#2b2b2b' ? '#2b2b2b' : '#ffffff',
		};
	}

	return (
		<>
			<h1 className="scfxd-h1">{T.templates || 'Templates'}</h1>
			<p className="scfxd-sub">
				Pick a preset when adding a hero block — your own settings always win.
				Copy a shortcode snippet to use one right away (replace the ID).
			</p>

			<div className="scfxd-guide">
				<strong>On this page:</strong>
				<span>
					1. Preview a style below → 2. Hit <em>Copy shortcode</em> → 3. Paste
					it into any page, replacing <code>YOUR_SEQUENCE_ID</code> with your
					sequence ID (shown in Library card actions as Copy shortcode). In the
					block editor you can simply choose the template from the sidebar
					instead.
				</span>
			</div>

			<div className="scfxd-grid">
				{templates.map(([slug, t]) => (
					<article className="scfxd-card" key={slug}>
						<div className="scfxd-tpl-preview" style={previewStyle(t)}>
							<p
								className="scfxd-tpl-heading"
								style={{
									fontSize: (t.args?.heading_size_unit || 'px') === 'vw' ? 26 : 22,
									fontWeight: parseInt(t.args?.heading_weight || '700', 10),
									textTransform: t.args?.heading_uppercase ? 'uppercase' : 'none',
									letterSpacing: `${t.args?.heading_tracking || 0}em`,
								}}
							>
								Aa
							</p>
						</div>
						<div className="scfxd-body">
							<h3 className="scfxd-title">{t.label}</h3>
							<div className="scfxd-meta">{t.description}</div>
						</div>
						<button
							className={
								'scfxd-btn scfxd-btn--ghost scfx-cta-copy' +
								(copied === slug ? ' is-copied' : '')
							}
							onClick={() => copySnippet(slug)}
						>
							{copied === slug
								? '✓ Copied — paste anywhere'
								: copied === 'failed'
								? 'Copy failed — select & Ctrl+C'
								: 'Copy shortcode'}
						</button>
					</article>
				))}
			</div>
		</>
	);
}

/* ---------- New Sequence (video → frames converter) ---------- */

function NewSequence({ goLibrary }) {
	const defaults = D.settings || {};
	const [title, setTitle] = useState('');
	const [file, setFile] = useState(null);
	const [frameCount, setFrameCount] = useState(defaults.default_frames || 60);
	const [width, setWidth] = useState(defaults.default_width || 1280);
	const [quality, setQuality] = useState(defaults.default_quality || 82);
	const [phase, setPhase] = useState('');
	const [progress, setProgress] = useState(0);
	const [error, setError] = useState('');
	const [done, setDone] = useState(null);
	const busy = phase !== '';

	async function generate() {
		setError('');
		setDone(null);

		try {
			setPhase('Creating sequence…');
			const seq = await apiFetch({
				path: `${NS}/sequences`,
				method: 'POST',
				data: { title },
			});

			setPhase('Extracting frames…');
			setProgress(2);

			const extracted = await window.SCFX_Extractor.extract(
				file,
				{ frameCount, targetWidth: width, quality },
				{
					onPhase: (label) => setPhase(label),
					onProgress: (done_, total) =>
						setProgress(Math.round((done_ / total) * 100)),
					shouldCancel: () => false,
				}
			);

			setPhase('Uploading frames…');

			for (const frame of extracted.frames) {
				await apiFetch({
					path: `${NS}/sequences/${seq.id}/frame?index=${frame.index}`,
					method: 'POST',
					body: frame.blob,
					headers: { 'Content-Type': 'application/octet-stream' },
				});
			}

			setPhase('Finalizing…');
			const summary = await apiFetch({
				path: `${NS}/sequences/${seq.id}/finalize`,
				method: 'POST',
				data: {
					frame_count: extracted.frames.length,
					width: extracted.width,
					height: extracted.height,
				},
			});

			setDone(summary);
			setPhase('');
		} catch (e) {
			setError(e.message || String(e));
			setPhase('');
		}
	}

	if (done) {
		return (
			<>
				<h1 className="scfxd-h1">Sequence ready</h1>
				<p className="scfxd-sub">
					{done.frame_count} frames · {done.width}×{done.height} ·{' '}
					{formatBytes(done.total_bytes)}
					{done.total_bytes > 5 * 1024 * 1024
						? ' — above the ~5 MB performance budget.'
						: ''}
				</p>
				<div className="scfxd-actions">
					<button className="scfxd-btn scfxd-btn--primary" onClick={goLibrary}>
						Back to Library
					</button>
					<a
						className="scfxd-btn scfxd-btn--ghost"
						href={D.promptsUrl}
						target="_blank"
						rel="noreferrer"
					>
						Browse prompts for the next one
					</a>
				</div>
			</>
		);
	}

	return (
		<>
			<h1 className="scfxd-h1">{T.newSequence || 'New Sequence'}</h1>
			<p className="scfxd-sub">
				Pick a short video — frames are extracted in your browser, nothing
				uploads until generation.
			</p>

			<div style={{ maxWidth: 560 }}>
				<label className="scfxd-field-label" htmlFor="scfxd-seq-title">
					Sequence name
				</label>
				<input
					id="scfxd-seq-title"
					type="text"
					className="scfxd-input"
					value={title}
					placeholder="e.g. Hero — summer campaign"
					onChange={(e) => setTitle(e.target.value)}
				/>

				<label className="scfxd-field-label" htmlFor="scfxd-video-file">
					Source video
				</label>
				<input
					id="scfxd-video-file"
					type="file"
					accept="video/*"
					className="scfxd-input"
					onChange={(e) => setFile(e.target.files[0] || null)}
				/>
				{file && (
					<p className="scfxd-meta" style={{ marginTop: 6 }}>
						{file.name} · {formatBytes(file.size)}
						{file.size > 25 * 1024 * 1024 ? ' — large; extraction may take a while.' : ''}
					</p>
				)}

				<div className="scfxd-row3">
					<div>
						<label className="scfxd-field-label" htmlFor="scfxd-frames">
							Frames ({frameCount})
						</label>
						<input
							id="scfxd-frames"
							type="range"
							min="20"
							max="120"
							step="5"
							value={frameCount}
							disabled={busy}
							onChange={(e) => setFrameCount(+e.target.value)}
							style={{ width: '100%' }}
						/>
					</div>
					<div>
						<label className="scfxd-field-label" htmlFor="scfxd-width">
							Width
						</label>
						<select
							id="scfxd-width"
							className="scfxd-input"
							value={width}
							disabled={busy}
							onChange={(e) => setWidth(+e.target.value)}
						>
							<option value={1280}>1280 px</option>
							<option value={1600}>1600 px</option>
						</select>
					</div>
					<div>
						<label className="scfxd-field-label" htmlFor="scfxd-quality">
							Quality ({quality})
						</label>
						<input
							id="scfxd-quality"
							type="range"
							min="60"
							max="95"
							value={quality}
							disabled={busy}
							onChange={(e) => setQuality(+e.target.value)}
							style={{ width: '100%' }}
						/>
					</div>
				</div>

				<div className="scfxd-actions">
					<button
						className="scfxd-btn scfxd-btn--primary"
						onClick={generate}
						disabled={busy || !title.trim() || !file}
					>
						{busy ? 'Working…' : 'Generate frames'}
					</button>
					<a
						className="scfxd-btn scfxd-btn--ghost"
						href={D.promptsUrl}
						target="_blank"
						rel="noreferrer"
					>
						Need a video? Browse prompts
					</a>
				</div>

				{busy && (
					<div style={{ marginTop: 18 }}>
						<div className="scfxd-progress">
							<div
								className="scfxd-progress__bar"
								style={{ width: `${Math.max(progress, 2)}%` }}
							/>
						</div>
						<p className="scfxd-meta" style={{ marginTop: 8 }}>
							{phase} ({progress}%)
						</p>
					</div>
				)}

				{error && (
					<p style={{ color: '#ff8f7f', fontSize: 13.5, marginTop: 14 }}>
						Error: {error}
					</p>
				)}
			</div>
		</>
	);
}

/* ---------- Settings ---------- */

function Settings() {
	const [form, setForm] = useState(null);
	const [saving, setSaving] = useState(false);
	const [saved, setSaved] = useState(false);
	const [error, setError] = useState('');

	useEffect(() => {
		apiFetch({ path: `${NS}/settings` })
			.then(setForm)
			.catch((e) => setError(e.message || String(e)));
	}, []);

	async function save() {
		setSaving(true);
		setSaved(false);
		setError('');
		try {
			const savedForm = await apiFetch({
				path: `${NS}/settings`,
				method: 'POST',
				data: form,
			});
			setForm(savedForm);
			setSaved(true);
			setTimeout(() => setSaved(false), 2000);
		} catch (e) {
			setError(e.message || String(e));
		}
		setSaving(false);
	}

	if (error) {
		return (
			<>
				<h1 className="scfxd-h1">{T.settings || 'Settings'}</h1>
				<p className="scfxd-sub" style={{ color: '#ff8f7f' }}>
					{error} — only administrators can change settings.
				</p>
			</>
		);
	}

	if (!form) {
		return (
			<>
				<h1 className="scfxd-h1">{T.settings || 'Settings'}</h1>
				<p className="scfxd-sub">Loading…</p>
			</>
		);
	}

	function num(key, label, help, min, max) {
		return (
			<>
				<label className="scfxd-field-label" htmlFor={`scfxd-set-${key}`}>
					{label}
				</label>
				<input
					id={`scfxd-set-${key}`}
					type="number"
					className="scfxd-input"
					value={form[key]}
					min={min}
					max={max}
					onChange={(e) => setForm({ ...form, [key]: +e.target.value })}
					style={{ maxWidth: 200 }}
				/>
				{help && <p className="scfxd-meta" style={{ marginTop: 6 }}>{help}</p>}
			</>
		);
	}

	return (
		<>
			<h1 className="scfxd-h1">{T.settings || 'Settings'}</h1>
			<p className="scfxd-sub">
				Library badges and converter defaults read these values.
			</p>

			<div style={{ maxWidth: 560 }}>
				<div className="scfxd-panel">
					{num(
						'warn_mb',
						'Warning budget (MB)',
						'Sequences above this total size get an amber “Heavy” badge.',
						1,
						50
					)}
					{num(
						'over_mb',
						'Over-budget limit (MB)',
						'Above this gets a red “Over budget” badge.',
						2,
						100
					)}
				</div>

				<div className="scfxd-panel">
					{num('default_frames', 'Default frame count', 'New sequences start here.', 20, 120)}
					<label className="scfxd-field-label" htmlFor="scfxd-set-width">
						Default output width
					</label>
					<select
						id="scfxd-set-width"
						className="scfxd-input"
						value={form.default_width}
						onChange={(e) => setForm({ ...form, default_width: +e.target.value })}
						style={{ maxWidth: 200 }}
					>
						<option value={1280}>1280 px</option>
						<option value={1600}>1600 px</option>
					</select>
					{num('default_quality', 'Default WebP quality', '', 60, 95)}
				</div>

				<div className="scfxd-actions">
					<button className="scfxd-btn scfxd-btn--primary" onClick={save} disabled={saving}>
						{saving ? 'Saving…' : 'Save settings'}
					</button>
					{saved && <span style={{ color: 'var(--d-green)', alignSelf: 'center', fontSize: 13.5 }}>✓ Saved</span>}
				</div>
			</div>
		</>
	);
}

/* ---------- Guide ---------- */

function Step({ n, title, children }) {
	return (
		<div className="scfxd-step">
			<span className="scfxd-step-num">{n}</span>
			<div>
				<strong>{title}</strong>
				<p>{children}</p>
			</div>
		</div>
	);
}

function Guide() {
	return (
		<>
			<h1 className="scfxd-h1">How it works</h1>
			<p className="scfxd-sub">
				Four steps from idea to a scroll-scrubbed hero.
			</p>

			<div className="scfxd-panel">
				<Step n="1" title="Get a source video">
					Record one yourself, or open{' '}
					<a href={D.promptsUrl}>Video Prompts</a>, filter by your industry and
					copy a prompt into any AI video generator. Short horizontal clips
					(5–15 seconds) work best.
				</Step>
				<Step n="2" title="Convert it to frames">
					Go to <strong>New Sequence</strong>, name it, choose the video and hit
					Generate. Everything runs in your browser — the video never leaves
					your computer. Watch the size summary against your budget.
				</Step>
				<Step n="3" title="Place the hero">
					In any page: add the <strong>ScrollFX Hero</strong> block and select
					your sequence — or paste{' '}
					<code>[scrollfx_hero id="123"]</code> anywhere shortcodes work, or
					use the widget inside Elementor.
				</Step>
				<Step n="4" title="Style it">
					Pick a <strong>Template</strong> preset as a starting point, then tune
					text animation, typography, CTA buttons, easing and mobile behavior
					in the sidebar. Publish and scroll.
				</Step>
			</div>

			<p className="scfxd-sub" style={{ marginTop: 16 }}>
				Tip: keep finished sequences under your performance budget (see
				Settings) so pages stay fast on phones.
			</p>
		</>
	);
}

/* ---------- Shell ---------- */

const NAV = [
	{ id: 'library', label: T.library || 'Library', icon: '▤' },
	{ id: 'new', label: T.newSequence || 'New Sequence', icon: '＋' },
	{ id: 'templates', label: T.templates || 'Templates', icon: '❏' },
	{ id: 'guide', label: 'Guide', icon: '?' },
	{ id: 'settings', label: T.settings || 'Settings', icon: '⚙' },
];

function currentHash() {
	return (location.hash.replace(/^#\/?/, '') || 'library').split('?')[0];
}

function parseHashView(raw) {
	if (raw.startsWith('edit/')) {
		const id = parseInt(raw.split('/')[1], 10);
		return { view: 'edit', id: isNaN(id) ? 0 : id };
	}
	return { view: raw, id: 0 };
}

export function boot() {
	const mount = document.getElementById('scfx-dashboard');
	if (!mount) {
		return;
	}

	apiFetch.use(apiFetch.createNonceMiddleware(D.restNonce || ''));
	apiFetch.use(apiFetch.createRootURLMiddleware(D.restUrl));

	function App() {
		const [view, setView] = useState(currentHash());

		useEffect(() => {
			const onHash = () => setView(currentHash());
			window.addEventListener('hashchange', onHash);
			return () => window.removeEventListener('hashchange', onHash);
		}, []);

		function go(id) {
			location.hash = `#/${id}`;
			setView(id);
		}

		let content = null;
		const { view: viewId, id: editId } = parseHashView(view);
		switch (viewId) {
			case 'new':
				content = <NewSequence goLibrary={() => go('library')} />;
				break;
			case 'edit':
				content = <EditSequence seqId={editId} goLibrary={() => go('library')} />;
				break;
			case 'templates':
				content = <Templates />;
				break;
			case 'guide':
				content = <Guide />;
				break;
			case 'settings':
				content = <Settings />;
				break;
			default:
				content = <Library goNew={() => go('new')} />;
		}

		return (
			<div className="scfxd-app">
				<aside className="scfxd-side">
					<a className="scfxd-logo" href="#/library">
						<span className="scfxd-logo-mark">S</span>
						ScrollFX Studio
					</a>
					{NAV.map((item) => (
						<button
							key={item.id}
							className={
								'scfxd-nav-item' + (view === item.id ? ' is-active' : '')
							}
							onClick={() => go(item.id)}
						>
							<span className="scfxd-nav-ico">{item.icon}</span>
							{item.label}
						</button>
					))}
					<div className="scfxd-spacer" />
					<a className="scfxd-exit" href="index.php">
						← {T.wpAdmin || 'WP Admin'}
					</a>
				</aside>
				<main className="scfxd-main">{content}</main>
			</div>
		);
	}

	if (window.wp?.element?.createRoot) {
		window.wp.element.createRoot(mount).render(<App />);
	}
}

boot();
