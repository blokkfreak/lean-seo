<?php
/**
 * Deinstallationsroutine für Lean SEO.
 * Entfernt Optionen, Transients, Rewrite-Regeln und optional alle Post-Meta-Daten.
 *
 * @package LeanSEO
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Bereinigt alle Lean-SEO-Daten für die aktuelle Website.
 */
$lean_seo_cleanup_site = static function (): void {
	$settings          = get_option( 'lean_seo_settings', [] );
	$delete_post_meta  = is_array( $settings ) && ! empty( $settings['delete_data_on_uninstall'] );

	// 1. Plugin-Optionen löschen
	$options_to_delete = [
		'lean_seo_version',
		'lean_seo_settings',
		'lean_seo_redirects',
		'lean_seo_404_logs',
		'lean_seo_indexnow_key',
		'lean_seo_indexnow_last_ping',
	];

	foreach ( $options_to_delete as $option_name ) {
		delete_option( $option_name );
	}

	// 2. Sitemap- und 404-Transients löschen
	delete_transient( 'lean_seo_sitemap_index' );
	delete_transient( 'lean_seo_404_cooldown' );

	$post_types = get_post_types( [ 'public' => true ], 'names' );
	foreach ( $post_types as $pt ) {
		delete_transient( 'lean_seo_sitemap_' . $pt );
	}

	// Eventuelle Alt-Transients (vor v1.5.2) sauber entfernen
	global $wpdb;
	if ( isset( $wpdb ) && $wpdb instanceof \wpdb ) {
		$like_transient = $wpdb->esc_like( '_transient_lean_seo_404_th_' ) . '%';
		$like_timeout   = $wpdb->esc_like( '_transient_timeout_lean_seo_404_th_' ) . '%';
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bereinigung dynamischer Alt-Transients bei Deinstallation.
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$like_transient,
				$like_timeout
			)
		);
	}

	// 3. Post-Meta nur löschen, wenn explizit in den Einstellungen aktiviert
	if ( $delete_post_meta ) {
		$meta_keys = [
			'_lean_seo_focus_keyword',
			'_lean_seo_title',
			'_lean_seo_description',
			'_lean_seo_noindex',
			'_lean_seo_nofollow',
			'_lean_seo_noimageindex',
			'_lean_seo_canonical',
			'_lean_seo_og_title',
			'_lean_seo_og_description',
			'_lean_seo_og_image',
			'_lean_seo_og_image_id',
			'_lean_seo_primary_category',
		];

		foreach ( $meta_keys as $meta_key ) {
			delete_post_meta_by_key( $meta_key );
		}
	}

	// 4. Rewrite-Regeln zurücksetzen
	flush_rewrite_rules();
};

if ( is_multisite() ) {
	$site_ids = get_sites( [ 'fields' => 'ids', 'number' => 0 ] );
	foreach ( $site_ids as $site_id ) {
		switch_to_blog( (int) $site_id );
		$lean_seo_cleanup_site();
		restore_current_blog();
	}
} else {
	$lean_seo_cleanup_site();
}
