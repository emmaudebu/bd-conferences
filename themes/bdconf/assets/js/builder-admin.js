/**
 * Page builder: the page itself is the canvas (an iframe drawn for editing).
 * Words are typed straight onto it, sections are dragged in from the panel, and
 * settings that can't be typed (links, photos, layout) sit in the panel.
 */
( function ( $ ) {
	'use strict';

	var data = window.bdpbData;
	var root = $( '[data-bdpbx]' );
	if ( ! root.length || ! data ) {
		return;
	}

	var t = data.i18n;
	var state = {
		page: data.details,
		header: data.page.header,
		sections: data.page.sections
	};
	var thumbs = data.thumbs || {};
	var frame = root.find( '[data-bdpbx-frame]' );
	var stage = root.find( '[data-bdpbx-stage]' );
	var body = root.find( '[data-bdpbx-body]' );
	var inline = { text: true, textarea: true, rich: true };
	var doc = null;
	var view = 'add'; // add, layers, page or section.
	var selected = null; // A section id, 'header' or null.
	var insertAt = null; // Where "Add" puts the next section, when a + was clicked.
	var dragging = null; // { type } from the panel, or { id } from a section's handle.
	var status = data.status;
	var dirty = false;
	var seq = {};
	var timers = {};
	var uid = 0;

	/* Helpers ------------------------------------------------------------------ */

	function clone( value ) {
		return JSON.parse( JSON.stringify( value ) );
	}

	function newId() {
		return Math.random().toString( 36 ).slice( 2, 10 );
	}

	function esc( text ) {
		return String( text ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function icon( name ) {
		return data.icons[ name ] || '';
	}

	function find( id ) {
		for ( var i = 0; i < state.sections.length; i++ ) {
			if ( state.sections[ i ].id === id ) {
				return i;
			}
		}
		return -1;
	}

	function section( id ) {
		return state.sections[ find( id ) ];
	}

	function sectionData( id ) {
		if ( id === 'header' ) {
			return state.header;
		}
		var s = section( id );
		return s ? s.data : null;
	}

	function label( id ) {
		return id === 'header' ? t.header : data.types[ section( id ).type ].label;
	}

	/* "items.2.name" style paths into a section's values. */
	function setPath( obj, path, value ) {
		var keys = path.split( '.' );
		var last = keys.pop();
		var target = keys.reduce( function ( o, k ) {
			return o ? o[ k ] : o;
		}, obj );
		if ( target ) {
			target[ last ] = value;
		}
	}

	function fieldId() {
		uid += 1;
		return 'bdpbx-f' + uid;
	}

	function changed() {
		if ( ! dirty ) {
			dirty = true;
			note( t.unsavedNote );
		}
	}

	function note( text, bad ) {
		root.find( '[data-bdpbx-note]' ).text( text || '' ).toggleClass( 'is-bad', !! bad );
	}

	/* The canvas ---------------------------------------------------------------- */

	function sectionEl( id ) {
		return doc ? doc.querySelector( '[data-pb-section="' + id + '"]' ) : null;
	}

	/**
	 * Ask the server to draw one section (or the header) with the unsaved values and
	 * swap it into the canvas. Only the latest request for a section is used.
	 */
	function redraw( id, then ) {
		var payload = id === 'header' ? { type: 'header', data: state.header } : section( id );
		if ( ! payload ) {
			return;
		}
		seq[ id ] = ( seq[ id ] || 0 ) + 1;
		var mine = seq[ id ];
		$.post( data.ajaxUrl, {
			action: 'bdpb_render',
			nonce: data.nonce,
			post_id: data.postId,
			section: JSON.stringify( payload ),
			page: JSON.stringify( state.page )
		} ).done( function ( res ) {
			if ( mine !== seq[ id ] || ! res || ! res.success || ! doc ) {
				return;
			}
			var holder = doc.createElement( 'div' );
			holder.innerHTML = res.data.html;
			var fresh = holder.querySelector( '[data-pb-section]' );
			var old = sectionEl( id );
			if ( fresh && old ) {
				old.parentNode.replaceChild( fresh, old );
				decorate();
				if ( then ) {
					then( fresh );
				}
			}
		} );
	}

	function redrawSoon( id ) {
		window.clearTimeout( timers[ id ] );
		timers[ id ] = window.setTimeout( function () {
			redraw( id );
		}, 300 );
	}

	/* Put a section's element where the section now is in the list. */
	function place( id ) {
		var el = sectionEl( id );
		var at = find( id );
		var next = state.sections[ at + 1 ] && sectionEl( state.sections[ at + 1 ].id );
		var prev = at > 0 ? sectionEl( state.sections[ at - 1 ].id ) : sectionEl( 'header' );
		if ( next ) {
			next.parentNode.insertBefore( el, next );
		} else if ( prev ) {
			prev.parentNode.insertBefore( el, prev.nextSibling );
		}
	}

	/**
	 * Toolbars, + buttons between sections and typing on words. Run after every change
	 * to the canvas.
	 */
	function decorate() {
		if ( ! doc ) {
			return;
		}
		Array.prototype.forEach.call( doc.querySelectorAll( '.pbx-drop, .pbx-bar, .pbx-rich' ), function ( el ) {
			el.parentNode.removeChild( el );
		} );
		var header = sectionEl( 'header' );
		if ( header ) {
			header.appendChild( bar( 'header' ) );
		}
		var lastEl = header;
		state.sections.forEach( function ( s, i ) {
			var el = sectionEl( s.id );
			if ( ! el ) {
				return;
			}
			el.appendChild( bar( s.id ) );
			el.classList.toggle( 'pb--hidden', !! s.hidden );
			el.parentNode.insertBefore( drop( i ), el );
			lastEl = el;
		} );
		if ( lastEl ) {
			var end = drop( state.sections.length );
			if ( ! state.sections.length ) {
				end.classList.add( 'pbx-drop--empty' );
				end.querySelector( '.pbx-drop__text' ).textContent = t.emptyPage;
			}
			lastEl.parentNode.insertBefore( end, lastEl.nextSibling );
		}
		Array.prototype.forEach.call( doc.querySelectorAll( '[data-pb-field]' ), prepareField );
		Array.prototype.forEach.call( doc.querySelectorAll( '[data-pb-section]' ), function ( el ) {
			el.classList.toggle( 'pbx-selected', el.getAttribute( 'data-pb-section' ) === selected );
		} );
	}

	function tool( name, title, act ) {
		return '<button type="button" data-pbx-act="' + ( act || name ) + '" title="' + esc( title ) + '" aria-label="' + esc( title ) + '">' + icon( name ) + '</button>';
	}

	function bar( id ) {
		var el = doc.createElement( 'div' );
		el.className = 'pbx-bar';
		el.setAttribute( 'contenteditable', 'false' );
		var html;
		if ( id === 'header' ) {
			html = '<span class="pbx-bar__name">' + esc( t.header ) + '</span>';
		} else {
			var s = section( id );
			html = '<span class="pbx-bar__name" draggable="true" title="' + esc( t.dragMove ) + '">' + icon( 'drag' ) + esc( label( id ) ) + '</span>' +
				tool( 'up', t.moveUp ) + tool( 'down', t.moveDown ) +
				tool( s.hidden ? 'eyeoff' : 'eye', s.hidden ? t.showIt : t.hideIt, 'hide' ) +
				tool( 'copy', t.duplicate ) + tool( 'trash', t.delete, 'delete' );
		}
		el.innerHTML = html + tool( 'settings', t.settings );
		return el;
	}

	function drop( index ) {
		var el = doc.createElement( 'div' );
		el.className = 'pbx-drop';
		el.setAttribute( 'contenteditable', 'false' );
		el.setAttribute( 'data-pbx-at', index );
		el.innerHTML = '<button type="button" title="' + esc( t.addHere ) + '" aria-label="' + esc( t.addHere ) + '">' + icon( 'plus' ) + '</button><span class="pbx-drop__text">' + esc( t.dropHere ) + '</span>';
		return el;
	}

	/* Words: typed straight onto the page --------------------------------------- */

	function prepareField( el ) {
		if ( ! el.pbxReady ) {
			el.pbxReady = true;
			var rich = el.getAttribute( 'data-pb-kind' ) === 'rich';
			el.setAttribute( 'contenteditable', rich ? 'true' : 'plaintext-only' );
			// Browsers without plain-text editing fall back to normal editing; pasting is plain anyway.
			if ( ! rich && el.contentEditable !== 'plaintext-only' ) {
				el.setAttribute( 'contenteditable', 'true' );
			}
		}
		syncEmpty( el );
	}

	function syncEmpty( el ) {
		var empty = ! el.textContent.trim();
		el.classList.toggle( 'pb-is-empty', empty );
		var button = el.closest( '[data-pb-button]' );
		if ( button ) {
			button.classList.toggle( 'pb-is-empty-btn', empty );
		}
	}

	function fieldValue( el ) {
		var kind = el.getAttribute( 'data-pb-kind' );
		if ( kind === 'rich' ) {
			return el.innerHTML;
		}
		var text = plainText( el ).replace( / /g, ' ' );
		return kind === 'text' ? text.replace( /\s*\n\s*/g, ' ' ).trim() : text.replace( /\n{3,}/g, '\n\n' ).trim();
	}

	/**
	 * The words as typed, with line breaks. (innerText would hand back headings in capitals,
	 * since it applies the page's text-transform.)
	 */
	function plainText( node ) {
		var out = '';
		Array.prototype.forEach.call( node.childNodes, function ( child ) {
			if ( child.nodeType === 3 ) {
				// Lines typed with Enter arrive as newlines; multi-line words show them (white-space: pre-line).
				out += child.data;
			} else if ( child.nodeName === 'BR' ) {
				out += '\n';
			} else if ( child.nodeType === 1 ) {
				var block = /^(DIV|P|LI)$/.test( child.nodeName );
				out += ( block && out && ! /\n$/.test( out ) ? '\n' : '' ) + plainText( child );
			}
		} );
		return out;
	}

	function fieldOf( target ) {
		return target && target.closest ? target.closest( '[data-pb-field]' ) : null;
	}

	function hostOf( el ) {
		var host = el.closest( '[data-pb-section]' );
		return host ? host.getAttribute( 'data-pb-section' ) : null;
	}

	function onInput( event ) {
		var el = fieldOf( event.target );
		var id = el && hostOf( el );
		var values = id && sectionData( id );
		if ( ! values ) {
			return;
		}
		setPath( values, el.getAttribute( 'data-pb-field' ), fieldValue( el ) );
		syncEmpty( el );
		changed();
		if ( view === 'section' && selected === id ) {
			refreshTitles();
		} else if ( view === 'layers' ) {
			renderPanel();
		}
	}

	function onKeydown( event ) {
		if ( ( event.metaKey || event.ctrlKey ) && event.key === 's' ) {
			event.preventDefault();
			save( 'save' );
			return;
		}
		var el = fieldOf( event.target );
		if ( ! el ) {
			return;
		}
		if ( event.key === 'Escape' || ( event.key === 'Enter' && el.getAttribute( 'data-pb-kind' ) === 'text' ) ) {
			event.preventDefault();
			el.blur();
		}
	}

	/* Pasted text arrives without its formatting, so it takes on the page's look. */
	function onPaste( event ) {
		var el = fieldOf( event.target );
		if ( ! el ) {
			return;
		}
		event.preventDefault();
		var text = ( event.clipboardData || window.clipboardData ).getData( 'text/plain' );
		if ( el.getAttribute( 'data-pb-kind' ) === 'text' ) {
			text = text.replace( /\s+/g, ' ' );
		}
		doc.execCommand( 'insertText', false, text );
	}

	/* Bold, italic, headings, lists and links in rich text. */
	var richTools = [
		[ 'bold', '<b>B</b>', function () {
			doc.execCommand( 'bold' );
		} ],
		[ 'italic', '<i>I</i>', function () {
			doc.execCommand( 'italic' );
		} ],
		[ 'subhead', 'H', function () {
			doc.execCommand( 'formatBlock', false, 'h3' );
		} ],
		[ 'list', '• —', function () {
			doc.execCommand( 'insertUnorderedList' );
		} ],
		[ 'link', '🔗', function () {
			var url = window.prompt( t.linkPrompt, 'https://' );
			if ( url ) {
				doc.execCommand( 'createLink', false, url );
			}
		} ]
	];

	function showRichTools( el ) {
		hideRichTools();
		var box = doc.createElement( 'div' );
		box.className = 'pbx-rich';
		box.setAttribute( 'contenteditable', 'false' );
		richTools.forEach( function ( item ) {
			var b = doc.createElement( 'button' );
			b.type = 'button';
			b.innerHTML = item[ 1 ];
			b.title = t[ item[ 0 ] ];
			// Keep the selection in the text while the button is pressed.
			b.addEventListener( 'mousedown', function ( event ) {
				event.preventDefault();
			} );
			b.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				event.stopPropagation();
				item[ 2 ]();
				onInput( { target: el } );
			} );
			box.appendChild( b );
		} );
		doc.body.appendChild( box );
		var r = el.getBoundingClientRect();
		var win = doc.defaultView;
		box.style.left = ( r.left + win.scrollX ) + 'px';
		box.style.top = Math.max( 0, r.top + win.scrollY - box.offsetHeight - 10 ) + 'px';
	}

	function hideRichTools() {
		var box = doc && doc.querySelector( '.pbx-rich' );
		if ( box ) {
			box.parentNode.removeChild( box );
		}
	}

	function onFocusIn( event ) {
		var el = fieldOf( event.target );
		if ( el && el.getAttribute( 'data-pb-kind' ) === 'rich' ) {
			showRichTools( el );
		}
	}

	function onFocusOut( event ) {
		var el = fieldOf( event.target );
		if ( el && el.getAttribute( 'data-pb-kind' ) === 'rich' ) {
			window.setTimeout( function () {
				if ( ! doc || ! fieldOf( doc.activeElement ) ) {
					hideRichTools();
				}
			}, 150 );
		}
	}

	/* Clicks on the canvas: toolbars, + buttons, photos and picking a section. */
	function onClick( event ) {
		var target = event.target;
		var act = target.closest( '[data-pbx-act]' );
		var host = target.closest( '[data-pb-section]' );
		var id = host ? host.getAttribute( 'data-pb-section' ) : null;
		if ( act && id ) {
			event.preventDefault();
			event.stopPropagation();
			action( act.getAttribute( 'data-pbx-act' ), id );
			return;
		}
		var zone = target.closest( '.pbx-drop' );
		if ( zone ) {
			event.preventDefault();
			insertAt = parseInt( zone.getAttribute( 'data-pbx-at' ), 10 );
			view = 'add';
			select( null );
			return;
		}
		// Nothing on the canvas goes anywhere: links and buttons are only for show here.
		if ( target.closest( 'a, button, summary, label' ) ) {
			event.preventDefault();
		}
		if ( ! id ) {
			return;
		}
		select( id );
		if ( fieldOf( target ) ) {
			return;
		}
		var photo = target.closest( '[data-pb-image]' );
		var photos = target.closest( '[data-pb-images]' );
		if ( photo ) {
			pickPhoto( function ( pickedId ) {
				setPath( sectionData( id ), photo.getAttribute( 'data-pb-image' ), pickedId );
				changed();
				redraw( id );
				if ( view === 'section' ) {
					renderPanel();
				}
			} );
		} else if ( photos ) {
			pickPhotos( function ( ids ) {
				var values = sectionData( id );
				values[ photos.getAttribute( 'data-pb-images' ) ] = ids;
				changed();
				redraw( id );
				renderPanel();
			}, [] );
		}
	}

	/* Section actions ------------------------------------------------------------ */

	function action( act, id ) {
		var at = find( id );
		if ( act === 'settings' ) {
			select( id, true );
		} else if ( act === 'up' || act === 'down' ) {
			move( id, act === 'up' ? at - 1 : at + 1 );
		} else if ( act === 'hide' ) {
			state.sections[ at ].hidden = ! state.sections[ at ].hidden;
			decorate();
			changed();
			if ( selected === id ) {
				renderPanel();
			}
		} else if ( act === 'copy' ) {
			duplicate( id );
		} else if ( act === 'delete' ) {
			remove( id );
		}
	}

	function move( id, to ) {
		var at = find( id );
		if ( to < 0 || to >= state.sections.length || to === at ) {
			return;
		}
		state.sections.splice( to, 0, state.sections.splice( at, 1 )[ 0 ] );
		place( id );
		decorate();
		changed();
		sectionEl( id ).scrollIntoView( { block: 'nearest', behavior: 'smooth' } );
		if ( view === 'layers' ) {
			renderPanel();
		}
	}

	function addSection( type, index ) {
		var spec = data.types[ type ];
		var fresh = {
			id: newId(),
			type: type,
			hidden: false,
			bg: spec.bg || 'plain',
			data: clone( spec.defaults )
		};
		if ( index === null || index === undefined ) {
			index = selected && selected !== 'header' ? find( selected ) + 1 : state.sections.length;
		}
		state.sections.splice( index, 0, fresh );
		insertAt = null;
		// A placeholder shows where it lands while the server draws it.
		var holder = doc.createElement( 'section' );
		holder.className = 'pbx-loading';
		holder.setAttribute( 'data-pb-section', fresh.id );
		holder.textContent = t.adding;
		sectionEl( 'header' ).parentNode.appendChild( holder );
		place( fresh.id );
		decorate();
		holder.scrollIntoView( { block: 'center', behavior: 'smooth' } );
		changed();
		redraw( fresh.id, function ( el ) {
			select( fresh.id );
			el.scrollIntoView( { block: 'start', behavior: 'smooth' } );
		} );
	}

	function duplicate( id ) {
		var copy = clone( section( id ) );
		copy.id = newId();
		state.sections.splice( find( id ) + 1, 0, copy );
		var el = sectionEl( id ).cloneNode( true );
		el.setAttribute( 'data-pb-section', copy.id );
		el.id = 'pb-' + copy.id;
		sectionEl( id ).parentNode.insertBefore( el, sectionEl( id ).nextSibling );
		place( copy.id );
		changed();
		select( copy.id );
	}

	function remove( id ) {
		if ( ! window.confirm( t.confirmDel ) ) {
			return;
		}
		state.sections.splice( find( id ), 1 );
		var el = sectionEl( id );
		el.parentNode.removeChild( el );
		changed();
		if ( selected === id ) {
			view = 'add';
			select( null );
		} else {
			decorate();
		}
	}

	/* Pick a section: highlight it and show its settings. */
	function select( id, scroll ) {
		var same = selected === id && view === 'section';
		selected = id;
		if ( id ) {
			view = 'section';
		}
		if ( ! same ) {
			renderPanel();
		}
		decorate();
		if ( scroll && id && sectionEl( id ) ) {
			sectionEl( id ).scrollIntoView( { block: 'start', behavior: 'smooth' } );
		}
	}

	/* Dragging sections: from the panel onto the page, or by a section's name to move it. */
	function nearestDrop( y ) {
		var best = null;
		var distance = Infinity;
		Array.prototype.forEach.call( doc.querySelectorAll( '.pbx-drop' ), function ( zone ) {
			var r = zone.getBoundingClientRect();
			var d = Math.abs( r.top + r.height / 2 - y );
			if ( d < distance ) {
				distance = d;
				best = zone;
			}
		} );
		return best;
	}

	function endDrag() {
		dragging = null;
		if ( doc ) {
			doc.documentElement.classList.remove( 'pbx-dragging' );
			Array.prototype.forEach.call( doc.querySelectorAll( '.pbx-drop.is-target' ), function ( zone ) {
				zone.classList.remove( 'is-target' );
			} );
		}
	}

	function onDragStart( event ) {
		var handle = event.target.closest && event.target.closest( '.pbx-bar__name[draggable]' );
		if ( ! handle ) {
			return;
		}
		dragging = { id: hostOf( handle ) };
		event.dataTransfer.effectAllowed = 'move';
		event.dataTransfer.setData( 'text/plain', dragging.id );
		event.dataTransfer.setDragImage( handle, 20, 15 );
	}

	function onDragOver( event ) {
		if ( ! dragging ) {
			return;
		}
		event.preventDefault();
		doc.documentElement.classList.add( 'pbx-dragging' );
		var zone = nearestDrop( event.clientY );
		Array.prototype.forEach.call( doc.querySelectorAll( '.pbx-drop' ), function ( z ) {
			z.classList.toggle( 'is-target', z === zone );
		} );
	}

	function onDrop( event ) {
		if ( ! dragging ) {
			return;
		}
		event.preventDefault();
		var zone = doc.querySelector( '.pbx-drop.is-target' );
		var what = dragging;
		endDrag();
		if ( ! zone ) {
			return;
		}
		var at = parseInt( zone.getAttribute( 'data-pbx-at' ), 10 );
		if ( what.type ) {
			addSection( what.type, at );
		} else if ( what.id ) {
			var from = find( what.id );
			move( what.id, at > from ? at - 1 : at );
		}
	}

	/* Photos from the media library ---------------------------------------------- */

	function remember( item ) {
		var sizes = item.sizes || {};
		thumbs[ item.id ] = ( sizes.medium || sizes.large || sizes.full || item ).url;
	}

	function pickPhoto( done ) {
		var picker = wp.media( {
			title: t.chooseImage,
			button: { text: t.useImage },
			library: { type: 'image' },
			multiple: false
		} );
		picker.on( 'select', function () {
			var item = picker.state().get( 'selection' ).first().toJSON();
			remember( item );
			done( item.id );
		} );
		picker.open();
	}

	function pickPhotos( done, current ) {
		var picker = wp.media( {
			title: t.addImages,
			button: { text: t.addImages },
			library: { type: 'image' },
			multiple: 'add'
		} );
		picker.on( 'select', function () {
			var ids = current.slice();
			picker.state().get( 'selection' ).each( function ( model ) {
				var item = model.toJSON();
				remember( item );
				if ( ids.indexOf( item.id ) === -1 ) {
					ids.push( item.id );
				}
			} );
			done( ids );
		} );
		picker.open();
	}

	/* Panel fields --------------------------------------------------------------- */

	function fieldLabel( spec, id ) {
		var el = $( '<label>' ).attr( 'for', id ).text( spec.label );
		if ( spec.hint ) {
			el.append( ' ', $( '<span>' ).text( spec.hint ) );
		}
		return el;
	}

	function photoField( spec, value, set ) {
		var wrap = $( '<div class="bdh-field">' ).append( $( '<span class="bdh-label">' ).text( spec.label ) );
		var thumb = $( '<button type="button" class="bdh-photo__thumb">' ).append( $( '<span>' ).text( t.choose ) );
		var remove = $( '<button type="button" class="bdh-link">' ).text( t.remove );
		function show( id ) {
			thumb.css( 'background-image', id && thumbs[ id ] ? 'url("' + thumbs[ id ] + '")' : 'none' );
			remove.prop( 'hidden', ! id );
		}
		function choose() {
			pickPhoto( function ( id ) {
				show( id );
				set( id );
			} );
		}
		thumb.on( 'click', choose );
		remove.on( 'click', function () {
			show( 0 );
			set( 0 );
		} );
		show( value );
		return wrap.append( $( '<div class="bdh-photo">' ).append( thumb, $( '<div class="bdh-photo__actions">' ).append( $( '<button type="button" class="bdh-btn bdh-btn--soft">' ).text( t.change ).on( 'click', choose ), remove ) ) );
	}

	function photosField( spec, value, set ) {
		var ids = ( value || [] ).slice();
		var wrap = $( '<div class="bdh-field">' ).append( $( '<span class="bdh-label">' ).text( spec.label ) );
		var ul = $( '<ul class="bdh-logos bdpb-photos">' );
		function save() {
			ids = ul.children().map( function () {
				return parseInt( this.getAttribute( 'data-id' ), 10 );
			} ).get();
			set( ids );
		}
		function item( id ) {
			var li = $( '<li draggable="true"><img alt=""><button type="button">×</button></li>' ).attr( 'data-id', id );
			li.find( 'img' ).attr( 'src', thumbs[ id ] || '' );
			li.find( 'button' ).attr( 'aria-label', t.remove ).on( 'click', function () {
				li.remove();
				save();
			} );
			return li;
		}
		ids.forEach( function ( id ) {
			ul.append( item( id ) );
		} );
		var moving = null;
		ul.on( 'dragstart', 'li', function ( event ) {
			moving = this;
			event.originalEvent.dataTransfer.effectAllowed = 'move';
			event.originalEvent.dataTransfer.setData( 'text/plain', this.getAttribute( 'data-id' ) );
		} );
		ul.on( 'dragover', 'li', function ( event ) {
			if ( ! moving || moving === this ) {
				return;
			}
			event.preventDefault();
			var box = this.getBoundingClientRect();
			this.parentNode.insertBefore( moving, event.originalEvent.clientX > box.left + box.width / 2 ? this.nextSibling : this );
		} );
		ul.on( 'dragend', 'li', function () {
			if ( moving ) {
				moving = null;
				save();
			}
		} );
		var add = $( '<button type="button" class="bdh-btn bdh-btn--soft">' ).text( spec.add || t.addImages ).on( 'click', function () {
			pickPhotos( function ( next ) {
				ids = next;
				ul.empty();
				ids.forEach( function ( id ) {
					ul.append( item( id ) );
				} );
				set( ids );
			}, ids );
		} );
		return wrap.append( ul, add );
	}

	/* Cards, people, questions…: add, remove and order them; their words are typed on the page. */
	function itemsField( spec, value, set ) {
		var items = value || [];
		var wrap = $( '<div class="bdh-field bdpb-items">' ).append( $( '<span class="bdh-label">' ).text( spec.label ).append( ' ', $( '<span>' ).text( t.itemsHint ) ) );
		var extra = {};
		Object.keys( spec.fields ).forEach( function ( key ) {
			if ( ! inline[ spec.fields[ key ].type ] ) {
				extra[ key ] = spec.fields[ key ];
			}
		} );
		var hasExtra = Object.keys( extra ).length > 0;
		items.forEach( function ( item, i ) {
			var box = $( '<div class="bdpb-item">' );
			var head = $( '<div class="bdpb-item__head">' );
			var toggle = $( '<button type="button" class="bdpb-item__toggle">' ).toggleClass( 'is-plain', ! hasExtra );
			toggle.append( $( '<span class="bdh-item__num">' ).text( i + 1 ), $( '<span class="bdpb-item__title" data-pbx-title>' ).attr( 'data-pbx-title', i ).text( item[ spec.title ] || t.item + ' ' + ( i + 1 ) ) );
			if ( hasExtra ) {
				toggle.on( 'click', function () {
					box.toggleClass( 'is-open' );
				} );
			}
			var tools = $( '<span class="bdpb-item__tools">' );
			[ [ 'up', t.moveUp, i > 0 ], [ 'down', t.moveDown, i < items.length - 1 ], [ 'trash', t.remove, true ] ].forEach( function ( b ) {
				$( '<button type="button" class="bdpb-icon-btn">' ).html( icon( b[ 0 ] ) ).attr( { title: b[ 1 ], 'aria-label': b[ 1 ] } ).prop( 'disabled', ! b[ 2 ] ).on( 'click', function () {
					if ( b[ 0 ] === 'trash' ) {
						items.splice( i, 1 );
					} else {
						var to = b[ 0 ] === 'up' ? i - 1 : i + 1;
						items.splice( to, 0, items.splice( i, 1 )[ 0 ] );
					}
					set( items, true );
				} ).appendTo( tools );
			} );
			box.append( head.append( toggle, tools ) );
			if ( hasExtra ) {
				box.append( $( '<div class="bdpb-item__body">' ).append( fields( extra, item, function () {
					set( items );
				} ) ) );
			}
			wrap.append( box );
		} );
		if ( items.length < ( spec.max || 99 ) ) {
			$( '<button type="button" class="bdh-btn bdh-btn--soft bdpb-items__add">' ).html( icon( 'plus' ) ).append( document.createTextNode( spec.add ) ).on( 'click', function () {
				var item = {};
				Object.keys( spec.fields ).forEach( function ( key ) {
					item[ key ] = spec.fields[ key ].type === 'image' ? 0 : '';
				} );
				items.push( item );
				set( items, true );
			} ).appendTo( wrap );
		}
		return wrap;
	}

	function field( spec, value, set ) {
		var id = fieldId();
		var wrap;
		switch ( spec.type ) {
			case 'image':
				return photoField( spec, value, set );
			case 'images':
				return photosField( spec, value, set );
			case 'items':
				return itemsField( spec, value, set );
			case 'pick':
				wrap = $( '<div class="bdh-field">' ).append( $( '<span class="bdh-label">' ).text( spec.label ) );
				var seg = $( '<div class="bdh-seg" role="radiogroup">' ).attr( 'aria-label', spec.label );
				Object.keys( spec.options ).forEach( function ( key ) {
					var on = String( value ) === key;
					var input = $( '<input type="radio">' ).attr( { name: id, value: key } ).prop( 'checked', on );
					var option = $( '<label>' ).toggleClass( 'is-active', on ).append( input, document.createTextNode( spec.options[ key ] ) );
					input.on( 'change', function () {
						seg.find( 'label' ).removeClass( 'is-active' );
						option.addClass( 'is-active' );
						set( key );
					} );
					seg.append( option );
				} );
				return wrap.append( seg );
			case 'select':
				wrap = $( '<div class="bdh-field">' ).append( fieldLabel( spec, id ) );
				var select = $( '<select>' ).attr( 'id', id ).append( $( '<option value="0">' ).text( spec.empty || '' ) );
				var options = data.sources[ spec.source ] || [];
				options.forEach( function ( option ) {
					select.append( $( '<option>' ).val( option[ 0 ] ).text( option[ 1 ] ) );
				} );
				if ( ! options.length ) {
					select.append( $( '<option disabled>' ).text( t.noOptions ) );
				}
				select.val( String( value || 0 ) ).on( 'change', function () {
					set( parseInt( this.value, 10 ) || 0 );
				} );
				return wrap.append( select );
			case 'code':
				wrap = $( '<div class="bdh-field">' ).append( fieldLabel( spec, id ) );
				return wrap.append( $( '<textarea rows="12" class="bdpb-code" spellcheck="false">' ).attr( { id: id, placeholder: '<div>…</div>' } ).val( value || '' ).on( 'input', function () {
					set( this.value );
				} ) );
			case 'textarea':
				wrap = $( '<div class="bdh-field">' ).append( fieldLabel( spec, id ) );
				return wrap.append( $( '<textarea rows="3">' ).attr( 'id', id ).val( value || '' ).on( 'input', function () {
					set( this.value );
				} ) );
			default:
				wrap = $( '<div class="bdh-field">' ).append( fieldLabel( spec, id ) );
				var input = $( '<input>' ).attr( { id: id, type: spec.type === 'number' ? 'number' : 'text' } ).val( value === undefined ? '' : value );
				if ( spec.type === 'number' ) {
					input.attr( { min: spec.min, max: spec.max } );
				}
				if ( spec.type === 'url' ) {
					input.attr( { inputmode: 'url', placeholder: 'https://… or /page/' } );
				}
				return wrap.append( input.on( 'input', function () {
					set( spec.type === 'number' ? parseInt( this.value, 10 ) || spec.min : this.value );
				} ) );
		}
	}

	function fields( specs, values, set ) {
		var out = $( '<div class="bdpb-fields">' );
		Object.keys( specs ).forEach( function ( key ) {
			out.append( field( specs[ key ], values[ key ], function ( val, rebuild ) {
				values[ key ] = val;
				set( key, val, rebuild );
			} ) );
		} );
		return out;
	}

	/* Panel views ---------------------------------------------------------------- */

	function heading( iconHtml, title, text ) {
		return $( '<div class="bdpbx-head">' ).append(
			$( '<span class="bdpbx-head__icon">' ).html( iconHtml ),
			$( '<div>' ).append( $( '<h2>' ).text( title ), text ? $( '<p>' ).text( text ) : '' )
		);
	}

	function addView() {
		var out = $( '<div>' ).append( heading( icon( 'plus' ), t.addTitle, insertAt === null ? t.addHint : t.addingAt ) );
		if ( insertAt !== null ) {
			out.append( $( '<button type="button" class="bdh-link bdpbx-cancel">' ).text( t.cancel ).on( 'click', function () {
				insertAt = null;
				renderPanel();
			} ) );
		}
		var grid = $( '<div class="bdpbx-tiles">' );
		Object.keys( data.types ).forEach( function ( key ) {
			var type = data.types[ key ];
			$( '<button type="button" class="bdpbx-tile" draggable="true">' ).attr( 'title', type.desc ).append(
				$( '<span class="bdpbx-tile__icon">' ).html( type.icon ),
				$( '<strong>' ).text( type.label )
			).on( 'click', function () {
				addSection( key, insertAt );
			} ).on( 'dragstart', function ( event ) {
				dragging = { type: key };
				event.originalEvent.dataTransfer.effectAllowed = 'copy';
				event.originalEvent.dataTransfer.setData( 'text/plain', key );
			} ).on( 'dragend', endDrag ).appendTo( grid );
		} );
		return out.append( grid );
	}

	function layersView() {
		var out = $( '<div>' ).append( heading( icon( 'layers' ), t.layers, t.layersHint ) );
		var list = $( '<ol class="bdpbx-layers">' );
		function row( id, iconHtml, title, text, hidden ) {
			var li = $( '<li>' ).toggleClass( 'is-off', !! hidden );
			$( '<button type="button" class="bdpbx-layer">' ).append(
				$( '<span class="bdpbx-layer__icon">' ).html( iconHtml ),
				$( '<span class="bdpbx-layer__text">' ).append( $( '<strong>' ).text( title ), $( '<small>' ).text( text ) )
			).on( 'click', function () {
				select( id, true );
			} ).appendTo( li );
			if ( id !== 'header' ) {
				var at = find( id );
				$( '<span class="bdpbx-layer__tools">' ).append(
					$( '<button type="button" class="bdpb-icon-btn">' ).html( icon( 'up' ) ).attr( { title: t.moveUp, 'aria-label': t.moveUp } ).prop( 'disabled', at === 0 ).on( 'click', function () {
						move( id, at - 1 );
					} ),
					$( '<button type="button" class="bdpb-icon-btn">' ).html( icon( 'down' ) ).attr( { title: t.moveDown, 'aria-label': t.moveDown } ).prop( 'disabled', at === state.sections.length - 1 ).on( 'click', function () {
						move( id, at + 1 );
					} )
				).appendTo( li );
			}
			return li;
		}
		list.append( row( 'header', data.header.icon, t.header, state.header.title || state.page.title ) );
		state.sections.forEach( function ( s ) {
			var d = s.data || {};
			list.append( row( s.id, data.types[ s.type ].icon, data.types[ s.type ].label, d.title || d.kicker || d.quote || data.types[ s.type ].desc, s.hidden ) );
		} );
		return out.append( list );
	}

	function pageView() {
		var out = $( '<div>' ).append( heading( icon( 'settings' ), t.pageTitle ) );
		var p = state.page;
		function input( key, spec, tag ) {
			var id = fieldId();
			var el = $( tag || '<input type="text">' ).attr( 'id', id ).val( p[ key ] || '' ).on( 'input', function () {
				p[ key ] = this.value;
				changed();
				if ( key === 'title' ) {
					root.find( '[data-bdpbx-title]' ).text( this.value );
				}
				if ( key === 'title' || key === 'excerpt' ) {
					redrawSoon( 'header' );
				}
			} );
			return $( '<div class="bdh-field">' ).append( fieldLabel( spec, id ), el );
		}
		out.append( field( { type: 'pick', label: t.layout, options: t.layouts }, p.canvas ? 'canvas' : 'site', function ( val ) {
			p.canvas = val === 'canvas';
			syncCanvas();
			changed();
		} ) );
		out.append( $( '<p class="bdpbx-small">' ).text( t.canvasHint ) );
		out.append( input( 'title', { label: t.title } ) );
		out.append( input( 'slug', { label: t.slug, hint: data.siteUrl + '/…/' } ).find( 'input' ).attr( 'placeholder', t.slugHint ).end() );
		var parent = field( { type: 'select', label: t.parent, hint: t.parentHint, source: 'parents', empty: t.topLevel }, p.parent, function ( val ) {
			p.parent = val;
			changed();
		} );
		out.append( parent );
		out.append( input( 'excerpt', { label: t.summary, hint: t.summaryHint }, '<textarea rows="3">' ) );
		out.append( photoField( { label: t.shareImage }, p.image, function ( id ) {
			p.image = id;
			changed();
			redrawSoon( 'header' );
		} ) );
		out.append( $( '<p class="bdpbx-small">' ).text( t.shareHint ) );
		var links = $( '<p class="bdpbx-links">' );
		if ( status === 'publish' && data.canPublish ) {
			links.append( $( '<button type="button" class="bdh-link">' ).text( t.toDraft ).on( 'click', function () {
				save( 'draft' );
			} ), ' · ' );
		}
		links.append( $( '<a class="bdh-link" target="_blank">' ).attr( 'href', data.blocksUrl ).text( t.blocks ) );
		return out.append( links );
	}

	function sectionView( id ) {
		var isHeader = id === 'header';
		var s = isHeader ? null : section( id );
		if ( ! isHeader && ! s ) {
			view = 'add';
			return addView();
		}
		var type = isHeader ? data.header : data.types[ s.type ];
		var out = $( '<div>' );
		out.append( $( '<button type="button" class="bdpbx-crumb">' ).html( icon( 'back' ) ).append( document.createTextNode( t.allSections ) ).on( 'click', function () {
			view = 'add';
			select( null );
		} ) );
		out.append( heading( type.icon, type.label || t.header, type.desc ) );
		if ( ! isHeader ) {
			out.append( $( '<div class="bdpbx-actions">' ).append(
				$( '<button type="button" class="bdh-btn bdh-btn--soft">' ).html( icon( s.hidden ? 'eyeoff' : 'eye' ) ).append( document.createTextNode( s.hidden ? t.showIt : t.hideIt ) ).on( 'click', function () {
					action( 'hide', id );
				} ),
				$( '<button type="button" class="bdpb-icon-btn">' ).html( icon( 'copy' ) ).attr( { title: t.duplicate, 'aria-label': t.duplicate } ).on( 'click', function () {
					duplicate( id );
				} ),
				$( '<button type="button" class="bdpb-icon-btn bdpb-icon-btn--danger">' ).html( icon( 'trash' ) ).attr( { title: t.delete, 'aria-label': t.delete } ).on( 'click', function () {
					remove( id );
				} )
			) );
			if ( s.hidden ) {
				out.append( $( '<p class="bdpbx-small bdpbx-small--warn">' ).text( t.hiddenNote ) );
			}
		}
		if ( ! isHeader && s.type === 'content' ) {
			return out.append( $( '<p class="bdpbx-small">' ).text( t.contentNote ), $( '<a class="bdh-btn bdh-btn--soft" target="_blank">' ).attr( 'href', data.blocksUrl ).text( t.contentLink ) );
		}
		var specs = {};
		Object.keys( type.fields ).forEach( function ( key ) {
			if ( ! inline[ type.fields[ key ].type ] ) {
				specs[ key ] = type.fields[ key ];
			}
		} );
		var values = isHeader ? state.header : s.data;
		out.append( $( '<p class="bdpbx-small">' ).text( Object.keys( specs ).length ? t.typeHint : t.noSettings ) );
		out.append( fields( specs, values, function ( key, val, rebuild ) {
			changed();
			if ( rebuild ) {
				redraw( id );
				renderPanel();
			} else {
				redrawSoon( id );
				// The form's edit and entries links follow the form picked.
				if ( key === 'form' ) {
					renderPanel();
				}
			}
		} ) );
		if ( ! isHeader && s.type === 'form' && data.formLinks ) {
			var links = $( '<p class="bdpbx-links">' ).append( $( '<a class="bdh-link" target="_blank">' ).attr( 'href', data.formLinks.add ).text( t.formNew ) );
			if ( s.data.form ) {
				links.append(
					' · ', $( '<a class="bdh-link" target="_blank">' ).attr( 'href', data.formLinks.edit + s.data.form ).text( t.formEdit ),
					' · ', $( '<a class="bdh-link" target="_blank">' ).attr( 'href', data.formLinks.entries + s.data.form ).text( t.formEntries )
				);
			}
			out.append( links, $( '<p class="bdpbx-small">' ).text( t.formHint ) );
		}
		if ( ! isHeader && type.bg !== false ) {
			out.append( field( { type: 'pick', label: t.background, options: data.backgrounds }, s.bg, function ( val ) {
				var el = sectionEl( id );
				if ( el ) {
					el.classList.remove( 'pb--' + s.bg );
					el.classList.add( 'pb--' + val );
				}
				s.bg = val;
				changed();
			} ) );
		}
		return out;
	}

	/* Canvas pages have no site header or footer; the canvas hides them to match. */
	function syncCanvas() {
		if ( doc ) {
			doc.documentElement.classList.toggle( 'pbx-canvas', !! state.page.canvas );
		}
	}

	/* Item names in the panel follow what is typed on the page. */
	function refreshTitles() {
		var s = section( selected );
		if ( ! s ) {
			return;
		}
		var spec = data.types[ s.type ].fields.items;
		if ( ! spec ) {
			return;
		}
		body.find( '[data-pbx-title]' ).each( function () {
			var i = parseInt( this.getAttribute( 'data-pbx-title' ), 10 );
			var item = s.data.items[ i ];
			this.textContent = ( item && item[ spec.title ] ) || t.item + ' ' + ( i + 1 );
		} );
	}

	function renderPanel() {
		root.find( '[data-bdpbx-tab]' ).each( function () {
			var on = this.getAttribute( 'data-bdpbx-tab' ) === view;
			$( this ).toggleClass( 'is-active', on ).attr( 'aria-selected', on ? 'true' : 'false' );
		} );
		var scroll = body.scrollTop();
		var same = body.attr( 'data-view' ) === view + ':' + selected;
		body.empty().attr( 'data-view', view + ':' + selected );
		if ( view === 'layers' ) {
			body.append( layersView() );
		} else if ( view === 'page' ) {
			body.append( pageView() );
		} else if ( view === 'section' && selected ) {
			body.append( sectionView( selected ) );
		} else {
			body.append( addView() );
		}
		body.scrollTop( same ? scroll : 0 );
	}

	root.on( 'click', '[data-bdpbx-tab]', function () {
		view = this.getAttribute( 'data-bdpbx-tab' );
		insertAt = null;
		selected = null;
		renderPanel();
		decorate();
	} );

	/* Saving --------------------------------------------------------------------- */

	function saveButtons() {
		var live = status === 'publish';
		root.find( '[data-bdpbx-save="save"]' ).text( live ? t.update : t.saveDraft ).toggleClass( 'bdh-btn--primary', live ).toggleClass( 'bdh-btn--ghost', ! live );
		root.find( '[data-bdpbx-save="publish"]' ).prop( 'hidden', live || ! data.canPublish );
		root.find( '[data-bdpbx-view]' ).prop( 'hidden', ! live );
	}

	function save( what ) {
		var buttons = root.find( '[data-bdpbx-save]' ).prop( 'disabled', true );
		note( '…' );
		$.post( data.ajaxUrl, {
			action: 'bdpb_save',
			nonce: data.nonce,
			post_id: data.postId,
			do: what,
			state: JSON.stringify( state )
		} ).done( function ( res ) {
			if ( ! res || ! res.success ) {
				note( ( res && res.data && res.data.message ) || t.saveFailed, true );
				return;
			}
			dirty = false;
			status = res.data.status;
			state.page.slug = res.data.slug;
			root.find( '[data-bdpbx-status]' ).text( res.data.label ).attr( 'data-status', status );
			root.find( '[data-bdpbx-view]' ).attr( 'href', res.data.url );
			note( what === 'publish' ? t.published : what === 'draft' ? t.drafted : t.saved );
			saveButtons();
			if ( view === 'page' ) {
				renderPanel();
			}
		} ).fail( function ( xhr ) {
			var res = xhr.responseJSON;
			note( ( res && res.data && res.data.message ) || t.saveFailed, true );
		} ).always( function () {
			buttons.prop( 'disabled', false );
		} );
	}

	root.on( 'click', '[data-bdpbx-save]', function () {
		save( this.getAttribute( 'data-bdpbx-save' ) );
	} );

	$( document ).on( 'keydown', function ( event ) {
		if ( ( event.metaKey || event.ctrlKey ) && event.key === 's' ) {
			event.preventDefault();
			save( 'save' );
		}
	} );

	/* Back from another tab (e.g. after making a form): fetch the forms list again. */
	$( window ).on( 'focus', function () {
		if ( ! data.formLinks ) {
			return;
		}
		$.post( data.ajaxUrl, { action: 'bdpb_forms', nonce: data.nonce, post_id: data.postId } ).done( function ( res ) {
			if ( ! res || ! res.success || JSON.stringify( res.data ) === JSON.stringify( data.sources.forms ) ) {
				return;
			}
			data.sources.forms = res.data;
			var s = view === 'section' && selected !== 'header' && section( selected );
			if ( s && s.type === 'form' ) {
				renderPanel();
				redraw( s.id );
			}
		} );
	} );

	$( window ).on( 'beforeunload', function () {
		return dirty ? t.unsaved : undefined;
	} );

	/* Screen sizes ---------------------------------------------------------------- */

	root.on( 'click', '[data-bdpbx-device]', function () {
		var device = this.getAttribute( 'data-bdpbx-device' );
		root.find( '[data-bdpbx-device]' ).each( function () {
			var on = this.getAttribute( 'data-bdpbx-device' ) === device;
			$( this ).toggleClass( 'is-active', on ).attr( 'aria-pressed', on ? 'true' : 'false' );
		} );
		stage.attr( 'data-device', device );
	} );

	/* Start -------------------------------------------------------------------------- */

	function attach() {
		var next;
		try {
			next = frame[ 0 ].contentDocument;
		} catch ( e ) {
			return;
		}
		if ( ! next || next === doc || ! next.querySelector( '[data-pb-section]' ) ) {
			return;
		}
		doc = next;
		root.find( '[data-bdpbx-loading]' ).prop( 'hidden', true );
		doc.addEventListener( 'click', onClick, true );
		doc.addEventListener( 'input', onInput );
		doc.addEventListener( 'keydown', onKeydown );
		doc.addEventListener( 'paste', onPaste );
		doc.addEventListener( 'focusin', onFocusIn );
		doc.addEventListener( 'focusout', onFocusOut );
		doc.addEventListener( 'dragstart', onDragStart );
		doc.addEventListener( 'dragover', onDragOver );
		doc.addEventListener( 'drop', onDrop );
		doc.addEventListener( 'dragend', endDrag );
		// Forms on the canvas are only for show.
		doc.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
		}, true );
		syncCanvas();
		decorate();
	}

	frame.on( 'load', attach );
	// A quick page can finish loading before this script runs.
	if ( frame[ 0 ].contentDocument && frame[ 0 ].contentDocument.readyState === 'complete' ) {
		attach();
	}

	saveButtons();
	renderPanel();
}( jQuery ) );
