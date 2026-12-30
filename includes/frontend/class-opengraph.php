<?php
/**
 * Lean SEO Modul: Opengraph.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Frontend;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;
use LeanSEO\Utils\VariableReplacer;

/**
 * Gibt OpenGraph-Tags im <head> mit mehrstufiger Fallback-Kette aus.
 */
class OpenGraph {

	use HookerTrait;

	/**
	 * Registriert Hooks und initialisiert das Modul.
	 */
	public function __construct() {
		$this->action( 'wp_head', 'render_opengraph_tags', 5 );
	}

	/**
	 * Gibt die OpenGraph-Meta-Tags im <head> aus.
	 */
	public function render_opengraph_tags(): void {
		if ( is_404() || is_search() ) {
			return;
		}

		$tags = array(
			'og:locale'      => get_locale(),
			'og:type'        => is_singular( 'post' ) ? 'article' : 'website',
			'og:site_name'   => get_bloginfo( 'name' ),
			'og:url'         => $this->get_url(),
			'og:title'       => $this->get_title(),
			'og:description' => $this->get_description(),
		);

		// Vorschaubild inkl. Abmessungen.
		$image_data = $this->get_image();
		if ( ! empty( $image_data['url'] ) ) {
			$tags['og:image'] = $image_data['url'];
			if ( ! empty( $image_data['width'] ) ) {
				$tags['og:image:width'] = (string) $image_data['width'];
			}
			if ( ! empty( $image_data['height'] ) ) {
				$tags['og:image:height'] = (string) $image_data['height'];
			}
		}

		// Zeitstempel für Beiträge.
		if ( is_singular( 'post' ) ) {
			$post = get_post();
			if ( $post ) {
				$tags['article:published_time'] = get_the_date( 'c', $post );
				$tags['article:modified_time']  = get_the_modified_date( 'c', $post );
			}
		}

		// Tags ausgeben.
		echo "<!-- Lean SEO OpenGraph -->\n";
		foreach ( $tags as $property => $content ) {
			if ( ! empty( $content ) ) {
				printf( "<meta property=\"%s\" content=\"%s\" />\n", esc_attr( $property ), esc_attr( $content ) );
			}
		}
		echo "<!-- /Lean SEO OpenGraph -->\n";
	}

	/**
	 * Ermittelt die kanonische OpenGraph-URL.
	 */
	private function get_url(): string {
		if ( is_singular() ) {
			return (string) get_permalink();
		}
		if ( is_front_page() ) {
			return home_url( '/' );
		}
		return home_url( add_query_arg( array(), $GLOBALS['wp']->request ?? '' ) );
	}

	/**
	 * Ermittelt den OpenGraph-Titel mit Fallback-Kette.
	 */
	private function get_title(): string {
		$post_id = (int) get_queried_object_id();

		if ( is_front_page() ) {
			if ( is_singular() && $post_id > 0 ) {
				$og_title = (string) get_post_meta( $post_id, '_lean_seo_og_title', true );
				if ( ! empty( $og_title ) ) {
					return VariableReplacer::replace( $og_title, $post_id );
				}
				$seo_title = (string) get_post_meta( $post_id, '_lean_seo_title', true );
				if ( ! empty( $seo_title ) ) {
					return VariableReplacer::replace( $seo_title, $post_id );
				}
			}
			$options = get_option( 'lean_seo_settings', array() );
			if ( ! empty( $options['home_title'] ) ) {
				return VariableReplacer::replace( (string) $options['home_title'], $post_id > 0 ? $post_id : null );
			}
			return get_bloginfo( 'name' ) . ' - ' . get_bloginfo( 'description' );
		}

		if ( is_singular() && $post_id > 0 ) {
			// 1. Eigener OG-Titel
			$og_title = (string) get_post_meta( $post_id, '_lean_seo_og_title', true );
			if ( ! empty( $og_title ) ) {
				return VariableReplacer::replace( $og_title, $post_id );
			}

			// 2. Eigener SEO-Titel
			$seo_title = (string) get_post_meta( $post_id, '_lean_seo_title', true );
			if ( ! empty( $seo_title ) ) {
				return VariableReplacer::replace( $seo_title, $post_id );
			}

			// 3. Beitragstitel + Website-Name
			return get_the_title( $post_id ) . ' - ' . get_bloginfo( 'name' );
		}

		return wp_get_document_title();
	}

