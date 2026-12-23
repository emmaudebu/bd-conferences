<?php
/**
 * Page builder: pages made from ready-made sections (text, photo and text, cards, numbers,
 * questions, photos, events, forms…), edited under Pages → Page builder with a live preview.
 *
 * A built page uses the "Page builder" template. Its header and sections are stored in the
 * _bdc_builder post meta and drawn by template-builder.php with template-parts/builder/*.php.
 */

defined( 'ABSPATH' ) || exit;

const BDC_BUILDER_META     = '_bdc_builder';
const BDC_BUILDER_TEMPLATE = 'template-builder.php';
const BDC_CANVAS_META      = '_bdc_canvas';

/* ---- Sections and their fields ------------------------------------------ */

/**
 * One field: its type, label and options.
 * Types: text, textarea, rich, code, url, image, images, pick, select, number, items.
 */
function bdc_pb_field( $type, $label, $extra = array() ) {
	return array_merge(
		array(
			'type'  => $type,
			'label' => $label,
		),
		$extra
	);
}

/**
 * The small label, heading and intro most sections start with.
 */
function bdc_pb_head_fields( $title = '', $kicker = '', $intro = null ) {
	$fields = array(
		'kicker' => bdc_pb_field( 'text', __( 'Small label', 'bdconf' ), array( 'hint' => __( 'Above the heading', 'bdconf' ), 'default' => $kicker ) ),
		'title'  => bdc_pb_field( 'text', __( 'Heading', 'bdconf' ), array( 'default' => $title ) ),
	);
	if ( null !== $intro ) {
		$fields['intro'] = bdc_pb_field( 'textarea', __( 'Intro', 'bdconf' ), array( 'default' => $intro ) );
	}
	return $fields;
}

/**
 * A button's text and link.
 */
function bdc_pb_button_fields( $prefix, $label, $text = '', $url = '' ) {
	return array(
		$prefix . '_label' => bdc_pb_field( 'text', $label, array( 'default' => $text ) ),
		/* translators: %s: button name, e.g. "Main button" */
		$prefix . '_url'   => bdc_pb_field( 'url', sprintf( __( '%s link', 'bdconf' ), $label ), array( 'default' => $url, 'hint' => __( 'Its words are typed on the page', 'bdconf' ) ) ),
	);
}

/**
 * The page header, always first on a built page.
 */
function bdc_builder_header_fields() {
	return array_merge(
		array(
			'style'  => bdc_pb_field(
				'pick',
				__( 'Look', 'bdconf' ),
				array(
					'options' => array(
						'dark'  => __( 'Dark', 'bdconf' ),
						'photo' => __( 'Photo', 'bdconf' ),
						'split' => __( 'Photo beside', 'bdconf' ),
						'none'  => __( 'No header', 'bdconf' ),
					),
				)
			),
			'kicker' => bdc_pb_field( 'text', __( 'Small label', 'bdconf' ), array( 'hint' => __( 'Empty = site name', 'bdconf' ) ) ),
			'title'  => bdc_pb_field( 'text', __( 'Headline', 'bdconf' ), array( 'hint' => __( 'Empty = page title', 'bdconf' ) ) ),
			'text'   => bdc_pb_field( 'textarea', __( 'Intro text', 'bdconf' ), array( 'hint' => __( 'Empty = page summary', 'bdconf' ) ) ),
			'image'  => bdc_pb_field( 'image', __( 'Photo', 'bdconf' ), array( 'hint' => __( 'For the Photo looks', 'bdconf' ) ) ),
		),
		bdc_pb_button_fields( 'btn1', __( 'Main button', 'bdconf' ) ),
		bdc_pb_button_fields( 'btn2', __( 'Second button', 'bdconf' ) )
	);
}

/**
 * Every kind of section, with its label, description, icon and fields.
 *
 * @return array<string, array{label:string, desc:string, icon:string, fields:array, bg?:bool}>
 */
