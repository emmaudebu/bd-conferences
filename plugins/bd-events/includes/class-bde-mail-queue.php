<?php
/**
 * Bulk email: campaigns and their recipient queue.
 *
 * A campaign is saved with one row per recipient. Every minute WP-Cron sends the next
 * batch through wp_mail() (so WP Mail SMTP delivers it), within the per-minute and
 * 24-hour limits from Mailing → Settings. Failed sends are retried twice. Every email
 * carries a personal unsubscribe link and the one-click unsubscribe headers.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Mail_Queue {

	const OPTION = 'bde_mail_settings';

	/** @var string Last wp_mail error, captured from the wp_mail_failed action. */
	private static $last_error = '';

	public static function init() {
		add_action( 'bde_send_queue', array( __CLASS__, 'process' ) );
		add_action( 'bde_send_queue_now', array( __CLASS__, 'process' ) );
		add_action(
			'wp_mail_failed',
			function ( $error ) {
				self::$last_error = $error instanceof WP_Error ? $error->get_error_message() : 'wp_mail failed';
			}
		);
	}

	/* ---- Settings ----------------------------------------------------------- */

	/**
	 * @return array{from_name:string, from_email:string, reply_to:string, per_minute:int, daily_limit:int, address:string}
	 */
	public static function settings() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args(
			is_array( $saved ) ? $saved : array(),
			array(
				'from_name'   => get_bloginfo( 'name' ),
				'from_email'  => '',
				'reply_to'    => '',
				'per_minute'  => 20,
				'daily_limit' => 450,
				'address'     => function_exists( 'bdc_mod' ) ? (string) bdc_mod( 'address' ) : '',
			)
		);
	}

	/* ---- Template ----------------------------------------------------------- */

	/**
	 * The BusinessDay frame: logo bar, white card with the message, footer.
	 * Tables and inline styles so it holds up in email apps.
	 */
	public static function wrap( $content_html, $footer_html ) {
		$logo     = (int) get_theme_mod( 'custom_logo' );
		$logo_url = $logo ? wp_get_attachment_image_url( $logo, 'medium' ) : '';
		$font     = 'font-family:Arial,Helvetica,sans-serif;';
		ob_start();
		?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<style>.bde-body h1,.bde-body h2,.bde-body h3{color:#0b0d12;line-height:1.2;margin:0 0 12px}.bde-body p{margin:0 0 16px}.bde-body a{color:#c8102e}.bde-body img{max-width:100%;height:auto}.bde-body blockquote{margin:0 0 16px;padding:4px 16px;border-left:4px solid #c8102e;color:#3a3f4a}</style>
</head>
<body style="margin:0;padding:0;background:#f4f0e8;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f0e8;padding:32px 12px;">
	<tr><td align="center">
		<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;">
			<tr><td style="background:#0b0d12;padding:22px 32px;border-bottom:4px solid #c8102e;">
				<?php if ( $logo_url ) : ?>
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" height="38" style="display:block;height:38px;width:auto;border:0;">
				<?php else : ?>
					<span style="<?php echo esc_attr( $font ); ?>color:#ffffff;font-size:20px;font-weight:bold;"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
				<?php endif; ?>
			</td></tr>
			<tr><td class="bde-body" style="padding:32px;<?php echo esc_attr( $font ); ?>color:#0b0d12;font-size:16px;line-height:1.6;">
				<?php echo $content_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitised by the caller. ?>
			</td></tr>
		</table>
		<?php if ( $footer_html ) : ?>
			<div style="max-width:600px;margin:18px auto 0;<?php echo esc_attr( $font ); ?>color:#646a77;font-size:12px;line-height:1.6;text-align:center;"><?php echo $footer_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built in footer(). ?></div>
		<?php endif; ?>
	</td></tr>
</table>
</body></html>
		<?php
		return ob_get_clean();
	}

	private static function footer( $unsubscribe_url ) {
		$s    = self::settings();
		$line = esc_html__( 'You’re receiving this because you registered for or subscribed to updates from', 'bd-events' ) . ' ' . esc_html( get_bloginfo( 'name' ) ) . '.';
		return $line . '<br><a href="' . esc_url( $unsubscribe_url ) . '" style="color:#646a77;text-decoration:underline">' . esc_html__( 'Unsubscribe', 'bd-events' ) . '</a>'
			. ( $s['address'] ? ' · ' . esc_html( preg_replace( '/\s*\n\s*/', ', ', trim( $s['address'] ) ) ) : '' );
	}

	/**
	 * Full HTML for one person.
	 *
	 * @param object $campaign Campaign row (subject, body, format).
	 * @param array  $person   first_name, last_name, email.
	 * @param string $unsub    Their unsubscribe link.
	 * @return array{subject:string, html:string}
	 */
	public static function personalise( $campaign, array $person, $unsub ) {
		$first = '' !== trim( (string) $person['first_name'] ) ? $person['first_name'] : __( 'there', 'bd-events' );
		$full  = trim( $person['first_name'] . ' ' . $person['last_name'] );
		$plain = array(
			'{first_name}'           => $first,
			'{last_name}'            => $person['last_name'],
			'{full_name}'            => $full ? $full : $first,
			'{email}'                => $person['email'],
			// Codes from drafts written for FluentCRM.
			'{{contact.first_name}}' => $first,
			'{{contact.last_name}}'  => $person['last_name'],
			'{{contact.full_name}}'  => $full ? $full : $first,
			'{{contact.email}}'      => $person['email'],
		);
		$html_values                        = array_map( 'esc_html', $plain );
		$html_values['{unsubscribe_url}']   = esc_url( $unsub );
		$footer                             = self::footer( $unsub );
		$html_values['{{crm_global_email_footer}}'] = $footer;

		$body = strtr( (string) $campaign->body, $html_values );
		if ( 'html' === $campaign->format ) {
			// Pasted designs go out as written; add the footer unless the design has its own unsubscribe link.
			if ( false === strpos( (string) $campaign->body, '{unsubscribe_url}' ) && false === strpos( (string) $campaign->body, '{{crm_global_email_footer}}' ) ) {
				$block = '<div style="max-width:600px;margin:24px auto 0;padding:16px;color:#646a77;font-family:Arial,sans-serif;font-size:12px;line-height:1.6;text-align:center">' . $footer . '</div>';
				$body  = false !== stripos( $body, '</body>' ) ? preg_replace( '#</body>#i', $block . '</body>', $body, 1 ) : $body . $block;
			}
		} else {
			$body = self::wrap( wpautop( $body ), $footer );
		}
		return array(
			'subject' => wp_strip_all_tags( strtr( (string) $campaign->subject, $plain ) ),
			'html'    => $body,
		);
	}

	private static function headers( $unsub = '' ) {
		$s       = self::settings();
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		if ( $s['from_email'] && is_email( $s['from_email'] ) ) {
			$headers[] = 'From: ' . str_replace( array( "\r", "\n", '<', '>', ',' ), '', $s['from_name'] ) . ' <' . $s['from_email'] . '>';
		}
		if ( $s['reply_to'] && is_email( $s['reply_to'] ) ) {
			$headers[] = 'Reply-To: ' . $s['reply_to'];
		}
		if ( $unsub ) {
			$headers[] = 'List-Unsubscribe: <' . esc_url_raw( $unsub ) . '>';
			$headers[] = 'List-Unsubscribe-Post: List-Unsubscribe=One-Click';
		}
		return $headers;
	}

	/* ---- Campaigns ---------------------------------------------------------- */

	/**
	 * Fill an event's details into a message now: they're the same for everyone.
	 */
	public static function fill_event( $text, $event_id, $html = true ) {
		if ( ! $event_id ) {
			return $text;
		}
		$values = array(
			'{event}'       => get_the_title( $event_id ),
			'{event_date}'  => bde_format_date_range( $event_id ),
			'{event_time}'  => bde_format_time_range( $event_id ),
			'{event_venue}' => bde_location( $event_id ),
			'{event_link}'  => get_permalink( $event_id ),
		);
		if ( $html ) {
			$values                 = array_map( 'esc_html', $values );
			$values['{event_link}'] = esc_url( get_permalink( $event_id ) );
		}
		return strtr( (string) $text, $values );
	}

	/**
	 * Queue a campaign.
	 *
	 * @param array $args {
	 *     @type string   $audience event (all registrants) | selected | newsletter | all.
	 *     @type int      $event_id Event, for event and selected audiences.
	 *     @type string[] $emails   For "selected".
	 *     @type string   $subject, $body, $format (visual|html).
	 * }
	 * @return int|WP_Error Campaign ID.
	 */
	public static function create( array $args ) {
		global $wpdb;
		$audience = in_array( $args['audience'], array( 'event', 'selected', 'newsletter', 'all' ), true ) ? $args['audience'] : 'event';
		$event_id = isset( $args['event_id'] ) ? (int) $args['event_id'] : 0;
		$c        = bde_contacts_table();
		$e        = bde_entries_table();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		if ( 'event' === $audience || 'selected' === $audience ) {
			self::sync_event_contacts( $event_id );
			if ( 'event' === $audience ) {
				$emails = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT LOWER(email) FROM $e WHERE event_id = %d AND status <> 'trash' AND email <> ''", $event_id ) );
			} else {
				$emails = array_map( 'strtolower', (array) $args['emails'] );
			}
			$emails = array_values( array_filter( array_unique( $emails ), 'is_email' ) );
			if ( ! $emails ) {
				return new WP_Error( 'bde_no_recipients', __( 'There’s no one to send this to yet.', 'bd-events' ) );
			}
			$in       = implode( ',', array_fill( 0, count( $emails ), '%s' ) );
			$contacts = $wpdb->get_results( $wpdb->prepare( "SELECT id, email FROM $c WHERE status = 'subscribed' AND email IN ($in)", $emails ) );
		} elseif ( 'newsletter' === $audience ) {
			$contacts = $wpdb->get_results( "SELECT id, email FROM $c WHERE status = 'subscribed' AND newsletter = 1" );
		} else {
			$contacts = $wpdb->get_results( "SELECT id, email FROM $c WHERE status = 'subscribed'" );
		}
		// phpcs:enable

		if ( ! $contacts ) {
			return new WP_Error( 'bde_no_recipients', __( 'Everyone in this list has unsubscribed, so there’s no one to send to.', 'bd-events' ) );
		}

		$subject = sanitize_text_field( self::fill_event( $args['subject'], $event_id, false ) );
		$body    = self::fill_event( $args['body'], $event_id, true );
		$wpdb->insert(
			bde_campaigns_table(),
			array(
				'event_id'   => $event_id,
				'audience'   => $audience,
				'subject'    => $subject,
				'body'       => $body,
				'format'     => 'html' === $args['format'] ? 'html' : 'visual',
				'status'     => 'queued',
				'total'      => count( $contacts ),
				'created_by' => get_current_user_id(),
				'created_at' => current_time( 'mysql', true ),
			)
		);
		$campaign_id = (int) $wpdb->insert_id;
		if ( ! $campaign_id ) {
			return new WP_Error( 'bde_campaign', __( 'The email could not be saved. Please try again.', 'bd-events' ) );
		}

		$r = bde_recipients_table();
		foreach ( array_chunk( $contacts, 400 ) as $chunk ) {
			$rows = array();
			foreach ( $chunk as $contact ) {
				$rows[] = $wpdb->prepare( '(%d, %d, %s)', $campaign_id, $contact->id, $contact->email );
			}
			$wpdb->query( "INSERT IGNORE INTO $r (campaign_id, contact_id, email) VALUES " . implode( ',', $rows ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- rows prepared above.
		}

		self::kick();
		return $campaign_id;
	}

	/**
	 * Make sure everyone who registered for an event is a contact.
	 */
	public static function sync_event_contacts( $event_id ) {
		global $wpdb;
		$e = bde_entries_table();
		$c = bde_contacts_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$missing = $wpdb->get_results( $wpdb->prepare( "SELECT e.email, e.first_name, e.last_name FROM $e e LEFT JOIN $c c ON c.email = e.email WHERE e.event_id = %d AND e.status <> 'trash' AND e.email <> '' AND c.id IS NULL", $event_id ) );
		foreach ( $missing as $row ) {
			BDE_Contacts::upsert( (array) $row, 'registration' );
		}
	}

	/**
	 * Start sending soon without waiting for the next minute's run.
	 */
	public static function kick() {
		if ( ! wp_next_scheduled( 'bde_send_queue_now' ) ) {
			wp_schedule_single_event( time(), 'bde_send_queue_now' );
		}
		spawn_cron();
	}

	public static function get( $id ) {
		global $wpdb;
		$t = bde_campaigns_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ) );
	}

	/**
	 * @return object[] Newest first.
	 */
	public static function for_event( $event_id ) {
		global $wpdb;
		$t = bde_campaigns_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE event_id = %d ORDER BY id DESC", $event_id ) );
	}

	public static function sent_last_day() {
		global $wpdb;
		$r = bde_recipients_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $r WHERE status = 'sent' AND sent_at >= %s", gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) );
	}

	public static function pending_count() {
		global $wpdb;
		$r = bde_recipients_table();
		$c = bde_campaigns_table();
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM $r r JOIN $c c ON c.id = r.campaign_id WHERE r.status = 'pending' AND c.status IN ('queued','sending')" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	public static function cancel( $id ) {
		global $wpdb;
		$wpdb->update( bde_recipients_table(), array( 'status' => 'cancelled' ), array( 'campaign_id' => (int) $id, 'status' => 'pending' ) );
		$wpdb->update( bde_campaigns_table(), array( 'status' => 'cancelled', 'finished_at' => current_time( 'mysql', true ) ), array( 'id' => (int) $id ) );
	}

	public static function retry_failed( $id ) {
		global $wpdb;
		$changed = $wpdb->update( bde_recipients_table(), array( 'status' => 'pending', 'attempts' => 0, 'error' => '' ), array( 'campaign_id' => (int) $id, 'status' => 'failed' ) );
		if ( $changed ) {
			$wpdb->update( bde_campaigns_table(), array( 'status' => 'sending', 'finished_at' => null ), array( 'id' => (int) $id ) );
			self::refresh_counts( $id );
			self::kick();
		}
		return (int) $changed;
	}

	/**
	 * Status for people: "Queued", "Sending 40 of 120", "Sent to 120", "Waiting for tomorrow's limit".
	 */
	public static function label( $campaign ) {
		switch ( $campaign->status ) {
			case 'queued':
			case 'sending':
				$s = self::settings();
				if ( self::sent_last_day() >= (int) $s['daily_limit'] ) {
					/* translators: 1: sent, 2: total */
					return sprintf( __( 'Paused at daily limit · %1$d of %2$d', 'bd-events' ), $campaign->sent, $campaign->total );
				}
				/* translators: 1: sent, 2: total */
				return $campaign->sent ? sprintf( __( 'Sending · %1$d of %2$d', 'bd-events' ), $campaign->sent, $campaign->total ) : __( 'Queued', 'bd-events' );
			case 'sent':
				/* translators: %d: recipients */
				return sprintf( _n( 'Sent to %d', 'Sent to %d', (int) $campaign->sent, 'bd-events' ), $campaign->sent ) . ( $campaign->failed ? ' · ' . sprintf( /* translators: %d: failed */ __( '%d failed', 'bd-events' ), $campaign->failed ) : '' );
			case 'cancelled':
				return __( 'Cancelled', 'bd-events' );
		}
		return ucfirst( $campaign->status );
	}

	/* ---- Sending ----------------------------------------------------------- */

	/**
	 * Send the next batch. Runs every minute from WP-Cron.
	 *
	 * @return int Emails sent in this run.
	 */
	public static function process() {
		if ( get_transient( 'bde_queue_lock' ) ) {
			return 0;
		}
		set_transient( 'bde_queue_lock', 1, 55 );

		global $wpdb;
		$s    = self::settings();
		$room = min( max( 1, (int) $s['per_minute'] ), max( 0, (int) $s['daily_limit'] - self::sent_last_day() ) );
		$r    = bde_recipients_table();
		$c    = bde_campaigns_table();
		$sent = 0;

		if ( $room > 0 ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$batch     = $wpdb->get_results( $wpdb->prepare( "SELECT r.* FROM $r r JOIN $c c ON c.id = r.campaign_id WHERE r.status = 'pending' AND c.status IN ('queued','sending') ORDER BY r.attempts ASC, r.id ASC LIMIT %d", $room ) );
			$campaigns = array();
			$started   = time();
			foreach ( $batch as $row ) {
				// Stay inside the minute so runs never overlap.
				if ( time() - $started > 45 ) {
					break;
				}
				if ( ! isset( $campaigns[ $row->campaign_id ] ) ) {
					$campaigns[ $row->campaign_id ] = self::get( $row->campaign_id );
					$wpdb->update( $c, array( 'status' => 'sending' ), array( 'id' => $row->campaign_id, 'status' => 'queued' ) );
				}
				$sent += self::send_one( $campaigns[ $row->campaign_id ], $row ) ? 1 : 0;
			}
			foreach ( array_keys( $campaigns ) as $campaign_id ) {
				self::refresh_counts( $campaign_id );
			}
		}

		delete_transient( 'bde_queue_lock' );
		return $sent;
	}

	private static function send_one( $campaign, $row ) {
		global $wpdb;
		$r       = bde_recipients_table();
		$contact = BDE_Contacts::get( $row->contact_id );
		if ( ! $contact || 'subscribed' !== $contact->status ) {
			$wpdb->update( $r, array( 'status' => 'skipped', 'error' => 'Unsubscribed' ), array( 'id' => $row->id ) );
			return false;
		}
		$unsub = BDE_Contacts::unsubscribe_url( $contact, $campaign->id );
		$mail  = self::personalise( $campaign, (array) $contact, $unsub );

		self::$last_error = '';
		$ok               = wp_mail( $contact->email, $mail['subject'], $mail['html'], self::headers( $unsub ) );
		$attempts         = (int) $row->attempts + 1;
		if ( $ok ) {
			$wpdb->update( $r, array( 'status' => 'sent', 'attempts' => $attempts, 'error' => '', 'sent_at' => current_time( 'mysql', true ) ), array( 'id' => $row->id ) );
			return true;
		}
		// Try again on later runs, then give up after the third attempt.
		$wpdb->update(
			$r,
			array(
				'status'   => $attempts >= 3 ? 'failed' : 'pending',
				'attempts' => $attempts,
				'error'    => substr( self::$last_error ? self::$last_error : 'wp_mail returned false', 0, 250 ),
			),
			array( 'id' => $row->id )
		);
		return false;
	}

	public static function refresh_counts( $campaign_id ) {
		global $wpdb;
		$r      = bde_recipients_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$counts = $wpdb->get_row( $wpdb->prepare( "SELECT SUM(status = 'sent') AS sent, SUM(status = 'failed') AS failed, SUM(status = 'pending') AS pending FROM $r WHERE campaign_id = %d", $campaign_id ) );
		$data   = array(
			'sent'   => (int) $counts->sent,
			'failed' => (int) $counts->failed,
		);
		$campaign = self::get( $campaign_id );
		if ( $campaign && in_array( $campaign->status, array( 'queued', 'sending' ), true ) && ! (int) $counts->pending ) {
			$data['status']      = 'sent';
			$data['finished_at'] = current_time( 'mysql', true );
		}
		$wpdb->update( bde_campaigns_table(), $data, array( 'id' => $campaign_id ) );
	}

	/**
	 * Send a draft to one address now, exactly as recipients will get it.
	 *
	 * @return bool
	 */
	public static function send_test( $to, $subject, $body, $format, $event_id = 0 ) {
		$user     = wp_get_current_user();
		$campaign = (object) array(
			'id'      => 0,
			/* translators: %s: subject */
			'subject' => sprintf( __( '[Test] %s', 'bd-events' ), self::fill_event( $subject, $event_id, false ) ),
			'body'    => self::fill_event( $body, $event_id, true ),
			'format'  => 'html' === $format ? 'html' : 'visual',
		);
		$person   = array(
			'first_name' => $user->first_name ? $user->first_name : $user->display_name,
			'last_name'  => $user->last_name,
			'email'      => $to,
		);
		$mail     = self::personalise( $campaign, $person, home_url( '/?bde_unsub=preview' ) );
		self::$last_error = '';
		return wp_mail( $to, $mail['subject'], $mail['html'], self::headers() );
	}

	public static function last_error() {
		return self::$last_error;
	}
}
