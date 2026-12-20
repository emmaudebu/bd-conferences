<?php
/**
 * The top of the event page while the date is still to be announced: a night stage with a
 * split-flap board that keeps searching for the date, a clock dial sweeping behind the poster,
 * and what happens next.
 *
 * @var array $args { event_id: int, cta: array, form: string }
 */

$event_id = (int) $args['event_id'];
$cta      = $args['cta'];
$form     = $args['form'];
$types    = bdc_event_types( $event_id );
$title    = get_the_title( $event_id );
$where    = bde_location( $event_id );
$notify   = absint( bdc_mod( 'newsletter_form' ) ) && shortcode_exists( 'bd_form' );

// The main button: register interest here, the ticket link, or the newsletter further down.
if ( $form ) {
	$action = array( __( 'Register your interest', 'bdconf' ), '#register', false );
} elseif ( 'external' === $cta['kind'] ) {
	$action = array( $cta['label'], $cta['url'], true );
} elseif ( $notify ) {
	$action = array( __( 'Notify me', 'bdconf' ), '#notify', false );
} else {
	$action = null;
}

// The board: each group is a row of flaps that shuffle through real values, then settle on "?".
$board = array(
	'day'   => array( __( 'Day', 'bdconf' ), 2 ),
	'month' => array( __( 'Month', 'bdconf' ), 3 ),
	'year'  => array( __( 'Year', 'bdconf' ), 4 ),
);
$months = array();
for ( $m = 1; $m <= 12; $m++ ) {
	$months[] = strtoupper( wp_date( 'M', mktime( 12, 0, 0, $m, 1 ) ) );
}
$year = (int) wp_date( 'Y' );

