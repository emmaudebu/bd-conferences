<?php
/**
 * BD Conferences theme setup.
 */

defined( 'ABSPATH' ) || exit;

define( 'BDC_VERSION', '1.0.0' );

require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/customizer.php';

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
		wp_enqueue_style( 'bdc-fonts', 'https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap', array(), null );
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
		if ( ! $query->is_post_type_archive( 'bd_event' ) && ! $query->is_tax( 'bd_event_type' ) ) {
			return;
		}
		$past = 'past' === $query->get( 'when' );
		$query->set( 'posts_per_page', 12 );
		$query->set( 'meta_key', '_bde_start_ts' );
		$query->set( 'orderby', 'meta_value_num' );
		$query->set( 'order', $past ? 'DESC' : 'ASC' );
		$query->set(
			'meta_query',
			array(
				array(
					'key'     => '_bde_end_ts',
					'value'   => time(),
					'compare' => $past ? '<' : '>=',
					'type'    => 'NUMERIC',
				),
			)
		);
	}
);

add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'when';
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
