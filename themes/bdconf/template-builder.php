<?php
/**
 * Template Name: Page builder
 *
 * A page made in Pages → Page builder: its header, then each section in order.
 */

// Canvas pages leave out the site header and footer. In the builder they are kept but
// hidden, so switching the layout there needs no reload.
$canvas = ! bdc_pb_editing() && bdc_builder_is_canvas( get_queried_object_id() );
get_header( $canvas ? 'canvas' : null );

while ( have_posts() ) :
	the_post();
	$built   = bdc_builder_page( get_the_ID() );
	$editing = bdc_pb_editing();

	get_template_part( 'template-parts/builder/header', null, array( 'header' => $built['header'] ) );

	foreach ( $built['sections'] as $section ) {
		// Hidden sections are left out, except faded in the builder.
		if ( $section['hidden'] && ! $editing ) {
			continue;
		}
		bdc_pb_section( $section );
	}

	if ( ! $editing && ! $canvas ) {
		get_template_part( 'template-parts/page-siblings' );
	}
endwhile;

get_footer( $canvas ? 'canvas' : null );
