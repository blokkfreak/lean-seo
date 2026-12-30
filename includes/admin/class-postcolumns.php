<?php
/**
 * Lean SEO Modul: Postcolumns.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Admin;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;

/**
 * Ergänzt die Beitrags- und Seitenlisten um eine SEO-Status-Spalte sowie Quick-Edit-Felder.
 */
class PostColumns {

	use HookerTrait;

	/**
	 * Registriert Hooks und initialisiert das Modul.
	 */
	public function __construct() {
		$this->action( 'admin_init', 'register_column_hooks' );
		$this->action( 'quick_edit_custom_box', 'render_quick_edit_fields', 10, 1 );
		$this->action( 'save_post', 'save_quick_edit_data' );
		$this->action( 'admin_enqueue_scripts', 'enqueue_list_assets' );
	}

	/**
	 * Lädt CSS und JS für Beitragslisten (edit.php).
	 *
	 * @param string $hook_suffix Hook suffix.
	 */
	public function enqueue_list_assets( string $hook_suffix ): void {
		if ( 'edit.php' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'lean-seo-admin', LEAN_SEO_URL . 'assets/css/admin.css', array(), LEAN_SEO_VERSION );
		wp_enqueue_script( 'lean-seo-admin', LEAN_SEO_URL . 'assets/js/admin.js', array( 'jquery', 'inline-edit-post' ), LEAN_SEO_VERSION, true );
	}

	/**
	 * Registriert Spalten-Hooks für alle öffentlichen Beitragstypen.
	 */
	public function register_column_hooks(): void {
		$post_types = get_post_types( array( 'public' => true ) );

		foreach ( $post_types as $post_type ) {
			$this->filter( "manage_{$post_type}_posts_columns", 'add_columns' );
			$this->action( "manage_{$post_type}_posts_custom_column", 'render_column_content', 10, 2 );
		}
	}

	/**
	 * Fügt die SEO-Status-Spalte hinter dem Titel ein.
	 *
	 * @param array $columns Columns.
	 */
	public function add_columns( array $columns ): array {
		$new_columns = array();

		foreach ( $columns as $key => $title ) {
			$new_columns[ $key ] = $title;
			if ( 'title' === $key ) {
				$new_columns['lean_seo_details'] = __( 'SEO Status', 'lean-seo' );
			}
		}

		return $new_columns;
	}

	/**
	 * Gibt den Inhalt der SEO-Status-Spalte inkl. Quick-Edit-Daten aus.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post id.
	 */
	public function render_column_content( string $column, int $post_id ): void {
		if ( 'lean_seo_details' !== $column ) {
			return;
		}

		$title    = (string) get_post_meta( $post_id, '_lean_seo_title', true );
		$desc     = (string) get_post_meta( $post_id, '_lean_seo_description', true );
		$focus_kw = (string) get_post_meta( $post_id, '_lean_seo_focus_keyword', true );
		$noindex  = (bool) get_post_meta( $post_id, '_lean_seo_noindex', true );

		// Versteckter Datencontainer für Quick-Edit.
		echo '<div class="lean-seo-quick-data" style="display:none;" ';
		echo 'data-title="' . esc_attr( $title ) . '" ';
		echo 'data-desc="' . esc_attr( $desc ) . '" ';
		echo 'data-focus-kw="' . esc_attr( $focus_kw ) . '" ';
		echo 'data-noindex="' . ( $noindex ? '1' : '0' ) . '" ';
		echo '></div>';

		echo '<div class="lean-seo-status-cell">';

		if ( $noindex ) {
			echo '<span class="lean-badge lean-badge-noindex">noindex</span> ';
		} else {
			echo '<span class="lean-badge lean-badge-index">index</span> ';
		}

		if ( ! empty( $focus_kw ) ) {
			echo '<div class="lean-status-kw"><span class="lean-kw-label">KW:</span> ' . esc_html( $focus_kw ) . '</div>';
		}

		if ( ! empty( $title ) ) {
			echo '<div class="lean-status-ok"><span class="lean-status-icon check">✓</span> ' . esc_html__( 'Titel angepasst', 'lean-seo' ) . '</div>';
		} else {
			echo '<div class="lean-status-warn"><span class="lean-status-icon cross">✕</span> ' . esc_html__( 'Standard-Titel (Fallback)', 'lean-seo' ) . '</div>';
		}

		if ( ! empty( $desc ) ) {
			echo '<div class="lean-status-ok"><span class="lean-status-icon check">✓</span> ' . esc_html__( 'Description vorhanden', 'lean-seo' ) . '</div>';
		} else {
			echo '<div class="lean-status-warn"><span class="lean-status-icon cross">✕</span> ' . esc_html__( 'Description fehlt (Fallback)', 'lean-seo' ) . '</div>';
		}

		echo '</div>';
	}

