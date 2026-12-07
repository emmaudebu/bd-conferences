<?php
/**
 * Organiser accounts: land on the front-end dashboard, stay out of wp-admin.
 */

defined( 'ABSPATH' ) || exit;

class BDE_Organisers {

	public static function init() {
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 10, 3 );
		add_action( 'admin_init', array( __CLASS__, 'keep_out_of_admin' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'admin_bar' ) );
	}

	public static function is_organiser_only( $user ) {
		return $user instanceof WP_User
			&& in_array( BDE_ROLE, (array) $user->roles, true )
			&& ! user_can( $user, 'edit_posts' );
	}

	public static function login_redirect( $redirect_to, $requested, $user ) {
		if ( self::is_organiser_only( $user ) ) {
			return bde_dashboard_url();
		}
		return $redirect_to;
	}

	public static function keep_out_of_admin() {
		global $pagenow;
		if ( wp_doing_ajax() || in_array( $pagenow, array( 'admin-post.php', 'admin-ajax.php' ), true ) ) {
			return;
		}
		if ( self::is_organiser_only( wp_get_current_user() ) ) {
			wp_safe_redirect( bde_dashboard_url() );
			exit;
		}
	}

	public static function admin_bar( $show ) {
		return self::is_organiser_only( wp_get_current_user() ) ? false : $show;
	}
}
