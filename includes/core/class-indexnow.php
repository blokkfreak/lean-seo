<?php
/**
 * Lean SEO Modul: Indexnow.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Core;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;
use WP_Post;

/**
 * IndexNow-Integration (Bing, Yandex, Seznam, Naver).
 * Nur aktiv, wenn explizit per Opt-in in den Einstellungen aktiviert.
 */
class IndexNow {

	use HookerTrait;

	public const KEY_OPTION   = 'lean_seo_indexnow_key';
	public const LOG_OPTION   = 'lean_seo_indexnow_last_ping';
	public const API_ENDPOINT = 'https://api.indexnow.org/indexnow';

	/**
	 * Registriert Hooks und initialisiert das Modul.
	 */
	public function __construct() {
		$this->action( 'init', 'add_rewrite_rules' );
		$this->filter( 'query_vars', 'register_query_vars' );
		$this->action( 'template_redirect', 'render_key_file', 0 );
		$this->action( 'transition_post_status', 'watch_post_status', 10, 3 );

		if ( is_admin() ) {
			$this->action( 'admin_init', 'handle_admin_actions' );
		}
	}

	/**
	 * Prüft, ob IndexNow per Opt-in aktiviert ist (Standard: deaktiviert).
	 */
	public static function is_enabled(): bool {
		$options = get_option( 'lean_seo_settings', array() );
		return is_array( $options ) && ! empty( $options['enable_indexnow'] );
	}

	/**
	 * Rewrite-Regel für die Verifizierungsdatei /{key}.txt.
	 */
	public function add_rewrite_rules(): void {
		add_rewrite_rule( '^([a-f0-9]{32})\.txt$', 'index.php?lean_seo_indexnow_key=$matches[1]', 'top' );
	}

	/**
	 * Query-Variable für den IndexNow-Endpunkt registrieren.
	 *
	 * @param array $vars Öffentliche Query-Variablen.
	 * @return array
	 */
	public function register_query_vars( array $vars ): array {
		$vars[] = 'lean_seo_indexnow_key';
		return $vars;
	}

