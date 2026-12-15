/* Screenroom – studio. Builds on admin.js (saving, preview, fields) and adds the topic rail, the embed popover,
   the design/try modes and the selection bar. No dependencies. */
( function () {
	'use strict';

	// The panels never scroll themselves, only the boxes inside them. studio.css says so with overflow: clip; this is
	// for browsers that do not know it (Safari before 16), where a jump to a field would push the head out of view.
	Array.prototype.forEach.call( document.querySelectorAll( '.vsfs-left, .vsfs-right' ), function ( panel ) {
		panel.addEventListener( 'scroll', function () {
			if ( 'clip' !== getComputedStyle( panel ).overflowY && 'visible' !== getComputedStyle( panel ).overflowY && ( panel.scrollTop || panel.scrollLeft ) ) {
				panel.scrollTop = 0;
				panel.scrollLeft = 0;
			}
		} );
	} );

	var scroller = document.querySelector( '[data-vsfs-topics]' );
	var rail = Array.prototype.slice.call( document.querySelectorAll( '.vsfs-rail [data-rail]' ) );

	// Topic rail
	if ( scroller && rail.length ) {
		var sections = rail.map( function ( b ) {
			return scroller.querySelector( '[data-topic="' + b.getAttribute( 'data-rail' ) + '"]' );
		} );

		var mark = function ( i ) {
			rail.forEach( function ( b, k ) {
				b.classList.toggle( 'is-on', k === i );
				if ( k === i ) {
					b.setAttribute( 'aria-current', 'true' );
				} else {
					b.removeAttribute( 'aria-current' );
				}
			} );
		};

		var shown = function ( el ) {
			return !! el && ! el.hidden && null !== el.offsetParent;
		};
		var hold = 0; // Pauses the scroll spy while a rail click scrolls the panel.
		var spy = function () {
			if ( Date.now() < hold ) {
				return;
			}
			// A section counts once its heading is in the upper third: then it fills most of what is visible.
			var line = scroller.getBoundingClientRect().top + scroller.clientHeight / 3;
			var current = 0;
			var last = 0;
			sections.forEach( function ( s, i ) {
				// A hidden section (e.g. "Extras" with nothing to offer) has no place in the panel: skip it.
				if ( ! shown( s ) || ! shown( rail[ i ] ) ) {
					return;
				}
				last = i;
				if ( s.getBoundingClientRect().top <= line ) {
					current = i;
				}
			} );
			// The last section may be too short to reach the top; count it once the panel is scrolled to the end.
			if ( scroller.scrollTop + scroller.clientHeight >= scroller.scrollHeight - 4 ) {
				current = last;
			}
			mark( current );
		};

		rail.forEach( function ( b, i ) {
			b.addEventListener( 'click', function () {
				var s = sections[ i ];
				if ( s ) {
					hold = Date.now() + 900;
					scroller.scrollTo( { top: s.offsetTop - scroller.offsetTop - 8 } );
					mark( i );
				}
			} );
		} );
		var raf = 0;
		scroller.addEventListener( 'scroll', function () {
			cancelAnimationFrame( raf );
			raf = requestAnimationFrame( spy );
		}, { passive: true } );
		spy();
	}

	var embedBtn = document.querySelector( '[data-vsfs-embed]' );
	var embedPop = document.querySelector( '[data-vsfs-embed-pop]' );
	if ( embedBtn && embedPop ) {
		var open = function ( on ) {
			embedPop.hidden = ! on;
			embedBtn.setAttribute( 'aria-expanded', on ? 'true' : 'false' );
		};
		embedBtn.addEventListener( 'click', function () {
			if ( embedPop.hidden ) {
				hush();
			}
			open( embedPop.hidden );
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( ! embedPop.hidden && ! embedPop.contains( e.target ) && ! embedBtn.contains( e.target ) ) {
				open( false );
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! embedPop.hidden ) {
				open( false );
				embedBtn.focus();
			}
		} );
	}
	// A video started in "Try it" stops where it is when the view moves on: Escape, another device, "Add to a page".
	function hush() {
		if ( window.DevenziVideo && window.DevenziVideo.pause ) {
			window.DevenziVideo.pause( document );
		}
	}
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			hush();
		}
	} );
	var body = document.body;
	var modeButtons = Array.prototype.slice.call( document.querySelectorAll( '[data-vsfs-mode]' ) );
	function setMode( mode ) {
		body.classList.toggle( 'is-design', 'design' === mode );
		body.classList.toggle( 'is-trying', 'preview' === mode );
		modeButtons.forEach( function ( b ) {
			b.setAttribute( 'aria-pressed', b.getAttribute( 'data-vsfs-mode' ) === mode ? 'true' : 'false' );
		} );
		if ( 'design' === mode ) {
			if ( window.DevenziVideo && window.DevenziVideo.stop ) {
				window.DevenziVideo.stop( preview );
			}
		} else {
			select( null );
		}
		hover( null );
		// admin.js renders the preview again: with empty slots while designing, as on the site in "Try it".
		document.dispatchEvent( new CustomEvent( 'vsfs:mode', { detail: mode } ) );
		holdStill();
	}

	// While designing, a click picks a part and nothing plays, so the gallery also holds still under the mouse: no
	// hover effects (lift, zoom, Aura light). They all hang on the vsfy--hover-* classes, which come back with the
	// preview rendered for "Try it".
	function holdStill() {
		if ( ! preview || ! body.classList.contains( 'is-design' ) ) {
			return;
		}
		Array.prototype.forEach.call( preview.querySelectorAll( '.vsfy' ), function ( g ) {
			Array.prototype.slice.call( g.classList ).forEach( function ( c ) {
				if ( 0 === c.indexOf( 'vsfy--hover-' ) ) {
					g.classList.remove( c );
				}
			} );
		} );
	}
	modeButtons.forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			setMode( b.getAttribute( 'data-vsfs-mode' ) );
		} );
	} );

	// Selection
	var data = window.devenziVideoStudio || {};
	var L = data.l || {};
	var form = document.querySelector( '[data-vsfy-form]' );
	var page = document.querySelector( '.vsfs-page' );
	var preview = document.querySelector( '[data-vsfy-preview]' );
	if ( preview && typeof MutationObserver === 'function' ) {
		// A new preview, or an option that only switches a class on the gallery: hold still again.
		new MutationObserver( function ( records ) {
			if ( records.some( function ( r ) { return 'childList' === r.type || ( r.target.classList && r.target.classList.contains( 'vsfy' ) ); } ) ) {
				holdStill();
			}
		} ).observe( preview, { childList: true, subtree: true, attributes: true, attributeFilter: [ 'class' ] } );
	}
	var N = 'devenzi_video_gallery';
	var hoverBox = null;
	var selBox = null;
	var bar = null;
	var picked = null; // { kind, id, el }

	function designing() {
		return body.classList.contains( 'is-design' );
	}

	// Most specific first; the whole gallery is the fallback.
	var PARTS = [
		[ '.vsfy-play', 'play' ],
		[ '.vsfy-badge', 'badge' ],
		[ '.vsfy-subscribe', 'subscribe' ],
		[ '.vsfy-controls, .vsfy-arrow, .vsfy-dots', 'controls' ],
		[ '.vsfy-card-title, .vsfy-title, .vsfy-item-title, .vsfy-story-title, .vsfy-quote-name', 'title' ],
		[ '.vsfy-card-meta, .vsfy-meta, .vsfy-item-date', 'meta' ],
		[ '[data-vsfy-card], [data-vsfy-item], [data-vsfy-story], .vsfy-stage [data-vsfy-player]', 'video' ],
	];
	function resolve( target ) {
		if ( ! target || ! target.closest || ! preview.contains( target ) ) {
			return null;
		}
		var root = target.closest( '.vsfy' );
		if ( ! root ) {
			return null;
		}
		for ( var i = 0; i < PARTS.length; i++ ) {
			var el = target.closest( PARTS[ i ][ 0 ] );
			if ( el && root.contains( el ) ) {
				var holder = el.closest( '[data-video]' ) || el.querySelector( '[data-video]' ) || el.closest( '[data-vsfy-card], [data-vsfy-item]' );
				var vid = holder && holder.getAttribute( 'data-video' ) ? holder.getAttribute( 'data-video' ) : '';
				if ( ! vid && holder ) {
					var inner = holder.querySelector( '[data-video]' );
					vid = inner ? inner.getAttribute( 'data-video' ) : '';
				}
				if ( 'video' === PARTS[ i ][ 1 ] ) {
					el = el.closest( '[data-vsfy-card]' ) || el;
				}
				return { kind: PARTS[ i ][ 1 ], id: vid, el: el };
			}
		}
		return { kind: 'gallery', id: '', el: root };
	}

	function boxFor( cls ) {
		var b = document.createElement( 'div' );
		b.className = 'vsfs-outline ' + cls;
		b.innerHTML = '<span class="vsfs-outline-tag"></span>';
		b.hidden = true;
		page.appendChild( b );
		return b;
	}
	// The outline keeps a small gap and follows the element's own corners, so it runs parallel to the edge.
	var GAP = 4;
	function cornerOf( el ) {
		var shape = el.matches( '[data-vsfy-card], [data-vsfy-item]' ) ? el.querySelector( '.vsfy-media, .vsfy-item-thumb' ) || el : el;
		return parseFloat( window.getComputedStyle( shape ).borderTopLeftRadius ) || 0;
	}
	function place( b, el, label ) {
		if ( ! el || ! el.isConnected ) {
			b.hidden = true;
			return;
		}
		var p = page.getBoundingClientRect();
		var r = el.getBoundingClientRect();
		b.style.left = ( r.left - p.left - GAP ) + 'px';
		b.style.top = ( r.top - p.top - GAP ) + 'px';
		b.style.width = ( r.width + 2 * GAP ) + 'px';
		b.style.height = ( r.height + 2 * GAP ) + 'px';
		b.style.borderRadius = ( cornerOf( el ) + GAP ) + 'px';
		b.firstChild.textContent = label || '';
		b.hidden = false;
	}
	function label( kind ) {
		return L[ kind ] || kind;
	}

	function hover( hit ) {
		hoverBox = hoverBox || boxFor( 'is-hover' );
		if ( ! hit || body.classList.contains( 'is-guided' ) || ( picked && hit.el === picked.el ) ) {
			hoverBox.hidden = true;
			return;
		}
		place( hoverBox, hit.el, label( hit.kind ) );
	}

	// Element bar
	function field( name ) {
		return form.querySelectorAll( '[name="' + N + '[' + name.replace( '.', '][' ) + ']"]' );
	}
	// "Like the website | Its own style" (radios 0 / 1).
	function lookRadio( value ) {
		return Array.prototype.filter.call( field( 'look_own' ), function ( r ) {
			return r.value === value;
		} )[ 0 ] || null;
	}
	function ownLook() {
		var own = lookRadio( '1' );
		return own && own.checked ? own : null;
	}
	function toLook( switchOn, topic ) {
		var own = lookRadio( '1' );
		if ( switchOn && own && ! own.checked ) {
			own.click();
		}
		topic = topic || 'cards';
		var rail = document.querySelector( '[data-rail="' + topic + '"]' );
		if ( rail ) {
			rail.click();
		}
		var sect = document.querySelector( '[data-topic="' + topic + '"]' );
		if ( sect ) {
			sect.classList.remove( 'is-flash' );
			void sect.offsetWidth;
			sect.classList.add( 'is-flash' );
		}
	}
	// Channels and playlists have their own "Subscribe" switch.
	function subscribeField() {
		var source = document.querySelector( '[data-vsfy-source]:checked' );
		return source && 'playlist' === source.value ? 'pl_subscribe' : 'show_subscribe';
	}
	// Proxies the real checkbox, so the form's own handlers (saving, preview) still fire.
	function chip( name, text ) {
		var input = field( name );
		input = input.length ? input[ input.length - 1 ] : null;
		if ( ! input || 'checkbox' !== input.type ) {
			return null;
		}
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = 'vsfs-chip';
		b.textContent = text;
		b.setAttribute( 'aria-pressed', input.checked ? 'true' : 'false' );
		b.addEventListener( 'click', function () {
			input.click();
			b.setAttribute( 'aria-pressed', input.checked ? 'true' : 'false' );
		} );
		return b;
	}
	// Options that only toggle a class on the gallery are applied to the preview at once, before the server re-renders.
	var TRY = {
		nav_place: [ 'vsfy--nav-', [ 'left', 'center', 'right', 'split', 'sides' ] ],
		nav_style: [ 'vsfy--arrows-', [ 'ring', 'filled', 'glass', 'bare' ] ],
		nav_size: [ 'vsfy--arrows-', [ 's', 'm', 'l' ] ],
		nav_progress: [ 'vsfy--progress-', [ 'lines', 'dots', 'count', 'bar', 'none' ] ],
		'look.play_shape': [ 'vsfy--shape-', [ 'circle', 'square', 'wide', 'bare' ] ],
		'look.play_style': [ 'vsfy--play-', null ], // the material: see tryOn()
	};
	var tried = null;
	function tryOn( name, value ) {
		var t = TRY[ name ];
		var root = preview.querySelector( '.vsfy' );
		if ( ! t || ! root ) {
			return;
		}
		if ( ! tried || tried.root !== root ) {
			tried = { root: root, cls: root.className };
		}
		root.className = tried.cls;
		if ( 'look.play_style' === name ) {
			// A solid button carries the class of its color (white, dark, or its own), every other material its own name.
			[ 'glass', 'white', 'dark', 'accent', 'ink' ].concat( Array.prototype.map.call( field( name ), function ( r ) {
				return r.value;
			} ) ).forEach( function ( v ) {
				root.classList.remove( 'vsfy--play-' + v );
			} );
			var tone = root.classList.contains( 'vsfy--pcolor-white' ) ? 'white' : ( root.classList.contains( 'vsfy--pcolor-dark' ) ? 'dark' : 'accent' );
			root.classList.add( 'vsfy--play-' + ( 'solid' === value ? tone : value ) );
			return;
		}
		( t[ 1 ] || Array.prototype.map.call( field( name ), function ( r ) {
			return r.value;
		} ) ).forEach( function ( v ) {
			root.classList.remove( t[ 0 ] + v );
		} );
		root.classList.add( t[ 0 ] + value );
		var track = root.querySelector( '[data-vsfy-track]' );
		if ( track ) {
			track.dispatchEvent( new Event( 'scroll' ) ); // lets the arrows re-measure the thumbnail height
		}
	}
	function tryOff() {
		if ( tried && tried.root.isConnected ) {
			tried.root.className = tried.cls;
		}
		tried = null;
		positionBar(); // back where the arrows are now
	}
	function tiles( name ) {
		var radios = Array.prototype.slice.call( field( name ) ).filter( function ( r ) {
			return r.closest( '.vsfya-pick' );
		} );
		if ( ! radios.length ) {
			return null;
		}
		var wrap = document.createElement( 'div' );
		wrap.className = 'vsfs-tiles';
		var fill = radios[ 0 ].closest( '[data-vsfy-pbset]' );
		if ( fill ) {
			fill = radios[ 0 ].closest( '[data-vsfy-pbset]' );
			[ '--vsfya-pf', '--vsfya-pg', '--vsfya-pi', '--vsfya-pc' ].forEach( function ( v ) {
				wrap.style.setProperty( v, fill.style.getPropertyValue( v ) ); // the play button tiles in the chosen color
			} );
		}
		radios.forEach( function ( radio ) {
			var card = radio.closest( '.vsfya-pick' ).querySelector( '.vsfya-pick-card' );
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'vsfs-tile';
			b.innerHTML = card.innerHTML;
			b.vsfyCard = card;
			b.setAttribute( 'aria-pressed', radio.checked ? 'true' : 'false' );
			b.addEventListener( 'mouseenter', function () {
				tryOn( name, radio.value );
			} );
			b.addEventListener( 'mouseleave', tryOff );
			b.addEventListener( 'click', function () {
				tried = null;
				radio.click();
				Array.prototype.forEach.call( wrap.children, function ( o ) {
					o.setAttribute( 'aria-pressed', o === b ? 'true' : 'false' );
				} );
				// The play button tiles show the other choices too: copy them again from the panel.
				Array.prototype.forEach.call( document.querySelectorAll( '.vsfs-tile' ), function ( t ) {
					if ( t.vsfyCard ) {
						t.innerHTML = t.vsfyCard.innerHTML;
					}
				} );
			} );
			wrap.appendChild( b );
		} );
		return wrap;
	}
	if ( form ) {
		form.addEventListener( 'mouseover', function ( e ) {
			var pick = e.target.closest && e.target.closest( '.vsfya-pick' );
			var input = pick ? pick.querySelector( 'input' ) : null;
			if ( ! input || ! input.name ) {
				return;
			}
			var key = input.name.replace( N + '[', '' ).replace( /\]\[/g, '.' ).replace( /\]$/, '' );
			if ( TRY[ key ] && ! input.checked ) {
				tryOn( key, input.value );
			}
		} );
		form.addEventListener( 'mouseout', function ( e ) {
			var pick = e.target.closest && e.target.closest( '.vsfya-pick' );
			if ( pick && ! pick.contains( e.relatedTarget ) ) {
				tryOff();
			}
		} );
		form.addEventListener( 'change', function () {
			tried = null;
		} );
	}
	function seg( name, options ) {
		var radios = Array.prototype.slice.call( field( name ) );
		if ( ! radios.length ) {
			return null;
		}
		var wrap = document.createElement( 'span' );
		wrap.className = 'vsfs-segs';
		Object.keys( options ).forEach( function ( value ) {
			var radio = radios.filter( function ( r ) { return r.value === value; } )[ 0 ];
			if ( ! radio ) {
				return;
			}
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.textContent = options[ value ];
			b.setAttribute( 'aria-pressed', radio.checked ? 'true' : 'false' );
			b.addEventListener( 'click', function () {
				radio.click();
				Array.prototype.forEach.call( wrap.children, function ( o ) {
					o.setAttribute( 'aria-pressed', o === b ? 'true' : 'false' );
				} );
			} );
			wrap.appendChild( b );
		} );
		return wrap;
	}
	function row( title, parts ) {
		var r = document.createElement( 'div' );
		r.className = 'vsfs-bar-row';
		if ( title ) {
			var t = document.createElement( 'span' );
			t.className = 'vsfs-bar-label';
			t.textContent = title;
			r.appendChild( t );
		}
		parts.forEach( function ( p ) {
			if ( p ) {
				r.appendChild( p );
			}
		} );
		return r.children.length > ( title ? 1 : 0 ) ? r : null;
	}
	function action( text, fn, cls ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = 'vsfs-act' + ( cls ? ' ' + cls : '' );
		b.textContent = text;
		b.addEventListener( 'click', fn );
		return b;
	}
	function link( text, href ) {
		var a = document.createElement( 'a' );
		a.className = 'vsfs-act';
		a.href = href;
		a.target = '_blank';
		a.rel = 'noopener';
		a.textContent = text + ' ↗';
		return a;
	}
	// A group in the bar: small icon and name over its content.
	function section( title, iconName, parts ) {
		var s = document.createElement( 'div' );
		s.className = 'vsfs-bar-sec';
		var h = document.createElement( 'span' );
		h.className = 'vsfs-bar-sec-h';
		h.innerHTML = ( data.icons || {} )[ iconName ] || '';
		h.appendChild( document.createTextNode( title ) );
		s.appendChild( h );
		parts.forEach( function ( p ) {
			if ( p ) {
				s.appendChild( p );
			}
		} );
		return s.children.length > 1 ? s : null;
	}
	function qsa( sel, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) );
	}
	// What the last preview said about the videos (admin.js sends it): which ones have a known date.
	var lastItems = [];
	document.addEventListener( 'vsfy:source', function ( e ) {
		lastItems = e.detail && e.detail.items ? e.detail.items : [];
	} );
	function lastField( name ) {
		var input = field( name );
		return input.length ? input[ input.length - 1 ] : null;
	}
	// A compact switch row: icon, name, switch. Proxies the real checkbox like chip().
	function switchRow( name, text ) {
		var input = lastField( name );
		if ( ! input || 'checkbox' !== input.type ) {
			return null;
		}
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = 'vsfs-sw';
		b.setAttribute( 'role', 'switch' );
		b.innerHTML = ( ( data.icons || {} )[ name ] || '' ) + '<span class="vsfs-sw-name"></span><span class="vsfs-sw-track" aria-hidden="true"><i></i></span>';
		b.querySelector( '.vsfs-sw-name' ).textContent = text;
		b.setAttribute( 'aria-checked', input.checked ? 'true' : 'false' );
		b.addEventListener( 'click', function () {
			input.click();
			b.setAttribute( 'aria-checked', input.checked ? 'true' : 'false' );
		} );
		return b;
	}
	// What the cards show, as one table: each row has the part of a small card on the left and its switch
	// on the right. Hovering either marks both; clicking the part switches it too. Every bar shows all switches:
	// a part that is switched off has nothing left to click in the preview, so this is the way back.
	function shownRow() {
		var icons = data.icons || {};
		var rows = [
			{ part: '<span class="vsfs-mini-img"><b data-part="show_new">' + ( L.newBadge || 'New' ) + '</b></span>', names: [ [ 'show_new', L.showNew ] ] },
			{ part: '<span class="vsfs-mini-title" data-part="show_title"><i></i><i></i></span>', names: [ [ 'show_title', L.showTitle ] ] },
			{ part: '<span class="vsfs-mini-meta"><span data-part="show_date">' + ( icons.meta || '' ) + '</span><span data-part="show_views">' + ( icons.views || '' ) + '</span></span>', names: [ [ 'show_date', L.showDate ], [ 'show_views', L.showViews ] ] },
			{ part: '<span class="vsfs-mini-desc" data-part="show_desc"><i></i><i></i><i></i></span>', names: [ [ 'show_desc', L.showDesc ] ] }
		];
		var table = document.createElement( 'div' );
		table.className = 'vsfs-shown';
		var any = false;
		function sync() {
			qsa( '[data-part]', table ).forEach( function ( el ) {
				var input = lastField( el.getAttribute( 'data-part' ) );
				el.classList.toggle( 'is-off', ! input || ! input.checked );
			} );
		}
		function mark( name, on ) {
			qsa( '[data-part="' + name + '"], [data-sw="' + name + '"]', table ).forEach( function ( el ) {
				el.classList.toggle( 'is-hot', on );
			} );
		}
		rows.forEach( function ( r, i ) {
			var left = document.createElement( 'div' );
			left.className = 'vsfs-shown-part' + ( 0 === i ? ' is-first' : '' ) + ( rows.length - 1 === i ? ' is-last' : '' );
			left.setAttribute( 'aria-hidden', 'true' );
			left.innerHTML = r.part;
			var right = document.createElement( 'div' );
			right.className = 'vsfs-shown-sws';
			r.names.forEach( function ( n ) {
				var sw = switchRow( n[ 0 ], n[ 1 ] );
				if ( ! sw ) {
					return;
				}
				any = true;
				sw.setAttribute( 'data-sw', n[ 0 ] );
				[ 'mouseenter', 'focus' ].forEach( function ( type ) {
					sw.addEventListener( type, function () { mark( n[ 0 ], true ); } );
				} );
				[ 'mouseleave', 'blur' ].forEach( function ( type ) {
					sw.addEventListener( type, function () { mark( n[ 0 ], false ); } );
				} );
				sw.addEventListener( 'click', sync );
				right.appendChild( sw );
			} );
			qsa( '[data-part]', left ).forEach( function ( el ) {
				var name = el.getAttribute( 'data-part' );
				var sw = qsa( '[data-sw="' + name + '"]', right )[ 0 ];
				if ( ! sw ) {
					return;
				}
				el.classList.add( 'is-click' );
				el.addEventListener( 'mouseenter', function () { mark( name, true ); } );
				el.addEventListener( 'mouseleave', function () { mark( name, false ); } );
				el.addEventListener( 'click', function () { sw.click(); } );
			} );
			table.appendChild( left );
			table.appendChild( right );
		} );
		if ( ! any ) {
			return null;
		}
		sync();
		var parts = [ table ];
		// Videos only added by link bring just their title: say so where the switches seem to do nothing.
		// That is all of "Own selection", or the single videos on top of a channel or playlist.
		var source = document.querySelector( '[data-vsfy-source]:checked' );
		var known = lastItems.filter( function ( item ) {
			return item.dated;
		} ).length;
		if ( source && lastItems.length && known < lastItems.length ) {
			var note = document.createElement( 'p' );
			note.className = 'vsfs-shown-note';
			note.innerHTML = ( data.icons || {} ).info || '';
			note.appendChild( document.createTextNode( L.linkOnly || '' ) );
			parts.push( note );
		}
		// With the title on the image the cards leave the description out (see frontend.css).
		var descOn = document.querySelector( 'input[type="checkbox"][name$="[show_desc]"]' );
		if ( descOn && descOn.checked && document.querySelector( '.vsfy--cap-overlay' ) ) {
			var onImage = document.createElement( 'p' );
			onImage.className = 'vsfs-shown-note';
			onImage.innerHTML = ( data.icons || {} ).info || '';
			onImage.appendChild( document.createTextNode( L.descImage || '' ) );
			parts.push( onImage );
		}
		var sub = switchRow( subscribeField(), L.subscribe );
		if ( sub ) {
			sub.classList.add( 'vsfs-sw--solo' );
			parts.push( sub );
		}
		return section( L.showAll, 'eye', parts );
	}
	// An action as a card: icon tile, title and one line on what it does.
	function actionCard( iconName, title, line, run, href ) {
		var c = document.createElement( href ? 'a' : 'button' );
		c.className = 'vsfs-card';
		if ( href ) {
			c.href = href;
			c.target = '_blank';
			c.rel = 'noopener';
		} else {
			c.type = 'button';
			c.addEventListener( 'click', run );
		}
		c.innerHTML = '<span class="vsfs-card-ic">' + ( ( data.icons || {} )[ iconName ] || '' ) + '</span><span class="vsfs-card-text"><strong></strong><small></small></span>';
		c.querySelector( 'strong' ).textContent = title + ( href ? ' ↗' : '' );
		c.querySelector( 'small' ).textContent = line || '';
		return c;
	}
	function cards( list ) {
		list = list.filter( Boolean );
		if ( ! list.length ) {
			return null;
		}
		var wrap = document.createElement( 'div' );
		wrap.className = 'vsfs-cards';
		list.forEach( function ( c ) {
			wrap.appendChild( c );
		} );
		return wrap;
	}
	// Leads to "What is shown" on the right: the popup of a video keeps to that one video.
	function allRow() {
		var c = actionCard( 'eye', L.allGo, L.allLine, function () {
			select( null );
			toLook( false, 'shown' );
		} );
		c.classList.add( 'vsfs-card--go' );
		return section( L.forAll, 'eye', [ cards( [ c ] ) ] );
	}
	// Leads to the style settings instead of mixing them into the bar.
	function lookRow() {
		var c = actionCard( 'palette', L.lookGo, L.lookLine, function () {
			select( null );
			toLook( false );
		} );
		c.classList.add( 'vsfs-card--go' );
		return section( L.moreLook, 'palette', [ cards( [ c ] ) ] );
	}
	function clickRow() {
		var layout = Array.prototype.filter.call( field( 'layout' ), function ( r ) {
			return r.checked;
		} )[ 0 ];
		if ( layout && ( 'playlist' === layout.value || 'single' === layout.value ) ) {
			return row( L.onClick, [ seg( 'open', { inline: L.inline, lightbox: L.lightbox } ) ] ); // no row to open in
		}
		return row( L.onClick, [ seg( 'open', { inline: L.inline, stage: L.stage, lightbox: L.lightbox } ) ] );
	}

	function videoRows( hit ) {
		var rows = [];
		var title = '';
		var holder = preview.querySelector( '[data-video="' + hit.id + '"]' );
		if ( holder ) {
			title = holder.getAttribute( 'data-title' ) || '';
		}
		var head = document.createElement( 'p' );
		head.className = 'vsfs-bar-title';
		head.textContent = title;
		rows.push( head );
		var acts = [];
		if ( hit.id && form.querySelector( '[data-vsfy-pins]' ) ) {
			var isPinned = !! form.querySelector( '[data-vsfy-pins] input[data-vsfy-pin][value="' + hit.id + '"]' );
			acts.push( actionCard( 'pin', isPinned ? L.unpin : L.pin, isPinned ? L.unpinLine : L.pinLine, function () {
				document.dispatchEvent( new CustomEvent( 'vsfy:pin', { detail: { id: hit.id, on: ! isPinned } } ) );
				toast( isPinned ? L.unpinned : L.pinned, function () {
					document.dispatchEvent( new CustomEvent( 'vsfy:pin', { detail: { id: hit.id, on: isPinned } } ) );
				} );
				select( null );
			} ) );
		}
		var hideBox = form.querySelector( '[data-vsfy-hidden] input[value="' + hit.id + '"]' );
		if ( hideBox ) {
			acts.push( actionCard( 'ban', L.hide, L.hideLine, function () {
				if ( ! hideBox.checked ) {
					hideBox.click();
				}
				toast( L.hidden, function () {
					if ( hideBox.checked ) {
						hideBox.click();
					}
				} );
				select( null );
			} ) );
		}
		var quote = form.querySelector( '.vsfya-quotes [name="' + N + '[quotes][' + hit.id + '][quote]"]' );
		if ( quote ) {
			acts.push( actionCard( 'chat', L.quote, L.quoteLine, function () {
				var det = quote.closest( 'details' );
				if ( det ) {
					det.open = true;
				}
				quote.scrollIntoView( { block: 'center', behavior: 'smooth' } );
				quote.focus( { preventScroll: true } );
			} ) );
		}
		if ( hit.id ) {
			acts.push( actionCard( 'youtube', L.youtube, L.youtubeLine, null, 'https://www.youtube.com/watch?v=' + encodeURIComponent( hit.id ) ) );
		}
		var only = cards( acts );
		rows.push( only ? section( L.thisVideo, 'play', [ only ] ) : null );
		// What the cards show applies to every video, so it is not switched here: one way to it, on the right.
		rows.push( allRow() );
		rows.push( lookRow() );
		return rows;
	}

	function rowsFor( hit ) {
		switch ( hit.kind ) {
			case 'video':
				return videoRows( hit );
			case 'title':
			case 'meta':
				return [ shownRow(), lookRow() ];
			case 'badge':
				return [ row( L.show, [ chip( 'show_new', L.showNew ) ] ) ];
			case 'subscribe':
				return [
					row( '', [ chip( subscribeField(), L.subscribe ) ] ),
					row( L.subIcon, [ tiles( 'sub_icon' ) ] ),
					row( L.subColor, [ tiles( 'sub_color' ) ] ),
					row( L.subShape, [ seg( 'sub_shape', { pill: L.subPill, rounded: L.subRounded } ) ] ),
					row( '', [ action( L.subText, function () {
						var input = document.getElementById( 'vsfy-sub-text' );
						var topic = document.querySelector( '.vsfs-rail [data-rail="extras"]' );
						if ( topic ) {
							topic.click();
						}
						if ( input ) {
							var more = input.closest( 'details' );
							if ( more ) {
								more.open = true; // the text waits under "More …"
							}
							setTimeout( function () {
								input.scrollIntoView( { block: 'center' } );
								input.focus();
							}, 300 );
						}
					} ) ] )
				];
			case 'play':
				if ( ownLook() ) {
					return [
						row( L.playMaterial, [ tiles( 'look.play_style' ) ] ),
						row( L.playShape, [ tiles( 'look.play_shape' ) || seg( 'look.play_shape', { circle: L.circle, square: L.square, wide: L.wide, bare: L.bare } ) ] ),
						row( L.playIcon, [ tiles( 'look.play_icon' ) ] ),
						clickRow(),
						row( '', [ action( L.playMore, function () {
							toLook( false, 'play' );
						} ) ] )
					];
				}
				return [ clickRow(), row( '', [ action( L.ownLook, function () {
					toLook( true, 'play' );
				} ), data.designUrl ? link( L.look, data.designUrl ) : null ] ) ];
			case 'controls':
				return [
					row( L.navPlace, [ tiles( 'nav_place' ) ] ),
					row( L.navStyle, [ tiles( 'nav_style' ) ] ),
					row( L.navSize, [ tiles( 'nav_size' ) ] ),
					row( L.navProgress, [ tiles( 'nav_progress' ) ] ),
				];
			default:
				return [ layoutRow(), shownRow(), clickRow(), lookRow() ];
		}
	}
	function layoutRow() {
		var names = data.layouts || {};
		var opts = {};
		Array.prototype.forEach.call( field( 'layout' ), function ( r ) {
			opts[ r.value ] = names[ r.value ] || r.value;
		} );
		return row( L.layout, [ seg( 'layout', opts ) ] );
	}

	// Reset to defaults: gallery defaults, the website style for the style fields. "resetting" keeps the
	// style switch (lookSwitch) from turning on "Its own style" while the fields are put back.
	var resetting = false;
	function fieldKey( input ) {
		return input.name.slice( N.length + 1, -1 ).replace( '][', '.' );
	}
	function defaultFor( key ) {
		if ( 'look_own' === key ) {
			return 0;
		}
		if ( 0 === key.indexOf( 'look.' ) ) {
			return ( data.siteLook || {} )[ key.slice( 5 ) ];
		}
		return ( data.defaults || {} )[ key ];
	}
	// Form controls of a scope that have a default; checked radios stand for their group.
	function resettable( list ) {
		return list.filter( function ( input ) {
			if ( ! input.name || 0 !== input.name.indexOf( N + '[' ) || 'hidden' === input.type || /\[\]$/.test( input.name ) || /_toggles\]$/.test( input.name ) ) {
				return false;
			}
			var def = defaultFor( fieldKey( input ) );
			return undefined !== def && null !== def && 'object' !== typeof def;
		} );
	}
	function isDefault( input ) {
		var def = defaultFor( fieldKey( input ) );
		if ( 'checkbox' === input.type ) {
			return input.checked === !! +def;
		}
		if ( 'radio' === input.type ) {
			return ! input.checked || String( input.value ) === String( def );
		}
		return String( input.value ).toLowerCase() === String( def ).toLowerCase();
	}
	function offDefault( list ) {
		var own = ownLook();
		return resettable( list ).some( function ( input ) {
			// Hidden options (another source's or layout's) do not count: resetting them would change nothing visible.
			if ( input.closest( '[hidden]' ) ) {
				return false;
			}
			// Style fields only count while the gallery has a style of its own.
			if ( ! own && 0 === fieldKey( input ).indexOf( 'look.' ) ) {
				return false;
			}
			return ! isDefault( input );
		} );
	}
	function snapshot( list ) {
		return resettable( list ).map( function ( input ) {
			return { el: input, checked: input.checked, value: input.value };
		} );
	}
	function putBack( states ) {
		resetting = true;
		states.forEach( function ( s ) {
			var changed = 'checkbox' === s.el.type || 'radio' === s.el.type ? s.el.checked !== s.checked : s.el.value !== s.value;
			if ( ! changed ) {
				return;
			}
			s.el.checked = s.checked;
			s.el.value = s.value;
			s.el.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			s.el.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		} );
		resetting = false;
	}
	function toDefaults( list ) {
		putBack( resettable( list ).map( function ( input ) {
			var def = defaultFor( fieldKey( input ) );
			if ( 'checkbox' === input.type ) {
				return { el: input, checked: !! +def, value: input.value };
			}
			if ( 'radio' === input.type ) {
				return { el: input, checked: String( input.value ) === String( def ), value: input.value };
			}
			return { el: input, checked: input.checked, value: String( def ) };
		} ) );
	}
	// Resets a list of controls with "Undo" in the toast; after() runs after both.
	function resetWithUndo( list, after ) {
		var before = snapshot( list );
		toDefaults( list );
		if ( after ) {
			after();
		}
		toast( L.resetDone, function () {
			putBack( before );
			if ( after ) {
				after();
			}
		} );
	}
	// The fields a bar shows, by kind.
	function barFields( kind ) {
		var names = {
			video: [ 'show_title', 'show_date', 'show_views', 'show_desc' ],
			title: [ 'show_title', 'show_date', 'show_views', 'show_desc' ],
			meta: [ 'show_title', 'show_date', 'show_views', 'show_desc' ],
			play: ( ownLook() ? [ 'look.play_style', 'look.play_fill', 'look.play_shape', 'look.play_icon', 'look.play_ink' ] : [] ).concat( [ 'open' ] ),
			controls: [ 'nav_place', 'nav_style', 'nav_size', 'nav_progress' ],
			gallery: [ 'layout', 'show_title', 'show_date', 'show_views', 'show_desc', 'show_new', subscribeField(), 'open' ]
		}[ kind ] || [];
		var out = [];
		names.forEach( function ( name ) {
			Array.prototype.forEach.call( field( name ), function ( input ) {
				out.push( input );
			} );
		} );
		return out;
	}

	function showBar( hit ) {
		bar = bar || ( function () {
			var b = document.createElement( 'div' );
			b.className = 'vsfs-bar';
			b.setAttribute( 'role', 'dialog' );
			page.appendChild( b );
			return b;
		}() );
		bar.innerHTML = '';
		var head = document.createElement( 'div' );
		head.className = 'vsfs-bar-head';
		head.innerHTML = '<span class="vsfs-bar-ic"></span><span class="vsfs-bar-text"><strong></strong><small></small></span><button type="button" class="vsfs-bar-x">×</button>';
		head.querySelector( '.vsfs-bar-ic' ).innerHTML = ( data.icons || {} )[ hit.kind ] || ( data.icons || {} ).gallery || '';
		head.querySelector( 'strong' ).textContent = label( hit.kind );
		head.querySelector( 'small' ).textContent = ( data.subs || {} )[ hit.kind ] || '';
		head.querySelector( 'button' ).setAttribute( 'aria-label', L.deselect || 'Close' );
		head.querySelector( 'button' ).addEventListener( 'click', function () {
			select( null );
		} );
		// "Default" in the head while something here differs from the defaults.
		var fields = barFields( hit.kind );
		if ( offDefault( fields ) ) {
			var def = document.createElement( 'button' );
			def.type = 'button';
			def.className = 'vsfs-bar-reset';
			def.innerHTML = ( data.icons || {} ).undo || '';
			def.appendChild( document.createTextNode( L.resetShort || 'Default' ) );
			def.title = L.resetHere || '';
			def.addEventListener( 'click', function () {
				resetWithUndo( fields, function () {
					if ( picked ) {
						showBar( picked );
						// The button is gone with the old bar: keep the keyboard in the bar.
						var x = bar.querySelector( '.vsfs-bar-x' );
						if ( x ) {
							x.focus();
						}
					}
				} );
			} );
			head.insertBefore( def, head.querySelector( '.vsfs-bar-x' ) );
		}
		bar.setAttribute( 'aria-label', label( hit.kind ) );
		bar.appendChild( head );
		rowsFor( hit ).forEach( function ( r ) {
			if ( r ) {
				bar.appendChild( r );
			}
		} );
		bar.hidden = false;
		positionBar();
	}
	var lastPick = 0;
	var stageEl = document.querySelector( '.vsfs-stage' );
	function positionBar() {
		if ( ! bar || bar.hidden || ! picked ) {
			return;
		}
		var p = page.getBoundingClientRect();
		var r = picked.el.getBoundingClientRect();
		var w = bar.offsetWidth;
		var h = bar.offsetHeight;
		// In the phone and tablet view the page is narrower than the bar: the bar keeps its size and centres on the page.
		var left = w > p.width - 16 ? ( p.width - w ) / 2 : Math.max( 8, Math.min( r.left - p.left, p.width - w - 8 ) );
		// What of the stage is on screen: the stage scrolls by itself, the bar belongs into that part.
		var view = stageEl ? stageEl.getBoundingClientRect() : { top: 0, bottom: window.innerHeight };
		var vTop = Math.max( view.top, 0 );
		var vBottom = Math.min( view.bottom, window.innerHeight );
		var top = r.top - p.top - h - 10;
		if ( r.top - h - 10 < vTop + 8 ) {
			top = r.bottom - p.top + 10;
			// A part taller than the view (a whole long gallery): neither above nor below it is in sight, so the bar
			// opens in view, near where it was clicked.
			if ( r.bottom + 10 + h > vBottom ) {
				var y = Math.max( vTop + 8, Math.min( ( lastPick || r.top ) + 16, vBottom - h - 12 ) );
				top = y - p.top;
			}
		}
		bar.style.left = left + 'px';
		bar.style.top = top + 'px';
	}

	function select( hit ) {
		// The step-by-step guide keeps the preview free of bars that point into hidden panels.
		if ( hit && body.classList.contains( 'is-guided' ) ) {
			hit = null;
		}
		selBox = selBox || boxFor( 'is-sel' );
		picked = hit;
		if ( ! hit ) {
			selBox.hidden = true;
			if ( bar ) {
				bar.hidden = true;
			}
			return;
		}
		place( selBox, hit.el, label( hit.kind ) );
		hover( null );
		showBar( hit );
	}

	// A re-render replaces the markup, so the selection is looked up again by kind and video ID.
	function reselect() {
		if ( ! picked ) {
			return;
		}
		var el = null;
		if ( picked.id ) {
			var holder = preview.querySelector( '[data-video="' + picked.id + '"]' );
			if ( holder ) {
				var probe = 'video' === picked.kind ? holder : ( holder.closest( '[data-vsfy-card], [data-vsfy-item]' ) || holder ).querySelector( PARTS.filter( function ( p ) { return p[ 1 ] === picked.kind; } )[ 0 ][ 0 ] );
				var hit = probe ? resolve( probe ) : null;
				el = hit && hit.kind === picked.kind ? hit.el : null;
			}
		} else if ( 'gallery' === picked.kind ) {
			el = preview.querySelector( '.vsfy' );
		} else {
			var found = PARTS.filter( function ( p ) { return p[ 1 ] === picked.kind; } )[ 0 ];
			el = found ? preview.querySelector( found[ 0 ] ) : null;
		}
		if ( el ) {
			picked.el = el;
			place( selBox, el, label( picked.kind ) );
			showBar( picked );
			return;
		}
		var card = picked.id ? preview.querySelector( '[data-video="' + picked.id + '"]' ) : null;
		var back = card ? resolve( card ) : null;
		if ( ! back || 'video' !== back.kind ) {
			var root = preview.querySelector( '.vsfy' );
			back = root ? { kind: 'gallery', id: '', el: root } : null;
		}
		select( back );
	}

	var toastEl = null;
	function toast( text, undo ) {
		toastEl = toastEl || ( function () {
			var t = document.createElement( 'div' );
			t.className = 'vsfs-toast';
			t.setAttribute( 'role', 'status' );
			body.appendChild( t );
			return t;
		}() );
		toastEl.textContent = text;
		if ( undo ) {
			var u = document.createElement( 'button' );
			u.type = 'button';
			u.className = 'vsfs-toast-undo';
			u.textContent = L.undoIt || 'Undo';
			u.addEventListener( 'click', function () {
				undo();
				toastEl.classList.remove( 'is-on' );
			} );
			toastEl.appendChild( u );
		}
		toastEl.classList.add( 'is-on' );
		clearTimeout( toastEl.vsfyT );
		toastEl.vsfyT = setTimeout( function () {
			toastEl.classList.remove( 'is-on' );
		}, undo ? 6000 : 2600 );
	}

	if ( page && preview && form ) {
		// The style fields are always shown. Changing one while the gallery looks like the website gives it
		// a style of its own, with "Undo" in the toast.
		var lookSwitch = function ( e ) {
			var name = e.target.name || '';
			if ( resetting || form.vsfyRestoring || name.indexOf( N + '[look][' ) !== 0 || /\[_toggles\]$/.test( name ) || ownLook() ) {
				return;
			}
			var own = lookRadio( '1' );
			var site = lookRadio( '0' );
			if ( ! own ) {
				return;
			}
			own.click();
			// In the step-by-step guide "shared or own style" is not a question yet: no toast about it there.
			if ( body.classList.contains( 'is-guided' ) ) {
				return;
			}
			toast( L.ownOn, site ? function () {
				site.click();
			} : null );
		};
		form.addEventListener( 'input', lookSwitch, true );
		form.addEventListener( 'change', lookSwitch, true );

		// A bar's switches follow the form, also when the same option changes in the panel or by Ctrl+Z.
		form.addEventListener( 'change', function () {
			if ( ! bar || bar.hidden ) {
				return;
			}
			qsa( '[data-sw]', bar ).forEach( function ( sw ) {
				var input = lastField( sw.getAttribute( 'data-sw' ) );
				sw.setAttribute( 'aria-checked', input && input.checked ? 'true' : 'false' );
			} );
			qsa( '[data-part]', bar ).forEach( function ( el ) {
				var input = lastField( el.getAttribute( 'data-part' ) );
				el.classList.toggle( 'is-off', ! input || ! input.checked );
			} );
		} );

		// "Reset" in the design panel head: shown while the design differs from the defaults.
		var resetBtn = document.querySelector( '[data-vsfs-reset]' );
		var designPanel = document.querySelector( '.vsfs-right' );
		var designControls = function () {
			return designPanel ? qsa( 'input, select, textarea', designPanel ) : [];
		};
		var updateReset = function () {
			if ( resetBtn ) {
				resetBtn.hidden = ! offDefault( designControls() );
			}
		};
		if ( resetBtn ) {
			form.addEventListener( 'input', updateReset );
			form.addEventListener( 'change', updateReset );
			updateReset();
			resetBtn.addEventListener( 'click', function () {
				resetWithUndo( designControls(), function () {
					updateReset();
					if ( picked ) {
						showBar( picked );
					}
				} );
			} );
		}

		// A bar closes on a click anywhere else; a click in the preview picks something new instead.
		document.addEventListener( 'mousedown', function ( e ) {
			var t = e.target;
			if ( ! bar || bar.hidden || bar.contains( t ) || preview.contains( t ) || ( toastEl && toastEl.contains( t ) ) ) {
				return;
			}
			select( null );
		} );
		var VARS = { accent: [ '--vsfy-accent', '' ], radius: [ '--vsfy-radius', 'px' ], gap: [ '--vsfy-gap', 'px' ] };
		form.addEventListener( 'input', function ( e ) {
			var m = ( e.target.name || '' ).match( /\[look\]\[(accent|radius|gap)\]$/ );
			if ( ! m || ! ownLook() ) {
				return;
			}
			Array.prototype.forEach.call( preview.querySelectorAll( '.vsfy' ), function ( g ) {
				g.style.setProperty( VARS[ m[ 1 ] ][ 0 ], e.target.value + VARS[ m[ 1 ] ][ 1 ] );
			} );
		} );
		// Capture phase, so it runs before the gallery's own handlers: in design mode nothing plays, opens or scrolls.
		preview.addEventListener( 'click', function ( e ) {
			// The start card of an empty gallery is no part of the gallery: its buttons work as usual. So do the handles
			// of an own layout (Pro).
			if ( ! designing() || e.target.closest( '.vsfya-start, .vsfya-linkbox, [data-vsfy-fh]' ) ) {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
			lastPick = e.clientY; // where the bar opens when the part is taller than the view
			select( resolve( e.target ) );
		}, true );
		preview.addEventListener( 'mousemove', function ( e ) {
			if ( designing() ) {
				// Empty slots of "Own selection" add a video; they are no video to pick.
				hover( preview.classList.contains( 'is-manual' ) && e.target.closest( '.vsfy-ghost' ) ? null : resolve( e.target ) );
			}
		} );
		preview.addEventListener( 'mouseleave', function () {
			hover( null );
		} );
		page.addEventListener( 'click', function ( e ) {
			if ( designing() && ! preview.contains( e.target ) && ( ! bar || ! bar.contains( e.target ) ) ) {
				select( null );
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && picked ) {
				select( null );
			}
		} );
		var redraw = function () {
			if ( picked && picked.el.isConnected ) {
				place( selBox, picked.el, label( picked.kind ) );
				// While a tile is tried on, the bar stays put: following the moving arrows would pull the
				// tile away from under the mouse, end the try-on and start it again – it would flicker.
				if ( ! tried ) {
					positionBar();
				}
			}
		};
		var stage = document.querySelector( '.vsfs-stage' );
		if ( stage ) {
			stage.addEventListener( 'scroll', redraw, { passive: true } );
		}
		window.addEventListener( 'resize', redraw );
		if ( typeof ResizeObserver === 'function' ) {
			new ResizeObserver( redraw ).observe( page );
		}
		if ( typeof MutationObserver === 'function' ) {
			var queued = false;
			new MutationObserver( function () {
				if ( queued ) {
					return;
				}
				queued = true;
				setTimeout( function () {
					queued = false;
					reselect();
				}, 60 );
			} ).observe( preview, { childList: true } );
		}
	}

	// Undo and redo
	// The serialized form is the state. Undo restores the fields and fires their change events, so saving,
	// preview and panels follow without special cases.
	var undoBtn = document.querySelector( '[data-vsfs-undo]' );
	var redoBtn = document.querySelector( '[data-vsfs-redo]' );
	var MAC = /Mac|iPhone|iPad/.test( navigator.platform || '' );
	var past = [];
	var future = [];
	var restoring = false;
	var pend = 0;
	function controls() {
		return Array.prototype.filter.call( form ? form.elements : [], function ( el ) {
			return el.name && 0 === el.name.indexOf( N + '[' ) && 'file' !== el.type;
		} );
	}
	function keyOf( el, seen ) {
		var k = el.name + ( 'checkbox' === el.type || 'radio' === el.type ? '=' + el.value : '' );
		seen[ k ] = ( seen[ k ] || 0 ) + 1;
		return k + '#' + seen[ k ];
	}
	function snap() {
		var s = {};
		var seen = {};
		controls().forEach( function ( el ) {
			s[ keyOf( el, seen ) ] = 'checkbox' === el.type || 'radio' === el.type ? el.checked : el.value;
		} );
		return s;
	}
	// Fields that appeared or disappeared (lists filled later) are not a change on their own.
	function differs( a, b ) {
		return Object.keys( b ).some( function ( k ) {
			return k in a && a[ k ] !== b[ k ];
		} );
	}
	var current = snap();
	function tools() {
		if ( undoBtn ) {
			undoBtn.disabled = ! past.length;
			redoBtn.disabled = ! future.length;
		}
	}
	function commit() {
		clearTimeout( pend );
		pend = 0;
		if ( restoring ) {
			return;
		}
		var now = snap();
		if ( differs( current, now ) ) {
			past.push( current );
			if ( past.length > 100 ) {
				past.shift();
			}
			future = [];
		}
		current = now;
		tools();
	}
	function restore( state ) {
		var seen = {};
		var changed = [];
		restoring = true;
		form.vsfyRestoring = true;
		controls().forEach( function ( el ) {
			var k = keyOf( el, seen );
			if ( ! ( k in state ) ) {
				return;
			}
			if ( 'checkbox' === el.type || 'radio' === el.type ) {
				if ( el.checked !== state[ k ] ) {
					el.checked = state[ k ];
					changed.push( el );
				}
			} else if ( el.value !== state[ k ] ) {
				el.value = state[ k ];
				changed.push( el );
			}
		} );
		changed.forEach( function ( el ) {
			el.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			el.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			el.dispatchEvent( new Event( 'vsfy-restore' ) );
		} );
		form.vsfyRestoring = false;
		restoring = false;
		clearTimeout( pend );
		current = snap();
		tools();
	}
	function undo() {
		if ( pend ) {
			commit();
		}
		if ( past.length ) {
			future.push( current );
			restore( past.pop() );
			toast( L.undone );
		}
	}
	function redo() {
		if ( future.length ) {
			past.push( current );
			restore( future.pop() );
			toast( L.redone );
		}
	}
	if ( form ) {
		form.addEventListener( 'change', function () {
			// Deferred past the form's own handlers: a style preset sets several fields and must stay one step.
			setTimeout( commit, 0 );
		} );
		form.addEventListener( 'vsfy-change', function () {
			setTimeout( commit, 0 );
		} );
		form.addEventListener( 'input', function () {
			if ( ! restoring ) {
				clearTimeout( pend );
				pend = setTimeout( commit, 700 );
			}
		} );
	}
	if ( undoBtn ) {
		undoBtn.title = L.undo + ' (' + ( MAC ? '⌘Z' : 'Ctrl+Z' ) + ')';
		redoBtn.title = L.redo + ' (' + ( MAC ? '⇧⌘Z' : 'Ctrl+Y' ) + ')';
		undoBtn.addEventListener( 'click', undo );
		redoBtn.addEventListener( 'click', redo );
	}

	// Shortcuts: Ctrl+Z / Ctrl+Y (⌘Z / ⇧⌘Z), P toggles the mode, 1–3 pick the device. Text fields keep their keys.
	// "Try it": the width of the gallery on the mock page, as the block's alignment sets it on the site.
	var aligns = Array.prototype.slice.call( document.querySelectorAll( '[data-vsfs-align]' ) );
	aligns.forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			var v = b.getAttribute( 'data-vsfs-align' );
			aligns.forEach( function ( o ) {
				o.classList.toggle( 'is-active', o === b );
				o.setAttribute( 'aria-pressed', o === b ? 'true' : 'false' );
			} );
			body.classList.toggle( 'vsfs-align-wide', 'wide' === v );
			body.classList.toggle( 'vsfs-align-full', 'full' === v );
		} );
		if ( b.classList.contains( 'is-active' ) ) {
			body.classList.toggle( 'vsfs-align-wide', 'wide' === b.getAttribute( 'data-vsfs-align' ) );
		}
	} );
	var devices = Array.prototype.slice.call( document.querySelectorAll( '[data-vsfy-device]' ) );
	devices.forEach( function ( b, i ) {
		b.title += ' (' + ( i + 1 ) + ')';
		b.addEventListener( 'click', hush );
	} );
	modeButtons.forEach( function ( b ) {
		b.title = b.textContent.trim() + ' (P)';
	} );
	document.addEventListener( 'keydown', function ( e ) {
		var t = e.target;
		var typing = t && ( t.isContentEditable || /^(TEXTAREA|SELECT)$/.test( t.tagName ) || ( 'INPUT' === t.tagName && ! /^(checkbox|radio|range|color|button)$/.test( t.type ) ) );
		var mod = MAC ? e.metaKey : e.ctrlKey;
		var key = ( e.key || '' ).toLowerCase();
		if ( mod && ! e.altKey && ( 'z' === key || 'y' === key ) ) {
			if ( typing ) {
				return;
			}
			e.preventDefault();
			if ( 'y' === key || e.shiftKey ) {
				redo();
			} else {
				undo();
			}
			return;
		}
		if ( typing || mod || e.altKey || e.metaKey || e.ctrlKey ) {
			return;
		}
		if ( 'p' === key ) {
			setMode( designing() ? 'preview' : 'design' );
		} else if ( /^[123]$/.test( key ) && devices[ +key - 1 ] ) {
			devices[ +key - 1 ].click();
		}
	} );

	// Panel widths: drag the inner edge, double-click resets. Stored per browser.
	var WIDTHS = 'devenziVideoStudioPanels';
	var widths = {};
	try {
		widths = JSON.parse( window.localStorage.getItem( WIDTHS ) || '{}' ) || {};
	} catch ( err ) {
		widths = {};
	}
	function applyWidths() {
		[ 'l', 'r' ].forEach( function ( side ) {
			if ( widths[ side ] ) {
				form.style.setProperty( '--vsfs-' + side + 'w', widths[ side ] + 'px' );
			} else {
				form.style.removeProperty( '--vsfs-' + side + 'w' );
			}
		} );
	}
	function keepWidths() {
		try {
			window.localStorage.setItem( WIDTHS, JSON.stringify( widths ) );
		} catch ( err ) {
			// No localStorage (e.g. private browsing): the width lasts for this page only.
		}
	}
	function setWidth( side, w ) {
		widths[ side ] = Math.round( Math.max( 280, Math.min( 600, w ) ) );
		applyWidths();
	}
	if ( form ) {
		applyWidths();
		Array.prototype.forEach.call( document.querySelectorAll( '[data-vsfs-grip]' ), function ( grip ) {
			var side = grip.getAttribute( 'data-vsfs-grip' );
			var panel = grip.parentNode;
			grip.title = L.panelWidth;
			grip.setAttribute( 'aria-label', L.panelWidth );
			grip.addEventListener( 'pointerdown', function ( e ) {
				var x0 = e.clientX;
				var w0 = panel.getBoundingClientRect().width;
				e.preventDefault();
				grip.setPointerCapture( e.pointerId );
				body.classList.add( 'is-resizing' );
				panel.classList.add( 'is-edge' );
				var move = function ( ev ) {
					setWidth( side, 'l' === side ? w0 + ev.clientX - x0 : w0 - ( ev.clientX - x0 ) );
				};
				var up = function () {
					grip.removeEventListener( 'pointermove', move );
					grip.removeEventListener( 'pointerup', up );
					grip.removeEventListener( 'pointercancel', up );
					body.classList.remove( 'is-resizing' );
					panel.classList.remove( 'is-edge' );
					keepWidths();
				};
				grip.addEventListener( 'pointermove', move );
				grip.addEventListener( 'pointerup', up );
				grip.addEventListener( 'pointercancel', up );
			} );
			grip.addEventListener( 'dblclick', function () {
				delete widths[ side ];
				applyWidths();
				keepWidths();
			} );
			grip.addEventListener( 'keydown', function ( e ) {
				var step = { ArrowLeft: -16, ArrowRight: 16 }[ e.key ];
				if ( step ) {
					e.preventDefault();
					setWidth( side, panel.getBoundingClientRect().width + ( 'l' === side ? step : -step ) );
					keepWidths();
				}
			} );
		} );
	}

	// Block editor overlay
	// "Done" flushes pending saves first; the block then closes the overlay and re-renders.
	var done = document.querySelector( '[data-vsfs-done]' );
	if ( data.embed && done && window.parent !== window ) {
		var closing = false;
		var tell = function ( action, renamed ) {
			var name = form.querySelector( '[name="' + N + '[name]"]' );
			window.parent.postMessage( {
				type: 'devenzi-video-studio',
				action: action,
				slug: form.getAttribute( 'data-slug' ) || '',
				name: name ? name.value : '',
				renamed: renamed || ''
			}, window.location.origin );
		};
		form.addEventListener( 'vsfy-saved', function ( e ) {
			tell( 'saved', e.detail && e.detail.renamed );
			// Changes made while that save ran are saved next; close only once nothing is left.
			if ( closing && ! ( e.detail && e.detail.dirty ) ) {
				tell( 'close' );
			}
		} );
		form.addEventListener( 'vsfy-leave', function () {
			tell( 'close' );
		} );
		form.addEventListener( 'vsfy-save-failed', function () {
			closing = false;
			done.disabled = false;
		} );
		done.addEventListener( 'click', function () {
			if ( ! form.hasAttribute( 'data-dirty' ) ) {
				tell( 'close' );
				return;
			}
			closing = true;
			done.disabled = true;
			form.dispatchEvent( new Event( 'submit', { cancelable: true } ) );
		} );
	}

	// A quick style sets values in "Cards" and "Play button": say which, with the way there.
	var presetNote = document.querySelector( '[data-vsfy-preset-note]' );
	if ( presetNote && L.presetSet ) {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-vsfy-preset]' ), function ( radio ) {
			radio.addEventListener( 'change', function () {
				if ( ! radio.checked || form.vsfyRestoring ) {
					return;
				}
				var name = radio.closest( 'label' ).querySelector( 'strong' );
				var parts = L.presetParts || {};
				presetNote.textContent = '';
				var text = document.createElement( 'span' );
				text.textContent = L.presetSet.replace( '%s', name ? name.textContent.replace( /\s*·?\s*Pro$/, '' ).trim() : '' ) + ' ' + Object.keys( parts ).map( function ( k ) {
					return parts[ k ];
				} ).join( ', ' ) + '.';
				presetNote.appendChild( text );
				[ [ 'cards', L.toCards ], [ 'play', L.toPlay ] ].forEach( function ( go ) {
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.textContent = go[ 1 ];
					b.addEventListener( 'click', function () {
						toLook( false, go[ 0 ] );
					} );
					presetNote.appendChild( b );
				} );
				presetNote.hidden = false;
			} );
		} );
	}

	// Cards: the sketch of a card. Its marks lead to their setting, it follows the values, and a mark goes away
	// with a setting the layout does not use.
	( function () {
		var map = document.querySelector( '[data-vsfy-cm]' );
		if ( ! map || ! form ) {
			return;
		}
		var keys = [ 'ratio', 'card_size', 'radius', 'shadow', 'caption', 'hover' ];
		function inputs( key ) {
			return field( 'look.' + key );
		}
		function rowOf( key ) {
			var i = inputs( key )[ 0 ];
			return i ? i.closest( '.vsfya-row, .vsfya-range, .vsfya-toggle' ) : null;
		}
		function value( key ) {
			var all = Array.prototype.slice.call( inputs( key ) );
			var box = all.filter( function ( i ) {
				return 'checkbox' === i.type;
			} )[ 0 ];
			if ( box ) {
				return box.checked ? '1' : '0';
			}
			var on = all.filter( function ( i ) {
				return 'radio' !== i.type || i.checked;
			} )[ 0 ];
			return on ? on.value : '';
		}
		function paint() {
			var ratio = { '16x9': '16 / 9', '4x3': '4 / 3', '1x1': '1 / 1', '9x16': '9 / 16' }[ value( 'ratio' ) ] || '16 / 9';
			map.style.setProperty( '--cm-ratio', ratio );
			map.style.setProperty( '--cm-r', Math.round( ( +value( 'radius' ) || 0 ) * 0.6 ) + 'px' );
			map.style.setProperty( '--cm-w', { s: '100px', m: '116px', l: '130px' }[ value( 'card_size' ) ] || '116px' );
			map.classList.toggle( 'is-flat', '0' === value( 'shadow' ) );
			map.classList.toggle( 'is-overlay', 'overlay' === value( 'caption' ) );
			map.classList.toggle( 'is-tall', '9x16' === value( 'ratio' ) );
			// The play button of the sketch as it is now: color (a gradient too), its icon, material and shape. The
			// tiles further down keep one neutral look; this is the place that shows the choice.
			var fill = ( value( 'play_fill' ) || '#ffffff' ).split( ',' );
			var c1 = /^#[0-9a-f]{6}$/i.test( fill[ 0 ] ) ? fill[ 0 ] : '#ffffff';
			var c2 = /^#[0-9a-f]{6}$/i.test( fill[ 1 ] || '' ) ? fill[ 1 ] : '';
			var n = parseInt( c1.slice( 1 ), 16 );
			var lum = ( 0.299 * ( n >> 16 ) + 0.587 * ( ( n >> 8 ) & 255 ) + 0.114 * ( n & 255 ) ) / 255;
			map.style.setProperty( '--cm-pf', c2 ? 'linear-gradient(135deg, ' + c1 + ', ' + c2 + ')' : c1 );
			map.style.setProperty( '--cm-pc', c1 );
			map.style.setProperty( '--cm-pi', value( 'play_ink' ) || ( lum > 0.6 ? '#14161b' : '#fff' ) );
			[ 'circle', 'square', 'wide', 'bare' ].forEach( function ( s ) {
				map.classList.toggle( 'is-ps-' + s, s === ( value( 'play_shape' ) || 'circle' ) );
			} );
			[ 'solid', 'glass', 'gold', 'silver' ].forEach( function ( m ) {
				map.classList.toggle( 'is-pm-' + m, m === ( value( 'play_style' ) || 'solid' ) );
			} );
			keys.forEach( function ( key ) {
				var row = rowOf( key );
				var gone = ! row || !! row.closest( '[hidden]' );
				Array.prototype.forEach.call( map.querySelectorAll( '[data-vsfy-cm-go="' + key + '"]' ), function ( b ) {
					b.hidden = gone;
				} );
			} );
		}
		map.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-vsfy-cm-go]' );
			if ( ! b ) {
				return;
			}
			var key = b.getAttribute( 'data-vsfy-cm-go' );
			if ( 'play' === key ) {
				toLook( false, 'play' );
				return;
			}
			var row = rowOf( key );
			if ( row ) {
				row.scrollIntoView( { block: 'center', behavior: 'smooth' } );
				row.classList.remove( 'is-flash' );
				void row.offsetWidth;
				row.classList.add( 'is-flash' );
			}
		} );
		form.addEventListener( 'input', paint );
		form.addEventListener( 'change', function () {
			setTimeout( paint, 0 ); // after admin.js has shown or hidden what the layout uses
		} );
		form.addEventListener( 'vsfy-filled', paint );
		paint();
	}() );

	// Style and colors: every part that has a color, in its color. A click leads to the part and opens its color.
	( function () {
		var box = document.querySelector( '[data-vsfy-colormap]' );
		if ( ! box || ! form ) {
			return;
		}
		var own = box.closest( '[data-topic]' );
		function rows() {
			return Array.prototype.filter.call( form.querySelectorAll( '[data-vsfy-fill]' ), function ( r ) {
				return r.closest( '[data-topic]' ) !== own && ! r.closest( '[hidden]' );
			} );
		}
		function paint() {
			box.textContent = '';
			rows().forEach( function ( row ) {
				var topic = row.closest( '[data-topic]' );
				var head = topic && topic.querySelector( '.vsfs-sh h3' );
				var label = row.querySelector( '.vsfya-row-label' );
				var name = /\[(play_fill|sub_fill)\]$/.test( row.querySelector( '[data-vsfy-fill-value]' ).name ) && head
					? head.firstChild.textContent.trim()
					: ( label ? label.textContent.trim() : '' );
				var b = document.createElement( 'button' );
				b.type = 'button';
				b.className = 'vsfya-colormap-chip';
				var chip = document.createElement( 'i' );
				chip.style.background = row.querySelector( '.vsfya-fill-chip' ).style.background;
				b.appendChild( chip );
				b.appendChild( document.createTextNode( name ) );
				b.addEventListener( 'click', function () {
					var rail = topic && document.querySelector( '.vsfs-rail [data-rail="' + topic.getAttribute( 'data-topic' ) + '"]' );
					if ( rail ) {
						rail.click();
					}
					for ( var d = row.closest( 'details' ); d; d = d.parentElement && d.parentElement.closest( 'details' ) ) {
						d.open = true;
					}
					setTimeout( function () {
						row.scrollIntoView( { block: 'center' } );
						var open = row.querySelector( '[data-vsfy-fill-open]' );
						if ( open && 'true' !== open.getAttribute( 'aria-expanded' ) ) {
							open.click();
						}
					}, 350 );
				} );
				box.appendChild( b );
			} );
			box.hidden = ! box.children.length;
		}
		form.addEventListener( 'change', function () {
			setTimeout( paint, 0 );
		} );
		form.addEventListener( 'vsfy-filled', paint );
		setTimeout( paint, 0 ); // after admin.js has painted the color rows
	}() );

	// "Show me" in the guides of the help tab: ?show=<part> points at that part of the studio.
	var showPart = ( new URLSearchParams( location.search ).get( 'show' ) || '' ).replace( /[^a-z]/g, '' );
	if ( showPart ) {
		history.replaceState( null, '', location.href.replace( /&show=[a-z]+/, '' ) );
		setTimeout( function () {
			var el = null;
			var railButton = document.querySelector( '.vsfs-rail [data-rail="' + showPart + '"]' );
			if ( railButton ) {
				railButton.click();
				el = document.querySelector( '[data-vsfs-topics] [data-topic="' + showPart + '"]' );
			} else if ( 'embed' === showPart ) {
				el = document.querySelector( '[data-vsfs-embed]' );
				if ( el ) {
					el.click();
				}
			} else {
				el = document.querySelector( '[data-vsfs-sect="' + showPart + '"]' );
				var box = el && el.offsetParent ? el.closest( '.vsfs-scroll' ) : null;
				if ( box ) {
					box.scrollTop += el.getBoundingClientRect().top - box.getBoundingClientRect().top - 8;
				} else {
					el = null;
				}
			}
			if ( el ) {
				el.classList.add( 'vsfs-pointed' );
				setTimeout( function () {
					el.classList.remove( 'vsfs-pointed' );
				}, 2600 );
			}
		}, 350 );
	}

	// 2.8.0: "Use the shared style again" in the line under "Layout and style".
	if ( form ) {
		var sharedBtn = form.querySelector( '[data-vsfs-look-shared]' );
		if ( sharedBtn ) {
			sharedBtn.addEventListener( 'click', function () {
				var site = lookRadio( '0' );
				if ( site && ! site.checked ) {
					site.click();
				}
			} );
		}
	}

	// 2.8.0: a closed "More …" fold says what is chosen inside, e.g. "As in the source · Both", so nobody has to open
	// it to know. Only choices that show as a word count: the checked tile of each group and the switches that are on.
	( function () {
		if ( ! form ) {
			return;
		}
		var folds = Array.prototype.slice.call( form.querySelectorAll( '.vsfs-panel details.vsfya-fold' ) );
		function words( el ) {
			var t = el.querySelector( 'strong, .vsfya-pick-name' ) || el;
			return ( t.textContent || '' ).replace( /\s+/g, ' ' ).trim();
		}
		function now( d ) {
			var body = d.querySelector( '.vsfya-fold-body' );
			var out = [];
			var seen = {};
			if ( ! body ) {
				return '';
			}
			Array.prototype.forEach.call( body.querySelectorAll( 'input' ), function ( i ) {
				// Nested folds speak for themselves; parts for another source or layout are hidden.
				if ( i.closest( 'details' ) !== d || i.closest( '[hidden]' ) || ! i.name ) {
					return;
				}
				if ( 'radio' === i.type && i.checked && ! seen[ i.name ] ) {
					seen[ i.name ] = true;
					var label = i.closest( 'label' );
					var w = label ? words( label ) : '';
					if ( w ) {
						out.push( w );
					}
				} else if ( 'checkbox' === i.type && i.checked ) {
					var row = i.closest( '.vsfya-toggle' );
					if ( row ) {
						out.push( words( row ) );
					}
				}
			} );
			return out.slice( 0, 4 ).join( ' · ' ) + ( out.length > 4 ? ' …' : '' );
		}
		function paint() {
			folds.forEach( function ( d ) {
				var sum = d.querySelector( 'summary' );
				if ( ! sum ) {
					return;
				}
				var small = sum.querySelector( '.vsfya-fold-now' );
				if ( ! small ) {
					small = document.createElement( 'small' );
					small.className = 'vsfya-fold-now';
					sum.appendChild( small );
				}
				small.textContent = d.open ? '' : now( d );
				// How many options wait inside (those of this layout and source only).
				var n = sum.querySelector( '.vsfya-fold-n' );
				if ( n ) {
					var count = Array.prototype.filter.call( d.querySelectorAll( '.vsfya-fold-body .vsfya-toggle, .vsfya-fold-body .vsfya-row, .vsfya-fold-body .vsfya-range, .vsfya-fold-body .vsfya-setting, .vsfya-fold-body .vsfs-field' ), function ( r ) {
						return r.closest( 'details' ) === d && ! r.closest( '[hidden]' ) && ! ( r.parentElement && r.parentElement.closest( '.vsfya-row' ) );
					} ).length;
					n.textContent = count;
					n.hidden = ! count;
					n.title = count;
				}
			} );
		}
		folds.forEach( function ( d ) {
			d.addEventListener( 'toggle', paint );
		} );
		form.addEventListener( 'change', function () {
			setTimeout( paint, 0 );
		} );
		paint();
	}() );

	// Videos or Shorts (2.10.11). The preview says what a channel has: its regular videos and its Shorts, each with
	// a count and three thumbnails. The Shorts wall takes the Shorts when the channel has some, and a channel link
	// ending in /shorts picks them too; both say so in a toast.
	var channelKinds = null;
	function contentRadio( v ) {
		return form ? form.querySelector( '[name="' + N + '[content]"][value="' + v + '"]' ) : null;
	}
	function fromChannel() {
		var src = form ? form.querySelector( '[data-vsfy-source]:checked' ) : null;
		return !! src && 'channel' === src.value;
	}
	document.addEventListener( 'vsfy:source', function ( e ) {
		channelKinds = ( e.detail && e.detail.kinds ) || null;
	} );
	if ( form ) {
		var lastShortsLink = '';
		var onShorts = function ( text, back ) {
			var r = contentRadio( 'shorts' );
			if ( r && ! r.checked ) {
				r.click();
				toast( text, back ? function () {
					var b = contentRadio( back );
					if ( b && ! b.checked ) {
						b.click();
					}
				} : null );
			}
		};
		var watchKind = function ( e ) {
			var t = e.target;
			if ( ! t || ! t.name ) {
				return;
			}
			if ( 'change' === e.type && N + '[layout]' === t.name && 'shorts' === t.value && t.checked && fromChannel() ) {
				var was = contentRadio( 'videos' );
				if ( was && was.checked && channelKinds && channelKinds.shorts && channelKinds.shorts.count ) {
					setTimeout( function () {
						onShorts( L.shortsWall || '', 'videos' );
					}, 0 );
				}
			} else if ( N + '[channel_input]' === t.name ) {
				var v = t.value.trim();
				var isShorts = /youtube\.com\/(?:channel\/UC[\w-]{22}|@[^\/?#\s]+|c\/[^\/?#\s]+|user\/[^\/?#\s]+)\/shorts\/?(?:[?#]\S*)?$/i.test( v );
				// Once per link: choosing "Videos" afterwards stays chosen while the field is edited.
				if ( isShorts && v !== lastShortsLink ) {
					lastShortsLink = v;
					setTimeout( function () {
						onShorts( L.shortsLink || '', '' );
					}, 0 );
				}
			}
		};
		form.addEventListener( 'change', watchKind );
		form.addEventListener( 'input', watchKind );
	}

	// Step by step (2.7.0): a new gallery starts with a short guide instead of the full studio – videos, look, on a
	// page. The panels stay out of sight until "Show all settings" or "Done". Every choice in the guide clicks the real
	// field in the panels, so saving, the preview and undo work as everywhere else.
	( function () {
		// 2.9.1: also for a gallery that is saved but not set up – the empty "Default" made on install, which
		// "Let's go" on the welcome page opens. Without this a newcomer met the full studio and never the guide.
		var setUp = !! form && !! form.getAttribute( 'data-slug' ) && '0' !== form.getAttribute( 'data-configured' );
		if ( ! form || ! preview || setUp || /[?&]guide=0\b/.test( window.location.search ) ) {
			return;
		}
		var step = 0;
		var card = document.createElement( 'aside' );
		card.className = 'vsfs-panel vsfs-guide';
		card.setAttribute( 'aria-label', L.guideTag || 'Step by step' );
		var names = [ L.guide1 || 'Videos', L.guide2 || 'Look', L.guide3 || 'On a page' ];
		var CHECK = '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 10.5 3.2 3.2L15 7"/></svg>';
		card.innerHTML = '<div class="vsfs-guide-head"><span class="vsfs-guide-tag"></span>'
			+ '<button type="button" class="vsfs-guide-all" data-guide-all></button></div>'
			+ '<ol class="vsfs-guide-steps">' + names.map( function ( n, i ) {
				return '<li><button type="button" data-guide-go="' + i + '"><b>' + ( i + 1 ) + '</b><i>' + CHECK + '</i><span></span></button></li>';
			} ).join( '' ) + '</ol>'
			+ '<div class="vsfs-guide-body" data-guide-body></div>'
			+ '<div class="vsfs-guide-foot"><button type="button" class="vsfya-btn" data-guide-back></button>'
			+ '<button type="button" class="vsfya-btn vsfya-btn--primary" data-guide-next></button></div>';
		card.querySelector( '.vsfs-guide-tag' ).textContent = L.guideTag || 'Step by step';
		card.querySelector( '[data-guide-all]' ).textContent = L.guideAll || 'Show all settings';
		card.querySelector( '[data-guide-back]' ).textContent = L.guideBack || 'Back';
		names.forEach( function ( n, i ) {
			card.querySelector( '[data-guide-go="' + i + '"] span' ).textContent = n;
		} );
		form.insertBefore( card, form.querySelector( '.vsfs-left' ) );
		body.classList.add( 'is-guided' );
		select( null );

		var bodyEl = card.querySelector( '[data-guide-body]' );
		var next = card.querySelector( '[data-guide-next]' );
		var back = card.querySelector( '[data-guide-back]' );
		var embedPop = form.querySelector( '[data-vsfs-embed-pop]' );
		var embedBox = form.querySelector( '[data-vsfy-embed]' );

		function ready() {
			return !! preview.querySelector( '.vsfy' ) && ! preview.querySelector( '.vsfya-start' );
		}
		function el( tag, cls, text ) {
			var e = document.createElement( tag );
			if ( cls ) {
				e.className = cls;
			}
			if ( text ) {
				e.textContent = text;
			}
			return e;
		}
		// A copy of real tiles; a click on the copy clicks the original, so admin.js and the undo history see it.
		function proxies( selector, skip, cls ) {
			var wrap = el( 'div', 'vsfs-guide-tiles ' + cls );
			Array.prototype.forEach.call( form.querySelectorAll( selector ), function ( orig ) {
				if ( skip && skip( orig ) ) {
					return;
				}
				var copy = orig.cloneNode( true );
				Array.prototype.forEach.call( copy.querySelectorAll( 'input' ), function ( i ) {
					i.removeAttribute( 'name' );
					i.removeAttribute( 'id' );
					i.tabIndex = -1;
				} );
				copy.removeAttribute( 'data-vsfy-swatch' );
				copy.removeAttribute( 'id' );
				var input = orig.matches( 'input' ) ? orig : orig.querySelector( 'input' );
				// cloneNode copies the checked attribute of the page load, not the current choice.
				var copyInput = copy.querySelector( 'input' );
				if ( copyInput && input ) {
					copyInput.checked = input.checked;
				}
				if ( 'BUTTON' !== copy.tagName ) {
					copy.setAttribute( 'role', 'radio' );
					copy.setAttribute( 'aria-checked', input && input.checked ? 'true' : 'false' );
					copy.tabIndex = 0;
				}
				copy.addEventListener( 'click', function ( e ) {
					e.preventDefault();
					e.stopPropagation();
					( input || orig ).click();
					setTimeout( draw, 60 );
				} );
				copy.addEventListener( 'keydown', function ( e ) {
					if ( 'Enter' === e.key || ' ' === e.key ) {
						e.preventDefault();
						copy.click();
					}
				} );
				wrap.appendChild( copy );
			} );
			return wrap;
		}
		// One color for the whole gallery: each swatch gives every part its color (play button, highlight, arrows, badge
		// …), like "Use for all parts" in the color picker. It sets the real fields of the Design panel, so the preview,
		// undo and saving work as there; one click is one undo step.
		function colorChoice() {
			var wrap = el( 'div', 'vsfs-guide-tiles vsfya-swatches' );
			var names = ( ( window.devenziVideoAdmin || {} ).fills || {} ).swatches || {};
			var parts = function () {
				return Array.prototype.slice.call( form.querySelectorAll( '.vsfs-right [data-vsfy-fill]:not([data-vsfy-fill-solid]) [data-vsfy-fill-value]' ) );
			};
			var play = form.querySelector( '.vsfs-right [data-vsfy-fill-value][name$="[play_fill]"]' );
			Object.keys( names ).forEach( function ( hex ) {
				var b = el( 'button', 'vsfya-swatch' );
				b.type = 'button';
				b.style.setProperty( '--c', hex );
				b.title = names[ hex ];
				b.setAttribute( 'aria-label', names[ hex ] );
				b.setAttribute( 'role', 'radio' );
				var on = !! play && play.value.toLowerCase() === hex;
				b.classList.toggle( 'is-active', on );
				b.setAttribute( 'aria-checked', on ? 'true' : 'false' );
				b.addEventListener( 'click', function () {
					parts().forEach( function ( i ) {
						if ( i.value !== hex ) {
							i.value = hex;
							i.dispatchEvent( new Event( 'input', { bubbles: true } ) );
							i.dispatchEvent( new Event( 'change', { bubbles: true } ) );
						}
					} );
					form.dispatchEvent( new Event( 'vsfy-change' ) );
					setTimeout( draw, 60 );
				} );
				wrap.appendChild( b );
			} );
			return wrap;
		}
		function group( title, content, cls ) {
			var g = el( 'div', 'vsfs-guide-group' + ( cls ? ' ' + cls : '' ) );
			g.appendChild( el( 'h3', '', title ) );
			g.appendChild( content );
			return g;
		}
		function found() {
			var box = form.querySelector( '[data-vsfy-found]' );
			if ( box && ! box.hidden && box.textContent.trim() ) {
				// The box sits in the hidden panel, so innerText has no line breaks: its parts are joined with a dash.
				var parts = Array.prototype.map.call( box.querySelectorAll( 'strong, span, small, p' ), function ( c ) {
					return c.children.length ? '' : c.textContent.trim();
				} ).filter( Boolean );
				return { text: parts.length ? parts.join( ' – ' ) : box.textContent.trim(), warn: box.classList.contains( 'is-warn' ) };
			}
			var n = preview.querySelectorAll( '[data-video]' ).length;
			return ready() ? { text: ( L.guideCount || '%d videos in the preview.' ).replace( '%d', n ), warn: false } : null;
		}

		// A channel with Shorts: which of its videos play – regular ones, Shorts or both, each with a small preview.
		// A click picks the real "Show" field under "More: order, pinned videos, videos or Shorts".
		function kindChoice() {
			var k = channelKinds;
			if ( ! fromChannel() || ! k || ! k.shorts || ! k.shorts.count || ! contentRadio( 'videos' ) ) {
				return null;
			}
			var wrap = el( 'div', 'vsfs-guide-tiles vsfs-guide-kinds' );
			wrap.setAttribute( 'role', 'radiogroup' );
			wrap.setAttribute( 'aria-label', L.gKind || '' );
			[ 'videos', 'shorts', 'all' ].forEach( function ( v ) {
				var radio = contentRadio( v );
				if ( ! radio ) {
					return;
				}
				var tile = el( 'button', 'vsfs-guide-kind is-' + v );
				tile.type = 'button';
				tile.setAttribute( 'role', 'radio' );
				tile.setAttribute( 'aria-checked', radio.checked ? 'true' : 'false' );
				var pics = el( 'span', 'vsfs-guide-kind-pics' );
				pics.setAttribute( 'aria-hidden', 'true' );
				var v1 = ( k.videos && k.videos.thumbs ) || [];
				var s1 = k.shorts.thumbs || [];
				var list = 'videos' === v ? v1.map( function ( u ) {
					return [ u, 'wide' ];
				} ) : ( 'shorts' === v ? s1.map( function ( u ) {
					return [ u, 'tall' ];
				} ) : [ [ v1[ 0 ], 'wide' ], [ s1[ 0 ], 'tall' ] ].filter( function ( p ) {
					return p[ 0 ];
				} ) );
				list.forEach( function ( p ) {
					var img = el( 'img', 'is-' + p[ 1 ] );
					img.src = p[ 0 ];
					img.alt = '';
					pics.appendChild( img );
				} );
				if ( ! list.length ) {
					pics.appendChild( el( 'i', 'is-empty' ) );
				}
				tile.appendChild( pics );
				var label = radio.closest( 'label' );
				tile.appendChild( el( 'strong', '', label ? label.textContent.trim() : v ) );
				if ( 'all' !== v ) {
					var n = ( k[ v ] && k[ v ].count ) || 0;
					tile.appendChild( el( 'small', '', n ? ( L.gKindCount || '%d newest' ).replace( '%d', n ) : ( L.gKindNone || '' ) ) );
				}
				tile.addEventListener( 'click', function () {
					if ( ! radio.checked ) {
						radio.click();
					}
					setTimeout( draw, 60 );
				} );
				wrap.appendChild( tile );
			} );
			return group( L.gKind || 'Videos, Shorts or both?', wrap, 'is-kinds' );
		}

		function draw() {
			Array.prototype.forEach.call( card.querySelectorAll( '[data-guide-go]' ), function ( b, i ) {
				b.parentNode.className = i === step ? 'is-on' : ( i < step ? 'is-done' : '' );
				b.disabled = i > 0 && ! ready();
				if ( i === step ) {
					b.setAttribute( 'aria-current', 'step' );
				} else {
					b.removeAttribute( 'aria-current' );
				}
			} );
			// The embed box only visits step 3; it belongs in the popover, where admin.js refreshes it.
			if ( embedBox && embedPop && bodyEl.contains( embedBox ) ) {
				embedPop.appendChild( embedBox );
			}
			var act = document.activeElement;
			var focusKind = act && bodyEl.contains( act ) && act.classList.contains( 'vsfs-guide-kind' ) ? ( /\bis-(videos|shorts|all)\b/.exec( act.className ) || [] )[ 1 ] : '';
			bodyEl.innerHTML = '';
			back.hidden = 0 === step;
			if ( 0 === step ) {
				bodyEl.appendChild( el( 'h2', '', L.g1Title || 'Which videos should play?' ) );
				bodyEl.appendChild( el( 'p', '', L.g1Text || '' ) );
				var f = found();
				var note = el( 'p', 'vsfs-guide-note' + ( f ? ( f.warn ? ' is-warn' : ' is-ok' ) : '' ), f ? f.text : ( L.g1Wait || '' ) );
				bodyEl.appendChild( note );
				if ( f && f.warn ) {
					var help = el( 'button', 'vsfs-guide-link', L.g1Help || '' );
					help.type = 'button';
					help.addEventListener( 'click', leave );
					bodyEl.appendChild( help );
				}
				var kinds = f && ! f.warn ? kindChoice() : null;
				if ( kinds ) {
					bodyEl.appendChild( kinds );
					// The preview redraws this step after a pick: the focus stays on the tile picked.
					var again = focusKind && kinds.querySelector( '.vsfs-guide-kind.is-' + focusKind );
					if ( again ) {
						again.focus( { preventScroll: true } );
					}
				}
				next.textContent = L.guideNext || 'Next';
				next.disabled = ! ready();
			} else if ( 1 === step ) {
				bodyEl.appendChild( el( 'h2', '', L.g2Title || 'How should it look?' ) );
				bodyEl.appendChild( el( 'p', '', L.g2Text || '' ) );
				bodyEl.appendChild( group( L.gLayout || 'Layout', proxies( '.vsfs-right .vsfya-layout', function ( o ) {
					return o.classList.contains( 'is-locked' ) || ( o.querySelector( 'input' ) || {} ).disabled;
				}, 'vsfya-layouts' ), 'is-layouts' ) );
				bodyEl.appendChild( group( L.gStyle || 'Style', proxies( '.vsfs-right .vsfya-presets .vsfya-preset', function ( o ) {
					var i = o.querySelector( 'input' );
					return ! i || i.disabled || o.classList.contains( 'is-locked' ) || !! o.querySelector( '.vsfya-pro-tag' );
				}, 'vsfya-presets' ), 'is-styles' ) );
				bodyEl.appendChild( group( L.gColor || 'Color', colorChoice(), 'is-colors' ) );
				next.textContent = L.guideNext || 'Next';
				next.disabled = false;
			} else {
				bodyEl.appendChild( el( 'h2', '', L.g3Title || 'Put it on your website' ) );
				bodyEl.appendChild( el( 'p', '', data.embed ? ( L.g3Embed || '' ) : ( L.g3Text || '' ) ) );
				if ( embedBox && ! data.embed ) {
					bodyEl.appendChild( embedBox );
				}
				next.textContent = L.guideDone || 'Done';
				next.disabled = false;
			}
		}
		function go( i ) {
			if ( i > 0 && ! ready() ) {
				return;
			}
			step = Math.max( 0, Math.min( 2, i ) );
			draw();
			var h = bodyEl.querySelector( 'h2' );
			if ( h ) {
				h.tabIndex = -1;
				h.focus( { preventScroll: true } );
			}
		}
		// Back to the full studio; what was chosen stays.
		function leave() {
			if ( embedBox && embedPop && embedBox.parentNode !== embedPop ) {
				embedPop.appendChild( embedBox );
			}
			card.remove();
			body.classList.remove( 'is-guided' );
			observer.disconnect();
		}
		next.addEventListener( 'click', function () {
			if ( step < 2 ) {
				go( step + 1 );
				return;
			}
			leave();
			if ( data.embed ) {
				var done = document.querySelector( '[data-vsfs-done]' );
				if ( done ) {
					done.click();
				}
				return;
			}
			toast( L.guideDoneToast || '' );
		} );
		back.addEventListener( 'click', function () {
			go( step - 1 );
		} );
		card.querySelector( '[data-guide-all]' ).addEventListener( 'click', leave );
		Array.prototype.forEach.call( card.querySelectorAll( '[data-guide-go]' ), function ( b ) {
			b.addEventListener( 'click', function () {
				go( +b.getAttribute( 'data-guide-go' ) );
			} );
		} );
		// Copies of tiles must not reach admin.js as changes of their own.
		[ 'input', 'change' ].forEach( function ( type ) {
			card.addEventListener( type, function ( e ) {
				if ( ! e.target.name ) {
					e.stopPropagation();
				}
			} );
		} );
		// The first step follows the preview: the start card, the found videos or a problem with the link.
		var wait = 0;
		var observer = new MutationObserver( function () {
			clearTimeout( wait );
			wait = setTimeout( function () {
				if ( 0 === step || ( 1 === step && ! card.contains( document.activeElement ) ) ) {
					draw();
				}
			}, 120 );
		} );
		observer.observe( preview, { childList: true, subtree: false } );
		var foundBox = form.querySelector( '[data-vsfy-found]' );
		if ( foundBox ) {
			observer.observe( foundBox, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: [ 'hidden', 'class' ] } );
		}
		draw();
	}() );

	// 2.11.0: the Devenzi helper (helfer/). It reads the state of this gallery when it answers – plain values, read
	// fresh each time – and its "likely cause" cards hand their fix to the studio, which does it with its own undo.
	( function () {
		if ( ! form ) {
			return;
		}
		var store = window.devenzi_helfer_kontext = window.devenzi_helfer_kontext || {};
		var mine = store.screenroom = store.screenroom || {};
		function checked( name ) {
			var on = form.querySelector( '[name="' + N + '[' + name + ']"]:checked' );
			return on ? on.value : '';
		}
		var state = {
			layout: function () {
				return checked( 'layout' );
			},
			quelle: function () {
				return checked( 'source' );
			},
			inhalt: function () {
				return checked( 'content' );
			},
			eigener_stil: function () {
				return !! ownLook();
			},
			modus: function () {
				return designing() ? 'design' : 'preview';
			},
			// An @name or /c/ address instead of the channel ID (as admin.js tells it).
			kanal_handle: function () {
				var f = form.querySelector( '[name="' + N + '[channel_input]"]' );
				var v = f ? f.value.trim() : '';
				return '' !== v && ! /UC[A-Za-z0-9_-]{22}/.test( v ) && ( -1 !== v.indexOf( '@' ) || /youtube\.com\/c\//i.test( v ) );
			},
			leer: function () {
				return !! preview && ! preview.querySelector( '[data-vsfy-card], [data-vsfy-item], [data-vsfy-story], [data-vsfy-player]' );
			},
		};
		Object.keys( state ).forEach( function ( key ) {
			Object.defineProperty( mine, key, { get: state[ key ], enumerable: true, configurable: true } );
		} );

		// A change of the form, undone by itself: only the fields it changed go back, later edits stay.
		function asStep( fn ) {
			var before = snap();
			if ( ! fn() ) {
				return null;
			}
			commit();
			var back = {};
			Object.keys( current ).forEach( function ( k ) {
				if ( k in before && before[ k ] !== current[ k ] ) {
					back[ k ] = before[ k ];
				}
			} );
			return function () {
				commit();
				past.push( current );
				future = [];
				restore( back );
				toast( L.undone );
			};
		}
		function pick( name, value ) {
			var radio = form.querySelector( '[name="' + N + '[' + name + ']"][value="' + value + '"]' );
			if ( ! radio ) {
				return false;
			}
			if ( ! radio.checked ) {
				radio.click();
			}
			return true;
		}
		var actions = {
			layout: function ( v ) {
				return asStep( function () {
					return pick( 'layout', v );
				} );
			},
			inhalt: function ( v ) {
				return asStep( function () {
					return pick( 'content', v );
				} );
			},
			stil: function () {
				return asStep( function () {
					return pick( 'look_own', '0' );
				} );
			},
			modus: function ( v ) {
				if ( 'preview' !== v && 'design' !== v ) {
					return null;
				}
				var was = designing() ? 'design' : 'preview';
				setMode( v );
				return function () {
					setMode( was );
				};
			},
		};
		window.addEventListener( 'devenzi-helfer:aktion', function ( e ) {
			var d = e.detail || {};
			if ( 'screenroom' !== d.plugin || ! Object.prototype.hasOwnProperty.call( actions, d.ereignis ) ) {
				return;
			}
			var back = actions[ d.ereignis ]( String( d.wert ) );
			if ( back ) {
				d.erledigt = true;
				d.zurueck = back;
			}
		} );

		// "Show me" a topic of the design panel: open it there, as a click on the rail does.
		window.addEventListener( 'devenzi-helfer:zeige', function ( e ) {
			var m = /^screenroom\/studio\.([a-z]+)$/.exec( ( e.detail && e.detail.key ) || '' );
			var railButton = m ? document.querySelector( '.vsfs-rail [data-rail="' + m[ 1 ] + '"]' ) : null;
			if ( railButton ) {
				railButton.click();
			}
		} );
	}() );
} )();
