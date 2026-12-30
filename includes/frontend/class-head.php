<?php
/**
 * Lean SEO Modul: Head.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Frontend;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;
use LeanSEO\Utils\VariableReplacer;

/**
 * Gibt technische SEO-Metadaten im <head> aus: Title, Description, Robots, Canonical und optionales Head-Cleanup.
 */
class Head {

	use HookerTrait;

	/**
	 * Registriert Hooks und initialisiert das Modul.
	 */
	public function __construct() {
		$this->filter( 'pre_get_document_title', 'render_title', 15 );

		// Standard-Robots-Tag von WordPress entfernen, um Duplikate zu vermeiden.
		remove_action( 'wp_head', 'wp_robots', 1 );

		$this->action( 'wp_head', 'render_head_tags', 1 );
		$this->action( 'wp_enqueue_scripts', 'enqueue_a11y_focus_style', 99 );

		// Optionales Head-Cleanup (Generator, Emojis, WLW, RSD, Shortlinks).
		$options = get_option( 'lean_seo_settings', array() );
		$cleanup = ! isset( $options['cleanup_wp_head'] ) || ! empty( $options['cleanup_wp_head'] );
		if ( $cleanup ) {
			$this->cleanup_wp_head();
		}
	}

	/**
	 * Erzeugt den optimierten <title>-Tag.
	 *
	 * @param mixed $title Title.
	 */
	public function render_title( $title ): string {
		$title     = (string) $title;
		$options   = get_option( 'lean_seo_settings', array() );
		$separator = ! empty( $options['separator'] ) ? $options['separator'] : '-';

		if ( is_front_page() ) {
			if ( is_singular() ) {
				$front_id     = (int) get_queried_object_id();
				$custom_title = $front_id > 0 ? (string) get_post_meta( $front_id, '_lean_seo_title', true ) : '';
				if ( ! empty( $custom_title ) ) {
					return VariableReplacer::replace( $custom_title, $front_id );
				}
			}
			$home_title = ! empty( $options['home_title'] ) ? $options['home_title'] : '%sitename% %sep% %sitedesc%';
			return VariableReplacer::replace( $home_title );
		}

		if ( is_singular() ) {
			$post_id      = (int) get_the_ID();
			$custom_title = (string) get_post_meta( $post_id, '_lean_seo_title', true );

			if ( ! empty( $custom_title ) ) {
				return VariableReplacer::replace( $custom_title, $post_id );
			}

			// Standard-Fallback für Beiträge und Seiten.
			$format = ! empty( $options['title_format'] ) ? $options['title_format'] : '%title% %sep% %sitename%';
			return VariableReplacer::replace( $format, $post_id );
		}

		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term && isset( $term->name ) ) {
				$term_title = (string) get_term_meta( $term->term_id, '_lean_seo_title', true );
				if ( ! empty( $term_title ) ) {
					return VariableReplacer::replace( $term_title );
				}
				return $term->name . ' ' . $separator . ' ' . get_bloginfo( 'name' );
			}
		}

		if ( is_search() ) {
			/* translators: %s: search query */
			return sprintf( __( 'Suche nach "%s"', 'lean-seo' ), get_search_query() ) . ' ' . $separator . ' ' . get_bloginfo( 'name' );
		}

		if ( is_404() ) {
			return __( 'Seite nicht gefunden', 'lean-seo' ) . ' ' . $separator . ' ' . get_bloginfo( 'name' );
		}

		return $title;
	}

	/**
	 * Gibt Meta-Description, Robots und Canonical im wp_head aus.
	 */
	public function render_head_tags(): void {
		remove_all_filters( 'wp_robots' );

		$this->output_meta_description();
		$this->output_robots();
		$this->output_canonical();
	}

	/**
	 * Gibt <meta name="description"> mit mehrstufigem Fallback aus.
	 */
	private function output_meta_description(): void {
		$description = '';
		$options     = get_option( 'lean_seo_settings', array() );

		if ( is_front_page() ) {
			$front_id    = is_singular() ? (int) get_queried_object_id() : 0;
			$is_locked   = $front_id > 0 && post_password_required( $front_id );
			$custom_desc = ( ! $is_locked && $front_id > 0 ) ? (string) get_post_meta( $front_id, '_lean_seo_description', true ) : '';

			if ( ! empty( $custom_desc ) ) {
				$description = VariableReplacer::replace( $custom_desc, $front_id );
			} elseif ( ! empty( $options['home_desc'] ) ) {
				$description = VariableReplacer::replace( (string) $options['home_desc'], $front_id > 0 ? $front_id : null );
			} else {
				$description = (string) get_bloginfo( 'description' );
			}
		} elseif ( is_singular() ) {
			$post_id = (int) get_the_ID();
			$post    = get_post( $post_id );
			if ( $post && ( post_password_required( $post ) || ! empty( $post->post_password ) ) ) {
				return;
			}

			$custom_desc = (string) get_post_meta( $post_id, '_lean_seo_description', true );

			if ( ! empty( $custom_desc ) ) {
				$description = VariableReplacer::replace( $custom_desc, $post_id );
			} elseif ( $post ) {
				// Fallback 1: Beitragsauszug.
				if ( ! empty( $post->post_excerpt ) ) {
					$description = $post->post_excerpt;
				} elseif ( ! empty( $post->post_content ) ) {
					// Fallback 2: Erste 155 Zeichen des bereinigten Inhalts.
					$clean_content = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
					$description   = wp_html_excerpt( $clean_content, 155, '...' );
				}
			}
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term && isset( $term->term_id ) ) {
				$term_desc = (string) get_term_meta( $term->term_id, '_lean_seo_description', true );
				if ( ! empty( $term_desc ) ) {
					$description = VariableReplacer::replace( $term_desc );
				} elseif ( ! empty( $term->description ) ) {
					$description = wp_strip_all_tags( $term->description );
				}
			}
		}

		$normalized  = preg_replace( '/\s+/', ' ', (string) $description );
		$description = trim( is_string( $normalized ) ? $normalized : (string) $description );
		if ( ! empty( $description ) ) {
			printf( "<meta name=\"description\" content=\"%s\" />\n", esc_attr( $description ) );
		}
	}

	/**
	 * Gibt <meta name="robots"> nach Google-Search-Central-Vorgaben aus.
	 */
	private function output_robots(): void {
		if ( ! (bool) get_option( 'blog_public' ) ) {
			echo "<meta name=\"robots\" content=\"noindex, follow\" />\n";
			return;
		}

		// Suche und 404 nicht indexieren.
		if ( is_search() || is_404() ) {
			echo "<meta name=\"robots\" content=\"noindex, follow\" />\n";
			return;
		}

		// Paginierte Archive (/page/2/) nicht indexieren, Links aber folgen.
		if ( is_paged() ) {
			echo "<meta name=\"robots\" content=\"noindex, follow\" />\n";
			return;
		}

		$directives = array();

		if ( is_singular() ) {
			$post_id      = (int) get_the_ID();
			$noindex      = (bool) get_post_meta( $post_id, '_lean_seo_noindex', true );
			$nofollow     = (bool) get_post_meta( $post_id, '_lean_seo_nofollow', true );
			$noimageindex = (bool) get_post_meta( $post_id, '_lean_seo_noimageindex', true );

			$directives[] = $noindex ? 'noindex' : 'index';
			$directives[] = $nofollow ? 'nofollow' : 'follow';

			if ( ! $noindex ) {
				$directives[] = 'max-snippet:-1';
				$directives[] = 'max-image-preview:large';
				$directives[] = 'max-video-preview:-1';
			}

			if ( $noimageindex ) {
				$directives[] = 'noimageindex';
			}
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term    = get_queried_object();
			$noindex = false;
			if ( $term && isset( $term->term_id ) ) {
				$noindex = (bool) get_term_meta( $term->term_id, '_lean_seo_noindex', true );
			}
			$directives[] = $noindex ? 'noindex' : 'index';
			$directives[] = 'follow';
			if ( ! $noindex ) {
				$directives[] = 'max-snippet:-1';
				$directives[] = 'max-image-preview:large';
				$directives[] = 'max-video-preview:-1';
			}
		} else {
			// Standard für Startseite und Archive.
			$directives = array( 'index', 'follow', 'max-snippet:-1', 'max-image-preview:large', 'max-video-preview:-1' );
		}

		printf( "<meta name=\"robots\" content=\"%s\" />\n", esc_attr( implode( ', ', $directives ) ) );
	}

	/**
	 * Gibt <link rel="canonical"> aus (inkl. optionaler Überschreibung und Paginierung).
	 */
	private function output_canonical(): void {
		$canonical_url = '';

		if ( is_singular() ) {
			$post_id = (int) get_the_ID();
			$custom  = (string) get_post_meta( $post_id, '_lean_seo_canonical', true );
			if ( ! empty( $custom ) ) {
				$canonical_url = esc_url_raw( $custom );
			} else {
				$canonical_url = (string) get_permalink( $post_id );
			}
		} elseif ( is_front_page() ) {
			$canonical_url = home_url( '/' );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term && isset( $term->term_id ) ) {
				$term_link = get_term_link( $term );
				if ( ! is_wp_error( $term_link ) ) {
					$canonical_url = $term_link;
				}
			}
		} elseif ( is_home() ) {
			$page_for_posts = (int) get_option( 'page_for_posts' );
			if ( $page_for_posts > 0 ) {
				$canonical_url = (string) get_permalink( $page_for_posts );
			} else {
				$canonical_url = home_url( '/' );
			}
		}

		// Paginierung (/page/2/) anhängen.
		if ( is_paged() && ! empty( $canonical_url ) ) {
			$paged         = (int) get_query_var( 'paged' );
			$canonical_url = trailingslashit( $canonical_url ) . user_trailingslashit( 'page/' . $paged, 'paged' );
		}

		if ( ! empty( $canonical_url ) ) {
			printf( "<link rel=\"canonical\" href=\"%s\" />\n", esc_url( $canonical_url ) );
		}
	}

	/**
	 * Registriert optionales :focus-visible-Fallback-CSS über die Enqueue-API.
	 */
	public function enqueue_a11y_focus_style(): void {
		$options = get_option( 'lean_seo_settings', array() );
		if ( is_array( $options ) && ! empty( $options['a11y_force_focus'] ) ) {
			wp_register_style( 'lean-seo-a11y-focus', false, array(), LEAN_SEO_VERSION );
			wp_enqueue_style( 'lean-seo-a11y-focus' );
			wp_add_inline_style(
				'lean-seo-a11y-focus',
				':focus-visible { outline: 2px solid #0B5A34 !important; outline-offset: 2px !important; }'
			);
		}
	}

	/**
	 * Entfernt unnötige WordPress-Head-Tags, Emoji-Skripte und Versionshinweise.
	 */
	public function cleanup_wp_head(): void {
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'rsd_link' );

		// Shortlinks entfernen (Konflikt mit Canonical).
		remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
		remove_action( 'template_redirect', 'wp_shortlink_header', 11 );

		// Legacy-Emoji-Skripte und -Styles entfernen.
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

		$this->filter( 'wp_resource_hints', 'remove_emoji_dns_prefetch', 10, 2 );
	}

	/**
	 * Entfernt den s.w.org-DNS-Prefetch-Hinweis für Emojis.
	 *
	 * @param array  $urls          Urls.
	 * @param string $relation_type Relation type.
	 */
	public function remove_emoji_dns_prefetch( array $urls, string $relation_type ): array {
		if ( 'dns-prefetch' === $relation_type ) {
			$urls = array_filter(
				$urls,
				function ( $url ) {
					return false === strpos( (string) $url, 's.w.org' );
				}
			);
		}
		return $urls;
	}
}
