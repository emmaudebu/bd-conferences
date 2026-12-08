<?php
/**
 * Contacts: everyone who registered, wrote in or subscribed, with their email status.
 *
 * Unsubscribing is per contact and is respected by every bulk email. Registering again
 * never re-subscribes someone who opted out; only they can, from the unsubscribe page.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Contacts {

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'unsubscribe_page' ), 1 );
	}

	/**
	 * Add or update a contact. Empty values never overwrite saved ones.
	 *
	 * @param array  $contact    email, first_name, last_name, phone, company.
	 * @param string $source     registration|form|newsletter|import.
	 * @param bool   $newsletter Mark as a newsletter subscriber.
	 * @return int Contact ID, or 0 without a valid email.
	 */
	public static function upsert( array $contact, $source = 'registration', $newsletter = false, $status = null ) {
		$email = isset( $contact['email'] ) ? strtolower( sanitize_email( $contact['email'] ) ) : '';
		if ( ! $email || ! is_email( $email ) ) {
			return 0;
		}
		global $wpdb;
		$t     = bde_contacts_table();
		$now   = current_time( 'mysql', true );
		$found = self::get_by_email( $email );
		$data  = array();
		foreach ( array( 'first_name' => 100, 'last_name' => 100, 'phone' => 40, 'company' => 190 ) as $key => $max ) {
			if ( ! empty( $contact[ $key ] ) ) {
				$data[ $key ] = substr( sanitize_text_field( $contact[ $key ] ), 0, $max );
			}
		}
		if ( $newsletter ) {
			$data['newsletter'] = 1;
		}

		if ( $found ) {
			// A fresh newsletter sign-up is an explicit opt-in again.
			if ( $newsletter && 'unsubscribed' === $found->status ) {
				$data['status']          = 'subscribed';
				$data['unsubscribed_at'] = null;
			}
			if ( null !== $status ) {
				$data['status'] = $status;
			}
			if ( $data ) {
				$data['updated_at'] = $now;
				$wpdb->update( $t, $data, array( 'id' => $found->id ) );
			}
			return (int) $found->id;
		}

		$wpdb->insert(
			$t,
			array_merge(
				array(
					'email'      => $email,
					'status'     => null !== $status ? $status : 'subscribed',
					'source'     => sanitize_key( $source ),
					'token'      => wp_generate_password( 32, false, false ),
					'created_at' => isset( $contact['created_at'] ) ? $contact['created_at'] : $now,
					'updated_at' => $now,
				),
				$data
			)
		);
		return (int) $wpdb->insert_id;
	}

	public static function get( $id ) {
		global $wpdb;
		$t = bde_contacts_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ) );
	}

	public static function get_by_email( $email ) {
		global $wpdb;
		$t = bde_contacts_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE email = %s", strtolower( $email ) ) );
	}

	public static function set_status( $id, $status ) {
		global $wpdb;
		$status = in_array( $status, array( 'subscribed', 'unsubscribed', 'bounced' ), true ) ? $status : 'subscribed';
		return false !== $wpdb->update(
			bde_contacts_table(),
			array(
				'status'          => $status,
				'unsubscribed_at' => 'subscribed' === $status ? null : current_time( 'mysql', true ),
				'updated_at'      => current_time( 'mysql', true ),
			),
			array( 'id' => (int) $id )
		);
	}

	public static function delete( $id ) {
		global $wpdb;
		return (bool) $wpdb->delete( bde_contacts_table(), array( 'id' => (int) $id ) );
	}

	/**
	 * Personal unsubscribe link (also used for one-click unsubscribe from the mail app).
	 */
	public static function unsubscribe_url( $contact, $campaign_id = 0 ) {
		return add_query_arg(
			array_filter(
				array(
					'bde_unsub' => (int) $contact->id,
					'k'         => $contact->token,
					'c'         => (int) $campaign_id,
				)
			),
			home_url( '/' )
		);
	}

	/**
	 * Counts for the Contacts screen.
	 *
	 * @return array{all:int, subscribed:int, unsubscribed:int, newsletter:int}
	 */
	public static function counts() {
		global $wpdb;
		$t   = bde_contacts_table();
		$row = $wpdb->get_row( "SELECT COUNT(*) AS all_count, SUM(status = 'subscribed') AS subscribed, SUM(status <> 'subscribed') AS unsubscribed, SUM(newsletter = 1 AND status = 'subscribed') AS newsletter FROM $t" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array(
			'all'          => (int) $row->all_count,
			'subscribed'   => (int) $row->subscribed,
			'unsubscribed' => (int) $row->unsubscribed,
			'newsletter'   => (int) $row->newsletter,
		);
	}

	/**
	 * The page behind every unsubscribe link: confirm, and offer to undo.
	 */
	public static function unsubscribe_page() {
		if ( empty( $_GET['bde_unsub'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$contact = self::get( absint( $_GET['bde_unsub'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$key     = isset( $_GET['k'] ) ? sanitize_text_field( wp_unslash( $_GET['k'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$valid   = $contact && $contact->token && hash_equals( $contact->token, $key );
		$method  = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';

		$action = '';
		if ( 'POST' === $method ) {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- the personal key is the check.
			$action = isset( $_POST['bde_resub'] ) ? 'resub' : ( isset( $_POST['bde_unsub_confirm'] ) ? 'unsub' : 'one-click' );
			// phpcs:enable
		}

		// One-click unsubscribe from the mail app (RFC 8058): a POST, no page needed.
		if ( 'one-click' === $action ) {
			if ( $valid ) {
				self::set_status( $contact->id, 'unsubscribed' );
			}
			status_header( $valid ? 200 : 404 );
			exit;
		}

		$state = 'invalid';
		if ( $valid ) {
			if ( 'resub' === $action ) {
				self::set_status( $contact->id, 'subscribed' );
				$state = 'resubscribed';
			} elseif ( 'unsub' === $action ) {
				self::set_status( $contact->id, 'unsubscribed' );
				$state = 'unsubscribed';
			} else {
				// Opening the link only asks: link scanners in mail systems must not unsubscribe people.
				$state = 'subscribed' === $contact->status ? 'confirm' : 'unsubscribed';
			}
		}
		nocache_headers();
		status_header( $valid ? 200 : 404 );
		self::render_unsubscribe( $state, $contact );
		exit;
	}

	private static function render_unsubscribe( $state, $contact ) {
		$logo     = (int) get_theme_mod( 'custom_logo' );
		$logo_url = $logo ? wp_get_attachment_image_url( $logo, 'medium' ) : '';
		$copy     = array(
			'confirm'      => array( __( 'Unsubscribe?', 'bd-events' ), __( 'You’ll stop receiving event updates and newsletters from us. Confirmation emails for events you register for will still arrive.', 'bd-events' ) ),
			'unsubscribed' => array( __( 'You’re unsubscribed', 'bd-events' ), __( 'You won’t receive event updates or newsletters from us any more. You’ll still get confirmation emails for events you register for.', 'bd-events' ) ),
			'resubscribed' => array( __( 'Welcome back', 'bd-events' ), __( 'You’re subscribed again and will hear about new events and updates.', 'bd-events' ) ),
			'invalid'      => array( __( 'This link has expired', 'bd-events' ), __( 'We couldn’t find your subscription. If you keep receiving emails you don’t want, reply to one of them and we’ll remove you.', 'bd-events' ) ),
		);
		list( $title, $text ) = $copy[ $state ];
		?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( $title . ' · ' . get_bloginfo( 'name' ) ); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@400..800&family=Big+Shoulders:opsz,wght@10..72,800..900&display=swap">
<style>
	*{box-sizing:border-box}
	body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:radial-gradient(80% 60% at 50% 0%,#fdeef0,#f4f0e8 60%);font-family:Archivo,-apple-system,"Segoe UI",sans-serif;color:#0b0d12}
	.card{width:100%;max-width:480px;padding:40px 36px;border-radius:28px;background:#fff;box-shadow:0 0 0 1px #e6dfd2,0 40px 80px -50px rgba(11,13,18,.6);text-align:center;animation:rise .6s cubic-bezier(.2,.7,.2,1)}
	@keyframes rise{from{opacity:0;transform:translateY(16px)}}
	.logo{display:inline-block;margin-bottom:26px;padding:10px 16px;border-radius:12px;background:#0b0d12}
	.logo img{display:block;height:30px;width:auto}
	.mark{display:grid;place-items:center;width:64px;height:64px;margin:0 auto 18px;border-radius:50%;background:<?php echo in_array( $state, array( 'invalid', 'confirm' ), true ) ? '#f1ece2' : '#c8102e'; ?>;color:<?php echo in_array( $state, array( 'invalid', 'confirm' ), true ) ? '#646a77' : '#fff'; ?>}
	h1{margin:0 0 10px;font-family:"Big Shoulders",Impact,sans-serif;font-size:40px;font-weight:900;line-height:.95;text-transform:uppercase}
	p{margin:0 auto;max-width:36ch;color:#646a77;font-size:16px;line-height:1.6}
	.email{margin-top:12px;font-weight:700;color:#0b0d12}
	.actions{display:flex;flex-wrap:wrap;justify-content:center;gap:10px;margin-top:28px}
	.btn{display:inline-flex;align-items:center;height:46px;padding:0 22px;border:1.5px solid #e6dfd2;border-radius:999px;background:#fff;color:#0b0d12;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}
	.btn:hover{border-color:#0b0d12}
	.btn--dark{border-color:#0b0d12;background:#0b0d12;color:#fff}
	.btn--dark:hover{background:#c8102e;border-color:#c8102e}
</style>
</head>
<body>
	<main class="card">
		<?php if ( $logo_url ) : ?>
			<span class="logo"><img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></span>
		<?php endif; ?>
		<div class="mark" aria-hidden="true">
			<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?php echo 'resubscribed' === $state ? '<path d="M5 12.5l4.5 4.5L19 7.5"/>' : '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>'; ?></svg>
		</div>
		<h1><?php echo esc_html( $title ); ?></h1>
		<p><?php echo esc_html( $text ); ?></p>
		<?php if ( 'invalid' !== $state ) : ?>
			<p class="email"><?php echo esc_html( $contact->email ); ?></p>
		<?php endif; ?>
		<div class="actions">
			<?php if ( 'confirm' === $state ) : ?>
				<form method="post"><input type="hidden" name="bde_unsub_confirm" value="1"><button type="submit" class="btn btn--dark"><?php esc_html_e( 'Yes, unsubscribe me', 'bd-events' ); ?></button></form>
			<?php elseif ( 'unsubscribed' === $state ) : ?>
				<form method="post"><input type="hidden" name="bde_resub" value="1"><button type="submit" class="btn"><?php esc_html_e( 'Unsubscribed by mistake? Resubscribe', 'bd-events' ); ?></button></form>
			<?php endif; ?>
			<a class="btn<?php echo 'confirm' === $state ? '' : ' btn--dark'; ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go to the website', 'bd-events' ); ?></a>
		</div>
	</main>
</body>
</html>
		<?php
	}
}
