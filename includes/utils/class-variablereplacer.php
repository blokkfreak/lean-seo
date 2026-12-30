<?php
/**
 * Lean SEO Modul: Variablereplacer.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Utils;

defined( 'ABSPATH' ) || exit;

/**
 * Ersetzt Platzhalter-Variablen in Titeln und Beschreibungen.
 * Unterstützt: %title%, %sep%, %sitename%, %sitedesc%, %excerpt%, %primary_category%,
 * %category%, %date%, %modified%, %year%, %month%, %author% sowie %customfield(name)%.
 */
class VariableReplacer {

	/**
	 * Ersetzt alle Platzhalter-Variablen im übergebenen Text.
	 *
	 * @param string   $text    Text.
	 * @param int|null $post_id Post id.
	 */
	public static function replace( string $text, ?int $post_id = null ): string {
		if ( empty( $text ) || false === strpos( $text, '%' ) ) {
			return $text;
		}

		if ( null === $post_id ) {
			$post_id = (int) get_queried_object_id();
			if ( ! $post_id && is_singular() ) {
				$post_id = (int) get_the_ID();
			}
		}

		$options   = get_option( 'lean_seo_settings', array() );
		$separator = ! empty( $options['separator'] ) ? $options['separator'] : '-';

		$replacements = array(
			'%sep%'      => $separator,
			'%sitename%' => get_bloginfo( 'name' ),
			'%sitedesc%' => get_bloginfo( 'description' ),
			'%year%'     => wp_date( 'Y' ),
			'%month%'    => wp_date( 'F' ),
		);

		if ( $post_id > 0 ) {
			$post = get_post( $post_id );
			if ( $post ) {
				$replacements['%title%']    = get_the_title( $post_id );
				$replacements['%date%']     = get_the_date( '', $post_id );
				$replacements['%modified%'] = get_the_modified_date( '', $post_id );

				// Autor.
				$author_id                = (int) $post->post_author;
				$author_display           = get_the_author_meta( 'display_name', $author_id );
				$replacements['%author%'] = $author_display ? $author_display : '';

				// Auszug (bei passwortgeschützten Beiträgen nicht preisgeben).
				if ( post_password_required( $post ) || ! empty( $post->post_password ) ) {
					$replacements['%excerpt%'] = '';
				} else {
					$excerpt = $post->post_excerpt;
					if ( empty( $excerpt ) && ! empty( $post->post_content ) ) {
						$excerpt = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
					}
					$replacements['%excerpt%'] = wp_html_excerpt( $excerpt, 155, '...' );
				}

				// Kategorien & Hauptkategorie.
				$primary_cat_id   = (int) get_post_meta( $post_id, '_lean_seo_primary_category', true );
				$primary_cat_name = '';

				if ( $primary_cat_id > 0 ) {
					$term = get_term( $primary_cat_id, 'category' );
					if ( $term && ! is_wp_error( $term ) ) {
						$primary_cat_name = $term->name;
					}
				}

				if ( empty( $primary_cat_name ) ) {
					$categories = get_the_category( $post_id );
					if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
						$primary_cat_name = $categories[0]->name;
					}
				}

				$replacements['%primary_category%'] = $primary_cat_name;
				$replacements['%category%']         = $primary_cat_name;
			}
		}

		// Statische Platzhalter ersetzen.
		$text = str_replace( array_keys( $replacements ), array_values( $replacements ), $text );

		// Dynamische Platzhalter %customfield(name)% (nur freigegebene, nicht-geschützte Meta-Keys auf nicht-geschützten Beiträgen).
		$post_protected = $post_id > 0 && ( post_password_required( $post_id ) || ! empty( get_post_field( 'post_password', $post_id ) ) );
		if ( false !== strpos( $text, '%customfield(' ) && $post_id > 0 && ! $post_protected ) {
			$replaced = preg_replace_callback(
				'/%customfield\((.*?)\)%/',
				static function ( $matches ) use ( $post_id ): string {
					$meta_key = sanitize_key( $matches[1] );
					if ( empty( $meta_key ) || is_protected_meta( $meta_key, 'post' ) ) {
						return '';
					}
					if ( ! apply_filters( 'lean_seo/variable_replacer/allow_custom_field', true, $meta_key, $post_id ) ) { // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Bestehender öffentlicher Hook-Name.
						return '';
					}
					$value = get_post_meta( $post_id, $meta_key, true );
					return is_scalar( $value ) ? (string) $value : '';
				},
				$text
			);
			$text     = is_string( $replaced ) ? $replaced : $text;
		}

		// Überflüssige Leerzeichen und Trenner an den Rändern bereinigen.
		$quoted_sep = preg_quote( $separator, '/' );
		foreach ( array( '/\s+(' . $quoted_sep . ')\s+$/', '/^\s+(' . $quoted_sep . ')\s+/' ) as $edge_pattern ) {
			$cleaned = preg_replace( $edge_pattern, '', $text );
			$text    = is_string( $cleaned ) ? $cleaned : $text;
		}
		$collapsed = preg_replace( '/\s+/', ' ', $text );
		$text      = is_string( $collapsed ) ? $collapsed : $text;

		return trim( $text );
	}
}
