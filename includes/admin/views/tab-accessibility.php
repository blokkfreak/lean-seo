<?php
/**
 * Tab-View: Barrierefreiheit (WCAG / BFSG).
 *
 * @var array $options Aktuelle Plugin-Einstellungen.
 *
 * @package CaroMate\LeanSEO
 */

defined( 'ABSPATH' ) || exit;

$html_lang = get_bloginfo( 'language' );

// Prüft aktive Theme-style.css über WP_Filesystem auf outline: none ohne :focus-visible.
$theme         = wp_get_theme();
$stylesheet    = $theme->get_stylesheet_directory() . '/style.css';
$outline_issue = false;
if ( file_exists( $stylesheet ) ) {
	if ( ! function_exists( 'WP_Filesystem' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	$css = '';
	if ( WP_Filesystem() ) {
		global $wp_filesystem;
		if ( $wp_filesystem && $wp_filesystem->exists( $stylesheet ) ) {
			$css = (string) $wp_filesystem->get_contents( $stylesheet );
		}
	}
	if ( '' !== $css && preg_match( '/(?:outline|outline-style)\s*:\s*(?:none|0)/i', $css ) && ! preg_match( '/:focus-visible/i', $css ) ) {
		$outline_issue = true;
	}
}

// Bilder ohne Alt-Text abfragen (max. 25 pro Ansicht).
$missing_alt_query = new \WP_Query(
	array(
		'post_type'      => 'attachment',
		'post_mime_type' => 'image',
		'post_status'    => 'inherit',
		'posts_per_page' => 25,
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin-Ansicht, auf 25 Einträge begrenzt.
		'relation' => 'OR',
		array(
			'key'     => '_wp_attachment_image_alt',
			'compare' => 'NOT EXISTS',
		),
		array(
			'key'     => '_wp_attachment_image_alt',
			'value'   => '',
			'compare' => '=',
		),
		),
	)
);

$total_images_query = new \WP_Query(
	array(
		'post_type'      => 'attachment',
		'post_mime_type' => 'image',
		'post_status'    => 'inherit',
		'posts_per_page' => 1,
		'fields'         => 'ids',
	)
);

$total_images  = (int) $total_images_query->found_posts;
$missing_count = (int) $missing_alt_query->found_posts;
?>
<form method="post" action="options.php">
	<?php settings_fields( 'lean_seo_settings_group' ); ?>
	<input type="hidden" name="lean_seo_settings[a11y_settings_submitted]" value="1" />

	<!-- HTML-Sprachauszeichnung -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'HTML-Sprachauszeichnung', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<span class="lean-seo-label"><?php esc_html_e( 'Sprachattribut (WCAG 3.1.1)', 'lean-seo' ); ?></span>
					<p class="lean-seo-desc"><?php esc_html_e( 'Wird von Screenreadern für die korrekte Sprachausgabe genutzt.', 'lean-seo' ); ?></p>
				</div>
				<div class="lean-seo-control" style="display: flex; align-items: center; gap: 6px;">
					<span class="lean-status-icon check">✓</span>
					<code>&lt;html lang="<?php echo esc_attr( $html_lang ); ?>"&gt;</code>
				</div>
			</div>
		</div>
	</div>

	<!-- Tastaturbedienung -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'Tastaturbedienung', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<span class="lean-seo-label"><?php esc_html_e( 'Theme-Check auf Fokus-Unterdrückung', 'lean-seo' ); ?></span>
					<?php if ( $outline_issue ) : ?>
						<p class="lean-seo-desc" style="color: var(--accent-light-bg); font-weight: 500;">
							<span class="lean-status-icon cross">✕</span>
							<?php esc_html_e( 'outline: none im Theme gefunden. Der Fallback-Fokusring sollte aktiviert werden.', 'lean-seo' ); ?>
						</p>
					<?php else : ?>
						<p class="lean-seo-desc">
							<span class="lean-status-icon check">✓</span>
							<?php esc_html_e( 'Keine störenden outline: none-Regeln im aktiven Theme gefunden.', 'lean-seo' ); ?>
						</p>
					<?php endif; ?>
				</div>
			</div>

			<div class="lean-seo-row">
				<div class="lean-seo-info">
					<label class="lean-seo-label" for="lean_seo_a11y_force_focus"><?php esc_html_e( 'Sichtbaren Tastatur-Fokus (:focus-visible) im Frontend erzwingen', 'lean-seo' ); ?></label>
					<p class="lean-seo-desc">
						<?php esc_html_e( 'Hebt fokussierte Elemente mit einem 2px-Rahmen hervor (WCAG 2.4.7).', 'lean-seo' ); ?>
					</p>
				</div>
				<label class="lean-seo-switch">
					<input name="lean_seo_settings[a11y_force_focus]" type="checkbox" id="lean_seo_a11y_force_focus" value="1" <?php checked( ! empty( $options['a11y_force_focus'] ) ); ?> />
					<span class="lean-seo-slider"></span>
				</label>
			</div>
		</div>
	</div>

	<!-- Mediathek Alt-Texte -->
	<div class="lean-seo-card">
		<div class="lean-seo-card-header">
			<h2><?php esc_html_e( 'Mediathek Alt-Texte', 'lean-seo' ); ?><span class="dot"></span></h2>
		</div>
		<div class="lean-seo-card-body">
			<div class="lean-seo-row" style="flex-direction: column; align-items: stretch;">
				<?php if ( empty( $missing_alt_query->posts ) ) : ?>
					<p class="lean-seo-desc" style="display: flex; align-items: center; gap: 6px;">
						<span class="lean-status-icon check">✓</span>
						<?php
						/* translators: %d: Gesamtanzahl der Bilder in der Mediathek */
						echo esc_html( sprintf( __( 'Alle %d Bilder in der Mediathek besitzen ein Alt-Attribut.', 'lean-seo' ), $total_images ) );
						?>
					</p>
				<?php else : ?>
					<p class="lean-seo-desc">
						<?php
						/* translators: 1: Anzahl Bilder ohne Alt-Text, 2: Gesamtanzahl Bilder */
						echo esc_html( sprintf( __( '%1$d von %2$d Bildern fehlt ein Alt-Attribut.', 'lean-seo' ), $missing_count, $total_images ) );
						?>
						<?php if ( $missing_count > 0 ) : ?>
							<span class="lean-badge-count">
								<?php
								/* translators: %d: Anzahl Bilder ohne Alt-Text */
								echo esc_html( sprintf( __( '%d ohne Alt-Text', 'lean-seo' ), $missing_count ) );
								?>
							</span>
						<?php endif; ?>
					</p>
					<table class="wp-list-table widefat fixed striped lean-redirect-table" style="margin-top: 15px;">
						<thead>
							<tr>
								<th style="width: 60px;"><?php esc_html_e( 'Vorschau', 'lean-seo' ); ?></th>
								<th style="width: 220px;"><?php esc_html_e( 'Dateiname', 'lean-seo' ); ?></th>
								<th><?php esc_html_e( 'Alt-Text', 'lean-seo' ); ?></th>
								<th style="width: 110px; text-align: right;"><?php esc_html_e( 'Aktion', 'lean-seo' ); ?></th>
							</tr>
						</thead>
						<tbody id="lean-a11y-images-tbody">
							<?php
							foreach ( $missing_alt_query->posts as $post_obj ) :
								$img_id = $post_obj->ID;
								$thumb  = wp_get_attachment_image_src( $img_id, 'thumbnail' );
								$src    = $thumb ? $thumb[0] : '';
								$fn     = basename( (string) get_attached_file( $img_id ) );
								?>
								<tr id="lean-a11y-img-row-<?php echo esc_attr( (string) $img_id ); ?>">
									<td>
										<?php if ( $src ) : ?>
											<img src="<?php echo esc_url( $src ); ?>" style="width: 44px; height: 44px; object-fit: cover; border-radius: 4px; display: block;" alt="" />
										<?php endif; ?>
									</td>
									<td>
										<strong><?php echo esc_html( $fn ); ?></strong>
										<br><small style="color: var(--ink-soft);"><?php echo esc_html( get_the_date( 'd.m.Y', $img_id ) ); ?></small>
									</td>
									<td>
										<input type="text" class="lean-seo-input regular-text lean-a11y-alt-input" data-id="<?php echo esc_attr( (string) $img_id ); ?>" placeholder="<?php esc_attr_e( 'Bildinhalt beschreiben...', 'lean-seo' ); ?>" style="width: 100%; max-width: 450px;" />
									</td>
									<td style="text-align: right;">
										<button type="button" class="button button-small lean-save-alt-btn" data-id="<?php echo esc_attr( (string) $img_id ); ?>">
											<?php esc_html_e( 'Speichern', 'lean-seo' ); ?>
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div class="lean-seo-footer-actions">
		<button type="submit" class="button button-primary lean-seo-save-btn">
			<?php esc_html_e( 'Änderungen speichern', 'lean-seo' ); ?>
		</button>
	</div>
</form>
