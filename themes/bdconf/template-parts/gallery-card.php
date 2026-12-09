<?php
/**
 * Gallery card: the cover, which cycles through a few of the photos on hover.
 *
 * @var array $args { gallery_id: int, lazy?: bool }
 */

$gallery_id = (int) $args['gallery_id'];
$info       = bde_gallery_info( $gallery_id );
$lazy       = ! isset( $args['lazy'] ) || $args['lazy'];
// A few other photos to flick through on hover.
$preview    = array();
foreach ( array_slice( array_diff( $info['photos'], array( $info['cover'] ) ), 0, 4 ) as $photo ) {
	$preview[] = wp_get_attachment_image_url( $photo, 'medium_large' );
}
$types = implode( ' ', wp_list_pluck( $info['types'], 'slug' ) );
?>
<article class="gcard" data-year="<?php echo esc_attr( $info['year'] ); ?>" data-types="<?php echo esc_attr( $types ); ?>"<?php echo $preview ? ' data-preview="' . esc_attr( wp_json_encode( array_values( array_filter( $preview ) ) ) ) . '"' : ''; ?>>
	<div class="gcard__media">
		<?php
		if ( $info['cover'] ) {
			echo wp_get_attachment_image(
				$info['cover'],
				'medium_large',
				false,
				array(
					'alt'     => '',
					'loading' => $lazy ? 'lazy' : 'eager',
					'sizes'   => '(max-width: 640px) 100vw, (max-width: 1100px) 50vw, 560px',
				)
			);
		}
		?>
	</div>
	<span class="gcard__count">
		<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="15" rx="2.5"/><circle cx="12" cy="12.5" r="3.5"/><path d="M8 5l1.5-2h5L16 5"/></svg>
		<?php echo esc_html( sprintf( /* translators: %s: number of photos */ _n( '%s photo', '%s photos', $info['count'], 'bdconf' ), number_format_i18n( $info['count'] ) ) ); ?>
	</span>
	<div class="gcard__body">
		<?php if ( $info['date_label'] || $info['location'] ) : ?>
			<p class="gcard__meta"><?php echo esc_html( implode( ' · ', array_filter( array( $info['date_label'], $info['location'] ) ) ) ); ?></p>
		<?php endif; ?>
		<h3 class="gcard__title"><a href="<?php echo esc_url( get_permalink( $gallery_id ) ); ?>"><?php echo esc_html( get_the_title( $gallery_id ) ); ?></a></h3>
		<span class="gcard__go" aria-hidden="true"><?php esc_html_e( 'View photos', 'bdconf' ); ?> <?php echo bdc_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
	</div>
</article>
