<?php
/**
 * Mailing in the admin: Campaigns, New email, Contacts and Settings (with the Fluent import).
 */

defined( 'ABSPATH' ) || exit;

class BDE_Mailing_Admin {

	const CAP = 'edit_others_posts';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		foreach ( array( 'campaign_send', 'campaign_cancel', 'campaign_retry', 'queue_run', 'contact_action', 'contact_add', 'contacts_export', 'contacts_import', 'mail_settings', 'mail_test', 'migrate' ) as $action ) {
			add_action( 'admin_post_bde_' . $action, array( __CLASS__, $action ) );
		}
	}

	private static function pages() {
		return array( 'bde-mailing', 'bde-mailing-new', 'bde-contacts', 'bde-mail-settings' );
	}

	private static function current_page() {
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return in_array( $page, self::pages(), true ) ? $page : '';
	}

	public static function menu() {
		add_menu_page( __( 'Mailing', 'bd-events' ), __( 'Mailing', 'bd-events' ), self::CAP, 'bde-mailing', array( __CLASS__, 'campaigns_page' ), 'dashicons-email-alt', 26 );
		add_submenu_page( 'bde-mailing', __( 'Campaigns', 'bd-events' ), __( 'Campaigns', 'bd-events' ), self::CAP, 'bde-mailing', array( __CLASS__, 'campaigns_page' ) );
		add_submenu_page( 'bde-mailing', __( 'New email', 'bd-events' ), __( 'New email', 'bd-events' ), self::CAP, 'bde-mailing-new', array( __CLASS__, 'compose_page' ) );
		add_submenu_page( 'bde-mailing', __( 'Contacts', 'bd-events' ), __( 'Contacts', 'bd-events' ), self::CAP, 'bde-contacts', array( __CLASS__, 'contacts_page' ) );
		add_submenu_page( 'bde-mailing', __( 'Mail settings', 'bd-events' ), __( 'Settings', 'bd-events' ), 'manage_options', 'bde-mail-settings', array( __CLASS__, 'settings_page' ) );
	}

	public static function body_class( $classes ) {
		return self::current_page() ? $classes . ' bde-editor-screen bde-mailing-screen' : $classes;
	}

	public static function assets() {
		if ( ! self::current_page() ) {
			return;
		}
		wp_enqueue_style( 'bde-editor-fonts', 'https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,400..800&family=Big+Shoulders:opsz,wght@10..72,700..900&display=swap', array(), null );
		wp_enqueue_style( 'bde-editor', BDE_URL . 'assets/editor.css', array(), BDE_VERSION );
		wp_enqueue_style( 'bde-mailing', BDE_URL . 'assets/mailing.css', array( 'bde-editor' ), BDE_VERSION );
		if ( 'bde-mailing-new' === self::current_page() ) {
			BDE_Email_Editor::assets();
		}
	}

	/* ---- Shared pieces ------------------------------------------------------- */

	private static function bar( $title, $kicker, $actions = '' ) {
		?>
		<header class="bde-ed__bar">
			<div class="bde-ed__heading">
				<span class="bde-ed__status bde-ed__status--publish"><?php echo esc_html( $kicker ); ?></span>
				<h1><?php echo esc_html( $title ); ?></h1>
			</div>
			<nav class="bdm-tabs" aria-label="<?php esc_attr_e( 'Mailing', 'bd-events' ); ?>">
				<?php
				$tabs = array(
					'bde-mailing'       => __( 'Campaigns', 'bd-events' ),
					'bde-mailing-new'   => __( 'New email', 'bd-events' ),
					'bde-contacts'      => __( 'Contacts', 'bd-events' ),
					'bde-mail-settings' => __( 'Settings', 'bd-events' ),
				);
				foreach ( $tabs as $slug => $label ) {
					if ( 'bde-mail-settings' === $slug && ! current_user_can( 'manage_options' ) ) {
						continue;
					}
					printf( '<a href="%s" class="%s">%s</a>', esc_url( admin_url( 'admin.php?page=' . $slug ) ), self::current_page() === $slug ? 'is-active' : '', esc_html( $label ) );
				}
				?>
			</nav>
			<div class="bde-ed__actions"><?php echo $actions; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by callers from escaped parts. ?></div>
		</header>
		<?php
		self::notice();
	}

	private static function notice() {
		$key = 'bde_admin_notice_' . get_current_user_id();
		$msg = get_transient( $key );
		if ( $msg ) {
			delete_transient( $key );
			printf( '<div class="bdm-notice bdm-notice--%s" role="status">%s</div>', esc_attr( $msg['type'] ), esc_html( $msg['text'] ) );
		}
	}

	private static function flash( $type, $text ) {
		set_transient(
			'bde_admin_notice_' . get_current_user_id(),
			array(
				'type' => $type,
				'text' => $text,
			),
			5 * MINUTE_IN_SECONDS
		);
	}

	private static function guard( $nonce, $cap = self::CAP ) {
		check_admin_referer( $nonce );
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'bd-events' ), 403 );
		}
	}

	private static function back( $page, $args = array() ) {
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php?page=' . $page ) ) );
		exit;
	}

	private static function kpi( $label, $value, $note = '', $accent = false ) {
		?>
		<div class="bdm-kpi<?php echo $accent ? ' bdm-kpi--accent' : ''; ?>">
			<span><?php echo esc_html( $label ); ?></span>
			<strong><?php echo esc_html( $value ); ?></strong>
			<?php if ( $note ) : ?>
				<small><?php echo esc_html( $note ); ?></small>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Subjects keep their name placeholders until sending; show them in words.
	 */
	private static function readable( $subject ) {
		return strtr(
			$subject,
			array(
				'{first_name}' => __( '[First name]', 'bd-events' ),
				'{last_name}'  => __( '[Last name]', 'bd-events' ),
				'{full_name}'  => __( '[Full name]', 'bd-events' ),
				'{email}'      => __( '[Email]', 'bd-events' ),
			)
		);
	}

	private static function audience_label( $campaign ) {
		switch ( $campaign->audience ) {
			case 'newsletter':
				return __( 'Newsletter subscribers', 'bd-events' );
			case 'all':
				return __( 'All contacts', 'bd-events' );
			case 'selected':
				/* translators: %s: event */
				return sprintf( __( 'Selected registrants · %s', 'bd-events' ), get_the_title( $campaign->event_id ) );
		}
		/* translators: %s: event */
		return sprintf( __( 'Registrants · %s', 'bd-events' ), get_the_title( $campaign->event_id ) );
	}

	/* ---- Campaigns ------------------------------------------------------------- */

	public static function campaigns_page() {
		global $wpdb;
		$view = isset( $_GET['campaign'] ) ? absint( $_GET['campaign'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $view ) {
			self::campaign_view( $view );
			return;
		}
		$s         = BDE_Mail_Queue::settings();
		$counts    = BDE_Contacts::counts();
		$last_day  = BDE_Mail_Queue::sent_last_day();
		$pending   = BDE_Mail_Queue::pending_count();
		$t         = bde_campaigns_table();
		$campaigns = $wpdb->get_results( "SELECT * FROM $t ORDER BY id DESC LIMIT 50" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$new_btn   = '<a class="bde-btn bde-btn--primary" href="' . esc_url( admin_url( 'admin.php?page=bde-mailing-new' ) ) . '">' . esc_html__( '+ New email', 'bd-events' ) . '</a>';
		?>
		<div class="bde-ed bdm">
			<?php self::bar( __( 'Campaigns', 'bd-events' ), __( 'Mailing', 'bd-events' ), $new_btn ); ?>
			<div class="bdm-wrap">
				<section class="bdm-kpis">
					<?php
					self::kpi( __( 'Subscribed contacts', 'bd-events' ), number_format_i18n( $counts['subscribed'] ), sprintf( /* translators: %s: count */ __( '%s unsubscribed', 'bd-events' ), number_format_i18n( $counts['unsubscribed'] ) ) );
					self::kpi( __( 'Newsletter list', 'bd-events' ), number_format_i18n( $counts['newsletter'] ), __( 'Subscribed to updates', 'bd-events' ) );
					self::kpi( __( 'Sent in 24 hours', 'bd-events' ), number_format_i18n( $last_day ), sprintf( /* translators: %s: limit */ __( 'Daily limit %s', 'bd-events' ), number_format_i18n( (int) $s['daily_limit'] ) ) );
					self::kpi( __( 'Waiting to send', 'bd-events' ), number_format_i18n( $pending ), sprintf( /* translators: %s: per minute */ __( 'Sending %s a minute', 'bd-events' ), number_format_i18n( (int) $s['per_minute'] ) ), $pending > 0 );
					?>
				</section>

				<?php if ( $pending ) : ?>
					<div class="bdm-queue">
						<span class="bdm-queue__pulse" aria-hidden="true"></span>
						<p>
							<?php
							$minutes = (int) ceil( $pending / max( 1, (int) $s['per_minute'] ) );
							/* translators: 1: emails waiting, 2: minutes */
							echo esc_html( sprintf( _n( '%1$s email is waiting. At the current speed that takes about %2$s minute.', '%1$s emails are waiting. At the current speed that takes about %2$s minutes.', $pending, 'bd-events' ), number_format_i18n( $pending ), number_format_i18n( $minutes ) ) );
							if ( $last_day >= (int) $s['daily_limit'] ) {
								echo ' ' . esc_html__( 'The 24-hour limit has been reached; sending resumes automatically.', 'bd-events' );
							}
							?>
						</p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="bde_queue_run">
							<?php wp_nonce_field( 'bde_queue_run' ); ?>
							<button type="submit" class="bde-btn bde-btn--soft"><?php esc_html_e( 'Send next batch now', 'bd-events' ); ?></button>
						</form>
					</div>
				<?php endif; ?>

				<section class="bde-card bdm-card">
					<?php if ( ! $campaigns ) : ?>
						<div class="bdm-empty">
							<span aria-hidden="true">✉</span>
							<h2><?php esc_html_e( 'No emails sent yet', 'bd-events' ); ?></h2>
							<p><?php esc_html_e( 'Emails sent from here or by organisers from their dashboard will appear here with their progress.', 'bd-events' ); ?></p>
							<?php echo $new_btn; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above. ?>
						</div>
					<?php else : ?>
						<table class="bdm-table">
							<thead><tr><th><?php esc_html_e( 'Email', 'bd-events' ); ?></th><th><?php esc_html_e( 'Progress', 'bd-events' ); ?></th><th><?php esc_html_e( 'Sent by', 'bd-events' ); ?></th><th><?php esc_html_e( 'Date', 'bd-events' ); ?></th><th></th></tr></thead>
							<tbody>
								<?php foreach ( $campaigns as $c ) : ?>
									<?php
									$user = get_userdata( (int) $c->created_by );
									$pct  = $c->total ? min( 100, round( ( $c->sent + $c->failed ) / $c->total * 100 ) ) : 100;
									?>
									<tr>
										<td>
											<a class="bdm-subject" href="<?php echo esc_url( admin_url( 'admin.php?page=bde-mailing&campaign=' . (int) $c->id ) ); ?>"><?php echo esc_html( self::readable( $c->subject ) ); ?></a>
											<small><?php echo esc_html( self::audience_label( $c ) ); ?></small>
										</td>
										<td class="bdm-progress-cell">
											<span class="bdm-pill bdm-pill--<?php echo esc_attr( $c->status ); ?>"><?php echo esc_html( BDE_Mail_Queue::label( $c ) ); ?></span>
											<span class="bdm-bar"><span style="width:<?php echo (int) $pct; ?>%"></span></span>
										</td>
										<td><?php echo esc_html( $user ? $user->display_name : '—' ); ?></td>
										<td><?php echo esc_html( get_date_from_gmt( $c->created_at, 'j M Y, g:i a' ) ); ?></td>
										<td class="bdm-actions"><?php self::campaign_actions( $c ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</section>
			</div>
		</div>
		<?php
	}

	private static function campaign_actions( $c ) {
		$form = function ( $action, $label, $class = '' ) use ( $c ) {
			printf(
				'<form method="post" action="%1$s"><input type="hidden" name="action" value="bde_%2$s"><input type="hidden" name="campaign" value="%3$d">%4$s<button type="submit" class="bdm-link %5$s">%6$s</button></form>',
				esc_url( admin_url( 'admin-post.php' ) ),
				esc_attr( $action ),
				(int) $c->id,
				wp_nonce_field( 'bde_' . $action . '_' . $c->id, '_wpnonce', true, false ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_attr( $class ),
				esc_html( $label )
			);
		};
		if ( in_array( $c->status, array( 'queued', 'sending' ), true ) ) {
			$form( 'campaign_cancel', __( 'Cancel', 'bd-events' ), 'is-danger' );
		}
		if ( (int) $c->failed ) {
			$form( 'campaign_retry', __( 'Retry failed', 'bd-events' ) );
		}
	}

	private static function campaign_view( $id ) {
		global $wpdb;
		$c = BDE_Mail_Queue::get( $id );
		if ( ! $c ) {
			echo '<div class="wrap"><p>' . esc_html__( 'That email no longer exists.', 'bd-events' ) . '</p></div>';
			return;
		}
		$r          = bde_recipients_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$recipients = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $r WHERE campaign_id = %d ORDER BY FIELD(status, 'failed', 'pending', 'skipped', 'sent', 'cancelled'), id LIMIT 500", $id ) );
		$back       = '<a class="bde-btn bde-btn--ghost" href="' . esc_url( admin_url( 'admin.php?page=bde-mailing' ) ) . '">' . esc_html__( '← All campaigns', 'bd-events' ) . '</a>';
		?>
		<div class="bde-ed bdm">
			<?php self::bar( self::readable( $c->subject ), BDE_Mail_Queue::label( $c ), $back ); ?>
			<div class="bdm-wrap bdm-split">
				<section class="bde-card bdm-card">
					<h2 class="bdm-h2"><?php esc_html_e( 'Recipients', 'bd-events' ); ?></h2>
					<p class="bdm-sub"><?php echo esc_html( self::audience_label( $c ) ); ?></p>
					<?php if ( ! $recipients ) : ?>
						<p class="bdm-sub"><?php esc_html_e( 'This email was sent before the new mailing system, so there’s no per-person log.', 'bd-events' ); ?></p>
					<?php else : ?>
						<table class="bdm-table bdm-table--compact">
							<thead><tr><th><?php esc_html_e( 'Email', 'bd-events' ); ?></th><th><?php esc_html_e( 'Status', 'bd-events' ); ?></th><th><?php esc_html_e( 'When / why', 'bd-events' ); ?></th></tr></thead>
							<tbody>
								<?php foreach ( $recipients as $row ) : ?>
									<tr>
										<td><?php echo esc_html( $row->email ); ?></td>
										<td><span class="bdm-pill bdm-pill--<?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( ucfirst( $row->status ) ); ?></span></td>
										<td><?php echo esc_html( $row->sent_at ? get_date_from_gmt( $row->sent_at, 'j M, g:i a' ) : $row->error ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</section>
				<aside class="bde-card bdm-card bdm-preview">
					<h2 class="bdm-h2"><?php esc_html_e( 'Preview', 'bd-events' ); ?></h2>
					<?php if ( $c->body ) : ?>
						<?php
						$user = wp_get_current_user();
						$mail = BDE_Mail_Queue::personalise(
							$c,
							array(
								'first_name' => $user->first_name ? $user->first_name : $user->display_name,
								'last_name'  => $user->last_name,
								'email'      => $user->user_email,
							),
							'#'
						);
						?>
						<iframe sandbox title="<?php esc_attr_e( 'Email preview', 'bd-events' ); ?>" srcdoc="<?php echo esc_attr( $mail['html'] ); ?>"></iframe>
					<?php else : ?>
						<p class="bdm-sub"><?php esc_html_e( 'No preview for emails sent through FluentCRM.', 'bd-events' ); ?></p>
					<?php endif; ?>
					<div class="bdm-actions bdm-actions--row"><?php self::campaign_actions( $c ); ?></div>
				</aside>
			</div>
		</div>
		<?php
	}

	public static function campaign_cancel() {
		$id = isset( $_POST['campaign'] ) ? absint( $_POST['campaign'] ) : 0;
		self::guard( 'bde_campaign_cancel_' . $id );
		BDE_Mail_Queue::cancel( $id );
		self::flash( 'success', __( 'Cancelled. Emails already sent can’t be recalled; the rest won’t go out.', 'bd-events' ) );
		self::back( 'bde-mailing' );
	}

	public static function campaign_retry() {
		$id = isset( $_POST['campaign'] ) ? absint( $_POST['campaign'] ) : 0;
		self::guard( 'bde_campaign_retry_' . $id );
		$count = BDE_Mail_Queue::retry_failed( $id );
		/* translators: %d: count */
		self::flash( 'success', sprintf( _n( '%d email will be tried again.', '%d emails will be tried again.', $count, 'bd-events' ), $count ) );
		self::back( 'bde-mailing' );
	}

	public static function queue_run() {
		self::guard( 'bde_queue_run' );
		delete_transient( 'bde_queue_lock' );
		$sent = BDE_Mail_Queue::process();
		/* translators: %d: count */
		self::flash( 'success', sprintf( _n( 'Sent %d email.', 'Sent %d emails.', $sent, 'bd-events' ), $sent ) );
		self::back( 'bde-mailing' );
	}

	/* ---- New email ----------------------------------------------------------- */

	public static function compose_page() {
		$counts = BDE_Contacts::counts();
		$events = get_posts( array( 'post_type' => BDE_POST_TYPE, 'post_status' => array( 'publish', 'future' ), 'numberposts' => 100, 'meta_key' => '_bde_start_ts', 'orderby' => 'meta_value_num', 'order' => 'DESC' ) );
		$draft  = get_transient( 'bde_admin_draft_' . get_current_user_id() );
		$draft  = wp_parse_args( is_array( $draft ) ? $draft : array(), array( 'audience' => 'newsletter', 'event' => 0, 'subject' => '', 'message' => '', 'format' => 'visual' ) );
		?>
		<div class="bde-ed bdm">
			<?php self::bar( __( 'New email', 'bd-events' ), __( 'Mailing', 'bd-events' ) ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bdm-wrap bdm-split">
				<input type="hidden" name="action" value="bde_campaign_send">
				<?php wp_nonce_field( 'bde_campaign_send' ); ?>
				<div>
					<section class="bde-card">
						<header class="bde-card__head"><span class="bde-card__num">01</span><div><h2><?php esc_html_e( 'Who gets it', 'bd-events' ); ?></h2><p><?php esc_html_e( 'People who unsubscribed are always left out.', 'bd-events' ); ?></p></div></header>
						<div class="bdm-audience">
							<?php
							$options = array(
								'newsletter' => array( __( 'Newsletter subscribers', 'bd-events' ), $counts['newsletter'] ),
								'all'        => array( __( 'All subscribed contacts', 'bd-events' ), $counts['subscribed'] ),
								'event'      => array( __( 'Registrants of an event', 'bd-events' ), null ),
							);
							foreach ( $options as $value => $option ) :
								?>
								<label class="bde-mode<?php echo $draft['audience'] === $value ? ' is-active' : ''; ?>">
									<input type="radio" name="audience" value="<?php echo esc_attr( $value ); ?>" <?php checked( $draft['audience'], $value ); ?> data-bdm-audience>
									<span class="bde-mode__text"><strong><?php echo esc_html( $option[0] ); ?></strong><small><?php echo null === $option[1] ? esc_html__( 'Choose the event below', 'bd-events' ) : esc_html( sprintf( /* translators: %s: count */ _n( '%s person', '%s people', $option[1], 'bd-events' ), number_format_i18n( $option[1] ) ) ); ?></small></span>
								</label>
							<?php endforeach; ?>
						</div>
						<label class="bde-field bdm-event" data-bdm-event <?php echo 'event' === $draft['audience'] ? '' : 'hidden'; ?>>
							<span class="bdm-label"><?php esc_html_e( 'Event', 'bd-events' ); ?></span>
							<select name="event">
								<?php foreach ( $events as $event ) : ?>
									<option value="<?php echo (int) $event->ID; ?>" <?php selected( (int) $draft['event'], $event->ID ); ?>><?php echo esc_html( get_the_title( $event ) . ' (' . number_format_i18n( bde_count_registrations( $event->ID ) ) . ')' ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</section>

					<section class="bde-card">
						<header class="bde-card__head"><span class="bde-card__num">02</span><div><h2><?php esc_html_e( 'Message', 'bd-events' ); ?></h2><p><?php esc_html_e( 'Use the Insert buttons to personalise it.', 'bd-events' ); ?></p></div></header>
						<div class="bde-field">
							<label for="bdm-subject"><?php esc_html_e( 'Subject', 'bd-events' ); ?></label>
							<input type="text" id="bdm-subject" name="subject" maxlength="200" value="<?php echo esc_attr( $draft['subject'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Save the date: the BusinessDay CEO Forum is back', 'bd-events' ); ?>">
						</div>
						<?php
						BDE_Email_Editor::render(
							array(
								'id'           => 'bdm_message',
								'format_name'  => 'format',
								'message_name' => 'message_text',
								'html_name'    => 'message_html',
								'format'       => $draft['format'],
								'message'      => 'html' === $draft['format'] ? '' : $draft['message'],
								'html'         => 'html' === $draft['format'] ? $draft['message'] : '',
								'preview'      => false,
								'html_hint'    => __( 'Paste a complete email design. An unsubscribe footer is added unless your design includes {unsubscribe_url}. Scripts and forms are removed.', 'bd-events' ),
							)
						);
						?>
					</section>
				</div>
				<aside class="bdm-side">
					<section class="bde-card">
						<h2 class="bdm-h2"><?php esc_html_e( 'Send', 'bd-events' ); ?></h2>
						<p class="bdm-sub">
							<?php
							/* translators: %s: email */
							echo esc_html( sprintf( __( 'Send a test to %s first: it looks exactly like the real thing.', 'bd-events' ), wp_get_current_user()->user_email ) );
							?>
						</p>
						<button type="submit" name="test" value="1" class="bde-btn bde-btn--soft bde-btn--block"><?php esc_html_e( 'Send me a test', 'bd-events' ); ?></button>
						<hr class="bdm-hr">
						<label class="bdm-check"><input type="checkbox" name="confirm" value="1"> <?php esc_html_e( 'I’ve checked it. Send to everyone in the list.', 'bd-events' ); ?></label>
						<button type="submit" class="bde-btn bde-btn--primary bde-btn--block"><?php esc_html_e( 'Send email', 'bd-events' ); ?></button>
						<p class="bdm-sub bdm-small">
							<?php
							$s = BDE_Mail_Queue::settings();
							/* translators: 1: per minute, 2: per day */
							echo esc_html( sprintf( __( 'Emails go out in the background, %1$s a minute and up to %2$s a day.', 'bd-events' ), number_format_i18n( (int) $s['per_minute'] ), number_format_i18n( (int) $s['daily_limit'] ) ) );
							?>
						</p>
					</section>
				</aside>
			</form>
		</div>
		<script>
			document.querySelectorAll( '[data-bdm-audience]' ).forEach( function ( radio ) {
				radio.addEventListener( 'change', function () {
					document.querySelectorAll( '[data-bdm-audience]' ).forEach( function ( r ) { r.closest( '.bde-mode' ).classList.toggle( 'is-active', r.checked ); } );
					document.querySelector( '[data-bdm-event]' ).hidden = radio.value !== 'event';
				} );
			} );
		</script>
		<?php
	}

	public static function campaign_send() {
		self::guard( 'bde_campaign_send' );
		$audience = isset( $_POST['audience'] ) ? sanitize_key( wp_unslash( $_POST['audience'] ) ) : 'newsletter';
		$event_id = isset( $_POST['event'] ) ? absint( $_POST['event'] ) : 0;
		$subject  = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
		$format   = isset( $_POST['format'] ) && 'html' === $_POST['format'] ? 'html' : 'visual';
		$message  = 'html' === $format
			? ( isset( $_POST['message_html'] ) ? BDE_Mailer::sanitize_html( wp_unslash( $_POST['message_html'] ) ) : '' ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_html().
			: ( isset( $_POST['message_text'] ) ? wp_kses_post( wp_unslash( $_POST['message_text'] ) ) : '' );

		set_transient( 'bde_admin_draft_' . get_current_user_id(), compact( 'audience', 'subject', 'message', 'format' ) + array( 'event' => $event_id ), DAY_IN_SECONDS );

		if ( '' === $subject || '' === trim( wp_strip_all_tags( $message ) ) ) {
			self::flash( 'error', __( 'Add a subject and a message first.', 'bd-events' ) );
			self::back( 'bde-mailing-new' );
		}
		$event_for_fill = 'event' === $audience ? $event_id : 0;

		if ( ! empty( $_POST['test'] ) ) {
			$to = wp_get_current_user()->user_email;
			BDE_Mail_Queue::send_test( $to, $subject, $message, $format, $event_for_fill )
				/* translators: %s: email */
				? self::flash( 'success', sprintf( __( 'Test sent to %s.', 'bd-events' ), $to ) )
				: self::flash( 'error', __( 'The test could not be sent. Check Mailing → Settings and WP Mail SMTP.', 'bd-events' ) );
			self::back( 'bde-mailing-new' );
		}
		if ( empty( $_POST['confirm'] ) ) {
			self::flash( 'error', __( 'Tick the confirmation box to send.', 'bd-events' ) );
			self::back( 'bde-mailing-new' );
		}

		$result = BDE_Mail_Queue::create(
			array(
				'audience' => $audience,
				'event_id' => $event_for_fill,
				'subject'  => $subject,
				'body'     => $message,
				'format'   => $format,
			)
		);
		if ( is_wp_error( $result ) ) {
			self::flash( 'error', $result->get_error_message() );
			self::back( 'bde-mailing-new' );
		}
		delete_transient( 'bde_admin_draft_' . get_current_user_id() );
		$campaign = BDE_Mail_Queue::get( $result );
		/* translators: %s: count */
		self::flash( 'success', sprintf( _n( 'Queued for %s person. It’s going out now.', 'Queued for %s people. It’s going out now.', (int) $campaign->total, 'bd-events' ), number_format_i18n( (int) $campaign->total ) ) );
		self::back( 'bde-mailing' );
	}

	/* ---- Contacts ------------------------------------------------------------- */

	public static function contacts_page() {
		global $wpdb;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : 'all';
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable
		$t      = bde_contacts_table();
		$where  = '1=1';
		if ( 'subscribed' === $status ) {
			$where .= " AND status = 'subscribed'";
		} elseif ( 'unsubscribed' === $status ) {
			$where .= " AND status <> 'subscribed'";
		} elseif ( 'newsletter' === $status ) {
			$where .= " AND newsletter = 1 AND status = 'subscribed'";
		}
		if ( '' !== $search ) {
			$like   = '%' . $wpdb->esc_like( $search ) . '%';
			$where .= $wpdb->prepare( ' AND (email LIKE %s OR first_name LIKE %s OR last_name LIKE %s OR company LIKE %s)', $like, $like, $like, $like );
		}
		$per    = 30;
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE $where" );
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE $where ORDER BY id DESC LIMIT %d OFFSET %d", $per, ( $paged - 1 ) * $per ) );
		// phpcs:enable
		$counts = BDE_Contacts::counts();
		$base   = admin_url( 'admin.php?page=bde-contacts' );
		$export = '<a class="bde-btn bde-btn--ghost" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bde_contacts_export&status=' . $status ), 'bde_contacts_export' ) ) . '">' . esc_html__( 'Export CSV', 'bd-events' ) . '</a>';
		?>
		<div class="bde-ed bdm">
			<?php self::bar( __( 'Contacts', 'bd-events' ), __( 'Mailing', 'bd-events' ), $export ); ?>
			<div class="bdm-wrap bdm-split">
				<section class="bde-card bdm-card">
					<div class="bdm-toolbar">
						<nav class="bdm-filter">
							<?php
							foreach ( array(
								'all'          => array( __( 'All', 'bd-events' ), $counts['all'] ),
								'subscribed'   => array( __( 'Subscribed', 'bd-events' ), $counts['subscribed'] ),
								'newsletter'   => array( __( 'Newsletter', 'bd-events' ), $counts['newsletter'] ),
								'unsubscribed' => array( __( 'Unsubscribed', 'bd-events' ), $counts['unsubscribed'] ),
							) as $key => $tab ) {
								printf( '<a href="%s" class="%s">%s <span>%s</span></a>', esc_url( add_query_arg( 'status', $key, $base ) ), $status === $key ? 'is-active' : '', esc_html( $tab[0] ), esc_html( number_format_i18n( $tab[1] ) ) );
							}
							?>
						</nav>
						<form method="get" class="bdm-search">
							<input type="hidden" name="page" value="bde-contacts">
							<input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>">
							<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search name, email, company…', 'bd-events' ); ?>">
						</form>
					</div>
					<table class="bdm-table">
						<thead><tr><th><?php esc_html_e( 'Contact', 'bd-events' ); ?></th><th><?php esc_html_e( 'Status', 'bd-events' ); ?></th><th><?php esc_html_e( 'Source', 'bd-events' ); ?></th><th><?php esc_html_e( 'Added', 'bd-events' ); ?></th><th></th></tr></thead>
						<tbody>
							<?php if ( ! $rows ) : ?>
								<tr><td colspan="5" class="bdm-sub"><?php esc_html_e( 'No contacts found.', 'bd-events' ); ?></td></tr>
							<?php endif; ?>
							<?php foreach ( $rows as $row ) : ?>
								<?php $name = trim( $row->first_name . ' ' . $row->last_name ); ?>
								<tr>
									<td class="bdm-person">
										<span class="bdm-avatar" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $name ? $name : $row->email, 0, 1 ) ) ); ?></span>
										<span><strong><?php echo esc_html( $name ? $name : '—' ); ?></strong><small><?php echo esc_html( $row->email . ( $row->company ? ' · ' . $row->company : '' ) ); ?></small></span>
									</td>
									<td>
										<span class="bdm-pill bdm-pill--<?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( ucfirst( $row->status ) ); ?></span>
										<?php if ( $row->newsletter ) : ?>
											<span class="bdm-pill bdm-pill--news"><?php esc_html_e( 'Newsletter', 'bd-events' ); ?></span>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( ucfirst( $row->source ) ); ?></td>
									<td><?php echo esc_html( get_date_from_gmt( $row->created_at, 'j M Y' ) ); ?></td>
									<td class="bdm-actions">
										<?php
										$act = function ( $do, $label, $class = '' ) use ( $row ) {
											printf(
												'<form method="post" action="%1$s"><input type="hidden" name="action" value="bde_contact_action"><input type="hidden" name="do" value="%2$s"><input type="hidden" name="contact" value="%3$d">%4$s<button type="submit" class="bdm-link %5$s"%7$s>%6$s</button></form>',
												esc_url( admin_url( 'admin-post.php' ) ),
												esc_attr( $do ),
												(int) $row->id,
												wp_nonce_field( 'bde_contact_' . $row->id, '_wpnonce', true, false ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
												esc_attr( $class ),
												esc_html( $label ),
												'delete' === $do ? ' onclick="return confirm(\'' . esc_js( __( 'Delete this contact? Their form entries stay.', 'bd-events' ) ) . '\')"' : ''
											);
										};
										'subscribed' === $row->status ? $act( 'unsubscribe', __( 'Unsubscribe', 'bd-events' ) ) : $act( 'subscribe', __( 'Resubscribe', 'bd-events' ) );
										$act( 'delete', __( 'Delete', 'bd-events' ), 'is-danger' );
										?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<div class="bdm-pages">
						<?php
						echo wp_kses_post(
							paginate_links(
								array(
									'base'      => add_query_arg( array( 'status' => $status, 's' => $search, 'paged' => '%#%' ), $base ),
									'format'    => '',
									'current'   => $paged,
									'total'     => max( 1, (int) ceil( $total / $per ) ),
									'prev_text' => '‹',
									'next_text' => '›',
								)
							)
						);
						?>
					</div>
				</section>

				<aside class="bdm-side">
					<section class="bde-card">
						<h2 class="bdm-h2"><?php esc_html_e( 'Add a contact', 'bd-events' ); ?></h2>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bdm-form">
							<input type="hidden" name="action" value="bde_contact_add">
							<?php wp_nonce_field( 'bde_contact_add' ); ?>
							<input type="email" name="email" required placeholder="<?php esc_attr_e( 'Email', 'bd-events' ); ?>">
							<div class="bdm-pair">
								<input type="text" name="first_name" placeholder="<?php esc_attr_e( 'First name', 'bd-events' ); ?>">
								<input type="text" name="last_name" placeholder="<?php esc_attr_e( 'Last name', 'bd-events' ); ?>">
							</div>
							<label class="bdm-check"><input type="checkbox" name="newsletter" value="1" checked> <?php esc_html_e( 'Add to the newsletter list', 'bd-events' ); ?></label>
							<button type="submit" class="bde-btn bde-btn--primary bde-btn--block"><?php esc_html_e( 'Add contact', 'bd-events' ); ?></button>
						</form>
					</section>
					<section class="bde-card">
						<h2 class="bdm-h2"><?php esc_html_e( 'Import from a spreadsheet', 'bd-events' ); ?></h2>
						<p class="bdm-sub"><?php echo wp_kses_post( __( 'A CSV file with an <code>email</code> column, and optionally <code>first_name</code>, <code>last_name</code>, <code>phone</code>, <code>company</code>.', 'bd-events' ) ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="bdm-form">
							<input type="hidden" name="action" value="bde_contacts_import">
							<?php wp_nonce_field( 'bde_contacts_import' ); ?>
							<input type="file" name="csv" accept=".csv,text/csv" required>
							<label class="bdm-check"><input type="checkbox" name="newsletter" value="1"> <?php esc_html_e( 'Add them to the newsletter list', 'bd-events' ); ?></label>
							<label class="bdm-check"><input type="checkbox" name="consent" value="1" required> <?php esc_html_e( 'These people agreed to hear from us', 'bd-events' ); ?></label>
							<button type="submit" class="bde-btn bde-btn--soft bde-btn--block"><?php esc_html_e( 'Import', 'bd-events' ); ?></button>
						</form>
					</section>
				</aside>
			</div>
		</div>
		<?php
	}

	public static function contact_action() {
		$id = isset( $_POST['contact'] ) ? absint( $_POST['contact'] ) : 0;
		self::guard( 'bde_contact_' . $id );
		$do = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
		if ( 'delete' === $do ) {
			BDE_Contacts::delete( $id );
			self::flash( 'success', __( 'Contact deleted.', 'bd-events' ) );
		} else {
			BDE_Contacts::set_status( $id, 'subscribe' === $do ? 'subscribed' : 'unsubscribed' );
			self::flash( 'success', 'subscribe' === $do ? __( 'Contact resubscribed.', 'bd-events' ) : __( 'Contact unsubscribed.', 'bd-events' ) );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=bde-contacts' ) );
		exit;
	}

	public static function contact_add() {
		self::guard( 'bde_contact_add' );
		$contact = array(
			'email'      => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
			'first_name' => isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '',
			'last_name'  => isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '',
		);
		BDE_Contacts::upsert( $contact, 'manual', ! empty( $_POST['newsletter'] ) )
			? self::flash( 'success', __( 'Contact saved.', 'bd-events' ) )
			: self::flash( 'error', __( 'Please enter a valid email address.', 'bd-events' ) );
		self::back( 'bde-contacts' );
	}

	public static function contacts_import() {
		self::guard( 'bde_contacts_import' );
		$file = isset( $_FILES['csv']['tmp_name'] ) ? $_FILES['csv']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $file || ! is_uploaded_file( $file ) ) {
			self::flash( 'error', __( 'Choose a CSV file to import.', 'bd-events' ) );
			self::back( 'bde-contacts' );
		}
		$handle = fopen( $file, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		$head   = $handle ? fgetcsv( $handle ) : array();
		$head   = array_map(
			function ( $h ) {
				return sanitize_key( str_replace( array( ' ', "\xEF\xBB\xBF" ), array( '_', '' ), strtolower( trim( (string) $h ) ) ) );
			},
			(array) $head
		);
		$col    = array_flip( $head );
		if ( ! isset( $col['email'] ) ) {
			self::flash( 'error', __( 'The file needs a column called “email”.', 'bd-events' ) );
			self::back( 'bde-contacts' );
		}
		$added = 0;
		$rows  = 0;
		while ( $handle && ( $line = fgetcsv( $handle ) ) !== false && $rows < 20000 ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
			++$rows;
			$contact = array();
			foreach ( array( 'email', 'first_name', 'last_name', 'phone', 'company' ) as $key ) {
				$contact[ $key ] = isset( $col[ $key ], $line[ $col[ $key ] ] ) ? $line[ $col[ $key ] ] : '';
			}
			if ( BDE_Contacts::upsert( $contact, 'import', ! empty( $_POST['newsletter'] ) ) ) {
				++$added;
			}
		}
		if ( $handle ) {
			fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}
		/* translators: 1: imported, 2: rows */
		self::flash( 'success', sprintf( __( 'Imported %1$s of %2$s rows. Rows without a valid email were skipped; existing contacts were updated, and anyone who had unsubscribed stays unsubscribed.', 'bd-events' ), number_format_i18n( $added ), number_format_i18n( $rows ) ) );
		self::back( 'bde-contacts' );
	}

	public static function contacts_export() {
		self::guard( 'bde_contacts_export' );
		global $wpdb;
		$t      = bde_contacts_table();
		$status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : 'all';
		$where  = 'subscribed' === $status ? "status = 'subscribed'" : ( 'unsubscribed' === $status ? "status <> 'subscribed'" : ( 'newsletter' === $status ? "newsletter = 1 AND status = 'subscribed'" : '1=1' ) );
		$rows   = $wpdb->get_results( "SELECT email, first_name, last_name, phone, company, status, newsletter, source, created_at FROM $t WHERE $where ORDER BY id", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="contacts-' . $status . '-' . wp_date( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( 'email', 'first_name', 'last_name', 'phone', 'company', 'status', 'newsletter', 'source', 'added' ) );
		foreach ( $rows as $row ) {
			fputcsv(
				$out,
				array_map(
					function ( $v ) {
						$v = (string) $v;
						return '' !== $v && in_array( $v[0], array( '=', '+', '-', '@' ), true ) ? "'" . $v : $v;
					},
					$row
				)
			);
		}
		fclose( $out );
		exit;
	}

	/* ---- Settings --------------------------------------------------------------- */

	public static function settings_page() {
		$s        = BDE_Mail_Queue::settings();
		$migrated = (int) get_option( 'bde_migrated_at' );
		$report   = get_transient( 'bde_migrate_report' );
		?>
		<div class="bde-ed bdm">
			<?php self::bar( __( 'Mail settings', 'bd-events' ), __( 'Mailing', 'bd-events' ) ); ?>
			<div class="bdm-wrap bdm-split">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="bde_mail_settings">
					<?php wp_nonce_field( 'bde_mail_settings' ); ?>
					<section class="bde-card">
						<header class="bde-card__head"><span class="bde-card__num">01</span><div><h2><?php esc_html_e( 'Sender', 'bd-events' ); ?></h2><p><?php esc_html_e( 'Who emails appear to come from.', 'bd-events' ); ?></p></div></header>
						<div class="bde-row">
							<div class="bde-field"><label for="bdm-from-name"><?php esc_html_e( 'From name', 'bd-events' ); ?></label><input type="text" id="bdm-from-name" name="from_name" value="<?php echo esc_attr( $s['from_name'] ); ?>"></div>
							<div class="bde-field"><label for="bdm-from-email"><?php esc_html_e( 'From email', 'bd-events' ); ?> <span class="bde-hint"><?php esc_html_e( 'Empty = WP Mail SMTP’s', 'bd-events' ); ?></span></label><input type="email" id="bdm-from-email" name="from_email" value="<?php echo esc_attr( $s['from_email'] ); ?>"></div>
						</div>
						<div class="bde-field"><label for="bdm-reply"><?php esc_html_e( 'Replies go to', 'bd-events' ); ?></label><input type="email" id="bdm-reply" name="reply_to" value="<?php echo esc_attr( $s['reply_to'] ); ?>" placeholder="conferences@businessday.ng"></div>
						<div class="bde-field"><label for="bdm-address"><?php esc_html_e( 'Postal address in the footer', 'bd-events' ); ?> <span class="bde-hint"><?php esc_html_e( 'Expected by spam filters and email law', 'bd-events' ); ?></span></label><textarea id="bdm-address" name="address" rows="2"><?php echo esc_textarea( $s['address'] ); ?></textarea></div>
					</section>
					<section class="bde-card">
						<header class="bde-card__head"><span class="bde-card__num">02</span><div><h2><?php esc_html_e( 'Sending speed', 'bd-events' ); ?></h2><p><?php esc_html_e( 'Keep within what your email account allows, or messages bounce and the account gets flagged.', 'bd-events' ); ?></p></div></header>
						<div class="bde-row">
							<div class="bde-field"><label for="bdm-per-minute"><?php esc_html_e( 'Emails per minute', 'bd-events' ); ?></label><input type="number" min="1" max="300" id="bdm-per-minute" name="per_minute" value="<?php echo (int) $s['per_minute']; ?>"></div>
							<div class="bde-field"><label for="bdm-daily"><?php esc_html_e( 'Emails per 24 hours', 'bd-events' ); ?></label><input type="number" min="1" max="1000000" id="bdm-daily" name="daily_limit" value="<?php echo (int) $s['daily_limit']; ?>"></div>
						</div>
						<ul class="bdm-tips">
							<li><?php esc_html_e( 'Gmail account: about 500 a day. Google Workspace: about 2,000 a day.', 'bd-events' ); ?></li>
							<li><?php esc_html_e( 'Sending service (Brevo, Mailgun, Amazon SES): set what your plan allows, e.g. 100 a minute.', 'bd-events' ); ?></li>
							<li><?php esc_html_e( 'Sending runs on WordPress’s scheduler, which wakes when people visit the site. On the live server, ask your host to add a real cron job that opens wp-cron.php every minute.', 'bd-events' ); ?></li>
						</ul>
					</section>
					<button type="submit" class="bde-btn bde-btn--primary"><?php esc_html_e( 'Save settings', 'bd-events' ); ?></button>
				</form>

				<aside class="bdm-side">
					<section class="bde-card">
						<h2 class="bdm-h2"><?php esc_html_e( 'Send a test email', 'bd-events' ); ?></h2>
						<p class="bdm-sub"><?php esc_html_e( 'Checks that WP Mail SMTP can deliver, using the BusinessDay design.', 'bd-events' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bdm-form">
							<input type="hidden" name="action" value="bde_mail_test">
							<?php wp_nonce_field( 'bde_mail_test' ); ?>
							<input type="email" name="to" required value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>">
							<button type="submit" class="bde-btn bde-btn--soft bde-btn--block"><?php esc_html_e( 'Send test', 'bd-events' ); ?></button>
						</form>
					</section>
					<?php if ( BDE_Migrate::available() ) : ?>
						<section class="bde-card">
							<h2 class="bdm-h2"><?php esc_html_e( 'Import from Fluent Forms & FluentCRM', 'bd-events' ); ?></h2>
							<p class="bdm-sub"><?php esc_html_e( 'Copies forms, past entries and contacts into the new system. Safe to run again: anything already imported is skipped.', 'bd-events' ); ?></p>
							<?php if ( $migrated ) : ?>
								<p class="bdm-sub bdm-small">
									<?php
									/* translators: %s: date */
									echo esc_html( sprintf( __( 'Last run: %s', 'bd-events' ), wp_date( 'j M Y, g:i a', $migrated ) ) );
									?>
								</p>
							<?php endif; ?>
							<?php if ( is_array( $report ) ) : ?>
								<ul class="bdm-report">
									<?php foreach ( $report as $key => $count ) : ?>
										<li><strong><?php echo (int) $count; ?></strong> <?php echo esc_html( $key ); ?></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="bde_migrate">
								<?php wp_nonce_field( 'bde_migrate' ); ?>
								<button type="submit" class="bde-btn bde-btn--soft bde-btn--block"><?php esc_html_e( 'Run the import', 'bd-events' ); ?></button>
							</form>
						</section>
					<?php endif; ?>
				</aside>
			</div>
		</div>
		<?php
	}

	public static function mail_settings() {
		self::guard( 'bde_mail_settings', 'manage_options' );
		$in = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value below.
		update_option(
			BDE_Mail_Queue::OPTION,
			array(
				'from_name'   => sanitize_text_field( isset( $in['from_name'] ) ? $in['from_name'] : '' ),
				'from_email'  => sanitize_email( isset( $in['from_email'] ) ? $in['from_email'] : '' ),
				'reply_to'    => sanitize_email( isset( $in['reply_to'] ) ? $in['reply_to'] : '' ),
				'per_minute'  => max( 1, min( 300, absint( isset( $in['per_minute'] ) ? $in['per_minute'] : 20 ) ) ),
				'daily_limit' => max( 1, min( 1000000, absint( isset( $in['daily_limit'] ) ? $in['daily_limit'] : 450 ) ) ),
				'address'     => sanitize_textarea_field( isset( $in['address'] ) ? $in['address'] : '' ),
			),
			false
		);
		self::flash( 'success', __( 'Settings saved.', 'bd-events' ) );
		self::back( 'bde-mail-settings' );
	}

	public static function mail_test() {
		self::guard( 'bde_mail_test', 'manage_options' );
		$to   = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
		$body = '<h2>' . esc_html__( 'Email is working', 'bd-events' ) . '</h2><p>' . esc_html__( 'This test came from Mailing → Settings. Campaigns, auto-replies and form notifications will look like this.', 'bd-events' ) . '</p>';
		$ok   = $to && BDE_Mail_Queue::send_test( $to, __( 'Test from BusinessDay Conferences', 'bd-events' ), $body, 'visual' );
		$ok
			/* translators: %s: email */
			? self::flash( 'success', sprintf( __( 'Test sent to %s.', 'bd-events' ), $to ) )
			: self::flash( 'error', __( 'Sending failed.', 'bd-events' ) . ( BDE_Mail_Queue::last_error() ? ' ' . BDE_Mail_Queue::last_error() : '' ) );
		self::back( 'bde-mail-settings' );
	}

	public static function migrate() {
		self::guard( 'bde_migrate', 'manage_options' );
		$report = BDE_Migrate::run();
		set_transient(
			'bde_migrate_report',
			array(
				__( 'forms created', 'bd-events' )              => $report['forms'],
				__( 'event forms converted', 'bd-events' )      => $report['events'],
				__( 'entries imported', 'bd-events' )           => $report['entries'],
				__( 'contacts added or updated', 'bd-events' )  => $report['contacts'],
				__( 'past emails added', 'bd-events' )          => $report['campaigns'],
				__( 'pages updated with the new form', 'bd-events' ) => $report['shortcodes'],
			),
			HOUR_IN_SECONDS
		);
		self::flash( 'success', __( 'Import finished.', 'bd-events' ) );
		self::back( 'bde-mail-settings' );
	}
}
