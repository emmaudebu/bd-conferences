<?php
/**
 * BD Conferences theme setup.
 */

defined( 'ABSPATH' ) || exit;

define( 'BDC_VERSION', '1.20.2' );

require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/home-settings.php';
require_once get_template_directory() . '/inc/page-builder.php';
require_once get_template_directory() . '/inc/content-links.php';
require_once get_template_directory() . '/inc/seo.php';

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'bdconf', get_template_directory() . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 80,
				'width'       => 240,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);

		add_theme_support( 'editor-styles' );
		add_editor_style( array( 'https://fonts.googleapis.com/css2?family=Archivo:ital,wdth,wght@0,62..100,400..800;1,100,400&family=Big+Shoulders:opsz,wght@10..72,600..900&display=swap', 'assets/css/main.css' ) );
		add_post_type_support( 'page', 'excerpt' );

		add_image_size( 'bdc-card', 720, 480, true );
		add_image_size( 'bdc-wide', 1600, 900, true );

		register_nav_menus(
			array(
				'primary' => __( 'Main menu', 'bdconf' ),
				'footer'  => __( 'Footer menu', 'bdconf' ),
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'bdc-fonts', 'https://fonts.googleapis.com/css2?family=Archivo:ital,wdth,wght@0,62..100,400..800;1,100,400&family=Big+Shoulders:opsz,wght@10..72,600..900&display=swap', array(), null );
		wp_enqueue_style( 'bdc-main', get_template_directory_uri() . '/assets/css/main.css', array( 'bdc-fonts' ), BDC_VERSION );
		wp_enqueue_script( 'bdc-main', get_template_directory_uri() . '/assets/js/main.js', array(), BDC_VERSION, true );
	}
);

add_filter(
	'wp_resource_hints',
	function ( $urls, $relation ) {
		if ( 'preconnect' === $relation ) {
			$urls[] = 'https://fonts.googleapis.com';
			$urls[] = array(
				'href'        => 'https://fonts.gstatic.com',
				'crossorigin' => 'anonymous',
			);
		}
		return $urls;
	},
	10,
	2
);

/**
 * Events archive: ?when=past shows closed events, otherwise upcoming ones soonest first.
 */
add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! function_exists( 'bde_query_events' ) ) {
			return;
		}
		if ( ! $query->is_post_type_archive( 'bd_event' ) && ! $query->is_tax( array( 'bd_event_type', 'bd_event_group' ) ) ) {
			return;
		}
		$past = 'past' === $query->get( 'when' );
		$query->set( 'posts_per_page', 12 );
		$query->set( 'meta_key', '_bde_start_ts' );
		$query->set( 'orderby', 'meta_value_num' );
		$query->set( 'order', $past ? 'DESC' : 'ASC' );
		// Events with their date coming soon are upcoming, listed after the dated ones.
		$query->set( 'bde_tba_last', ! $past );
		$query->set( 'meta_query', array( bde_when_meta_query( $past ? 'past' : 'upcoming' ) ) );
		// Events search box. Uses its own "q" so the page stays an events archive, not search results.
		$search = trim( sanitize_text_field( (string) $query->get( 'q' ) ) );
		if ( '' !== $search ) {
			$query->set( 'bdc_search', $search );
		}
	}
);

add_filter(
	'posts_where',
	function ( $where, $query ) {
		$search = $query->get( 'bdc_search' );
		if ( $search ) {
			global $wpdb;
			$like   = '%' . $wpdb->esc_like( $search ) . '%';
			$where .= $wpdb->prepare( " AND ({$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_excerpt LIKE %s OR {$wpdb->posts}.post_content LIKE %s)", $like, $like, $like );
		}
		return $where;
	},
	10,
	2
);

add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'when';
		$vars[] = 'q';
		return $vars;
	}
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_front_page() ) {
			$classes[] = 'is-home';
		}
		return $classes;
	}
);