// Stars: left %, top %, size px, twinkle delay seconds.
$stars = array(
	array( 4, 12, 2, 0 ), array( 11, 34, 1, 1.4 ), array( 18, 8, 2, 2.6 ), array( 26, 22, 1, 0.8 ), array( 33, 6, 1, 3.1 ),
	array( 41, 30, 2, 1.9 ), array( 49, 14, 1, 0.3 ), array( 57, 4, 2, 2.2 ), array( 64, 26, 1, 3.6 ), array( 72, 10, 2, 1.1 ),
	array( 79, 36, 1, 2.8 ), array( 86, 18, 2, 0.6 ), array( 93, 7, 1, 3.3 ), array( 97, 28, 2, 1.6 ), array( 8, 52, 1, 2.4 ),
	array( 22, 60, 2, 0.9 ), array( 38, 48, 1, 3.8 ), array( 88, 56, 1, 1.3 ),
);
?>
<header class="soon" aria-labelledby="soon-title">
	<div class="soon__sky" aria-hidden="true">
		<i class="soon__orb soon__orb--a"></i>
		<i class="soon__orb soon__orb--b"></i>
		<div class="soon__stars">
			<?php foreach ( $stars as $s ) : ?>
				<i style="left:<?php echo (float) $s[0]; ?>%;top:<?php echo (float) $s[1]; ?>%;width:<?php echo (int) $s[2]; ?>px;height:<?php echo (int) $s[2]; ?>px;animation-delay:<?php echo (float) $s[3]; ?>s"></i>
			<?php endforeach; ?>
		</div>
		<div class="soon__floor"></div>
	</div>

	<div class="container soon__inner">
		<nav class="crumbs soon__crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'bdconf' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'bdconf' ); ?></a>
			<span>/</span>
			<a href="<?php echo esc_url( get_post_type_archive_link( 'bd_event' ) ); ?>"><?php esc_html_e( 'Events', 'bdconf' ); ?></a>
		</nav>

		<div class="soon__grid">
			<div class="soon__copy">
				<div class="soon__tags">
					<span class="soon__status"><i aria-hidden="true"></i><?php esc_html_e( 'Date coming soon', 'bdconf' ); ?></span>
					<?php foreach ( $types as $type ) : ?>
						<a class="tag" href="<?php echo esc_url( get_term_link( $type ) ); ?>"><?php echo esc_html( $type->name ); ?></a>
					<?php endforeach; ?>
				</div>
				<p class="soon__kicker"><?php esc_html_e( 'Something big is coming', 'bdconf' ); ?></p>
				<?php
				$title_words = preg_split( '/\s+/u', trim( wp_strip_all_tags( html_entity_decode( $title, ENT_QUOTES ) ) ) );
				$title_chars = max( 6, max( array_map( 'mb_strlen', $title_words ? $title_words : array( '' ) ) ) );
				?>
				<h1 class="soon__title" id="soon-title" style="--title-chars: <?php echo (int) $title_chars; ?>"><?php echo esc_html( $title ); ?></h1>
				<p class="soon__lead">
					<?php
					echo esc_html(
						has_excerpt( $event_id )
							? get_the_excerpt( $event_id )
							: __( 'We’re putting the finishing touches on this one. The date will be announced here first, so stay close.', 'bdconf' )
					);
					?>
				</p>

				<div class="flapboard" data-flapboard data-months="<?php echo esc_attr( implode( ',', $months ) ); ?>" data-year="<?php echo (int) $year; ?>" role="img" aria-label="<?php esc_attr_e( 'Date to be announced', 'bdconf' ); ?>">
					<?php foreach ( $board as $key => $group ) : ?>
						<div class="flapboard__group" data-flap-group="<?php echo esc_attr( $key ); ?>">
							<span class="flapboard__label"><?php echo esc_html( $group[0] ); ?></span>
							<span class="flapboard__flaps">
								<?php for ( $i = 0; $i < $group[1]; $i++ ) : ?>
									<?php $char = 'year' === $key && $i < 2 ? substr( (string) $year, $i, 1 ) : '?'; ?>
									<span class="flap" data-rest="<?php echo esc_attr( $char ); ?>"><span class="flap__c"><?php echo esc_html( $char ); ?></span></span>
								<?php endfor; ?>
							</span>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="soon__actions">
					<?php if ( $action ) : ?>
						<a class="btn btn--accent" href="<?php echo esc_url( $action[1] ); ?>"<?php echo $action[2] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $action[0] ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
					<button type="button" class="btn btn--ghost" data-copy="<?php echo esc_url( get_permalink( $event_id ) ); ?>"><?php esc_html_e( 'Copy link', 'bdconf' ); ?></button>
				</div>

				<?php if ( $where ) : ?>
					<p class="soon__where"><?php echo bdc_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $where ); ?></p>
				<?php endif; ?>
			</div>

			<div class="soon__visual" aria-hidden="true">
				<svg class="soon__dial" viewBox="0 0 200 200">
					<?php for ( $t = 0; $t < 60; $t++ ) : ?>
						<line x1="100" y1="<?php echo 0 === $t % 5 ? 6 : 9; ?>" x2="100" y2="15" transform="rotate(<?php echo (int) ( $t * 6 ); ?> 100 100)"<?php echo 0 === $t % 5 ? ' class="is-hour"' : ''; ?>/>
					<?php endfor; ?>
				</svg>
				<span class="soon__sweep"></span>
				<span class="soon__ring soon__ring--a"><i></i></span>
				<span class="soon__ring soon__ring--b"><i></i></span>
				<figure class="soon__poster<?php echo has_post_thumbnail( $event_id ) ? '' : ' soon__poster--made'; ?>">
					<?php echo bdc_event_image( $event_id, 'large', array( 'fetchpriority' => 'high', 'alt' => '' ), 'poster' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
					<span class="soon__ribbon"><?php esc_html_e( 'Soon', 'bdconf' ); ?></span>
				</figure>
			</div>
		</div>

		<ol class="soon__steps">
			<li class="is-done">
				<span class="soon__step-n">1</span>
				<strong><?php esc_html_e( 'Event announced', 'bdconf' ); ?></strong>
				<span><?php esc_html_e( 'You’re looking at it.', 'bdconf' ); ?></span>
			</li>
			<li class="is-now">
				<span class="soon__step-n">2</span>
				<strong><?php esc_html_e( 'Locking in the date', 'bdconf' ); ?></strong>
				<span><?php esc_html_e( 'Our team is on it right now.', 'bdconf' ); ?></span>
				<i class="soon__bar"></i>
			</li>
			<li>
				<span class="soon__step-n">3</span>
				<strong><?php esc_html_e( 'You hear first', 'bdconf' ); ?></strong>
				<span><?php $form ? esc_html_e( 'Registered? We’ll email you the date.', 'bdconf' ) : esc_html_e( 'The date goes up on this page.', 'bdconf' ); ?></span>
			</li>
		</ol>
	</div>
</header>
