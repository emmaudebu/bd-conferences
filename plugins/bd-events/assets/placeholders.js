( function () {
	'use strict';

	// Clicking a placeholder chip inserts it into the text field that was last focused.
	var last = null;

	document.addEventListener( 'focusin', function ( event ) {
		var el = event.target;
		if ( el.matches && el.matches( '[data-bde-ph-target], .bde-confirm-settings input[type="text"], .bde-confirm-settings textarea' ) ) {
			last = el;
		}
	} );

	document.addEventListener( 'click', function ( event ) {
		var chip = event.target.closest && event.target.closest( '[data-bde-insert]' );
		if ( ! chip || chip.closest( '[data-bde-email-editor]' ) ) {
			return;
		}
		event.preventDefault();
		if ( ! last ) {
			return;
		}
		var code = chip.getAttribute( 'data-bde-insert' );
		var start = last.selectionStart || 0;
		var end = last.selectionEnd || 0;
		last.value = last.value.slice( 0, start ) + code + last.value.slice( end );
		last.focus();
		last.selectionStart = last.selectionEnd = start + code.length;
		last.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	} );
}() );
