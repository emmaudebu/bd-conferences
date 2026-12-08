( function () {
	'use strict';

	// Email editor: Visual editor / HTML code, placeholders and (auto-reply) a real preview.
	document.querySelectorAll( '[data-bde-email-editor]' ).forEach( function ( box ) {
		var editorId = box.getAttribute( 'data-editor' );
		var radios = box.querySelectorAll( '.bde-mail__seg input' );
		var code = box.querySelector( '[data-bde-mail-html]' );
		var frame = box.querySelector( '[data-bde-mail-frame]' );
		var timer;

		function mode() {
			var checked = box.querySelector( '.bde-mail__seg input:checked' );
			return checked ? checked.value : 'visual';
		}

		function editor() {
			return window.tinymce ? window.tinymce.get( editorId ) : null;
		}

		function renderFrame() {
			if ( frame ) {
				frame.srcdoc = code.value || '<p style="font-family:sans-serif;color:#888;padding:20px">Your design will appear here.</p>';
			}
		}

		function applyMode() {
			var current = mode();
			radios.forEach( function ( radio ) {
				radio.parentNode.classList.toggle( 'is-active', radio.checked );
			} );
			box.querySelectorAll( '[data-bde-mail-pane]' ).forEach( function ( pane ) {
				pane.hidden = pane.getAttribute( 'data-bde-mail-pane' ) !== current;
			} );
			if ( current === 'html' ) {
				renderFrame();
			}
		}

		radios.forEach( function ( radio ) {
			radio.addEventListener( 'change', applyMode );
		} );
		code.addEventListener( 'input', function () {
			window.clearTimeout( timer );
			timer = window.setTimeout( renderFrame, 250 );
		} );
		applyMode();

		// Placeholder chips insert into whichever editor is showing.
		box.querySelectorAll( '[data-bde-mail-insert]' ).forEach( function ( chip ) {
			chip.addEventListener( 'click', function () {
				var text = chip.getAttribute( 'data-bde-mail-insert' );
				var ed = editor();
				if ( mode() === 'visual' && ed && ! ed.isHidden() ) {
					ed.focus();
					ed.insertContent( text );
					return;
				}
				var field = mode() === 'html' ? code : document.getElementById( editorId );
				var start = field.selectionStart || 0;
				var end = field.selectionEnd || 0;
				field.value = field.value.slice( 0, start ) + text + field.value.slice( end );
				field.focus();
				field.selectionStart = field.selectionEnd = start + text.length;
				field.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			} );
		} );

		// Event screen: copy the default message in as a starting point.
		var useDefault = box.querySelector( '[data-bde-mail-default]' );
		if ( useDefault ) {
			useDefault.addEventListener( 'click', function () {
				var html = useDefault.getAttribute( 'data-bde-mail-default' );
				var ed = editor();
				if ( ed ) {
					ed.setContent( html );
					ed.focus();
				} else {
					document.getElementById( editorId ).value = html;
				}
				box.querySelector( '[data-bde-mail-default-note]' ).hidden = true;
			} );
		}

		// Preview (auto-reply only): post the unsaved wording to a new tab.
		var previewButton = box.querySelector( '[data-bde-mail-preview]' );
		previewButton && previewButton.addEventListener( 'click', function () {
			var ed = editor();
			var subject = document.querySelector( '[data-bde-mail-subject]' );
			var fields = {
				action: 'bde_preview_autoreply',
				_wpnonce: box.getAttribute( 'data-nonce' ),
				event: box.getAttribute( 'data-event' ),
				format: mode(),
				message: ed && ! ed.isHidden() ? ed.getContent() : document.getElementById( editorId ).value,
				html: code.value,
				subject: subject ? subject.value : ''
			};
			var form = document.createElement( 'form' );
			form.method = 'post';
			form.action = box.getAttribute( 'data-preview-url' );
			form.target = '_blank';
			form.hidden = true;
			Object.keys( fields ).forEach( function ( key ) {
				var input = document.createElement( 'input' );
				input.type = 'hidden';
				input.name = key;
				input.value = fields[ key ];
				form.appendChild( input );
			} );
			document.body.appendChild( form );
			form.submit();
			form.remove();
		} );
	} );

	// Settings page: popup preview follows the title and message fields.
	document.querySelectorAll( '[data-bde-live]' ).forEach( function ( field ) {
		var out = document.querySelector( '[data-bde-live-out="' + field.getAttribute( 'data-bde-live' ) + '"]' );
		var sync = function () {
			out.textContent = field.value
				.replace( /\{first_name\}|\{full_name\}/g, 'Ada' )
				.replace( /\{event\}/g, 'BD Weekend Festival' )
				.replace( /\{event_date\}/g, '11 – 12 Dec 2026' )
				.replace( /\{event_time\}/g, '8:00 am' )
				.replace( /\{event_venue\}/g, 'Lagos' );
		};
		if ( out ) {
			field.addEventListener( 'input', sync );
			sync();
		}
	} );
}() );
