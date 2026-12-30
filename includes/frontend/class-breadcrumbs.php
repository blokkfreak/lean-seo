<?php
/**
 * Lean SEO Modul: Breadcrumbs.
 *
 * @package CaroMate\LeanSEO
 */

declare(strict_types=1);

namespace LeanSEO\Frontend;

defined( 'ABSPATH' ) || exit;

use LeanSEO\Utils\HookerTrait;

/**
 * Breadcrumb-Navigation per Shortcode [lean_seo_breadcrumbs] oder Template-Tag,
 * synchronisiert mit dem BreadcrumbList-Schema in JsonLdGraph.
 */
class Breadcrumbs {

	use HookerTrait;

	/**
	 * Options.
	 *
	 * @var array
	 */
	private array $options;
	/**
	 * Styles printed.
	 *
	 * @var bool
	 */
	private static bool $styles_printed = false;

	/**
	 * Registriert Hooks und initialisiert das Modul.
	 */
	public function __construct() {
		$options       = get_option( 'lean_seo_settings', array() );
		$this->options = is_array( $options ) ? $options : array();

		add_shortcode( 'lean_seo_breadcrumbs', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Lädt minimales Breadcrumb-CSS einmalig über die WordPress-Enqueue-API.
	 */
	private static function enqueue_styles(): void {
		if ( self::$styles_printed ) {
			return;
		}
		self::$styles_printed = true;

		wp_register_style( 'lean-seo-breadcrumbs', false, array(), LEAN_SEO_VERSION );
		wp_enqueue_style( 'lean-seo-breadcrumbs' );
		wp_add_inline_style(
			'lean-seo-breadcrumbs',
			'.lean-breadcrumbs { font-size: 13px; margin: 12px 0; color: inherit; opacity: 0.85; line-height: 1.4; }'
			. '.lean-breadcrumbs ol { list-style: none; margin: 0; padding: 0; display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }'
			. '.lean-breadcrumbs li { display: inline-flex; align-items: center; margin: 0; padding: 0; }'
			. '.lean-breadcrumbs a { color: inherit; text-decoration: none; transition: opacity 0.15s; }'
			. '.lean-breadcrumbs a:hover { text-decoration: underline; }'
			. '.lean-breadcrumbs .lean-breadcrumb-separator { opacity: 0.6; user-select: none; font-size: 11px; }'
			. '.lean-breadcrumbs .lean-breadcrumb-current { font-weight: 500; }'
		);
	}

	/**
	 * Rendert den Shortcode [lean_seo_breadcrumbs].
	 *
	 * @param array|string $atts Shortcode-Attribute.
	 */
	public function render_shortcode( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'separator'    => $this->options['breadcrumb_sep'] ?? '»',
				'home_text'    => $this->options['breadcrumb_home'] ?? __( 'Startseite', 'lean-seo' ),
				'show_home'    => ! isset( $this->options['breadcrumb_show_home'] ) || ! empty( $this->options['breadcrumb_show_home'] ),
				'show_current' => ! isset( $this->options['breadcrumb_show_current'] ) || ! empty( $this->options['breadcrumb_show_current'] ),
			),
			(array) $atts,
			'lean_seo_breadcrumbs'
		);

		return self::render( $atts );
	}

