( function () {
	'use strict';

	// Built-in forms: send in the background, show errors beside the fields, then
	// either open the event's thank-you popup or show the form's thank-you message.
	document.querySelectorAll( '[data-bdf]' ).forEach( function ( form ) {
		var button = form.querySelector( '[data-bdf-submit]' );
		var notice = form.querySelector( '[data-bdf-error]' );
		var success = form.querySelector( '[data-bdf-success]' );
		var busy = false;

		function clearErrors() {
			notice.hidden = true;
			form.querySelectorAll( '.bdf-field.has-error' ).forEach( function ( field ) {
				field.classList.remove( 'has-error' );
			} );
			form.querySelectorAll( '[data-bdf-error-for]' ).forEach( function ( p ) {
				p.hidden = true;
				p.textContent = '';
			} );
			form.querySelectorAll( '[aria-invalid]' ).forEach( function ( input ) {
				input.removeAttribute( 'aria-invalid' );
			} );
		}

		function showErrors( message, errors ) {
			var first = null;
			Object.keys( errors || {} ).forEach( function ( id ) {
				var field = form.querySelector( '[data-bdf-field="' + id + '"]' );
				var p = form.querySelector( '[data-bdf-error-for="' + id + '"]' );
				if ( field ) {
					field.classList.add( 'has-error' );
					field.querySelectorAll( 'input, select, textarea' ).forEach( function ( input ) {
						input.setAttribute( 'aria-invalid', 'true' );
					} );
					first = first || field;
				}
				if ( p ) {
					p.textContent = errors[ id ];
					p.hidden = false;
				}
			} );
			if ( message ) {
				notice.textContent = message;
				notice.hidden = false;
			}
			var target = first || notice;
			target.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			var input = first && first.querySelector( 'input, select, textarea' );
			if ( input ) {
				input.focus( { preventScroll: true } );
			}
		}

		// File fields: show what was picked and catch files that are too big before sending.
		function fileError( zone, message ) {
			var field = zone.closest( '.bdf-field' );
			var p = field && field.querySelector( '[data-bdf-error-for]' );
			field.classList.toggle( 'has-error', !! message );
			if ( p ) {
				p.textContent = message;
				p.hidden = ! message;
			}
		}

		function showFile( zone ) {
			var input = zone.querySelector( 'input[type=file]' );
			var name = zone.querySelector( '[data-bdf-file-name]' );
			var file = input.files && input.files[ 0 ];
			var max = +zone.getAttribute( 'data-max' ) || 0;
			name.textContent = file ? file.name : name.getAttribute( 'data-empty' );
			zone.classList.toggle( 'has-file', !! file );
			if ( file && max && file.size > max ) {
				input.value = '';
				name.textContent = name.getAttribute( 'data-empty' );
				zone.classList.remove( 'has-file' );
				fileError( zone, 'This file is too large. The limit is ' + Math.round( max / 1048576 ) + ' MB.' );
			} else {
				fileError( zone, '' );
			}
		}

		form.querySelectorAll( '[data-bdf-file]' ).forEach( function ( zone ) {
			var name = zone.querySelector( '[data-bdf-file-name]' );
			name.setAttribute( 'data-empty', name.textContent );
			zone.querySelector( 'input' ).addEventListener( 'change', function () {
				showFile( zone );
			} );
			[ 'dragenter', 'dragover' ].forEach( function ( type ) {
				zone.addEventListener( type, function () {
					zone.classList.add( 'is-over' );
				} );
			} );
			[ 'dragleave', 'drop' ].forEach( function ( type ) {
				zone.addEventListener( type, function () {
					zone.classList.remove( 'is-over' );
				} );
			} );
		} );

		form.addEventListener( 'reset', function () {
			setTimeout( function () {
				form.querySelectorAll( '[data-bdf-file]' ).forEach( showFile );
			} );
		} );

		// Fix a field as soon as it's corrected.
		form.addEventListener( 'input', function ( event ) {
			var field = event.target.closest( '.bdf-field.has-error' );
			if ( field ) {
				field.classList.remove( 'has-error' );
				var p = field.querySelector( '[data-bdf-error-for]' );
				if ( p ) {
					p.hidden = true;
				}
			}
		} );

		form.addEventListener( 'submit', function ( event ) {
			if ( ! window.fetch || ! window.FormData ) {
				return; // Plain post to admin-post.php.
			}
			event.preventDefault();
			if ( busy ) {
				return;
			}
			// Cloudflare Turnstile still working out that this is a person.
			var human = form.querySelector( '.cf-turnstile' );
			var token = form.querySelector( '[name="bdf_turnstile"]' );
			if ( human && window.turnstile && ( ! token || ! token.value ) ) {
				showErrors( 'One moment: we’re checking you’re not a robot. Send the form again in a second.' );
				return;
			}
			busy = true;
			clearErrors();
			form.classList.add( 'is-sending' );
			button.disabled = true;

			var body = new FormData( form );
			fetch( form.getAttribute( 'data-endpoint' ), { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( result ) {
					if ( ! result || ! result.success ) {
						showErrors( result && result.message ? result.message : 'Something went wrong. Please try again.', result && result.errors );
						return;
					}
					form.reset();
					if ( form.getAttribute( 'data-context' ) === 'event' ) {
						document.dispatchEvent( new CustomEvent( 'bde:registered', {
							detail: { event: +form.getAttribute( 'data-target' ), contact: result.contact || {}, form: form }
						} ) );
					}
					if ( result.message || form.getAttribute( 'data-context' ) !== 'event' ) {
						success.querySelector( '[data-bdf-success-text]' ).textContent = result.message || 'Thank you.';
						form.classList.add( 'is-sent' );
						success.hidden = false;
						success.focus();
					}
				} )
				.catch( function () {
					showErrors( 'We couldn’t reach the server. Check your connection and try again.' );
				} )
				.then( function () {
					busy = false;
					form.classList.remove( 'is-sending' );
					button.disabled = false;
					// Each Turnstile pass works once; get a fresh one for the next try.
					if ( human && window.turnstile ) {
						window.turnstile.reset( human );
					}
				} );
		} );
	} );
}() );
