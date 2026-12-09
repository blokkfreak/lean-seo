/**
 * Lean SEO – Gutenberg-Editor-Integration.
 * Registriert das Dokument-Panel in der rechten Editor-Seitenleiste (ohne Build-Tools).
 */
(function () {
	'use strict';

	if (typeof window.wp === 'undefined' || !wp.plugins || (!wp.editor && !wp.editPost) || !wp.element) {
		return;
	}

	const el = wp.element.createElement;
	const { registerPlugin } = wp.plugins;
	const PluginDocumentSettingPanel = (wp.editor && wp.editor.PluginDocumentSettingPanel) || (wp.editPost && wp.editPost.PluginDocumentSettingPanel);
	if (!PluginDocumentSettingPanel) {
		return;
	}
	const { TextControl, TextareaControl, CheckboxControl } = wp.components;
	const { useSelect, useDispatch } = wp.data;

	// Lean-SEO-Icon (Dunkelgrün #0B5A34 + Akzentpunkt #914C3B)
	const LeanSeoIcon = el('svg', {
		width: 20,
		height: 20,
		viewBox: '0 0 24 24',
		fill: 'none',
		xmlns: 'http://www.w3.org/2000/svg'
	}, [
		el('rect', { key: 'bg', width: 24, height: 24, rx: 5, fill: '#0B5A34' }),
		el('text', {
			key: 'txt',
			x: 6,
			y: 17,
			fill: '#F2F6F4',
			fontSize: '13',
			fontWeight: 'bold',
			fontFamily: 'monospace'
		}, 'S'),
		el('circle', { key: 'dot', cx: 18, cy: 7, r: 3, fill: '#914C3B' })
	]);

	// SEO-Eingabefelder im Editor-Panel
	function LeanSeoFields() {
		const meta = useSelect(function (select) {
			const editor = select('core/editor');
			return editor ? (editor.getEditedPostAttribute('meta') || {}) : {};
		}, []);

		const { editPost } = useDispatch('core/editor');

		const postTitle = useSelect(function (select) {
			const editor = select('core/editor');
			return editor ? (editor.getEditedPostAttribute('title') || '') : '';
		}, []);

		const postContent = useSelect(function (select) {
			const editor = select('core/editor');
			return editor ? (editor.getEditedPostContent() || '') : '';
		}, []);

		const postSlug = useSelect(function (select) {
			const editor = select('core/editor');
			return editor ? (editor.getEditedPostAttribute('slug') || '') : '';
		}, []);

		function updateMeta(key, value) {
			const update = {};
			update[key] = value;
			editPost({ meta: update });
		}

		const focusKw = (meta._lean_seo_focus_keyword || '').trim().toLowerCase();
		const title   = meta._lean_seo_title || '';
		const desc    = meta._lean_seo_description || '';
		const noindex = Boolean(meta._lean_seo_noindex);

		const titleLength = title.length;
		const descLength  = desc.length;

		// Onpage-Checkliste berechnen
		const effectiveTitle = title || postTitle;
		const plainText = postContent.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
		const words = plainText ? plainText.split(/\s+/).filter(Boolean) : [];
		const wordCount = words.length;
		const first100 = words.slice(0, 100).join(' ').toLowerCase();

		const hasKw = focusKw.length > 0;
		const kwInTitle = hasKw && effectiveTitle.toLowerCase().includes(focusKw);
		const kwInDesc = hasKw && desc.toLowerCase().includes(focusKw);
		const kwSlugNormalized = focusKw.replace(/\s+/g, '-');
		const kwInSlug = hasKw && (postSlug.toLowerCase().includes(kwSlugNormalized) || postSlug.toLowerCase().includes(focusKw));
		const kwInH1 = hasKw && postTitle.toLowerCase().includes(focusKw);
		const kwInIntro = hasKw && first100.includes(focusKw);
		const lengthOk = wordCount >= 300;
		const hasImgAlt = postContent.includes('<img') && postContent.includes('alt=');

		const checklist = [
			{ label: 'Fokus-Keyword definiert', ok: hasKw },
			{ label: 'Fokus-Keyword im SEO-Titel', ok: kwInTitle },
			{ label: 'Fokus-Keyword in der Beschreibung', ok: kwInDesc },
			{ label: 'Fokus-Keyword im Slug', ok: kwInSlug },
			{ label: 'Fokus-Keyword in H1', ok: kwInH1 },
			{ label: 'In ersten 100 Wörtern', ok: kwInIntro },
			{ label: 'Textlänge: ' + wordCount + ' / 300 Wörter', ok: lengthOk },
			{ label: 'Bilder mit Alt-Text', ok: hasImgAlt }
		];

		const passedCount = checklist.filter(function (c) { return c.ok; }).length;

		return el('div', { className: 'lean-seo-gutenberg-panel' }, [
			el(TextControl, {
				key: 'kw',
				label: 'Fokus-Keyword',
				value: meta._lean_seo_focus_keyword || '',
				placeholder: 'z. B. Ferienwohnung München',
				help: 'Das primäre Suchwort für diese Seite.',
				onChange: function (val) {
					updateMeta('_lean_seo_focus_keyword', val);
				}
			}),
			el(TextControl, {
				key: 'title',
				label: 'SEO-Titel (Title Tag)',
				value: title,
				placeholder: 'Leer lassen für Standard (%title% %sep% %sitename%)',
				help: titleLength + ' / 60 Zeichen ' + (titleLength > 60 ? '(Überlänge!)' : '(Ziel: 40–60)'),
				onChange: function (val) {
					updateMeta('_lean_seo_title', val);
				}
			}),
			el(TextareaControl, {
				key: 'desc',
				label: 'Meta-Beschreibung',
				value: desc,
				rows: 3,
				placeholder: 'Meta-Beschreibung für Google eintragen...',
				help: descLength + ' / 155 Zeichen ' + (descLength > 155 ? '(Überlänge!)' : '(Ziel: 120–155)'),
				onChange: function (val) {
					updateMeta('_lean_seo_description', val);
				}
			}),
			el(CheckboxControl, {
				key: 'noindex',
				label: 'noindex',
				checked: noindex,
				help: 'Suchmaschinen anweisen, diese Seite nicht in den Ergebnissen anzuzeigen.',
				onChange: function (val) {
					updateMeta('_lean_seo_noindex', val);
				}
			}),

			// Kompakte Checkliste in der Gutenberg-Seitenleiste
			el('div', {
				key: 'chk-box',
				style: {
					marginTop: '16px',
					padding: '12px',
					background: '#F2F6F4',
					borderRadius: '4px',
					border: '1px solid #dbe7e1'
				}
			}, [
				el('div', {
					key: 'chk-header',
					style: {
						display: 'flex',
						justifyContent: 'space-between',
						alignItems: 'center',
						marginBottom: '8px',
						fontWeight: 'bold',
						fontSize: '11px',
						color: '#0B5A34'
					}
				}, [
					el('span', { key: 'h-title' }, 'Onpage-Checkliste'),
					el('span', {
						key: 'h-score',
						style: {
							background: passedCount >= 6 ? '#0B5A34' : '#914C3B',
							color: '#fff',
							padding: '1px 6px',
							borderRadius: '10px',
							fontSize: '10px'
						}
					}, passedCount + ' / 8')
				]),
				el('ul', {
					key: 'chk-list',
					style: { margin: 0, padding: 0, listStyle: 'none', fontSize: '11px' }
				}, checklist.map(function (item, idx) {
					return el('li', {
						key: 'c-' + idx,
						style: {
							display: 'flex',
							alignItems: 'center',
							gap: '6px',
							marginBottom: '4px',
							color: item.ok ? '#0B5A34' : '#5e6b65',
							fontWeight: item.ok ? '500' : 'normal'
						}
					}, [
						el('span', {
							key: 'ico',
							style: {
								display: 'inline-flex',
								alignItems: 'center',
								justifyContent: 'center',
								width: '13px',
								height: '13px',
								borderRadius: '50%',
								fontSize: '8px',
								fontWeight: 'bold',
								background: item.ok ? '#F2F6F4' : '#faebe7',
								border: '1px solid ' + (item.ok ? '#c2d9cc' : '#edd1c9'),
								color: item.ok ? '#0B5A34' : '#914C3B'
							}
						}, item.ok ? '✓' : '✕'),
						el('span', { key: 'lbl' }, item.label)
					]);
				}))
			])
		]);
	}

	// Dokument-Panel in der rechten Editor-Seitenleiste
	function LeanSeoDocumentPanel() {
		return el(PluginDocumentSettingPanel, {
			name: 'lean-seo-doc-panel',
			title: 'Lean SEO Optimierung',
			icon: LeanSeoIcon
		}, el(LeanSeoFields));
	}

	// Panel im Gutenberg-Editor registrieren
	registerPlugin('lean-seo-doc-panel', {
		render: LeanSeoDocumentPanel,
		icon: LeanSeoIcon
	});

})();
