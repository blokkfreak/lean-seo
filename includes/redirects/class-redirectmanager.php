<?php
/**
 * Lean SEO Modul: Redirectmanager.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Redirects;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;
use WP_Post;

/**
 * Erkennt Slug-Änderungen automatisch (301-Weiterleitung) und führt Weiterleitungen
 * mit Schleifen-Schutz und Ketten-Glättung aus.
 */
class RedirectManager {

	use HookerTrait;

	public const OPTION_NAME    = 'lean_seo_redirects';
	public const ALLOWED_CODES  = array( 301, 302, 307, 308 );
	public const HIT_COOLDOWN_S = 60;

	/**
	 * Registriert Hooks und initialisiert das Modul.
	 */
	public function __construct() {
		$this->action( 'post_updated', 'watch_slug_changes', 10, 3 );
		$this->action( 'template_redirect', 'execute_redirect', 1 );

		if ( is_admin() ) {
			$this->action( 'admin_init', 'handle_admin_actions' );
		}
	}

	/**
	 * Erstellt bei Slug-Änderungen veröffentlichter Beiträge automatisch eine 301-Weiterleitung.
	 *
	 * @param int     $post_id     Post id.
	 * @param WP_Post $post_after  Post after.
	 * @param WP_Post $post_before Post before.
	 */
	public function watch_slug_changes( int $post_id, WP_Post $post_after, WP_Post $post_before ): void {
		if ( 'publish' !== $post_after->post_status || 'publish' !== $post_before->post_status ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( empty( $post_before->post_name ) || $post_before->post_name === $post_after->post_name ) {
			return;
		}

		$old_url = get_permalink( $post_before );
		$new_url = get_permalink( $post_after );

		if ( ! $old_url || ! $new_url || $old_url === $new_url ) {
			return;
		}

		$old_path = self::normalize_path( (string) wp_parse_url( $old_url, PHP_URL_PATH ) );
		$new_path = self::normalize_path( (string) wp_parse_url( $new_url, PHP_URL_PATH ) );

		if ( empty( $old_path ) || empty( $new_path ) || $old_path === $new_path ) {
			return;
		}

		$this->add_redirect( $old_path, $new_path, 301, true );
	}

	/**
	 * Entfernt Steuerzeichen und Zeilenumbrüche aus Server-Werten.
	 *
	 * @param string $value Value.
	 */
	public static function sanitize_server_value( string $value ): string {
		return trim( str_replace( array( "\r", "\n", "\t", "\0", "\v" ), '', $value ) );
	}

	/**
	 * Bereinigt einen URL-Pfad oder eine URL, ohne gültige %XX-Kodierungen zu entfernen.
	 *
	 * @param string $value Roher URL- oder Pfadwert.
	 * @return string
	 */
	public static function sanitize_uri_value( string $value ): string {
		$clean = self::sanitize_server_value( $value );
		$clean = wp_check_invalid_utf8( $clean, true );
		$clean = wp_strip_all_tags( $clean );
		$clean = preg_replace( '/%(?![0-9A-Fa-f]{2})/', '', $clean );

		return is_string( $clean ) ? trim( $clean ) : '';
	}

	/**
	 * Prüft eingehende Frontend-Anfragen und führt passende Weiterleitungen aus.
	 */
	public function execute_redirect(): void {
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}

		$raw_uri     = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Direkt darunter über sanitize_uri_value() bereinigt.
		$request_uri = self::sanitize_uri_value( $raw_uri );
		if ( empty( $request_uri ) ) {
			return;
		}

		$request_path    = (string) wp_parse_url( $request_uri, PHP_URL_PATH );
		$normalized_path = self::normalize_path( $request_path );

		$redirects = self::get_redirects();
		if ( empty( $redirects ) ) {
			return;
		}

		$options    = get_option( 'lean_seo_settings', array() );
		$track_hits = ! is_array( $options ) || ! isset( $options['enable_redirect_hits'] ) || ! empty( $options['enable_redirect_hits'] );

		foreach ( $redirects as $index => $redirect ) {
			$source_normalized = self::normalize_path( (string) ( $redirect['source'] ?? '' ) );

			if ( $normalized_path === $source_normalized || rtrim( $normalized_path, '/' ) === rtrim( $source_normalized, '/' ) ) {
				$target = (string) ( $redirect['target'] ?? '' );
				if ( empty( $target ) ) {
					continue;
				}

				// Endlosschleife verhindern.
				$is_external = 0 === strpos( $target, 'http://' ) || 0 === strpos( $target, 'https://' );
				if ( ! $is_external ) {
					$target_path = self::normalize_path( (string) wp_parse_url( $target, PHP_URL_PATH ) );
					if ( $normalized_path === $target_path || rtrim( $normalized_path, '/' ) === rtrim( $target_path, '/' ) ) {
						continue;
					}
				}

				$code = (int) ( $redirect['code'] ?? 301 );
				if ( ! in_array( $code, self::ALLOWED_CODES, true ) ) {
					$code = 301;
				}

				// Trefferzähler gedrosselt aktualisieren (max. 1 Write pro Minute und Regel).
				if ( $track_hits ) {
					$now_ts  = time();
					$last_ts = ! empty( $redirect['last_accessed'] ) ? (int) strtotime( (string) $redirect['last_accessed'] . ' UTC' ) : 0;
					if ( ! $last_ts || ( $now_ts - $last_ts ) >= self::HIT_COOLDOWN_S ) {
						$redirects[ $index ]['hits']          = (int) ( $redirects[ $index ]['hits'] ?? 0 ) + 1;
						$redirects[ $index ]['last_accessed'] = gmdate( 'Y-m-d H:i:s', $now_ts );
						update_option( self::OPTION_NAME, $redirects, false );
					}
				}

				// Query-String erhalten.
				$query = (string) wp_parse_url( $request_uri, PHP_URL_QUERY );
				if ( ! empty( $query ) ) {
					$target .= ( false !== strpos( $target, '?' ) ? '&' : '?' ) . $query;
				}

				if ( $is_external ) {
					wp_redirect( esc_url_raw( $target, array( 'http', 'https' ) ), $code ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Intentionally redirects to admin-configured external URL.
				} else {
					wp_safe_redirect( home_url( $target ), $code );
				}
				exit;
			}
		}
	}

	/**
	 * Fügt eine Weiterleitung hinzu oder aktualisiert sie (inkl. Schleifen- und Kettenschutz).
	 *
	 * @param string $source Quellpfad.
	 * @param string $target Zielpfad oder absolute HTTP(S)-URL.
	 * @param int    $code   HTTP-Statuscode (301, 302, 307, 308).
	 * @param bool   $auto   True bei automatischer Anlage durch Slug-Watcher.
	 * @return bool
	 */
	public function add_redirect( string $source, string $target, int $code = 301, bool $auto = false ): bool {
		if ( ! in_array( $code, self::ALLOWED_CODES, true ) ) {
			$code = 301;
		}

		$source = self::normalize_path( self::sanitize_server_value( $source ) );
		$target = self::sanitize_server_value( $target );

		$is_external = 0 === strpos( $target, 'http://' ) || 0 === strpos( $target, 'https://' );
		if ( $is_external ) {
			$target = esc_url_raw( $target, array( 'http', 'https' ) );
		} else {
			$target = self::normalize_path( $target );
		}

		if ( empty( $source ) || empty( $target ) || $source === $target || rtrim( $source, '/' ) === rtrim( $target, '/' ) ) {
			return false;
		}

		$redirects = self::get_redirects();

		// 1. Ausgehende Ketten auflösen (falls target bereits weiterleitet -> Endziel übernehmen)
		if ( ! $is_external ) {
			foreach ( $redirects as $r ) {
				if ( self::normalize_path( (string) ( $r['source'] ?? '' ) ) === $target ) {
					$next_target = (string) ( $r['target'] ?? '' );
					if ( ! empty( $next_target ) ) {
						$target      = $next_target;
						$is_external = 0 === strpos( $target, 'http://' ) || 0 === strpos( $target, 'https://' );
					}
					break;
				}
			}

			// Falls Kettenauflösung zu einem Selbst-Loop führt, abbrechen.
			if ( ! $is_external && ( $source === $target || rtrim( $source, '/' ) === rtrim( $target, '/' ) ) ) {
				return false;
			}
		}

		// 2. Direkte Gegen-Weiterleitung entfernen (Loop-Schutz)
		foreach ( $redirects as $key => $r ) {
			$r_source = self::normalize_path( (string) ( $r['source'] ?? '' ) );
			$r_target = (string) ( $r['target'] ?? '' );
			if ( ! $is_external && $r_source === $target && self::normalize_path( $r_target ) === $source ) {
				unset( $redirects[ $key ] );
			}
		}

		// 3. Eingehende Ketten glätten (Regeln, die auf source zeigten, zeigen direkt auf target)
		foreach ( $redirects as $key => $r ) {
			$r_source = self::normalize_path( (string) ( $r['source'] ?? '' ) );
			$r_target = (string) ( $r['target'] ?? '' );
			if ( 0 !== strpos( $r_target, 'http://' ) && 0 !== strpos( $r_target, 'https://' ) && self::normalize_path( $r_target ) === $source ) {
				if ( ! $is_external && ( $r_source === $target || rtrim( $r_source, '/' ) === rtrim( $target, '/' ) ) ) {
					unset( $redirects[ $key ] );
				} else {
					$redirects[ $key ]['target'] = $target;
				}
			}
		}

		// 4. Bestehenden Eintrag aktualisieren oder neuen voranstellen
		$found = false;
		foreach ( $redirects as $key => $r ) {
			if ( self::normalize_path( (string) ( $r['source'] ?? '' ) ) === $source ) {
				$redirects[ $key ]['target'] = $target;
				$redirects[ $key ]['code']   = $code;
				$redirects[ $key ]['auto']   = $auto;
				$found                       = true;
				break;
			}
		}

		if ( ! $found ) {
			array_unshift(
				$redirects,
				array(
					'id'         => wp_generate_uuid4(),
					'source'     => $source,
					'target'     => $target,
					'code'       => $code,
					'hits'       => 0,
					'auto'       => $auto,
					'created_at' => current_time( 'mysql' ),
				)
			);
		}

		// 5. Passenden 404-Eintrag entfernen
		NotFoundMonitor::remove_by_uri( $source );

		return update_option( self::OPTION_NAME, array_values( $redirects ), false );
	}

	/**
	 * Löscht eine Weiterleitung anhand der UUID.
	 *
	 * @param string $id Id.
	 */
	public function delete_redirect( string $id ): bool {
		$redirects     = self::get_redirects();
		$initial_count = count( $redirects );

		$redirects = array_filter(
			$redirects,
			static function ( $r ) use ( $id ): bool {
				return ( $r['id'] ?? '' ) !== $id;
			}
		);

		if ( count( $redirects ) !== $initial_count ) {
			return update_option( self::OPTION_NAME, array_values( $redirects ), false );
		}

		return false;
	}

	/**
	 * Liefert alle gespeicherten Weiterleitungen.
	 */
	public static function get_redirects(): array {
		$redirects = get_option( self::OPTION_NAME, array() );
		return is_array( $redirects ) ? $redirects : array();
	}

	/**
	 * Normalisiert einen URL-Pfad (führender Slash, keine doppelten Slashes).
	 *
	 * @param string $path Path.
	 */
	public static function normalize_path( string $path ): string {
		$path = trim( $path );
		if ( empty( $path ) ) {
			return '';
		}

		if ( 0 === strpos( $path, 'http://' ) || 0 === strpos( $path, 'https://' ) ) {
			$parsed = wp_parse_url( $path, PHP_URL_PATH );
			$path   = is_string( $parsed ) && '' !== $parsed ? $parsed : '/';
		}

		$path = '/' . ltrim( $path, '/' );
		$path = (string) preg_replace( '#/+#', '/', $path );
		// Hex-Ziffern gültiger %XX-Sequenzen vereinheitlichen (z. B. %C3%BC und %c3%bc).
		$normalized = preg_replace_callback(
			'/%[0-9A-Fa-f]{2}/',
			static function ( array $matches ): string {
				return strtolower( $matches[0] );
			},
			$path
		);

		return is_string( $normalized ) ? $normalized : $path;
	}

	/**
	 * Verarbeitet Admin-Aktionen (Weiterleitung anlegen und löschen, ausschließlich per POST).
	 */
	public function handle_admin_actions(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$action = isset( $_POST['lean_seo_action'] ) && is_string( $_POST['lean_seo_action'] ) ? sanitize_key( wp_unslash( $_POST['lean_seo_action'] ) ) : '';

		if ( 'lean_seo_delete_redirect' === $action && isset( $_POST['redirect_id'], $_POST['lean_seo_nonce'] ) ) {
			$redirect_id = sanitize_text_field( wp_unslash( (string) $_POST['redirect_id'] ) );
			$nonce       = sanitize_text_field( wp_unslash( (string) $_POST['lean_seo_nonce'] ) );
			if ( '' !== $redirect_id && wp_verify_nonce( $nonce, 'lean_seo_delete_redirect_' . $redirect_id ) ) {
				$this->delete_redirect( $redirect_id );
				wp_safe_redirect(
					add_query_arg(
						array(
							'page'    => 'lean-seo',
							'tab'     => 'redirects',
							'deleted' => '1',
						),
						admin_url( 'admin.php' )
					)
				);
				exit;
			}
		}

		if ( isset( $_POST['lean_seo_add_redirect_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['lean_seo_add_redirect_nonce'] ) ), 'lean_seo_add_redirect' ) ) {
			$raw_source = isset( $_POST['redirect_source'] ) && is_string( $_POST['redirect_source'] ) ? wp_unslash( $_POST['redirect_source'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Direkt darunter über sanitize_uri_value() bereinigt.
			$raw_target = isset( $_POST['redirect_target'] ) && is_string( $_POST['redirect_target'] ) ? wp_unslash( $_POST['redirect_target'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Direkt darunter über sanitize_uri_value() bereinigt.
			$source     = self::sanitize_uri_value( $raw_source );
			$target     = self::sanitize_uri_value( $raw_target );
			$code       = isset( $_POST['redirect_code'] ) ? (int) $_POST['redirect_code'] : 301;

			if ( ! empty( $source ) && ! empty( $target ) ) {
				$this->add_redirect( $source, $target, $code, false );
				wp_safe_redirect(
					add_query_arg(
						array(
							'page'  => 'lean-seo',
							'tab'   => 'redirects',
							'added' => '1',
						),
						admin_url( 'admin.php' )
					)
				);
				exit;
			}
		}
	}
}