/**
 * Once: the Benefits page ended on a bare row of buttons. Wrap it in a "Call to action" banner
 * with a headline, like the other pages. Only when the page still ends with those exact buttons.
 */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'bdc_benefits_cta' ) || ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		update_option( 'bdc_benefits_cta', 1 );
		$page = get_page_by_path( 'benefits' );
		if ( ! $page || ! preg_match( '#(<!-- wp:buttons -->\s*<div class="wp-block-buttons">(?:(?!<!-- wp:buttons).)*?Find an event(?:(?!<!-- wp:buttons).)*?Partner with us.*?<!-- /wp:buttons -->)\s*$#s', $page->post_content, $m ) ) {
			return;
		}
		$banner = "<!-- wp:group {\"align\":\"wide\",\"className\":\"is-style-cta\",\"layout\":{\"type\":\"constrained\"}} -->\n"
			. "<div class=\"wp-block-group alignwide is-style-cta\"><!-- wp:paragraph {\"className\":\"is-style-eyebrow\"} -->\n<p class=\"is-style-eyebrow\">" . esc_html__( 'Take your seat', 'bdconf' ) . "</p>\n<!-- /wp:paragraph -->\n\n"
			. "<!-- wp:heading {\"className\":\"is-style-display\"} -->\n<h2 class=\"wp-block-heading is-style-display\">" . wp_kses_post( __( 'Be in the room where <em>decisions are made.</em>', 'bdconf' ) ) . "</h2>\n<!-- /wp:heading -->\n\n"
			. "<!-- wp:paragraph {\"className\":\"is-style-lead\"} -->\n<p class=\"is-style-lead\">" . esc_html__( 'Join business leaders at our next conference, or partner with us to put your brand at the centre of the conversation.', 'bdconf' ) . "</p>\n<!-- /wp:paragraph -->\n\n"
			. $m[1] . "</div>\n<!-- /wp:group -->";
		wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_content' => wp_slash( substr_replace( $page->post_content, $banner, strrpos( $page->post_content, $m[1] ), strlen( $m[1] ) ) ),
			)
		);
	}
);

/**
 * Block style variations the page designs are built from; editors pick them in the Styles panel.
 */
add_action(
	'init',
	function () {
		$styles = array(
			'core/group'     => array(
				'section-paper' => __( 'Paper section', 'bdconf' ),
				'section-ink'   => __( 'Dark section', 'bdconf' ),
				'section-plain' => __( 'Plain section', 'bdconf' ),
				'card'          => __( 'Card', 'bdconf' ),
				'cta'           => __( 'Call to action', 'bdconf' ),
			),
			'core/columns'    => array(
				'cards'    => __( 'Cards', 'bdconf' ),
				'numbered' => __( 'Numbered cards', 'bdconf' ),
				'steps'    => __( 'Steps', 'bdconf' ),
			),
			'core/list'       => array(
				'checks' => __( 'Checklist', 'bdconf' ),
			),
			'core/gallery'    => array(
				'logos'  => __( 'Logo wall', 'bdconf' ),
				'mosaic' => __( 'Mosaic', 'bdconf' ),
			),
			'core/paragraph'  => array(
				'lead'      => __( 'Lead', 'bdconf' ),
				'eyebrow'   => __( 'Eyebrow', 'bdconf' ),
				'statement' => __( 'Statement', 'bdconf' ),
			),
			'core/media-text' => array(
				'framed' => __( 'Framed photo', 'bdconf' ),
			),
			'core/heading'   => array(
				'display' => __( 'Display', 'bdconf' ),
			),
		);
		foreach ( $styles as $block => $variations ) {
			foreach ( $variations as $name => $label ) {
				register_block_style(
					$block,
					array(
						'name'  => $name,
						'label' => $label,
					)
				);
			}
		}
	}
);

/**
 * Resized images are saved as WebP: posters uploaded as PNG screenshots shrink by
 * most of their weight, which matters on mobile data. Originals are kept as uploaded.
 */
add_filter(
	'image_editor_output_format',
	function ( $formats ) {
		$formats['image/png']  = 'image/webp';
		$formats['image/jpeg'] = 'image/webp';
		return $formats;
	}
);

add_filter(
	'excerpt_length',
	function () {
		return 24;
	}
);

add_filter(
	'excerpt_more',
	function () {
		return '…';
	}
);

/**
 * Keep a menu's archive link (Events, Gallery) highlighted on the pages inside it.
 */
add_filter(
	'nav_menu_css_class',
	function ( $classes, $item ) {
		if ( 'post_type_archive' === $item->type && is_singular( $item->object ) ) {
			$classes[] = 'current-menu-item';
		}
		return $classes;
	},
	10,
	2
);
