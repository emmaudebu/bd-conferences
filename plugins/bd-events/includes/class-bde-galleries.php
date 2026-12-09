<?php
/**
 * Photo galleries: a Galleries menu with its own editor (drag-and-drop upload,
 * reorder, captions, cover, link to an event), the data the theme's gallery
 * pages read, and the one-time move of the old gallery pages.
 *
 * A gallery is a bd_gallery post:
 * - _bdg_photos    attachment IDs in display order (captions live on the attachments)
 * - _thumbnail_id  the cover photo
 * - _bdg_event     linked event, which supplies the date, venue and event type
 * - _bdg_date      Y-m-d, used when there's no event (or to override it)
 * - _bdg_location  venue text, same idea
 * - post_content   a short description
 * - _bdg_old_paths old addresses that redirect here
 */

defined( 'ABSPATH' ) || exit;

const BDG_POST_TYPE = 'bd_gallery';

class BDE_Galleries {

	const SLUG = 'conference-gallery';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_migrate' ) );
		add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'no_block_editor' ), 10, 2 );
		add_action( 'load-post.php', array( __CLASS__, 'setup_screen' ) );
		add_action( 'load-post-new.php', array( __CLASS__, 'setup_screen' ) );
		add_action( 'save_post_' . BDG_POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'manage_' . BDG_POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . BDG_POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_bdg_settings', array( __CLASS__, 'save_settings' ) );
		add_action( 'template_redirect', array( __CLASS__, 'redirect_old' ), 1 );
		add_action( 'pre_get_posts', array( __CLASS__, 'archive_query' ) );
	}

	public static function register() {
		register_post_type(
			BDG_POST_TYPE,
			array(
				'labels'        => array(
					'name'          => __( 'Galleries', 'bd-events' ),
					'singular_name' => __( 'Gallery', 'bd-events' ),
					'add_new'       => __( 'Add Gallery', 'bd-events' ),
					'add_new_item'  => __( 'New Gallery', 'bd-events' ),
					'edit_item'     => __( 'Edit Gallery', 'bd-events' ),
					'new_item'      => __( 'New Gallery', 'bd-events' ),
					'view_item'     => __( 'View Gallery', 'bd-events' ),
					'search_items'  => __( 'Search Galleries', 'bd-events' ),
					'not_found'     => __( 'No galleries yet', 'bd-events' ),
					'all_items'     => __( 'All Galleries', 'bd-events' ),
					'menu_name'     => __( 'Galleries', 'bd-events' ),
				),
				'public'        => true,
				'show_in_rest'  => false,
				'menu_icon'     => 'dashicons-format-gallery',
				'menu_position' => 6,
				'supports'      => array( 'title', 'thumbnail', 'revisions' ),
				'has_archive'   => self::SLUG,
				'rewrite'       => array(
					'slug'       => self::SLUG,
					'with_front' => false,
				),
			)
		);
	}

	/**
	 * The gallery page lists every gallery, newest first.
	 */
	public static function archive_query( $query ) {
		if ( ! is_admin() && $query->is_main_query() && $query->is_post_type_archive( BDG_POST_TYPE ) ) {
			$query->set( 'posts_per_page', -1 );
		}
	}

	public static function settings() {
		return wp_parse_args(
			(array) get_option( 'bdg_settings', array() ),
			array(
				'title' => __( 'Conference Gallery', 'bd-events' ),
				'intro' => __( 'Relive the rooms: keynotes, panels, award nights and the conversations in between.', 'bd-events' ),
			)
		);
	}

	/* ---- Editor screen -------------------------------------------------- */

	public static function no_block_editor( $use, $post_type ) {
		return BDG_POST_TYPE === $post_type ? false : $use;
	}

	public static function setup_screen() {
		global $typenow;
		if ( BDG_POST_TYPE !== $typenow ) {
			return;
		}
		remove_post_type_support( BDG_POST_TYPE, 'title' );
		add_filter( 'get_user_option_screen_layout_' . BDG_POST_TYPE, fn() => 1 );
		add_action( 'add_meta_boxes_' . BDG_POST_TYPE, array( __CLASS__, 'remove_boxes' ), 99 );
		add_action( 'edit_form_after_title', array( __CLASS__, 'render' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', fn( $c ) => $c . ' bde-editor-screen bdg-screen' );
	}

	public static function remove_boxes() {
		foreach ( array( 'submitdiv', 'postimagediv', 'slugdiv', 'authordiv', 'revisionsdiv' ) as $id ) {
			foreach ( array( 'side', 'normal', 'advanced' ) as $context ) {
				remove_meta_box( $id, BDG_POST_TYPE, $context );
			}
		}
	}

	public static function assets() {
		wp_enqueue_media();
		wp_enqueue_style( 'bde-editor-fonts', 'https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,400..800&family=Big+Shoulders:opsz,wght@10..72,700..900&display=swap', array(), null );
		wp_enqueue_style( 'bde-editor', BDE_URL . 'assets/editor.css', array(), BDE_VERSION );
		wp_enqueue_style( 'bdg-admin', BDE_URL . 'assets/gallery-admin.css', array( 'bde-editor' ), BDE_VERSION );
		wp_enqueue_script( 'bdg-admin', BDE_URL . 'assets/gallery-admin.js', array( 'jquery', 'jquery-ui-sortable' ), BDE_VERSION, true );
		wp_localize_script(
			'bdg-admin',
			'bdgAdmin',
			array(
				'uploadUrl' => admin_url( 'async-upload.php' ),
				'nonce'     => wp_create_nonce( 'media-form' ),
				'postId'    => get_the_ID(),
				'maxBytes'  => wp_max_upload_size(),
				'i18n'      => array(
					'choose'     => __( 'Add photos to this gallery', 'bd-events' ),
					'chooseBtn'  => __( 'Add to gallery', 'bd-events' ),
					'notImage'   => __( 'is not a photo, so it was skipped.', 'bd-events' ),
					'tooBig'     => __( 'is larger than the server accepts, so it was skipped.', 'bd-events' ),
					'failed'     => __( 'could not be uploaded.', 'bd-events' ),
					'uploading'  => __( 'Uploading', 'bd-events' ),
					'remove'     => __( 'Remove this photo from the gallery? It stays in the Media Library.', 'bd-events' ),
					'photo'      => __( 'photo', 'bd-events' ),
					'photos'     => __( 'photos', 'bd-events' ),
					'leave'      => __( 'Photos are still uploading. Leave anyway?', 'bd-events' ),
					'captionPh'  => __( 'Add a caption…', 'bd-events' ),
					'makeCover'  => __( 'Use as cover', 'bd-events' ),
					'isCover'    => __( 'Cover photo', 'bd-events' ),
					'removeLbl'  => __( 'Remove', 'bd-events' ),
					'dragToSort' => __( 'Drag to reorder', 'bd-events' ),
				),
			)
		);
	}

	/**
	 * Events to link to, newest first, with what they'd fill in.
	 */
	private static function event_choices() {
		$out = array();
		foreach ( get_posts(
			array(
				'post_type'   => BDE_POST_TYPE,
				'post_status' => array( 'publish', 'future', 'draft', 'private' ),
				'numberposts' => -1,
				'meta_key'    => '_bde_start_ts',
				'orderby'     => 'meta_value_num',
				'order'       => 'DESC',
			)
		) as $event ) {
			$ts                = self::event_ts( $event->ID );
			$out[ $event->ID ] = array(
				'title' => html_entity_decode( get_the_title( $event ), ENT_QUOTES ),
				'date'  => $ts ? wp_date( 'Y-m-d', $ts ) : '',
				'label' => $ts ? wp_date( 'j M Y', $ts ) : '',
				'where' => bde_location( $event->ID ),
			);
		}
		return $out;
	}

	/**
	 * When an event's photos were taken: its start, or its previous edition's when
	 * it has since been rescheduled to a later date.
	 */
	public static function event_ts( $event_id ) {
		$start = (int) get_post_meta( $event_id, '_bde_start_ts', true );
		$prev  = (int) get_post_meta( $event_id, '_bde_prev_start_ts', true );
		return ( $prev && $start > time() ) ? $prev : $start;
	}

	public static function render( $post ) {
		$is_new   = 'auto-draft' === $post->post_status;
		$status   = $post->post_status;
		$photos   = bde_gallery_photos( $post->ID );
		$cover    = (int) get_post_thumbnail_id( $post );
		$event_id = (int) get_post_meta( $post->ID, '_bdg_event', true );
		$events   = self::event_choices();
		$linked   = isset( $events[ $event_id ] ) ? $events[ $event_id ] : null;

		wp_nonce_field( 'bdg_save', 'bdg_nonce' );
		?>
		<div class="bde-ed bdg">
			<header class="bde-ed__bar">
				<a class="bde-ed__back" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . BDG_POST_TYPE ) ); ?>" aria-label="<?php esc_attr_e( 'Back to all galleries', 'bd-events' ); ?>">
					<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
				</a>
				<div class="bde-ed__heading">
					<span class="bde-ed__status bde-ed__status--<?php echo esc_attr( $is_new ? 'new' : $status ); ?>"><?php echo esc_html( $is_new ? __( 'New', 'bd-events' ) : ( 'publish' === $status ? __( 'Published', 'bd-events' ) : __( 'Draft', 'bd-events' ) ) ); ?></span>
					<h1><?php $is_new ? esc_html_e( 'Create a gallery', 'bd-events' ) : esc_html_e( 'Edit gallery', 'bd-events' ); ?></h1>
				</div>
				<div class="bde-ed__actions">
					<?php if ( 'publish' === $status ) : ?>
						<a class="bde-btn bde-btn--ghost" href="<?php echo esc_url( get_permalink( $post ) ); ?>" target="_blank"><?php esc_html_e( 'View', 'bd-events' ); ?></a>
						<button type="submit" name="save" value="<?php esc_attr_e( 'Update', 'bd-events' ); ?>" class="bde-btn bde-btn--primary" data-bdg-submit><?php esc_html_e( 'Save changes', 'bd-events' ); ?></button>
					<?php else : ?>
						<?php if ( ! $is_new ) : ?>
							<a class="bde-btn bde-btn--ghost" href="<?php echo esc_url( get_preview_post_link( $post ) ); ?>" target="_blank"><?php esc_html_e( 'Preview', 'bd-events' ); ?></a>
						<?php endif; ?>
						<button type="submit" name="save" value="<?php esc_attr_e( 'Save Draft', 'bd-events' ); ?>" class="bde-btn bde-btn--ghost" data-bdg-submit><?php esc_html_e( 'Save draft', 'bd-events' ); ?></button>
						<button type="submit" name="publish" value="<?php esc_attr_e( 'Publish', 'bd-events' ); ?>" class="bde-btn bde-btn--primary" data-bdg-submit><?php esc_html_e( 'Publish gallery', 'bd-events' ); ?></button>
					<?php endif; ?>
				</div>
			</header>

			<div class="bde-ed__grid">
				<div class="bde-ed__main">
					<section class="bde-card" id="bdg-basics">
						<header class="bde-card__head"><span class="bde-card__num">01</span><div><h2><?php esc_html_e( 'The basics', 'bd-events' ); ?></h2><p><?php esc_html_e( 'What the gallery is called and what it shows.', 'bd-events' ); ?></p></div></header>
						<div class="bde-field bde-field--title">
							<label for="title"><?php esc_html_e( 'Gallery name', 'bd-events' ); ?></label>
							<input type="text" name="post_title" id="title" value="<?php echo esc_attr( $post->post_title ); ?>" placeholder="<?php esc_attr_e( 'e.g. CEO Forum 2026', 'bd-events' ); ?>" autocomplete="off" required data-bdg-title>
						</div>
						<div class="bde-field">
							<label for="content"><?php esc_html_e( 'Description', 'bd-events' ); ?> <span class="bde-hint"><?php esc_html_e( 'Optional. One or two sentences shown at the top of the gallery.', 'bd-events' ); ?></span></label>
							<textarea name="content" id="content" rows="3" maxlength="600"><?php echo esc_textarea( wp_strip_all_tags( $post->post_content ) ); ?></textarea>
						</div>
					</section>

					<section class="bde-card" id="bdg-photos">
						<header class="bde-card__head"><span class="bde-card__num">02</span><div><h2><?php esc_html_e( 'Photos', 'bd-events' ); ?> <span class="bde-count" data-bdg-count><?php echo count( $photos ); ?></span></h2><p><?php esc_html_e( 'Drop photos in, drag to reorder, click the star to choose the cover.', 'bd-events' ); ?></p></div></header>

						<input type="hidden" name="bdg_photos" value="<?php echo esc_attr( implode( ',', $photos ) ); ?>" data-bdg-ids>
						<input type="hidden" name="_thumbnail_id" value="<?php echo $cover ? (int) $cover : -1; ?>" data-bdg-cover>

						<label class="bdg-drop" data-bdg-drop>
							<input type="file" accept="image/*" multiple data-bdg-file>
							<span class="bdg-drop__icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg></span>
							<span class="bdg-drop__text">
								<strong><?php esc_html_e( 'Drop photos here or click to upload', 'bd-events' ); ?></strong>
								<small>
									<?php
									/* translators: %s: size */
									echo esc_html( sprintf( __( 'Select as many as you like at once. JPG, PNG or WebP, up to %s each.', 'bd-events' ), size_format( wp_max_upload_size() ) ) );
									?>
								</small>
							</span>
						</label>
						<div class="bdg-toolbar">
							<button type="button" class="bde-btn bde-btn--soft" data-bdg-library><?php esc_html_e( 'Choose from Media Library', 'bd-events' ); ?></button>
							<span class="bdg-toolbar__status" data-bdg-status aria-live="polite"></span>
							<button type="button" class="bde-link" data-bdg-reverse <?php echo count( $photos ) > 1 ? '' : 'hidden'; ?>><?php esc_html_e( 'Reverse order', 'bd-events' ); ?></button>
						</div>
						<ul class="bdg-errors" data-bdg-errors hidden></ul>

						<ul class="bdg-grid" data-bdg-grid>
							<?php foreach ( $photos as $id ) : ?>
								<?php self::tile( $id, $id === $cover ); ?>
							<?php endforeach; ?>
						</ul>
						<p class="bdg-empty" data-bdg-empty <?php echo $photos ? 'hidden' : ''; ?>><?php esc_html_e( 'No photos yet. The first photo you add becomes the cover until you pick another.', 'bd-events' ); ?></p>
					</section>
				</div>

				<aside class="bde-ed__side">
					<section class="bde-card bdg-coverbox">
						<h2 class="bde-card__title"><?php esc_html_e( 'Cover', 'bd-events' ); ?></h2>
						<div class="bdg-coverbox__img" data-bdg-cover-preview>
							<?php echo $cover ? wp_get_attachment_image( $cover, 'medium_large' ) : ''; ?>
							<span class="bdg-coverbox__count" data-bdg-cover-count><?php echo esc_html( sprintf( /* translators: %s: number */ _n( '%s photo', '%s photos', count( $photos ), 'bd-events' ), number_format_i18n( count( $photos ) ) ) ); ?></span>
							<strong class="bdg-coverbox__title" data-bdg-cover-title><?php echo esc_html( $post->post_title ? $post->post_title : __( 'Gallery name', 'bd-events' ) ); ?></strong>
						</div>
						<p class="bde-card__sub"><?php esc_html_e( 'How the gallery appears on the gallery page. Click the star on any photo to change it.', 'bd-events' ); ?></p>
					</section>

					<section class="bde-card">
						<h2 class="bde-card__title"><?php esc_html_e( 'Event', 'bd-events' ); ?></h2>
						<p class="bde-card__sub"><?php esc_html_e( 'Link the event these photos are from. It fills in the date and venue, and the event page shows the photos.', 'bd-events' ); ?></p>
						<div class="bde-field">
							<label for="bdg_event" class="screen-reader-text"><?php esc_html_e( 'Event', 'bd-events' ); ?></label>
							<select id="bdg_event" name="bdg_event" data-bdg-event>
								<option value="0"><?php esc_html_e( 'Not linked to an event', 'bd-events' ); ?></option>
								<?php foreach ( $events as $id => $event ) : ?>
									<option value="<?php echo (int) $id; ?>" data-date="<?php echo esc_attr( $event['date'] ); ?>" data-where="<?php echo esc_attr( $event['where'] ); ?>" <?php selected( $event_id, $id ); ?>><?php echo esc_html( $event['title'] . ( $event['label'] ? ' · ' . $event['label'] : '' ) ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="bde-field">
							<label for="bdg_date"><?php esc_html_e( 'Date', 'bd-events' ); ?> <span class="bde-hint" data-bdg-from-event <?php echo $linked ? '' : 'hidden'; ?>><?php esc_html_e( 'From the event; set one to override.', 'bd-events' ); ?></span></label>
							<input type="date" id="bdg_date" name="bdg_date" value="<?php echo esc_attr( (string) get_post_meta( $post->ID, '_bdg_date', true ) ); ?>" data-bdg-date data-event-value="<?php echo esc_attr( $linked ? $linked['date'] : '' ); ?>">
						</div>
						<div class="bde-field">
							<label for="bdg_location"><?php esc_html_e( 'Venue', 'bd-events' ); ?></label>
							<input type="text" id="bdg_location" name="bdg_location" value="<?php echo esc_attr( (string) get_post_meta( $post->ID, '_bdg_location', true ) ); ?>" placeholder="<?php echo esc_attr( $linked && $linked['where'] ? $linked['where'] : __( 'e.g. Eko Hotel, Lagos', 'bd-events' ) ); ?>" data-bdg-where>
						</div>
					</section>

					<?php if ( ! $is_new ) : ?>
						<section class="bde-card bde-glance">
							<h2 class="bde-card__title"><?php esc_html_e( 'At a glance', 'bd-events' ); ?></h2>
							<dl>
								<div><dt><?php esc_html_e( 'Photos', 'bd-events' ); ?></dt><dd data-bdg-glance><?php echo esc_html( number_format_i18n( count( $photos ) ) ); ?></dd></div>
								<div><dt><?php esc_html_e( 'Status', 'bd-events' ); ?></dt><dd><?php echo esc_html( 'publish' === $status ? __( 'Live', 'bd-events' ) : __( 'Draft', 'bd-events' ) ); ?></dd></div>
							</dl>
							<?php if ( current_user_can( 'delete_post', $post->ID ) ) : ?>
								<a class="bde-link bde-link--danger" href="<?php echo esc_url( get_delete_post_link( $post->ID ) ); ?>"><?php esc_html_e( 'Move to trash', 'bd-events' ); ?></a>
							<?php endif; ?>
						</section>
					<?php endif; ?>
				</aside>
			</div>
		</div>
		<script type="text/html" id="tmpl-bdg-tile"><?php self::tile( 0, false ); ?></script>
		<?php
	}

	/**
	 * One photo in the editor grid. With $id 0 it's the template the script fills in.
	 */
	private static function tile( $id, $is_cover ) {
		$src     = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
		$caption = $id ? wp_get_attachment_caption( $id ) : '';
		?>
		<li class="bdg-tile<?php echo $is_cover ? ' is-cover' : ''; ?>" data-id="<?php echo (int) $id; ?>">
			<span class="bdg-tile__img" title="<?php esc_attr_e( 'Drag to reorder', 'bd-events' ); ?>"><img src="<?php echo esc_url( $src ); ?>" alt="" loading="lazy"></span>
			<button type="button" class="bdg-tile__star" data-bdg-make-cover title="<?php esc_attr_e( 'Use as cover', 'bd-events' ); ?>" aria-label="<?php esc_attr_e( 'Use as cover', 'bd-events' ); ?>"><svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><path fill="currentColor" d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6-4.9-4.6 6.6-.8z"/></svg></button>
			<button type="button" class="bdg-tile__remove" data-bdg-remove title="<?php esc_attr_e( 'Remove', 'bd-events' ); ?>" aria-label="<?php esc_attr_e( 'Remove', 'bd-events' ); ?>"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
			<input type="text" class="bdg-tile__caption" name="bdg_captions[<?php echo (int) $id; ?>]" value="<?php echo esc_attr( $caption ); ?>" placeholder="<?php esc_attr_e( 'Add a caption…', 'bd-events' ); ?>" aria-label="<?php esc_attr_e( 'Caption', 'bd-events' ); ?>">
		</li>
		<?php
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['bdg_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['bdg_nonce'] ), 'bdg_save' ) ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$ids = isset( $_POST['bdg_photos'] ) ? array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['bdg_photos'] ) ) ) ) : array();
		$ids = array_values(
			array_unique(
				array_filter(
					$ids,
					function ( $id ) {
						return $id && wp_attachment_is_image( $id );
					}
				)
			)
		);
		update_post_meta( $post_id, '_bdg_photos', $ids );

		// Captions are saved on the photos themselves, so they follow a photo anywhere it's used.
		$captions = isset( $_POST['bdg_captions'] ) && is_array( $_POST['bdg_captions'] ) ? wp_unslash( $_POST['bdg_captions'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per item.
		foreach ( $captions as $id => $caption ) {
			$id      = absint( $id );
			$caption = sanitize_text_field( $caption );
			if ( in_array( $id, $ids, true ) && current_user_can( 'edit_post', $id ) && wp_get_attachment_caption( $id ) !== $caption ) {
				wp_update_post(
					array(
						'ID'           => $id,
						'post_excerpt' => $caption,
					)
				);
			}
		}

		// The cover must be one of the photos; otherwise the first one.
		$cover = (int) get_post_thumbnail_id( $post_id );
		if ( $ids && ! in_array( $cover, $ids, true ) ) {
			set_post_thumbnail( $post_id, $ids[0] );
		} elseif ( ! $ids ) {
			delete_post_thumbnail( $post_id );
		}

		$event = isset( $_POST['bdg_event'] ) ? absint( $_POST['bdg_event'] ) : 0;
		update_post_meta( $post_id, '_bdg_event', BDE_POST_TYPE === get_post_type( $event ) ? $event : 0 );

		$date = isset( $_POST['bdg_date'] ) ? sanitize_text_field( wp_unslash( $_POST['bdg_date'] ) ) : '';
		update_post_meta( $post_id, '_bdg_date', preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '' );
		update_post_meta( $post_id, '_bdg_location', isset( $_POST['bdg_location'] ) ? sanitize_text_field( wp_unslash( $_POST['bdg_location'] ) ) : '' );
	}

	/* ---- List screen ---------------------------------------------------- */

	public static function columns( $columns ) {
		return array(
			'cb'          => $columns['cb'],
			'bdg_cover'   => '<span class="screen-reader-text">' . esc_html__( 'Cover', 'bd-events' ) . '</span>',
			'title'       => __( 'Gallery', 'bd-events' ),
			'bdg_photos'  => __( 'Photos', 'bd-events' ),
			'bdg_event'   => __( 'Event', 'bd-events' ),
			'bdg_date'    => __( 'Taken', 'bd-events' ),
			'date'        => $columns['date'],
		);
	}

	public static function column( $column, $post_id ) {
		$info = bde_gallery_info( $post_id );
		switch ( $column ) {
			case 'bdg_cover':
				echo $info['cover'] ? wp_get_attachment_image( $info['cover'], array( 64, 64 ), false, array( 'style' => 'width:64px;height:48px;object-fit:cover;border-radius:8px' ) ) : '—';
				break;
			case 'bdg_photos':
				echo esc_html( number_format_i18n( $info['count'] ) );
				break;
			case 'bdg_event':
				echo $info['event'] ? '<a href="' . esc_url( get_edit_post_link( $info['event'] ) ) . '">' . esc_html( get_the_title( $info['event'] ) ) . '</a>' : '—';
				break;
			case 'bdg_date':
				echo esc_html( $info['date_label'] ? $info['date_label'] : '—' );
				break;
		}
	}

	/* ---- Gallery page settings ----------------------------------------- */

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . BDG_POST_TYPE, __( 'Gallery page', 'bd-events' ), __( 'Gallery page', 'bd-events' ), 'edit_pages', 'bdg-settings', array( __CLASS__, 'settings_page' ) );
	}

	public static function settings_page() {
		$s = self::settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Gallery page', 'bd-events' ); ?></h1>
			<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'bd-events' ); ?></p></div>
			<?php endif; ?>
			<p><?php esc_html_e( 'The page that lists every gallery. Galleries appear on it automatically, newest first.', 'bd-events' ); ?> <a href="<?php echo esc_url( get_post_type_archive_link( BDG_POST_TYPE ) ); ?>" target="_blank"><?php esc_html_e( 'View the gallery page', 'bd-events' ); ?></a></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="bdg_settings">
				<?php wp_nonce_field( 'bdg_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="bdg-title"><?php esc_html_e( 'Title', 'bd-events' ); ?></label></th>
						<td><input type="text" id="bdg-title" name="title" class="regular-text" value="<?php echo esc_attr( $s['title'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="bdg-intro"><?php esc_html_e( 'Introduction', 'bd-events' ); ?></label></th>
						<td><textarea id="bdg-intro" name="intro" rows="3" class="large-text"><?php echo esc_textarea( $s['intro'] ); ?></textarea></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	public static function save_settings() {
		check_admin_referer( 'bdg_settings' );
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'You can’t change these settings.', 'bd-events' ), 403 );
		}
		update_option(
			'bdg_settings',
			array(
				'title' => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
				'intro' => isset( $_POST['intro'] ) ? sanitize_textarea_field( wp_unslash( $_POST['intro'] ) ) : '',
			)
		);
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . BDG_POST_TYPE . '&page=bdg-settings&saved=1' ) );
		exit;
	}

	/* ---- Old addresses -------------------------------------------------- */

	/**
	 * Old gallery pages that no longer exist send visitors to their new gallery.
	 */
	public static function redirect_old() {
		if ( ! is_404() ) {
			return;
		}
		$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ), '/' );
		$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		if ( $home && 0 === strpos( $path, $home ) ) {
			$path = trim( substr( $path, strlen( $home ) ), '/' );
		}
		if ( '' === $path ) {
			return;
		}
		global $wpdb;
		$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_bdg_old_path' AND meta_value = %s LIMIT 1", strtolower( $path ) ) );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			wp_safe_redirect( get_permalink( $id ), 301 );
			exit;
		}
	}

	/* ---- Moving the old gallery pages ---------------------------------- */

	public static function maybe_migrate() {
		if ( get_option( 'bdg_migrated' ) || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
			return;
		}
		self::migrate();
	}

	/**
	 * Turn the "Conference Gallery" page and its sub-pages into galleries, once.
	 *
	 * Each sub-page (and any page its index card links to) becomes a gallery with the
	 * same address; the photos come from its Gallery block (or, for older pages, its
	 * images). The old pages become drafts, so nothing is deleted.
	 *
	 * @return array Report of what was moved.
	 */
	public static function migrate() {
		$report = array(
			'galleries' => array(),
			'drafted'   => array(),
		);
		$index  = get_page_by_path( self::SLUG );
		if ( ! $index ) {
			update_option( 'bdg_migrated', $report, false );
			return $report;
		}

		// The index page's cards: title, cover and link for each gallery.
		$cards = array();
		foreach ( self::index_cards( $index->post_content ) as $card ) {
			$page_id = url_to_postid( $card['url'] );
			if ( ! $page_id ) {
				$slug = basename( untrailingslashit( (string) wp_parse_url( $card['url'], PHP_URL_PATH ) ) );
				$page = get_posts(
					array(
						'post_type'   => 'page',
						'name'        => $slug,
						'post_status' => 'publish',
						'numberposts' => 1,
					)
				);
				$page_id = $page ? $page[0]->ID : 0;
			}
			if ( $page_id && 'page' === get_post_type( $page_id ) ) {
				$cards[ $page_id ] = $card;
			}
		}

		$pages = get_pages(
			array(
				'parent'      => $index->ID,
				'post_status' => 'publish',
				'sort_column' => 'post_date',
			)
		);
		foreach ( array_keys( $cards ) as $page_id ) {
			if ( ! in_array( $page_id, wp_list_pluck( $pages, 'ID' ), true ) ) {
				$pages[] = get_post( $page_id );
			}
		}

		foreach ( $pages as $page ) {
			$photos = self::page_photos( $page->post_content );
			if ( ! $photos ) {
				continue;
			}
			$card     = isset( $cards[ $page->ID ] ) ? $cards[ $page->ID ] : array();
			$existing = get_posts(
				array(
					'post_type'   => BDG_POST_TYPE,
					'name'        => $page->post_name,
					'post_status' => 'any',
					'numberposts' => 1,
				)
			);
			if ( $existing ) {
				continue;
			}
			$gallery_id = wp_insert_post(
				array(
					'post_type'     => BDG_POST_TYPE,
					'post_status'   => 'publish',
					'post_title'    => ! empty( $card['title'] ) ? $card['title'] : $page->post_title,
					'post_name'     => $page->post_name,
					'post_date'     => $page->post_date,
					'post_date_gmt' => $page->post_date_gmt,
					'post_author'   => $page->post_author,
				),
				true
			);
			if ( is_wp_error( $gallery_id ) ) {
				continue;
			}
			update_post_meta( $gallery_id, '_bdg_photos', $photos );
			$cover = ! empty( $card['cover'] ) && in_array( $card['cover'], $photos, true ) ? $card['cover'] : (int) get_post_thumbnail_id( $page );
			set_post_thumbnail( $gallery_id, in_array( $cover, $photos, true ) ? $cover : $photos[0] );

			// Every address the old page had, so links and search results keep working.
			$paths = array( trim( (string) wp_parse_url( get_permalink( $page ), PHP_URL_PATH ), '/' ) );
			if ( ! empty( $card['url'] ) ) {
				$paths[] = trim( (string) wp_parse_url( $card['url'], PHP_URL_PATH ), '/' );
			}
			foreach ( array_unique( array_map( 'strtolower', $paths ) ) as $path ) {
				if ( $path && trim( (string) wp_parse_url( get_permalink( $gallery_id ), PHP_URL_PATH ), '/' ) !== $path ) {
					add_post_meta( $gallery_id, '_bdg_old_path', $path );
				}
			}

			wp_update_post(
				array(
					'ID'          => $page->ID,
					'post_status' => 'draft',
				)
			);
			$report['galleries'][ $gallery_id ] = count( $photos );
			$report['drafted'][]                = $page->ID;
		}

		// The index page itself is now built automatically.
		if ( $report['galleries'] ) {
			$settings = self::settings();
			if ( has_excerpt( $index ) || preg_match( '#<p class="is-style-lead">(.*?)</p>#s', $index->post_content, $m ) ) {
				$settings['intro'] = has_excerpt( $index ) ? $index->post_excerpt : wp_strip_all_tags( $m[1] );
			}
			$settings['title'] = $index->post_title;
			update_option( 'bdg_settings', $settings );
			self::repoint_menus( $index->ID );
			wp_update_post(
				array(
					'ID'          => $index->ID,
					'post_status' => 'draft',
				)
			);
			$report['drafted'][] = $index->ID;
		}

		flush_rewrite_rules();
		update_option( 'bdg_migrated', $report, false );
		return $report;
	}

	/**
	 * @return array<int, array{cover:int, title:string, url:string}>
	 */
	private static function index_cards( $content ) {
		$cards = array();
		preg_match_all( '#wp-image-(\d+).*?<h3[^>]*>\s*<a href="([^"]+)"[^>]*>(.*?)</a>#s', $content, $matches, PREG_SET_ORDER );
		foreach ( $matches as $m ) {
			$cards[] = array(
				'cover' => (int) $m[1],
				'url'   => html_entity_decode( $m[2] ),
				'title' => trim( wp_strip_all_tags( html_entity_decode( $m[3], ENT_QUOTES ) ) ),
			);
		}
		return $cards;
	}

	/**
	 * Photo IDs from a page: its Gallery blocks, or for pages built another way, its images.
	 *
	 * @return int[]
	 */
	private static function page_photos( $content ) {
		$ids  = array();
		$walk = function ( $blocks ) use ( &$walk, &$ids ) {
			foreach ( $blocks as $block ) {
				if ( 'core/image' === $block['blockName'] && ! empty( $block['attrs']['id'] ) ) {
					$ids[] = (int) $block['attrs']['id'];
				}
				if ( 'core/gallery' === $block['blockName'] && ! empty( $block['attrs']['ids'] ) ) {
					$ids = array_merge( $ids, array_map( 'intval', $block['attrs']['ids'] ) );
				}
				$walk( $block['innerBlocks'] );
			}
		};
		$walk( parse_blocks( $content ) );

		if ( ! $ids && preg_match_all( '#<img[^>]+src="([^"]+)"#', $content, $m ) ) {
			foreach ( $m[1] as $src ) {
				$id = attachment_url_to_postid( $src );
				if ( ! $id ) {
					// Resized copies ("photo-600x400.webp") belong to the original.
					$id = attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.[a-z]+$)/i', '', $src ) );
				}
				if ( $id ) {
					$ids[] = $id;
				}
			}
		}
		return array_values( array_unique( array_filter( $ids, 'wp_attachment_is_image' ) ) );
	}

	/**
	 * Menu links to the old index page now go to the gallery page.
	 */
	private static function repoint_menus( $page_id ) {
		foreach ( get_posts(
			array(
				'post_type'   => 'nav_menu_item',
				'numberposts' => -1,
				'meta_query'  => array(
					array(
						'key'   => '_menu_item_object_id',
						'value' => (string) $page_id,
					),
					array(
						'key'   => '_menu_item_object',
						'value' => 'page',
					),
				),
			)
		) as $item ) {
			if ( '' === $item->post_title ) {
				wp_update_post(
					array(
						'ID'         => $item->ID,
						'post_title' => get_the_title( $page_id ),
					)
				);
			}
			update_post_meta( $item->ID, '_menu_item_type', 'post_type_archive' );
			update_post_meta( $item->ID, '_menu_item_object', BDG_POST_TYPE );
			update_post_meta( $item->ID, '_menu_item_object_id', 0 );
		}
	}
}

