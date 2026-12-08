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
		'hero_kicker'     => get_bloginfo( 'name' ),
		'hero_btn1_label' => __( 'Explore events', 'bdconf' ),
		'hero_btn1_url'   => '',
		'hero_btn2_label' => __( 'Partner with us', 'bdconf' ),
		'hero_event_mode' => 'auto',
		'hero_event_id'   => 0,
		'hero_countdown'  => true,
		'hero_ticket_btn' => __( 'Reserve your seat', 'bdconf' ),
		'hero_title_size' => 128,
		'hero_text_size'  => 18,
		'hero_accent'     => 'red',
		'hero_overlay'    => 85,
		'hero_height'     => 'standard',
		'hero_ticker'     => true,
		'partner_url'     => home_url( '/contact-us/' ),
		'delegates'       => '',
		'delegates_label' => __( 'Delegates hosted', 'bdconf' ),
		'newsletter_form' => '',
		'banner_show'     => true,
		'banner_image'    => '',
		'banner_eyebrow'  => __( 'CEO Forum 2026', 'bdconf' ),
		'banner_title'    => __( 'From stability to shared prosperity', 'bdconf' ),
		'banner_text'     => __( 'An exclusive, closed-door engagement for top executives to discuss leadership, governance, economic trends and strategic decision-making, with candid dialogue and high-level insight from industry experts.', 'bdconf' ),
		'banner_button'   => __( 'Explore the CEO Forum', 'bdconf' ),
		'banner_url'      => 'https://ceoforum.businessday.ng/',
		'banner_new_tab'  => true,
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

		// The hero has its own screen: Home page in the admin menu (inc/hero-settings.php).

		$wp_customize->add_section(
			'bdc_banner',
			array(
				'title'       => __( 'Feature banner', 'bdconf' ),
				'panel'       => 'bdc_home',
				'description' => __( 'A large image banner with a title, description and button, shown after the upcoming events.', 'bdconf' ),
			)
		);
		$checkbox = function ( $section, $key, $label ) use ( $wp_customize ) {
			$wp_customize->add_setting(
				'bdc_' . $key,
				array(
					'default'           => bdc_mod( $key ),
					'sanitize_callback' => fn( $value ) => (bool) $value,
				)
			);
			$wp_customize->add_control(
				'bdc_' . $key,
				array(
					'section' => $section,
					'label'   => $label,
					'type'    => 'checkbox',
				)
			);
		};
		$checkbox( 'bdc_banner', 'banner_show', __( 'Show the banner', 'bdconf' ) );
		$wp_customize->add_setting( 'bdc_banner_image', array( 'sanitize_callback' => 'absint' ) );
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'bdc_banner_image',
				array(
					'section'   => 'bdc_banner',
					'label'     => __( 'Banner image', 'bdconf' ),
					'mime_type' => 'image',
				)
			)
		);
		$text( 'bdc_banner', 'banner_eyebrow', __( 'Small label above the title', 'bdconf' ) );
		$text( 'bdc_banner', 'banner_title', __( 'Title', 'bdconf' ) );
		$text( 'bdc_banner', 'banner_text', __( 'Description', 'bdconf' ), 'textarea' );
		$text( 'bdc_banner', 'banner_button', __( 'Button text', 'bdconf' ) );
		$text( 'bdc_banner', 'banner_url', __( 'Button link', 'bdconf' ), 'url' );
		$checkbox( 'bdc_banner', 'banner_new_tab', __( 'Open the link in a new tab', 'bdconf' ) );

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