	/**
	 * Ermittelt die OpenGraph-Beschreibung mit Fallback-Kette.
	 */
	private function get_description(): string {
		$post_id = (int) get_queried_object_id();

		if ( is_front_page() ) {
			$is_locked = is_singular() && $post_id > 0 && post_password_required( $post_id );
			if ( ! $is_locked && is_singular() && $post_id > 0 ) {
				$og_desc = (string) get_post_meta( $post_id, '_lean_seo_og_description', true );
				if ( ! empty( $og_desc ) ) {
					return VariableReplacer::replace( $og_desc, $post_id );
				}
				$seo_desc = (string) get_post_meta( $post_id, '_lean_seo_description', true );
				if ( ! empty( $seo_desc ) ) {
					return VariableReplacer::replace( $seo_desc, $post_id );
				}
			}
			$options = get_option( 'lean_seo_settings', array() );
			if ( ! empty( $options['home_desc'] ) ) {
				return VariableReplacer::replace( (string) $options['home_desc'], $post_id > 0 ? $post_id : null );
			}
			return (string) get_bloginfo( 'description' );
		}

		if ( is_singular() && $post_id > 0 ) {
			$post = get_post( $post_id );
			if ( $post && ( post_password_required( $post ) || ! empty( $post->post_password ) ) ) {
				return '';
			}

			// 1. Eigene OG-Beschreibung
			$og_desc = (string) get_post_meta( $post_id, '_lean_seo_og_description', true );
			if ( ! empty( $og_desc ) ) {
				return VariableReplacer::replace( $og_desc, $post_id );
			}

			// 2. Eigene SEO-Beschreibung
			$seo_desc = (string) get_post_meta( $post_id, '_lean_seo_description', true );
			if ( ! empty( $seo_desc ) ) {
				return VariableReplacer::replace( $seo_desc, $post_id );
			}

			// 3. Auszug oder erste 155 Zeichen des Inhalts
			if ( $post ) {
				if ( ! empty( $post->post_excerpt ) ) {
					return trim( $post->post_excerpt );
				}
				if ( ! empty( $post->post_content ) ) {
					$clean = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
					return wp_html_excerpt( $clean, 155, '...' );
				}
			}
		}

		return '';
	}

	/**
	 * Ermittelt OpenGraph-Bild und Abmessungen (Beitrags-OG -> Beitragsbild -> Standardbild -> Website-Icon).
	 */
	private function get_image(): array {
		$image_data = array(
			'url'    => '',
			'width'  => 0,
			'height' => 0,
		);

		$post_id = get_queried_object_id();

		// 1. Eigenes OG-Bild am Beitrag (bei Passwortschutz nicht preisgeben)
		$is_protected = is_singular() && $post_id > 0 && ( post_password_required( $post_id ) || ! empty( get_post_field( 'post_password', $post_id ) ) );
		if ( is_singular() && $post_id > 0 && ! $is_protected ) {
			$custom_img_id = (int) get_post_meta( $post_id, '_lean_seo_og_image_id', true );
			if ( $custom_img_id > 0 ) {
				$img = wp_get_attachment_image_src( $custom_img_id, 'full' );
				if ( $img ) {
					return array(
						'url'    => $img[0],
						'width'  => $img[1],
						'height' => $img[2],
					);
				}
			}

			// Direkte URL als Fallback.
			$custom_img_url = (string) get_post_meta( $post_id, '_lean_seo_og_image', true );
			if ( ! empty( $custom_img_url ) ) {
				return array(
					'url'    => $custom_img_url,
					'width'  => 1200,
					'height' => 630,
				);
			}

			// 2. Beitragsbild
			if ( has_post_thumbnail( $post_id ) ) {
				$thumb_id = get_post_thumbnail_id( $post_id );
				$img      = wp_get_attachment_image_src( $thumb_id, 'full' );
				if ( $img ) {
					return array(
						'url'    => $img[0],
						'width'  => $img[1],
						'height' => $img[2],
					);
				}
			}
		}

		// 3. Globales Standard-Vorschaubild aus den Einstellungen
		$options = get_option( 'lean_seo_settings', array() );
		if ( ! empty( $options['default_share_image_id'] ) ) {
			$img = wp_get_attachment_image_src( (int) $options['default_share_image_id'], 'full' );
			if ( $img ) {
				return array(
					'url'    => $img[0],
					'width'  => $img[1],
					'height' => $img[2],
				);
			}
		} elseif ( ! empty( $options['default_share_image'] ) ) {
			return array(
				'url'    => (string) $options['default_share_image'],
				'width'  => 1200,
				'height' => 630,
			);
		}

		// 4. Website-Icon als letzter Fallback
		if ( has_site_icon() ) {
			$site_icon_url = get_site_icon_url( 512 );
			if ( ! empty( $site_icon_url ) ) {
				return array(
					'url'    => $site_icon_url,
					'width'  => 512,
					'height' => 512,
				);
			}
		}

		return $image_data;
	}
}
