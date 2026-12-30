<?php
/**
 * Tab-View: Allgemein & Schema.
 *
 * @var array $options Aktuelle Plugin-Einstellungen.
 *
 * @package CaroMate\LeanSEO
 */

defined( 'ABSPATH' ) || exit;

use LeanSEO\Schema\JsonLdGraph;

$separator                = (string) ( $options['separator'] ?? '-' );
$is_vr                    = 'VacationRental' === ( $options['business_type'] ?? '' );
$vr_scope                 = (string) ( $options['vr_scope'] ?? 'front_page' );
$vr_listing_page_id       = absint( $options['vr_listing_page_id'] ?? 0 );
$vr_image_ids             = isset( $options['vr_image_ids'] ) && is_array( $options['vr_image_ids'] ) ? array_values( array_filter( array_map( 'absint', $options['vr_image_ids'] ) ) ) : array();
$vr_image_count           = count( $vr_image_ids );
$vr_beds                  = isset( $options['vr_beds'] ) && is_array( $options['vr_beds'] ) ? $options['vr_beds'] : array();
$vr_amenities             = isset( $options['vr_amenities'] ) && is_array( $options['vr_amenities'] ) ? $options['vr_amenities'] : array();
$vr_reviews               = isset( $options['vr_reviews'] ) && is_array( $options['vr_reviews'] ) ? $options['vr_reviews'] : array();
$vr_additional_types      = JsonLdGraph::get_vacation_rental_additional_types();
$vr_acc_types             = JsonLdGraph::get_accommodation_types();
$vr_bed_types             = JsonLdGraph::get_bed_types();
$vr_boolean_list          = JsonLdGraph::get_boolean_amenities();
$enable_404_monitor       = ! isset( $options['enable_404_monitor'] ) || ! empty( $options['enable_404_monitor'] );
$enable_redirect_hits     = ! isset( $options['enable_redirect_hits'] ) || ! empty( $options['enable_redirect_hits'] );
$delete_data_on_uninstall = ! empty( $options['delete_data_on_uninstall'] );
?>
<form method="post" action="options.php">
	<?php settings_fields( 'lean_seo_settings_group' ); ?>

	<!-- Globale Titel & Trenner -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'Globale Titel & Trenner', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_separator"><?php esc_html_e( 'Trennzeichen', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Wird für die Variable %sep% genutzt (z. B. "-", "|", "•", "»").', 'lean-seo' ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- SEO-Platzhalter, kein printf-Format. ?></p>
				</div>
				<div class="lean-seo-control">
					<input name="lean_seo_settings[separator]" type="text" id="lean_seo_separator" value="<?php echo esc_attr( $separator ); ?>" class="lean-seo-input" style="width: 80px; text-align: center;" />
				</div>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_title_format"><?php esc_html_e( 'Standard-Titelformat', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Verfügbare Variablen: %title%, %sep%, %sitename%, %primary_category%, %year%, %author%', 'lean-seo' ); // phpcs:ignore WordPress.WP.I18n.UnorderedPlaceholdersText, WordPress.WP.I18n.MissingTranslatorsComment -- SEO-Platzhalter, kein printf-Format. ?></p>
					<div class="lean-seo-field-block">
						<input name="lean_seo_settings[title_format]" type="text" id="lean_seo_title_format" value="<?php echo esc_attr( (string) ( $options['title_format'] ?? '%title% %sep% %sitename%' ) ); ?>" class="lean-seo-input large-text" />
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Startseite -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'Startseite', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_home_title"><?php esc_html_e( 'Startseiten-Titel', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Globaler Fallback-Titel für die Startseite, sofern auf der Seite selbst kein eigener SEO-Titel gesetzt ist.', 'lean-seo' ); ?></p>
					<div class="lean-seo-field-block">
						<input name="lean_seo_settings[home_title]" type="text" id="lean_seo_home_title" value="<?php echo esc_attr( (string) ( $options['home_title'] ?? '%sitename% %sep% %sitedesc%' ) ); ?>" class="lean-seo-input large-text" />
					</div>
				</div>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_home_desc"><?php esc_html_e( 'Startseiten-Beschreibung', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Empfohlen: 140 bis 155 Zeichen mit klarem Nutzenversprechen und Handlungsaufforderung.', 'lean-seo' ); ?></p>
					<div class="lean-seo-field-block">
						<textarea name="lean_seo_settings[home_desc]" id="lean_seo_home_desc" rows="3" class="lean-seo-input large-text"><?php echo esc_textarea( (string) ( $options['home_desc'] ?? '' ) ); ?></textarea>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Breadcrumbs -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'Breadcrumbs', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_breadcrumb_sep"><?php esc_html_e( 'Trennzeichen & Startseiten-Label', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Einbindung via Shortcode [lean_seo_breadcrumbs] oder PHP-Funktion lean_seo_breadcrumbs().', 'lean-seo' ); ?></p>
					<div class="lean-seo-subfields">
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Trennzeichen:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[breadcrumb_sep]" type="text" id="lean_seo_breadcrumb_sep" value="<?php echo esc_attr( (string) ( $options['breadcrumb_sep'] ?? '»' ) ); ?>" class="lean-seo-input" style="width: 70px; text-align: center;" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Text für Startseite:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[breadcrumb_home]" type="text" id="lean_seo_breadcrumb_home" value="<?php echo esc_attr( (string) ( $options['breadcrumb_home'] ?? __( 'Startseite', 'lean-seo' ) ) ); ?>" class="lean-seo-input" style="width: 200px;" />
						</div>
					</div>
				</div>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_breadcrumb_show_home"><?php esc_html_e( 'Startseite in Breadcrumbs anzeigen', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Fügt den Link zur Startseite als erstes Element der Pfadnavigation ein.', 'lean-seo' ); ?></p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[breadcrumb_show_home]" type="checkbox" id="lean_seo_breadcrumb_show_home" value="1" <?php checked( ! isset( $options['breadcrumb_show_home'] ) || ! empty( $options['breadcrumb_show_home'] ) ); ?> />
					<span class="lean-seo-slider"></span>
				</label>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_breadcrumb_show_current"><?php esc_html_e( 'Aktuellen Titel am Ende anzeigen', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Zeigt den Namen der aktuell geöffneten Seite als letztes Element an.', 'lean-seo' ); ?></p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[breadcrumb_show_current]" type="checkbox" id="lean_seo_breadcrumb_show_current" value="1" <?php checked( ! isset( $options['breadcrumb_show_current'] ) || ! empty( $options['breadcrumb_show_current'] ) ); ?> />
					<span class="lean-seo-slider"></span>
				</label>
			</div>
		</div>
	</div>

	<!-- Social Sharing Vorschaubild -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'Social Sharing Vorschaubild', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label"><?php esc_html_e( 'Globales Vorschaubild (OpenGraph)', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Empfohlene Größe: 1200 x 630 px. Standard-Vorschaubild für Seiten und Beiträge ohne eigenes Beitragsbild.', 'lean-seo' ); ?></p>
					<div class="lean-seo-image-uploader" style="margin-top: 12px;">
						<input type="hidden" name="lean_seo_settings[default_share_image]" id="lean_seo_default_share_image" value="<?php echo esc_attr( (string) ( $options['default_share_image'] ?? '' ) ); ?>" />
						<input type="hidden" name="lean_seo_settings[default_share_image_id]" id="lean_seo_default_share_image_id" value="<?php echo esc_attr( (string) ( $options['default_share_image_id'] ?? '' ) ); ?>" />

						<div id="lean_seo_image_preview" class="lean-seo-preview-box">
							<?php if ( ! empty( $options['default_share_image'] ) ) : ?>
								<img src="<?php echo esc_url( (string) $options['default_share_image'] ); ?>" style="max-width: 300px; height: auto; display: block; margin-bottom: 10px; border-radius: 4px;" alt="" />
							<?php endif; ?>
						</div>
						<button type="button" class="button" id="lean_seo_upload_btn"><?php esc_html_e( 'Bild auswählen / hochladen', 'lean-seo' ); ?></button>
						<button type="button" class="button" id="lean_seo_remove_img_btn" style="<?php echo empty( $options['default_share_image'] ) ? 'display:none;' : ''; ?>"><?php esc_html_e( 'Entfernen', 'lean-seo' ); ?></button>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Unternehmen für Schema.org -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'Unternehmen für Schema.org', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_business_name"><?php esc_html_e( 'Unternehmensname & Schema-Typ', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Basisdaten für das strukturierte JSON-LD Schema im Kopfbereich der Website.', 'lean-seo' ); ?></p>
					<div class="lean-seo-subfields">
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Name:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[business_name]" type="text" id="lean_seo_business_name" value="<?php echo esc_attr( (string) ( $options['business_name'] ?? get_bloginfo( 'name' ) ) ); ?>" class="lean-seo-input" style="width: 260px;" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Typ:', 'lean-seo' ); ?></span>
							<select name="lean_seo_settings[business_type]" id="lean_seo_business_type">
								<option value="VacationRental" <?php selected( $options['business_type'] ?? '', 'VacationRental' ); ?>>VacationRental (Ferienwohnung / Ferienhaus)</option>
								<option value="LodgingBusiness" <?php selected( $options['business_type'] ?? '', 'LodgingBusiness' ); ?>>LodgingBusiness (Unterkunft / Gastgewerbe)</option>
								<option value="LocalBusiness" <?php selected( $options['business_type'] ?? '', 'LocalBusiness' ); ?>>LocalBusiness (Lokales Unternehmen allgemein)</option>
								<option value="ProfessionalService" <?php selected( $options['business_type'] ?? '', 'ProfessionalService' ); ?>>ProfessionalService (Dienstleister / Berater / Agentur)</option>
								<option value="HomeAndConstructionBusiness" <?php selected( $options['business_type'] ?? '', 'HomeAndConstructionBusiness' ); ?>>HomeAndConstructionBusiness (Handwerk / Bauunternehmen)</option>
								<option value="Organization" <?php selected( $options['business_type'] ?? '', 'Organization' ); ?>>Organization (Allgemeine Organisation / Marke)</option>
							</select>
						</div>
					</div>
				</div>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_street"><?php esc_html_e( 'Anschrift & Telefon', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Standortdaten für lokale Suchanfragen und strukturierte Adressauszeichnung.', 'lean-seo' ); ?></p>
					<div class="lean-seo-subfields">
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Straße & Nr.:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[street]" type="text" id="lean_seo_street" value="<?php echo esc_attr( (string) ( $options['street'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 220px;" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'PLZ:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[zip]" type="text" id="lean_seo_zip" value="<?php echo esc_attr( (string) ( $options['zip'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 90px;" placeholder="PLZ" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Stadt:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[city]" type="text" id="lean_seo_city" value="<?php echo esc_attr( (string) ( $options['city'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 180px;" placeholder="Stadt" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Bundesland / Region:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[region]" type="text" id="lean_seo_region" value="<?php echo esc_attr( (string) ( $options['region'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 180px;" placeholder="<?php esc_attr_e( 'z. B. Musterregion', 'lean-seo' ); ?>" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Land (ISO):', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[country]" type="text" id="lean_seo_country" value="<?php echo esc_attr( (string) ( $options['country'] ?? 'DE' ) ); ?>" class="lean-seo-input" style="width: 64px; text-align: center; text-transform: uppercase;" maxlength="2" placeholder="DE" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Telefon:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[telephone]" type="text" id="lean_seo_telephone" value="<?php echo esc_attr( (string) ( $options['telephone'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 180px;" />
						</div>
					</div>
				</div>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_lat"><?php esc_html_e( 'Geokoordinaten & Preisspanne', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Koordinaten (Latitude / Longitude) und optionale Preisspanne für Knowledge Graph und Rich Snippets.', 'lean-seo' ); ?></p>
					<div class="lean-seo-subfields">
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Latitude:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[lat]" type="text" id="lean_seo_lat" value="<?php echo esc_attr( (string) ( $options['lat'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 130px;" placeholder="z. B. 52.520" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Longitude:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[lng]" type="text" id="lean_seo_lng" value="<?php echo esc_attr( (string) ( $options['lng'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 130px;" placeholder="z. B. 13.405" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Preisspanne:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[price_range]" type="text" id="lean_seo_price_range" value="<?php echo esc_attr( (string) ( $options['price_range'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 180px;" placeholder="z. B. ab 75 € / Nacht" />
						</div>
					</div>
				</div>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_google_review_url"><?php esc_html_e( 'Google Rezensions-Link', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Kurzlink aus dem Google Unternehmensprofil. Kann per Shortcode [lean_seo_review_button] eingebunden werden.', 'lean-seo' ); ?></p>
					<div class="lean-seo-field-block">
						<input name="lean_seo_settings[google_review_url]" type="url" id="lean_seo_google_review_url" value="<?php echo esc_attr( (string) ( $options['google_review_url'] ?? '' ) ); ?>" class="lean-seo-input large-text" placeholder="https://g.page/r/.../review" />
					</div>
				</div>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_same_as"><?php esc_html_e( 'Profile & Verzeichnisse', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Eine URL pro Zeile. Verknüpft Profile im Schema.org JSON-LD für Google Knowledge Graph und KI-Suchmaschinen. Tracking-Parameter (z. B. von Airbnb/Booking.com) werden beim Speichern automatisch bereinigt.', 'lean-seo' ); ?></p>
					<div class="lean-seo-field-block">
						<textarea name="lean_seo_settings[same_as]" id="lean_seo_same_as" rows="4" class="lean-seo-input large-text" placeholder="https://maps.google.com/?cid=...&#10;https://www.instagram.com/meineseite"><?php echo esc_textarea( (string) ( $options['same_as'] ?? '' ) ); ?></textarea>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Ferienunterkunft -->
	<div class="lean-seo-card" id="lean_seo_vacation_rental_card" style="<?php echo $is_vr ? '' : 'display:none;'; ?>">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'Ferienunterkunft', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">

			<!-- 1. Kennung, Typ & Ausgabebereich -->
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_vr_identifier"><?php esc_html_e( 'Kennung, Unterkunftstyp & Ausgabebereich', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Pflicht- und Empfehlungsfelder für Google Rich Results (Ferienunterkunft). Auf nicht ausgewählten Seiten (z. B. Impressum, Datenschutz) wird automatisch LodgingBusiness ausgegeben.', 'lean-seo' ); ?></p>
					<div class="lean-seo-subfields">
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Objekt-ID:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[vr_identifier]" type="text" id="lean_seo_vr_identifier" value="<?php echo esc_attr( (string) ( $options['vr_identifier'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 220px;" placeholder="z. B. mein-objekt-01" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Objekttyp:', 'lean-seo' ); ?></span>
							<select name="lean_seo_settings[vr_additional_type]" id="lean_seo_vr_additional_type">
								<option value=""><?php esc_html_e( 'Bitte wählen', 'lean-seo' ); ?></option>
								<?php foreach ( $vr_additional_types as $type_key => $type_label ) : ?>
									<option value="<?php echo esc_attr( $type_key ); ?>" <?php selected( (string) ( $options['vr_additional_type'] ?? '' ), $type_key ); ?>><?php echo esc_html( $type_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Einheit:', 'lean-seo' ); ?></span>
							<select name="lean_seo_settings[vr_accommodation_type]" id="lean_seo_vr_accommodation_type">
								<?php foreach ( $vr_acc_types as $acc_key => $acc_label ) : ?>
									<option value="<?php echo esc_attr( $acc_key ); ?>" <?php selected( (string) ( $options['vr_accommodation_type'] ?? 'EntirePlace' ), $acc_key ); ?>><?php echo esc_html( $acc_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
					<div class="lean-seo-subfields" style="margin-top: 10px;">
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Ausgeben auf:', 'lean-seo' ); ?></span>
							<select name="lean_seo_settings[vr_scope]" id="lean_seo_vr_scope">
								<option value="front_page" <?php selected( $vr_scope, 'front_page' ); ?>><?php esc_html_e( 'Nur Startseite (Empfohlen)', 'lean-seo' ); ?></option>
								<option value="specific_page" <?php selected( $vr_scope, 'specific_page' ); ?>><?php esc_html_e( 'Nur ausgewählte Unterkunftsseite', 'lean-seo' ); ?></option>
								<option value="front_and_page" <?php selected( $vr_scope, 'front_and_page' ); ?>><?php esc_html_e( 'Startseite & ausgewählte Unterkunftsseite', 'lean-seo' ); ?></option>
								<option value="all" <?php selected( $vr_scope, 'all' ); ?>><?php esc_html_e( 'Gesamte Website (alle Seiten)', 'lean-seo' ); ?></option>
							</select>
						</div>
						<div class="lean-seo-subfield-item" id="lean_seo_vr_page_wrap" style="<?php echo in_array( $vr_scope, array( 'specific_page', 'front_and_page' ), true ) ? '' : 'display:none;'; ?>">
							<span><?php esc_html_e( 'Unterkunftsseite:', 'lean-seo' ); ?></span>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => 'lean_seo_settings[vr_listing_page_id]',
									'id'                => 'lean_seo_vr_listing_page_id',
									'selected'          => absint( $vr_listing_page_id ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Ganzzahl über absint(), Ausgabe erfolgt durch WordPress Core.
									'show_option_none'  => esc_html__( 'Seite wählen', 'lean-seo' ),
									'option_none_value' => '0',
								)
							);
							?>
						</div>
					</div>
				</div>
			</div>

			<!-- 2. Objektfotos (mind. 8 Bilder) -->
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label">
						<?php esc_html_e( 'Objektfotos', 'lean-seo' ); ?>
						<span id="lean_seo_vr_img_counter" class="lean-vr-img-counter <?php echo $vr_image_count >= 8 ? 'is-ok' : 'is-warn'; ?>">
							<?php echo esc_html( $vr_image_count . ' / 8 Fotos' ); ?>
						</span>
					</label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Pflichtfeld für Ferienunterkünfte. Google empfiehlt mindestens 8 Fotos (u. a. je mind. 1 Foto von Schlafzimmer, Bad und Wohn-/Gemeinschaftsbereich).', 'lean-seo' ); ?></p>
					<div class="lean-seo-field-block">
						<input type="hidden" name="lean_seo_settings[vr_image_ids]" id="lean_seo_vr_image_ids" value="<?php echo esc_attr( implode( ',', $vr_image_ids ) ); ?>" />
						<div id="lean_seo_vr_gallery_grid" class="lean-vr-gallery-grid">
							<?php foreach ( $vr_image_ids as $img_id ) : ?>
								<?php
								$thumb_url = wp_get_attachment_image_url( $img_id, 'thumbnail' );
								if ( ! $thumb_url ) {
									continue;
								}
								?>
								<div class="lean-vr-thumb" data-id="<?php echo esc_attr( (string) $img_id ); ?>">
									<img src="<?php echo esc_url( $thumb_url ); ?>" alt="" />
									<button type="button" class="lean-vr-thumb-remove" title="<?php esc_attr_e( 'Foto entfernen', 'lean-seo' ); ?>" aria-label="<?php esc_attr_e( 'Foto entfernen', 'lean-seo' ); ?>">&times;</button>
								</div>
							<?php endforeach; ?>
						</div>
						<div class="lean-vr-gallery-actions">
							<button type="button" class="button" id="lean_seo_vr_add_images_btn"><?php esc_html_e( 'Fotos aus Mediathek hinzufügen', 'lean-seo' ); ?></button>
							<button type="button" class="button button-link-delete" id="lean_seo_vr_clear_images_btn" style="<?php echo empty( $vr_image_ids ) ? 'display:none;' : ''; ?>"><?php esc_html_e( 'Alle entfernen', 'lean-seo' ); ?></button>
						</div>
					</div>
				</div>
			</div>

			<!-- 3. Unterkunftsdetails -->
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_vr_occupancy"><?php esc_html_e( 'Belegung, Räume & Fläche', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Maximale Gästeanzahl ist Pflichtfeld. Zimmeranzahl, Bäder und Wohnfläche (m²) ergänzen die Unterkunftsdaten.', 'lean-seo' ); ?></p>
					<div class="lean-seo-subfields">
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Max. Gäste:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[vr_occupancy]" type="number" min="1" max="50" id="lean_seo_vr_occupancy" value="<?php echo esc_attr( ! empty( $options['vr_occupancy'] ) ? (string) $options['vr_occupancy'] : '' ); ?>" class="lean-seo-input" style="width: 76px;" placeholder="z. B. 5" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Zimmer gesamt:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[vr_rooms]" type="number" min="1" max="50" id="lean_seo_vr_rooms" value="<?php echo esc_attr( (string) ( $options['vr_rooms'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 76px;" placeholder="z. B. 2" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Schlafzimmer:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[vr_bedrooms]" type="number" min="0" max="30" id="lean_seo_vr_bedrooms" value="<?php echo esc_attr( (string) ( $options['vr_bedrooms'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 76px;" placeholder="z. B. 1" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Badezimmer:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[vr_bathrooms]" type="number" min="0" max="20" step="0.5" id="lean_seo_vr_bathrooms" value="<?php echo esc_attr( (string) ( $options['vr_bathrooms'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 76px;" placeholder="z. B. 1" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Wohnfläche (m²):', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[vr_floor_size]" type="number" min="1" max="2000" step="0.5" id="lean_seo_vr_floor_size" value="<?php echo esc_attr( (string) ( $options['vr_floor_size'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 88px;" placeholder="z. B. 57" />
						</div>
					</div>
				</div>
			</div>

			<!-- 4. Betten -->
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label"><?php esc_html_e( 'Betten', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Anzahl und Größe der Betten (z. B. 1× King-Size, 1× Doppelbett für Schlafsofa).', 'lean-seo' ); ?></p>
					<div id="lean_seo_vr_beds_list" class="lean-vr-repeater-list">
						<?php foreach ( $vr_beds as $bed_idx => $bed_item ) : ?>
							<div class="lean-vr-repeater-row">
								<div class="lean-seo-subfield-item">
									<span><?php esc_html_e( 'Anzahl:', 'lean-seo' ); ?></span>
									<input type="number" min="1" max="20" name="lean_seo_settings[vr_beds][<?php echo esc_attr( (string) $bed_idx ); ?>][count]" value="<?php echo esc_attr( (string) ( $bed_item['count'] ?? 1 ) ); ?>" class="lean-seo-input" style="width: 72px;" />
								</div>
								<div class="lean-seo-subfield-item">
									<span><?php esc_html_e( 'Bett-Typ:', 'lean-seo' ); ?></span>
									<select name="lean_seo_settings[vr_beds][<?php echo esc_attr( (string) $bed_idx ); ?>][type]">
										<?php foreach ( $vr_bed_types as $bt_key => $bt_label ) : ?>
											<option value="<?php echo esc_attr( $bt_key ); ?>" <?php selected( (string) ( $bed_item['type'] ?? '' ), $bt_key ); ?>><?php echo esc_html( $bt_label ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<button type="button" class="button button-small button-link-delete lean-vr-remove-row"><?php esc_html_e( 'Entfernen', 'lean-seo' ); ?></button>
							</div>
						<?php endforeach; ?>
					</div>
					<button type="button" class="button" id="lean_seo_vr_add_bed_btn" style="margin-top: 8px;"><?php esc_html_e( '+ Bett hinzufügen', 'lean-seo' ); ?></button>
					<template id="lean_seo_vr_bed_tpl">
						<div class="lean-vr-repeater-row">
							<div class="lean-seo-subfield-item">
								<span><?php esc_html_e( 'Anzahl:', 'lean-seo' ); ?></span>
								<input type="number" min="1" max="20" name="lean_seo_settings[vr_beds][__IDX__][count]" value="1" class="lean-seo-input" style="width: 72px;" />
							</div>
							<div class="lean-seo-subfield-item">
								<span><?php esc_html_e( 'Bett-Typ:', 'lean-seo' ); ?></span>
								<select name="lean_seo_settings[vr_beds][__IDX__][type]">
									<?php foreach ( $vr_bed_types as $bt_key => $bt_label ) : ?>
										<option value="<?php echo esc_attr( $bt_key ); ?>"><?php echo esc_html( $bt_label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<button type="button" class="button button-small button-link-delete lean-vr-remove-row"><?php esc_html_e( 'Entfernen', 'lean-seo' ); ?></button>
						</div>
					</template>
				</div>
			</div>

			<!-- 5. Check-in / Check-out, Sprachen & Regeln -->
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_vr_checkin_time"><?php esc_html_e( 'Check-in, Check-out, Sprachen & Haustiere', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Uhrzeiten werden automatisch mit der Zeitzone der Website im ISO-8601-Format ausgegeben.', 'lean-seo' ); ?></p>
					<div class="lean-seo-subfields">
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Check-in ab:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[vr_checkin_time]" type="time" id="lean_seo_vr_checkin_time" value="<?php echo esc_attr( (string) ( $options['vr_checkin_time'] ?? '' ) ); ?>" class="lean-seo-input" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Check-out bis:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[vr_checkout_time]" type="time" id="lean_seo_vr_checkout_time" value="<?php echo esc_attr( (string) ( $options['vr_checkout_time'] ?? '' ) ); ?>" class="lean-seo-input" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Sprachen:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[vr_knows_language]" type="text" id="lean_seo_vr_knows_language" value="<?php echo esc_attr( (string) ( $options['vr_knows_language'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 140px;" placeholder="z. B. de, en" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Haustiere:', 'lean-seo' ); ?></span>
							<select name="lean_seo_settings[vr_pets_allowed]" id="lean_seo_vr_pets_allowed">
								<option value="" <?php selected( (string) ( $options['vr_pets_allowed'] ?? '' ), '' ); ?>><?php esc_html_e( 'Nicht angeben', 'lean-seo' ); ?></option>
								<option value="yes" <?php selected( (string) ( $options['vr_pets_allowed'] ?? '' ), 'yes' ); ?>><?php esc_html_e( 'Erlaubt', 'lean-seo' ); ?></option>
								<option value="no" <?php selected( (string) ( $options['vr_pets_allowed'] ?? '' ), 'no' ); ?>><?php esc_html_e( 'Nicht erlaubt', 'lean-seo' ); ?></option>
							</select>
						</div>
					</div>
				</div>
			</div>

			<!-- 6. Ausstattung -->
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label"><?php esc_html_e( 'Ausstattung', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Wird automatisch mit den von Google erwarteten englischen Schlüsseln im JSON-LD ausgegeben.', 'lean-seo' ); ?></p>
					<div class="lean-seo-subfields">
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Parkplatz:', 'lean-seo' ); ?></span>
							<select name="lean_seo_settings[vr_parking_type]" id="lean_seo_vr_parking_type">
								<option value="" <?php selected( (string) ( $options['vr_parking_type'] ?? '' ), '' ); ?>><?php esc_html_e( 'Nicht angeben', 'lean-seo' ); ?></option>
								<option value="Free" <?php selected( (string) ( $options['vr_parking_type'] ?? '' ), 'Free' ); ?>><?php esc_html_e( 'Kostenlos', 'lean-seo' ); ?></option>
								<option value="Paid" <?php selected( (string) ( $options['vr_parking_type'] ?? '' ), 'Paid' ); ?>><?php esc_html_e( 'Kostenpflichtig', 'lean-seo' ); ?></option>
								<option value="None" <?php selected( (string) ( $options['vr_parking_type'] ?? '' ), 'None' ); ?>><?php esc_html_e( 'Kein Parkplatz', 'lean-seo' ); ?></option>
							</select>
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Pool:', 'lean-seo' ); ?></span>
							<select name="lean_seo_settings[vr_pool_type]" id="lean_seo_vr_pool_type">
								<option value="" <?php selected( (string) ( $options['vr_pool_type'] ?? '' ), '' ); ?>><?php esc_html_e( 'Nicht angeben', 'lean-seo' ); ?></option>
								<option value="Outdoor" <?php selected( (string) ( $options['vr_pool_type'] ?? '' ), 'Outdoor' ); ?>><?php esc_html_e( 'Außenpool', 'lean-seo' ); ?></option>
								<option value="Indoor" <?php selected( (string) ( $options['vr_pool_type'] ?? '' ), 'Indoor' ); ?>><?php esc_html_e( 'Innenpool', 'lean-seo' ); ?></option>
								<option value="None" <?php selected( (string) ( $options['vr_pool_type'] ?? '' ), 'None' ); ?>><?php esc_html_e( 'Kein Pool', 'lean-seo' ); ?></option>
							</select>
						</div>
					</div>
					<div class="lean-vr-amenities-grid">
						<?php foreach ( $vr_boolean_list as $am_key => $am_label ) : ?>
							<label class="lean-vr-amenity-item">
								<input type="checkbox" name="lean_seo_settings[vr_amenities][]" value="<?php echo esc_attr( $am_key ); ?>" <?php checked( in_array( $am_key, $vr_amenities, true ) ); ?> />
								<span><?php echo esc_html( $am_label ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<!-- 7. Bewertungen -->
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_vr_rating_value"><?php esc_html_e( 'Bewertungen', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Optional. Google-Richtlinie: Nur ausfüllen, wenn entsprechende Bewertungen sichtbar auf der Zielseite angezeigt werden. DSGVO-Hinweis: Für Klarnamen von Gästen Einwilligung einholen oder pseudonymisieren (z. B. „Julia K.“).', 'lean-seo' ); ?></p>
					<div class="lean-seo-subfields">
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Durchschnitt:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[vr_rating_value]" type="number" min="1" max="10" step="0.01" id="lean_seo_vr_rating_value" value="<?php echo esc_attr( (string) ( $options['vr_rating_value'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 90px;" placeholder="z. B. 4.9" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Anzahl:', 'lean-seo' ); ?></span>
							<input name="lean_seo_settings[vr_rating_count]" type="number" min="1" id="lean_seo_vr_rating_count" value="<?php echo esc_attr( (string) ( $options['vr_rating_count'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 90px;" placeholder="z. B. 24" />
						</div>
						<div class="lean-seo-subfield-item">
							<span><?php esc_html_e( 'Skala:', 'lean-seo' ); ?></span>
							<select name="lean_seo_settings[vr_best_rating]" id="lean_seo_vr_best_rating">
								<option value="5" <?php selected( (int) ( $options['vr_best_rating'] ?? 5 ), 5 ); ?>>5 Sterne</option>
								<option value="10" <?php selected( (int) ( $options['vr_best_rating'] ?? 5 ), 10 ); ?>>10 Punkte</option>
							</select>
						</div>
					</div>

					<div id="lean_seo_vr_reviews_list" class="lean-vr-repeater-list" style="margin-top: 12px;">
						<?php foreach ( $vr_reviews as $rev_idx => $rev_item ) : ?>
							<div class="lean-vr-repeater-row lean-vr-review-row">
								<div class="lean-vr-review-meta">
									<div class="lean-seo-subfield-item">
										<span><?php esc_html_e( 'Autor:', 'lean-seo' ); ?></span>
										<input type="text" name="lean_seo_settings[vr_reviews][<?php echo esc_attr( (string) $rev_idx ); ?>][author]" value="<?php echo esc_attr( (string) ( $rev_item['author'] ?? '' ) ); ?>" class="lean-seo-input" style="width: 170px;" placeholder="z. B. Julia K." />
									</div>
									<div class="lean-seo-subfield-item">
										<span><?php esc_html_e( 'Bewertung:', 'lean-seo' ); ?></span>
										<input type="number" min="1" max="10" step="0.1" name="lean_seo_settings[vr_reviews][<?php echo esc_attr( (string) $rev_idx ); ?>][rating]" value="<?php echo esc_attr( (string) ( $rev_item['rating'] ?? '5' ) ); ?>" class="lean-seo-input" style="width: 72px;" />
									</div>
									<div class="lean-seo-subfield-item">
										<span><?php esc_html_e( 'Datum:', 'lean-seo' ); ?></span>
										<input type="date" name="lean_seo_settings[vr_reviews][<?php echo esc_attr( (string) $rev_idx ); ?>][date]" value="<?php echo esc_attr( (string) ( $rev_item['date'] ?? '' ) ); ?>" class="lean-seo-input" />
									</div>
									<button type="button" class="button button-small button-link-delete lean-vr-remove-row"><?php esc_html_e( 'Entfernen', 'lean-seo' ); ?></button>
								</div>
								<textarea name="lean_seo_settings[vr_reviews][<?php echo esc_attr( (string) $rev_idx ); ?>][body]" rows="2" class="lean-seo-input large-text" placeholder="<?php esc_attr_e( 'Bewertungstext (wie auf der Seite sichtbar)...', 'lean-seo' ); ?>"><?php echo esc_textarea( (string) ( $rev_item['body'] ?? '' ) ); ?></textarea>
							</div>
						<?php endforeach; ?>
					</div>
					<button type="button" class="button" id="lean_seo_vr_add_review_btn" style="margin-top: 8px;"><?php esc_html_e( '+ Einzelrezension hinzufügen', 'lean-seo' ); ?></button>
					<template id="lean_seo_vr_review_tpl">
						<div class="lean-vr-repeater-row lean-vr-review-row">
							<div class="lean-vr-review-meta">
								<div class="lean-seo-subfield-item">
									<span><?php esc_html_e( 'Autor:', 'lean-seo' ); ?></span>
									<input type="text" name="lean_seo_settings[vr_reviews][__IDX__][author]" value="" class="lean-seo-input" style="width: 170px;" placeholder="z. B. Julia K." />
								</div>
								<div class="lean-seo-subfield-item">
									<span><?php esc_html_e( 'Bewertung:', 'lean-seo' ); ?></span>
									<input type="number" min="1" max="10" step="0.1" name="lean_seo_settings[vr_reviews][__IDX__][rating]" value="5" class="lean-seo-input" style="width: 72px;" />
								</div>
								<div class="lean-seo-subfield-item">
									<span><?php esc_html_e( 'Datum:', 'lean-seo' ); ?></span>
									<input type="date" name="lean_seo_settings[vr_reviews][__IDX__][date]" value="" class="lean-seo-input" />
								</div>
								<button type="button" class="button button-small button-link-delete lean-vr-remove-row"><?php esc_html_e( 'Entfernen', 'lean-seo' ); ?></button>
							</div>
							<textarea name="lean_seo_settings[vr_reviews][__IDX__][body]" rows="2" class="lean-seo-input large-text" placeholder="<?php esc_attr_e( 'Bewertungstext (wie auf der Seite sichtbar)...', 'lean-seo' ); ?>"></textarea>
						</div>
					</template>
				</div>
			</div>

		</div>
	</div>

	<!-- Plugin-Verhalten & Deinstallation -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'Plugin-Verhalten & Deinstallation', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_enable_404_monitor"><?php esc_html_e( '404-Fehlerprotokoll aktivieren', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Protokolliert aufgerufene 404-Pfade ohne IP-Speicherung und ohne Referrer-Query-Parameter (max. 50 Einträge, automatische Löschung nach 30 Tagen).', 'lean-seo' ); ?></p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[enable_404_monitor]" type="checkbox" id="lean_seo_enable_404_monitor" value="1" <?php checked( $enable_404_monitor ); ?> />
					<span class="lean-seo-slider"></span>
				</label>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_enable_redirect_hits"><?php esc_html_e( 'Aufrufe von Weiterleitungen zählen', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Zählt Weiterleitungs-Treffer gedrosselt (max. 1 Schreibvorgang pro Minute und Regel). Bei sehr hohem Traffic optional deaktivierbar.', 'lean-seo' ); ?></p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[enable_redirect_hits]" type="checkbox" id="lean_seo_enable_redirect_hits" value="1" <?php checked( $enable_redirect_hits ); ?> />
					<span class="lean-seo-slider"></span>
				</label>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_delete_data_on_uninstall"><?php esc_html_e( 'Alle SEO-Beitragsdaten bei Deinstallation löschen', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Entfernt beim Löschen des Plugins zusätzlich alle gespeicherten SEO-Titel, Meta-Beschreibungen und Robots-Einstellungen aus den Beiträgen.', 'lean-seo' ); ?></p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[delete_data_on_uninstall]" type="checkbox" id="lean_seo_delete_data_on_uninstall" value="1" <?php checked( $delete_data_on_uninstall ); ?> />
					<span class="lean-seo-slider"></span>
				</label>
			</div>
		</div>
	</div>

	<div class="lean-seo-footer-actions">
		<button type="submit" class="button button-primary lean-seo-save-btn">
			<?php esc_html_e( 'Änderungen speichern', 'lean-seo' ); ?>
		</button>
	</div>
</form>
