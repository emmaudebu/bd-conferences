( function ( $ ) {
	'use strict';

	// Gallery editor: upload many photos at once, reorder by dragging, captions, cover, event link.
	var data = window.bdgAdmin;
	var t = data.i18n;
	var $grid = $( '[data-bdg-grid]' );
	if ( ! $grid.length ) {
		return;
	}
	var ids = document.querySelector( '[data-bdg-ids]' );
	var coverInput = document.querySelector( '[data-bdg-cover]' );
	var drop = document.querySelector( '[data-bdg-drop]' );
	var fileInput = document.querySelector( '[data-bdg-file]' );
	var status = document.querySelector( '[data-bdg-status]' );
	var errors = document.querySelector( '[data-bdg-errors]' );
	var empty = document.querySelector( '[data-bdg-empty]' );
	var template = document.getElementById( 'tmpl-bdg-tile' ).innerHTML;
	var pending = 0;
	var queue = [];
	var active = 0;

	function tiles() {
		return $grid.children( '.bdg-tile' ).toArray();
	}

	function sync() {
		var list = tiles().filter( function ( li ) {
			return +li.getAttribute( 'data-id' ) > 0;
		} ).map( function ( li ) {
			return li.getAttribute( 'data-id' );
		} );
		ids.value = list.join( ',' );

		// The first photo is the cover until another is chosen.
		var cover = +coverInput.value;
		if ( list.length && list.indexOf( String( cover ) ) === -1 ) {
			setCover( list[ 0 ], true );
			return;
		}
		if ( ! list.length ) {
			coverInput.value = -1;
			$( '[data-bdg-cover-preview] img' ).remove();
		}
		var label = list.length + ' ' + ( list.length === 1 ? t.photo : t.photos );
		$( '[data-bdg-count]' ).text( list.length );
		$( '[data-bdg-cover-count]' ).text( label );
		$( '[data-bdg-glance]' ).text( list.length );
		empty.hidden = tiles().length > 0;
		$( '[data-bdg-reverse]' ).prop( 'hidden', list.length < 2 );
	}

	function setCover( id, quiet ) {
		coverInput.value = id;
		tiles().forEach( function ( li ) {
			li.classList.toggle( 'is-cover', li.getAttribute( 'data-id' ) === String( id ) );
		} );
		var tile = $grid.children( '[data-id="' + id + '"]' );
		var src = tile.find( 'img' ).attr( 'data-large' ) || tile.find( 'img' ).attr( 'src' );
		var box = $( '[data-bdg-cover-preview]' );
		var img = box.find( 'img' );
		if ( ! img.length ) {
			img = $( '<img alt="">' ).prependTo( box );
		}
		img.attr( { src: src, srcset: '' } );
		if ( ! quiet ) {
			box.addClass( 'is-flash' );
			setTimeout( function () {
				box.removeClass( 'is-flash' );
			}, 500 );
		}
		sync();
	}

	function makeTile( id, src, caption ) {
		var li = $( template.replace( /bdg_captions\[0\]/g, 'bdg_captions[' + id + ']' ) );
		li.attr( 'data-id', id );
		li.find( 'img' ).attr( 'src', src );
		li.find( '.bdg-tile__caption' ).val( caption || '' );
		return li;
	}

	function addAttachment( attachment ) {
		if ( $grid.children( '[data-id="' + attachment.id + '"]' ).length ) {
			return;
		}
		var sizes = attachment.sizes || {};
		var src = ( sizes.medium || sizes.thumbnail || sizes.full || {} ).url || attachment.url;
		var li = makeTile( attachment.id, src, attachment.caption );
		li.find( 'img' ).attr( 'data-large', ( sizes.medium_large || sizes.large || sizes.full || {} ).url || src );
		$grid.append( li );
	}

	function showError( name, message ) {
		var li = document.createElement( 'li' );
		li.textContent = '“' + name + '” ' + message;
		errors.appendChild( li );
		errors.hidden = false;
	}

	function updateStatus() {
		status.textContent = pending ? t.uploading + '… ' + pending : '';
		drop.classList.toggle( 'is-busy', pending > 0 );
	}

	/* Upload: three at a time, each with its own placeholder tile and progress bar. */

	function next() {
		while ( active < 3 && queue.length ) {
			upload( queue.shift() );
		}
	}

	function upload( item ) {
		active++;
		var form = new FormData();
		form.append( 'name', item.file.name );
		form.append( 'action', 'upload-attachment' );
		form.append( '_wpnonce', data.nonce );
		if ( data.postId ) {
			form.append( 'post_id', data.postId );
		}
		form.append( 'async-upload', item.file );

		var xhr = new XMLHttpRequest();
		xhr.open( 'POST', data.uploadUrl );
		xhr.upload.addEventListener( 'progress', function ( event ) {
			if ( event.lengthComputable ) {
				item.tile.find( '.bdg-tile__bar i' ).css( 'width', Math.round( event.loaded / event.total * 100 ) + '%' );
			}
		} );
		xhr.onload = function () {
			var result = null;
			try {
				result = JSON.parse( xhr.responseText );
			} catch ( e ) {}
			if ( result && result.success ) {
				var a = result.data;
				var sizes = a.sizes || {};
				var real = makeTile( a.id, ( sizes.medium || sizes.thumbnail || sizes.full || {} ).url || a.url, '' );
				real.find( 'img' ).attr( 'data-large', ( sizes.medium_large || sizes.large || sizes.full || {} ).url || a.url );
				item.tile.replaceWith( real );
			} else {
				item.tile.remove();
				showError( item.file.name, result && result.data && result.data.message ? result.data.message : t.failed );
			}
			done();
		};
		xhr.onerror = function () {
			item.tile.remove();
			showError( item.file.name, t.failed );
			done();
		};
		xhr.send( form );
	}

	function done() {
		active--;
		pending--;
		updateStatus();
		sync();
		next();
	}

	function addFiles( files ) {
		Array.prototype.forEach.call( files, function ( file ) {
			if ( ! /^image\//.test( file.type ) ) {
				showError( file.name, t.notImage );
				return;
			}
			if ( data.maxBytes && file.size > data.maxBytes ) {
				showError( file.name, t.tooBig );
				return;
			}
			var tile = makeTile( 0, '', '' ).addClass( 'is-uploading' );
			tile.find( '.bdg-tile__caption' ).remove();
			tile.find( '.bdg-tile__img' ).append( '<span class="bdg-tile__bar"><i></i></span>' );
			var reader = new FileReader();
			reader.onload = function () {
				tile.find( 'img' ).attr( 'src', reader.result );
			};
			if ( file.size < 15 * 1048576 ) {
				reader.readAsDataURL( file );
			}
			$grid.append( tile );
			queue.push( { file: file, tile: tile } );
			pending++;
		} );
		empty.hidden = tiles().length > 0;
		updateStatus();
		next();
	}

	fileInput.addEventListener( 'change', function () {
		errors.innerHTML = '';
		errors.hidden = true;
		addFiles( fileInput.files );
		fileInput.value = '';
	} );

	[ 'dragenter', 'dragover' ].forEach( function ( type ) {
		drop.addEventListener( type, function ( event ) {
			event.preventDefault();
			drop.classList.add( 'is-over' );
		} );
	} );
	[ 'dragleave', 'drop' ].forEach( function ( type ) {
		drop.addEventListener( type, function () {
			drop.classList.remove( 'is-over' );
		} );
	} );
	drop.addEventListener( 'drop', function ( event ) {
		event.preventDefault();
		errors.innerHTML = '';
		errors.hidden = true;
		addFiles( event.dataTransfer.files );
	} );

	window.addEventListener( 'beforeunload', function ( event ) {
		if ( pending ) {
			event.preventDefault();
			event.returnValue = t.leave;
		}
	} );
	$( 'form#post' ).on( 'submit', function ( event ) {
		if ( pending && ! window.confirm( t.leave ) ) {
			event.preventDefault();
		}
	} );

	/* Media Library: pick photos already uploaded. */

	var frame = null;
	$( '[data-bdg-library]' ).on( 'click', function () {
		if ( ! frame ) {
			frame = wp.media( {
				title: t.choose,
				button: { text: t.chooseBtn },
				library: { type: 'image' },
				multiple: 'add'
			} );
			frame.on( 'select', function () {
				frame.state().get( 'selection' ).each( function ( attachment ) {
					addAttachment( attachment.toJSON() );
				} );
				sync();
			} );
		}
		frame.open();
	} );

	/* Tiles: reorder, cover, remove. */

	$grid.sortable( {
		items: '> .bdg-tile:not(.is-uploading)',
		handle: '.bdg-tile__img',
		placeholder: 'bdg-tile bdg-tile--placeholder',
		tolerance: 'pointer',
		update: sync
	} );

	$grid.on( 'click', '[data-bdg-make-cover]', function () {
		setCover( $( this ).closest( '.bdg-tile' ).attr( 'data-id' ) );
	} );

	$grid.on( 'click', '[data-bdg-remove]', function () {
		if ( window.confirm( t.remove ) ) {
			$( this ).closest( '.bdg-tile' ).remove();
			sync();
		}
	} );

	$( '[data-bdg-reverse]' ).on( 'click', function () {
		$grid.append( tiles().reverse() );
		sync();
	} );

	/* Cover preview title and the linked event's date and venue. */

	$( '[data-bdg-title]' ).on( 'input', function () {
		$( '[data-bdg-cover-title]' ).text( this.value || 'Gallery name' );
	} );

	$( '[data-bdg-event]' ).on( 'change', function () {
		var option = this.options[ this.selectedIndex ];
		var linked = this.value !== '0';
		$( '[data-bdg-from-event]' ).prop( 'hidden', ! linked );
		$( '[data-bdg-where]' ).attr( 'placeholder', linked && option.getAttribute( 'data-where' ) ? option.getAttribute( 'data-where' ) : 'e.g. Eko Hotel, Lagos' );
		$( '[data-bdg-date]' ).attr( 'data-event-value', linked ? option.getAttribute( 'data-date' ) : '' );
	} );

	sync();
}( jQuery ) );