function bdc_builder_types() {
	static $types = null;
	if ( null !== $types ) {
		return $types;
	}
	$columns = array(
		'2' => '2',
		'3' => '3',
		'4' => '4',
	);
	$types   = array(
		'text'    => array(
			'label'  => __( 'Text', 'bdconf' ),
			'desc'   => __( 'A heading and paragraphs', 'bdconf' ),
			'icon'   => 'text',
			'fields' => array_merge(
				bdc_pb_head_fields( __( 'A heading for this part', 'bdconf' ) ),
				array(
					'body'  => bdc_pb_field( 'rich', __( 'Text', 'bdconf' ), array( 'default' => __( 'Write a few sentences here. Leave a blank line to start a new paragraph.', 'bdconf' ) ) ),
					'align' => bdc_pb_field( 'pick', __( 'Line up', 'bdconf' ), array( 'options' => array( 'left' => __( 'Left', 'bdconf' ), 'center' => __( 'Centre', 'bdconf' ) ) ) ),
				),
				bdc_pb_button_fields( 'btn', __( 'Button', 'bdconf' ) )
			),
		),
		'media'   => array(
			'label'  => __( 'Photo and text', 'bdconf' ),
			'desc'   => __( 'A photo beside a heading and text', 'bdconf' ),
			'icon'   => 'media',
			'fields' => array_merge(
				array(
					'image' => bdc_pb_field( 'image', __( 'Photo', 'bdconf' ) ),
					'side'  => bdc_pb_field( 'pick', __( 'Photo on the', 'bdconf' ), array( 'options' => array( 'left' => __( 'Left', 'bdconf' ), 'right' => __( 'Right', 'bdconf' ) ) ) ),
				),
				bdc_pb_head_fields( __( 'Tell the story', 'bdconf' ), __( 'About', 'bdconf' ) ),
				array(
					'body' => bdc_pb_field( 'rich', __( 'Text', 'bdconf' ), array( 'default' => __( 'Say what makes this worth a visitor’s time. Use the list button for quick points.', 'bdconf' ) ) ),
				),
				bdc_pb_button_fields( 'btn', __( 'Button', 'bdconf' ) )
			),
		),
		'cards'   => array(
			'label'  => __( 'Cards', 'bdconf' ),
			'desc'   => __( 'Benefits, services or reasons, in a grid', 'bdconf' ),
			'icon'   => 'cards',
			'fields' => array_merge(
				bdc_pb_head_fields( __( 'Why take part', 'bdconf' ), __( 'Benefits', 'bdconf' ), '' ),
				array(
					'columns' => bdc_pb_field( 'pick', __( 'Cards in a row', 'bdconf' ), array( 'options' => $columns, 'default' => '3' ) ),
					'items'   => bdc_pb_field(
						'items',
						__( 'Cards', 'bdconf' ),
						array(
							'add'     => __( 'Add a card', 'bdconf' ),
							'max'     => 12,
							'title'   => 'title',
							'fields'  => array(
								'image' => bdc_pb_field( 'image', __( 'Photo', 'bdconf' ), array( 'hint' => __( 'Optional. Without one, the card is numbered', 'bdconf' ) ) ),
								'title' => bdc_pb_field( 'text', __( 'Title', 'bdconf' ) ),
								'text'  => bdc_pb_field( 'textarea', __( 'Text', 'bdconf' ) ),
								'url'   => bdc_pb_field( 'url', __( 'Link', 'bdconf' ), array( 'hint' => __( 'Optional', 'bdconf' ) ) ),
							),
							'default' => array(
								array( 'title' => __( 'Meet decision makers', 'bdconf' ), 'text' => __( 'Sit with the leaders shaping policy and business.', 'bdconf' ) ),
								array( 'title' => __( 'Learn what’s next', 'bdconf' ), 'text' => __( 'Sharp talks and panels on the trends that matter.', 'bdconf' ) ),
								array( 'title' => __( 'Be seen', 'bdconf' ), 'text' => __( 'Put your brand in front of the right room.', 'bdconf' ) ),
							),
						)
					),
				)
			),
		),
		'stats'   => array(
			'label'  => __( 'Numbers', 'bdconf' ),
			'desc'   => __( 'Big figures with labels', 'bdconf' ),
			'icon'   => 'stats',
			'bg'     => 'ink',
			'fields' => array_merge(
				bdc_pb_head_fields( '', '' ),
				array(
					'items' => bdc_pb_field(
						'items',
						__( 'Numbers', 'bdconf' ),
						array(
							'add'     => __( 'Add a number', 'bdconf' ),
							'max'     => 6,
							'title'   => 'value',
							'fields'  => array(
								'value' => bdc_pb_field( 'text', __( 'Number', 'bdconf' ), array( 'half' => true, 'hint' => __( 'e.g. 2,500+', 'bdconf' ) ) ),
								'label' => bdc_pb_field( 'text', __( 'Label', 'bdconf' ), array( 'half' => true ) ),
							),
							'default' => array(
								array( 'value' => '2,500+', 'label' => __( 'Delegates', 'bdconf' ) ),
								array( 'value' => '120', 'label' => __( 'Speakers', 'bdconf' ) ),
								array( 'value' => '15', 'label' => __( 'Years running', 'bdconf' ) ),
							),
						)
					),
				)
			),
		),
		'cta'     => array(
			'label'  => __( 'Call to action', 'bdconf' ),
			'desc'   => __( 'A bold banner with buttons', 'bdconf' ),
			'icon'   => 'megaphone',
			'fields' => array_merge(
				bdc_pb_head_fields( __( 'Be in the room where decisions are made', 'bdconf' ), __( 'Take your seat', 'bdconf' ) ),
				array(
					'text'  => bdc_pb_field( 'textarea', __( 'Text', 'bdconf' ), array( 'default' => __( 'Join business leaders at our next conference, or partner with us.', 'bdconf' ) ) ),
					'image' => bdc_pb_field( 'image', __( 'Background photo', 'bdconf' ), array( 'hint' => __( 'Optional. Without one, the banner is red', 'bdconf' ) ) ),
				),
				bdc_pb_button_fields( 'btn1', __( 'Main button', 'bdconf' ), __( 'Find an event', 'bdconf' ), '/events/' ),
				bdc_pb_button_fields( 'btn2', __( 'Second button', 'bdconf' ) )
			),
		),
		'faq'     => array(
			'label'  => __( 'Questions', 'bdconf' ),
			'desc'   => __( 'Questions that open to show the answer', 'bdconf' ),
			'icon'   => 'faq',
			'fields' => array_merge(
				bdc_pb_head_fields( __( 'Questions, answered', 'bdconf' ), __( 'FAQ', 'bdconf' ), '' ),
				array(
					'items' => bdc_pb_field(
						'items',
						__( 'Questions', 'bdconf' ),
						array(
							'add'     => __( 'Add a question', 'bdconf' ),
							'max'     => 30,
							'title'   => 'question',
							'fields'  => array(
								'question' => bdc_pb_field( 'text', __( 'Question', 'bdconf' ) ),
								'answer'   => bdc_pb_field( 'textarea', __( 'Answer', 'bdconf' ) ),
							),
							'default' => array(
								array( 'question' => __( 'Who should attend?', 'bdconf' ), 'answer' => __( 'Business owners, executives, policy makers and anyone who wants to be part of the conversation.', 'bdconf' ) ),
								array( 'question' => __( 'How do I register?', 'bdconf' ), 'answer' => __( 'Open the event page and use the registration form.', 'bdconf' ) ),
							),
						)
					),
				)
			),
		),
		'gallery' => array(
			'label'  => __( 'Photos', 'bdconf' ),
			'desc'   => __( 'A grid of photos that open full screen', 'bdconf' ),
			'icon'   => 'image',
			'fields' => array_merge(
				bdc_pb_head_fields( __( 'In pictures', 'bdconf' ) ),
				array(
					'images' => bdc_pb_field( 'images', __( 'Photos', 'bdconf' ), array( 'add' => __( 'Add photos', 'bdconf' ) ) ),
					'layout' => bdc_pb_field( 'pick', __( 'Layout', 'bdconf' ), array( 'options' => array( 'grid' => __( 'Even grid', 'bdconf' ), 'mosaic' => __( 'Mosaic', 'bdconf' ) ) ) ),
				)
			),
		),
		'logos'   => array(
			'label'  => __( 'Logos', 'bdconf' ),
			'desc'   => __( 'Partners or sponsors', 'bdconf' ),
			'icon'   => 'logos',
			'fields' => array(
				'title'  => bdc_pb_field( 'text', __( 'Heading', 'bdconf' ), array( 'default' => __( 'Our partners', 'bdconf' ) ) ),
				'images' => bdc_pb_field( 'images', __( 'Logos', 'bdconf' ), array( 'add' => __( 'Add logos', 'bdconf' ) ) ),
			),
		),
		'people'  => array(
			'label'  => __( 'People', 'bdconf' ),
			'desc'   => __( 'Speakers, awardees or a team', 'bdconf' ),
			'icon'   => 'people',
			'fields' => array_merge(
				bdc_pb_head_fields( __( 'Speakers', 'bdconf' ), __( 'On stage', 'bdconf' ), '' ),
				array(
					'columns' => bdc_pb_field( 'pick', __( 'People in a row', 'bdconf' ), array( 'options' => $columns, 'default' => '4' ) ),
					'items'   => bdc_pb_field(
						'items',
						__( 'People', 'bdconf' ),
						array(
							'add'     => __( 'Add a person', 'bdconf' ),
							'max'     => 60,
							'title'   => 'name',
							'fields'  => array(
								'image' => bdc_pb_field( 'image', __( 'Photo', 'bdconf' ) ),
								'name'  => bdc_pb_field( 'text', __( 'Name', 'bdconf' ), array( 'half' => true ) ),
								'role'  => bdc_pb_field( 'text', __( 'Role', 'bdconf' ), array( 'half' => true, 'hint' => __( 'Title, company', 'bdconf' ) ) ),
								'url'   => bdc_pb_field( 'url', __( 'Link', 'bdconf' ), array( 'hint' => __( 'Optional, e.g. LinkedIn', 'bdconf' ) ) ),
							),
							'default' => array(
								array( 'name' => __( 'Full name', 'bdconf' ), 'role' => __( 'Title, company', 'bdconf' ) ),
								array( 'name' => __( 'Full name', 'bdconf' ), 'role' => __( 'Title, company', 'bdconf' ) ),
								array( 'name' => __( 'Full name', 'bdconf' ), 'role' => __( 'Title, company', 'bdconf' ) ),
								array( 'name' => __( 'Full name', 'bdconf' ), 'role' => __( 'Title, company', 'bdconf' ) ),
							),
						)
					),
				)
			),
		),
		'events'  => array(
			'label'  => __( 'Events', 'bdconf' ),
			'desc'   => __( 'Event cards, picked automatically', 'bdconf' ),
			'icon'   => 'calendar',
			'fields' => array_merge(
				bdc_pb_head_fields( __( 'Upcoming events', 'bdconf' ), __( 'What’s on', 'bdconf' ) ),
				array(
					'when'  => bdc_pb_field( 'pick', __( 'Show', 'bdconf' ), array( 'options' => array( 'upcoming' => __( 'Upcoming', 'bdconf' ), 'past' => __( 'Past', 'bdconf' ) ) ) ),
					'type'  => bdc_pb_field( 'select', __( 'Event type', 'bdconf' ), array( 'half' => true, 'source' => 'event_types', 'empty' => __( 'Every type', 'bdconf' ) ) ),
					'group' => bdc_pb_field( 'select', __( 'Event group', 'bdconf' ), array( 'half' => true, 'source' => 'event_groups', 'empty' => __( 'Every group', 'bdconf' ) ) ),
					'count' => bdc_pb_field( 'number', __( 'How many', 'bdconf' ), array( 'min' => 1, 'max' => 12, 'default' => 3 ) ),
					'link'  => bdc_pb_field( 'text', __( 'Link text', 'bdconf' ), array( 'hint' => __( 'Link to all events. Empty = no link', 'bdconf' ), 'default' => __( 'See all events', 'bdconf' ) ) ),
				)
			),
		),
		'quote'   => array(
			'label'  => __( 'Quote', 'bdconf' ),
			'desc'   => __( 'A testimonial with a name and photo', 'bdconf' ),
			'icon'   => 'quote',
			'bg'     => 'paper',
			'fields' => array(
				'quote' => bdc_pb_field( 'textarea', __( 'Quote', 'bdconf' ), array( 'default' => __( 'The most useful room I sat in all year.', 'bdconf' ) ) ),
				'name'  => bdc_pb_field( 'text', __( 'Name', 'bdconf' ), array( 'half' => true, 'default' => __( 'Full name', 'bdconf' ) ) ),
				'role'  => bdc_pb_field( 'text', __( 'Role', 'bdconf' ), array( 'half' => true, 'default' => __( 'Title, company', 'bdconf' ) ) ),
				'image' => bdc_pb_field( 'image', __( 'Photo', 'bdconf' ), array( 'hint' => __( 'Optional', 'bdconf' ) ) ),
			),
		),
		'video'   => array(
			'label'  => __( 'Video', 'bdconf' ),
			'desc'   => __( 'A YouTube or Vimeo video', 'bdconf' ),
			'icon'   => 'video',
			'fields' => array_merge(
				bdc_pb_head_fields( '' ),
				array(
					'url'     => bdc_pb_field( 'url', __( 'Video link', 'bdconf' ), array( 'hint' => __( 'Paste the YouTube or Vimeo address', 'bdconf' ) ) ),
					'caption' => bdc_pb_field( 'text', __( 'Caption', 'bdconf' ) ),
				)
			),
		),
		'form'    => array(
			'label'  => __( 'Form', 'bdconf' ),
			'desc'   => __( 'One of your forms, e.g. enquiries or sign-up', 'bdconf' ),
			'icon'   => 'form',
			'bg'     => 'paper',
			'fields' => array_merge(
				bdc_pb_head_fields( __( 'Get in touch', 'bdconf' ), '', '' ),
				array(
					'form' => bdc_pb_field( 'select', __( 'Form', 'bdconf' ), array( 'source' => 'forms', 'empty' => __( 'Choose a form', 'bdconf' ), 'hint' => __( 'Make forms under Forms', 'bdconf' ) ) ),
				)
			),
		),
		'html'    => array(
			'label'  => __( 'HTML', 'bdconf' ),
			'desc'   => __( 'Your own code: an embed, a widget or custom markup', 'bdconf' ),
			'icon'   => 'code',
			'fields' => array(
				'code'  => bdc_pb_field(
					'code',
					__( 'HTML code', 'bdconf' ),
					array(
						'hint'    => current_user_can( 'unfiltered_html' )
							? __( 'Scripts run on the real page, not in the builder', 'bdconf' )
							: __( 'Scripts and some tags are removed for your account', 'bdconf' ),
						'default' => '',
					)
				),
				'width' => bdc_pb_field(
					'pick',
					__( 'Width', 'bdconf' ),
					array(
						'options' => array(
							'container' => __( 'Page width', 'bdconf' ),
							'narrow'    => __( 'Narrow', 'bdconf' ),
							'full'      => __( 'Full width', 'bdconf' ),
						),
					)
				),
				'space' => bdc_pb_field( 'pick', __( 'Space above and below', 'bdconf' ), array( 'options' => array( 'normal' => __( 'Normal', 'bdconf' ), 'none' => __( 'None', 'bdconf' ) ) ) ),
			),
		),
		'content' => array(
			'label'  => __( 'Block editor content', 'bdconf' ),
			'desc'   => __( 'What the page has in the block editor', 'bdconf' ),
			'icon'   => 'blocks',
			'bg'     => false,
			'fields' => array(),
		),
	);
	foreach ( $types as $key => $type ) {
		if ( ! isset( $type['bg'] ) ) {
			$types[ $key ]['bg'] = 'plain';
		}
	}
	return $types;
}

