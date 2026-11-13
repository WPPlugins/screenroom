/* Screenroom – admin. No dependencies. */
( function () {
	'use strict';

	var cfg = window.devenziVideoAdmin || {};
	var i18n = cfg.i18n || {};

	function $( sel, scope ) {
		return ( scope || document ).querySelector( sel );
	}
	function $$( sel, scope ) {
		return Array.prototype.slice.call( ( scope || document ).querySelectorAll( sel ) );
	}
	function icon( path ) {
		return '<svg class="vsfya-icon" viewBox="0 0 20 20" aria-hidden="true">' + path + '</svg>';
	}

	function copyText( text, done ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( done );
			return;
		}
		var area = document.createElement( 'textarea' );
		area.value = text;
		area.style.position = 'fixed';
		area.style.opacity = '0';
		document.body.appendChild( area );
		area.select();
		document.execCommand( 'copy' );
		document.body.removeChild( area );
		done();
	}

	// The Clipboard API needs a secure context; without HTTPS the text is selected for Ctrl+C instead.
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-vsfy-diag]' );
		var area = $( '[data-vsfy-diag-text]' );
		if ( ! btn || ! area ) {
			return;
		}
		var label = btn.querySelector( 'span' );
		var old = label ? label.textContent : '';
		var byHand = function () {
			area.hidden = false;
			area.focus();
			area.select();
			var hint = $( '[data-vsfy-diag-hint]' );
			if ( hint ) {
				hint.textContent = i18n.diagSelect || '';
				hint.hidden = false;
			}
		};
		if ( ! navigator.clipboard || ! window.isSecureContext ) {
			byHand();
			return;
		}
		navigator.clipboard.writeText( area.value ).then( function () {
			if ( label ) {
				label.textContent = i18n.copied || 'Copied!';
				setTimeout( function () { label.textContent = old; }, 1500 );
			}
		}, byHand );
	} );

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-vsfy-copy]' );
		if ( btn ) {
			var label = btn.querySelector( 'span' );
			var old = label ? label.textContent : '';
			copyText( btn.getAttribute( 'data-vsfy-copy' ), function () {
				if ( label ) {
					label.textContent = i18n.copied || 'Copied!';
					setTimeout( function () { label.textContent = old; }, 1500 );
				}
			} );
			return;
		}
		// Asks first unless the user turned that off; the toast still offers undo.
		var del = e.target.closest( '[data-vsfy-delete]' );
		if ( del && cfg.restUrl ) {
			e.preventDefault();
			if ( cfg.confirmDelete ) {
				askDelete( del );
			} else {
				removeGallery( del );
			}
		}
	} );

	// Toast and REST
	function toast( text, undo, error ) {
		$$( '.vsfya-toast' ).forEach( function ( t ) {
			t.remove();
		} );
		var t = document.createElement( 'div' );
		t.className = 'vsfya-toast' + ( error ? ' is-error' : '' );
		t.setAttribute( 'role', 'status' );
		t.textContent = text;
		if ( undo ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.textContent = i18n.undo || 'Undo';
			b.addEventListener( 'click', function () {
				t.remove();
				undo();
			} );
			t.appendChild( b );
		}
		document.body.appendChild( t );
		setTimeout( function () {
			t.remove();
		}, undo ? 7000 : 2600 );
	}
	// REST nonces expire after a day at most. A tab left open overnight (the studio has no heartbeat) fetches
	// a fresh one once and retries.
	var freshNonce = null;
	function renewNonce() {
		if ( ! freshNonce ) {
			freshNonce = fetch( cfg.nonceUrl, { credentials: 'same-origin' } ).then( function ( res ) {
				return res.text();
			} ).then( function ( text ) {
				freshNonce = null;
				text = String( text ).trim();
				// "0" or "-1" means logged out; a new nonce would not help.
				if ( ! /^[0-9a-f]{10}$/.test( text ) ) {
					throw new Error( 'no nonce' );
				}
				cfg.nonce = text;
			}, function ( err ) {
				freshNonce = null;
				throw err;
			} );
		}
		return freshNonce;
	}
	function restFetch( url, init ) {
		var go = function () {
			var options = Object.assign( {}, init, { credentials: 'same-origin' } );
			options.headers = Object.assign( {}, init.headers, { 'X-WP-Nonce': cfg.nonce } );
			return fetch( url, options );
		};
		return go().then( function ( res ) {
			if ( 403 !== res.status || ! cfg.nonceUrl ) {
				return res;
			}
			return res.clone().json().then( function ( data ) {
				if ( ! data || 'rest_cookie_invalid_nonce' !== data.code ) {
					return res;
				}
				return renewNonce().then( go, function () {
					return res;
				} );
			}, function () {
				return res;
			} );
		} );
	}
	// The settings API fields are dropped: with _wpnonce present WordPress checks it instead of the X-WP-Nonce header.
	// keepalive lets a save survive page unload, but only up to 64 KB of body.
	function send( path, method, form, leaving ) {
		var body;
		if ( form ) {
			body = new URLSearchParams( new FormData( form ) );
			[ '_wpnonce', '_wp_http_referer', 'option_page', 'action' ].forEach( function ( k ) {
				body.delete( k );
			} );
		}
		body = body ? body.toString() : undefined;
		return restFetch( cfg.restUrl + path, {
			method: method,
			keepalive: !! leaving && ( ! body || body.length < 60000 ),
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body
		} ).then( function ( res ) {
			return res.json().then( function ( data ) {
				if ( ! res.ok ) {
					var err = new Error( ( data && data.message ) || i18n.saveError );
					err.code = data && data.code;
					err.data = ( data && data.data ) || {};
					throw err;
				}
				return data;
			} );
		} );
	}

	function askDelete( link ) {
		$$( '.vsfya-ask' ).forEach( function ( el ) {
			el.remove();
		} );
		var box = document.createElement( 'div' );
		box.className = 'vsfya-ask';
		box.setAttribute( 'role', 'dialog' );
		box.innerHTML = '<strong></strong><p></p><label class="vsfya-ask-check"><input type="checkbox"> <span></span></label>'
			+ '<div class="vsfya-ask-btns"><button type="button" class="vsfya-btn vsfya-btn--sm" data-no></button><button type="button" class="vsfya-btn vsfya-btn--sm vsfya-btn--danger" data-yes></button></div>';
		box.querySelector( 'strong' ).textContent = ( i18n.askDelete || 'Delete “%s”?' ).replace( '%s', link.getAttribute( 'data-vsfy-name' ) || '' );
		box.querySelector( 'p' ).textContent = i18n.askDeleteText || '';
		box.querySelector( 'label span' ).textContent = i18n.dontAsk || '';
		box.querySelector( '[data-no]' ).textContent = i18n.cancel || 'Cancel';
		box.querySelector( '[data-yes]' ).textContent = i18n.delete || 'Delete';
		box.setAttribute( 'aria-label', box.querySelector( 'strong' ).textContent );
		( link.closest( '.vsfy-admin' ) || document.body ).appendChild( box );
		var r = link.getBoundingClientRect();
		box.style.top = Math.min( r.bottom + 8, window.innerHeight - box.offsetHeight - 12 ) + 'px';
		box.style.left = Math.max( 12, Math.min( r.right - box.offsetWidth, window.innerWidth - box.offsetWidth - 12 ) ) + 'px';
		function close() {
			box.remove();
			document.removeEventListener( 'keydown', onKey );
			document.removeEventListener( 'mousedown', onOut );
			window.removeEventListener( 'scroll', close, true );
			link.focus();
		}
		function onKey( ev ) {
			if ( 'Escape' === ev.key ) {
				close();
			}
		}
		function onOut( ev ) {
			if ( ! box.contains( ev.target ) ) {
				close();
			}
		}
		box.querySelector( '[data-no]' ).addEventListener( 'click', close );
		box.querySelector( '[data-yes]' ).addEventListener( 'click', function () {
			if ( box.querySelector( 'input' ).checked ) {
				cfg.confirmDelete = false;
				restFetch( cfg.restUrl + 'settings/prefs', {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
					body: 'devenzi_video_prefs[confirm_delete]=0'
				} );
			}
			close();
			removeGallery( link );
		} );
		document.addEventListener( 'keydown', onKey );
		document.addEventListener( 'mousedown', onOut );
		window.addEventListener( 'scroll', close, true );
		box.querySelector( '[data-no]' ).focus();
	}

	function removeGallery( link ) {
		var slug = new URL( link.href, location.href ).searchParams.get( 'gallery' );
		var card = link.closest( '.vsfya-gal' );
		var editor = link.closest( '[data-vsfy-form]' );
		send( 'galleries/' + slug, 'DELETE' ).then( function () {
			if ( editor ) {
				location.href = cfg.listUrl + '&deleted=' + encodeURIComponent( slug );
				return;
			}
			var parent = card && card.parentNode;
			var next = card && card.nextSibling;
			if ( card ) {
				card.remove();
			}
			toast( i18n.deleted, function () {
				send( 'galleries/' + slug + '/restore', 'POST' ).then( function () {
					if ( parent ) {
						parent.insertBefore( card, next );
					}
				} ).catch( function ( err ) {
					toast( err.message, null, true );
				} );
			} );
		} ).catch( function ( err ) {
			toast( err.message, null, true );
		} );
	}
	$$( '[data-vsfy-restore]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			b.disabled = true;
			send( 'galleries/' + b.getAttribute( 'data-vsfy-restore' ) + '/restore', 'POST' ).then( function () {
				location.reload();
			} ).catch( function ( err ) {
				b.disabled = false;
				toast( err.message, null, true );
			} );
		} );
	} );
	$$( '[data-vsfy-flash].is-ok' ).forEach( function ( el ) {
		toast( el.textContent.trim() );
		el.remove();
	} );
	( function () {
		// Strip notice= so a reload does not show it again.
		if ( /[?&]notice=/.test( location.search ) ) {
			history.replaceState( null, '', location.href.replace( /&notice=[^&]*/, '' ) );
		}
		var slug = new URLSearchParams( location.search ).get( 'deleted' );
		if ( slug && cfg.restUrl ) {
			history.replaceState( null, '', location.href.replace( /&deleted=[^&]*/, '' ) );
			toast( i18n.deleted, function () {
				send( 'galleries/' + slug + '/restore', 'POST' ).then( function () {
					location.reload();
				} ).catch( function ( err ) {
					toast( err.message, null, true );
				} );
			} );
		}
	}() );

	// Review card. Without JavaScript the buttons are admin-post links; here they save over REST and remove
	// the card in place.
	( function () {
		var card = $( '[data-vsfy-review-card]' );
		if ( ! card || ! cfg.restUrl ) {
			return;
		}
		var rate = $( '[data-vsfy-review="rate"]', card );
		if ( rate ) {
			rate.href = rate.getAttribute( 'data-vsfy-review-url' );
		}
		function gone() {
			card.classList.add( 'is-gone' );
			setTimeout( function () {
				card.remove();
			}, 200 );
		}
		card.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '[data-vsfy-review]' );
			if ( ! btn ) {
				return;
			}
			var choice = btn.getAttribute( 'data-vsfy-review' );
			var saved = restFetch( cfg.restUrl + 'review', {
				method: 'POST',
				credentials: 'same-origin',
				keepalive: true,
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: 'do=' + encodeURIComponent( choice )
			} );
			if ( 'rate' === choice ) {
				gone(); // the link opens WordPress.org in a new tab itself
				return;
			}
			e.preventDefault();
			saved.then( function ( res ) {
				if ( ! res.ok ) {
					throw new Error();
				}
				gone();
			} ).catch( function () {
				location.href = btn.href; // fall back to the admin-post link
			} );
		} );
	}() );

	function state( f ) {
		return new URLSearchParams( new FormData( f ) ).toString();
	}
	function fill( f, qs ) {
		var p = new URLSearchParams( qs );
		$$( 'input, select, textarea', f ).forEach( function ( el ) {
			if ( ! el.name || 'hidden' === el.type ) {
				return;
			}
			if ( 'checkbox' === el.type || 'radio' === el.type ) {
				el.checked = p.getAll( el.name ).indexOf( el.value ) > -1;
			} else if ( p.has( el.name ) ) {
				el.value = p.get( el.name );
			}
		} );
		f.dispatchEvent( new Event( 'vsfy-filled' ) );
	}
	$$( '[data-vsfy-autosave]' ).forEach( function ( f ) {
		var group = f.getAttribute( 'data-vsfy-autosave' );
		var saved = state( f );
		var wait = 0;
		function save( undoable, leaving ) {
			clearTimeout( wait );
			wait = 0;
			var now = state( f );
			if ( now === saved ) {
				return;
			}
			var before = saved;
			saved = now;
			send( 'settings/' + group, 'POST', f, leaving ).then( function () {
				toast( i18n.savedShort, undoable ? function () {
					fill( f, before );
					save( false );
				} : null );
				// The privacy check and the suggested policy text depend on these settings, so re-read them from the page.
				var aside = f.parentNode.querySelector( 'aside' );
				if ( 'privacy' === group && aside ) {
					fetch( location.href, { credentials: 'same-origin' } ).then( function ( r ) {
						return r.text();
					} ).then( function ( html ) {
						var fresh = new DOMParser().parseFromString( html, 'text/html' ).querySelector( '.vsfya-privacy aside' );
						if ( fresh ) {
							aside.innerHTML = fresh.innerHTML;
						}
					} );
				}
			} ).catch( function ( err ) {
				saved = before;
				toast( err.message, null, true );
			} );
		}
		function later( ms ) {
			clearTimeout( wait );
			wait = setTimeout( function () {
				save( true );
			}, ms );
		}
		f.addEventListener( 'change', function () {
			later( 300 );
		} );
		f.addEventListener( 'vsfy-change', function () {
			later( 300 );
		} );
		f.addEventListener( 'input', function ( e ) {
			if ( e.target.matches( 'textarea, input[type=text], input[type=url]' ) ) {
				later( 900 );
			}
		} );
		f.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			save( true );
		} );
		window.addEventListener( 'pagehide', function () {
			if ( wait ) {
				save( false, true );
			}
		} );
	} );

	$$( '[data-vsfy-busy]' ).forEach( function ( btn ) {
		( btn.form || btn ).addEventListener( btn.form ? 'submit' : 'click', function () {
			btn.classList.add( 'is-busy' );
		} );
	} );

	var faqSearch = $( '[data-vsfy-faq-search]' );
	var topicButtons = $$( '[data-vsfy-topic]' );
	var topic = '';
	function filterFaq() {
		var q = faqSearch.value.trim().toLowerCase();
		var shown = 0;
		$$( '[data-vsfy-faq] details' ).forEach( function ( d ) {
			var hit = ( ! q || d.textContent.toLowerCase().indexOf( q ) !== -1 ) &&
				( ! topic || d.getAttribute( 'data-topic' ) === topic );
			d.hidden = ! hit;
			if ( hit ) {
				shown++;
				if ( q ) {
					d.open = true;
				}
			}
		} );
		$( '[data-vsfy-faq-empty]' ).hidden = shown > 0;
	}
	if ( faqSearch ) {
		faqSearch.addEventListener( 'input', filterFaq );
		topicButtons.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				topic = btn.getAttribute( 'data-vsfy-topic' );
				topicButtons.forEach( function ( b ) {
					b.setAttribute( 'aria-pressed', b === btn ? 'true' : 'false' );
				} );
				filterFaq();
			} );
		} );
	}

	// data-vsfy-show-if="name=value": the element shows only while that radio is checked.
	$$( '[data-vsfy-show-if]' ).forEach( function ( el ) {
		var rule = el.getAttribute( 'data-vsfy-show-if' ).split( '=' );
		var radios = $$( 'input[name="' + rule[ 0 ] + '"]' );
		function sync() {
			var on = radios.filter( function ( r ) {
				return r.checked;
			} )[ 0 ];
			el.hidden = ! on || on.value !== rule[ 1 ];
		}
		radios.forEach( function ( r ) {
			r.addEventListener( 'change', sync );
		} );
		sync();
	} );

	// Upgrade page showcase. Pausing stops every animation; with reduced motion nothing moves at all.
	( function () {
		var box = $( '[data-vsfy-showcase]' );
		if ( ! box ) {
			return;
		}
		var tabs = $$( '[role=tab]', box );
		var still = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var paused = false;
		var timer = null;
		var active = null;
		var cf = $( '[data-vsfy-sc-cf]', box );
		var cfAt = 0;
		var topics = $( '[data-vsfy-sc-tabs]', box );
		var topic = 0;

		function panel( tab ) {
			return document.getElementById( tab.getAttribute( 'aria-controls' ) );
		}
		function placeCoverflow() {
			var items = $$( '.vsfya-sc-cf-i', cf );
			var half = Math.floor( items.length / 2 );
			items.forEach( function ( el, i ) {
				el.setAttribute( 'data-p', String( ( ( i - cfAt + items.length * 2 + half ) % items.length ) - half ) );
			} );
		}
		function nextTopic() {
			topic = ( topic + 1 ) % 3;
			$$( '.vsfya-sc-tabs-bar span', topics ).forEach( function ( el, i ) {
				el.classList.toggle( 'is-on', i === topic );
			} );
			$$( '.vsfya-sc-tabs-grid', topics ).forEach( function ( el, i ) {
				el.classList.toggle( 'is-on', i === topic );
			} );
		}
		function countUp() {
			var el = $( '[data-vsfy-sc-count]', active );
			if ( ! el || still ) {
				return;
			}
			var t0 = 0;
			( function frame( ts ) {
				t0 = t0 || ts;
				var p = Math.min( 1, ( ts - t0 ) / 1400 );
				el.textContent = String( Math.round( 15 + 185 * ( 1 - Math.pow( 1 - p, 3 ) ) ) );
				if ( p < 1 ) {
					window.requestAnimationFrame( frame );
				}
			} )( 0 );
		}
		function tick() {
			if ( paused || ! active ) {
				return;
			}
			var key = active.getAttribute( 'data-vsfy-sc' );
			if ( 'coverflow' === key ) {
				cfAt++;
				placeCoverflow();
			} else if ( 'tabs' === key ) {
				nextTopic();
			}
		}
		function show( tab, focus ) {
			tabs.forEach( function ( t ) {
				var on = t === tab;
				t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				t.tabIndex = on ? 0 : -1;
				panel( t ).hidden = ! on;
			} );
			if ( focus ) {
				tab.focus();
			}
			active = panel( tab );
			window.clearInterval( timer );
			countUp();
			if ( ! still ) {
				timer = window.setInterval( tick, 2400 );
			}
		}

		tabs.forEach( function ( tab, i ) {
			tab.addEventListener( 'click', function () {
				show( tab );
			} );
			tab.addEventListener( 'keydown', function ( e ) {
				var step = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[ e.key ];
				var to = 'Home' === e.key ? 0 : 'End' === e.key ? tabs.length - 1 : step ? ( i + step + tabs.length ) % tabs.length : -1;
				if ( to < 0 ) {
					return;
				}
				e.preventDefault();
				show( tabs[ to ], true );
			} );
		} );
		$( '[data-vsfy-sc-pause]', box ).addEventListener( 'click', function () {
			paused = ! paused;
			box.classList.toggle( 'is-paused', paused );
			this.setAttribute( 'aria-pressed', paused ? 'true' : 'false' );
		} );
		if ( cf ) {
			placeCoverflow();
		}
		show( tabs.filter( function ( t ) {
			return 'true' === t.getAttribute( 'aria-selected' );
		} )[ 0 ] || tabs[ 0 ] );
	} )();

	function flash( el ) {
		el.classList.remove( 'is-flash' );
		void el.offsetWidth; // forces a reflow so a repeated click restarts the animation
		el.classList.add( 'is-flash' );
		setTimeout( function () {
			el.classList.remove( 'is-flash' );
		}, 1600 );
	}
	document.addEventListener( 'click', function ( e ) {
		var jump = e.target.closest( '[data-vsfy-jump]' );
		var hit = e.target.closest( '[data-vsfy-click]' );
		if ( jump ) {
			var target = $( jump.getAttribute( 'data-vsfy-jump' ) );
			if ( target ) {
				target.scrollIntoView( { behavior: 'smooth', block: 'center' } );
				flash( target );
			}
		} else if ( hit ) {
			var control = $( hit.getAttribute( 'data-vsfy-click' ) );
			if ( control ) {
				var card = control.closest( '.vsfya-card' );
				if ( card ) {
					card.scrollIntoView( { behavior: 'smooth', block: 'center' } );
					flash( card );
				}
				control.click();
			}
		}
	} );
	( function () {
		var state = $( '#vsfya-state-consent' );
		if ( ! state ) {
			return;
		}
		document.addEventListener( 'change', function ( e ) {
			if ( ! e.target.matches( 'input[name$="[consent]"]' ) ) {
				return;
			}
			var on = 'ask' === e.target.value;
			state.classList.toggle( 'is-ok', on );
			state.classList.toggle( 'is-warn', ! on );
			$( 'span', state ).textContent = state.getAttribute( on ? 'data-yes' : 'data-no' );
		} );
	} )();

	( function () {
		var bar = $( '[data-vsfy-stickybar]' );
		var tabbar = $( '[data-vsfy-tabbar]' );
		if ( ! bar || ! tabbar || ! window.IntersectionObserver ) {
			return;
		}
		var top = parseInt( getComputedStyle( document.documentElement ).getPropertyValue( '--wp-admin--admin-bar--height' ), 10 ) || 32;
		new IntersectionObserver( function ( entries ) {
			var gone = ! entries[ 0 ].isIntersecting && entries[ 0 ].boundingClientRect.top < top;
			bar.classList.toggle( 'is-on', gone );
			bar.inert = ! gone;
		}, { rootMargin: '-' + top + 'px 0px 0px 0px' } ).observe( tabbar );
	} )();

	// Steppers outside the gallery editor, which binds its own below.
	$$( '[data-vsfy-autosave] [data-vsfy-step]' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var input = btn.parentNode.querySelector( 'input' );
			var min = +input.min || 1;
			var max = +input.max || 15;
			input.value = Math.min( max, Math.max( min, ( +input.value || min ) + +btn.getAttribute( 'data-vsfy-step' ) ) );
			input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		} );
	} );

	// Import: the file is read in the browser first to show what it contains and replaces.
	( function () {
		var box = $( '[data-vsfy-move]' );
		if ( ! box ) {
			return;
		}
		var file = $( '[data-vsfy-import-file]', box );
		var panel = $( '[data-vsfy-import]', box );
		var text = $( '[data-vsfy-import-text]', box );
		var have = JSON.parse( box.getAttribute( 'data-slugs' ) || '[]' );
		var data = '';
		function reset() {
			panel.hidden = true;
			file.value = '';
			data = '';
		}
		file.addEventListener( 'change', function () {
			var f = file.files && file.files[ 0 ];
			if ( ! f ) {
				return;
			}
			var reader = new FileReader();
			reader.onload = function () {
				var json = null;
				try {
					json = JSON.parse( reader.result );
				} catch ( e ) {
					json = null;
				}
				if ( ! json || ( 'screenroom' !== json.plugin && 'video-slider-for-youtube' !== json.plugin ) || ! json.galleries || 'object' !== typeof json.galleries ) {
					reset();
					toast( i18n.importBad, null, true );
					return;
				}
				data = reader.result;
				var slugs = Object.keys( json.galleries );
				var same = slugs.filter( function ( slug ) {
					return have.indexOf( slug ) !== -1;
				} ).length;
				text.textContent = i18n.importFound.replace( '%1$d', slugs.length ).replace( '%2$d', same );
				panel.hidden = false;
			};
			reader.readAsText( f );
		} );
		$( '[data-vsfy-import-cancel]', box ).addEventListener( 'click', reset );
		$( '[data-vsfy-import-go]', box ).addEventListener( 'click', function () {
			var go = this;
			go.disabled = true;
			var body = new URLSearchParams();
			body.append( 'data', data );
			body.append( 'design', $( '[data-vsfy-import-design]', box ).checked ? '1' : '' );
			restFetch( cfg.restUrl + 'import', {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString()
			} ).then( function ( res ) {
				return res.json().then( function ( out ) {
					if ( ! res.ok ) {
						throw new Error( ( out && out.message ) || i18n.saveError );
					}
					return out;
				} );
			} ).then( function ( out ) {
				go.disabled = false;
				reset();
				toast( i18n.importDone.replace( '%1$d', out.added ).replace( '%2$d', out.replaced ) );
			}, function ( err ) {
				go.disabled = false;
				toast( err.message, null, true );
			} );
		} );
	} )();

	// Video library
	function libPost( what, params ) {
		var body = new URLSearchParams();
		Object.keys( params ).forEach( function ( k ) {
			if ( Array.isArray( params[ k ] ) ) {
				params[ k ].forEach( function ( v ) {
					body.append( k + '[]', v );
				} );
			} else {
				body.append( k, params[ k ] );
			}
		} );
		return restFetch( cfg.restUrl + 'library/' + what, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString()
		} ).then( function ( res ) {
			return res.json().then( function ( data ) {
				if ( ! res.ok ) {
					throw new Error( ( data && data.message ) || i18n.saveError );
				}
				return data;
			} );
		} );
	}

	( function () {
		var lib = $( '[data-vsfy-lib]' );
		if ( ! lib ) {
			return;
		}
		var tiles = $$( '[data-vsfy-vid]', lib );
		var bar = $( '[data-vsfy-lib-sel]', lib );
		var q = $( '[data-vsfy-lib-q]', lib );
		var own = JSON.parse( lib.getAttribute( 'data-own' ) || '[]' );
		var show = 'all', src = '', last = null;

		function picked() {
			return tiles.filter( function ( t ) {
				return t.classList.contains( 'is-picked' );
			} );
		}
		function idsOf( list ) {
			return list.map( function ( t ) {
				return t.getAttribute( 'data-vsfy-vid' );
			} );
		}
		function matches( t, term ) {
			var used = t.getAttribute( 'data-used' ) === '1';
			return ( ! term || t.getAttribute( 'data-q' ).indexOf( term ) !== -1 )
				&& ( ! src || ( ' ' + t.getAttribute( 'data-src' ) + ' ' ).indexOf( ' ' + src + ' ' ) !== -1 )
				&& ( 'all' === show || ( 'used' === show && used ) || ( 'unused' === show && ! used ) || ( 'hidden' === show && t.classList.contains( 'is-hidden' ) ) );
		}
		function filter() {
			var term = q.value.trim().toLowerCase(), n = 0;
			tiles.forEach( function ( t ) {
				t.hidden = ! matches( t, term );
				n += t.hidden ? 0 : 1;
			} );
			$( '[data-vsfy-lib-none]', lib ).hidden = n > 0;
		}
		function count() {
			var c = { all: tiles.length, used: 0, unused: 0, hidden: 0 };
			tiles.forEach( function ( t ) {
				c[ t.getAttribute( 'data-used' ) === '1' ? 'used' : 'unused' ]++;
				c.hidden += t.classList.contains( 'is-hidden' ) ? 1 : 0;
			} );
			$$( '[data-vsfy-lib-show]', lib ).forEach( function ( chip ) {
				var key = chip.getAttribute( 'data-vsfy-lib-show' );
				chip.querySelector( 'b' ).textContent = c[ key ].toLocaleString();
				if ( 'hidden' === key ) {
					chip.hidden = ! c.hidden && 'hidden' !== show;
				}
			} );
		}
		function update() {
			var p = picked();
			bar.hidden = ! p.length;
			lib.classList.toggle( 'has-picks', p.length > 0 );
			$( '[data-vsfy-lib-n]', bar ).textContent = p.length;
			var allHidden = p.length && p.every( function ( t ) {
				return t.classList.contains( 'is-hidden' );
			} );
			$( '[data-vsfy-lib-do="hide"] span', bar ).textContent = allHidden ? i18n.libShow : i18n.libHide;
			$( '[data-vsfy-lib-do="forget"]', bar ).hidden = ! p.length || p.some( function ( t ) {
				return t.getAttribute( 'data-live' ) === '1';
			} );
		}
		function pick( t, on ) {
			t.classList.toggle( 'is-picked', on );
			$( '.vsfya-vid-pick', t ).setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		}
		function clear() {
			tiles.forEach( function ( t ) {
				pick( t, false );
			} );
			update();
		}
		function fail( err ) {
			toast( err.message || i18n.saveError, null, true );
		}
		function setHidden( list, hide, quiet ) {
			return libPost( 'hide', { ids: idsOf( list ), hide: hide ? 1 : 0 } ).then( function () {
				list.forEach( function ( t ) {
					t.classList.toggle( 'is-hidden', hide );
				} );
				count();
				filter();
				update();
				if ( ! quiet ) {
					toast( hide ? i18n.libHidden : i18n.libShown, function () {
						setHidden( list, ! hide, true );
					} );
				}
			}, fail );
		}
		function markIn( list, name, url ) {
			list.forEach( function ( t ) {
				var box = $( '[data-vsfy-vid-in]', t );
				if ( t.getAttribute( 'data-used' ) !== '1' ) {
					box.innerHTML = '';
				}
				var has = $$( 'a', box ).some( function ( a ) {
					return a.getAttribute( 'href' ) === url;
				} );
				if ( ! has ) {
					var a = document.createElement( 'a' );
					a.className = 'vsfya-chip vsfya-chip--accent';
					a.href = url;
					a.innerHTML = icon( '<rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="11" y="3" width="6" height="6" rx="1.5"/><rect x="3" y="11" width="6" height="6" rx="1.5"/><rect x="11" y="11" width="6" height="6" rx="1.5"/>' );
					a.appendChild( document.createTextNode( name ) );
					box.appendChild( a );
				}
				t.setAttribute( 'data-used', '1' );
			} );
			count();
		}
		// Only galleries with the "Own selection" source take single videos.
		function pickTo( btn, list ) {
			$$( '.vsfya-ask' ).forEach( function ( el ) {
				el.remove();
			} );
			var box = document.createElement( 'div' );
			box.className = 'vsfya-ask vsfya-pickto';
			box.setAttribute( 'role', 'dialog' );
			box.innerHTML = '<strong></strong>';
			box.querySelector( 'strong' ).textContent = i18n.libPickTo;
			box.setAttribute( 'aria-label', i18n.libPickTo );
			if ( ! own.length ) {
				var p = document.createElement( 'p' );
				p.textContent = i18n.libNoOwn;
				box.appendChild( p );
			} else {
				var wrap = document.createElement( 'div' );
				wrap.className = 'vsfya-pickto-list';
				own.forEach( function ( g ) {
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.innerHTML = '<span></span><small></small>';
					b.firstChild.textContent = g.name;
					b.lastChild.textContent = ( i18n.libCount || '%d' ).replace( '%d', g.count );
					b.addEventListener( 'click', function () {
						close();
						libPost( 'add', { ids: idsOf( list ), slug: g.slug } ).then( function ( data ) {
							g.count += data.added;
							markIn( list, data.name, data.url );
							clear();
							toast( ( data.added ? i18n.libAdded.replace( '%1$d', data.added ).replace( '%2$s', data.name ) : i18n.libNone ) + ( data.left ? ' ' + i18n.libLeft.replace( '%1$d', data.left ).replace( '%2$d', cfg.maxManual ) : '' ), null, !! data.left );
						}, fail );
					} );
					wrap.appendChild( b );
				} );
				box.appendChild( wrap );
			}
			lib.appendChild( box );
			var r = btn.getBoundingClientRect();
			box.style.top = Math.max( 12, r.top - box.offsetHeight - 10 ) + 'px';
			box.style.left = Math.max( 12, Math.min( r.left, window.innerWidth - box.offsetWidth - 12 ) ) + 'px';
			function close() {
				box.remove();
				document.removeEventListener( 'keydown', onKey );
				document.removeEventListener( 'mousedown', onOut );
			}
			function onKey( ev ) {
				if ( 'Escape' === ev.key ) {
					close();
				}
			}
			function onOut( ev ) {
				if ( ! box.contains( ev.target ) && ! btn.contains( ev.target ) ) {
					close();
				}
			}
			document.addEventListener( 'keydown', onKey );
			document.addEventListener( 'mousedown', onOut );
			var first = box.querySelector( 'button' );
			if ( first ) {
				first.focus();
			}
		}

		q.addEventListener( 'input', filter );
		lib.addEventListener( 'click', function ( e ) {
			var chip = e.target.closest( '[data-vsfy-lib-show]' );
			if ( chip ) {
				show = chip.getAttribute( 'data-vsfy-lib-show' );
				$$( '[data-vsfy-lib-show]', lib ).forEach( function ( c ) {
					c.classList.toggle( 'is-on', c === chip );
					c.setAttribute( 'aria-pressed', c === chip ? 'true' : 'false' );
				} );
				filter();
				return;
			}
			var s = e.target.closest( '[data-vsfy-lib-src]' );
			if ( s ) {
				var key = s.getAttribute( 'data-vsfy-lib-src' );
				src = src === key ? '' : key;
				$$( '[data-vsfy-lib-src]', lib ).forEach( function ( c ) {
					c.setAttribute( 'aria-pressed', c.getAttribute( 'data-vsfy-lib-src' ) === src ? 'true' : 'false' );
				} );
				filter();
				return;
			}
			var btn = e.target.closest( '.vsfya-vid-pick' );
			if ( btn ) {
				var t = btn.closest( '[data-vsfy-vid]' );
				var on = ! t.classList.contains( 'is-picked' );
				if ( e.shiftKey && last && last !== t ) {
					var shown = tiles.filter( function ( x ) {
						return ! x.hidden;
					} );
					var a = shown.indexOf( last ), b = shown.indexOf( t );
					if ( a !== -1 && b !== -1 ) {
						shown.slice( Math.min( a, b ), Math.max( a, b ) + 1 ).forEach( function ( x ) {
							pick( x, on );
						} );
					}
				} else {
					pick( t, on );
				}
				last = t;
				update();
				return;
			}
			var act = e.target.closest( '[data-vsfy-lib-do]' );
			if ( ! act ) {
				return;
			}
			var list = picked();
			switch ( act.getAttribute( 'data-vsfy-lib-do' ) ) {
				case 'gallery':
					act.disabled = true;
					libPost( 'gallery', { ids: idsOf( list ) } ).then( function ( data ) {
						window.location.href = data.url;
					}, function ( err ) {
						act.disabled = false;
						fail( err );
					} );
					break;
				case 'add':
					pickTo( act, list );
					break;
				case 'hide':
					setHidden( list, ! list.every( function ( t ) {
						return t.classList.contains( 'is-hidden' );
					} ) );
					break;
				case 'forget':
					libPost( 'forget', { ids: idsOf( list ) } ).then( function () {
						list.forEach( function ( t ) {
							t.remove();
						} );
						tiles = tiles.filter( function ( t ) {
							return list.indexOf( t ) === -1;
						} );
						count();
						filter();
						update();
						toast( i18n.libRemoved );
					}, fail );
					break;
				default:
					clear();
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && picked().length && ! $( '.vsfya-ask' ) ) {
				clear();
			}
		} );
	} )();

	// Same rule as Devenzi_Video_Feed::video_id(): lines it rejects are dropped on save, so flag them while typing.
	( function () {
		var area = document.getElementById( 'vsfy-videos' );
		var note = $( '[data-vsfy-badlinks]' );
		if ( ! area || ! note ) {
			return;
		}
		var idRe = /^[A-Za-z0-9_-]{11}$|(?:youtube(?:-nocookie)?\.com\/(?:embed\/|watch\?(?:.*&)?v=|v\/|vi\/|shorts\/|live\/)|youtu\.be\/|ytimg\.com\/vi\/)[A-Za-z0-9_-]{11}/;
		function check() {
			var bad = area.value.split( /\n/ ).map( function ( line ) {
				return line.trim();
			} ).filter( function ( line ) {
				return line && ! idRe.test( line );
			} );
			note.hidden = ! bad.length;
			note.textContent = bad.length ? ( i18n.badLinks || '%s' ).replace( '%s', bad.join( ', ' ) ) : '';
		}
		area.addEventListener( 'input', check );
		check();
	} )();

	( function () {
		var open = $( '[data-vsfy-libpick-open]' );
		if ( ! open ) {
			return;
		}
		var panel = $( '[data-vsfy-libpick]' );
		var list = $( '[data-vsfy-libpick-list]', panel );
		var q = $( '[data-vsfy-libpick-q]', panel );
		var area = document.getElementById( 'vsfy-videos' );
		var loaded = false;
		var idRe = /(?:v=|youtu\.be\/|shorts\/|embed\/|live\/)([A-Za-z0-9_-]{11})|^([A-Za-z0-9_-]{11})$/;

		function current() {
			var ids = [];
			area.value.split( /\n/ ).forEach( function ( line ) {
				var m = line.trim().match( idRe );
				if ( m ) {
					ids.push( m[ 1 ] || m[ 2 ] );
				}
			} );
			return ids;
		}
		function mark() {
			var ids = current();
			$$( 'button', list ).forEach( function ( b ) {
				b.setAttribute( 'aria-pressed', ids.indexOf( b.getAttribute( 'data-id' ) ) !== -1 ? 'true' : 'false' );
			} );
		}
		function message( text ) {
			list.innerHTML = '';
			var li = document.createElement( 'li' );
			li.className = 'vsfya-libpick-msg';
			li.textContent = text;
			list.appendChild( li );
		}
		function load() {
			loaded = true;
			message( i18n.loading || '…' );
			restFetch( cfg.restUrl + 'library', {} ).then( function ( res ) {
				return res.json();
			} ).then( function ( videos ) {
				if ( ! Array.isArray( videos ) || ! videos.length ) {
					message( i18n.libEmpty );
					return;
				}
				list.innerHTML = '';
				videos.forEach( function ( v ) {
					var li = document.createElement( 'li' );
					li.setAttribute( 'data-q', v.title.toLowerCase() );
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.setAttribute( 'data-id', v.id );
					b.setAttribute( 'data-url', v.url );
					b.title = v.title + ( v.date ? ' · ' + v.date : '' );
					b.innerHTML = '<span class="vsfya-vid-thumb">' + ( v.thumb ? '<img alt="" loading="lazy">' : '' ) + '<span class="vsfya-vid-check">' + icon( '<path d="m5 10.5 3 3 7-7"/>' ) + '</span></span><span class="vsfya-libpick-t"></span>';
					if ( v.thumb ) {
						b.querySelector( 'img' ).src = v.thumb;
					}
					b.querySelector( '.vsfya-libpick-t' ).textContent = v.title;
					li.appendChild( b );
					list.appendChild( li );
				} );
				mark();
			}, function () {
				loaded = false;
				message( i18n.error );
			} );
		}

		open.addEventListener( 'click', function () {
			panel.hidden = ! panel.hidden;
			open.setAttribute( 'aria-expanded', panel.hidden ? 'false' : 'true' );
			if ( ! panel.hidden ) {
				if ( ! loaded ) {
					load();
				} else {
					mark();
				}
				q.focus();
			}
		} );
		q.addEventListener( 'input', function () {
			var term = q.value.trim().toLowerCase();
			$$( 'li[data-q]', list ).forEach( function ( li ) {
				li.hidden = !! term && li.getAttribute( 'data-q' ).indexOf( term ) === -1;
			} );
		} );
		list.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( 'button[data-id]' );
			if ( ! b ) {
				return;
			}
			var id = b.getAttribute( 'data-id' );
			var lines = area.value.split( /\n/ ).filter( function ( line ) {
				return '' !== line.trim();
			} );
			if ( current().indexOf( id ) !== -1 ) {
				lines = lines.filter( function ( line ) {
					var m = line.trim().match( idRe );
					return ! m || ( m[ 1 ] || m[ 2 ] ) !== id;
				} );
			} else {
				lines.push( b.getAttribute( 'data-url' ) );
			}
			area.value = lines.join( '\n' );
			area.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			mark();
		} );
		area.addEventListener( 'input', function () {
			if ( loaded ) {
				mark();
			}
		} );
	} )();

	// Scale the widget to the card: whole if that keeps at least 70% of the full-width scale, otherwise full width
	// and cropped at the bottom.
	( function () {
		var minis = document.querySelectorAll( '[data-vsfy-mini]' );
		if ( ! minis.length ) {
			return;
		}
		function fit( inner ) {
			var box = inner.parentNode, w = box.clientWidth, h = box.clientHeight, iw = inner.offsetWidth, ih = inner.offsetHeight;
			if ( ! w || ! iw || ! ih ) {
				return;
			}
			var byWidth = w / iw, whole = Math.min( byWidth, h / ih ), s, x = 0, y = 0, cut = false;
			if ( whole >= byWidth * 0.7 ) {
				s = whole;
				x = ( w - iw * s ) / 2;
				y = ( h - ih * s ) / 2;
			} else {
				s = byWidth;
				cut = true;
			}
			inner.style.transform = 'translate(' + x + 'px,' + y + 'px) scale(' + s + ')';
			box.classList.toggle( 'is-cut', cut );
			inner.classList.add( 'is-fit' );
		}
		Array.prototype.forEach.call( minis, function ( inner ) {
			fit( inner );
			if ( typeof ResizeObserver === 'function' ) {
				var ro = new ResizeObserver( function () { fit( inner ); } );
				ro.observe( inner );
				ro.observe( inner.parentNode );
			}
		} );
	} )();

	var form = $( '[data-vsfy-form]' );
	if ( ! form ) {
		return;
	}

	// The original input stays in the form, hidden, and still submits the words comma-separated.
	$$( 'input[data-vsfy-tags]' ).forEach( function ( field ) {
		var box = document.createElement( 'div' );
		var typing = document.createElement( 'input' );
		box.className = 'vsfya-tags';
		typing.type = 'text';
		typing.className = 'vsfya-tags-input';
		typing.id = field.id;
		typing.placeholder = field.placeholder;
		typing.setAttribute( 'aria-describedby', field.getAttribute( 'aria-describedby' ) || '' );
		field.removeAttribute( 'id' );
		field.type = 'hidden';
		field.parentNode.insertBefore( box, field );
		box.appendChild( typing );

		function words() {
			return field.value.split( ',' ).map( function ( w ) {
				return w.trim();
			} ).filter( Boolean );
		}
		function save( list ) {
			field.value = list.join( ', ' );
			field.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			field.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			draw();
		}
		function draw() {
			$$( '.vsfya-tag', box ).forEach( function ( t ) {
				t.remove();
			} );
			words().forEach( function ( w, i ) {
				var tag = document.createElement( 'span' );
				var x = document.createElement( 'button' );
				tag.className = 'vsfya-tag';
				tag.textContent = w;
				x.type = 'button';
				x.innerHTML = icon( '<path d="m6 6 8 8M14 6l-8 8"/>' );
				x.setAttribute( 'aria-label', ( i18n.removeWord || 'Remove “%s”' ).replace( '%s', w ) );
				x.addEventListener( 'click', function () {
					var list = words();
					list.splice( i, 1 );
					save( list );
					typing.focus();
				} );
				tag.appendChild( x );
				box.insertBefore( tag, typing );
			} );
			typing.placeholder = words().length ? '' : ( field.placeholder || i18n.addWord || '' );
		}
		// Fired when the studio's undo restores an older value.
		field.addEventListener( 'vsfy-restore', draw );
		function take() {
			var add = typing.value.split( ',' ).map( function ( w ) {
				return w.trim();
			} ).filter( Boolean );
			typing.value = '';
			if ( add.length ) {
				var list = words();
				add.forEach( function ( w ) {
					if ( list.map( function ( x ) {
						return x.toLowerCase();
					} ).indexOf( w.toLowerCase() ) < 0 ) {
						list.push( w );
					}
				} );
				save( list );
			}
		}
		typing.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key || ',' === e.key ) {
				e.preventDefault();
				take();
			} else if ( 'Backspace' === e.key && '' === typing.value && words().length ) {
				var list = words();
				list.pop();
				save( list );
			}
		} );
		// Phone keyboards and pasting can insert a comma without a key event.
		typing.addEventListener( 'input', function () {
			if ( typing.value.indexOf( ',' ) > -1 ) {
				take();
			}
		} );
		typing.addEventListener( 'blur', take );
		box.addEventListener( 'click', function ( e ) {
			if ( e.target === box ) {
				typing.focus();
			}
		} );
		draw();
	} );
	var kind = form.getAttribute( 'data-vsfy-form' );
	var preview = $( '[data-vsfy-preview]' );
	var frame = $( '[data-vsfy-preview-frame]' );

	// Gallery autosave
	// A new gallery is only created once the preview has found videos, so just looking around leaves no empty
	// galleries behind.
	var stateBox = $( '[data-vsfy-state]', form );
	var dirty = false;
	var sourceOk = false;
	function showState( which ) {
		if ( ! stateBox ) {
			return;
		}
		stateBox.className = 'vsfya-state is-' + which;
		stateBox.querySelector( 'span' ).textContent = {
			saved: i18n.stateSaved,
			dirty: i18n.stateDirty,
			saving: i18n.stateSaving,
			fresh: i18n.stateNew,
			error: i18n.stateError
		}[ which ] || '';
	}
	var markDirty = function () {};
	if ( 'gallery' === kind ) {
		var saving = false;
		var again = false;
		var autoTimer = 0;
		var lastNotice = '';
		var saveGallery = function ( leaving ) {
			clearTimeout( autoTimer );
			autoTimer = 0;
			if ( ! cfg.restUrl ) {
				return;
			}
			var slug = form.getAttribute( 'data-slug' );
			if ( ! slug && ! sourceOk ) {
				showState( 'fresh' );
				// Nothing to save, but listeners such as the studio's "Done" still wait for this event.
				form.dispatchEvent( new CustomEvent( 'vsfy-saved', { detail: { fresh: true } } ) );
				return;
			}
			// Waits for the choice between two versions, or whether to bring a deleted gallery back.
			if ( asking ) {
				return;
			}
			if ( saving ) {
				again = true;
				return;
			}
			saving = true;
			showState( 'saving' );
			var sent = formState();
			send( 'galleries' + ( slug ? '/' + slug : '' ), 'POST', form, leaving === true ).then( function ( res ) {
				if ( ! slug ) {
					adopt( res );
				}
				setRev( res.rev );
				// If the form changed during the request, it stays dirty; the next save is already scheduled.
				if ( formState() === sent ) {
					dirty = false;
					form.removeAttribute( 'data-dirty' );
					showState( 'saved' );
				} else {
					showState( 'dirty' );
				}
				form.dispatchEvent( new CustomEvent( 'vsfy-saved', { detail: { slug: res.slug, dirty: dirty } } ) );
				if ( 'unresolved' === res.notice && res.message !== lastNotice && ! handleHintShown() ) {
					toast( res.message, null, true );
				}
				lastNotice = 'unresolved' === res.notice ? res.message : '';
			} ).catch( function ( err ) {
				showState( 'error' );
				form.dispatchEvent( new CustomEvent( 'vsfy-save-failed' ) );
				if ( 'devenzi_video_conflict' === err.code || 'devenzi_video_gone' === err.code ) {
					again = false;
					askVersion( err );
					return;
				}
				toast( err.message, null, true );
			} ).then( function () {
				saving = false;
				if ( again ) {
					again = false;
					saveGallery();
				}
			} );
		};
		// Without the slug and version, which a save itself changes.
		var formState = function () {
			var p = new URLSearchParams( new FormData( form ) );
			p.delete( 'slug' );
			p.delete( 'rev' );
			return p.toString();
		};
		var asking = false;
		var setRev = function ( rev ) {
			var field = $( 'input[name=rev]', form );
			if ( field && 'string' === typeof rev ) {
				field.value = rev;
			}
		};
		// Saved elsewhere in the meantime: load that version (changes here since are dropped) or keep this one
		// (the other changes are replaced). Deleted elsewhere: bring it back, or leave it deleted.
		var askVersion = function ( err ) {
			asking = true;
			$$( '.vsfya-ask' ).forEach( function ( el ) {
				el.remove();
			} );
			var gone = 'devenzi_video_gone' === err.code;
			var box = document.createElement( 'div' );
			box.className = 'vsfya-ask vsfya-ask--version';
			box.setAttribute( 'role', 'alertdialog' );
			box.innerHTML = '<strong></strong><p></p><div class="vsfya-ask-btns"><button type="button" class="vsfya-btn" data-no></button><button type="button" class="vsfya-btn vsfya-btn--primary" data-yes></button></div>';
			box.querySelector( 'strong' ).textContent = err.message;
			box.querySelector( 'p' ).textContent = gone ? ( err.data.trashed ? i18n.goneText : i18n.goneForGood ) : i18n.conflictText;
			box.querySelector( '[data-no]' ).textContent = gone ? i18n.leaveDeleted : i18n.loadNewer;
			box.querySelector( '[data-yes]' ).textContent = gone ? i18n.bringBack : i18n.keepMine;
			if ( gone && ! err.data.trashed ) {
				box.querySelector( '[data-yes]' ).remove();
			}
			box.setAttribute( 'aria-label', err.message );
			document.body.appendChild( box );
			var r = ( stateBox || form ).getBoundingClientRect();
			box.style.top = Math.min( r.bottom + 8, window.innerHeight - box.offsetHeight - 12 ) + 'px';
			box.style.left = Math.max( 12, Math.min( r.left, window.innerWidth - box.offsetWidth - 12 ) ) + 'px';
			box.querySelector( gone && ! err.data.trashed ? '[data-no]' : '[data-yes]' ).focus();
			box.querySelector( '[data-no]' ).addEventListener( 'click', function () {
				dirty = false;
				form.removeAttribute( 'data-dirty' );
				if ( gone && window.parent !== window ) {
					form.dispatchEvent( new CustomEvent( 'vsfy-leave' ) );
				} else if ( gone ) {
					location.href = cfg.listUrl;
				} else {
					location.reload();
				}
			} );
			var yes = box.querySelector( '[data-yes]' );
			if ( yes ) {
				yes.addEventListener( 'click', function () {
					yes.disabled = true;
					var go = gone ? send( 'galleries/' + form.getAttribute( 'data-slug' ) + '/restore', 'POST' ).then( function ( res ) {
						// Its slug was taken in the meantime: it came back under a new one.
						if ( res.restored !== form.getAttribute( 'data-slug' ) ) {
							form.setAttribute( 'data-slug', res.restored );
							$( 'input[name=slug]', form ).value = res.restored;
							history.replaceState( null, '', res.url + ( /[?&]embed=1/.test( window.location.search ) ? '&embed=1' : '' ) );
						}
						return res.rev;
					} ) : Promise.resolve( err.data.rev );
					go.then( function ( rev ) {
						setRev( rev );
						asking = false;
						box.remove();
						saveGallery();
					} ).catch( function ( e2 ) {
						yes.disabled = false;
						toast( e2.message, null, true );
					} );
				} );
			}
		};
		// Turns the new-gallery page into the saved gallery's page without a reload.
		var adopt = function ( res ) {
			form.setAttribute( 'data-slug', res.slug );
			var hidden = $( 'input[name=slug]', form );
			if ( hidden ) {
				hidden.value = res.slug;
			}
			// Keep embed=1 inside the block editor overlay.
			history.replaceState( null, '', res.url + ( /[?&]embed=1/.test( window.location.search ) ? '&embed=1' : '' ) );
			fetch( res.url, { credentials: 'same-origin' } ).then( function ( r ) {
				return r.text();
			} ).then( function ( html ) {
				var fresh = new DOMParser().parseFromString( html, 'text/html' ).querySelector( '[data-vsfy-embed]' );
				var here = $( '[data-vsfy-embed]', form );
				if ( fresh && here ) {
					here.innerHTML = fresh.innerHTML;
				}
			} );
		};
		markDirty = function ( ms ) {
			dirty = true;
			form.setAttribute( 'data-dirty', '1' );
			showState( form.getAttribute( 'data-slug' ) || sourceOk ? 'dirty' : 'fresh' );
			clearTimeout( autoTimer );
			autoTimer = setTimeout( saveGallery, ms || 400 );
		};
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			saveGallery();
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( ( e.ctrlKey || e.metaKey ) && 's' === e.key.toLowerCase() ) {
				e.preventDefault();
				saveGallery();
			}
		} );
		window.addEventListener( 'pagehide', function () {
			if ( autoTimer ) {
				saveGallery( true );
			}
		} );
	}
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( dirty ) {
			e.preventDefault();
			e.returnValue = i18n.leave || '';
		}
	} );

	function updatePanels() {
		var checked = $( '[data-vsfy-source]:checked', form );
		if ( ! checked ) {
			return;
		}
		$$( '[data-vsfy-panel]', form ).forEach( function ( el ) {
			el.hidden = ( ' ' + el.getAttribute( 'data-vsfy-panel' ) + ' ' ).indexOf( ' ' + checked.value + ' ' ) === -1;
		} );
	}
	updatePanels();

	var handleHint = $( '[data-vsfy-handle-hint]', form );
	function isHandle( value ) {
		value = String( value || '' ).trim();
		return value !== '' && ! /UC[A-Za-z0-9_-]{22}/.test( value ) && ( value.indexOf( '@' ) !== -1 || /youtube\.com\/c\//i.test( value ) );
	}
	function handleHintShown() {
		return !! handleHint && ! handleHint.hidden;
	}
	if ( handleHint ) {
		var channelField = $( '#vsfy-channel', form );
		if ( channelField ) {
			channelField.addEventListener( 'input', function () {
				handleHint.hidden = ! isHandle( channelField.value );
			} );
		}
		$$( '[data-vsfy-use-source]', handleHint ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var radio = $( '[data-vsfy-source][value="' + btn.getAttribute( 'data-vsfy-use-source' ) + '"]', form );
				if ( radio ) {
					radio.checked = true;
					radio.dispatchEvent( new Event( 'change', { bubbles: true } ) );
					var field = $( '[data-vsfy-panel="' + radio.value + '"] .vsfya-input', form );
					if ( field ) {
						field.focus();
					}
				}
			} );
		} );
	}

	$$( '[data-vsfy-step]', form ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var input = btn.parentNode.querySelector( 'input' );
			var min = +input.min || 1;
			var max = +input.max || 15;
			input.value = Math.min( max, Math.max( min, ( +input.value || min ) + +btn.getAttribute( 'data-vsfy-step' ) ) );
			input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		} );
	} );

	function collect( prefix ) {
		var out = {};
		new FormData( form ).forEach( function ( value, name ) {
			// e.g. gallery[quotes][VIDEO-ID][name] (testimonials)
			var deep = name.match( /^([a-z_]+)\[([a-z_]+)\]\[([A-Za-z0-9_-]+)\]\[([a-z_]+)\]$/ );
			if ( deep && deep[ 1 ] === prefix ) {
				out[ deep[ 2 ] ] = out[ deep[ 2 ] ] || {};
				out[ deep[ 2 ] ][ deep[ 3 ] ] = out[ deep[ 2 ] ][ deep[ 3 ] ] || {};
				out[ deep[ 2 ] ][ deep[ 3 ] ][ deep[ 4 ] ] = value;
				return;
			}
			// e.g. gallery[look][accent] (a gallery's own style)
			var sub = name.match( /^([a-z_]+)\[([a-z_]+)\]\[([a-z_]+)\]$/ );
			if ( sub && sub[ 1 ] === prefix ) {
				out[ sub[ 2 ] ] = out[ sub[ 2 ] ] || {};
				out[ sub[ 2 ] ][ sub[ 3 ] ] = value;
				return;
			}
			var m = name.match( /^([a-z_]+)\[([a-z_]+)\](\[\])?$/ );
			if ( ! m || m[ 1 ] !== prefix ) {
				return;
			}
			if ( m[ 3 ] ) {
				( out[ m[ 2 ] ] = out[ m[ 2 ] ] || [] ).push( value );
			} else {
				out[ m[ 2 ] ] = value;
			}
		} );
		return out;
	}

	// Live preview
	var timer = 0;
	var controller = null;
	var previewLayout = '';
	var changed = '';

	// Hover-only effects play once on the first video, so the change is visible without the mouse.
	function showChange() {
		if ( ! changed ) {
			return;
		}
		frame.classList.remove( 'is-updated' );
		void frame.offsetWidth;
		frame.classList.add( 'is-updated' );
		if ( /\[(hover|play_style|play_shape|play_icon|shadow|preset)]$/.test( changed ) ) {
			var card = $( '.vsfy-card, .vsfy-stage', preview );
			if ( card ) {
				setTimeout( function () {
					card.classList.add( 'is-demo' );
				}, 150 );
				setTimeout( function () {
					card.classList.remove( 'is-demo' );
				}, 1600 );
			}
		}
		changed = '';
	}

	function message( text, kind ) {
		kind = kind || 'info';
		var box = document.createElement( 'div' );
		box.className = 'vsfya-empty is-' + kind;
		box.innerHTML = '<div class="vsfya-empty-ghost" aria-hidden="true"><i></i><i></i><i></i></div>';
		if ( 'loading' === kind ) {
			box.insertAdjacentHTML( 'beforeend', '<span class="screen-reader-text"></span>' );
			box.lastChild.textContent = text;
		} else {
			var note = document.createElement( 'div' );
			note.className = 'vsfya-empty-note';
			note.innerHTML = '<span class="vsfya-empty-ic">' + icon( 'warn' === kind ? '<circle cx="10" cy="10" r="8"/><path d="M10 6v5M10 14v.1"/>' : '<circle cx="10" cy="10" r="8"/><path d="M10 9v5M10 6v.1"/>' ) + '</span><div><strong></strong><span class="vsfya-empty-text"></span></div>';
			note.querySelector( 'strong' ).textContent = 'warn' === kind ? ( i18n.warnTitle || '' ) : ( i18n.previewTitle || '' );
			note.querySelector( '.vsfya-empty-text' ).textContent = text;
			box.appendChild( note );
		}
		preview.innerHTML = '';
		preview.appendChild( box );
	}

	function showSource( source ) {
		// A new gallery may be created now that its source returned videos.
		if ( source && source.ok && ! sourceOk ) {
			sourceOk = true;
			if ( ! form.getAttribute( 'data-slug' ) ) {
				markDirty( 200 );
			}
		}
		var box = $( '[data-vsfy-found]', form );
		if ( ! box ) {
			return;
		}
		var checked = $( '[data-vsfy-source]:checked', form );
		if ( ! source || ( checked && checked.value === 'manual' ) ) {
			box.hidden = true;
			return;
		}
		box.hidden = false;
		box.classList.toggle( 'is-warn', ! source.ok );
		if ( ! source.ok ) {
			// A channel @handle already gets its steps in the field hint.
			box.hidden = ! source.error || ( handleHintShown() && checked && checked.value === 'channel' );
			box.innerHTML = icon( '<circle cx="10" cy="10" r="8"/><path d="M10 6v5M10 14v.1"/>' ) + '<span></span>';
			box.querySelector( 'span' ).textContent = source.error || '';
			return;
		}
		box.innerHTML = icon( '<path d="m5 10.5 3 3 7-7" stroke-width="2.2"/>' ) + '<div><strong></strong><span></span></div>';
		box.querySelector( 'strong' ).textContent = ( i18n.found || 'Found: %s' ).replace( '%s', source.label || '–' );
		box.querySelector( 'span' ).textContent = ( i18n.available || '%d videos' ).replace( '%d', source.count );
	}

	function showHideList( source ) {
		var list = $( '[data-vsfy-hidden]', form );
		if ( ! list || ! source || ! source.items || ! source.items.length ) {
			return;
		}
		var hidden = collect( 'devenzi_video_gallery' ).hidden || [];
		list.innerHTML = '';
		source.items.forEach( function ( item ) {
			var label = document.createElement( 'label' );
			label.className = 'vsfya-hide-item';
			var input = document.createElement( 'input' );
			input.type = 'checkbox';
			input.name = 'devenzi_video_gallery[hidden][]';
			input.value = item.id;
			input.checked = hidden.indexOf( item.id ) !== -1;
			var img = document.createElement( 'img' );
			img.src = item.thumb;
			img.alt = '';
			img.loading = 'lazy';
			var badge = document.createElement( 'b' );
			var title = document.createElement( 'span' );
			title.textContent = item.title;
			var setBadge = function () {
				badge.textContent = input.checked ? ( i18n.hidden || 'Hidden' ) : ( i18n.hide || 'Hide' );
			};
			setBadge();
			input.addEventListener( 'change', setBadge );
			label.appendChild( input );
			label.appendChild( img );
			label.appendChild( badge );
			label.appendChild( title );
			list.appendChild( label );
		} );
	}

	function refreshPreview() {
		if ( ! preview ) {
			return;
		}
		var body = {};
		if ( kind === 'gallery' ) {
			body.slug = form.getAttribute( 'data-slug' ) || '';
			body.gallery = collect( 'devenzi_video_gallery' );
			// Unchecked checkboxes are not submitted.
			$$( 'input[type=checkbox][name^="devenzi_video_gallery["]', form ).forEach( function ( box ) {
				var m = box.name.match( /^devenzi_video_gallery\[([a-z_]+)\]$/ );
				if ( m && ! ( m[ 1 ] in body.gallery ) ) {
					body.gallery[ m[ 1 ] ] = '';
				}
			} );
		} else {
			body.appearance = collect( 'devenzi_video_appearance' );
			if ( previewLayout ) {
				body.layout = previewLayout;
			}
		}

		if ( controller ) {
			controller.abort();
		}
		controller = typeof AbortController === 'function' ? new AbortController() : null;
		preview.classList.add( 'is-loading' );
		if ( ! preview.children.length ) {
			message( i18n.loading, 'loading' );
		}

		restFetch( cfg.previewUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify( body ),
			signal: controller ? controller.signal : undefined
		} ).then( function ( res ) {
			return res.json();
		} ).then( function ( res ) {
			if ( res && res.html ) {
				preview.innerHTML = res.html;
				if ( window.DevenziVideo ) {
					window.DevenziVideo.init( preview );
				}
				showChange();
			} else {
				message( ( res && res.message ) || i18n.error, res && res.message ? res.notice || 'info' : 'warn' );
			}
			if ( kind === 'gallery' ) {
				showSource( res && res.source );
				showHideList( res && res.source );
			}
			preview.classList.remove( 'is-loading' );
		} ).catch( function ( err ) {
			if ( ! err || err.name !== 'AbortError' ) {
				message( i18n.error, 'warn' );
				preview.classList.remove( 'is-loading' );
			}
		} );
	}

	function schedule( delay ) {
		clearTimeout( timer );
		timer = setTimeout( refreshPreview, delay );
	}

	form.addEventListener( 'input', function ( e ) {
		var t = e.target;
		markDirty( t.matches( 'input[type=text], input[type=url], textarea' ) ? 1000 : 400 );
		changed = t.name || '';
		if ( t.matches( 'input[type=text], input[type=url], input[type=number], textarea' ) ) {
			schedule( 700 );
		} else if ( t.matches( 'input[type=range], input[type=color]' ) ) {
			schedule( 250 );
		}
	} );
	form.addEventListener( 'change', function ( e ) {
		markDirty( 400 );
		changed = e.target.name || '';
		if ( e.target.matches( '[data-vsfy-source]' ) ) {
			updatePanels();
		}
		if ( e.target.matches( 'select, input[type=radio], input[type=checkbox], input[type=number]' ) ) {
			schedule( 150 );
		}
	} );

	function pressOne( buttons, active ) {
		buttons.forEach( function ( b ) {
			b.classList.toggle( 'is-active', b === active );
			b.setAttribute( 'aria-pressed', b === active ? 'true' : 'false' );
		} );
	}
	var previewToggle = $( '[data-vsfy-preview-toggle]' );
	if ( previewToggle ) {
		previewToggle.addEventListener( 'click', function () {
			var box = previewToggle.closest( '.vsfya-preview' );
			var collapsed = box.classList.toggle( 'is-collapsed' );
			previewToggle.setAttribute( 'aria-expanded', collapsed ? 'false' : 'true' );
		} );
	}
	var deviceButtons = $$( '[data-vsfy-device]' );
	deviceButtons.forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			pressOne( deviceButtons, btn );
			frame.style.maxWidth = btn.getAttribute( 'data-vsfy-device' );
		} );
	} );
	var layoutButtons = $$( '[data-vsfy-preview-layout]' );
	layoutButtons.forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			pressOne( layoutButtons, btn );
			previewLayout = btn.getAttribute( 'data-vsfy-preview-layout' );
			refreshPreview();
		} );
	} );
	if ( layoutButtons.length ) {
		previewLayout = 'slider';
	}
	var bgButtons = $$( '[data-vsfy-preview-bg]' );
	bgButtons.forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			pressOne( bgButtons, btn );
			frame.classList.toggle( 'is-dark', btn.getAttribute( 'data-vsfy-preview-bg' ) === 'dark' );
		} );
	} );

	// Design fields (the Design tab, and a gallery's own style in the studio)
	var accent = $( '[data-vsfy-accent]', form );
	if ( accent ) {
		// devenzi_video_appearance or devenzi_video_gallery[look]
		var lookPrefix = accent.name.replace( /\[accent\]$/, '' );
		var hex = $( '[data-vsfy-hex]', form );
		var custom = $( '[data-vsfy-preset-custom]', form );
		var swatches = $$( '[data-vsfy-swatch]', form );
		var applying = false;

		var syncSwatches = function () {
			var value = accent.value.toLowerCase();
			var known = false;
			swatches.forEach( function ( s ) {
				var on = s.getAttribute( 'data-vsfy-swatch' ) === value;
				s.classList.toggle( 'is-active', on );
				known = known || on;
			} );
			accent.parentNode.classList.toggle( 'is-active', ! known );
			hex.textContent = value;
		};

		var setField = function ( name, value ) {
			var fields = $$( '[name="' + lookPrefix + '[' + name + ']"]', form );
			fields.forEach( function ( f ) {
				if ( f.type === 'radio' ) {
					f.checked = f.value === String( value );
				} else if ( f.type === 'checkbox' ) {
					f.checked = !! +value;
				} else {
					f.value = value;
					var out = $( '[data-vsfy-output="' + f.id + '"]', form );
					if ( out ) {
						out.textContent = value;
					}
				}
			} );
		};

		swatches.forEach( function ( s ) {
			s.addEventListener( 'click', function () {
				accent.value = s.getAttribute( 'data-vsfy-swatch' );
				syncSwatches();
				accent.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				accent.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				schedule( 50 );
				form.dispatchEvent( new Event( 'vsfy-change' ) );
			} );
		} );
		accent.addEventListener( 'input', syncSwatches );

		$$( '[data-vsfy-preset]', form ).forEach( function ( radio ) {
			radio.addEventListener( 'change', function () {
				if ( form.vsfyRestoring ) {
					return;
				}
				var values = ( cfg.presets || {} )[ radio.value ] || {};
				applying = true;
				Object.keys( values ).forEach( function ( k ) {
					setField( k, values[ k ] );
				} );
				applying = false;
			} );
		} );

		// Any manual change turns the preset into "custom".
		form.addEventListener( 'change', function ( e ) {
			if ( applying || form.vsfyRestoring || e.target.matches( '[data-vsfy-preset], [data-vsfy-accent]' ) ) {
				return;
			}
			if ( /\[(radius|play_style|hover|shadow|caption)\]/.test( e.target.name || '' ) ) {
				custom.checked = true;
			}
		} );

		var reset = $( '[data-vsfy-reset]' );
		if ( reset ) {
			reset.addEventListener( 'click', function () {
				var defaults = JSON.parse( form.getAttribute( 'data-defaults' ) || '{}' );
				applying = true;
				Object.keys( defaults ).forEach( function ( k ) {
					setField( k, defaults[ k ] );
				} );
				applying = false;
				syncSwatches();
				refreshPreview();
				form.dispatchEvent( new Event( 'vsfy-change' ) );
			} );
		}
		form.addEventListener( 'vsfy-filled', function () {
			syncSwatches();
			$$( 'input[type=range]', form ).forEach( function ( r ) {
				var out = $( '[data-vsfy-output="' + r.id + '"]', form );
				if ( out ) {
					out.textContent = r.value;
				}
			} );
			refreshPreview();
		} );

		$$( 'input[type=range]', form ).forEach( function ( r ) {
			r.addEventListener( 'input', function () {
				var out = $( '[data-vsfy-output="' + r.id + '"]', form );
				if ( out ) {
					out.textContent = r.value;
				}
			} );
		} );

		syncSwatches();
	}

	refreshPreview();
} )();
