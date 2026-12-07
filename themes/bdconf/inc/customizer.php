<?php
/**
 * Customizer: home page copy, stats, partners, newsletter and contact details.
 */

defined( 'ABSPATH' ) || exit;

function bdc_mod( $key ) {
	$defaults = array(
		'hero_title'      => __( 'Where Africa’s business leaders', 'bdconf' ),
		'hero_highlight'  => __( 'meet, debate and deal.', 'bdconf' ),
		'hero_text'       => get_bloginfo( 'description' ),
		'hero_image'      => '',
		'partner_url'     => home_url( '/contact-us/' ),
		'delegates'       => '',
		'delegates_label' => __( 'Delegates hosted', 'bdconf' ),
		'newsletter_form' => '',
		'email'           => '',
		'phone'           => '',
		'address'         => '',
		'facebook'        => '',
		'x'               => '',
		'instagram'       => '',
		'linkedin'        => '',
		'youtube'         => '',
	);
	return get_theme_mod( 'bdc_' . $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );
}

/**
 * Partner logo attachment IDs set in the Customizer.
 */
function bdc_partner_logos() {
	$ids = array();
	for ( $i = 1; $i <= 10; $i++ ) {
		$id = (int) get_theme_mod( 'bdc_partner_' . $i );
		if ( $id ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

add_action(
	'customize_register',
	function ( WP_Customize_Manager $wp_customize ) {
		$wp_customize->add_panel(
			'bdc_home',
			array(
				'title'    => __( 'Home page', 'bdconf' ),
				'priority' => 30,
			)
		);

		$text = function ( $section, $key, $label, $type = 'text', $description = '' ) use ( $wp_customize ) {
			$wp_customize->add_setting(
				'bdc_' . $key,
				array(
					'default'           => bdc_mod( $key ),
					'sanitize_callback' => 'url' === $type ? 'esc_url_raw' : ( 'textarea' === $type ? 'sanitize_textarea_field' : 'sanitize_text_field' ),
				)
			);
			$wp_customize->add_control(
				'bdc_' . $key,
				array(
					'section'     => $section,
					'label'       => $label,
					'type'        => $type,
					'description' => $description,
				)
			);
		};

		$wp_customize->add_section(
			'bdc_hero',
			array(
				'title' => __( 'Hero', 'bdconf' ),
				'panel' => 'bdc_home',
			)
		);
		$text( 'bdc_hero', 'hero_title', __( 'Headline', 'bdconf' ) );
		$text( 'bdc_hero', 'hero_highlight', __( 'Headline highlight (shown in italics)', 'bdconf' ) );
		$text( 'bdc_hero', 'hero_text', __( 'Intro text', 'bdconf' ), 'textarea' );
		$text( 'bdc_hero', 'partner_url', __( '“Partner with us” link', 'bdconf' ), 'url' );
		$wp_customize->add_setting( 'bdc_hero_image', array( 'sanitize_callback' => 'absint' ) );
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'bdc_hero_image',
				array(
					'section'   => 'bdc_hero',
					'label'     => __( 'Background photo (optional)', 'bdconf' ),
					'mime_type' => 'image',
				)
			)
		);

		$wp_customize->add_section(
			'bdc_stats',
			array(
				'title'       => __( 'Numbers band', 'bdconf' ),
				'panel'       => 'bdc_home',
				'description' => __( 'Events hosted, upcoming events and cities are counted automatically. Add a delegate total to show a fourth number.', 'bdconf' ),
			)
		);
		$text( 'bdc_stats', 'delegates', __( 'Delegates figure, e.g. 25,000+', 'bdconf' ) );
		$text( 'bdc_stats', 'delegates_label', __( 'Delegates label', 'bdconf' ) );

		$wp_customize->add_section(
			'bdc_partners',
			array(
				'title' => __( 'Partners', 'bdconf' ),
				'panel' => 'bdc_home',
			)
		);
		for ( $i = 1; $i <= 10; $i++ ) {
			$wp_customize->add_setting( 'bdc_partner_' . $i, array( 'sanitize_callback' => 'absint' ) );
			$wp_customize->add_control(
				new WP_Customize_Media_Control(
					$wp_customize,
					'bdc_partner_' . $i,
					array(
						'section'   => 'bdc_partners',
						/* translators: %d: partner number */
						'label'     => sprintf( __( 'Partner logo %d', 'bdconf' ), $i ),
						'mime_type' => 'image',
					)
				)
			);
		}

		$wp_customize->add_section(
			'bdc_newsletter',
			array(
				'title' => __( 'Newsletter', 'bdconf' ),
				'panel' => 'bdc_home',
			)
		);
		$text( 'bdc_newsletter', 'newsletter_form', __( 'Fluent Form ID for the newsletter sign-up', 'bdconf' ), 'number', __( 'Connect that form to FluentCRM in the form’s Integrations settings.', 'bdconf' ) );

		$wp_customize->add_section(
			'bdc_contact',
			array(
				'title'    => __( 'Contact & social', 'bdconf' ),
				'priority' => 31,
			)
		);
		$text( 'bdc_contact', 'email', __( 'Email', 'bdconf' ) );
		$text( 'bdc_contact', 'phone', __( 'Phone', 'bdconf' ) );
		$text( 'bdc_contact', 'address', __( 'Address', 'bdconf' ), 'textarea' );
		foreach ( array(
			'facebook'  => 'Facebook',
			'x'         => 'X (Twitter)',
			'instagram' => 'Instagram',
			'linkedin'  => 'LinkedIn',
			'youtube'   => 'YouTube',
		) as $key => $label ) {
			$text( 'bdc_contact', $key, $label, 'url' );
		}
	}
);
