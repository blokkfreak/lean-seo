<?php
/**
 * Lean SEO Modul: Settings.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Admin;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;

/**
 * Controller für die Lean-SEO-Einstellungsseite (Menü, Assets, Tab-Routing, Datenschutz-Text, AJAX).
 */
class Settings {

	use HookerTrait;

	/**
	 * Registriert Hooks und initialisiert das Modul.
	 */
	public function __construct() {
		$this->action( 'admin_menu', 'add_settings_page' );
		$this->action( 'admin_init', 'register_settings' );
		$this->action( 'admin_init', 'register_privacy_policy_content' );
		$this->action( 'update_option_lean_seo_settings', 'maybe_flush_rewrites_after_save' );
		$this->action( 'admin_enqueue_scripts', 'enqueue_assets' );
		$this->action( 'wp_ajax_lean_seo_save_image_alt', 'ajax_save_image_alt' );
	}

	/**
	 * Liefert alle verfügbaren Einstellungs-Tabs mit übersetzbaren Labels.
	 *
	 * @return array<string, string>
	 */
	private function get_tabs(): array {
		return array(
			'general'       => __( 'Allgemein & Schema', 'lean-seo' ),
			'sitemap'       => __( 'XML-Sitemap', 'lean-seo' ),
			'redirects'     => __( '301-Weiterleitungen & 404', 'lean-seo' ),
			'images'        => __( 'Bilder-SEO', 'lean-seo' ),
			'links'         => __( 'Links & Crawl-Schutz', 'lean-seo' ),
			'robots'        => __( 'Robots, KI & IndexNow', 'lean-seo' ),
			'accessibility' => __( 'Barrierefreiheit', 'lean-seo' ),
		);
	}

	/**
	 * Registriert die Top-Level-Seite im WordPress-Admin-Menü.
	 */
	public function add_settings_page(): void {
		add_menu_page(
			__( 'Lean SEO', 'lean-seo' ),
			__( 'Lean SEO', 'lean-seo' ),
			'manage_options',
			'lean-seo',
			array( $this, 'render_settings_page' ),
			'dashicons-search',
			81
		);
	}

