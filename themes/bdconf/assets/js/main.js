( function () {
	'use strict';

	// Header shadow once the page scrolls.
	var header = document.querySelector( '[data-header]' );
	if ( header ) {
		var onScroll = function () {
			header.classList.toggle( 'is-scrolled', window.scrollY > 8 );
		};
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		onScroll();
	}

	// Mobile menu.
	var toggle = document.querySelector( '[data-nav-toggle]' );
	if ( toggle ) {
		var setOpen = function ( open ) {
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			document.body.classList.toggle( 'nav-open', open );
		};
		toggle.addEventListener( 'click', function () {
			setOpen( toggle.getAttribute( 'aria-expanded' ) !== 'true' );
		} );
		document.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' && document.body.classList.contains( 'nav-open' ) ) {
				setOpen( false );
				toggle.focus();
			}
		} );
		document.querySelectorAll( '#site-nav a' ).forEach( function ( link ) {
			link.addEventListener( 'click', function () {
				setOpen( false );
			} );
		} );
	}

	// Countdowns to an event start (unix seconds).
	var countdowns = document.querySelectorAll( '[data-countdown]' );
	if ( countdowns.length ) {
		var pad = function ( n ) {
			return n < 10 ? '0' + n : String( n );
		};
		var tick = function () {
			var now = Date.now() / 1000;
			countdowns.forEach( function ( el ) {
				var left = Math.max( 0, parseInt( el.getAttribute( 'data-countdown' ), 10 ) - now );
				var parts = {
					days: Math.floor( left / 86400 ),
					hours: Math.floor( ( left % 86400 ) / 3600 ),
					minutes: Math.floor( ( left % 3600 ) / 60 ),
					seconds: Math.floor( left % 60 )
				};
				Object.keys( parts ).forEach( function ( unit ) {
					var node = el.querySelector( '[data-unit="' + unit + '"]' );
					if ( node ) {
						node.textContent = unit === 'days' ? parts[ unit ] : pad( parts[ unit ] );
					}
				} );
			} );
		};
		tick();
		window.setInterval( tick, 1000 );
	}

	// Event type filter chips.
	document.querySelectorAll( '[data-filter-group]' ).forEach( function ( group ) {
		var target = document.querySelector( '[data-filter-target="' + group.getAttribute( 'data-filter-group' ) + '"]' );
		if ( ! target ) {
			return;
		}
		group.addEventListener( 'click', function ( event ) {
			var chip = event.target.closest( '[data-filter]' );
			if ( ! chip ) {
				return;
			}
			var filter = chip.getAttribute( 'data-filter' );
			group.querySelectorAll( '[data-filter]' ).forEach( function ( other ) {
				var active = other === chip;
				other.classList.toggle( 'is-active', active );
				other.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			} );
			target.querySelectorAll( '[data-types]' ).forEach( function ( card ) {
				var types = card.getAttribute( 'data-types' ).split( ' ' );
				card.hidden = filter !== '*' && types.indexOf( filter ) === -1;
			} );
		} );
	} );
}() );
