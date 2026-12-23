<?php
/**
 * Built page: one of the site's forms, in a card.
 *
 * @var array $args { d: array, section: array }
 */

$d = $args['d'];
?>
<div class="container pb-form__grid">
	<?php bdc_pb_head( $d ); ?>
	<div class="pb-form__card">
		<?php
		if ( $d['form'] && shortcode_exists( 'bd_form' ) ) {
			echo do_shortcode( '[bd_form id="' . (int) $d['form'] . '"]' );
		} elseif ( bdc_pb_editing() ) {
			echo '<p class="empty-state">' . esc_html__( 'Choose a form in the settings on the left.', 'bdconf' ) . '</p>';
		}
		?>
	</div>
</div>
