<?php
/**
 * Built page: the editor's own HTML. It was cleaned when saved: kept as typed for people
 * WordPress trusts with raw HTML, filtered like post content for everyone else.
 *
 * @var array $args { d: array, section: array }
 */

$d     = $args['d'];
$wraps = array(
	'container' => 'container',
	'narrow'    => 'container container--narrow',
	'full'      => '',
);
$class = trim( 'pb-html ' . $wraps[ $d['width'] ] . ( 'none' === $d['space'] ? ' pb-html--flush' : '' ) );
?>
<div class="<?php echo esc_attr( $class ); ?>">
	<?php
	if ( '' !== $d['code'] ) {
		echo $d['code']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cleaned on save in bdc_pb_clean_value().
	} elseif ( bdc_pb_editing() ) {
		echo '<p class="empty-state">' . esc_html__( 'Paste your HTML code in the settings on the left.', 'bdconf' ) . '</p>';
	}
	?>
</div>