	/**
	 * Ermittelt die Breadcrumb-Einträge als Array aus ['name' => string, 'url' => string].
	 *
	 * @param string $home_text Home text.
	 */
	public static function get_items( string $home_text = '' ): array {
		if ( empty( $home_text ) ) {
			$options   = get_option( 'lean_seo_settings', array() );
			$home_text = ( is_array( $options ) && ! empty( $options['breadcrumb_home'] ) ) ? (string) $options['breadcrumb_home'] : __( 'Startseite', 'lean-seo' );
		}

		$items   = array();
		$items[] = array(
			'name' => $home_text,
			'url'  => home_url( '/' ),
		);

		if ( is_front_page() ) {
			return $items;
		}

		if ( is_home() ) {
			$page_for_posts = (int) get_option( 'page_for_posts' );
			if ( $page_for_posts > 0 ) {
				$items[] = array(
					'name' => get_the_title( $page_for_posts ),
					'url'  => (string) get_permalink( $page_for_posts ),
				);
			}
			return $items;
		}

		if ( is_singular( 'post' ) ) {
			$post_id    = (int) get_the_ID();
			$primary_id = (int) get_post_meta( $post_id, '_lean_seo_primary_category', true );

			$cat = null;
			if ( $primary_id > 0 ) {
				$cat = get_term( $primary_id, 'category' );
			}
			if ( ! $cat || is_wp_error( $cat ) ) {
				$cats = get_the_category( $post_id );
				$cat  = ! empty( $cats ) ? $cats[0] : null;
			}

			if ( $cat && ! is_wp_error( $cat ) ) {
				$ancestors = get_ancestors( $cat->term_id, 'category' );
				if ( ! empty( $ancestors ) ) {
					$ancestors = array_reverse( $ancestors );
					foreach ( $ancestors as $ancestor_id ) {
						$ancestor_term = get_term( $ancestor_id, 'category' );
						if ( $ancestor_term && ! is_wp_error( $ancestor_term ) ) {
							$link = get_term_link( $ancestor_term );
							if ( ! is_wp_error( $link ) ) {
								$items[] = array(
									'name' => $ancestor_term->name,
									'url'  => $link,
								);
							}
						}
					}
				}

				$cat_link = get_term_link( $cat );
				if ( ! is_wp_error( $cat_link ) ) {
					$items[] = array(
						'name' => $cat->name,
						'url'  => $cat_link,
					);
				}
			}

			$items[] = array(
				'name' => get_the_title( $post_id ),
				'url'  => (string) get_permalink( $post_id ),
			);
		} elseif ( is_page() ) {
			$post = get_post();
			if ( $post && $post->post_parent ) {
				$ancestors = array_reverse( get_post_ancestors( $post->ID ) );
				foreach ( $ancestors as $ancestor_id ) {
					$items[] = array(
						'name' => get_the_title( $ancestor_id ),
						'url'  => (string) get_permalink( $ancestor_id ),
					);
				}
			}
			$items[] = array(
				'name' => get_the_title(),
				'url'  => (string) get_permalink(),
			);
		} elseif ( is_singular() ) {
			$post_type = get_post_type();
			$cpt_obj   = $post_type ? get_post_type_object( $post_type ) : null;

			if ( $cpt_obj && $cpt_obj->has_archive ) {
				$archive_link = get_post_type_archive_link( $post_type );
				if ( $archive_link ) {
					$items[] = array(
						'name' => $cpt_obj->labels->name,
						'url'  => $archive_link,
					);
				}
			}

			$items[] = array(
				'name' => get_the_title(),
				'url'  => (string) get_permalink(),
			);
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term && isset( $term->term_id, $term->taxonomy ) ) {
				$ancestors = get_ancestors( $term->term_id, $term->taxonomy );
				if ( ! empty( $ancestors ) ) {
					$ancestors = array_reverse( $ancestors );
					foreach ( $ancestors as $ancestor_id ) {
						$ancestor_term = get_term( $ancestor_id, $term->taxonomy );
						if ( $ancestor_term && ! is_wp_error( $ancestor_term ) ) {
							$link = get_term_link( $ancestor_term );
							if ( ! is_wp_error( $link ) ) {
								$items[] = array(
									'name' => $ancestor_term->name,
									'url'  => $link,
								);
							}
						}
					}
				}

				$term_link = get_term_link( $term );
				if ( ! is_wp_error( $term_link ) ) {
					$items[] = array(
						'name' => $term->name,
						'url'  => $term_link,
					);
				}
			}
		} elseif ( is_author() ) {
			$author  = get_queried_object();
			$items[] = array(
				'name' => $author ? $author->display_name : __( 'Autor', 'lean-seo' ),
				'url'  => get_author_posts_url( $author ? (int) $author->ID : 0 ),
			);
		} elseif ( is_year() ) {
			$items[] = array(
				'name' => get_the_date( 'Y' ),
				'url'  => get_year_link( (int) get_the_date( 'Y' ) ),
			);
		} elseif ( is_month() ) {
			$items[] = array(
				'name' => get_the_date( 'Y' ),
				'url'  => get_year_link( (int) get_the_date( 'Y' ) ),
			);
			$items[] = array(
				'name' => get_the_date( 'F' ),
				'url'  => get_month_link( (int) get_the_date( 'Y' ), (int) get_the_date( 'm' ) ),
			);
		} elseif ( is_day() ) {
			$items[] = array(
				'name' => get_the_date( 'Y' ),
				'url'  => get_year_link( (int) get_the_date( 'Y' ) ),
			);
			$items[] = array(
				'name' => get_the_date( 'F' ),
				'url'  => get_month_link( (int) get_the_date( 'Y' ), (int) get_the_date( 'm' ) ),
			);
			$items[] = array(
				'name' => get_the_date( 'j' ),
				'url'  => get_day_link( (int) get_the_date( 'Y' ), (int) get_the_date( 'm' ), (int) get_the_date( 'd' ) ),
			);
		} elseif ( is_search() ) {
			$items[] = array(
				/* translators: %s: Suchbegriff */
				'name' => sprintf( __( 'Suche nach "%s"', 'lean-seo' ), get_search_query() ),
				'url'  => get_search_link(),
			);
		} elseif ( is_404() ) {
			$items[] = array(
				'name' => __( 'Seite nicht gefunden', 'lean-seo' ),
				'url'  => home_url( '/' ),
			);
		}