	/**
	 * Registriert die Option inkl. Sanitizer-Callback.
	 */
	public function register_settings(): void {
		register_setting(
			'lean_seo_settings_group',
			'lean_seo_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( SettingsSanitizer::class, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Stellt eine Textvorlage für die WordPress-Datenschutzerklärung bereit.
	 */
	public function register_privacy_policy_content(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content  = '<p>' . esc_html__( 'Lean SEO setzt im Frontend keine Cookies, speichert keine IP-Adressen von Besuchern und lädt alle Assets (einschließlich Schriftarten) lokal.', 'lean-seo' ) . '</p>';
		$content .= '<p>' . esc_html__( 'Plugin-Updates: Im WordPress-Backend (sowie per WP-Cron oder WP-CLI) prüft Lean SEO alle 12 Stunden die statische Datei update.json über GitHub Releases. Dabei werden keine Besucher- oder Website-Daten übertragen.', 'lean-seo' ) . '</p>';
		$content .= '<p>' . esc_html__( '404-Fehlerprotokoll (sofern aktiviert): Bei Aufrufen nicht existierender Seiten werden ausschließlich der aufgerufene URL-Pfad (ohne Query-Parameter), die gekürzte Herkunfts-URL (ohne Query-Parameter), die Aufrufzahl und der Zeitpunkt der letzten Anfrage gespeichert. Einträge sind auf maximal 50 Einträge begrenzt und werden nach 30 Tagen automatisch entfernt.', 'lean-seo' ) . '</p>';
		$content .= '<p>' . esc_html__( 'IndexNow (optional, standardmäßig deaktiviert): Nur bei expliziter Aktivierung übermittelt diese Website veröffentlichte oder aktualisierte öffentliche URLs sowie einen lokal erzeugten Verifizierungsschlüssel an api.indexnow.org (IndexNow-Konsortium u. a. Microsoft Bing, Yandex, Seznam, Naver). Dabei werden keine personenbezogenen Besucherdaten übertragen.', 'lean-seo' ) . '</p>';
		$content .= '<p>' . esc_html__( 'Strukturierte Daten (Schema.org): Sofern im Ferienunterkunft-Schema einzelne Gästebewertungen eingetragen werden, erscheinen die hinterlegten Autorennamen und Bewertungstexte öffentlich im Quelltext der Seite.', 'lean-seo' ) . '</p>';

		wp_add_privacy_policy_content( 'Lean SEO', wp_kses_post( $content ) );
	}

	/**
	 * Flusht Rewrite-Regeln nach dem Speichern, falls Sitemap-, Robots- oder IndexNow-Optionen geändert wurden.
	 */
	public function maybe_flush_rewrites_after_save(): void {
		if ( SettingsSanitizer::consume_rewrite_flush_flag() ) {
			flush_rewrite_rules();
		}
	}

	/**
	 * Lädt Medien-Uploader, CSS und JS auf der Einstellungsseite.
	 *
	 * @param string $hook_suffix Hook suffix.
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, array( 'toplevel_page_lean-seo', 'settings_page_lean-seo' ), true ) ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'lean-seo-admin', LEAN_SEO_URL . 'assets/css/admin.css', array(), LEAN_SEO_VERSION );
		wp_enqueue_script( 'lean-seo-admin', LEAN_SEO_URL . 'assets/js/admin.js', array(), LEAN_SEO_VERSION, true );

		wp_localize_script(
			'lean-seo-admin',
			'leanSeoAdminData',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'a11yNonce' => wp_create_nonce( 'lean_seo_a11y_nonce' ),
			)
		);
	}

	/**
	 * Rendert Rahmen, Hinweise, Tab-Navigation und das aktive Tab-Template.
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$raw_options = get_option( 'lean_seo_settings', array() );
		$options     = is_array( $raw_options ) ? $raw_options : array();
		$tabs        = $this->get_tabs();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Lesende Admin-Tab- und Statushinweis-Parameter.
		$current_tab      = sanitize_key( (string) wp_unslash( $_GET['tab'] ?? 'general' ) );
		$settings_updated = sanitize_text_field( (string) wp_unslash( $_GET['settings-updated'] ?? '' ) );
		$updated          = ( 'true' === $settings_updated );
		$notice_deleted   = isset( $_GET['deleted'] );
		$notice_added     = isset( $_GET['added'] );
		$notice_clear_404 = isset( $_GET['cleared_404'] );
		$notice_del_404   = isset( $_GET['deleted_404'] );
		$notice_in_sent   = isset( $_GET['indexnow_sent'] );
		$notice_in_off    = isset( $_GET['indexnow_disabled'] );
		$notice_key_regen = isset( $_GET['key_regenerated'] );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! array_key_exists( $current_tab, $tabs ) ) {
			$current_tab = 'general';
		}
		?>
		<div class="lean-seo-admin-header-bar">
			<h1 class="lean-seo-admin-brand">
				Lean SEO
			</h1>
			<div class="lean-seo-admin-by">
				by CaroMate<span class="dot"></span>
			</div>
		</div>

		<div class="wrap lean-seo-wrap lean-seo-settings-wrap">
			<?php if ( $updated ) : ?>
				<div class="notice notice-success is-dismissible" style="margin: 0 0 20px 0;"><p><?php esc_html_e( 'Einstellungen erfolgreich gespeichert.', 'lean-seo' ); ?></p></div>
			<?php elseif ( $notice_deleted ) : ?>
				<div class="notice notice-success is-dismissible" style="margin: 0 0 20px 0;"><p><?php esc_html_e( 'Weiterleitung erfolgreich gelöscht.', 'lean-seo' ); ?></p></div>
			<?php elseif ( $notice_added ) : ?>
				<div class="notice notice-success is-dismissible" style="margin: 0 0 20px 0;"><p><?php esc_html_e( 'Weiterleitung erfolgreich angelegt.', 'lean-seo' ); ?></p></div>
			<?php elseif ( $notice_clear_404 ) : ?>
				<div class="notice notice-success is-dismissible" style="margin: 0 0 20px 0;"><p><?php esc_html_e( '404-Fehlerprotokoll geleert.', 'lean-seo' ); ?></p></div>
			<?php elseif ( $notice_del_404 ) : ?>
				<div class="notice notice-success is-dismissible" style="margin: 0 0 20px 0;"><p><?php esc_html_e( '404-Eintrag gelöscht.', 'lean-seo' ); ?></p></div>
			<?php elseif ( $notice_in_sent ) : ?>
				<div class="notice notice-success is-dismissible" style="margin: 0 0 20px 0;"><p><?php esc_html_e( 'URL erfolgreich an IndexNow übermittelt.', 'lean-seo' ); ?></p></div>
			<?php elseif ( $notice_in_off ) : ?>
				<div class="notice notice-warning is-dismissible" style="margin: 0 0 20px 0;"><p><?php esc_html_e( 'IndexNow ist deaktiviert. Bitte aktiviere IndexNow zuerst und speichere die Einstellungen.', 'lean-seo' ); ?></p></div>
			<?php elseif ( $notice_key_regen ) : ?>
				<div class="notice notice-success is-dismissible" style="margin: 0 0 20px 0;"><p><?php esc_html_e( 'IndexNow-Schlüssel erfolgreich neu generiert.', 'lean-seo' ); ?></p></div>
			<?php endif; ?>

			<nav class="lean-seo-tabs">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=lean-seo&tab=' . $slug ) ); ?>" class="lean-seo-tab <?php echo $slug === $current_tab ? 'is-active' : ''; ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="lean-tab-content-wrapper">
				<?php
				$view_file = LEAN_SEO_PATH . 'includes/admin/views/tab-' . $current_tab . '.php';
				if ( file_exists( $view_file ) ) {
					require $view_file;
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX-Handler: Speichert den Alt-Text eines Mediathek-Bildes.
	 */
	public function ajax_save_image_alt(): void {
		check_ajax_referer( 'lean_seo_a11y_nonce', 'nonce' );

		$attachment_id = absint( $_POST['attachment_id'] ?? 0 );
		$alt           = sanitize_text_field( wp_unslash( $_POST['alt'] ?? '' ) );

		if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Ungültiges Bild.', 'lean-seo' ) ) );
		}

		if ( ! current_user_can( 'edit_post', $attachment_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Keine Berechtigung für dieses Bild.', 'lean-seo' ) ) );
		}

		update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );
		wp_send_json_success( array( 'message' => __( 'Gespeichert!', 'lean-seo' ) ) );
	}
}
