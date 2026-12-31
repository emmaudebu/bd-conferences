<?php
/**
 * Cloudflare Turnstile: a free, mostly invisible "are you human?" check on every website form
 * and, optionally, on the WordPress and organiser logins.
 *
 * Nothing is checked until the keys have passed the test on Forms → Spam protection, so a wrong
 * key can never block registrations or lock anyone out. If Cloudflare can't be reached, forms
 * and logins carry on (the other spam checks still run). In an emergency, add
 * define( 'BDE_TURNSTILE_OFF', true ); to wp-config.php.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Turnstile {

	const OPTION = 'bde_turnstile';
	const SCRIPT = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
	const VERIFY = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_bde_turnstile_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_bde_turnstile_test', array( __CLASS__, 'test' ) );

		// Logins: wp-login.php and the organiser dashboard's sign-in form.
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'login_script' ) );
		add_action( 'login_form', array( __CLASS__, 'login_widget' ) );
		add_filter( 'login_form_middle', array( __CLASS__, 'login_widget_html' ) );
		add_filter( 'authenticate', array( __CLASS__, 'check_login' ), 30, 1 );
	}

	/**
	 * @return array{site_key:string, secret:string, verified:string, forms:bool, login:bool}
	 */
	public static function settings() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args(
			is_array( $saved ) ? $saved : array(),
			array(
				'site_key' => '',
				'secret'   => '',
				'verified' => '',
				'forms'    => true,
				'login'    => false,
			)
		);
	}

	/** Fingerprint of the current keys; a successful test stores it, so changing a key needs a new test. */
	private static function fingerprint( array $s ) {
		return $s['site_key'] && $s['secret'] ? substr( hash_hmac( 'sha256', $s['site_key'] . '|' . $s['secret'], wp_salt( 'auth' ) ), 0, 20 ) : '';
	}

	public static function ready() {
		if ( defined( 'BDE_TURNSTILE_OFF' ) && BDE_TURNSTILE_OFF ) {
			return false;
		}
		$s = self::settings();
		return '' !== self::fingerprint( $s ) && hash_equals( self::fingerprint( $s ), (string) $s['verified'] );
	}

	public static function on_forms() {
		return self::ready() && self::settings()['forms'];
	}

	public static function on_login() {
		return self::ready() && self::settings()['login'];
	}

	/* ---- The widget ------------------------------------------------------- */

	public static function enqueue() {
		wp_enqueue_script( 'cf-turnstile', self::SCRIPT, array(), null, array( 'strategy' => 'defer' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Cloudflare serves the current version.
	}

	/**
	 * The widget for a website form. Always shown so visitors can see the form is protected; in "Managed" mode it ticks itself for most people.
	 */
	public static function widget( $action = 'form' ) {
		self::enqueue();
		return sprintf(
			'<div class="bdf-turnstile cf-turnstile" data-sitekey="%1$s" data-action="%2$s" data-size="flexible" data-theme="light" data-appearance="always" data-response-field-name="bdf_turnstile"></div>',
			esc_attr( self::settings()['site_key'] ),
			esc_attr( $action )
		);
	}

	/**
	 * Ask Cloudflare whether a token is genuine.
	 *
	 * @return true|string True when it passes, otherwise a reason.
	 */
	public static function verify( $token, $secret = null ) {
		$token = trim( (string) $token );
		if ( '' === $token ) {
			return 'missing';
		}
		$response = wp_remote_post(
			self::VERIFY,
			array(
				'timeout' => 8,
				'body'    => array(
					'secret'   => null === $secret ? self::settings()['secret'] : $secret,
					'response' => $token,
					'remoteip' => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
				),
			)
		);
		$body = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || ! isset( $body['success'] ) ) {
			// No answer from Cloudflare (network trouble or an outage on their side):
			// let it through rather than block real people. A "no" from Cloudflare always counts.
			return true;
		}
		if ( $body['success'] ) {
			return true;
		}
		return ! empty( $body['error-codes'] ) ? implode( ',', (array) $body['error-codes'] ) : 'failed';
	}

	/**
	 * For BDE_Forms::handle(): an error message, or '' when the visitor passed (or Turnstile is off).
	 */
	public static function check_form( array $post ) {
		if ( ! self::on_forms() ) {
			return '';
		}
		$result = self::verify( isset( $post['bdf_turnstile'] ) ? $post['bdf_turnstile'] : '' );
		if ( true === $result ) {
			return '';
		}
		return 'missing' === $result
			? __( 'Please wait a moment while we check you’re not a robot, then send the form again.', 'bd-events' )
			: __( 'We couldn’t confirm you’re not a robot. Please reload the page and try again.', 'bd-events' );
	}

	/* ---- Logins ----------------------------------------------------------- */

	public static function login_script() {
		if ( self::on_login() ) {
			self::enqueue();
		}
	}

	public static function login_widget() {
		if ( self::on_login() ) {
			echo self::login_widget_html( '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in widget().
		}
	}

	public static function login_widget_html( $html ) {
		if ( ! self::on_login() ) {
			return $html;
		}
		self::enqueue();
		return $html . sprintf(
			'<div class="cf-turnstile" data-sitekey="%s" data-action="login" data-size="flexible" style="margin:0 0 16px"></div>',
			esc_attr( self::settings()['site_key'] )
		);
	}

	/**
	 * Refuse the password check without a passing Turnstile token. Only for the login forms
	 * (a POST with "log"); app passwords, XML-RPC and REST logins aren't touched.
	 */
	public static function check_login( $user ) {
		if ( ! self::on_login() || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $user;
		}
		if ( empty( $_POST['log'] ) || is_wp_error( $user ) && 'empty_username' === $user->get_error_code() ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- login form.
			return $user;
		}
		$token = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- login form.
		if ( true !== self::verify( $token ) ) {
			return new WP_Error( 'bde_turnstile', __( '<strong>Error:</strong> Please complete the “I’m human” check and sign in again.', 'bd-events' ) );
		}
		return $user;
	}

	/* ---- Forms → Spam protection ------------------------------------------ */

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . BDE_Forms::POST_TYPE, __( 'Spam protection', 'bd-events' ), __( 'Spam protection', 'bd-events' ), 'manage_options', 'bde-turnstile', array( __CLASS__, 'page' ) );
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s      = self::settings();
		$ready  = self::ready();
		$keys   = $s['site_key'] && $s['secret'];
		$notice = isset( $_GET['bde_ts'] ) ? sanitize_key( $_GET['bde_ts'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$texts  = array(
			'saved'      => array( 'success', __( 'Keys saved. Now run the test below to switch protection on.', 'bd-events' ) ),
			'settings'   => array( 'success', __( 'Settings saved.', 'bd-events' ) ),
			'bad-secret' => array( 'error', __( 'Cloudflare says the secret key is wrong. Copy it again from your Turnstile widget settings.', 'bd-events' ) ),
			'passed'     => array( 'success', __( 'Test passed. Turnstile is now protecting your forms.', 'bd-events' ) ),
			'failed'     => array( 'error', __( 'The test didn’t pass. Check that the site key and secret key belong to the same widget, and that this domain is listed on it in Cloudflare.', 'bd-events' ) ),
		);
		if ( $keys ) {
			self::enqueue();
		}
		?>
		<div class="wrap bde-ts">
			<h1><?php esc_html_e( 'Spam protection', 'bd-events' ); ?></h1>
			<p class="bde-ts__lead"><?php esc_html_e( 'Every form already has a hidden trap field, a timer and a rate limit. Cloudflare Turnstile adds a free, mostly invisible human check on top, so real people rarely see a puzzle and bots are turned away.', 'bd-events' ); ?></p>

			<?php if ( isset( $texts[ $notice ] ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( $texts[ $notice ][0] ); ?> is-dismissible"><p><?php echo esc_html( $texts[ $notice ][1] ); ?></p></div>
			<?php endif; ?>

			<p class="bde-ts__status bde-ts__status--<?php echo $ready ? 'on' : ( $keys ? 'test' : 'off' ); ?>">
				<span aria-hidden="true"></span>
				<?php
				if ( defined( 'BDE_TURNSTILE_OFF' ) && BDE_TURNSTILE_OFF ) {
					esc_html_e( 'Switched off in wp-config.php (BDE_TURNSTILE_OFF).', 'bd-events' );
				} elseif ( $ready ) {
					esc_html_e( 'On: Turnstile is checking submissions.', 'bd-events' );
				} elseif ( $keys ) {
					esc_html_e( 'Keys saved but not tested yet, so nothing is being checked. Run the test below.', 'bd-events' );
				} else {
					esc_html_e( 'Off: add your Turnstile keys to switch it on.', 'bd-events' );
				}
				?>
			</p>

			<div class="bde-ts__grid">
				<form class="bde-ts__card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<h2><span>1</span><?php esc_html_e( 'Your Turnstile keys', 'bd-events' ); ?></h2>
					<ol class="bde-ts__steps">
						<li><?php echo wp_kses_post( __( 'Sign in at <a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener">dash.cloudflare.com</a> (a free account is enough) and open <strong>Turnstile</strong>.', 'bd-events' ) ); ?></li>
						<li><?php echo wp_kses_post( sprintf( /* translators: %s: site domain */ __( '<strong>Add widget</strong>, name it, add the domain <code>%s</code>, and choose <strong>Managed</strong>.', 'bd-events' ), esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) ) ); ?></li>
						<li><?php esc_html_e( 'Copy the Site key and Secret key into the boxes below.', 'bd-events' ); ?></li>
					</ol>
					<input type="hidden" name="action" value="bde_turnstile_save">
					<?php wp_nonce_field( 'bde_turnstile_save' ); ?>
					<label><span><?php esc_html_e( 'Site key', 'bd-events' ); ?></span>
						<input type="text" name="site_key" value="<?php echo esc_attr( $s['site_key'] ); ?>" autocomplete="off" spellcheck="false" placeholder="0x4AAAAAAA…">
					</label>
					<label><span><?php esc_html_e( 'Secret key', 'bd-events' ); ?></span>
						<input type="password" name="secret" value="" autocomplete="new-password" placeholder="<?php echo esc_attr( $s['secret'] ? __( 'Saved. Leave empty to keep it.', 'bd-events' ) : '0x4AAAAAAA…' ); ?>">
					</label>
					<fieldset>
						<legend><?php esc_html_e( 'Protect', 'bd-events' ); ?></legend>
						<label class="bde-ts__check"><input type="checkbox" name="forms" value="1" <?php checked( $s['forms'] ); ?>> <?php esc_html_e( 'All website forms: event registration, contact, newsletter', 'bd-events' ); ?></label>
						<label class="bde-ts__check"><input type="checkbox" name="login" value="1" <?php checked( $s['login'] ); ?>> <?php esc_html_e( 'Logins: the WordPress login and the organiser dashboard sign-in', 'bd-events' ); ?></label>
					</fieldset>
					<p class="bde-ts__actions">
						<button class="button button-primary"><?php esc_html_e( 'Save', 'bd-events' ); ?></button>
						<?php if ( $keys ) : ?>
							<button class="button-link bde-ts__remove" name="remove" value="1" onclick="return confirm('<?php echo esc_js( __( 'Remove the keys and switch Turnstile off?', 'bd-events' ) ); ?>')"><?php esc_html_e( 'Remove keys', 'bd-events' ); ?></button>
						<?php endif; ?>
					</p>
				</form>

				<form class="bde-ts__card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<h2><span>2</span><?php esc_html_e( 'Test it', 'bd-events' ); ?></h2>
					<?php if ( $keys ) : ?>
						<p><?php esc_html_e( 'Complete the check below (it may tick itself), then press Run test. Protection switches on only after this passes, so a wrong key can never block your forms or lock you out.', 'bd-events' ); ?></p>
						<input type="hidden" name="action" value="bde_turnstile_test">
						<?php wp_nonce_field( 'bde_turnstile_test' ); ?>
						<div class="cf-turnstile" data-sitekey="<?php echo esc_attr( $s['site_key'] ); ?>" data-action="test" data-size="flexible"></div>
						<p class="bde-ts__actions"><button class="button button-primary"><?php esc_html_e( 'Run test', 'bd-events' ); ?></button></p>
						<?php if ( $ready ) : ?>
							<p class="bde-ts__ok"><?php esc_html_e( 'These keys passed the test.', 'bd-events' ); ?></p>
						<?php endif; ?>
					<?php else : ?>
						<p><?php esc_html_e( 'Save your keys first.', 'bd-events' ); ?></p>
					<?php endif; ?>
					<p class="bde-ts__help"><?php echo wp_kses_post( __( 'Locked out after a bad change? Add <code>define( \'BDE_TURNSTILE_OFF\', true );</code> to wp-config.php to switch Turnstile off everywhere.', 'bd-events' ) ); ?></p>
				</form>
			</div>
		</div>
		<style>
			.bde-ts{max-width:1080px}
			.bde-ts__lead{max-width:62em;font-size:14px;color:#50575e}
			.bde-ts__status{display:flex;align-items:center;gap:10px;margin:18px 0;padding:12px 16px;border-radius:12px;background:#fff;box-shadow:0 0 0 1px #e4ddd0;font-weight:600}
			.bde-ts__status span{width:10px;height:10px;border-radius:50%;background:#a7aaad}
			.bde-ts__status--on span{background:#13795b;box-shadow:0 0 0 4px rgba(19,121,91,.18)}
			.bde-ts__status--test span{background:#dba617;box-shadow:0 0 0 4px rgba(219,166,23,.2)}
			.bde-ts__grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;align-items:start}
			.bde-ts__card{display:grid;gap:12px;padding:22px;border-radius:16px;background:#fff;box-shadow:0 0 0 1px #e4ddd0}
			.bde-ts .bde-ts__card h2{display:flex;align-items:center;gap:10px;margin:0 !important;padding:0;font-size:17px}
			.bde-ts__card h2 span{display:grid;place-items:center;width:26px;height:26px;border-radius:50%;background:#c8102e;color:#fff;font-size:13px}
			.bde-ts__card label>span{display:block;margin-bottom:4px;font-weight:600}
			.bde-ts__card input[type=text],.bde-ts__card input[type=password]{width:100%;font-family:ui-monospace,Menlo,monospace}
			.bde-ts__card fieldset{display:grid;gap:6px}
			.bde-ts__card legend{margin-bottom:6px;font-weight:600}
			.bde-ts__steps{margin:0 0 0 18px;color:#50575e}
			.bde-ts__actions{display:flex;align-items:center;gap:16px;margin:0}
			.bde-ts__remove{color:#b32d2e!important}
			.bde-ts__ok{margin:0;color:#13795b;font-weight:600}
			.bde-ts__help{margin:0;color:#646970;font-size:12px}
		</style>
		<?php
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'bd-events' ) );
		}
		check_admin_referer( 'bde_turnstile_save' );
		$s    = self::settings();
		$back = admin_url( 'edit.php?post_type=' . BDE_Forms::POST_TYPE . '&page=bde-turnstile' );

		if ( ! empty( $_POST['remove'] ) ) {
			delete_option( self::OPTION );
			wp_safe_redirect( add_query_arg( 'bde_ts', 'settings', $back ) );
			exit;
		}

		$site   = isset( $_POST['site_key'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', wp_unslash( $_POST['site_key'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- whitelisted characters.
		$secret = isset( $_POST['secret'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', wp_unslash( $_POST['secret'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- whitelisted characters.
		$secret = '' !== $secret ? $secret : $s['secret'];
		$changed = $site !== $s['site_key'] || $secret !== $s['secret'];

		// A wrong secret gets "invalid-input-secret"; a right one only complains about the dummy token.
		if ( $changed && $secret ) {
			$check = self::verify( 'bde-key-check', $secret );
			if ( is_string( $check ) && false !== strpos( $check, 'invalid-input-secret' ) ) {
				wp_safe_redirect( add_query_arg( 'bde_ts', 'bad-secret', $back ) );
				exit;
			}
		}

		update_option(
			self::OPTION,
			array(
				'site_key' => $site,
				'secret'   => $secret,
				'verified' => $changed ? '' : $s['verified'],
				'forms'    => ! empty( $_POST['forms'] ),
				'login'    => ! empty( $_POST['login'] ),
			),
			false
		);
		wp_safe_redirect( add_query_arg( 'bde_ts', $changed ? 'saved' : 'settings', $back ) );
		exit;
	}

	public static function test() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'bd-events' ) );
		}
		check_admin_referer( 'bde_turnstile_test' );
		$s     = self::settings();
		$token = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : '';
		// The test must really reach Cloudflare: an unreachable server doesn't count as a pass here.
		$response = wp_remote_post(
			self::VERIFY,
			array(
				'timeout' => 8,
				'body'    => array(
					'secret'   => $s['secret'],
					'response' => $token,
				),
			)
		);
		$body   = is_wp_error( $response ) ? array() : json_decode( wp_remote_retrieve_body( $response ), true );
		$passed = ! empty( $body['success'] );
		if ( $passed ) {
			$s['verified'] = self::fingerprint( $s );
			update_option( self::OPTION, $s, false );
		}
		wp_safe_redirect( add_query_arg( 'bde_ts', $passed ? 'passed' : 'failed', admin_url( 'edit.php?post_type=' . BDE_Forms::POST_TYPE . '&page=bde-turnstile' ) ) );
		exit;
	}
}
