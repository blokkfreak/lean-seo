<?php
/**
 * Selbstgehosteter Plugin-Updater über eine statische update.json.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Prüft auf Updates via GitHub Releases (ohne API-Aufruf und ohne Dritt-Bibliotheken).
 */
final class Updater {

	/**
	 * Relativer Pfad zur Plugin-Hauptdatei.
	 *
	 * @var string
	 */
	private string $plugin_basename;

	/**
	 * Plugin-Slug.
	 *
	 * @var string
	 */
	private string $slug;

	/**
	 * Aktuell installierte Version.
	 *
	 * @var string
	 */
	private string $version;

	/**
	 * HTTPS-URL zur statischen update.json.
	 *
	 * @var string
	 */
	private string $update_url;

	/**
	 * Transient-Schlüssel für den Update-Cache.
	 *
	 * @var string
	 */
	private string $transient_key;

	/**
	 * Registriert Update- und Details-Hooks.
	 *
	 * @param string $plugin_file Absoluter Pfad zur Plugin-Hauptdatei.
	 * @param string $slug        Plugin-Slug.
	 * @param string $version     Aktuelle Plugin-Version.
	 * @param string $update_url  HTTPS-URL zur update.json.
	 */
	public function __construct( string $plugin_file, string $slug, string $version, string $update_url ) {
		$this->plugin_basename = plugin_basename( $plugin_file );
		$this->slug            = $slug;
		$this->version         = $version;
		$this->update_url      = $update_url;
		$this->transient_key   = str_replace( '-', '_', $slug ) . '_update_info';

		// Der Hostname im Hook entspricht dem Hostnamen im Plugin-Header „Update URI“.
		add_filter( 'update_plugins_github.com', array( $this, 'check_update' ), 10, 3 );
		add_filter( 'plugins_api', array( $this, 'plugin_info' ), 10, 3 );
		add_action( 'upgrader_process_complete', array( $this, 'purge_cache' ), 10, 2 );
	}

	/**
	 * Liefert Update-Informationen an WordPress, sofern eine neuere Version vorliegt.
	 *
	 * @param array|false $update      Bisheriges Update-Ergebnis.
	 * @param array       $plugin_data Ausgelesene Plugin-Header.
	 * @param string      $plugin_file Relativer Pfad zur Plugin-Hauptdatei.
	 * @return array|false
	 */
	public function check_update( $update, array $plugin_data, string $plugin_file ) {
		if ( $plugin_file !== $this->plugin_basename ) {
			return $update;
		}

		$remote = $this->fetch_remote_info();
		if ( null === $remote || ! version_compare( $this->version, $remote['version'], '<' ) ) {
			return $update;
		}

		return array(
			'slug'         => $this->slug,
			'version'      => $remote['version'],
			'url'          => $remote['homepage'],
			'package'      => $remote['download_url'],
			'tested'       => $remote['tested'],
			'requires'     => $remote['requires'],
			'requires_php' => $remote['requires_php'],
		);
	}

	/**
	 * Befüllt das Modal „Details anzeigen“ im WordPress-Backend.
	 *
	 * @param false|object|array $result Bisherige Antwort.
	 * @param string             $action Angeforderte Aktion.
	 * @param object|array       $args   Abfrageparameter.
	 * @return false|object|array
	 */
	public function plugin_info( $result, string $action, $args ) {
		if ( 'plugin_information' !== $action || ! is_object( $args ) || ( $args->slug ?? '' ) !== $this->slug ) {
			return $result;
		}

		$remote = $this->fetch_remote_info();
		if ( null === $remote ) {
			return $result;
		}

		return (object) array(
			'name'           => $remote['name'],
			'slug'           => $this->slug,
			'version'        => $remote['version'],
			'author'         => 'CaroMate.',
			'author_profile' => 'https://caromate.de/',
			'homepage'       => $remote['homepage'],
			'requires'       => $remote['requires'],
			'tested'         => $remote['tested'],
			'requires_php'   => $remote['requires_php'],
			'last_updated'   => $remote['last_updated'],
			'download_link'  => $remote['download_url'],
			'sections'       => $remote['sections'],
		);
	}

	/**
	 * Löscht den Update-Cache nach einem erfolgreichen Update dieses Plugins.
	 *
	 * @param mixed $upgrader Upgrader-Instanz.
	 * @param array $options  Update-Optionen.
	 */
	public function purge_cache( $upgrader, array $options ): void {
		if ( 'update' !== ( $options['action'] ?? '' ) || 'plugin' !== ( $options['type'] ?? '' ) ) {
			return;
		}

		if ( ! empty( $options['plugins'] ) && in_array( $this->plugin_basename, (array) $options['plugins'], true ) ) {
			delete_transient( $this->transient_key );
		}
	}

