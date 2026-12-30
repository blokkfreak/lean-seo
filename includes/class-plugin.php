<?php
/**
 * Zentrale Plugin-Klasse für Lean SEO.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO;

defined( 'ABSPATH' ) || exit;

/**
 * Zentrale Plugin-Klasse (Singleton).
 */
final class Plugin {

	/**
	 * Singleton-Instanz.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Liefert die Plugin-Instanz.
	 *
	 * @return Plugin
	 */
	public static function get(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialisiert alle Plugin-Module.
	 */
	private function __construct() {
		$this->init();
	}

	/**
	 * Initialisiert Core-, Admin- und Frontend-Module.
	 */
	private function init(): void {
		// Core-Module (Admin und Frontend).
		new Core\PrimaryCategory();
		new Core\ArchiveController();
		new Core\RobotsAndLlms();
		new Core\IndexNow();
		new Sitemap\Sitemap();
		new Redirects\RedirectManager();
		new Redirects\NotFoundMonitor();

		// Admin-Module.
		if ( is_admin() ) {
			new Admin\Settings();
			new Admin\PostMetabox();
			new Admin\PostColumns();
		}

		// Selbstgehosteter Plugin-Updater (nur im Backend, WP-Cron oder WP-CLI).
		if ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			new Core\Updater( LEAN_SEO_FILE, 'lean-seo', LEAN_SEO_VERSION, LEAN_SEO_UPDATE_URL );
		}

		// Frontend-Module.
		if ( ! is_admin() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
			new Frontend\Head();
			new Frontend\OpenGraph();
			new Schema\JsonLdGraph();
			new Frontend\ImageSeo();
			new Frontend\LinkOptimizer();
			new Frontend\Breadcrumbs();
			new Frontend\Shortcodes();
		}

		// Rewrite-Regeln bei Versionswechsel einmalig aktualisieren.
		add_action( 'init', array( $this, 'maybe_flush_rewrites' ), 99 );

		do_action( 'lean_seo/loaded' ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Bestehender öffentlicher Hook-Name.
	}

	/**
	 * Aktualisiert Rewrite-Regeln einmalig nach einem Plugin-Update.
	 */
	public function maybe_flush_rewrites(): void {
		$installed_version = get_option( 'lean_seo_version' );
		if ( LEAN_SEO_VERSION !== $installed_version ) {
			$robots_llms = new Core\RobotsAndLlms();
			$robots_llms->add_rewrite_rules();
			$sitemap = new Sitemap\Sitemap();
			$sitemap->add_rewrite_rules();
			$indexnow = new Core\IndexNow();
			$indexnow->add_rewrite_rules();
			flush_rewrite_rules();
			update_option( 'lean_seo_version', LEAN_SEO_VERSION );
		}
	}

	/**
	 * Aktivierungsroutine: Rewrite-Regeln registrieren und flushen.
	 */
	public static function activate(): void {
		$sitemap = new Sitemap\Sitemap();
		$sitemap->add_rewrite_rules();
		$robots_llms = new Core\RobotsAndLlms();
		$robots_llms->add_rewrite_rules();
		$indexnow = new Core\IndexNow();
		$indexnow->add_rewrite_rules();
		flush_rewrite_rules();
		update_option( 'lean_seo_version', LEAN_SEO_VERSION );
	}

	/**
	 * Deaktivierungsroutine: Rewrite-Regeln bereinigen.
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
