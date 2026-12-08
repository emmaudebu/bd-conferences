<?php
/**
 * Home page: the hero, then the sections in the order set under Home page in the admin.
 */

get_header();

$preview = bdc_is_home_preview();

echo '<div id="home-hero" class="home-block">';
get_template_part( 'template-parts/home/hero' );
echo '</div>';

foreach ( bdc_home_sections() as $key => $section ) {
	$visible = (bool) bdc_mod( $section['toggle'] );
	// The admin preview still draws hidden sections, faded, so they can be edited.
	if ( ! $visible && ! $preview ) {
		continue;
	}
	printf(
		'<div id="home-%1$s" class="home-block home-block--%1$s%2$s"%3$s>',
		esc_attr( $key ),
		$visible ? '' : ' is-hidden-preview',
		$visible ? '' : ' data-hidden-label="' . esc_attr__( 'Hidden on the live site', 'bdconf' ) . '"'
	);
	get_template_part( 'template-parts/home/' . $key );
	echo '</div>';
}

get_footer();