/**
 * Section backgrounds.
 */
function bdc_builder_backgrounds() {
	return array(
		'plain' => __( 'White', 'bdconf' ),
		'paper' => __( 'Cream', 'bdconf' ),
		'ink'   => __( 'Dark', 'bdconf' ),
	);
}

/**
 * Ready-made layouts to start a new page from: header look and section types.
 */
function bdc_builder_layouts() {
	return array(
		'blank'   => array(
			'label'    => __( 'Blank', 'bdconf' ),
			'desc'     => __( 'A header and one text section', 'bdconf' ),
			'header'   => 'dark',
			'sections' => array( 'text' ),
		),
		'landing' => array(
			'label'    => __( 'Landing page', 'bdconf' ),
			'desc'     => __( 'Pitch, benefits, numbers, questions and a call to action', 'bdconf' ),
			'header'   => 'photo',
			'sections' => array( 'media', 'cards', 'stats', 'faq', 'cta' ),
		),
		'about'   => array(
			'label'    => __( 'About', 'bdconf' ),
			'desc'     => __( 'Story, numbers, people and partners', 'bdconf' ),
			'header'   => 'split',
			'sections' => array( 'text', 'stats', 'people', 'logos' ),
		),
		'series'  => array(
			'label'    => __( 'Event series', 'bdconf' ),
			'desc'     => __( 'Intro, events, photos, a quote and a form', 'bdconf' ),
			'header'   => 'dark',
			'sections' => array( 'text', 'events', 'gallery', 'quote', 'form' ),
		),
	);
}

/**
 * A field's starting value.
 */
function bdc_pb_default( $field ) {
	if ( isset( $field['default'] ) ) {
		return $field['default'];
	}
	switch ( $field['type'] ) {
		case 'images':
		case 'items':
			return array();
		case 'image':
		case 'select':
			return 0;
		case 'number':
			return $field['min'];
		case 'pick':
			return (string) key( $field['options'] );
	}
	return '';
}

/**
 * Starting values for a set of fields.
 */
function bdc_pb_defaults( $fields ) {
	$out = array();
	foreach ( $fields as $key => $field ) {
		$out[ $key ] = bdc_pb_default( $field );
	}
	return $out;
}

/**
 * A new section of a type, filled with its starting content.
 */
function bdc_builder_new_section( $type ) {
	$types = bdc_builder_types();
	return array(
		'id'     => strtolower( wp_generate_password( 8, false ) ),
		'type'   => $type,
		'hidden' => false,
		'bg'     => $types[ $type ]['bg'] ? $types[ $type ]['bg'] : 'plain',
		'data'   => bdc_pb_defaults( $types[ $type ]['fields'] ),
	);
}

/* ---- Cleaning --------------------------------------------------------- */

/**
 * Clean one posted value against its field.
 *
 * @param bool $stored True when reading what was already cleaned on save. HTML code is then
 *                     kept as saved: it was checked against the permissions of the person
 *                     who saved it, not the visitor viewing the page.
 */
function bdc_pb_clean_value( $field, $raw, $stored = false ) {
	switch ( $field['type'] ) {
		case 'items':
			$out = array();
			foreach ( is_array( $raw ) ? array_slice( $raw, 0, $field['max'] ) : array() as $item ) {
				$out[] = bdc_pb_clean_fields( $field['fields'], is_array( $item ) ? $item : array(), $stored );
			}
			return $out;
		case 'images':
			return is_array( $raw ) ? array_slice( array_values( array_unique( array_filter( array_map( 'absint', $raw ) ) ) ), 0, 80 ) : array();
	}
	$raw = is_scalar( $raw ) ? (string) $raw : '';
	switch ( $field['type'] ) {
		case 'textarea':
			return sanitize_textarea_field( $raw );
		case 'rich':
			return trim( wp_kses( $raw, bdc_pb_rich_tags() ) );
		case 'code':
			return trim( $stored || current_user_can( 'unfiltered_html' ) ? $raw : wp_kses_post( $raw ) );
		case 'url':
			return esc_url_raw( trim( $raw ) );
		case 'image':
		case 'select':
			return absint( $raw );
		case 'number':
			return max( $field['min'], min( $field['max'], (int) $raw ) );
		case 'pick':
			return isset( $field['options'][ $raw ] ) ? $raw : (string) bdc_pb_default( $field );
	}
	return sanitize_text_field( $raw );
}

function bdc_pb_clean_fields( $fields, $raw, $stored = false ) {
	$out = array();
	foreach ( $fields as $key => $field ) {
		$out[ $key ] = array_key_exists( $key, $raw ) ? bdc_pb_clean_value( $field, $raw[ $key ], $stored ) : bdc_pb_default( $field );
	}
	return $out;
}

/**
 * HTML allowed in rich text: paragraphs, bold, italics, links, lists and small headings.
 */
function bdc_pb_rich_tags() {
	return array(
		'p'      => array(),
		'br'     => array(),
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
		'ul'     => array(),
		'ol'     => array(),
		'li'     => array(),
		'h3'     => array(),
		'h4'     => array(),
	);
}

/**
 * Clean a whole page: { header, sections[] }. $stored: see bdc_pb_clean_value().
 */
