<?php
/**
 * Make email addresses and Nigerian phone numbers in page and event text tappable.
 *
 * Only plain text is changed: anything already inside a link, a heading's attributes,
 * scripts, styles, code or form fields is left alone.
 */

defined( 'ABSPATH' ) || exit;

function bdc_link_contacts( $html ) {
	if ( '' === trim( (string) $html ) || ( false === strpos( $html, '@' ) && ! preg_match( '/\d{3}/', $html ) ) ) {
		return $html;
	}
	$parts = preg_split( '/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	$skip  = 0;
	foreach ( $parts as $i => $part ) {
		if ( '' === $part ) {
			continue;
		}
		if ( '<' === $part[0] ) {
			// Count nesting of elements whose text must not be touched.
			if ( preg_match( '#^<(a|script|style|code|pre|textarea|select|option|button|svg)\b#i', $part ) && ! preg_match( '#/>$#', $part ) ) {
				++$skip;
			} elseif ( preg_match( '#^</(a|script|style|code|pre|textarea|select|option|button|svg)>#i', $part ) ) {
				$skip = max( 0, $skip - 1 );
			}
			continue;
		}
		if ( $skip ) {
			continue;
		}
		$part = preg_replace_callback(
			'/(?<![\w.\-+@\/])([A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,})(?![\w\-])/i',
			function ( $m ) {
				$email = antispambot( $m[1] );
				return '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>';
			},
			$part
		);
		$part = preg_replace_callback(
			'/(?<![\w+])((?:\+?234|0)[\s\-]?[789][01](?:[\s\-]?\d){8})(?!\d)/',
			function ( $m ) {
				$digits = preg_replace( '/\D/', '', $m[1] );
				$tel    = 0 === strpos( $digits, '234' ) ? '+' . $digits : '+234' . substr( $digits, 1 );
				return '<a href="tel:' . esc_attr( $tel ) . '">' . esc_html( $m[1] ) . '</a>';
			},
			$part
		);
		$parts[ $i ] = $part;
	}
	return implode( '', $parts );
}
add_filter( 'the_content', 'bdc_link_contacts', 20 );
