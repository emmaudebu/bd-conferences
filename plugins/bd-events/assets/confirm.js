( function ( $ ) {
	'use strict';

	var dialog = document.querySelector( '[data-bde-confirm]' );
	if ( ! dialog ) {
		return;
	}

	var formId = dialog.getAttribute( 'data-form' );
	var typed = {};

	function find( form, pattern ) {
		var value = '';
		$( form ).find( 'input' ).each( function () {
			if ( ! value && pattern.test( this.name || '' ) && this.value ) {
				value = this.value.trim();
			}
		} );
		return value;
	}

	// A text field labelled like "Your Name" / "Full name" (not last name, company…),
	// by its label, placeholder or aria-label.
	function byLabel( form ) {
		var value = '';
		$( form ).find( 'input[type="text"]' ).each( function () {
			if ( value || ! this.value ) {
				return;
			}
			var label = this.id ? $( form ).find( 'label[for="' + this.id + '"]' ).text() : '';
			var text = [ label, this.placeholder, this.getAttribute( 'aria-label' ) ].join( ' ' );
			if ( /\bname\b/i.test( text ) && ! /last|surname|company|organi[sz]ation|business|user|event|brand/i.test( text ) ) {
				value = this.value.trim();
			}
		} );
		return value;
	}

	// Remember what was typed before Fluent Forms clears the form.
	function capture( form ) {
		var name = find( form, /(^|\[)name/i ) || byLabel( form );
		typed = {
			first: find( form, /first_name/i ) || name.split( ' ' )[ 0 ],
			last: find( form, /last_name/i ),
			email: find( form, /email/i )
		};
	}

	function isOurForm( form ) {
		return ! formId || String( $( form ).attr( 'data-form_id' ) ) === formId;
	}

	$( document ).on( 'submit', 'form.frm-fluent-form', function () {
		if ( isOurForm( this ) ) {
			capture( this );
		}
	} );

	function open() {
		var first = typed.first || dialog.getAttribute( 'data-fallback-name' );
		var full = ( ( typed.first || '' ) + ' ' + ( typed.last || '' ) ).trim() || first;

		dialog.querySelectorAll( '[data-bde-template]' ).forEach( function ( el ) {
			el.textContent = el.getAttribute( 'data-bde-template' )
				.split( '{first_name}' ).join( first )
				.split( '{full_name}' ).join( full );
		} );

		var note = dialog.querySelector( '[data-bde-email-note]' );
		if ( note && typed.email ) {
			note.textContent = note.getAttribute( 'data-template' ).split( '{email}' ).join( typed.email );
			note.hidden = false;
		}

		if ( typeof dialog.showModal === 'function' ) {
			dialog.showModal();
		} else {
			dialog.setAttribute( 'open', '' );
		}
	}

	$( document.body ).on( 'fluentform_submission_success', function ( event, data ) {
		var form = data && data.form ? data.form[ 0 ] || data.form : null;
		if ( ! form || ! isOurForm( form ) ) {
			return;
		}
		if ( ! typed.first && ! typed.email ) {
			capture( form );
		}
		// Prefer the name and email the server read from the submission.
		var server = data.response && data.response.data && data.response.data.result && data.response.data.result.bde;
		if ( server ) {
			typed.first = server.first_name || typed.first;
			typed.last = server.last_name || typed.last;
			typed.email = server.email || typed.email;
		}
		open();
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
}( jQuery ) );
