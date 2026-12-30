<?php
/**
 * Lean SEO Modul: Jsonldgraph.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Schema;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;

/**
 * Erzeugt den Schema.org JSON-LD @graph im <head> (WebSite, Organization/LocalBusiness/VacationRental,
 * BreadcrumbList und BlogPosting).
 */
class JsonLdGraph {

	use HookerTrait;

	/**
	 * Registriert Hooks und initialisiert das Modul.
	 */
	public function __construct() {
		$this->action( 'wp_head', 'render_json_ld', 2 );
	}

	/**
	 * Gibt das JSON-LD-Skript im <head> aus.
	 */
	public function render_json_ld(): void {
		if ( is_404() || is_search() ) {
			return;
		}

		$graph = array();

		// 1. WebSite Schema
		$graph[] = $this->build_website_schema();

		// 2. Organization / LocalBusiness Schema
		$org = $this->build_organization_schema();
		if ( ! empty( $org ) ) {
			$graph[] = $org;
		}

		// 3. BreadcrumbList Schema
		$breadcrumbs = $this->build_breadcrumb_schema();
		if ( ! empty( $breadcrumbs ) ) {
			$graph[] = $breadcrumbs;
		}

		// 4. BlogPosting für Einzelbeiträge
		if ( is_singular( 'post' ) ) {
			$article = $this->build_article_schema();
			if ( ! empty( $article ) ) {
				$graph[] = $article;
			}
		}

		// Filter für eigene Schema-Knoten.
		$graph = (array) apply_filters( 'lean_seo/schema/graph', $graph ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Bestehender öffentlicher Hook-Name.

		$schema = array(
			'@context' => 'https://schema.org',
			'@graph'   => array_values( array_filter( $graph ) ),
		);

		echo "\n<!-- Lean SEO Schema.org JSON-LD -->\n";
		wp_print_inline_script_tag(
			(string) wp_json_encode( $schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ),
			array(
				'type'  => 'application/ld+json',
				'class' => 'lean-seo-schema',
			)
		);
		echo "<!-- /Lean SEO Schema.org JSON-LD -->\n";
	}

	/**
	 * Erzeugt den WebSite-Knoten inkl. SearchAction.
	 */
	private function build_website_schema(): array {
		return array(
			'@type'           => 'WebSite',
			'@id'             => home_url( '/#website' ),
			'url'             => home_url( '/' ),
			'name'            => get_bloginfo( 'name' ),
			'description'     => get_bloginfo( 'description' ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => home_url( '/?s={search_term_string}' ),
				'query-input' => 'required name=search_term_string',
			),
		);
	}

	/**
	 * Unterstützte additionalType-Werte für Google VacationRental.
	 *
	 * @return array<string, string>
	 */
	public static function get_vacation_rental_additional_types(): array {
		return array(
			'Apartment'            => 'Ferienwohnung / Apartment',
			'House'                => 'Ferienhaus',
			'Villa'                => 'Villa',
			'Cottage'              => 'Landhaus / Cottage',
			'Cabin'                => 'Hütte / Blockhaus',
			'Chalet'               => 'Chalet',
			'Bungalow'             => 'Bungalow',
			'Gite'                 => 'Gîte',
			'HolidayVillageRental' => 'Feriendorf-Unterkunft',
			'VacationRental'       => 'Ferienunterkunft allgemein',
		);
	}

	/**
	 * Unterstützte Accommodation-Typen für VacationRental.
	 *
	 * @return array<string, string>
	 */
	public static function get_accommodation_types(): array {
		return array(
			'EntirePlace' => 'Gesamte Unterkunft',
			'PrivateRoom' => 'Privatzimmer',
			'SharedRoom'  => 'Mehrbettzimmer',
		);
	}

	/**
	 * Unterstützte Bett-Typen (BedDetails.typeOfBed).
	 *
	 * @return array<string, string>
	 */
	public static function get_bed_types(): array {
		return array(
			'King'           => 'King-Size (ca. 180–200 cm)',
			'Queen'          => 'Queen-Size (ca. 150–160 cm)',
			'Double'         => 'Doppelbett (ca. 140 cm)',
			'Full'           => 'Französisches Bett',
			'SemiDouble'     => 'Semi-Double (ca. 120 cm)',
			'Single'         => 'Einzelbett',
			'CaliforniaKing' => 'California King',
		);
	}

	/**
	 * Unterstützte Ausstattungsmerkmale (englische Google-Schlüssel, nach deutschem Label sortiert).
	 *
	 * @return array<string, string>
	 */
	public static function get_boolean_amenities(): array {
		return array(
			'elevator'             => 'Aufzug',
			'crib'                 => 'Babybett',
			'balcony'              => 'Balkon',
			'wheelchairAccessible' => 'Barrierefrei',
			'ironingBoard'         => 'Bügelbrett',
			'freeBreakfast'        => 'Frühstück inklusive',
			'outdoorGrill'         => 'Grill',
			'heating'              => 'Heizung',
			'ovenStove'            => 'Herd / Backofen',
			'fireplace'            => 'Kamin',
			'childFriendly'        => 'Kinderfreundlich',
			'ac'                   => 'Klimaanlage',
			'kitchen'              => 'Küche',
			'microwave'            => 'Mikrowelle',
			'smokingAllowed'       => 'Rauchen erlaubt',
			'selfCheckinCheckout'  => 'Self-Check-in',
			'patio'                => 'Terrasse',
			'tv'                   => 'TV',
			'hotTub'               => 'Whirlpool',
			'wifi'                 => 'WLAN',
		);
	}

	/**
	 * Entfernt Tracking- und Session-Parameter aus sameAs-URLs; funktionale Parameter (z. B. cid) bleiben erhalten.
	 *
	 * @param string $url Url.
	 */
	public static function clean_same_as_url( string $url ): string {
		$clean = esc_url_raw( trim( $url ) );
		if ( '' === $clean ) {
			return '';
		}

		$parts = wp_parse_url( $clean );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}

		$host = strtolower( (string) $parts['host'] );
		$path = (string) ( $parts['path'] ?? '' );

		// Bei bekannten OTA-Seiten (Airbnb, Booking.com) den gesamten Query-String entfernen.
		$strip_all_query = false;
		if ( ( str_contains( $host, 'airbnb.' ) && str_contains( $path, '/rooms/' ) )
			|| ( str_contains( $host, 'booking.com' ) && str_contains( $path, '/hotel/' ) ) ) {
			$strip_all_query = true;
		}

		$rebuilt = $parts['scheme'] . '://' . $parts['host'];
		if ( ! empty( $parts['port'] ) ) {
			$rebuilt .= ':' . $parts['port'];
		}
		$rebuilt .= $path;

		if ( ! $strip_all_query && ! empty( $parts['query'] ) ) {
			$params = array();
			parse_str( (string) $parts['query'], $params );

			$tracking_keys = array(
				'fbclid',
				'gclid',
				'dclid',
				'msclkid',
				'mc_cid',
				'mc_eid',
				'igshid',
				'si',
				'ref',
				'ref_src',
				'source_impression_id',
				'federated_search_id',
				'previous_page_section_name',
				'aid',
				'label',
				'sid',
				'srpvid',
				'srepoch',
				'ucfs',
				'dest_id',
				'dest_type',
				'dist',
				'group_adults',
				'group_children',
				'hapos',
				'hpos',
				'no_rooms',
				'req_adults',
				'req_children',
				'room1',
				'sb_price_type',
				'sr_order',
				'type',
			);

			foreach ( array_keys( $params ) as $key ) {
				$lower_key = strtolower( (string) $key );
				if ( str_starts_with( $lower_key, 'utm_' ) || in_array( $lower_key, $tracking_keys, true ) ) {
					unset( $params[ $key ] );
				}
			}

			if ( ! empty( $params ) ) {
				$rebuilt .= '?' . http_build_query( $params );
			}
		}

		return esc_url_raw( $rebuilt );
	}

