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

		$body = 'html' === $format ? self::with_unsubscribe_footer( $message ) : wpautop( $message );

		if ( ! empty( $_POST['bde_test'] ) ) {
			$result = self::send_test( $event_id, $subject, $body, $format );
			if ( is_wp_error( $result ) ) {
				BDE_Dashboard::flash( 'error', $result->get_error_message() );
			} else {
				/* translators: %s: email address */
				BDE_Dashboard::flash( 'success', sprintf( __( 'Test sent to %s. Check your inbox, then send it to everyone when you’re happy.', 'bd-events' ), $result ) );
			}
			wp_safe_redirect( $back );
			exit;
		}

		if ( empty( $_POST['confirm'] ) ) {
			BDE_Dashboard::flash( 'error', __( 'Tick the confirmation box to send this to all registrants.', 'bd-events' ) );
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

		$result = self::send( $event_id, $subject, $body, $format );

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
			self::clear_draft( $event_id );
			BDE_Dashboard::flash( 'success', __( 'Your email is on its way. FluentCRM is sending it to registrants now.', 'bd-events' ) );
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

	/**
	 * FluentCRM sends raw HTML as-is, so add its unsubscribe footer when the design has none.
	 */
	public static function with_unsubscribe_footer( $html ) {
		if ( preg_match( '/##crm\.(unsubscribe|manage_subscription)_url##|\{\{crm\.(unsubscribe|manage_subscription)_html|\{\{crm_global_email_footer\}\}/', $html ) ) {
			return $html;
		}
		$footer = '<div style="max-width:600px;margin:24px auto 0;padding:16px;color:#646a77;font-family:Arial,sans-serif;font-size:12px;line-height:1.5;text-align:center">{{crm_global_email_footer}}</div>';
		return false !== stripos( $html, '</body>' )
			? preg_replace( '#</body>#i', $footer . '</body>', $html, 1 )
			: $html . $footer;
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

	/**
	 * Send the draft only to the signed-in organiser, through FluentCRM's own test email,
	 * so it looks exactly like the real thing.
	 *
	 * @return string|WP_Error The address it was sent to.
	 */
	public static function send_test( $event_id, $subject, $html, $format = 'text' ) {
		if ( ! BDE_CRM::available() || ! class_exists( '\FluentCrm\App\Services\Helper' ) ) {
			return new WP_Error( 'bde_no_crm', __( 'FluentCRM is not active.', 'bd-events' ) );
		}

		// FluentCRM fills personalisation from a contact, so make sure this event's registrants are in it.
		BDE_CRM::sync_event( $event_id );

		$email = wp_get_current_user()->user_email;

		// FluentCRM can't build a test without at least one contact; send a plain preview instead.
		if ( ! \FluentCrm\App\Models\Subscriber::count() ) {
			return self::send_plain_test( $email, $subject, $html, $format ) ? $email : new WP_Error( 'bde_test_failed', __( 'The test email could not be sent. Check the site’s email settings.', 'bd-events' ) );
		}

		$template = self::design_template( $format );
		$result   = self::as_admin(
			function () use ( $email, $subject, $html, $template ) {
				return self::rest(
					'/campaigns/send-test-email',
					array(
						'test_campaign' => 'yes',
						'email'         => $email,
						'campaign'      => array(
							'email_subject'    => $subject,
							'email_pre_header' => '',
							'email_body'       => $html,
							'design_template'  => $template,
							'settings'         => array(
								'template_config' => \FluentCrm\App\Services\Helper::getTemplateConfig( $template ),
							),
						),
					)
				);
			}
		);

		return is_wp_error( $result ) ? $result : $email;
	}

	/**
	 * Preview through wp_mail, used only while FluentCRM has no contacts yet.
	 */
	private static function send_plain_test( $email, $subject, $html, $format = 'text' ) {
		$user  = wp_get_current_user();
		$first = $user->first_name ? $user->first_name : $user->display_name;
		$body  = strtr(
			$html,
			array(
				'{{contact.first_name}}'      => $first,
				'{{contact.last_name}}'       => $user->last_name,
				'{{contact.full_name}}'       => $user->display_name,
				'{{contact.email}}'           => $email,
				'{{crm_global_email_footer}}' => esc_html__( 'Unsubscribe footer is added here in the real email.', 'bd-events' ),
			)
		);
		// Pasted HTML is already a full design; send it as it is.
		if ( 'html' === $format ) {
			return wp_mail( $email, 'TEST: ' . $subject, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
		}
		$page = '<div style="background:#f4f0e8;padding:32px 16px;font-family:Arial,sans-serif">'
			. '<div style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:12px;padding:32px;color:#0b0d12;font-size:16px;line-height:1.6">'
			. $body
			. '</div>'
			. '<p style="max-width:600px;margin:16px auto 0;color:#646a77;font-size:12px;text-align:center">'
			. esc_html__( 'Test preview. The real email uses your FluentCRM template and adds an unsubscribe link.', 'bd-events' )
			. '</p></div>';

		return wp_mail( $email, 'TEST: ' . $subject, $page, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}

	/**
	 * @return int|WP_Error FluentCRM campaign ID.
	 */
	/**
	 * FluentCRM design: its standard template for written messages, raw HTML for pasted designs.
	 */
	private static function design_template( $format ) {
		return 'html' === $format ? 'raw_html' : \FluentCrm\App\Services\Helper::getDefaultEmailTemplate();
	}

	public static function send( $event_id, $subject, $html, $format = 'text' ) {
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
				'title'           => sprintf( '%s — %s', get_the_title( $event_id ), $subject ),
				'email_subject'   => $subject,
				'email_body'      => $html,
				'design_template' => self::design_template( $format ),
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
			// FluentCRM errors carry a plain "message", not the code/data shape as_error() expects.
			$data = $response->get_data();
			return new WP_Error(
				'bde_crm',
				is_array( $data ) && ! empty( $data['message'] )
					? wp_strip_all_tags( $data['message'] )
					: __( 'FluentCRM could not send this email. Please try again.', 'bd-events' )
			);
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
