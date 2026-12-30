<?php
/**
 * Lean SEO Modul: Sitemap.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Sitemap;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;
use WP_Post;
use WP_Query;

/**
 * Transient-gecachte XML-Sitemap mit <image:image>-Tags, Noindex-Ausschluss und XSL-Stylesheet.
 */
class Sitemap {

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

		// Standardmäßig aktiv.
		if ( isset( $this->options['enable_sitemap'] ) && empty( $this->options['enable_sitemap'] ) ) {
			return;
		}

		// Native WordPress-Sitemap deaktivieren, um Konflikte zu vermeiden.
		add_filter( 'wp_sitemaps_enabled', '__return_false' );

		$this->action( 'init', 'add_rewrite_rules' );
		$this->filter( 'query_vars', 'register_query_vars' );
		$this->action( 'template_redirect', 'render_sitemap', 0 );

		// Cache-Invalidierung bei Inhaltsänderungen.
		$this->action( 'save_post', 'invalidate_cache' );
		$this->action( 'deleted_post', 'invalidate_cache' );
		$this->action( 'transition_post_status', 'on_status_transition', 10, 2 );
	}

	/**
	 * Rewrite-Regeln für /sitemap_index.xml und /{post_type}-sitemap.xml registrieren.
	 */
	public function add_rewrite_rules(): void {
		add_rewrite_rule( '^sitemap_index\.xml$', 'index.php?lean_seo_sitemap=index', 'top' );
		add_rewrite_rule( '^([a-z0-9_-]+)-sitemap\.xml$', 'index.php?lean_seo_sitemap=$matches[1]', 'top' );
	}

	/**
	 * Query-Variable für Sitemap-Anfragen registrieren.
	 *
	 * @param array $vars Öffentliche Query-Variablen.
	 * @return array
	 */
	public function register_query_vars( array $vars ): array {
		$vars[] = 'lean_seo_sitemap';
		return $vars;
	}

	/**
	 * Invalidiert den Cache bei Wechsel von oder nach "publish".
	 *
	 * @param string $new_status New status.
	 * @param string $old_status Old status.
	 */
	public function on_status_transition( string $new_status, string $old_status ): void {
		if ( 'publish' === $new_status || 'publish' === $old_status ) {
			$this->invalidate_cache();
		}
	}

	/**
	 * Löscht alle Sitemap-Transients.
	 */
	public function invalidate_cache(): void {
		delete_transient( 'lean_seo_sitemap_index' );

		$post_types = get_post_types( array( 'public' => true ) );
		foreach ( $post_types as $pt ) {
			delete_transient( 'lean_seo_sitemap_' . $pt );
		}
	}

	/**
	 * Liefert die angeforderte XML-Sitemap aus dem Cache oder generiert sie neu.
	 */
	public function render_sitemap(): void {
		$this->maybe_redirect_legacy_sitemaps();

		$sitemap_type = get_query_var( 'lean_seo_sitemap' );
		if ( empty( $sitemap_type ) ) {
			return;
		}

		$this->maybe_redirect_non_canonical_host( (string) $sitemap_type );

		if ( '0' === (string) get_option( 'blog_public' ) ) {
			status_header( 404 );
			nocache_headers();
			exit;
		}

		$transient_key = 'lean_seo_sitemap_' . sanitize_key( $sitemap_type );
		$xml           = get_transient( $transient_key );

		if ( false === $xml ) {
			if ( 'index' === $sitemap_type ) {
				$xml = $this->build_sitemap_index();
			} else {
				$xml = $this->build_post_type_sitemap( $sitemap_type );
			}

			if ( ! empty( $xml ) ) {
				set_transient( $transient_key, $xml, DAY_IN_SECONDS );
			}
		}

		if ( empty( $xml ) ) {
			status_header( 404 );
			nocache_headers();
			exit;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard-Konstante für WordPress-Caching-Plugins.
		}

		status_header( 200 );
		header( 'Content-Type: text/xml; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex, follow' );
		header( 'X-Content-Type-Options: nosniff' );

		echo $xml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Leitet /sitemap.xml und /wp-sitemap.xml per 301 auf /sitemap_index.xml um.
	 */
	private function maybe_redirect_legacy_sitemaps(): void {
		$raw_uri = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Direkt darunter bereinigt.
		if ( '' === $raw_uri ) {
			return;
		}

		$request_path = (string) wp_parse_url( sanitize_text_field( $raw_uri ), PHP_URL_PATH );
		$home_path    = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );

		if ( '' !== $home_path && '/' !== $home_path && 0 === strpos( $request_path, $home_path ) ) {
			$request_path = substr( $request_path, strlen( $home_path ) );
		}

		$relative_path = ltrim( $request_path, '/' );
		if ( 'sitemap.xml' !== $relative_path && 'wp-sitemap.xml' !== $relative_path ) {
			return;
		}

		if ( '0' === (string) get_option( 'blog_public' ) ) {
			status_header( 404 );
			nocache_headers();
			exit;
		}

		wp_safe_redirect( home_url( '/sitemap_index.xml' ), 301, 'Lean SEO' );
		exit;
	}

	/**
	 * Leitet Sitemap-Anfragen über nicht-kanonische Hosts (z. B. www vs. non-www) per 301 um.
	 *
	 * @param string $sitemap_type Sitemap type.
	 */
	private function maybe_redirect_non_canonical_host( string $sitemap_type ): void {
		$raw_host = isset( $_SERVER['HTTP_HOST'] ) && is_string( $_SERVER['HTTP_HOST'] ) ? wp_unslash( $_SERVER['HTTP_HOST'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Direkt darunter bereinigt.
		if ( '' === $raw_host ) {
			return;
		}

		$canonical_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$request_host   = strtolower( (string) wp_parse_url( 'http://' . sanitize_text_field( $raw_host ), PHP_URL_HOST ) );

		if ( '' === $canonical_host || '' === $request_host || $canonical_host === $request_host ) {
			return;
		}

		$target_path = ( 'index' === $sitemap_type )
			? '/sitemap_index.xml'
			: '/' . sanitize_key( $sitemap_type ) . '-sitemap.xml';

		wp_safe_redirect( home_url( $target_path ), 301, 'Lean SEO' );
		exit;
	}

	/**
	 * Erzeugt die Sitemap-Index-XML.
	 */
	private function build_sitemap_index(): string {
		$post_types = $this->get_supported_post_types();
		$xsl_url    = esc_url( LEAN_SEO_URL . 'assets/xsl/sitemap.xsl' );

		$output  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$output .= '<?xml-stylesheet type="text/xsl" href="' . $xsl_url . '"?>' . "\n";
		$output .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

		foreach ( $post_types as $pt ) {
			$latest_post = get_posts(
				array(
					'post_type'      => $pt,
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'orderby'        => 'modified',
					'order'          => 'DESC',
					'has_password'   => false,
					'fields'         => 'ids',
					'meta_query'     => $this->get_noindex_meta_query(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Sitemap-Ausgabe wird 24h gecacht.
				)
			);

			if ( empty( $latest_post ) ) {
				continue;
			}

			$modified_time = get_post_modified_time( 'c', true, $latest_post[0] );
			$sitemap_url   = home_url( '/' . $pt . '-sitemap.xml' );

			$output .= "\t<sitemap>\n";
			$output .= "\t\t<loc>" . esc_url( $sitemap_url ) . "</loc>\n";
			if ( $modified_time ) {
				$output .= "\t\t<lastmod>" . esc_html( $modified_time ) . "</lastmod>\n";
			}
			$output .= "\t</sitemap>\n";
		}

		$output .= '</sitemapindex>';

		return $output;
	}

	/**
	 * Erzeugt die Sitemap für einen Beitragstyp inkl. optionaler <image:image>-Tags.
	 *
	 * @param string $post_type Post type.
	 */
	private function build_post_type_sitemap( string $post_type ): string {
		$post_types = $this->get_supported_post_types();
		if ( ! in_array( $post_type, $post_types, true ) ) {
			return '';
		}

		$include_images = ! isset( $this->options['sitemap_include_images'] ) || ! empty( $this->options['sitemap_include_images'] );
		$xsl_url        = esc_url( LEAN_SEO_URL . 'assets/xsl/sitemap.xsl' );

		$query = new WP_Query(
			array(
				'post_type'              => $post_type,
				'post_status'            => 'publish',
				'posts_per_page'         => 1000, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- XML-Sitemap-Erzeugung (per Transient gecacht).
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'has_password'           => false,
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'meta_query'             => $this->get_noindex_meta_query(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Sitemap-Ausgabe wird 24h gecacht.
			)
		);

		if ( ! $query->have_posts() ) {
			return '';
		}

		$output  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$output .= '<?xml-stylesheet type="text/xsl" href="' . $xsl_url . '"?>' . "\n";
		$output .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"';
		if ( $include_images ) {
			$output .= ' xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"';
		}
		$output .= '>' . "\n";

		while ( $query->have_posts() ) {
			$query->the_post();
			$post_id   = get_the_ID();
			$permalink = get_permalink( $post_id );
			$modified  = get_the_modified_date( 'c' );

			$output .= "\t<url>\n";
			$output .= "\t\t<loc>" . esc_url( $permalink ) . "</loc>\n";
			$output .= "\t\t<lastmod>" . esc_html( $modified ) . "</lastmod>\n";

			if ( $include_images ) {
				$post_obj = get_post( $post_id );
				if ( $post_obj instanceof WP_Post ) {
					$images = $this->get_post_images( $post_obj );
					foreach ( $images as $image_url ) {
						$output .= "\t\t<image:image>\n";
						$output .= "\t\t\t<image:loc>" . esc_url( $image_url ) . "</image:loc>\n";
						$output .= "\t\t</image:image>\n";
					}
				}
			}

			$output .= "\t</url>\n";
		}
		wp_reset_postdata();

		$output .= '</urlset>';

		return $output;
	}

	/**
	 * Sammelt Beitragsbild und Inhaltsbilder (max. 50 pro Beitrag).
	 *
	 * @param WP_Post $post Post.
	 * @return array<int, string>
	 */
	private function get_post_images( WP_Post $post ): array {
		$images    = array();
		$seen_urls = array();

		$thumb_id = get_post_thumbnail_id( $post->ID );
		if ( $thumb_id ) {
			$thumb_url = wp_get_attachment_image_url( $thumb_id, 'full' );
			if ( $thumb_url ) {
				$images[]                = $thumb_url;
				$seen_urls[ $thumb_url ] = true;
			}
		}

		if ( ! empty( $post->post_content ) && preg_match_all( '/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', $post->post_content, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				if ( count( $images ) >= 50 ) {
					break;
				}

				$src = $match[1];

				if ( 0 === strpos( $src, 'data:' ) || empty( $src ) ) {
					continue;
				}

				if ( 0 === strpos( $src, '//' ) ) {
					$scheme = (string) wp_parse_url( home_url(), PHP_URL_SCHEME );
					$src    = ( '' !== $scheme ? $scheme : 'https' ) . ':' . $src;
				} elseif ( 0 === strpos( $src, '/' ) ) {
					$src = home_url( $src );
				}

				if ( isset( $seen_urls[ $src ] ) ) {
					continue;
				}

				$images[]          = $src;
				$seen_urls[ $src ] = true;
			}
		}

		return $images;
	}

	/**
	 * Meta-Query zum Ausschluss von Beiträgen mit Noindex.
	 */
	private function get_noindex_meta_query(): array {
		return array(
			'relation' => 'OR',
			array(
				'key'     => '_lean_seo_noindex',
				'value'   => '1',
				'compare' => '!=',
			),
			array(
				'key'     => '_lean_seo_noindex',
				'compare' => 'NOT EXISTS',
			),
		);
	}

	/**
	 * Liefert alle unterstützten öffentlichen Beitragstypen (ohne Attachments).
	 */
	private function get_supported_post_types(): array {
		$types = get_post_types( array( 'public' => true ), 'names' );
		unset( $types['attachment'] );

		return (array) apply_filters( 'lean_seo/sitemap/post_types', array_values( $types ) ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Bestehender öffentlicher Hook-Name.
	}
}
