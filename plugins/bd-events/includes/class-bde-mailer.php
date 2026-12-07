<?php
/**
 * Organiser email blasts, sent as FluentCRM campaigns to the event's tag.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Mailer {

	public static function init() {
		add_action( 'admin_post_bde_send_email', array( __CLASS__, 'handle' ) );
	}

	public static function handle() {
		$event_id = isset( $_POST['event'] ) ? absint( $_POST['event'] ) : 0;
		check_admin_referer( 'bde_send_email_' . $event_id );

		$back = bde_dashboard_url( array( 'event' => $event_id ) ) . '#bde-email';

		if ( ! bde_user_can_access_event( $event_id ) ) {
			wp_die( esc_html__( 'You are not assigned to this event.', 'bd-events' ), 403 );
		}

		$subject = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
		$message = isset( $_POST['message'] ) ? wp_kses_post( wp_unslash( $_POST['message'] ) ) : '';

		if ( '' === $subject || '' === trim( wp_strip_all_tags( $message ) ) || empty( $_POST['confirm'] ) ) {
			BDE_Dashboard::flash( 'error', __( 'Add a subject and message, and tick the confirmation box.', 'bd-events' ) );
			wp_safe_redirect( $back );
			exit;
		}

		// Stop double-clicks from sending the same blast twice.
		$lock = 'bde_sending_' . $event_id;
		if ( get_transient( $lock ) ) {
			BDE_Dashboard::flash( 'error', __( 'An email for this event was just sent. Please wait a minute before sending another.', 'bd-events' ) );
			wp_safe_redirect( $back );
			exit;
		}
		set_transient( $lock, 1, MINUTE_IN_SECONDS );

		$result = self::send( $event_id, $subject, wpautop( $message ) );

		if ( is_wp_error( $result ) ) {
			delete_transient( $lock );
			BDE_Dashboard::flash( 'error', $result->get_error_message() );
		} else {
			add_post_meta(
				$event_id,
				'_bde_email_log',
				array(
					'campaign_id' => (int) $result,
					'subject'     => $subject,
					'user'        => get_current_user_id(),
					'time'        => time(),
				)
			);
			BDE_Dashboard::flash( 'success', __( 'Your email is on its way. FluentCRM is sending it to registrants now.', 'bd-events' ) );
		}

		wp_safe_redirect( $back );
		exit;
	}

	/**
	 * @return int|WP_Error FluentCRM campaign ID.
	 */
	public static function send( $event_id, $subject, $html ) {
		if ( ! BDE_CRM::available() || ! class_exists( '\FluentCrm\App\Models\Campaign' ) ) {
			return new WP_Error( 'bde_no_crm', __( 'FluentCRM is not active.', 'bd-events' ) );
		}

		BDE_CRM::sync_event( $event_id );
		$tag_id = BDE_CRM::event_tag_id( $event_id );
		if ( ! $tag_id ) {
			return new WP_Error( 'bde_no_tag', __( 'Could not prepare the recipient list in FluentCRM.', 'bd-events' ) );
		}

		$campaign = \FluentCrm\App\Models\Campaign::create(
			array(
				'title'         => sprintf( '%s — %s', get_the_title( $event_id ), $subject ),
				'email_subject' => $subject,
				'email_body'    => $html,
			)
		);
		if ( ! $campaign || ! $campaign->id ) {
			return new WP_Error( 'bde_campaign', __( 'Could not create the email campaign.', 'bd-events' ) );
		}

		$id = (int) $campaign->id;
		fluentcrm_update_campaign_meta( $id, '_bde_event_id', $event_id );
		fluentcrm_update_campaign_meta( $id, '_bde_sent_by', get_current_user_id() );

		/*
		 * Organisers are not FluentCRM users, so after our own access check above the two
		 * FluentCRM steps (set recipients, send now) run as a site administrator. Going through
		 * FluentCRM's REST controllers keeps its queueing, throttling and unsubscribe handling.
		 */
		$result = self::as_admin(
			function () use ( $id, $tag_id ) {
				$recipients = self::rest(
					"/campaigns/{$id}/draft-recipients",
					array(
						'subscribers'         => array(
							array(
								'list' => 'all',
								'tag'  => (string) $tag_id,
							),
						),
						'excludedSubscribers' => array(
							array(
								'list' => null,
								'tag'  => null,
							),
						),
						'sending_filter'      => 'list_tag',
						'dynamic_segment'     => array(
							'id'   => '',
							'slug' => '',
						),
						'advanced_filters'    => array( array() ),
					)
				);
				if ( is_wp_error( $recipients ) ) {
					return $recipients;
				}
				return self::rest( "/campaigns/{$id}/schedule", array() );
			}
		);

		if ( is_wp_error( $result ) ) {
			$campaign->delete();
			return $result;
		}
		return $id;
	}

	private static function as_admin( callable $callback ) {
		$admins = get_users(
			array(
				'role'    => 'administrator',
				'number'  => 1,
				'fields'  => 'ID',
				'orderby' => 'ID',
			)
		);
		if ( ! $admins ) {
			return new WP_Error( 'bde_no_admin', __( 'No administrator account is available to send through FluentCRM.', 'bd-events' ) );
		}
		$previous = get_current_user_id();
		wp_set_current_user( (int) $admins[0] );
		try {
			return $callback();
		} finally {
			wp_set_current_user( $previous );
		}
	}

	private static function rest( $route, array $params ) {
		$request = new WP_REST_Request( 'POST', '/fluent-crm/v2' . $route );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( $params ) );
		foreach ( $params as $key => $value ) {
			$request->set_param( $key, $value );
		}
		$response = rest_do_request( $request );
		if ( $response->is_error() ) {
			$error = $response->as_error();
			$data  = $response->get_data();
			if ( is_array( $data ) && ! empty( $data['message'] ) ) {
				return new WP_Error( 'bde_crm', wp_strip_all_tags( $data['message'] ) );
			}
			return $error;
		}
		return $response->get_data();
	}

	public static function campaign_status( $campaign_id ) {
		if ( ! class_exists( '\FluentCrm\App\Models\Campaign' ) ) {
			return '';
		}
		$campaign = \FluentCrm\App\Models\Campaign::find( $campaign_id );
		if ( ! $campaign ) {
			return __( 'removed', 'bd-events' );
		}
		$labels = array(
			'processing'        => __( 'sending', 'bd-events' ),
			'working'           => __( 'sending', 'bd-events' ),
			'pending-scheduled' => __( 'queued', 'bd-events' ),
			'scheduled'         => __( 'queued', 'bd-events' ),
			'archived'          => __( 'sent', 'bd-events' ),
			'paused'            => __( 'paused', 'bd-events' ),
			'draft'             => __( 'draft', 'bd-events' ),
		);
		$status = $campaign->status;
		$label  = isset( $labels[ $status ] ) ? $labels[ $status ] : $status;
		if ( in_array( $status, array( 'archived', 'working' ), true ) && $campaign->recipients_count ) {
			/* translators: 1: status, 2: recipients */
			$label = sprintf( __( '%1$s to %2$d', 'bd-events' ), $label, (int) $campaign->recipients_count );
		}
		return $label;
	}
}
