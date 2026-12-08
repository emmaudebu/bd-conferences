( function () {
	'use strict';

	// Thank-you popup: opens when this event's registration form is sent (see forms.js).
	var dialog = document.querySelector( '[data-bde-confirm]' );
	if ( ! dialog ) {
		return;
	}

	var eventId = +dialog.getAttribute( 'data-event' );

	function open( contact ) {
		var first = contact.first_name || dialog.getAttribute( 'data-fallback-name' );
		var full = ( ( contact.first_name || '' ) + ' ' + ( contact.last_name || '' ) ).trim() || first;

		dialog.querySelectorAll( '[data-bde-template]' ).forEach( function ( el ) {
			el.textContent = el.getAttribute( 'data-bde-template' )
				.split( '{first_name}' ).join( first )
				.split( '{full_name}' ).join( full );
		} );

		var note = dialog.querySelector( '[data-bde-email-note]' );
		if ( note && contact.email ) {
			note.textContent = note.getAttribute( 'data-template' ).split( '{email}' ).join( contact.email );
			note.hidden = false;
		}

		if ( typeof dialog.showModal === 'function' ) {
			dialog.showModal();
		} else {
			dialog.setAttribute( 'open', '' );
		}
	}

	document.addEventListener( 'bde:registered', function ( event ) {
		if ( ! eventId || event.detail.event === eventId ) {
			open( event.detail.contact || {} );
		}
	} );

	function close() {
		if ( typeof dialog.close === 'function' ) {
			dialog.close();
		} else {
			dialog.removeAttribute( 'open' );
		}
	}

	dialog.querySelectorAll( '[data-bde-confirm-close]' ).forEach( function ( button ) {
		button.addEventListener( 'click', close );
	} );

	// Clicking the dimmed backdrop closes it too.
	dialog.addEventListener( 'click', function ( event ) {
		if ( event.target === dialog ) {
			close();
		}
	} );
}() );
