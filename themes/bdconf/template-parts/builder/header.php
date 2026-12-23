<?php
/**
 * Built page: the header. Dark band, a full photo, a photo beside the words, or none.
 *
 * @var array $args { header: array }
 */

$h       = $args['header'];
$draft   = BDC_Page_Builder::$draft;
$editing = bdc_pb_editing();
$parent  = wp_get_post_parent_id( get_the_ID() );
$title   = $h['title'] ? $h['title'] : ( $draft && '' !== $draft['title'] ? $draft['title'] : get_the_title() );
$text    = $h['text'] ? $h['text'] : ( $draft ? $draft['excerpt'] : ( has_excerpt() ? get_the_excerpt() : '' ) );
$image   = $h['image'] ? (int) $h['image'] : ( $draft ? $draft['image'] : (int) get_post_thumbnail_id() );
$kicker  = $h['kicker'] ? $h['kicker'] : ( $parent ? '' : get_bloginfo( 'name' ) );
$style   = $h['style'];
$hook    = $editing ? ' data-pb-section="header"' : '';

if ( 'none' === $style ) {
	if ( $editing ) {
		printf( '<div class="pbx-noheader" id="pb-header"%1$s><h1 class="screen-reader-text">%2$s</h1><p>%3$s</p></div>', $hook, esc_html( $title ), esc_html__( 'No header. Click here and pick a look to add one.', 'bdconf' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		printf( '<h1 class="screen-reader-text" id="pb-header">%s</h1>', esc_html( $title ) );
	}
	return;
}
if ( 'photo' === $style && ! $image ) {
	$style = 'dark';
}
$light   = 'split' === $style ? '' : 'kicker--light ';
$buttons = bdc_pb_button( $h, 'btn1' ) . bdc_pb_button( $h, 'btn2', 'split' === $style ? 'btn btn--ghost' : 'btn btn--light' );
?>
<header class="page-hero pb-hero pb-hero--<?php echo esc_attr( $style ); ?><?php echo 'photo' === $style ? ' page-hero--image' : ''; ?>" id="pb-header"<?php echo $hook; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( 'photo' === $style ) : ?>
		<div class="page-hero__bg"><?php echo wp_get_attachment_image( $image, 'bdc-wide', false, array( 'alt' => '', 'fetchpriority' => 'high', 'sizes' => '100vw' ) ); ?></div>
	<?php endif; ?>
	<div class="container pb-hero__inner">
		<div class="pb-hero__copy">
			<?php if ( $parent ) : ?>
				<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'bdconf' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'bdconf' ); ?></a>
					<span>/</span>
					<a href="<?php echo esc_url( get_permalink( $parent ) ); ?>"><?php echo esc_html( get_the_title( $parent ) ); ?></a>
				</nav>
			<?php endif; ?>
			<?php
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in bdc_pb_text().
			echo bdc_pb_text( 'kicker', $kicker, 'p', 'kicker ' . $light . 'page-hero__kicker', 'text', __( 'Small label', 'bdconf' ) );
			echo bdc_pb_text( 'title', $title, 'h1', 'page-hero__title', 'text', __( 'Headline', 'bdconf' ) );
			echo bdc_pb_text( 'text', $text, 'p', 'page-hero__lead', 'textarea', __( 'A sentence or two about the page', 'bdconf' ) );
			// phpcs:enable
			?>
			<?php if ( $buttons ) : ?>
				<div class="pb-buttons"><?php echo $buttons; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in bdc_pb_button(). ?></div>
			<?php endif; ?>
		</div>
		<?php if ( 'split' === $style ) : ?>
			<figure class="pb-hero__photo<?php echo $image ? '' : ' pb-hero__photo--empty'; ?>"<?php echo bdc_pb_image_hook( 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
				<?php echo $image ? wp_get_attachment_image( $image, 'large', false, array( 'alt' => '', 'fetchpriority' => 'high' ) ) : ''; ?>
			</figure>
		<?php endif; ?>
	</div>
</header>
