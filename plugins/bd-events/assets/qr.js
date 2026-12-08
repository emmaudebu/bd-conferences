( function () {
	'use strict';

	if ( typeof window.qrcode !== 'function' ) {
		return;
	}

	var QUIET = 4; // Blank modules around the code so scanners can find it.

	function toSvg( text ) {
		var qr = window.qrcode( 0, 'M' );
		qr.addData( text );
		qr.make();

		var count = qr.getModuleCount();
		var size = count + QUIET * 2;
		var path = '';
		for ( var row = 0; row < count; row++ ) {
			for ( var col = 0; col < count; col++ ) {
				if ( qr.isDark( row, col ) ) {
					path += 'M' + ( col + QUIET ) + ' ' + ( row + QUIET ) + 'h1v1h-1z';
				}
			}
		}
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + size + ' ' + size + '" shape-rendering="crispEdges">' +
			'<rect width="' + size + '" height="' + size + '" fill="#ffffff"/>' +
			'<path d="' + path + '" fill="#0b0d12"/></svg>';
	}

	function save( blob, filename ) {
		var link = document.createElement( 'a' );
		link.href = URL.createObjectURL( blob );
		link.download = filename;
		document.body.appendChild( link );
		link.click();
		link.remove();
		window.setTimeout( function () {
			URL.revokeObjectURL( link.href );
		}, 1000 );
	}

	function downloadPng( svg, filename ) {
		var image = new Image();
		image.onload = function () {
			var canvas = document.createElement( 'canvas' );
			canvas.width = canvas.height = 1200;
			var context = canvas.getContext( '2d' );
			context.imageSmoothingEnabled = false;
			context.drawImage( image, 0, 0, 1200, 1200 );
			canvas.toBlob( function ( blob ) {
				save( blob, filename + '.png' );
			}, 'image/png' );
		};
		image.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent( svg );
	}

	document.querySelectorAll( '[data-bde-qr]' ).forEach( function ( wrap ) {
		var target = wrap.querySelector( '[data-bde-qr-code]' );
		var svg = toSvg( wrap.getAttribute( 'data-bde-qr' ) );
		var name = wrap.getAttribute( 'data-bde-qr-name' ) || 'event-qr-code';

		target.innerHTML = svg;

		wrap.querySelectorAll( '[data-bde-qr-download]' ).forEach( function ( button ) {
			button.hidden = false;
			button.addEventListener( 'click', function () {
				if ( button.getAttribute( 'data-bde-qr-download' ) === 'svg' ) {
					save( new Blob( [ svg ], { type: 'image/svg+xml' } ), name + '.svg' );
				} else {
					downloadPng( svg, name );
				}
			} );
		} );
	} );
}() );
