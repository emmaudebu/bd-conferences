( function () {
	'use strict';

	// Dashboard pieces from BDE_Insights: count-up numbers, live countdown,
	// the registrations chart's 7 / 14 / 30 day views, and event list tabs + search.

	var calm = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var format = new Intl.NumberFormat();

	/* Numbers count up when the page opens. */
	document.querySelectorAll( '[data-bdi-count]' ).forEach( function ( el ) {
		var target = parseInt( el.getAttribute( 'data-bdi-count' ), 10 ) || 0;
		if ( calm || target < 2 ) {
			return;
		}
		var start = null;
		var step = function ( time ) {
			start = start || time;
			var p = Math.min( 1, ( time - start ) / 900 );
			el.textContent = format.format( Math.round( target * ( 1 - Math.pow( 1 - p, 3 ) ) ) );
			if ( p < 1 ) {
				window.requestAnimationFrame( step );
			}
		};
		el.textContent = '0';
		window.requestAnimationFrame( step );
	} );

	/* Countdown to the next event, every second. */
	document.querySelectorAll( '[data-bdi-countdown]' ).forEach( function ( box ) {
		var at = parseInt( box.getAttribute( 'data-bdi-countdown' ), 10 ) * 1000;
		var parts = {};
		box.querySelectorAll( '[data-unit]' ).forEach( function ( el ) {
			parts[ el.getAttribute( 'data-unit' ) ] = el;
		} );
		var pad = function ( n ) {
			return ( n < 10 ? '0' : '' ) + n;
		};
		var tick = function () {
			var left = Math.max( 0, Math.floor( ( at - Date.now() ) / 1000 ) );
			parts.d.textContent = pad( Math.floor( left / 86400 ) );
			parts.h.textContent = pad( Math.floor( ( left % 86400 ) / 3600 ) );
			parts.m.textContent = pad( Math.floor( ( left % 3600 ) / 60 ) );
			if ( parts.s.textContent !== pad( left % 60 ) ) {
				parts.s.textContent = pad( left % 60 );
				parts.s.parentNode.classList.remove( 'is-tick' );
				void parts.s.parentNode.offsetWidth;
				parts.s.parentNode.classList.add( 'is-tick' );
			}
		};
		tick();
		window.setInterval( tick, 1000 );
	} );

	/* Registrations chart. */
	document.querySelectorAll( '[data-bdi-chart]' ).forEach( function ( chart ) {
		var points = JSON.parse( chart.getAttribute( 'data-bdi-chart' ) || '[]' );
		var bars = chart.querySelector( '[data-bdi-bars]' );
		var tip = chart.querySelector( '[data-bdi-tip]' );
		var total = chart.querySelector( '[data-bdi-chart-total]' );
		var delta = chart.querySelector( '[data-bdi-chart-delta]' );
		var caption = chart.querySelector( '[data-bdi-chart-caption]' );
		var buttons = chart.querySelectorAll( '[data-range]' );

		var draw = function ( range ) {
			var shown = points.slice( -range );
			var before = points.slice( -range * 2, -range );
			var sum = shown.reduce( function ( a, p ) {
				return a + p.n;
			}, 0 );
			var prev = before.reduce( function ( a, p ) {
				return a + p.n;
			}, 0 );
			var max = Math.max( 1, Math.max.apply( null, shown.map( function ( p ) {
				return p.n;
			} ) ) );
			var diff = sum - prev;

			total.textContent = format.format( sum );
			delta.textContent = ( diff > 0 ? '+' : '' ) + format.format( diff );
			delta.className = 'bdi-delta bdi-delta--' + ( diff > 0 ? 'up' : diff < 0 ? 'down' : 'flat' );
			caption.textContent = 'vs the ' + range + ' days before';

			bars.innerHTML = '';
			bars.style.setProperty( '--n', shown.length );
			shown.forEach( function ( p, i ) {
				var li = document.createElement( 'li' );
				li.style.setProperty( '--h', ( p.n / max * 100 ) + '%' );
				li.style.setProperty( '--i', i );
				li.className = ( p.n ? '' : 'is-zero' ) + ( i === shown.length - 1 ? ' is-today' : '' );
				li.setAttribute( 'tabindex', '0' );
				li.setAttribute( 'aria-label', p.l + ': ' + p.n );
				li.innerHTML = '<span class="bdi-bars__bar"></span><span class="bdi-bars__day">' + ( range <= 14 || i % 3 === 0 || i === shown.length - 1 ? p.d : '' ) + '</span>';
				li.addEventListener( 'mouseenter', function () {
					show( li, p );
				} );
				li.addEventListener( 'focus', function () {
					show( li, p );
				} );
				li.addEventListener( 'mouseleave', hide );
				li.addEventListener( 'blur', hide );
				bars.appendChild( li );
			} );
			chart.classList.remove( 'is-drawn' );
			window.requestAnimationFrame( function () {
				window.requestAnimationFrame( function () {
					chart.classList.add( 'is-drawn' );
				} );
			} );
		};

		var show = function ( li, p ) {
			tip.innerHTML = '<strong>' + p.n + '</strong> ' + ( p.n === 1 ? 'registration' : 'registrations' ) + '<span>' + p.l + '</span>';
			tip.hidden = false;
			var box = li.getBoundingClientRect();
			var plot = tip.parentNode.getBoundingClientRect();
			var left = box.left - plot.left + box.width / 2;
			tip.style.left = Math.min( Math.max( left, 60 ), plot.width - 60 ) + 'px';
		};
		var hide = function () {
			tip.hidden = true;
		};

		buttons.forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				buttons.forEach( function ( other ) {
					other.classList.toggle( 'is-active', other === button );
				} );
				draw( parseInt( button.getAttribute( 'data-range' ), 10 ) );
			} );
		} );
		draw( 14 );
	} );

	/* Copy a link to the clipboard (falls back to selecting it). */
	document.querySelectorAll( '[data-bdi-share]' ).forEach( function ( box ) {
		var input = box.querySelector( '[data-bdi-share-url]' );
		var button = box.querySelector( '[data-bdi-share-copy]' );
		var label = button.querySelector( '[data-bdi-share-label]' );
		var text = label.textContent;
		var timer;

		var done = function () {
			box.classList.add( 'is-copied' );
			label.textContent = button.getAttribute( 'data-done' );
			window.clearTimeout( timer );
			timer = window.setTimeout( function () {
				box.classList.remove( 'is-copied' );
				label.textContent = text;
			}, 2000 );
		};
		var fallback = function () {
			input.select();
			try {
				if ( document.execCommand( 'copy' ) ) {
					done();
				}
			} catch ( e ) {}
		};

		input.addEventListener( 'focus', function () {
			input.select();
		} );
		button.addEventListener( 'click', function () {
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( input.value ).then( done, fallback );
			} else {
				fallback();
			}
		} );
	} );

	/* Events list: tabs and search. */
	document.querySelectorAll( '[data-bdi-events]' ).forEach( function ( panel ) {
		var tabs = panel.querySelectorAll( '[data-bdi-tab]' );
		var lists = panel.querySelectorAll( '[data-bdi-list]' );
		var search = panel.querySelector( '[data-bdi-search]' );
		var empty = panel.querySelector( '[data-bdi-empty]' );
		var current = 'upcoming';

		var apply = function () {
			var term = search.value.trim().toLowerCase();
			var shown = 0;
			lists.forEach( function ( list ) {
				var on = list.getAttribute( 'data-bdi-list' ) === current;
				list.hidden = ! on;
				if ( ! on ) {
					return;
				}
				Array.prototype.forEach.call( list.children, function ( li ) {
					var match = term === '' || li.textContent.toLowerCase().indexOf( term ) !== -1;
					li.hidden = ! match;
					shown += match ? 1 : 0;
				} );
			} );
			empty.hidden = shown > 0;
		};

		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function () {
				current = tab.getAttribute( 'data-bdi-tab' );
				tabs.forEach( function ( other ) {
					other.classList.toggle( 'is-active', other === tab );
					other.setAttribute( 'aria-selected', other === tab ? 'true' : 'false' );
				} );
				apply();
			} );
		} );
		search.addEventListener( 'input', apply );
	} );
}() );
