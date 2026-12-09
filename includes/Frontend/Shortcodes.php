<?php
declare(strict_types=1);

namespace LeanSEO\Frontend;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;

/**
 * Local-SEO-Shortcodes:
 * - [lean_seo_nap]: einheitliche NAP-Ausgabe (Name, Adresse, Telefon)
 * - [lean_seo_review_button]: Google-Bewertungs-Button
 */
class Shortcodes {

	use HookerTrait;

	private static bool $styles_printed = false;

	public function __construct() {
		add_shortcode( 'lean_seo_nap', [ $this, 'render_nap_shortcode' ] );
		add_shortcode( 'lean_seo_review_button', [ $this, 'render_review_button_shortcode' ] );
	}

	/**
	 * Lädt minimales Shortcode-CSS einmalig über die WordPress-Enqueue-API.
	 */
	private static function enqueue_styles(): void {
		if ( self::$styles_printed ) {
			return;
		}
		self::$styles_printed = true;

		wp_register_style( 'lean-seo-shortcodes', false, [], LEAN_SEO_VERSION );
		wp_enqueue_style( 'lean-seo-shortcodes' );
		wp_add_inline_style(
			'lean-seo-shortcodes',
			'.lean-seo-nap { font-style: normal; line-height: 1.6; }'
			. '.lean-seo-nap.lean-nap-inline span:not(:last-child)::after { content: ", "; }'
			. '.lean-seo-nap.lean-nap-inline .lean-nap-phone::before { content: " | "; }'
			. '.lean-seo-nap a { color: inherit; text-decoration: underline; text-decoration-thickness: 1px; }'
			. '.lean-seo-review-btn { display: inline-flex; align-items: center; gap: 8px; background-color: #0B5A34; color: #ffffff !important; padding: 10px 20px; border-radius: 3px; font-size: 14px; font-weight: 600; text-decoration: none !important; transition: opacity 0.15s ease; }'
			. '.lean-seo-review-btn:hover { opacity: 0.9; color: #ffffff !important; }'
			. '.lean-seo-review-btn .lean-review-stars { color: #fbbc04; font-size: 15px; letter-spacing: 1px; }'
		);
	}

	/**
	 * Rendert den Shortcode [lean_seo_nap].
	 */
	public function render_nap_shortcode( $atts ): string {
		$options = get_option( 'lean_seo_settings', [] );

		$args = shortcode_atts( [
			'format'     => 'block', // 'block' oder 'inline'
			'show_name'  => '1',
			'show_phone' => '1',
			'class'      => '',
		], (array) $atts, 'lean_seo_nap' );

		$name   = ! empty( $options['business_name'] ) ? $options['business_name'] : get_bloginfo( 'name' );
		$street = $options['street'] ?? '';
		$zip    = $options['zip'] ?? '';
		$city   = $options['city'] ?? '';
		$phone  = $options['telephone'] ?? '';

		if ( empty( $street ) && empty( $city ) && empty( $phone ) ) {
			return '';
		}

		$is_inline = 'inline' === $args['format'];
		$tag       = $is_inline ? 'span' : 'address';
		$css_class = 'lean-seo-nap ' . ( $is_inline ? 'lean-nap-inline' : 'lean-nap-block' );
		if ( ! empty( $args['class'] ) ) {
			$css_class .= ' ' . sanitize_html_class( $args['class'] );
		}

		self::enqueue_styles();
		ob_start();
		echo '<' . esc_attr( $tag ) . ' class="' . esc_attr( $css_class ) . '">';

		if ( ! empty( $args['show_name'] ) && ! empty( $name ) ) {
			echo '<span class="lean-nap-name"><strong>' . esc_html( $name ) . '</strong></span>';
			if ( ! $is_inline ) {
				echo '<br>';
			}
		}

		if ( ! empty( $street ) ) {
			echo '<span class="lean-nap-street">' . esc_html( $street ) . '</span>';
			if ( ! $is_inline ) {
				echo '<br>';
			}
		}

		if ( ! empty( $zip ) || ! empty( $city ) ) {
			echo '<span class="lean-nap-locality">';
			if ( ! empty( $zip ) ) {
				echo '<span class="lean-nap-zip">' . esc_html( $zip ) . '</span> ';
			}
			if ( ! empty( $city ) ) {
				echo '<span class="lean-nap-city">' . esc_html( $city ) . '</span>';
			}
			echo '</span>';
			if ( ! $is_inline && ! empty( $phone ) && ! empty( $args['show_phone'] ) ) {
				echo '<br>';
			}
		}

		if ( ! empty( $args['show_phone'] ) && ! empty( $phone ) ) {
			$phone_clean = preg_replace( '/[^0-9\+]/', '', $phone );
			echo '<span class="lean-nap-phone">';
			echo '<a href="tel:' . esc_attr( $phone_clean ) . '">' . esc_html( $phone ) . '</a>';
			echo '</span>';
		}

		echo '</' . esc_attr( $tag ) . '>';

		return (string) ob_get_clean();
	}

	/**
	 * Rendert den Shortcode [lean_seo_review_button].
	 */
	public function render_review_button_shortcode( $atts ): string {
		$options = get_option( 'lean_seo_settings', [] );

		$args = shortcode_atts( [
			'url'        => $options['google_review_url'] ?? '',
			'text'       => __( 'Jetzt auf Google bewerten', 'lean-seo' ),
			'new_tab'    => '1',
			'show_stars' => '1',
			'class'      => '',
		], (array) $atts, 'lean_seo_review_button' );

		if ( empty( $args['url'] ) ) {
			return '';
		}

		$css_class = 'lean-seo-review-btn';
		if ( ! empty( $args['class'] ) ) {
			$css_class .= ' ' . sanitize_html_class( $args['class'] );
		}

		self::enqueue_styles();
		ob_start();
		?>
		<a href="<?php echo esc_url( $args['url'] ); ?>" class="<?php echo esc_attr( $css_class ); ?>"<?php if ( ! empty( $args['new_tab'] ) ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>>
			<?php if ( ! empty( $args['show_stars'] ) ) : ?>
				<span class="lean-review-stars" aria-hidden="true">★★★★★</span>
			<?php endif; ?>
			<span class="lean-review-text"><?php echo esc_html( $args['text'] ); ?></span>
		</a>
		<?php
		return (string) ob_get_clean();
	}
}

/**
 * Template-Helfer für die NAP-Ausgabe.
 */
function lean_seo_nap( array $args = [] ): void {
	$shortcodes = new Shortcodes();
	echo $shortcodes->render_nap_shortcode( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Template-Helfer für den Google-Bewertungs-Button.
 */
function lean_seo_review_button( array $args = [] ): void {
	$shortcodes = new Shortcodes();
	echo $shortcodes->render_review_button_shortcode( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
