<?php
/**
 * Tab-View: XML-Sitemap.
 *
 * @var array $options Aktuelle Plugin-Einstellungen.
 *
 * @package CaroMate\LeanSEO
 */

defined( 'ABSPATH' ) || exit;

$enable_sitemap = ! isset( $options['enable_sitemap'] ) || ! empty( $options['enable_sitemap'] );
$include_images = ! isset( $options['sitemap_include_images'] ) || ! empty( $options['sitemap_include_images'] );
$sitemap_url    = home_url( '/sitemap_index.xml' );
?>
<form method="post" action="options.php">
	<?php settings_fields( 'lean_seo_settings_group' ); ?>
	<input type="hidden" name="lean_seo_settings[sitemap_settings_submitted]" value="1" />

	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'XML-Sitemap', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<?php if ( $enable_sitemap ) : ?>
				<div class="lean-seo-row">
					<div class="lean-seo-info" style="display: flex; align-items: center; gap: 8px;">
						<span class="lean-status-icon check">✓</span>
						<span class="lean-seo-desc"><?php esc_html_e( 'Sitemap aktiv unter:', 'lean-seo' ); ?></span>
						<a href="<?php echo esc_url( $sitemap_url ); ?>" target="_blank" rel="noopener noreferrer" class="lean-sitemap-link">
							<?php echo esc_html( $sitemap_url ); ?> ↗
						</a>
					</div>
				</div>
			<?php endif; ?>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_enable_sitemap"><?php esc_html_e( 'XML-Sitemap aktivieren', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Erzeugt eine performante Sitemap unter /sitemap_index.xml und ersetzt die standardmäßige WordPress-Sitemap.', 'lean-seo' ); ?></p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[enable_sitemap]" type="checkbox" id="lean_seo_enable_sitemap" value="1" <?php checked( $enable_sitemap ); ?> />
					<span class="lean-seo-slider"></span>
				</label>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_sitemap_images"><?php esc_html_e( 'Bilder in die Sitemap aufnehmen', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc"><?php esc_html_e( 'Nimmt Beitragsbilder und im Inhalt eingebettete Bilder für die Google Bildersuche in die Sitemap auf.', 'lean-seo' ); ?></p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[sitemap_include_images]" type="checkbox" id="lean_seo_sitemap_images" value="1" <?php checked( $include_images ); ?> />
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