		return $items;
	}

	/**
	 * Rendert die Breadcrumb-Navigation als HTML.
	 *
	 * @param array $args Args.
	 */
	public static function render( array $args = array() ): string {
		$options = get_option( 'lean_seo_settings', array() );
		$options = is_array( $options ) ? $options : array();

		$defaults = array(
			'separator'    => $options['breadcrumb_sep'] ?? '»',
			'home_text'    => $options['breadcrumb_home'] ?? __( 'Startseite', 'lean-seo' ),
			'show_home'    => ! isset( $options['breadcrumb_show_home'] ) || ! empty( $options['breadcrumb_show_home'] ),
			'show_current' => ! isset( $options['breadcrumb_show_current'] ) || ! empty( $options['breadcrumb_show_current'] ),
		);

		$config = wp_parse_args( $args, $defaults );
		$items  = self::get_items( (string) $config['home_text'] );

		if ( empty( $items ) || ( count( $items ) === 1 && is_front_page() ) ) {
			return '';
		}

		if ( ! $config['show_home'] ) {
			array_shift( $items );
		}

		if ( empty( $items ) ) {
			return '';
		}

		self::enqueue_styles();
		$total = count( $items );
		$html  = '<nav class="lean-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumbs', 'lean-seo' ) . '">';
		$html .= '<ol class="lean-breadcrumb-list">';

		foreach ( $items as $index => $item ) {
			$is_last = ( $index === $total - 1 );

			if ( $is_last && ! $config['show_current'] ) {
				break;
			}

			if ( $index > 0 ) {
				$html .= '<li class="lean-breadcrumb-separator" aria-hidden="true">' . esc_html( (string) $config['separator'] ) . '</li>';
			}

			if ( $is_last ) {
				$html .= '<li class="lean-breadcrumb-item lean-breadcrumb-current" aria-current="page">';
				$html .= esc_html( $item['name'] );
				$html .= '</li>';
			} else {
				$html .= '<li class="lean-breadcrumb-item">';
				$html .= '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a>';
				$html .= '</li>';
			}
		}

		$html .= '</ol>';
		$html .= '</nav>';

		return $html;
	}
}
