( function () {
	'use strict';

	if ( typeof window.qrcode !== 'function' ) {
		return;
	}

	var QUIET = 4; // Blank modules around the code so scanners can find it.
	var INK = '#0b0d12';
	var RED = '#c8102e';
	var RED_LIGHT = '#ff5468';
	var DISPLAY = '"Big Shoulders", "Archivo Narrow", Impact, sans-serif';
	var SANS = 'Archivo, -apple-system, "Segoe UI", Roboto, sans-serif';

	/** Rounded rectangle as SVG path data. */
	function roundRect( x, y, w, h, r ) {
		return 'M' + ( x + r ) + ' ' + y + 'h' + ( w - 2 * r ) + 'a' + r + ' ' + r + ' 0 0 1 ' + r + ' ' + r +
			'v' + ( h - 2 * r ) + 'a' + r + ' ' + r + ' 0 0 1 ' + -r + ' ' + r +
			'h' + -( w - 2 * r ) + 'a' + r + ' ' + r + ' 0 0 1 ' + -r + ' ' + -r +
			'v' + -( h - 2 * r ) + 'a' + r + ' ' + r + ' 0 0 1 ' + r + ' ' + -r + 'z';
	}

	/**
	 * The code in the BusinessDay style: round dots, corner eyes with red centres
	 * and a small BD badge in the middle. High error correction keeps it readable
	 * with the badge covering a few modules. The eyes stay almost square: scanners
	 * look for their exact shape, and well-rounded eyes stop some phones reading it.
	 */
	function toSvg( text ) {
		var qr = window.qrcode( 0, 'H' );
		qr.addData( text );
		qr.make();

		var n = qr.getModuleCount();
		var size = n + QUIET * 2;
		var badge = Math.max( 5, Math.round( n * 0.2 ) | 1 ); // Odd, so it centres on a module.
		var bFrom = ( n - badge ) / 2;
		var bTo = bFrom + badge;

		function isEye( row, col ) {
			return ( row < 7 && col < 7 ) || ( row < 7 && col >= n - 7 ) || ( row >= n - 7 && col < 7 );
		}

		var dots = '';
		for ( var row = 0; row < n; row++ ) {
			for ( var col = 0; col < n; col++ ) {
				if ( ! qr.isDark( row, col ) || isEye( row, col ) ) {
					continue;
				}
				if ( row >= bFrom - 1 && row < bTo + 1 && col >= bFrom - 1 && col < bTo + 1 ) {
					continue;
				}
				var cx = col + QUIET + 0.5;
				var cy = row + QUIET + 0.5;
				dots += 'M' + ( cx - 0.46 ) + ' ' + cy + 'a.46 .46 0 1 0 .92 0a.46 .46 0 1 0 -.92 0';
			}
		}

		var eyes = '';
		var pupils = '';
		[ [ 0, 0 ], [ n - 7, 0 ], [ 0, n - 7 ] ].forEach( function ( at ) {
			var x = at[ 0 ] + QUIET;
			var y = at[ 1 ] + QUIET;
			eyes += roundRect( x, y, 7, 7, 0.22 ) + roundRect( x + 1, y + 1, 5, 5, 0.14 );
			pupils += roundRect( x + 2, y + 2, 3, 3, 0.09 );
		} );

		var bx = bFrom + QUIET;
		var inner = badge - 1;
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + size + ' ' + size + '">' +
			'<rect width="' + size + '" height="' + size + '" fill="#ffffff"/>' +
			'<path d="' + dots + '" fill="' + INK + '"/>' +
			'<path d="' + eyes + '" fill="' + INK + '" fill-rule="evenodd"/>' +
			'<path d="' + pupils + '" fill="' + RED + '"/>' +
			'<path d="' + roundRect( bx + 0.5, bx + 0.5, inner, inner, inner * 0.24 ) + '" fill="' + RED + '"/>' +
			'<text x="' + ( bx + badge / 2 ) + '" y="' + ( bx + badge / 2 ) + '" dy=".35em" text-anchor="middle" fill="#ffffff" ' +
			'font-family="Arial Black, Arial, Helvetica, sans-serif" font-weight="900" font-size="' + ( inner * 0.48 ) + '" letter-spacing="-.04em">BD</text>' +
			'</svg>';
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

	function loadImage( src, cors ) {
		return new Promise( function ( resolve ) {
			var image = new Image();
			if ( cors ) {
				image.crossOrigin = 'anonymous';
			}
			image.onload = function () {
				resolve( image );
			};
			image.onerror = function () {
				resolve( null );
			};
			image.src = src;
		} );
	}

	function svgImage( svg ) {
		return loadImage( 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent( svg ) );
	}

	function downloadPng( svg, filename ) {
		svgImage( svg ).then( function ( image ) {
			var canvas = document.createElement( 'canvas' );
			canvas.width = canvas.height = 1200;
			canvas.getContext( '2d' ).drawImage( image, 0, 0, 1200, 1200 );
			canvas.toBlob( function ( blob ) {
				save( blob, filename + '.png' );
			}, 'image/png' );
		} );
	}

	/* ---- Flyer ------------------------------------------------------------ */

	var W = 1748; // A5 at 300 dpi (or A4 at about 210 dpi): crisp in print and on phones.
	var H = 2480;
	var SIDE = 110;

	function fontsReady() {
		if ( ! document.fonts || ! document.fonts.load ) {
			return Promise.resolve();
		}
		return Promise.all( [
			document.fonts.load( '800 120px "Big Shoulders"' ),
			document.fonts.load( '800 40px Archivo' ),
			document.fonts.load( '500 40px Archivo' ),
		] ).catch( function () {} );
	}

	function setFont( ctx, weight, size, family, spacing ) {
		ctx.font = weight + ' ' + size + 'px ' + family;
		if ( 'letterSpacing' in ctx ) {
			ctx.letterSpacing = ( spacing || 0 ) + 'px';
		}
	}

	/** Splits text into lines no wider than max; the last allowed line gets an ellipsis. */
	function wrap( ctx, text, max, limit ) {
		var words = String( text ).split( /\s+/ ).filter( Boolean );
		var lines = [];
		var line = '';
		words.forEach( function ( word ) {
			var next = line ? line + ' ' + word : word;
			if ( line && ctx.measureText( next ).width > max ) {
				lines.push( line );
				line = word;
			} else {
				line = next;
			}
		} );
		if ( line ) {
			lines.push( line );
		}
		if ( limit && lines.length > limit ) {
			lines = lines.slice( 0, limit );
			var last = lines[ limit - 1 ];
			while ( last && ctx.measureText( last + '…' ).width > max ) {
				last = last.slice( 0, -1 );
			}
			lines[ limit - 1 ] = last.replace( /\s+$/, '' ) + '…';
		}
		return lines;
	}

	function roundRectPath( ctx, x, y, w, h, r ) {
		ctx.beginPath();
		ctx.moveTo( x + r, y );
		ctx.arcTo( x + w, y, x + w, y + h, r );
		ctx.arcTo( x + w, y + h, x, y + h, r );
		ctx.arcTo( x, y + h, x, y, r );
		ctx.arcTo( x, y, x + w, y, r );
		ctx.closePath();
	}

	function drawCover( ctx, image, x, y, w, h ) {
		var scale = Math.max( w / image.width, h / image.height );
		var dw = image.width * scale;
		var dh = image.height * scale;
		ctx.drawImage( image, x + ( w - dw ) / 2, y + ( h - dh ) / 2, dw, dh );
	}

	/** Diagonal pin-stripes, the texture used across the site's dark panels. */
	function stripes( ctx, x, y, w, h, alpha ) {
		ctx.save();
		ctx.beginPath();
		ctx.rect( x, y, w, h );
		ctx.clip();
		ctx.strokeStyle = 'rgba(255,255,255,' + alpha + ')';
		ctx.lineWidth = 2;
		for ( var i = -h; i < w; i += 34 ) {
			ctx.beginPath();
			ctx.moveTo( x + i, y + h );
			ctx.lineTo( x + i + h, y );
			ctx.stroke();
		}
		ctx.restore();
	}

	/** The top half: the event's own poster in a tilted frame, or made-up artwork when there is none. */
	function drawStage( ctx, data, image, top, height ) {
		ctx.save();
		ctx.beginPath();
		ctx.rect( 0, top, W, height );
		ctx.clip();

		var glow = ctx.createRadialGradient( W * 0.88, top, 0, W * 0.88, top, W * 0.8 );
		glow.addColorStop( 0, 'rgba(200,16,46,0.6)' );
		glow.addColorStop( 1, 'rgba(200,16,46,0)' );

		if ( image ) {
			if ( 'filter' in ctx ) {
				ctx.filter = 'blur(40px) saturate(1.2)';
			}
			drawCover( ctx, image, -80, top - 80, W + 160, height + 160 );
			ctx.filter = 'none';
			ctx.fillStyle = 'rgba(11,13,18,0.62)';
			ctx.fillRect( 0, top, W, height );
			ctx.fillStyle = glow;
			ctx.fillRect( 0, top, W, height );
			stripes( ctx, 0, top, W, height, 0.05 );

			var maxW = W - SIDE * 2 - 120;
			var maxH = height - 170;
			var scale = Math.min( maxW / image.width, maxH / image.height );
			var w = image.width * scale;
			var h = image.height * scale;
			ctx.translate( W / 2, top + height / 2 + 10 );
			ctx.rotate( -1.6 * Math.PI / 180 );
			ctx.shadowColor = 'rgba(0,0,0,0.55)';
			ctx.shadowBlur = 70;
			ctx.shadowOffsetY = 30;
			ctx.fillStyle = '#ffffff';
			ctx.fillRect( -w / 2 - 16, -h / 2 - 16, w + 32, h + 32 );
			ctx.shadowColor = 'transparent';
			ctx.drawImage( image, -w / 2, -h / 2, w, h );
		} else {
			var bg = ctx.createLinearGradient( 0, top, W * 0.4, top + height );
			bg.addColorStop( 0, '#232838' );
			bg.addColorStop( 1, '#06070b' );
			ctx.fillStyle = bg;
			ctx.fillRect( 0, top, W, height );
			ctx.fillStyle = glow;
			ctx.fillRect( 0, top, W, height );
			stripes( ctx, 0, top, W, height, 0.05 );

			// Rings.
			ctx.strokeStyle = 'rgba(255,255,255,0.12)';
			ctx.lineWidth = 3;
			[ 420, 620 ].forEach( function ( r ) {
				ctx.beginPath();
				ctx.arc( W * 0.86, top + height * 0.18, r, 0, Math.PI * 2 );
				ctx.stroke();
			} );

			// Slanted red band.
			ctx.save();
			ctx.translate( W / 2, top + height * 0.62 );
			ctx.rotate( -9 * Math.PI / 180 );
			ctx.fillStyle = 'rgba(200,16,46,0.9)';
			ctx.fillRect( -W, -95, W * 2, 190 );
			ctx.restore();

			// Giant outlined year.
			if ( data.year ) {
				setFont( ctx, 900, 640, DISPLAY, -10 );
				ctx.textAlign = 'center';
				ctx.textBaseline = 'alphabetic';
				ctx.strokeStyle = 'rgba(255,255,255,0.14)';
				ctx.lineWidth = 4;
				ctx.strokeText( data.year, W / 2, top + height - 40 );
			}

			// "Save the date", as large as it fits.
			var words = String( data.stage ).toUpperCase().split( ' ' );
			var lines = words.length > 2 ? [ words.slice( 0, -1 ).join( ' ' ), words[ words.length - 1 ] ] : words;
			var size = 330;
			setFont( ctx, 900, size, DISPLAY, 2 );
			while ( size > 120 && Math.max.apply( null, lines.map( function ( l ) {
				return ctx.measureText( l ).width;
			} ) ) > W - SIDE * 2 ) {
				size -= 10;
				setFont( ctx, 900, size, DISPLAY, 2 );
			}
			ctx.fillStyle = '#ffffff';
			ctx.textAlign = 'left';
			ctx.shadowColor = 'rgba(0,0,0,0.35)';
			ctx.shadowBlur = 30;
			var y0 = top + height / 2 - ( lines.length * size * 0.86 ) / 2 + size * 0.78;
			lines.forEach( function ( l, i ) {
				ctx.fillText( l, SIDE, y0 + i * size * 0.86 );
			} );
			ctx.shadowColor = 'transparent';
		}
		ctx.restore();

		// Fade into the panel below.
		var fade = ctx.createLinearGradient( 0, top + height - 220, 0, top + height );
		fade.addColorStop( 0, 'rgba(11,13,18,0)' );
		fade.addColorStop( 1, INK );
		ctx.fillStyle = fade;
		ctx.fillRect( 0, top + height - 220, W, 220 );
	}

	function drawFlyer( data, qrImage, image ) {
		var canvas = document.createElement( 'canvas' );
		canvas.width = W;
		canvas.height = H;
		var ctx = canvas.getContext( '2d' );
		ctx.textBaseline = 'alphabetic';

		ctx.fillStyle = INK;
		ctx.fillRect( 0, 0, W, H );

		// Header: brand, and the date in a red pill.
		setFont( ctx, 800, 50, SANS, 0 );
		ctx.fillStyle = '#ffffff';
		ctx.textAlign = 'left';
		ctx.fillText( data.brand, SIDE, 100 );
		var brandW = ctx.measureText( data.brand + ' ' ).width;
		setFont( ctx, 500, 50, SANS, 0 );
		ctx.fillStyle = 'rgba(255,255,255,0.62)';
		ctx.fillText( data.sub, SIDE + brandW, 100 );

		if ( data.day ) {
			var pill = ( data.day + ' ' + data.month + ' ' + data.year ).toUpperCase();
			setFont( ctx, 800, 34, SANS, 4 );
			var pw = ctx.measureText( pill ).width + 64;
			ctx.fillStyle = RED;
			roundRectPath( ctx, W - SIDE - pw, 46, pw, 76, 38 );
			ctx.fill();
			ctx.fillStyle = '#ffffff';
			ctx.textAlign = 'center';
			ctx.fillText( pill, W - SIDE - pw / 2 + 2, 97 );
		}

		var stageTop = 170;
		var stageH = 1060;
		drawStage( ctx, data, image, stageTop, stageH );

		// Faint year behind the details.
		var panelTop = stageTop + stageH;
		if ( data.year ) {
			setFont( ctx, 900, 560, DISPLAY, -8 );
			ctx.textAlign = 'left';
			ctx.strokeStyle = 'rgba(255,255,255,0.05)';
			ctx.lineWidth = 3;
			ctx.strokeText( data.year, SIDE - 30, H - 150 );
		}

		// Kicker.
		var y = panelTop + 70;
		ctx.fillStyle = RED;
		ctx.fillRect( SIDE, y - 32, 70, 8 );
		setFont( ctx, 800, 40, SANS, 6 );
		ctx.fillStyle = RED_LIGHT;
		ctx.textAlign = 'left';
		ctx.fillText( String( data.kicker ).toUpperCase(), SIDE + 96, y - 14 );

		// Title, the biggest size that fits three lines in the space.
		var title = String( data.title ).toUpperCase();
		var size = 200;
		var lines;
		for ( ; size >= 70; size -= 6 ) {
			setFont( ctx, 800, size, DISPLAY, 1 );
			lines = wrap( ctx, title, W - SIDE * 2 );
			if ( lines.length <= 3 && lines.length * size * 0.9 <= 370 ) {
				break;
			}
		}
		lines = wrap( ctx, title, W - SIDE * 2, 3 );
		ctx.fillStyle = '#ffffff';
		y += 20;
		lines.forEach( function ( line ) {
			y += size * 0.9;
			ctx.fillText( line, SIDE, y );
		} );

		// QR tile on the right, with red viewfinder corners and a label.
		var tile = 540;
		var tx = W - SIDE - tile;
		var ty = H - 140 - 110 - tile;
		ctx.save();
		ctx.shadowColor = 'rgba(0,0,0,0.5)';
		ctx.shadowBlur = 60;
		ctx.shadowOffsetY = 20;
		ctx.fillStyle = '#ffffff';
		roundRectPath( ctx, tx, ty, tile, tile, 40 );
		ctx.fill();
		ctx.restore();
		ctx.drawImage( qrImage, tx + 12, ty + 12, tile - 24, tile - 24 );

		ctx.strokeStyle = RED;
		ctx.lineWidth = 12;
		ctx.lineCap = 'round';
		var g = 30;
		var arm = 90;
		[ [ tx - g, ty - g, 1, 1 ], [ tx + tile + g, ty - g, -1, 1 ], [ tx - g, ty + tile + g, 1, -1 ], [ tx + tile + g, ty + tile + g, -1, -1 ] ].forEach( function ( c ) {
			ctx.beginPath();
			ctx.moveTo( c[ 0 ], c[ 1 ] + arm * c[ 3 ] );
			ctx.lineTo( c[ 0 ], c[ 1 ] );
			ctx.lineTo( c[ 0 ] + arm * c[ 2 ], c[ 1 ] );
			ctx.stroke();
		} );

		setFont( ctx, 800, 36, SANS, 5 );
		var scan = String( data.scan ).toUpperCase();
		var sw = ctx.measureText( scan ).width + 80;
		ctx.fillStyle = RED;
		roundRectPath( ctx, tx + tile / 2 - sw / 2, ty + tile - 40, sw, 80, 40 );
		ctx.fill();
		ctx.fillStyle = '#ffffff';
		ctx.textAlign = 'center';
		ctx.fillText( scan, tx + tile / 2 + 3, ty + tile + 13 );

		// Details on the left: date block, then when and where.
		var left = SIDE;
		var colW = tx - g - 60 - SIDE;
		var dy = ty;
		ctx.textAlign = 'left';
		if ( data.day ) {
			ctx.save();
			roundRectPath( ctx, SIDE, dy, 220, 240, 28 );
			ctx.clip();
			ctx.fillStyle = '#ffffff';
			ctx.fillRect( SIDE, dy, 220, 240 );
			ctx.fillStyle = RED;
			ctx.fillRect( SIDE, dy + 180, 220, 60 );
			ctx.restore();
			ctx.fillStyle = INK;
			ctx.textAlign = 'center';
			setFont( ctx, 900, 170, DISPLAY, 0 );
			ctx.fillText( data.day, SIDE + 110, dy + 160 );
			ctx.fillStyle = '#ffffff';
			setFont( ctx, 800, 34, SANS, 6 );
			ctx.fillText( String( data.month ).toUpperCase(), SIDE + 113, dy + 224 );
			ctx.textAlign = 'left';
			left = SIDE + 260;
		}

		var textW = colW - ( left - SIDE );
		var ly = dy + 44;
		if ( data.date ) {
			setFont( ctx, 800, 44, SANS, 0 );
			ctx.fillStyle = '#ffffff';
			wrap( ctx, data.date, textW, 2 ).forEach( function ( line ) {
				ctx.fillText( line, left, ly );
				ly += 56;
			} );
		}
		setFont( ctx, 500, 38, SANS, 0 );
		ctx.fillStyle = 'rgba(255,255,255,0.7)';
		if ( data.time ) {
			ctx.fillText( data.time, left, ly );
			ly += 52;
		}
		[ data.venue, data.city ].filter( Boolean ).forEach( function ( part, i ) {
			if ( i ) {
				ctx.fillStyle = '#ffffff';
				setFont( ctx, 700, 38, SANS, 0 );
			}
			wrap( ctx, part, textW, 2 ).forEach( function ( line ) {
				ctx.fillText( line, left, ly );
				ly += 50;
			} );
		} );

		// Call to action, sitting on the bottom of the QR tile.
		var cy = ty + tile;
		var cta = String( data.cta ).toUpperCase() + ' →';
		var ctaSize = 100;
		setFont( ctx, 900, ctaSize, DISPLAY, 1 );
		while ( ctaSize > 50 && ctx.measureText( cta ).width > colW ) {
			ctaSize -= 6;
			setFont( ctx, 900, ctaSize, DISPLAY, 1 );
		}
		ctx.fillStyle = '#ffffff';
		ctx.fillText( cta, SIDE, cy - 64 );
		setFont( ctx, 600, 32, SANS, 0 );
		ctx.fillStyle = 'rgba(255,255,255,0.62)';
		wrap( ctx, data.link, colW, 1 ).forEach( function ( line ) {
			ctx.fillText( line, SIDE, cy + 2 );
		} );

		// Footer bar.
		ctx.fillStyle = RED;
		ctx.fillRect( 0, H - 140, W, 140 );
		stripes( ctx, 0, H - 140, W, 140, 0.08 );
		setFont( ctx, 800, 36, SANS, 8 );
		ctx.fillStyle = '#ffffff';
		ctx.textAlign = 'left';
		ctx.fillText( ( data.brand + ' ' + data.sub ).toUpperCase(), SIDE, H - 57 );
		setFont( ctx, 600, 34, SANS, 0 );
		ctx.textAlign = 'right';
		ctx.fillText( String( data.link ).split( '/' )[ 0 ], W - SIDE, H - 57 );

		return canvas;
	}

	/** Builds the flyer once per code; falls back to the made-up artwork if the poster cannot be used. */
	function flyer( wrap, svg ) {
		if ( ! wrap.bdeFlyer ) {
			var data = JSON.parse( wrap.getAttribute( 'data-bde-flyer' ) || '{}' );
			wrap.bdeFlyer = Promise.all( [ fontsReady(), svgImage( svg ), data.image ? loadImage( data.image, true ) : null ] )
				.then( function ( parts ) {
					var canvas = drawFlyer( data, parts[ 1 ], parts[ 2 ] );
					try {
						canvas.toDataURL( 'image/png', 0 );
					} catch ( e ) {
						canvas = drawFlyer( data, parts[ 1 ], null ); // Poster from another domain without CORS.
					}
					return canvas;
				} );
		}
		return wrap.bdeFlyer;
	}

	document.querySelectorAll( '[data-bde-qr]' ).forEach( function ( wrap ) {
		var target = wrap.querySelector( '[data-bde-qr-code]' );
		var svg = toSvg( wrap.getAttribute( 'data-bde-qr' ) );
		var name = wrap.getAttribute( 'data-bde-qr-name' ) || 'event';
		var preview = wrap.querySelector( '[data-bde-flyer-preview]' );

		target.innerHTML = svg;

		wrap.querySelectorAll( '[data-bde-qr-download]' ).forEach( function ( button ) {
			var kind = button.getAttribute( 'data-bde-qr-download' );
			button.hidden = false;
			button.addEventListener( 'click', function () {
				if ( 'svg' === kind ) {
					save( new Blob( [ svg ], { type: 'image/svg+xml' } ), name + '-qr-code.svg' );
				} else if ( 'png' === kind ) {
					downloadPng( svg, name + '-qr-code' );
				} else {
					button.disabled = true;
					button.setAttribute( 'aria-busy', 'true' );
					flyer( wrap, svg ).then( function ( canvas ) {
						canvas.toBlob( function ( blob ) {
							save( blob, name + '-flyer.png' );
							button.disabled = false;
							button.removeAttribute( 'aria-busy' );
						}, 'image/png' );
					} );
				}
			} );
		} );

		if ( preview ) {
			flyer( wrap, svg ).then( function ( canvas ) {
				canvas.setAttribute( 'role', 'img' );
				canvas.setAttribute( 'aria-label', wrap.querySelector( '.bde-qr__flyer' ).textContent.trim() );
				preview.appendChild( canvas );
				preview.hidden = false;
			} );
		}
	} );
}() );
