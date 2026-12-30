<?php
/**
 * Lean SEO Modul: Postmetabox.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Admin;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;
use WP_Post;

/**
 * Rendert die SEO-Metabox im Beitragseditor inkl. SERP-Vorschau, Social-Sharing,
 * Robots-Steuerung und A11y-Checkliste.
 */
class PostMetabox {

	use HookerTrait;

	/**
	 * Registriert Hooks und initialisiert das Modul.
	 */
	public function __construct() {
		$this->action( 'init', 'register_meta_fields' );
		$this->action( 'add_meta_boxes', 'add_metabox' );
		$this->action( 'save_post', 'save_metabox_data' );
		$this->action( 'admin_enqueue_scripts', 'enqueue_scripts' );
		$this->action( 'enqueue_block_editor_assets', 'enqueue_gutenberg_assets' );
	}

	/**
	 * Registriert alle Post-Meta-Felder inkl. REST-API-Sanitization.
	 */
	public function register_meta_fields(): void {
		$post_types = get_post_types( array( 'public' => true ) );

		$fields = array(
			'_lean_seo_focus_keyword'    => array(
				'type'     => 'string',
				'sanitize' => 'sanitize_text_field',
			),
			'_lean_seo_title'            => array(
				'type'     => 'string',
				'sanitize' => 'sanitize_text_field',
			),
			'_lean_seo_description'      => array(
				'type'     => 'string',
				'sanitize' => 'sanitize_textarea_field',
			),
			'_lean_seo_noindex'          => array(
				'type'     => 'boolean',
				'sanitize' => 'rest_sanitize_boolean',
			),
			'_lean_seo_nofollow'         => array(
				'type'     => 'boolean',
				'sanitize' => 'rest_sanitize_boolean',
			),
			'_lean_seo_noimageindex'     => array(
				'type'     => 'boolean',
				'sanitize' => 'rest_sanitize_boolean',
			),
			'_lean_seo_canonical'        => array(
				'type'     => 'string',
				'sanitize' => 'esc_url_raw',
			),
			'_lean_seo_og_title'         => array(
				'type'     => 'string',
				'sanitize' => 'sanitize_text_field',
			),
			'_lean_seo_og_description'   => array(
				'type'     => 'string',
				'sanitize' => 'sanitize_textarea_field',
			),
			'_lean_seo_og_image'         => array(
				'type'     => 'string',
				'sanitize' => 'esc_url_raw',
			),
			'_lean_seo_og_image_id'      => array(
				'type'     => 'integer',
				'sanitize' => 'absint',
			),
			'_lean_seo_primary_category' => array(
				'type'     => 'integer',
				'sanitize' => 'absint',
			),
		);

		foreach ( $fields as $meta_key => $cfg ) {
			foreach ( $post_types as $post_type ) {
				register_post_meta(
					$post_type,
					$meta_key,
					array(
						'show_in_rest'      => true,
						'single'            => true,
						'type'              => $cfg['type'],
						'sanitize_callback' => $cfg['sanitize'],
						'auth_callback'     => static function ( bool $allowed, string $key, int $post_id ): bool {
							return current_user_can( 'edit_post', $post_id );
						},
					)
				);
			}
		}

		// _lean_seo_*-Metafelder aus öffentlichen REST-Antworten entfernen (Gutenberg behält Zugriff über edit_post).
		foreach ( $post_types as $post_type ) {
			$this->filter( 'rest_prepare_' . $post_type, 'filter_rest_meta_output', 10, 2 );
		}
	}

	/**
	 * Blendet _lean_seo_*-Metafelder in öffentlichen REST-Antworten aus.
	 *
	 * @param \WP_REST_Response $response REST-Antwort.
	 * @param WP_Post           $post     Beitragsobjekt.
	 * @return \WP_REST_Response
	 */
	public function filter_rest_meta_output( $response, $post ) {
		if ( ! $post instanceof WP_Post || current_user_can( 'edit_post', $post->ID ) ) {
			return $response;
		}

		if ( is_object( $response ) && isset( $response->data['meta'] ) && is_array( $response->data['meta'] ) ) {
			foreach ( array_keys( $response->data['meta'] ) as $meta_key ) {
				if ( str_starts_with( (string) $meta_key, '_lean_seo_' ) ) {
					unset( $response->data['meta'][ $meta_key ] );
				}
			}
		}

		return $response;
	}