/* ---- Helpers the theme uses ------------------------------------------- */

/**
 * Photo IDs of a gallery, in order (photos deleted from the Media Library are left out).
 *
 * @return int[]
 */
function bde_gallery_photos( $gallery_id ) {
	$ids = get_post_meta( $gallery_id, '_bdg_photos', true );
	return array_values( array_filter( array_map( 'intval', is_array( $ids ) ? $ids : array() ), 'wp_attachment_is_image' ) );
}

/**
 * Everything a gallery card or page shows.
 *
 * @return array{photos:int[], count:int, cover:int, event:int, ts:int, date_label:string, year:string, location:string, types:WP_Term[], description:string}
 */
function bde_gallery_info( $gallery_id ) {
	static $cache = array();
	if ( isset( $cache[ $gallery_id ] ) ) {
		return $cache[ $gallery_id ];
	}
	$photos = bde_gallery_photos( $gallery_id );
	$event  = (int) get_post_meta( $gallery_id, '_bdg_event', true );
	$event  = $event && 'publish' === get_post_status( $event ) ? $event : 0;
	$date   = (string) get_post_meta( $gallery_id, '_bdg_date', true );
	$ts     = $date ? (int) strtotime( $date . ' 12:00:00' ) : ( $event ? BDE_Galleries::event_ts( $event ) : 0 );
	$where  = (string) get_post_meta( $gallery_id, '_bdg_location', true );
	$types  = $event ? get_the_terms( $event, BDE_TAXONOMY ) : array();
	$cover  = (int) get_post_thumbnail_id( $gallery_id );

	return $cache[ $gallery_id ] = array( // phpcs:ignore Squiz.PHP.DisallowMultipleAssignments.Found
		'photos'      => $photos,
		'count'       => count( $photos ),
		'cover'       => $cover ? $cover : ( $photos ? $photos[0] : 0 ),
		'event'       => $event,
		'ts'          => $ts,
		'date_label'  => $ts ? wp_date( 'j M Y', $ts ) : '',
		'year'        => $ts ? wp_date( 'Y', $ts ) : get_the_date( 'Y', $gallery_id ),
		'location'    => $where ? $where : ( $event ? bde_location( $event ) : '' ),
		'types'       => is_array( $types ) ? $types : array(),
		'description' => trim( wp_strip_all_tags( (string) get_post_field( 'post_content', $gallery_id ) ) ),
	);
}

/**
 * The newest published gallery linked to an event, or 0.
 */
function bde_event_gallery( $event_id ) {
	$ids = get_posts(
		array(
			'post_type'   => BDG_POST_TYPE,
			'post_status' => 'publish',
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_key'    => '_bdg_event', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'  => (int) $event_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	return $ids ? (int) $ids[0] : 0;
}
