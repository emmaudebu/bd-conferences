<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'is-canvas' ); ?>>
<?php wp_body_open(); ?>
<?php // Canvas: no site header or menu, only the page's own content. ?>
<main id="main" class="site-main site-main--canvas">
