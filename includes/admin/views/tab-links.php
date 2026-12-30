<?php
/**
 * Tab-View: Links & Crawl-Schutz.
 *
 * @var array $options Aktuelle Plugin-Einstellungen.
 *
 * @package CaroMate\LeanSEO
 */

defined( 'ABSPATH' ) || exit;

$open_blank     = ! isset( $options['external_links_blank'] ) || ! empty( $options['external_links_blank'] );
$add_nofollow   = ! empty( $options['external_links_nofollow'] );
$whitelist      = (string) ( $options['external_links_whitelist'] ?? '' );
$disable_author = ! isset( $options['disable_author_archives'] ) || ! empty( $options['disable_author_archives'] );
$disable_date   = ! isset( $options['disable_date_archives'] ) || ! empty( $options['disable_date_archives'] );
$cleanup_head   = ! isset( $options['cleanup_wp_head'] ) || ! empty( $options['cleanup_wp_head'] );
?>
<form method="post" action="options.php">
	<?php settings_fields( 'lean_seo_settings_group' ); ?>
	<input type="hidden" name="lean_seo_settings[links_settings_submitted]" value="1" />

	<!-- Externe Links -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'Externe Links', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_links_blank"><?php esc_html_e( 'Externe Links in neuem Tab öffnen (target="_blank")', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Ergänzt automatisch target="_blank" und rel="noopener" bei ausgehenden Verlinkungen im Inhalt.', 'lean-seo' ); ?></p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[external_links_blank]" type="checkbox" id="lean_seo_links_blank" value="1" <?php checked( $open_blank ); ?> />
					<span class="lean-seo-slider"></span>
				</label>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_links_nofollow"><?php esc_html_e( 'rel="nofollow" zu allen externen Links hinzufügen', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Weist Suchmaschinen an, ausgehenden Links standardmäßig keinen Linkjuice zu vererben.', 'lean-seo' ); ?></p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[external_links_nofollow]" type="checkbox" id="lean_seo_links_nofollow" value="1" <?php checked( $add_nofollow ); ?> />
					<span class="lean-seo-slider"></span>
				</label>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_links_whitelist"><?php esc_html_e( 'Domain-Whitelist', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Kommagetrennt oder eine Domain pro Zeile. Ausgenommene Domains erhalten kein nofollow.', 'lean-seo' ); ?></p>
					<div class="lean-seo-field-block">
						<textarea name="lean_seo_settings[external_links_whitelist]" id="lean_seo_links_whitelist" rows="3" class="lean-seo-input large-text" placeholder="meine-partnerseite.de, beispiel.de"><?php echo esc_textarea( $whitelist ); ?></textarea>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Archiv- & Crawl-Schutz -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'Archiv- & Crawl-Schutz', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_disable_author"><?php esc_html_e( 'Autoren-Archive deaktivieren (301-Redirect auf Startseite)', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Empfohlen bei 1-Autoren-Websites zur Vermeidung von Duplicate Content.', 'lean-seo' ); ?></p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[disable_author_archives]" type="checkbox" id="lean_seo_disable_author" value="1" <?php checked( $disable_author ); ?> />
					<span class="lean-seo-slider"></span>
				</label>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_disable_date"><?php esc_html_e( 'Datums-Archive deaktivieren (301-Redirect auf Startseite)', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Schaltet veraltete Kalender-Archive ab, um Crawl-Budget zu schonen.', 'lean-seo' ); ?></p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[disable_date_archives]" type="checkbox" id="lean_seo_disable_date" value="1" <?php checked( $disable_date ); ?> />
					<span class="lean-seo-slider"></span>
				</label>
			</div>
		</div>
	</div>

	<!-- Kopfbereich & HTML-Bereinigung -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'Kopfbereich & HTML-Bereinigung', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_cleanup_wp_head"><?php esc_html_e( 'Veraltete Meta-Tags, Emoji-Skripte & WP-Versionsnummer entfernen', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc">
						<?php esc_html_e( 'Entfernt wp_generator, wlwmanifest, RSD, Shortlinks, Inline-Emoji-Skripte und DNS-Prefetches aus dem HTML-Header.', 'lean-seo' ); ?>
					</p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[cleanup_wp_head]" type="checkbox" id="lean_seo_cleanup_wp_head" value="1" <?php checked( $cleanup_head ); ?> />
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
