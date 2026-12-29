( function ( $ ) {
	'use strict';

	var data = window.bdhData || {};
	var form = $( '[data-bdh-form]' );
	if ( ! form.length ) {
		return;
	}

	var list = form.find( '[data-bdh-sections]' );
	var frame = form.find( '[data-bdh-frame]' );
	var stage = form.find( '[data-bdh-stage]' );
	var loading = form.find( '[data-bdh-loading]' );
	var current = form.find( '[data-bdh-current]' ).val() || 'hero';
	var device = 'desktop';
	var dirty = false;
	var timer;

	function val( name ) {
		var field = form.find( '[name="' + name + '"]' );
		if ( field.is( ':radio' ) ) {
			return form.find( '[name="' + name + '"]:checked' ).val();
		}
		return field.val();
	}

	/* Small things that follow the fields: slider values, segmented buttons, "only when" blocks. */
	function syncControls() {
		form.find( '[data-bdh-out]' ).each( function () {
			var input = form.find( '[name="' + this.getAttribute( 'data-bdh-out' ) + '"]' );
			this.textContent = input.val() + ( input.attr( 'data-unit' ) || '' );
		} );
		form.find( '.bdh-seg label, .bdh-swatch' ).each( function () {
			$( this ).toggleClass( 'is-active', $( this ).find( 'input' ).is( ':checked' ) );
		} );
		// Generic "show when": data-bdh-show="setting:value".
		form.find( '[data-bdh-show]' ).each( function () {
			var rule = this.getAttribute( 'data-bdh-show' ).split( ':' );
			this.hidden = val( rule[ 0 ] ) !== rule[ 1 ];
		} );
		var total = form.find( '[data-bdh-total-count]' );
		if ( total.length ) {
			total.text( ( parseInt( val( 'events_columns' ), 10 ) || 3 ) * ( parseInt( val( 'events_rows' ), 10 ) || 1 ) );
		}

		var mode = val( 'hero_event_mode' );
		form.find( '[data-bdh-when]' ).each( function () {
			this.hidden = this.getAttribute( 'data-bdh-when' ).split( ' ' ).indexOf( mode ) === -1;
		} );
		form.find( '[data-bdh-visible]' ).each( function () {
			var key = this.getAttribute( 'data-bdh-visible' );
			var on = this.checked;
			$( this ).closest( '.bdh-sec' ).toggleClass( 'is-off', ! on );
			form.find( '[data-bdh-visibility="' + key + '"]' )
				.toggleClass( 'is-off', ! on )
				.text( on ? data.shown : data.hidden );
		} );
	}

	/* Sections: open, reorder, show/hide ----------------------------------- */

	function open( key, scroll ) {
		current = key;
		form.find( '[data-bdh-current]' ).val( key );
		list.find( '.bdh-sec' ).each( function () {
			$( this ).toggleClass( 'is-current', this.getAttribute( 'data-key' ) === key );
		} );
		form.find( '[data-bdh-panel]' ).each( function () {
			this.hidden = this.getAttribute( 'data-bdh-panel' ) !== key;
		} );
		if ( scroll !== false ) {
			scrollPreview( true );
		}
		// Keep the open section in the address so a reload (or saving) comes back to it.
		try {
			var url = new URL( window.location.href );
			url.searchParams.set( 'section', key );
			url.searchParams.delete( 'saved' );
			window.history.replaceState( null, '', url );
		} catch ( e ) {}
	}

	list.on( 'click', '[data-bdh-open]', function () {
		open( this.getAttribute( 'data-bdh-open' ) );
		if ( window.matchMedia( '(max-width: 1360px)' ).matches ) {
			form.find( '.bdh-main' )[ 0 ].scrollIntoView( { behavior: 'smooth', block: 'start' } );
		}
	} );

	// The panel's own "Shown / Hidden" button flips the switch in the list.
	form.on( 'click', '[data-bdh-visibility]', function () {
		var box = form.find( '[data-bdh-visible="' + this.getAttribute( 'data-bdh-visibility' ) + '"]' );
		box.prop( 'checked', ! box.prop( 'checked' ) ).trigger( 'change' );
	} );

	function saveOrder() {
		var keys = list.find( '.bdh-sec:not(.is-fixed)' ).map( function () {
			return this.getAttribute( 'data-key' );
		} ).get();
		form.find( '[data-bdh-order]' ).val( keys.join( ',' ) );
		changed();
	}

	var dragging = null;
	list.on( 'dragstart', '.bdh-sec[draggable]', function ( event ) {
		dragging = this;
		this.classList.add( 'is-dragging' );
		event.originalEvent.dataTransfer.effectAllowed = 'move';
		event.originalEvent.dataTransfer.setData( 'text/plain', this.getAttribute( 'data-key' ) );
	} );
	list.on( 'dragend', '.bdh-sec', function () {
		this.classList.remove( 'is-dragging' );
		dragging = null;
		saveOrder();
	} );
	list.on( 'dragover', '.bdh-sec:not(.is-fixed)', function ( event ) {
		if ( ! dragging || dragging === this ) {
			return;
		}
		event.preventDefault();
		var box = this.getBoundingClientRect();
		var after = event.originalEvent.clientY > box.top + box.height / 2;
		this.parentNode.insertBefore( dragging, after ? this.nextSibling : this );
	} );

	// Keyboard: arrow keys on the drag handle move the section.
	list.on( 'keydown', '[data-bdh-drag]', function ( event ) {
		var item = $( this ).closest( '.bdh-sec' );
		if ( event.key === 'ArrowUp' && item.prev( ':not(.is-fixed)' ).length ) {
			item.insertBefore( item.prev() );
		} else if ( event.key === 'ArrowDown' && item.next().length ) {
			item.insertAfter( item.next() );
		} else {
			return;
		}
		event.preventDefault();
		this.focus();
		saveOrder();
	} );

	/* Live preview: post the unsaved form to the home page in the frame ---- */

	function refresh() {
		var target = form.attr( 'target' );
		var action = form.attr( 'action' );
		var extra = $( '<input type="hidden" name="bdc_preview" value="1"><input type="hidden" name="bdc_preview_nonce">' );
		extra.filter( '[name="bdc_preview_nonce"]' ).val( data.previewNonce );
		form.append( extra );
		form.attr( { target: 'bdh-preview', action: data.previewUrl } );
		stage.addClass( 'is-loading' );
		loading.prop( 'hidden', false );
		form[ 0 ].submit();
		form.attr( 'action', action );
		if ( target ) {
			form.attr( 'target', target );
		} else {
			form.removeAttr( 'target' );
		}
		extra.remove();
	}

	function scrollPreview( smooth ) {
		var doc;
		try {
			doc = frame[ 0 ].contentDocument;
		} catch ( e ) {
			return;
		}
		var el = doc && doc.getElementById( 'home-' + current );
		if ( el ) {
			el.scrollIntoView( { behavior: smooth ? 'smooth' : 'auto', block: 'start' } );
		}
	}

	frame.on( 'load', function () {
		stage.removeClass( 'is-loading' );
		loading.prop( 'hidden', true );
		scrollPreview( false );
	} );

	/* The frame is drawn at full width (1280 or 390px) and scaled to the column. */
	function fit() {
		var width = device === 'mobile' ? 390 : 1280;
		var scale = Math.min( 1, stage.width() / width );
		var height = Math.max( 420, Math.min( window.innerHeight - 220, 900 ) );
		frame.css( {
			width: width,
			height: height / scale,
			transform: 'scale(' + scale + ')',
			left: device === 'mobile' ? ( stage.width() - width * scale ) / 2 : 0
		} );
		stage.css( 'height', height );
	}

	form.on( 'click', '[data-bdh-device]', function () {
		device = this.getAttribute( 'data-bdh-device' );
		form.find( '[data-bdh-device]' ).each( function () {
			var on = this.getAttribute( 'data-bdh-device' ) === device;
			$( this ).toggleClass( 'is-active', on ).attr( 'aria-pressed', on ? 'true' : 'false' );
		} );
		stage.toggleClass( 'is-mobile', device === 'mobile' );
		fit();
		window.setTimeout( function () {
			scrollPreview( false );
		}, 50 );
	} );

	/* Changes ---------------------------------------------------------------- */

	function changed() {
		dirty = true;
		$( '[data-bdh-status]' ).prop( 'hidden', false );
		syncControls();
		window.clearTimeout( timer );
		timer = window.setTimeout( refresh, 650 );
	}

	form.on( 'input change', '[data-bdh]', changed );
	form.on( 'submit', function () {
		dirty = false;
	} );
	$( window ).on( 'beforeunload', function () {
		return dirty ? data.unsaved : undefined;
	} );

	/* Photos from the media library ------------------------------------------ */

	form.on( 'click', '[data-bdh-choose]', function ( event ) {
		event.preventDefault();
		var field = $( this ).closest( '[data-bdh-image]' );
		var picker = field.data( 'picker' );
		if ( ! picker ) {
			var video = 'video' === field.attr( 'data-bdh-image' );
			picker = wp.media( {
				title: video ? data.chooseVideo : data.chooseImage,
				button: { text: video ? data.useVideo : data.useImage },
				library: { type: video ? 'video' : 'image' },
				multiple: false
			} );
			picker.on( 'select', function () {
				var item = picker.state().get( 'selection' ).first().toJSON();
				var sizes = item.sizes || {};
				field.find( 'input[type="hidden"]' ).val( item.id );
				if ( video ) {
					field.find( '[data-bdh-file]' ).text( item.filename );
					field.find( '.bdh-photo__thumb' ).addClass( 'has-file' );
				} else {
					field.find( '.bdh-photo__thumb' ).css( 'background-image', 'url("' + ( sizes.large || sizes.full || item ).url + '")' );
				}
				changed();
			} );
			field.data( 'picker', picker );
		}
		picker.open();
	} );

	form.on( 'click', '[data-bdh-remove]', function ( event ) {
		event.preventDefault();
		var field = $( this ).closest( '[data-bdh-image]' );
		field.find( 'input[type="hidden"]' ).val( 0 );
		field.find( '.bdh-photo__thumb' ).css( 'background-image', 'none' ).removeClass( 'has-file' );
		field.find( '[data-bdh-file]' ).text( '' );
		changed();
	} );

	/* Partner logos: add several, remove, drag to reorder --------------------- */

	var logos = form.find( '[data-bdh-logos]' );
	var logoList = logos.find( '[data-bdh-logo-list]' );

	function saveLogos() {
		logos.find( 'input[type="hidden"]' ).val( logoList.children().map( function () {
			return this.getAttribute( 'data-id' );
		} ).get().join( ',' ) );
		changed();
	}

	var logoPicker;
	logos.on( 'click', '[data-bdh-logo-add]', function () {
		if ( ! logoPicker ) {
			logoPicker = wp.media( {
				title: data.chooseLogos,
				button: { text: data.useLogos },
				library: { type: 'image' },
				multiple: 'add'
			} );
			logoPicker.on( 'select', function () {
				logoPicker.state().get( 'selection' ).each( function ( model ) {
					var item = model.toJSON();
					if ( logoList.children( '[data-id="' + item.id + '"]' ).length ) {
						return;
					}
					var sizes = item.sizes || {};
					var li = $( '<li draggable="true"><img alt=""><button type="button" data-bdh-logo-remove>×</button></li>' );
					li.attr( 'data-id', item.id );
					li.find( 'img' ).attr( 'src', ( sizes.medium || sizes.full || item ).url );
					li.find( 'button' ).attr( 'aria-label', data.remove );
					logoList.append( li );
				} );
				saveLogos();
			} );
		}
		logoPicker.open();
	} );

	logos.on( 'click', '[data-bdh-logo-remove]', function () {
		$( this ).closest( 'li' ).remove();
		saveLogos();
	} );

	var draggingLogo = null;
	logoList.on( 'dragstart', 'li', function ( event ) {
		draggingLogo = this;
		event.originalEvent.dataTransfer.effectAllowed = 'move';
		event.originalEvent.dataTransfer.setData( 'text/plain', this.getAttribute( 'data-id' ) );
	} );
	logoList.on( 'dragover', 'li', function ( event ) {
		if ( ! draggingLogo || draggingLogo === this ) {
			return;
		}
		event.preventDefault();
		var box = this.getBoundingClientRect();
		var after = event.originalEvent.clientX > box.left + box.width / 2;
		this.parentNode.insertBefore( draggingLogo, after ? this.nextSibling : this );
	} );
	logoList.on( 'dragend', 'li', function () {
		draggingLogo = null;
		saveLogos();
	} );

	$( window ).on( 'resize', fit );
	syncControls();
	open( current, false );
	fit();
	refresh();
}( jQuery ) );
