<?php
/**
 * Lean SEO Modul: Linkoptimizer.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Frontend;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;
use WP_HTML_Tag_Processor;

/**
 * Ergänzt externe Links im Beitragsinhalt um target="_blank", rel="noopener noreferrer"
 * und optional rel="nofollow" (mit Domain-Whitelist).
 */
class LinkOptimizer {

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

		$open_blank   = ! isset( $this->options['external_links_blank'] ) || ! empty( $this->options['external_links_blank'] );
		$add_nofollow = ! empty( $this->options['external_links_nofollow'] );

		if ( ! $open_blank && ! $add_nofollow ) {
			return;
		}

		$this->filter( 'the_content', 'optimize_links', 25 );
	}

	/**
	 * Prüft und ergänzt Attribute externer Links im Inhalt.
	 *
	 * @param mixed $content Content.
	 */
	public function optimize_links( $content ): string {
		$content = (string) $content;
		if ( empty( $content ) || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $content;
		}

		$open_blank   = ! isset( $this->options['external_links_blank'] ) || ! empty( $this->options['external_links_blank'] );
		$add_nofollow = ! empty( $this->options['external_links_nofollow'] );
		$whitelist    = $this->get_whitelist();
		$site_host    = wp_parse_url( home_url(), PHP_URL_HOST );

		if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
			$processor = new WP_HTML_Tag_Processor( $content );

			while ( $processor->next_tag( 'a' ) ) {
				$href = $processor->get_attribute( 'href' );
				if ( empty( $href ) || ! is_string( $href ) ) {
					continue;
				}

				// Anker-, Mail-, Telefon- und relative Links überspringen (protokollrelative Links //example.com bleiben erhalten).
				if ( 0 === strpos( $href, '#' ) || 0 === strpos( $href, 'mailto:' ) || 0 === strpos( $href, 'tel:' ) || ( 0 === strpos( $href, '/' ) && 0 !== strpos( $href, '//' ) ) ) {
					continue;
				}

				$link_host = wp_parse_url( $href, PHP_URL_HOST );
				if ( empty( $link_host ) || strtolower( $link_host ) === strtolower( (string) $site_host ) ) {
					continue;
				}

				$is_whitelisted = in_array( strtolower( $link_host ), $whitelist, true );

				// In neuem Tab öffnen.
				if ( $open_blank ) {
					$processor->set_attribute( 'target', '_blank' );
				}

				// rel-Attribut ergänzen.
				$rel       = (string) ( $processor->get_attribute( 'rel' ) ?? '' );
				$rel_parts = array_filter( array_map( 'trim', explode( ' ', $rel ) ) );

				if ( $open_blank ) {
					if ( ! in_array( 'noopener', $rel_parts, true ) ) {
						$rel_parts[] = 'noopener';
					}
					if ( ! in_array( 'noreferrer', $rel_parts, true ) ) {
						$rel_parts[] = 'noreferrer';
					}
				}

				if ( $add_nofollow && ! $is_whitelisted ) {
					if ( ! in_array( 'nofollow', $rel_parts, true ) ) {
						$rel_parts[] = 'nofollow';
					}
				}

				$processor->set_attribute( 'rel', implode( ' ', array_unique( $rel_parts ) ) );
			}

			return $processor->get_updated_html();
		}

		return $content;
	}

	/**
	 * Liefert alle normalisierten Whitelist-Domains.
	 */
	private function get_whitelist(): array {
		$raw = (string) ( $this->options['external_links_whitelist'] ?? '' );
		if ( empty( $raw ) ) {
			return array();
		}

		$domains = preg_split( '/[\r\n,]+/', $raw );
		$clean   = array();

		foreach ( (array) $domains as $domain ) {
			$domain = trim( (string) $domain );
			if ( ! empty( $domain ) ) {
				$host = wp_parse_url( 0 === strpos( $domain, 'http' ) ? $domain : 'http://' . $domain, PHP_URL_HOST );
				if ( $host ) {
					$clean[] = strtolower( $host );
				}
			}
		}

		return array_unique( $clean );
	}
}