	/**
	 * Rendert die Quick-Edit-Felder in den Beitragslisten.
	 *
	 * @param string $column_name Column name.
	 */
	public function render_quick_edit_fields( string $column_name ): void {
		if ( 'lean_seo_details' !== $column_name ) {
			return;
		}

		wp_nonce_field( 'lean_seo_quick_edit_action', 'lean_seo_quick_edit_nonce' );
		?>
		<fieldset class="inline-edit-col-right lean-seo-quick-edit-group">
			<div class="inline-edit-col">
				<div class="lean-quick-edit-box">
					<h4 class="lean-quick-edit-title">
						<?php esc_html_e( 'Lean SEO Einstellungen', 'lean-seo' ); ?><span class="dot"></span>
					</h4>
					<div class="lean-quick-fields">
						<label class="lean-quick-row">
							<span class="title"><?php esc_html_e( 'Fokus-KW', 'lean-seo' ); ?></span>
							<span class="input-text-wrap">
								<input type="text" name="_lean_seo_focus_keyword" class="lean_quick_focus_kw" value="" placeholder="<?php esc_attr_e( 'z. B. Ferienwohnung Musterstadt', 'lean-seo' ); ?>" />
							</span>
						</label>

						<label class="lean-quick-row">
							<span class="title"><?php esc_html_e( 'SEO-Titel', 'lean-seo' ); ?></span>
							<span class="input-text-wrap">
								<input type="text" name="_lean_seo_title" class="lean_quick_title" value="" placeholder="<?php esc_attr_e( 'Leer lassen für Standard-Titel', 'lean-seo' ); ?>" />
							</span>
						</label>

						<label class="lean-quick-row">
							<span class="title"><?php esc_html_e( 'Meta-Desc', 'lean-seo' ); ?></span>
							<span class="input-text-wrap">
								<textarea name="_lean_seo_description" class="lean_quick_desc" rows="2" placeholder="<?php esc_attr_e( 'Meta-Beschreibung für Google eintragen...', 'lean-seo' ); ?>"></textarea>
							</span>
						</label>

						<div class="lean-quick-checkboxes">
							<label class="alignleft">
								<input type="checkbox" name="_lean_seo_noindex" value="1" class="lean_quick_noindex" />
								<span class="checkbox-title"><strong>noindex</strong> (<?php esc_html_e( 'Nicht in Google Suchergebnissen listen', 'lean-seo' ); ?>)</span>
							</label>
						</div>
					</div>
				</div>
			</div>
		</fieldset>
		<?php
	}

	/**
	 * Speichert die Quick-Edit-Felder beim Aktualisieren eines Beitrags.
	 *
	 * @param int $post_id Post id.
	 */
	public function save_quick_edit_data( int $post_id ): void {
		if ( ! isset( $_POST['lean_seo_quick_edit_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lean_seo_quick_edit_nonce'] ) ), 'lean_seo_quick_edit_action' ) ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['_lean_seo_focus_keyword'] ) ) {
			$val = sanitize_text_field( wp_unslash( $_POST['_lean_seo_focus_keyword'] ) );
			update_post_meta( $post_id, '_lean_seo_focus_keyword', $val );
		}

		if ( isset( $_POST['_lean_seo_title'] ) ) {
			$val = sanitize_text_field( wp_unslash( $_POST['_lean_seo_title'] ) );
			update_post_meta( $post_id, '_lean_seo_title', $val );
		}

		if ( isset( $_POST['_lean_seo_description'] ) ) {
			$val = sanitize_textarea_field( wp_unslash( $_POST['_lean_seo_description'] ) );
			update_post_meta( $post_id, '_lean_seo_description', $val );
		}

		if ( isset( $_POST['_lean_seo_noindex'] ) ) {
			update_post_meta( $post_id, '_lean_seo_noindex', 1 );
		} else {
			delete_post_meta( $post_id, '_lean_seo_noindex' );
		}
	}
}
