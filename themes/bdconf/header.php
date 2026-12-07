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
				<?php if ( function_exists( 'bde_dashboard_url' ) ) : ?>
					<a class="site-nav__login" href="<?php echo esc_url( bde_dashboard_url() ); ?>">
						<?php echo bdc_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php is_user_logged_in() ? esc_html_e( 'Dashboard', 'bdconf' ) : esc_html_e( 'Organiser login', 'bdconf' ); ?>
					</a>
				<?php endif; ?>
				<?php if ( bdc_events_active() ) : ?>
					<a class="btn btn--accent btn--sm" href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'Upcoming events', 'bdconf' ); ?></a>
				<?php endif; ?>
			</div>
		</nav>
	</div>
</header>

<main id="main" class="site-main">
