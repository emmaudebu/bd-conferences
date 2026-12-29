<?php
/**
 * "Home page" admin screen: every home page section (order, visibility and content)
 * with a live preview of the real page.
 *
 * Values are stored as theme mods (bdc_*) and read on the front end with bdc_mod().
 */

defined( 'ABSPATH' ) || exit;

/**
 * The event shown in the hero card, or 0 for none.
 */
function bdc_hero_event_id() {
	if ( ! bdc_events_active() ) {
		return 0;
	}
	$mode = bdc_mod( 'hero_event_mode' );
	if ( 'hide' === $mode ) {
		return 0;
	}
	if ( 'pick' === $mode ) {
		$id = (int) bdc_mod( 'hero_event_id' );
		if ( $id && 'bd_event' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
			return $id;
		}
	}
	return bde_next_event_id();
}

/**
 * Sections under the hero, with their labels, in the saved order.
 *
 * @return array<string, array{label:string, desc:string, icon:string, toggle:string}>
 */
function bdc_home_sections() {
	$all = array(
		'ticker'     => array( __( 'Ticker', 'bdconf' ), __( 'Scrolling band of event names', 'bdconf' ), 'ticker', 'hero_ticker' ),
		'stats'      => array( __( 'Numbers', 'bdconf' ), __( 'Events, cities and delegates', 'bdconf' ), 'stats', 'stats_show' ),
		'featured'   => array( __( 'Featured events', 'bdconf' ), __( 'Four big tiles for top events', 'bdconf' ), 'spark', 'featured_show' ),
		'events'     => array( __( 'Upcoming events', 'bdconf' ), __( 'Event cards and type filters', 'bdconf' ), 'calendar', 'events_show' ),
		'banner'     => array( __( 'Feature banner', 'bdconf' ), __( 'Big photo banner with a button', 'bdconf' ), 'image', 'banner_show' ),
		'formats'    => array( __( 'What we convene', 'bdconf' ), __( 'Numbered list of event formats', 'bdconf' ), 'list', 'formats_show' ),
		'speakers'   => array( __( 'Speakers', 'bdconf' ), __( 'Previous speakers grid', 'bdconf' ), 'mic', 'speakers_show' ),
		'highlights' => array( __( 'Highlights', 'bdconf' ), __( 'Carousel of past events', 'bdconf' ), 'star', 'highlights_show' ),
		'partners'   => array( __( 'Partners', 'bdconf' ), __( 'Logo wall', 'bdconf' ), 'logos', 'partners_show' ),
		'cta'        => array( __( 'Call to action', 'bdconf' ), __( 'Partner with us, photo and buttons', 'bdconf' ), 'megaphone', 'cta_show' ),
	);
	$order = array_values( array_intersect( array_filter( array_map( 'trim', explode( ',', (string) bdc_mod( 'home_order' ) ) ) ), array_keys( $all ) ) );
	// Keep the saved order; a section added since goes in after the one it normally follows.
	$keys     = array_values( array_unique( $order ) );
	$previous = null;
	foreach ( array_keys( $all ) as $key ) {
		if ( ! in_array( $key, $keys, true ) ) {
			$at = null === $previous ? 0 : array_search( $previous, $keys, true ) + 1;
			array_splice( $keys, $at, 0, array( $key ) );
		}
		$previous = $key;
	}
	$out  = array();
	foreach ( $keys as $key ) {
		$out[ $key ] = array(
			'label'  => $all[ $key ][0],
			'desc'   => $all[ $key ][1],
			'icon'   => $all[ $key ][2],
			'toggle' => $all[ $key ][3],
		);
	}
	return $out;
}

/**
 * True while the Home page screen is drawing its live preview.
 */
function bdc_is_home_preview() {
	return BDC_Home_Settings::$previewing;
}

class BDC_Home_Settings {

	const SLUG = 'bdc-hero';

