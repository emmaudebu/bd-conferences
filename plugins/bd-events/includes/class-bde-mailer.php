<?php
/**
 * Organiser emails from the dashboard: test sends, and campaigns queued with BDE_Mail_Queue.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Mailer {

	public static function init() {
		add_action( 'admin_post_bde_send_email', array( __CLASS__, 'handle' ) );
	}

	public static function handle() {
		$event_id = isset( $_POST['event'] ) ? absint( $_POST['event'] ) : 0;
		check_admin_referer( 'bde_send_email_' . $event_id );

		// Event 0 is the All registrants page: it only sends to a selection, across events.
		$all  = 0 === $event_id;
		$back = bde_dashboard_url( $all ? array( 'view' => 'registrants' ) : array( 'event' => $event_id ) ) . '#bde-email';

		if ( $all ? ! bde_get_user_events() : ! bde_user_can_access_event( $event_id ) ) {
			wp_die( esc_html__( 'You are not assigned to this event.', 'bd-events' ), 403 );
		}

		$subject = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
		$format  = isset( $_POST['format'] ) && 'html' === $_POST['format'] ? 'html' : 'text';
		if ( 'html' === $format ) {
			$message = isset( $_POST['message_html'] ) ? self::sanitize_html( wp_unslash( $_POST['message_html'] ) ) : '';
		} else {
			$message = isset( $_POST['message_text'] ) ? wp_kses_post( wp_unslash( $_POST['message_text'] ) ) : '';
		}

		// Keep what was typed so a test send or a failed check never loses the draft.
		self::save_draft( $event_id, $subject, $message, $format );

		if ( '' === $subject || '' === trim( wp_strip_all_tags( $message ) ) ) {
			BDE_Dashboard::flash( 'error', __( 'Add a subject and a message first.', 'bd-events' ) );
			wp_safe_redirect( $back );
			exit;
		}

		$mail_format = 'html' === $format ? 'html' : 'visual';

		if ( ! empty( $_POST['bde_test'] ) ) {
			$email = wp_get_current_user()->user_email;
			if ( BDE_Mail_Queue::send_test( $email, $subject, $message, $mail_format, $event_id ) ) {
				/* translators: %s: email address */
				BDE_Dashboard::flash( 'success', sprintf( __( 'Test sent to %s. Check your inbox, then send it when you’re happy.', 'bd-events' ), $email ) );
			} else {
				BDE_Dashboard::flash( 'error', __( 'The test email could not be sent. Check the site’s email settings.', 'bd-events' ) . ( BDE_Mail_Queue::last_error() ? ' (' . BDE_Mail_Queue::last_error() . ')' : '' ) );
			}
			wp_safe_redirect( $back );
			exit;
		}

		if ( empty( $_POST['confirm'] ) ) {
			BDE_Dashboard::flash( 'error', __( 'Tick the confirmation box to send this email.', 'bd-events' ) );
			wp_safe_redirect( $back );
			exit;
		}

		if ( $all ) {
			self::send_across_events( $subject, $message, $mail_format, $back );
		}

		// "Selected" sends only to the registrants ticked in the list.
		$emails = null;
		if ( isset( $_POST['audience'] ) && 'selected' === $_POST['audience'] ) {
			$ids    = isset( $_POST['recipients'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['recipients'] ) ) ) : array();
			$emails = bde_registrant_emails( $event_id, $ids );
			if ( ! $emails ) {
				BDE_Dashboard::flash( 'error', __( 'None of the selected registrants has an email address. Select people in the Registrants list first.', 'bd-events' ) );
				wp_safe_redirect( $back );
				exit;
			}
		}

		// Stop double-clicks from sending the same email twice.
		$lock = 'bde_sending_' . $event_id;
		if ( get_transient( $lock ) ) {
			BDE_Dashboard::flash( 'error', __( 'An email for this event was just sent. Please wait a minute before sending another.', 'bd-events' ) );
			wp_safe_redirect( $back );
			exit;
		}
		set_transient( $lock, 1, MINUTE_IN_SECONDS );

		$result = BDE_Mail_Queue::create(
			array(
				'audience' => null === $emails ? 'event' : 'selected',
				'event_id' => $event_id,
				'emails'   => (array) $emails,
				'subject'  => $subject,
				'body'     => $message,
				'format'   => $mail_format,
			)
		);

		if ( is_wp_error( $result ) ) {
			delete_transient( $lock );
			BDE_Dashboard::flash( 'error', $result->get_error_message() );
		} else {
			self::clear_draft( $event_id );
			$campaign = BDE_Mail_Queue::get( $result );
			BDE_Dashboard::flash(
				'success',
				/* translators: %s: number of people */
				sprintf( _n( 'Your email is on its way to %s person. Progress shows under Sent emails.', 'Your email is on its way to %s people. Progress shows under Sent emails.', (int) $campaign->total, 'bd-events' ), number_format_i18n( (int) $campaign->total ) )
			);
		}

		wp_safe_redirect( $back );
		exit;
	}

	/**
	 * All registrants: one email per event, so each person gets the event they registered
	 * for filled in; anyone ticked under several events gets it once.
	 */
	private static function send_across_events( $subject, $message, $format, $back ) {
		global $wpdb;
		$ids    = isset( $_POST['recipients'] ) ? array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['recipients'] ) ) ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in handle().
		$events = array_map( 'intval', wp_list_pluck( bde_get_user_events(), 'ID' ) );
		$groups = array();
		if ( $ids && $events ) {
			$t = bde_entries_table();
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- integers only.
			$entries = $wpdb->get_results( "SELECT event_id, LOWER(email) AS email FROM $t WHERE status <> 'trash' AND email <> '' AND event_id IN (" . implode( ',', $events ) . ') AND id IN (' . implode( ',', $ids ) . ') ORDER BY id DESC' );
			$seen    = array();
			foreach ( $entries as $entry ) {
				if ( ! isset( $seen[ $entry->email ] ) ) {
					$seen[ $entry->email ]               = true;
					$groups[ (int) $entry->event_id ][] = $entry->email;
				}
			}
		}
		if ( ! $groups ) {
			BDE_Dashboard::flash( 'error', __( 'None of the selected registrants has an email address. Select people in the Registrants list first.', 'bd-events' ) );
			wp_safe_redirect( $back );
			exit;
		}

		$lock = 'bde_sending_all_' . get_current_user_id();
		if ( get_transient( $lock ) ) {
			BDE_Dashboard::flash( 'error', __( 'An email was just sent. Please wait a minute before sending another.', 'bd-events' ) );
			wp_safe_redirect( $back );
			exit;
		}
		set_transient( $lock, 1, MINUTE_IN_SECONDS );

		$sent   = 0;
		$errors = array();
		foreach ( $groups as $event_id => $emails ) {
			$result = BDE_Mail_Queue::create(
				array(
					'audience' => 'selected',
					'event_id' => $event_id,
					'emails'   => $emails,
					'subject'  => $subject,
					'body'     => $message,
					'format'   => $format,
				)
			);
			if ( is_wp_error( $result ) ) {
				$errors[] = $result->get_error_message();
			} else {
				$sent += (int) BDE_Mail_Queue::get( $result )->total;
			}
		}

		if ( $sent ) {
			self::clear_draft( 0 );
			BDE_Dashboard::flash(
				'success',
				/* translators: %s: number of people */
				sprintf( _n( 'Your email is on its way to %s person.', 'Your email is on its way to %s people.', $sent, 'bd-events' ), number_format_i18n( $sent ) )
			);
		} else {
			delete_transient( $lock );
			BDE_Dashboard::flash( 'error', $errors ? $errors[0] : __( 'There’s no one to send this to.', 'bd-events' ) );
		}
		wp_safe_redirect( $back );
		exit;
	}

	private static function draft_key( $event_id ) {
		return 'bde_draft_' . get_current_user_id() . '_' . (int) $event_id;
	}

	private static function save_draft( $event_id, $subject, $message, $format ) {
		set_transient(
			self::draft_key( $event_id ),
			array(
				'subject' => $subject,
				'message' => $message,
				'format'  => $format,
			),
			DAY_IN_SECONDS
		);
	}

	/**
	 * Clean pasted email HTML: keep what email designs use (tables, inline styles,
	 * <style> blocks, layout attributes), drop scripts, forms, frames and event handlers.
	 */
	public static function sanitize_html( $html ) {
		$allowed = wp_kses_allowed_html( 'post' );
		$layout  = array(
			'align'       => true,
			'valign'      => true,
			'bgcolor'     => true,
			'background'  => true,
			'width'       => true,
			'height'      => true,
			'border'      => true,
			'cellpadding' => true,
			'cellspacing' => true,
			'style'       => true,
			'class'       => true,
			'id'          => true,
			'role'        => true,
			'dir'         => true,
		);
		foreach ( array( 'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'div', 'span', 'p', 'img', 'a', 'h1', 'h2', 'h3', 'h4', 'center', 'font', 'body' ) as $tag ) {
			$allowed[ $tag ] = array_merge( isset( $allowed[ $tag ] ) ? $allowed[ $tag ] : array(), $layout );
		}
		$allowed['font']  = array_merge( $allowed['font'], array( 'color' => true, 'face' => true, 'size' => true ) );
		$allowed['html']  = array( 'lang' => true, 'dir' => true, 'xmlns' => true );
		$allowed['head']  = array();
		$allowed['title'] = array();
		$allowed['meta']  = array( 'name' => true, 'content' => true, 'charset' => true, 'http-equiv' => true );
		$allowed['style'] = array( 'type' => true, 'media' => true );

		// kses drops these tags but would leave their inner text behind, so remove them whole first.
		$html = preg_replace( '#<(script|noscript|iframe|object|embed|form|select|textarea|button)\b[^>]*>.*?</\1\s*>#is', '', (string) $html );

		return trim( wp_kses( $html, $allowed ) );
	}

	private static function clear_draft( $event_id ) {
		delete_transient( self::draft_key( $event_id ) );
	}

	/**
	 * The organiser's unsent draft for an event, if any.
	 *
	 * @return array{subject:string, message:string}
	 */
	public static function get_draft( $event_id ) {
		$draft = get_transient( self::draft_key( $event_id ) );
		return is_array( $draft ) ? $draft : array(
			'subject' => '',
			'message' => '',
		);
	}
}