	/**
	 * Lädt und validiert die entfernte update.json mit Transient-Caching.
	 *
	 * @return array<string, mixed>|null
	 */
	private function fetch_remote_info(): ?array {
		$force = is_admin() && ! empty( $_GET['force-check'] ) && current_user_can( 'update_plugins' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WordPress Core update-core.php Parameter.
		if ( ! $force ) {
			$cached = get_transient( $this->transient_key );
			if ( is_array( $cached ) ) {
				return empty( $cached ) ? null : $cached;
			}
		}

		if ( ! str_starts_with( $this->update_url, 'https://' ) || ! wp_http_validate_url( $this->update_url ) ) {
			return null;
		}

		$response = wp_remote_get(
			$this->update_url,
			array(
				'timeout'     => 5,
				'redirection' => 5,
				'sslverify'   => true,
				'headers'     => array( 'Accept' => 'application/json' ),
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			set_transient( $this->transient_key, array(), HOUR_IN_SECONDS );
			return null;
		}

		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$info = is_array( $data ) ? $this->validate_payload( $data ) : null;

		set_transient( $this->transient_key, $info ?? array(), null === $info ? HOUR_IN_SECONDS : 12 * HOUR_IN_SECONDS );
		return $info;
	}

	/**
	 * Prüft Pflichtfelder, Download-Host und bereinigt optionale Metadaten aus der update.json.
	 *
	 * @param array<string, mixed> $data Dekodierte JSON-Daten.
	 * @return array<string, mixed>|null
	 */
	private function validate_payload( array $data ): ?array {
		$version      = is_string( $data['version'] ?? null ) ? trim( $data['version'] ) : '';
		$download_url = is_string( $data['download_url'] ?? null ) ? trim( $data['download_url'] ) : '';
		$requires     = is_string( $data['requires'] ?? null ) ? trim( $data['requires'] ) : '';
		$tested       = is_string( $data['tested'] ?? null ) ? trim( $data['tested'] ) : '';
		$requires_php = is_string( $data['requires_php'] ?? null ) ? trim( $data['requires_php'] ) : '';

		if (
			! preg_match( '/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/', $version ) ||
			! str_starts_with( $download_url, 'https://' ) ||
			! wp_http_validate_url( $download_url ) ||
			! preg_match( '/^\d+\.\d+(?:\.\d+)?$/', $requires ) ||
			! preg_match( '/^\d+\.\d+(?:\.\d+)?$/', $tested ) ||
			! preg_match( '/^\d+\.\d+(?:\.\d+)?$/', $requires_php )
		) {
			return null;
		}

		$homepage      = is_string( $data['homepage'] ?? null ) ? trim( $data['homepage'] ) : '';
		$raw_sections  = is_array( $data['sections'] ?? null ) ? $data['sections'] : array();
		$allowed_hosts = $this->get_allowed_download_hosts();
		$download_host = strtolower( (string) wp_parse_url( $download_url, PHP_URL_HOST ) );

		if ( '' === $download_host || ! in_array( $download_host, $allowed_hosts, true ) ) {
			return null;
		}

		return array(
			'name'         => sanitize_text_field( (string) ( $data['name'] ?? $this->slug ) ),
			'version'      => $version,
			'download_url' => esc_url_raw( $download_url ),
			'homepage'     => ( str_starts_with( $homepage, 'https://' ) && wp_http_validate_url( $homepage ) ) ? esc_url_raw( $homepage ) : '',
			'requires'     => $requires,
			'tested'       => $tested,
			'requires_php' => $requires_php,
			'last_updated' => sanitize_text_field( (string) ( $data['last_updated'] ?? '' ) ),
			'sections'     => array(
				'description' => wp_kses_post( (string) ( $raw_sections['description'] ?? '' ) ),
				'changelog'   => wp_kses_post( (string) ( $raw_sections['changelog'] ?? '' ) ),
			),
		);
	}

	/**
	 * Erlaubte Download-Hosts abgeleitet von der konfigurierten Update-URL.
	 *
	 * @return string[]
	 */
	private function get_allowed_download_hosts(): array {
		$update_host = strtolower( (string) wp_parse_url( $this->update_url, PHP_URL_HOST ) );
		if ( 'github.com' === $update_host ) {
			return array( 'github.com', 'objects.githubusercontent.com' );
		}
		return '' !== $update_host ? array( $update_host ) : array();
	}
}
