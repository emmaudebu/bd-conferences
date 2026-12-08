<?php
/**
 * Speakers: people who have spoken at BusinessDay events, shown on the home page.
 */

defined( 'ABSPATH' ) || exit;

const BDE_SPEAKER_TYPE = 'bd_speaker';

class BDE_Speakers {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'use_block_editor_for_post_type', fn( $use, $type ) => BDE_SPEAKER_TYPE === $type ? false : $use, 10, 2 );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_action( 'add_meta_boxes_' . BDE_SPEAKER_TYPE, array( __CLASS__, 'meta_box' ) );
		add_action( 'save_post_' . BDE_SPEAKER_TYPE, array( __CLASS__, 'save' ) );
		add_filter( 'manage_' . BDE_SPEAKER_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . BDE_SPEAKER_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
	}

	public static function register() {
		register_post_type(
			BDE_SPEAKER_TYPE,
			array(
				'labels'       => array(
					'name'               => __( 'Speakers', 'bd-events' ),
					'singular_name'      => __( 'Speaker', 'bd-events' ),
					'add_new'            => __( 'Add Speaker', 'bd-events' ),
					'add_new_item'       => __( 'Add Speaker', 'bd-events' ),
					'edit_item'          => __( 'Edit Speaker', 'bd-events' ),
					'all_items'          => __( 'Speakers', 'bd-events' ),
					'featured_image'     => __( 'Photo', 'bd-events' ),
					'set_featured_image' => __( 'Set photo', 'bd-events' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'edit.php?post_type=' . BDE_POST_TYPE,
				'supports'     => array( 'title', 'thumbnail', 'page-attributes' ),
			)
		);
	}

	public static function title_placeholder( $text, $post ) {
		return BDE_SPEAKER_TYPE === $post->post_type ? __( 'Speaker’s full name', 'bd-events' ) : $text;
	}

	public static function meta_box() {
		add_meta_box( 'bde_speaker', __( 'Speaker details', 'bd-events' ), array( __CLASS__, 'render' ), BDE_SPEAKER_TYPE, 'normal', 'high' );
	}

	public static function render( $post ) {
		wp_nonce_field( 'bde_save_speaker', 'bde_speaker_nonce' );
		$on_home = get_post_meta( $post->ID, '_bde_speaker_home', true );
		?>
		<p>
			<label for="bde_speaker_role"><strong><?php esc_html_e( 'Role and organisation', 'bd-events' ); ?></strong></label><br>
			<input type="text" class="widefat" id="bde_speaker_role" name="bde_speaker_role" value="<?php echo esc_attr( get_post_meta( $post->ID, '_bde_speaker_role', true ) ); ?>" placeholder="<?php esc_attr_e( 'e.g. Governor, Central Bank of Nigeria', 'bd-events' ); ?>">
		</p>
		<p>
			<label for="bde_speaker_link"><strong><?php esc_html_e( 'Profile link (optional)', 'bd-events' ); ?></strong></label><br>
			<input type="url" class="widefat" id="bde_speaker_link" name="bde_speaker_link" value="<?php echo esc_attr( get_post_meta( $post->ID, '_bde_speaker_link', true ) ); ?>" placeholder="https://www.linkedin.com/in/…">
		</p>
		<p>
			<label><input type="checkbox" name="bde_speaker_home" value="1" <?php checked( '' === $on_home || '1' === $on_home ); ?>> <?php esc_html_e( 'Show on the home page', 'bd-events' ); ?></label>
		</p>
		<p class="description"><?php esc_html_e( 'Use the Photo box for a portrait. Order on the home page follows the “Order” number (lowest first).', 'bd-events' ); ?></p>
		<?php
	}

	public static function save( $post_id ) {
		if ( ! isset( $_POST['bde_speaker_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['bde_speaker_nonce'] ), 'bde_save_speaker' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_bde_speaker_role', isset( $_POST['bde_speaker_role'] ) ? sanitize_text_field( wp_unslash( $_POST['bde_speaker_role'] ) ) : '' );
		update_post_meta( $post_id, '_bde_speaker_link', isset( $_POST['bde_speaker_link'] ) ? esc_url_raw( wp_unslash( $_POST['bde_speaker_link'] ) ) : '' );
		update_post_meta( $post_id, '_bde_speaker_home', empty( $_POST['bde_speaker_home'] ) ? '0' : '1' );
	}

	public static function columns( $columns ) {
		return array(
			'cb'          => $columns['cb'],
			'bde_photo'   => __( 'Photo', 'bd-events' ),
			'title'       => __( 'Name', 'bd-events' ),
			'bde_role'    => __( 'Role', 'bd-events' ),
			'bde_on_home' => __( 'Home page', 'bd-events' ),
		);
	}

	public static function column( $column, $post_id ) {
		if ( 'bde_photo' === $column ) {
			echo get_the_post_thumbnail( $post_id, array( 48, 48 ), array( 'style' => 'border-radius:50%;object-fit:cover;width:48px;height:48px' ) );
		} elseif ( 'bde_role' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_bde_speaker_role', true ) );
		} elseif ( 'bde_on_home' === $column ) {
			echo '0' === get_post_meta( $post_id, '_bde_speaker_home', true ) ? '—' : '✓';
		}
	}
}

/**
 * Speakers flagged for the home page, in menu order.
 *
 * @return array<int, array{name:string, role:string, link:string, photo:int}>
 */
function bde_get_speakers( $limit = 8 ) {
	$posts = get_posts(
		array(
			'post_type'   => BDE_SPEAKER_TYPE,
			'post_status' => 'publish',
			'numberposts' => $limit,
			'orderby'     => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'meta_query'  => array(
				'relation' => 'OR',
				array(
					'key'     => '_bde_speaker_home',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'   => '_bde_speaker_home',
					'value' => '1',
				),
			),
		)
	);
	return array_map(
		function ( $p ) {
			return array(
				'name'  => $p->post_title,
				'role'  => (string) get_post_meta( $p->ID, '_bde_speaker_role', true ),
				'link'  => (string) get_post_meta( $p->ID, '_bde_speaker_link', true ),
				'photo' => (int) get_post_thumbnail_id( $p ),
			);
		},
		$posts
	);
}
