<?php
/**
 * [bd_organiser_dashboard]: the organiser's profile dashboard.
 *
 * Overview: welcome, next event, key numbers, their events and latest registrations.
 * Event view: registrants (search, sort, export), email composer and sent emails.
 * All registrants: everyone across the user's events, filterable by event.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Dashboard {

	public static function init() {
		add_shortcode( 'bd_organiser_dashboard', array( __CLASS__, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function assets() {
		$post = get_post();
		if ( ! is_singular() || ! $post || ! has_shortcode( $post->post_content, 'bd_organiser_dashboard' ) ) {
			return;
		}
		wp_enqueue_style( 'bde-dashboard', BDE_URL . 'assets/dashboard.css', array(), BDE_VERSION );
		wp_enqueue_script( 'bde-dashboard', BDE_URL . 'assets/dashboard.js', array(), BDE_VERSION, true );
		BDE_Insights::assets();
		BDE_Email_Editor::assets();
	}

	public static function render() {
		if ( ! is_user_logged_in() ) {
			return self::login();
		}

		$user     = wp_get_current_user();
		$events   = bde_get_user_events();
		$event_id = isset( $_GET['event'] ) ? absint( $_GET['event'] ) : 0;
		$view     = isset( $_GET['view'] ) ? sanitize_key( $_GET['view'] ) : '';

		ob_start();
		echo '<div class="bdo">';
		self::sidebar( $user, $events, $event_id ? $event_id : $view );
		echo '<main class="bdo-main">';
		self::notice();
		if ( ! $event_id && 'registrants' === $view ) {
			self::all_view( $events );
		} elseif ( $event_id && bde_user_can_access_event( $event_id ) ) {
			self::event_view( $event_id );
		} elseif ( $event_id ) {
			self::empty_state( __( 'You’re not assigned to this event', 'bd-events' ), __( 'Ask the events team to add you as an organiser if you need access.', 'bd-events' ), bde_dashboard_url(), __( 'Back to overview', 'bd-events' ) );
		} else {
			self::overview( $user, $events );
		}
		echo '</main></div>';
		return ob_get_clean();
	}

	/* ---- Shared pieces -------------------------------------------------- */

	private static function initials( $user ) {
		$first = trim( (string) $user->first_name );
		$last  = trim( (string) $user->last_name );
		if ( $first || $last ) {
			return mb_strtoupper( mb_substr( $first, 0, 1 ) . mb_substr( $last, 0, 1 ) );
		}
		$parts = preg_split( '/[\s._-]+/', trim( $user->display_name ) );
		return mb_strtoupper( mb_substr( $parts[0], 0, 1 ) . ( isset( $parts[1] ) ? mb_substr( $parts[1], 0, 1 ) : '' ) );
	}

	private static function first_name( $user ) {
		if ( $user->first_name ) {
			return $user->first_name;
		}
		$parts = preg_split( '/\s+/', trim( $user->display_name ) );
		return $parts[0];
	}

	private static function state( $event_id ) {
		return bde_is_closed( $event_id ) ? 'closed' : bde_event_state( $event_id );
	}

	private static function pill( $event_id ) {
		printf( '<span class="bdo-pill bdo-pill--%s">%s</span>', esc_attr( self::state( $event_id ) ), esc_html( bde_state_label( $event_id ) ) );
	}

	private static function thumb( $event_id, $class = 'bdo-thumb' ) {
		if ( has_post_thumbnail( $event_id ) ) {
			echo get_the_post_thumbnail( $event_id, 'medium', array( 'class' => $class, 'alt' => '' ) );
		} else {
			printf( '<span class="%s %s--empty">%s</span>', esc_attr( $class ), esc_attr( $class ), esc_html( mb_substr( get_the_title( $event_id ), 0, 1 ) ) );
		}
	}

	private static function icon( $name ) {
		$paths = array(
			'grid'     => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
			'calendar' => '<rect x="3" y="4.5" width="18" height="16" rx="2.5"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/>',
			'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
			'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6 6 0 0 0-4-5.6"/>',
			'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
			'trend'    => '<path d="M3 17l6-6 4 4 8-8M15 7h6v6"/>',
			'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'logout'   => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l-5-5 5-5M5 12h11"/>',
			'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
			'download' => '<path d="M12 4v11M7 10l5 5 5-5M4 20h16"/>',
			'pin'      => '<path d="M12 21s-7-6.1-7-11.5a7 7 0 0 1 14 0C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
			'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
			'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
			'back'     => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
			'send'     => '<path d="M21 3L10 14M21 3l-7 18-4-7-7-4z"/>',
		);
		return '<svg class="bdo-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[ $name ] . '</svg>';
	}

	private static function empty_state( $title, $text, $url = '', $label = '' ) {
		?>
		<div class="bdo-empty">
			<span class="bdo-empty__mark" aria-hidden="true"><?php echo self::icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<h3><?php echo esc_html( $title ); ?></h3>
			<p><?php echo esc_html( $text ); ?></p>
			<?php if ( $url ) : ?>
				<a class="bdo-btn bdo-btn--dark" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ---- Sign-in -------------------------------------------------------- */

	private static function login() {
		ob_start();
		?>
		<div class="bdo-login">
			<div class="bdo-login__intro">
				<p class="bdo-eyebrow"><?php esc_html_e( 'Organiser portal', 'bd-events' ); ?></p>
				<h1 class="bdo-login__title"><?php esc_html_e( 'Your events, your audience, one place.', 'bd-events' ); ?></h1>
				<ul class="bdo-login__features">
					<li><?php echo self::icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><strong><?php esc_html_e( 'Your events', 'bd-events' ); ?></strong> <?php esc_html_e( 'Every event the team has assigned to you.', 'bd-events' ); ?></span></li>
					<li><?php echo self::icon( 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><strong><?php esc_html_e( 'Registrants', 'bd-events' ); ?></strong> <?php esc_html_e( 'Search, sort and export to CSV.', 'bd-events' ); ?></span></li>
					<li><?php echo self::icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><strong><?php esc_html_e( 'Email', 'bd-events' ); ?></strong> <?php esc_html_e( 'Send updates to everyone who registered.', 'bd-events' ); ?></span></li>
				</ul>
			</div>
			<div class="bdo-login__card">
				<h2><?php esc_html_e( 'Sign in', 'bd-events' ); ?></h2>
				<p><?php esc_html_e( 'Use the account the events team created for you.', 'bd-events' ); ?></p>
				<?php
				wp_login_form(
					array(
						'redirect'       => bde_dashboard_url(),
						'label_username' => __( 'Email or username', 'bd-events' ),
						'label_log_in'   => __( 'Sign in', 'bd-events' ),
					)
				);
				?>
				<a class="bdo-login__lost" href="<?php echo esc_url( wp_lostpassword_url( bde_dashboard_url() ) ); ?>"><?php esc_html_e( 'Forgot your password?', 'bd-events' ); ?></a>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/* ---- Sidebar -------------------------------------------------------- */

	private static function sidebar( $user, $events, $current ) {
		$total = 0;
		foreach ( $events as $event ) {
			$total += bde_count_registrations( $event->ID );
		}
		$admin = bde_is_event_admin( $user->ID );
		?>
		<aside class="bdo-side">
			<div class="bdo-profile">
				<div class="bdo-profile__cover" aria-hidden="true"></div>
				<span class="bdo-avatar" aria-hidden="true"><?php echo esc_html( self::initials( $user ) ); ?></span>
				<h2 class="bdo-profile__name"><?php echo esc_html( $user->display_name ); ?></h2>
				<p class="bdo-profile__role"><?php $admin ? esc_html_e( 'Events admin', 'bd-events' ) : esc_html_e( 'Event organiser', 'bd-events' ); ?></p>
				<p class="bdo-profile__email"><?php echo esc_html( $user->user_email ); ?></p>
				<dl class="bdo-profile__stats">
					<div><dt><?php esc_html_e( 'Events', 'bd-events' ); ?></dt><dd><?php echo esc_html( number_format_i18n( count( $events ) ) ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Registrants', 'bd-events' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $total ) ); ?></dd></div>
				</dl>
			</div>

			<nav class="bdo-nav" aria-label="<?php esc_attr_e( 'Dashboard', 'bd-events' ); ?>">
				<a class="bdo-nav__link<?php echo $current ? '' : ' is-active'; ?>" href="<?php echo esc_url( bde_dashboard_url() ); ?>"><?php echo self::icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Overview', 'bd-events' ); ?></a>
				<a class="bdo-nav__link<?php echo 'registrants' === $current ? ' is-active' : ''; ?>" href="<?php echo esc_url( bde_dashboard_url( array( 'view' => 'registrants' ) ) ); ?>"><?php echo self::icon( 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'All registrants', 'bd-events' ); ?><span class="bdo-nav__count"><?php echo esc_html( number_format_i18n( $total ) ); ?></span></a>
				<?php if ( $events ) : ?>
					<p class="bdo-nav__label"><?php $admin ? esc_html_e( 'All events', 'bd-events' ) : esc_html_e( 'My events', 'bd-events' ); ?></p>
					<div class="bdo-nav__events">
						<?php foreach ( $events as $event ) : ?>
							<a class="bdo-nav__event<?php echo $current === $event->ID ? ' is-active' : ''; ?>" href="<?php echo esc_url( bde_dashboard_url( array( 'event' => $event->ID ) ) ); ?>">
								<span class="bdo-dot bdo-dot--<?php echo esc_attr( self::state( $event->ID ) ); ?>" aria-hidden="true"></span>
								<span class="bdo-nav__title"><?php echo esc_html( get_the_title( $event ) ); ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</nav>

			<a class="bdo-signout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php echo self::icon( 'logout' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Sign out', 'bd-events' ); ?></a>
		</aside>
		<?php
	}

	/* ---- Overview ------------------------------------------------------- */

	private static function overview( $user, $events ) {
		$ids     = array_map( 'intval', wp_list_pluck( $events, 'ID' ) );
		$admin   = bde_is_event_admin( $user->ID );
		$daily   = BDE_Insights::daily( $ids, 60 );
		$week    = array_sum( array_slice( $daily, -7 ) );
		$prev    = array_sum( array_slice( $daily, -14, 7 ) );
		$total   = array_sum( BDE_Insights::counts( $ids ) );
		$groups  = BDE_Insights::event_rows(
			$events,
			function ( $id ) {
				return bde_dashboard_url( array( 'event' => $id ) );
			}
		);
		$open    = count( $groups['upcoming'] );
		// The nearest event that hasn't ended.
		$next_id = $groups['upcoming'] ? $groups['upcoming'][0]['id'] : 0;

		$summary = $open
			/* translators: 1: number of upcoming events, 2: number of registrations this week */
			? sprintf( _n( '%1$s upcoming event · %2$s new registrations this week', '%1$s upcoming events · %2$s new registrations this week', $open, 'bd-events' ), number_format_i18n( $open ), number_format_i18n( $week ) )
			: __( 'No upcoming events right now. New assignments from the events team will appear here.', 'bd-events' );
		?>
		<div class="bdi bdi--organiser">
			<?php
			BDE_Insights::hero(
				self::first_name( $user ),
				$summary,
				array_filter(
					array(
						$total ? array( __( 'All registrants', 'bd-events' ), bde_dashboard_url( array( 'view' => 'registrants' ) ), 'users', true ) : null,
						array( __( 'Events calendar', 'bd-events' ), get_post_type_archive_link( BDE_POST_TYPE ), 'calendar', false, true ),
						$admin ? array( __( 'Admin', 'bd-events' ), admin_url(), 'edit' ) : null,
					)
				)
			);

			BDE_Insights::kpis(
				array(
					array(
						'label' => $admin ? __( 'All events', 'bd-events' ) : __( 'Your events', 'bd-events' ),
						'value' => count( $events ),
						'icon'  => 'calendar',
						/* translators: %s: number of upcoming events */
						'note'  => sprintf( _n( '%s still to happen', '%s still to happen', $open, 'bd-events' ), number_format_i18n( $open ) ),
					),
					array(
						'label' => __( 'Registrants', 'bd-events' ),
						'value' => $total,
						'icon'  => 'users',
						'url'   => $total ? bde_dashboard_url( array( 'view' => 'registrants' ) ) : '',
						'note'  => __( 'Across your events', 'bd-events' ),
						'spark' => array_slice( $daily, -14 ),
					),
					array(
						'label'  => __( 'Last 7 days', 'bd-events' ),
						'value'  => $week,
						'icon'   => 'trend',
						'delta'  => $week - $prev,
						'spark'  => array_slice( $daily, -7 ),
						'accent' => true,
					),
					array(
						'label' => __( 'Emails sent', 'bd-events' ),
						'value' => self::emails_sent( $ids ),
						'icon'  => 'mail',
						'note'  => __( 'To your registrants', 'bd-events' ),
					),
				)
			);
			?>
			<div class="bdi-grid">
				<div class="bdi-col">
					<?php
					BDE_Insights::next_up(
						$next_id,
						$next_id ? array(
							array( __( 'Registrants', 'bd-events' ), bde_dashboard_url( array( 'event' => $next_id ) ), true ),
							array( __( 'Email them', 'bd-events' ), bde_dashboard_url( array( 'event' => $next_id ) ) . '#bde-email' ),
							array( __( 'Event page', 'bd-events' ), get_permalink( $next_id ), false, true ),
						) : array(),
						__( 'When the events team assigns you to an event, it will show up here.', 'bd-events' )
					);
					BDE_Insights::events( $groups, $admin ? __( 'All events', 'bd-events' ) : __( 'Your events', 'bd-events' ) );
					?>
				</div>
				<div class="bdi-col">
					<?php
					BDE_Insights::chart( $daily );
					BDE_Insights::feed( bde_recent_registrations( 8, $ids ), __( 'Latest sign-ups', 'bd-events' ), array( __( 'View all', 'bd-events' ), bde_dashboard_url( array( 'view' => 'registrants' ) ) ) );
					?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Emails sent to registrants of these events.
	 */
	private static function emails_sent( array $ids ) {
		if ( ! $ids ) {
			return 0;
		}
		global $wpdb;
		$t = bde_campaigns_table();
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE event_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . ')' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- integers only.
	}

	/* ---- Event view ----------------------------------------------------- */

	private static function event_view( $event_id ) {
		$data   = bde_get_registrants( $event_id );
		$rows   = $data['rows'];
		$cols   = $data['columns'];
		$emails = BDE_Mail_Queue::for_event( $event_id );
		$week   = bde_count_registrations_since( time() - 7 * DAY_IN_SECONDS, array( $event_id ) );
		$last   = $rows ? strtotime( get_gmt_from_date( max( wp_list_pluck( $rows, '_registered' ) ) ) . ' UTC' ) : 0;
		?>
		<a class="bdo-back" href="<?php echo esc_url( bde_dashboard_url() ); ?>"><?php echo self::icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Overview', 'bd-events' ); ?></a>

		<section class="bdo-event-head">
			<?php self::thumb( $event_id, 'bdo-event-head__img' ); ?>
			<div class="bdo-event-head__body">
				<div class="bdo-event-head__tags"><?php self::pill( $event_id ); ?></div>
				<h1 class="bdo-event-head__title"><?php echo esc_html( get_the_title( $event_id ) ); ?></h1>
				<p class="bdo-event-head__meta">
					<span><?php echo self::icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( bde_format_date_range( $event_id ) ); ?></span>
					<span><?php echo self::icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( bde_format_time_range( $event_id ) ); ?></span>
					<?php if ( bde_location( $event_id ) ) : ?>
						<span><?php echo self::icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( bde_location( $event_id ) ); ?></span>
					<?php endif; ?>
				</p>
			</div>
			<div class="bdo-event-head__actions">
				<a class="bdo-btn" href="<?php echo esc_url( get_permalink( $event_id ) ); ?>" target="_blank"><?php esc_html_e( 'Event page', 'bd-events' ); ?><?php echo self::icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<form method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="bde_export">
					<input type="hidden" name="event" value="<?php echo (int) $event_id; ?>">
					<?php wp_nonce_field( 'bde_export_' . $event_id, '_wpnonce', false ); ?>
					<button type="submit" class="bdo-btn bdo-btn--dark" <?php disabled( ! $rows ); ?>><?php echo self::icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Export CSV', 'bd-events' ); ?></button>
				</form>
			</div>
		</section>

		<div class="bdi bdi--inline">
			<?php
			$daily = BDE_Insights::daily( array( $event_id ), 14 );
			BDE_Insights::kpis(
				array(
					array(
						'label' => __( 'Registrants', 'bd-events' ),
						'value' => count( $rows ),
						'icon'  => 'users',
						'note'  => __( 'Signed up so far', 'bd-events' ),
						'spark' => $daily,
					),
					array(
						'label'  => __( 'Last 7 days', 'bd-events' ),
						'value'  => $week,
						'icon'   => 'trend',
						'delta'  => $week - array_sum( array_slice( $daily, 0, 7 ) ),
						'spark'  => array_slice( $daily, -7 ),
						'accent' => true,
					),
					array(
						'label' => __( 'Latest sign-up', 'bd-events' ),
						'text'  => $last ? human_time_diff( $last ) : '—',
						'icon'  => 'clock',
						/* translators: %s: date and time of the latest registration */
						'note'  => $last ? sprintf( __( 'ago · %s', 'bd-events' ), wp_date( 'j M, g:i a', $last ) ) : __( 'No sign-ups yet', 'bd-events' ),
					),
					array(
						'label' => __( 'Emails sent', 'bd-events' ),
						'value' => count( $emails ),
						'icon'  => 'mail',
						'note'  => __( 'To registrants', 'bd-events' ),
					),
				)
			);
			?>
		</div>

		<div class="bdo-tabs" role="tablist" data-bdo-tabs-nav>
			<button type="button" role="tab" class="is-active" aria-selected="true" data-bdo-view="registrants"><?php echo self::icon( 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Registrants', 'bd-events' ); ?> <span><?php echo count( $rows ); ?></span></button>
			<button type="button" role="tab" aria-selected="false" data-bdo-view="email"><?php echo self::icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Email registrants', 'bd-events' ); ?></button>
			<button type="button" role="tab" aria-selected="false" data-bdo-view="sent"><?php echo self::icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Sent emails', 'bd-events' ); ?> <span><?php echo count( $emails ); ?></span></button>
		</div>

		<section class="bdo-panel" data-bdo-section="registrants">
			<?php if ( ! $rows ) : ?>
				<?php self::empty_state( __( 'No one has registered yet', 'bd-events' ), __( 'Share the event page and sign-ups will appear here.', 'bd-events' ), get_permalink( $event_id ), __( 'Open event page', 'bd-events' ) ); ?>
			<?php else : ?>
				<?php self::registrants( $event_id, $cols, $rows ); ?>
			<?php endif; ?>
		</section>

		<section class="bdo-panel" id="bde-email" data-bdo-section="email" hidden>
			<?php self::email_panel( $event_id, count( $rows ) ); ?>
		</section>

		<section class="bdo-panel" data-bdo-section="sent" hidden>
			<?php if ( $emails ) : ?>
				<ul class="bdo-sent">
					<?php foreach ( $emails as $campaign ) : ?>
						<?php
						$sender = get_userdata( (int) $campaign->created_by );
						$done   = $campaign->total ? min( 100, round( ( $campaign->sent + $campaign->failed ) / $campaign->total * 100 ) ) : 100;
						?>
						<li>
							<span class="bdo-sent__icon"><?php echo self::icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<span class="bdo-sent__main">
								<strong><?php echo esc_html( $campaign->subject ); ?></strong>
								<span>
									<?php
									/* translators: 1: date, 2: sender name, 3: who it went to */
									echo esc_html( sprintf( __( '%1$s · by %2$s · %3$s', 'bd-events' ), get_date_from_gmt( $campaign->created_at, 'j M Y, g:i a' ), $sender ? $sender->display_name : '—', 'selected' === $campaign->audience ? __( 'selected registrants', 'bd-events' ) : __( 'all registrants', 'bd-events' ) ) );
									?>
								</span>
								<?php if ( in_array( $campaign->status, array( 'queued', 'sending' ), true ) ) : ?>
									<span class="bdo-sent__bar" aria-hidden="true"><span style="width:<?php echo (int) $done; ?>%"></span></span>
								<?php endif; ?>
							</span>
							<span class="bdo-pill bdo-pill--<?php echo esc_attr( 'sent' === $campaign->status ? 'upcoming' : ( 'cancelled' === $campaign->status ? 'closed' : 'live' ) ); ?>"><?php echo esc_html( BDE_Mail_Queue::label( $campaign ) ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<?php self::empty_state( __( 'No emails sent yet', 'bd-events' ), __( 'Emails you send to registrants will be listed here with their status.', 'bd-events' ) ); ?>
			<?php endif; ?>
		</section>
		<?php
	}

	/* ---- All registrants ----------------------------------------------- */

	private static function all_view( $events ) {
		$ids    = array_map( 'intval', wp_list_pluck( $events, 'ID' ) );
		$data   = bde_all_registrants( $ids );
		$rows   = $data['rows'];
		$people = count( array_unique( array_filter( array_map( 'strtolower', wp_list_pluck( $rows, '_email' ) ) ) ) );
		$with   = count( array_unique( wp_list_pluck( $rows, '_event' ) ) );
		$week   = bde_count_registrations_since( time() - 7 * DAY_IN_SECONDS, $ids );
		?>
		<a class="bdo-back" href="<?php echo esc_url( bde_dashboard_url() ); ?>"><?php echo self::icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Overview', 'bd-events' ); ?></a>

		<section class="bdo-event-head bdo-event-head--all">
			<span class="bdo-event-head__mark" aria-hidden="true"><?php echo self::icon( 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<div class="bdo-event-head__body">
				<h1 class="bdo-event-head__title"><?php esc_html_e( 'All registrants', 'bd-events' ); ?></h1>
				<p class="bdo-event-head__meta">
					<span>
						<?php
						echo esc_html(
							bde_is_event_admin()
								? __( 'Everyone who has registered for any event. Filter by event, status or date, then export or email them.', 'bd-events' )
								: __( 'Everyone who has registered for your events. Filter by event, status or date, then export or email them.', 'bd-events' )
						);
						?>
					</span>
				</p>
			</div>
		</section>

		<div class="bdi bdi--inline">
			<?php
			$daily = BDE_Insights::daily( $ids, 14 );
			BDE_Insights::kpis(
				array(
					array(
						'label' => __( 'Registrations', 'bd-events' ),
						'value' => count( $rows ),
						'icon'  => 'users',
						'note'  => __( 'Across all events', 'bd-events' ),
						'spark' => $daily,
					),
					array(
						'label' => __( 'People', 'bd-events' ),
						'value' => $people,
						'icon'  => 'user',
						'note'  => __( 'Unique emails', 'bd-events' ),
					),
					array(
						'label'  => __( 'Last 7 days', 'bd-events' ),
						'value'  => $week,
						'icon'   => 'trend',
						'delta'  => $week - array_sum( array_slice( $daily, 0, 7 ) ),
						'spark'  => array_slice( $daily, -7 ),
						'accent' => true,
					),
					array(
						'label' => __( 'Events', 'bd-events' ),
						'value' => $with,
						'icon'  => 'calendar',
						'note'  => __( 'With sign-ups', 'bd-events' ),
					),
				)
			);
			?>
		</div>

		<div class="bdo-tabs" role="tablist" data-bdo-tabs-nav>
			<button type="button" role="tab" class="is-active" aria-selected="true" data-bdo-view="registrants"><?php echo self::icon( 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Registrants', 'bd-events' ); ?> <span><?php echo count( $rows ); ?></span></button>
			<button type="button" role="tab" aria-selected="false" data-bdo-view="email"><?php echo self::icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Email selected', 'bd-events' ); ?></button>
		</div>

		<section class="bdo-panel" data-bdo-section="registrants">
			<?php if ( ! $rows ) : ?>
				<?php self::empty_state( __( 'No one has registered yet', 'bd-events' ), __( 'Sign-ups for every event will appear here.', 'bd-events' ) ); ?>
			<?php else : ?>
				<?php self::registrants( 0, $data['columns'], $rows ); ?>
			<?php endif; ?>
		</section>

		<section class="bdo-panel" id="bde-email" data-bdo-section="email" hidden>
			<?php self::email_panel( 0, 0 ); ?>
		</section>
		<?php
	}

	/**
	 * Columns worth a dropdown filter: a handful of repeated answers (ticket type, sector, city…).
	 *
	 * @return array<string, string[]> Column key => sorted distinct values.
	 */
	private static function filter_columns( $cols, $rows ) {
		$out = array();
		if ( count( $rows ) < 3 ) {
			return $out;
		}
		foreach ( $cols as $key => $label ) {
			if ( preg_match( '/e-?mail|phone|mobile|tel|name|address|message|comment|note|url|website|link/i', $label . ' ' . $key ) ) {
				continue;
			}
			$values = array();
			foreach ( $rows as $row ) {
				$value = isset( $row[ $key ] ) ? trim( (string) $row[ $key ] ) : '';
				if ( '' !== $value && mb_strlen( $value ) <= 60 ) {
					$values[ $value ] = true;
				}
			}
			if ( count( $values ) >= 2 && count( $values ) <= 12 && count( $values ) < count( $rows ) ) {
				$values = array_keys( $values );
				natcasesort( $values );
				$out[ $key ] = array_values( $values );
			}
			if ( count( $out ) >= 4 ) {
				break;
			}
		}
		return $out;
	}

	private static function registrants( $event_id, $cols, $rows ) {
		$keys     = array_keys( $cols );
		$filters  = $event_id ? self::filter_columns( $cols, $rows ) : array();
		// All registrants: filter by event and by whether it has happened.
		$event_options = array();
		foreach ( $event_id ? array() : $rows as $row ) {
			$event_options[ $row['_event'] ] = $row['event'] . ( $row['_event_date'] ? ' · ' . $row['_event_date'] : '' );
		}
		natcasesort( $event_options );
		$name_col = 0;
		foreach ( $keys as $i => $key ) {
			if ( preg_match( '/name/i', $cols[ $key ] . ' ' . $key ) ) {
				$name_col = $i;
				break;
			}
		}
		?>
		<div class="bdo-filters" data-bde-filters data-today="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>">
			<div class="bdo-filters__row">
				<label class="bdo-search">
					<?php echo self::icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="search" data-bde-search placeholder="<?php esc_attr_e( 'Search by name, email, company…', 'bd-events' ); ?>" aria-label="<?php esc_attr_e( 'Search registrants', 'bd-events' ); ?>">
				</label>
				<label class="bdo-select">
					<span><?php esc_html_e( 'Sort', 'bd-events' ); ?></span>
					<select data-bde-sort aria-label="<?php esc_attr_e( 'Sort registrants', 'bd-events' ); ?>">
						<option value="date-desc"><?php esc_html_e( 'Newest first', 'bd-events' ); ?></option>
						<option value="date-asc"><?php esc_html_e( 'Oldest first', 'bd-events' ); ?></option>
						<option value="name-asc"><?php esc_html_e( 'Name A–Z', 'bd-events' ); ?></option>
						<option value="name-desc"><?php esc_html_e( 'Name Z–A', 'bd-events' ); ?></option>
					</select>
				</label>
				<button type="button" class="bdo-btn" data-bde-export="shown"><?php echo self::icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span data-bde-export-label><?php esc_html_e( 'Export list', 'bd-events' ); ?></span></button>
			</div>

			<div class="bdo-filters__row bdo-filters__row--chips">
				<div class="bdo-chipset" role="group" aria-label="<?php esc_attr_e( 'Registration date', 'bd-events' ); ?>">
					<span class="bdo-chipset__label"><?php echo self::icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Registered', 'bd-events' ); ?></span>
					<?php
					foreach ( array(
						'all'    => __( 'Any time', 'bd-events' ),
						'today'  => __( 'Today', 'bd-events' ),
						'7'      => __( 'Last 7 days', 'bd-events' ),
						'30'     => __( 'Last 30 days', 'bd-events' ),
						'custom' => __( 'Pick dates', 'bd-events' ),
					) as $value => $label ) :
						?>
						<button type="button" class="bdo-chip<?php echo 'all' === $value ? ' is-active' : ''; ?>" data-bde-range="<?php echo esc_attr( $value ); ?>" aria-pressed="<?php echo 'all' === $value ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
					<?php endforeach; ?>
					<span class="bdo-daterange" data-bde-custom hidden>
						<input type="date" data-bde-from aria-label="<?php esc_attr_e( 'From', 'bd-events' ); ?>">
						<span aria-hidden="true">→</span>
						<input type="date" data-bde-to aria-label="<?php esc_attr_e( 'To', 'bd-events' ); ?>">
					</span>
				</div>
				<?php if ( $event_options ) : ?>
					<label class="bdo-select bdo-select--filter bdo-select--event">
						<span><?php esc_html_e( 'Event', 'bd-events' ); ?></span>
						<select data-bde-filter data-bde-filter-attr="data-event">
							<option value=""><?php esc_html_e( 'All events', 'bd-events' ); ?></option>
							<?php foreach ( $event_options as $value => $label ) : ?>
								<option value="<?php echo (int) $value; ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label class="bdo-select bdo-select--filter">
						<span><?php esc_html_e( 'Status', 'bd-events' ); ?></span>
						<select data-bde-filter data-bde-filter-attr="data-state">
							<option value=""><?php esc_html_e( 'All', 'bd-events' ); ?></option>
							<option value="open"><?php esc_html_e( 'Upcoming', 'bd-events' ); ?></option>
							<option value="closed"><?php esc_html_e( 'Ended', 'bd-events' ); ?></option>
						</select>
					</label>
				<?php endif; ?>
				<?php foreach ( $filters as $key => $values ) : ?>
					<label class="bdo-select bdo-select--filter">
						<span><?php echo esc_html( $cols[ $key ] ); ?></span>
						<select data-bde-filter="<?php echo (int) array_search( $key, $keys, true ) + 2; ?>">
							<option value=""><?php esc_html_e( 'All', 'bd-events' ); ?></option>
							<?php foreach ( $values as $value ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $value ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endforeach; ?>
				<button type="button" class="bdo-linkbtn" data-bde-reset hidden><?php esc_html_e( 'Clear filters', 'bd-events' ); ?></button>
			</div>
		</div>

		<div class="bdo-selectbar" data-bde-selectbar hidden>
			<span class="bdo-selectbar__count"><strong data-bde-selected-count>0</strong> <?php esc_html_e( 'selected', 'bd-events' ); ?></span>
			<button type="button" class="bdo-btn bdo-btn--accent" data-bde-email-selected><?php echo self::icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Email selected', 'bd-events' ); ?></button>
			<button type="button" class="bdo-btn bdo-btn--onink" data-bde-export="selected"><?php echo self::icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Export selected', 'bd-events' ); ?></button>
			<button type="button" class="bdo-linkbtn bdo-linkbtn--light" data-bde-clear><?php esc_html_e( 'Clear selection', 'bd-events' ); ?></button>
		</div>

		<p class="bdo-count" data-bde-count></p>

		<div class="bdo-table-wrap">
			<table class="bdo-table" data-bde-table data-name-col="<?php echo (int) $name_col + 2; ?>">
				<thead>
					<tr>
						<th class="bdo-table__check"><input type="checkbox" data-bde-check-all aria-label="<?php esc_attr_e( 'Select all shown', 'bd-events' ); ?>"></th>
						<th data-type="number" aria-sort="none"><button type="button">#</button></th>
						<?php foreach ( $cols as $label ) : ?>
							<th aria-sort="none"><button type="button"><?php echo esc_html( $label ); ?></button></th>
						<?php endforeach; ?>
						<th data-type="date" aria-sort="descending" data-bde-date-col><button type="button"><?php esc_html_e( 'Registered', 'bd-events' ); ?></button></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $i => $row ) : ?>
						<?php
						$contact = array( 'email' => $row['_email'] );
						$label   = isset( $row[ $keys[ $name_col ] ] ) ? $row[ $keys[ $name_col ] ] : '';
						?>
						<tr data-id="<?php echo (int) $row['_id']; ?>"<?php echo $event_id ? '' : ' data-event="' . (int) $row['_event'] . '" data-state="' . esc_attr( $row['_state'] ) . '"'; ?> data-date="<?php echo esc_attr( $row['_registered'] ); ?>" data-email="<?php echo esc_attr( isset( $contact['email'] ) ? $contact['email'] : '' ); ?>" data-label="<?php echo esc_attr( $label ); ?>">
							<td class="bdo-table__check"><input type="checkbox" data-bde-check aria-label="<?php esc_attr_e( 'Select', 'bd-events' ); ?>"></td>
							<td class="bdo-table__num"><?php echo (int) ( count( $rows ) - $i ); ?></td>
							<?php foreach ( $keys as $key ) : ?>
								<?php if ( ! $event_id && 'event' === $key ) : ?>
									<td class="bdo-table__event"><a href="<?php echo esc_url( bde_dashboard_url( array( 'event' => $row['_event'] ) ) ); ?>"><?php echo esc_html( $row['event'] ); ?></a><?php echo $row['_event_date'] ? '<small>' . esc_html( $row['_event_date'] ) . '</small>' : ''; ?></td>
								<?php else : ?>
									<td><?php echo bde_entry_cell( $row, $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in bde_entry_cell(). ?></td>
								<?php endif; ?>
							<?php endforeach; ?>
							<td data-value="<?php echo esc_attr( $row['_registered'] ); ?>"><?php echo esc_html( mysql2date( 'j M Y, g:i a', $row['_registered'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<div class="bdo-noresults" data-bde-noresults hidden>
				<strong><?php esc_html_e( 'No registrants match these filters', 'bd-events' ); ?></strong>
				<button type="button" class="bdo-linkbtn" data-bde-reset><?php esc_html_e( 'Clear filters', 'bd-events' ); ?></button>
			</div>
		</div>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-bde-export-form hidden>
			<input type="hidden" name="action" value="<?php echo $event_id ? 'bde_export' : 'bde_export_all'; ?>">
			<input type="hidden" name="event" value="<?php echo (int) $event_id; ?>">
			<input type="hidden" name="ids" value="">
			<?php wp_nonce_field( $event_id ? 'bde_export_' . $event_id : 'bde_export_all', '_wpnonce', false ); ?>
		</form>
		<?php
	}

	private static function email_panel( $event_id, $count ) {
		$draft = BDE_Mailer::get_draft( $event_id );
		?>
		<div class="bdo-compose">
			<form class="bdo-compose__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="bde_send_email">
				<input type="hidden" name="event" value="<?php echo (int) $event_id; ?>">
				<?php wp_nonce_field( 'bde_send_email_' . $event_id ); ?>
				<input type="hidden" name="recipients" value="" data-bde-recipients>
				<div class="bdo-compose__to">
					<span class="bdo-compose__tolabel"><?php esc_html_e( 'To', 'bd-events' ); ?></span>
					<div class="bdo-seg bdo-seg--sm" role="radiogroup" aria-label="<?php esc_attr_e( 'Recipients', 'bd-events' ); ?>" data-bde-audience>
						<?php // All registrants sends only to a selection; "everyone" is per event. ?>
						<label class="is-active"<?php echo $event_id ? '' : ' hidden'; ?>><input type="radio" name="audience" value="all" checked>
							<?php
							echo esc_html(
								$count
									/* translators: %s: number of registrants */
									? sprintf( _n( '%s registrant', 'All %s registrants', $count, 'bd-events' ), number_format_i18n( $count ) )
									: __( 'All registrants', 'bd-events' )
							);
							?>
						</label>
						<label class="is-disabled"><input type="radio" name="audience" value="selected" disabled><?php esc_html_e( 'Selected', 'bd-events' ); ?> <b data-bde-selected-count>0</b></label>
					</div>
				</div>
				<div class="bdo-recipients" data-bde-recipient-list hidden>
					<ul data-bde-recipient-chips></ul>
					<button type="button" class="bdo-linkbtn" data-bde-change-selection><?php esc_html_e( 'Change selection', 'bd-events' ); ?></button>
				</div>
				<p class="bdo-compose__hint" data-bde-select-hint>
					<?php
					$event_id
						? esc_html_e( 'To email only some people, tick them in the Registrants list and choose “Email selected”.', 'bd-events' )
						: esc_html_e( 'Tick people in the Registrants list first. Filter the list and tick the box at the top to select everyone shown.', 'bd-events' );
					?>
				</p>
				<?php if ( ! $count && $event_id ) : ?>
					<p class="bdo-compose__note"><?php esc_html_e( 'Nobody has registered yet, so sending to everyone is locked. You can still write your email and send yourself a test.', 'bd-events' ); ?></p>
				<?php endif; ?>
				<label class="bdo-field">
					<span><?php esc_html_e( 'Subject', 'bd-events' ); ?></span>
					<input type="text" name="subject" required maxlength="200" value="<?php echo esc_attr( $draft['subject'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Your seat is confirmed: what to expect on the day', 'bd-events' ); ?>">
				</label>
				<?php
				$html_draft = isset( $draft['format'] ) && 'html' === $draft['format'];
				BDE_Email_Editor::render(
					array(
						'id'           => 'bde_blast_message',
						'format_name'  => 'format',
						'message_name' => 'message_text',
						'html_name'    => 'message_html',
						'format'       => $html_draft ? 'html' : 'visual',
						'message'      => $html_draft ? '' : $draft['message'],
						'html'         => $html_draft ? $draft['message'] : '',
						'event_id'     => $event_id,
						'preview'      => false,
						'html_hint'    => __( 'Paste a complete email design from your email tool. An unsubscribe footer is added automatically if your HTML doesn’t include one. Scripts and forms are removed.', 'bd-events' ),
					)
				);
				?>

				<div class="bdo-compose__test">
					<div>
						<strong><?php esc_html_e( 'Check it first', 'bd-events' ); ?></strong>
						<span>
							<?php
							/* translators: %s: the organiser's email address */
							echo esc_html( sprintf( __( 'Sends this draft only to %s, exactly as registrants will see it.', 'bd-events' ), wp_get_current_user()->user_email ) );
							?>
						</span>
					</div>
					<button type="submit" name="bde_test" value="1" class="bdo-btn" formnovalidate><?php echo self::icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Send me a test', 'bd-events' ); ?></button>
				</div>

				<div class="bdo-compose__send<?php echo $count ? '' : ' is-locked'; ?>">
					<label class="bdo-check">
						<input type="checkbox" name="confirm" value="1" required <?php disabled( ! $count ); ?>>
						<span data-bde-confirm-text data-all="<?php esc_attr_e( 'I’ve checked this email and want to send it to everyone now', 'bd-events' ); ?>" data-selected="<?php esc_attr_e( 'I’ve checked this email and want to send it to the selected people now', 'bd-events' ); ?>"><?php esc_html_e( 'I’ve checked this email and want to send it to everyone now', 'bd-events' ); ?></span>
					</label>
					<button type="submit" class="bdo-btn bdo-btn--accent" <?php disabled( ! $count ); ?>><?php echo self::icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Send email', 'bd-events' ); ?></button>
				</div>
			</form>
			<aside class="bdo-compose__tips">
				<h3><?php esc_html_e( 'Good to know', 'bd-events' ); ?></h3>
				<ul>
					<li><?php esc_html_e( 'Use the Insert buttons to greet each person by name or add the event’s date, venue and link.', 'bd-events' ); ?></li>
					<li><?php esc_html_e( 'An unsubscribe link is added automatically.', 'bd-events' ); ?></li>
					<li><?php esc_html_e( 'People who unsubscribed earlier won’t receive it.', 'bd-events' ); ?></li>
					<li><?php esc_html_e( 'Send yourself a test first: it uses the same design and footer as the real email.', 'bd-events' ); ?></li>
					<?php if ( $event_id ) : ?>
						<li><?php esc_html_e( 'Emails go out in the background within minutes; progress shows under Sent emails.', 'bd-events' ); ?></li>
					<?php else : ?>
						<li><?php esc_html_e( 'Each person gets the email for the event they registered for, so the event’s date, venue and link fill in correctly. Someone selected twice gets it once.', 'bd-events' ); ?></li>
						<li><?php esc_html_e( 'Emails go out in the background within minutes; progress shows under each event’s Sent emails.', 'bd-events' ); ?></li>
					<?php endif; ?>
				</ul>
			</aside>
		</div>
		<?php
	}

	/* ---- Notices -------------------------------------------------------- */

	private static function notice() {
		$key = 'bde_notice_' . get_current_user_id();
		$msg = get_transient( $key );
		if ( ! $msg ) {
			return;
		}
		delete_transient( $key );
		printf( '<div class="bdo-notice bdo-notice--%s" role="status">%s</div>', esc_attr( $msg['type'] ), esc_html( $msg['text'] ) );
	}

	public static function flash( $type, $text ) {
		set_transient(
			'bde_notice_' . get_current_user_id(),
			array(
				'type' => $type,
				'text' => $text,
			),
			MINUTE_IN_SECONDS * 5
		);
	}
}