function bdc_builder_clean( $raw, $stored = false ) {
	$raw      = is_array( $raw ) ? $raw : array();
	$types    = bdc_builder_types();
	$sections = array();
	$seen     = array();
	foreach ( isset( $raw['sections'] ) && is_array( $raw['sections'] ) ? array_slice( $raw['sections'], 0, 60 ) : array() as $section ) {
		$type = is_array( $section ) && isset( $section['type'] ) ? (string) $section['type'] : '';
		if ( ! isset( $types[ $type ] ) ) {
			continue;
		}
		$id = isset( $section['id'] ) ? preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $section['id'] ) ) : '';
		if ( ! $id || isset( $seen[ $id ] ) ) {
			$id = strtolower( wp_generate_password( 8, false ) );
		}
		$seen[ $id ] = true;
		$bg          = isset( $section['bg'] ) ? (string) $section['bg'] : '';
		$sections[]  = array(
			'id'     => $id,
			'type'   => $type,
			'hidden' => ! empty( $section['hidden'] ),
			'bg'     => array_key_exists( $bg, bdc_builder_backgrounds() ) ? $bg : 'plain',
			'data'   => bdc_pb_clean_fields( $types[ $type ]['fields'], isset( $section['data'] ) && is_array( $section['data'] ) ? $section['data'] : array(), $stored ),
		);
	}
	return array(
		'header'   => bdc_pb_clean_fields( bdc_builder_header_fields(), isset( $raw['header'] ) && is_array( $raw['header'] ) ? $raw['header'] : array(), $stored ),
		'sections' => $sections,
	);
}

/* ---- Reading ---------------------------------------------------------- */

function bdc_is_built_page( $post_id ) {
	return BDC_BUILDER_TEMPLATE === get_page_template_slug( $post_id );
}

/**
 * Canvas pages are drawn without the site's header and footer: only their own sections.
 */
function bdc_builder_is_canvas( $post_id ) {
	return (bool) get_post_meta( $post_id, BDC_CANVAS_META, true );
}

/**
 * A built page's saved header and sections.
 *
 * @return array{header:array, sections:array}
 */
function bdc_builder_page( $post_id ) {
	$saved = get_post_meta( $post_id, BDC_BUILDER_META, true );
	return bdc_builder_clean( is_array( $saved ) ? $saved : array(), true );
}

/**
 * True while the page is drawn inside the page builder, where its words can be typed into.
 */
function bdc_pb_editing() {
	return BDC_Page_Builder::$editing;
}

/* ---- Drawing helpers for template-parts/builder ----------------------- */

/**
 * A piece of a section's text. In the builder it is drawn even when empty (with a
 * placeholder) and marked so it can be typed into on the page.
 *
 * @param string $path  Where the value lives in the section, e.g. "title" or "items.2.name".
 * @param string $kind  text (one line), textarea (lines) or rich (paragraphs, bold, links, lists).
 */
function bdc_pb_text( $path, $value, $tag = 'p', $class = '', $kind = 'text', $placeholder = '' ) {
	$editing = bdc_pb_editing();
	$value   = (string) $value;
	if ( '' === trim( $value ) && ! $editing ) {
		return '';
	}
	if ( 'rich' === $kind ) {
		$html = bdc_pb_rich( $value );
	} elseif ( 'textarea' === $kind ) {
		$html = str_replace( array( "\r\n", "\n" ), '<br>', esc_html( $value ) );
	} else {
		$html = esc_html( $value );
	}
	$attrs = $class ? ' class="' . esc_attr( $class ) . '"' : '';
	if ( $editing ) {
		$attrs .= sprintf(
			' data-pb-field="%1$s" data-pb-kind="%2$s" data-placeholder="%3$s"',
			esc_attr( $path ),
			esc_attr( $kind ),
			esc_attr( $placeholder ? $placeholder : __( 'Type here…', 'bdconf' ) )
		);
	}
	return '<' . $tag . $attrs . '>' . $html . '</' . $tag . '>';
}

/**
 * In the builder, marks a photo so a click on it opens the media library.
 */
function bdc_pb_image_hook( $path ) {
	return bdc_pb_editing() ? ' data-pb-image="' . esc_attr( $path ) . '"' : '';
}

/**
 * Small label, heading and intro at the top of a section.
 */
function bdc_pb_head( $d, $class = '' ) {
	$parts = array(
		'kicker' => array( 'p', 'kicker', 'text', __( 'Small label', 'bdconf' ) ),
		'title'  => array( 'h2', 'section-title', 'text', __( 'Heading', 'bdconf' ) ),
		'intro'  => array( 'p', 'pb-head__intro', 'textarea', __( 'A sentence or two of introduction', 'bdconf' ) ),
	);
	$html = '';
	foreach ( $parts as $key => $part ) {
		if ( array_key_exists( $key, $d ) ) {
			$html .= bdc_pb_text( $key, $d[ $key ], $part[0], $part[1], $part[2], $part[3] );
		}
	}
	if ( '' !== $html ) {
		echo '<div class="pb-head' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in bdc_pb_text().
	}
}

/**
 * A button from a field pair (prefix_label, prefix_url); nothing when either is empty.
 * In the builder it is always drawn, with its words typed on the page.
 */
function bdc_pb_button( $d, $prefix, $class = 'btn btn--accent' ) {
	$label = isset( $d[ $prefix . '_label' ] ) ? $d[ $prefix . '_label' ] : '';
	$url   = isset( $d[ $prefix . '_url' ] ) ? $d[ $prefix . '_url' ] : '';
	if ( bdc_pb_editing() ) {
		return sprintf(
			'<a class="%1$s%2$s" href="#" data-pb-button="%3$s">%4$s %5$s</a>',
			esc_attr( $class ),
			'' === trim( $label ) ? ' pb-is-empty-btn' : '',
			esc_attr( $prefix ),
			bdc_pb_text( $prefix . '_label', $label, 'span', '', 'text', __( 'Button words', 'bdconf' ) ),
			bdc_icon( 'arrow' )
		);
	}
	if ( ! $label || ! $url ) {
		return '';
	}
	$external = 0 === strpos( $url, 'http' ) && wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST );
	return sprintf(
		'<a class="%1$s" href="%2$s"%3$s>%4$s %5$s</a>',
		esc_attr( $class ),
		esc_url( $url ),
		$external ? ' target="_blank" rel="noopener"' : '',
		esc_html( $label ),
		bdc_icon( 'arrow' )
	);
}

/**
 * Rich text as paragraphs.
 */
function bdc_pb_rich( $html ) {
	return wpautop( wp_kses( $html, bdc_pb_rich_tags() ) );
}

/**
 * One section: its wrapper (background, anchor and, in the builder, its id) and contents.
 */
function bdc_pb_section( $section ) {
	$type    = bdc_builder_types()[ $section['type'] ];
	$classes = array( 'pb', 'pb--' . $section['type'] );
	if ( false !== $type['bg'] ) {
		$classes[] = 'pb--' . $section['bg'];
	}
	if ( $section['hidden'] ) {
		$classes[] = 'pb--hidden';
	}
	printf(
		'<section class="%1$s" id="pb-%2$s"%3$s>',
		esc_attr( implode( ' ', $classes ) ),
		esc_attr( $section['id'] ),
		bdc_pb_editing() ? ' data-pb-section="' . esc_attr( $section['id'] ) . '"' : ''
	);
	get_template_part( 'template-parts/builder/' . $section['type'], null, array( 'd' => $section['data'], 'section' => $section ) );
	echo '</section>';
}

/* ---- Admin ------------------------------------------------------------ */

class BDC_Page_Builder {

	const SLUG = 'bdc-builder';

	/**
	 * True while the page is drawn in the builder's canvas.
	 *
	 * @var bool
	 */
	public static $editing = false;

	/**
	 * The page's unsaved title, summary and share image while the builder redraws a section.
	 *
	 * @var array|null
	 */
	public static $draft = null;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_bdc_builder_new', array( __CLASS__, 'create' ) );
		add_action( 'wp_ajax_bdpb_render', array( __CLASS__, 'ajax_render' ) );
		add_action( 'wp_ajax_bdpb_save', array( __CLASS__, 'ajax_save' ) );
		add_action( 'wp_ajax_bdpb_forms', array( __CLASS__, 'ajax_forms' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		// On "wp", before the admin bar sets itself up on template_redirect.
		add_action( 'wp', array( __CLASS__, 'start_editing' ) );
		add_filter( 'template_include', array( __CLASS__, 'editing_template' ), 99 );
		add_filter( 'page_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( 'display_post_states', array( __CLASS__, 'post_states' ), 10, 2 );
		add_filter( 'get_edit_post_link', array( __CLASS__, 'edit_link' ), 10, 3 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'front_assets' ), 20 );
	}

	public static function url( $post_id = 0, $args = array() ) {
		$args = array_merge( array( 'page' => self::SLUG ), $post_id ? array( 'post' => (int) $post_id ) : array(), $args );
		return add_query_arg( $args, admin_url( 'edit.php?post_type=page' ) );
	}

	private static function is_screen() {
		return is_admin() && isset( $_GET['page'] ) && self::SLUG === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * The page being built, when the screen has one the user may edit.
	 */
	private static function current_post() {
		$id   = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post = $id ? get_post( $id ) : null;
		return $post && 'page' === $post->post_type && current_user_can( 'edit_post', $id ) ? $post : null;
	}

	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=page',
			__( 'Page builder', 'bdconf' ),
			__( 'Page builder', 'bdconf' ),
			'edit_pages',
			self::SLUG,
			array( __CLASS__, 'render' ),
			2
		);
	}

