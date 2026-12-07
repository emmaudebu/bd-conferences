</main>

<footer class="site-footer">
	<div class="container site-footer__grid">
		<div class="site-footer__brand">
			<?php bdc_logo(); ?>
			<p><?php echo esc_html( get_bloginfo( 'description' ) ); ?></p>
			<?php bdc_social_links(); ?>
		</div>

		<div>
			<h2 class="site-footer__title"><?php esc_html_e( 'Explore', 'bdconf' ); ?></h2>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'footer',
					'container'      => false,
					'menu_class'     => 'footer-menu',
					'depth'          => 1,
					'fallback_cb'    => 'bdc_menu_fallback',
				)
			);
			?>
		</div>

		<div>
			<h2 class="site-footer__title"><?php esc_html_e( 'Events', 'bdconf' ); ?></h2>
			<ul class="footer-menu">
				<?php if ( bdc_events_active() ) : ?>
					<li><a href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'Upcoming events', 'bdconf' ); ?></a></li>
					<li><a href="<?php echo esc_url( add_query_arg( 'when', 'past', get_post_type_archive_link( 'bd_event' ) ) ); ?>"><?php esc_html_e( 'Past events', 'bdconf' ); ?></a></li>
					<li><a href="<?php echo esc_url( bde_dashboard_url() ); ?>"><?php esc_html_e( 'Organiser login', 'bdconf' ); ?></a></li>
				<?php endif; ?>
				<li><a href="<?php echo esc_url( bdc_mod( 'partner_url' ) ); ?>"><?php esc_html_e( 'Partner with us', 'bdconf' ); ?></a></li>
			</ul>
		</div>

		<div>
			<h2 class="site-footer__title"><?php esc_html_e( 'Contact', 'bdconf' ); ?></h2>
			<ul class="footer-contact">
				<?php if ( bdc_mod( 'email' ) ) : ?>
					<li><?php echo bdc_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><a href="mailto:<?php echo esc_attr( antispambot( bdc_mod( 'email' ) ) ); ?>"><?php echo esc_html( antispambot( bdc_mod( 'email' ) ) ); ?></a></li>
				<?php endif; ?>
				<?php if ( bdc_mod( 'phone' ) ) : ?>
					<li><?php echo bdc_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', bdc_mod( 'phone' ) ) ); ?>"><?php echo esc_html( bdc_mod( 'phone' ) ); ?></a></li>
				<?php endif; ?>
				<?php if ( bdc_mod( 'address' ) ) : ?>
					<li><?php echo bdc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo nl2br( esc_html( bdc_mod( 'address' ) ) ); ?></span></li>
				<?php endif; ?>
			</ul>
		</div>
	</div>

	<div class="container site-footer__bottom">
		<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php esc_html_e( 'A BusinessDay Media company.', 'bdconf' ); ?></p>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
