<?php
/**
 * Tab-View: Robots, KI (llms.txt) & IndexNow.
 *
 * @var array $options Aktuelle Plugin-Einstellungen.
 *
 * @package CaroMate\LeanSEO
 */

defined( 'ABSPATH' ) || exit;

use LeanSEO\Core\IndexNow;
use LeanSEO\Core\RobotsAndLlms;

$custom_robots   = (string) ( $options['custom_robots_txt'] ?? '' );
$custom_llms     = (string) ( $options['custom_llms_txt'] ?? '' );
$enable_indexnow = IndexNow::is_enabled();

$robots_url = home_url( '/robots.txt' );
$llms_url   = home_url( '/llms.txt' );
$api_key    = '';
$key_url    = '';
$last_log   = array();

if ( $enable_indexnow ) {
	$api_key  = IndexNow::get_api_key();
	$key_url  = home_url( '/' . $api_key . '.txt' );
	$last_log = IndexNow::get_last_ping();
}
?>
<form method="post" action="options.php">
	<?php settings_fields( 'lean_seo_settings_group' ); ?>
	<input type="hidden" name="lean_seo_settings[robots_settings_submitted]" value="1" />

	<!-- Virtuelle robots.txt -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'Virtuelle robots.txt', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_custom_robots"><?php esc_html_e( 'Inhalt der robots.txt', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc">
						<?php esc_html_e( 'Wird dynamisch erzeugt, sofern keine physische robots.txt auf dem Server liegt. Leer lassen für Standard-Regeln.', 'lean-seo' ); ?>
					</p>

					<?php if ( RobotsAndLlms::has_physical_robots_txt() ) : ?>
						<div class="notice notice-warning inline" style="margin: 12px 0; padding: 12px 16px; border-left: 4px solid var(--accent-light-bg); background: #fff8f6; border-radius: 4px;">
							<p style="margin: 0; color: var(--ink); font-size: 13px; line-height: 1.5;">
								<strong style="display: block; margin-bottom: 4px; font-size: 13.5px; color: var(--accent-light-bg);"><?php esc_html_e( 'Hinweis: Physische robots.txt im Webroot gefunden', 'lean-seo' ); ?></strong>
								<?php esc_html_e( 'Auf deinem Server liegt eine physische robots.txt-Datei. Der Webserver liefert diese Datei direkt aus, wodurch die hier konfigurierten virtuellen Regeln ignoriert werden.', 'lean-seo' ); ?>
							</p>
						</div>
						<p style="margin: 10px 0; display: flex; align-items: center; gap: 6px;">
							<span class="lean-status-icon cross">✕</span>
							<span style="color: var(--accent-light-bg); font-weight: 600; font-size: 13px;"><?php esc_html_e( 'Physische Datei übersteuert virtuelle robots.txt:', 'lean-seo' ); ?></span>
							<a href="<?php echo esc_url( $robots_url ); ?>" target="_blank" rel="noopener noreferrer" class="lean-sitemap-link">
								<?php echo esc_html( $robots_url ); ?> ↗
							</a>
						</p>
					<?php else : ?>
						<p style="margin: 10px 0; display: flex; align-items: center; gap: 6px;">
							<span class="lean-status-icon check">✓</span>
							<span class="lean-seo-desc"><?php esc_html_e( 'Aktiv unter:', 'lean-seo' ); ?></span>
							<a href="<?php echo esc_url( $robots_url ); ?>" target="_blank" rel="noopener noreferrer" class="lean-sitemap-link">
								<?php echo esc_html( $robots_url ); ?> ↗
							</a>
						</p>
					<?php endif; ?>

					<div class="lean-seo-field-block">
						<textarea name="lean_seo_settings[custom_robots_txt]" id="lean_seo_custom_robots" rows="8" class="lean-seo-input large-text code" placeholder="User-agent: *&#10;Disallow: /wp-admin/&#10;Allow: /wp-admin/admin-ajax.php&#10;Disallow: /?s=&#10;&#10;Sitemap: <?php echo esc_url( home_url( '/sitemap_index.xml' ) ); ?>"><?php echo esc_textarea( $custom_robots ); ?></textarea>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- llms.txt -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'llms.txt (GEO-Standard)', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_custom_llms"><?php esc_html_e( 'Benutzerdefinierte llms.txt (Markdown)', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc">
						<?php esc_html_e( 'Stellt KI-Crawlern eine strukturierte Markdown-Zusammenfassung deiner Website zur Verfügung. Leer lassen für automatische Generierung.', 'lean-seo' ); ?>
					</p>
					<p style="margin: 10px 0; display: flex; align-items: center; gap: 6px;">
						<span class="lean-status-icon check">✓</span>
						<span class="lean-seo-desc"><?php esc_html_e( 'Aktiv unter:', 'lean-seo' ); ?></span>
						<a href="<?php echo esc_url( $llms_url ); ?>" target="_blank" rel="noopener noreferrer" class="lean-sitemap-link">
							<?php echo esc_html( $llms_url ); ?> ↗
						</a>
					</p>
					<div class="lean-seo-field-block">
						<textarea name="lean_seo_settings[custom_llms_txt]" id="lean_seo_custom_llms" rows="10" class="lean-seo-input large-text code" placeholder="# <?php echo esc_attr( get_bloginfo( 'name' ) ); ?>&#10;&#10;> <?php echo esc_attr( get_bloginfo( 'description' ) ); ?>&#10;&#10;## Übersicht&#10;..."><?php echo esc_textarea( $custom_llms ); ?></textarea>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- IndexNow Opt-in -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'IndexNow (Optional)', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_enable_indexnow"><?php esc_html_e( 'IndexNow aktivieren (Opt-in)', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc">
						<?php esc_html_e( 'Standardmäßig deaktiviert. Bei Aktivierung werden veröffentlichte und aktualisierte öffentliche URLs an api.indexnow.org (Drittlandübermittlung an das IndexNow-Konsortium, u. a. Bing, Yandex, Seznam, Naver) gemeldet und die Verifizierungsdatei unter /{key}.txt bereitgestellt.', 'lean-seo' ); ?>
						<a href="https://www.indexnow.org/terms" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Nutzungsbedingungen', 'lean-seo' ); ?></a> ·
						<a href="https://privacy.microsoft.com/privacystatement" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Datenschutzhinweise', 'lean-seo' ); ?></a>
					</p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[enable_indexnow]" type="checkbox" id="lean_seo_enable_indexnow" value="1" <?php checked( $enable_indexnow ); ?> />
					<span class="lean-seo-slider"></span>
				</label>
			</div>

			<?php if ( $enable_indexnow ) : ?>
				<div class="lean-seo-row">
					<div class="lean-seo-info">
						<span class="lean-seo-label"><?php esc_html_e( 'API-Schlüssel & Status', 'lean-seo' ); ?></span>
						<p style="margin: 10px 0; display: flex; align-items: center; gap: 6px;">
							<span class="lean-status-icon check">✓</span>
							<span class="lean-seo-desc"><?php esc_html_e( 'Verifizierungsdatei:', 'lean-seo' ); ?></span>
							<a href="<?php echo esc_url( $key_url ); ?>" target="_blank" rel="noopener noreferrer" class="lean-sitemap-link">
								<?php echo esc_html( $key_url ); ?> ↗
							</a>
						</p>
						<div class="lean-seo-subfields">
							<div class="lean-seo-subfield-item">
								<span><?php esc_html_e( 'Schlüssel:', 'lean-seo' ); ?></span>
								<code><?php echo esc_html( $api_key ); ?></code>
								<button type="submit" form="lean-seo-regenerate-indexnow-form" class="button button-small" onclick="return confirm('<?php echo esc_attr( esc_js( __( 'Neuen IndexNow-Schlüssel erzeugen?', 'lean-seo' ) ) ); ?>');">
									<?php esc_html_e( 'Neu generieren', 'lean-seo' ); ?>
								</button>
							</div>
							<div class="lean-seo-subfield-item">
								<span><?php esc_html_e( 'Letzte Übertragung:', 'lean-seo' ); ?></span>
								<?php if ( ! empty( $last_log['time'] ) ) : ?>
									<span class="lean-status-icon <?php echo ! empty( $last_log['success'] ) ? 'check' : 'cross'; ?>">
										<?php echo ! empty( $last_log['success'] ) ? '✓' : '✕'; ?>
									</span>
									<strong><?php echo esc_html( (string) $last_log['time'] ); ?></strong>
									(HTTP <code><?php echo esc_html( (string) $last_log['code'] ); ?></code>: <?php echo esc_html( (string) ( $last_log['message'] ?? '' ) ); ?>)
								<?php else : ?>
									<span class="lean-seo-desc"><?php esc_html_e( 'Noch keine Übertragung ausgelöst.', 'lean-seo' ); ?></span>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<div class="lean-seo-footer-actions" style="margin-bottom: 28px;">
		<button type="submit" class="button button-primary lean-seo-save-btn">
			<?php esc_html_e( 'Änderungen speichern', 'lean-seo' ); ?>
		</button>
	</div>
