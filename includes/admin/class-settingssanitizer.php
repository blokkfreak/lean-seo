<?php
/**
 * Lean SEO Modul: Settingssanitizer.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Admin;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Schema\JsonLdGraph;

/**
 * Validiert und bereinigt alle Plugin-Einstellungen vor dem Speichern.
 */
class SettingsSanitizer {

	/**
	 * Merkt sich, ob nach dem Speichern ein flush_rewrite_rules() nötig ist.
	 *
	 * @var mixed
	 */
	private static bool $needs_rewrite_flush = false;

	/**
	 * Gibt zurück, ob Rewrite-Regeln nach dem Speichern aktualisiert werden müssen, und setzt das Flag zurück.
	 */
	public static function consume_rewrite_flush_flag(): bool {
		$needs                     = self::$needs_rewrite_flush;
		self::$needs_rewrite_flush = false;
		return $needs;
	}

	/**
	 * Bereinigt eingehende Einstellungsdaten pro Tab.
	 *
	 * @param mixed $input Rohe Eingabedaten aus dem Formular.
	 * @return array Bereinigte Einstellungen.
	 */
	public static function sanitize( $input ): array {
		$existing  = get_option( 'lean_seo_settings', array() );
		$sanitized = is_array( $existing ) ? $existing : array();

		if ( ! is_array( $input ) ) {
			return $sanitized;
		}

		// Tab: Allgemein & Schema.
		if ( isset( $input['separator'] ) ) {
			$sanitized['separator']    = sanitize_text_field( (string) ( $input['separator'] ?? '-' ) );
			$sanitized['title_format'] = sanitize_text_field( (string) ( $input['title_format'] ?? '%title% %sep% %sitename%' ) );
			$sanitized['home_title']   = sanitize_text_field( (string) ( $input['home_title'] ?? '%sitename% %sep% %sitedesc%' ) );
			$sanitized['home_desc']    = sanitize_textarea_field( (string) ( $input['home_desc'] ?? '' ) );

			// Globales Vorschaubild.
			$sanitized['default_share_image']    = esc_url_raw( (string) ( $input['default_share_image'] ?? '' ) );
			$sanitized['default_share_image_id'] = absint( $input['default_share_image_id'] ?? 0 );

			// Unternehmens- & Standortdaten.
			$sanitized['business_name']     = sanitize_text_field( (string) ( $input['business_name'] ?? '' ) );
			$allowed_business_types         = array(
				'VacationRental',
				'LodgingBusiness',
				'LocalBusiness',
				'ProfessionalService',
				'HomeAndConstructionBusiness',
				'Organization',
			);
			$raw_business_type              = sanitize_text_field( (string) ( $input['business_type'] ?? 'Organization' ) );
			$sanitized['business_type']     = in_array( $raw_business_type, $allowed_business_types, true ) ? $raw_business_type : 'Organization';
			$sanitized['telephone']         = sanitize_text_field( (string) ( $input['telephone'] ?? '' ) );
			$sanitized['street']            = sanitize_text_field( (string) ( $input['street'] ?? '' ) );
			$sanitized['city']              = sanitize_text_field( (string) ( $input['city'] ?? '' ) );
			$sanitized['zip']               = sanitize_text_field( (string) ( $input['zip'] ?? '' ) );
			$sanitized['region']            = sanitize_text_field( (string) ( $input['region'] ?? '' ) );
			$raw_country                    = strtoupper( (string) preg_replace( '/[^A-Za-z]/', '', (string) ( $input['country'] ?? 'DE' ) ) );
			$sanitized['country']           = 2 === strlen( $raw_country ) ? $raw_country : 'DE';
			$sanitized['lat']               = sanitize_text_field( (string) ( $input['lat'] ?? '' ) );
			$sanitized['lng']               = sanitize_text_field( (string) ( $input['lng'] ?? '' ) );
			$sanitized['price_range']       = sanitize_text_field( (string) ( $input['price_range'] ?? '' ) );
			$sanitized['google_review_url'] = esc_url_raw( (string) ( $input['google_review_url'] ?? '' ) );

			// Tracking-Parameter aus sameAs-URLs entfernen.
			$raw_same_as_lines = preg_split( '/[\r\n,]+/', (string) ( $input['same_as'] ?? '' ) );
			$clean_same_as     = array();
			foreach ( (array) $raw_same_as_lines as $raw_line ) {
				$cleaned = JsonLdGraph::clean_same_as_url( (string) $raw_line );
				if ( '' !== $cleaned ) {
					$clean_same_as[] = $cleaned;
				}
			}
			$sanitized['same_as'] = implode( "\n", array_values( array_unique( $clean_same_as ) ) );

			// VacationRental-Felder.
			$sanitized['vr_identifier'] = sanitize_text_field( (string) ( $input['vr_identifier'] ?? '' ) );

			$allowed_vr_types                = array_keys( JsonLdGraph::get_vacation_rental_additional_types() );
			$raw_vr_type                     = sanitize_text_field( (string) ( $input['vr_additional_type'] ?? '' ) );
			$sanitized['vr_additional_type'] = in_array( $raw_vr_type, $allowed_vr_types, true ) ? $raw_vr_type : '';

			$allowed_acc_types                  = array_keys( JsonLdGraph::get_accommodation_types() );
			$raw_acc_type                       = sanitize_text_field( (string) ( $input['vr_accommodation_type'] ?? 'EntirePlace' ) );
			$sanitized['vr_accommodation_type'] = in_array( $raw_acc_type, $allowed_acc_types, true ) ? $raw_acc_type : 'EntirePlace';

			$allowed_scopes                  = array( 'front_page', 'specific_page', 'front_and_page', 'all' );
			$raw_scope                       = sanitize_key( (string) ( $input['vr_scope'] ?? 'front_page' ) );
			$sanitized['vr_scope']           = in_array( $raw_scope, $allowed_scopes, true ) ? $raw_scope : 'front_page';
			$sanitized['vr_listing_page_id'] = absint( $input['vr_listing_page_id'] ?? 0 );

			// Objektfotos (Attachment-IDs).
			$raw_image_ids             = (string) ( $input['vr_image_ids'] ?? '' );
			$parsed_ids                = array_filter( array_map( 'absint', explode( ',', $raw_image_ids ) ) );
			$sanitized['vr_image_ids'] = array_values( array_unique( $parsed_ids ) );

			// Numerische Unterkunftsdaten.
			$sanitized['vr_occupancy'] = absint( $input['vr_occupancy'] ?? 0 );
			$raw_rooms                 = trim( (string) ( $input['vr_rooms'] ?? '' ) );
			$sanitized['vr_rooms']     = '' !== $raw_rooms ? absint( $raw_rooms ) : '';
			$raw_bedrooms              = trim( (string) ( $input['vr_bedrooms'] ?? '' ) );
			$sanitized['vr_bedrooms']  = '' !== $raw_bedrooms ? absint( $raw_bedrooms ) : '';

			$raw_bathrooms             = trim( str_replace( ',', '.', (string) ( $input['vr_bathrooms'] ?? '' ) ) );
			$sanitized['vr_bathrooms'] = ( '' !== $raw_bathrooms && is_numeric( $raw_bathrooms ) && (float) $raw_bathrooms > 0 )
				? round( (float) $raw_bathrooms, 1 )
				: '';

			$raw_floor_size             = trim( str_replace( ',', '.', (string) ( $input['vr_floor_size'] ?? '' ) ) );
			$sanitized['vr_floor_size'] = ( '' !== $raw_floor_size && is_numeric( $raw_floor_size ) && (float) $raw_floor_size > 0 )
				? round( (float) $raw_floor_size, 1 )
				: '';

			// Betten-Repeater.
			$allowed_bed_types = array_keys( JsonLdGraph::get_bed_types() );
			$clean_beds        = array();
			if ( ! empty( $input['vr_beds'] ) && is_array( $input['vr_beds'] ) ) {
				foreach ( $input['vr_beds'] as $bed_row ) {
					if ( ! is_array( $bed_row ) ) {
						continue;
					}
					$b_count = absint( $bed_row['count'] ?? 0 );
					$b_type  = sanitize_text_field( (string) ( $bed_row['type'] ?? '' ) );
					if ( $b_count > 0 && in_array( $b_type, $allowed_bed_types, true ) ) {
						$clean_beds[] = array(
							'count' => $b_count,
							'type'  => $b_type,
						);
					}
				}
			}
			$sanitized['vr_beds'] = $clean_beds;

			// Check-in / Check-out, Sprachen, Regeln, Parkplatz, Pool.
			$raw_checkin                  = trim( (string) ( $input['vr_checkin_time'] ?? '' ) );
			$sanitized['vr_checkin_time'] = preg_match( '/^\d{2}:\d{2}$/', $raw_checkin ) ? $raw_checkin : '';

			$raw_checkout                  = trim( (string) ( $input['vr_checkout_time'] ?? '' ) );
			$sanitized['vr_checkout_time'] = preg_match( '/^\d{2}:\d{2}$/', $raw_checkout ) ? $raw_checkout : '';

			$sanitized['vr_knows_language'] = sanitize_text_field( (string) ( $input['vr_knows_language'] ?? '' ) );

			$raw_pets                     = sanitize_key( (string) ( $input['vr_pets_allowed'] ?? '' ) );
			$sanitized['vr_pets_allowed'] = in_array( $raw_pets, array( 'yes', 'no' ), true ) ? $raw_pets : '';

			$raw_parking                  = sanitize_text_field( (string) ( $input['vr_parking_type'] ?? '' ) );
			$sanitized['vr_parking_type'] = in_array( $raw_parking, array( 'Free', 'Paid', 'None' ), true ) ? $raw_parking : '';

			$raw_pool                  = sanitize_text_field( (string) ( $input['vr_pool_type'] ?? '' ) );
			$sanitized['vr_pool_type'] = in_array( $raw_pool, array( 'Outdoor', 'Indoor', 'None' ), true ) ? $raw_pool : '';

			// Ausstattung (Boolean).
			$allowed_amenities         = array_keys( JsonLdGraph::get_boolean_amenities() );
			$raw_amenities             = isset( $input['vr_amenities'] ) && is_array( $input['vr_amenities'] ) ? $input['vr_amenities'] : array();
			$sanitized['vr_amenities'] = array_values( array_intersect( array_map( 'sanitize_text_field', $raw_amenities ), $allowed_amenities ) );

			// Bewertungen & Einzelrezensionen.
			$best_rating                 = (int) ( $input['vr_best_rating'] ?? 5 );
			$sanitized['vr_best_rating'] = in_array( $best_rating, array( 5, 10 ), true ) ? $best_rating : 5;

			$raw_rating_val               = trim( str_replace( ',', '.', (string) ( $input['vr_rating_value'] ?? '' ) ) );
			$sanitized['vr_rating_value'] = ( '' !== $raw_rating_val && is_numeric( $raw_rating_val ) && (float) $raw_rating_val > 0 && (float) $raw_rating_val <= $sanitized['vr_best_rating'] )
				? round( (float) $raw_rating_val, 2 )
				: '';

			$raw_rating_cnt               = trim( (string) ( $input['vr_rating_count'] ?? '' ) );
			$sanitized['vr_rating_count'] = ( '' !== $raw_rating_cnt && absint( $raw_rating_cnt ) > 0 ) ? absint( $raw_rating_cnt ) : '';

			$clean_reviews = array();
			if ( ! empty( $input['vr_reviews'] ) && is_array( $input['vr_reviews'] ) ) {
				foreach ( $input['vr_reviews'] as $rev_row ) {
					if ( ! is_array( $rev_row ) ) {
						continue;
					}
					$r_author = sanitize_text_field( (string) ( $rev_row['author'] ?? '' ) );
					$r_rating = trim( str_replace( ',', '.', (string) ( $rev_row['rating'] ?? '' ) ) );
					$r_date   = trim( (string) ( $rev_row['date'] ?? '' ) );
					$r_body   = sanitize_textarea_field( (string) ( $rev_row['body'] ?? '' ) );

					if ( '' !== $r_author && is_numeric( $r_rating ) && (float) $r_rating > 0 && (float) $r_rating <= $sanitized['vr_best_rating'] ) {
						$clean_reviews[] = array(
							'author' => $r_author,
							'rating' => round( (float) $r_rating, 1 ),
							'date'   => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $r_date ) ? $r_date : '',
							'body'   => $r_body,
						);
					}
				}
			}
			$sanitized['vr_reviews'] = $clean_reviews;

			// Breadcrumbs.
			$sanitized['breadcrumb_sep']          = sanitize_text_field( (string) ( $input['breadcrumb_sep'] ?? '»' ) );
			$sanitized['breadcrumb_home']         = sanitize_text_field( (string) ( $input['breadcrumb_home'] ?? 'Startseite' ) );
			$sanitized['breadcrumb_show_home']    = ! empty( $input['breadcrumb_show_home'] ) ? 1 : 0;
			$sanitized['breadcrumb_show_current'] = ! empty( $input['breadcrumb_show_current'] ) ? 1 : 0;

			// Plugin-Verhalten & Deinstallation.
			$sanitized['enable_404_monitor']       = ! empty( $input['enable_404_monitor'] ) ? 1 : 0;
			$sanitized['enable_redirect_hits']     = ! empty( $input['enable_redirect_hits'] ) ? 1 : 0;
			$sanitized['delete_data_on_uninstall'] = ! empty( $input['delete_data_on_uninstall'] ) ? 1 : 0;
		}

