<?php
/**
 * [bd_organiser_dashboard]: organisers see their events, registrants, export and email tools.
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
	}

	public static function render() {
		if ( ! is_user_logged_in() ) {
			return self::login();
		}

		$event_id = isset( $_GET['event'] ) ? absint( $_GET['event'] ) : 0;

		ob_start();
		echo '<div class="bde-dash">';
		if ( $event_id ) {
			if ( bde_user_can_access_event( $event_id ) ) {
				self::event_view( $event_id );
			} else {
				echo '<p class="bde-dash__empty">' . esc_html__( 'You are not assigned to this event.', 'bd-events' ) . '</p>';
				echo '<p><a href="' . esc_url( bde_dashboard_url() ) . '">&larr; ' . esc_html__( 'Back to my events', 'bd-events' ) . '</a></p>';
			}
		} else {
			self::list_view();
		}
		echo '</div>';
		return ob_get_clean();
	}

	private static function login() {
		ob_start();
		echo '<div class="bde-dash bde-dash--login"><h2>' . esc_html__( 'Organiser sign in', 'bd-events' ) . '</h2>';
		echo '<p>' . esc_html__( 'Sign in to see the events assigned to you and their registrations.', 'bd-events' ) . '</p>';
		wp_login_form( array( 'redirect' => bde_dashboard_url() ) );
		echo '<p><a href="' . esc_url( wp_lostpassword_url( bde_dashboard_url() ) ) . '">' . esc_html__( 'Forgot your password?', 'bd-events' ) . '</a></p></div>';
		return ob_get_clean();
	}

	private static function header( $title, $subtitle = '' ) {
		$user = wp_get_current_user();
		?>
		<header class="bde-dash__header">
			<div>
				<p class="bde-dash__eyebrow">
					<?php
					/* translators: %s: user display name */
					printf( esc_html__( 'Signed in as %s', 'bd-events' ), esc_html( $user->display_name ) );
					?>
					· <a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Sign out', 'bd-events' ); ?></a>
				</p>
				<h2 class="bde-dash__title"><?php echo esc_html( $title ); ?></h2>
				<?php if ( $subtitle ) : ?>
					<p class="bde-dash__subtitle"><?php echo wp_kses_post( $subtitle ); ?></p>
				<?php endif; ?>
			</div>
		</header>
		<?php
	}

	private static function list_view() {
		$events = bde_get_user_events();
		self::header(
			bde_is_event_admin() ? __( 'All events', 'bd-events' ) : __( 'My events', 'bd-events' ),
			bde_is_event_admin() ? __( 'As an event admin you can see every event.', 'bd-events' ) : __( 'Events you have been assigned to by the events team.', 'bd-events' )
		);

		if ( ! $events ) {
			echo '<p class="bde-dash__empty">' . esc_html__( 'No events have been assigned to you yet.', 'bd-events' ) . '</p>';
			return;
		}

		$groups = array(
			'open'   => array(),
			'closed' => array(),
		);
		foreach ( $events as $event ) {
			$groups[ 'closed' === bde_event_state( $event->ID ) ? 'closed' : 'open' ][] = $event;
		}
		$titles = array(
			'open'   => __( 'Upcoming & live', 'bd-events' ),
			'closed' => __( 'Closed', 'bd-events' ),
		);

		foreach ( $groups as $key => $items ) {
			if ( ! $items ) {
				continue;
			}
			printf( '<h3 class="bde-dash__section">%s <span>%d</span></h3><div class="bde-dash__cards">', esc_html( $titles[ $key ] ), count( $items ) );
			foreach ( $items as $event ) {
				$state = bde_is_closed( $event->ID ) ? 'closed' : bde_event_state( $event->ID );
				?>
				<a class="bde-card" href="<?php echo esc_url( bde_dashboard_url( array( 'event' => $event->ID ) ) ); ?>">
					<span class="bde-pill bde-pill--<?php echo esc_attr( $state ); ?>"><?php echo esc_html( bde_state_label( $event->ID ) ); ?></span>
					<strong class="bde-card__title"><?php echo esc_html( get_the_title( $event ) ); ?></strong>
					<span class="bde-card__meta"><?php echo esc_html( bde_format_date_range( $event->ID ) ); ?></span>
					<span class="bde-card__meta"><?php echo esc_html( bde_location( $event->ID ) ); ?></span>
					<span class="bde-card__count">
						<?php
						$count = bde_count_registrations( $event->ID );
						/* translators: %s: number of registrations */
						echo esc_html( sprintf( _n( '%s registration', '%s registrations', $count, 'bd-events' ), number_format_i18n( $count ) ) );
						?>
					</span>
				</a>
				<?php
			}
			echo '</div>';
		}
	}

	private static function event_view( $event_id ) {
		$data   = bde_get_registrants( $event_id );
		$rows   = $data['rows'];
		$cols   = $data['columns'];
		$state  = bde_is_closed( $event_id ) ? 'closed' : bde_event_state( $event_id );
		$emails = get_post_meta( $event_id, '_bde_email_log', false );

		echo '<p class="bde-dash__back"><a href="' . esc_url( bde_dashboard_url() ) . '">&larr; ' . esc_html__( 'All my events', 'bd-events' ) . '</a></p>';
		self::header(
			get_the_title( $event_id ),
			sprintf(
				'<span class="bde-pill bde-pill--%1$s">%2$s</span> %3$s · %4$s · <a href="%5$s" target="_blank">%6$s</a>',
				esc_attr( $state ),
				esc_html( bde_state_label( $event_id ) ),
				esc_html( bde_format_date_range( $event_id ) ),
				esc_html( bde_location( $event_id ) ),
				esc_url( get_permalink( $event_id ) ),
				esc_html__( 'View event page', 'bd-events' )
			)
		);

		self::notice();

		$last = $rows ? $rows[0]['_registered'] : '';
		?>
		<div class="bde-stats">
			<div><span><?php esc_html_e( 'Registrations', 'bd-events' ); ?></span><strong><?php echo esc_html( number_format_i18n( count( $rows ) ) ); ?></strong></div>
			<div><span><?php esc_html_e( 'Latest registration', 'bd-events' ); ?></span><strong><?php echo esc_html( $last ? mysql2date( 'j M, g:i a', $last ) : '—' ); ?></strong></div>
			<div><span><?php esc_html_e( 'Emails sent', 'bd-events' ); ?></span><strong><?php echo esc_html( number_format_i18n( count( $emails ) ) ); ?></strong></div>
		</div>

		<section class="bde-panel">
			<div class="bde-toolbar">
				<h3><?php esc_html_e( 'Registrants', 'bd-events' ); ?></h3>
				<input type="search" class="bde-search" data-bde-search placeholder="<?php esc_attr_e( 'Search registrants…', 'bd-events' ); ?>" aria-label="<?php esc_attr_e( 'Search registrants', 'bd-events' ); ?>">
				<form method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="bde_export">
					<input type="hidden" name="event" value="<?php echo (int) $event_id; ?>">
					<?php wp_nonce_field( 'bde_export_' . $event_id, '_wpnonce', false ); ?>
					<button type="submit" class="bde-button" <?php disabled( ! $rows ); ?>><?php esc_html_e( 'Export CSV', 'bd-events' ); ?></button>
				</form>
			</div>

			<?php if ( ! $rows ) : ?>
				<p class="bde-dash__empty"><?php esc_html_e( 'No one has registered yet.', 'bd-events' ); ?></p>
			<?php else : ?>
				<p class="bde-count" data-bde-count data-total="<?php echo count( $rows ); ?>"></p>
				<div class="bde-table-wrap">
					<table class="bde-table" data-bde-table>
						<thead>
							<tr>
								<th data-type="number" aria-sort="none"><button type="button">#</button></th>
								<?php foreach ( $cols as $label ) : ?>
									<th aria-sort="none"><button type="button"><?php echo esc_html( $label ); ?></button></th>
								<?php endforeach; ?>
								<th data-type="date" aria-sort="descending"><button type="button"><?php esc_html_e( 'Registered', 'bd-events' ); ?></button></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $rows as $i => $row ) : ?>
								<tr>
									<td><?php echo (int) ( count( $rows ) - $i ); ?></td>
									<?php foreach ( array_keys( $cols ) as $key ) : ?>
										<td><?php echo esc_html( isset( $row[ $key ] ) ? $row[ $key ] : '' ); ?></td>
									<?php endforeach; ?>
									<td data-value="<?php echo esc_attr( $row['_registered'] ); ?>"><?php echo esc_html( mysql2date( 'j M Y, g:i a', $row['_registered'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>

		<?php self::email_panel( $event_id, count( $rows ), $emails ); ?>
		<?php
	}

	private static function email_panel( $event_id, $count, $emails ) {
		?>
		<section class="bde-panel" id="bde-email">
			<div class="bde-toolbar"><h3><?php esc_html_e( 'Email registrants', 'bd-events' ); ?></h3></div>
			<?php if ( ! BDE_CRM::available() ) : ?>
				<p class="bde-dash__empty"><?php esc_html_e( 'Email sending needs FluentCRM. Ask the site administrator to activate it.', 'bd-events' ); ?></p>
			<?php elseif ( ! $count ) : ?>
				<p class="bde-dash__empty"><?php esc_html_e( 'You can email registrants once people have registered.', 'bd-events' ); ?></p>
			<?php else : ?>
				<form class="bde-email-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="bde_send_email">
					<input type="hidden" name="event" value="<?php echo (int) $event_id; ?>">
					<?php wp_nonce_field( 'bde_send_email_' . $event_id ); ?>
					<label for="bde-subject"><?php esc_html_e( 'Subject', 'bd-events' ); ?></label>
					<input type="text" id="bde-subject" name="subject" required maxlength="200">
					<label for="bde-message"><?php esc_html_e( 'Message', 'bd-events' ); ?></label>
					<textarea id="bde-message" name="message" rows="9" required></textarea>
					<p class="bde-hint"><?php echo wp_kses_post( __( 'Personalise with <code>{{contact.first_name}}</code>. FluentCRM adds the unsubscribe link and only sends to subscribed contacts.', 'bd-events' ) ); ?></p>
					<label class="bde-confirm">
						<input type="checkbox" name="confirm" value="1" required>
						<?php
						/* translators: %s: number of registrants */
						echo esc_html( sprintf( _n( 'Send this email to %s registrant now', 'Send this email to %s registrants now', $count, 'bd-events' ), number_format_i18n( $count ) ) );
						?>
					</label>
					<button type="submit" class="bde-button bde-button--primary"><?php esc_html_e( 'Send email', 'bd-events' ); ?></button>
				</form>
			<?php endif; ?>

			<?php if ( $emails ) : ?>
				<h4 class="bde-history-title"><?php esc_html_e( 'Sent emails', 'bd-events' ); ?></h4>
				<ul class="bde-history">
					<?php foreach ( array_reverse( $emails ) as $log ) : ?>
						<?php
						$user   = get_userdata( (int) $log['user'] );
						$status = BDE_Mailer::campaign_status( (int) $log['campaign_id'] );
						?>
						<li>
							<strong><?php echo esc_html( $log['subject'] ); ?></strong>
							<span>
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: date, 2: sender name, 3: status */
										__( '%1$s by %2$s · %3$s', 'bd-events' ),
										wp_date( 'j M Y, g:i a', (int) $log['time'] ),
										$user ? $user->display_name : '—',
										$status
									)
								);
								?>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
		<?php
	}

	private static function notice() {
		$key = 'bde_notice_' . get_current_user_id();
		$msg = get_transient( $key );
		if ( ! $msg ) {
			return;
		}
		delete_transient( $key );
		printf( '<div class="bde-notice bde-notice--%s" role="status">%s</div>', esc_attr( $msg['type'] ), esc_html( $msg['text'] ) );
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
