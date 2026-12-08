<?php
/**
 * One-off import from Fluent Forms and FluentCRM, reading their database tables directly
 * (so it works with both plugins switched off). Safe to run more than once: forms,
 * entries and contacts already imported are skipped.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Migrate {

	const MAP = 'bde_ff_form_map';

	private static function table_exists( $table ) {
		global $wpdb;
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
	}

	public static function available() {
		global $wpdb;
		return self::table_exists( $wpdb->prefix . 'fluentform_forms' ) || self::table_exists( $wpdb->prefix . 'fc_subscribers' );
	}

	/**
	 * @return array<string, int> What was imported.
	 */
	public static function run() {
		global $wpdb;
		$report = array(
			'forms'      => 0,
			'events'     => 0,
			'entries'    => 0,
			'contacts'   => 0,
			'campaigns'  => 0,
			'shortcodes' => 0,
		);
		$map    = get_option( self::MAP, array() );
		$map    = is_array( $map ) ? $map : array();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( self::table_exists( $wpdb->prefix . 'fluentform_forms' ) ) {
			$forms = $wpdb->get_results( "SELECT id, title, form_fields FROM {$wpdb->prefix}fluentform_forms ORDER BY id" );

			// Which events used which Fluent Form.
			$by_form = array();
			foreach ( $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_bde_form_id' AND meta_value <> '0'" ) as $row ) {
				$by_form[ (int) $row->meta_value ][] = (int) $row->post_id;
			}

			foreach ( $forms as $form ) {
				$ff_id  = (int) $form->id;
				$parsed = self::convert_form( (string) $form->form_fields );
				$fields = BDE_Forms::sanitize_fields( $parsed['fields'] );

				if ( ! empty( $by_form[ $ff_id ] ) ) {
					foreach ( $by_form[ $ff_id ] as $event_id ) {
						if ( ! bde_event_fields( $event_id ) && $fields ) {
							update_post_meta( $event_id, '_bde_fields', wp_slash( wp_json_encode( $fields ) ) );
							update_post_meta( $event_id, '_bde_reg_mode', 'form' );
							if ( $parsed['submit'] ) {
								update_post_meta( $event_id, '_bde_submit_label', $parsed['submit'] );
							}
							++$report['events'];
						}
					}
					$map[ $ff_id ] = array( 'events' => $by_form[ $ff_id ] );
					continue;
				}

				if ( isset( $map[ $ff_id ]['form'] ) && get_post( $map[ $ff_id ]['form'] ) ) {
					continue;
				}
				$title   = (string) $form->title;
				$type    = preg_match( '/subscri|newsletter/i', $title ) ? 'newsletter' : ( preg_match( '/contact/i', $title ) ? 'contact' : 'general' );
				$post_id = wp_insert_post(
					array(
						'post_type'   => BDE_Forms::POST_TYPE,
						'post_status' => 'publish',
						'post_title'  => $title,
					)
				);
				if ( ! $post_id || is_wp_error( $post_id ) ) {
					continue;
				}
				update_post_meta( $post_id, '_bdf_fields', wp_slash( wp_json_encode( $fields ) ) );
				$success = self::confirmation_message( $ff_id );
				update_post_meta(
					$post_id,
					'_bdf_settings',
					array(
						'type'       => $type,
						'submit'     => $parsed['submit'] ? $parsed['submit'] : ( 'newsletter' === $type ? __( 'Subscribe', 'bd-events' ) : __( 'Send', 'bd-events' ) ),
						'success'    => $success ? $success : ( 'newsletter' === $type ? __( 'You’re subscribed. Watch your inbox for our next events.', 'bd-events' ) : __( 'Thank you. Your message has been sent and we’ll get back to you soon.', 'bd-events' ) ),
						'notify'     => 'contact' === $type && function_exists( 'bdc_mod' ) && is_email( bdc_mod( 'email' ) ) ? bdc_mod( 'email' ) : '',
						'newsletter' => 'newsletter' === $type,
					)
				);
				$map[ $ff_id ] = array( 'form' => (int) $post_id );
				++$report['forms'];
			}
			update_option( self::MAP, $map, false );

			// Entries.
			$links = array();
			if ( self::table_exists( bde_table() ) ) {
				foreach ( $wpdb->get_results( 'SELECT entry_id, event_id FROM ' . bde_table() ) as $row ) {
					$links[ (int) $row->entry_id ] = (int) $row->event_id;
				}
			}
			$done = array_flip( array_map( 'intval', $wpdb->get_col( 'SELECT legacy_id FROM ' . bde_entries_table() . ' WHERE legacy_id > 0' ) ) );
			$subs = $wpdb->get_results( "SELECT id, form_id, response, status, created_at FROM {$wpdb->prefix}fluentform_submissions WHERE status <> 'trashed' ORDER BY id" );
			foreach ( $subs as $sub ) {
				if ( isset( $done[ (int) $sub->id ] ) ) {
					continue;
				}
				$ff_id    = (int) $sub->form_id;
				$event_id = isset( $links[ (int) $sub->id ] ) ? $links[ (int) $sub->id ] : 0;
				$form_id  = 0;
				if ( ! $event_id ) {
					if ( isset( $map[ $ff_id ]['form'] ) ) {
						$form_id = (int) $map[ $ff_id ]['form'];
					} elseif ( isset( $map[ $ff_id ]['events'] ) && 1 === count( $map[ $ff_id ]['events'] ) ) {
						$event_id = (int) $map[ $ff_id ]['events'][0];
					} else {
						continue;
					}
				}
				$fields   = $event_id ? bde_event_fields( $event_id ) : BDE_Forms::form_fields( $form_id );
				$response = json_decode( (string) $sub->response, true );
				$values   = self::convert_values( is_array( $response ) ? $response : array() );
				$contact  = bde_extract_contact( $fields, $values );
				if ( empty( $contact['email'] ) ) {
					foreach ( $values as $value ) {
						if ( is_string( $value ) && is_email( $value ) ) {
							$contact['email'] = strtolower( $value );
							break;
						}
					}
				}
				$created = get_gmt_from_date( $sub->created_at );
				$saved   = BDE_Forms::save_entry(
					array(
						'event_id'   => $event_id,
						'form_id'    => $form_id,
						'contact'    => $contact,
						'values'     => $values,
						'status'     => 'unread' === $sub->status ? 'new' : 'read',
						'legacy_id'  => (int) $sub->id,
						'created_at' => $created,
					)
				);
				if ( $saved ) {
					++$report['entries'];
					$newsletter = $form_id && BDE_Forms::form_settings( $form_id )['newsletter'];
					if ( BDE_Contacts::upsert( array_merge( $contact, array( 'created_at' => $created ) ), $event_id ? 'registration' : ( $newsletter ? 'newsletter' : 'form' ), $newsletter ) ) {
						++$report['contacts'];
					}
				}
			}

			// Pages using [fluentform id="…"] get the new shortcode.
			$posts = $wpdb->get_results( "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_content LIKE '%[fluentform %' AND post_status IN ('publish','draft','private','future') AND post_type NOT IN ('revision')" );
			foreach ( $posts as $post ) {
				$content = preg_replace_callback(
					'/\[fluentform\s+id=["\']?(\d+)["\']?\s*\]/',
					function ( $m ) use ( $map ) {
						return isset( $map[ (int) $m[1] ]['form'] ) ? '[bd_form id="' . (int) $map[ (int) $m[1] ]['form'] . '"]' : $m[0];
					},
					$post->post_content
				);
				if ( $content !== $post->post_content ) {
					wp_update_post( array( 'ID' => $post->ID, 'post_content' => wp_slash( $content ) ) );
					++$report['shortcodes'];
				}
			}

			// Home page newsletter form.
			$newsletter = (int) get_theme_mod( 'bdc_newsletter_form' );
			if ( $newsletter && isset( $map[ $newsletter ]['form'] ) ) {
				set_theme_mod( 'bdc_newsletter_form', (int) $map[ $newsletter ]['form'] );
			}
		}

		// FluentCRM contacts, with their subscription status.
		if ( self::table_exists( $wpdb->prefix . 'fc_subscribers' ) ) {
			foreach ( $wpdb->get_results( "SELECT email, first_name, last_name, phone, status, created_at FROM {$wpdb->prefix}fc_subscribers" ) as $sub ) {
				$status = in_array( $sub->status, array( 'unsubscribed', 'bounced', 'complained', 'spammed' ), true ) ? ( 'bounced' === $sub->status ? 'bounced' : 'unsubscribed' ) : null;
				$known  = BDE_Contacts::get_by_email( $sub->email );
				if ( BDE_Contacts::upsert( (array) $sub, 'import', false, $status ) && ! $known ) {
					++$report['contacts'];
				}
			}
		}

		// Emails sent from the dashboard through FluentCRM, kept in the event's history.
		foreach ( $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_bde_email_log'" ) as $row ) {
			$log = maybe_unserialize( $row->meta_value );
			if ( ! is_array( $log ) || empty( $log['campaign_id'] ) ) {
				continue;
			}
			$ref = 'fluentcrm:' . (int) $log['campaign_id'];
			if ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . bde_campaigns_table() . ' WHERE legacy_ref = %s', $ref ) ) ) {
				continue;
			}
			$count = 0;
			if ( self::table_exists( $wpdb->prefix . 'fc_campaigns' ) ) {
				$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT recipients_count FROM {$wpdb->prefix}fc_campaigns WHERE id = %d", $log['campaign_id'] ) );
			}
			$wpdb->insert(
				bde_campaigns_table(),
				array(
					'event_id'    => (int) $row->post_id,
					'audience'    => isset( $log['audience'] ) && 'selected' === $log['audience'] ? 'selected' : 'event',
					'subject'     => (string) $log['subject'],
					'body'        => '',
					'status'      => 'sent',
					'total'       => $count,
					'sent'        => $count,
					'created_by'  => (int) $log['user'],
					'legacy_ref'  => $ref,
					'created_at'  => gmdate( 'Y-m-d H:i:s', (int) $log['time'] ),
					'finished_at' => gmdate( 'Y-m-d H:i:s', (int) $log['time'] ),
				)
			);
			++$report['campaigns'];
		}
		// phpcs:enable

		update_option( 'bde_migrated_at', time(), false );
		return $report;
	}

	private static function confirmation_message( $ff_id ) {
		global $wpdb;
		$json = $wpdb->get_var( $wpdb->prepare( "SELECT value FROM {$wpdb->prefix}fluentform_form_meta WHERE form_id = %d AND meta_key = 'formSettings'", $ff_id ) );
		$data = json_decode( (string) $json, true );
		$text = isset( $data['confirmation']['messageToShow'] ) ? trim( wp_strip_all_tags( $data['confirmation']['messageToShow'] ) ) : '';
		return $text;
	}

	/**
	 * Fluent Forms field JSON → our fields.
	 *
	 * @return array{fields: array[], submit: string}
	 */
	public static function convert_form( $json ) {
		$data   = json_decode( $json, true );
		$fields = array();
		$submit = '';
		if ( isset( $data['submitButton']['settings']['button_ui']['text'] ) ) {
			$submit = sanitize_text_field( $data['submitButton']['settings']['button_ui']['text'] );
		}
		self::walk( isset( $data['fields'] ) ? $data['fields'] : array(), $fields, $submit, 'full' );
		return array(
			'fields' => $fields,
			'submit' => $submit,
		);
	}

	private static function walk( $list, &$fields, &$submit, $width ) {
		foreach ( (array) $list as $field ) {
			if ( ! empty( $field['columns'] ) ) {
				$half = count( $field['columns'] ) > 1 ? 'half' : 'full';
				foreach ( $field['columns'] as $column ) {
					self::walk( isset( $column['fields'] ) ? $column['fields'] : array(), $fields, $submit, $half );
				}
				continue;
			}
			$element  = isset( $field['element'] ) ? $field['element'] : '';
			$settings = isset( $field['settings'] ) ? $field['settings'] : array();
			$attrs    = isset( $field['attributes'] ) ? $field['attributes'] : array();
			$name     = isset( $attrs['name'] ) ? (string) $attrs['name'] : '';
			$label    = ! empty( $settings['label'] ) ? wp_strip_all_tags( $settings['label'] ) : ( ! empty( $attrs['placeholder'] ) ? $attrs['placeholder'] : '' );
			$required = ! empty( $settings['validation_rules']['required']['value'] );
			$options  = array();
			if ( ! empty( $settings['advanced_options'] ) ) {
				foreach ( $settings['advanced_options'] as $option ) {
					$options[] = isset( $option['label'] ) && '' !== $option['label'] ? $option['label'] : ( isset( $option['value'] ) ? $option['value'] : '' );
				}
			}
			$map = array(
				'input_email'         => 'email',
				'input_text'          => 'text',
				'textarea'            => 'textarea',
				'phone'               => 'phone',
				'select'              => ! empty( $attrs['multiple'] ) ? 'checkboxes' : 'select',
				'input_radio'         => 'radio',
				'input_checkbox'      => 'checkboxes',
				'input_url'           => 'url',
				'input_date'          => 'date',
				'input_number'        => preg_match( '/phone|mobile|tel/i', $name . ' ' . $label ) ? 'phone' : 'number',
				'terms_and_condition' => 'consent',
				'gdpr_agreement'      => 'consent',
				'section_break'       => 'heading',
				'custom_html'         => 'heading',
			);
			if ( 'custom_submit_button' === $element ) {
				if ( ! empty( $settings['button_ui']['text'] ) ) {
					$submit = sanitize_text_field( $settings['button_ui']['text'] );
				}
				continue;
			}
			if ( 'input_name' === $element ) {
				$first    = isset( $field['fields']['first_name'] ) ? $field['fields']['first_name'] : array();
				$required = ! empty( $first['settings']['validation_rules']['required']['value'] );
				$fields[] = array(
					'id'       => $name ? $name : 'name',
					'type'     => 'name',
					'label'    => $label ? $label : __( 'Full name', 'bd-events' ),
					'required' => $required,
					'width'    => 'full',
				);
				continue;
			}
			if ( ! isset( $map[ $element ] ) ) {
				continue;
			}
			$type = $map[ $element ];
			$help = isset( $settings['help_message'] ) ? wp_strip_all_tags( $settings['help_message'] ) : '';
			if ( 'consent' === $type ) {
				$label = ! empty( $settings['tnc_html'] ) ? wp_strip_all_tags( $settings['tnc_html'] ) : $label;
			} elseif ( 'heading' === $type ) {
				$help  = 'custom_html' === $element ? wp_strip_all_tags( isset( $settings['html_codes'] ) ? $settings['html_codes'] : '' ) : ( isset( $settings['description'] ) ? wp_strip_all_tags( $settings['description'] ) : '' );
				$name  = $name ? $name : 'heading';
			}
			$fields[] = array(
				'id'          => $name ? $name : $type,
				'type'        => $type,
				'label'       => $label ? $label : ucwords( str_replace( array( '_', '-' ), ' ', $name ) ),
				'placeholder' => isset( $attrs['placeholder'] ) ? $attrs['placeholder'] : '',
				'help'        => $help,
				'required'    => $required,
				'width'       => $width,
				'options'     => $options,
			);
		}
	}

	/**
	 * A Fluent Forms response → answers keyed by field ID (names become first/last).
	 */
	public static function convert_values( array $response ) {
		$values = array();
		foreach ( $response as $key => $value ) {
			if ( 0 === strpos( (string) $key, '_' ) || '' === $value || array() === $value ) {
				continue;
			}
			if ( is_array( $value ) && ( isset( $value['first_name'] ) || isset( $value['last_name'] ) ) ) {
				$first = trim( ( isset( $value['first_name'] ) ? $value['first_name'] : '' ) . ' ' . ( isset( $value['middle_name'] ) ? $value['middle_name'] : '' ) );
				$value = array(
					'first' => sanitize_text_field( $first ),
					'last'  => sanitize_text_field( isset( $value['last_name'] ) ? $value['last_name'] : '' ),
				);
			} elseif ( is_array( $value ) ) {
				$value = array_values( array_map( 'sanitize_text_field', array_filter( $value, 'is_scalar' ) ) );
			} else {
				$value = sanitize_textarea_field( (string) $value );
			}
			$values[ sanitize_key( $key ) ] = $value;
		}
		return $values;
	}
}
