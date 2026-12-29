( function () {
	'use strict';

	var prefersReduced = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	// Home hero video: only for visitors who want motion and aren't saving data. The photo shows until it plays.
	var heroVideo = document.querySelector( '.hero__video[data-src]' );
	var saveData = navigator.connection && navigator.connection.saveData;
	if ( heroVideo && ! prefersReduced && ! saveData ) {
		heroVideo.addEventListener( 'playing', function () {
			heroVideo.classList.add( 'is-playing' );
		} );
		heroVideo.src = heroVideo.getAttribute( 'data-src' );
		heroVideo.preload = 'auto';
		var playing = heroVideo.play();
		if ( playing && playing.catch ) {
			playing.catch( function () {} );
		}
	}

	// Scroll reveal: sections, cards and photos rise into view.
	var revealTargets = document.querySelectorAll(
		'.entry-content > *, .entry-content .wp-block-column, .entry-content .wp-block-gallery > figure, ' +
		'.entry-content .awardees li, .entry-content .gallery-index > .wp-block-group, .gcard, .ecard, .sibling, .speaker, .highlight, .ft, ' +
		'.pb-card, .pb-person, .pb-gallery figure, .pb-stat, .pb-media__photo, .pb-faq__item'
	);
	if ( revealTargets.length && 'IntersectionObserver' in window && ! prefersReduced ) {
		document.documentElement.classList.add( 'has-reveal' );
		var revealObserver = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					entry.target.classList.add( 'is-in' );
					revealObserver.unobserve( entry.target );
				}
			} );
		}, { rootMargin: '0px 0px -6% 0px', threshold: 0.06 } );
		revealTargets.forEach( function ( el ) {
			// Stagger siblings so rows ripple in.
			var index = Array.prototype.indexOf.call( el.parentNode.children, el ) % 6;
			el.style.setProperty( '--reveal-delay', ( index * 70 ) + 'ms' );
			el.classList.add( 'reveal' );
			revealObserver.observe( el );
		} );
	}

	// Photo viewer for galleries: arrows, keys, swipe, thumbnails.
	var galleryImages = document.querySelectorAll( '.entry-content .wp-block-gallery:not(.is-style-logos) figure img, .pb-gallery figure img' );
	if ( galleryImages.length ) {
		var biggest = function ( img ) {
			var best = img.currentSrc || img.src;
			var width = 0;
			( img.getAttribute( 'srcset' ) || '' ).split( ',' ).forEach( function ( item ) {
				var parts = item.trim().split( /\s+/ );
				var w = parseInt( parts[ 1 ], 10 ) || 0;
				if ( w > width ) {
					width = w;
					best = parts[ 0 ];
				}
			} );
			return best;
		};

		var box = document.createElement( 'div' );
		box.className = 'lb';
		box.hidden = true;
		box.setAttribute( 'role', 'dialog' );
		box.setAttribute( 'aria-modal', 'true' );
		box.setAttribute( 'aria-label', 'Photo viewer' );
		box.innerHTML =
			'<div class="lb__top"><span class="lb__count"></span><div class="lb__tools">' +
			'<a class="lb__tool lb__download" download aria-label="Download photo" title="Download photo">' +
			'<svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11M7 10l5 5 5-5M4 20h16"/></svg></a>' +
			'<button type="button" class="lb__tool lb__share" aria-label="Share" title="Share">' +
			'<svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.8l7.6-4.4M8.2 13.2l7.6 4.4"/></svg></button>' +
			'<span class="lb__toast" aria-live="polite"></span>' +
			'<button type="button" class="lb__close" aria-label="Close">' +
			'<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div></div>' +
			'<div class="lb__stage"><button type="button" class="lb__prev" aria-label="Previous photo">' +
			'<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M15 6l-6 6 6 6"/></svg></button>' +
			'<img class="lb__img" alt="">' +
			'<button type="button" class="lb__next" aria-label="Next photo">' +
			'<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 6l6 6-6 6"/></svg></button></div>' +
			'<p class="lb__caption" hidden></p><div class="lb__thumbs"></div>';
		document.body.appendChild( box );

		var lbImg = box.querySelector( '.lb__img' );
		var lbCount = box.querySelector( '.lb__count' );
		var lbThumbs = box.querySelector( '.lb__thumbs' );
		var lbCaption = box.querySelector( '.lb__caption' );
		var lbDownload = box.querySelector( '.lb__download' );
		var lbToast = box.querySelector( '.lb__toast' );
		var set = [];
		var current = 0;
		var opener = null;

		var show = function ( index ) {
			current = ( index + set.length ) % set.length;
			lbImg.classList.add( 'is-loading' );
			var next = new Image();
			next.onload = function () {
				lbImg.src = next.src;
				lbImg.alt = set[ current ].alt || '';
				lbImg.classList.remove( 'is-loading' );
			};
			next.src = biggest( set[ current ] );
			lbDownload.href = next.src;
			lbCount.textContent = ( current + 1 ) + ' / ' + set.length;
			var caption = set[ current ].closest( 'figure' ).querySelector( 'figcaption' );
			lbCaption.textContent = caption ? caption.textContent : '';
			lbCaption.hidden = ! caption;
			Array.prototype.forEach.call( lbThumbs.children, function ( thumb, i ) {
				thumb.classList.toggle( 'is-current', i === current );
				if ( i === current ) {
					thumb.scrollIntoView( { block: 'nearest', inline: 'center' } );
				}
			} );
		};

		var open = function ( img ) {
			var gallery = img.closest( '.wp-block-gallery, .pb-gallery' );
			set = Array.prototype.slice.call( gallery.querySelectorAll( 'figure img' ) );
			lbThumbs.innerHTML = '';
			set.forEach( function ( item, i ) {
				var thumb = document.createElement( 'img' );
				thumb.src = item.currentSrc || item.src;
				thumb.alt = '';
				thumb.addEventListener( 'click', function () {
					show( i );
				} );
				lbThumbs.appendChild( thumb );
			} );
			opener = img;
			box.hidden = false;
			document.body.classList.add( 'lb-open' );
			window.requestAnimationFrame( function () {
				box.classList.add( 'is-open' );
			} );
			show( set.indexOf( img ) );
			box.querySelector( '.lb__close' ).focus();
		};

		var close = function () {
			box.classList.remove( 'is-open' );
			document.body.classList.remove( 'lb-open' );
			window.setTimeout( function () {
				box.hidden = true;
			}, 300 );
			if ( opener ) {
				opener.focus();
			}
		};

		galleryImages.forEach( function ( img ) {
			img.setAttribute( 'tabindex', '0' );
			img.setAttribute( 'role', 'button' );
			img.setAttribute( 'aria-label', 'Open photo' );
			img.addEventListener( 'click', function () {
				open( img );
			} );
			img.addEventListener( 'keydown', function ( event ) {
				if ( event.key === 'Enter' || event.key === ' ' ) {
					event.preventDefault();
					open( img );
				}
			} );
		} );

		box.querySelector( '.lb__close' ).addEventListener( 'click', close );
		// Share the page (with the phone's share sheet where there is one), or copy its link.
		box.querySelector( '.lb__share' ).addEventListener( 'click', function () {
			var url = window.location.href.split( '#' )[ 0 ];
			if ( navigator.share ) {
				navigator.share( { title: document.title, url: url } ).catch( function () {} );
				return;
			}
			if ( navigator.clipboard ) {
				navigator.clipboard.writeText( url ).then( function () {
					lbToast.textContent = 'Link copied';
					lbToast.classList.add( 'is-on' );
					window.setTimeout( function () {
						lbToast.classList.remove( 'is-on' );
					}, 1800 );
				} );
			}
		} );
		box.querySelector( '.lb__prev' ).addEventListener( 'click', function () {
			show( current - 1 );
		} );
		box.querySelector( '.lb__next' ).addEventListener( 'click', function () {
			show( current + 1 );
		} );
		box.addEventListener( 'click', function ( event ) {
			if ( event.target === box || event.target.classList.contains( 'lb__stage' ) ) {
				close();
			}
		} );
		document.addEventListener( 'keydown', function ( event ) {
			if ( box.hidden ) {
				return;
			}
			if ( event.key === 'Escape' ) {
				close();
			} else if ( event.key === 'ArrowRight' ) {
				show( current + 1 );
			} else if ( event.key === 'ArrowLeft' ) {
				show( current - 1 );
			}
		} );

		var touchX = null;
		box.addEventListener( 'touchstart', function ( event ) {
			touchX = event.touches[ 0 ].clientX;
		}, { passive: true } );
		box.addEventListener( 'touchend', function ( event ) {
			if ( touchX === null ) {
				return;
			}
			var dx = event.changedTouches[ 0 ].clientX - touchX;
			if ( Math.abs( dx ) > 40 ) {
				show( current + ( dx < 0 ? 1 : -1 ) );
			}
			touchX = null;
		} );
	}

	// Awardee lists: search box and count.
	document.querySelectorAll( '.entry-content .awardees' ).forEach( function ( list ) {
		var items = Array.prototype.slice.call( list.children );
		if ( items.length < 6 ) {
			return;
		}
		var tools = document.createElement( 'div' );
		tools.className = 'awardee-tools';
		tools.innerHTML = '<input type="search" placeholder="Search awardees…" aria-label="Search awardees"><span></span>';
		list.parentNode.insertBefore( tools, list );
		var input = tools.querySelector( 'input' );
		var count = tools.querySelector( 'span' );
		var update = function () {
			var term = input.value.trim().toLowerCase();
			var shown = 0;
			items.forEach( function ( item ) {
				var match = term === '' || item.textContent.toLowerCase().indexOf( term ) !== -1;
				item.hidden = ! match;
				shown += match ? 1 : 0;
			} );
			count.textContent = shown === items.length ? items.length + ' awardees' : 'Showing ' + shown + ' of ' + items.length;
		};
		input.addEventListener( 'input', update );
		update();
	} );

	// Footer columns fold away on phones; each heading opens its links.
	var footerCols = document.querySelectorAll( '[data-footer-col]' );
	if ( footerCols.length ) {
		var phone = window.matchMedia( '(max-width: 600px)' );
		var syncFooter = function () {
			footerCols.forEach( function ( col ) {
				col.querySelector( '.site-footer__toggle' ).setAttribute( 'aria-expanded', ! phone.matches || col.classList.contains( 'is-open' ) ? 'true' : 'false' );
			} );
		};
		footerCols[ 0 ].closest( '.site-footer' ).classList.add( 'has-footer-fold' );
		footerCols.forEach( function ( col ) {
			col.querySelector( '.site-footer__toggle' ).addEventListener( 'click', function () {
				if ( phone.matches ) {
					col.classList.toggle( 'is-open' );
					syncFooter();
				}
			} );
		} );
		if ( phone.addEventListener ) {
			phone.addEventListener( 'change', syncFooter );
		}
		syncFooter();
	}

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

	// Account menu: close it when clicking elsewhere or pressing Escape.
	// Inside the mobile menu it always stays open, as a card.
	var account = document.querySelector( '[data-account]' );
	if ( account ) {
		var mobile = window.matchMedia( '(max-width: 1200px)' );
		var fit = function () {
			account.open = mobile.matches;
		};
		fit();
		if ( mobile.addEventListener ) {
			mobile.addEventListener( 'change', fit );
		}
		document.addEventListener( 'click', function ( event ) {
			if ( account.open && ! mobile.matches && ! account.contains( event.target ) ) {
				account.open = false;
			}
		} );
		account.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' && account.open && ! mobile.matches ) {
				event.stopPropagation();
				account.open = false;
				account.querySelector( 'summary' ).focus();
			}
		} );
	}

	// Event group tabs: on narrow screens, scroll the selected group into view.
	var groupTabs = document.querySelector( '.egroups' );
	var groupActive = groupTabs && groupTabs.querySelector( '.is-active' );
	if ( groupActive && groupTabs.scrollWidth > groupTabs.clientWidth ) {
		groupTabs.scrollLeft = groupActive.offsetLeft - ( groupTabs.clientWidth - groupActive.offsetWidth ) / 2;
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

	// "Date coming soon" board: the flaps shuffle through possible dates, then settle back on "?".
	var flapboard = document.querySelector( '[data-flapboard]' );
	if ( flapboard && ! prefersReduced ) {
		var months = ( flapboard.getAttribute( 'data-months' ) || '' ).split( ',' );
		var year = parseInt( flapboard.getAttribute( 'data-year' ), 10 );
		var groups = {};
		flapboard.querySelectorAll( '[data-flap-group]' ).forEach( function ( group ) {
			groups[ group.getAttribute( 'data-flap-group' ) ] = group.querySelectorAll( '.flap' );
		} );
		var random = function ( max ) {
			return Math.floor( Math.random() * max );
		};
		var setFlap = function ( flap, char ) {
			var c = flap.firstElementChild;
			if ( c.textContent === char ) {
				return;
			}
			c.textContent = char;
			flap.classList.remove( 'is-flip' );
			void flap.offsetWidth; // restart the flip
			flap.classList.add( 'is-flip' );
		};
		var show = function ( key, text ) {
			Array.prototype.forEach.call( groups[ key ] || [], function ( flap, i ) {
				setFlap( flap, text.charAt( i ) );
			} );
		};
		var rest = function () {
			Object.keys( groups ).forEach( function ( key ) {
				Array.prototype.forEach.call( groups[ key ], function ( flap, i ) {
					// A little ripple from left to right as they land.
					window.setTimeout( function () {
						setFlap( flap, flap.getAttribute( 'data-rest' ) );
					}, i * 70 );
				} );
			} );
			flapboard.classList.remove( 'is-searching' );
		};
		var search = function () {
			var steps = 14;
			flapboard.classList.add( 'is-searching' );
			var step = function () {
				var day = 1 + random( 28 );
				show( 'day', day < 10 ? '0' + day : String( day ) );
				show( 'month', months[ random( months.length ) ] || '???' );
				show( 'year', String( year + random( 2 ) ) );
				if ( --steps > 0 ) {
					window.setTimeout( step, 90 );
				} else {
					window.setTimeout( rest, 260 );
				}
			};
			step();
		};
		// Search on arrival, then every few seconds while the board is on screen.
		var visible = true;
		if ( 'IntersectionObserver' in window ) {
			new IntersectionObserver( function ( entries ) {
				visible = entries[ 0 ].isIntersecting;
			} ).observe( flapboard );
		}
		window.setTimeout( search, 900 );
		window.setInterval( function () {
			if ( visible && ! document.hidden ) {
				search();
			}
		}, 5200 );
	}

	// Numbers band: count up from zero when it scrolls into view.
	var counters = document.querySelectorAll( '[data-count]' );
	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	if ( counters.length && 'IntersectionObserver' in window && ! reduceMotion ) {
		var countUp = function ( el ) {
			var parts = el.getAttribute( 'data-count' ).match( /^(\D*)([\d,]+)(.*)$/ );
			if ( ! parts ) {
				return;
			}
			var target = parseInt( parts[ 2 ].replace( /,/g, '' ), 10 );
			var started = null;
			var step = function ( now ) {
				started = started || now;
				var progress = Math.min( 1, ( now - started ) / 1400 );
				var eased = 1 - Math.pow( 1 - progress, 3 );
				el.textContent = parts[ 1 ] + Math.round( target * eased ).toLocaleString( 'en' ) + parts[ 3 ];
				if ( progress < 1 ) {
					window.requestAnimationFrame( step );
				}
			};
			window.requestAnimationFrame( step );
		};
		var counterObserver = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					countUp( entry.target );
					counterObserver.unobserve( entry.target );
				}
			} );
		}, { threshold: 0.6 } );
		counters.forEach( function ( el ) {
			counterObserver.observe( el );
		} );
	}

	// Copy-link buttons.
	document.querySelectorAll( '[data-copy]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var label = button.textContent;
			var done = function () {
				button.textContent = 'Copied';
				window.setTimeout( function () {
					button.textContent = label;
				}, 2000 );
			};
			if ( navigator.clipboard ) {
				navigator.clipboard.writeText( button.getAttribute( 'data-copy' ) ).then( done );
			}
		} );
	} );

	// Close the "Add to calendar" menu when clicking elsewhere.
	document.addEventListener( 'click', function ( event ) {
		document.querySelectorAll( 'details.dropdown[open]' ).forEach( function ( menu ) {
			if ( ! menu.contains( event.target ) ) {
				menu.removeAttribute( 'open' );
			}
		} );
	} );

	// Carousels ("Recently convened"): arrows, progress bar, mouse drag, and a gentle autoplay
	// that pauses on hover, focus, when off screen, or for reduced motion.
	document.querySelectorAll( '[data-carousel]' ).forEach( function ( carousel ) {
		var track = carousel.querySelector( '[data-carousel-track]' );
		var section = carousel.closest( 'section' ) || document;
		var prev = section.querySelector( '[data-carousel-prev]' );
		var next = section.querySelector( '[data-carousel-next]' );
		var bar = section.querySelector( '[data-carousel-bar]' );
		var paused = false;
		var visible = false;
		if ( ! track || ! track.children.length ) {
			return;
		}

		function step() {
			var slide = track.children[ 0 ];
			return slide.getBoundingClientRect().width + parseFloat( getComputedStyle( track ).columnGap || 20 );
		}
		function atEnd() {
			return track.scrollLeft + track.clientWidth >= track.scrollWidth - 8;
		}
		function update() {
			var width = track.scrollWidth || 1;
			if ( bar ) {
				bar.style.width = Math.min( 100, ( track.clientWidth / width ) * 100 ) + '%';
				bar.style.left = ( track.scrollLeft / width ) * 100 + '%';
			}
			if ( prev ) {
				prev.disabled = track.scrollLeft < 8;
			}
		}
		function go( direction ) {
			if ( direction > 0 && atEnd() ) {
				track.scrollTo( { left: 0 } );
			} else {
				track.scrollBy( { left: direction * step() } );
			}
			window.setTimeout( update, 450 );
		}

		if ( prev ) {
			prev.addEventListener( 'click', function () {
				go( -1 );
			} );
		}
		if ( next ) {
			next.addEventListener( 'click', function () {
				go( 1 );
			} );
		}
		track.addEventListener( 'scroll', update, { passive: true } );
		window.addEventListener( 'resize', update );
		update();

		// Drag with the mouse on desktop (touch scrolls natively). It only becomes a drag
		// once the mouse moves: until then a press is a normal click that opens the card.
		var startX = 0;
		var startLeft = 0;
		var pressed = false;
		var moved = false;
		track.addEventListener( 'pointerdown', function ( event ) {
			if ( event.pointerType !== 'mouse' || event.button !== 0 ) {
				return;
			}
			startX = event.clientX;
			startLeft = track.scrollLeft;
			pressed = true;
			moved = false;
		} );
		track.addEventListener( 'pointermove', function ( event ) {
			if ( ! pressed ) {
				return;
			}
			var dx = event.clientX - startX;
			if ( ! moved && Math.abs( dx ) > 5 ) {
				moved = true;
				track.setPointerCapture( event.pointerId );
				track.classList.add( 'is-dragging' );
			}
			if ( moved ) {
				track.scrollLeft = startLeft - dx;
			}
		} );
		var endDrag = function () {
			pressed = false;
			if ( ! track.classList.contains( 'is-dragging' ) ) {
				return;
			}
			track.classList.remove( 'is-dragging' );
			// Settle on the nearest card.
			var s = step();
			track.scrollTo( { left: Math.round( track.scrollLeft / s ) * s } );
		};
		track.addEventListener( 'pointerup', endDrag );
		track.addEventListener( 'pointercancel', endDrag );
		// A drag shouldn't open the card it started on.
		track.addEventListener( 'click', function ( event ) {
			if ( moved ) {
				event.preventDefault();
				moved = false;
			}
		}, true );

		// Autoplay.
		if ( ! prefersReduced && track.children.length > 1 ) {
			[ 'mouseenter', 'focusin', 'touchstart' ].forEach( function ( type ) {
				carousel.addEventListener( type, function () {
					paused = true;
				}, { passive: true } );
			} );
			[ 'mouseleave', 'focusout' ].forEach( function ( type ) {
				carousel.addEventListener( type, function () {
					paused = false;
				} );
			} );
			if ( 'IntersectionObserver' in window ) {
				new IntersectionObserver( function ( entries ) {
					visible = entries[ 0 ].isIntersecting;
				}, { threshold: 0.4 } ).observe( carousel );
			} else {
				visible = true;
			}
			window.setInterval( function () {
				if ( visible && ! paused && ! document.hidden ) {
					go( 1 );
				}
			}, 4500 );
		}
	} );

	// Gallery page: year and event type filters work together.
	var gfilters = document.querySelector( '[data-gfilters]' );
	var gcards = document.querySelector( '[data-gcards]' );
	if ( gfilters && gcards ) {
		var gnone = document.querySelector( '[data-gcards-none]' );
		var chosen = {};
		gfilters.addEventListener( 'click', function ( event ) {
			var chip = event.target.closest( '[data-value]' );
			if ( ! chip ) {
				return;
			}
			var group = chip.closest( '[data-gfilter]' );
			group.querySelectorAll( '[data-value]' ).forEach( function ( other ) {
				other.classList.toggle( 'is-active', other === chip );
				other.setAttribute( 'aria-pressed', other === chip ? 'true' : 'false' );
			} );
			chosen[ group.getAttribute( 'data-gfilter' ) ] = chip.getAttribute( 'data-value' );
			var shown = 0;
			gcards.querySelectorAll( '.gcard' ).forEach( function ( card ) {
				var show = Object.keys( chosen ).every( function ( key ) {
					var value = chosen[ key ];
					return value === '*' || ( card.getAttribute( 'data-' + key ) || '' ).split( ' ' ).indexOf( value ) !== -1;
				} );
				card.hidden = ! show;
				shown += show ? 1 : 0;
			} );
			gcards.classList.toggle( 'is-filtered', Object.keys( chosen ).some( function ( key ) {
				return chosen[ key ] !== '*';
			} ) );
			gnone.hidden = shown > 0;
		} );
	}

	// Gallery cards flick through a few of their photos on hover.
	if ( window.matchMedia( '(hover: hover)' ).matches && ! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
		document.querySelectorAll( '.gcard[data-preview]' ).forEach( function ( card ) {
			var urls = JSON.parse( card.getAttribute( 'data-preview' ) || '[]' );
			var media = card.querySelector( '.gcard__media' );
			var layers = null;
			var timer = null;
			var step = 0;
			card.addEventListener( 'mouseenter', function () {
				if ( ! layers ) {
					layers = urls.map( function ( url ) {
						var img = document.createElement( 'img' );
						img.src = url;
						img.alt = '';
						img.className = 'gcard__peek';
						media.appendChild( img );
						return img;
					} );
				}
				timer = window.setInterval( function () {
					layers.forEach( function ( img, i ) {
						img.classList.toggle( 'is-on', i === step % ( layers.length + 1 ) );
					} );
					step++;
				}, 1100 );
			} );
			card.addEventListener( 'mouseleave', function () {
				window.clearInterval( timer );
				step = 0;
				( layers || [] ).forEach( function ( img ) {
					img.classList.remove( 'is-on' );
				} );
			} );
		} );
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
