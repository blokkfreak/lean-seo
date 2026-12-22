/**
 * Lean SEO – Admin-JavaScript (Vanilla JS, ohne Build-Schritt).
 */
function leanSeoInitAdmin() {
	// 1. Tab-Umschaltung (nur In-Page-Hash-Tabs in der Beitrags-Metabox)
	const tabLinks = document.querySelectorAll('.lean-seo-metabox-wrapper .lean-seo-tabs a[href^="#"]');
	tabLinks.forEach(link => {
		link.addEventListener('click', function (e) {
			const targetId = this.getAttribute('href');
			if (!targetId || !targetId.startsWith('#')) {
				return;
			}
			e.preventDefault();

			const metabox = this.closest('.lean-seo-metabox-wrapper') || document;

			// Aktiven Tab-Link setzen
			metabox.querySelectorAll('.lean-seo-tabs li').forEach(li => li.classList.remove('active'));
			if (this.parentElement) {
				this.parentElement.classList.add('active');
			}

			// Aktiven Tab-Inhalt anzeigen
			metabox.querySelectorAll('.lean-seo-tab-content').forEach(content => content.classList.remove('active'));
			const targetContent = metabox.querySelector(targetId);
			if (targetContent) {
				targetContent.classList.add('active');
			}
		});
	});

	// 2. Desktop-/Mobil-Umschalter der SERP-Vorschau
	const previewButtons = document.querySelectorAll('.btn-preview-mode');
	const snippetContainer = document.getElementById('lean_seo_google_snippet');

	previewButtons.forEach(btn => {
		btn.addEventListener('click', function () {
			previewButtons.forEach(b => b.classList.remove('active'));
			this.classList.add('active');

			const mode = this.getAttribute('data-mode');
			if (mode === 'mobile') {
				snippetContainer.classList.add('mode-mobile');
			} else {
				snippetContainer.classList.remove('mode-mobile');
			}
		});
	});

	// 3. Pixelbreiten-Messung über HTML5-Canvas
	const canvas = document.createElement('canvas');
	const ctx = canvas.getContext('2d');

	function measureTextPx(text, font) {
		ctx.font = font;
		return Math.round(ctx.measureText(text).width);
	}

	// 4. Titel-Vorschau & Längenmessung
	const titleInput = document.getElementById('lean_seo_title');
	const titlePreview = document.getElementById('lean_preview_title');
	const titleCharCounter = document.getElementById('lean_title_char_counter');
	const titlePixelCounter = document.getElementById('lean_title_pixel_counter');
	const titleProgress = document.getElementById('lean_title_progress');

	function updateTitle() {
		if (!titleInput) return;

		let val = titleInput.value.trim();
		const defaultTitle = titleInput.getAttribute('placeholder') || '';
		const displayText = val || defaultTitle;

		if (titlePreview) {
			titlePreview.textContent = displayText || 'Titel der Seite';
		}

		// Zeichen und Pixel berechnen
		const charCount = val.length;
		const pxWidth = measureTextPx(displayText, '20px arial, sans-serif');

		if (titleCharCounter) {
			titleCharCounter.textContent = `${charCount} / 60 Zeichen`;
		}
		if (titlePixelCounter) {
			titlePixelCounter.textContent = `${pxWidth} / 580 px`;
		}

		// Fortschrittsbalken berechnen
		if (titleProgress) {
			const percent = Math.min(100, Math.round((pxWidth / 580) * 100));
			titleProgress.style.width = percent + '%';

			titleProgress.classList.remove('optimal', 'overlimit');
			if (pxWidth > 580 || charCount > 60) {
				titleProgress.classList.add('overlimit');
			} else if (charCount >= 35 && pxWidth <= 580) {
				titleProgress.classList.add('optimal');
			}
		}
	}

	if (titleInput) {
		titleInput.addEventListener('input', updateTitle);
		updateTitle();
	}

	// 5. Beschreibungs-Vorschau & Längenmessung
	const descInput = document.getElementById('lean_seo_description');
	const descPreview = document.getElementById('lean_preview_desc');
	const descCharCounter = document.getElementById('lean_desc_char_counter');
	const descPixelCounter = document.getElementById('lean_desc_pixel_counter');
	const descProgress = document.getElementById('lean_desc_progress');

	function updateDescription() {
		if (!descInput) return;

		let val = descInput.value.trim();
		const defaultDesc = descInput.getAttribute('placeholder') || '';

		if (descPreview) {
			descPreview.textContent = val || defaultDesc || 'Bitte gib eine Meta-Beschreibung ein...';
		}

		const charCount = val.length;
		const pxWidth = measureTextPx(val, '14px arial, sans-serif');

		if (descCharCounter) {
			descCharCounter.textContent = `${charCount} / 155 Zeichen`;
		}
		if (descPixelCounter) {
			descPixelCounter.textContent = `${pxWidth} / 960 px`;
		}

		// Fortschrittsbalken berechnen
		if (descProgress) {
			const percent = Math.min(100, Math.round((pxWidth / 960) * 100));
			descProgress.style.width = percent + '%';

			descProgress.classList.remove('optimal', 'overlimit');
			if (pxWidth > 960 || charCount > 155) {
				descProgress.classList.add('overlimit');
			} else if (charCount >= 120 && pxWidth <= 960) {
				descProgress.classList.add('optimal');
			}
		}
	}

	if (descInput) {
		descInput.addEventListener('input', updateDescription);
		updateDescription();
	}

	// 6. WordPress-Mediathek-Uploader
	function setupMediaUploader(btnId, removeBtnId, inputUrlId, inputIdId, previewBoxId) {
		const uploadBtn = document.getElementById(btnId);
		const removeBtn = document.getElementById(removeBtnId);
		const inputUrl = document.getElementById(inputUrlId);
		const inputId = document.getElementById(inputIdId);
		const previewBox = document.getElementById(previewBoxId);

		if (!uploadBtn) return;

		uploadBtn.addEventListener('click', function (e) {
			e.preventDefault();

			if (typeof wp === 'undefined' || !wp.media) {
				return;
			}

			const frame = wp.media({
				title: 'Social Sharing Bild auswählen (1200 x 630 px)',
				button: { text: 'Bild verwenden' },
				multiple: false
			});

			frame.on('select', function () {
				const attachment = frame.state().get('selection').first().toJSON();

				if (inputUrl) inputUrl.value = attachment.url;
				if (inputId) inputId.value = attachment.id;

				if (previewBox) {
					const img = document.createElement('img');
					img.src = attachment.url || '';
					img.alt = attachment.alt || '';
					img.style.maxWidth = '280px';
					img.style.height = 'auto';
					img.style.display = 'block';
					img.style.marginBottom = '10px';
					img.style.borderRadius = '4px';
					previewBox.replaceChildren(img);
				}

				if (removeBtn) {
					removeBtn.style.display = 'inline-block';
				}
			});

			frame.open();
		});

		if (removeBtn) {
			removeBtn.addEventListener('click', function (e) {
				e.preventDefault();
				if (inputUrl) inputUrl.value = '';
				if (inputId) inputId.value = '';
				if (previewBox) previewBox.replaceChildren();
				this.style.display = 'none';
			});
		}
	}

	// Einstellungsseite
	setupMediaUploader(
		'lean_seo_upload_btn',
		'lean_seo_remove_img_btn',
		'lean_seo_default_share_image',
		'lean_seo_default_share_image_id',
		'lean_seo_image_preview'
	);

	// Beitrags-Metabox
	setupMediaUploader(
		'lean_seo_upload_og_btn',
		'lean_seo_remove_og_btn',
		'lean_seo_og_image',
		'lean_seo_og_image_id',
		'lean_seo_og_preview'
	);

	// 7. Quick-Edit-Integration in Beitragslisten
	if (typeof inlineEditPost !== 'undefined') {
		const wpInlineEdit = inlineEditPost.edit;
		inlineEditPost.edit = function (id) {
			wpInlineEdit.apply(this, arguments);

			let postId = 0;
			if (typeof id === 'object') {
				postId = parseInt(this.getId(id), 10);
			} else {
				postId = parseInt(id, 10);
			}

			if (postId > 0) {
				const row = document.getElementById('post-' + postId);
				const editRow = document.getElementById('edit-' + postId);

				if (row && editRow) {
					const dataEl = row.querySelector('.lean-seo-quick-data');
					if (dataEl) {
						const title = dataEl.getAttribute('data-title') || '';
						const desc = dataEl.getAttribute('data-desc') || '';
						const focusKw = dataEl.getAttribute('data-focus-kw') || '';
						const noindex = dataEl.getAttribute('data-noindex') === '1';

						const titleField = editRow.querySelector('.lean_quick_title');
						const descField = editRow.querySelector('.lean_quick_desc');
						const kwField = editRow.querySelector('.lean_quick_focus_kw');
						const noindexField = editRow.querySelector('.lean_quick_noindex');

						if (titleField) titleField.value = title;
						if (descField) descField.value = desc;
						if (kwField) kwField.value = focusKw;
						if (noindexField) noindexField.checked = noindex;
					}
				}
			}
		};
	}

	// 8. Live-Onpage-SEO-Checkliste
	function getPostDataForSeo() {
		let postTitle = '';
		let postContent = '';
		let postSlug = '';

		// Gutenberg-Daten-API abfragen
		if (typeof wp !== 'undefined' && wp.data && wp.data.select && wp.data.select('core/editor')) {
			try {
				const editor = wp.data.select('core/editor');
				postTitle = editor.getEditedPostAttribute('title') || '';
				postContent = editor.getEditedPostContent() || '';
				postSlug = editor.getEditedPostAttribute('slug') || '';
			} catch (e) {}
		}

		// Fallback auf Classic-Editor-DOM
		if (!postTitle) {
			const titleEl = document.getElementById('title');
			if (titleEl) postTitle = titleEl.value;
		}

		if (!postContent) {
			if (typeof tinymce !== 'undefined' && tinymce.get('content')) {
				postContent = tinymce.get('content').getContent();
			} else {
				const contentEl = document.getElementById('content');
				if (contentEl) postContent = contentEl.value;
			}
		}

		if (!postSlug) {
			const slugEl = document.getElementById('post_name') || document.getElementById('editable-post-name');
			if (slugEl) {
				postSlug = slugEl.value || slugEl.textContent || '';
			}
		}

		return { postTitle, postContent, postSlug };
	}

	function evaluateChecklist() {
		const kwInput = document.getElementById('lean_seo_focus_keyword');
		if (!kwInput) return;

		const kw = kwInput.value.trim().toLowerCase();
		const titleInput = document.getElementById('lean_seo_title');
		const descInput = document.getElementById('lean_seo_description');

		const { postTitle, postContent, postSlug } = getPostDataForSeo();

		// Effektiver SEO-Titel und Beschreibung
		const seoTitle = (titleInput ? titleInput.value.trim() : '') || postTitle;
		const seoDesc = (descInput ? descInput.value.trim() : '');

		// Inertes HTML-Parsing via DOMParser (verhindert Skript-Ausführung)
		const parser = new DOMParser();
		const parsedDoc = parser.parseFromString(postContent || '', 'text/html');
		const contentContainer = parsedDoc.body;
		const plainText = (contentContainer.textContent || '').trim();
		const words = plainText ? plainText.split(/\s+/).filter(Boolean) : [];
		const wordCount = words.length;

		// Erste 100 Wörter prüfen
		const first100 = words.slice(0, 100).join(' ').toLowerCase();

		// Bilder und Alt-Attribute prüfen
		const imgs = contentContainer.querySelectorAll('img');
		let hasImgWithAlt = false;
		imgs.forEach(img => {
			if (img.getAttribute('alt') && img.getAttribute('alt').trim().length > 0) {
				hasImgWithAlt = true;
			}
		});

		// Prüfregeln
		const hasKw = kw.length > 0;
		const kwInTitle = hasKw && seoTitle.toLowerCase().includes(kw);
		const kwInDesc = hasKw && seoDesc.toLowerCase().includes(kw);
		const kwSlugNormalized = kw.replace(/\s+/g, '-');
		const kwInSlug = hasKw && (postSlug.toLowerCase().includes(kwSlugNormalized) || postSlug.toLowerCase().includes(kw));
		const kwInH1 = hasKw && postTitle.toLowerCase().includes(kw);
		const kwInIntro = hasKw && first100.includes(kw);
		const lengthOk = wordCount >= 300;
		const imgAltOk = hasImgWithAlt || (imgs.length > 0 && imgs[0].hasAttribute('alt'));

		// UI-Elemente aktualisieren
		function setItemStatus(id, isOk) {
			const el = document.getElementById(id);
			if (!el) return;
			const icon = el.querySelector('.lean-status-icon');
			if (isOk) {
				el.classList.add('ok');
				el.classList.remove('fail');
				if (icon) {
					icon.textContent = '✓';
					icon.className = 'lean-status-icon check';
				}
			} else {
				el.classList.add('fail');
				el.classList.remove('ok');
				if (icon) {
					icon.textContent = '✕';
					icon.className = 'lean-status-icon cross';
				}
			}
		}

		setItemStatus('lean_chk_has_kw', hasKw);
		setItemStatus('lean_chk_kw_in_title', kwInTitle);
		setItemStatus('lean_chk_kw_in_desc', kwInDesc);
		setItemStatus('lean_chk_kw_in_slug', kwInSlug);
		setItemStatus('lean_chk_kw_in_h1', kwInH1);
		setItemStatus('lean_chk_kw_in_intro', kwInIntro);
		setItemStatus('lean_chk_content_length', lengthOk);
		setItemStatus('lean_chk_has_image_alt', imgAltOk);

		// Wortanzahl-Label aktualisieren
		const lengthLabel = document.getElementById('lean_chk_content_length_label');
		if (lengthLabel) {
			lengthLabel.textContent = `Textlänge: mind. 300 Wörter (aktuell: ${wordCount})`;
		}

		// Gesamtpunktzahl berechnen
		const checks = [hasKw, kwInTitle, kwInDesc, kwInSlug, kwInH1, kwInIntro, lengthOk, imgAltOk];
		const passed = checks.filter(Boolean).length;
		const total = checks.length;
		const percent = Math.round((passed / total) * 100);

		const scorePill = document.getElementById('lean_checklist_score_pill');
		if (scorePill) {
			scorePill.textContent = `${passed} / ${total} Kriterien`;
		}

		const scoreFill = document.getElementById('lean_checklist_score_fill');
		if (scoreFill) {
			scoreFill.style.width = percent + '%';
			if (passed >= 6) {
				scoreFill.classList.add('optimal');
			} else {
				scoreFill.classList.remove('optimal');
			}
		}

		// Barrierefreiheits-Checkliste mit auswerten
		evaluateA11yChecklist(postTitle, postContent, contentContainer);
	}

	function evaluateA11yChecklist(postTitle, postContent, tempDiv) {
		const a11yCard = document.getElementById('lean_a11y_checklist_card');
		if (!a11yCard || !tempDiv) return;

		// 1. Genau eine H1 prüfen
		const contentH1s = tempDiv.querySelectorAll('h1').length;
		const hasTitle = (postTitle && postTitle.trim().length > 0);
		let h1Ok = true;
		let h1LabelText = 'Genau eine Hauptüberschrift (H1) vorhanden';
		if (!hasTitle && contentH1s === 0) {
			h1Ok = false;
			h1LabelText = 'Keine Hauptüberschrift (H1) gefunden';
		} else if (hasTitle && contentH1s > 0) {
			h1Ok = false;
			h1LabelText = `Mehrere H1 (${contentH1s + 1}) gefunden – nur eine verwenden`;
		} else if (!hasTitle && contentH1s > 1) {
			h1Ok = false;
			h1LabelText = `Mehrere H1 (${contentH1s}) im Inhalt gefunden`;
		}

		// 2. Überschriften-Hierarchie ohne Ebenensprünge (z. B. H2 -> H4)
		const headings = tempDiv.querySelectorAll('h1, h2, h3, h4, h5, h6');
		let headingFlowOk = true;
		let prevLevel = 1; // start from post title (H1)
		headings.forEach(h => {
			const level = parseInt(h.tagName.substring(1), 10);
			if (level > prevLevel + 1) {
				headingFlowOk = false;
			}
			prevLevel = level;
		});

		// 3. Alt-Texte aller Inhaltsbilder prüfen
		const imgs = tempDiv.querySelectorAll('img');
		let allAltsOk = true;
		let badAltCount = 0;
		imgs.forEach(img => {
			const alt = (img.getAttribute('alt') || '').trim();
			const isFileName = /\.(jpe?g|png|webp|gif|svg)$/i.test(alt) || /^IMG_\d+/i.test(alt) || /^DSC_\d+/i.test(alt);
			if (!alt || isFileName) {
				allAltsOk = false;
				badAltCount++;
			}
		});
		let imgLabelText = 'Alle Bilder im Inhalt haben einen beschreibenden Alt-Text';
		if (imgs.length === 0) {
			imgLabelText = 'Keine Bilder im Inhalt (keine Alt-Texte nötig)';
			allAltsOk = true;
		} else if (badAltCount > 0) {
			imgLabelText = `${badAltCount} Bild(er) ohne oder mit unzureichendem Alt-Text`;
		}

		// 4. Sprechende Linktexte prüfen
		const links = tempDiv.querySelectorAll('a');
		const badPhrases = ['hier', 'hier klicken', 'klick hier', 'klicken', 'mehr', 'weiterlesen', 'read more', 'click here', 'link'];
		let badLinkCount = 0;
		links.forEach(a => {
			const text = (a.textContent || '').trim().toLowerCase();
			const aria = (a.getAttribute('aria-label') || '').trim();
			if (badPhrases.includes(text) && !aria) {
				badLinkCount++;
			}
		});
		const linkTextsOk = (badLinkCount === 0);
		let linkLabelText = 'Sprechende Linktexte (keine vagen Links wie "hier klicken")';
		if (badLinkCount > 0) {
			linkLabelText = `${badLinkCount} vage(r) Link(s) gefunden (z. B. "hier klicken")`;
		}

		// 5. Leere Links oder Buttons prüfen
		let emptyCount = 0;
		tempDiv.querySelectorAll('a, button').forEach(el => {
			const text = (el.textContent || '').trim();
			const aria = (el.getAttribute('aria-label') || '').trim();
			const hasImgWithAlt = el.querySelector('img[alt]:not([alt=""])');
			if (!text && !aria && !hasImgWithAlt) {
				emptyCount++;
			}
		});
		const emptyOk = (emptyCount === 0);
		let emptyLabelText = 'Keine leeren Links oder Buttons ohne Beschriftung/Aria';
		if (emptyCount > 0) {
			emptyLabelText = `${emptyCount} leere(r) Link(s) oder Button(s) gefunden`;
		}

		// 6. Tabindex prüfen (kein tabindex > 0)
		let badTabindexCount = 0;
		tempDiv.querySelectorAll('[tabindex]').forEach(el => {
			const val = parseInt(el.getAttribute('tabindex'), 10);
			if (val > 0) {
				badTabindexCount++;
			}
		});
		const tabindexOk = (badTabindexCount === 0);

		// A11y-Einträge aktualisieren
		function setA11yStatus(id, isOk, labelId, customText) {
			const el = document.getElementById(id);
			if (!el) return;
			const icon = el.querySelector('.lean-status-icon');
			if (isOk) {
				el.classList.add('ok');
				el.classList.remove('fail');
				if (icon) {
					icon.textContent = '✓';
					icon.className = 'lean-status-icon check';
				}
			} else {
				el.classList.add('fail');
				el.classList.remove('ok');
				if (icon) {
					icon.textContent = '✕';
					icon.className = 'lean-status-icon cross';
				}
			}
			if (labelId && customText) {
				const lbl = document.getElementById(labelId);
				if (lbl) lbl.textContent = customText;
			}
		}

		setA11yStatus('lean_a11y_chk_h1', h1Ok, 'lean_a11y_chk_h1_label', h1LabelText);
		setA11yStatus('lean_a11y_chk_heading_flow', headingFlowOk);
		setA11yStatus('lean_a11y_chk_image_alts', allAltsOk, 'lean_a11y_chk_image_alts_label', imgLabelText);
		setA11yStatus('lean_a11y_chk_link_texts', linkTextsOk, 'lean_a11y_chk_link_texts_label', linkLabelText);
		setA11yStatus('lean_a11y_chk_empty_interactive', emptyOk, 'lean_a11y_chk_empty_interactive_label', emptyLabelText);
		setA11yStatus('lean_a11y_chk_tabindex', tabindexOk);

		// Gesamtpunktzahl
		const a11yChecks = [h1Ok, headingFlowOk, allAltsOk, linkTextsOk, emptyOk, tabindexOk];
		const passed = a11yChecks.filter(Boolean).length;
		const total = a11yChecks.length;
		const percent = Math.round((passed / total) * 100);

		const pill = document.getElementById('lean_a11y_score_pill');
		if (pill) {
			pill.textContent = `${passed} / ${total} Kriterien`;
		}

		const fill = document.getElementById('lean_a11y_score_fill');
		if (fill) {
			fill.style.width = percent + '%';
			if (passed >= 5) {
				fill.classList.add('optimal');
			} else {
				fill.classList.remove('optimal');
			}
		}
	}

	// Event-Listener für Live-Checkliste registrieren
	const kwField = document.getElementById('lean_seo_focus_keyword');
	const a11yCardEl = document.getElementById('lean_a11y_checklist_card');

	if (kwField || a11yCardEl) {
		if (kwField) kwField.addEventListener('input', evaluateChecklist);
		if (titleInput) titleInput.addEventListener('input', evaluateChecklist);
		if (descInput) descInput.addEventListener('input', evaluateChecklist);

		const classicTitle = document.getElementById('title');
		if (classicTitle) classicTitle.addEventListener('input', evaluateChecklist);

		const classicContent = document.getElementById('content');
		if (classicContent) classicContent.addEventListener('input', evaluateChecklist);

		// Initiale Auswertung
		setTimeout(evaluateChecklist, 200);

		// Gutenberg-Abonnement
		if (typeof wp !== 'undefined' && wp.data && wp.data.subscribe) {
			let previousContent = '';
			wp.data.subscribe(function () {
				try {
					const currentContent = wp.data.select('core/editor').getEditedPostContent() || '';
					if (currentContent !== previousContent) {
						previousContent = currentContent;
						evaluateChecklist();
					}
				} catch (e) {}
			});
		}
	}

	// 9. Mediathek-Alt-Text-Scanner: Inline-AJAX-Speicherung
	const a11yTable = document.getElementById('lean-a11y-images-tbody');
	if (a11yTable) {
		a11yTable.addEventListener('click', function (e) {
			const btn = e.target.closest('.lean-save-alt-btn');
			if (!btn) return;

			const imgId = btn.getAttribute('data-id');
			const row = document.getElementById('lean-a11y-img-row-' + imgId);
			const input = row ? row.querySelector('.lean-a11y-alt-input') : null;
			if (!input) return;

			const altVal = input.value.trim();
			if (!altVal) {
				input.focus();
				return;
			}

			btn.disabled = true;
			btn.textContent = '...';

			const formData = new FormData();
			formData.append('action', 'lean_seo_save_image_alt');
			formData.append('attachment_id', imgId);
			formData.append('alt', altVal);
			formData.append('nonce', typeof leanSeoAdminData !== 'undefined' ? leanSeoAdminData.a11yNonce : '');

			const ajaxUrl = typeof leanSeoAdminData !== 'undefined' ? leanSeoAdminData.ajaxUrl : '/wp-admin/admin-ajax.php';

			fetch(ajaxUrl, {
				method: 'POST',
				body: formData,
			})
			.then(res => res.json())
			.then(data => {
				if (data.success) {
					btn.textContent = '✓ Gespeichert';
					btn.classList.add('button-primary');
					setTimeout(() => {
						if (row) {
							row.style.transition = 'opacity 0.3s ease';
							row.style.opacity = '0.3';
						}
					}, 800);
				} else {
					btn.disabled = false;
					btn.textContent = 'Fehler!';
				}
			})
			.catch(() => {
				btn.disabled = false;
				btn.textContent = 'Fehler!';
			});
		});

		// Speichern per Enter-Taste
		a11yTable.addEventListener('keydown', function (e) {
			if (e.key === 'Enter') {
				const input = e.target.closest('.lean-a11y-alt-input');
				if (input) {
					e.preventDefault();
					const imgId = input.getAttribute('data-id');
					const row = document.getElementById('lean-a11y-img-row-' + imgId);
					const btn = row ? row.querySelector('.lean-save-alt-btn') : null;
					if (btn) btn.click();
				}
			}
		});
	}

	// 10. VacationRental-Karte: Sichtbarkeit, Galerie-Picker & Repeater
	const businessTypeSelect = document.getElementById('lean_seo_business_type');
	const vrCard = document.getElementById('lean_seo_vacation_rental_card');

	if (businessTypeSelect && vrCard) {
		function toggleVrCard() {
			vrCard.style.display = businessTypeSelect.value === 'VacationRental' ? '' : 'none';
		}
		businessTypeSelect.addEventListener('change', toggleVrCard);
		toggleVrCard();

		// Ausgabebereich -> Seitenauswahl ein-/ausblenden
		const vrScopeSelect = document.getElementById('lean_seo_vr_scope');
		const vrPageWrap = document.getElementById('lean_seo_vr_page_wrap');
		if (vrScopeSelect && vrPageWrap) {
			function toggleVrPageWrap() {
				const show = vrScopeSelect.value === 'specific_page' || vrScopeSelect.value === 'front_and_page';
				vrPageWrap.style.display = show ? '' : 'none';
			}
			vrScopeSelect.addEventListener('change', toggleVrPageWrap);
			toggleVrPageWrap();
		}

		// Mehrfach-Galerie-Auswahl
		const vrAddImgBtn = document.getElementById('lean_seo_vr_add_images_btn');
		const vrClearImgBtn = document.getElementById('lean_seo_vr_clear_images_btn');
		const vrGalleryGrid = document.getElementById('lean_seo_vr_gallery_grid');
		const vrImageIdsInput = document.getElementById('lean_seo_vr_image_ids');
		const vrImgCounter = document.getElementById('lean_seo_vr_img_counter');

		function syncVrGalleryState() {
			if (!vrGalleryGrid || !vrImageIdsInput) return;
			const thumbs = vrGalleryGrid.querySelectorAll('.lean-vr-thumb');
			const ids = [];
			thumbs.forEach(thumb => {
				const id = parseInt(thumb.getAttribute('data-id') || '0', 10);
				if (id > 0 && !ids.includes(id)) {
					ids.push(id);
				}
			});
			vrImageIdsInput.value = ids.join(',');

			if (vrImgCounter) {
				vrImgCounter.textContent = `${ids.length} / 8 Fotos`;
				vrImgCounter.classList.toggle('is-ok', ids.length >= 8);
				vrImgCounter.classList.toggle('is-warn', ids.length < 8);
			}
			if (vrClearImgBtn) {
				vrClearImgBtn.style.display = ids.length > 0 ? '' : 'none';
			}
		}

		function appendVrThumb(id, thumbUrl) {
			if (!vrGalleryGrid) return;
			if (vrGalleryGrid.querySelector(`.lean-vr-thumb[data-id="${id}"]`)) {
				return;
			}
			const item = document.createElement('div');
			item.className = 'lean-vr-thumb';
			item.setAttribute('data-id', String(id));

			const img = document.createElement('img');
			img.src = thumbUrl;
			img.alt = '';

			const removeBtn = document.createElement('button');
			removeBtn.type = 'button';
			removeBtn.className = 'lean-vr-thumb-remove';
			removeBtn.title = 'Foto entfernen';
			removeBtn.setAttribute('aria-label', 'Foto entfernen');
			removeBtn.textContent = '\u00D7';

			item.appendChild(img);
			item.appendChild(removeBtn);
			vrGalleryGrid.appendChild(item);
		}

		if (vrAddImgBtn) {
			vrAddImgBtn.addEventListener('click', function (e) {
				e.preventDefault();
				if (typeof wp === 'undefined' || !wp.media) {
					return;
				}
				const frame = wp.media({
					title: 'Objektfotos auswählen (mind. 8 empfohlen)',
					button: { text: 'Fotos hinzufügen' },
					library: { type: 'image' },
					multiple: 'add'
				});
				frame.on('select', function () {
					const selection = frame.state().get('selection');
					selection.forEach(function (model) {
						const att = model.toJSON();
						const thumbUrl = (att.sizes && att.sizes.thumbnail && att.sizes.thumbnail.url) ? att.sizes.thumbnail.url : att.url;
						if (att.id && thumbUrl) {
							appendVrThumb(att.id, thumbUrl);
						}
					});
					syncVrGalleryState();
				});
				frame.open();
			});
		}

		if (vrGalleryGrid) {
			vrGalleryGrid.addEventListener('click', function (e) {
				const btn = e.target.closest('.lean-vr-thumb-remove');
				if (!btn) return;
				const thumb = btn.closest('.lean-vr-thumb');
				if (thumb) {
					thumb.remove();
					syncVrGalleryState();
				}
			});
		}

		if (vrClearImgBtn && vrGalleryGrid) {
			vrClearImgBtn.addEventListener('click', function (e) {
				e.preventDefault();
				vrGalleryGrid.innerHTML = '';
				syncVrGalleryState();
			});
		}

		// Generischer Repeater-Helfer (Betten & Rezensionen)
		function setupVrRepeater(addBtnId, listId, tplId) {
			const addBtn = document.getElementById(addBtnId);
			const list = document.getElementById(listId);
			const tpl = document.getElementById(tplId);
			if (!addBtn || !list || !tpl) return;

			let nextIdx = list.querySelectorAll('.lean-vr-repeater-row').length;

			addBtn.addEventListener('click', function (e) {
				e.preventDefault();
				const fragment = tpl.content.cloneNode(true);
				fragment.querySelectorAll('[name]').forEach(el => {
					el.name = el.name.replace('__IDX__', String(nextIdx));
				});
				nextIdx++;
				list.appendChild(fragment);
			});
		}

		setupVrRepeater('lean_seo_vr_add_bed_btn', 'lean_seo_vr_beds_list', 'lean_seo_vr_bed_tpl');
		setupVrRepeater('lean_seo_vr_add_review_btn', 'lean_seo_vr_reviews_list', 'lean_seo_vr_review_tpl');

		// Delegierter Entfernen-Handler für Betten & Rezensionen
		vrCard.addEventListener('click', function (e) {
			const removeBtn = e.target.closest('.lean-vr-remove-row');
			if (!removeBtn) return;
			const row = removeBtn.closest('.lean-vr-repeater-row');
			if (row) {
				row.remove();
			}
		});
	}
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', leanSeoInitAdmin);
} else {
	leanSeoInitAdmin();
}
