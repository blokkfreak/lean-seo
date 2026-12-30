<?php
/**
 * Öffentliche Template-Helfer für NAP-Block und Google-Bewertungs-Button.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Gibt den NAP-Block (Name, Adresse, Telefon) direkt aus.
 *
 * @param array<string, mixed> $args Optionale Parameter.
 */
function lean_seo_nap( array $args = array() ): void {
	$shortcodes = new Shortcodes();
	echo $shortcodes->render_nap_shortcode( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intern vollständig escaped.
}

/**
 * Gibt den Google-Bewertungs-Button direkt aus.
 *
 * @param array<string, mixed> $args Optionale Parameter.
 */
function lean_seo_review_button( array $args = array() ): void {
	$shortcodes = new Shortcodes();
	echo $shortcodes->render_review_button_shortcode( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intern vollständig escaped.
}