	/**
	 * Prüft, ob auf der aktuellen Seite das vollständige VacationRental-Schema ausgegeben werden soll.
	 *
	 * @param array $options Options.
	 */
	private function should_render_vacation_rental( array $options ): bool {
		$scope           = (string) ( $options['vr_scope'] ?? 'front_page' );
		$listing_page_id = absint( $options['vr_listing_page_id'] ?? 0 );

		switch ( $scope ) {
			case 'all':
				return true;
			case 'specific_page':
				return $listing_page_id > 0 ? is_page( $listing_page_id ) : is_front_page();
			case 'front_and_page':
				return is_front_page() || ( $listing_page_id > 0 && is_page( $listing_page_id ) );
			case 'front_page':
			default:
				return is_front_page();
		}
	}

	/**
	 * Erzeugt den Organization-, LocalBusiness-, LodgingBusiness- oder VacationRental-Knoten.
	 */
	private function build_organization_schema(): array {
		$options = get_option( 'lean_seo_settings', array() );

		$configured_type      = ! empty( $options['business_type'] ) ? (string) $options['business_type'] : 'Organization';
		$is_vacation_rental   = ( 'VacationRental' === $configured_type );
		$emit_vacation_rental = $is_vacation_rental && $this->should_render_vacation_rental( $options );
		$effective_type       = $emit_vacation_rental
			? 'VacationRental'
			: ( $is_vacation_rental ? 'LodgingBusiness' : $configured_type );

		$name = ! empty( $options['business_name'] ) ? (string) $options['business_name'] : get_bloginfo( 'name' );

		$schema = array(
			'@type' => $effective_type,
			'@id'   => home_url( '/#organization' ),
			'name'  => $name,
			'url'   => home_url( '/' ),
		);

		// Logo / Bild.
		if ( ! empty( $options['default_share_image'] ) ) {
			$schema['logo']  = $options['default_share_image'];
			$schema['image'] = $options['default_share_image'];
		} elseif ( has_site_icon() ) {
			$schema['logo'] = get_site_icon_url( 512 );
		}

		if ( ! empty( $options['telephone'] ) ) {
			$schema['telephone'] = $options['telephone'];
		}

		// Adresse.
		if ( ! empty( $options['street'] ) || ! empty( $options['city'] ) || ! empty( $options['region'] ) ) {
			$address = array(
				'@type' => 'PostalAddress',
			);
			if ( ! empty( $options['street'] ) ) {
				$address['streetAddress'] = $options['street'];
			}
			if ( ! empty( $options['zip'] ) ) {
				$address['postalCode'] = $options['zip'];
			}
			if ( ! empty( $options['city'] ) ) {
				$address['addressLocality'] = $options['city'];
			}
			if ( ! empty( $options['region'] ) ) {
				$address['addressRegion'] = $options['region'];
			}
			$country                   = ! empty( $options['country'] ) ? strtoupper( (string) $options['country'] ) : 'DE';
			$address['addressCountry'] = $country;

			$schema['address'] = $address;
		}

		// Geokoordinaten.
		if ( ! empty( $options['lat'] ) && ! empty( $options['lng'] ) ) {
			$schema['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => (float) $options['lat'],
				'longitude' => (float) $options['lng'],
			);
		}

		// Beschreibung.
		if ( ! empty( $options['home_desc'] ) ) {
			$schema['description'] = $options['home_desc'];
		} elseif ( get_bloginfo( 'description' ) ) {
			$schema['description'] = get_bloginfo( 'description' );
		}

		// Preisspanne.
		if ( ! empty( $options['price_range'] ) ) {
			$schema['priceRange'] = $options['price_range'];
		}

		// SameAs (Profile & Verzeichnisse).
		if ( ! empty( $options['same_as'] ) ) {
			$raw_urls = preg_split( '/[\r\n,]+/', (string) $options['same_as'] );
			$same_as  = array();
			foreach ( (array) $raw_urls as $raw_url ) {
				$clean_url = self::clean_same_as_url( (string) $raw_url );
				if ( '' !== $clean_url ) {
					$same_as[] = $clean_url;
				}
			}
			if ( ! empty( $same_as ) ) {
				$unique_same_as   = array_values( array_unique( $same_as ) );
				$schema['sameAs'] = count( $unique_same_as ) === 1 ? $unique_same_as[0] : $unique_same_as;
			}
		}

		// VacationRental-Pflicht- und Empfehlungsfelder ergänzen.
		if ( $emit_vacation_rental ) {
			$schema = $this->enrich_vacation_rental_schema( $schema, $options );
		}

		return (array) apply_filters( 'lean_seo/schema/organization', $schema, $options ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Bestehender öffentlicher Hook-Name.
	}

	/**
	 * Ergänzt einen VacationRental-Knoten um alle Google-Pflicht- und Empfehlungsfelder.
	 *
	 * @param array $schema  Schema.
	 * @param array $options Options.
	 */
	private function enrich_vacation_rental_schema( array $schema, array $options ): array {
		// 1. Pflichtfeld: eindeutige Objekt-ID
		$identifier = trim( (string) ( $options['vr_identifier'] ?? '' ) );
		if ( '' === $identifier ) {
			$parsed_host = wp_parse_url( home_url(), PHP_URL_HOST );
			$host        = ! empty( $parsed_host ) ? (string) $parsed_host : 'property';
			$identifier  = sanitize_title( $host . '-' . (string) $schema['name'] );
		}
		$schema['identifier'] = $identifier;

		// 2. Empfohlen: additionalType (z. B. Apartment, House, Villa)
		if ( ! empty( $options['vr_additional_type'] ) ) {
			$schema['additionalType'] = (string) $options['vr_additional_type'];
		}

		// 3. Pflichtfeld: Objektfotos (Google empfiehlt mind. 8)
		$vr_images = array();
		if ( ! empty( $options['vr_image_ids'] ) && is_array( $options['vr_image_ids'] ) ) {
			foreach ( $options['vr_image_ids'] as $img_id ) {
				$img_url = wp_get_attachment_image_url( absint( $img_id ), 'full' );
				if ( is_string( $img_url ) && '' !== $img_url ) {
					$vr_images[] = $img_url;
				}
			}
		}

		if ( ! empty( $vr_images ) ) {
			$schema['image'] = array_values( array_unique( $vr_images ) );
		} elseif ( ! empty( $schema['image'] ) ) {
			$schema['image'] = is_array( $schema['image'] ) ? $schema['image'] : array( $schema['image'] );
		} elseif ( has_site_icon() ) {
			$schema['image'] = array( get_site_icon_url( 512 ) );
		}

		// 4. Pflichtfeld: containsPlace (Accommodation)
		$occupancy = absint( $options['vr_occupancy'] ?? 0 );
		if ( $occupancy < 1 ) {
			$occupancy = 2;
		}

		$accommodation = array(
			'@type'          => 'Accommodation',
			'additionalType' => ! empty( $options['vr_accommodation_type'] ) ? (string) $options['vr_accommodation_type'] : 'EntirePlace',
			'occupancy'      => array(
				'@type' => 'QuantitativeValue',
				'value' => $occupancy,
			),
		);

		// Räume, Schlafzimmer, Bäder, Wohnfläche.
		if ( isset( $options['vr_rooms'] ) && '' !== (string) $options['vr_rooms'] && (int) $options['vr_rooms'] > 0 ) {
			$accommodation['numberOfRooms'] = (int) $options['vr_rooms'];
		}

		if ( isset( $options['vr_bedrooms'] ) && '' !== (string) $options['vr_bedrooms'] ) {
			$accommodation['numberOfBedrooms'] = max( 0, (int) $options['vr_bedrooms'] );
		}

		if ( isset( $options['vr_bathrooms'] ) && '' !== (string) $options['vr_bathrooms'] && (float) $options['vr_bathrooms'] > 0 ) {
			$baths                                   = (float) $options['vr_bathrooms'];
			$accommodation['numberOfBathroomsTotal'] = floor( $baths ) === $baths ? (int) $baths : $baths;
		}

		if ( isset( $options['vr_floor_size'] ) && '' !== (string) $options['vr_floor_size'] && (float) $options['vr_floor_size'] > 0 ) {
			$size                       = (float) $options['vr_floor_size'];
			$accommodation['floorSize'] = array(
				'@type'    => 'QuantitativeValue',
				'value'    => floor( $size ) === $size ? (int) $size : $size,
				'unitCode' => 'MTK',
			);
		}

		// Betten (BedDetails).
		if ( ! empty( $options['vr_beds'] ) && is_array( $options['vr_beds'] ) ) {
			$beds = array();
			foreach ( $options['vr_beds'] as $bed ) {
				$count    = absint( $bed['count'] ?? 0 );
				$bed_type = (string) ( $bed['type'] ?? '' );
				if ( $count > 0 && '' !== $bed_type ) {
					$beds[] = array(
						'@type'        => 'BedDetails',
						'numberOfBeds' => $count,
						'typeOfBed'    => $bed_type,
					);
				}
			}
			if ( ! empty( $beds ) ) {
				$accommodation['bed'] = $beds;
			}
		}

		// Ausstattung (LocationFeatureSpecification).
		$amenities = array();
		if ( ! empty( $options['vr_amenities'] ) && is_array( $options['vr_amenities'] ) ) {
			$allowed_amenities = array_keys( self::get_boolean_amenities() );
			foreach ( $options['vr_amenities'] as $amenity_key ) {
				$amenity_key = (string) $amenity_key;
				if ( in_array( $amenity_key, $allowed_amenities, true ) ) {
					$amenities[] = array(
						'@type' => 'LocationFeatureSpecification',
						'name'  => $amenity_key,
						'value' => true,
					);
				}
			}
		}

		if ( isset( $options['vr_pets_allowed'] ) && in_array( $options['vr_pets_allowed'], array( 'yes', 'no' ), true ) ) {
			$amenities[] = array(
				'@type' => 'LocationFeatureSpecification',
				'name'  => 'petsAllowed',
				'value' => ( 'yes' === $options['vr_pets_allowed'] ),
			);
		}

		if ( ! empty( $options['vr_parking_type'] ) && in_array( $options['vr_parking_type'], array( 'Free', 'Paid', 'None' ), true ) ) {
			$amenities[] = array(
				'@type' => 'LocationFeatureSpecification',
				'name'  => 'parkingType',
				'value' => (string) $options['vr_parking_type'],
			);
		}

		if ( ! empty( $options['vr_pool_type'] ) && in_array( $options['vr_pool_type'], array( 'Outdoor', 'Indoor', 'None' ), true ) ) {
			$amenities[] = array(
				'@type' => 'LocationFeatureSpecification',
				'name'  => 'poolType',
				'value' => (string) $options['vr_pool_type'],
			);
		}

		if ( ! empty( $amenities ) ) {
			$accommodation['amenityFeature'] = $amenities;
		}

		$schema['containsPlace'] = $accommodation;

		// 5. Optional: Check-in / Check-out (ISO 8601 inkl. Zeitzone)
		$raw_tz    = wp_date( 'P' );
		$tz_offset = ! empty( $raw_tz ) ? $raw_tz : '+01:00';
		if ( ! empty( $options['vr_checkin_time'] ) && preg_match( '/^\d{2}:\d{2}$/', (string) $options['vr_checkin_time'] ) ) {
			$schema['checkinTime'] = $options['vr_checkin_time'] . ':00' . $tz_offset;
		}
		if ( ! empty( $options['vr_checkout_time'] ) && preg_match( '/^\d{2}:\d{2}$/', (string) $options['vr_checkout_time'] ) ) {
			$schema['checkoutTime'] = $options['vr_checkout_time'] . ':00' . $tz_offset;
		}

		// 6. Optional: knowsLanguage
		if ( ! empty( $options['vr_knows_language'] ) ) {
			$langs = array_values(
				array_filter(
					array_map( 'trim', explode( ',', (string) $options['vr_knows_language'] ) )
				)
			);
			if ( ! empty( $langs ) ) {
				$schema['knowsLanguage'] = $langs;
			}
		}

		// 7. Empfohlen (nur wenn sichtbar auf der Seite): aggregateRating & review
		$best_rating = in_array( (int) ( $options['vr_best_rating'] ?? 5 ), array( 5, 10 ), true )
			? (int) ( $options['vr_best_rating'] ?? 5 )
			: 5;

		$rating_value = isset( $options['vr_rating_value'] ) && '' !== (string) $options['vr_rating_value']
			? (float) $options['vr_rating_value']
			: 0.0;
		$rating_count = absint( $options['vr_rating_count'] ?? 0 );

		if ( $rating_value > 0 && $rating_count > 0 ) {
			$schema['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => $rating_value,
				'ratingCount' => $rating_count,
				'bestRating'  => $best_rating,
				'worstRating' => 1,
			);
		}

		if ( ! empty( $options['vr_reviews'] ) && is_array( $options['vr_reviews'] ) ) {
			$reviews = array();
			foreach ( $options['vr_reviews'] as $rev ) {
				$author     = trim( (string) ( $rev['author'] ?? '' ) );
				$rev_rating = isset( $rev['rating'] ) && '' !== (string) $rev['rating'] ? (float) $rev['rating'] : 0.0;
				if ( '' === $author || $rev_rating <= 0 ) {
					continue;
				}
				$review_node = array(
					'@type'        => 'Review',
					'reviewRating' => array(
						'@type'       => 'Rating',
						'ratingValue' => $rev_rating,
						'bestRating'  => $best_rating,
						'worstRating' => 1,
					),
					'author'       => array(
						'@type' => 'Person',
						'name'  => $author,
					),
				);
				if ( ! empty( $rev['date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $rev['date'] ) ) {
					$review_node['datePublished'] = (string) $rev['date'];
				}
				if ( ! empty( $rev['body'] ) ) {
					$review_node['reviewBody'] = (string) $rev['body'];
				}
				$reviews[] = $review_node;
			}
			if ( ! empty( $reviews ) ) {
				$schema['review'] = $reviews;
			}
		}

		return $schema;
	}

	/**
	 * Erzeugt den BreadcrumbList-Knoten.
	 */
	private function build_breadcrumb_schema(): ?array {
		if ( is_front_page() ) {
			return null;
		}

		$raw_items = \LeanSEO\Frontend\Breadcrumbs::get_items();
		if ( empty( $raw_items ) || count( $raw_items ) <= 1 ) {
			return null;
		}

		$items = array();
		foreach ( $raw_items as $index => $item ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $index + 1,
				'name'     => $item['name'],
				'item'     => $item['url'],
			);
		}

		return array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $items,
		);
	}

	/**
	 * Erzeugt den BlogPosting-Knoten für Einzelbeiträge.
	 */
	private function build_article_schema(): array {
		$post = get_post();
		if ( ! $post ) {
			return array();
		}
		$post_id   = (int) $post->ID;
		$author_id = (int) $post->post_author;
		$options   = get_option( 'lean_seo_settings', array() );
		$hide_auth = ! is_array( $options ) || ! isset( $options['disable_author_archives'] ) || ! empty( $options['disable_author_archives'] );

		$author_node = $hide_auth
			? array( '@id' => home_url( '/#organization' ) )
			: array(
				'@type' => 'Person',
				'name'  => (string) get_the_author_meta( 'display_name', $author_id ) ? (string) get_the_author_meta( 'display_name', $author_id ) : get_bloginfo( 'name' ),
				'url'   => get_author_posts_url( $author_id ),
			);

		$schema = array(
			'@type'            => 'BlogPosting',
			'@id'              => get_permalink( $post_id ) . '#article',
			'isPartOf'         => array( '@id' => get_permalink( $post_id ) ),
			'headline'         => get_the_title( $post_id ),
			'datePublished'    => get_the_date( 'c', $post ),
			'dateModified'     => get_the_modified_date( 'c', $post ),
			'mainEntityOfPage' => get_permalink( $post_id ),
			'author'           => $author_node,
			'publisher'        => array(
				'@id' => home_url( '/#organization' ),
			),
		);

		// Beitragsbild.
		if ( has_post_thumbnail( $post_id ) ) {
			$img = wp_get_attachment_image_src( get_post_thumbnail_id( $post_id ), 'full' );
			if ( $img ) {
				$schema['image'] = array(
					'@type'  => 'ImageObject',
					'url'    => $img[0],
					'width'  => $img[1],
					'height' => $img[2],
				);
			}
		}

		return $schema;
	}
}