	public static function body_class( $classes ) {
		if ( ! self::is_screen() ) {
			return $classes;
		}
		return $classes . ' bdh-screen bdpb-screen' . ( self::current_post() ? ' bdpbx-screen' : '' );
	}

	/**
	 * Built pages open in the builder: from the Pages list, the admin bar and "Edit" links.
	 */
	public static function edit_link( $link, $post_id, $context = 'display' ) {
		if ( 'page' === get_post_type( $post_id ) && bdc_is_built_page( $post_id ) ) {
			$url = self::url( $post_id );
			return 'display' === $context ? str_replace( '&', '&amp;', $url ) : $url;
		}
		return $link;
	}

	public static function row_actions( $actions, $post ) {
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}
		if ( bdc_is_built_page( $post->ID ) ) {
			$actions['bdc_blocks'] = sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'post.php?post=' . $post->ID . '&action=edit' ) ), esc_html__( 'Block editor', 'bdconf' ) );
		} elseif ( (int) get_option( 'page_on_front' ) !== $post->ID ) {
			$actions['bdc_builder'] = sprintf( '<a href="%s">%s</a>', esc_url( self::url( $post->ID ) ), esc_html__( 'Edit with page builder', 'bdconf' ) );
		}
		return $actions;
	}

	public static function post_states( $states, $post ) {
		if ( 'page' === $post->post_type && bdc_is_built_page( $post->ID ) ) {
			$states['bdc_builder'] = __( 'Page builder', 'bdconf' );
		}
		return $states;
	}

	public static function assets() {
		if ( ! self::is_screen() ) {
			return;
		}
		wp_enqueue_style( 'bdh-fonts', 'https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,400..800&family=Big+Shoulders:opsz,wght@10..72,700..900&display=swap', array(), null );
		wp_enqueue_style( 'bdh', get_template_directory_uri() . '/assets/css/hero-admin.css', array(), BDC_VERSION );
		wp_enqueue_style( 'bdpb', get_template_directory_uri() . '/assets/css/builder-admin.css', array( 'bdh' ), BDC_VERSION );
		$post = self::current_post();
		if ( ! $post ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'bdpb', get_template_directory_uri() . '/assets/js/builder-admin.js', array( 'jquery' ), BDC_VERSION, true );
		wp_add_inline_script( 'bdpb', 'window.bdpbData = ' . wp_json_encode( self::script_data( $post ) ) . ';', 'before' );
	}

	/**
	 * The address of the page drawn as the builder's canvas.
	 */
	private static function canvas_url( $post ) {
		return add_query_arg( 'bdpb_edit', wp_create_nonce( 'bdpb_' . $post->ID ), get_preview_post_link( $post ) );
	}

	/**
	 * Everything the builder draws its panel from: section types, the saved page, choices for
	 * the drop-downs and photo thumbnails.
	 */
	private static function script_data( $post ) {
		$page   = bdc_builder_page( $post->ID );
		$types  = bdc_builder_types();
		$images = array( (int) $page['header']['image'], (int) get_post_thumbnail_id( $post ) );
		foreach ( $page['sections'] as $section ) {
			foreach ( $types[ $section['type'] ]['fields'] as $key => $field ) {
				$value = $section['data'][ $key ];
				if ( 'image' === $field['type'] ) {
					$images[] = (int) $value;
				} elseif ( 'images' === $field['type'] ) {
					$images = array_merge( $images, $value );
				} elseif ( 'items' === $field['type'] ) {
					foreach ( $value as $item ) {
						$images[] = isset( $item['image'] ) ? (int) $item['image'] : 0;
					}
				}
			}
		}
		$thumbs = array();
		foreach ( array_unique( array_filter( $images ) ) as $id ) {
			$url = wp_get_attachment_image_url( $id, 'medium' );
			if ( $url ) {
				$thumbs[ $id ] = $url;
			}
		}

		$type_list = array();
		foreach ( $types as $key => $type ) {
			$type_list[ $key ] = array(
				'label'    => $type['label'],
				'desc'     => $type['desc'],
				'icon'     => self::icon( $type['icon'] ),
				'bg'       => $type['bg'],
				'fields'   => $type['fields'],
				'defaults' => bdc_pb_defaults( $type['fields'] ),
			);
		}

		$terms = function ( $taxonomy ) {
			$out = array();
			if ( taxonomy_exists( $taxonomy ) ) {
				foreach ( get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) ) as $term ) {
					$out[] = array( (int) $term->term_id, $term->name );
				}
			}
			return $out;
		};
		$forms = self::forms();
		$parents = array();
		foreach ( get_pages( array( 'post_status' => 'publish,draft', 'sort_column' => 'post_title', 'exclude' => array( $post->ID ) ) ) as $parent ) {
			$parents[] = array( (int) $parent->ID, get_the_title( $parent ) ? get_the_title( $parent ) : __( '(no title)', 'bdconf' ) );
		}

		$icons = array();
		foreach ( array( 'drag', 'plus', 'copy', 'trash', 'up', 'down', 'eye', 'eyeoff', 'settings', 'hero', 'layers', 'back', 'desktop', 'tablet', 'mobile' ) as $name ) {
			$icons[ $name ] = self::icon( $name );
		}

		return array(
			'postId'     => (int) $post->ID,
			'nonce'      => wp_create_nonce( 'bdpb_' . $post->ID ),
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'status'     => $post->post_status,
			'canPublish' => current_user_can( 'publish_pages' ),
			'details'    => array(
				'title'   => $post->post_title,
				'slug'    => $post->post_name,
				'parent'  => (int) $post->post_parent,
				'excerpt' => $post->post_excerpt,
				'image'   => (int) get_post_thumbnail_id( $post ),
				'canvas'  => bdc_builder_is_canvas( $post->ID ),
			),
			'page'       => $page,
			'types'      => $type_list,
			'header'     => array(
				'label'  => __( 'Header', 'bdconf' ),
				'desc'   => __( 'Title, intro and photo', 'bdconf' ),
				'fields' => bdc_builder_header_fields(),
				'icon'   => self::icon( 'hero' ),
			),
			'backgrounds' => bdc_builder_backgrounds(),
			'sources'    => array(
				'event_types'  => $terms( 'bd_event_type' ),
				'event_groups' => $terms( 'bd_event_group' ),
				'forms'        => $forms,
				'parents'      => $parents,
			),
			'thumbs'     => (object) $thumbs,
			'icons'      => $icons,
			'blocksUrl'  => admin_url( 'post.php?post=' . $post->ID . '&action=edit' ),
			'formLinks'  => post_type_exists( 'bd_form' ) ? array(
				'add'     => admin_url( 'post-new.php?post_type=bd_form' ),
				'edit'    => admin_url( 'post.php?action=edit&post=' ),
				'entries' => admin_url( 'edit.php?post_type=bd_form&page=bde-entries&form=' ),
			) : null,
			'siteUrl'    => untrailingslashit( preg_replace( '#^https?://#', '', home_url( '/' ) ) ),
			'i18n'       => array(
				'add'         => __( 'Add', 'bdconf' ),
				'layers'      => __( 'Layers', 'bdconf' ),
				'pageTab'     => __( 'Page', 'bdconf' ),
				'addTitle'    => __( 'Add a section', 'bdconf' ),
				'addHint'     => __( 'Drag a section onto the page, or click one to add it after the section you picked.', 'bdconf' ),
				'addingAt'    => __( 'It will go where you clicked +.', 'bdconf' ),
				'cancel'      => __( 'Cancel', 'bdconf' ),
				'layersHint'  => __( 'Every section on the page, top to bottom. Click one to go to it.', 'bdconf' ),
				'pageTitle'   => __( 'Page details', 'bdconf' ),
				'title'       => __( 'Page title', 'bdconf' ),
				'slug'        => __( 'Web address', 'bdconf' ),
				'slugHint'    => __( 'Made from the title when empty', 'bdconf' ),
				'parent'      => __( 'Sits under', 'bdconf' ),
				'parentHint'  => __( 'For breadcrumbs and “More from” links', 'bdconf' ),
				'topLevel'    => __( 'Nothing (top level)', 'bdconf' ),
				'summary'     => __( 'Summary', 'bdconf' ),
				'summaryHint' => __( 'For Google and link previews', 'bdconf' ),
				'shareImage'  => __( 'Share image', 'bdconf' ),
				'shareHint'   => __( 'Shown when the link is shared, and as the header photo if the header has none', 'bdconf' ),
				'layout'      => __( 'Layout', 'bdconf' ),
				'layouts'     => array(
					'site'   => __( 'With site header & footer', 'bdconf' ),
					'canvas' => __( 'Canvas', 'bdconf' ),
				),
				'canvasHint'  => __( 'Canvas: a blank page with only your sections, no site menu or footer. Good for landing pages.', 'bdconf' ),
				'toDraft'     => __( 'Switch back to draft', 'bdconf' ),
				'blocks'      => __( 'More settings in the block editor ↗', 'bdconf' ),
				'allSections' => __( 'All sections', 'bdconf' ),
				'typeHint'    => __( 'Click any words on the page to change them. Settings that can’t be typed are here.', 'bdconf' ),
				'noSettings'  => __( 'Nothing else to set. Change the words on the page.', 'bdconf' ),
				'background'  => __( 'Background', 'bdconf' ),
				'header'      => __( 'Header', 'bdconf' ),
				'duplicate'   => __( 'Duplicate', 'bdconf' ),
				'delete'      => __( 'Delete', 'bdconf' ),
				'confirmDel'  => __( 'Delete this section?', 'bdconf' ),
				'hideIt'      => __( 'Hide from the page', 'bdconf' ),
				'showIt'      => __( 'Show on the page', 'bdconf' ),
				'hiddenNote'  => __( 'Hidden: it stays here but isn’t on the real page.', 'bdconf' ),
				'settings'    => __( 'Settings', 'bdconf' ),
				'moveUp'      => __( 'Move up', 'bdconf' ),
				'moveDown'    => __( 'Move down', 'bdconf' ),
				'dragMove'    => __( 'Drag to move', 'bdconf' ),
				'addHere'     => __( 'Add a section here', 'bdconf' ),
				'dropHere'    => __( 'Drop here', 'bdconf' ),
				'emptyPage'   => __( 'Drag a section here from the left to start', 'bdconf' ),
				'adding'      => __( 'Adding…', 'bdconf' ),
				'remove'      => __( 'Remove', 'bdconf' ),
				'choose'      => __( 'Choose photo', 'bdconf' ),
				'change'      => __( 'Change', 'bdconf' ),
				'chooseImage' => __( 'Choose a photo', 'bdconf' ),
				'useImage'    => __( 'Use this photo', 'bdconf' ),
				'addImages'   => __( 'Add to the section', 'bdconf' ),
				'item'        => __( 'Item', 'bdconf' ),
				'itemsHint'   => __( 'Type their words on the page.', 'bdconf' ),
				'noOptions'   => __( 'None made yet', 'bdconf' ),
				'formNew'     => __( 'Make a new form ↗', 'bdconf' ),
				'formEdit'    => __( 'Edit this form ↗', 'bdconf' ),
				'formEntries' => __( 'See its entries ↗', 'bdconf' ),
				'formHint'    => __( 'Entries arrive in Forms → Entries, and by email to the addresses set on the form. Made a form in another tab? Come back here and it appears in the list.', 'bdconf' ),
				'contentNote' => __( 'This section shows what the page has in the block editor.', 'bdconf' ),
				'contentLink' => __( 'Edit it in the block editor ↗', 'bdconf' ),
				'bold'        => __( 'Bold', 'bdconf' ),
				'italic'      => __( 'Italic', 'bdconf' ),
				'subhead'     => __( 'Small heading', 'bdconf' ),
				'list'        => __( 'Bullet list', 'bdconf' ),
				'link'        => __( 'Link', 'bdconf' ),
				'linkPrompt'  => __( 'Link address (https://… or /page/)', 'bdconf' ),
				'saveDraft'   => __( 'Save draft', 'bdconf' ),
				'publish'     => __( 'Publish', 'bdconf' ),
				'update'      => __( 'Update', 'bdconf' ),
				'saved'       => __( 'Saved', 'bdconf' ),
				'published'   => __( 'Published', 'bdconf' ),
				'drafted'     => __( 'Moved back to draft', 'bdconf' ),
				'saveFailed'  => __( 'Couldn’t save. Check your connection and try again.', 'bdconf' ),
				'unsaved'     => __( 'You have unsaved changes.', 'bdconf' ),
				'unsavedNote' => __( 'Unsaved changes', 'bdconf' ),
			),
		);
	}

	/**
	 * Published forms for the Form section: [ id, title ] pairs.
	 */
	private static function forms() {
		$out = array();
		if ( post_type_exists( 'bd_form' ) ) {
			foreach ( get_posts( array( 'post_type' => 'bd_form', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $form ) {
				$out[] = array( (int) $form->ID, get_the_title( $form ) );
			}
		}
		return $out;
	}

	/**
	 * The forms list again, for when a form was made in another tab while building.
	 */
	public static function ajax_forms() {
		self::request_post();
		wp_send_json_success( self::forms() );
	}

	/**
	 * The canvas: the page itself, drawn for editing.
	 */
	public static function start_editing() {
		if ( ! isset( $_GET['bdpb_edit'] ) || ! is_page() ) {
			return;
		}
		$post_id = get_queried_object_id();
		if ( ! current_user_can( 'edit_post', $post_id ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['bdpb_edit'] ) ), 'bdpb_' . $post_id ) ) {
			return;
		}
		self::$editing = true;
		add_filter( 'show_admin_bar', '__return_false' );
	}

	public static function editing_template( $template ) {
		if ( self::$editing ) {
			$built = locate_template( BDC_BUILDER_TEMPLATE );
			return $built ? $built : $template;
		}
		return $template;
	}

	public static function front_assets() {
		if ( ! is_page() || ! ( self::$editing || bdc_is_built_page( get_queried_object_id() ) ) ) {
			return;
		}
		wp_enqueue_style( 'bdc-builder', get_template_directory_uri() . '/assets/css/builder.css', array( 'bdc-main' ), BDC_VERSION );
		if ( self::$editing ) {
			// On the canvas: no scroll animations or photo viewer; outlines and placeholders instead.
			wp_dequeue_script( 'bdc-main' );
			wp_enqueue_style( 'bdc-builder-edit', get_template_directory_uri() . '/assets/css/builder-edit.css', array( 'bdc-builder' ), BDC_VERSION );
		}
	}

	/* ---- Requests from the builder ---------------------------------------- */

	/**
	 * The page being changed by a builder request, after checking who is asking.
	 */
	private static function request_post() {
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		check_ajax_referer( 'bdpb_' . $post_id, 'nonce' );
		if ( 'page' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to change this page.', 'bdconf' ) ), 403 );
		}
		return get_post( $post_id );
	}

	private static function posted_json( $key ) {
		$json = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- decoded and cleaned field by field; nonce checked in request_post().
		$data = json_decode( (string) $json, true );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Draw one section (or the header) with unsaved values, to swap into the canvas.
	 */
	public static function ajax_render() {
		$post    = self::request_post();
		$section = self::posted_json( 'section' );
		$details = self::posted_json( 'page' );

		self::$editing = true;
		self::$draft   = array(
			'title'   => isset( $details['title'] ) ? sanitize_text_field( $details['title'] ) : '',
			'excerpt' => isset( $details['excerpt'] ) ? sanitize_textarea_field( $details['excerpt'] ) : '',
			'image'   => isset( $details['image'] ) ? absint( $details['image'] ) : 0,
		);
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $post );

		ob_start();
		if ( isset( $section['type'] ) && 'header' === $section['type'] ) {
			$clean = bdc_builder_clean( array( 'header' => isset( $section['data'] ) ? $section['data'] : array() ) );
			get_template_part( 'template-parts/builder/header', null, array( 'header' => $clean['header'] ) );
		} else {
			$clean = bdc_builder_clean( array( 'sections' => array( $section ) ) );
			if ( $clean['sections'] ) {
				bdc_pb_section( $clean['sections'][0] );
			}
		}
		wp_send_json_success( array( 'html' => ob_get_clean() ) );
	}

	/**
	 * Save the page: details, header and sections, and optionally publish or unpublish.
	 */
	public static function ajax_save() {
		$post    = self::request_post();
		$post_id = $post->ID;
		$data    = self::posted_json( 'state' );
		$details = isset( $data['page'] ) && is_array( $data['page'] ) ? $data['page'] : array();
		$do      = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : 'save'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in request_post().
		$update  = array(
			'ID'           => $post_id,
			'post_title'   => isset( $details['title'] ) ? sanitize_text_field( $details['title'] ) : $post->post_title,
			'post_excerpt' => isset( $details['excerpt'] ) ? sanitize_textarea_field( $details['excerpt'] ) : '',
			'post_parent'  => isset( $details['parent'] ) ? absint( $details['parent'] ) : 0,
			'post_name'    => isset( $details['slug'] ) ? sanitize_title( $details['slug'] ) : $post->post_name,
		);
		if ( $update['post_parent'] === $post_id || ( $update['post_parent'] && 'page' !== get_post_type( $update['post_parent'] ) ) ) {
			$update['post_parent'] = 0;
		}
		if ( 'publish' === $do ) {
			if ( ! current_user_can( 'publish_pages' ) ) {
				wp_send_json_error( array( 'message' => __( 'You are not allowed to publish pages.', 'bdconf' ) ), 403 );
			}
			$update['post_status'] = 'publish';
		} elseif ( 'draft' === $do ) {
			$update['post_status'] = 'draft';
		}
		$result = wp_update_post( wp_slash( $update ), true );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		$image = isset( $details['image'] ) ? absint( $details['image'] ) : 0;
		if ( $image && wp_attachment_is_image( $image ) ) {
			set_post_thumbnail( $post_id, $image );
		} else {
			delete_post_thumbnail( $post_id );
		}
		if ( ! empty( $details['canvas'] ) ) {
			update_post_meta( $post_id, BDC_CANVAS_META, 1 );
		} else {
			delete_post_meta( $post_id, BDC_CANVAS_META );
		}
		self::store( $post_id, $data );

		$post = get_post( $post_id );
		wp_send_json_success(
			array(
				'status' => $post->post_status,
				'label'  => get_post_status_object( $post->post_status )->label,
				'slug'   => $post->post_name,
				'url'    => get_permalink( $post ),
			)
		);
	}

	/**
	 * Start a page from a layout, or move an existing page into the builder.
	 */
	public static function create() {
		check_admin_referer( 'bdc_builder_new' );
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to make pages.', 'bdconf' ), 403 );
		}
		$existing = isset( $_POST['existing'] ) ? absint( $_POST['existing'] ) : 0;
		if ( $existing ) {
			if ( 'page' !== get_post_type( $existing ) || ! current_user_can( 'edit_post', $existing ) ) {
				wp_die( esc_html__( 'You are not allowed to change that page.', 'bdconf' ), 403 );
			}
			if ( ! bdc_is_built_page( $existing ) ) {
				// Keep what the page already says, in a section of its own.
				$sections = '' !== trim( get_post_field( 'post_content', $existing ) ) ? array( bdc_builder_new_section( 'content' ) ) : array( bdc_builder_new_section( 'text' ) );
				self::store(
					$existing,
					array(
						'header'   => array( 'style' => has_post_thumbnail( $existing ) ? 'photo' : 'dark' ),
						'sections' => $sections,
					)
				);
			}
			wp_safe_redirect( self::url( $existing ) );
			exit;
		}

		$layouts = bdc_builder_layouts();
		$layout  = isset( $_POST['layout'] ) ? sanitize_key( wp_unslash( $_POST['layout'] ) ) : 'blank';
		$layout  = isset( $layouts[ $layout ] ) ? $layouts[ $layout ] : $layouts['blank'];
		$title   = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$id      = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'draft',
				'post_title'  => '' !== $title ? $title : __( 'New page', 'bdconf' ),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}
		self::store(
			$id,
			array(
				'header'   => array( 'style' => $layout['header'] ),
				'sections' => array_map( 'bdc_builder_new_section', $layout['sections'] ),
			)
		);
		wp_safe_redirect( self::url( $id, array( 'open' => 'header' ) ) );
		exit;
	}

	private static function store( $post_id, $raw ) {
		update_post_meta( $post_id, BDC_BUILDER_META, wp_slash( bdc_builder_clean( $raw ) ) );
		update_post_meta( $post_id, '_wp_page_template', BDC_BUILDER_TEMPLATE );
	}

	public static function render() {
		$post = self::current_post();
		if ( $post ) {
			self::render_builder( $post );
		} else {
			self::render_start();
		}
	}


	/**
	 * Without a page: start a new one from a layout, or pick an existing page.
	 */
	private static function render_start() {
		$built = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts' => -1,
				'meta_key'    => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => BDC_BUILDER_TEMPLATE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'orderby'     => 'modified',
				'order'       => 'DESC',
			)
		);
		$others = get_pages(
			array(
				'post_status' => 'publish,draft',
				'sort_column' => 'post_title',
				'exclude'     => array_merge( wp_list_pluck( $built, 'ID' ), array( (int) get_option( 'page_on_front' ) ) ),
			)
		);
		$layout_icons = array(
			'blank'   => 'text',
			'landing' => 'megaphone',
			'about'   => 'people',
			'series'  => 'calendar',
		);
		?>
		<div class="bdh bdpb-start">
			<header class="bdh-bar">
				<div class="bdh-bar__heading">
					<span class="bdh-bar__kicker"><?php esc_html_e( 'Pages', 'bdconf' ); ?></span>
					<h1><?php esc_html_e( 'Page builder', 'bdconf' ); ?></h1>
				</div>
			</header>

			<div class="bdpb-start__grid">
				<form class="bdh-card bdpb-new" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="bdc_builder_new">
					<?php wp_nonce_field( 'bdc_builder_new' ); ?>
					<header class="bdh-card__head"><span class="bdh-card__num">01</span><div><h2><?php esc_html_e( 'Start a new page', 'bdconf' ); ?></h2><p><?php esc_html_e( 'Pick a starting layout. Every section can be changed, moved or removed afterwards.', 'bdconf' ); ?></p></div></header>
					<div class="bdh-field">
						<label for="bdpb-title"><?php esc_html_e( 'Page name', 'bdconf' ); ?></label>
						<input type="text" id="bdpb-title" name="title" placeholder="<?php esc_attr_e( 'e.g. Sponsorship packages', 'bdconf' ); ?>" required>
					</div>
					<div class="bdpb-layouts" role="radiogroup" aria-label="<?php esc_attr_e( 'Starting layout', 'bdconf' ); ?>">
						<?php foreach ( bdc_builder_layouts() as $key => $layout ) : ?>
							<label class="bdpb-layout">
								<input type="radio" name="layout" value="<?php echo esc_attr( $key ); ?>" <?php checked( 'blank', $key ); ?>>
								<span class="bdpb-layout__icon"><?php echo self::icon( $layout_icons[ $key ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<strong><?php echo esc_html( $layout['label'] ); ?></strong>
								<small><?php echo esc_html( $layout['desc'] ); ?></small>
							</label>
						<?php endforeach; ?>
					</div>
					<button type="submit" class="bdh-btn bdh-btn--primary"><?php esc_html_e( 'Create page and start building', 'bdconf' ); ?></button>
				</form>

				<div>
					<section class="bdh-card">
						<header class="bdh-card__head"><span class="bdh-card__num">02</span><div><h2><?php esc_html_e( 'Pages made here', 'bdconf' ); ?></h2><p><?php esc_html_e( 'Pick one to keep building.', 'bdconf' ); ?></p></div></header>
						<?php if ( $built ) : ?>
							<ul class="bdpb-pages">
								<?php foreach ( $built as $page ) : ?>
									<li>
										<a href="<?php echo esc_url( self::url( $page->ID ) ); ?>">
											<strong><?php echo esc_html( get_the_title( $page ) ? get_the_title( $page ) : __( '(no title)', 'bdconf' ) ); ?></strong>
											<small>
												<?php
												echo esc_html(
													sprintf(
														/* translators: 1: status, 2: time since last change */
														__( '%1$s · changed %2$s ago', 'bdconf' ),
														get_post_status_object( $page->post_status )->label,
														human_time_diff( get_post_modified_time( 'U', true, $page ), time() )
													)
												);
												?>
											</small>
										</a>
										<?php if ( 'publish' === $page->post_status ) : ?>
											<a class="bdh-link" href="<?php echo esc_url( get_permalink( $page ) ); ?>" target="_blank"><?php esc_html_e( 'View ↗', 'bdconf' ); ?></a>
										<?php endif; ?>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php else : ?>
							<p class="bdh-muted"><?php esc_html_e( 'None yet. Your first one will show up here.', 'bdconf' ); ?></p>
						<?php endif; ?>
					</section>

					<form class="bdh-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="bdc_builder_new">
						<?php wp_nonce_field( 'bdc_builder_new' ); ?>
						<header class="bdh-card__head"><span class="bdh-card__num">03</span><div><h2><?php esc_html_e( 'Rebuild an existing page', 'bdconf' ); ?></h2><p><?php esc_html_e( 'Its current content is kept as a section, so you can add new sections around it.', 'bdconf' ); ?></p></div></header>
						<div class="bdh-field">
							<label for="bdpb-existing"><?php esc_html_e( 'Page', 'bdconf' ); ?></label>
							<select id="bdpb-existing" name="existing" required>
								<option value=""><?php esc_html_e( 'Choose a page', 'bdconf' ); ?></option>
								<?php foreach ( $others as $page ) : ?>
									<option value="<?php echo (int) $page->ID; ?>"><?php echo esc_html( get_the_title( $page ) ? get_the_title( $page ) : __( '(no title)', 'bdconf' ) ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<button type="submit" class="bdh-btn bdh-btn--soft"><?php esc_html_e( 'Open in the page builder', 'bdconf' ); ?></button>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * The builder: a side panel and the page itself as a canvas.
	 */
	private static function render_builder( $post ) {
		?>
		<div class="bdh bdpbx" data-bdpbx>
			<aside class="bdpbx-panel" aria-label="<?php esc_attr_e( 'Page builder', 'bdconf' ); ?>">
				<header class="bdpbx-top">
					<a class="bdpbx-back" href="<?php echo esc_url( self::url() ); ?>" title="<?php esc_attr_e( 'Back to the page builder', 'bdconf' ); ?>"><?php echo self::icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<div class="bdpbx-top__name">
						<span><?php esc_html_e( 'Page builder', 'bdconf' ); ?></span>
						<strong data-bdpbx-title><?php echo esc_html( $post->post_title ? $post->post_title : __( '(no title)', 'bdconf' ) ); ?></strong>
					</div>
					<span class="bdpbx-pill" data-bdpbx-status data-status="<?php echo esc_attr( $post->post_status ); ?>"><?php echo esc_html( get_post_status_object( $post->post_status )->label ); ?></span>
				</header>
				<nav class="bdpbx-tabs" role="tablist">
					<button type="button" role="tab" data-bdpbx-tab="add"><?php echo self::icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Add', 'bdconf' ); ?></button>
					<button type="button" role="tab" data-bdpbx-tab="layers"><?php echo self::icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Layers', 'bdconf' ); ?></button>
					<button type="button" role="tab" data-bdpbx-tab="page"><?php echo self::icon( 'settings' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Page', 'bdconf' ); ?></button>
				</nav>
				<div class="bdpbx-body" data-bdpbx-body></div>
				<footer class="bdpbx-foot">
					<p class="bdpbx-note" data-bdpbx-note aria-live="polite"></p>
					<div class="bdpbx-foot__buttons">
						<a class="bdh-btn bdh-btn--ghost" href="<?php echo esc_url( get_permalink( $post ) ); ?>" target="_blank" data-bdpbx-view><?php esc_html_e( 'View ↗', 'bdconf' ); ?></a>
						<button type="button" class="bdh-btn bdh-btn--ghost" data-bdpbx-save="save"><?php esc_html_e( 'Save draft', 'bdconf' ); ?></button>
						<button type="button" class="bdh-btn bdh-btn--primary" data-bdpbx-save="publish"><?php esc_html_e( 'Publish', 'bdconf' ); ?></button>
					</div>
				</footer>
			</aside>

			<main class="bdpbx-canvas">
				<div class="bdpbx-canvas__bar">
					<p><?php esc_html_e( 'Click words to type over them. Click a section to see its settings.', 'bdconf' ); ?></p>
					<div class="bdh-device" role="radiogroup" aria-label="<?php esc_attr_e( 'Screen size', 'bdconf' ); ?>">
						<button type="button" class="is-active" data-bdpbx-device="desktop" aria-pressed="true" title="<?php esc_attr_e( 'Desktop', 'bdconf' ); ?>"><?php echo self::icon( 'desktop' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
						<button type="button" data-bdpbx-device="tablet" aria-pressed="false" title="<?php esc_attr_e( 'Tablet', 'bdconf' ); ?>"><?php echo self::icon( 'tablet' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
						<button type="button" data-bdpbx-device="mobile" aria-pressed="false" title="<?php esc_attr_e( 'Mobile', 'bdconf' ); ?>"><?php echo self::icon( 'mobile' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
					</div>
				</div>
				<div class="bdpbx-stage" data-bdpbx-stage>
					<iframe src="<?php echo esc_url( self::canvas_url( $post ) ); ?>" title="<?php esc_attr_e( 'The page, ready to edit', 'bdconf' ); ?>" data-bdpbx-frame></iframe>
					<div class="bdpbx-loading" data-bdpbx-loading><span></span><?php esc_html_e( 'Opening the page…', 'bdconf' ); ?></div>
				</div>
			</main>
		</div>
		<?php
	}

	public static function icon( $name ) {
		$paths = array(
			'hero'      => '<rect x="3" y="4" width="18" height="16" rx="2.5"/><path d="M7 9h7M7 13h10M7 17h4"/>',
			'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
			'text'      => '<path d="M4 6h16M4 10h16M4 14h10M4 18h12"/>',
			'media'     => '<rect x="3" y="5" width="8" height="14" rx="2"/><path d="M14 8h7M14 12h7M14 16h4"/>',
			'cards'     => '<rect x="3" y="4" width="5" height="16" rx="1.5"/><rect x="9.5" y="4" width="5" height="16" rx="1.5"/><rect x="16" y="4" width="5" height="16" rx="1.5"/>',
			'stats'     => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
			'megaphone' => '<path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1zM15 8a5 5 0 0 1 0 8M18 5a9 9 0 0 1 0 14"/>',
			'faq'       => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14M12 17.5v.01"/>',
			'image'     => '<rect x="3" y="4" width="18" height="16" rx="2.5"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
			'logos'     => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
			'people'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6.5 6.5 0 0 1 3.5 6"/>',
			'calendar'  => '<rect x="3" y="4.5" width="18" height="16" rx="2.5"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/>',
			'quote'     => '<path d="M10 8H6a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h3v1a3 3 0 0 1-3 3M20 8h-4a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h3v1a3 3 0 0 1-3 3"/>',
			'video'     => '<rect x="2.5" y="5" width="19" height="14" rx="3"/><path d="M10 9l5 3-5 3z"/>',
			'form'      => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h4"/>',
			'code'      => '<path d="M8 7l-5 5 5 5M16 7l5 5-5 5M13.5 4l-3 16"/>',
			'blocks'    => '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="8" rx="1.5"/><rect x="3" y="13" width="18" height="8" rx="1.5"/>',
			'drag'      => '<circle cx="9" cy="6" r="1.2"/><circle cx="15" cy="6" r="1.2"/><circle cx="9" cy="12" r="1.2"/><circle cx="15" cy="12" r="1.2"/><circle cx="9" cy="18" r="1.2"/><circle cx="15" cy="18" r="1.2"/>',
			'lock'      => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
			'plus'      => '<path d="M12 5v14M5 12h14"/>',
			'copy'      => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
			'trash'     => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
			'layers'    => '<path d="M12 3l9 5-9 5-9-5 9-5z"/><path d="M3 13l9 5 9-5"/>',
			'back'      => '<path d="M15 6l-6 6 6 6"/>',
			'eye'       => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
			'eyeoff'    => '<path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.2 6.2A17 17 0 0 0 2 12s3.5 7 10 7a9.6 9.6 0 0 0 4.8-1.3M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
			'desktop'   => '<rect x="2.5" y="4" width="19" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>',
			'tablet'    => '<rect x="5" y="2.5" width="14" height="19" rx="2.5"/><path d="M11 18h2"/>',
			'mobile'    => '<rect x="7" y="2.5" width="10" height="19" rx="2.5"/><path d="M11 18h2"/>',
			'up'        => '<path d="M6 15l6-6 6 6"/>',
			'down'      => '<path d="M6 9l6 6 6-6"/>',
		);
		return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[ $name ] . '</svg>';
	}
}

BDC_Page_Builder::init();
