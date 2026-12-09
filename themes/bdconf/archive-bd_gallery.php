<?php
/**
 * The gallery page: every gallery, newest first, with year and event type filters.
 * Built from the Galleries menu; the title and introduction are under Galleries → Gallery page.
 */

get_header();

$settings  = BDE_Galleries::settings();
$galleries = wp_list_pluck( $GLOBALS['wp_query']->posts, 'ID' );
$photos    = 0;
$years     = array();
$types     = array();
foreach ( $galleries as $gallery_id ) {
	$info    = bde_gallery_info( $gallery_id );
	$photos += $info['count'];
	if ( $info['year'] ) {
		$years[ $info['year'] ] = true;
	}
	foreach ( $info['types'] as $type ) {
		$types[ $type->slug ] = $type->name;
	}
}
krsort( $years );
asort( $types );
$hero = $galleries ? bde_gallery_info( $galleries[0] )['cover'] : 0;
?>
<header class="page-hero page-hero--image page-hero--gallery">
	<?php if ( $hero ) : ?>
		<div class="page-hero__bg"><?php echo wp_get_attachment_image( $hero, 'bdc-wide', false, array( 'alt' => '', 'fetchpriority' => 'high' ) ); ?></div>
	<?php endif; ?>
	<div class="container">
		<p class="kicker kicker--light page-hero__kicker"><?php esc_html_e( 'In pictures', 'bdconf' ); ?></p>
		<h1 class="page-hero__title"><?php echo esc_html( $settings['title'] ); ?></h1>
		<?php if ( $settings['intro'] ) : ?>
			<p class="page-hero__lead"><?php echo esc_html( $settings['intro'] ); ?></p>
		<?php endif; ?>
		<?php if ( $galleries ) : ?>
			<p class="gallery-stats">
				<span><strong><?php echo esc_html( number_format_i18n( count( $galleries ) ) ); ?></strong> <?php echo esc_html( _n( 'gallery', 'galleries', count( $galleries ), 'bdconf' ) ); ?></span>
				<span><strong><?php echo esc_html( number_format_i18n( $photos ) ); ?></strong> <?php echo esc_html( _n( 'photo', 'photos', $photos, 'bdconf' ) ); ?></span>
			</p>
		<?php endif; ?>
	</div>
</header>

<section class="section gallery-page">
	<div class="container">
		<?php if ( $galleries ) : ?>
			<?php if ( count( $years ) > 1 || count( $types ) > 1 ) : ?>
				<div class="gfilters" data-gfilters>
					<?php if ( count( $years ) > 1 ) : ?>
						<div class="chips" role="group" aria-label="<?php esc_attr_e( 'Filter by year', 'bdconf' ); ?>" data-gfilter="year">
							<button type="button" class="chip is-active" data-value="*" aria-pressed="true"><?php esc_html_e( 'All years', 'bdconf' ); ?></button>
							<?php foreach ( array_keys( $years ) as $year ) : ?>
								<button type="button" class="chip" data-value="<?php echo esc_attr( $year ); ?>" aria-pressed="false"><?php echo esc_html( $year ); ?></button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<?php if ( count( $types ) > 1 ) : ?>
						<div class="chips" role="group" aria-label="<?php esc_attr_e( 'Filter by event type', 'bdconf' ); ?>" data-gfilter="types">
							<button type="button" class="chip is-active" data-value="*" aria-pressed="true"><?php esc_html_e( 'All events', 'bdconf' ); ?></button>
							<?php foreach ( $types as $slug => $name ) : ?>
								<button type="button" class="chip" data-value="<?php echo esc_attr( $slug ); ?>" aria-pressed="false"><?php echo esc_html( $name ); ?></button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="gcards" data-gcards>
				<?php foreach ( $galleries as $i => $gallery_id ) : ?>
					<?php get_template_part( 'template-parts/gallery-card', null, array( 'gallery_id' => $gallery_id, 'lazy' => $i > 3 ) ); ?>
				<?php endforeach; ?>
			</div>
			<div class="empty-state" data-gcards-none hidden>
				<p><?php esc_html_e( 'No galleries match these filters.', 'bdconf' ); ?></p>
			</div>
		<?php else : ?>
			<div class="empty-state">
				<p><?php esc_html_e( 'Photos from our events will appear here soon.', 'bdconf' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
