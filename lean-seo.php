<?php
/**
 * Plugin Name:       Lean SEO
 * Plugin URI:        https://github.com/blokkfreak/lean-seo
 * Description:       Schlankes, performantes On-Page- und technisches SEO für WordPress ohne Ballast, ohne KI-Module und ohne Pflicht-Cloud-Dienste (IndexNow optional per Opt-in).
 * Version:           1.5.4
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            CaroMate.
 * Author URI:        https://caromate.de/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI:        https://github.com/blokkfreak/lean-seo
 * Text Domain:       lean-seo
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO;

defined( 'ABSPATH' ) || exit;

define( 'LEAN_SEO_VERSION', '1.5.4' );
define( 'LEAN_SEO_FILE', __FILE__ );
define( 'LEAN_SEO_PATH', plugin_dir_path( __FILE__ ) );
define( 'LEAN_SEO_URL', plugin_dir_url( __FILE__ ) );
define( 'LEAN_SEO_UPDATE_URL', 'https://github.com/blokkfreak/lean-seo/releases/latest/download/update.json' );

require_once LEAN_SEO_PATH . 'includes/utils/trait-hookertrait.php';
require_once LEAN_SEO_PATH . 'includes/utils/class-variablereplacer.php';
require_once LEAN_SEO_PATH . 'includes/core/class-primarycategory.php';
require_once LEAN_SEO_PATH . 'includes/core/class-archivecontroller.php';
require_once LEAN_SEO_PATH . 'includes/core/class-robotsandllms.php';
require_once LEAN_SEO_PATH . 'includes/core/class-indexnow.php';
require_once LEAN_SEO_PATH . 'includes/core/class-updater.php';
require_once LEAN_SEO_PATH . 'includes/sitemap/class-sitemap.php';
require_once LEAN_SEO_PATH . 'includes/redirects/class-redirectmanager.php';
require_once LEAN_SEO_PATH . 'includes/redirects/class-notfoundmonitor.php';
require_once LEAN_SEO_PATH . 'includes/schema/class-jsonldgraph.php';
require_once LEAN_SEO_PATH . 'includes/admin/class-settingssanitizer.php';
require_once LEAN_SEO_PATH . 'includes/admin/class-settings.php';
require_once LEAN_SEO_PATH . 'includes/admin/class-postmetabox.php';
require_once LEAN_SEO_PATH . 'includes/admin/class-postcolumns.php';
require_once LEAN_SEO_PATH . 'includes/frontend/class-head.php';
require_once LEAN_SEO_PATH . 'includes/frontend/class-opengraph.php';
require_once LEAN_SEO_PATH . 'includes/frontend/class-imageseo.php';
require_once LEAN_SEO_PATH . 'includes/frontend/class-linkoptimizer.php';
require_once LEAN_SEO_PATH . 'includes/frontend/class-breadcrumbs.php';
require_once LEAN_SEO_PATH . 'includes/frontend/class-shortcodes.php';
require_once LEAN_SEO_PATH . 'includes/template-tags.php';
require_once LEAN_SEO_PATH . 'includes/class-plugin.php';

/**
 * Liefert die Plugin-Instanz.
 *
 * @return Plugin
 */
function lean_seo(): Plugin {
	return Plugin::get();
}

/**
 * Gibt die Breadcrumb-Navigation direkt als HTML aus.
 *
 * @param array<string, mixed> $args Optionale Parameter.
 */
function lean_seo_breadcrumbs( array $args = array() ): void {
	echo Frontend\Breadcrumbs::render( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intern vollständig escaped.
}

/**
 * Liefert die Breadcrumb-Navigation als HTML-String zurück.
 *
 * @param array<string, mixed> $args Optionale Parameter.
 * @return string
 */
function get_lean_seo_breadcrumbs( array $args = array() ): string { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Bestehende öffentliche Template-API.
	return Frontend\Breadcrumbs::render( $args );
}

register_activation_hook( LEAN_SEO_FILE, array( __NAMESPACE__ . '\\Plugin', 'activate' ) );
register_deactivation_hook( LEAN_SEO_FILE, array( __NAMESPACE__ . '\\Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', __NAMESPACE__ . '\\lean_seo' );
