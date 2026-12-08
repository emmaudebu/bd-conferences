( function ( $ ) {
	'use strict';

	var data = window.bdhData || {};
	var form = $( '[data-bdh-form]' );
	if ( ! form.length ) {
		return;
	}

	var pv = $( '[data-bdh-pv]' );
	var stage = $( '[data-bdh-stage]' );
	var thumb = $( '.bdh-photo__thumb' );
	var events = {};
	var dirty = false;
	var bgUrl = ( thumb.css( 'background-image' ) || '' ).replace( /^url\(["']?|["']?\)$/g, '' );
	if ( bgUrl === 'none' ) {
		bgUrl = '';
	}

	( data.events || [] ).forEach( function ( event ) {
		events[ event.id ] = event;
	} );

	function val( name ) {
		var field = form.find( '[name="' + name + '"]' );
		if ( field.is( ':radio' ) ) {
			return form.find( '[name="' + name + '"]:checked' ).val();
		}
		if ( field.is( ':checkbox' ) ) {
			return field.is( ':checked' );
		}
		return field.val();
	}

	function part( name ) {
		return pv.find( '[data-pv="' + name + '"]' );
	}

	/* Mirror every setting into the scaled preview. */
	function render() {
		[ 'hero_kicker', 'hero_title', 'hero_highlight', 'hero_text', 'hero_btn1_label', 'hero_btn2_label', 'hero_ticket_btn' ].forEach( function ( key ) {
			var text = $.trim( val( key ) || '' );
			part( key ).text( text ).toggle( text !== '' );
		} );

		pv.css( {
			'--pv-title': val( 'hero_title_size' ) + 'px',
			'--pv-text': val( 'hero_text_size' ) + 'px',
			'--pv-shade': val( 'hero_overlay' ) / 100
		} );
		pv.attr( 'data-accent', val( 'hero_accent' ) );
		pv.attr( 'data-height', val( 'hero_height' ) );
		part( 'image' ).css( 'background-image', bgUrl ? 'url("' + bgUrl + '")' : 'none' );

		var mode = val( 'hero_event_mode' );
		var event = events[ mode === 'pick' ? val( 'hero_event_id' ) : data.autoEvent ];
		part( 'ticket' ).toggle( mode !== 'hide' && !! event );
		if ( event ) {
			part( 'name' ).text( event.title );
			part( 'where' ).text( event.where );
			part( 'day' ).text( event.day || '–' );
			part( 'month' ).text( event.month );
			part( 'poster' ).css( 'background-image', event.poster ? 'url("' + event.poster + '")' : 'none' );
		}
		part( 'countdown' ).toggle( !! val( 'hero_countdown' ) && !! event && ! event.past );
		part( 'ticker' ).toggle( !! val( 'hero_ticker' ) );

		form.find( '[data-bdh-when]' ).each( function () {
			this.hidden = this.getAttribute( 'data-bdh-when' ).split( ' ' ).indexOf( mode ) === -1;
		} );

		form.find( '[data-bdh-out]' ).each( function () {
			var input = form.find( '[name="' + this.getAttribute( 'data-bdh-out' ) + '"]' );
			this.textContent = input.val() + ( input.attr( 'data-unit' ) || '' );
		} );

		form.find( '.bdh-seg label, .bdh-swatch' ).each( function () {
			$( this ).toggleClass( 'is-active', $( this ).find( 'input' ).is( ':checked' ) );
		} );

		fit();
	}

	/* The preview is drawn at 1280px wide and scaled to the column. */
	function fit() {
		var scale = stage.width() / 1280;
		pv.css( 'transform', 'scale(' + scale + ')' );
		stage.css( 'height', pv.outerHeight() * scale );
	}

	function changed() {
		dirty = true;
		$( '[data-bdh-status]' ).prop( 'hidden', false );
		render();
	}

	form.on( 'input change', '[data-bdh]', changed );
	form.on( 'submit', function () {
		dirty = false;
	} );
	$( window ).on( 'beforeunload', function () {
		return dirty ? data.unsaved : undefined;
	} );

	/* Background photo from the media library. */
	var frame;
	form.on( 'click', '[data-bdh-choose]', function ( event ) {
		event.preventDefault();
		if ( ! frame ) {
			frame = wp.media( {
				title: data.chooseImage,
				button: { text: data.useImage },
				library: { type: 'image' },
				multiple: false
			} );
			frame.on( 'select', function () {
				var item = frame.state().get( 'selection' ).first().toJSON();
				var sizes = item.sizes || {};
				bgUrl = ( sizes.large || sizes.full || item ).url;
				form.find( '[name="hero_image"]' ).val( item.id );
				thumb.css( 'background-image', 'url("' + bgUrl + '")' );
				changed();
			} );
		}
		frame.open();
	} );

	form.on( 'click', '[data-bdh-remove]', function ( event ) {
		event.preventDefault();
		bgUrl = '';
		form.find( '[name="hero_image"]' ).val( 0 );
		thumb.css( 'background-image', 'none' );
		changed();
	} );

	$( window ).on( 'resize', fit );
	if ( 'ResizeObserver' in window ) {
		new ResizeObserver( fit ).observe( pv[ 0 ] );
	}
	render();
}( jQuery ) );
