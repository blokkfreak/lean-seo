<?php
/**
 * Lean SEO Modul: Archivecontroller.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Core;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;

/**
 * Leitet unnötige Autoren- und Datumsarchive per 301 auf die Startseite um.
 */
class ArchiveController {

	use HookerTrait;

	/**
	 * Options.
	 *
	 * @var array
	 */
	private array $options;

	/**
	 * Registriert Hooks und initialisiert das Modul.
	 */
	public function __construct() {
		$options       = get_option( 'lean_seo_settings', array() );
		$this->options = is_array( $options ) ? $options : array();

		$this->action( 'template_redirect', 'handle_archive_redirects', 1 );
	}

	/**
	 * Leitet Autoren- und Datumsarchive auf die Startseite um, sofern aktiviert.
	 */
	public function handle_archive_redirects(): void {
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}

		$disable_author = ! isset( $this->options['disable_author_archives'] ) || ! empty( $this->options['disable_author_archives'] );
		$disable_date   = ! isset( $this->options['disable_date_archives'] ) || ! empty( $this->options['disable_date_archives'] );

		if ( $disable_author && is_author() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}

		if ( $disable_date && is_date() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/**
	 * Prüft, ob die Website höchstens einen Autor mit veröffentlichten Beiträgen hat.
	 */
	public static function has_single_author(): bool {
		$users = get_users(
			array(
				'capability'          => array( 'edit_posts' ),
				'has_published_posts' => true,
				'number'              => 2,
				'fields'              => 'ID',
			)
		);

		return count( $users ) <= 1;
	}
}
