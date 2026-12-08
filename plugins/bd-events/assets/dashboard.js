( function () {
	'use strict';

	/* Tabs ---------------------------------------------------------------- */

	function select( buttons, active, attr ) {
		buttons.forEach( function ( button ) {
			var on = button === active;
			button.classList.toggle( 'is-active', on );
			button.setAttribute( 'aria-selected', on ? 'true' : 'false' );
		} );
		return active.getAttribute( attr );
	}

	// "Your events": Upcoming / Closed.
	document.querySelectorAll( '[data-bdo-tabs]' ).forEach( function ( panel ) {
		var buttons = Array.prototype.slice.call( panel.querySelectorAll( '[data-bdo-tab]' ) );
		buttons.forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var key = select( buttons, button, 'data-bdo-tab' );
				panel.querySelectorAll( '[data-bdo-panel]' ).forEach( function ( section ) {
					section.hidden = section.getAttribute( 'data-bdo-panel' ) !== key;
				} );
			} );
		} );
	} );

	// Event view: Registrants / Email registrants / Sent emails.
	var nav = document.querySelector( '[data-bdo-tabs-nav]' );
	if ( nav ) {
		var views = Array.prototype.slice.call( nav.querySelectorAll( '[data-bdo-view]' ) );
		var show = function ( button ) {
			var key = select( views, button, 'data-bdo-view' );
			document.querySelectorAll( '[data-bdo-section]' ).forEach( function ( section ) {
				section.hidden = section.getAttribute( 'data-bdo-section' ) !== key;
			} );
		};
		views.forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				show( button );
			} );
		} );
		// After sending an email the page returns to #bde-email.
		if ( window.location.hash === '#bde-email' ) {
			show( nav.querySelector( '[data-bdo-view="email"]' ) );
		}
	}

	/* Email format: Write or HTML code, with a live preview ---------------- */

	var formatBox = document.querySelector( '[data-bdo-format]' );
	if ( formatBox ) {
		var radios = formatBox.querySelectorAll( 'input[name="format"]' );
		var htmlField = formatBox.querySelector( '[data-bdo-html]' );
		var preview = formatBox.querySelector( '[data-bdo-preview]' );
		var timer;

		var renderPreview = function () {
			if ( preview && htmlField ) {
				preview.srcdoc = htmlField.value || '<p style="font-family:sans-serif;color:#888;padding:20px">Your design will appear here.</p>';
			}
		};

		var applyFormat = function () {
			var current = formatBox.querySelector( 'input[name="format"]:checked' ).value;
			radios.forEach( function ( radio ) {
				radio.parentNode.classList.toggle( 'is-active', radio.checked );
			} );
			formatBox.querySelectorAll( '[data-bdo-pane]' ).forEach( function ( pane ) {
				var on = pane.getAttribute( 'data-bdo-pane' ) === current;
				pane.hidden = ! on;
				var field = pane.querySelector( 'textarea' );
				if ( field ) {
					field.required = on;
				}
			} );
			if ( current === 'html' ) {
				renderPreview();
			}
		};

		radios.forEach( function ( radio ) {
			radio.addEventListener( 'change', applyFormat );
		} );
		if ( htmlField ) {
			htmlField.addEventListener( 'input', function () {
				window.clearTimeout( timer );
				timer = window.setTimeout( renderPreview, 250 );
			} );
		}
		applyFormat();
	}

	/* Registrants table: search and sort ---------------------------------- */

	var table = document.querySelector( '[data-bde-table]' );
	if ( ! table ) {
		return;
	}

	var tbody = table.tBodies[ 0 ];
	var rows = Array.prototype.slice.call( tbody.rows );
	var search = document.querySelector( '[data-bde-search]' );
	var counter = document.querySelector( '[data-bde-count]' );
	var total = rows.length;

	function cellValue( row, index ) {
		var cell = row.cells[ index ];
		return cell ? ( cell.getAttribute( 'data-value' ) || cell.textContent ).trim() : '';
	}

	function updateCount() {
		if ( ! counter ) {
			return;
		}
		var visible = rows.filter( function ( row ) {
			return ! row.hidden;
		} ).length;
		counter.textContent = visible === total
			? total + ( total === 1 ? ' registrant' : ' registrants' )
			: 'Showing ' + visible + ' of ' + total;
	}

	// Click a column heading to sort; click again to reverse.
	Array.prototype.forEach.call( table.tHead.rows[ 0 ].cells, function ( th, index ) {
		var button = th.querySelector( 'button' );
		if ( ! button ) {
			return;
		}
		button.addEventListener( 'click', function () {
			var type = th.getAttribute( 'data-type' );
			var ascending = th.getAttribute( 'aria-sort' ) !== 'ascending';

			Array.prototype.forEach.call( th.parentNode.cells, function ( other ) {
				other.setAttribute( 'aria-sort', 'none' );
			} );
			th.setAttribute( 'aria-sort', ascending ? 'ascending' : 'descending' );

			rows.sort( function ( a, b ) {
				var x = cellValue( a, index );
				var y = cellValue( b, index );
				var result = type === 'number'
					? ( parseFloat( x ) || 0 ) - ( parseFloat( y ) || 0 )
					: x.localeCompare( y, undefined, { numeric: true, sensitivity: 'base' } );
				return ascending ? result : -result;
			} );
			rows.forEach( function ( row ) {
				tbody.appendChild( row );
			} );
		} );
	} );

	if ( search ) {
		search.addEventListener( 'input', function () {
			var term = search.value.trim().toLowerCase();
			rows.forEach( function ( row ) {
				row.hidden = term !== '' && row.textContent.toLowerCase().indexOf( term ) === -1;
			} );
			updateCount();
		} );
	}

	updateCount();
}() );