	/**
	 * Lädt das Gutenberg-Editor-Skript.
	 */
	public function enqueue_gutenberg_assets(): void {
		wp_enqueue_script(
			'lean-seo-gutenberg',
			LEAN_SEO_URL . 'assets/js/gutenberg.js',
			array( 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-i18n' ),
			LEAN_SEO_VERSION,
			true
		);
	}

	/**
	 * Lädt CSS und JS für Beitrags-Bearbeitungsseiten.
	 *
	 * @param string $hook_suffix Hook suffix.
	 */
	public function enqueue_scripts( string $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'lean-seo-admin', LEAN_SEO_URL . 'assets/css/admin.css', array(), LEAN_SEO_VERSION );
		wp_enqueue_script( 'lean-seo-admin', LEAN_SEO_URL . 'assets/js/admin.js', array(), LEAN_SEO_VERSION, true );

		$options   = get_option( 'lean_seo_settings', array() );
		$separator = ! empty( $options['separator'] ) ? $options['separator'] : '-';

		wp_localize_script(
			'lean-seo-admin',
			'leanSeoData',
			array(
				'siteName'     => get_bloginfo( 'name' ),
				'separator'    => $separator,
				'homeUrl'      => home_url( '/' ),
				'titleFormat'  => $options['title_format'] ?? '%title% %sep% %sitename%',
				'defaultImage' => $options['default_share_image'] ?? '',
			)
		);
	}

	/**
	 * Registriert die Metabox für alle öffentlichen Beitragstypen.
	 */
	public function add_metabox(): void {
		$post_types = get_post_types( array( 'public' => true ) );

		foreach ( $post_types as $post_type ) {
			add_meta_box(
				'lean_seo_metabox',
				__( 'Lean SEO Optimierung', 'lean-seo' ),
				array( $this, 'render_metabox' ),
				$post_type,
				'normal',
				'high',
				array(
					'__block_editor_compatible_meta_box' => true,
					'__back_compat_meta_box'             => false,
				)
			);
		}
	}

