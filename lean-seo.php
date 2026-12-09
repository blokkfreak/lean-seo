<?php
/**
 * Plugin Name:       Lean SEO
 * Plugin URI:        https://github.com/blokkfreak/lean-seo
 * Description:       Schlankes, performantes On-Page- und technisches SEO für WordPress ohne Ballast, ohne KI-Module und ohne Pflicht-Cloud-Dienste (IndexNow optional per Opt-in).
 * Version:           1.5.1
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            CaroMate.
 * Author URI:        https://caromate.de/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lean-seo
 */

declare(strict_types=1);

namespace LeanSEO;

defined( 'ABSPATH' ) || exit;

define( 'LEAN_SEO_VERSION', '1.5.1' );
define( 'LEAN_SEO_FILE', __FILE__ );
define( 'LEAN_SEO_PATH', plugin_dir_path( __FILE__ ) );
define( 'LEAN_SEO_URL', plugin_dir_url( __FILE__ ) );

// PSR-4-Autoloader für den Namespace LeanSEO\*
spl_autoload_register( static function ( string $class ): void {
	$prefix   = 'LeanSEO\\';
	$base_dir = LEAN_SEO_PATH . 'includes/';

	$len = strlen( $prefix );
	if ( strncmp( $prefix, $class, $len ) !== 0 ) {
		return;
	}

	$relative_class = substr( $class, $len );
	$file           = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

	if ( file_exists( $file ) ) {
		require_once $file;
	}
} );

/**
 * Zentrale Plugin-Klasse (Singleton).
 */
final class Plugin {

	private static ?Plugin $instance = null;

	public static function get(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->init();
	}

	/**
	 * Initialisiert Core-, Admin- und Frontend-Module.
	 */
	private function init(): void {
		// Core-Module (Admin und Frontend)
		new Core\PrimaryCategory();
		new Core\ArchiveController();
		new Core\RobotsAndLlms();
		new Core\IndexNow();
		new Sitemap\Sitemap();
		new Redirects\RedirectManager();
		new Redirects\NotFoundMonitor();

		// Admin-Module
		if ( is_admin() ) {
			new Admin\Settings();
			new Admin\PostMetabox();
			new Admin\PostColumns();
		}

		// Frontend-Module
		if ( ! is_admin() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
			new Frontend\Head();
			new Frontend\OpenGraph();
			new Schema\JsonLdGraph();
			new Frontend\ImageSeo();
			new Frontend\LinkOptimizer();
			new Frontend\Breadcrumbs();
			new Frontend\Shortcodes();
		}

		// Rewrite-Regeln bei Versionswechsel einmalig aktualisieren
		add_action( 'init', [ $this, 'maybe_flush_rewrites' ], 99 );

		do_action( 'lean_seo/loaded' );
	}

	/**
	 * Aktualisiert Rewrite-Regeln einmalig nach einem Plugin-Update.
	 */
	public function maybe_flush_rewrites(): void {
		$installed_version = get_option( 'lean_seo_version' );
		if ( $installed_version !== LEAN_SEO_VERSION ) {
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

/**
 * Liefert die Plugin-Instanz.
 */
function lean_seo(): Plugin {
	return Plugin::get();
}

/**
 * Gibt die Breadcrumb-Navigation direkt als HTML aus.
 *
 * @param array $args Optionale Parameter.
 */
function lean_seo_breadcrumbs( array $args = [] ): void {
	echo Frontend\Breadcrumbs::render( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Liefert die Breadcrumb-Navigation als HTML-String zurück.
 *
 * @param array $args Optionale Parameter.
 */
function get_lean_seo_breadcrumbs( array $args = [] ): string {
	return Frontend\Breadcrumbs::render( $args );
}

register_activation_hook( LEAN_SEO_FILE, [ __NAMESPACE__ . '\\Plugin', 'activate' ] );
register_deactivation_hook( LEAN_SEO_FILE, [ __NAMESPACE__ . '\\Plugin', 'deactivate' ] );

add_action( 'plugins_loaded', __NAMESPACE__ . '\\lean_seo' );
