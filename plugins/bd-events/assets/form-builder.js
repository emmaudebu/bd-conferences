( function () {
	'use strict';

	var data = window.bdeBuilder || { types: {}, presets: {}, sources: [], i18n: {} };
	var t = data.i18n;

	var ICONS = {
		user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
		phone: '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
		text: '<path d="M4 7V5h16v2M9 19h6M12 5v14"/>',
		paragraph: '<path d="M4 6h16M4 10h16M4 14h16M4 18h10"/>',
		select: '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M14 11l2 2 2-2"/>',
		radio: '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3" fill="currentColor"/>',
		checks: '<rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 12l3 3 5-6"/>',
		hash: '<path d="M5 9h14M5 15h14M10 4L8 20M16 4l-2 16"/>',
		calendar: '<rect x="3" y="4.5" width="18" height="16" rx="2.5"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/>',
		link: '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
		shield: '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
		heading: '<path d="M6 4v16M18 4v16M6 12h12"/>',
		upload: '<path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/>',
		drag: '<circle cx="9" cy="6" r="1.3"/><circle cx="15" cy="6" r="1.3"/><circle cx="9" cy="12" r="1.3"/><circle cx="15" cy="12" r="1.3"/><circle cx="9" cy="18" r="1.3"/><circle cx="15" cy="18" r="1.3"/>',
		up: '<path d="M6 15l6-6 6 6"/>',
		down: '<path d="M6 9l6 6 6-6"/>',
		copy: '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
		trash: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
		chevron: '<path d="M9 6l6 6-6 6"/>'
	};

	function icon( name ) {
		return '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ( ICONS[ name ] || '' ) + '</svg>';
	}

	function el( tag, attrs, html ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			if ( key === 'class' ) {
				node.className = attrs[ key ];
			} else {
				node.setAttribute( key, attrs[ key ] );
			}
		} );
		if ( html !== undefined ) {
			node.innerHTML = html;
		}
		return node;
	}

	function esc( text ) {
		var div = document.createElement( 'div' );
		div.textContent = text == null ? '' : String( text );
		return div.innerHTML;
	}

	function slug( text ) {
		return String( text || '' ).toLowerCase().replace( /[^a-z0-9]+/g, '_' ).replace( /^_+|_+$/g, '' ).slice( 0, 40 );
	}

	// Palette icons.
	document.querySelectorAll( '.bdfb__icon[data-icon]' ).forEach( function ( span ) {
		span.innerHTML = icon( span.getAttribute( 'data-icon' ) );
	} );

	document.querySelectorAll( '[data-bdfb]' ).forEach( function ( root ) {
		var input = root.querySelector( '[data-bdfb-input]' );
		var list = root.querySelector( '[data-bdfb-list]' );
		var empty = root.querySelector( '[data-bdfb-empty]' );
		var warn = root.querySelector( '[data-bdfb-warn]' );
		var count = root.querySelector( '[data-bdfb-count]' );
		var preset = root.querySelector( '[data-bdfb-preset]' );
		var needEmail = root.hasAttribute( 'data-need-email' );
		var fields;
		var openIndex = -1;
		var dragging = null;

		try {
			fields = JSON.parse( input.value || '[]' );
		} catch ( e ) {
			fields = [];
		}

		// "Copy from" options.
		var sourceGroup = root.querySelector( '[data-bdfb-sources]' );
		( data.sources || [] ).forEach( function ( source, i ) {
			sourceGroup.appendChild( el( 'option', { value: 'source:' + i }, esc( source.title ) ) );
		} );
		if ( ! ( data.sources || [] ).length ) {
			sourceGroup.remove();
		}

		function uniqueId( base, skip ) {
			base = base || 'field';
			var id = base;
			var n = 2;
			var taken = function ( candidate ) {
				return fields.some( function ( f, i ) {
					return i !== skip && f.id === candidate;
				} );
			};
			while ( taken( id ) ) {
				id = base + '_' + n++;
			}
			return id;
		}

		function save() {
			input.value = JSON.stringify( fields.map( function ( f ) {
				var copy = Object.assign( {}, f );
				delete copy.fresh;
				return copy;
			} ) );
			input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			var real = fields.filter( function ( f ) {
				return f.type !== 'heading';
			} ).length;
			count.textContent = real + ( real === 1 ? ' field' : ' fields' );
			empty.hidden = fields.length > 0;
			var hasEmail = fields.some( function ( f ) {
				return f.type === 'email';
			} );
			warn.hidden = ! needEmail || hasEmail || ! fields.length;
			warn.textContent = t.noEmail;
		}

		function hasOptions( f ) {
			return data.types[ f.type ] && data.types[ f.type ].hasOptions;
		}

		// A small picture of the field, so the list reads like the form.
		function preview( f ) {
			var ph = esc( f.placeholder || '' );
			switch ( f.type ) {
				case 'name':
					return '<span class="bdfb-pv bdfb-pv--pair"><i>First name</i><i>Last name</i></span>';
				case 'textarea':
					return '<span class="bdfb-pv bdfb-pv--area"><i>' + ph + '</i></span>';
				case 'select':
					return '<span class="bdfb-pv bdfb-pv--select"><i>' + ( ph || esc( ( f.options || [] )[ 0 ] || 'Choose…' ) ) + '</i>' + icon( 'down' ) + '</span>';
				case 'radio':
				case 'checkboxes':
					return '<span class="bdfb-pv bdfb-pv--choices">' + ( f.options || [] ).slice( 0, 5 ).map( function ( o ) {
						return '<i class="is-' + f.type + '">' + esc( o ) + '</i>';
					} ).join( '' ) + ( ( f.options || [] ).length > 5 ? '<i class="is-more">+' + ( f.options.length - 5 ) + '</i>' : '' ) + '</span>';
				case 'consent':
					return '<span class="bdfb-pv bdfb-pv--consent"><b></b>' + esc( f.label ) + '</span>';
				case 'heading':
					return f.help ? '<span class="bdfb-pv bdfb-pv--text">' + esc( f.help ) + '</span>' : '';
				case 'file':
					return '<span class="bdfb-pv bdfb-pv--file">' + icon( 'upload' ) + '<i>' + esc( t.dropHere ) + '<small>' + esc( data.files.hints[ f.accept || 'documents' ] ) + ' · ' + ( f.max_mb || 5 ) + ' MB</small></i><b>' + esc( t.browse ) + '</b></span>';
				default:
					return '<span class="bdfb-pv"><i>' + ph + '</i></span>';
			}
		}

		function card( f, i ) {
			var type = data.types[ f.type ] || { label: f.type, icon: 'text' };
			var li = el( 'li', { class: 'bdfb-card' + ( i === openIndex ? ' is-open' : '' ) + ( f.type === 'heading' ? ' is-heading' : '' ) + ( f.width === 'half' ? ' is-half' : '' ), 'data-index': i } );

			var head = el( 'div', { class: 'bdfb-card__head' } );
			head.innerHTML =
				'<button type="button" class="bdfb-card__drag" data-drag aria-label="Drag to reorder">' + icon( 'drag' ) + '</button>' +
				'<span class="bdfb-card__type">' + icon( type.icon ) + '</span>' +
				'<button type="button" class="bdfb-card__main" data-toggle aria-expanded="' + ( i === openIndex ) + '" title="' + esc( t.edit ) + '">' +
					'<span class="bdfb-card__label">' + ( f.label ? esc( f.label ) : '<em>' + esc( t.noLabel ) + '</em>' ) + ( f.required ? '<b class="bdfb-req">*</b>' : '' ) + '</span>' +
					'<span class="bdfb-card__meta"><span>' + esc( type.label ) + '</span>' + ( f.width === 'half' ? '<span>' + esc( t.half ) + '</span>' : '' ) + '</span>' +
				'</button>' +
				'<span class="bdfb-card__tools">' +
					'<button type="button" data-move="-1" title="' + esc( t.up ) + '" aria-label="' + esc( t.up ) + '">' + icon( 'up' ) + '</button>' +
					'<button type="button" data-move="1" title="' + esc( t.down ) + '" aria-label="' + esc( t.down ) + '">' + icon( 'down' ) + '</button>' +
					'<button type="button" data-duplicate title="' + esc( t.duplicate ) + '" aria-label="' + esc( t.duplicate ) + '">' + icon( 'copy' ) + '</button>' +
					'<button type="button" data-remove class="is-danger" title="' + esc( t.delete ) + '" aria-label="' + esc( t.delete ) + '">' + icon( 'trash' ) + '</button>' +
				'</span>' +
				'<button type="button" class="bdfb-card__chev" data-toggle aria-expanded="' + ( i === openIndex ) + '" aria-label="' + esc( i === openIndex ? t.close : t.edit ) + '" title="' + esc( i === openIndex ? t.close : t.edit ) + '">' + icon( 'chevron' ) + '</button>';
			li.appendChild( head );

			var pv = preview( f );
			if ( pv && i !== openIndex ) {
				li.appendChild( el( 'div', { class: 'bdfb-card__preview' }, pv ) );
			}

			if ( i === openIndex ) {
				li.appendChild( body( f, i ) );
			}
			return li;
		}

		function field( label, control ) {
			var wrap = el( 'label', { class: 'bdfb-field' } );
			wrap.appendChild( el( 'span', {}, esc( label ) ) );
			wrap.appendChild( control );
			return wrap;
		}

		function body( f, i ) {
			var box = el( 'div', { class: 'bdfb-card__body' } );
			var grid = el( 'div', { class: 'bdfb-grid' } );
			var label = el( 'input', { type: 'text', value: f.label || '', 'data-key': 'label' } );
			grid.appendChild( field( f.type === 'heading' ? t.heading : ( f.type === 'consent' ? t.consentText : t.label ), label ) );

			if ( [ 'radio', 'checkboxes', 'consent', 'heading', 'name', 'file' ].indexOf( f.type ) === -1 ) {
				grid.appendChild( field( t.placeholder, el( 'input', { type: 'text', value: f.placeholder || '', 'data-key': 'placeholder' } ) ) );
			}
			var help = el( 'textarea', { rows: '2', 'data-key': 'help' } );
			help.value = f.help || '';
			if ( f.type !== 'consent' ) {
				var helpField = field( f.type === 'heading' ? t.helpHeading : t.help, help );
				helpField.classList.add( 'is-wide' );
				grid.appendChild( helpField );
			}
			if ( f.type === 'file' ) {
				var accept = el( 'select', { 'data-key': 'accept' } );
				Object.keys( data.files.kinds ).forEach( function ( k ) {
					var o = el( 'option', { value: k }, esc( data.files.kinds[ k ] ) );
					o.selected = ( f.accept || 'documents' ) === k;
					accept.appendChild( o );
				} );
				grid.appendChild( field( t.accept, accept ) );
				var maxMb = el( 'input', { type: 'number', min: '1', max: String( Math.min( 20, data.files.serverMb ) ), step: '1', value: String( f.max_mb || Math.min( 5, data.files.serverMb ) ), 'data-key': 'max_mb' } );
				var maxField = field( t.maxMb, maxMb );
				if ( data.files.serverMb < 20 ) {
					maxField.appendChild( el( 'small', { class: 'bdfb-note' }, esc( t.serverMax.replace( '%s', data.files.serverMb ) ) ) );
				}
				grid.appendChild( maxField );
			}
			if ( hasOptions( f ) ) {
				var options = el( 'textarea', { rows: '5', 'data-key': 'options', class: 'bdfb-options' } );
				options.value = ( f.options || [] ).join( '\n' );
				var optField = field( t.options, options );
				optField.classList.add( 'is-wide' );
				grid.appendChild( optField );
			}
			box.appendChild( grid );

			var row = el( 'div', { class: 'bdfb-row' } );
			if ( f.type !== 'heading' ) {
				var sw = el( 'label', { class: 'bdfb-switch' } );
				sw.innerHTML = '<input type="checkbox" data-key="required"' + ( f.required ? ' checked' : '' ) + '><span class="bdfb-switch__track"></span><span><strong>' + esc( t.requiredOn ) + '</strong><small>' + esc( t.requiredSub ) + '</small></span>';
				row.appendChild( sw );
			}
			if ( [ 'heading', 'textarea', 'consent', 'name' ].indexOf( f.type ) === -1 ) {
				var seg = el( 'div', { class: 'bdfb-seg', role: 'radiogroup', 'aria-label': t.width } );
				[ [ 'full', t.full ], [ 'half', t.halfShort ] ].forEach( function ( opt ) {
					var b = el( 'button', { type: 'button', 'data-width': opt[ 0 ], class: ( f.width || 'full' ) === opt[ 0 ] ? 'is-active' : '' }, esc( opt[ 1 ] ) );
					seg.appendChild( b );
				} );
				var w = el( 'div', { class: 'bdfb-width' } );
				w.appendChild( el( 'span', {}, esc( t.width ) ) );
				w.appendChild( seg );
				row.appendChild( w );
			}
			box.appendChild( row );
			box.appendChild( el( 'p', { class: 'bdfb-key' }, esc( t.key ) + ' <code>' + esc( f.id ) + '</code>' ) );

			// Live edits update the field and the card heading without redrawing the open card.
			box.addEventListener( 'input', function ( event ) {
				var key = event.target.getAttribute( 'data-key' );
				if ( ! key || key === 'required' ) {
					return;
				}
				if ( key === 'options' ) {
					f.options = event.target.value.split( '\n' ).map( function ( o ) {
						return o.trim();
					} ).filter( Boolean );
				} else if ( key === 'max_mb' ) {
					f.max_mb = Math.max( 1, Math.min( 20, parseInt( event.target.value, 10 ) || 5 ) );
				} else {
					f[ key ] = event.target.value;
				}
				// New fields take their saved name from the label; saved ones keep theirs so answers stay matched.
				if ( key === 'label' && f.fresh && f.label ) {
					f.id = uniqueId( slug( f.label ) || f.type, i );
					box.querySelector( '.bdfb-key code' ).textContent = f.id;
				}
				var labelEl = list.querySelector( '[data-index="' + i + '"] .bdfb-card__label' );
				if ( labelEl ) {
					labelEl.innerHTML = ( f.label ? esc( f.label ) : '<em>' + esc( t.noLabel ) + '</em>' ) + ( f.required ? '<b class="bdfb-req">*</b>' : '' );
				}
				save();
			} );
			box.addEventListener( 'change', function ( event ) {
				if ( event.target.getAttribute( 'data-key' ) === 'required' ) {
					f.required = event.target.checked;
					render();
				}
			} );
			box.addEventListener( 'click', function ( event ) {
				var b = event.target.closest( '[data-width]' );
				if ( b ) {
					f.width = b.getAttribute( 'data-width' );
					render();
				}
			} );
			return box;
		}

		function render() {
			list.innerHTML = '';
			fields.forEach( function ( f, i ) {
				list.appendChild( card( f, i ) );
			} );
			save();
		}

		function add( type ) {
			var info = data.types[ type ] || { label: type };
			var label = info.label;
			var f = {
				id: uniqueId( slug( label ) || type ),
				type: type,
				label: label,
				placeholder: '',
				help: '',
				required: [ 'name', 'email' ].indexOf( type ) !== -1,
				width: 'full',
				options: info.hasOptions ? [ t.option + ' 1', t.option + ' 2', t.option + ' 3' ] : [],
				fresh: true
			};
			if ( type === 'file' ) {
				f.accept = 'documents';
				f.max_mb = Math.min( 5, data.files.serverMb );
			}
			fields.push( f );
			openIndex = fields.length - 1;
			render();
			var node = list.lastElementChild;
			node.classList.add( 'is-new' );
			node.scrollIntoView( { behavior: 'smooth', block: 'nearest' } );
			var first = node.querySelector( 'input[data-key="label"]' );
			if ( first ) {
				first.focus();
				first.select();
			}
		}

		root.querySelectorAll( '[data-bdfb-add]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				add( button.getAttribute( 'data-bdfb-add' ) );
			} );
		} );

		preset.addEventListener( 'change', function () {
			var value = preset.value;
			preset.value = '';
			if ( ! value ) {
				return;
			}
			var parts = value.split( ':' );
			var set = parts[ 0 ] === 'preset' ? ( data.presets[ parts[ 1 ] ] || {} ).fields : ( data.sources[ +parts[ 1 ] ] || {} ).fields;
			if ( ! set || ( fields.length && ! window.confirm( t.replace ) ) ) {
				return;
			}
			fields = JSON.parse( JSON.stringify( set ) );
			openIndex = -1;
			render();
		} );

		list.addEventListener( 'click', function ( event ) {
			var item = event.target.closest( '.bdfb-card' );
			if ( ! item ) {
				return;
			}
			var i = +item.getAttribute( 'data-index' );
			// The whole top row (and the preview under a closed field) opens and closes it,
			// except the drag handle and the small tool buttons.
			var onHead = event.target.closest( '.bdfb-card__head, .bdfb-card__preview' ) && ! event.target.closest( '[data-drag], .bdfb-card__tools' );
			if ( event.target.closest( '[data-toggle]' ) || onHead ) {
				openIndex = openIndex === i ? -1 : i;
				render();
				var again = list.querySelector( '.bdfb-card[data-index="' + i + '"] [data-toggle]' );
				if ( again ) {
					again.focus( { preventScroll: true } );
				}
			} else if ( event.target.closest( '[data-move]' ) ) {
				var to = i + +event.target.closest( '[data-move]' ).getAttribute( 'data-move' );
				if ( to >= 0 && to < fields.length ) {
					fields.splice( to, 0, fields.splice( i, 1 )[ 0 ] );
					openIndex = openIndex === i ? to : openIndex;
					render();
				}
			} else if ( event.target.closest( '[data-duplicate]' ) ) {
				var copy = JSON.parse( JSON.stringify( fields[ i ] ) );
				copy.id = uniqueId( fields[ i ].id );
				copy.fresh = true;
				fields.splice( i + 1, 0, copy );
				openIndex = i + 1;
				render();
			} else if ( event.target.closest( '[data-remove]' ) ) {
				if ( window.confirm( t.remove ) ) {
					fields.splice( i, 1 );
					openIndex = -1;
					render();
				}
			}
		} );

		// Drag by the handle to reorder.
		list.addEventListener( 'mousedown', function ( event ) {
			var item = event.target.closest( '.bdfb-card' );
			if ( item ) {
				item.draggable = !! event.target.closest( '[data-drag]' );
			}
		} );
		list.addEventListener( 'dragstart', function ( event ) {
			dragging = event.target.closest( '.bdfb-card' );
			if ( dragging ) {
				dragging.classList.add( 'is-dragging' );
				event.dataTransfer.effectAllowed = 'move';
				event.dataTransfer.setData( 'text/plain', dragging.getAttribute( 'data-index' ) );
			}
		} );
		list.addEventListener( 'dragover', function ( event ) {
			var over = event.target.closest( '.bdfb-card' );
			if ( ! dragging || ! over || over === dragging ) {
				return;
			}
			event.preventDefault();
			var box = over.getBoundingClientRect();
			list.insertBefore( dragging, event.clientY > box.top + box.height / 2 ? over.nextSibling : over );
		} );
		list.addEventListener( 'dragend', function () {
			if ( ! dragging ) {
				return;
			}
			var openField = fields[ openIndex ];
			fields = Array.prototype.map.call( list.children, function ( node ) {
				return fields[ +node.getAttribute( 'data-index' ) ];
			} );
			openIndex = openField ? fields.indexOf( openField ) : -1;
			dragging = null;
			render();
		} );

		render();
	} );
}() );
