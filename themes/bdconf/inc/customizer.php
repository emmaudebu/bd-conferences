<?php
/**
 * Theme settings: bdc_mod() defaults and the Customizer's contact details.
 */

defined( 'ABSPATH' ) || exit;

function bdc_mod( $key ) {
	static $defaults = null;
	if ( null === $defaults ) {
		$defaults = array(
			'hero_title'             => __( 'Where Africa’s business leaders', 'bdconf' ),
			'hero_highlight'         => __( 'meet, debate and deal.', 'bdconf' ),
			'hero_text'              => get_bloginfo( 'description' ),
			'hero_image'             => '',
			'hero_video'             => '',
			'hero_video_on'          => true,
			'hero_overlay_color'     => '#0b0d12',
			'hero_kicker'            => get_bloginfo( 'name' ),
			'hero_btn1_label'        => __( 'Explore events', 'bdconf' ),
			'hero_btn1_url'          => '',
			'hero_btn2_label'        => __( 'Partner with us', 'bdconf' ),
			'hero_event_mode'        => 'auto',
			'hero_event_id'          => 0,
			'hero_countdown'         => true,
			'hero_ticket_btn'        => __( 'Reserve your seat', 'bdconf' ),
			'hero_title_size'        => 128,
			'hero_text_size'         => 18,
			'hero_accent'            => 'red',
			'hero_overlay'           => 85,
			'hero_height'            => 'standard',
			'hero_ticker'            => true,
			'partner_url'            => home_url( '/contact-us/' ),

			// Order of the sections under the hero (Home page screen).
			'home_order'             => 'ticker,stats,featured,events,banner,formats,speakers,highlights,partners,cta',

			'ticker_label'           => __( 'On the calendar', 'bdconf' ),
			'ticker_speed'           => 'normal',

			'stats_show'             => true,
			'stat1_label'            => __( 'Events convened', 'bdconf' ),
			'stat1_desc'             => __( 'Conferences, summits and award nights', 'bdconf' ),
			'stat2_label'            => __( 'Upcoming events', 'bdconf' ),
			'stat2_desc'             => __( 'Dates open for registration now', 'bdconf' ),
			'stat3_label'            => __( 'Cities', 'bdconf' ),
			'stat3_desc'             => __( 'Where our rooms have gathered', 'bdconf' ),
			'delegates'              => '',
			'delegates_label'        => __( 'Delegates hosted', 'bdconf' ),
			'delegates_desc'         => __( 'Leaders who have joined us', 'bdconf' ),

			'events_show'            => true,
			'events_kicker'          => __( 'On the calendar', 'bdconf' ),
			'events_title'           => __( 'Upcoming events', 'bdconf' ),
			'events_link_label'      => __( 'See all events', 'bdconf' ),
			'events_columns'         => '3',
			'events_rows'            => 2,
			'events_style'           => 'soon',
			'events_filters'         => true,

			'featured_show'          => true,
			'featured_kicker'        => __( 'Featured', 'bdconf' ),
			'featured_title'         => __( 'Events you can’t miss', 'bdconf' ),
			'featured_text'          => __( 'Hand-picked rooms where Nigeria’s leaders, investors and founders will meet next. Seats go fast.', 'bdconf' ),
			'featured_mode'          => 'auto',
			'featured_event1'        => 0,
			'featured_event2'        => 0,
			'featured_event3'        => 0,
			'featured_event4'        => 0,
			'featured_cta'           => __( 'Reserve your seat', 'bdconf' ),

			'banner_show'            => true,
			'banner_image'           => '',
			'banner_eyebrow'         => __( 'CEO Forum 2026', 'bdconf' ),
			'banner_title'           => __( 'From stability to shared prosperity', 'bdconf' ),
			'banner_text'            => __( 'An exclusive, closed-door engagement for top executives to discuss leadership, governance, economic trends and strategic decision-making, with candid dialogue and high-level insight from industry experts.', 'bdconf' ),
			'banner_button'          => __( 'Explore the CEO Forum', 'bdconf' ),
			'banner_url'             => 'https://ceoforum.businessday.ng/',
			'banner_new_tab'         => true,

			'formats_show'           => true,
			'formats_kicker'         => __( 'What we convene', 'bdconf' ),
			'formats_title'          => __( 'Conferences, awards and closed-door rooms.', 'bdconf' ),
			'formats_text'           => __( 'Backed by the BusinessDay newsroom, our events bring policymakers, executives and founders together around the questions shaping African business.', 'bdconf' ),
			'format1_title'          => __( 'Conferences & summits', 'bdconf' ),
			'format1_text'           => __( 'Flagship gatherings on the economy, finance, energy, health and policy.', 'bdconf' ),
			'format2_title'          => __( 'Awards & recognition', 'bdconf' ),
			'format2_text'           => __( 'Celebrating the CEOs, SMEs and institutions setting the pace.', 'bdconf' ),
			'format3_title'          => __( 'Roundtables & dinners', 'bdconf' ),
			'format3_text'           => __( 'Closed-door sessions for frank, high-level exchange.', 'bdconf' ),
			'format4_title'          => __( 'Bootcamps & masterclasses', 'bdconf' ),
			'format4_text'           => __( 'Practical, expert-led training for growing businesses.', 'bdconf' ),

			'speakers_show'          => true,
			'speakers_kicker'        => __( 'Previous speakers', 'bdconf' ),
			'speakers_title'         => __( 'Voices from our stage', 'bdconf' ),
			'speakers_text'          => __( 'Heads of state institutions, global business leaders and the founders reshaping the continent.', 'bdconf' ),
			'speakers_count'         => 8,

			'highlights_show'        => true,
			'highlights_kicker'      => __( 'Highlights', 'bdconf' ),
			'highlights_title'       => __( 'Recently convened', 'bdconf' ),
			'highlights_link_label'  => __( 'Past events', 'bdconf' ),
			'highlights_count'       => 8,

			'partners_show'          => true,
			'partners_title'         => __( 'Trusted by partners across sectors', 'bdconf' ),
			'partner_logos'          => '',

			'cta_show'               => true,
			'cta_image'              => '',
			'cta_kicker'             => __( 'Partner with us', 'bdconf' ),
			'cta_title'              => __( 'Put your brand in the room with Nigeria’s decision-makers.', 'bdconf' ),
			'cta_text'               => __( 'Sponsorships, custom events and roundtables designed with the BusinessDay team.', 'bdconf' ),
			'cta_point1'             => __( 'Headline and category sponsorships', 'bdconf' ),
			'cta_point2'             => __( 'Custom events and closed-door roundtables', 'bdconf' ),
			'cta_point3'             => __( 'Year-round reach to Nigeria’s top executives', 'bdconf' ),
			'cta_btn1_label'         => __( 'Talk to our team', 'bdconf' ),
			'cta_btn1_url'           => '',
			'cta_btn2_label'         => __( 'See partnership options', 'bdconf' ),
			'cta_btn2_url'           => home_url( '/partnership/' ),
			'cta_stat_value'         => '',
			'cta_stat_label'         => __( 'Events convened', 'bdconf' ),
			'newsletter_form'        => '',
			'newsletter_title'       => __( 'Hear about new events first', 'bdconf' ),
			'newsletter_text'        => __( 'New dates, speakers and early registration, straight to your inbox before anyone else.', 'bdconf' ),

			'email'                  => '',
			'phone'                  => '',
			'address'                => '',
			'facebook'               => '',
			'x'                      => '',
			'instagram'              => '',
			'linkedin'               => '',
			'youtube'                => '',
		);
	}
	return get_theme_mod( 'bdc_' . $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );
}

/**
 * Partner logo attachment IDs, in the order chosen on the Home page screen.
 * Falls back to the ten single slots the Customizer used before.
 */
function bdc_partner_logos() {
	$list = (string) bdc_mod( 'partner_logos' );
	if ( '' !== $list ) {
		return array_values( array_filter( array_map( 'absint', explode( ',', $list ) ) ) );
	}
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
		// Every home page section is edited on its own screen: Home page in the admin menu (inc/home-settings.php).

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
