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

	// The message editor (Visual editor / HTML code) is assets/email-editor.js.

	/* Registrants: search, filters, sort, select, export, email selected -- */

	var table = document.querySelector( '[data-bde-table]' );
	var audienceBox = document.querySelector( '[data-bde-audience]' );
	if ( ! table ) {
		return;
	}

	var tbody = table.tBodies[ 0 ];
	var rows = Array.prototype.slice.call( tbody.rows );
	var total = rows.length;
	var panel = document.querySelector( '[data-bde-filters]' );
	var search = document.querySelector( '[data-bde-search]' );
	var counter = document.querySelector( '[data-bde-count]' );
	var sortSelect = document.querySelector( '[data-bde-sort]' );
	var fromInput = document.querySelector( '[data-bde-from]' );
	var toInput = document.querySelector( '[data-bde-to]' );
	var customBox = document.querySelector( '[data-bde-custom]' );
	var rangeButtons = Array.prototype.slice.call( document.querySelectorAll( '[data-bde-range]' ) );
	var fieldFilters = Array.prototype.slice.call( document.querySelectorAll( '[data-bde-filter]' ) );
	var resetButtons = document.querySelectorAll( '[data-bde-reset]' );
	var noResults = document.querySelector( '[data-bde-noresults]' );
	var checkAll = table.querySelector( '[data-bde-check-all]' );
	var selectBar = document.querySelector( '[data-bde-selectbar]' );
	var exportForm = document.querySelector( '[data-bde-export-form]' );
	var exportLabel = document.querySelector( '[data-bde-export-label]' );
	var today = panel ? panel.getAttribute( 'data-today' ) : '';
	var range = 'all';
	var dateCol = Array.prototype.indexOf.call( table.tHead.rows[ 0 ].cells, table.querySelector( '[data-bde-date-col]' ) );
	var nameCol = parseInt( table.getAttribute( 'data-name-col' ), 10 ) || 2;

	function cellValue( row, index ) {
		var cell = row.cells[ index ];
		return cell ? ( cell.getAttribute( 'data-value' ) || cell.textContent ).trim() : '';
	}

	function plural( n, one, many ) {
		return n + ' ' + ( n === 1 ? one : many );
	}

	// "YYYY-MM-DD" n days before the site's today.
	function daysAgo( n ) {
		var parts = today.split( '-' );
		var d = new Date( Date.UTC( +parts[ 0 ], +parts[ 1 ] - 1, +parts[ 2 ] - n ) );
		return d.toISOString().slice( 0, 10 );
	}

	function dateBounds() {
		if ( range === 'today' ) {
			return [ today, today ];
		}
		if ( range === '7' || range === '30' ) {
			return [ daysAgo( parseInt( range, 10 ) - 1 ), today ];
		}
		if ( range === 'custom' ) {
			return [ fromInput.value || '', toInput.value || '' ];
		}
		return [ '', '' ];
	}

	function visibleRows() {
		return rows.filter( function ( row ) {
			return ! row.hidden;
		} );
	}

	function selectedRows() {
		return rows.filter( function ( row ) {
			return row.querySelector( '[data-bde-check]' ).checked;
		} );
	}

	function applyFilters() {
		var term = search ? search.value.trim().toLowerCase() : '';
		var bounds = dateBounds();
		var active = term !== '' || range !== 'all';

		rows.forEach( function ( row ) {
			var day = ( row.getAttribute( 'data-date' ) || '' ).slice( 0, 10 );
			var show = term === '' || row.textContent.toLowerCase().indexOf( term ) !== -1;
			if ( show && bounds[ 0 ] && day < bounds[ 0 ] ) {
				show = false;
			}
			if ( show && bounds[ 1 ] && day > bounds[ 1 ] ) {
				show = false;
			}
			fieldFilters.forEach( function ( select ) {
				var attr = select.getAttribute( 'data-bde-filter-attr' );
				var value = attr ? row.getAttribute( attr ) : cellValue( row, parseInt( select.getAttribute( 'data-bde-filter' ), 10 ) );
				if ( show && select.value !== '' && value !== select.value ) {
					show = false;
				}
			} );
			row.hidden = ! show;
		} );

		fieldFilters.forEach( function ( select ) {
			select.parentNode.classList.toggle( 'is-set', select.value !== '' );
			active = active || select.value !== '';
		} );
		resetButtons.forEach( function ( button ) {
			button.hidden = ! active;
		} );
		update();
	}

	function update() {
		var visible = visibleRows();
		var selected = selectedRows();

		if ( counter ) {
			counter.textContent = visible.length === total
				? plural( total, 'registrant', 'registrants' )
				: 'Showing ' + visible.length + ' of ' + total;
		}
		if ( noResults ) {
			noResults.hidden = visible.length !== 0;
		}
		if ( exportLabel ) {
			exportLabel.textContent = visible.length === total ? 'Export all ' + total : 'Export ' + visible.length + ' shown';
		}
		if ( checkAll ) {
			var visibleChecked = visible.filter( function ( row ) {
				return row.querySelector( '[data-bde-check]' ).checked;
			} ).length;
			checkAll.checked = visible.length > 0 && visibleChecked === visible.length;
			checkAll.indeterminate = visibleChecked > 0 && visibleChecked < visible.length;
		}
		rows.forEach( function ( row ) {
			row.classList.toggle( 'is-selected', row.querySelector( '[data-bde-check]' ).checked );
		} );
		document.querySelectorAll( '[data-bde-selected-count]' ).forEach( function ( el ) {
			el.textContent = selected.length;
		} );
		if ( selectBar ) {
			selectBar.hidden = selected.length === 0;
		}
		syncAudience( selected );
	}

	function sortBy( index, type, ascending ) {
		Array.prototype.forEach.call( table.tHead.rows[ 0 ].cells, function ( other, i ) {
			other.setAttribute( 'aria-sort', i === index ? ( ascending ? 'ascending' : 'descending' ) : 'none' );
		} );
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
	}

	// Column headings: click to sort, click again to reverse.
	Array.prototype.forEach.call( table.tHead.rows[ 0 ].cells, function ( th, index ) {
		var button = th.querySelector( 'button' );
		if ( ! button ) {
			return;
		}
		button.addEventListener( 'click', function () {
			sortBy( index, th.getAttribute( 'data-type' ), th.getAttribute( 'aria-sort' ) !== 'ascending' );
			if ( sortSelect ) {
				sortSelect.value = '';
			}
		} );
	} );

	if ( sortSelect ) {
		sortSelect.addEventListener( 'change', function () {
			var parts = sortSelect.value.split( '-' );
			if ( parts.length === 2 ) {
				sortBy( parts[ 0 ] === 'date' ? dateCol : nameCol, parts[ 0 ], parts[ 1 ] === 'asc' );
			}
		} );
	}

	if ( search ) {
		search.addEventListener( 'input', applyFilters );
	}

	rangeButtons.forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			range = button.getAttribute( 'data-bde-range' );
			rangeButtons.forEach( function ( other ) {
				other.classList.toggle( 'is-active', other === button );
				other.setAttribute( 'aria-pressed', other === button ? 'true' : 'false' );
			} );
			customBox.hidden = range !== 'custom';
			if ( range === 'custom' && ! fromInput.value ) {
				fromInput.focus();
			}
			applyFilters();
		} );
	} );
	[ fromInput, toInput ].forEach( function ( input ) {
		if ( input ) {
			input.addEventListener( 'change', applyFilters );
		}
	} );
	fieldFilters.forEach( function ( select ) {
		select.addEventListener( 'change', applyFilters );
	} );

	resetButtons.forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			if ( search ) {
				search.value = '';
			}
			fieldFilters.forEach( function ( select ) {
				select.value = '';
			} );
			fromInput.value = toInput.value = '';
			rangeButtons[ 0 ].click();
		} );
	} );

	/* Selection */

	tbody.addEventListener( 'change', function ( event ) {
		if ( event.target.matches( '[data-bde-check]' ) ) {
			update();
		}
	} );

	// Clicking anywhere on a row toggles it, except on links and the checkbox itself.
	tbody.addEventListener( 'click', function ( event ) {
		var row = event.target.closest( 'tr' );
		if ( ! row || event.target.closest( 'a, input, button' ) || window.getSelection().toString() ) {
			return;
		}
		var box = row.querySelector( '[data-bde-check]' );
		box.checked = ! box.checked;
		update();
	} );

	if ( checkAll ) {
		checkAll.addEventListener( 'change', function () {
			visibleRows().forEach( function ( row ) {
				row.querySelector( '[data-bde-check]' ).checked = checkAll.checked;
			} );
			update();
		} );
	}

	var clear = document.querySelector( '[data-bde-clear]' );
	if ( clear ) {
		clear.addEventListener( 'click', function () {
			rows.forEach( function ( row ) {
				row.querySelector( '[data-bde-check]' ).checked = false;
			} );
			update();
		} );
	}

	/* Export: all shown rows, or the selection */

	document.querySelectorAll( '[data-bde-export]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var list = button.getAttribute( 'data-bde-export' ) === 'selected' ? selectedRows() : visibleRows();
			if ( ! list.length || ! exportForm ) {
				return;
			}
			exportForm.elements.ids.value = list.length === total ? '' : list.map( function ( row ) {
				return row.getAttribute( 'data-id' );
			} ).join( ',' );
			exportForm.submit();
		} );
	} );

	/* Email selected: hand the selection to the composer */

	function syncAudience( selected ) {
		if ( ! audienceBox ) {
			return;
		}
		var selectedRadio = audienceBox.querySelector( 'input[value="selected"]' );
		var allRadio = audienceBox.querySelector( 'input[value="all"]' );
		var hidden = document.querySelector( '[data-bde-recipients]' );
		var list = document.querySelector( '[data-bde-recipient-list]' );
		var chips = document.querySelector( '[data-bde-recipient-chips]' );
		var hint = document.querySelector( '[data-bde-select-hint]' );

		selectedRadio.disabled = selected.length === 0;
		selectedRadio.parentNode.classList.toggle( 'is-disabled', selected.length === 0 );
		if ( ! selected.length && selectedRadio.checked ) {
			allRadio.checked = true;
		}
		hidden.value = selected.map( function ( row ) {
			return row.getAttribute( 'data-id' );
		} ).join( ',' );

		chips.innerHTML = '';
		selected.slice( 0, 12 ).forEach( function ( row ) {
			var li = document.createElement( 'li' );
			var name = row.getAttribute( 'data-label' ) || row.getAttribute( 'data-email' ) || '#' + row.getAttribute( 'data-id' );
			li.textContent = name;
			if ( row.getAttribute( 'data-email' ) && name !== row.getAttribute( 'data-email' ) ) {
				li.title = row.getAttribute( 'data-email' );
			}
			chips.appendChild( li );
		} );
		if ( selected.length > 12 ) {
			var more = document.createElement( 'li' );
			more.className = 'is-more';
			more.textContent = '+' + ( selected.length - 12 ) + ' more';
			chips.appendChild( more );
		}
		renderAudience();
		if ( hint ) {
			hint.hidden = selected.length > 0;
		}
		list.hidden = ! selectedRadio.checked;
	}

	function renderAudience() {
		if ( ! audienceBox ) {
			return;
		}
		var mode = audienceBox.querySelector( 'input:checked' ).value;
		audienceBox.querySelectorAll( 'label' ).forEach( function ( label ) {
			label.classList.toggle( 'is-active', label.querySelector( 'input' ).checked );
		} );
		var list = document.querySelector( '[data-bde-recipient-list]' );
		if ( list ) {
			list.hidden = mode !== 'selected';
		}
		var text = document.querySelector( '[data-bde-confirm-text]' );
		if ( text ) {
			text.textContent = text.getAttribute( mode === 'selected' ? 'data-selected' : 'data-all' );
		}
		// Sending to a selection works even before "send to all" would.
		var send = document.querySelector( '.bdo-compose__send' );
		if ( send && send.classList.contains( 'is-locked' ) ) {
			var locked = mode !== 'selected';
			send.querySelectorAll( 'input, button' ).forEach( function ( el ) {
				el.disabled = locked;
			} );
		}
	}

	if ( audienceBox ) {
		audienceBox.addEventListener( 'change', renderAudience );
	}

	var emailSelected = document.querySelector( '[data-bde-email-selected]' );
	if ( emailSelected && audienceBox ) {
		emailSelected.addEventListener( 'click', function () {
			audienceBox.querySelector( 'input[value="selected"]' ).checked = true;
			renderAudience();
			var tab = document.querySelector( '[data-bdo-view="email"]' );
			if ( tab ) {
				tab.click();
			}
			var subject = document.querySelector( '.bdo-compose__form input[name="subject"]' );
			if ( subject ) {
				subject.focus( { preventScroll: true } );
			}
			document.getElementById( 'bde-email' ).scrollIntoView( { behavior: 'smooth', block: 'start' } );
		} );
	}

	var changeSelection = document.querySelector( '[data-bde-change-selection]' );
	if ( changeSelection ) {
		changeSelection.addEventListener( 'click', function () {
			var tab = document.querySelector( '[data-bdo-view="registrants"]' );
			if ( tab ) {
				tab.click();
			}
		} );
	}

	update();
}() );
