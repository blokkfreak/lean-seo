<?php
/**
 * Tab-View: Bilder-SEO.
 *
 * @var array $options Aktuelle Plugin-Einstellungen.
 *
 * @package CaroMate\LeanSEO
 */

defined( 'ABSPATH' ) || exit;

$auto_alt   = ! isset( $options['image_auto_alt'] ) || ! empty( $options['image_auto_alt'] );
$auto_title = ! empty( $options['image_auto_title'] );
$lcp_opt    = ! isset( $options['image_lcp_optimization'] ) || ! empty( $options['image_lcp_optimization'] );
?>
<form method="post" action="options.php">
	<?php settings_fields( 'lean_seo_settings_group' ); ?>
	<input type="hidden" name="lean_seo_settings[image_settings_submitted]" value="1" />

	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'Bilder-SEO & Core Web Vitals', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_image_auto_alt"><?php esc_html_e( 'Fehlende alt-Attribute automatisch ergänzen', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc">
						<?php esc_html_e( 'Fallback-Hierarchie: Alt-Text aus Mediathek -> Fokus-Keyword des Beitrags -> Titel des Beitrags.', 'lean-seo' ); ?>
					</p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[image_auto_alt]" type="checkbox" id="lean_seo_image_auto_alt" value="1" <?php checked( $auto_alt ); ?> />
					<span class="lean-seo-slider"></span>
				</label>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_image_auto_title"><?php esc_html_e( 'Fehlende title-Attribute automatisch ergänzen', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc">
						<?php esc_html_e( 'Ergänzt das title-Attribut am <img>-Tag basierend auf dem Mediathek- oder Beitragstitel.', 'lean-seo' ); ?>
					</p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[image_auto_title]" type="checkbox" id="lean_seo_image_auto_title" value="1" <?php checked( $auto_title ); ?> />
					<span class="lean-seo-slider"></span>
				</label>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_image_lcp"><?php esc_html_e( 'LCP-Bild-Priorisierung aktivieren (fetchpriority="high" & eager loading)', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc">
						<?php esc_html_e( 'Verbessert den Google Core Web Vital "Largest Contentful Paint": Das Beitragsbild oder das erste Inhaltsbild wird sofort mit hoher Priorität geladen.', 'lean-seo' ); ?>
					</p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[image_lcp_optimization]" type="checkbox" id="lean_seo_image_lcp" value="1" <?php checked( $lcp_opt ); ?> />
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
