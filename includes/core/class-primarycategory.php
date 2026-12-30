<?php
/**
 * Lean SEO Modul: Primarycategory.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Core;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;
use WP_Post;
use WP_Term;
use WP_Error;

/**
 * Setzt die gewählte Hauptkategorie für Permalinks (%category%), Breadcrumbs und Term-Listen durch.
 */
class PrimaryCategory {

	use HookerTrait;

	/**
	 * Registriert Hooks und initialisiert das Modul.
	 */
	public function __construct() {
		$this->filter( 'post_link_category', 'filter_post_link_category', 10, 3 );
		$this->filter( 'wc_product_post_type_link_product_cat', 'filter_post_link_category', 10, 3 );

		// Hauptkategorie an Position 0 sortieren.
		$this->filter( 'get_the_terms', 'reorder_terms', 10, 3 );
	}

	/**
	 * Ersetzt die Standard-Kategorie im %category%-Permalink-Token durch die Hauptkategorie.
	 *
	 * @param mixed $term  Term.
	 * @param mixed $terms Terms.
	 * @param mixed $post  Post.
	 */
	public function filter_post_link_category( $term, $terms, $post ) {
		if ( ! $post instanceof WP_Post || empty( $terms ) ) {
			return $term;
		}

		$primary_id = (int) get_post_meta( $post->ID, '_lean_seo_primary_category', true );
		if ( $primary_id <= 0 ) {
			return $term;
		}

		$term_ids = wp_list_pluck( $terms, 'term_id' );
		if ( in_array( $primary_id, $term_ids, true ) ) {
			$primary_term = get_term( $primary_id, 'category' );
			if ( $primary_term instanceof WP_Term && ! is_wp_error( $primary_term ) ) {
				return $primary_term;
			}
		}

		return $term;
	}

	/**
	 * Sortiert die Hauptkategorie an die erste Stelle der Term-Liste.
	 *
	 * @param mixed $terms    Terms.
	 * @param mixed $post_id  Post id.
	 * @param mixed $taxonomy Taxonomy.
	 */
	public function reorder_terms( $terms, $post_id, $taxonomy ) {
		if ( empty( $terms ) || is_wp_error( $terms ) || ! is_array( $terms ) || 'category' !== $taxonomy ) {
			return $terms;
		}

		$primary_id = (int) get_post_meta( $post_id, '_lean_seo_primary_category', true );
		if ( $primary_id <= 0 ) {
			return $terms;
		}

		$primary_index = null;
		foreach ( $terms as $index => $term ) {
			if ( isset( $term->term_id ) && (int) $term->term_id === $primary_id ) {
				$primary_index = $index;
				break;
			}
		}

		if ( null !== $primary_index && $primary_index > 0 ) {
			$primary_term = $terms[ $primary_index ];
			unset( $terms[ $primary_index ] );
			array_unshift( $terms, $primary_term );
		}

		return $terms;
	}
}
