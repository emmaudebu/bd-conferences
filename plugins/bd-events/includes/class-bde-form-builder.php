<?php
/**
 * Form builder (event screen and Forms → Edit), the Forms list and Forms → Entries.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Form_Builder {

	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'form_screen_assets' ) );
		add_action( 'edit_form_after_title', array( __CLASS__, 'form_screen' ) );
		add_action( 'add_meta_boxes_' . BDE_Forms::POST_TYPE, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . BDE_Forms::POST_TYPE, array( __CLASS__, 'save_form' ), 10, 2 );
		add_filter( 'manage_' . BDE_Forms::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . BDE_Forms::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_bde_entries_export', array( __CLASS__, 'export_entries' ) );
		add_action( 'admin_post_bde_entries_trash', array( __CLASS__, 'trash_entries' ) );
	}

	/* ---- The builder component ----------------------------------------- */

	public static function assets() {
		wp_enqueue_style( 'bde-form-builder', BDE_URL . 'assets/form-builder.css', array(), BDE_VERSION );
		wp_enqueue_script( 'bde-form-builder', BDE_URL . 'assets/form-builder.js', array(), BDE_VERSION, true );

		// "Copy fields from" another event or form.
		$sources = array();
		foreach ( get_posts( array( 'post_type' => array( BDE_POST_TYPE, BDE_Forms::POST_TYPE ), 'post_status' => array( 'publish', 'draft', 'future' ), 'numberposts' => 60 ) ) as $post ) {
			$fields = BDE_POST_TYPE === $post->post_type ? bde_event_fields( $post->ID ) : BDE_Forms::form_fields( $post->ID );
			if ( $fields ) {
				$sources[] = array(
					'title'  => ( BDE_POST_TYPE === $post->post_type ? __( 'Event: ', 'bd-events' ) : __( 'Form: ', 'bd-events' ) ) . get_the_title( $post ),
					'fields' => $fields,
				);
			}
		}
		$types = array();
		foreach ( BDE_Forms::types() as $key => $type ) {
			$types[ $key ] = array(
				'label'      => $type['label'],
				'icon'       => $type['icon'],
				'hasOptions' => ! empty( $type['has_options'] ),
			);
		}
		wp_localize_script(
			'bde-form-builder',
			'bdeBuilder',
			array(
				'types'   => $types,
				'presets' => BDE_Forms::presets(),
				'sources' => $sources,
				'files'   => array(
					'kinds'    => wp_list_pluck( BDE_Forms::file_kinds(), 'label' ),
					'hints'    => wp_list_pluck( BDE_Forms::file_kinds(), 'hint' ),
					'serverMb' => max( 1, (int) floor( wp_max_upload_size() / MB_IN_BYTES ) ),
				),
				'i18n'    => array(
					'replace'     => __( 'Replace the current fields with this set?', 'bd-events' ),
					'remove'      => __( 'Remove this field? Answers already collected stay in the entries.', 'bd-events' ),
					'noLabel'     => __( '(no label)', 'bd-events' ),
					'required'    => __( 'Required', 'bd-events' ),
					'half'        => __( 'Half width', 'bd-events' ),
					'label'       => __( 'Label', 'bd-events' ),
					'heading'     => __( 'Heading', 'bd-events' ),
					'consentText' => __( 'Text beside the tick box', 'bd-events' ),
					'placeholder' => __( 'Placeholder', 'bd-events' ),
					'help'        => __( 'Help text', 'bd-events' ),
					'helpHeading' => __( 'Text under the heading', 'bd-events' ),
					'options'     => __( 'Options, one per line', 'bd-events' ),
					'requiredOn'  => __( 'Required', 'bd-events' ),
					'requiredSub' => __( 'People can’t send the form without it.', 'bd-events' ),
					'width'       => __( 'Width', 'bd-events' ),
					'full'        => __( 'Full', 'bd-events' ),
					'halfShort'   => __( 'Half', 'bd-events' ),
					'key'         => __( 'Saved as', 'bd-events' ),
					'up'          => __( 'Move up', 'bd-events' ),
					'down'        => __( 'Move down', 'bd-events' ),
					'duplicate'   => __( 'Duplicate', 'bd-events' ),
					'delete'      => __( 'Remove', 'bd-events' ),
					'edit'        => __( 'Edit field', 'bd-events' ),
					'close'       => __( 'Close field', 'bd-events' ),
					'noEmail'     => __( 'Add an Email field so registrants get their confirmation and can be emailed later.', 'bd-events' ),
					'option'      => __( 'Option', 'bd-events' ),
					'accept'      => __( 'Accepted files', 'bd-events' ),
					'maxMb'       => __( 'Largest file (MB)', 'bd-events' ),
					/* translators: %s: size in MB */
					'serverMax'   => __( 'Your server accepts up to %s MB.', 'bd-events' ),
					'dropHere'    => __( 'Choose a file or drag it here', 'bd-events' ),
					'browse'      => __( 'Browse', 'bd-events' ),
				),
			)
		);
	}

	/**
	 * @param array[] $fields     Current fields.
	 * @param string  $input_name Name of the hidden input holding the JSON.
	 * @param bool    $need_email Warn when there's no Email field (event registration).
	 */
	public static function render( array $fields, $input_name, $need_email = false ) {
		?>
		<div class="bdfb" data-bdfb<?php echo $need_email ? ' data-need-email' : ''; ?>>
			<input type="hidden" name="<?php echo esc_attr( $input_name ); ?>" value="<?php echo esc_attr( wp_json_encode( $fields ) ); ?>" data-bdfb-input>
			<input type="hidden" name="<?php echo esc_attr( $input_name ); ?>_present" value="1">

			<div class="bdfb__top">
				<label class="bdfb__start">
					<span><?php esc_html_e( 'Start from', 'bd-events' ); ?></span>
					<select data-bdfb-preset>
						<option value=""><?php esc_html_e( 'Choose a ready-made set…', 'bd-events' ); ?></option>
						<optgroup label="<?php esc_attr_e( 'Templates', 'bd-events' ); ?>">
							<?php foreach ( BDE_Forms::presets() as $key => $preset ) : ?>
								<option value="preset:<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $preset['label'] ); ?></option>
							<?php endforeach; ?>
						</optgroup>
						<optgroup label="<?php esc_attr_e( 'Copy from', 'bd-events' ); ?>" data-bdfb-sources></optgroup>
					</select>
				</label>
				<span class="bdfb__count" data-bdfb-count></span>
			</div>

			<div class="bdfb__layout">
				<div class="bdfb__palette" role="group" aria-label="<?php esc_attr_e( 'Add a field', 'bd-events' ); ?>">
					<p class="bdfb__palette-title"><?php esc_html_e( 'Add a field', 'bd-events' ); ?></p>
					<?php foreach ( BDE_Forms::types() as $key => $type ) : ?>
						<button type="button" class="bdfb__add" data-bdfb-add="<?php echo esc_attr( $key ); ?>">
							<span class="bdfb__icon" data-icon="<?php echo esc_attr( $type['icon'] ); ?>" aria-hidden="true"></span>
							<?php echo esc_html( $type['label'] ); ?>
						</button>
					<?php endforeach; ?>
				</div>
				<div class="bdfb__canvas">
					<p class="bdfb__warn" data-bdfb-warn hidden></p>
					<ol class="bdfb__list" data-bdfb-list></ol>
					<div class="bdfb__empty" data-bdfb-empty hidden>
						<strong><?php esc_html_e( 'No fields yet', 'bd-events' ); ?></strong>
						<span><?php esc_html_e( 'Pick a ready-made set above, or add fields from the left.', 'bd-events' ); ?></span>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/* ---- Forms → Edit form ----------------------------------------------- */

	private static function is_form_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && BDE_Forms::POST_TYPE === $screen->post_type && 'post' === $screen->base;
	}

	public static function form_screen_assets() {
		if ( self::is_form_screen() ) {
			self::assets();
		} elseif ( isset( $_GET['page'] ) && 'bde-entries' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_enqueue_style( 'bde-form-builder', BDE_URL . 'assets/form-builder.css', array(), BDE_VERSION );
		}
	}

	public static function meta_boxes() {
		remove_meta_box( 'slugdiv', BDE_Forms::POST_TYPE, 'normal' );
		add_meta_box( 'bdf-use', __( 'Use this form', 'bd-events' ), array( __CLASS__, 'use_box' ), BDE_Forms::POST_TYPE, 'side', 'high' );
		add_meta_box( 'bdf-events', __( 'Used by events', 'bd-events' ), array( __CLASS__, 'events_box' ), BDE_Forms::POST_TYPE, 'side', 'high' );
	}

	public static function use_box( $post ) {
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>' . esc_html__( 'Save the form to get its shortcode.', 'bd-events' ) . '</p>';
			return;
		}
		$code = '[bd_form id="' . (int) $post->ID . '"]';
		?>
		<p><?php esc_html_e( 'Paste this shortcode into any page (a Shortcode block works best):', 'bd-events' ); ?></p>
		<p><input type="text" class="widefat code" readonly value="<?php echo esc_attr( $code ); ?>" onclick="this.select()"></p>
		<p><a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . BDE_Forms::POST_TYPE . '&page=bde-entries&form=' . (int) $post->ID ) ); ?>"><?php echo esc_html( sprintf( /* translators: %s: count */ __( 'View entries (%s)', 'bd-events' ), number_format_i18n( self::entry_count( $post->ID ) ) ) ); ?></a></p>
		<?php
	}

	/**
	 * Events that take their registration fields from this form.
	 */
	public static function events_box( $post ) {
		$events = 'auto-draft' === $post->post_status ? array() : bde_events_using_form( $post->ID );
		if ( ! $events ) {
			echo '<p>' . esc_html__( 'No events use this form yet. In an event’s Registration section, choose “A shared form” and pick this one.', 'bd-events' ) . '</p>';
			return;
		}
		?>
		<p class="bdf-shared-note">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: number of events */
					_n( 'Changes to the fields apply to %s event. Its registrants stay separate.', 'Changes to the fields apply to these %s events. Each keeps its own registrants.', count( $events ), 'bd-events' ),
					number_format_i18n( count( $events ) )
				)
			);
			?>
		</p>
		<ul class="bdf-shared-list">
			<?php foreach ( $events as $event_id ) : ?>
				<li>
					<a href="<?php echo esc_url( get_edit_post_link( $event_id ) ); ?>"><?php echo esc_html( get_the_title( $event_id ) ); ?></a>
					<small><?php echo esc_html( sprintf( /* translators: %s: count */ _n( '%s registrant', '%s registrants', bde_count_registrations( $event_id ), 'bd-events' ), number_format_i18n( bde_count_registrations( $event_id ) ) ) ); ?></small>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	public static function form_screen( $post ) {
		if ( BDE_Forms::POST_TYPE !== $post->post_type ) {
			return;
		}
		$settings = BDE_Forms::form_settings( $post->ID );
		$fields   = BDE_Forms::form_fields( $post->ID );
		if ( 'auto-draft' === $post->post_status && isset( $_GET['bdf_type'] ) && 'event' === $_GET['bdf_type'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$settings['type']   = 'event';
			$settings['submit'] = __( 'Register now', 'bd-events' );
			$fields             = $fields ? $fields : BDE_Forms::presets()['basic']['fields'];
		}
		wp_nonce_field( 'bdf_save_' . $post->ID, 'bdf_nonce' );
		?>
		<div class="bdfs">
			<section class="bdfs-card">
				<header class="bdfs-card__head"><span>01</span><div><h2><?php esc_html_e( 'Fields', 'bd-events' ); ?></h2><p><?php esc_html_e( 'What the form asks. Drag to reorder; click a field to edit it.', 'bd-events' ); ?></p></div></header>
				<?php self::render( $fields, 'bdf_fields', 'event' === $settings['type'] ); ?>
			</section>

			<section class="bdfs-card">
				<header class="bdfs-card__head"><span>02</span><div><h2><?php esc_html_e( 'After sending', 'bd-events' ); ?></h2><p><?php esc_html_e( 'What people see, and who gets notified.', 'bd-events' ); ?></p></div></header>
				<div class="bdfs-grid">
					<label class="bdfs-field">
						<span><?php esc_html_e( 'Form type', 'bd-events' ); ?></span>
						<select name="bdf_settings[type]">
							<option value="general" <?php selected( $settings['type'], 'general' ); ?>><?php esc_html_e( 'General', 'bd-events' ); ?></option>
							<option value="contact" <?php selected( $settings['type'], 'contact' ); ?>><?php esc_html_e( 'Contact', 'bd-events' ); ?></option>
							<option value="newsletter" <?php selected( $settings['type'], 'newsletter' ); ?>><?php esc_html_e( 'Newsletter sign-up', 'bd-events' ); ?></option>
							<option value="event" <?php selected( $settings['type'], 'event' ); ?>><?php esc_html_e( 'Event registration (shared)', 'bd-events' ); ?></option>
						</select>
						<small><?php esc_html_e( 'Newsletter sign-ups are added to your newsletter list under Mailing → Contacts. Event registration forms can be shared by several events; on events, the thank-you popup and emails come from each event’s own settings.', 'bd-events' ); ?></small>
					</label>
					<label class="bdfs-field">
						<span><?php esc_html_e( 'Button text', 'bd-events' ); ?></span>
						<input type="text" name="bdf_settings[submit]" value="<?php echo esc_attr( $settings['submit'] ); ?>">
					</label>
					<label class="bdfs-field bdfs-field--wide">
						<span><?php esc_html_e( 'Thank-you message', 'bd-events' ); ?></span>
						<textarea name="bdf_settings[success]" rows="2"><?php echo esc_textarea( $settings['success'] ); ?></textarea>
					</label>
					<label class="bdfs-field bdfs-field--wide">
						<span><?php esc_html_e( 'Email each submission to', 'bd-events' ); ?></span>
						<input type="text" name="bdf_settings[notify]" value="<?php echo esc_attr( $settings['notify'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
						<small><?php esc_html_e( 'Separate several addresses with commas. Leave empty for no notification. Replying to the email replies to the person who wrote.', 'bd-events' ); ?></small>
					</label>
					<label class="bdfs-check bdfs-field--wide">
						<input type="checkbox" name="bdf_settings[newsletter]" value="1" <?php checked( ! empty( $settings['newsletter'] ) ); ?>>
						<span><?php esc_html_e( 'Also add people who send this form to the newsletter list', 'bd-events' ); ?></span>
					</label>
				</div>
			</section>
		</div>
		<?php
	}

	public static function save_form( $post_id, $post ) {
		if ( ! isset( $_POST['bdf_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bdf_nonce'] ) ), 'bdf_save_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( isset( $_POST['bdf_fields'] ) ) {
			update_post_meta( $post_id, '_bdf_fields', wp_slash( wp_json_encode( BDE_Forms::sanitize_fields( wp_unslash( $_POST['bdf_fields'] ) ) ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_fields().
		}
		$in = isset( $_POST['bdf_settings'] ) && is_array( $_POST['bdf_settings'] ) ? wp_unslash( $_POST['bdf_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value below.
		update_post_meta(
			$post_id,
			'_bdf_settings',
			array(
				'type'       => isset( $in['type'] ) && in_array( $in['type'], array( 'general', 'contact', 'newsletter', 'event' ), true ) ? $in['type'] : 'general',
				'submit'     => isset( $in['submit'] ) && '' !== trim( $in['submit'] ) ? sanitize_text_field( $in['submit'] ) : __( 'Send', 'bd-events' ),
				'success'    => isset( $in['success'] ) ? sanitize_textarea_field( $in['success'] ) : '',
				'notify'     => isset( $in['notify'] ) ? implode( ', ', array_filter( array_map( 'sanitize_email', explode( ',', $in['notify'] ) ), 'is_email' ) ) : '',
				'newsletter' => ! empty( $in['newsletter'] ),
			)
		);
	}

	public static function columns( $columns ) {
		$date = isset( $columns['date'] ) ? $columns['date'] : '';
		unset( $columns['date'] );
		$columns['bdf_type']      = __( 'Type', 'bd-events' );
		$columns['bdf_shortcode'] = __( 'Shortcode', 'bd-events' );
		$columns['bdf_entries']   = __( 'Entries', 'bd-events' );
		$columns['date']          = $date;
		return $columns;
	}

	public static function column( $column, $post_id ) {
		if ( 'bdf_type' === $column ) {
			$labels = array(
				'general'    => __( 'General', 'bd-events' ),
				'contact'    => __( 'Contact', 'bd-events' ),
				'newsletter' => __( 'Newsletter', 'bd-events' ),
				'event'      => __( 'Event registration', 'bd-events' ),
			);
			$type   = BDE_Forms::form_settings( $post_id )['type'];
			echo esc_html( isset( $labels[ $type ] ) ? $labels[ $type ] : $type );
			$used = count( bde_events_using_form( $post_id ) );
			if ( $used ) {
				/* translators: %s: number of events */
				echo '<br><small>' . esc_html( sprintf( _n( 'Shared by %s event', 'Shared by %s events', $used, 'bd-events' ), number_format_i18n( $used ) ) ) . '</small>';
			}
		} elseif ( 'bdf_shortcode' === $column ) {
			echo '<code>[bd_form id="' . (int) $post_id . '"]</code>';
		} elseif ( 'bdf_entries' === $column ) {
			printf( '<a href="%s">%s</a>', esc_url( admin_url( 'edit.php?post_type=' . BDE_Forms::POST_TYPE . '&page=bde-entries&form=' . (int) $post_id ) ), esc_html( number_format_i18n( self::entry_count( $post_id ) ) ) );
		}
	}

	private static function entry_count( $form_id ) {
		global $wpdb;
		$t = bde_entries_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE form_id = %d AND status <> 'trash'", $form_id ) );
	}

	/* ---- Forms → Entries ---------------------------------------------------- */

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . BDE_Forms::POST_TYPE, __( 'Entries', 'bd-events' ), __( 'Entries', 'bd-events' ), 'edit_pages', 'bde-entries', array( __CLASS__, 'entries_page' ) );
	}

	/**
	 * Which entries the screen (or export) shows: one form, or one event's registrations.
	 *
	 * @return array{form:int, event:int, search:string, page:string}
	 */
	private static function entries_query() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$source = isset( $_REQUEST['source'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['source'] ) ) : '';
		$form   = isset( $_REQUEST['form'] ) ? absint( $_REQUEST['form'] ) : 0;
		$event  = 0;
		if ( preg_match( '/^(form|event):(\d+)$/', $source, $m ) ) {
			$form  = 'form' === $m[1] ? (int) $m[2] : 0;
			$event = 'event' === $m[1] ? (int) $m[2] : 0;
		}
		$search = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
		// The page the entries were sent from: its address, or "none" for entries that didn't record one.
		$page = isset( $_REQUEST['sent_from'] ) ? wp_unslash( $_REQUEST['sent_from'] ) : '';
		$page = 'none' === $page ? 'none' : bde_source_key( esc_url_raw( $page ) );
		// phpcs:enable
		if ( ! $form && ! $event ) {
			$forms = get_posts( array( 'post_type' => BDE_Forms::POST_TYPE, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) );
			$form  = $forms ? (int) $forms[0] : 0;
		}
		return array(
			'form'   => $form,
			'event'  => $event,
			'search' => $search,
			'page'   => $page,
		);
	}

	/**
	 * SQL for the form (or event) being looked at, without the page filter.
	 */
	private static function source_where( array $q ) {
		global $wpdb;
		$where = $q['event'] ? $wpdb->prepare( 'event_id = %d', $q['event'] ) : $wpdb->prepare( 'form_id = %d', $q['form'] );
		return $where . " AND status <> 'trash'";
	}

	/**
	 * The pages this form's entries were sent from, for the filter.
	 *
	 * @return array<string, array{label:string, count:int}> Page address (or "none") => label and count.
	 */
	private static function page_options( array $q ) {
		global $wpdb;
		$t     = bde_entries_table();
		$rows  = $wpdb->get_results( "SELECT source_url, COUNT(*) AS n FROM $t WHERE " . self::source_where( $q ) . ' GROUP BY source_url' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- prepared in source_where().
		$pages = array();
		$none  = 0;
		foreach ( $rows as $row ) {
			$key = bde_source_key( $row->source_url );
			if ( '' === $key ) {
				$none += (int) $row->n;
				continue;
			}
			if ( ! isset( $pages[ $key ] ) ) {
				$pages[ $key ] = array(
					'label' => bde_source_label( $key ),
					'count' => 0,
				);
			}
			$pages[ $key ]['count'] += (int) $row->n;
		}
		uasort(
			$pages,
			function ( $a, $b ) {
				return strcasecmp( $a['label'], $b['label'] );
			}
		);
		if ( $none ) {
			$pages['none'] = array(
				'label' => __( 'Not recorded (older entries)', 'bd-events' ),
				'count' => $none,
			);
		}
		return $pages;
	}

	private static function fetch_entries( array $q, $limit = 0, $offset = 0 ) {
		global $wpdb;
		$t     = bde_entries_table();
		$where = self::source_where( $q );
		if ( 'none' === $q['page'] ) {
			$where .= " AND source_url = ''";
		} elseif ( '' !== $q['page'] ) {
			// The page with or without a trailing slash, query string or #fragment.
			$bare   = untrailingslashit( $q['page'] );
			$where .= $wpdb->prepare(
				' AND (source_url IN (%s, %s) OR source_url LIKE %s OR source_url LIKE %s OR source_url LIKE %s OR source_url LIKE %s)',
				$q['page'],
				$bare,
				$wpdb->esc_like( $q['page'] ) . '?%',
				$wpdb->esc_like( $bare ) . '?%',
				$wpdb->esc_like( $q['page'] ) . '#%',
				$wpdb->esc_like( $bare ) . '#%'
			);
		}
		if ( '' !== $q['search'] ) {
			$like   = '%' . $wpdb->esc_like( $q['search'] ) . '%';
			$where .= $wpdb->prepare( ' AND (email LIKE %s OR first_name LIKE %s OR last_name LIKE %s OR data LIKE %s)', $like, $like, $like, $like );
		}
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE $where" );
		$entries = $wpdb->get_results( "SELECT * FROM $t WHERE $where ORDER BY id DESC" . ( $limit ? $wpdb->prepare( ' LIMIT %d OFFSET %d', $limit, $offset ) : '' ) );
		// phpcs:enable
		$fields = $q['event'] ? bde_event_fields( $q['event'] ) : BDE_Forms::form_fields( $q['form'] );
		$data = bde_entries_table_data( $entries, $fields );
		// Every entry says which page it was sent from (a page column at the end, also in the CSV).
		$data['columns']['_page'] = __( 'Page', 'bd-events' );
		foreach ( $data['rows'] as $i => $row ) {
			$data['rows'][ $i ]['_page'] = '' === $row['_source'] ? '' : bde_source_label( $row['_source'] ) . ' (' . bde_source_key( $row['_source'] ) . ')';
		}
		return array( $total, $data );
	}

	public static function entries_page() {
		$q        = self::entries_query();
		$per_page = 25;
		$paged    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		list( $total, $data ) = self::fetch_entries( $q, $per_page, ( $paged - 1 ) * $per_page );
		$forms    = get_posts( array( 'post_type' => BDE_Forms::POST_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
		$events   = get_posts( array( 'post_type' => BDE_POST_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_bde_reg_mode', 'meta_value' => 'form' ) );
		$current  = $q['event'] ? 'event:' . $q['event'] : 'form:' . $q['form'];
		$fields   = array_diff_key( $data['columns'], array( '_page' => true ) );
		$cols     = array_slice( $fields, 0, 5, true );
		$pages    = self::page_options( $q );
		$filters  = ( $q['search'] ? '&s=' . rawurlencode( $q['search'] ) : '' ) . ( $q['page'] ? '&sent_from=' . rawurlencode( $q['page'] ) : '' );
		$base     = admin_url( 'edit.php?post_type=' . BDE_Forms::POST_TYPE . '&page=bde-entries&source=' . rawurlencode( $current ) . $filters );
		?>
		<div class="wrap bde-entries">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Entries', 'bd-events' ); ?></h1>
			<hr class="wp-header-end">
			<?php if ( isset( $_GET['trashed'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Entries moved to the bin.', 'bd-events' ); ?></p></div>
			<?php endif; ?>

			<form method="get" class="bde-entries__filters">
				<input type="hidden" name="post_type" value="<?php echo esc_attr( BDE_Forms::POST_TYPE ); ?>">
				<input type="hidden" name="page" value="bde-entries">
				<select name="source" onchange="this.form.submit()">
					<optgroup label="<?php esc_attr_e( 'Forms', 'bd-events' ); ?>">
						<?php foreach ( $forms as $form ) : ?>
							<option value="form:<?php echo (int) $form->ID; ?>" <?php selected( $current, 'form:' . $form->ID ); ?>><?php echo esc_html( get_the_title( $form ) . ' (' . self::entry_count( $form->ID ) . ')' ); ?></option>
						<?php endforeach; ?>
					</optgroup>
					<?php if ( $events ) : ?>
						<optgroup label="<?php esc_attr_e( 'Event registrations', 'bd-events' ); ?>">
							<?php foreach ( $events as $event ) : ?>
								<option value="event:<?php echo (int) $event->ID; ?>" <?php selected( $current, 'event:' . $event->ID ); ?>><?php echo esc_html( get_the_title( $event ) . ' (' . bde_count_registrations( $event->ID ) . ')' ); ?></option>
							<?php endforeach; ?>
						</optgroup>
					<?php endif; ?>
				</select>
				<?php if ( $pages ) : ?>
					<select name="sent_from" onchange="this.form.submit()" aria-label="<?php esc_attr_e( 'Sent from page', 'bd-events' ); ?>">
						<option value=""><?php echo esc_html( sprintf( /* translators: %s: number of pages */ _n( 'All pages (%s)', 'All pages (%s)', count( $pages ), 'bd-events' ), number_format_i18n( count( $pages ) ) ) ); ?></option>
						<?php foreach ( $pages as $key => $page ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $q['page'], $key ); ?>><?php echo esc_html( $page['label'] . ' (' . number_format_i18n( $page['count'] ) . ')' ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>
				<input type="search" name="s" value="<?php echo esc_attr( $q['search'] ); ?>" placeholder="<?php esc_attr_e( 'Search entries…', 'bd-events' ); ?>">
				<button type="submit" class="button"><?php esc_html_e( 'Search', 'bd-events' ); ?></button>
				<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bde_entries_export&source=' . rawurlencode( $current ) . $filters ), 'bde_entries_export' ) ); ?>"><?php esc_html_e( 'Export CSV', 'bd-events' ); ?></a>
				<span class="bde-entries__count"><?php echo esc_html( sprintf( /* translators: %s: count */ _n( '%s entry', '%s entries', $total, 'bd-events' ), number_format_i18n( $total ) ) ); ?></span>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="bde_entries_trash">
				<input type="hidden" name="back" value="<?php echo esc_url( $base ); ?>">
				<?php wp_nonce_field( 'bde_entries_trash' ); ?>
				<table class="widefat striped bde-entries__table">
					<thead>
						<tr>
							<td class="check-column"><input type="checkbox" onclick="document.querySelectorAll('.bde-entries__table tbody input[type=checkbox]').forEach(function(b){b.checked=this.checked}.bind(this))" aria-label="<?php esc_attr_e( 'Select all', 'bd-events' ); ?>"></td>
							<?php foreach ( $cols as $label ) : ?>
								<th><?php echo esc_html( $label ); ?></th>
							<?php endforeach; ?>
							<th><?php esc_html_e( 'Page', 'bd-events' ); ?></th>
							<th><?php esc_html_e( 'Received', 'bd-events' ); ?></th>
							<th><span class="screen-reader-text"><?php esc_html_e( 'Details', 'bd-events' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( ! $data['rows'] ) : ?>
							<tr><td colspan="<?php echo count( $cols ) + 4; ?>"><?php esc_html_e( 'No entries yet.', 'bd-events' ); ?></td></tr>
						<?php endif; ?>
						<?php foreach ( $data['rows'] as $row ) : ?>
							<tr>
								<th class="check-column"><input type="checkbox" name="ids[]" value="<?php echo (int) $row['_id']; ?>"></th>
								<?php foreach ( array_keys( $cols ) as $key ) : ?>
									<td><?php echo bde_entry_cell( $row, $key, 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in bde_entry_cell(). ?></td>
								<?php endforeach; ?>
								<td class="bde-entries__page">
									<?php if ( '' !== $row['_source'] ) : ?>
										<a href="<?php echo esc_url( add_query_arg( 'sent_from', rawurlencode( bde_source_key( $row['_source'] ) ), $base ) ); ?>" title="<?php esc_attr_e( 'Show only entries from this page', 'bd-events' ); ?>"><?php echo esc_html( bde_source_label( $row['_source'] ) ); ?></a>
										<a class="bde-entries__open" href="<?php echo esc_url( $row['_source'] ); ?>" target="_blank" aria-label="<?php esc_attr_e( 'Open the page', 'bd-events' ); ?>">↗</a>
									<?php else : ?>
										<span class="bde-entries__none" title="<?php esc_attr_e( 'Older entries did not record their page', 'bd-events' ); ?>">—</span>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( mysql2date( 'j M Y, g:i a', $row['_registered'] ) ); ?></td>
								<td>
									<details class="bde-entries__details">
										<summary><?php esc_html_e( 'View', 'bd-events' ); ?></summary>
										<dl>
											<?php foreach ( $fields as $key => $label ) : ?>
												<?php if ( isset( $row[ $key ] ) && '' !== $row[ $key ] ) : ?>
													<dt><?php echo esc_html( $label ); ?></dt><dd><?php echo bde_entry_cell( $row, $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in bde_entry_cell(). ?></dd>
												<?php endif; ?>
											<?php endforeach; ?>
											<?php if ( '' !== $row['_source'] ) : ?>
												<dt><?php esc_html_e( 'Sent from', 'bd-events' ); ?></dt><dd><a href="<?php echo esc_url( $row['_source'] ); ?>" target="_blank"><?php echo esc_html( bde_source_label( $row['_source'] ) ); ?></a></dd>
											<?php endif; ?>
										</dl>
									</details>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p class="bde-entries__actions">
					<button type="submit" class="button" onclick="return confirm('<?php echo esc_js( __( 'Move the selected entries to the bin?', 'bd-events' ) ); ?>')"><?php esc_html_e( 'Delete selected', 'bd-events' ); ?></button>
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'      => $base . '%_%',
								'format'    => '&paged=%#%',
								'current'   => $paged,
								'total'     => max( 1, (int) ceil( $total / $per_page ) ),
								'prev_text' => '‹',
								'next_text' => '›',
							)
						)
					);
					?>
				</p>
			</form>
		</div>
		<?php
	}

	public static function export_entries() {
		check_admin_referer( 'bde_entries_export' );
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to export entries.', 'bd-events' ), 403 );
		}
		$q                    = self::entries_query();
		list( , $data )       = self::fetch_entries( $q );
		$name                 = $q['event'] ? get_the_title( $q['event'] ) : get_the_title( $q['form'] );
		BDE_Export::send_csv( sanitize_title( $name ) . '-entries-' . wp_date( 'Y-m-d' ) . '.csv', $data );
	}

	public static function trash_entries() {
		check_admin_referer( 'bde_entries_trash' );
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to delete entries.', 'bd-events' ), 403 );
		}
		$ids = isset( $_POST['ids'] ) ? array_filter( array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) ) : array();
		if ( $ids ) {
			global $wpdb;
			$t = bde_entries_table();
			$wpdb->query( "UPDATE $t SET status = 'trash' WHERE id IN (" . implode( ',', $ids ) . ')' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- absint list.
		}
		$back = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : admin_url( 'edit.php?post_type=' . BDE_Forms::POST_TYPE . '&page=bde-entries' );
		wp_safe_redirect( add_query_arg( 'trashed', count( $ids ), $back ) );
		exit;
	}
}
