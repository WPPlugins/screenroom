/* Screenroom – studio. Builds on admin.js (saving, preview, fields) and adds the topic rail, the embed popover,
   the design/try modes and the selection bar. No dependencies. */
( function () {
	'use strict';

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

		var hold = 0; // Pauses the scroll spy while a rail click scrolls the panel.
		var spy = function () {
			if ( Date.now() < hold ) {
				return;
			}
			var top = scroller.scrollTop + 24;
			var current = 0;
			sections.forEach( function ( s, i ) {
				if ( s && s.offsetTop - scroller.offsetTop <= top ) {
					current = i;
				}
			} );
			// The last section may be too short to reach the top; count it once the panel is scrolled to the end.
			if ( scroller.scrollTop + scroller.clientHeight >= scroller.scrollHeight - 4 ) {
				current = sections.length - 1;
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
	function place( b, el, label ) {
		if ( ! el || ! el.isConnected ) {
			b.hidden = true;
			return;
		}
		var p = page.getBoundingClientRect();
		var r = el.getBoundingClientRect();
		b.style.left = ( r.left - p.left ) + 'px';
		b.style.top = ( r.top - p.top ) + 'px';
		b.style.width = r.width + 'px';
		b.style.height = r.height + 'px';
		b.firstChild.textContent = label || '';
		b.hidden = false;
	}
	function label( kind ) {
		return L[ kind ] || kind;
	}

	function hover( hit ) {
		hoverBox = hoverBox || boxFor( 'is-hover' );
		if ( ! hit || ( picked && hit.el === picked.el ) ) {
			hoverBox.hidden = true;
			return;
		}
		place( hoverBox, hit.el, label( hit.kind ) );
	}

	// Element bar
	function field( name ) {
		return form.querySelectorAll( '[name="' + N + '[' + name.replace( '.', '][' ) + ']"]' );
	}
	function ownLook() {
		var box = field( 'look_own' );
		box = box.length ? box[ box.length - 1 ] : null;
		return box && box.checked ? box : null;
	}
	function toLook( switchOn ) {
		var box = field( 'look_own' );
		box = box.length ? box[ box.length - 1 ] : null;
		if ( switchOn && box && ! box.checked ) {
			box.click();
		}
		var rail = document.querySelector( '[data-rail="look"]' );
		if ( rail ) {
			rail.click();
		}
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
		'look.play_style': [ 'vsfy--play-', [ 'glass', 'white', 'accent' ] ],
		'look.play_shape': [ 'vsfy--shape-', [ 'circle', 'square', 'wide', 'bare' ] ],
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
		t[ 1 ].forEach( function ( v ) {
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
		radios.forEach( function ( radio ) {
			var card = radio.closest( '.vsfya-pick' ).querySelector( '.vsfya-pick-card' );
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'vsfs-tile';
			b.innerHTML = card.innerHTML;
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
	function shownRow( all ) {
		return row( L.show, [
			chip( 'show_title', L.showTitle ),
			chip( 'show_date', L.showDate ),
			chip( 'show_views', L.showViews ),
			chip( 'show_desc', L.showDesc ),
			all ? chip( 'show_new', L.showNew ) : null,
			all ? chip( 'show_subscribe', L.subscribe ) : null
		] );
	}
	function clickRow() {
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
		var hideBox = form.querySelector( '[data-vsfy-hidden] input[value="' + hit.id + '"]' );
		if ( hideBox ) {
			acts.push( action( L.hide, function () {
				if ( ! hideBox.checked ) {
					hideBox.click();
				}
				toast( L.hidden );
				select( null );
			} ) );
		}
		var quote = form.querySelector( '.vsfya-quotes [name="' + N + '[quotes][' + hit.id + '][quote]"]' );
		if ( quote ) {
			acts.push( action( L.quote, function () {
				var det = quote.closest( 'details' );
				if ( det ) {
					det.open = true;
				}
				quote.scrollIntoView( { block: 'center', behavior: 'smooth' } );
				quote.focus( { preventScroll: true } );
			} ) );
		}
		if ( hit.id ) {
			acts.push( link( L.youtube, 'https://www.youtube.com/watch?v=' + encodeURIComponent( hit.id ) ) );
		}
		rows.push( shownRow() );
		rows.push( row( '', acts ) );
		return rows;
	}

	function rowsFor( hit ) {
		switch ( hit.kind ) {
			case 'video':
				return videoRows( hit );
			case 'title':
			case 'meta':
				return [ shownRow() ];
			case 'badge':
				return [ row( L.show, [ chip( 'show_new', L.showNew ) ] ) ];
			case 'subscribe':
				return [ row( '', [ chip( 'show_subscribe', L.subscribe ) ] ) ];
			case 'play':
				if ( ownLook() ) {
					return [
						row( L.playStyle, [ tiles( 'look.play_style' ) || seg( 'look.play_style', { glass: L.glass, white: L.white, accent: L.color } ) ] ),
						row( L.playShape, [ tiles( 'look.play_shape' ) || seg( 'look.play_shape', { circle: L.circle, square: L.square, wide: L.wide, bare: L.bare } ) ] ),
						row( L.playIcon, [ tiles( 'look.play_icon' ) ] ),
						clickRow(),
						row( '', [ action( L.moreLook, function () {
							toLook( false );
						} ) ] )
					];
				}
				return [ clickRow(), row( '', [ action( L.ownLook, function () {
					toLook( true );
				} ), data.designUrl ? link( L.look, data.designUrl ) : null ] ) ];
			case 'controls':
				return [
					row( L.navPlace, [ tiles( 'nav_place' ) ] ),
					row( L.navStyle, [ tiles( 'nav_style' ) ] ),
					row( L.navSize, [ tiles( 'nav_size' ) ] ),
					row( L.navProgress, [ tiles( 'nav_progress' ) ] ),
				];
			default:
				return [ layoutRow(), shownRow( true ), clickRow(), row( '', [ action( ownLook() ? L.moreLook : L.ownLook, function () {
					toLook( true );
				} ) ] ) ];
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
	function positionBar() {
		if ( ! bar || bar.hidden || ! picked ) {
			return;
		}
		var p = page.getBoundingClientRect();
		var r = picked.el.getBoundingClientRect();
		var w = bar.offsetWidth;
		var h = bar.offsetHeight;
		var left = Math.max( 8, Math.min( r.left - p.left, p.width - w - 8 ) );
		var top = r.top - p.top - h - 10;
		if ( r.top - h - 10 < 70 ) {
			top = r.bottom - p.top + 10;
		}
		bar.style.left = left + 'px';
		bar.style.top = top + 'px';
	}

	function select( hit ) {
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
	function toast( text ) {
		toastEl = toastEl || ( function () {
			var t = document.createElement( 'div' );
			t.className = 'vsfs-toast';
			t.setAttribute( 'role', 'status' );
			body.appendChild( t );
			return t;
		}() );
		toastEl.textContent = text;
		toastEl.classList.add( 'is-on' );
		clearTimeout( toastEl.vsfyT );
		toastEl.vsfyT = setTimeout( function () {
			toastEl.classList.remove( 'is-on' );
		}, 2600 );
	}

	if ( page && preview && form ) {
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
			if ( ! designing() ) {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
			select( resolve( e.target ) );
		}, true );
		preview.addEventListener( 'mousemove', function ( e ) {
			if ( designing() ) {
				hover( resolve( e.target ) );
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
				positionBar();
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
	var devices = Array.prototype.slice.call( document.querySelectorAll( '[data-vsfy-device]' ) );
	devices.forEach( function ( b, i ) {
		b.title += ' (' + ( i + 1 ) + ')';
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
				var move = function ( ev ) {
					setWidth( side, 'l' === side ? w0 + ev.clientX - x0 : w0 - ( ev.clientX - x0 ) );
				};
				var up = function () {
					grip.removeEventListener( 'pointermove', move );
					grip.removeEventListener( 'pointerup', up );
					grip.removeEventListener( 'pointercancel', up );
					body.classList.remove( 'is-resizing' );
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
		var tell = function ( action ) {
			var name = form.querySelector( '[name="' + N + '[name]"]' );
			window.parent.postMessage( {
				type: 'devenzi-video-studio',
				action: action,
				slug: form.getAttribute( 'data-slug' ) || '',
				name: name ? name.value : ''
			}, window.location.origin );
		};
		form.addEventListener( 'vsfy-saved', function ( e ) {
			tell( 'saved' );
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
} )();
