( function () {
	'use strict';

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
			: 'Showing ' + visible + ' of ' + total + ' registrants';
	}

	// Sort by clicking a column heading; click again to reverse.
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
				var result;
				if ( type === 'number' ) {
					result = ( parseFloat( x ) || 0 ) - ( parseFloat( y ) || 0 );
				} else {
					result = x.localeCompare( y, undefined, { numeric: true, sensitivity: 'base' } );
				}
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
