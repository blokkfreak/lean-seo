<?php
/**
 * Tab-View: 301-Weiterleitungen & 404-Protokoll.
 *
 * @package CaroMate\LeanSEO
 */

defined( 'ABSPATH' ) || exit;

use LeanSEO\Redirects\NotFoundMonitor;
use LeanSEO\Redirects\RedirectManager;

$redirects      = RedirectManager::get_redirects();
$not_found_logs = NotFoundMonitor::get_logs();
$raw_prefill    = isset( $_GET['prefill_source'] ) && is_string( $_GET['prefill_source'] ) ? wp_unslash( $_GET['prefill_source'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Vorausfüllung aus interner 404-Liste, direkt darunter über sanitize_uri_value() bereinigt.
$prefill_source = RedirectManager::sanitize_uri_value( $raw_prefill );
?>
<!-- Neue Weiterleitung anlegen -->
<div class="lean-seo-card">
	<div class="lean-seo-card-header">
		<h2><?php esc_html_e( 'Neue Weiterleitung anlegen', 'lean-seo' ); ?><span class="dot"></span></h2>
	</div>
	<div class="lean-seo-card-body">
		<div class="lean-seo-row">
			<div class="lean-seo-info">
				<form method="post" action="">
					<?php wp_nonce_field( 'lean_seo_add_redirect', 'lean_seo_add_redirect_nonce' ); ?>
					<div class="lean-redirect-form-row">
						<div class="lean-field-group">
							<label class="lean-seo-label" for="redirect_source"><?php esc_html_e( 'Alte URL (Quell-Pfad)', 'lean-seo' ); ?></label>
							<input type="text" name="redirect_source" id="redirect_source" value="<?php echo esc_attr( $prefill_source ); ?>" placeholder="/alter-beitrags-slug/" class="lean-seo-input regular-text" required />
						</div>
						<div class="lean-field-group">
							<label class="lean-seo-label" for="redirect_target"><?php esc_html_e( 'Ziel-URL (Pfad oder https://...)', 'lean-seo' ); ?></label>
							<input type="text" name="redirect_target" id="redirect_target" placeholder="/neuer-beitrags-slug/" class="lean-seo-input regular-text" required />
						</div>
						<div class="lean-field-group">
							<label class="lean-seo-label" for="redirect_code"><?php esc_html_e( 'HTTP-Code', 'lean-seo' ); ?></label>
							<select name="redirect_code" id="redirect_code" class="lean-seo-select">
								<option value="301"><?php esc_html_e( '301 Permanent', 'lean-seo' ); ?></option>
								<option value="302"><?php esc_html_e( '302 Temporär', 'lean-seo' ); ?></option>
							</select>
						</div>
						<div class="lean-field-group" style="align-self: flex-end;">
							<button type="submit" class="button button-primary lean-seo-save-btn" style="padding: 6px 18px !important;"><?php esc_html_e( 'Weiterleitung anlegen', 'lean-seo' ); ?></button>
						</div>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>

<!-- Aktive Weiterleitungen -->
<div class="lean-seo-card">
	<div class="lean-seo-card-header">
		<h2><?php esc_html_e( 'Aktive Weiterleitungen', 'lean-seo' ); ?><span class="dot"></span></h2>
	</div>
	<div class="lean-seo-card-body">
		<div class="lean-seo-row" style="flex-direction: column; align-items: stretch;">
			<p class="lean-seo-desc">
				<?php esc_html_e( 'Fängt Änderungen an Beitrags- und Seiten-URLs per 301 ab. Weiterleitungsketten werden automatisch aufgelöst.', 'lean-seo' ); ?>
				<span class="lean-badge-count"><?php echo esc_html( (string) count( $redirects ) ); ?></span>
			</p>

			<?php if ( empty( $redirects ) ) : ?>
				<p class="lean-seo-desc" style="font-style: italic; padding-top: 8px;">
					<?php esc_html_e( 'Noch keine Weiterleitungen vorhanden. Sobald du den Permalink eines Beitrags änderst oder manuell eine Umleitung anlegst, erscheint sie hier.', 'lean-seo' ); ?>
				</p>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped lean-redirect-table">
					<thead>
						<tr>
							<th width="32%"><?php esc_html_e( 'Quell-URL (Alt)', 'lean-seo' ); ?></th>
							<th width="32%"><?php esc_html_e( 'Ziel-URL (Neu)', 'lean-seo' ); ?></th>
							<th width="10%"><?php esc_html_e( 'Typ', 'lean-seo' ); ?></th>
							<th width="8%" style="text-align: center;"><?php esc_html_e( 'Aufrufe', 'lean-seo' ); ?></th>
							<th width="10%"><?php esc_html_e( 'Erstellt', 'lean-seo' ); ?></th>
							<th width="8%" style="text-align: right;"><?php esc_html_e( 'Aktion', 'lean-seo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $redirects as $r ) : ?>
							<tr>
								<td>
									<code><?php echo esc_html( (string) $r['source'] ); ?></code>
									<?php if ( ! empty( $r['auto'] ) ) : ?>
										<span class="lean-badge-auto" title="<?php esc_attr_e( 'Automatisch durch Slug-Änderung erstellt', 'lean-seo' ); ?>">Auto-Slug</span>
									<?php endif; ?>
								</td>
								<td>
									<a href="<?php echo esc_url( 0 === strpos( (string) $r['target'], 'http' ) ? (string) $r['target'] : home_url( (string) $r['target'] ) ); ?>" target="_blank" rel="noopener noreferrer">
										<code><?php echo esc_html( (string) $r['target'] ); ?></code>
									</a>
								</td>
								<td>
									<span class="lean-badge <?php echo 301 === (int) $r['code'] ? 'lean-badge-index' : 'lean-badge-noindex'; ?>">
										<?php echo esc_html( (string) $r['code'] ); ?>
									</span>
								</td>
								<td style="text-align: center;">
									<strong><?php echo esc_html( (string) ( $r['hits'] ?? 0 ) ); ?></strong>
								</td>
								<td>
									<small style="color: var(--ink-soft);"><?php echo esc_html( substr( (string) ( $r['created_at'] ?? '' ), 0, 10 ) ); ?></small>
								</td>
								<td style="text-align: right;">
									<form method="post" action="" style="display: inline;">
										<input type="hidden" name="lean_seo_action" value="lean_seo_delete_redirect" />
										<input type="hidden" name="redirect_id" value="<?php echo esc_attr( (string) ( $r['id'] ?? '' ) ); ?>" />
										<?php wp_nonce_field( 'lean_seo_delete_redirect_' . ( $r['id'] ?? '' ), 'lean_seo_nonce' ); ?>
										<button type="submit" class="button button-small button-link-delete" onclick="return confirm('<?php echo esc_attr( esc_js( __( 'Diese Weiterleitung wirklich löschen?', 'lean-seo' ) ) ); ?>');">
											<?php esc_html_e( 'Löschen', 'lean-seo' ); ?>
										</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	</div>
</div>

<!-- 404-Fehlerprotokoll -->
<div class="lean-seo-card">
	<div class="lean-seo-card-header">
		<h2><?php esc_html_e( '404-Fehlerprotokoll', 'lean-seo' ); ?><span class="dot"></span></h2>
	</div>
	<div class="lean-seo-card-body">
		<div class="lean-seo-row" style="align-items: center; justify-content: space-between;">
			<div class="lean-seo-info">
				<p class="lean-seo-desc">
					<?php esc_html_e( 'Erfasst aufgerufene 404-Fehlerseiten ohne IP-Speicherung und ohne Referrer-Query-Strings zur direkten 1-Klick-Weiterleitung. Begrenzt auf 50 Einträge, automatische Löschung nach 30 Tagen.', 'lean-seo' ); ?>
					<span class="lean-badge-count"><?php echo esc_html( (string) count( $not_found_logs ) ); ?></span>
				</p>
			</div>
			<?php if ( ! empty( $not_found_logs ) ) : ?>
				<form method="post" action="" style="display: inline;">
					<input type="hidden" name="lean_seo_action" value="lean_seo_clear_404" />
					<?php wp_nonce_field( 'lean_seo_clear_404', 'lean_seo_nonce' ); ?>
					<button type="submit" class="button button-secondary" onclick="return confirm('<?php echo esc_attr( esc_js( __( 'Alle 404-Einträge wirklich leeren?', 'lean-seo' ) ) ); ?>');">
						<?php esc_html_e( 'Log leeren', 'lean-seo' ); ?>
					</button>
				</form>
			<?php endif; ?>
		</div>

		<div class="lean-seo-row" style="flex-direction: column; align-items: stretch; border-top: none; padding-top: 0;">
			<?php if ( empty( $not_found_logs ) ) : ?>
				<p style="margin: 12px 0 4px 0; display: flex; align-items: center; gap: 6px;">
					<span class="lean-status-icon check">✓</span>
					<span class="lean-seo-desc"><?php esc_html_e( 'Keine 404-Fehler verzeichnet.', 'lean-seo' ); ?></span>
				</p>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped lean-redirect-table">
					<thead>
						<tr>
							<th width="40%"><?php esc_html_e( 'Fehlerhafte URL (404 Pfad)', 'lean-seo' ); ?></th>
							<th width="25%"><?php esc_html_e( 'Referrer (Herkunft)', 'lean-seo' ); ?></th>
							<th width="8%" style="text-align: center;"><?php esc_html_e( 'Aufrufe', 'lean-seo' ); ?></th>
							<th width="12%"><?php esc_html_e( 'Letzter Aufruf', 'lean-seo' ); ?></th>
							<th width="15%" style="text-align: right;"><?php esc_html_e( 'Aktionen', 'lean-seo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $not_found_logs as $log ) : ?>
							<?php
							$prefill_url = add_query_arg(
								array(
									'page'           => 'lean-seo',
									'tab'            => 'redirects',
									'prefill_source' => rawurlencode( (string) ( $log['uri'] ?? '' ) ),
								),
								admin_url( 'admin.php' )
							);
							?>
							<tr>
								<td><code><?php echo esc_html( (string) $log['uri'] ); ?></code></td>
								<td>
									<?php if ( ! empty( $log['referer'] ) ) : ?>
										<a href="<?php echo esc_url( (string) $log['referer'] ); ?>" target="_blank" rel="noopener noreferrer">
											<small><?php echo esc_html( (string) $log['referer'] ); ?></small>
										</a>
									<?php else : ?>
										<small style="color: var(--ink-soft);"><?php esc_html_e( 'Direkt / Unbekannt', 'lean-seo' ); ?></small>
									<?php endif; ?>
								</td>
								<td style="text-align: center;">
									<span class="lean-status-icon cross" style="margin-right: 4px;">✕</span>
									<strong><?php echo esc_html( (string) ( $log['hits'] ?? 1 ) ); ?></strong>
								</td>
								<td>
									<small style="color: var(--ink-soft);"><?php echo esc_html( substr( (string) ( $log['last_accessed'] ?? '' ), 0, 16 ) ); ?></small>
								</td>
								<td style="text-align: right;">
									<a href="<?php echo esc_url( $prefill_url ); ?>" class="button button-small button-primary" style="margin-right: 4px;">
										<?php esc_html_e( 'Weiterleiten', 'lean-seo' ); ?>
									</a>
									<form method="post" action="" style="display: inline;">
										<input type="hidden" name="lean_seo_action" value="lean_seo_delete_404" />
										<input type="hidden" name="log_id" value="<?php echo esc_attr( (string) ( $log['id'] ?? '' ) ); ?>" />
										<?php wp_nonce_field( 'lean_seo_delete_404_' . ( $log['id'] ?? '' ), 'lean_seo_nonce' ); ?>
										<button type="submit" class="button button-small" onclick="return confirm('<?php echo esc_attr( esc_js( __( 'Diesen Eintrag löschen?', 'lean-seo' ) ) ); ?>');">
											<?php esc_html_e( 'Löschen', 'lean-seo' ); ?>
										</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	</div>
</div>
