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
	}

	/* ---- Wording ------------------------------------------------------- */

	public static function defaults() {
		return array(
			'popup_title'   => __( 'You’re registered, {first_name}!', 'bd-events' ),
			'popup_message' => __( 'Thank you for registering for {event}. Your place is confirmed and we can’t wait to welcome you.', 'bd-events' ),
			'email_enabled' => '1',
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
			'email_message' => '_bde_autoreply_message',
		);
		foreach ( $meta as $key => $meta_key ) {
			$value = (string) get_post_meta( $event_id, $meta_key, true );
			if ( '' !== trim( $value ) ) {
				$out[ $key ] = $value;
			}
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
	 */
	public static function fill( $text, $event_id, array $contact = array() ) {
		$first = ! empty( $contact['first_name'] ) ? $contact['first_name'] : __( 'there', 'bd-events' );
		$full  = trim( ( isset( $contact['first_name'] ) ? $contact['first_name'] : '' ) . ' ' . ( isset( $contact['last_name'] ) ? $contact['last_name'] : '' ) );
		return strtr(
			(string) $text,
			array(
				'{first_name}'  => $first,
				'{full_name}'   => $full ? $full : $first,
				'{event}'       => get_the_title( $event_id ),
				'{event_date}'  => bde_format_date_range( $event_id ),
				'{event_time}'  => bde_format_time_range( $event_id ),
				'{event_venue}' => bde_location( $event_id ),
				'{event_link}'  => get_permalink( $event_id ),
			)
		);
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
		$subject = wp_strip_all_tags( self::fill( $text['email_subject'], $event_id, $contact ) );
		$body    = wpautop( make_clickable( esc_html( self::fill( $text['email_message'], $event_id, $contact ) ) ) );
		wp_mail( $contact['email'], $subject, self::render_email( $event_id, $body ), array( 'Content-Type: text/html; charset=UTF-8' ) );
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
		wp_enqueue_script( 'bde-confirm', BDE_URL . 'assets/confirm.js', array( 'jquery' ), BDE_VERSION, true );

		$text   = self::for_event( $event_id );
		$event  = bde_get_event( $event_id );
		$links  = bde_calendar_links( $event_id );
		$poster = get_the_post_thumbnail_url( $event_id, 'medium' );
		// Name placeholders are filled in the browser from what was typed in the form.
		$title   = self::fill_event_only( $text['popup_title'], $event_id );
		$message = self::fill_event_only( $text['popup_message'], $event_id );
		ob_start();
		?>
		<dialog class="bdc-confirm" data-bde-confirm data-form="<?php echo (int) $event['form_id']; ?>" data-fallback-name="<?php esc_attr_e( 'there', 'bd-events' ); ?>" aria-labelledby="bdc-confirm-title">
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
			'email_subject' => sanitize_text_field( isset( $input['email_subject'] ) ? $input['email_subject'] : '' ),
			'email_message' => sanitize_textarea_field( isset( $input['email_message'] ) ? $input['email_message'] : '' ),
		);
	}

	public static function placeholder_help() {
		echo '<p class="bde-placeholders"><span>' . esc_html__( 'Placeholders:', 'bd-events' ) . '</span> ';
		foreach ( self::placeholders() as $code => $label ) {
			printf( '<button type="button" class="bde-ph" data-bde-insert="%1$s" title="%2$s">%1$s</button> ', esc_attr( $code ), esc_attr( $label ) );
		}
		echo '</p>';
	}

	public static function page() {
		$s = self::settings();
		wp_enqueue_script( 'bde-placeholders', BDE_URL . 'assets/placeholders.js', array(), BDE_VERSION, true );
		?>
		<div class="wrap bde-confirm-settings">
			<h1><?php esc_html_e( 'Confirmation messages', 'bd-events' ); ?></h1>
			<p class="description"><?php esc_html_e( 'What people see and receive after registering. These are the defaults for every event; any event can use its own wording in its “Confirmation” section.', 'bd-events' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'bde_confirmations' ); ?>
				<h2><?php esc_html_e( 'Thank-you popup', 'bd-events' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="bde-popup-title"><?php esc_html_e( 'Title', 'bd-events' ); ?></label></th>
						<td><input type="text" class="large-text" id="bde-popup-title" name="<?php echo esc_attr( self::OPTION ); ?>[popup_title]" value="<?php echo esc_attr( $s['popup_title'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="bde-popup-message"><?php esc_html_e( 'Message', 'bd-events' ); ?></label></th>
						<td><textarea class="large-text" rows="3" id="bde-popup-message" name="<?php echo esc_attr( self::OPTION ); ?>[popup_message]"><?php echo esc_textarea( $s['popup_message'] ); ?></textarea></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Auto-reply email', 'bd-events' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Send automatically', 'bd-events' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[email_enabled]" value="1" <?php checked( '1', (string) $s['email_enabled'] ); ?>> <?php esc_html_e( 'Email every registrant a confirmation as soon as they register', 'bd-events' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><label for="bde-email-subject"><?php esc_html_e( 'Subject', 'bd-events' ); ?></label></th>
						<td><input type="text" class="large-text" id="bde-email-subject" name="<?php echo esc_attr( self::OPTION ); ?>[email_subject]" value="<?php echo esc_attr( $s['email_subject'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="bde-email-message"><?php esc_html_e( 'Message', 'bd-events' ); ?></label></th>
						<td>
							<textarea class="large-text" rows="12" id="bde-email-message" name="<?php echo esc_attr( self::OPTION ); ?>[email_message]"><?php echo esc_textarea( $s['email_message'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'The email is sent in the BusinessDay design, with the event’s poster, date, venue and “View event” and “Add to calendar” buttons under your message.', 'bd-events' ); ?></p>
						</td>
					</tr>
				</table>
				<?php self::placeholder_help(); ?>
				<?php submit_button( __( 'Save messages', 'bd-events' ) ); ?>
			</form>
		</div>
		<?php
	}
}
