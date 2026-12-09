<?php
declare(strict_types=1);

namespace LeanSEO\Redirects;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;

/**
 * Protokolliert 404-Fehler mit Aufrufzahl, Referer und Zeitstempel (ohne IP-Speicherung).
 * Auf 50 Einträge begrenzt, um die Datenbank schlank zu halten.
 */
class NotFoundMonitor {

	use HookerTrait;

	public const OPTION_NAME      = 'lean_seo_404_logs';
	public const COOLDOWN_KEY     = 'lean_seo_404_cooldown';
	public const MAX_ENTRIES      = 50;
	public const MAX_STRING_LEN   = 500;
	public const PATH_COOLDOWN_S  = 10;
	public const NEW_COOLDOWN_S   = 2;
	public const RETENTION_DAYS   = 30;

	public function __construct() {
		$options = get_option( 'lean_seo_settings', [] );
		$enabled = ! is_array( $options ) || ! isset( $options['enable_404_monitor'] ) || ! empty( $options['enable_404_monitor'] );

		if ( $enabled ) {
			$this->action( 'template_redirect', 'track_404', 99 );
		}

		if ( is_admin() ) {
			$this->action( 'admin_init', 'handle_admin_actions' );
		}
	}

	/**
	 * Entfernt Steuerzeichen und Zeilenumbrüche aus Server-Werten.
	 */
	public static function sanitize_server_value( string $value ): string {
		return trim( str_replace( [ "\r", "\n", "\t", "\0", "\v" ], '', $value ) );
	}

	/**
	 * Kürzt eine Referrer-URL datenschutzkonform auf scheme://host/path (ohne Query-String/Fragment).
	 */
	public static function sanitize_referer( string $referer ): string {
		$clean = esc_url_raw( self::sanitize_server_value( $referer ), [ 'http', 'https' ] );
		if ( empty( $clean ) ) {
			return '';
		}

		$parts = wp_parse_url( $clean );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}

		$reduced = $parts['scheme'] . '://' . $parts['host'];
		if ( ! empty( $parts['port'] ) ) {
			$reduced .= ':' . (int) $parts['port'];
		}
		if ( ! empty( $parts['path'] ) ) {
			$reduced .= (string) $parts['path'];
		}

