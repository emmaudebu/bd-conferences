<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'bdconf' ); ?></a>

<header class="site-header" data-header>
	<div class="container site-header__inner">
		<div class="site-header__brand"><?php bdc_logo(); ?></div>

		<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-nav-toggle>
			<span class="nav-toggle__open"><?php echo bdc_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span class="nav-toggle__close"><?php echo bdc_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'bdconf' ); ?></span>
		</button>

		<nav class="site-nav" id="site-nav" aria-label="<?php esc_attr_e( 'Main', 'bdconf' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'menu',
					'depth'          => 2,
					'fallback_cb'    => 'bdc_menu_fallback',
				)
			);
			?>
			<div class="site-nav__actions">
				<?php
				// Signed-in people (organisers, staff) get a menu to their dashboard and to log out.
				if ( is_user_logged_in() && function_exists( 'bde_dashboard_url' ) ) :
					$account  = wp_get_current_user();
					$name     = $account->first_name ? $account->first_name : $account->display_name;
					$name     = is_email( $name ) ? $account->user_login : $name;
					$words    = preg_split( '/\s+/u', trim( $account->first_name . ' ' . $account->last_name ) ) ?: array();
					$words    = array_filter( $words ) ? $words : array( $name );
					$initials = mb_strtoupper( mb_substr( reset( $words ), 0, 1 ) . ( count( $words ) > 1 ? mb_substr( end( $words ), 0, 1 ) : '' ) );
					$role     = current_user_can( 'manage_options' ) ? __( 'Administrator', 'bdconf' ) : ( current_user_can( 'edit_posts' ) ? __( 'Events team', 'bdconf' ) : __( 'Organiser', 'bdconf' ) );
					?>
					<details class="account" data-account>
						<summary class="account__toggle">
							<span class="account__avatar" aria-hidden="true"><?php echo esc_html( $initials ); ?></span>
							<span class="account__name"><?php echo esc_html( $name ); ?></span>
							<svg class="account__caret" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
						</summary>
						<div class="account__menu">
							<div class="account__who">
								<span class="account__avatar account__avatar--lg" aria-hidden="true"><?php echo esc_html( $initials ); ?></span>
								<span><strong><?php echo esc_html( $account->display_name ); ?></strong><small><?php echo esc_html( $role ); ?></small></span>
							</div>
							<a class="account__link" href="<?php echo esc_url( bde_dashboard_url() ); ?>">
								<?php echo bdc_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php esc_html_e( 'My dashboard', 'bdconf' ); ?>
							</a>
							<?php if ( current_user_can( 'edit_posts' ) ) : ?>
								<a class="account__link" href="<?php echo esc_url( admin_url() ); ?>">
									<svg class="icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
									<?php esc_html_e( 'WordPress admin', 'bdconf' ); ?>
								</a>
							<?php endif; ?>
							<a class="account__link account__link--out" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">
								<svg class="icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l-5-5 5-5M5 12h11"/></svg>
								<?php esc_html_e( 'Log out', 'bdconf' ); ?>
							</a>
						</div>
					</details>
				<?php endif; ?>
				<?php if ( bdc_events_active() ) : ?>
					<a class="btn btn--accent btn--sm" href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'Upcoming events', 'bdconf' ); ?></a>
				<?php endif; ?>
			</div>
		</nav>
	</div>
</header>

<main id="main" class="site-main">