		// Tab: XML-Sitemap.
		if ( isset( $input['sitemap_settings_submitted'] ) ) {
			$sanitized['enable_sitemap']         = ! empty( $input['enable_sitemap'] ) ? 1 : 0;
			$sanitized['sitemap_include_images'] = ! empty( $input['sitemap_include_images'] ) ? 1 : 0;

			self::$needs_rewrite_flush = true;
			delete_transient( 'lean_seo_sitemap_index' );
		}

		// Tab: Bilder-SEO.
		if ( isset( $input['image_settings_submitted'] ) ) {
			$sanitized['image_auto_alt']         = ! empty( $input['image_auto_alt'] ) ? 1 : 0;
			$sanitized['image_auto_title']       = ! empty( $input['image_auto_title'] ) ? 1 : 0;
			$sanitized['image_lcp_optimization'] = ! empty( $input['image_lcp_optimization'] ) ? 1 : 0;
		}

		// Tab: Links & Crawl-Schutz.
		if ( isset( $input['links_settings_submitted'] ) ) {
			$sanitized['external_links_blank']     = ! empty( $input['external_links_blank'] ) ? 1 : 0;
			$sanitized['external_links_nofollow']  = ! empty( $input['external_links_nofollow'] ) ? 1 : 0;
			$sanitized['external_links_whitelist'] = sanitize_textarea_field( (string) ( $input['external_links_whitelist'] ?? '' ) );
			$sanitized['disable_author_archives']  = ! empty( $input['disable_author_archives'] ) ? 1 : 0;
			$sanitized['disable_date_archives']    = ! empty( $input['disable_date_archives'] ) ? 1 : 0;
			$sanitized['cleanup_wp_head']          = ! empty( $input['cleanup_wp_head'] ) ? 1 : 0;
		}

		// Tab: Robots, KI & IndexNow.
		if ( isset( $input['robots_settings_submitted'] ) ) {
			$sanitized['custom_robots_txt'] = sanitize_textarea_field( (string) ( $input['custom_robots_txt'] ?? '' ) );
			$sanitized['custom_llms_txt']   = sanitize_textarea_field( (string) ( $input['custom_llms_txt'] ?? '' ) );
			$sanitized['enable_indexnow']   = ! empty( $input['enable_indexnow'] ) ? 1 : 0;

			self::$needs_rewrite_flush = true;
		}

		// Tab: Barrierefreiheit.
		if ( isset( $input['a11y_settings_submitted'] ) ) {
			$sanitized['a11y_force_focus'] = ! empty( $input['a11y_force_focus'] ) ? 1 : 0;
		}

		return $sanitized;
	}
}