		return substr( esc_url_raw( $reduced, [ 'http', 'https' ] ), 0, self::MAX_STRING_LEN );
	}

	/**
	 * Erfasst 404-Aufrufe gedrosselt und datenschutzfreundlich (ohne IP-Verarbeitung und ohne Referrer-Query-Strings).
	 */
	public function track_404(): void {
		if ( ! is_404() || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}

		$raw_uri     = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) );
		$request_uri = self::sanitize_server_value( $raw_uri );
		if ( empty( $request_uri ) ) {
			return;
		}

		$path = (string) wp_parse_url( $request_uri, PHP_URL_PATH );
		$path = substr( sanitize_text_field( $path ), 0, self::MAX_STRING_LEN );
		if ( empty( $path ) ) {
			return;
		}

		// Statische Dateiendungen ignorieren
		if ( preg_match( '/\.(jpg|jpeg|png|gif|webp|svg|ico|css|js|map|woff|woff2|ttf|eot)$/i', $path ) ) {
			return;
		}

		// Anfragen ohne User-Agent ignorieren
		$user_agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) );
		if ( empty( $user_agent ) ) {
			return;
		}

		$logs    = self::get_logs();
		$referer = wp_get_referer();
		$referer = $referer ? self::sanitize_referer( (string) $referer ) : '';
		$now_ts  = time();
		$now_sql = gmdate( 'Y-m-d H:i:s', $now_ts );
		$found   = false;

		foreach ( $logs as $index => $log ) {
			if ( ( $log['uri'] ?? '' ) === $path ) {
				// Pro Pfad maximal ein DB-Write alle 10 Sekunden
				$last_ts = ! empty( $log['last_accessed'] ) ? (int) strtotime( (string) $log['last_accessed'] . ' UTC' ) : 0;
				if ( $last_ts && ( $now_ts - $last_ts ) < self::PATH_COOLDOWN_S ) {
					return;
				}

				$logs[ $index ]['hits']          = (int) ( $log['hits'] ?? 0 ) + 1;
				$logs[ $index ]['last_accessed'] = $now_sql;
				if ( ! empty( $referer ) ) {
					$logs[ $index ]['referer'] = $referer;
				}
				$found = true;
				break;
			}
		}

		if ( ! $found ) {
			// Fester globaler Cooldown gegen Bot-Flooding (ein einzelner Transient-Key)
			if ( false !== get_transient( self::COOLDOWN_KEY ) ) {
				return;
			}
			set_transient( self::COOLDOWN_KEY, 1, self::NEW_COOLDOWN_S );

			array_unshift( $logs, [
				'id'            => wp_generate_uuid4(),
				'uri'           => $path,
				'referer'       => $referer,
				'hits'          => 1,
				'last_accessed' => $now_sql,
			] );

			if ( count( $logs ) > self::MAX_ENTRIES ) {
				$logs = array_slice( $logs, 0, self::MAX_ENTRIES );
			}
		}

		update_option( self::OPTION_NAME, $logs, false );
	}

	/**
	 * Liefert alle gespeicherten 404-Einträge und bereinigt Einträge älter als RETENTION_DAYS (30 Tage).
	 */
	public static function get_logs(): array {
		$logs = get_option( self::OPTION_NAME, [] );
		if ( ! is_array( $logs ) ) {
			return [];
		}

		$cutoff   = time() - ( self::RETENTION_DAYS * DAY_IN_SECONDS );
		$filtered = array_values(
			array_filter(
				$logs,
				static function ( $log ) use ( $cutoff ): bool {
					if ( ! is_array( $log ) || empty( $log['last_accessed'] ) ) {
						return false;
					}
					$ts = strtotime( (string) $log['last_accessed'] . ' UTC' );
					return false !== $ts && $ts >= $cutoff;
				}
			)
		);

		if ( count( $filtered ) > self::MAX_ENTRIES ) {
			$filtered = array_slice( $filtered, 0, self::MAX_ENTRIES );
		}

		if ( count( $filtered ) !== count( $logs ) ) {
			update_option( self::OPTION_NAME, $filtered, false );
		}

		return $filtered;
	}

	/**
	 * Löscht einen einzelnen 404-Eintrag anhand der UUID.
	 */
	public static function delete_entry( string $id ): bool {
		$logs          = self::get_logs();
		$initial_count = count( $logs );

		$logs = array_filter( $logs, static function ( $log ) use ( $id ): bool {
			return ( $log['id'] ?? '' ) !== $id;
		} );

		if ( count( $logs ) !== $initial_count ) {
			return update_option( self::OPTION_NAME, array_values( $logs ), false );
		}

		return false;
	}

	/**
	 * Entfernt einen 404-Eintrag anhand des Pfads (z. B. nach Anlage einer Weiterleitung).
	 */
	public static function remove_by_uri( string $uri ): bool {
		$logs          = self::get_logs();
		$initial_count = count( $logs );

		$logs = array_filter( $logs, static function ( $log ) use ( $uri ): bool {
			$log_uri = (string) ( $log['uri'] ?? '' );
			return $log_uri !== $uri && rtrim( $log_uri, '/' ) !== rtrim( $uri, '/' );
		} );

		if ( count( $logs ) !== $initial_count ) {
			return update_option( self::OPTION_NAME, array_values( $logs ), false );
		}

		return false;
	}

	/**
	 * Leert das gesamte 404-Protokoll.
	 */
	public static function clear_all(): bool {
		return update_option( self::OPTION_NAME, [], false );
	}

	/**
	 * Verarbeitet Admin-Aktionen (Protokoll leeren, einzelnen Eintrag löschen).
	 */
	public function handle_admin_actions(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';

		if ( 'lean_seo_clear_404' === $action && isset( $_GET['_wpnonce'] ) ) {
			if ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'lean_seo_clear_404' ) ) {
				self::clear_all();
				wp_safe_redirect( add_query_arg( [ 'page' => 'lean-seo', 'tab' => 'redirects', 'cleared_404' => '1' ], admin_url( 'admin.php' ) ) );
				exit;
			}
		}

		if ( 'lean_seo_delete_404' === $action && isset( $_GET['log_id'], $_GET['_wpnonce'] ) ) {
			$log_id = sanitize_text_field( wp_unslash( $_GET['log_id'] ) );
			if ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'lean_seo_delete_404_' . $log_id ) ) {
				self::delete_entry( $log_id );
				wp_safe_redirect( add_query_arg( [ 'page' => 'lean-seo', 'tab' => 'redirects', 'deleted_404' => '1' ], admin_url( 'admin.php' ) ) );
				exit;
			}
		}
	}
}
