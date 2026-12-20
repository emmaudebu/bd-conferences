<?php
/**
 * Custom create/edit screen for events, replacing the block editor and meta boxes.
 *
 * It renders inside WordPress's own post form, so saving, nonces, revisions and
 * autosave keep working: fields use core names (post_title, content, excerpt,
 * _thumbnail_id, tax_input) plus the bde_* fields saved by BDE_Events::save().
 */

defined( 'ABSPATH' ) || exit;

class BDE_Editor {

	public static function init() {
		add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'no_block_editor' ), 10, 2 );
		add_action( 'load-post.php', array( __CLASS__, 'setup_screen' ) );
		add_action( 'load-post-new.php', array( __CLASS__, 'setup_screen' ) );
	}

	public static function no_block_editor( $use, $post_type ) {
		return BDE_POST_TYPE === $post_type ? false : $use;
	}

	public static function setup_screen() {
		global $typenow;
		if ( BDE_POST_TYPE !== $typenow ) {
			return;
		}
		// The screen draws its own title, description and summary fields.
		remove_post_type_support( BDE_POST_TYPE, 'title' );
		remove_post_type_support( BDE_POST_TYPE, 'editor' );
		remove_post_type_support( BDE_POST_TYPE, 'excerpt' );

		add_filter( 'get_user_option_screen_layout_' . BDE_POST_TYPE, fn() => 1 );
		add_action( 'add_meta_boxes_' . BDE_POST_TYPE, array( __CLASS__, 'remove_boxes' ), 99 );
		add_action( 'edit_form_after_title', array( __CLASS__, 'render' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', fn( $c ) => $c . ' bde-editor-screen' );
	}

	public static function remove_boxes() {
		foreach ( array( 'submitdiv', 'postimagediv', BDE_TAXONOMY . 'div', 'slugdiv', 'authordiv', 'revisionsdiv' ) as $id ) {
			remove_meta_box( $id, BDE_POST_TYPE, 'side' );
			remove_meta_box( $id, BDE_POST_TYPE, 'normal' );
			remove_meta_box( $id, BDE_POST_TYPE, 'advanced' );
		}
	}

	public static function assets() {
		wp_enqueue_media();
		wp_enqueue_style( 'bde-editor-fonts', 'https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,400..800&family=Big+Shoulders:opsz,wght@10..72,700..900&display=swap', array(), null );
		wp_enqueue_style( 'bde-editor', BDE_URL . 'assets/editor.css', array(), BDE_VERSION );
		wp_enqueue_script( 'bde-editor', BDE_URL . 'assets/editor.js', array( 'jquery' ), BDE_VERSION, true );
		wp_enqueue_script( 'bde-placeholders', BDE_URL . 'assets/placeholders.js', array(), BDE_VERSION, true );
		BDE_Email_Editor::assets();
		BDE_Form_Builder::assets();
		wp_localize_script(
			'bde-editor',
			'bdeEditor',
			array(
				'chooseTitle' => __( 'Choose the event poster', 'bd-events' ),
				'chooseBtn'   => __( 'Use this image', 'bd-events' ),
				'untitled'    => __( 'Your event name', 'bd-events' ),
				'noDate'      => __( 'Date coming soon', 'bd-events' ),
				'endBefore'   => __( 'The end time is before the start time. It will be set to the end of the start day.', 'bd-events' ),
				'closesAuto'  => __( 'Registration closes automatically when the event ends.', 'bd-events' ),
				'dayOnly'     => __( 'Registration stays open until the end of the day.', 'bd-events' ),
				'tba'         => __( 'The event shows “Date coming soon” and stays open for registration. Pick a date here whenever it is fixed.', 'bd-events' ),
				'pickDate'    => __( 'Pick the date. Without one, the event shows “Date coming soon”.', 'bd-events' ),
				'sharedOther'  => __( 'Also used by 1 other event. Changing the shared form changes the form on both. Registrants stay separate per event.', 'bd-events' ),
				/* translators: %s: number of other events */
				'sharedOthers' => __( 'Also used by %s other events. Changing the shared form changes the form on all of them. Registrants stay separate per event.', 'bd-events' ),
				'sharedOnly'   => __( 'Only this event uses it so far. Edit the shared form to change these fields.', 'bd-events' ),
			)
		);
	}

	public static function render( $post ) {
		$e        = bde_get_event( $post->ID );
		$is_new   = 'auto-draft' === $post->post_status;
		$status   = $post->post_status;
		$labels   = array(
			'publish' => __( 'Published', 'bd-events' ),
			'future'  => __( 'Scheduled', 'bd-events' ),
			'pending' => __( 'Pending review', 'bd-events' ),
			'private' => __( 'Private', 'bd-events' ),
		);
		$status_label = isset( $labels[ $status ] ) ? $labels[ $status ] : __( 'Draft', 'bd-events' );
		$thumb_id     = (int) get_post_thumbnail_id( $post );
		$thumb_url    = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'medium_large' ) : '';

		wp_nonce_field( 'bde_save_event', 'bde_nonce' );
		?>
		<div class="bde-ed">
			<header class="bde-ed__bar">
				<a class="bde-ed__back" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . BDE_POST_TYPE ) ); ?>" aria-label="<?php esc_attr_e( 'Back to all events', 'bd-events' ); ?>">
					<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
				</a>
				<div class="bde-ed__heading">
					<span class="bde-ed__status bde-ed__status--<?php echo esc_attr( $is_new ? 'new' : $status ); ?>"><?php echo esc_html( $is_new ? __( 'New', 'bd-events' ) : $status_label ); ?></span>
					<h1><?php $is_new ? esc_html_e( 'Create an event', 'bd-events' ) : esc_html_e( 'Edit event', 'bd-events' ); ?></h1>
				</div>
				<nav class="bde-ed__steps" aria-label="<?php esc_attr_e( 'Sections', 'bd-events' ); ?>">
					<a href="#bde-basics"><?php esc_html_e( 'Basics', 'bd-events' ); ?></a>
					<a href="#bde-schedule"><?php esc_html_e( 'Schedule', 'bd-events' ); ?></a>
					<a href="#bde-venue"><?php esc_html_e( 'Venue', 'bd-events' ); ?></a>
					<a href="#bde-registration"><?php esc_html_e( 'Registration', 'bd-events' ); ?></a>
					<a href="#bde-confirmation"><?php esc_html_e( 'Confirmation', 'bd-events' ); ?></a>
				</nav>
				<div class="bde-ed__actions">
					<?php if ( 'publish' === $status ) : ?>
						<a class="bde-btn bde-btn--ghost" href="<?php echo esc_url( get_permalink( $post ) ); ?>" target="_blank"><?php esc_html_e( 'View', 'bd-events' ); ?></a>
						<button type="submit" name="save" value="<?php esc_attr_e( 'Update', 'bd-events' ); ?>" class="bde-btn bde-btn--primary"><?php esc_html_e( 'Save changes', 'bd-events' ); ?></button>
					<?php else : ?>
						<?php if ( ! $is_new ) : ?>
							<a class="bde-btn bde-btn--ghost" href="<?php echo esc_url( get_preview_post_link( $post ) ); ?>" target="_blank"><?php esc_html_e( 'Preview', 'bd-events' ); ?></a>
						<?php endif; ?>
						<button type="submit" name="save" value="<?php esc_attr_e( 'Save Draft', 'bd-events' ); ?>" class="bde-btn bde-btn--ghost"><?php esc_html_e( 'Save draft', 'bd-events' ); ?></button>
						<button type="submit" name="publish" value="<?php esc_attr_e( 'Publish', 'bd-events' ); ?>" class="bde-btn bde-btn--primary"><?php esc_html_e( 'Publish event', 'bd-events' ); ?></button>
					<?php endif; ?>
				</div>
			</header>

			<div class="bde-ed__grid">
				<div class="bde-ed__main">
					<?php self::section_basics( $post, $e ); ?>
					<?php self::section_schedule( $e ); ?>
					<?php self::section_venue( $e ); ?>
					<?php self::section_registration( $post, $e ); ?>
					<?php self::section_confirmation( $post ); ?>
				</div>

				<aside class="bde-ed__side">
					<section class="bde-card bde-poster" data-bde-poster>
						<h2 class="bde-card__title"><?php esc_html_e( 'Event poster', 'bd-events' ); ?></h2>
						<input type="hidden" name="_thumbnail_id" value="<?php echo $thumb_id ? (int) $thumb_id : -1; ?>" data-bde-poster-id>
						<button type="button" class="bde-poster__drop<?php echo $thumb_url ? ' has-image' : ''; ?>" data-bde-poster-choose>
							<img src="<?php echo esc_url( $thumb_url ); ?>" alt="" data-bde-poster-img <?php echo $thumb_url ? '' : 'hidden'; ?>>
							<span class="bde-poster__empty">
								<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="2"/><path d="M21 15l-5-5L5 21"/></svg>
								<strong><?php esc_html_e( 'Add a poster', 'bd-events' ); ?></strong>
								<small><?php esc_html_e( 'Portrait or square works best. JPG or PNG.', 'bd-events' ); ?></small>
							</span>
						</button>
						<div class="bde-poster__actions" <?php echo $thumb_url ? '' : 'hidden'; ?> data-bde-poster-actions>
							<button type="button" class="bde-link" data-bde-poster-choose><?php esc_html_e( 'Replace', 'bd-events' ); ?></button>
							<button type="button" class="bde-link bde-link--danger" data-bde-poster-remove><?php esc_html_e( 'Remove', 'bd-events' ); ?></button>
						</div>
					</section>

					<section class="bde-card bde-preview">
						<h2 class="bde-card__title"><?php esc_html_e( 'Card preview', 'bd-events' ); ?></h2>
						<div class="bde-mini">
							<div class="bde-mini__media" data-preview-media style="<?php echo $thumb_url ? 'background-image:url(' . esc_url( $thumb_url ) . ')' : ''; ?>">
								<span class="bde-mini__date" data-preview-date><b><?php echo esc_html( $e['start'] ? wp_date( 'j', $e['start'] ) : '–' ); ?></b><i><?php echo esc_html( $e['start'] ? wp_date( 'M', $e['start'] ) : '' ); ?></i></span>
							</div>
							<div class="bde-mini__body">
								<p class="bde-mini__kicker" data-preview-city><?php echo esc_html( $e['city'] ); ?></p>
								<p class="bde-mini__title" data-preview-title><?php echo esc_html( $post->post_title ? $post->post_title : __( 'Your event name', 'bd-events' ) ); ?></p>
								<p class="bde-mini__meta" data-preview-when><?php echo esc_html( $e['start'] ? bde_format_date_range( $post->ID ) : __( 'Date coming soon', 'bd-events' ) ); ?></p>
								<p class="bde-mini__foot"><span class="bde-mini__cta"><?php esc_html_e( 'Register', 'bd-events' ); ?> →</span></p>
							</div>
						</div>
					</section>

					<section class="bde-card">
						<h2 class="bde-card__title"><?php esc_html_e( 'Visibility', 'bd-events' ); ?></h2>
						<label class="bde-switch">
							<input type="checkbox" name="bde_featured" value="1" <?php checked( $e['featured'] ); ?>>
							<span class="bde-switch__track" aria-hidden="true"></span>
							<span class="bde-switch__text"><strong><?php esc_html_e( 'Feature on the home page', 'bd-events' ); ?></strong><small><?php esc_html_e( 'Shows as “Next up” in the home page hero.', 'bd-events' ); ?></small></span>
						</label>
					</section>

					<?php self::section_organisers( $post ); ?>

					<section class="bde-card bde-qr-card">
						<h2 class="bde-card__title"><?php esc_html_e( 'Event QR code', 'bd-events' ); ?></h2>
						<?php if ( 'publish' === $status ) : ?>
							<?php echo bde_qr_code( $post->ID, '', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside the helper. ?>
						<?php else : ?>
							<p class="bde-card__sub"><?php esc_html_e( 'Publish the event to get its QR code. It links to the event page, ready for flyers and banners.', 'bd-events' ); ?></p>
						<?php endif; ?>
					</section>

					<?php if ( ! $is_new ) : ?>
						<section class="bde-card bde-glance">
							<h2 class="bde-card__title"><?php esc_html_e( 'At a glance', 'bd-events' ); ?></h2>
							<dl>
								<div><dt><?php esc_html_e( 'Registrations', 'bd-events' ); ?></dt><dd><?php echo esc_html( number_format_i18n( bde_count_registrations( $post->ID ) ) ); ?></dd></div>
								<div><dt><?php esc_html_e( 'Status', 'bd-events' ); ?></dt><dd><?php echo esc_html( $e['start'] ? bde_state_label( $post->ID ) : '—' ); ?></dd></div>
							</dl>
							<a class="bde-btn bde-btn--ghost bde-btn--block" href="<?php echo esc_url( bde_dashboard_url( array( 'event' => $post->ID ) ) ); ?>" target="_blank"><?php esc_html_e( 'View registrants', 'bd-events' ); ?></a>
							<?php if ( current_user_can( 'delete_post', $post->ID ) ) : ?>
								<a class="bde-link bde-link--danger" href="<?php echo esc_url( get_delete_post_link( $post->ID ) ); ?>"><?php esc_html_e( 'Move to trash', 'bd-events' ); ?></a>
							<?php endif; ?>
						</section>
					<?php endif; ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function card_head( $num, $title, $text ) {
		printf(
			'<header class="bde-card__head"><span class="bde-card__num">%1$s</span><div><h2>%2$s</h2><p>%3$s</p></div></header>',
			esc_html( $num ),
			esc_html( $title ),
			esc_html( $text )
		);
	}

	private static function section_basics( $post, $e ) {
		$terms    = get_terms(
			array(
				'taxonomy'   => BDE_TAXONOMY,
				'hide_empty' => false,
			)
		);
		$selected = wp_get_object_terms( $post->ID, BDE_TAXONOMY, array( 'fields' => 'ids' ) );
		?>
		<section class="bde-card" id="bde-basics">
			<?php self::card_head( '01', __( 'The basics', 'bd-events' ), __( 'What the event is called and what it’s about.', 'bd-events' ) ); ?>

			<div class="bde-field bde-field--title">
				<label for="title"><?php esc_html_e( 'Event name', 'bd-events' ); ?></label>
				<input type="text" name="post_title" id="title" value="<?php echo esc_attr( $post->post_title ); ?>" placeholder="<?php esc_attr_e( 'e.g. CEO Forum 2027', 'bd-events' ); ?>" autocomplete="off" required data-preview="title">
			</div>

			<div class="bde-field">
				<label for="excerpt"><?php esc_html_e( 'Short summary', 'bd-events' ); ?> <span class="bde-hint"><?php esc_html_e( 'One or two sentences for event cards and the top of the event page.', 'bd-events' ); ?></span></label>
				<textarea name="excerpt" id="excerpt" rows="2" maxlength="240" data-bde-count><?php echo esc_textarea( $post->post_excerpt ); ?></textarea>
				<span class="bde-counter" data-bde-counter></span>
			</div>

			<div class="bde-field">
				<span class="bde-label"><?php esc_html_e( 'Event type', 'bd-events' ); ?></span>
				<input type="hidden" name="tax_input[<?php echo esc_attr( BDE_TAXONOMY ); ?>][]" value="0">
				<div class="bde-chips">
					<?php foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) : ?>
						<label class="bde-chip">
							<input type="checkbox" name="tax_input[<?php echo esc_attr( BDE_TAXONOMY ); ?>][]" value="<?php echo (int) $term->term_id; ?>" <?php checked( in_array( $term->term_id, $selected, true ) ); ?>>
							<span><?php echo esc_html( $term->name ); ?></span>
						</label>
					<?php endforeach; ?>
					<input type="text" class="bde-chip-new" name="bde_new_type" placeholder="<?php esc_attr_e( '+ New type', 'bd-events' ); ?>" aria-label="<?php esc_attr_e( 'Add a new event type', 'bd-events' ); ?>">
				</div>
			</div>

			<?php
			$groups = bde_event_groups();
			$group  = bde_event_group( $post->ID );
			if ( $groups ) :
				?>
				<div class="bde-field">
					<span class="bde-label" id="bde-group-label"><?php esc_html_e( 'Event group', 'bd-events' ); ?> <span class="bde-hint"><?php esc_html_e( 'Which tab it appears under on the Events page.', 'bd-events' ); ?></span></span>
					<input type="hidden" name="bde_group_present" value="1">
					<div class="bde-chips" role="radiogroup" aria-labelledby="bde-group-label">
						<?php foreach ( $groups as $term ) : ?>
							<label class="bde-chip">
								<input type="radio" name="bde_group" value="<?php echo (int) $term->term_id; ?>" <?php checked( $group && $group->term_id === $term->term_id ); ?>>
								<span><?php echo esc_html( $term->name ); ?></span>
							</label>
						<?php endforeach; ?>
						<label class="bde-chip">
							<input type="radio" name="bde_group" value="0" <?php checked( ! $group ); ?>>
							<span><?php esc_html_e( 'None', 'bd-events' ); ?></span>
						</label>
					</div>
				</div>
			<?php endif; ?>

			<div class="bde-field">
				<span class="bde-label"><?php esc_html_e( 'Full description', 'bd-events' ); ?> <span class="bde-hint"><?php esc_html_e( 'Agenda, speakers, who should attend. You can add images and links.', 'bd-events' ); ?></span></span>
				<div class="bde-editor-wrap">
					<?php
					wp_editor(
						$post->post_content,
						'content',
						array(
							'textarea_name' => 'content',
							'editor_height' => 300,
							'media_buttons' => true,
						)
					);
					?>
				</div>
			</div>
		</section>
		<?php
	}

	private static function section_schedule( $e ) {
		$mode  = bde_date_mode( $e['id'] );
		$day   = $e['start'] ? wp_date( 'Y-m-d', $e['start'] ) : '';
		$from  = $e['start'] ? wp_date( 'H:i', $e['start'] ) : '';
		$until = bde_has_end_time( $e['id'] ) && $day === wp_date( 'Y-m-d', $e['end'] ) ? wp_date( 'H:i', $e['end'] ) : '';
		$modes = array(
			'single' => array( __( 'One day', 'bd-events' ), __( 'A date and a start time.', 'bd-events' ), '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/><circle cx="12" cy="15.5" r="1.6" fill="currentColor"/>' ),
			'multi'  => array( __( 'Several days', 'bd-events' ), __( 'A start and an end.', 'bd-events' ), '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M7 15h10"/>' ),
			'tba'    => array( __( 'Date coming soon', 'bd-events' ), __( 'Not fixed yet.', 'bd-events' ), '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M10.2 14a1.9 1.9 0 1 1 2.6 1.8c-.5.2-.8.6-.8 1.1"/><circle cx="12" cy="19" r=".6" fill="currentColor"/>' ),
		);
		?>
		<section class="bde-card" id="bde-schedule">
			<?php self::card_head( '02', __( 'Date & time', 'bd-events' ), __( 'When it happens. Registration closes automatically once it ends.', 'bd-events' ) ); ?>

			<div class="bde-modes" role="radiogroup" aria-label="<?php esc_attr_e( 'Kind of date', 'bd-events' ); ?>" data-bde-datemodes>
				<?php foreach ( $modes as $value => $info ) : ?>
					<label class="bde-mode<?php echo $mode === $value ? ' is-active' : ''; ?>">
						<input type="radio" name="bde_date_mode" value="<?php echo esc_attr( $value ); ?>" <?php checked( $mode, $value ); ?>>
						<span class="bde-mode__icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?php echo $info[2]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG paths. ?></svg></span>
						<span class="bde-mode__text"><strong><?php echo esc_html( $info[0] ); ?></strong><small><?php echo esc_html( $info[1] ); ?></small></span>
					</label>
				<?php endforeach; ?>
			</div>

			<div class="bde-row bde-row--3" data-bde-date-pane="single" <?php echo 'single' === $mode ? '' : 'hidden'; ?>>
				<div class="bde-field">
					<label for="bde_day"><?php esc_html_e( 'Date', 'bd-events' ); ?></label>
					<input type="date" id="bde_day" name="bde_day" value="<?php echo esc_attr( $day ); ?>">
				</div>
				<div class="bde-field">
					<label for="bde_day_from"><?php esc_html_e( 'Starts at', 'bd-events' ); ?></label>
					<input type="time" id="bde_day_from" name="bde_day_from" value="<?php echo esc_attr( $from ); ?>">
				</div>
				<div class="bde-field">
					<label for="bde_day_until"><?php esc_html_e( 'Ends at', 'bd-events' ); ?> <span class="bde-hint"><?php esc_html_e( 'Optional', 'bd-events' ); ?></span></label>
					<input type="time" id="bde_day_until" name="bde_day_until" value="<?php echo esc_attr( $until ); ?>">
				</div>
			</div>

			<div class="bde-row" data-bde-date-pane="multi" <?php echo 'multi' === $mode ? '' : 'hidden'; ?>>
				<div class="bde-field">
					<label for="bde_start"><?php esc_html_e( 'Starts', 'bd-events' ); ?></label>
					<input type="datetime-local" id="bde_start" name="bde_start" value="<?php echo esc_attr( bde_local_input_value( $e['start'] ) ); ?>">
				</div>
				<div class="bde-field">
					<label for="bde_end"><?php esc_html_e( 'Ends', 'bd-events' ); ?></label>
					<input type="datetime-local" id="bde_end" name="bde_end" value="<?php echo esc_attr( bde_local_input_value( $e['end'] ) ); ?>">
				</div>
			</div>

			<p class="bde-callout" data-bde-schedule>
				<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
				<span data-bde-schedule-text><?php esc_html_e( 'Registration closes automatically when the event ends.', 'bd-events' ); ?></span>
			</p>
			<p class="bde-tz">
				<?php
				/* translators: %s: timezone name */
				printf( esc_html__( 'Times are in %s.', 'bd-events' ), esc_html( wp_timezone_string() ) );
				?>
			</p>
		</section>
		<?php
	}

	private static function section_venue( $e ) {
		?>
		<section class="bde-card" id="bde-venue">
			<?php self::card_head( '03', __( 'Venue', 'bd-events' ), __( 'Where guests should go.', 'bd-events' ) ); ?>
			<div class="bde-row">
				<div class="bde-field">
					<label for="bde_venue"><?php esc_html_e( 'Venue', 'bd-events' ); ?></label>
					<input type="text" id="bde_venue" name="bde_venue" value="<?php echo esc_attr( $e['venue'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Eko Hotel & Suites', 'bd-events' ); ?>">
				</div>
				<div class="bde-field">
					<label for="bde_city"><?php esc_html_e( 'City', 'bd-events' ); ?></label>
					<input type="text" id="bde_city" name="bde_city" value="<?php echo esc_attr( $e['city'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Lagos', 'bd-events' ); ?>" data-preview="city">
				</div>
			</div>
		</section>
		<?php
	}

	private static function section_registration( $post, $e ) {
		$mode   = (string) get_post_meta( $post->ID, '_bde_reg_mode', true );
		$fields = bde_event_own_fields( $post->ID );
		if ( '' === $mode ) {
			// New events start with a form; older ones keep their external link.
			$mode = $e['external_url'] ? 'external' : 'form';
		}
		if ( 'form' === $mode && ! $fields && 'auto-draft' === $post->post_status ) {
			$fields = BDE_Forms::presets()['basic']['fields'];
		}
		$submit = (string) get_post_meta( $post->ID, '_bde_submit_label', true );
		$modes  = array(
			'form'     => array( __( 'Form on the event page', 'bd-events' ), __( 'Choose the fields people fill in.', 'bd-events' ), '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>' ),
			'external' => array( __( 'External ticket link', 'bd-events' ), __( 'Send people to another site.', 'bd-events' ), '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>' ),
			'none'     => array( __( 'No registration', 'bd-events' ), __( 'Information only.', 'bd-events' ), '<circle cx="12" cy="12" r="9"/><path d="M6 18L18 6"/>' ),
		);
		?>
		<section class="bde-card" id="bde-registration">
			<?php self::card_head( '04', __( 'Registration & tickets', 'bd-events' ), __( 'How people sign up.', 'bd-events' ) ); ?>

			<div class="bde-modes" role="radiogroup" aria-label="<?php esc_attr_e( 'How people register', 'bd-events' ); ?>" data-bde-modes>
				<?php foreach ( $modes as $value => $mode_info ) : ?>
					<label class="bde-mode<?php echo $mode === $value ? ' is-active' : ''; ?>">
						<input type="radio" name="bde_reg_mode" value="<?php echo esc_attr( $value ); ?>" <?php checked( $mode, $value ); ?>>
						<span class="bde-mode__icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?php echo $mode_info[2]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG paths. ?></svg></span>
						<span class="bde-mode__text"><strong><?php echo esc_html( $mode_info[0] ); ?></strong><small><?php echo esc_html( $mode_info[1] ); ?></small></span>
					</label>
				<?php endforeach; ?>
			</div>

			<div class="bde-mode-pane" data-bde-mode-pane="form" <?php echo 'form' === $mode ? '' : 'hidden'; ?>>
				<?php self::form_source( $post ); ?>
				<div data-bde-source-pane="own" <?php echo bde_event_shared_form( $post->ID ) ? 'hidden' : ''; ?>>
					<?php BDE_Form_Builder::render( $fields, 'bde_fields', true ); ?>
				</div>
				<div class="bde-field bde-field--narrow bde-field--spaced">
					<label for="bde_submit_label"><?php esc_html_e( 'Button text', 'bd-events' ); ?></label>
					<input type="text" id="bde_submit_label" name="bde_submit_label" value="<?php echo esc_attr( $submit ); ?>" placeholder="<?php esc_attr_e( 'Register now', 'bd-events' ); ?>">
				</div>
			</div>

			<div class="bde-mode-pane" data-bde-mode-pane="external" <?php echo 'external' === $mode ? '' : 'hidden'; ?>>
				<div class="bde-field">
					<label for="bde_external_url"><?php esc_html_e( 'Registration link', 'bd-events' ); ?></label>
					<input type="url" id="bde_external_url" name="bde_external_url" value="<?php echo esc_attr( $e['external_url'] ); ?>" placeholder="https://">
				</div>
			</div>

			<label class="bde-switch bde-switch--danger bde-field--spaced">
				<input type="checkbox" name="bde_reg_closed" value="1" <?php checked( $e['manual_close'] ); ?>>
				<span class="bde-switch__track" aria-hidden="true"></span>
				<span class="bde-switch__text"><strong><?php esc_html_e( 'Close registration now', 'bd-events' ); ?></strong><small><?php esc_html_e( 'Stop new sign-ups before the event ends, e.g. when it sells out.', 'bd-events' ); ?></small></span>
			</label>
		</section>
		<?php
	}

	/**
	 * Own fields, or a shared form from Forms that several events use: edit it once, every event follows.
	 * Registrations are always saved per event, so registrants never mix.
	 */
	private static function form_source( $post ) {
		$current = bde_event_shared_form( $post->ID );
		$saved   = (int) get_post_meta( $post->ID, '_bde_shared_form', true );
		$forms   = array_filter(
			get_posts(
				array(
					'post_type'   => BDE_Forms::POST_TYPE,
					'post_status' => array( 'publish', 'draft', 'private' ),
					'numberposts' => -1,
					'orderby'     => 'title',
					'order'       => 'ASC',
				)
			),
			function ( $form ) use ( $current ) {
				$type = BDE_Forms::form_settings( $form->ID )['type'];
				return $form->ID === $current || 'event' === $type || ( 'newsletter' !== $type && array_filter( BDE_Forms::form_fields( $form->ID ), fn( $f ) => 'email' === $f['type'] ) );
			}
		);
		$new_url = admin_url( 'post-new.php?post_type=' . BDE_Forms::POST_TYPE . '&bdf_type=event' );
		?>
		<div class="bde-source" data-bde-source>
			<div class="bde-source__switch" role="radiogroup" aria-label="<?php esc_attr_e( 'Which form', 'bd-events' ); ?>">
				<label class="bde-chip">
					<input type="radio" name="bde_form_source" value="own" <?php checked( ! $current ); ?>>
					<span><?php esc_html_e( 'This event’s own form', 'bd-events' ); ?></span>
				</label>
				<label class="bde-chip">
					<input type="radio" name="bde_form_source" value="shared" <?php checked( (bool) $current ); ?> <?php disabled( ! $forms ); ?>>
					<span><?php esc_html_e( 'A shared form', 'bd-events' ); ?></span>
				</label>
				<?php if ( ! $forms ) : ?>
					<a class="bde-source__new" href="<?php echo esc_url( $new_url ); ?>" target="_blank"><?php esc_html_e( '+ Create a shared form', 'bd-events' ); ?></a>
				<?php endif; ?>
			</div>
			<?php if ( $saved && ! $current ) : ?>
				<p class="bde-source__warn"><?php esc_html_e( 'The shared form this event used was deleted, so it is using its own fields below.', 'bd-events' ); ?></p>
			<?php endif; ?>

			<?php if ( $forms ) : ?>
				<div class="bde-source__shared" data-bde-source-pane="shared" <?php echo $current ? '' : 'hidden'; ?>>
					<div class="bde-source__pick">
						<label for="bde_shared_form"><?php esc_html_e( 'Shared form', 'bd-events' ); ?></label>
						<select id="bde_shared_form" name="bde_shared_form" data-bde-shared-select>
							<?php foreach ( $forms as $form ) : ?>
								<?php
								$fields = BDE_Forms::form_fields( $form->ID );
								$others = array_diff( bde_events_using_form( $form->ID ), array( $post->ID ) );
								?>
								<option value="<?php echo (int) $form->ID; ?>" <?php selected( $current, $form->ID ); ?>
									data-fields="<?php echo esc_attr( wp_json_encode( array_values( array_map( fn( $f ) => array( 'label' => '' !== trim( (string) $f['label'] ) ? $f['label'] : $f['type'], 'required' => ! empty( $f['required'] ) ), array_filter( $fields, fn( $f ) => 'heading' !== $f['type'] ) ) ) ) ); ?>"
									data-edit="<?php echo esc_url( get_edit_post_link( $form->ID, 'raw' ) ); ?>"
									data-others="<?php echo (int) count( $others ); ?>"
									data-email="<?php echo array_filter( $fields, fn( $f ) => 'email' === $f['type'] ) ? '1' : '0'; ?>">
									<?php echo esc_html( get_the_title( $form ) . ( 'publish' === $form->post_status ? '' : ' (' . __( 'draft', 'bd-events' ) . ')' ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<a class="bde-btn bde-btn--ghost" href="#" target="_blank" data-bde-shared-edit><?php esc_html_e( 'Edit shared form', 'bd-events' ); ?> ↗</a>
						<a class="bde-source__new" href="<?php echo esc_url( $new_url ); ?>" target="_blank"><?php esc_html_e( '+ New shared form', 'bd-events' ); ?></a>
					</div>
					<p class="bde-source__note" data-bde-shared-note></p>
					<p class="bde-source__warn" data-bde-shared-noemail hidden><?php esc_html_e( 'This form has no Email field, so registrants won’t get a confirmation email and can’t be emailed later.', 'bd-events' ); ?></p>
					<ol class="bde-source__fields" data-bde-shared-fields></ol>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function section_confirmation( $post ) {
		$defaults = BDE_Confirmations::settings();
		$current  = BDE_Confirmations::for_event( $post->ID );
		$value    = function ( $key ) use ( $post ) {
			return (string) get_post_meta( $post->ID, $key, true );
		};
		?>
		<section class="bde-card" id="bde-confirmation">
			<?php self::card_head( '05', __( 'Confirmation & auto-reply', 'bd-events' ), __( 'The thank-you popup after registering, and the email registrants receive.', 'bd-events' ) ); ?>
			<input type="hidden" name="bde_confirm_present" value="1">
			<p class="bde-tz">
				<?php
				printf(
					/* translators: %s: link to the default messages page */
					esc_html__( 'Leave a field empty to use the default wording from %s.', 'bd-events' ),
					'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . BDE_POST_TYPE . '&page=bde-confirmations' ) ) . '" target="_blank">' . esc_html__( 'Confirmation messages', 'bd-events' ) . '</a>'
				);
				?>
			</p>

			<h3 class="bde-subhead"><?php esc_html_e( 'Thank-you popup', 'bd-events' ); ?></h3>
			<div class="bde-field">
				<label for="bde_confirm_title"><?php esc_html_e( 'Title', 'bd-events' ); ?></label>
				<input type="text" id="bde_confirm_title" name="bde_confirm_title" data-bde-ph-target value="<?php echo esc_attr( $value( '_bde_confirm_title' ) ); ?>" placeholder="<?php echo esc_attr( $defaults['popup_title'] ); ?>">
			</div>
			<div class="bde-field">
				<label for="bde_confirm_message"><?php esc_html_e( 'Message', 'bd-events' ); ?></label>
				<textarea id="bde_confirm_message" name="bde_confirm_message" rows="3" data-bde-ph-target placeholder="<?php echo esc_attr( $defaults['popup_message'] ); ?>"><?php echo esc_textarea( $value( '_bde_confirm_message' ) ); ?></textarea>
			</div>
			<?php BDE_Confirmations::placeholder_help(); ?>

			<h3 class="bde-subhead"><?php esc_html_e( 'Auto-reply email', 'bd-events' ); ?></h3>
			<label class="bde-switch">
				<input type="checkbox" name="bde_autoreply" value="1" <?php checked( '1', (string) $current['email_enabled'] ); ?>>
				<span class="bde-switch__track" aria-hidden="true"></span>
				<span class="bde-switch__text"><strong><?php esc_html_e( 'Send a confirmation email to each registrant', 'bd-events' ); ?></strong><small><?php esc_html_e( 'Sent straight away, in the BusinessDay design, with the poster, date, venue and calendar buttons.', 'bd-events' ); ?></small></span>
			</label>
			<div class="bde-field bde-field--spaced">
				<label for="bde_autoreply_subject"><?php esc_html_e( 'Subject', 'bd-events' ); ?></label>
				<input type="text" id="bde_autoreply_subject" name="bde_autoreply_subject" data-bde-ph-target data-bde-mail-subject value="<?php echo esc_attr( $value( '_bde_autoreply_subject' ) ); ?>" placeholder="<?php echo esc_attr( $defaults['email_subject'] ); ?>">
			</div>
			<?php
			$format = (string) get_post_meta( $post->ID, '_bde_autoreply_format', true );
			BDE_Email_Editor::render(
				array(
					'id'           => 'bde_autoreply_message',
					'format_name'  => 'bde_autoreply_format',
					'message_name' => 'bde_autoreply_message',
					'html_name'    => 'bde_autoreply_html',
					'format'       => '' === $format ? $defaults['email_format'] : $format,
					'message'      => $value( '_bde_autoreply_message' ),
					'html'         => $value( '_bde_autoreply_html' ),
					'event_id'     => $post->ID,
					'default'      => wpautop( $defaults['email_message'] ),
				)
			);
			?>
		</section>
		<?php
	}

	private static function section_organisers( $post ) {
		$assigned = bde_get_organisers( $post->ID );
		$users    = get_users(
			array(
				'role__in' => array( BDE_ROLE ),
				'orderby'  => 'display_name',
			)
		);
		?>
		<section class="bde-card bde-orgs">
			<h2 class="bde-card__title"><?php esc_html_e( 'Organisers', 'bd-events' ); ?> <span class="bde-count" data-bde-org-count><?php echo count( $assigned ); ?></span></h2>
			<p class="bde-card__sub"><?php esc_html_e( 'They’ll see this event and its registrants on their dashboard.', 'bd-events' ); ?></p>
			<input type="hidden" name="bde_organisers_present" value="1">
			<?php if ( $users ) : ?>
				<?php if ( count( $users ) > 5 ) : ?>
					<input type="search" class="bde-orgs__search" placeholder="<?php esc_attr_e( 'Search organisers…', 'bd-events' ); ?>" data-bde-org-search aria-label="<?php esc_attr_e( 'Search organisers', 'bd-events' ); ?>">
				<?php endif; ?>
				<ul class="bde-orgs__list">
					<?php
					foreach ( $users as $user ) :
						// A name, never an email: emails are long and stretch the sidebar.
						$name = is_email( $user->display_name ) ? trim( $user->first_name . ' ' . $user->last_name ) : $user->display_name;
						$name = '' !== $name ? $name : $user->user_login;
						?>
						<li data-search="<?php echo esc_attr( strtolower( $name . ' ' . $user->user_login . ' ' . $user->user_email ) ); ?>">
							<label title="<?php echo esc_attr( $user->user_email ); ?>">
								<input type="checkbox" name="bde_organisers[]" value="<?php echo (int) $user->ID; ?>" <?php checked( in_array( (int) $user->ID, $assigned, true ) ); ?>>
								<span class="bde-avatar" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $name, 0, 1 ) ) ); ?></span>
								<span class="bde-orgs__who"><strong><?php echo esc_html( $name ); ?></strong><small>@<?php echo esc_html( $user->user_login ); ?></small></span>
								<span class="bde-orgs__tick" aria-hidden="true"></span>
							</label>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="bde-empty"><?php esc_html_e( 'No organisers yet.', 'bd-events' ); ?></p>
			<?php endif; ?>
			<a class="bde-link" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>" target="_blank"><?php esc_html_e( '+ Add an organiser', 'bd-events' ); ?></a>
		</section>
		<?php
	}
}
