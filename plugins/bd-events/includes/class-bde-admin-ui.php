<?php
/**
 * BusinessDay look for wp-admin: an admin-wide skin, a custom Dashboard and a branded login page.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Admin_UI {

	const FONTS = 'https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,400..800&family=Big+Shoulders:opsz,wght@10..72,700..900&display=swap';

	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'admin_head', array( __CLASS__, 'logo_css' ) );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer_text' ) );
		add_filter( 'update_footer', '__return_empty_string', 11 );
		add_action( 'load-index.php', array( __CLASS__, 'dashboard' ) );

		add_action( 'login_enqueue_scripts', array( __CLASS__, 'login_assets' ) );
		add_action( 'login_header', array( __CLASS__, 'login_hero' ) );
		add_filter( 'login_headerurl', fn() => home_url( '/' ) );
		add_filter( 'login_headertext', fn() => __( 'Sign in', 'bd-events' ) );
	}

	/**
	 * Plugin screens with their own app UI keep their inner styling; only the chrome is skinned there.
	 */
	private static function is_app_screen() {
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
		return (bool) preg_match( '/^(fluent|wp-mail-smtp)/', $page );
	}

	public static function body_class( $classes ) {
		$classes .= ' bd-admin';
		if ( ! self::is_app_screen() ) {
			$classes .= ' bd-skin';
		}
		return $classes;
	}

	public static function assets() {
		wp_enqueue_style( 'bde-admin-fonts', self::FONTS, array(), null );
		wp_enqueue_style( 'bde-admin-ui', BDE_URL . 'assets/admin-ui.css', array(), BDE_VERSION );
	}

	private static function logo_url() {
		$logo = (int) get_theme_mod( 'custom_logo' );
		return $logo ? wp_get_attachment_image_url( $logo, 'medium' ) : '';
	}

	/** The site logo at the top of the admin menu. */
	public static function logo_css() {
		$url = self::logo_url();
		if ( $url ) {
			printf( '<style>#adminmenuwrap::before{background-image:url("%s")}</style>', esc_url( $url ) );
		}
	}

	public static function footer_text() {
		return esc_html( get_bloginfo( 'name' ) ) . ' · ' . esc_html__( 'Events admin', 'bd-events' );
	}

	/* ---- Dashboard ------------------------------------------------------ */

	/**
	 * Replace the core Dashboard widgets with the events overview.
	 */
	public static function dashboard() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		global $title, $parent_file;
		$title       = __( 'Dashboard', 'bd-events' );
		$parent_file = 'index.php';

		require_once ABSPATH . 'wp-admin/admin-header.php';
		self::render_dashboard();
		require_once ABSPATH . 'wp-admin/admin-footer.php';
		exit;
	}

	private static function stats() {
		global $wpdb;
		$t = bde_table();
		$s = $wpdb->prefix . 'fluentform_submissions';

		$has_submissions = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $s ) );
		$since           = gmdate( 'Y-m-d H:i:s', time() - 14 * DAY_IN_SECONDS );
		$recent_times    = array();
		$total           = 0;
		if ( $has_submissions ) {
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$total        = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t r JOIN $s s ON s.id = r.entry_id WHERE s.status <> 'trashed'" );
			$recent_times = $wpdb->get_col( $wpdb->prepare( "SELECT r.created_at FROM $t r JOIN $s s ON s.id = r.entry_id WHERE s.status <> 'trashed' AND r.created_at >= %s", $since ) );
			// phpcs:enable
		}

		// Registrations per day for the last 14 days, in the site timezone.
		$days = array();
		for ( $i = 13; $i >= 0; $i-- ) {
			$days[ wp_date( 'Y-m-d', time() - $i * DAY_IN_SECONDS ) ] = 0;
		}
		foreach ( $recent_times as $utc ) {
			$key = get_date_from_gmt( $utc, 'Y-m-d' );
			if ( isset( $days[ $key ] ) ) {
				++$days[ $key ];
			}
		}
		$week = array_sum( array_slice( $days, 7 ) );

		$contacts = null;
		if ( class_exists( '\FluentCrm\App\Models\Subscriber' ) ) {
			try {
				$contacts = (int) \FluentCrm\App\Models\Subscriber::count();
			} catch ( \Throwable $e ) {
				$contacts = null;
			}
		}

		$roles = count_users();
		return array(
			'upcoming'   => bde_query_events( 'upcoming', array( 'posts_per_page' => 1, 'fields' => 'ids' ) )->found_posts,
			'past'       => bde_query_events( 'past', array( 'posts_per_page' => 1, 'fields' => 'ids' ) )->found_posts,
			'total'      => $total,
			'week'       => $week,
			'days'       => $days,
			'contacts'   => $contacts,
			'organisers' => isset( $roles['avail_roles'][ BDE_ROLE ] ) ? (int) $roles['avail_roles'][ BDE_ROLE ] : 0,
		);
	}

	private static function recent_registrations( $limit = 8 ) {
		return bde_recent_registrations( $limit );
	}

	private static function greeting() {
		$hour = (int) wp_date( 'G' );
		if ( $hour < 12 ) {
			return __( 'Good morning', 'bd-events' );
		}
		return $hour < 17 ? __( 'Good afternoon', 'bd-events' ) : __( 'Good evening', 'bd-events' );
	}

	private static function render_dashboard() {
		$user     = wp_get_current_user();
		$stats    = self::stats();
		$next_id  = bde_next_event_id();
		$upcoming = bde_query_events( 'upcoming', array( 'posts_per_page' => 6 ) );
		$recent   = self::recent_registrations();
		$max_day  = max( 1, max( $stats['days'] ) );
		$new_url  = admin_url( 'post-new.php?post_type=' . BDE_POST_TYPE );
		?>
		<div class="wrap bdx">
			<header class="bdx-hero">
				<div>
					<p class="bdx-hero__date"><?php echo esc_html( wp_date( 'l, j F Y' ) ); ?></p>
					<h1 class="bdx-hero__title"><?php echo esc_html( self::greeting() . ', ' . $user->display_name ); ?></h1>
					<p class="bdx-hero__lead"><?php esc_html_e( 'Here’s what’s happening across BusinessDay Conferences.', 'bd-events' ); ?></p>
				</div>
				<div class="bdx-hero__actions">
					<a class="bdx-btn bdx-btn--primary" href="<?php echo esc_url( $new_url ); ?>"><?php esc_html_e( '+ Create event', 'bd-events' ); ?></a>
					<a class="bdx-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank"><?php esc_html_e( 'View site ↗', 'bd-events' ); ?></a>
				</div>
			</header>

			<section class="bdx-kpis" aria-label="<?php esc_attr_e( 'Key numbers', 'bd-events' ); ?>">
				<?php
				$kpis = array(
					array( number_format_i18n( $stats['upcoming'] ), __( 'Upcoming events', 'bd-events' ), admin_url( 'edit.php?post_type=' . BDE_POST_TYPE ) ),
					array( number_format_i18n( $stats['total'] ), __( 'Total registrations', 'bd-events' ), bde_dashboard_url() ),
					array( number_format_i18n( $stats['week'] ), __( 'Registrations, last 7 days', 'bd-events' ), bde_dashboard_url() ),
					null === $stats['contacts']
						? array( number_format_i18n( $stats['past'] ), __( 'Events convened', 'bd-events' ), admin_url( 'edit.php?post_type=' . BDE_POST_TYPE ) )
						: array( number_format_i18n( $stats['contacts'] ), __( 'CRM contacts', 'bd-events' ), admin_url( 'admin.php?page=fluentcrm-admin#/subscribers' ) ),
				);
				foreach ( $kpis as $i => $kpi ) :
					?>
					<a class="bdx-kpi<?php echo 0 === $i ? ' bdx-kpi--dark' : ''; ?>" href="<?php echo esc_url( $kpi[2] ); ?>">
						<span class="bdx-kpi__label"><?php echo esc_html( $kpi[1] ); ?></span>
						<strong class="bdx-kpi__value"><?php echo esc_html( $kpi[0] ); ?></strong>
					</a>
				<?php endforeach; ?>
			</section>

			<div class="bdx-grid">
				<section class="bdx-card bdx-next">
					<?php if ( $next_id ) : ?>
						<?php $next = bde_get_event( $next_id ); ?>
						<div class="bdx-next__media">
							<?php echo get_the_post_thumbnail( $next_id, 'medium_large' ); ?>
							<span class="bdx-tag"><?php esc_html_e( 'Next up', 'bd-events' ); ?></span>
						</div>
						<div class="bdx-next__body">
							<p class="bdx-kicker"><?php echo esc_html( bde_format_date_range( $next_id ) . ' · ' . bde_location( $next_id ) ); ?></p>
							<h2 class="bdx-next__title"><?php echo esc_html( get_the_title( $next_id ) ); ?></h2>
							<?php if ( $next['start'] > time() ) : ?>
								<?php $left = $next['start'] - time(); ?>
								<div class="bdx-countdown">
									<div><strong><?php echo (int) floor( $left / DAY_IN_SECONDS ); ?></strong><span><?php esc_html_e( 'days', 'bd-events' ); ?></span></div>
									<div><strong><?php echo (int) floor( ( $left % DAY_IN_SECONDS ) / HOUR_IN_SECONDS ); ?></strong><span><?php esc_html_e( 'hours', 'bd-events' ); ?></span></div>
									<div><strong><?php echo esc_html( number_format_i18n( bde_count_registrations( $next_id ) ) ); ?></strong><span><?php esc_html_e( 'registered', 'bd-events' ); ?></span></div>
								</div>
							<?php endif; ?>
							<div class="bdx-row">
								<a class="bdx-btn bdx-btn--primary" href="<?php echo esc_url( get_edit_post_link( $next_id ) ); ?>"><?php esc_html_e( 'Edit event', 'bd-events' ); ?></a>
								<a class="bdx-btn" href="<?php echo esc_url( bde_dashboard_url( array( 'event' => $next_id ) ) ); ?>" target="_blank"><?php esc_html_e( 'Registrants', 'bd-events' ); ?></a>
							</div>
						</div>
					<?php else : ?>
						<div class="bdx-empty">
							<h2><?php esc_html_e( 'No upcoming events', 'bd-events' ); ?></h2>
							<p><?php esc_html_e( 'Create the next one and it will appear here.', 'bd-events' ); ?></p>
							<a class="bdx-btn bdx-btn--primary" href="<?php echo esc_url( $new_url ); ?>"><?php esc_html_e( '+ Create event', 'bd-events' ); ?></a>
						</div>
					<?php endif; ?>
				</section>

				<section class="bdx-card bdx-chart">
					<header class="bdx-card__head">
						<h2><?php esc_html_e( 'Registrations', 'bd-events' ); ?></h2>
						<span><?php esc_html_e( 'Last 14 days', 'bd-events' ); ?></span>
					</header>
					<p class="bdx-chart__total"><strong><?php echo esc_html( number_format_i18n( array_sum( $stats['days'] ) ) ); ?></strong> <?php esc_html_e( 'new registrations', 'bd-events' ); ?></p>
					<ol class="bdx-bars" aria-label="<?php esc_attr_e( 'Registrations per day', 'bd-events' ); ?>">
						<?php foreach ( $stats['days'] as $day => $count ) : ?>
							<li style="--h: <?php echo esc_attr( (string) round( $count / $max_day * 100 ) ); ?>%" title="<?php echo esc_attr( wp_date( 'j M', strtotime( $day . ' 12:00' ) ) . ': ' . $count ); ?>">
								<span class="bdx-bars__bar"><em><?php echo (int) $count; ?></em></span>
								<span class="bdx-bars__day"><?php echo esc_html( wp_date( 'j', strtotime( $day . ' 12:00' ) ) ); ?></span>
							</li>
						<?php endforeach; ?>
					</ol>
				</section>
			</div>

			<div class="bdx-grid bdx-grid--wide">
				<section class="bdx-card">
					<header class="bdx-card__head">
						<h2><?php esc_html_e( 'Upcoming events', 'bd-events' ); ?></h2>
						<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . BDE_POST_TYPE ) ); ?>"><?php esc_html_e( 'All events →', 'bd-events' ); ?></a>
					</header>
					<?php if ( $upcoming->have_posts() ) : ?>
						<ul class="bdx-events">
							<?php foreach ( $upcoming->posts as $event ) : ?>
								<?php $e = bde_get_event( $event->ID ); ?>
								<li>
									<span class="bdx-date"><strong><?php echo esc_html( $e['start'] ? wp_date( 'j', $e['start'] ) : '–' ); ?></strong><span><?php echo esc_html( $e['start'] ? wp_date( 'M', $e['start'] ) : '' ); ?></span></span>
									<span class="bdx-events__main">
										<a class="bdx-events__title" href="<?php echo esc_url( get_edit_post_link( $event->ID ) ); ?>"><?php echo esc_html( get_the_title( $event ) ); ?></a>
										<span class="bdx-events__meta"><?php echo esc_html( implode( ' · ', array_filter( array( bde_format_time_range( $event->ID ), bde_location( $event->ID ) ) ) ) ); ?></span>
									</span>
									<span class="bdx-events__count"><strong><?php echo esc_html( number_format_i18n( bde_count_registrations( $event->ID ) ) ); ?></strong><span><?php esc_html_e( 'registered', 'bd-events' ); ?></span></span>
									<span class="bdx-pill bdx-pill--<?php echo esc_attr( $e['form_id'] || $e['external_url'] ? 'ok' : 'warn' ); ?>"><?php echo esc_html( $e['form_id'] ? __( 'Form ready', 'bd-events' ) : ( $e['external_url'] ? __( 'External link', 'bd-events' ) : __( 'No form', 'bd-events' ) ) ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<p class="bdx-muted"><?php esc_html_e( 'Nothing scheduled yet.', 'bd-events' ); ?></p>
					<?php endif; ?>
				</section>

				<section class="bdx-card">
					<header class="bdx-card__head">
						<h2><?php esc_html_e( 'Latest registrations', 'bd-events' ); ?></h2>
					</header>
					<?php if ( $recent ) : ?>
						<ul class="bdx-feed">
							<?php foreach ( $recent as $item ) : ?>
								<li>
									<span class="bdx-avatar"><?php echo esc_html( mb_strtoupper( mb_substr( $item['name'], 0, 1 ) ) ); ?></span>
									<span class="bdx-feed__text">
										<strong><?php echo esc_html( $item['name'] ); ?></strong>
										<span><?php echo esc_html( get_the_title( $item['event'] ) ); ?></span>
									</span>
									<time><?php echo esc_html( sprintf( /* translators: %s: time ago */ __( '%s ago', 'bd-events' ), human_time_diff( $item['time'] ) ) ); ?></time>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<div class="bdx-empty bdx-empty--small">
							<p><?php esc_html_e( 'No registrations yet. Attach a registration form to an event and sign-ups will appear here.', 'bd-events' ); ?></p>
						</div>
					<?php endif; ?>
				</section>
			</div>

			<section class="bdx-shortcuts" aria-label="<?php esc_attr_e( 'Shortcuts', 'bd-events' ); ?>">
				<?php
				$shortcuts = array(
					array( __( 'Events', 'bd-events' ), __( 'Create and manage events', 'bd-events' ), admin_url( 'edit.php?post_type=' . BDE_POST_TYPE ), 'dashicons-calendar-alt' ),
					array( __( 'Speakers', 'bd-events' ), __( 'Faces on the home page', 'bd-events' ), admin_url( 'edit.php?post_type=bd_speaker' ), 'dashicons-microphone' ),
					array( __( 'Organisers', 'bd-events' ), sprintf( /* translators: %d: count */ _n( '%d organiser account', '%d organiser accounts', $stats['organisers'], 'bd-events' ), $stats['organisers'] ), admin_url( 'users.php?role=' . BDE_ROLE ), 'dashicons-groups' ),
					array( __( 'Forms', 'bd-events' ), __( 'Registration forms', 'bd-events' ), admin_url( 'admin.php?page=fluent_forms' ), 'dashicons-feedback' ),
					array( __( 'Email', 'bd-events' ), __( 'Contacts and campaigns', 'bd-events' ), admin_url( 'admin.php?page=fluentcrm-admin' ), 'dashicons-email-alt' ),
					array( __( 'Home page', 'bd-events' ), __( 'Hero, featured event, look', 'bd-events' ), admin_url( 'admin.php?page=bdc-hero' ), 'dashicons-admin-home' ),
				);
				foreach ( $shortcuts as $item ) :
					?>
					<a class="bdx-shortcut" href="<?php echo esc_url( $item[2] ); ?>">
						<span class="dashicons <?php echo esc_attr( $item[3] ); ?>" aria-hidden="true"></span>
						<strong><?php echo esc_html( $item[0] ); ?></strong>
						<span><?php echo esc_html( $item[1] ); ?></span>
					</a>
				<?php endforeach; ?>
			</section>
		</div>
		<?php
	}

	/* ---- Login page ----------------------------------------------------- */

	public static function login_assets() {
		wp_enqueue_style( 'bde-login-fonts', self::FONTS, array(), null );
		wp_enqueue_style( 'bde-login', BDE_URL . 'assets/login.css', array( 'login' ), BDE_VERSION );
	}

	public static function login_hero() {
		$photo = (int) get_theme_mod( 'bdc_hero_image' );
		$logo  = self::logo_url();
		?>
		<div class="bd-login-hero">
			<?php if ( $photo ) : ?>
				<?php echo wp_get_attachment_image( $photo, 'full', false, array( 'class' => 'bd-login-hero__img', 'alt' => '' ) ); ?>
			<?php endif; ?>
			<div class="bd-login-hero__content">
				<?php if ( $logo ) : ?>
					<img class="bd-login-hero__logo" src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
				<?php else : ?>
					<p class="bd-login-hero__name"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
				<?php endif; ?>
				<p class="bd-login-hero__title"><?php esc_html_e( 'Where Africa’s business leaders meet.', 'bd-events' ); ?></p>
				<p class="bd-login-hero__text"><?php esc_html_e( 'Sign in to manage events, registrations and your audience.', 'bd-events' ); ?></p>
			</div>
		</div>
		<?php
	}
}