</form>

<?php if ( $enable_indexnow ) : ?>
	<!-- Eigenständiges POST-Formular außerhalb des options.php-Formulars (keine verschachtelten Forms) -->
	<form id="lean-seo-regenerate-indexnow-form" method="post" action="" style="display: none;">
		<input type="hidden" name="lean_seo_action" value="lean_seo_regenerate_indexnow" />
		<?php wp_nonce_field( 'lean_seo_regenerate_indexnow', 'lean_seo_nonce' ); ?>
	</form>

	<!-- Manuelle IndexNow-Einreichung -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'IndexNow: URL manuell einreichen', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="indexnow_manual_url"><?php esc_html_e( 'URL an api.indexnow.org senden', 'lean-seo' ); ?></label>
					<form method="post" action="" style="margin-top: 10px;">
						<?php wp_nonce_field( 'lean_seo_indexnow_submit', 'lean_seo_indexnow_submit_nonce' ); ?>
						<div style="display: flex; gap: 10px; max-width: 650px; align-items: center;">
							<input type="url" name="indexnow_manual_url" id="indexnow_manual_url" value="<?php echo esc_attr( home_url( '/' ) ); ?>" class="lean-seo-input large-text" required placeholder="https://..." />
							<button type="submit" class="button button-primary lean-seo-save-btn" style="padding: 6px 18px !important; white-space: nowrap;"><?php esc_html_e( 'Jetzt einreichen', 'lean-seo' ); ?></button>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
<?php endif; ?>
