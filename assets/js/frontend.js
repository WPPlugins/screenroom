/* Screenroom – front end. No dependencies. */
( function () {
	'use strict';

	var CONSENT_KEY = 'vsfy-consent';
	var YT_ORIGIN = 'https://www.youtube-nocookie.com';
	var facades = typeof WeakMap === 'function' ? new WeakMap() : null;
	var endHandlers = [];
	var startWatch = [];
	var playerId = 0;
	var consentedThisPage = false;

	function hasConsent() {
		try {
			return window.localStorage.getItem( CONSENT_KEY ) === '1';
		} catch ( e ) {
			return false;
		}
	}

	function rememberConsent() {
		try {
			window.localStorage.setItem( CONSENT_KEY, '1' );
		} catch ( e ) {}
	}

	// Cookie banners
	// Checked at click time, so a choice made a moment earlier counts. Each check returns true or false (false also
	// before any choice), or null when its banner is absent or has no YouTube service, which they all call "youtube".
	var ucServices = null; // Usercentrics 3 only answers asynchronously; keep the copy from its event.
	window.addEventListener( 'UC_CONSENT', function ( e ) {
		if ( e.detail && e.detail.services ) {
			ucServices = e.detail.services;
		}
	} );

	function youtubeIn( services, read ) {
		var keys = Object.keys( services || {} );
		for ( var i = 0; i < keys.length; i++ ) {
			var svc = services[ keys[ i ] ];
			if ( svc && /youtube/i.test( svc.name || '' ) ) {
				return read( svc );
			}
		}
		return null;
	}

	var BANNERS = [
		function () { // custom: window.devenziVideoConsent = function () { return true; }
			return typeof window.devenziVideoConsent === 'function' ? window.devenziVideoConsent() : null;
		},
		function () { // Borlabs Cookie 3 and 2.
			var b = window.BorlabsCookie;
			if ( b && b.Consents && typeof b.Consents.hasConsent === 'function' ) {
				if ( b.Services && typeof b.Services.findByServiceId === 'function' && ! b.Services.findByServiceId( 'youtube' ) ) {
					return null;
				}
				return !! b.Consents.hasConsent( 'youtube' );
			}
			return b && typeof b.checkCookieConsent === 'function' ? !! b.checkCookieConsent( 'youtube' ) : null;
		},
		function () { // Complianz: the service if decided on its own, otherwise its category.
			if ( typeof window.cmplz_has_service_consent === 'function' ) {
				return !! window.cmplz_has_service_consent( 'youtube', 'marketing' );
			}
			return typeof window.cmplz_has_consent === 'function' ? !! window.cmplz_has_consent( 'marketing' ) : null;
		},
		function () { // Real Cookie Banner.
			var api = window.consentApi;
			var r = api && typeof api.consentSync === 'function' ? api.consentSync( 'youtube' ) : null;
			return r && r.cookie ? !! r.cookieOptIn : null;
		},
		function () { // CookieYes: YouTube's cookies fall under advertisement there.
			var c = typeof window.getCkyConsent === 'function' ? window.getCkyConsent() : null;
			return c && c.categories ? !! c.categories.advertisement : null;
		},
		function () { // Cookiebot: YouTube falls under marketing.
			var c = window.Cookiebot;
			return c && c.consent && typeof c.consent === 'object' ? !! c.consent.marketing : null;
		},
		function () { // Usercentrics 3 (from its event) and 2.
			if ( ucServices ) {
				return youtubeIn( ucServices, function ( svc ) { return !! ( svc.consent && svc.consent.given ); } );
			}
			var ui = window.UC_UI;
			var list = ui && typeof ui.getServicesBaseInfo === 'function' && ( typeof ui.isInitialized !== 'function' || ui.isInitialized() ) ? ui.getServicesBaseInfo() : null;
			return Array.isArray( list ) ? youtubeIn( list, function ( svc ) { return !! ( svc.consent && svc.consent.status ); } ) : null;
		},
		function () { // Klaro: only a saved choice counts, not the defaults shown before it.
			var m = window.klaro && typeof window.klaro.getManager === 'function' ? window.klaro.getManager() : null;
			return m && m.getService( 'youtube' ) ? !! ( m.confirmed && m.getConsent( 'youtube' ) ) : null;
		},
	];

	function bannerConsent() {
		for ( var i = 0; i < BANNERS.length; i++ ) {
			try {
				var r = BANNERS[ i ]();
				if ( r === true || r === false ) {
					return r;
				}
			} catch ( e ) {}
		}
		return null;
	}

	function svg( path ) {
		return '<svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="' + path + '"/></svg>';
	}

	var EASE = 'cubic-bezier(.2, .7, .2, 1)';

	function calm() {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	}

	function animate( el, frames, opts ) {
		if ( ! el || typeof el.animate !== 'function' || calm() ) {
			return null;
		}
		return el.animate( frames, opts );
	}

	function after( anim, fn ) {
		if ( anim ) {
			anim.onfinish = fn;
			anim.oncancel = fn;
		} else {
			fn();
		}
	}

	function detach( el ) {
		if ( el && el.parentNode ) {
			el.parentNode.removeChild( el );
		}
	}

	function freshen( el ) {
		animate( el, [ { opacity: 0, transform: 'translateY(5px)' }, { opacity: 1, transform: 'none' } ], { duration: 360, easing: EASE } );
	}

	// Fades the player in over the thumbnail once loaded, so there is no black flash.
	function whenReady( iframe, done ) {
		var fired = false;
		var ready = function () {
			if ( fired ) {
				return;
			}
			fired = true;
			iframe.classList.add( 'is-ready' );
			if ( done ) {
				done();
			}
		};
		iframe.addEventListener( 'load', ready );
		setTimeout( ready, 4000 ); // some blockers swallow the load event
	}

	function pauseFrame( iframe ) {
		if ( iframe && iframe.contentWindow ) {
			iframe.contentWindow.postMessage( JSON.stringify( { event: 'command', func: 'pauseVideo', args: [] } ), YT_ORIGIN );
		}
	}

	// A player that disappears – a theme's or page builder's tab, accordion or popup is switched or closed – pauses,
	// so nothing plays on unseen. Scrolling it out of view does not count: it is still there and may be listened to.
	function hidden( el ) {
		if ( typeof el.checkVisibility === 'function' ) {
			return ! el.checkVisibility( { visibilityProperty: true } );
		}
		return ! el.getClientRects().length;
	}
	var hideWatch = typeof IntersectionObserver === 'function' ? new IntersectionObserver( function ( entries ) {
		entries.forEach( function ( en ) {
			if ( ! document.contains( en.target ) ) {
				hideWatch.unobserve( en.target );
			} else if ( ! en.isIntersecting && hidden( en.target ) ) {
				pauseFrame( en.target );
			}
		} );
	} ) : null;

	// fn( 1 ) next, fn( -1 ) previous. Touches inside a playing iframe never reach the page, so the player keeps them.
	function swipe( el, fn ) {
		var x = 0;
		var y = 0;
		el.addEventListener( 'touchstart', function ( e ) {
			x = e.touches[ 0 ].clientX;
			y = e.touches[ 0 ].clientY;
		}, { passive: true } );
		el.addEventListener( 'touchend', function ( e ) {
			var t = e.changedTouches[ 0 ];
			var dx = t.clientX - x;
			if ( Math.abs( dx ) > 50 && Math.abs( dx ) > Math.abs( t.clientY - y ) * 1.5 && ! e.target.closest( 'button:not([data-vsfy-facade])' ) ) {
				fn( dx < 0 ? 1 : -1 );
			}
		}, { passive: true } );
	}

	// Scrolls the page by dy px, eased, alongside an animation (dur 0: at once). The theme's smooth scrolling is
	// off meanwhile, or every frame would start a scroll of its own; a wheel turn hands control back.
	function scrollPage( dy, dur ) {
		var html = document.documentElement;
		var from = window.pageYOffset;
		var old = html.style.scrollBehavior;
		html.style.scrollBehavior = 'auto';
		if ( ! dy || ! dur || calm() ) {
			window.scrollTo( 0, from + dy );
			html.style.scrollBehavior = old;
			return;
		}
		var t0 = 0;
		var stopped = false;
		var stop = function () { stopped = true; };
		window.addEventListener( 'wheel', stop, { passive: true, once: true } );
		window.addEventListener( 'touchstart', stop, { passive: true, once: true } );
		requestAnimationFrame( function frame( t ) {
			t0 = t0 || t;
			var p = Math.min( 1, ( t - t0 ) / dur );
			if ( ! stopped ) {
				window.scrollTo( 0, from + dy * ( p < 0.5 ? 4 * p * p * p : 1 - Math.pow( -2 * p + 2, 3 ) / 2 ) );
			}
			if ( p < 1 && ! stopped ) {
				requestAnimationFrame( frame );
				return;
			}
			html.style.scrollBehavior = old;
			window.removeEventListener( 'wheel', stop );
			window.removeEventListener( 'touchstart', stop );
		} );
	}

	// A row of cards or chapters dragged with the mouse, as a finger does on a phone: a hard push glides on and
	// lands on a card. Touch and pens keep the browser's own scrolling. snap( left ) gives the resting point.
	var dragged = null; // The row a drag just ended on: the click that follows the mouse button is no click.
	function dragScroll( el, snap ) {
		if ( ! el || el.vsfyDrag ) {
			return;
		}
		el.vsfyDrag = true;
		if ( ! dragScroll.ready ) {
			dragScroll.ready = true;
			window.addEventListener( 'click', function ( e ) {
				if ( dragged && dragged.contains( e.target ) ) {
					e.preventDefault();
					e.stopImmediatePropagation();
				}
				dragged = null;
			}, true );
		}
		snap = snap || function ( left ) {
			var first = el.firstElementChild;
			var best = left;
			var gap = Infinity;
			Array.prototype.forEach.call( el.children, function ( c ) {
				var at = c.offsetLeft - first.offsetLeft;
				if ( ! c.hidden && Math.abs( at - left ) < gap ) {
					gap = Math.abs( at - left );
					best = at;
				}
			} );
			return best;
		};
		var hold = null;
		var glide = 0;
		function still() {
			cancelAnimationFrame( glide );
			glide = 0;
			el.classList.remove( 'is-dragging' );
		}
		function glideTo( to ) {
			var max = el.scrollWidth - el.clientWidth;
			var from = el.scrollLeft;
			to = Math.max( 0, Math.min( max, snap( Math.max( 0, Math.min( max, to ) ) ) ) );
			var dist = to - from;
			var dur = Math.min( 1400, 280 + Math.sqrt( Math.abs( dist ) ) * 16 );
			var t0 = 0;
			if ( Math.abs( dist ) < 1 || calm() ) {
				el.scrollLeft = to;
				still();
				return;
			}
			glide = requestAnimationFrame( function frame( t ) {
				t0 = t0 || t;
				var p = Math.min( 1, ( t - t0 ) / dur );
				el.scrollLeft = from + dist * ( 1 - Math.pow( 1 - p, 3 ) );
				if ( p < 1 ) {
					glide = requestAnimationFrame( frame );
				} else {
					still();
				}
			} );
		}
		el.addEventListener( 'dragstart', function ( e ) {
			e.preventDefault(); // pictures and links would be dragged out instead
		} );
		el.addEventListener( 'wheel', function () {
			if ( glide ) {
				still();
			}
		}, { passive: true } );
		el.addEventListener( 'pointerdown', function ( e ) {
			if ( glide ) {
				still();
			}
			if ( e.pointerType !== 'mouse' || e.button !== 0 || el.scrollWidth <= el.clientWidth + 2 || e.target.closest( 'iframe, input, select, textarea' ) ) {
				return;
			}
			hold = { id: e.pointerId, x: e.clientX, left: el.scrollLeft, moved: false, pts: [ [ e.clientX, e.timeStamp ] ] };
		} );
		el.addEventListener( 'pointermove', function ( e ) {
			if ( ! hold || e.pointerId !== hold.id ) {
				return;
			}
			var dx = e.clientX - hold.x;
			if ( ! hold.moved ) {
				if ( Math.abs( dx ) < 6 ) {
					return;
				}
				hold.moved = true;
				el.classList.add( 'is-dragging' );
				try {
					el.setPointerCapture( e.pointerId );
				} catch ( err ) {}
			}
			el.scrollLeft = hold.left - dx;
			hold.pts.push( [ e.clientX, e.timeStamp ] );
			if ( hold.pts.length > 8 ) {
				hold.pts.shift();
			}
		} );
		function release( e ) {
			if ( ! hold || e.pointerId !== hold.id ) {
				return;
			}
			var h = hold;
			hold = null;
			if ( ! h.moved ) {
				return;
			}
			dragged = el;
			setTimeout( function () {
				if ( dragged === el ) {
					dragged = null;
				}
			}, 0 );
			// Speed over the last 100 ms, in px per ms; a pause before letting go is no push.
			var last = h.pts[ h.pts.length - 1 ];
			var first = last;
			h.pts.forEach( function ( p ) {
				if ( last[ 1 ] - p[ 1 ] <= 100 && p[ 1 ] < first[ 1 ] ) {
					first = p;
				}
			} );
			var v = last[ 1 ] > first[ 1 ] && e.timeStamp - last[ 1 ] < 90 ? ( first[ 0 ] - last[ 0 ] ) / ( last[ 1 ] - first[ 1 ] ) : 0;
			glideTo( el.scrollLeft + v * 300 * ( 1 + Math.abs( v ) * 0.7 ) );
		}
		el.addEventListener( 'pointerup', release );
		el.addEventListener( 'pointercancel', release );
	}

	// Round arrows at both ends of a scrolling row (chapters, stories), each showing only while there is more on
	// its side; a click moves on by about one width. The row fades out under them. Keyboard users reach every
	// item in the row itself, so the arrows stay out of the tab order.
	function sideArrows( el ) {
		if ( ! el || el.vsfyArrows || ! el.parentNode ) {
			return;
		}
		el.vsfyArrows = true;
		var wrap = document.createElement( 'div' );
		wrap.className = 'vsfy-sidearrows';
		el.parentNode.insertBefore( wrap, el );
		wrap.appendChild( el );
		[ -1, 1 ].forEach( function ( dir ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.tabIndex = -1;
			b.setAttribute( 'aria-hidden', 'true' );
			b.className = 'vsfy-side vsfy-side--' + ( dir < 0 ? 'prev' : 'next' );
			b.innerHTML = svg( dir < 0 ? 'M12.5 4.5 7 10l5.5 5.5' : 'M7.5 4.5 13 10l-5.5 5.5' );
			b.addEventListener( 'click', function () {
				el.scrollBy( { left: dir * Math.max( 120, el.clientWidth * 0.85 ), behavior: calm() ? 'auto' : 'smooth' } );
			} );
			wrap.appendChild( b );
		} );
		var sync = function () {
			var max = el.scrollWidth - el.clientWidth;
			// Room for the arrows beside the row only where it scrolls; the 60 px it takes count, or it would flicker.
			wrap.classList.toggle( 'is-row', max + ( wrap.classList.contains( 'is-row' ) ? 60 : 0 ) > 2 );
			wrap.classList.toggle( 'has-before', el.scrollLeft > 2 );
			wrap.classList.toggle( 'has-after', el.scrollLeft < max - 2 );
		};
		el.addEventListener( 'scroll', sync, { passive: true } );
		if ( typeof ResizeObserver === 'function' ) {
			new ResizeObserver( sync ).observe( el );
		}
		sync();
	}

	// Mirrors Devenzi_Video_Render::linkify().
	function linkify( el, text ) {
		el.textContent = '';
		String( text || '' ).split( /(https?:\/\/[^\s<>"]+[^\s<>".,;:!?)\]])/ ).forEach( function ( part, i ) {
			if ( i % 2 ) {
				var a = document.createElement( 'a' );
				a.href = part;
				a.target = '_blank';
				a.rel = 'noopener nofollow';
				a.textContent = part;
				el.appendChild( a );
			} else if ( part ) {
				el.appendChild( document.createTextNode( part ) );
			}
		} );
	}

	function setupDesc( box ) {
		var p = box.querySelector( 'p' );
		var more = box.querySelector( '.vsfy-desc-more' );
		if ( ! p || ! more ) {
			return;
		}
		var label = more.textContent;
		function fit() {
			box.classList.remove( 'is-open' );
			more.setAttribute( 'aria-expanded', 'false' );
			more.textContent = label;
			more.hidden = p.scrollHeight <= p.clientHeight + 2;
		}
		more.addEventListener( 'click', function () {
			var open = ! box.classList.contains( 'is-open' );
			box.classList.toggle( 'is-open', open );
			more.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			more.textContent = open ? more.getAttribute( 'data-label-less' ) : label;
		} );
		box.vsfyFit = fit;
		fit();
	}

	function thumbOf( el ) {
		var img = el && el.querySelector( 'img' );
		return img ? ( img.currentSrc || img.getAttribute( 'src' ) || '' ) : '';
	}

	// Player state arrives via YouTube's postMessage API, so the IFrame API script is not needed.
	window.addEventListener( 'message', function ( e ) {
		if ( e.origin !== YT_ORIGIN || typeof e.data !== 'string' ) {
			return;
		}
		var data;
		try {
			data = JSON.parse( e.data );
		} catch ( err ) {
			return;
		}
		var state = data.event === 'onStateChange' ? data.info : ( data.info && data.info.playerState );
		// One video per page, also when a paused one is started again with YouTube's own play button.
		if ( state === 1 ) {
			Array.prototype.forEach.call( document.querySelectorAll( 'iframe.vsfy-frame' ), function ( other ) {
				if ( other.contentWindow && other.contentWindow !== e.source ) {
					pauseFrame( other );
				}
			} );
		}
		// Playing (1) or buffering (3): the tap started the video, no muted fallback needed.
		// Unstarted (-1) or cued (5): the player answers but waits, which is what a blocked start looks like.
		if ( typeof state === 'number' ) {
			startWatch.forEach( function ( w ) {
				if ( w.frame.contentWindow === e.source ) {
					w.last = state;
					if ( state === 1 || state === 3 ) {
						w.started = true;
					} else if ( ( state === -1 || state === 5 ) && ! w.timer ) {
						w.arm();
					}
				}
			} );
		}
		if ( state !== 0 ) {
			return;
		}
		endHandlers.forEach( function ( h ) {
			if ( h.frame.contentWindow === e.source ) {
				h.done();
			}
		} );
	} );

	// Phones (Safari above all) do not let a player loaded after the tap start with sound: YouTube then waits for a
	// second tap on its own play button. A script cannot tap for the visitor, but it can see that the player
	// reported waiting and never started, and start the video muted, which every browser allows; YouTube then offers
	// "Tap to unmute" in the player. Without any answer from the player (blocked messages, slow start) nothing is
	// muted, so a video that does play keeps its sound.
	var MUTED_FALLBACK_MS = 2500;
	function watchStart( iframe, send ) {
		var w = { frame: iframe, started: false, last: null, timer: 0 };
		// The wait starts with the player's first "waiting" answer, not with the iframe, so a slow load does not count.
		w.arm = function () {
			w.timer = setTimeout( function () {
				if ( ! w.started && ( w.last === -1 || w.last === 5 ) && document.contains( iframe ) ) {
					send( { event: 'command', func: 'mute', args: [] } );
					send( { event: 'command', func: 'playVideo', args: [] } );
				}
				startWatch = startWatch.filter( function ( x ) { return x !== w; } );
			}, MUTED_FALLBACK_MS );
		};
		startWatch = startWatch.filter( function ( x ) { return document.contains( x.frame ); } );
		startWatch.push( w );
		// Without any answer the watch ends quietly after a while.
		setTimeout( function () {
			if ( ! w.timer ) {
				startWatch = startWatch.filter( function ( x ) { return x !== w; } );
			}
		}, 4 * MUTED_FALLBACK_MS );
	}

	function makeIframe( id, title, onEnd, start, root ) {
		var iframe = document.createElement( 'iframe' );
		var origin = encodeURIComponent( window.location.origin );
		var extra = start > 0 ? '&start=' + Math.floor( start ) : '';
		var muted = root && root.getAttribute( 'data-muted' ) === '1';
		if ( root && root.getAttribute( 'data-captions' ) === '1' ) {
			extra += '&cc_load_policy=1&cc_lang_pref=' + encodeURIComponent( ( document.documentElement.lang || 'en' ).split( '-' )[ 0 ] );
		}
		if ( muted ) {
			extra += '&mute=1';
		}
		iframe.className = 'vsfy-frame';
		iframe.src = YT_ORIGIN + '/embed/' + encodeURIComponent( id ) + '?autoplay=1&rel=0&playsinline=1&enablejsapi=1&origin=' + origin + extra;
		iframe.title = title || 'YouTube';
		iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
		iframe.allowFullscreen = true;
		iframe.referrerPolicy = 'strict-origin-when-cross-origin';
		if ( hideWatch ) {
			setTimeout( function () {
				hideWatch.observe( iframe );
			}, 0 );
		}

		if ( onEnd ) {
			var pid = ++playerId;
			endHandlers = endHandlers.filter( function ( h ) { return document.contains( h.frame ); } );
			endHandlers.push( { frame: iframe, done: onEnd } );
			iframe.addEventListener( 'load', function () {
				var send = function ( msg ) {
					if ( iframe.contentWindow ) {
						iframe.contentWindow.postMessage( JSON.stringify( msg ), YT_ORIGIN );
					}
				};
				send( { event: 'listening', id: pid, channel: 'widget' } );
				send( { event: 'command', func: 'addEventListener', args: [ 'onStateChange' ], id: pid, channel: 'widget' } );
				if ( ! muted ) {
					watchStart( iframe, send );
				}
			} );
		}
		return iframe;
	}

	function embed( root, media, onEnd ) {
		var facade = media.querySelector( '[data-vsfy-facade]:not(.vsfy-leaving)' );
		if ( facades && facade && ! facades.has( media ) ) {
			facades.set( media, facade );
		}
		var id = media.getAttribute( 'data-video' );
		// A one-off start (a chapter clicked before playback) beats the video's own start time.
		var start = +media.getAttribute( 'data-start-once' ) || +media.getAttribute( 'data-start' ) || 0;
		media.removeAttribute( 'data-start-once' );
		var iframe = makeIframe( id, media.getAttribute( 'data-title' ), function () {
			var replay = function () {
				reset( media );
				play( root, media, onEnd );
			};
			if ( ended( root, id, media, replay, onEnd && onEnd.next ? onEnd.next : null ) && onEnd ) {
				onEnd();
			}
		}, start, root );
		media.classList.add( 'is-playing', 'is-loading' );
		media.appendChild( iframe );
		whenReady( iframe, function () {
			media.classList.remove( 'is-loading' );
			// The thumbnail must not stay focusable behind the player.
			setTimeout( function () {
				if ( facades && facade && facade.parentNode === media && iframe.parentNode === media ) {
					media.removeChild( facade );
				}
			}, 400 );
		} );
		root.classList.add( 'is-playing-now' );
		emit( root, media.getAttribute( 'data-video' ), 'inline', media );
	}

	// Fires 'vsfy:end' on root, detail { id, host, replay(), next(), below( card ) }; next is null on the last video.
	// below() shows a card under the player and returns a function that removes it. preventDefault() stops the plugin
	// from moving on, e.g. to show an end card. Returns whether it may move on.
	function ended( root, id, host, replay, next ) {
		if ( typeof CustomEvent !== 'function' ) {
			return true;
		}
		var below = function ( card ) {
			return placeBelow( host, card );
		};
		var e = new CustomEvent( 'vsfy:end', { bubbles: true, cancelable: true, detail: { id: id, host: host, replay: replay, next: next, below: below } } );
		root.dispatchEvent( e );
		return ! e.defaultPrevented;
	}

	// YouTube allows nothing in front of its player, also after a video ended, so what follows a video sits below it.
	// The card leaves with the player it belongs to. Returns a function that removes it.
	function placeBelow( host, card, onGone ) {
		if ( host.vsfyBelow ) {
			host.vsfyBelow();
		}
		var player = host.querySelector( 'iframe:not(.vsfy-leaving)' );
		var anchor = host.closest( '.vsfy-lb-frame, .vsfy-stage' ) || host;
		var wrap = document.createElement( 'div' );
		var watcher = null;
		wrap.className = 'vsfy-below';
		wrap.appendChild( card );

		function remove() {
			if ( host.vsfyBelow !== remove ) {
				return;
			}
			host.vsfyBelow = null;
			window.removeEventListener( 'resize', fit );
			if ( watcher ) {
				watcher.disconnect();
			}
			detach( wrap );
			if ( onGone ) {
				onGone();
			}
		}

		// The floating mini player has left its place in the page, so the card floats right above it.
		function fit() {
			// In the lightbox the card is as wide as the player above it (a portrait Short is narrow), but never
			// narrower than its buttons need.
			if ( anchor.classList.contains( 'vsfy-lb-frame' ) ) {
				wrap.style.maxWidth = Math.max( anchor.offsetWidth, 380 ) + 'px';
			}
			var r = host.classList.contains( 'vsfy-mini' ) ? host.getBoundingClientRect() : null;
			wrap.classList.toggle( 'is-floating', !! r );
			wrap.style.right = r ? ( document.documentElement.clientWidth - r.right ) + 'px' : '';
			wrap.style.bottom = r ? ( window.innerHeight - r.top + 8 ) + 'px' : '';
			wrap.style.width = r ? r.width + 'px' : '';
		}

		host.vsfyBelow = remove;
		anchor.parentNode.insertBefore( wrap, anchor.nextSibling );
		fit();
		window.addEventListener( 'resize', fit );
		if ( typeof MutationObserver === 'function' ) {
			watcher = new MutationObserver( function () {
				if ( ! player || ! host.contains( player ) || ! document.contains( host ) || player.classList.contains( 'vsfy-leaving' ) || host.classList.contains( 'is-leaving' ) ) {
					remove();
				} else {
					fit();
				}
			} );
			watcher.observe( host, { childList: true, subtree: true, attributes: true, attributeFilter: [ 'class' ] } );
		}
		return remove;
	}

	function upNext( root, host, next, go ) {
		var card = document.createElement( 'div' );
		card.className = 'vsfy-next';
		card.setAttribute( 'role', 'status' );
		card.innerHTML =
			'<span class="vsfy-next-ring"><svg viewBox="0 0 40 40" aria-hidden="true" focusable="false"><circle cx="20" cy="20" r="18" pathLength="100"/><circle class="vsfy-next-bar" cx="20" cy="20" r="18" pathLength="100"/></svg>' +
			'<svg class="vsfy-next-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7.67 4.5v15l13-7.5z"/></svg></span>' +
			'<span class="vsfy-next-text"><span class="vsfy-next-label"></span><span class="vsfy-next-title"></span></span>' +
			'<button type="button" class="vsfy-next-now"></button><button type="button" class="vsfy-next-cancel"></button>';
		card.querySelector( '.vsfy-next-label' ).textContent = root.getAttribute( 'data-label-upnext' ) || 'Up next';
		card.querySelector( '.vsfy-next-title' ).textContent = next.title || '';
		var now = card.querySelector( '.vsfy-next-now' );
		var cancel = card.querySelector( '.vsfy-next-cancel' );
		now.textContent = root.getAttribute( 'data-label-now' ) || 'Play now';
		cancel.textContent = root.getAttribute( 'data-label-cancel' ) || 'Cancel';
		if ( next.thumb ) {
			card.style.setProperty( '--vsfy-next-thumb', 'url("' + next.thumb.replace( /["\\]/g, '' ) + '")' );
		}

		// YouTube: no automatic start unless more than half of the player is visible. The countdown waits for that.
		var left = 5000;
		var since = 0;
		var timer = 0;
		var inView = false;
		var seer = null;
		var ring = card.querySelector( '.vsfy-next-bar' );
		ring.style.animationPlayState = 'paused';

		function sync() {
			var run = inView && ! document.hidden;
			ring.style.animationPlayState = run ? 'running' : 'paused';
			if ( run && ! timer ) {
				since = Date.now();
				timer = setTimeout( function () {
					timer = 0;
					remove();
					go();
				}, left );
			} else if ( ! run && timer ) {
				clearTimeout( timer );
				timer = 0;
				left = Math.max( 0, left - ( Date.now() - since ) );
			}
		}

		function stop() {
			clearTimeout( timer );
			timer = 0;
			if ( seer ) {
				seer.disconnect();
			}
			document.removeEventListener( 'visibilitychange', sync );
		}

		var leave = function ( start ) {
			stop();
			after( animate( card, [ { opacity: 1 }, { opacity: 0, transform: 'translateY(8px)' } ], { duration: 200, easing: EASE } ), function () {
				remove();
			} );
			if ( start ) {
				go();
			}
		};
		now.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
			leave( true );
		} );
		cancel.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
			leave( false );
		} );
		var remove = placeBelow( host, card, stop );
		document.addEventListener( 'visibilitychange', sync );
		if ( typeof IntersectionObserver === 'function' ) {
			seer = new IntersectionObserver( function ( entries ) {
				inView = entries[ entries.length - 1 ].intersectionRatio > 0.5;
				sync();
			}, { threshold: [ 0, 0.51, 1 ] } );
			seer.observe( host );
		}
	}

	// Fires 'vsfy:play' on root: root.addEventListener( 'vsfy:play', e => e.detail.id ).
	function emit( root, id, mode, media ) {
		if ( typeof CustomEvent !== 'function' ) {
			return;
		}
		root.dispatchEvent( new CustomEvent( 'vsfy:play', { bubbles: true, detail: { id: id, mode: mode, media: media || null } } ) );
	}

	function reset( media ) {
		if ( ! media.classList.contains( 'is-playing' ) && ! media.querySelector( '.vsfy-consent' ) ) {
			return;
		}
		var facade = facades && facades.get( media );
		media.innerHTML = '';
		if ( facade ) {
			facade.classList.remove( 'vsfy-facade--quiet' ); // stopped: the play button is back
			media.appendChild( facade );
		}
		media.classList.remove( 'is-playing', 'is-loading' );
	}

	function askConsent( root, box, done ) {
		if ( box.querySelector( '.vsfy-consent' ) ) {
			return;
		}
		var wrap = document.createElement( 'div' );
		wrap.className = 'vsfy-consent';

		var text = document.createElement( 'p' );
		text.textContent = root.getAttribute( 'data-consent-text' ) || '';
		wrap.appendChild( text );

		var ok = document.createElement( 'button' );
		ok.type = 'button';
		ok.className = 'vsfy-consent-ok';
		ok.textContent = root.getAttribute( 'data-consent-button' ) || 'Play';
		wrap.appendChild( ok );

		// With a cookie banner the lasting choice belongs there; the notice only unlocks this video.
		var rememberLabel = bannerConsent() === null ? root.getAttribute( 'data-consent-remember' ) : '';
		var check = null;
		if ( rememberLabel ) {
			var label = document.createElement( 'label' );
			check = document.createElement( 'input' );
			check.type = 'checkbox';
			label.appendChild( check );
			label.appendChild( document.createTextNode( ' ' + rememberLabel ) );
			wrap.appendChild( label );
		}

		ok.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
			if ( check && check.checked ) {
				rememberConsent();
			}
			consentedThisPage = true;
			wrap.parentNode.removeChild( wrap );
			done();
		} );

		box.appendChild( wrap );
		ok.focus();
	}

	function needsConsent( root ) {
		if ( consentedThisPage ) {
			return false;
		}
		// The cookie banner's choice wins over the gallery's setting, in both directions.
		var banner = root.getAttribute( 'data-consent-banner' ) === '1' ? bannerConsent() : null;
		if ( banner !== null ) {
			return ! banner;
		}
		return root.getAttribute( 'data-consent' ) === 'ask' && ! hasConsent();
	}

	function play( root, media, onEnd ) {
		if ( media.classList.contains( 'is-playing' ) ) {
			return;
		}
		var go = function () {
			embed( root, media, onEnd );
		};
		if ( needsConsent( root ) ) {
			askConsent( root, media, go );
		} else {
			go();
		}
	}

	// Lightbox

	// FLIP: animates el from another element's box (a card) to its own, or back.
	function flight( el, from, back ) {
		if ( ! from || ! from.width || calm() ) {
			return null;
		}
		var to = el.getBoundingClientRect();
		if ( ! to.width || ! to.height ) {
			return null;
		}
		var sx = from.width / to.width;
		var sy = from.height / to.height;
		// Different aspect ratios (a Shorts card into the 16:9 frame) would distort, so scale evenly and fade instead.
		var even = Math.abs( sx / sy - 1 ) > 0.15;
		if ( even ) {
			sx = sy = Math.min( sx, sy );
		}
		var dx = from.left + from.width / 2 - ( to.left + to.width / 2 );
		var dy = from.top + from.height / 2 - ( to.top + to.height / 2 );
		var there = { transform: 'translate(' + dx + 'px, ' + dy + 'px) scale(' + sx + ', ' + sy + ')', opacity: even ? 0 : 1 };
		var here = { transform: 'none', opacity: 1 };
		return animate( el, back ? [ here, there ] : [ there, here ], { duration: back ? 340 : 440, easing: EASE, fill: 'both' } );
	}

	function onScreen( el ) {
		if ( ! el || ! document.contains( el ) ) {
			return null;
		}
		var r = el.getBoundingClientRect();
		var h = window.innerHeight || document.documentElement.clientHeight;
		var w = window.innerWidth || document.documentElement.clientWidth;
		return r.width && r.bottom > 0 && r.top < h && r.right > 0 && r.left < w ? r : null;
	}

	// opts (all optional): portrait, className, onShow( index, box ), onEnd( index, api ) instead of "Up next",
	// onClose(). Public as DevenziVideo.lightbox(); returns { show, close, box }.
	function openLightbox( root, list, start, opts ) {
		opts = opts || {};
		var index = start;
		var lastFocus = document.activeElement;
		var autonext = root.getAttribute( 'data-autonext' ) === '1';
		var closing = false;
		var slide = null;

		var box = document.createElement( 'div' );
		box.className = 'vsfy-lightbox' + ( opts.portrait ? ' vsfy-lightbox--portrait' : '' ) + ( opts.className ? ' ' + opts.className : '' );
		box.setAttribute( 'role', 'dialog' );
		box.setAttribute( 'aria-modal', 'true' );
		box.style.setProperty( '--vsfy-accent', getComputedStyle( root ).getPropertyValue( '--vsfy-accent' ) );
		if ( getComputedStyle( root ).getPropertyValue( '--vsfy-fill' ) ) {
			box.style.setProperty( '--vsfy-fill', getComputedStyle( root ).getPropertyValue( '--vsfy-fill' ) );
		}
		box.innerHTML =
			'<div class="vsfy-lb-frame"></div><p class="vsfy-lb-title"></p>' +
			'<button type="button" class="vsfy-lb-close">' + svg( 'M5 5l10 10M15 5L5 15' ) + '</button>' +
			( list.length > 1
				? '<button type="button" class="vsfy-lb-nav vsfy-lb-prev">' + svg( 'M12.5 4.5 7 10l5.5 5.5' ) + '</button>' +
				'<button type="button" class="vsfy-lb-nav vsfy-lb-next">' + svg( 'M7.5 4.5 13 10l-5.5 5.5' ) + '</button>'
				: '' );

		var frame = box.querySelector( '.vsfy-lb-frame' );
		var titleEl = box.querySelector( '.vsfy-lb-title' );
		var closeBtn = box.querySelector( '.vsfy-lb-close' );
		closeBtn.setAttribute( 'aria-label', root.getAttribute( 'data-label-close' ) || 'Close' );
		var prev = box.querySelector( '.vsfy-lb-prev' );
		var next = box.querySelector( '.vsfy-lb-next' );
		if ( prev ) {
			prev.setAttribute( 'aria-label', root.getAttribute( 'data-label-prev' ) || 'Previous' );
			next.setAttribute( 'aria-label', root.getAttribute( 'data-label-next' ) || 'Next' );
		}

		// dir: 1 = forward, -1 = back, 0 = no slide (first video).
		function show( i, dir ) {
			index = ( i + list.length ) % list.length;
			var v = list[ index ];
			var old = slide;
			slide = document.createElement( 'div' );
			slide.className = 'vsfy-lb-slide';
			if ( v.thumb ) {
				var img = document.createElement( 'img' );
				img.src = v.thumb;
				img.alt = '';
				slide.appendChild( img );
			}
			frame.appendChild( slide );

			if ( old ) {
				pauseFrame( old.querySelector( 'iframe' ) );
				old.classList.add( 'is-leaving' );
				var shift = ( dir || 1 ) * 22;
				after( animate( old, [ { transform: 'none', opacity: 1 }, { transform: 'translateX(' + -shift + '%)', opacity: 0 } ], { duration: 420, easing: EASE } ), function () {
					detach( old );
				} );
				animate( slide, [ { transform: 'translateX(' + shift + '%)', opacity: 0 }, { transform: 'none', opacity: 1 } ], { duration: 420, easing: EASE } );
				freshen( titleEl );
			}
			titleEl.textContent = v.title;
			box.setAttribute( 'aria-label', v.title || 'YouTube' );
			// Public: 'vsfy:lightbox' on root with detail { id, box } when the lightbox shows a video.
			if ( typeof CustomEvent === 'function' ) {
				root.dispatchEvent( new CustomEvent( 'vsfy:lightbox', { bubbles: true, detail: { id: v.id, box: box } } ) );
			}

			var host = slide;
			var go = function () {
				if ( closing || host !== slide ) {
					return;
				}
				var done = function () {
					if ( host !== slide || closing ) {
						return;
					}
					var replay = function () {
						detach( host.querySelector( 'iframe' ) );
						go();
					};
					var nextOne = list.length > 1 ? function () { show( index + 1, 1 ); } : null;
					if ( ! ended( root, v.id, host, replay, nextOne ) ) {
						return;
					}
					if ( opts.onEnd ) {
						opts.onEnd( index, api );
					} else if ( autonext && nextOne ) {
						upNext( root, host, list[ ( index + 1 ) % list.length ], nextOne );
					}
				};
				var iframe = makeIframe( v.id, v.title, done, v.start, root );
				host.classList.add( 'is-loading' );
				host.appendChild( iframe );
				whenReady( iframe, function () { host.classList.remove( 'is-loading' ); } );
				emit( root, v.id, 'lightbox', frame );
			};
			if ( needsConsent( root ) ) {
				askConsent( root, host, go );
			} else {
				go();
			}
			if ( opts.onShow ) {
				opts.onShow( index, box );
			}
		}

		function close() {
			if ( closing ) {
				return;
			}
			closing = true;
			box.classList.add( 'is-closing' ); // the preview image is back for the way home to its card
			document.removeEventListener( 'keydown', onKey );
			Array.prototype.forEach.call( frame.querySelectorAll( 'iframe, .vsfy-consent' ), detach );
			var home = onScreen( list[ index ].home );
			var fly = flight( frame, home, true ) ||
				animate( frame, [ { transform: 'none', opacity: 1 }, { transform: 'scale(.96)', opacity: 0 } ], { duration: 220, easing: 'ease-in', fill: 'both' } );
			var fade = animate( box, [ { opacity: 1 }, { opacity: 1, offset: home ? 0.55 : 0 }, { opacity: 0 } ], { duration: home ? 360 : 240, easing: 'ease-out', fill: 'both' } );
			after( fade || fly, function () {
				detach( box );
				unlockScroll();
			} );
			if ( opts.onClose ) {
				opts.onClose();
			}
			if ( lastFocus && lastFocus.focus ) {
				lastFocus.focus( { preventScroll: true } );
			}
		}

		function onKey( e ) {
			if ( e.key === 'Escape' ) {
				close();
			} else if ( e.key === 'ArrowRight' && list.length > 1 ) {
				show( index + 1, 1 );
			} else if ( e.key === 'ArrowLeft' && list.length > 1 ) {
				show( index - 1, -1 );
			} else if ( e.key === 'Tab' ) {
				var items = box.querySelectorAll( 'button, input, iframe' );
				var first = items[ 0 ];
				var last = items[ items.length - 1 ];
				if ( e.shiftKey && document.activeElement === first ) {
					e.preventDefault();
					last.focus();
				} else if ( ! e.shiftKey && document.activeElement === last ) {
					e.preventDefault();
					first.focus();
				}
			}
		}

		closeBtn.addEventListener( 'click', close );
		if ( prev ) {
			prev.addEventListener( 'click', function () { show( index - 1, -1 ); } );
			next.addEventListener( 'click', function () { show( index + 1, 1 ); } );

			swipe( box, function ( dir ) {
				show( index + dir, dir );
			} );
		}
		box.addEventListener( 'click', function ( e ) {
			if ( e.target === box ) {
				close();
			}
		} );
		document.addEventListener( 'keydown', onKey );

		var api = { show: function ( i ) { show( i, i > index ? 1 : -1 ); }, close: close, box: box };
		document.body.appendChild( box );
		lockScroll();
		show( index, 0 );
		if ( flight( frame, onScreen( list[ index ].home ), false ) ) {
			frame.classList.add( 'is-flying' );
		}
		closeBtn.focus( { preventScroll: true } );
		return api;
	}

	function lightboxList( root, stage ) {
		var nodes = own( root, root.querySelectorAll( '[data-vsfy-item], [data-vsfy-card] [data-vsfy-player]' ) );
		return nodes.map( function ( el ) {
			return {
				id: el.getAttribute( 'data-video' ),
				start: +el.getAttribute( 'data-start' ) || 0,
				title: el.getAttribute( 'data-title' ) || '',
				thumb: thumbOf( el ),
				home: stage || el,
			};
		} );
	}

	// Slider
	// Only the parts of this gallery: a gallery inside a block of it (Pro "Own layout": slider, player) runs its own.
	function own( root, nodes ) {
		return Array.prototype.filter.call( nodes, function ( el ) {
			return el.parentElement.closest( '[data-vsfy]' ) === root;
		} );
	}

	function setupSlider( root ) {
		var track = root.querySelector( '[data-vsfy-track]' );
		var prev = root.querySelector( '[data-vsfy-prev]' );
		var next = root.querySelector( '[data-vsfy-next]' );
		var dots = root.querySelector( '[data-vsfy-dots]' );
		var pages = 0;
		if ( ! track ) {
			return;
		}

		// Cards hidden by a filter (Pro search) do not count.
		function shown() {
			return Array.prototype.filter.call( track.children, function ( c ) { return ! c.hidden; } );
		}

		function step() {
			var card = shown()[ 0 ];
			var gap = parseFloat( getComputedStyle( track ).columnGap ) || 0;
			return card ? card.getBoundingClientRect().width + gap : track.clientWidth;
		}

		function perView() {
			var gap = parseFloat( getComputedStyle( track ).columnGap ) || 0;
			return Math.max( 1, Math.floor( ( track.clientWidth + gap ) / step() ) );
		}

		function buildDots() {
			var count = Math.max( 1, Math.ceil( shown().length / perView() ) );
			if ( ! dots || count === pages ) {
				return;
			}
			pages = count;
			dots.innerHTML = '';
			// Dots (the default) turn into a bar with "3 / 41" when there are too many to tell apart.
			dots.classList.toggle( 'is-many', count > 12 && ! /vsfy--progress-(count|bar|none)/.test( root.className ) );
			for ( var i = 0; i < count; i++ ) {
				var b = document.createElement( 'button' );
				b.type = 'button';
				b.tabIndex = -1;
				b.setAttribute( 'data-page', i );
				dots.appendChild( b );
			}
			// Alternative progress displays ("2 / 8" and a bar); the gallery's class decides which one shows.
			var num = document.createElement( 'span' );
			num.className = 'vsfy-count';
			dots.appendChild( num );
			var bar = document.createElement( 'span' );
			bar.className = 'vsfy-bar';
			bar.appendChild( document.createElement( 'i' ) );
			dots.appendChild( bar );
		}

		function arrowHeight() {
			var media = track.querySelector( '.vsfy-media, .vsfy-thumb, img' );
			if ( ! media || ! root.classList.contains( 'vsfy--nav-sides' ) ) {
				return;
			}
			var r = root.getBoundingClientRect();
			var m = media.getBoundingClientRect();
			root.style.setProperty( '--vsfy-arrow-y', Math.round( m.top - r.top + m.height / 2 ) + 'px' );
		}

		function update() {
			var max = track.scrollWidth - track.clientWidth;
			var isStatic = max <= 2;
			root.classList.toggle( 'is-static', isStatic );
			buildDots();
			if ( dots ) {
				var current = track.scrollLeft >= max - 2 ? pages - 1 : Math.round( track.scrollLeft / ( step() * perView() ) );
				if ( ! isFinite( current ) || current < 0 ) {
					current = 0;
				}
				Array.prototype.forEach.call( dots.querySelectorAll( 'button' ), function ( d, i ) {
					d.classList.toggle( 'is-active', i === current );
				} );
				var num = dots.querySelector( '.vsfy-count' );
				if ( num ) {
					num.innerHTML = '<b>' + ( current + 1 ) + '</b> / ' + pages;
				}
				root.style.setProperty( '--vsfy-progress', Math.round( ( ( current + 1 ) / pages ) * 100 ) + '%' );
			}
			arrowHeight();
		}

		function page( dir ) {
			var max = track.scrollWidth - track.clientWidth;
			if ( dir > 0 && track.scrollLeft >= max - 2 ) {
				track.scrollTo( { left: 0, behavior: 'smooth' } );
			} else if ( dir < 0 && track.scrollLeft <= 2 ) {
				track.scrollTo( { left: max, behavior: 'smooth' } );
			} else {
				track.scrollBy( { left: dir * step() * perView(), behavior: 'smooth' } );
			}
		}

		if ( prev ) {
			prev.addEventListener( 'click', function () { page( -1 ); } );
		}
		if ( next ) {
			next.addEventListener( 'click', function () { page( 1 ); } );
		}
		if ( dots ) {
			dots.addEventListener( 'click', function ( e ) {
				var b = e.target.closest( '[data-page]' );
				if ( b ) {
					track.scrollTo( { left: +b.getAttribute( 'data-page' ) * step() * perView(), behavior: 'smooth' } );
				}
			} );
		}
		track.addEventListener( 'keydown', function ( e ) {
			if ( e.target !== track ) {
				return;
			}
			if ( e.key === 'ArrowRight' ) {
				e.preventDefault();
				page( 1 );
			} else if ( e.key === 'ArrowLeft' ) {
				e.preventDefault();
				page( -1 );
			} else if ( e.key === 'Home' || e.key === 'End' ) {
				e.preventDefault();
				track.scrollTo( { left: e.key === 'Home' ? 0 : track.scrollWidth, behavior: 'smooth' } );
			}
		} );

		// Coverflow rests with a video in the middle, the other sliders with a card at the left edge.
		dragScroll( track, root.classList.contains( 'vsfy--coverflow' ) ? function ( left ) {
			var best = left;
			var gap = Infinity;
			shown().forEach( function ( c ) {
				var at = c.offsetLeft + c.offsetWidth / 2 - track.clientWidth / 2;
				if ( Math.abs( at - left ) < gap ) {
					gap = Math.abs( at - left );
					best = at;
				}
			} );
			return best;
		} : null );

		// A video pushed out of the row by moving on stops and shows its picture again, rather than playing on unseen.
		// (The Coverflow starts the next video itself: pro.js.)
		var leaveWait = 0;
		function leaveBehind() {
			if ( root.classList.contains( 'vsfy--coverflow' ) ) {
				return;
			}
			var t = track.getBoundingClientRect();
			Array.prototype.forEach.call( track.querySelectorAll( '[data-vsfy-player].is-playing' ), function ( media ) {
				var card = media.closest( '[data-vsfy-card]' ) || media;
				var r = card.getBoundingClientRect();
				var seen = r.width ? Math.max( 0, Math.min( r.right, t.right ) - Math.max( r.left, t.left ) ) / r.width : 1;
				if ( seen < 0.5 ) {
					var mini = media.querySelector( '.vsfy-mini-close' );
					if ( mini ) {
						mini.click(); // the floating mini player closes and stops
					} else {
						reset( media );
					}
				}
			} );
		}

		var raf = 0;
		track.addEventListener( 'scroll', function () {
			cancelAnimationFrame( raf );
			raf = requestAnimationFrame( update );
			clearTimeout( leaveWait );
			leaveWait = setTimeout( leaveBehind, 200 );
		}, { passive: true } );

		if ( typeof ResizeObserver === 'function' ) {
			new ResizeObserver( function () {
				pages = 0;
				update();
			} ).observe( track );
		} else {
			window.addEventListener( 'resize', update );
		}
		update();

		// Auto-advance every 4 s, paused on hover, focus, playback or off screen. The explicit stop button is
		// required for phones and screen readers (WCAG 2.2.2).
		if ( root.getAttribute( 'data-autoplay' ) === '1' && ! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			var paused = false;
			var stopped = false;
			var visible = true;
			var toggle = root.querySelector( '[data-vsfy-autoplay]' );
			if ( toggle ) {
				toggle.hidden = false;
				toggle.addEventListener( 'click', function () {
					stopped = ! stopped;
					toggle.setAttribute( 'aria-pressed', stopped ? 'true' : 'false' );
					toggle.setAttribute( 'aria-label', toggle.getAttribute( stopped ? 'data-label-play' : 'data-label-pause' ) );
					toggle.querySelector( 'path' ).setAttribute( 'd', stopped ? 'M7 5l8 5-8 5z' : 'M7.5 5v10M12.5 5v10' );
				} );
			}
			// Pausing freezes the remaining time instead of restarting it; the ring on the pause button shows it.
			var DELAY = 4000;
			var left = DELAY;
			var since = 0;
			var timer = 0;
			var ring = null;
			if ( toggle ) {
				toggle.insertAdjacentHTML( 'beforeend', '<svg class="vsfy-ring" viewBox="0 0 42 42" aria-hidden="true" focusable="false"><circle cx="21" cy="21" r="20" pathLength="100"/></svg>' );
				ring = toggle.querySelector( '.vsfy-ring circle' );
			}
			var running = function () {
				return ! stopped && ! paused && visible && ! document.hidden && ! root.querySelector( '.is-playing' );
			};
			var sync = function () {
				var on = running();
				root.classList.toggle( 'is-auto-paused', ! on );
				root.classList.toggle( 'is-auto-stopped', stopped );
				if ( on && ! timer ) {
					since = Date.now();
					timer = setTimeout( tick, left );
				} else if ( ! on && timer ) {
					clearTimeout( timer );
					timer = 0;
					left = Math.max( 0, left - ( Date.now() - since ) );
				}
			};
			var tick = function () {
				timer = 0;
				left = DELAY;
				var max = track.scrollWidth - track.clientWidth;
				track.scrollTo( { left: track.scrollLeft >= max - 2 ? 0 : track.scrollLeft + step(), behavior: 'smooth' } );
				if ( ring ) {
					// Reflow so the ring animation restarts from empty.
					ring.style.animation = 'none';
					void ring.getBoundingClientRect();
					ring.style.animation = '';
				}
				sync();
			};
			var pause = function () { paused = true; sync(); };
			var resume = function () { paused = false; sync(); };
			if ( toggle ) {
				toggle.addEventListener( 'click', sync );
			}
			root.addEventListener( 'mouseenter', pause );
			root.addEventListener( 'mouseleave', resume );
			root.addEventListener( 'focusin', pause );
			root.addEventListener( 'focusout', resume );
			root.addEventListener( 'vsfy:play', sync );
			document.addEventListener( 'visibilitychange', sync );
			if ( typeof IntersectionObserver === 'function' ) {
				new IntersectionObserver( function ( entries ) {
					visible = entries[ 0 ].isIntersecting;
					sync();
				} ).observe( root );
			}
			setInterval( sync, 1000 ); // catches videos stopped from outside (tabs, mini player)
			sync();
		}
	}

	// Below YouTube's minimum size for embedded players (200 x 200 px).
	function tooSmall( media ) {
		var r = media.getBoundingClientRect();
		return r.width > 0 && ( r.width < 200 || r.height < 200 );
	}

	// While the lightbox is open the page does not scroll. Hiding the scrollbar would widen the page, and a grid
	// would reflow its columns behind the lightbox and again on closing: its width is kept as padding instead.
	function lockScroll() {
		var html = document.documentElement;
		var bar = window.innerWidth - html.clientWidth;
		if ( bar > 0 ) {
			html.style.paddingRight = bar + 'px';
		}
		html.classList.add( 'vsfy-lb-open' );
	}
	function unlockScroll() {
		var html = document.documentElement;
		html.classList.remove( 'vsfy-lb-open' );
		html.style.paddingRight = '';
	}

	function setupCards( root ) {
		var medias = own( root, root.querySelectorAll( '[data-vsfy-player]' ) );
		var lightbox = root.getAttribute( 'data-open' ) === 'lightbox';
		// The compact list opens videos in place: a 150 px thumbnail is too small to watch.
		var open = root.getAttribute( 'data-open' );
		var stage = open === 'stage' || ( root.getAttribute( 'data-vsfy' ) === 'list' && open !== 'lightbox' ) ? setupStage( root ) : null;
		var inRow = null; // "Play in place" for cards too small for the YouTube player: large in their row instead.
		setupSort( root, stage );
		medias.forEach( function ( media, n ) {
			media.addEventListener( 'click', function ( e ) {
				if ( ! e.target.closest( '[data-vsfy-facade]' ) ) {
					return;
				}
				if ( lightbox ) {
					openLightbox( root, lightboxList( root ), n, { portrait: root.classList.contains( 'vsfy--portrait' ) } );
					return;
				}
				if ( stage && stage.open( media.closest( '[data-vsfy-card]' ) ) ) {
					return;
				}
				// YouTube requires a player of at least 200 x 200 px. A smaller card of a grid plays large in its row,
				// still on the page; elsewhere (slider, Shorts) it plays in the lightbox.
				if ( tooSmall( media ) ) {
					if ( ! inRow && root.querySelector( '.vsfy-grid' ) && ! root.classList.contains( 'vsfy--portrait' ) ) {
						inRow = setupStage( root );
						root.classList.add( 'vsfy--open-stage' );
					}
					if ( inRow && inRow.open( media.closest( '[data-vsfy-card]' ) ) ) {
						return;
					}
					openLightbox( root, lightboxList( root ), n, { portrait: root.classList.contains( 'vsfy--portrait' ) } );
					return;
				}
				if ( inRow ) {
					inRow.close();
				}
				medias.forEach( function ( other ) {
					if ( other !== media ) {
						reset( other );
					}
				} );
				play( root, media );
			} );
		} );
	}

	function setupSort( root, stage ) {
		var rows = root.querySelector( '.vsfy-rows' );
		var buttons = Array.prototype.slice.call( root.querySelectorAll( '[data-vsfy-sort]' ) );
		if ( ! rows || ! buttons.length ) {
			return;
		}
		buttons.forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				var old = b.getAttribute( 'data-vsfy-sort' ) === 'old';
				if ( stage ) {
					stage.close();
				}
				buttons.forEach( function ( o ) {
					o.setAttribute( 'aria-pressed', o === b ? 'true' : 'false' );
				} );
				var cards = Array.prototype.slice.call( rows.querySelectorAll( ':scope > [data-vsfy-card]' ) );
				cards.sort( function ( x, y ) {
					var d = +x.getAttribute( 'data-published' ) - +y.getAttribute( 'data-published' );
					return old ? d : -d;
				} );
				cards.forEach( function ( c ) {
					rows.appendChild( c );
				} );
				freshen( rows );
			} );
		} );
	}

	// Grid stage: the video opens large below its row
	function setupStage( root ) {
		var grid = root.querySelector( '.vsfy-grid, .vsfy-shorts, .vsfy-rows' );
		if ( ! grid ) {
			return null;
		}
		var box = null; // The stage: { el, media, card }.
		var closing = null; // Ends a closing under way at once.

		function cards() {
			return Array.prototype.filter.call( grid.querySelectorAll( ':scope > [data-vsfy-card]' ), function ( c ) { return ! c.hidden; } );
		}

		// Last card in the given card's row; a card spanning two rows covers both.
		function rowEnd( card ) {
			var bottom = card.offsetTop + card.offsetHeight;
			var end = card;
			cards().forEach( function ( c ) {
				if ( c.offsetTop < bottom && ( end.compareDocumentPosition( c ) & 4 ) ) {
					end = c;
				}
			} );
			return end;
		}

		function build() {
			var el = document.createElement( 'div' );
			el.className = 'vsfy-bigstage';
			el.setAttribute( 'role', 'region' );
			el.innerHTML =
				'<div class="vsfy-bigstage-in"><div class="vsfy-media" data-vsfy-player></div>' +
				'<div class="vsfy-bigstage-bar"><div class="vsfy-bigstage-text"><p class="vsfy-bigstage-title"></p><p class="vsfy-meta"><span class="vsfy-bigstage-date"></span><a target="_blank" rel="noopener"></a></p></div>' +
				'<button type="button" class="vsfy-arrow" data-dir="-1">' + svg( 'M12.5 4.5 7 10l5.5 5.5' ) + '</button>' +
				'<button type="button" class="vsfy-arrow" data-dir="1">' + svg( 'M7.5 4.5 13 10l-5.5 5.5' ) + '</button>' +
				'<button type="button" class="vsfy-arrow vsfy-bigstage-close">' + svg( 'M5 5l10 10M15 5L5 15' ) + '</button></div></div>';
			var b = el.querySelectorAll( 'button' );
			b[ 0 ].setAttribute( 'aria-label', root.getAttribute( 'data-label-prev' ) || 'Previous' );
			b[ 1 ].setAttribute( 'aria-label', root.getAttribute( 'data-label-next' ) || 'Next' );
			b[ 2 ].setAttribute( 'aria-label', root.getAttribute( 'data-label-close' ) || 'Close' );
			el.querySelector( '.vsfy-meta a' ).textContent = ( root.getAttribute( 'data-label-youtube' ) || 'YouTube' ) + '\u00a0\u2197';
			b[ 0 ].addEventListener( 'click', function () { step( -1 ); } );
			b[ 1 ].addEventListener( 'click', function () { step( 1 ); } );
			b[ 2 ].addEventListener( 'click', close );
			el.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Escape' ) {
					close();
				} else if ( ( e.key === 'ArrowLeft' || e.key === 'ArrowRight' ) && ! e.target.closest( 'input, textarea' ) ) {
					e.preventDefault();
					step( e.key === 'ArrowRight' ? 1 : -1 );
				}
			} );
			swipe( el.querySelector( '[data-vsfy-player]' ), function ( dir ) {
				step( dir );
			} );
			var media = el.querySelector( '[data-vsfy-player]' );
			media.addEventListener( 'click', function ( e ) {
				if ( e.target.closest( '[data-vsfy-facade]' ) ) {
					play( root, media );
				}
			} );
			return { el: el, media: media, card: null };
		}

		function fill( card ) {
			var src = card.querySelector( '[data-vsfy-player]' );
			var id = src.getAttribute( 'data-video' );
			var title = src.getAttribute( 'data-title' ) || '';
			var meta = card.querySelector( '.vsfy-card-meta' );
			if ( box.card ) {
				box.card.classList.remove( 'is-on-stage' );
			}
			box.card = card;
			card.classList.add( 'is-on-stage' );
			reset( box.media );
			box.media.innerHTML = '';
			var facade = src.querySelector( '[data-vsfy-facade]' ).cloneNode( true );
			var img = facade.querySelector( 'img' );
			var shown = src.querySelector( '[data-vsfy-facade] img' );
			if ( img ) {
				// First the picture the card already has (no gap while a larger one loads), then the larger one
				// once it is there.
				var set = img.getAttribute( 'srcset' );
				var big = '(max-width: 900px) 100vw, 1100px';
				img.setAttribute( 'loading', 'eager' );
				if ( set && shown && shown.currentSrc ) {
					img.removeAttribute( 'srcset' );
					img.removeAttribute( 'sizes' );
					img.src = shown.currentSrc;
					var pre = new Image();
					pre.sizes = big;
					pre.srcset = set;
					pre.onload = function () {
						if ( img.isConnected ) {
							img.sizes = big;
							img.srcset = set;
						}
					};
				} else {
					img.setAttribute( 'sizes', big );
				}
			}
			box.media.appendChild( facade );
			if ( facades ) {
				facades.set( box.media, facade );
			}
			box.media.setAttribute( 'data-video', id );
			box.media.setAttribute( 'data-title', title );
			if ( src.getAttribute( 'data-start' ) ) {
				box.media.setAttribute( 'data-start', src.getAttribute( 'data-start' ) );
			} else {
				box.media.removeAttribute( 'data-start' );
			}
			box.el.setAttribute( 'aria-label', title || 'YouTube' );
			box.el.querySelector( '.vsfy-bigstage-title' ).textContent = title;
			box.el.querySelector( '.vsfy-bigstage-date' ).textContent = meta ? meta.textContent : '';
			box.el.querySelector( '.vsfy-meta a' ).href = 'https://www.youtube.com/watch?v=' + encodeURIComponent( id );
			freshen( box.el.querySelector( '.vsfy-bigstage-bar' ) );
		}

		function place( card ) {
			var end = rowEnd( card );
			if ( end.nextElementSibling !== box.el ) {
				end.parentNode.insertBefore( box.el, end.nextElementSibling );
			}
			fitRows();
		}

		// Grids with rows of a fixed height (Bento) would cut the stage to one row: it spans as many as it needs.
		function fitRows() {
			var cs = getComputedStyle( grid );
			var row = parseFloat( cs.gridAutoRows );
			if ( ! row || cs.gridAutoRows.indexOf( ' ' ) !== -1 ) {
				box.el.style.gridRow = '';
				return;
			}
			var gap = parseFloat( cs.rowGap ) || 0;
			box.el.style.gridRow = 'span ' + Math.max( 1, Math.ceil( ( box.el.firstElementChild.offsetHeight + gap ) / ( row + gap ) ) );
		}

		// What sits below the stage on the screen: these glide aside instead of the page laying itself out anew
		// in every frame, which stutters with many videos.
		function below( extra ) {
			var limit = window.innerHeight + extra;
			var top = box.el.getBoundingClientRect().top - 1;
			var out = [];
			var el = box.el.nextElementSibling;
			for ( ; el; el = el.nextElementSibling ) {
				var t = el.hidden ? -Infinity : el.getBoundingClientRect().top;
				if ( t >= top && t < limit ) { // dense grids may pull a later card up beside the large one
					out.push( el );
				}
			}
			for ( el = grid.nextElementSibling; el; el = el.nextElementSibling ) {
				out.push( el );
			}
			return out;
		}

		function slide( els, from, to, dur ) {
			els.forEach( function ( el ) {
				animate( el, [ { transform: 'translateY(' + from + 'px)' }, { transform: 'translateY(' + to + 'px)' } ], { duration: dur, easing: SOFT } );
			} );
		}

		// How far the page has to move so the whole stage shows (top first, if it is taller than the window).
		function into() {
			var r = box.el.getBoundingClientRect();
			var room = window.innerHeight;
			if ( r.top < 12 ) {
				return r.top - 12;
			}
			return r.bottom > room - 12 ? Math.min( r.bottom - room + 16, r.top - 12 ) : 0;
		}

		// The stage unfolds while the page glides along with it, in one movement.
		var SOFT = 'cubic-bezier(.65, 0, .35, 1)';
		// The stage is in place at once; it opens like a curtain from the top while what lies below glides down
		// and the page follows. Only transforms and clipping move, so it runs smoothly.
		function reveal() {
			var h = box.el.getBoundingClientRect().height + ( parseFloat( getComputedStyle( grid ).rowGap ) || 0 );
			var dy = into();
			var dur = 560;
			slide( below( h ), -h, 0, dur );
			animate( box.el, [ { clipPath: 'inset(0 0 100% 0)' }, { clipPath: 'inset(0 0 0 0)' } ], { duration: dur, easing: SOFT } );
			animate( box.el.firstElementChild, [ { transform: 'translateY(-36px)', opacity: 0.4 }, { transform: 'none', opacity: 1 } ], { duration: dur, easing: SOFT } );
			scrollPage( dy, dur );
		}

		// keep: what stays still on the screen while the stage moves to another row. With the arrows the stage
		// itself, so the mouse stays on them; with a click on a card that card.
		function open( card, keep ) {
			// Horizontally scrolling rows (Shorts on phones) have no room below: play in place.
			if ( ! card || getComputedStyle( grid ).gridAutoFlow.indexOf( 'column' ) !== -1 ) {
				return false;
			}
			cards().forEach( function ( c ) {
				reset( c.querySelector( '[data-vsfy-player]' ) );
			} );
			if ( closing ) {
				closing(); // a click while the stage is still closing: it opens anew
			}
			var fresh = ! box || ! box.el.parentNode;
			var was = fresh ? 0 : box.el.offsetTop;
			var still = fresh ? null : ( keep === 'stage' ? box.el : card );
			var y = still ? still.getBoundingClientRect().top : 0;
			box = box || build();
			fill( card );
			place( card );
			if ( fresh ) {
				reveal();
			} else if ( Math.abs( box.el.offsetTop - was ) > 2 ) {
				// Another row: the page makes up for the move at once, then the stage fades in where it now is.
				scrollPage( still.getBoundingClientRect().top - y, 0 );
				animate( box.el.firstElementChild, [ { opacity: 0, transform: 'translateY(10px)' }, { opacity: 1, transform: 'none' } ], { duration: 380, easing: EASE } );
				if ( still !== box.el ) {
					scrollPage( into(), 480 );
				}
			}
			// A card in the same row (or block, beside a large lead video) keeps the stage where it is.
			play( root, box.media );
			return true;
		}

		function step( dir ) {
			var list = cards();
			var i = list.indexOf( box.card );
			if ( i !== -1 ) {
				open( list[ ( i + dir + list.length ) % list.length ], 'stage' );
			}
		}

		function close() {
			if ( ! box || ! box.el.parentNode ) {
				return;
			}
			var card = box.card;
			var el = box.el;
			reset( box.media );
			box.media.innerHTML = '';
			card.classList.remove( 'is-on-stage' );
			// Closing the same way back: the curtain falls, what lies below glides up, then the stage leaves.
			var h = el.getBoundingClientRect().height + ( parseFloat( getComputedStyle( grid ).rowGap ) || 0 );
			var rest = below( 0 );
			var dur = 420;
			slide( rest, 0, -h, dur );
			rest.forEach( function ( r ) {
				r.style.transform = 'translateY(' + -h + 'px)'; // holds the end until the stage is gone
			} );
			animate( el.firstElementChild, [ { opacity: 1 }, { opacity: 0 } ], { duration: dur * 0.7, easing: 'ease', fill: 'forwards' } );
			var done = false;
			closing = function () {
				if ( done ) {
					return;
				}
				done = true;
				closing = null;
				// Cancelled while still on the page: a removed element no longer lists its animations, and the
				// held end of this one would hide the stage when it opens again.
				[ el, el.firstElementChild ].forEach( function ( x ) {
					if ( x.getAnimations ) {
						x.getAnimations().forEach( function ( a ) { a.cancel(); } );
					}
				} );
				detach( el );
				rest.forEach( function ( r ) {
					r.style.transform = '';
				} );
			};
			after( animate( el, [ { clipPath: 'inset(0 0 0 0)' }, { clipPath: 'inset(0 0 100% 0)' } ], { duration: dur, easing: SOFT, fill: 'forwards' } ), function () {
				if ( closing ) {
					closing();
				}
			} );
			var f = card.querySelector( '[data-vsfy-facade]' );
			if ( f ) {
				f.focus( { preventScroll: true } );
			}
		}

		if ( typeof ResizeObserver === 'function' ) {
			new ResizeObserver( function () {
				if ( box && box.el.parentNode && box.card ) {
					place( box.card );
				}
			} ).observe( grid );
		}
		return { open: open, close: close };
	}

	// Playlist player
	function setupPlayer( root ) {
		var media = root.querySelector( '[data-vsfy-player]' );
		var list = root.querySelector( '.vsfy-list' );
		var items = Array.prototype.slice.call( root.querySelectorAll( '[data-vsfy-item]' ) );
		var titleEl = root.querySelector( '[data-vsfy-title]' );
		var descEl = root.querySelector( '[data-vsfy-desc]' );
		if ( descEl ) {
			setupDesc( descEl );
		}
		var dateEl = root.querySelector( '[data-vsfy-date]' );
		var linkEl = root.querySelector( '[data-vsfy-link]' );
		var ambient = root.querySelector( '[data-vsfy-ambient]' );
		var lightbox = root.getAttribute( 'data-open' ) === 'lightbox';
		var autonext = root.getAttribute( 'data-autonext' ) === '1' && items.length > 1;
		var index = 0;
		if ( ! media ) {
			return;
		}
		dragScroll( list ); // as a row (phones, theater mode)

		// Beside the list the player's column never shrinks: a video without description or chapters would
		// otherwise shorten the list next to it. A new width starts over; an opened description does not count.
		var column = root.querySelector( '.vsfy-main' );
		var layoutEl = root.querySelector( '.vsfy-layout' );
		if ( column && layoutEl && list && typeof ResizeObserver === 'function' ) {
			var tallest = 0;
			var wide = 0;
			new ResizeObserver( function () {
				var w = column.offsetWidth;
				var beside = getComputedStyle( layoutEl ).gridTemplateColumns.split( ' ' ).length > 1;
				if ( w !== wide || ! beside ) {
					wide = w;
					tallest = 0;
					column.style.minHeight = '';
				}
				if ( beside && ! ( descEl && descEl.classList.contains( 'is-open' ) ) && column.offsetHeight > tallest ) {
					tallest = column.offsetHeight;
					column.style.minHeight = tallest + 'px';
				}
			} ).observe( column );
		}

		// Beside the player the list fades out where more videos follow, so the cut does not look broken.
		function edge() {
			var down = getComputedStyle( list ).flexDirection === 'column';
			list.classList.toggle( 'is-more-below', down && list.scrollTop + list.clientHeight < list.scrollHeight - 4 );
		}
		if ( list && typeof ResizeObserver === 'function' ) {
			new ResizeObserver( edge ).observe( list );
			list.addEventListener( 'scroll', edge, { passive: true } );
		}

		function onEnd() {
			if ( ! autonext ) {
				return;
			}
			var next = items[ ( index + 1 ) % items.length ];
			upNext( root, media, { title: next.getAttribute( 'data-title' ) || '', thumb: thumbOf( next ) }, function () {
				show( index + 1 );
				play( root, media, onEnd );
			} );
		}

		onEnd.next = items.length > 1 ? function () {
			show( index + 1 );
			play( root, media, onEnd );
		} : null;

		media.addEventListener( 'click', function ( e ) {
			if ( ! e.target.closest( '[data-vsfy-facade]' ) ) {
				return;
			}
			if ( lightbox ) {
				openLightbox( root, items.length ? lightboxList( root, media ) : [ { id: media.getAttribute( 'data-video' ), title: media.getAttribute( 'data-title' ) || '', thumb: thumbOf( media ), home: media } ], index );
				return;
			}
			play( root, media, onEnd );
		} );

		// Theater mode is a class toggle only: moving the iframe in the DOM would reload it and stop playback.
		var theater = root.querySelector( '[data-vsfy-theater]' );
		var stageEl = root.querySelector( '.vsfy-stage' );
		if ( theater && stageEl ) {
			theater.addEventListener( 'click', function () {
				var from = stageEl.getBoundingClientRect();
				var on = ! root.classList.contains( 'is-theater' );
				root.classList.toggle( 'is-theater', on );
				theater.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
				var to = stageEl.getBoundingClientRect();
				if ( to.width ) {
					animate( stageEl, [
						{ transformOrigin: '0 0', transform: 'translate(' + ( from.left - to.left ) + 'px, ' + ( from.top - to.top ) + 'px) scale(' + ( from.width / to.width ) + ')' },
						{ transformOrigin: '0 0', transform: 'none' },
					], { duration: 460, easing: EASE } );
				}
				freshen( root.querySelector( '.vsfy-aside' ) );
				reveal( items[ index ] );
			} );
		}

		if ( items.length > 1 ) {
			swipe( media, function ( dir ) {
				if ( ! media.classList.contains( 'is-playing' ) ) {
					show( index + dir );
				}
			} );
			media.addEventListener( 'keydown', function ( e ) {
				if ( ( e.key === 'ArrowLeft' || e.key === 'ArrowRight' ) && e.target.closest( '[data-vsfy-facade]' ) ) {
					e.preventDefault();
					show( index + ( e.key === 'ArrowRight' ? 1 : -1 ) );
					var f = media.querySelector( '[data-vsfy-facade]:not(.vsfy-leaving)' );
					if ( f ) {
						f.focus( { preventScroll: true } );
					}
				}
			} );
		}

		// Scroll only the list, never the page.
		function reveal( el ) {
			if ( ! list || ! el ) {
				return;
			}
			// A grid with "Show more" (Pro) may hide the next video: open pages until it is there.
			var more = root.querySelector( '[data-vsfy-more]' );
			for ( var guard = 0; more && guard < 60 && ! el.offsetParent && ! more.parentNode.hidden; guard++ ) {
				more.click();
			}
			var l = list.getBoundingClientRect();
			var r = el.getBoundingClientRect();
			if ( getComputedStyle( list ).flexDirection === 'column' ) {
				if ( r.top < l.top || r.bottom > l.bottom ) {
					list.scrollTo( { top: list.scrollTop + ( r.top - l.top ) - 8, behavior: 'smooth' } );
				}
			} else if ( r.left < l.left || r.right > l.right ) {
				list.scrollTo( { left: list.scrollLeft + ( r.left - l.left ) - ( l.width - r.width ) / 2, behavior: 'smooth' } );
			}
		}

		function glow( src ) {
			var current = ambient && ambient.querySelector( 'img:last-child' );
			if ( ! current || ! src || current.getAttribute( 'src' ) === src ) {
				return;
			}
			if ( calm() ) {
				current.src = src;
				return;
			}
			var img = current.cloneNode( false );
			img.removeAttribute( 'srcset' );
			img.src = src;
			ambient.appendChild( img );
			var done = false;
			var go = function () {
				if ( done ) {
					return;
				}
				done = true;
				after( animate( img, [ { opacity: 0 }, { opacity: 1 } ], { duration: 700, easing: 'ease' } ), function () {
					Array.prototype.forEach.call( ambient.querySelectorAll( 'img' ), function ( el ) {
						if ( el !== img && el !== ambient.lastElementChild ) {
							detach( el );
						}
					} );
				} );
			};
			if ( img.complete ) {
				go();
			} else {
				img.addEventListener( 'load', go );
				img.addEventListener( 'error', go );
			}
		}

		// Cloned from the server-rendered button, so shape and icon follow the design settings.
		var playTpl = root.querySelector( '.vsfy-play' );
		playTpl = playTpl ? playTpl.cloneNode( true ) : null;

		function show( i ) {
			index = ( i + items.length ) % items.length;
			var item = items[ index ];
			var id = item.getAttribute( 'data-video' );
			var title = item.getAttribute( 'data-title' ) || '';

			items.forEach( function ( el, n ) {
				el.classList.toggle( 'is-active', n === index );
				if ( n === index ) {
					el.setAttribute( 'aria-current', 'true' );
				} else {
					el.removeAttribute( 'aria-current' );
				}
			} );

			var thumb = item.querySelector( '.vsfy-item-thumb img, .vsfy-item-thumb .vsfy-ph' );
			var facade = document.createElement( 'button' );
			facade.type = 'button';
			// Once a video runs, a change of video shows only its picture until YouTube's player takes over: the own
			// play button and its spinner do not flash up in between. reset() brings the button back.
			facade.className = 'vsfy-facade' + ( media.classList.contains( 'is-playing' ) ? ' vsfy-facade--quiet' : '' );
			facade.setAttribute( 'data-vsfy-facade', '' );
			facade.setAttribute( 'aria-label', ( root.getAttribute( 'data-label-play' ) || 'Play' ) + ( title ? ': ' + title : '' ) );
			if ( thumb ) {
				var copy = thumb.cloneNode( true );
				if ( copy.tagName === 'IMG' ) {
					copy.setAttribute( 'sizes', '(max-width: 900px) 100vw, 860px' );
					copy.setAttribute( 'loading', 'eager' );
					glow( copy.getAttribute( 'src' ) );
				}
				facade.appendChild( copy );
			}
			var playIcon = playTpl ? playTpl.cloneNode( true ) : document.createElement( 'span' );
			if ( ! playTpl ) {
				playIcon.className = 'vsfy-play';
				playIcon.setAttribute( 'aria-hidden', 'true' );
				playIcon.innerHTML = '<svg viewBox="0 0 24 24" focusable="false"><path d="M7.67 4.5v15l13-7.5z"/></svg>';
			}
			facade.appendChild( playIcon );

			if ( facades ) {
				facades.set( media, facade );
			}
			media.setAttribute( 'data-video', id );
			media.setAttribute( 'data-title', title );
			if ( item.getAttribute( 'data-start' ) ) {
				media.setAttribute( 'data-start', item.getAttribute( 'data-start' ) );
			} else {
				media.removeAttribute( 'data-start' );
			}
			media.classList.remove( 'is-playing', 'is-loading' );

			var old = Array.prototype.slice.call( media.children );
			media.appendChild( facade );
			old.forEach( function ( el ) {
				if ( el.tagName === 'IFRAME' ) {
					pauseFrame( el );
				}
				el.classList.add( 'vsfy-leaving' );
			} );
			after( animate( facade, [ { opacity: 0, transform: 'scale(1.035)' }, { opacity: 1, transform: 'none' } ], { duration: 460, easing: EASE } ), function () {
				old.forEach( detach );
			} );

			if ( titleEl ) {
				titleEl.textContent = title;
				titleEl.hidden = ! title;
				freshen( titleEl );
			}
			if ( dateEl ) {
				dateEl.textContent = item.getAttribute( 'data-date' ) || '';
				freshen( dateEl.parentNode );
			}
			if ( descEl ) {
				var desc = item.getAttribute( 'data-desc' ) || '';
				descEl.hidden = ! desc;
				linkify( descEl.querySelector( 'p' ), desc );
				if ( descEl.vsfyFit ) {
					descEl.vsfyFit();
				}
				freshen( descEl );
			}
			if ( linkEl ) {
				linkEl.href = 'https://www.youtube.com/watch?v=' + encodeURIComponent( id );
			}
			reveal( item );
			// Public: 'vsfy:show' on root with detail { id } when the player shows another video.
			if ( typeof CustomEvent === 'function' ) {
				root.dispatchEvent( new CustomEvent( 'vsfy:show', { bubbles: true, detail: { id: id } } ) );
			}
		}

		// Public: 'vsfy:select' with detail { id } shows a video without playing it, e.g. for a deep link.
		root.addEventListener( 'vsfy:select', function ( e ) {
			var id = e.detail && e.detail.id;
			for ( var n = 0; n < items.length; n++ ) {
				if ( items[ n ].getAttribute( 'data-video' ) === id ) {
					if ( n !== index ) {
						show( n );
					}
					return;
				}
			}
		} );

		items.forEach( function ( el, n ) {
			el.addEventListener( 'click', function () {
				if ( lightbox ) {
					show( n );
					openLightbox( root, lightboxList( root, media ), n );
					return;
				}
				if ( n === index && media.classList.contains( 'is-playing' ) ) {
					return;
				}
				show( n );
				play( root, media, onEnd );
				// In the grid below, a pick far down the page brings the player back into view.
				if ( root.classList.contains( 'vsfy--list-grid' ) && media.getBoundingClientRect().top < 0 ) {
					media.scrollIntoView( { block: 'center', behavior: calm() ? 'auto' : 'smooth' } );
				}
			} );
			el.addEventListener( 'keydown', function ( e ) {
				var dir = ( e.key === 'ArrowDown' || e.key === 'ArrowRight' ) ? 1 : ( e.key === 'ArrowUp' || e.key === 'ArrowLeft' ) ? -1 : 0;
				if ( ! dir ) {
					return;
				}
				e.preventDefault();
				var target = items[ ( n + dir + items.length ) % items.length ];
				if ( ! target.offsetParent ) {
					reveal( target );
				}
				target.focus();
				reveal( target );
			} );
		} );
	}

	function setup( root ) {
		if ( root.getAttribute( 'data-vsfy-ready' ) ) {
			return;
		}
		root.setAttribute( 'data-vsfy-ready', '1' );

		var layout = root.getAttribute( 'data-vsfy' );
		if ( layout === 'playlist' || layout === 'single' ) {
			setupPlayer( root );
		} else {
			setupCards( root );
			if ( layout === 'slider' ) {
				setupSlider( root );
			}
		}
	}

	function init( scope ) {
		Array.prototype.forEach.call( ( scope || document ).querySelectorAll( '[data-vsfy]' ), setup );
	}

	// Public: resets every playing video inside scope (e.g. a tab being hidden).
	function stop( scope ) {
		Array.prototype.forEach.call( ( scope || document ).querySelectorAll( '[data-vsfy-player].is-playing' ), reset );
	}

	// Pauses every playing video in scope and keeps its place (the studio: Escape, another device, "Add to a page").
	function pause( scope ) {
		Array.prototype.forEach.call( ( scope || document ).querySelectorAll( 'iframe.vsfy-frame' ), pauseFrame );
	}

	// below( host, card, onGone ): shows a card under a playing video and returns a function that removes it.
	window.DevenziVideo = { init: init, stop: stop, pause: pause, lightbox: openLightbox, below: placeBelow, drag: dragScroll, arrows: sideArrows };

	// One video per page: a starting video pauses (rather than resets) the others, across galleries too.
	document.addEventListener( 'vsfy:play', function ( e ) {
		var here = e.detail && e.detail.media;
		Array.prototype.forEach.call( document.querySelectorAll( 'iframe.vsfy-frame' ), function ( iframe ) {
			if ( ! here || ! here.contains( iframe ) ) {
				pauseFrame( iframe );
			}
		} );
	} );

	// Galleries inserted later (page builder previews, AJAX content) start up on their own.
	function watchNew() {
		// The whole document, not the body: the block editor's canvas runs this script before it has a body, and
		// its galleries arrive later.
		if ( typeof MutationObserver !== 'function' || ! document.documentElement ) {
			return;
		}
		var queued = false;
		new MutationObserver( function ( records ) {
			if ( queued ) {
				return;
			}
			var found = records.some( function ( r ) {
				return Array.prototype.some.call( r.addedNodes, function ( n ) {
					return n.nodeType === 1 && ( ( n.matches && n.matches( '[data-vsfy], [data-vsfy-tabs]' ) ) || ( n.querySelector && n.querySelector( '[data-vsfy], [data-vsfy-tabs]' ) ) );
				} );
			} );
			if ( found ) {
				queued = true;
				requestAnimationFrame( function () {
					queued = false;
					window.DevenziVideo.init(); // looked up now, so extensions that wrap init take part
				} );
			}
		} ).observe( document.documentElement, { childList: true, subtree: true } );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () { init(); watchNew(); } );
	} else {
		init();
		watchNew();
	}
} )();
