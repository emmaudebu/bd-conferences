<?php
/**
 * Home: numbers band.
 */

$stats = bdc_stats();
if ( ! $stats ) {
	return;
}
?>
<section class="stats" aria-label="<?php esc_attr_e( 'At a glance', 'bdconf' ); ?>">
	<div class="container">
		<div class="stats__card stats__card--<?php echo count( $stats ); ?>">
			<?php foreach ( $stats as $i => $stat ) : ?>
				<div class="stats__item<?php echo 0 === $i ? ' stats__item--feature' : ''; ?>">
					<span class="stats__icon"><?php echo bdc_icon( $stat['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<strong class="stats__value" data-count="<?php echo esc_attr( $stat['value'] ); ?>"><?php echo esc_html( $stat['value'] ); ?></strong>
					<span class="stats__label"><?php echo esc_html( $stat['label'] ); ?></span>
					<span class="stats__desc"><?php echo esc_html( $stat['desc'] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
