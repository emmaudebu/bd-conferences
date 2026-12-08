<?php
/**
 * After someone registers: the thank-you popup on the event page and the auto-reply email.
 *
 * Default wording lives under Events → Confirmation messages; each event can override it.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Confirmations {

	const OPTION = 'bde_confirmation';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_action( 'bde_registration_recorded', array( __CLASS__, 'send_autoreply' ), 10, 3 );
		add_action( 'admin_post_bde_preview_autoreply', array( __CLASS__, 'preview' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'settings_assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'settings_body_class' ) );
	}

	/* ---- Wording ------------------------------------------------------- */

	public static function defaults() {
		return array(
			'popup_title'   => __( 'You’re registered, {first_name}!', 'bd-events' ),
			'popup_message' => __( 'Thank you for registering for {event}. Your place is confirmed and we can’t wait to welcome you.', 'bd-events' ),
			'email_enabled' => '1',
			'email_format'  => 'visual',
			'email_html'    => '',
			'email_subject' => __( 'You’re registered: {event}', 'bd-events' ),
			'email_message' => __( "Hi {first_name},\n\nThank you for registering for {event}. Your place is confirmed.\n\nWe’ll share any updates by email ahead of the day. If your plans change, just reply to this email and let us know.\n\nWe look forward to seeing you.\n\nThe BusinessDay Conferences team", 'bd-events' ),
		);
	}

	public static function settings() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? array_filter( $saved, 'strlen' ) : array(), self::defaults() );
	}

	/**
	 * Wording for one event: its own text where set, otherwise the defaults.
	 */
	public static function for_event( $event_id ) {
		$out  = self::settings();
		$meta = array(
			'popup_title'   => '_bde_confirm_title',
			'popup_message' => '_bde_confirm_message',
			'email_subject' => '_bde_autoreply_subject',
		);
		foreach ( $meta as $key => $meta_key ) {
			$value = (string) get_post_meta( $event_id, $meta_key, true );
			if ( '' !== trim( $value ) ) {
				$out[ $key ] = $value;
			}
		}
		// The event's own email body, in whichever format it was written. Empty = the default.
		$format  = (string) get_post_meta( $event_id, '_bde_autoreply_format', true );
		$message = (string) get_post_meta( $event_id, '_bde_autoreply_message', true );
		$html    = (string) get_post_meta( $event_id, '_bde_autoreply_html', true );
		if ( 'html' === $format && '' !== trim( $html ) ) {
			$out['email_format'] = 'html';
			$out['email_html']   = $html;
		} elseif ( 'html' !== $format && '' !== trim( wp_strip_all_tags( $message ) ) ) {
			$out['email_format']  = 'visual';
			$out['email_message'] = $message;
		}
		$enabled = get_post_meta( $event_id, '_bde_autoreply', true );
		if ( '' !== $enabled ) {
			$out['email_enabled'] = $enabled;
		}
		return $out;
	}

	public static function placeholders() {
		return array(
			'{first_name}'  => __( 'First name', 'bd-events' ),
			'{full_name}'   => __( 'Full name', 'bd-events' ),
			'{event}'       => __( 'Event name', 'bd-events' ),
			'{event_date}'  => __( 'Date', 'bd-events' ),
			'{event_time}'  => __( 'Time', 'bd-events' ),
			'{event_venue}' => __( 'Venue', 'bd-events' ),
			'{event_link}'  => __( 'Event page link', 'bd-events' ),
		);
	}

	/**
	 * Replace placeholders. Without a contact, name placeholders fall back to a friendly word.
	 *
	 * @param bool $html Escape the values for use inside HTML (registrants type their own names).
	 */
	public static function fill( $text, $event_id, array $contact = array(), $html = false ) {
		$first  = ! empty( $contact['first_name'] ) ? $contact['first_name'] : __( 'there', 'bd-events' );
		$full   = trim( ( isset( $contact['first_name'] ) ? $contact['first_name'] : '' ) . ' ' . ( isset( $contact['last_name'] ) ? $contact['last_name'] : '' ) );
		$values = array(
			'{first_name}'  => $first,
			'{full_name}'   => $full ? $full : $first,
			'{event}'       => get_the_title( $event_id ),
			'{event_date}'  => bde_format_date_range( $event_id ),
			'{event_time}'  => bde_format_time_range( $event_id ),
			'{event_venue}' => bde_location( $event_id ),
			'{event_link}'  => get_permalink( $event_id ),
		);
		if ( $html ) {
			$values                 = array_map( 'esc_html', $values );
			$values['{event_link}'] = esc_url( get_permalink( $event_id ) );
		}
		return strtr( (string) $text, $values );
	}

	/**
	 * Fill event placeholders but leave {first_name} / {full_name} for the browser.
	 */
	private static function fill_event_only( $text, $event_id ) {
		$names = array(
			'{first_name}' => "\x01",
			'{full_name}'  => "\x02",
		);
		return strtr( self::fill( strtr( $text, $names ), $event_id ), array_flip( $names ) );
	}

	/* ---- Auto-reply email --------------------------------------------- */

	public static function send_autoreply( $event_id, $entry_id, $contact ) {
		$text = self::for_event( $event_id );
		if ( '1' !== (string) $text['email_enabled'] || empty( $contact['email'] ) ) {
			return;
		}
		$email = self::build_email( $event_id, $text, $contact );
		wp_mail( $contact['email'], $email['subject'], $email['body'], array( 'Content-Type: text/html; charset=UTF-8' ) );
	}

	/**
	 * Subject and full HTML body. Pasted HTML designs go out as they are; messages written
	 * in the editor are placed inside the branded template.
	 *
	 * @return array{subject:string, body:string}
	 */
	public static function build_email( $event_id, array $text, array $contact ) {
		$subject = wp_strip_all_tags( self::fill( $text['email_subject'], $event_id, $contact ) );
		if ( 'html' === $text['email_format'] && '' !== trim( $text['email_html'] ) ) {
			$body = self::fill( $text['email_html'], $event_id, $contact, true );
		} else {
			$body = self::render_email( $event_id, wpautop( make_clickable( self::fill( $text['email_message'], $event_id, $contact, true ) ) ) );
		}
		return array(
			'subject' => $subject,
			'body'    => $body,
		);
	}

	/**
	 * "Preview email" button: shows the unsaved wording as the registrant will receive it.
	 */
	public static function preview() {
		check_admin_referer( 'bde_preview_autoreply' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to preview this email.', 'bd-events' ), 403 );
		}
		$event_id = isset( $_POST['event'] ) ? absint( $_POST['event'] ) : 0;
		if ( ! $event_id || BDE_POST_TYPE !== get_post_type( $event_id ) ) {
			$event_id = bde_next_event_id();
		}
		if ( ! $event_id ) {
			$latest   = get_posts( array( 'post_type' => BDE_POST_TYPE, 'numberposts' => 1, 'fields' => 'ids' ) );
			$event_id = $latest ? (int) $latest[0] : 0;
		}
		if ( ! $event_id ) {
			wp_die( esc_html__( 'Create an event first to preview the email.', 'bd-events' ) );
		}

		$defaults = self::settings();
		$format   = isset( $_POST['format'] ) && 'html' === $_POST['format'] ? 'html' : 'visual';
		$message  = isset( $_POST['message'] ) ? wp_kses_post( wp_unslash( $_POST['message'] ) ) : '';
		$html     = isset( $_POST['html'] ) ? BDE_Mailer::sanitize_html( wp_unslash( $_POST['html'] ) ) : '';
		$subject  = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
		$text     = array(
			'email_format'  => $format,
			'email_html'    => '' !== trim( $html ) ? $html : $defaults['email_html'],
			'email_message' => '' !== trim( wp_strip_all_tags( $message ) ) ? $message : $defaults['email_message'],
			'email_subject' => '' !== $subject ? $subject : $defaults['email_subject'],
		);
		$user    = wp_get_current_user();
		$contact = array(
			'first_name' => $user->first_name ? $user->first_name : 'Ada',
			'last_name'  => $user->first_name ? $user->last_name : 'Okafor',
			'email'      => $user->user_email,
		);
		$email = self::build_email( $event_id, $text, $contact );

		$bar = '<div style="position:sticky;top:0;z-index:9;padding:12px 20px;background:#0b0d12;color:#fff;font:14px/1.4 Arial,sans-serif">'
			. '<strong style="color:#ff5468;letter-spacing:1px;text-transform:uppercase;font-size:11px">' . esc_html__( 'Preview', 'bd-events' ) . '</strong>&nbsp;&nbsp; '
			. esc_html__( 'Subject:', 'bd-events' ) . ' <strong>' . esc_html( $email['subject'] ) . '</strong>'
			/* translators: %s: event title */
			. '<span style="float:right;opacity:.65">' . esc_html( sprintf( __( 'Sample event: %s', 'bd-events' ), get_the_title( $event_id ) ) ) . '</span></div>';
		$body = $email['body'];
		$body = preg_match( '#<body[^>]*>#i', $body ) ? preg_replace( '#(<body[^>]*>)#i', '$1' . $bar, $body, 1 ) : $bar . $body;

		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitised email HTML built above.
		exit;
	}

	/**
	 * Branded HTML email: logo header, the message, an event card and buttons.
	 * Table-based with inline styles so it holds up in email clients.
	 */
	public static function render_email( $event_id, $body_html ) {
		$logo     = (int) get_theme_mod( 'custom_logo' );
		$logo_url = $logo ? wp_get_attachment_image_url( $logo, 'medium' ) : '';
		$poster   = get_the_post_thumbnail_url( $event_id, 'medium_large' );
		$links    = bde_calendar_links( $event_id );
		$rows     = array_filter(
			array(
				__( 'Date', 'bd-events' )  => bde_format_date_range( $event_id ),
				__( 'Time', 'bd-events' )  => bde_format_time_range( $event_id ),
				__( 'Venue', 'bd-events' ) => bde_location( $event_id ),
			)
		);
		$font     = 'font-family:Arial,Helvetica,sans-serif;';

		ob_start();
		?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f4f0e8;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f0e8;padding:32px 12px;">
	<tr><td align="center">
		<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;">
			<tr><td style="background:#0b0d12;padding:24px 32px;border-bottom:4px solid #c8102e;">
				<?php if ( $logo_url ) : ?>
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" height="40" style="display:block;height:40px;width:auto;border:0;">
				<?php else : ?>
					<span style="<?php echo esc_attr( $font ); ?>color:#ffffff;font-size:20px;font-weight:bold;"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
				<?php endif; ?>
			</td></tr>
			<tr><td style="padding:32px 32px 8px;<?php echo esc_attr( $font ); ?>color:#0b0d12;font-size:16px;line-height:1.6;">
				<?php echo wp_kses_post( $body_html ); ?>
			</td></tr>
			<tr><td style="padding:8px 32px 8px;">
				<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e6dfd2;border-radius:12px;overflow:hidden;">
					<tr>
						<?php if ( $poster ) : ?>
							<td width="140" valign="top" style="width:140px;background:#0b0d12;"><img src="<?php echo esc_url( $poster ); ?>" alt="" width="140" style="display:block;width:140px;height:auto;border:0;"></td>
						<?php endif; ?>
						<td valign="top" style="padding:18px 20px;<?php echo esc_attr( $font ); ?>">
							<p style="margin:0 0 4px;color:#c8102e;font-size:11px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;"><?php esc_html_e( 'Your registration', 'bd-events' ); ?></p>
							<p style="margin:0 0 12px;color:#0b0d12;font-size:20px;font-weight:bold;line-height:1.2;"><?php echo esc_html( get_the_title( $event_id ) ); ?></p>
							<?php foreach ( $rows as $label => $value ) : ?>
								<p style="margin:0 0 4px;color:#646a77;font-size:14px;"><strong style="color:#0b0d12;"><?php echo esc_html( $label ); ?>:</strong> <?php echo esc_html( $value ); ?></p>
							<?php endforeach; ?>
						</td>
					</tr>
				</table>
			</td></tr>
			<tr><td style="padding:20px 32px 32px;">
				<a href="<?php echo esc_url( get_permalink( $event_id ) ); ?>" style="display:inline-block;padding:13px 24px;background:#c8102e;color:#ffffff;<?php echo esc_attr( $font ); ?>font-size:15px;font-weight:bold;text-decoration:none;border-radius:999px;"><?php esc_html_e( 'View event', 'bd-events' ); ?></a>
				<?php if ( $links ) : ?>
					<a href="<?php echo esc_url( $links['google'] ); ?>" style="display:inline-block;margin-left:8px;padding:12px 22px;border:1.5px solid #0b0d12;color:#0b0d12;<?php echo esc_attr( $font ); ?>font-size:15px;font-weight:bold;text-decoration:none;border-radius:999px;"><?php esc_html_e( 'Add to calendar', 'bd-events' ); ?></a>
				<?php endif; ?>
			</td></tr>
		</table>
		<p style="max-width:600px;margin:16px auto 0;<?php echo esc_attr( $font ); ?>color:#646a77;font-size:12px;text-align:center;">
			<?php echo esc_html( get_bloginfo( 'name' ) ); ?> · <a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="color:#646a77;"><?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></a>
		</p>
	</td></tr>
</table>
</body></html>
		<?php
		return ob_get_clean();
	}

	/* ---- Popup on the event page --------------------------------------- */

	/**
	 * Hidden dialog shown by assets/confirm.js when the event's form is submitted.
	 */
	public static function popup( $event_id ) {
		wp_enqueue_style( 'bde-confirm', BDE_URL . 'assets/confirm.css', array(), BDE_VERSION );
		wp_enqueue_script( 'bde-confirm', BDE_URL . 'assets/confirm.js', array(), BDE_VERSION, true );

		$text   = self::for_event( $event_id );
		$event  = bde_get_event( $event_id );
		$links  = bde_calendar_links( $event_id );
		$poster = get_the_post_thumbnail_url( $event_id, 'medium' );
		// Name placeholders are filled in the browser from what was typed in the form.
		$title   = self::fill_event_only( $text['popup_title'], $event_id );
		$message = self::fill_event_only( $text['popup_message'], $event_id );
		ob_start();
		?>
		<dialog class="bdc-confirm" data-bde-confirm data-event="<?php echo (int) $event_id; ?>" data-fallback-name="<?php esc_attr_e( 'there', 'bd-events' ); ?>" aria-labelledby="bdc-confirm-title">
			<div class="bdc-confirm__card">
				<button type="button" class="bdc-confirm__close" data-bde-confirm-close aria-label="<?php esc_attr_e( 'Close', 'bd-events' ); ?>">
					<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
				</button>

				<div class="bdc-confirm__top">
					<div class="bdc-confirm__burst" aria-hidden="true">
						<?php for ( $i = 0; $i < 16; $i++ ) : ?>
							<span style="--i:<?php echo (int) $i; ?>"></span>
						<?php endfor; ?>
					</div>
					<svg class="bdc-confirm__tick" viewBox="0 0 80 80" width="80" height="80" aria-hidden="true">
						<circle class="bdc-confirm__ring" cx="40" cy="40" r="36" fill="none" stroke-width="5"/>
						<path class="bdc-confirm__check" d="M24 41l11 11 21-23" fill="none" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
					<h2 class="bdc-confirm__title" id="bdc-confirm-title" data-bde-template="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( str_replace( array( '{first_name}', '{full_name}' ), __( 'there', 'bd-events' ), $title ) ); ?></h2>
					<p class="bdc-confirm__message" data-bde-template="<?php echo esc_attr( $message ); ?>"><?php echo esc_html( str_replace( array( '{first_name}', '{full_name}' ), __( 'there', 'bd-events' ), $message ) ); ?></p>
				</div>

				<div class="bdc-confirm__ticket">
					<?php if ( $poster ) : ?>
						<img src="<?php echo esc_url( $poster ); ?>" alt="" class="bdc-confirm__poster">
					<?php endif; ?>
					<div class="bdc-confirm__details">
						<p class="bdc-confirm__label"><?php esc_html_e( 'Your registration', 'bd-events' ); ?></p>
						<p class="bdc-confirm__event"><?php echo esc_html( get_the_title( $event_id ) ); ?></p>
						<?php if ( $event['start'] ) : ?>
							<p class="bdc-confirm__meta"><?php echo esc_html( bde_format_date_range( $event_id ) . ' · ' . bde_format_time_range( $event_id ) ); ?></p>
						<?php endif; ?>
						<?php if ( bde_location( $event_id ) ) : ?>
							<p class="bdc-confirm__meta"><?php echo esc_html( bde_location( $event_id ) ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<?php if ( '1' === (string) $text['email_enabled'] ) : ?>
					<p class="bdc-confirm__note" data-bde-email-note data-template="<?php esc_attr_e( 'A confirmation email is on its way to {email}.', 'bd-events' ); ?>" hidden></p>
				<?php endif; ?>

				<div class="bdc-confirm__actions">
					<?php if ( $links ) : ?>
						<a class="bdc-confirm__btn bdc-confirm__btn--primary" href="<?php echo esc_url( $links['google'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Add to Google Calendar', 'bd-events' ); ?></a>
						<a class="bdc-confirm__btn" href="<?php echo esc_url( $links['ics'] ); ?>"><?php esc_html_e( 'Apple / Outlook', 'bd-events' ); ?></a>
					<?php endif; ?>
					<button type="button" class="bdc-confirm__btn bdc-confirm__btn--ghost" data-bde-confirm-close><?php esc_html_e( 'Done', 'bd-events' ); ?></button>
				</div>
			</div>
		</dialog>
		<?php
		return ob_get_clean();
	}

	/* ---- Settings page ------------------------------------------------- */

	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . BDE_POST_TYPE,
			__( 'Confirmation messages', 'bd-events' ),
			__( 'Confirmation messages', 'bd-events' ),
			'manage_options',
			'bde-confirmations',
			array( __CLASS__, 'page' )
		);
	}

	public static function register_setting() {
		register_setting(
			'bde_confirmations',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		return array(
			'popup_title'   => sanitize_text_field( isset( $input['popup_title'] ) ? $input['popup_title'] : '' ),
			'popup_message' => sanitize_textarea_field( isset( $input['popup_message'] ) ? $input['popup_message'] : '' ),
			'email_enabled' => empty( $input['email_enabled'] ) ? '0' : '1',
			'email_format'  => isset( $input['email_format'] ) && 'html' === $input['email_format'] ? 'html' : 'visual',
			'email_subject' => sanitize_text_field( isset( $input['email_subject'] ) ? $input['email_subject'] : '' ),
			'email_message' => wp_kses_post( isset( $input['email_message'] ) ? $input['email_message'] : '' ),
			'email_html'    => BDE_Mailer::sanitize_html( isset( $input['email_html'] ) ? $input['email_html'] : '' ),
		);
	}

	public static function placeholder_help() {
		echo '<p class="bde-placeholders"><span>' . esc_html__( 'Placeholders:', 'bd-events' ) . '</span> ';
		foreach ( self::placeholders() as $code => $label ) {
			printf( '<button type="button" class="bde-ph" data-bde-insert="%1$s" title="%2$s">%1$s</button> ', esc_attr( $code ), esc_attr( $label ) );
		}
		echo '</p>';
	}

	private static function is_settings_screen() {
		return is_admin() && isset( $_GET['page'] ) && 'bde-confirmations' === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	public static function settings_body_class( $classes ) {
		return self::is_settings_screen() ? $classes . ' bde-editor-screen bde-confirm-screen' : $classes;
	}

	public static function settings_assets() {
		if ( ! self::is_settings_screen() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'bde-editor-fonts', 'https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,400..800&family=Big+Shoulders:opsz,wght@10..72,700..900&display=swap', array(), null );
		wp_enqueue_style( 'bde-editor', BDE_URL . 'assets/editor.css', array(), BDE_VERSION );
		wp_enqueue_script( 'bde-placeholders', BDE_URL . 'assets/placeholders.js', array(), BDE_VERSION, true );
		BDE_Email_Editor::assets();
	}

	public static function page() {
		$s     = self::settings();
		$name  = self::OPTION;
		$saved = isset( $_GET['settings-updated'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<form method="post" action="options.php" class="bde-ed bde-cf">
			<?php settings_fields( 'bde_confirmations' ); ?>
			<header class="bde-ed__bar">
				<div class="bde-ed__heading">
					<span class="bde-ed__status bde-ed__status--publish"><?php esc_html_e( 'All events', 'bd-events' ); ?></span>
					<h1 class="bde-ed__title-static"><?php esc_html_e( 'Confirmation messages', 'bd-events' ); ?></h1>
				</div>
				<div class="bde-ed__actions">
					<button type="submit" class="bde-btn bde-btn--primary"><?php esc_html_e( 'Save messages', 'bd-events' ); ?></button>
				</div>
			</header>

			<?php if ( $saved ) : ?>
				<p class="bde-cf__saved" role="status"><?php esc_html_e( 'Saved. New registrations will use these messages.', 'bd-events' ); ?></p>
			<?php endif; ?>

			<div class="bde-cf__grid">
				<div class="bde-cf__main">
					<p class="bde-cf__intro"><?php esc_html_e( 'What people see and receive after registering. These are the defaults for every event; any event can use its own wording in its “Confirmation & auto-reply” section.', 'bd-events' ); ?></p>

					<section class="bde-card">
						<header class="bde-card__head">
							<span class="bde-card__num">01</span>
							<div><h2><?php esc_html_e( 'Thank-you popup', 'bd-events' ); ?></h2><p><?php esc_html_e( 'Shown on the event page the moment the form is sent.', 'bd-events' ); ?></p></div>
						</header>
						<div class="bde-field">
							<label for="bde-popup-title"><?php esc_html_e( 'Title', 'bd-events' ); ?></label>
							<input type="text" id="bde-popup-title" name="<?php echo esc_attr( $name ); ?>[popup_title]" value="<?php echo esc_attr( $s['popup_title'] ); ?>" data-bde-ph-target data-bde-live="title">
						</div>
						<div class="bde-field">
							<label for="bde-popup-message"><?php esc_html_e( 'Message', 'bd-events' ); ?></label>
							<textarea rows="3" id="bde-popup-message" name="<?php echo esc_attr( $name ); ?>[popup_message]" data-bde-ph-target data-bde-live="message"><?php echo esc_textarea( $s['popup_message'] ); ?></textarea>
						</div>
						<?php self::placeholder_help(); ?>
					</section>

					<section class="bde-card">
						<header class="bde-card__head">
							<span class="bde-card__num">02</span>
							<div><h2><?php esc_html_e( 'Auto-reply email', 'bd-events' ); ?></h2><p><?php esc_html_e( 'Sent to each registrant straight after they register.', 'bd-events' ); ?></p></div>
						</header>
						<label class="bde-switch">
							<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[email_enabled]" value="1" <?php checked( '1', (string) $s['email_enabled'] ); ?>>
							<span class="bde-switch__track" aria-hidden="true"></span>
							<span class="bde-switch__text"><strong><?php esc_html_e( 'Send the auto-reply', 'bd-events' ); ?></strong><small><?php esc_html_e( 'Each event can switch it off in its own settings.', 'bd-events' ); ?></small></span>
						</label>
						<div class="bde-field bde-field--spaced">
							<label for="bde-email-subject"><?php esc_html_e( 'Subject', 'bd-events' ); ?></label>
							<input type="text" id="bde-email-subject" name="<?php echo esc_attr( $name ); ?>[email_subject]" value="<?php echo esc_attr( $s['email_subject'] ); ?>" data-bde-ph-target data-bde-mail-subject>
						</div>
						<?php
						BDE_Email_Editor::render(
							array(
								'id'           => 'bde_default_email_message',
								'format_name'  => $name . '[email_format]',
								'message_name' => $name . '[email_message]',
								'html_name'    => $name . '[email_html]',
								'format'       => $s['email_format'],
								'message'      => $s['email_message'],
								'html'         => $s['email_html'],
							)
						);
						?>
					</section>
				</div>

				<aside class="bde-cf__side">
					<div class="bde-card bde-cf__popup">
						<h2 class="bde-card__title"><?php esc_html_e( 'Popup preview', 'bd-events' ); ?></h2>
						<div class="bde-cf__dialog" aria-hidden="true">
							<span class="bde-cf__tick"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
							<p class="bde-cf__dtitle" data-bde-live-out="title"></p>
							<p class="bde-cf__dtext" data-bde-live-out="message"></p>
							<span class="bde-cf__dticket"><b><?php esc_html_e( 'Your registration', 'bd-events' ); ?></b><?php esc_html_e( 'Event poster, date and venue', 'bd-events' ); ?></span>
							<span class="bde-cf__dbtn"><?php esc_html_e( 'Add to Google Calendar', 'bd-events' ); ?></span>
						</div>
						<p class="bde-card__sub"><?php esc_html_e( 'Names are filled in from what each person typed in the form.', 'bd-events' ); ?></p>
					</div>
					<div class="bde-card bde-cf__tips">
						<h2 class="bde-card__title"><?php esc_html_e( 'Writing tips', 'bd-events' ); ?></h2>
						<ul>
							<li><?php esc_html_e( 'Visual editor messages are placed in the BusinessDay email design, with the event poster, date, venue and calendar buttons underneath.', 'bd-events' ); ?></li>
							<li><?php esc_html_e( 'Choose HTML code to paste a full design from your email tool instead.', 'bd-events' ); ?></li>
							<li><?php esc_html_e( 'Use “Preview email” to see exactly what registrants will receive.', 'bd-events' ); ?></li>
						</ul>
					</div>
				</aside>
			</div>
		</form>
		<?php
	}
}
