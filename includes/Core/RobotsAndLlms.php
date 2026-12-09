<?php
declare(strict_types=1);

namespace LeanSEO\Core;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;

/**
 * Erzeugt die virtuelle robots.txt und stellt den Markdown-Endpunkt /llms.txt bereit.
 */
class RobotsAndLlms {

	use HookerTrait;

	private array $options;

	public function __construct() {
		$options       = get_option( 'lean_seo_settings', [] );
		$this->options = is_array( $options ) ? $options : [];

		$this->filter( 'robots_txt', 'generate_robots_txt', 10, 2 );

		$this->action( 'init', 'add_rewrite_rules' );
		$this->filter( 'query_vars', 'register_query_vars' );
		$this->action( 'template_redirect', 'render_llms_txt', 0 );
	}

	/**
	 * Rewrite-Regel für /llms.txt registrieren.
	 */
	public function add_rewrite_rules(): void {
		add_rewrite_rule( '^llms\.txt$', 'index.php?lean_seo_llms_txt=1', 'top' );
	}

	/**
	 * Query-Variable für /llms.txt registrieren.
	 *
	 * @param array $vars Öffentliche Query-Variablen.
	 * @return array
	 */
	public function register_query_vars( array $vars ): array {
		$vars[] = 'lean_seo_llms_txt';
		return $vars;
	}

	/**
	 * Prüft, ob eine physische robots.txt im Webroot existiert.
	 */
	public static function has_physical_robots_txt(): bool {
		if ( function_exists( 'get_home_path' ) ) {
			$home_path = get_home_path();
			if ( ! empty( $home_path ) && file_exists( $home_path . 'robots.txt' ) ) {
				return true;
			}
		}

		if ( defined( 'ABSPATH' ) && file_exists( ABSPATH . 'robots.txt' ) ) {
			return true;
		}

		$doc_root = sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ?? '' ) );
		if ( ! empty( $doc_root ) && file_exists( rtrim( $doc_root, '/\\' ) . '/robots.txt' ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Generiert die virtuelle robots.txt.
	 *
	 * @param mixed $output Standardausgabe von WordPress.
	 * @param mixed $public Ob die Website für Suchmaschinen sichtbar ist.
	 */
	public function generate_robots_txt( $output, $public = true ): string {
		$output = (string) $output;

		if ( empty( $public ) ) {
			return $output;
		}

		if ( ! empty( $this->options['custom_robots_txt'] ) ) {
			return trim( (string) $this->options['custom_robots_txt'] ) . "\n";
		}

		$sitemap_url = home_url( '/sitemap_index.xml' );

		$rules  = "User-agent: *\n";
		$rules .= "Disallow: /wp-admin/\n";
		$rules .= "Allow: /wp-admin/admin-ajax.php\n";
		$rules .= "Disallow: /?s=\n";
		$rules .= "Disallow: /search/\n";
		$rules .= "\n";
		$rules .= 'Sitemap: ' . esc_url( $sitemap_url ) . "\n";

		return $rules;
	}

	/**
	 * Gibt /llms.txt als strukturiertes Markdown aus.
	 */
	public function render_llms_txt(): void {
		$is_llms = get_query_var( 'lean_seo_llms_txt' );
		if ( empty( $is_llms ) ) {
			return;
		}

		// Wenn Suchmaschinen ausgeschlossen sind, keine Inhalte über /llms.txt ausliefern
		if ( '0' === (string) get_option( 'blog_public' ) ) {
			status_header( 404 );
			exit;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}

		status_header( 200 );
		header( 'Content-Type: text/plain; charset=UTF-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: all' );

		if ( ! empty( $this->options['custom_llms_txt'] ) ) {
			echo trim( (string) $this->options['custom_llms_txt'] ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text endpoint
			exit;
		}

		$site_name = get_bloginfo( 'name' );
		$site_desc = get_bloginfo( 'description' );
		$home_desc = ! empty( $this->options['home_desc'] ) ? (string) $this->options['home_desc'] : $site_desc;

		echo '# ' . esc_html( $site_name ) . "\n\n";
		if ( ! empty( $site_desc ) ) {
			echo '> ' . esc_html( $site_desc ) . "\n\n";
		}

		if ( ! empty( $home_desc ) ) {
			echo '## ' . esc_html__( 'Übersicht', 'lean-seo' ) . "\n";
			echo esc_html( $home_desc ) . "\n\n";
		}

		$pages = get_pages( [
			'number'      => 20,
			'sort_column' => 'menu_order,post_title',
			'post_status' => 'publish',
		] );

		if ( ! empty( $pages ) ) {
			$lines = [];
			foreach ( $pages as $page ) {
				if ( ! empty( $page->post_password ) ) {
					continue;
				}
				if ( (bool) get_post_meta( $page->ID, '_lean_seo_noindex', true ) ) {
					continue;
				}

				$page_title = get_the_title( $page->ID );
				$page_url   = get_permalink( $page->ID );
				$page_desc  = (string) get_post_meta( $page->ID, '_lean_seo_description', true );

				if ( empty( $page_desc ) && ! empty( $page->post_excerpt ) ) {
					$page_desc = $page->post_excerpt;
				}

				$line = '- [' . esc_html( $page_title ) . '](' . esc_url( $page_url ) . ')';
				if ( ! empty( $page_desc ) ) {
					$line .= ': ' . esc_html( wp_strip_all_tags( $page_desc ) );
				}
				$lines[] = $line;
			}

			if ( ! empty( $lines ) ) {
				echo '## ' . esc_html__( 'Wichtige Seiten & Inhalte', 'lean-seo' ) . "\n";
				echo implode( "\n", $lines ) . "\n\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Zeilen einzeln escaped
			}
		}

		$biz_name = (string) ( $this->options['business_name'] ?? '' );
		$phone    = (string) ( $this->options['telephone'] ?? '' );
		$street   = (string) ( $this->options['street'] ?? '' );
		$city     = (string) ( $this->options['city'] ?? '' );

		if ( ! empty( $biz_name ) || ! empty( $phone ) || ! empty( $city ) ) {
			echo '## ' . esc_html__( 'Kontakt & Standort', 'lean-seo' ) . "\n";
			if ( ! empty( $biz_name ) ) {
				echo '- **' . esc_html__( 'Unternehmen:', 'lean-seo' ) . '** ' . esc_html( $biz_name ) . "\n";
			}
			if ( ! empty( $street ) || ! empty( $city ) ) {
				echo '- **' . esc_html__( 'Adresse:', 'lean-seo' ) . '** ' . esc_html( trim( $street . ', ' . ( $this->options['zip'] ?? '' ) . ' ' . $city ) ) . "\n";
			}
			if ( ! empty( $phone ) ) {
				echo '- **' . esc_html__( 'Telefon:', 'lean-seo' ) . '** ' . esc_html( $phone ) . "\n";
			}
			echo "\n";
		}

		exit;
	}
}
