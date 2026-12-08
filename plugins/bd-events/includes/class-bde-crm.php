<?php
/**
 * FluentCRM bridge: every registrant becomes a contact tagged with their event.
 */

defined( 'ABSPATH' ) || exit;

class BDE_CRM {

	public static function available() {
		return function_exists( 'FluentCrmApi' );
	}

	/**
	 * FluentCRM tag ID for an event, created on first use.
	 */
	public static function event_tag_id( $event_id ) {
		if ( ! self::available() ) {
			return 0;
		}
		$tag_id = (int) get_post_meta( $event_id, '_bde_crm_tag', true );
		if ( $tag_id && \FluentCrm\App\Models\Tag::find( $tag_id ) ) {
			return $tag_id;
		}
		$tags = FluentCrmApi( 'tags' )->importBulk(
			array(
				array(
					/* translators: %s: event title */
					'title' => sprintf( __( 'Event: %s', 'bd-events' ), get_the_title( $event_id ) ),
					'slug'  => 'bd-event-' . (int) $event_id,
				),
			)
		);
		$tag_id = $tags ? (int) $tags[0]->id : 0;
		update_post_meta( $event_id, '_bde_crm_tag', $tag_id );
		return $tag_id;
	}

	public static function registrants_list_id() {
		$list_id = (int) get_option( 'bde_crm_list' );
		if ( $list_id && \FluentCrm\App\Models\Lists::find( $list_id ) ) {
			return $list_id;
		}
		$lists   = FluentCrmApi( 'lists' )->importBulk(
			array(
				array(
					'title' => __( 'Event Registrants', 'bd-events' ),
					'slug'  => 'bd-event-registrants',
				),
			)
		);
		$list_id = $lists ? (int) $lists[0]->id : 0;
		update_option( 'bde_crm_list', $list_id );
		return $list_id;
	}

	/**
	 * Create or update the contact and tag them with the event. Existing unsubscribed
	 * contacts stay unsubscribed: FluentCRM never resurrects them without a forced update.
	 */
	public static function add_registrant( $event_id, array $contact ) {
		if ( ! self::available() || empty( $contact['email'] ) ) {
			return false;
		}
		try {
			$data = array(
				'email'  => $contact['email'],
				'status' => 'subscribed',
				'tags'   => array_filter( array( self::event_tag_id( $event_id ) ) ),
				'lists'  => array_filter( array( self::registrants_list_id() ) ),
			);
			foreach ( array( 'first_name', 'last_name', 'phone' ) as $key ) {
				if ( ! empty( $contact[ $key ] ) ) {
					$data[ $key ] = $contact[ $key ];
				}
			}
			return FluentCrmApi( 'contacts' )->createOrUpdate( $data );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * Make sure every registrant of an event (including ones from before the plugin) is in FluentCRM.
	 */
	public static function sync_event( $event_id ) {
		global $wpdb;
		$t = bde_table();
		$s = $wpdb->prefix . 'fluentform_submissions';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT s.form_id, s.response FROM $t r JOIN $s s ON s.id = r.entry_id WHERE r.event_id = %d AND s.status <> 'trashed'", $event_id ) );
		$count = 0;
		foreach ( $rows as $row ) {
			$response = json_decode( (string) $row->response, true );
			if ( is_array( $response ) && self::add_registrant( $event_id, bde_extract_contact( $response, $row->form_id ) ) ) {
				++$count;
			}
		}
		return $count;
	}
}
