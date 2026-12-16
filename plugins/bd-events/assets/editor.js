( function ( $ ) {
	'use strict';

	var cfg = window.bdeEditor || {};

	/* Poster: WordPress media picker -------------------------------------- */

	var frame;
	var $id = $( '[data-bde-poster-id]' );
	var $img = $( '[data-bde-poster-img]' );
	var $drop = $( '.bde-poster__drop' );
	var $actions = $( '[data-bde-poster-actions]' );
	var $previewMedia = $( '[data-preview-media]' );

	function setPoster( url, id ) {
		$id.val( id );
		$img.attr( 'src', url || '' ).prop( 'hidden', ! url );
		$drop.toggleClass( 'has-image', !! url );
		$actions.prop( 'hidden', ! url );
		$previewMedia.css( 'background-image', url ? 'url("' + url + '")' : '' );
	}

	$( document ).on( 'click', '[data-bde-poster-choose]', function ( event ) {
		event.preventDefault();
		if ( ! frame ) {
			frame = wp.media( {
				title: cfg.chooseTitle,
				button: { text: cfg.chooseBtn },
				library: { type: 'image' },
				multiple: false
			} );
			frame.on( 'select', function () {
				var item = frame.state().get( 'selection' ).first().toJSON();
				var sizes = item.sizes || {};
				var size = sizes.medium_large || sizes.large || sizes.full || item;
				setPoster( size.url, item.id );
			} );
		}
		frame.open();
	} );

	$( document ).on( 'click', '[data-bde-poster-remove]', function ( event ) {
		event.preventDefault();
		setPoster( '', -1 );
	} );

	/* Live card preview and schedule summary ------------------------------ */

	var locale = 'en-GB';
	var day = new Intl.DateTimeFormat( locale, { day: 'numeric' } );
	var month = new Intl.DateTimeFormat( locale, { month: 'short' } );
	var dayMonth = new Intl.DateTimeFormat( locale, { day: 'numeric', month: 'short' } );
	var full = new Intl.DateTimeFormat( locale, { day: 'numeric', month: 'short', year: 'numeric' } );
	var long = new Intl.DateTimeFormat( locale, { weekday: 'long', day: 'numeric', month: 'long', hour: 'numeric', minute: '2-digit' } );

	function parse( value ) {
		if ( ! value ) {
			return null;
		}
		var date = new Date( value );
		return isNaN( date.getTime() ) ? null : date;
	}

	function range( start, end ) {
		if ( ! end || start.toDateString() === end.toDateString() ) {
			return full.format( start );
		}
		if ( start.getFullYear() === end.getFullYear() && start.getMonth() === end.getMonth() ) {
			return day.format( start ) + ' – ' + full.format( end );
		}
		if ( start.getFullYear() === end.getFullYear() ) {
			return dayMonth.format( start ) + ' – ' + full.format( end );
		}
		return full.format( start ) + ' – ' + full.format( end );
	}

	function update() {
		var start = parse( $( '#bde_start' ).val() );
		var end = parse( $( '#bde_end' ).val() );
		var $callout = $( '[data-bde-schedule]' );
		var $text = $( '[data-bde-schedule-text]' );

		$( '[data-preview-title]' ).text( $.trim( $( '#title' ).val() ) || cfg.untitled );
		$( '[data-preview-city]' ).text( $( '#bde_city' ).val() );
		$( '[data-preview-date] b' ).text( start ? day.format( start ) : '–' );
		$( '[data-preview-date] i' ).text( start ? month.format( start ) : '' );
		$( '[data-preview-when]' ).text( start ? range( start, end && end >= start ? end : null ) : cfg.noDate );

		$callout.removeClass( 'is-warn' );
		if ( start && end && end < start ) {
			$callout.addClass( 'is-warn' );
			$text.text( cfg.endBefore );
		} else if ( start ) {
			$text.text( long.format( start ) + ( end ? ' → ' + long.format( end ) : '' ) + '. ' + cfg.closesAuto );
		} else {
			$text.text( cfg.closesAuto );
		}
	}

	$( '#title, #bde_city, #bde_start, #bde_end' ).on( 'input change', update );
	update();

	/* Summary character counter ------------------------------------------- */

	$( '[data-bde-count]' ).each( function () {
		var $field = $( this );
		var $counter = $field.siblings( '[data-bde-counter]' );
		var max = $field.attr( 'maxlength' );
		var render = function () {
			$counter.text( $field.val().length + ' / ' + max );
		};
		$field.on( 'input', render );
		render();
	} );

	/* Organisers: search and count ---------------------------------------- */

	$( '[data-bde-org-search]' ).on( 'input', function () {
		var term = $.trim( this.value ).toLowerCase();
		$( '.bde-orgs__list li' ).each( function () {
			this.hidden = term !== '' && ( $( this ).attr( 'data-search' ) || $( this ).text().toLowerCase() ).indexOf( term ) === -1;
		} );
	} );

	$( '.bde-orgs__list input' ).on( 'change', function () {
		$( '[data-bde-org-count]' ).text( $( '.bde-orgs__list input:checked' ).length );
	} );

	/* How people register: form, external link or none ------------------ */

	// Registration form: this event's own fields, or a shared form from Forms.
	( function () {
		var $box = $( '[data-bde-source]' );
		if ( ! $box.length ) {
			return;
		}
		var $select = $box.find( '[data-bde-shared-select]' );
		var esc = function ( s ) {
			return $( '<div>' ).text( s ).html();
		};
		var show = function () {
			var source = $box.find( 'input[name="bde_form_source"]:checked' ).val();
			$( '[data-bde-source-pane]' ).each( function () {
				this.hidden = this.getAttribute( 'data-bde-source-pane' ) !== source;
			} );
			var $opt = $select.find( 'option:selected' );
			if ( ! $opt.length ) {
				return;
			}
			var fields = $opt.data( 'fields' ) || [];
			var others = parseInt( $opt.data( 'others' ), 10 ) || 0;
			$box.find( '[data-bde-shared-edit]' ).attr( 'href', $opt.data( 'edit' ) );
			$box.find( '[data-bde-shared-noemail]' ).prop( 'hidden', String( $opt.data( 'email' ) ) === '1' );
			$box.find( '[data-bde-shared-note]' ).text(
				others === 1 ? cfg.sharedOther : others ? cfg.sharedOthers.replace( '%s', others ) : cfg.sharedOnly
			);
			$box.find( '[data-bde-shared-fields]' ).html( fields.map( function ( f ) {
				return '<li>' + esc( f.label ) + ( f.required ? ' <b>*</b>' : '' ) + '</li>';
			} ).join( '' ) );
		};
		$box.on( 'change', 'input[name="bde_form_source"], [data-bde-shared-select]', show );
		show();
	}() );

	$( '[data-bde-modes] input' ).on( 'change', function () {
		var mode = this.value;
		$( '[data-bde-modes] .bde-mode' ).each( function () {
			$( this ).toggleClass( 'is-active', $( this ).find( 'input' ).is( ':checked' ) );
		} );
		$( '[data-bde-mode-pane]' ).each( function () {
			this.hidden = this.getAttribute( 'data-bde-mode-pane' ) !== mode;
		} );
	} );

	/* Highlight the section in view in the top bar ------------------------ */

	if ( 'IntersectionObserver' in window ) {
		var links = {};
		$( '.bde-ed__steps a' ).each( function () {
			links[ this.getAttribute( 'href' ).slice( 1 ) ] = this;
		} );
		var observer = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting && links[ entry.target.id ] ) {
					$( '.bde-ed__steps a' ).removeClass( 'is-active' );
					$( links[ entry.target.id ] ).addClass( 'is-active' );
				}
			} );
		}, { rootMargin: '-40% 0px -55% 0px' } );
		Object.keys( links ).forEach( function ( id ) {
			var section = document.getElementById( id );
			if ( section ) {
				observer.observe( section );
			}
		} );
	}
}( jQuery ) );
