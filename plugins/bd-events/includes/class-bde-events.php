<?php
/**
 * Event post type, event details meta box, admin columns and auto-closing.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Events {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes_' . BDE_POST_TYPE, array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_' . BDE_POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'admin_post_bde_create_form', array( __CLASS__, 'create_form' ) );
		add_action( 'admin_notices', array( __CLASS__, 'admin_notices' ) );

		add_filter( 'manage_' . BDE_POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . BDE_POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'manage_edit-' . BDE_POST_TYPE . '_sortable_columns', array( __CLASS__, 'sortable_columns' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'admin_sort' ) );

		add_action( 'bde_mark_closed_events', array( __CLASS__, 'mark_closed_events' ) );
	}

	public static function register() {
		register_post_type(
			BDE_POST_TYPE,
			array(
				'labels'        => array(
					'name'          => __( 'Events', 'bd-events' ),
					'singular_name' => __( 'Event', 'bd-events' ),
					'add_new'       => __( 'Add Event', 'bd-events' ),
					'add_new_item'  => __( 'Add New Event', 'bd-events' ),
					'edit_item'     => __( 'Edit Event', 'bd-events' ),
					'new_item'      => __( 'New Event', 'bd-events' ),
					'view_item'     => __( 'View Event', 'bd-events' ),
					'search_items'  => __( 'Search Events', 'bd-events' ),
					'not_found'     => __( 'No events found', 'bd-events' ),
					'all_items'     => __( 'All Events', 'bd-events' ),
					'menu_name'     => __( 'Events', 'bd-events' ),
				),
				'public'        => true,
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-calendar-alt',
				'menu_position' => 5,
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'has_archive'   => 'events',
				'rewrite'       => array(
					'slug'       => 'event',
					'with_front' => false,
				),
			)
		);

		register_taxonomy(
			BDE_TAXONOMY,
			BDE_POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Event Types', 'bd-events' ),
					'singular_name' => __( 'Event Type', 'bd-events' ),
				),
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'event-type' ),
			)
		);
	}

	public static function admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( $screen && BDE_POST_TYPE === $screen->post_type ) {
			wp_enqueue_style( 'bde-admin', BDE_URL . 'assets/admin.css', array(), BDE_VERSION );
		}
	}

	public static function add_meta_boxes() {
		add_meta_box( 'bde_details', __( 'Event details', 'bd-events' ), array( __CLASS__, 'render_details' ), BDE_POST_TYPE, 'normal', 'high' );
		add_meta_box( 'bde_registration', __( 'Registration form', 'bd-events' ), array( __CLASS__, 'render_registration' ), BDE_POST_TYPE, 'normal', 'high' );
		add_meta_box( 'bde_organisers', __( 'Organisers', 'bd-events' ), array( __CLASS__, 'render_organisers' ), BDE_POST_TYPE, 'side' );
	}

	public static function render_details( $post ) {
		$e = bde_get_event( $post->ID );
		wp_nonce_field( 'bde_save_event', 'bde_nonce' );
		?>
		<div class="bde-grid">
			<p>
				<label for="bde_start"><?php esc_html_e( 'Starts', 'bd-events' ); ?></label>
				<input type="datetime-local" id="bde_start" name="bde_start" value="<?php echo esc_attr( bde_local_input_value( $e['start'] ) ); ?>" required>
			</p>
			<p>
				<label for="bde_end"><?php esc_html_e( 'Ends', 'bd-events' ); ?></label>
				<input type="datetime-local" id="bde_end" name="bde_end" value="<?php echo esc_attr( bde_local_input_value( $e['end'] ) ); ?>">
				<span class="description"><?php esc_html_e( 'Registration closes automatically at this time. Leave empty to close at the end of the start day.', 'bd-events' ); ?></span>
			</p>
			<p>
				<label for="bde_venue"><?php esc_html_e( 'Venue', 'bd-events' ); ?></label>
				<input type="text" id="bde_venue" name="bde_venue" value="<?php echo esc_attr( $e['venue'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Eko Hotel & Suites', 'bd-events' ); ?>">
			</p>
			<p>
				<label for="bde_city"><?php esc_html_e( 'City', 'bd-events' ); ?></label>
				<input type="text" id="bde_city" name="bde_city" value="<?php echo esc_attr( $e['city'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Lagos', 'bd-events' ); ?>">
			</p>
			<p>
				<label for="bde_price"><?php esc_html_e( 'Price label', 'bd-events' ); ?></label>
				<input type="text" id="bde_price" name="bde_price" value="<?php echo esc_attr( $e['price'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Free, ₦150,000', 'bd-events' ); ?>">
			</p>
			<p class="bde-checks">
				<label><input type="checkbox" name="bde_featured" value="1" <?php checked( $e['featured'] ); ?>> <?php esc_html_e( 'Feature on the home page', 'bd-events' ); ?></label>
				<label><input type="checkbox" name="bde_reg_closed" value="1" <?php checked( $e['manual_close'] ); ?>> <?php esc_html_e( 'Close registration now', 'bd-events' ); ?></label>
			</p>
		</div>
		<p class="bde-state">
			<?php
			if ( $e['start'] ) {
				/* translators: %s: event state, e.g. Open or Closed */
				printf( esc_html__( 'Current status: %s', 'bd-events' ), '<strong>' . esc_html( bde_state_label( $post->ID ) ) . '</strong>' );
			}
			?>
		</p>
		<?php
	}

	public static function render_registration( $post ) {
		$e = bde_get_event( $post->ID );

		if ( ! class_exists( '\FluentForm\App\Models\Form' ) ) {
			echo '<p>' . esc_html__( 'Install and activate Fluent Forms to attach a registration form.', 'bd-events' ) . '</p>';
		} else {
			global $wpdb;
			$forms = $wpdb->get_results( "SELECT id, title FROM {$wpdb->prefix}fluentform_forms WHERE status = 'published' ORDER BY id DESC" );
			?>
			<p>
				<label for="bde_form_id"><strong><?php esc_html_e( 'Fluent Form', 'bd-events' ); ?></strong></label><br>
				<select id="bde_form_id" name="bde_form_id" class="widefat">
					<option value="0"><?php esc_html_e( '— No form —', 'bd-events' ); ?></option>
					<?php foreach ( $forms as $form ) : ?>
						<option value="<?php echo (int) $form->id; ?>" <?php selected( $e['form_id'], (int) $form->id ); ?>><?php echo esc_html( $form->title . ' (#' . $form->id . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="bde-actions">
				<?php
				$create_url = wp_nonce_url( admin_url( 'admin-post.php?action=bde_create_form&event=' . $post->ID ), 'bde_create_form_' . $post->ID );
				?>
				<a class="button button-primary" href="<?php echo esc_url( $create_url ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Save the event first: unsaved changes on this screen will be lost. Create a new registration form now?', 'bd-events' ) ); ?>');"><?php esc_html_e( 'Create a new registration form', 'bd-events' ); ?></a>
				<?php if ( $e['form_id'] ) : ?>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=fluent_forms&route=editor&form_id=' . $e['form_id'] ) ); ?>" target="_blank"><?php esc_html_e( 'Edit form fields', 'bd-events' ); ?></a>
				<?php endif; ?>
			</p>
			<p class="description"><?php esc_html_e( 'The new form starts with name, email and phone fields and opens in the Fluent Forms editor, where you can add any field you need. Each event should use its own form.', 'bd-events' ); ?></p>
			<?php
		}
		?>
		<p>
			<label for="bde_external_url"><strong><?php esc_html_e( 'Or external registration link', 'bd-events' ); ?></strong></label>
			<input type="url" id="bde_external_url" name="bde_external_url" class="widefat" value="<?php echo esc_attr( $e['external_url'] ); ?>" placeholder="https://">
		</p>
		<?php
	}

	public static function render_organisers( $post ) {
		$assigned = bde_get_organisers( $post->ID );
		$users    = get_users(
			array(
				'role__in' => array( BDE_ROLE ),
				'orderby'  => 'display_name',
			)
		);
		echo '<input type="hidden" name="bde_organisers_present" value="1">';
		if ( ! $users ) {
			echo '<p>' . esc_html__( 'No organisers yet.', 'bd-events' ) . '</p>';
		} else {
			echo '<ul class="bde-organiser-list">';
			foreach ( $users as $user ) {
				printf(
					'<li><label><input type="checkbox" name="bde_organisers[]" value="%1$d" %2$s> %3$s <span>%4$s</span></label></li>',
					(int) $user->ID,
					checked( in_array( (int) $user->ID, $assigned, true ), true, false ),
					esc_html( $user->display_name ),
					esc_html( $user->user_email )
				);
			}
			echo '</ul>';
		}
		printf(
			'<p><a href="%s">%s</a></p>',
			esc_url( admin_url( 'user-new.php' ) ),
			esc_html__( 'Add an organiser (choose the “Event Organiser” role)', 'bd-events' )
		);
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['bde_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['bde_nonce'] ), 'bde_save_event' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$start = isset( $_POST['bde_start'] ) ? bde_parse_local_datetime( sanitize_text_field( wp_unslash( $_POST['bde_start'] ) ) ) : 0;
		$end   = isset( $_POST['bde_end'] ) ? bde_parse_local_datetime( sanitize_text_field( wp_unslash( $_POST['bde_end'] ) ) ) : 0;
		if ( $start && ( ! $end || $end < $start ) ) {
			$end = date_create_immutable( '@' . $start )->setTimezone( wp_timezone() )->setTime( 23, 59, 59 )->getTimestamp();
		}

		update_post_meta( $post_id, '_bde_start_ts', $start );
		update_post_meta( $post_id, '_bde_end_ts', $end );

		foreach ( array( 'venue', 'city', 'price' ) as $key ) {
			update_post_meta( $post_id, '_bde_' . $key, isset( $_POST[ 'bde_' . $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'bde_' . $key ] ) ) : '' );
		}
		update_post_meta( $post_id, '_bde_external_url', isset( $_POST['bde_external_url'] ) ? esc_url_raw( wp_unslash( $_POST['bde_external_url'] ) ) : '' );

		if ( isset( $_POST['bde_form_id'] ) ) {
			update_post_meta( $post_id, '_bde_form_id', absint( $_POST['bde_form_id'] ) );
		}

		self::save_flag( $post_id, '_bde_featured', ! empty( $_POST['bde_featured'] ) );
		self::save_flag( $post_id, '_bde_reg_closed', ! empty( $_POST['bde_reg_closed'] ) );

		// Reopened events (end moved into the future) should be able to close again.
		if ( $end > time() ) {
			delete_post_meta( $post_id, '_bde_closed_at' );
		}

		if ( ! empty( $_POST['bde_organisers_present'] ) ) {
			$ids = isset( $_POST['bde_organisers'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['bde_organisers'] ) ) : array();
			delete_post_meta( $post_id, '_bde_organiser' );
			foreach ( array_unique( array_filter( $ids ) ) as $uid ) {
				add_post_meta( $post_id, '_bde_organiser', (string) $uid );
			}
		}
	}

	private static function save_flag( $post_id, $key, $on ) {
		if ( $on ) {
			update_post_meta( $post_id, $key, '1' );
		} else {
			delete_post_meta( $post_id, $key );
		}
	}

	/**
	 * Create a Fluent Form from the built-in event registration template and attach it to the event.
	 */
	public static function create_form() {
		$event_id = isset( $_GET['event'] ) ? absint( $_GET['event'] ) : 0;
		check_admin_referer( 'bde_create_form_' . $event_id );
		if ( ! $event_id || ! current_user_can( 'edit_post', $event_id ) || ! class_exists( '\FluentForm\App\Services\Form\FormService' ) ) {
			wp_die( esc_html__( 'You cannot create a form for this event.', 'bd-events' ) );
		}

		$title   = sprintf( /* translators: %s: event title */ __( 'Registration – %s', 'bd-events' ), get_the_title( $event_id ) );
		$service = new \FluentForm\App\Services\Form\FormService();
		$form    = null;
		foreach ( array( 'event_registration_form', 'blank_form' ) as $template ) {
			try {
				$form = $service->store(
					array(
						'title'      => $title,
						'predefined' => $template,
						'type'       => 'form',
					)
				);
				break;
			} catch ( \Exception $e ) {
				$form = null;
			}
		}
		if ( ! $form ) {
			wp_safe_redirect( add_query_arg( 'bde_notice', 'form_failed', get_edit_post_link( $event_id, 'url' ) ) );
			exit;
		}

		update_post_meta( $event_id, '_bde_form_id', (int) $form->id );
		wp_safe_redirect( admin_url( 'admin.php?page=fluent_forms&route=editor&form_id=' . (int) $form->id ) );
		exit;
	}

	public static function admin_notices() {
		if ( isset( $_GET['bde_notice'] ) && 'form_failed' === $_GET['bde_notice'] ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'The registration form could not be created. Create it in Fluent Forms and select it on the event.', 'bd-events' ) . '</p></div>';
		}
	}

	public static function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				continue;
			}
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['bde_when']       = __( 'Event date', 'bd-events' );
				$new['bde_status']     = __( 'Status', 'bd-events' );
				$new['bde_organisers'] = __( 'Organisers', 'bd-events' );
				$new['bde_regs']       = __( 'Registrations', 'bd-events' );
			}
		}
		return $new;
	}

	public static function column( $column, $post_id ) {
		switch ( $column ) {
			case 'bde_when':
				echo esc_html( bde_format_date_range( $post_id ) );
				break;
			case 'bde_status':
				$state = bde_is_closed( $post_id ) ? 'closed' : bde_event_state( $post_id );
				printf( '<span class="bde-pill bde-pill--%s">%s</span>', esc_attr( $state ), esc_html( bde_state_label( $post_id ) ) );
				break;
			case 'bde_organisers':
				$names = array();
				foreach ( bde_get_organisers( $post_id ) as $uid ) {
					$user = get_userdata( $uid );
					if ( $user ) {
						$names[] = $user->display_name;
					}
				}
				echo esc_html( $names ? implode( ', ', $names ) : '—' );
				break;
			case 'bde_regs':
				printf(
					'<a href="%s">%d</a>',
					esc_url( bde_dashboard_url( array( 'event' => $post_id ) ) ),
					(int) bde_count_registrations( $post_id )
				);
				break;
		}
	}

	public static function sortable_columns( $columns ) {
		$columns['bde_when'] = 'bde_when';
		return $columns;
	}

	public static function admin_sort( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || BDE_POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}
		$orderby = $query->get( 'orderby' );
		if ( 'bde_when' === $orderby || '' === $orderby ) {
			$query->set( 'meta_key', '_bde_start_ts' );
			$query->set( 'orderby', 'meta_value_num' );
			if ( '' === $orderby ) {
				$query->set( 'order', 'DESC' );
			}
		}
	}

	/**
	 * Hourly: stamp events whose end time has passed and let other code react.
	 */
	public static function mark_closed_events() {
		$ids = get_posts(
			array(
				'post_type'   => BDE_POST_TYPE,
				'post_status' => 'any',
				'numberposts' => 100,
				'fields'      => 'ids',
				'meta_query'  => array(
					array(
						'key'     => '_bde_end_ts',
						'value'   => array( 1, time() ),
						'compare' => 'BETWEEN',
						'type'    => 'NUMERIC',
					),
					array(
						'key'     => '_bde_closed_at',
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			update_post_meta( $id, '_bde_closed_at', time() );
			do_action( 'bde_event_closed', $id );
		}
	}
}
