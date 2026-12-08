<?php
/**
 * Links Fluent Forms submissions to events and blocks submissions to closed events.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Registrations {

	public static function init() {
		add_filter( 'fluentform/validation_errors', array( __CLASS__, 'block_closed' ), 10, 3 );
		add_action( 'fluentform/submission_inserted', array( __CLASS__, 'record' ), 20, 3 );
		add_filter( 'fluentform/submission_confirmation', array( __CLASS__, 'confirmation_data' ), 10, 5 );
	}

	/**
	 * Hand the registrant's name and email back with the success response, for the thank-you popup.
	 */
	public static function confirmation_data( $return_data, $form, $confirmation, $insert_id, $form_data ) {
		if ( is_array( $return_data ) && self::resolve_event( $form_data, $form->id ) ) {
			$contact             = bde_extract_contact( (array) $form_data, $form->id );
			$return_data['bde'] = array(
				'first_name' => isset( $contact['first_name'] ) ? $contact['first_name'] : '',
				'last_name'  => isset( $contact['last_name'] ) ? $contact['last_name'] : '',
				'email'      => isset( $contact['email'] ) ? $contact['email'] : '',
			);
		}
		return $return_data;
	}

	/**
	 * Which event a submission belongs to: the event page the form was embedded on,
	 * or, failing that, the only event that uses this form.
	 */
	public static function resolve_event( $form_data, $form_id ) {
		$embedded = isset( $form_data['__fluent_form_embded_post_id'] ) ? absint( $form_data['__fluent_form_embded_post_id'] ) : 0;
		if ( $embedded && BDE_POST_TYPE === get_post_type( $embedded ) && (int) get_post_meta( $embedded, '_bde_form_id', true ) === (int) $form_id ) {
			return $embedded;
		}

		$ids = get_posts(
			array(
				'post_type'   => BDE_POST_TYPE,
				'post_status' => 'any',
				'numberposts' => 2,
				'fields'      => 'ids',
				'meta_key'    => '_bde_form_id',
				'meta_value'  => (string) (int) $form_id,
			)
		);
		return 1 === count( $ids ) ? (int) $ids[0] : 0;
	}

	public static function block_closed( $errors, $form_data, $form ) {
		$event_id = self::resolve_event( $form_data, $form->id );
		if ( $event_id && bde_is_closed( $event_id ) ) {
			$errors['restricted'] = array( __( 'Registration for this event has closed.', 'bd-events' ) );
		}
		return $errors;
	}

	public static function record( $entry_id, $form_data, $form ) {
		$event_id = self::resolve_event( $form_data, $form->id );
		if ( ! $event_id ) {
			return;
		}

		$contact = bde_extract_contact( (array) $form_data, $form->id );

		global $wpdb;
		$wpdb->replace(
			bde_table(),
			array(
				'event_id'   => $event_id,
				'form_id'    => (int) $form->id,
				'entry_id'   => (int) $entry_id,
				'email'      => isset( $contact['email'] ) ? $contact['email'] : '',
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%d', '%d', '%d', '%s', '%s' )
		);

		BDE_CRM::add_registrant( $event_id, $contact );

		do_action( 'bde_registration_recorded', $event_id, $entry_id, $contact );
	}
}