	/**
	 * Rendert das HTML der Metabox.
	 *
	 * @param WP_Post $post Post.
	 */
	public function render_metabox( WP_Post $post ): void {
		wp_nonce_field( 'lean_seo_save_metabox', 'lean_seo_nonce' );

		$focus_kw     = (string) get_post_meta( $post->ID, '_lean_seo_focus_keyword', true );
		$title        = (string) get_post_meta( $post->ID, '_lean_seo_title', true );
		$desc         = (string) get_post_meta( $post->ID, '_lean_seo_description', true );
		$og_title     = (string) get_post_meta( $post->ID, '_lean_seo_og_title', true );
		$og_desc      = (string) get_post_meta( $post->ID, '_lean_seo_og_description', true );
		$og_image     = (string) get_post_meta( $post->ID, '_lean_seo_og_image', true );
		$og_image_id  = (int) get_post_meta( $post->ID, '_lean_seo_og_image_id', true );
		$noindex      = (bool) get_post_meta( $post->ID, '_lean_seo_noindex', true );
		$nofollow     = (bool) get_post_meta( $post->ID, '_lean_seo_nofollow', true );
		$noimageindex = (bool) get_post_meta( $post->ID, '_lean_seo_noimageindex', true );
		$canonical    = (string) get_post_meta( $post->ID, '_lean_seo_canonical', true );
		$primary_cat  = (int) get_post_meta( $post->ID, '_lean_seo_primary_category', true );

		$categories = get_the_category( $post->ID );
		$has_cats   = ! empty( $categories );
		?>
		<div class="lean-seo-metabox-wrapper">
			<!-- Tab-Navigation -->
			<ul class="lean-seo-tabs">
				<li class="active"><a href="#lean-tab-general"><?php esc_html_e( 'SERP Snippet & Google', 'lean-seo' ); ?></a></li>
				<li><a href="#lean-tab-social"><?php esc_html_e( 'Social Sharing (WhatsApp / Insta / FB)', 'lean-seo' ); ?></a></li>
				<li><a href="#lean-tab-advanced"><?php esc_html_e( 'Erweitert (Robots & Canonical)', 'lean-seo' ); ?></a></li>
				<li><a href="#lean-tab-a11y"><?php esc_html_e( 'Barrierefreiheit (A11y)', 'lean-seo' ); ?></a></li>
				<?php if ( $has_cats ) : ?>
					<li><a href="#lean-tab-primary-cat"><?php esc_html_e( 'Hauptkategorie', 'lean-seo' ); ?></a></li>
				<?php endif; ?>
			</ul>

			<!-- Tab 1: Allgemein / SERP-Snippet -->
			<div id="lean-tab-general" class="lean-seo-tab-content active">
				<!-- Live-Google-SERP-Vorschau -->
				<div class="lean-seo-serp-preview-box">
					<div class="lean-seo-preview-header">
						<span class="preview-label"><?php esc_html_e( 'Google SERP Vorschau', 'lean-seo' ); ?><span class="dot"></span></span>
						<div class="preview-switch">
							<button type="button" class="btn-preview-mode active" data-mode="desktop">Desktop</button>
							<button type="button" class="btn-preview-mode" data-mode="mobile">Mobil</button>
						</div>
					</div>
					<div class="lean-seo-google-snippet" id="lean_seo_google_snippet">
						<div class="snippet-url">
							<span class="snippet-site"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
							<span class="snippet-permalink"><?php echo esc_html( get_permalink( $post->ID ) ); ?></span>
						</div>
						<div class="snippet-title" id="lean_preview_title">
							<?php echo esc_html( ! empty( $title ) ? $title : get_the_title( $post->ID ) . ' - ' . get_bloginfo( 'name' ) ); ?>
						</div>
						<div class="snippet-desc" id="lean_preview_desc">
							<?php
							$fallback_desc = ! empty( $post->post_excerpt ) ? $post->post_excerpt : wp_html_excerpt( wp_strip_all_tags( $post->post_content ), 155, '...' );
							$default_desc  = ! empty( $desc ) ? $desc : $fallback_desc;
							echo esc_html( ! empty( $default_desc ) ? $default_desc : __( 'Bitte gib eine Meta-Beschreibung ein, um die Klickrate in der Google-Suche zu optimieren...', 'lean-seo' ) );
							?>
						</div>
					</div>
				</div>

				<div class="lean-seo-metabox-rows">
					<div class="lean-seo-row">
						<div class="lean-seo-info">
							<label class="lean-seo-label" for="lean_seo_focus_keyword"><?php esc_html_e( 'Fokus-Keyword', 'lean-seo' ); ?></label>
							<p class="lean-seo-desc"><?php esc_html_e( 'Das primäre Suchwort, für das dieser Beitrag ranken soll (sollte im Titel und der Description vorkommen).', 'lean-seo' ); ?></p>
							<div class="lean-seo-field-block">
								<input type="text" name="lean_seo_focus_keyword" id="lean_seo_focus_keyword" value="<?php echo esc_attr( $focus_kw ); ?>" class="lean-seo-input large-text" placeholder="<?php esc_attr_e( 'z. B. Ferienwohnung Musterstadt', 'lean-seo' ); ?>" />
							</div>
						</div>
					</div>

					<div class="lean-seo-row">
						<div class="lean-seo-info">
							<label class="lean-seo-label" for="lean_seo_title"><?php esc_html_e( 'SEO-Titel (Title Tag)', 'lean-seo' ); ?></label>
							<p class="lean-seo-desc"><?php esc_html_e( 'Leer lassen für Standardformat (%title% %sep% %sitename%). Fokus-Keyword nach Möglichkeit weit nach vorne stellen.', 'lean-seo' ); // phpcs:ignore WordPress.WP.I18n.UnorderedPlaceholdersText, WordPress.WP.I18n.MissingTranslatorsComment -- SEO-Platzhalter, kein printf-Format. ?></p>
							<div class="lean-seo-field-block">
								<input type="text" name="lean_seo_title" id="lean_seo_title" value="<?php echo esc_attr( $title ); ?>" class="lean-seo-input large-text" placeholder="<?php echo esc_attr( get_the_title( $post->ID ) ); ?>" />
								<div class="lean-seo-counter-bar">
									<span id="lean_title_char_counter">0 / 60 Zeichen</span>
									<span id="lean_title_pixel_counter">0 / 580 px</span>
									<div class="lean-progress-track"><div class="lean-progress-fill" id="lean_title_progress"></div></div>
								</div>
							</div>
						</div>
					</div>

					<div class="lean-seo-row">
						<div class="lean-seo-info">
							<label class="lean-seo-label" for="lean_seo_description"><?php esc_html_e( 'Meta-Beschreibung', 'lean-seo' ); ?></label>
							<p class="lean-seo-desc"><?php esc_html_e( 'Leer lassen für automatischen Beitrags-Auszug. Optimal: 140 bis 155 Zeichen mit Keyword und Handlungsaufforderung.', 'lean-seo' ); ?></p>
							<div class="lean-seo-field-block">
								<textarea name="lean_seo_description" id="lean_seo_description" rows="3" class="lean-seo-input large-text" placeholder="<?php esc_attr_e( 'Beschreibe kurz den Nutzen des Inhalts und schließe mit einem CTA ab...', 'lean-seo' ); ?>"><?php echo esc_textarea( $desc ); ?></textarea>
								<div class="lean-seo-counter-bar">
									<span id="lean_desc_char_counter">0 / 155 Zeichen</span>
									<span id="lean_desc_pixel_counter">0 / 960 px</span>
									<div class="lean-progress-track"><div class="lean-progress-fill" id="lean_desc_progress"></div></div>
								</div>
							</div>
						</div>
					</div>
				</div>

				<!-- Live-Onpage-SEO-Checkliste -->
				<div class="lean-seo-checklist-card" id="lean_seo_checklist_card">
					<div class="lean-checklist-header">
						<div class="lean-checklist-title-wrap">
							<span class="preview-label"><?php esc_html_e( 'SEO-Checkliste', 'lean-seo' ); ?><span class="dot"></span></span>
							<span class="lean-score-pill" id="lean_checklist_score_pill">0 / 8 Kriterien</span>
						</div>
						<div class="lean-score-bar-track">
							<div class="lean-score-bar-fill" id="lean_checklist_score_fill"></div>
						</div>
					</div>
					<ul class="lean-checklist-items" id="lean_checklist_items">
						<li id="lean_chk_has_kw" class="lean-chk-item">
							<span class="lean-status-icon cross">✕</span>
							<span class="lean-chk-label"><?php esc_html_e( 'Fokus-Keyword definiert', 'lean-seo' ); ?></span>
						</li>
						<li id="lean_chk_kw_in_title" class="lean-chk-item">
							<span class="lean-status-icon cross">✕</span>
							<span class="lean-chk-label"><?php esc_html_e( 'Fokus-Keyword im SEO-Titel', 'lean-seo' ); ?></span>
						</li>
						<li id="lean_chk_kw_in_desc" class="lean-chk-item">
							<span class="lean-status-icon cross">✕</span>
							<span class="lean-chk-label"><?php esc_html_e( 'Fokus-Keyword in der Meta-Beschreibung', 'lean-seo' ); ?></span>
						</li>
						<li id="lean_chk_kw_in_slug" class="lean-chk-item">
							<span class="lean-status-icon cross">✕</span>
							<span class="lean-chk-label"><?php esc_html_e( 'Fokus-Keyword im URL-Slug', 'lean-seo' ); ?></span>
						</li>
						<li id="lean_chk_kw_in_h1" class="lean-chk-item">
							<span class="lean-status-icon cross">✕</span>
							<span class="lean-chk-label"><?php esc_html_e( 'Fokus-Keyword in Hauptüberschrift (H1)', 'lean-seo' ); ?></span>
						</li>
						<li id="lean_chk_kw_in_intro" class="lean-chk-item">
							<span class="lean-status-icon cross">✕</span>
							<span class="lean-chk-label"><?php esc_html_e( 'Fokus-Keyword in den ersten 100 Wörtern', 'lean-seo' ); ?></span>
						</li>
						<li id="lean_chk_content_length" class="lean-chk-item">
							<span class="lean-status-icon cross">✕</span>
							<span class="lean-chk-label" id="lean_chk_content_length_label"><?php esc_html_e( 'Textlänge: mind. 300 Wörter (aktuell: 0)', 'lean-seo' ); ?></span>
						</li>
						<li id="lean_chk_has_image_alt" class="lean-chk-item">
							<span class="lean-status-icon cross">✕</span>
							<span class="lean-chk-label"><?php esc_html_e( 'Bilder mit Alt-Text im Inhalt vorhanden', 'lean-seo' ); ?></span>
						</li>
					</ul>
				</div>
			</div>

			<!-- Tab 2: Social Sharing -->
			<div id="lean-tab-social" class="lean-seo-tab-content">
				<div class="lean-seo-metabox-rows">
					<div class="lean-seo-row">
						<div class="lean-seo-info">
							<label class="lean-seo-label" for="lean_seo_og_title"><?php esc_html_e( 'Social Titel', 'lean-seo' ); ?></label>
							<p class="lean-seo-desc"><?php esc_html_e( 'Leer lassen, um automatisch den SEO-Titel zu übernehmen.', 'lean-seo' ); ?></p>
							<div class="lean-seo-field-block">
								<input type="text" name="lean_seo_og_title" id="lean_seo_og_title" value="<?php echo esc_attr( $og_title ); ?>" class="lean-seo-input large-text" placeholder="<?php esc_attr_e( 'Standard: SEO-Titel', 'lean-seo' ); ?>" />
							</div>
						</div>
					</div>

					<div class="lean-seo-row">
						<div class="lean-seo-info">
							<label class="lean-seo-label" for="lean_seo_og_description"><?php esc_html_e( 'Social Beschreibung', 'lean-seo' ); ?></label>
							<p class="lean-seo-desc"><?php esc_html_e( 'Wird beim Teilen über WhatsApp, Instagram, Facebook, LinkedIn und Messenger angezeigt.', 'lean-seo' ); ?></p>
							<div class="lean-seo-field-block">
								<textarea name="lean_seo_og_description" id="lean_seo_og_description" rows="3" class="lean-seo-input large-text" placeholder="<?php esc_attr_e( 'Standard: SEO-Beschreibung oder Beitragsauszug', 'lean-seo' ); ?>"><?php echo esc_textarea( $og_desc ); ?></textarea>
							</div>
						</div>
					</div>

					<div class="lean-seo-row">
						<div class="lean-seo-info">
							<label class="lean-seo-label"><?php esc_html_e( 'Social Bild (1200 x 630 px)', 'lean-seo' ); ?></label>
							<div class="lean-seo-image-uploader" style="margin-top: 10px;">
								<input type="hidden" name="lean_seo_og_image" id="lean_seo_og_image" value="<?php echo esc_attr( $og_image ); ?>" />
								<input type="hidden" name="lean_seo_og_image_id" id="lean_seo_og_image_id" value="<?php echo esc_attr( $og_image_id ? (string) $og_image_id : '' ); ?>" />

								<div id="lean_seo_og_preview" class="lean-seo-preview-box">
									<?php if ( ! empty( $og_image ) ) : ?>
										<img src="<?php echo esc_url( $og_image ); ?>" style="max-width: 280px; height: auto; display: block; margin-bottom: 10px; border-radius: 4px;" />
									<?php elseif ( has_post_thumbnail( $post->ID ) ) : ?>
										<img src="<?php echo esc_url( get_the_post_thumbnail_url( $post->ID, 'medium' ) ); ?>" style="max-width: 280px; height: auto; display: block; margin-bottom: 10px; border-radius: 4px; opacity: 0.8;" />
										<small style="color: var(--ink-soft); display: block; margin-bottom: 8px;"><?php esc_html_e( '(Aktuell: Beitragsbild wird als Standard verwendet)', 'lean-seo' ); ?></small>
									<?php endif; ?>
								</div>
								<button type="button" class="button" id="lean_seo_upload_og_btn"><?php esc_html_e( 'Eigenes Social Bild wählen', 'lean-seo' ); ?></button>
								<button type="button" class="button" id="lean_seo_remove_og_btn" style="<?php echo empty( $og_image ) ? 'display:none;' : ''; ?>"><?php esc_html_e( 'Entfernen', 'lean-seo' ); ?></button>
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- Tab 3: Erweitert (Robots & Canonical) -->
			<div id="lean-tab-advanced" class="lean-seo-tab-content">
				<div class="lean-seo-metabox-rows">
					<div class="lean-seo-row">
						<div class="lean-seo-info">
							<label class="lean-seo-label" for="lean_seo_noindex"><?php esc_html_e( 'Nicht indexieren (noindex)', 'lean-seo' ); ?></label>
							<p class="lean-seo-desc"><?php esc_html_e( 'Suchmaschinen anweisen, diesen Beitrag nicht in die Suchergebnisse aufzunehmen.', 'lean-seo' ); ?></p>
						</div>
						<label class="lean-seo-switch">
							<input type="checkbox" name="lean_seo_noindex" id="lean_seo_noindex" value="1" <?php checked( $noindex ); ?> />
							<span class="lean-seo-slider"></span>
						</label>
					</div>

					<div class="lean-seo-row">
						<div class="lean-seo-info">
							<label class="lean-seo-label" for="lean_seo_nofollow"><?php esc_html_e( 'Links nicht folgen (nofollow)', 'lean-seo' ); ?></label>
							<p class="lean-seo-desc"><?php esc_html_e( 'Suchmaschinen anweisen, ausgehenden und internen Links auf dieser Seite nicht zu folgen.', 'lean-seo' ); ?></p>
						</div>
						<label class="lean-seo-switch">
							<input type="checkbox" name="lean_seo_nofollow" id="lean_seo_nofollow" value="1" <?php checked( $nofollow ); ?> />
							<span class="lean-seo-slider"></span>
						</label>
					</div>

					<div class="lean-seo-row">
						<div class="lean-seo-info">
							<label class="lean-seo-label" for="lean_seo_noimageindex"><?php esc_html_e( 'Bilder nicht indexieren (noimageindex)', 'lean-seo' ); ?></label>
							<p class="lean-seo-desc"><?php esc_html_e( 'Bilder auf dieser Seite von der Google Bildersuche ausschließen.', 'lean-seo' ); ?></p>
						</div>
						<label class="lean-seo-switch">
							<input type="checkbox" name="lean_seo_noimageindex" id="lean_seo_noimageindex" value="1" <?php checked( $noimageindex ); ?> />
							<span class="lean-seo-slider"></span>
						</label>
					</div>

					<div class="lean-seo-row">
						<div class="lean-seo-info">
							<label class="lean-seo-label" for="lean_seo_canonical"><?php esc_html_e( 'Benutzerdefinierte Canonical URL', 'lean-seo' ); ?></label>
							<p class="lean-seo-desc"><?php esc_html_e( 'Standardmäßig verweist jede Seite auf sich selbst. Nur ausfüllen, wenn dieser Inhalt ein Duplikat einer anderen URL ist.', 'lean-seo' ); ?></p>
							<div class="lean-seo-field-block">
								<input type="url" name="lean_seo_canonical" id="lean_seo_canonical" value="<?php echo esc_attr( $canonical ); ?>" class="lean-seo-input large-text" placeholder="<?php echo esc_attr( get_permalink( $post->ID ) ); ?>" />
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- Tab 4: Hauptkategorie -->
			<?php if ( $has_cats ) : ?>
				<div id="lean-tab-primary-cat" class="lean-seo-tab-content">
					<div class="lean-seo-metabox-rows">
						<div class="lean-seo-row">
							<div class="lean-seo-info">
								<label class="lean-seo-label" for="lean_seo_primary_category"><?php esc_html_e( 'Hauptkategorie', 'lean-seo' ); ?></label>
								<p class="lean-seo-desc">
									<?php esc_html_e( 'Wähle die Hauptkategorie für die URL-Struktur (%category%) und Breadcrumbs, wenn dieser Beitrag mehreren Kategorien zugewiesen ist.', 'lean-seo' ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- SEO-Platzhalter, kein printf-Format. ?>
								</p>
							</div>
							<div class="lean-seo-control">
								<select name="lean_seo_primary_category" id="lean_seo_primary_category" class="lean-seo-select">
									<option value="0"><?php esc_html_e( 'Erste zugewiesene Kategorie (Standard)', 'lean-seo' ); ?></option>
									<?php foreach ( $categories as $cat ) : ?>
										<option value="<?php echo esc_attr( (string) $cat->term_id ); ?>" <?php selected( $primary_cat, $cat->term_id ); ?>>
											<?php echo esc_html( $cat->name ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
					</div>
				</div>
			<?php endif; ?>

			<!-- Tab 5: Barrierefreiheit (A11y & BFSG) -->
			<div id="lean-tab-a11y" class="lean-seo-tab-content">
				<div class="lean-seo-checklist-card" id="lean_a11y_checklist_card" style="margin-top: 0;">
					<div class="lean-checklist-header">
						<div class="lean-checklist-title-wrap">
							<span class="preview-label"><?php esc_html_e( 'Barrierefreiheits-Check (WCAG 2.1/2.2 AA)', 'lean-seo' ); ?><span class="dot"></span></span>
							<span class="lean-score-pill" id="lean_a11y_score_pill">0 / 6 Kriterien</span>
						</div>
						<div class="lean-score-bar-track">
							<div class="lean-score-bar-fill" id="lean_a11y_score_fill"></div>
						</div>
					</div>
					<ul class="lean-checklist-items" id="lean_a11y_checklist_items">
						<li id="lean_a11y_chk_h1" class="lean-chk-item">
							<span class="lean-status-icon cross">✕</span>
							<span class="lean-chk-label" id="lean_a11y_chk_h1_label"><?php esc_html_e( 'Genau eine Hauptüberschrift (H1) vorhanden', 'lean-seo' ); ?></span>
						</li>
						<li id="lean_a11y_chk_heading_flow" class="lean-chk-item">
							<span class="lean-status-icon cross">✕</span>
							<span class="lean-chk-label" id="lean_a11y_chk_heading_flow_label"><?php esc_html_e( 'Überschriften-Hierarchie sauber (keine Ebenensprünge)', 'lean-seo' ); ?></span>
						</li>
						<li id="lean_a11y_chk_image_alts" class="lean-chk-item">
							<span class="lean-status-icon cross">✕</span>
							<span class="lean-chk-label" id="lean_a11y_chk_image_alts_label"><?php esc_html_e( 'Alle Bilder im Inhalt haben einen beschreibenden Alt-Text', 'lean-seo' ); ?></span>
						</li>
						<li id="lean_a11y_chk_link_texts" class="lean-chk-item">
							<span class="lean-status-icon cross">✕</span>
							<span class="lean-chk-label" id="lean_a11y_chk_link_texts_label"><?php esc_html_e( 'Sprechende Linktexte (keine vagen Links wie "hier klicken")', 'lean-seo' ); ?></span>
						</li>
						<li id="lean_a11y_chk_empty_interactive" class="lean-chk-item">
							<span class="lean-status-icon cross">✕</span>
							<span class="lean-chk-label" id="lean_a11y_chk_empty_interactive_label"><?php esc_html_e( 'Keine leeren Links oder Buttons ohne Beschriftung/Aria', 'lean-seo' ); ?></span>
						</li>
						<li id="lean_a11y_chk_tabindex" class="lean-chk-item">
							<span class="lean-status-icon cross">✕</span>
							<span class="lean-chk-label" id="lean_a11y_chk_tabindex_label"><?php esc_html_e( 'Tastaturnavigation uneingeschränkt (kein tabindex > 0)', 'lean-seo' ); ?></span>
						</li>
					</ul>
				</div>
				<p class="lean-seo-desc" style="margin-top: 15px;">
					<?php esc_html_e( 'Barrierefreie Websites erfüllen die Vorgaben des Barrierefreiheitsstärkungsgesetzes (BFSG) und werden von Suchmaschinen-Crawlern und KI-Assistenten besser verstanden.', 'lean-seo' ); ?>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Speichert die Metabox-Felder beim Speichern des Beitrags.
	 *
	 * @param int $post_id Post id.
	 */
	public function save_metabox_data( int $post_id ): void {
		if ( ! isset( $_POST['lean_seo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lean_seo_nonce'] ) ), 'lean_seo_save_metabox' ) ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Textfelder (explizite Sanitization für Plugin Check).
		$text_fields = array(
			'_lean_seo_focus_keyword'  => 'text',
			'_lean_seo_title'          => 'text',
			'_lean_seo_description'    => 'textarea',
			'_lean_seo_og_title'       => 'text',
			'_lean_seo_og_description' => 'textarea',
			'_lean_seo_og_image'       => 'url',
			'_lean_seo_canonical'      => 'url',
		);

		foreach ( $text_fields as $meta_key => $field_type ) {
			$post_key = ltrim( $meta_key, '_' );
			if ( isset( $_POST[ $post_key ] ) ) {
				$raw_val = wp_unslash( $_POST[ $post_key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Direkt darunter typabhängig bereinigt.
				$val     = match ( $field_type ) {
					'textarea' => sanitize_textarea_field( (string) $raw_val ),
					'url'      => esc_url_raw( (string) $raw_val ),
					default    => sanitize_text_field( (string) $raw_val ),
				};
				if ( '' !== $val ) {
					update_post_meta( $post_id, $meta_key, $val );
				} else {
					delete_post_meta( $post_id, $meta_key );
				}
			}
		}

		// Ganzzahlen.
		if ( isset( $_POST['lean_seo_og_image_id'] ) ) {
			$val = absint( $_POST['lean_seo_og_image_id'] );
			if ( $val > 0 ) {
				update_post_meta( $post_id, '_lean_seo_og_image_id', $val );
			} else {
				delete_post_meta( $post_id, '_lean_seo_og_image_id' );
			}
		}

		if ( isset( $_POST['lean_seo_primary_category'] ) ) {
			$val = absint( $_POST['lean_seo_primary_category'] );
			if ( $val > 0 ) {
				update_post_meta( $post_id, '_lean_seo_primary_category', $val );
			} else {
				delete_post_meta( $post_id, '_lean_seo_primary_category' );
			}
		}

		// Checkboxen (Robots).
		$checkboxes = array(
			'_lean_seo_noindex'      => 'lean_seo_noindex',
			'_lean_seo_nofollow'     => 'lean_seo_nofollow',
			'_lean_seo_noimageindex' => 'lean_seo_noimageindex',
		);

		foreach ( $checkboxes as $meta_key => $post_key ) {
			if ( ! empty( $_POST[ $post_key ] ) ) {
				update_post_meta( $post_id, $meta_key, 1 );
			} else {
				delete_post_meta( $post_id, $meta_key );
			}
		}
	}
}
