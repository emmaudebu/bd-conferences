<?php
/**
 * "Home page" admin screen: edit the home page hero with a live preview.
 *
 * Values are stored as theme mods (bdc_hero_*) and read on the front end with bdc_mod().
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

class BDC_Hero_Settings {

	const SLUG = 'bdc-hero';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_bdc_save_hero', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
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
				'events'      => self::events(),
				'autoEvent'   => bdc_events_active() ? bde_next_event_id() : 0,
				'chooseImage' => __( 'Choose a background photo', 'bdconf' ),
				'useImage'    => __( 'Use this photo', 'bdconf' ),
				'unsaved'     => __( 'You have unsaved changes.', 'bdconf' ),
			)
		);
	}

	/**
	 * Events for the picker and preview: upcoming first, then recent past.
	 */
	private static function events() {
		if ( ! bdc_events_active() ) {
			return array();
		}
		$out = array();
		foreach ( array( 'upcoming' => 50, 'past' => 20 ) as $when => $limit ) {
			foreach ( bde_query_events( $when, array( 'posts_per_page' => $limit ) )->posts as $post ) {
				$start = bde_get_event( $post->ID )['start'];
				$out[] = array(
					'id'     => $post->ID,
					'title'  => get_the_title( $post ),
					'date'   => bde_format_date_range( $post->ID ),
					'day'    => $start ? wp_date( 'j', $start ) : '',
					'month'  => $start ? wp_date( 'M', $start ) : '',
					'where'  => implode( ' · ', array_filter( array( bde_format_time_range( $post->ID ), bde_location( $post->ID ) ) ) ),
					'poster' => (string) get_the_post_thumbnail_url( $post, 'bdc-card' ),
					'past'   => 'past' === $when,
				);
			}
		}
		return $out;
	}

	/* ---- Saving -------------------------------------------------------- */

	public static function save() {
		check_admin_referer( 'bdc_save_hero' );
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change the home page.', 'bdconf' ), 403 );
		}
		$in   = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value sanitised below.
		$get  = function ( $key, $default = '' ) use ( $in ) {
			return isset( $in[ $key ] ) ? $in[ $key ] : $default;
		};
		$pick = function ( $value, array $allowed, $fallback ) {
			return in_array( $value, $allowed, true ) ? $value : $fallback;
		};
		$range = function ( $value, $min, $max ) {
			return max( $min, min( $max, (int) $value ) );
		};

		$mods = array(
			'hero_kicker'     => sanitize_text_field( $get( 'hero_kicker' ) ),
			'hero_title'      => sanitize_text_field( $get( 'hero_title' ) ),
			'hero_highlight'  => sanitize_text_field( $get( 'hero_highlight' ) ),
			'hero_text'       => sanitize_textarea_field( $get( 'hero_text' ) ),
			'hero_btn1_label' => sanitize_text_field( $get( 'hero_btn1_label' ) ),
			'hero_btn1_url'   => esc_url_raw( $get( 'hero_btn1_url' ) ),
			'hero_btn2_label' => sanitize_text_field( $get( 'hero_btn2_label' ) ),
			'partner_url'     => esc_url_raw( $get( 'partner_url' ) ),
			'hero_event_mode' => $pick( $get( 'hero_event_mode' ), array( 'auto', 'pick', 'hide' ), 'auto' ),
			'hero_event_id'   => absint( $get( 'hero_event_id', 0 ) ),
			'hero_countdown'  => ! empty( $in['hero_countdown'] ),
			'hero_ticket_btn' => sanitize_text_field( $get( 'hero_ticket_btn' ) ),
			'hero_title_size' => $range( $get( 'hero_title_size', 128 ), 48, 160 ),
			'hero_text_size'  => $range( $get( 'hero_text_size', 18 ), 14, 24 ),
			'hero_accent'     => $pick( $get( 'hero_accent' ), array( 'red', 'white', 'gold' ), 'red' ),
			'hero_overlay'    => $range( $get( 'hero_overlay', 85 ), 0, 100 ),
			'hero_height'     => $pick( $get( 'hero_height' ), array( 'compact', 'standard', 'tall' ), 'standard' ),
			'hero_ticker'     => ! empty( $in['hero_ticker'] ),
			'hero_image'      => absint( $get( 'hero_image', 0 ) ),
		);
		foreach ( $mods as $key => $value ) {
			set_theme_mod( 'bdc_' . $key, $value );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '&saved=1' ) );
		exit;
	}

	/* ---- Screen -------------------------------------------------------- */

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

	private static function toggle( $key, $label, $hint ) {
		?>
		<label class="bdh-switch">
			<input type="checkbox" name="<?php echo esc_attr( $key ); ?>" value="1" data-bdh="<?php echo esc_attr( $key ); ?>" <?php checked( (bool) bdc_mod( $key ) ); ?>>
			<span class="bdh-switch__track" aria-hidden="true"></span>
			<span class="bdh-switch__text"><strong><?php echo esc_html( $label ); ?></strong><small><?php echo esc_html( $hint ); ?></small></span>
		</label>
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

	public static function render() {
		$image     = (int) bdc_mod( 'hero_image' );
		$image_url = $image ? wp_get_attachment_image_url( $image, 'large' ) : '';
		$events    = self::events();
		?>
		<div class="bdh">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-bdh-form>
				<input type="hidden" name="action" value="bdc_save_hero">
				<?php wp_nonce_field( 'bdc_save_hero' ); ?>

				<header class="bdh-bar">
					<div class="bdh-bar__heading">
						<span class="bdh-bar__kicker"><?php esc_html_e( 'Home page', 'bdconf' ); ?></span>
						<h1><?php esc_html_e( 'Hero section', 'bdconf' ); ?></h1>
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
					<div class="bdh-main">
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
							<?php self::card( '04', __( 'Look & size', 'bdconf' ), __( 'Type size, colour, photo and height.', 'bdconf' ) ); ?>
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
							<div class="bdh-field">
								<span class="bdh-label"><?php esc_html_e( 'Background photo', 'bdconf' ); ?></span>
								<input type="hidden" name="hero_image" value="<?php echo (int) $image; ?>" data-bdh="hero_image">
								<div class="bdh-photo">
									<button type="button" class="bdh-photo__thumb" data-bdh-choose style="<?php echo $image_url ? 'background-image:url(' . esc_url( $image_url ) . ')' : ''; ?>">
										<span><?php esc_html_e( 'Choose photo', 'bdconf' ); ?></span>
									</button>
									<div class="bdh-photo__actions">
										<button type="button" class="bdh-btn bdh-btn--soft" data-bdh-choose><?php esc_html_e( 'Change', 'bdconf' ); ?></button>
										<button type="button" class="bdh-link" data-bdh-remove><?php esc_html_e( 'Remove', 'bdconf' ); ?></button>
									</div>
								</div>
							</div>
							<?php self::slider( 'hero_overlay', __( 'Photo darkness', 'bdconf' ), 0, 100, '%' ); ?>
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
							<?php self::toggle( 'hero_ticker', __( 'Show the scrolling ticker', 'bdconf' ), __( 'The red band of event names under the hero.', 'bdconf' ) ); ?>
						</section>
					</div>

					<aside class="bdh-side">
						<div class="bdh-preview-card">
							<div class="bdh-preview-card__head">
								<span class="bdh-live"><span></span><?php esc_html_e( 'Live preview', 'bdconf' ); ?></span>
								<span class="bdh-muted"><?php esc_html_e( 'Desktop, scaled to fit', 'bdconf' ); ?></span>
							</div>
							<div class="bdh-stage" data-bdh-stage>
								<?php self::preview(); ?>
							</div>
						</div>
						<p class="bdh-more">
							<?php
							printf(
								/* translators: %s: link to the Customizer */
								esc_html__( 'Other home page sections (feature banner, numbers, partners) are in %s.', 'bdconf' ),
								'<a href="' . esc_url( admin_url( 'customize.php?autofocus[panel]=bdc_home' ) ) . '">' . esc_html__( 'Appearance → Customize', 'bdconf' ) . '</a>'
							);
							?>
						</p>
					</aside>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * A 1280px-wide copy of the hero, scaled down by JS to fit the preview column.
	 */
	private static function preview() {
		?>
		<div class="bdh-pv" data-bdh-pv>
			<div class="bdh-pv__hero">
				<div class="bdh-pv__bg" data-pv="image"></div>
				<div class="bdh-pv__shade" data-pv="shade"></div>
				<div class="bdh-pv__grid">
					<div class="bdh-pv__copy">
						<p class="bdh-pv__kicker" data-pv="hero_kicker"></p>
						<p class="bdh-pv__title"><span data-pv="hero_title"></span><span class="bdh-pv__accent" data-pv="hero_highlight"></span></p>
						<p class="bdh-pv__lead" data-pv="hero_text"></p>
						<p class="bdh-pv__actions"><span class="bdh-pv__btn bdh-pv__btn--red" data-pv="hero_btn1_label"></span><span class="bdh-pv__btn" data-pv="hero_btn2_label"></span></p>
					</div>
					<div class="bdh-pv__ticket" data-pv="ticket">
						<div class="bdh-pv__poster" data-pv="poster"><span>Next up</span></div>
						<div class="bdh-pv__stub">
							<div class="bdh-pv__row">
								<p class="bdh-pv__date"><strong data-pv="day"></strong><span data-pv="month"></span></p>
								<div><p class="bdh-pv__name" data-pv="name"></p><p class="bdh-pv__where" data-pv="where"></p></div>
							</div>
							<div class="bdh-pv__count" data-pv="countdown"><span><b>3</b>Days</span><span><b>08</b>Hrs</span><span><b>41</b>Min</span><span><b>25</b>Sec</span></div>
							<p class="bdh-pv__ticketbtn" data-pv="hero_ticket_btn"></p>
						</div>
					</div>
				</div>
			</div>
			<div class="bdh-pv__ticker" data-pv="ticker"><span class="bdh-pv__onair">● On the calendar</span><span class="bdh-pv__items">BD Weekend Festival ◆ The Policy Room ◆ Writing Challenge ◆ Legal Dinner Night</span></div>
		</div>
		<?php
	}
}

BDC_Hero_Settings::init();