	/** @var bool */
	public static $previewing = false;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_bdc_save_hero', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'template_redirect', array( __CLASS__, 'start_preview' ), 0 );
	}

	private static function is_screen() {
		return is_admin() && isset( $_GET['page'] ) && self::SLUG === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	public static function menu() {
		add_menu_page(
			__( 'Home page', 'bdconf' ),
			__( 'Home page', 'bdconf' ),
			'edit_theme_options',
			self::SLUG,
			array( __CLASS__, 'render' ),
			'dashicons-admin-home',
			3
		);
	}

	public static function body_class( $classes ) {
		return self::is_screen() ? $classes . ' bdh-screen' : $classes;
	}

	public static function assets() {
		if ( ! self::is_screen() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'bdh-fonts', 'https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,400..800&family=Big+Shoulders:opsz,wght@10..72,700..900&display=swap', array(), null );
		wp_enqueue_style( 'bdh', get_template_directory_uri() . '/assets/css/hero-admin.css', array(), BDC_VERSION );
		wp_enqueue_script( 'bdh', get_template_directory_uri() . '/assets/js/hero-admin.js', array( 'jquery' ), BDC_VERSION, true );
		wp_localize_script(
			'bdh',
			'bdhData',
			array(
				'previewUrl'   => home_url( '/' ),
				'previewNonce' => wp_create_nonce( 'bdc_home_preview' ),
				'chooseImage'  => __( 'Choose a photo', 'bdconf' ),
				'useImage'     => __( 'Use this photo', 'bdconf' ),
				'chooseVideo'  => __( 'Choose a video', 'bdconf' ),
				'useVideo'     => __( 'Use this video', 'bdconf' ),
				'chooseLogos'  => __( 'Add partner logos', 'bdconf' ),
				'useLogos'     => __( 'Add to the logo wall', 'bdconf' ),
				'unsaved'      => __( 'You have unsaved changes.', 'bdconf' ),
				'remove'       => __( 'Remove', 'bdconf' ),
				'shown'        => __( 'Shown on the home page', 'bdconf' ),
				'hidden'       => __( 'Hidden · click to show', 'bdconf' ),
			)
		);
	}

	/* ---- Fields --------------------------------------------------------- */

	/**
	 * Every setting on the screen and how to clean it.
	 * Types: text, textarea, url, bool, image, ids, color, int:min:max, pick:a|b|c.
	 */
	private static function schema() {
		$schema = array(
			'home_order'            => 'order',
			'hero_kicker'           => 'text',
			'hero_title'            => 'text',
			'hero_highlight'        => 'text',
			'hero_text'             => 'textarea',
			'hero_btn1_label'       => 'text',
			'hero_btn1_url'         => 'url',
			'hero_btn2_label'       => 'text',
			'partner_url'           => 'url',
			'hero_event_mode'       => 'pick:auto|pick|hide',
			'hero_event_id'         => 'int:0:999999999',
			'hero_countdown'        => 'bool',
			'hero_ticket_btn'       => 'text',
			'hero_title_size'       => 'int:48:160',
			'hero_text_size'        => 'int:14:24',
			'hero_accent'           => 'pick:red|white|gold',
			'hero_overlay'          => 'int:0:100',
			'hero_height'           => 'pick:standard|compact|tall',
			'hero_image'            => 'image',
			'hero_video'            => 'image',
			'hero_video_on'         => 'bool',
			'hero_overlay_color'    => 'color',
			'ticker_label'          => 'text',
			'ticker_speed'          => 'pick:normal|slow|fast',
			'stat1_label'           => 'text',
			'stat1_desc'            => 'text',
			'stat2_label'           => 'text',
			'stat2_desc'            => 'text',
			'stat3_label'           => 'text',
			'stat3_desc'            => 'text',
			'delegates'             => 'text',
			'delegates_label'       => 'text',
			'delegates_desc'        => 'text',
			'events_kicker'         => 'text',
			'events_title'          => 'text',
			'events_link_label'     => 'text',
			'events_columns'        => 'pick:3|2|4',
			'events_rows'           => 'int:1:4',
			'events_style'          => 'pick:soon|mixed|card',
			'events_filters'        => 'bool',
			'featured_kicker'       => 'text',
			'featured_title'        => 'text',
			'featured_text'         => 'textarea',
			'featured_mode'         => 'pick:auto|pick',
			'featured_event1'       => 'int:0:999999999',
			'featured_event2'       => 'int:0:999999999',
			'featured_event3'       => 'int:0:999999999',
			'featured_event4'       => 'int:0:999999999',
			'featured_cta'          => 'text',
			'banner_image'          => 'image',
			'banner_eyebrow'        => 'text',
			'banner_title'          => 'text',
			'banner_text'           => 'textarea',
			'banner_button'         => 'text',
			'banner_url'            => 'url',
			'banner_new_tab'        => 'bool',
			'formats_kicker'        => 'text',
			'formats_title'         => 'text',
			'formats_text'          => 'textarea',
			'speakers_kicker'       => 'text',
			'speakers_title'        => 'text',
			'speakers_text'         => 'textarea',
			'speakers_count'        => 'int:4:12',
			'highlights_kicker'     => 'text',
			'highlights_title'      => 'text',
			'highlights_link_label' => 'text',
			'highlights_count'      => 'int:3:12',
			'partners_title'        => 'text',
			'partner_logos'         => 'ids',
			'cta_image'             => 'image',
			'cta_kicker'            => 'text',
			'cta_title'             => 'text',
			'cta_text'              => 'textarea',
			'cta_point1'            => 'text',
			'cta_point2'            => 'text',
			'cta_point3'            => 'text',
			'cta_btn1_label'        => 'text',
			'cta_btn1_url'          => 'url',
			'cta_btn2_label'        => 'text',
			'cta_btn2_url'          => 'url',
			'cta_stat_value'        => 'text',
			'cta_stat_label'        => 'text',
			'newsletter_form'       => 'int:0:999999',
			'newsletter_title'      => 'text',
			'newsletter_text'       => 'text',
		);
		for ( $i = 1; $i <= 6; $i++ ) {
			$schema[ "format{$i}_title" ] = 'text';
			$schema[ "format{$i}_text" ]  = 'text';
		}
		foreach ( bdc_home_sections() as $section ) {
			$schema[ $section['toggle'] ] = 'bool';
		}
		return $schema;
	}

	/**
	 * Clean posted values against the schema.
	 *
	 * @return array<string, mixed> Setting key (without the bdc_ prefix) => value.
	 */
	private static function sanitize( array $in ) {
		$out = array();
		foreach ( self::schema() as $key => $type ) {
			$raw  = isset( $in[ $key ] ) ? $in[ $key ] : '';
			$raw  = is_array( $raw ) ? '' : (string) $raw;
			$rule = explode( ':', $type, 2 );
			switch ( $rule[0] ) {
				case 'textarea':
					$out[ $key ] = sanitize_textarea_field( $raw );
					break;
				case 'url':
					$out[ $key ] = esc_url_raw( $raw );
					break;
				case 'bool':
					$out[ $key ] = '' !== $raw;
					break;
				case 'image':
					$out[ $key ] = absint( $raw );
					break;
				case 'color':
					$out[ $key ] = sanitize_hex_color( $raw ) ? sanitize_hex_color( $raw ) : '#0b0d12';
					break;
				case 'ids':
					$out[ $key ] = implode( ',', array_filter( array_map( 'absint', explode( ',', $raw ) ) ) );
					break;
				case 'order':
					$known       = array_keys( bdc_home_sections() );
					$out[ $key ] = implode( ',', array_values( array_intersect( array_map( 'trim', explode( ',', $raw ) ), $known ) ) );
					break;
				case 'int':
					list( $min, $max ) = array_map( 'intval', explode( ':', $rule[1] ) );
					$out[ $key ]       = max( $min, min( $max, (int) $raw ) );
					break;
				case 'pick':
					$allowed     = explode( '|', $rule[1] );
					$out[ $key ] = in_array( $raw, $allowed, true ) ? $raw : $allowed[0];
					break;
				default:
					$out[ $key ] = sanitize_text_field( $raw );
			}
		}
		return $out;
	}

	/* ---- Saving and previewing ----------------------------------------- */

	public static function save() {
		check_admin_referer( 'bdc_save_hero' );
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change the home page.', 'bdconf' ), 403 );
		}
		foreach ( self::sanitize( wp_unslash( $_POST ) ) as $key => $value ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised against the schema.
			set_theme_mod( 'bdc_' . $key, $value );
		}
		$section = isset( $_POST['bdh_section'] ) ? sanitize_key( wp_unslash( $_POST['bdh_section'] ) ) : '';
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '&saved=1' . ( $section ? '&section=' . $section : '' ) ) );
		exit;
	}

	/**
	 * The preview frame posts the unsaved form to the home page; show it with those values.
	 */
	public static function start_preview() {
		if ( empty( $_POST['bdc_preview'] ) || ! is_front_page() || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		if ( ! isset( $_POST['bdc_preview_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bdc_preview_nonce'] ) ), 'bdc_home_preview' ) ) {
			return;
		}
		self::$previewing = true;
		foreach ( self::sanitize( wp_unslash( $_POST ) ) as $key => $value ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised against the schema.
			add_filter(
				'theme_mod_bdc_' . $key,
				function () use ( $value ) {
					return $value;
				}
			);
		}
		add_filter( 'show_admin_bar', '__return_false' );
		add_action(
			'wp_head',
			function () {
				echo '<style>.has-reveal .reveal{opacity:1!important;transform:none!important;transition:none!important}</style>';
			}
		);
	}

	private static function field( $key, $label, $hint = '', $type = 'text' ) {
		$value = bdc_mod( $key );
		?>
		<div class="bdh-field">
			<label for="bdh-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?><?php echo $hint ? ' <span>' . esc_html( $hint ) . '</span>' : ''; ?></label>
			<?php if ( 'textarea' === $type ) : ?>
				<textarea id="bdh-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" rows="3" data-bdh="<?php echo esc_attr( $key ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
			<?php else : ?>
				<input type="<?php echo esc_attr( $type ); ?>" id="bdh-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>" data-bdh="<?php echo esc_attr( $key ); ?>">
			<?php endif; ?>
		</div>
		<?php
	}

	private static function segmented( $key, $options ) {
		$current = bdc_mod( $key );
		echo '<div class="bdh-seg" role="radiogroup">';
		foreach ( $options as $value => $label ) {
			printf(
				'<label class="%4$s"><input type="radio" name="%1$s" value="%2$s" data-bdh="%1$s" %5$s>%3$s</label>',
				esc_attr( $key ),
				esc_attr( $value ),
				esc_html( $label ),
				(string) $current === (string) $value ? 'is-active' : '',
				checked( (string) $current, (string) $value, false )
			);
		}
		echo '</div>';
	}

	private static function slider( $key, $label, $min, $max, $unit ) {
		$value = (int) bdc_mod( $key );
		?>
		<div class="bdh-field">
			<label for="bdh-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?> <output data-bdh-out="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $value . $unit ); ?></output></label>
			<input type="range" class="bdh-range" id="bdh-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" min="<?php echo (int) $min; ?>" max="<?php echo (int) $max; ?>" value="<?php echo (int) $value; ?>" data-bdh="<?php echo esc_attr( $key ); ?>" data-unit="<?php echo esc_attr( $unit ); ?>">
		</div>
		<?php
	}

	private static function color( $key, $label, $hint = '' ) {
		$value = (string) bdc_mod( $key );
		?>
		<div class="bdh-field">
			<label for="bdh-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?><?php echo $hint ? ' <span>' . esc_html( $hint ) . '</span>' : ''; ?></label>
			<span class="bdh-color">
				<input type="color" id="bdh-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>" data-bdh="<?php echo esc_attr( $key ); ?>">
				<output data-bdh-out="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $value ); ?></output>
			</span>
		</div>
		<?php
	}

	private static function toggle( $key, $label, $hint ) {
		?>
		<label class="bdh-switch">
			<input type="checkbox" name="<?php echo esc_attr( $key ); ?>" value="1" data-bdh="<?php echo esc_attr( $key ); ?>" <?php checked( (bool) bdc_mod( $key ) ); ?>>
			<span class="bdh-switch__track" aria-hidden="true"></span>
			<span class="bdh-switch__text"><strong><?php echo esc_html( $label ); ?></strong><small><?php echo esc_html( $hint ); ?></small></span>
		</label>
		<?php
	}

	private static function image( $key, $label, $hint = '', $kind = 'image' ) {
		$id   = (int) bdc_mod( $key );
		$url  = $id && 'image' === $kind ? wp_get_attachment_image_url( $id, 'large' ) : '';
		$file = $id && 'video' === $kind && wp_attachment_is( 'video', $id ) ? wp_basename( (string) get_attached_file( $id ) ) : '';
		$id   = $url || $file ? $id : 0;
		?>
		<div class="bdh-field" data-bdh-image="<?php echo esc_attr( $kind ); ?>">
			<span class="bdh-label"><?php echo esc_html( $label ); ?><?php echo $hint ? ' <span>' . esc_html( $hint ) . '</span>' : ''; ?></span>
			<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo (int) $id; ?>" data-bdh="<?php echo esc_attr( $key ); ?>">
			<div class="bdh-photo">
				<button type="button" class="bdh-photo__thumb<?php echo $file ? ' has-file' : ''; ?>" data-bdh-choose style="<?php echo $url ? 'background-image:url(' . esc_url( $url ) . ')' : ''; ?>">
					<span data-bdh-empty><?php echo esc_html( 'video' === $kind ? __( 'Choose video', 'bdconf' ) : __( 'Choose photo', 'bdconf' ) ); ?></span>
					<?php if ( 'video' === $kind ) : ?>
						<b data-bdh-file><?php echo esc_html( $file ); ?></b>
					<?php endif; ?>
				</button>
				<div class="bdh-photo__actions">
					<button type="button" class="bdh-btn bdh-btn--soft" data-bdh-choose><?php esc_html_e( 'Change', 'bdconf' ); ?></button>
					<button type="button" class="bdh-link" data-bdh-remove><?php esc_html_e( 'Remove', 'bdconf' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}

	private static function card( $num, $title, $text ) {
		printf(
			'<header class="bdh-card__head"><span class="bdh-card__num">%1$s</span><div><h2>%2$s</h2><p>%3$s</p></div></header>',
			esc_html( $num ),
			esc_html( $title ),
			esc_html( $text )
		);
	}

	private static function icon( $name ) {
		$paths = array(
			'hero'      => '<rect x="3" y="4" width="18" height="16" rx="2.5"/><path d="M7 9h7M7 13h10M7 17h4"/>',
			'ticker'    => '<path d="M3 12h18M3 8h4M17 16h4"/><circle cx="12" cy="12" r="2.5"/>',
			'stats'     => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
			'calendar'  => '<rect x="3" y="4.5" width="18" height="16" rx="2.5"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/>',
			'image'     => '<rect x="3" y="4" width="18" height="16" rx="2.5"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
			'list'      => '<path d="M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01"/>',
			'mic'       => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
			'star'      => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
			'logos'     => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
			'spark'     => '<path d="M12 3l2.2 5.8L20 11l-5.8 2.2L12 19l-2.2-5.8L4 11l5.8-2.2z"/>',
			'megaphone' => '<path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1zM15 8a5 5 0 0 1 0 8M18 5a9 9 0 0 1 0 14"/>',
			'drag'      => '<circle cx="9" cy="6" r="1.2"/><circle cx="15" cy="6" r="1.2"/><circle cx="9" cy="12" r="1.2"/><circle cx="15" cy="12" r="1.2"/><circle cx="9" cy="18" r="1.2"/><circle cx="15" cy="18" r="1.2"/>',
			'lock'      => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
		);
		return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[ $name ] . '</svg>';
	}

	/* ---- Screen -------------------------------------------------------- */

	public static function render() {
		$sections = bdc_home_sections();
		$current  = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : 'hero'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current  = 'hero' === $current || isset( $sections[ $current ] ) ? $current : 'hero';
		?>
		<div class="bdh">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-bdh-form>
				<input type="hidden" name="action" value="bdc_save_hero">
				<input type="hidden" name="bdh_section" value="<?php echo esc_attr( $current ); ?>" data-bdh-current>
				<input type="hidden" name="home_order" value="<?php echo esc_attr( implode( ',', array_keys( $sections ) ) ); ?>" data-bdh-order>
				<?php wp_nonce_field( 'bdc_save_hero' ); ?>

				<header class="bdh-bar">
					<div class="bdh-bar__heading">
						<span class="bdh-bar__kicker"><?php esc_html_e( 'Website', 'bdconf' ); ?></span>
						<h1><?php esc_html_e( 'Home page', 'bdconf' ); ?></h1>
					</div>
					<span class="bdh-bar__status" data-bdh-status hidden><?php esc_html_e( 'Unsaved changes', 'bdconf' ); ?></span>
					<div class="bdh-bar__actions">
						<a class="bdh-btn bdh-btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank"><?php esc_html_e( 'View home page ↗', 'bdconf' ); ?></a>
						<button type="submit" class="bdh-btn bdh-btn--primary"><?php esc_html_e( 'Save changes', 'bdconf' ); ?></button>
					</div>
				</header>

				<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
					<p class="bdh-saved"><?php esc_html_e( 'Saved. The home page has been updated.', 'bdconf' ); ?></p>
				<?php endif; ?>

				<div class="bdh-grid">
					<nav class="bdh-nav" aria-label="<?php esc_attr_e( 'Home page sections', 'bdconf' ); ?>">
						<p class="bdh-nav__title"><?php esc_html_e( 'Sections', 'bdconf' ); ?></p>
						<p class="bdh-nav__hint"><?php esc_html_e( 'Drag to reorder. Switch off to hide.', 'bdconf' ); ?></p>
						<ol class="bdh-sections" data-bdh-sections>
							<li class="bdh-sec is-fixed<?php echo 'hero' === $current ? ' is-current' : ''; ?>" data-key="hero">
								<span class="bdh-sec__drag is-locked" title="<?php esc_attr_e( 'Always first', 'bdconf' ); ?>"><?php echo self::icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<button type="button" class="bdh-sec__open" data-bdh-open="hero">
									<span class="bdh-sec__icon"><?php echo self::icon( 'hero' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									<span class="bdh-sec__text"><strong><?php esc_html_e( 'Hero', 'bdconf' ); ?></strong><small><?php esc_html_e( 'Headline, photo, featured event', 'bdconf' ); ?></small></span>
								</button>
							</li>
							<?php foreach ( $sections as $key => $section ) : ?>
								<li class="bdh-sec<?php echo $key === $current ? ' is-current' : ''; ?><?php echo bdc_mod( $section['toggle'] ) ? '' : ' is-off'; ?>" data-key="<?php echo esc_attr( $key ); ?>" draggable="true">
									<button type="button" class="bdh-sec__drag" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: section name */ __( 'Move %s. Use the up and down arrow keys.', 'bdconf' ), $section['label'] ) ); ?>" data-bdh-drag><?php echo self::icon( 'drag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
									<button type="button" class="bdh-sec__open" data-bdh-open="<?php echo esc_attr( $key ); ?>">
										<span class="bdh-sec__icon"><?php echo self::icon( $section['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
										<span class="bdh-sec__text"><strong><?php echo esc_html( $section['label'] ); ?></strong><small><?php echo esc_html( $section['desc'] ); ?></small></span>
									</button>
									<label class="bdh-mini" title="<?php esc_attr_e( 'Show on the home page', 'bdconf' ); ?>">
										<input type="checkbox" name="<?php echo esc_attr( $section['toggle'] ); ?>" value="1" data-bdh="<?php echo esc_attr( $section['toggle'] ); ?>" data-bdh-visible="<?php echo esc_attr( $key ); ?>" <?php checked( (bool) bdc_mod( $section['toggle'] ) ); ?>>
										<span aria-hidden="true"></span>
										<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: section name */ __( 'Show %s', 'bdconf' ), $section['label'] ) ); ?></span>
									</label>
								</li>
							<?php endforeach; ?>
						</ol>
					</nav>

					<div class="bdh-main">
						<?php
						self::panel_hero( $current );
						foreach ( $sections as $key => $section ) {
							self::panel_open( $key, $section, $current );
							call_user_func( array( __CLASS__, 'panel_' . $key ) );
							echo '</div>';
						}
						?>
					</div>

					<aside class="bdh-side">
						<div class="bdh-preview-card">
							<div class="bdh-preview-card__head">
								<span class="bdh-live"><span></span><?php esc_html_e( 'Live preview', 'bdconf' ); ?></span>
								<div class="bdh-device" role="radiogroup" aria-label="<?php esc_attr_e( 'Preview size', 'bdconf' ); ?>">
									<button type="button" class="is-active" data-bdh-device="desktop" aria-pressed="true"><?php esc_html_e( 'Desktop', 'bdconf' ); ?></button>
									<button type="button" data-bdh-device="mobile" aria-pressed="false"><?php esc_html_e( 'Mobile', 'bdconf' ); ?></button>
								</div>
							</div>
							<div class="bdh-stage" data-bdh-stage>
								<iframe name="bdh-preview" title="<?php esc_attr_e( 'Home page preview', 'bdconf' ); ?>" data-bdh-frame></iframe>
								<span class="bdh-stage__loading" data-bdh-loading><?php esc_html_e( 'Updating…', 'bdconf' ); ?></span>
							</div>
						</div>
						<p class="bdh-more"><?php esc_html_e( 'The preview shows your unsaved changes. Hidden sections appear faded here and are left out of the real page.', 'bdconf' ); ?></p>
					</aside>
				</div>
			</form>
		</div>
		<?php
	}

	private static function panel_open( $key, $section, $current ) {
		printf( '<div class="bdh-panel" data-bdh-panel="%s"%s>', esc_attr( $key ), $key === $current ? '' : ' hidden' );
		?>
		<div class="bdh-panel__head">
			<span class="bdh-panel__icon"><?php echo self::icon( $section['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<div>
				<h2><?php echo esc_html( $section['label'] ); ?></h2>
				<p><?php echo esc_html( $section['desc'] ); ?></p>
			</div>
			<button type="button" class="bdh-visibility" data-bdh-visibility="<?php echo esc_attr( $key ); ?>"></button>
		</div>
		<?php
	}

	/* ---- Panels --------------------------------------------------------- */

	private static function panel_hero( $current ) {
		$events = self::events();
		printf( '<div class="bdh-panel" data-bdh-panel="hero"%s>', 'hero' === $current ? '' : ' hidden' );
		?>
		<div class="bdh-panel__head">
			<span class="bdh-panel__icon"><?php echo self::icon( 'hero' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<div>
				<h2><?php esc_html_e( 'Hero', 'bdconf' ); ?></h2>
				<p><?php esc_html_e( 'The first thing visitors see. Always at the top.', 'bdconf' ); ?></p>
			</div>
		</div>

		<section class="bdh-card">
			<?php self::card( '01', __( 'Words', 'bdconf' ), __( 'What the hero says.', 'bdconf' ) ); ?>
			<?php self::field( 'hero_kicker', __( 'Small label', 'bdconf' ), __( 'Above the headline', 'bdconf' ) ); ?>
			<?php self::field( 'hero_title', __( 'Headline', 'bdconf' ) ); ?>
			<?php self::field( 'hero_highlight', __( 'Highlighted line', 'bdconf' ), __( 'Shown in the accent colour', 'bdconf' ) ); ?>
			<?php self::field( 'hero_text', __( 'Intro text', 'bdconf' ), '', 'textarea' ); ?>
		</section>

		<section class="bdh-card">
			<?php self::card( '02', __( 'Buttons', 'bdconf' ), __( 'Where the two hero buttons go.', 'bdconf' ) ); ?>
			<div class="bdh-row">
				<?php self::field( 'hero_btn1_label', __( 'Main button text', 'bdconf' ) ); ?>
				<?php self::field( 'hero_btn1_url', __( 'Main button link', 'bdconf' ), __( 'Empty = events page', 'bdconf' ), 'url' ); ?>
			</div>
			<div class="bdh-row">
				<?php self::field( 'hero_btn2_label', __( 'Second button text', 'bdconf' ) ); ?>
				<?php self::field( 'partner_url', __( 'Second button link', 'bdconf' ), '', 'url' ); ?>
			</div>
		</section>

		<section class="bdh-card">
			<?php self::card( '03', __( 'Featured event', 'bdconf' ), __( 'The ticket card beside the headline.', 'bdconf' ) ); ?>
			<?php
			self::segmented(
				'hero_event_mode',
				array(
					'auto' => __( 'Automatic', 'bdconf' ),
					'pick' => __( 'Choose an event', 'bdconf' ),
					'hide' => __( 'Hide the card', 'bdconf' ),
				)
			);
			?>
			<p class="bdh-hint" data-bdh-when="auto"><?php esc_html_e( 'Shows the event marked “Feature on the home page”, or else the next upcoming event. It updates by itself.', 'bdconf' ); ?></p>
			<div class="bdh-field" data-bdh-when="pick">
				<label for="bdh-hero_event_id"><?php esc_html_e( 'Event', 'bdconf' ); ?></label>
				<select id="bdh-hero_event_id" name="hero_event_id" data-bdh="hero_event_id">
					<?php
					$group = null;
					foreach ( $events as $event ) {
						$label = $event['past'] ? __( 'Past events', 'bdconf' ) : __( 'Upcoming events', 'bdconf' );
						if ( $label !== $group ) {
							echo null === $group ? '' : '</optgroup>';
							echo '<optgroup label="' . esc_attr( $label ) . '">';
							$group = $label;
						}
						printf( '<option value="%1$d" %3$s>%2$s</option>', (int) $event['id'], esc_html( $event['title'] . ( $event['date'] ? ' — ' . $event['date'] : '' ) ), selected( (int) bdc_mod( 'hero_event_id' ), (int) $event['id'], false ) );
					}
					echo null === $group ? '' : '</optgroup>';
					?>
				</select>
			</div>
			<div data-bdh-when="auto pick">
				<?php self::field( 'hero_ticket_btn', __( 'Card button text', 'bdconf' ) ); ?>
				<?php self::toggle( 'hero_countdown', __( 'Show the countdown', 'bdconf' ), __( 'Days, hours, minutes and seconds until it starts.', 'bdconf' ) ); ?>
			</div>
		</section>

		<section class="bdh-card">
			<?php self::card( '04', __( 'Look & size', 'bdconf' ), __( 'Type size, colours, photo, video and height.', 'bdconf' ) ); ?>
			<div class="bdh-row">
				<?php self::slider( 'hero_title_size', __( 'Headline size', 'bdconf' ), 48, 160, 'px' ); ?>
				<?php self::slider( 'hero_text_size', __( 'Intro text size', 'bdconf' ), 14, 24, 'px' ); ?>
			</div>
			<div class="bdh-field">
				<span class="bdh-label"><?php esc_html_e( 'Highlight colour', 'bdconf' ); ?></span>
				<div class="bdh-swatches" role="radiogroup">
					<?php foreach ( array( 'red' => array( '#ff5468', __( 'Red', 'bdconf' ) ), 'white' => array( '#ffffff', __( 'White', 'bdconf' ) ), 'gold' => array( '#e5b85c', __( 'Gold', 'bdconf' ) ) ) as $value => $swatch ) : ?>
						<label class="bdh-swatch<?php echo bdc_mod( 'hero_accent' ) === $value ? ' is-active' : ''; ?>">
							<input type="radio" name="hero_accent" value="<?php echo esc_attr( $value ); ?>" data-bdh="hero_accent" <?php checked( bdc_mod( 'hero_accent' ), $value ); ?>>
							<span style="background:<?php echo esc_attr( $swatch[0] ); ?>"></span><?php echo esc_html( $swatch[1] ); ?>
						</label>
					<?php endforeach; ?>
				</div>
			</div>
			<?php self::image( 'hero_image', __( 'Background photo', 'bdconf' ), __( 'Also shown while the video loads', 'bdconf' ) ); ?>
			<?php self::toggle( 'hero_video_on', __( 'Play the background video', 'bdconf' ), __( 'Off shows the photo only. The chosen video is kept.', 'bdconf' ) ); ?>
			<?php self::image( 'hero_video', __( 'Background video', 'bdconf' ), __( 'MP4, ideally under 10 MB', 'bdconf' ), 'video' ); ?>
			<div class="bdh-row">
				<?php self::color( 'hero_overlay_color', __( 'Overlay colour', 'bdconf' ), __( 'Tints the photo and video', 'bdconf' ) ); ?>
				<?php self::slider( 'hero_overlay', __( 'Overlay opacity', 'bdconf' ), 0, 100, '%' ); ?>
			</div>
			<div class="bdh-field">
				<span class="bdh-label"><?php esc_html_e( 'Height', 'bdconf' ); ?></span>
				<?php
				self::segmented(
					'hero_height',
					array(
						'compact'  => __( 'Compact', 'bdconf' ),
						'standard' => __( 'Standard', 'bdconf' ),
						'tall'     => __( 'Tall', 'bdconf' ),
					)
				);
				?>
			</div>
		</section>
		</div>
		<?php
	}

	private static function panel_ticker() {
		?>
		<section class="bdh-card">
			<?php self::card( '01', __( 'Ticker', 'bdconf' ), __( 'Upcoming event names and dates scroll by under the hero.', 'bdconf' ) ); ?>
			<?php self::field( 'ticker_label', __( 'Label', 'bdconf' ), __( 'The red tab on the left', 'bdconf' ) ); ?>
			<div class="bdh-field">
				<span class="bdh-label"><?php esc_html_e( 'Speed', 'bdconf' ); ?></span>
				<?php
				self::segmented(
					'ticker_speed',
					array(
						'slow'   => __( 'Slow', 'bdconf' ),
						'normal' => __( 'Normal', 'bdconf' ),
						'fast'   => __( 'Fast', 'bdconf' ),
					)
				);
				?>
			</div>
		</section>
		<?php
	}

	private static function panel_stats() {
		$auto = bdc_stats_values();
		?>
		<section class="bdh-card">
			<?php self::card( '01', __( 'Counted for you', 'bdconf' ), __( 'These numbers come from your events and update by themselves. Change the words around them.', 'bdconf' ) ); ?>
			<?php foreach ( array( 1, 2, 3 ) as $n ) : ?>
				<div class="bdh-stat">
					<span class="bdh-stat__value"><?php echo esc_html( $auto[ $n - 1 ] ); ?></span>
					<div class="bdh-row">
						<?php self::field( "stat{$n}_label", __( 'Label', 'bdconf' ) ); ?>
						<?php self::field( "stat{$n}_desc", __( 'Description', 'bdconf' ) ); ?>
					</div>
				</div>
			<?php endforeach; ?>
		</section>
		<section class="bdh-card">
			<?php self::card( '02', __( 'Your own number', 'bdconf' ), __( 'An extra figure you set yourself, such as delegates hosted. Leave the number empty to hide it.', 'bdconf' ) ); ?>
			<div class="bdh-row">
				<?php self::field( 'delegates', __( 'Number', 'bdconf' ), __( 'e.g. 25,000+', 'bdconf' ) ); ?>
				<?php self::field( 'delegates_label', __( 'Label', 'bdconf' ) ); ?>
			</div>
			<?php self::field( 'delegates_desc', __( 'Description', 'bdconf' ) ); ?>
		</section>
		<?php
	}

	private static function panel_events() {
		?>
		<section class="bdh-card">
			<?php self::card( '01', __( 'Heading', 'bdconf' ), __( 'Above the event cards.', 'bdconf' ) ); ?>
			<div class="bdh-row">
				<?php self::field( 'events_kicker', __( 'Small label', 'bdconf' ) ); ?>
				<?php self::field( 'events_title', __( 'Title', 'bdconf' ) ); ?>
			</div>
			<?php self::field( 'events_link_label', __( 'Link text', 'bdconf' ), __( 'Goes to the events page', 'bdconf' ) ); ?>
		</section>
		<section class="bdh-card">
			<?php self::card( '02', __( 'Layout', 'bdconf' ), __( 'Upcoming events, soonest first. Phones and small screens show fewer columns automatically.', 'bdconf' ) ); ?>
			<div class="bdh-field">
				<span class="bdh-label"><?php esc_html_e( 'Cards in each row', 'bdconf' ); ?></span>
				<?php
				self::segmented(
					'events_columns',
					array(
						'2' => __( '2 columns', 'bdconf' ),
						'3' => __( '3 columns', 'bdconf' ),
						'4' => __( '4 columns', 'bdconf' ),
					)
				);
				?>
			</div>
			<?php self::slider( 'events_rows', __( 'Rows', 'bdconf' ), 1, 4, '' ); ?>
			<p class="bdh-hint" data-bdh-total><?php esc_html_e( 'Shows up to', 'bdconf' ); ?> <strong data-bdh-total-count></strong> <?php esc_html_e( 'events.', 'bdconf' ); ?></p>
			<div class="bdh-field">
				<span class="bdh-label"><?php esc_html_e( 'Card design', 'bdconf' ); ?></span>
				<?php
				self::segmented(
					'events_style',
					array(
						'soon'  => __( 'All photo cards', 'bdconf' ),
						'mixed' => __( 'Photo cards first row', 'bdconf' ),
						'card'  => __( 'All white cards', 'bdconf' ),
					)
				);
				?>
				<p class="bdh-hint"><?php esc_html_e( 'Photo cards show the poster full-bleed with a countdown; white cards show it inset with a short summary.', 'bdconf' ); ?></p>
			</div>
			<?php self::toggle( 'events_filters', __( 'Show event type filters', 'bdconf' ), __( 'Buttons to filter the cards by Conference, Awards and so on.', 'bdconf' ) ); ?>
		</section>
		<?php
	}

	private static function panel_featured() {
		$events = self::events();
		?>
		<section class="bdh-card">
			<?php self::card( '01', __( 'Heading', 'bdconf' ), __( 'Above the four featured tiles.', 'bdconf' ) ); ?>
			<div class="bdh-row">
				<?php self::field( 'featured_kicker', __( 'Small label', 'bdconf' ) ); ?>
				<?php self::field( 'featured_title', __( 'Title', 'bdconf' ) ); ?>
			</div>
			<?php self::field( 'featured_text', __( 'Text', 'bdconf' ), '', 'textarea' ); ?>
			<?php self::field( 'featured_cta', __( 'Button text', 'bdconf' ), __( 'On the two larger tiles', 'bdconf' ) ); ?>
		</section>
		<section class="bdh-card">
			<?php self::card( '02', __( 'Which events', 'bdconf' ), __( 'The first one gets the large tile with a live countdown.', 'bdconf' ) ); ?>
			<?php
			self::segmented(
				'featured_mode',
				array(
					'auto' => __( 'Automatic', 'bdconf' ),
					'pick' => __( 'Choose four events', 'bdconf' ),
				)
			);
			?>
			<p class="bdh-hint" data-bdh-show="featured_mode:auto"><?php esc_html_e( 'Events marked “Feature on the home page” in the event editor come first, then the soonest upcoming events. It updates by itself.', 'bdconf' ); ?></p>
			<div data-bdh-show="featured_mode:pick">
				<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
					<div class="bdh-field">
						<label for="bdh-featured_event<?php echo (int) $i; ?>">
							<?php
							/* translators: %d: tile number */
							echo esc_html( 1 === $i ? __( 'Large tile', 'bdconf' ) : sprintf( __( 'Tile %d', 'bdconf' ), $i ) );
							?>
						</label>
						<select id="bdh-featured_event<?php echo (int) $i; ?>" name="featured_event<?php echo (int) $i; ?>" data-bdh="featured_event<?php echo (int) $i; ?>">
							<option value="0"><?php esc_html_e( '— None —', 'bdconf' ); ?></option>
							<?php foreach ( $events as $event ) : ?>
								<?php if ( ! $event['past'] ) : ?>
									<option value="<?php echo (int) $event['id']; ?>" <?php selected( (int) bdc_mod( 'featured_event' . $i ), (int) $event['id'] ); ?>><?php echo esc_html( $event['title'] . ( $event['date'] ? ' — ' . $event['date'] : '' ) ); ?></option>
								<?php endif; ?>
							<?php endforeach; ?>
						</select>
					</div>
				<?php endfor; ?>
			</div>
		</section>
		<?php
	}

	private static function panel_banner() {
		?>
		<section class="bdh-card">
			<?php self::card( '01', __( 'Photo', 'bdconf' ), __( 'A wide photo across the whole page.', 'bdconf' ) ); ?>
			<?php self::image( 'banner_image', __( 'Banner photo', 'bdconf' ), __( 'At least 1600px wide', 'bdconf' ) ); ?>
		</section>
		<section class="bdh-card">
			<?php self::card( '02', __( 'Words & button', 'bdconf' ), __( 'Shown over the photo.', 'bdconf' ) ); ?>
			<?php self::field( 'banner_eyebrow', __( 'Small label', 'bdconf' ) ); ?>
			<?php self::field( 'banner_title', __( 'Title', 'bdconf' ) ); ?>
			<?php self::field( 'banner_text', __( 'Description', 'bdconf' ), '', 'textarea' ); ?>
			<div class="bdh-row">
				<?php self::field( 'banner_button', __( 'Button text', 'bdconf' ) ); ?>
				<?php self::field( 'banner_url', __( 'Button link', 'bdconf' ), '', 'url' ); ?>
			</div>
			<?php self::toggle( 'banner_new_tab', __( 'Open the link in a new tab', 'bdconf' ), __( 'Useful when it goes to another website.', 'bdconf' ) ); ?>
		</section>
		<?php
	}

	private static function panel_formats() {
		?>
		<section class="bdh-card">
			<?php self::card( '01', __( 'Introduction', 'bdconf' ), __( 'The text on the left.', 'bdconf' ) ); ?>
			<?php self::field( 'formats_kicker', __( 'Small label', 'bdconf' ) ); ?>
			<?php self::field( 'formats_title', __( 'Title', 'bdconf' ) ); ?>
			<?php self::field( 'formats_text', __( 'Text', 'bdconf' ), '', 'textarea' ); ?>
		</section>
		<section class="bdh-card">
			<?php self::card( '02', __( 'The list', 'bdconf' ), __( 'Up to six numbered items. Leave a title empty to hide that item.', 'bdconf' ) ); ?>
			<?php for ( $i = 1; $i <= 6; $i++ ) : ?>
				<div class="bdh-item">
					<span class="bdh-item__num"><?php echo esc_html( str_pad( (string) $i, 2, '0', STR_PAD_LEFT ) ); ?></span>
					<div>
						<?php self::field( "format{$i}_title", __( 'Title', 'bdconf' ) ); ?>
						<?php self::field( "format{$i}_text", __( 'Description', 'bdconf' ) ); ?>
					</div>
				</div>
			<?php endfor; ?>
		</section>
		<?php
	}

	private static function panel_speakers() {
		?>
		<section class="bdh-card">
			<?php self::card( '01', __( 'Heading', 'bdconf' ), __( 'Above the speaker photos.', 'bdconf' ) ); ?>
			<div class="bdh-row">
				<?php self::field( 'speakers_kicker', __( 'Small label', 'bdconf' ) ); ?>
				<?php self::field( 'speakers_title', __( 'Title', 'bdconf' ) ); ?>
			</div>
			<?php self::field( 'speakers_text', __( 'Text', 'bdconf' ), '', 'textarea' ); ?>
		</section>
		<section class="bdh-card">
			<?php self::card( '02', __( 'Speakers', 'bdconf' ), __( 'Photos, names and roles come from the Speakers list.', 'bdconf' ) ); ?>
			<?php self::slider( 'speakers_count', __( 'How many speakers', 'bdconf' ), 4, 12, '' ); ?>
			<a class="bdh-btn bdh-btn--soft" href="<?php echo esc_url( admin_url( 'edit.php?post_type=bd_speaker' ) ); ?>"><?php esc_html_e( 'Manage speakers', 'bdconf' ); ?></a>
		</section>
		<?php
	}

	private static function panel_highlights() {
		?>
		<section class="bdh-card">
			<?php self::card( '01', __( 'Highlights', 'bdconf' ), __( 'A carousel of the events you’ve held, newest first, with their posters. It moves on its own and can be swiped.', 'bdconf' ) ); ?>
			<div class="bdh-row">
				<?php self::field( 'highlights_kicker', __( 'Small label', 'bdconf' ) ); ?>
				<?php self::field( 'highlights_title', __( 'Title', 'bdconf' ) ); ?>
			</div>
			<?php self::field( 'highlights_link_label', __( 'Link text', 'bdconf' ), __( 'Goes to the events page', 'bdconf' ) ); ?>
			<?php self::slider( 'highlights_count', __( 'How many events', 'bdconf' ), 3, 12, '' ); ?>
		</section>
		<?php
	}

	private static function panel_partners() {
		$logos = bdc_partner_logos();
		?>
		<section class="bdh-card">
			<?php self::card( '01', __( 'Logo wall', 'bdconf' ), __( 'Partner and sponsor logos. Transparent PNGs look best.', 'bdconf' ) ); ?>
			<?php self::field( 'partners_title', __( 'Title', 'bdconf' ) ); ?>
			<div class="bdh-field" data-bdh-logos>
				<span class="bdh-label"><?php esc_html_e( 'Logos', 'bdconf' ); ?> <span><?php esc_html_e( 'Drag to reorder', 'bdconf' ); ?></span></span>
				<input type="hidden" name="partner_logos" value="<?php echo esc_attr( implode( ',', $logos ) ); ?>" data-bdh="partner_logos">
				<ul class="bdh-logos" data-bdh-logo-list>
					<?php foreach ( $logos as $id ) : ?>
						<li data-id="<?php echo (int) $id; ?>" draggable="true">
							<?php echo wp_get_attachment_image( $id, 'medium', false, array( 'alt' => '' ) ); ?>
							<button type="button" data-bdh-logo-remove aria-label="<?php esc_attr_e( 'Remove', 'bdconf' ); ?>">×</button>
						</li>
					<?php endforeach; ?>
				</ul>
				<button type="button" class="bdh-btn bdh-btn--soft" data-bdh-logo-add><?php esc_html_e( '+ Add logos', 'bdconf' ); ?></button>
			</div>
		</section>
		<?php
	}

	private static function panel_cta() {
		$forms = post_type_exists( 'bd_form' ) ? get_posts( array( 'post_type' => 'bd_form', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) : array();
		?>
		<section class="bdh-card">
			<?php self::card( '01', __( 'Photo', 'bdconf' ), __( 'Shown beside the words.', 'bdconf' ) ); ?>
			<?php self::image( 'cta_image', __( 'Photo', 'bdconf' ), __( 'People meeting or networking works well', 'bdconf' ) ); ?>
			<div class="bdh-row">
				<?php self::field( 'cta_stat_value', __( 'Badge number', 'bdconf' ), __( 'Empty = events convened', 'bdconf' ) ); ?>
				<?php self::field( 'cta_stat_label', __( 'Badge label', 'bdconf' ) ); ?>
			</div>
		</section>
		<section class="bdh-card">
			<?php self::card( '02', __( 'Words', 'bdconf' ), __( 'The pitch to partners and sponsors.', 'bdconf' ) ); ?>
			<?php self::field( 'cta_kicker', __( 'Small label', 'bdconf' ) ); ?>
			<?php self::field( 'cta_title', __( 'Title', 'bdconf' ) ); ?>
			<?php self::field( 'cta_text', __( 'Text', 'bdconf' ), '', 'textarea' ); ?>
			<?php self::field( 'cta_point1', __( 'Point 1', 'bdconf' ), __( 'Leave empty to hide', 'bdconf' ) ); ?>
			<?php self::field( 'cta_point2', __( 'Point 2', 'bdconf' ) ); ?>
			<?php self::field( 'cta_point3', __( 'Point 3', 'bdconf' ) ); ?>
		</section>
		<section class="bdh-card">
			<?php self::card( '03', __( 'Buttons', 'bdconf' ), __( 'Leave a button’s text empty to hide it.', 'bdconf' ) ); ?>
			<div class="bdh-row">
				<?php self::field( 'cta_btn1_label', __( 'Main button text', 'bdconf' ) ); ?>
				<?php self::field( 'cta_btn1_url', __( 'Main button link', 'bdconf' ), __( 'Empty = hero’s partner link', 'bdconf' ), 'url' ); ?>
			</div>
			<div class="bdh-row">
				<?php self::field( 'cta_btn2_label', __( 'Second button text', 'bdconf' ) ); ?>
				<?php self::field( 'cta_btn2_url', __( 'Second button link', 'bdconf' ), '', 'url' ); ?>
			</div>
		</section>
		<section class="bdh-card">
			<?php self::card( '04', __( 'Newsletter sign-up', 'bdconf' ), __( 'Optional: a sign-up form under the banner. Make one under Forms with the type “Newsletter sign-up”.', 'bdconf' ) ); ?>
			<div class="bdh-field">
				<label for="bdh-newsletter_form"><?php esc_html_e( 'Form', 'bdconf' ); ?></label>
				<select id="bdh-newsletter_form" name="newsletter_form" data-bdh="newsletter_form">
					<option value="0"><?php esc_html_e( 'No sign-up form', 'bdconf' ); ?></option>
					<?php foreach ( $forms as $form ) : ?>
						<option value="<?php echo (int) $form->ID; ?>" <?php selected( (int) bdc_mod( 'newsletter_form' ), (int) $form->ID ); ?>><?php echo esc_html( get_the_title( $form ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<?php self::field( 'newsletter_title', __( 'Sign-up title', 'bdconf' ) ); ?>
			<?php self::field( 'newsletter_text', __( 'Sign-up text', 'bdconf' ), __( 'One short line under the title', 'bdconf' ) ); ?>
		</section>
		<?php
	}

	/**
	 * Events for the hero picker: upcoming first, then recent past.
	 */
	private static function events() {
		if ( ! bdc_events_active() ) {
			return array();
		}
		$out = array();
		foreach ( array( 'upcoming' => 50, 'past' => 20 ) as $when => $limit ) {
			foreach ( bde_query_events( $when, array( 'posts_per_page' => $limit ) )->posts as $post ) {
				$out[] = array(
					'id'    => $post->ID,
					'title' => get_the_title( $post ),
					'date'  => bde_format_date_range( $post->ID ),
					'past'  => 'past' === $when,
				);
			}
		}
		return $out;
	}
}

BDC_Home_Settings::init();
