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
		// Only the site's own Dashboard: /wp-admin/user/ and /wp-admin/network/ also fire
		// load-index.php, and on a single site WordPress redirects those after this hook.
		if ( ! current_user_can( 'edit_posts' ) || is_user_admin() || is_network_admin() ) {
			return;
		}
		global $title, $parent_file;
		$title       = __( 'Dashboard', 'bd-events' );
		$parent_file = 'index.php';

		BDE_Insights::assets();
		require_once ABSPATH . 'wp-admin/admin-header.php';
		self::render_dashboard();
		require_once ABSPATH . 'wp-admin/admin-footer.php';
		exit;
	}

	private static function render_dashboard() {
		$user     = wp_get_current_user();
		$daily    = BDE_Insights::daily( null, 60 );
		$last14   = array_slice( $daily, -14 );
		$week     = array_sum( array_slice( $daily, -7 ) );
		$prev     = array_sum( array_slice( $daily, -14, 7 ) );
		$upcoming = bde_query_events( 'upcoming', array( 'posts_per_page' => 1, 'fields' => 'ids' ) )->found_posts;
		$past     = bde_query_events( 'past', array( 'posts_per_page' => 1, 'fields' => 'ids' ) )->found_posts;
		$contacts = BDE_Contacts::counts()['subscribed'];
		$roles    = count_users();
		$orgs     = isset( $roles['avail_roles'][ BDE_ROLE ] ) ? (int) $roles['avail_roles'][ BDE_ROLE ] : 0;
		$new_url  = admin_url( 'post-new.php?post_type=' . BDE_POST_TYPE );
		$events   = get_posts(
			array(
				'post_type'   => BDE_POST_TYPE,
				'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'numberposts' => -1,
			)
		);
		$name     = $user->first_name ? $user->first_name : $user->display_name;
		?>
		<div class="wrap bdi bdi--admin">
			<?php
			BDE_Insights::hero(
				$name,
				sprintf(
					/* translators: 1: upcoming events, 2: registrations this week */
					__( '%1$s upcoming events · %2$s registrations this week', 'bd-events' ),
					number_format_i18n( $upcoming ),
					number_format_i18n( $week )
				),
				array_filter(
					array(
						array( __( 'Create event', 'bd-events' ), $new_url, 'plus', true ),
						post_type_exists( 'bd_gallery' ) ? array( __( 'New gallery', 'bd-events' ), admin_url( 'post-new.php?post_type=bd_gallery' ), 'camera' ) : null,
						array( __( 'Email contacts', 'bd-events' ), admin_url( 'admin.php?page=bde-mailing-new' ), 'mail' ),
						array( __( 'View site', 'bd-events' ), home_url( '/' ), 'external', false, true ),
					)
				)
			);

			BDE_Insights::kpis(
				array(
					array(
						'label' => __( 'Upcoming events', 'bd-events' ),
						'value' => $upcoming,
						'icon'  => 'calendar',
						'url'   => admin_url( 'edit.php?post_type=' . BDE_POST_TYPE ),
						/* translators: %s: number of events */
						'note'  => sprintf( _n( '%s event convened so far', '%s events convened so far', $past, 'bd-events' ), number_format_i18n( $past ) ),
					),
					array(
						'label' => __( 'Registrations', 'bd-events' ),
						'value' => self::total_registrations(),
						'icon'  => 'users',
						'url'   => bde_dashboard_url( array( 'view' => 'registrants' ) ),
						'note'  => __( 'All time, across every event', 'bd-events' ),
						'spark' => $last14,
					),
					array(
						'label'  => __( 'Last 7 days', 'bd-events' ),
						'value'  => $week,
						'icon'   => 'trend',
						'url'    => bde_dashboard_url( array( 'view' => 'registrants' ) ),
						'delta'  => $week - $prev,
						'spark'  => array_slice( $daily, -7 ),
						'accent' => true,
					),
					array(
						'label' => __( 'Subscribed contacts', 'bd-events' ),
						'value' => (int) $contacts,
						'icon'  => 'mail',
						'url'   => admin_url( 'admin.php?page=bde-contacts' ),
						'note'  => __( 'On your mailing list', 'bd-events' ),
					),
				)
			);

			BDE_Insights::share_link(
				__( 'Organiser dashboard link', 'bd-events' ),
				__( 'Send this to your organisers. They sign in here to see their events, download registrants and email attendees.', 'bd-events' ),
				bde_dashboard_url(),
				array(
					array( __( 'Add organiser', 'bd-events' ), admin_url( 'user-new.php' ), 'plus' ),
					array( __( 'Open', 'bd-events' ), bde_dashboard_url(), 'external' ),
				)
			);
			?>

			<div class="bdi-grid">
				<div class="bdi-col">
					<?php
					$next_id = bde_next_event_id();
					BDE_Insights::next_up(
						$next_id,
						$next_id ? array(
							array( __( 'Edit event', 'bd-events' ), get_edit_post_link( $next_id ), true ),
							array( __( 'Registrants', 'bd-events' ), bde_dashboard_url( array( 'event' => $next_id ) ), false, true ),
							array( __( 'View page', 'bd-events' ), get_permalink( $next_id ), false, true ),
						) : array(),
						__( 'Create the next event and it will appear here.', 'bd-events' ),
						array( __( '+ Create event', 'bd-events' ), $new_url )
					);
					BDE_Insights::events(
						BDE_Insights::event_rows( $events, 'get_edit_post_link' ),
						__( 'Events', 'bd-events' ),
						array( __( 'Manage', 'bd-events' ), admin_url( 'edit.php?post_type=' . BDE_POST_TYPE ) )
					);
					?>
				</div>
				<div class="bdi-col">
					<?php
					BDE_Insights::chart( $daily );
					BDE_Insights::feed( bde_recent_registrations( 8 ), __( 'Latest sign-ups', 'bd-events' ), array( __( 'All registrants', 'bd-events' ), bde_dashboard_url( array( 'view' => 'registrants' ) ) ) );
					?>
				</div>
			</div>

			<?php
			BDE_Insights::shortcuts(
				array_filter(
					array(
						array( __( 'Events', 'bd-events' ), admin_url( 'edit.php?post_type=' . BDE_POST_TYPE ), 'calendar', __( 'Create and manage', 'bd-events' ) ),
						post_type_exists( 'bd_gallery' ) ? array( __( 'Galleries', 'bd-events' ), admin_url( 'edit.php?post_type=bd_gallery' ), 'camera', __( 'Photos from events', 'bd-events' ) ) : null,
						array( __( 'Speakers', 'bd-events' ), admin_url( 'edit.php?post_type=bd_speaker' ), 'mic', __( 'Faces on the home page', 'bd-events' ) ),
						/* translators: %d: count */
						array( __( 'Organisers', 'bd-events' ), admin_url( 'users.php?role=' . BDE_ROLE ), 'shield', sprintf( _n( '%d account', '%d accounts', $orgs, 'bd-events' ), $orgs ) ),
						array( __( 'Forms', 'bd-events' ), admin_url( 'edit.php?post_type=' . BDE_Forms::POST_TYPE ), 'form', __( 'Contact, newsletter, entries', 'bd-events' ) ),
						array( __( 'Mailing', 'bd-events' ), admin_url( 'admin.php?page=bde-mailing' ), 'mail', __( 'Contacts and campaigns', 'bd-events' ) ),
						array( __( 'Home page', 'bd-events' ), admin_url( 'admin.php?page=bdc-hero' ), 'home', __( 'Sections and content', 'bd-events' ) ),
					)
				)
			);
			?>
		</div>
		<?php
	}

	private static function total_registrations() {
		global $wpdb;
		$t = bde_entries_table();
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE event_id > 0 AND status <> 'trash'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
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
