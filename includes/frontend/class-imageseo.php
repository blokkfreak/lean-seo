<?php
/**
 * Lean SEO Modul: Imageseo.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Frontend;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;
use WP_HTML_Tag_Processor;

/**
 * Ergänzt fehlende alt-/title-Attribute an Inhaltsbildern und priorisiert LCP-Bilder.
 */
class ImageSeo {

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
		$this->options = get_option( 'lean_seo_settings', array() );

		$auto_alt   = ! isset( $this->options['image_auto_alt'] ) || ! empty( $this->options['image_auto_alt'] );
		$auto_title = ! empty( $this->options['image_auto_title'] );
		$lcp_opt    = ! isset( $this->options['image_lcp_optimization'] ) || ! empty( $this->options['image_lcp_optimization'] );

		if ( $lcp_opt ) {
			$this->filter( 'wp_get_attachment_image_attributes', 'filter_post_thumbnail_attributes', 10, 1 );
		}

		if ( ! $auto_alt && ! $auto_title && ! $lcp_opt ) {
			return;
		}

		$this->filter( 'the_content', 'filter_content_images', 20 );
	}

	/**
	 * Priorisiert das Beitragsbild für LCP (fetchpriority="high", loading="eager").
	 *
	 * @param array $attr Attr.
	 */
	public function filter_post_thumbnail_attributes( array $attr ): array {
		if ( is_admin() || ! is_singular() ) {
			return $attr;
		}

		$attr['fetchpriority'] = 'high';
		$attr['loading']       = 'eager';
		$attr['decoding']      = 'async';

		return $attr;
	}

	/**
	 * Ergänzt fehlende Bildattribute und LCP-Hinweise im Beitragsinhalt.
	 *
	 * @param mixed $content Content.
	 */
	public function filter_content_images( $content ): string {
		$content = (string) $content;
		if ( empty( $content ) || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $content;
		}

		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return $content;
		}

		$auto_alt   = ! isset( $this->options['image_auto_alt'] ) || ! empty( $this->options['image_auto_alt'] );
		$auto_title = ! empty( $this->options['image_auto_title'] );
		$lcp_opt    = ! isset( $this->options['image_lcp_optimization'] ) || ! empty( $this->options['image_lcp_optimization'] );
		$has_thumb  = has_post_thumbnail( $post_id );

		// WP_HTML_Tag_Processor (ab WP 6.2).
		if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
			$processor = new WP_HTML_Tag_Processor( $content );
			$img_index = 0;

			while ( $processor->next_tag( 'img' ) ) {
				$alt   = $processor->get_attribute( 'alt' );
				$title = $processor->get_attribute( 'title' );
				$class = (string) ( $processor->get_attribute( 'class' ) ?? '' );

				// Alt-Attribut ergänzen.
				if ( $auto_alt && ( null === $alt || '' === trim( $alt ) ) ) {
					$new_alt = $this->determine_image_alt( $class, $post_id );
					if ( ! empty( $new_alt ) ) {
						$processor->set_attribute( 'alt', $new_alt );
					}
				}

				// Title-Attribut ergänzen.
				if ( $auto_title && ( null === $title || '' === trim( $title ) ) ) {
					$new_title = $this->determine_image_title( $class, $post_id );
					if ( ! empty( $new_title ) ) {
						$processor->set_attribute( 'title', $new_title );
					}
				}

				// LCP- und Loading-Attribute setzen.
				if ( $lcp_opt ) {
					if ( 0 === $img_index && ! $has_thumb && is_singular() ) {
						// Erstes Inhaltsbild als LCP-Kandidat, wenn kein Beitragsbild gesetzt ist.
						$processor->set_attribute( 'fetchpriority', 'high' );
						$processor->set_attribute( 'loading', 'eager' );
						$processor->set_attribute( 'decoding', 'async' );
					} else {
						// Nachfolgende Bilder verzögert laden.
						$loading = $processor->get_attribute( 'loading' );
						if ( null === $loading || '' === trim( $loading ) ) {
							$processor->set_attribute( 'loading', 'lazy' );
						}
						$decoding = $processor->get_attribute( 'decoding' );
						if ( null === $decoding || '' === trim( $decoding ) ) {
							$processor->set_attribute( 'decoding', 'async' );
						}
					}
				}

				++$img_index;
			}

			return $processor->get_updated_html();
		}

		// Regex-Fallback für ältere WordPress-Versionen (< 6.2).
		$img_index = 0;
		return (string) preg_replace_callback(
			'/<img([^>]+)>/i',
			function ( $matches ) use ( $auto_alt, $auto_title, $lcp_opt, $has_thumb, $post_id, &$img_index ) {
				$attrs = $matches[1];
				$class = '';
				if ( preg_match( '/class=["\']([^"\']*)["\']/i', $attrs, $cm ) ) {
					$class = $cm[1];
				}

				// Alt-Attribut prüfen.
				if ( $auto_alt ) {
					if ( ! preg_match( '/alt=/i', $attrs ) ) {
						$alt_val = $this->determine_image_alt( $class, $post_id );
						if ( ! empty( $alt_val ) ) {
							$attrs .= ' alt="' . esc_attr( $alt_val ) . '"';
						}
					} elseif ( preg_match( '/alt=["\']\s*["\']/i', $attrs ) ) {
						$alt_val = $this->determine_image_alt( $class, $post_id );
						if ( ! empty( $alt_val ) ) {
							$replaced_attrs = preg_replace_callback(
								'/alt=["\']\s*["\']/i',
								static function () use ( $alt_val ): string {
									return 'alt="' . esc_attr( $alt_val ) . '"';
								},
								$attrs
							);
							$attrs          = is_string( $replaced_attrs ) ? $replaced_attrs : $attrs;
						}
					}
				}

				// Title-Attribut prüfen.
				if ( $auto_title && ! preg_match( '/title=/i', $attrs ) ) {
					$title_val = $this->determine_image_title( $class, $post_id );
					if ( ! empty( $title_val ) ) {
						$attrs .= ' title="' . esc_attr( $title_val ) . '"';
					}
				}

				// LCP- & Loading-Attribute.
				if ( $lcp_opt ) {
					if ( 0 === $img_index && ! $has_thumb && is_singular() ) {
						if ( ! preg_match( '/fetchpriority=/i', $attrs ) ) {
							$attrs .= ' fetchpriority="high"';
						}
						if ( ! preg_match( '/loading=/i', $attrs ) ) {
							$attrs .= ' loading="eager"';
						} else {
							$attrs = preg_replace( '/loading=["\']lazy["\']/i', 'loading="eager"', $attrs );
						}
						if ( ! preg_match( '/decoding=/i', $attrs ) ) {
							$attrs .= ' decoding="async"';
						}
					} else {
						if ( ! preg_match( '/loading=/i', $attrs ) ) {
							$attrs .= ' loading="lazy"';
						}
						if ( ! preg_match( '/decoding=/i', $attrs ) ) {
							$attrs .= ' decoding="async"';
						}
					}
				}

				$img_index++;
				return '<img' . $attrs . '>';
			},
			$content
		);
	}

	/**
	 * Ermittelt den passenden Alt-Text (Mediathek -> Fokus-Keyword -> Beitragstitel).
	 *
	 * @param string $img_class Img class.
	 * @param int    $post_id   Post id.
	 */
	private function determine_image_alt( string $img_class, int $post_id ): string {
		// 1. Alt-Text oder bereinigter Titel aus der Mediathek
		if ( preg_match( '/wp-image-(\d+)/i', $img_class, $matches ) ) {
			$attachment_id = (int) $matches[1];
			$media_alt     = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
			if ( ! empty( trim( $media_alt ) ) ) {
				return trim( $media_alt );
			}

			$media_title = get_the_title( $attachment_id );
			if ( ! empty( $media_title ) && ! preg_match( '/^(dsc|img|p[0-9]|screenshot|_)/i', $media_title ) ) {
				return trim( $media_title );
			}
		}

		// 2. Fallback: Fokus-Keyword des Beitrags
		$focus_kw = (string) get_post_meta( $post_id, '_lean_seo_focus_keyword', true );
		if ( ! empty( trim( $focus_kw ) ) ) {
			return trim( $focus_kw );
		}

		// 3. Fallback: Beitragstitel
		$post_title = get_the_title( $post_id );
		if ( ! empty( trim( $post_title ) ) ) {
			return trim( $post_title );
		}

		return '';
	}

	/**
	 * Ermittelt das Title-Attribut aus Mediathek- oder Beitragstitel.
	 *
	 * @param string $img_class Img class.
	 * @param int    $post_id   Post id.
	 */
	private function determine_image_title( string $img_class, int $post_id ): string {
		if ( preg_match( '/wp-image-(\d+)/i', $img_class, $matches ) ) {
			$attachment_id = (int) $matches[1];
			$media_title   = get_the_title( $attachment_id );
			if ( ! empty( $media_title ) && ! preg_match( '/^(dsc|img|p[0-9]|screenshot|_)/i', $media_title ) ) {
				return trim( $media_title );
			}
		}

		return trim( get_the_title( $post_id ) );
	}
}