	/**
	 * Gibt die Verifizierungsdatei /{key}.txt aus, sofern IndexNow aktiv ist.
	 */
	public function render_key_file(): void {
		$requested_key = get_query_var( 'lean_seo_indexnow_key' );
		if ( empty( $requested_key ) || ! self::is_enabled() ) {
			return;
		}

		$current_key = self::get_api_key();

		if ( hash_equals( $current_key, (string) $requested_key ) ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard-Konstante für WordPress-Caching-Plugins.
			}
			status_header( 200 );
			header( 'Content-Type: text/plain; charset=UTF-8' );
			header( 'X-Content-Type-Options: nosniff' );
			header( 'X-Robots-Tag: noindex' );
			echo esc_html( $current_key );
			exit;
		}
	}

	/**
	 * Liefert den 32-stelligen Hex-Schlüssel oder erzeugt bei Bedarf einen neuen.
	 */
	public static function get_api_key(): string {
		$key = get_option( self::KEY_OPTION );
		if ( empty( $key ) || ! is_string( $key ) || 32 !== strlen( $key ) ) {
			$key = self::generate_new_key();
		}
		return $key;
	}

	/**
	 * Erzeugt und speichert einen neuen 32-stelligen Hex-Schlüssel.
	 */
	public static function generate_new_key(): string {
		try {
			$key = bin2hex( random_bytes( 16 ) );
		} catch ( \Exception $e ) {
			$key = wp_generate_password( 32, false, false );
		}

		$key = strtolower( substr( $key, 0, 32 ) );
		update_option( self::KEY_OPTION, $key, false );
		return $key;
	}

	/**
	 * Sendet bei Veröffentlichung oder Aktualisierung automatisch einen Ping (nur bei Opt-in).
	 *
	 * @param string  $new_status Neuer Status.
	 * @param string  $old_status Alter Status.
	 * @param WP_Post $post       Beitragsobjekt.
	 */
	public function watch_post_status( string $new_status, string $old_status, WP_Post $post ): void {
		if ( ! self::is_enabled() ) {
			return;
		}

		if ( 'publish' !== $new_status ) {
			return;
		}

		// Nicht pingen, wenn Suchmaschinen ausgeschlossen sind.
		if ( '0' === (string) get_option( 'blog_public' ) ) {
			return;
		}

		// Lokale Entwicklungs- und Testumgebungen überspringen.
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		if ( empty( $host ) || preg_match( '/\.(local|test|invalid|example|localhost)$/i', $host ) || filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return;
		}

		$public_types = get_post_types( array( 'public' => true ) );
		if ( ! in_array( $post->post_type, $public_types, true ) ) {
			return;
		}

		if ( ! empty( $post->post_password ) ) {
			return;
		}

		if ( wp_is_post_autosave( $post->ID ) || wp_is_post_revision( $post->ID ) ) {
			return;
		}

		if ( (bool) get_post_meta( $post->ID, '_lean_seo_noindex', true ) ) {
			return;
		}

		$permalink = get_permalink( $post->ID );
		if ( ! empty( $permalink ) ) {
			$this->submit_urls( array( $permalink ), false );
		}
	}

	/**
	 * Übermittelt eine oder mehrere URLs an die IndexNow-API.
	 *
	 * @param array $urls     Absolute URLs.
	 * @param bool  $blocking Auf HTTP-Antwort warten.
	 * @return array Ergebnisdaten.
	 */
	public function submit_urls( array $urls, bool $blocking = true ): array {
		$clean_urls = array();
		foreach ( $urls as $url ) {
			$valid_url = esc_url_raw( trim( (string) $url ), array( 'http', 'https' ) );
			if ( ! empty( $valid_url ) ) {
				$clean_urls[] = $valid_url;
			}
		}

		$clean_urls = array_values( array_unique( $clean_urls ) );
		if ( empty( $clean_urls ) ) {
			return array(
				'success' => false,
				'message' => __( 'Keine gültigen URLs übergeben.', 'lean-seo' ),
			);
		}

		$key     = self::get_api_key();
		$host    = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$key_loc = home_url( '/' . $key . '.txt' );

		$payload = array(
			'host'        => $host,
			'key'         => $key,
			'keyLocation' => $key_loc,
			'urlList'     => $clean_urls,
		);

		$response = wp_remote_post(
			self::API_ENDPOINT,
			array(
				'headers'  => array(
					'Content-Type' => 'application/json; charset=utf-8',
				),
				'body'     => (string) wp_json_encode( $payload ),
				'timeout'  => $blocking ? 10 : 5,
				'blocking' => $blocking,
			)
		);

		if ( ! $blocking ) {
			$code    = 202;
			$success = true;
			$msg     = __( 'Im Hintergrund übermittelt.', 'lean-seo' );
		} else {
			$code    = is_wp_error( $response ) ? 0 : wp_remote_retrieve_response_code( $response );
			$success = ( $code >= 200 && $code < 300 );
			$msg     = is_wp_error( $response ) ? $response->get_error_message() : ( $success ? __( 'Erfolgreich eingereicht.', 'lean-seo' ) : __( 'Fehler bei der Übertragung.', 'lean-seo' ) );
		}

		$log = array(
			'time'    => current_time( 'mysql' ),
			'code'    => $code,
			'urls'    => $clean_urls,
			'success' => $success,
			'message' => $msg,
		);

		update_option( self::LOG_OPTION, $log, false );

		return array(
			'success' => $success,
			'code'    => $code,
			'message' => $msg,
			'log'     => $log,
		);
	}

	/**
	 * Liefert das Protokoll des letzten Pings.
	 */
	public static function get_last_ping(): array {
		$log = get_option( self::LOG_OPTION, array() );
		return is_array( $log ) ? $log : array();
	}

	/**
	 * Verarbeitet Admin-Aktionen (manueller Ping, Schlüssel neu erzeugen).
	 */
	public function handle_admin_actions(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Manuelle URL-Einreichung (nur bei aktiviertem IndexNow).
		if ( isset( $_POST['lean_seo_indexnow_submit_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lean_seo_indexnow_submit_nonce'] ) ), 'lean_seo_indexnow_submit' ) ) {
			if ( ! self::is_enabled() ) {
				wp_safe_redirect(
					add_query_arg(
						array(
							'page'              => 'lean-seo',
							'tab'               => 'robots',
							'indexnow_disabled' => '1',
						),
						admin_url( 'admin.php' )
					)
				);
				exit;
			}

			$url       = esc_url_raw( wp_unslash( $_POST['indexnow_manual_url'] ?? '' ), array( 'http', 'https' ) );
			$site_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
			$url_host  = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
			if ( ! empty( $url ) && '' !== $site_host && $url_host === $site_host ) {
				$this->submit_urls( array( $url ) );
				wp_safe_redirect(
					add_query_arg(
						array(
							'page'          => 'lean-seo',
							'tab'           => 'robots',
							'indexnow_sent' => '1',
						),
						admin_url( 'admin.php' )
					)
				);
				exit;
			}
		}

		// Schlüssel neu erzeugen (ausschließlich per POST).
		$action = isset( $_POST['lean_seo_action'] ) && is_string( $_POST['lean_seo_action'] ) ? sanitize_key( wp_unslash( $_POST['lean_seo_action'] ) ) : '';
		if ( 'lean_seo_regenerate_indexnow' === $action && isset( $_POST['lean_seo_nonce'] ) ) {
			$nonce = sanitize_text_field( wp_unslash( (string) $_POST['lean_seo_nonce'] ) );
			if ( wp_verify_nonce( $nonce, 'lean_seo_regenerate_indexnow' ) ) {
				self::generate_new_key();
				flush_rewrite_rules();
				wp_safe_redirect(
					add_query_arg(
						array(
							'page'            => 'lean-seo',
							'tab'             => 'robots',
							'key_regenerated' => '1',
						),
						admin_url( 'admin.php' )
					)
				);
				exit;
			}
		}
	}
}
