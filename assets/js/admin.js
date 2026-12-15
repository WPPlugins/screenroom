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
				// Where what was copied goes, e.g. the shortcode in the studio's top bar. A button without a visible
				// label (the shortcode line of a gallery card) says "Copied!" the same way.
				if ( btn.getAttribute( 'data-vsfy-copy-note' ) ) {
					toast( btn.getAttribute( 'data-vsfy-copy-note' ) );
				} else if ( label && label.classList.contains( 'screen-reader-text' ) ) {
					toast( i18n.copied || 'Copied!' );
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
	// The note about the newly sorted design panel (studio, once per site after the update): "Got it" puts it away.
	document.addEventListener( 'click', function ( e ) {
		var ok = e.target.closest && e.target.closest( '[data-vsfy-panel-note-ok]' );
		if ( ! ok ) {
			return;
		}
		var note = ok.closest( '[data-vsfy-panel-note]' );
		if ( note ) {
			note.parentNode.removeChild( note );
		}
		restFetch( cfg.restUrl + 'settings/prefs', {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: 'devenzi_video_prefs[panel_note]=0'
		} ).catch( function () {} );
	} );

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

	// After deleting or bringing back a gallery on the list: the count in the head and "Recently deleted" follow at once.
	function freshenList() {
		if ( ! $( '[data-vsfy-trash-slot]' ) ) {
			return;
		}
		fetch( location.href, { credentials: 'same-origin' } ).then( function ( r ) {
			return r.text();
		} ).then( function ( html ) {
			var doc = new DOMParser().parseFromString( html, 'text/html' );
			[ '[data-vsfy-trash-slot]', '.vsfya-tabhead-state' ].forEach( function ( sel ) {
				var now = $( sel );
				var fresh = doc.querySelector( sel );
				if ( now && fresh ) {
					now.innerHTML = fresh.innerHTML;
					now.className = fresh.className;
				}
			} );
		} );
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
			freshenList();
			toast( i18n.deleted, function () {
				send( 'galleries/' + slug + '/restore', 'POST' ).then( function () {
					if ( parent ) {
						parent.insertBefore( card, next );
					}
					freshenList();
				} ).catch( function ( err ) {
					toast( err.message, null, true );
				} );
			} );
		} ).catch( function ( err ) {
			toast( err.message, null, true );
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest && e.target.closest( '[data-vsfy-restore]' );
		if ( b ) {
			b.disabled = true;
			send( 'galleries/' + b.getAttribute( 'data-vsfy-restore' ) + '/restore', 'POST' ).then( function () {
				location.reload();
			} ).catch( function ( err ) {
				b.disabled = false;
				toast( err.message, null, true );
			} );
		}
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

	// The video window at the top of the overview: it looks, blinks now and then (sometimes twice, never in a beat) and answers
	// the review buttons in its bubble. Without JavaScript the buttons are admin-post links; here they save over REST.
	( function () {
		var card = $( '[data-vsfy-buddy]' );
		if ( ! card ) {
			return;
		}
		var face = $( '.vsfya-buddy-face', card );
		var eyes = $( '.vsfya-buddy-eyes', card );
		var bubble = $( '.vsfya-buddy-bubble', card );
		var still = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var MOUTH = { calm: 'M29.75 28.5q6.25 1.5 12.5 0', smile: 'M29.1 28.5q6.9 3.75 13.8 0', big: 'M28.5 28.5q7.5 5 15 0', glad: 'M29.75 28.5q6.25 2.5 12.5 0' };
		function blink() {
			eyes.classList.add( 'is-shut' );
			setTimeout( function () {
				eyes.classList.remove( 'is-shut' );
			}, 120 );
		}
		function next( wait ) {
			setTimeout( function () {
				if ( ! card.isConnected ) {
					return;
				}
				blink();
				if ( Math.random() < 0.25 ) {
					setTimeout( blink, 260 );
				}
				next( 2200 + Math.random() * 4800 );
			}, wait );
		}
		if ( ! still && face ) {
			next( 900 );
		}
		function say( text, mouth ) {
			bubble.textContent = text;
			$( '.vsfya-buddy-mouth', card ).setAttribute( 'd', MOUTH[ mouth ] );
			if ( ! still ) {
				face.classList.remove( 'is-hop' );
				bubble.classList.remove( 'is-new' );
				void face.offsetWidth;
				face.classList.add( 'is-hop' );
				bubble.classList.add( 'is-new' );
			}
		}
		// Hovering the figure (it is the "Rate Screenroom" link) makes it smile; leaving brings back the mouth it had.
		var me = $( '.vsfya-buddy-me', card );
		var mouthEl = $( '.vsfya-buddy-mouth', card );
		if ( me && mouthEl ) {
			var before = '';
			var glad = function () {
				if ( ! before ) { // mouseenter and focus can both come: keep the first mouth
					before = mouthEl.getAttribute( 'd' );
				}
				mouthEl.setAttribute( 'd', MOUTH.glad );
			};
			var back = function () {
				if ( before ) {
					mouthEl.setAttribute( 'd', before );
					before = '';
				}
			};
			me.addEventListener( 'mouseenter', glad );
			me.addEventListener( 'mouseleave', back );
			me.addEventListener( 'focus', glad );
			me.addEventListener( 'blur', back );
		}
		// "Show me": scroll to "Needs attention" and light it up, the entry the figure spoke about a little longer.
		card.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '[data-vsfy-buddy-show]' );
			var box = document.getElementById( 'vsfya-attention' );
			if ( ! btn || ! box ) {
				return;
			}
			e.preventDefault();
			var item = box.querySelector( '[data-vsfy-attn="' + btn.getAttribute( 'data-vsfy-buddy-show' ) + '"]' );
			box.scrollIntoView( { behavior: still ? 'auto' : 'smooth', block: 'start' } );
			box.classList.add( 'is-lit' );
			if ( item ) {
				item.classList.add( 'is-lit' );
			}
			setTimeout( function () {
				box.classList.remove( 'is-lit' );
			}, 2200 );
			setTimeout( function () {
				if ( item ) {
					item.classList.remove( 'is-lit' );
				}
			}, 4000 );
		} );
		if ( ! card.hasAttribute( 'data-vsfy-review-card' ) || ! cfg.restUrl ) {
			return;
		}
		var actions = $( '.vsfya-buddy-actions', card );
		var rate = $( '[data-vsfy-review="rate"]', card );
		if ( rate ) {
			rate.href = rate.getAttribute( 'data-vsfy-review-url' );
		}
		var answer = {
			rate: [ i18n.buddyRate, 'big' ],
			later: [ i18n.buddyLater, 'smile' ],
			done: [ i18n.buddyDone, 'big' ]
		};
		function answered( choice ) {
			actions.classList.add( 'is-gone' );
			say( answer[ choice ][ 0 ], answer[ choice ][ 1 ] );
			// After a while the bubble goes back to what the galleries do.
			setTimeout( function () {
				bubble.textContent = card.getAttribute( 'data-vsfy-buddy-calm' );
				$( '.vsfya-buddy-mouth', card ).setAttribute( 'd', MOUTH.calm );
			}, 6000 );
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
				answered( choice ); // the link opens WordPress.org in a new tab itself
				return;
			}
			e.preventDefault();
			saved.then( function ( res ) {
				if ( ! res.ok ) {
					throw new Error();
				}
				answered( choice );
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
	// A classic options.php form that saves on change, without reloading the page.
	$$( '[data-vsfy-submit-on-change]' ).forEach( function ( f ) {
		$$( '[data-vsfy-nojs]', f ).forEach( function ( b ) {
			b.hidden = true;
		} );
		f.addEventListener( 'change', function () {
			// getAttribute: settings_fields() adds a field named "action", which f.action would return.
			fetch( f.getAttribute( 'action' ), { method: 'POST', body: new FormData( f ), credentials: 'same-origin' } ).then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( r.statusText );
				}
				toast( i18n.savedShort );
			} ).catch( function ( err ) {
				toast( err.message, null, true );
			} );
		} );
	} );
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
		// The guides are searched too; the topic buttons only sort the questions.
		$$( '[data-vsfy-guide]' ).forEach( function ( g ) {
			var hit = ! q || g.textContent.toLowerCase().indexOf( q ) !== -1;
			g.hidden = ! hit;
			if ( hit && q ) {
				shown++;
			}
		} );
		var guides = $( '#vsfya-guides' );
		if ( guides ) {
			guides.hidden = !! q && ! $$( '[data-vsfy-guide]:not([hidden])' ).length;
		}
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

	// Guides: one open at a time; a link to #vsfya-guide-… (from the studio) opens that one.
	var guideList = $$( '[data-vsfy-guide]' );
	guideList.forEach( function ( g ) {
		g.addEventListener( 'toggle', function () {
			if ( g.open ) {
				guideList.forEach( function ( o ) {
					if ( o !== g ) {
						o.open = false;
					}
				} );
			}
		} );
	} );
	var openGuide = function () {
		var g = /^#vsfya-guide-[a-z0-9-]+$/.test( location.hash ) ? $( location.hash ) : null;
		if ( g && g.matches( '[data-vsfy-guide]' ) ) {
			g.open = true;
			g.scrollIntoView( { block: 'center' } );
		}
	};
	openGuide();
	window.addEventListener( 'hashchange', openGuide );
	$$( '.vsfya-guide a[href="#vsfya-status"]' ).forEach( function ( a ) {
		a.addEventListener( 'click', function ( e ) {
			var status = $( '#vsfya-status' );
			if ( status ) {
				e.preventDefault();
				status.scrollIntoView( { behavior: 'smooth', block: 'start' } );
				status.classList.remove( 'is-pointed' );
				void status.offsetWidth;
				status.classList.add( 'is-pointed' );
			}
		} );
	} );


	// What appears unfolds, what goes folds away: parts of the settings that a switch, a source or a choice brings in
	// grow open and fade in, so the eye sees where something came in; parts that go close up instead of vanishing.
	// Watched are the parts that come and go; only the outermost of several at once moves. Details (questions,
	// guides, steps) open the same way.
	( function () {
		var area = document.querySelector( '.vsfy-admin' );
		if ( ! area || ! area.animate || ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) ) {
			return;
		}
		var PARTS = '[data-vsfy-panel], [data-vsfy-show-if], .vsfya-subcfg, [data-vsfy-handle-hint], [data-vsfy-ratio-note], [data-vsfy-found], .vsfs-sect, .vsfya-mine, [data-vsfy-ink-mine], [data-vsfy-faq-empty], .vsfya-start-msg';
		var seen = new WeakMap();
		function visible( el ) {
			return el.getClientRects().length > 0;
		}
		function unfold( el ) {
			var cs = getComputedStyle( el );
			var to = { height: el.offsetHeight + 'px', opacity: 1, marginTop: cs.marginTop, marginBottom: cs.marginBottom, paddingTop: cs.paddingTop, paddingBottom: cs.paddingBottom };
			var from = { height: '0px', opacity: 0, marginTop: '0px', marginBottom: '0px', paddingTop: '0px', paddingBottom: '0px' };
			var overflow = el.style.overflow;
			el.style.overflow = 'hidden';
			el.animate( [ from, to ], { duration: 280, easing: 'cubic-bezier(.2, .7, .2, 1)' } ).onfinish = function () {
				el.style.overflow = overflow;
			};
		}
		// The part is already hidden when this runs, so a look-alike copy takes its place and closes: no names, IDs
		// or data hooks (nothing of it is saved or found by the scripts), not clickable, taken out when done.
		function fold( el, display ) {
			var copy = el.cloneNode( true );
			[ copy ].concat( Array.prototype.slice.call( copy.querySelectorAll( '*' ) ) ).forEach( function ( n ) {
				Array.prototype.slice.call( n.attributes ).forEach( function ( at ) {
					if ( /^(name|id|for|hidden|data-vsfy.*)$/.test( at.name ) ) {
						n.removeAttribute( at.name );
					}
				} );
			} );
			copy.classList.add( 'vsfya-folding' );
			copy.inert = true;
			copy.setAttribute( 'aria-hidden', 'true' );
			copy.style.setProperty( 'display', display, 'important' );
			copy.style.pointerEvents = 'none';
			copy.style.overflow = 'hidden';
			el.parentNode.insertBefore( copy, el );
			var cs = getComputedStyle( copy );
			var from = { height: copy.offsetHeight + 'px', opacity: 1, marginTop: cs.marginTop, marginBottom: cs.marginBottom, paddingTop: cs.paddingTop, paddingBottom: cs.paddingBottom };
			var to = { height: '0px', opacity: 0, marginTop: '0px', marginBottom: '0px', paddingTop: '0px', paddingBottom: '0px' };
			copy.animate( [ from, to ], { duration: 240, easing: 'cubic-bezier(.4, 0, .6, 1)' } ).onfinish = function () {
				copy.parentNode.removeChild( copy );
			};
		}
		function outermost( list ) {
			return list.filter( function ( item ) {
				return ! list.some( function ( other ) {
					return other !== item && ( other.el || other ).contains( item.el || item );
				} );
			} );
		}
		var queued = false;
		function scan( animate ) {
			queued = false;
			var appeared = [];
			var gone = [];
			$$( PARTS, area ).forEach( function ( el ) {
				if ( el.classList.contains( 'vsfya-folding' ) ) {
					return;
				}
				var now = visible( el );
				var before = seen.get( el );
				if ( animate && ! el.closest( '[data-vsfy-preview], .vsfs-bar' ) ) {
					if ( now && false === before ) {
						appeared.push( el );
					} else if ( ! now && before && el.parentElement && visible( el.parentElement ) ) {
						gone.push( { el: el, display: before } );
					}
				}
				seen.set( el, now ? getComputedStyle( el ).display : false );
			} );
			outermost( appeared ).forEach( unfold );
			outermost( gone ).forEach( function ( item ) {
				fold( item.el, item.display );
			} );
		}
		scan( false );
		new MutationObserver( function ( list ) {
			if ( queued ) {
				return;
			}
			var relevant = list.some( function ( m ) {
				return ! ( m.target.closest && m.target.closest( '[data-vsfy-preview]' ) );
			} );
			if ( relevant ) {
				queued = true;
				requestAnimationFrame( function () {
					scan( true );
				} );
			}
		} ).observe( area, { attributes: true, attributeFilter: [ 'hidden', 'class' ], subtree: true, childList: true } );
		area.addEventListener( 'toggle', function ( e ) {
			var d = e.target;
			if ( ! d.open || ! d.matches || ! d.matches( 'details' ) || d.closest( '[data-vsfy-preview]' ) ) {
				return;
			}
			Array.prototype.forEach.call( d.children, function ( child ) {
				if ( 'SUMMARY' !== child.tagName ) {
					unfold( child );
				}
			} );
		}, true );
	} )();

	// Color of one part (fill_field() in PHP): a chip that opens the picker. A fill is "#hex", or "#hex,#hex,direction"
	// for a gradient. Every part keeps its own; "Use for all parts" copies a fill once, nothing stays linked.
	( function () {
		var F = cfg.fills || {};
		var FL = F.l || {};
		var mine = ( F.mine || [] ).slice();
		var rows = $$( '[data-vsfy-fill]' );
		if ( ! rows.length ) {
			return;
		}
		function parse( v ) {
			var b = String( v || '' ).toLowerCase().split( ',' );
			return { c1: b[ 0 ] || '#ffffff', c2: b[ 1 ] || '', dir: b[ 2 ] || '135' };
		}
		function str( f ) {
			return f.c2 ? f.c1 + ',' + f.c2 + ',' + f.dir : f.c1;
		}
		function css( v, alpha ) {
			var f = parse( v );
			var a = alpha || '';
			if ( ! f.c2 ) {
				return f.c1 + a;
			}
			return 'radial' === f.dir
				? 'radial-gradient(circle at 50% 40%, ' + f.c1 + a + ', ' + f.c2 + a + ')'
				: 'linear-gradient(' + f.dir + 'deg, ' + f.c1 + a + ', ' + f.c2 + a + ')';
		}
		function light( hex ) {
			var n = parseInt( hex.slice( 1 ), 16 );
			return ( 0.299 * ( n >> 16 ) + 0.587 * ( ( n >> 8 ) & 255 ) + 0.114 * ( n & 255 ) ) > 170;
		}
		function el( tag, cls, text ) {
			var e = document.createElement( tag );
			if ( cls ) {
				e.className = cls;
			}
			if ( text ) {
				e.textContent = text;
			}
			if ( 'button' === tag ) {
				e.type = 'button';
			}
			return e;
		}
		function input( row ) {
			return $( '[data-vsfy-fill-value]', row );
		}
		// The row itself, and what shows the part elsewhere in the panel (the play button tiles, the subscribe tiles).
		function paint( row ) {
			var v = input( row ).value;
			var f = parse( v );
			var auto = row.getAttribute( 'data-vsfy-fill-auto' );
			$( '.vsfya-fill-chip', row ).style.background = v ? css( v ) : '';
			$( '.vsfya-fill-chip', row ).classList.toggle( 'is-auto', ! v );
			$( '[data-vsfy-fill-name]', row ).textContent = ! v && auto ? auto : ( f.c2 ? f.c1 + ' → ' + f.c2 : f.c1 );
			var form = row.closest( 'form' );
			if ( ! form ) {
				return;
			}
			// The play button tiles keep their neutral look (design.php): the sketch of a card shows the colors.
			if ( /\[sub_fill\]$/.test( input( row ).name ) ) {
				form.style.setProperty( '--vsfya-subfill', css( v ) );
				form.style.setProperty( '--vsfya-subc', f.c1 );
			}
		}
		function put( row, v ) {
			var i = input( row );
			if ( i.value === v ) {
				return;
			}
			i.value = v;
			paint( row );
			i.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			i.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
		function remember( v ) {
			if ( ! v || ( F.swatches || {} )[ v ] || 0 === mine.indexOf( v ) ) {
				return;
			}
			mine = [ v ].concat( mine.filter( function ( m ) {
				return m !== v;
			} ) ).slice( 0, 12 );
			restFetch( cfg.restUrl + 'settings/prefs', {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: mine.map( function ( m ) {
					return 'devenzi_video_prefs[fills][]=' + encodeURIComponent( m );
				} ).join( '&' )
			} ).catch( function () {} );
		}
		function close( row ) {
			var pop = $( '[data-vsfy-fill-pop]', row );
			if ( pop.hidden ) {
				return;
			}
			pop.hidden = true;
			$( '[data-vsfy-fill-open]', row ).setAttribute( 'aria-expanded', 'false' );
			remember( input( row ).value );
		}
		function open( row ) {
			rows.forEach( function ( r ) {
				if ( r !== row ) {
					close( r );
				}
			} );
			var pop = $( '[data-vsfy-fill-pop]', row );
			var before = [ [ row, input( row ).value ] ]; // The colors as the picker found them, for "Cancel".
			var slot = 1; // Which color of a gradient the swatches set.
			function swatch( v, title ) {
				var b = el( 'button', 'vsfya-fill-sw' );
				b.style.background = css( v );
				b.title = title || v;
				b.setAttribute( 'aria-label', title || v );
				b.setAttribute( 'data-vsfy-fill-sw', v );
				return b;
			}
			var solid = row.hasAttribute( 'data-vsfy-fill-solid' ); // one color only, e.g. the play icon
			var autoName = row.getAttribute( 'data-vsfy-fill-auto' );
			function draw() {
				var f = parse( input( row ).value );
				var cur = ! input( row ).value ? '' : ( 2 === slot && f.c2 ? f.c2 : f.c1 );
				pop.textContent = '';
				// Single color or gradient.
				var modes = el( 'div', 'vsfya-fill-modes' );
				modes.hidden = solid;
				modes.setAttribute( 'role', 'tablist' );
				[ [ 'single', FL.single ], [ 'grad', FL.grad ] ].forEach( function ( m ) {
					var b = el( 'button', '', m[ 1 ] );
					b.setAttribute( 'data-vsfy-fill-mode', m[ 0 ] );
					b.setAttribute( 'role', 'tab' );
					b.setAttribute( 'aria-selected', ( 'grad' === m[ 0 ] ) === !! f.c2 ? 'true' : 'false' );
					b.addEventListener( 'click', function () {
						var g = parse( input( row ).value );
						if ( 'grad' === m[ 0 ] && ! g.c2 ) {
							g.c2 = '#ff2e88' === g.c1 ? '#7c3aed' : '#ff2e88';
							slot = 2;
						} else if ( 'single' === m[ 0 ] ) {
							g.c2 = '';
							slot = 1;
						}
						put( row, str( g ) );
						draw();
					} );
					modes.appendChild( b );
				} );
				pop.appendChild( modes );
				if ( f.c2 ) {
					var slots = el( 'div', 'vsfya-fill-slots' );
					[ [ 1, FL.c1, f.c1 ], [ 2, FL.c2, f.c2 ] ].forEach( function ( s ) {
						var b = el( 'button', s[ 0 ] === slot ? 'is-on' : '' );
						var chip = el( 'i', 'vsfya-fill-chip' );
						chip.style.background = s[ 2 ];
						b.appendChild( chip );
						b.appendChild( document.createTextNode( s[ 1 ] ) );
						b.setAttribute( 'data-vsfy-fill-slot', s[ 0 ] );
						b.addEventListener( 'click', function () {
							slot = s[ 0 ];
							draw();
						} );
						slots.appendChild( b );
					} );
					pop.appendChild( slots );
				}
				// Fixed colors and the color field.
				var sw = el( 'div', 'vsfya-fill-sws' );
				if ( autoName ) {
					var au = el( 'button', 'vsfya-fill-sw vsfya-fill-sw--auto', 'A' );
					au.title = autoName;
					au.setAttribute( 'aria-label', autoName );
					au.setAttribute( 'data-vsfy-fill-sw', '' );
					au.classList.toggle( 'is-on', ! input( row ).value );
					sw.appendChild( au );
				}
				Object.keys( F.swatches || {} ).forEach( function ( hex ) {
					var b = swatch( hex, F.swatches[ hex ] );
					b.classList.toggle( 'is-on', hex === cur );
					sw.appendChild( b );
				} );
				var own = el( 'label', 'vsfya-fill-sw vsfya-fill-sw--own' );
				own.title = FL.own;
				var pick = el( 'input' );
				pick.type = 'color';
				pick.value = cur || '#ffffff';
				pick.setAttribute( 'aria-label', FL.own );
				pick.setAttribute( 'data-vsfy-fill-pick', '' );
				own.appendChild( pick );
				sw.appendChild( own );
				pop.appendChild( sw );
				pick.addEventListener( 'input', function () {
					var g = parse( input( row ).value );
					g[ 2 === slot && g.c2 ? 'c2' : 'c1' ] = pick.value.toLowerCase();
					put( row, str( g ) ); // no redraw: the color dialog of the browser stays open
				} );
				pick.addEventListener( 'change', draw );
				// Your colors: single colors set the chosen color, gradients the whole fill.
				if ( mine.length ) {
					pop.appendChild( el( 'p', 'vsfya-fill-h', FL.mine ) );
					var my = el( 'div', 'vsfya-fill-sws vsfya-fill-sws--mine' );
					mine.forEach( function ( v ) {
						var b = swatch( v );
						if ( -1 !== v.indexOf( ',' ) ) {
							b.classList.add( 'vsfya-fill-sw--grad' );
						}
						my.appendChild( b );
					} );
					pop.appendChild( my );
				}
				if ( f.c2 ) {
					// Direction: a dial to drag (0° points up, 90° to the right), or round.
					pop.appendChild( el( 'p', 'vsfya-fill-h', FL.dir ) );
					var dirs = el( 'div', 'vsfya-fill-angle' );
					var dial = el( 'button', 'vsfya-fill-dial' );
					var hand = el( 'i' );
					var deg = el( 'output', 'vsfya-fill-deg' );
					var round = el( 'button', 'vsfya-fill-round', FL.round );
					dial.appendChild( hand );
					dial.title = FL.angle;
					dial.setAttribute( 'aria-label', FL.angle );
					dial.setAttribute( 'data-vsfy-fill-dial', '' );
					round.setAttribute( 'data-vsfy-fill-dir', 'radial' );
					var show = function ( g ) {
						var radial = 'radial' === g.dir;
						dial.classList.toggle( 'is-off', radial );
						dial.style.setProperty( '--a', ( radial ? 135 : +g.dir ) + 'deg' );
						dial.style.setProperty( '--g', css( str( { c1: g.c1, c2: g.c2, dir: radial ? '135' : g.dir } ) ) );
						deg.textContent = radial ? FL.round : g.dir + '°';
						round.setAttribute( 'aria-pressed', radial ? 'true' : 'false' );
					};
					// While turning only the picker and the tiles follow; the preview and saving wait for the release.
					var turn = function ( angle, done ) {
						var g = parse( input( row ).value );
						g.dir = String( ( ( Math.round( angle / 5 ) * 5 ) % 360 + 360 ) % 360 );
						show( g );
						if ( done ) {
							put( row, str( g ) );
						} else {
							$( '.vsfya-fill-chip', row ).style.background = css( str( g ) );
						}
						return g;
					};
					var at = function ( e ) {
						var r = dial.getBoundingClientRect();
						return Math.atan2( e.clientX - ( r.left + r.width / 2 ), -( e.clientY - ( r.top + r.height / 2 ) ) ) * 180 / Math.PI;
					};
					dial.addEventListener( 'pointerdown', function ( e ) {
						dial.setPointerCapture( e.pointerId );
						var last = turn( at( e ), false );
						var move = function ( ev ) {
							last = turn( at( ev ), false );
						};
						var up = function () {
							dial.removeEventListener( 'pointermove', move );
							dial.removeEventListener( 'pointerup', up );
							dial.removeEventListener( 'pointercancel', up );
							put( row, str( last ) );
						};
						dial.addEventListener( 'pointermove', move );
						dial.addEventListener( 'pointerup', up );
						dial.addEventListener( 'pointercancel', up );
						e.preventDefault();
					} );
					dial.addEventListener( 'keydown', function ( e ) {
						var step = { ArrowRight: 5, ArrowUp: 5, ArrowLeft: -5, ArrowDown: -5 }[ e.key ];
						if ( step ) {
							var g = parse( input( row ).value );
							turn( ( 'radial' === g.dir ? 135 : +g.dir ) + step, true );
							e.preventDefault();
						}
					} );
					round.addEventListener( 'click', function () {
						var g = parse( input( row ).value );
						g.dir = 'radial' === g.dir ? '135' : 'radial';
						put( row, str( g ) );
						show( g );
					} );
					show( f );
					dirs.appendChild( dial );
					dirs.appendChild( deg );
					dirs.appendChild( round );
					pop.appendChild( dirs );
				}
				// The pipette: picks a color from anywhere on the screen where the browser can do that, else it opens
				// the color dialog of the browser.
				var pip = el( 'button', 'vsfya-fill-pip' );
				pip.innerHTML = '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="m11.5 5.5 3 3M13 4a2.1 2.1 0 0 1 3 3l-2.2 2.2-3-3zM11.6 7.4 4.5 14.5 4 16l1.5-.5 7.1-7.1"/></svg>';
				pip.appendChild( document.createTextNode( window.EyeDropper ? FL.pipette : FL.own ) );
				pip.setAttribute( 'data-vsfy-fill-pipette', '' );
				pip.addEventListener( 'click', function () {
					if ( ! window.EyeDropper ) {
						pick.click();
						return;
					}
					new window.EyeDropper().open().then( function ( res ) {
						var g = parse( input( row ).value );
						g[ 2 === slot && g.c2 ? 'c2' : 'c1' ] = String( res.sRGBHex ).toLowerCase().slice( 0, 7 );
						put( row, str( g ) );
						draw();
					} ).catch( function () {} );
				} );
				pop.appendChild( pip );
				var foot = el( 'div', 'vsfya-fill-foot' );
				var all = el( 'button', 'vsfya-fill-all', FL.all );
				all.setAttribute( 'data-vsfy-fill-all', '' );
				all.hidden = solid;
				all.addEventListener( 'click', function () {
					var v = input( row ).value;
					var prev = []; // the other parts as they were, for "Undo" right beside the message
					$$( '[data-vsfy-fill]:not([data-vsfy-fill-solid])', row.closest( 'form' ) || document ).forEach( function ( r ) {
						if ( r !== row && ! before.some( function ( x ) { return x[ 0 ] === r; } ) ) {
							before.push( [ r, input( r ).value ] ); // "Cancel" puts these back too
						}
						if ( r !== row ) {
							prev.push( [ r, input( r ).value ] );
						}
						put( r, v );
					} );
					all.textContent = FL.allDone;
					all.disabled = true;
					// Undo: the other parts get their colors back; this one keeps the new color.
					var back = el( 'button', 'vsfya-fill-undo', FL.undoAll || 'Undo' );
					back.addEventListener( 'click', function () {
						prev.forEach( function ( x ) {
							put( x[ 0 ], x[ 1 ] );
						} );
						all.textContent = FL.all;
						all.disabled = false;
						if ( back.parentNode ) {
							back.parentNode.removeChild( back );
						}
						all.focus();
					} );
					all.parentNode.insertBefore( back, all.nextSibling );
				} );
				var done = el( 'button', 'vsfya-fill-done', FL.close );
				done.addEventListener( 'click', function () {
					close( row );
				} );
				// Cancel: every color changed since the picker opened goes back, then it closes.
				var cancel = el( 'button', 'vsfya-fill-cancel', FL.cancel || 'Cancel' );
				cancel.addEventListener( 'click', function () {
					before.forEach( function ( x ) {
						if ( input( x[ 0 ] ).value !== x[ 1 ] ) {
							put( x[ 0 ], x[ 1 ] );
						}
					} );
					pop.hidden = true;
					$( '[data-vsfy-fill-open]', row ).setAttribute( 'aria-expanded', 'false' );
					$( '[data-vsfy-fill-open]', row ).focus();
				} );
				var right = el( 'span', 'vsfya-fill-foot-r' );
				right.appendChild( cancel );
				right.appendChild( done );
				foot.appendChild( all );
				foot.appendChild( right );
				pop.appendChild( foot );
			}
			pop.onclick = function ( e ) {
				var b = e.target.closest( '[data-vsfy-fill-sw]' );
				if ( ! b ) {
					return;
				}
				var v = b.getAttribute( 'data-vsfy-fill-sw' );
				if ( ! v ) {
					put( row, '' ); // automatic
					draw();
					return;
				}
				var g = parse( input( row ).value );
				if ( solid ) {
					g = parse( v.split( ',' )[ 0 ] );
				} else if ( -1 !== v.indexOf( ',' ) ) {
					g = parse( v );
				} else {
					g[ 2 === slot && g.c2 ? 'c2' : 'c1' ] = v;
				}
				put( row, str( g ) );
				draw();
			};
			draw();
			pop.hidden = false;
			$( '[data-vsfy-fill-open]', row ).setAttribute( 'aria-expanded', 'true' );
		}
		rows.forEach( function ( row ) {
			paint( row );
			$( '[data-vsfy-fill-open]', row ).addEventListener( 'click', function () {
				if ( $( '[data-vsfy-fill-pop]', row ).hidden ) {
					open( row );
				} else {
					close( row );
				}
			} );
			var form = row.closest( 'form' );
			if ( form ) {
				[ 'vsfy-filled', 'vsfy-change' ].forEach( function ( ev ) {
					form.addEventListener( ev, function () {
						paint( row ); // undo, redo and reset set the hidden field directly
					} );
				} );
			}
			// The studio's undo and redo restore the field itself and say so on it: the chip, the name and the tiles
			// that show this part (play button, subscribe) follow. Also an open picker shows the color restored.
			[ 'vsfy-restore', 'change' ].forEach( function ( ev ) {
				input( row ).addEventListener( ev, function () {
					paint( row );
				} );
			} );
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				rows.forEach( close );
			}
		} );
	}() );

	// data-vsfy-show-if="name=value": the element shows only while that radio is checked.
	// "name=a|b" shows it for any of the values, "name!=a|b" for every other value.
	$$( '[data-vsfy-show-if]' ).forEach( function ( el ) {
		var rule = el.getAttribute( 'data-vsfy-show-if' ).match( /^(.+?)(!?=)(.*)$/ );
		var radios = $$( 'input[name="' + rule[ 1 ] + '"]' );
		var values = rule[ 3 ].split( '|' );
		var not = '!=' === rule[ 2 ];
		function sync() {
			var on = radios.filter( function ( r ) {
				return r.checked;
			} )[ 0 ];
			el.hidden = ! on || ( values.indexOf( on.value ) === -1 ) !== not;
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

	// The tab bar stays on one line: where tabs are cut off, the edge fades and an arrow scrolls on; the open tab is in view.
	$$( '[data-vsfy-navscroll]' ).forEach( function ( sc ) {
		var nav = sc.parentNode;
		var arrows = [ -1, 1 ].map( function ( dir ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'vsfya-nav-arrow ' + ( dir < 0 ? 'is-prev' : 'is-next' );
			b.tabIndex = -1; // The tabs themselves are reachable with Tab; the arrows are for the mouse.
			b.setAttribute( 'aria-hidden', 'true' );
			b.innerHTML = icon( dir < 0 ? '<path d="m12 5-5 5 5 5"/>' : '<path d="m8 5 5 5-5 5"/>' );
			b.addEventListener( 'click', function () {
				sc.scrollBy( { left: dir * Math.max( 160, sc.clientWidth * 0.6 ), behavior: 'smooth' } );
			} );
			nav.appendChild( b );
			return b;
		} );
		var edges = function () {
			var max = sc.scrollWidth - sc.clientWidth;
			var l = sc.scrollLeft > 2;
			var r = sc.scrollLeft < max - 2;
			sc.classList.toggle( 'is-l', l );
			sc.classList.toggle( 'is-r', r );
			arrows[ 0 ].hidden = ! l;
			arrows[ 1 ].hidden = ! r;
			// The arrows sit on the row of the tabs, not on the headings above them.
			var row = $( '.vsfya-nav-row', sc );
			if ( row ) {
				var n = nav.getBoundingClientRect();
				var rr = row.getBoundingClientRect();
				var sr = sc.getBoundingClientRect();
				arrows.forEach( function ( a ) {
					a.style.top = ( rr.top - n.top + ( rr.height - a.offsetHeight ) / 2 - nav.clientTop ) + 'px';
					a.style.left = ( dir( a ) < 0 ? sr.left - n.left : sr.right - n.left - a.offsetWidth ) - nav.clientLeft + 'px';
				} );
			}
		};
		function dir( a ) {
			return a.classList.contains( 'is-prev' ) ? -1 : 1;
		}
		var on = sc.querySelector( 'a.is-active' );
		// Not under the faded edge either: then it moves to the middle.
		var rel = on ? on.offsetLeft - sc.offsetLeft : 0;
		if ( on && rel + on.offsetWidth > sc.clientWidth - 64 ) {
			sc.scrollLeft = rel - sc.clientWidth / 2 + on.offsetWidth / 2;
		}
		// A mouse wheel without a sideways axis scrolls the row too.
		sc.addEventListener( 'wheel', function ( e ) {
			if ( Math.abs( e.deltaY ) > Math.abs( e.deltaX ) && sc.scrollWidth > sc.clientWidth ) {
				sc.scrollLeft += e.deltaY;
				e.preventDefault();
			}
		}, { passive: false } );
		sc.addEventListener( 'scroll', edges, { passive: true } );
		window.addEventListener( 'resize', edges );
		edges();
	} );

	( function () {
		var bar = $( '[data-vsfy-stickybar]' );
		var tabbar = $( '[data-vsfy-tabbar]' );
		if ( ! bar || ! tabbar || ! window.IntersectionObserver ) {
			return;
		}
		var top = parseInt( getComputedStyle( document.documentElement ).getPropertyValue( '--wp-admin--admin-bar--height' ), 10 ) || 32;
		// Its height (the tabs may wrap) places sticky parts such as the preview right under it.
		var keepHeight = function () {
			document.documentElement.style.setProperty( '--vsfya-bar-h', bar.offsetHeight + 'px' );
		};
		keepHeight();
		window.addEventListener( 'resize', keepHeight );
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

	// The "Galleries" tab: search, filters, order and view like the "Videos" tab, for the gallery cards.
	( function () {
		var root = $( '[data-vsfy-gals]' );
		if ( ! root ) {
			return;
		}
		var grid = $( '[data-vsfy-gals-grid]', root );
		var q = $( '[data-vsfy-gals-q]', root );
		var addCard = $( '.vsfya-gal-new', grid );
		var chosen = {};
		var sortBy = 'edited';
		var STORE = 'vsfy-gals-view';
		var NF = window.Intl && Intl.NumberFormat ? new Intl.NumberFormat( document.documentElement.lang || undefined ) : null;
		var PR = window.Intl && Intl.PluralRules ? new Intl.PluralRules( document.documentElement.lang || undefined ) : null;
		function fmt( n ) {
			return NF ? NF.format( n ) : String( n );
		}
		function word( n ) {
			var forms = i18n.galForms || {};
			var cat = PR ? PR.select( n ) : ( 1 === n ? 'one' : 'other' );
			return ( 'one' === cat ? forms[ 1 ] : 'many' === cat ? forms[ 5 ] : forms[ 2 ] ) || '';
		}
		// Read live: deleting a card takes it out of the counts.
		function cards() {
			return $$( '[data-vsfy-gal]', grid );
		}
		function tokens( c, group ) {
			return [ c.getAttribute( 'data-' + group ) || '' ];
		}
		function fits( c, term, skip ) {
			if ( term && ( c.getAttribute( 'data-q' ) || '' ).indexOf( term ) === -1 ) {
				return false;
			}
			return Object.keys( chosen ).every( function ( group ) {
				if ( group === skip || ! chosen[ group ].length ) {
					return true;
				}
				return chosen[ group ].indexOf( tokens( c, group )[ 0 ] ) !== -1;
			} );
		}
		function filter() {
			var term = q.value.trim().toLowerCase(), n = 0, any = false;
			cards().forEach( function ( c ) {
				c.hidden = ! fits( c, term, '' );
				n += c.hidden ? 0 : 1;
			} );
			Object.keys( chosen ).forEach( function ( g ) {
				any = any || chosen[ g ].length > 0;
			} );
			// "New gallery" stays at the end, but not under a search that found nothing.
			addCard.hidden = !! term || any;
			$( '[data-vsfy-gals-none]', root ).hidden = n > 0;
			$( '[data-vsfy-gals-total]', root ).textContent = fmt( n );
			$( '[data-vsfy-gals-word]', root ).textContent = word( n );
			count();
			chips();
			remember();
		}
		function count() {
			var term = q.value.trim().toLowerCase();
			$$( '[data-vsfy-fgroup]', root ).forEach( function ( sect ) {
				var group = sect.getAttribute( 'data-vsfy-fgroup' );
				var c = {};
				cards().forEach( function ( card ) {
					if ( fits( card, term, group ) ) {
						var v = tokens( card, group )[ 0 ];
						c[ v ] = ( c[ v ] || 0 ) + 1;
					}
				} );
				$$( '[data-vsfy-f]', sect ).forEach( function ( b ) {
					var v = b.getAttribute( 'data-vsfy-f' ).split( ':' ).slice( 1 ).join( ':' );
					b.querySelector( '.vsfya-fopt-n' ).textContent = fmt( c[ v ] || 0 );
					b.classList.toggle( 'is-empty', ! c[ v ] && b.getAttribute( 'aria-pressed' ) !== 'true' );
				} );
			} );
		}
		function chips() {
			var box = $( '[data-vsfy-lib-active]', root );
			box.innerHTML = '';
			$$( '[data-vsfy-f][aria-pressed="true"]', root ).forEach( function ( b ) {
				var pill = document.createElement( 'button' );
				pill.type = 'button';
				pill.className = 'vsfya-lib-pill';
				pill.setAttribute( 'data-vsfy-unf', b.getAttribute( 'data-vsfy-f' ) );
				pill.textContent = b.querySelector( '.vsfya-fopt-name' ).textContent;
				pill.insertAdjacentHTML( 'beforeend', icon( '<path d="m5.5 5.5 9 9M14.5 5.5l-9 9"/>' ) );
				pill.setAttribute( 'aria-label', ( i18n.libUnfilter || '%s' ).replace( '%s', pill.textContent ) );
				box.appendChild( pill );
			} );
			var fcount = $( '[data-vsfy-fcount]', root );
			if ( fcount ) {
				fcount.textContent = box.children.length ? fmt( box.children.length ) : '';
			}
			if ( box.children.length > 1 ) {
				var all = document.createElement( 'button' );
				all.type = 'button';
				all.className = 'vsfya-lib-reset';
				all.setAttribute( 'data-vsfy-unf', '*' );
				all.textContent = i18n.libReset || 'Reset';
				box.appendChild( all );
			}
		}
		function setFilter( key, on ) {
			var parts = key.split( ':' );
			var group = parts.shift();
			var value = parts.join( ':' );
			var list = ( chosen[ group ] || [] ).filter( function ( v ) {
				return v !== value;
			} );
			if ( on ) {
				list.push( value );
			}
			chosen[ group ] = list;
			var b = $( '[data-vsfy-f="' + key + '"]', root );
			if ( b ) {
				b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			}
		}
		function num( c, key ) {
			return +c.getAttribute( 'data-' + key ) || 0;
		}
		function sort() {
			cards().sort( function ( a, b ) {
				if ( 'title' === sortBy ) {
					return a.getAttribute( 'data-name' ).localeCompare( b.getAttribute( 'data-name' ) );
				}
				return num( b, sortBy ) - num( a, sortBy ) || a.getAttribute( 'data-name' ).localeCompare( b.getAttribute( 'data-name' ) );
			} ).forEach( function ( c ) {
				grid.insertBefore( c, addCard );
			} );
			$$( '[data-vsfy-sort]', root ).forEach( function ( b ) {
				var on = b.getAttribute( 'data-vsfy-sort' ) === sortBy;
				b.setAttribute( 'aria-checked', on ? 'true' : 'false' );
				if ( on ) {
					$( '[data-vsfy-lib-sort-label]', root ).textContent = b.textContent;
				}
			} );
		}
		function setView( view ) {
			grid.classList.toggle( 'is-list', 'list' === view );
			$$( '[data-vsfy-view]', root ).forEach( function ( b ) {
				b.setAttribute( 'aria-pressed', b.getAttribute( 'data-vsfy-view' ) === view ? 'true' : 'false' );
			} );
		}
		function remember() {
			try {
				window.localStorage.setItem( STORE, JSON.stringify( { f: chosen, s: sortBy, v: grid.classList.contains( 'is-list' ) ? 'list' : 'grid' } ) );
			} catch ( e ) {}
		}
		function closeSort( refocus ) {
			var menu = $( '[data-vsfy-lib-sortmenu]', root );
			var opener = $( '[data-vsfy-lib-sort]', root );
			if ( menu.hidden ) {
				return;
			}
			menu.hidden = true;
			opener.setAttribute( 'aria-expanded', 'false' );
			if ( refocus ) {
				opener.focus();
			}
		}
		( function restore() {
			var saved = null;
			try {
				saved = JSON.parse( window.localStorage.getItem( STORE ) || 'null' );
			} catch ( e ) {}
			if ( ! saved ) {
				return;
			}
			Object.keys( saved.f || {} ).forEach( function ( group ) {
				( saved.f[ group ] || [] ).forEach( function ( value ) {
					if ( $( '[data-vsfy-f="' + group + ':' + value + '"]', root ) ) {
						setFilter( group + ':' + value, true );
					}
				} );
			} );
			if ( saved.s && $( '[data-vsfy-sort="' + saved.s + '"]', root ) ) {
				sortBy = saved.s;
			}
			setView( 'list' === saved.v ? 'list' : 'grid' );
		}() );
		root.addEventListener( 'click', function ( e ) {
			var opt = e.target.closest( '[data-vsfy-f]' );
			if ( opt ) {
				setFilter( opt.getAttribute( 'data-vsfy-f' ), opt.getAttribute( 'aria-pressed' ) !== 'true' );
				filter();
				return;
			}
			var un = e.target.closest( '[data-vsfy-unf]' );
			if ( un ) {
				var key = un.getAttribute( 'data-vsfy-unf' );
				$$( '[data-vsfy-f][aria-pressed="true"]', root ).forEach( function ( b ) {
					if ( '*' === key || b.getAttribute( 'data-vsfy-f' ) === key ) {
						setFilter( b.getAttribute( 'data-vsfy-f' ), false );
					}
				} );
				filter();
				return;
			}
			var ftoggle = e.target.closest( '[data-vsfy-ftoggle]' );
			if ( ftoggle ) {
				var opened = ftoggle.getAttribute( 'aria-expanded' ) !== 'true';
				ftoggle.setAttribute( 'aria-expanded', opened ? 'true' : 'false' );
				ftoggle.closest( '.vsfya-lib-side' ).classList.toggle( 'is-open', opened );
				return;
			}
			var fmore = e.target.closest( '[data-vsfy-fmore]' );
			if ( fmore ) {
				var all = fmore.getAttribute( 'aria-expanded' ) !== 'true';
				fmore.setAttribute( 'aria-expanded', all ? 'true' : 'false' );
				fmore.closest( '[data-vsfy-fgroup]' ).classList.toggle( 'is-open', all );
				fmore.textContent = all ? ( i18n.libLess || '–' ) : fmore.getAttribute( 'data-label' );
				return;
			}
			var view = e.target.closest( '[data-vsfy-view]' );
			if ( view ) {
				setView( view.getAttribute( 'data-vsfy-view' ) );
				remember();
				return;
			}
			var opener = e.target.closest( '[data-vsfy-lib-sort]' );
			if ( opener ) {
				var menu = $( '[data-vsfy-lib-sortmenu]', root );
				menu.hidden = ! menu.hidden;
				opener.setAttribute( 'aria-expanded', menu.hidden ? 'false' : 'true' );
				if ( ! menu.hidden ) {
					$( '[aria-checked="true"]', menu ).focus();
				}
				return;
			}
			var s = e.target.closest( '[data-vsfy-sort]' );
			if ( s ) {
				sortBy = s.getAttribute( 'data-vsfy-sort' );
				closeSort( true );
				sort();
				remember();
			}
		} );
		document.addEventListener( 'mousedown', function ( e ) {
			if ( ! e.target.closest( '[data-vsfy-gals] .vsfya-lib-sortwrap' ) ) {
				closeSort( false );
			}
		} );
		$( '[data-vsfy-lib-sortmenu]', root ).addEventListener( 'keydown', function ( e ) {
			var items = $$( '[data-vsfy-sort]', this );
			var at = items.indexOf( document.activeElement );
			if ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) {
				e.preventDefault();
				items[ ( at + ( 'ArrowDown' === e.key ? 1 : items.length - 1 ) ) % items.length ].focus();
			} else if ( 'Escape' === e.key ) {
				e.preventDefault();
				e.stopPropagation();
				closeSort( true );
			} else if ( 'Tab' === e.key ) {
				closeSort( false );
			}
		} );
		// The info window of a card: opens from "Info" or "On 2 pages", closes with ×, Escape or a click beside it.
		grid.addEventListener( 'click', function ( e ) {
			var open = e.target.closest( '[data-vsfy-galinfo]' );
			if ( open ) {
				var dlg = $( 'dialog.vsfya-galinfo', open.closest( '[data-vsfy-gal]' ) );
				if ( dlg && dlg.showModal ) {
					galTab( dlg, 'pages' ); // Opens on the pages, whichever tab was open last time.
					dlg.showModal();
				}
				return;
			}
			var tab = e.target.closest( '[data-vsfy-galtab]' );
			if ( tab ) {
				galTab( tab.closest( 'dialog' ), tab.getAttribute( 'data-vsfy-galtab' ) );
				return;
			}
			var shut = e.target.closest( '[data-vsfy-galinfo-close]' );
			var box = e.target.closest( 'dialog.vsfya-galinfo' );
			if ( shut || ( box && e.target === box ) ) {
				box.close();
				return;
			}
			// Quick change of the layout: saved at once.
			var lay = e.target.closest( '[data-vsfy-quick-layout]' );
			if ( lay && box ) {
				$$( '[data-vsfy-quick-layout]', box ).forEach( function ( b ) {
					b.setAttribute( 'aria-checked', b === lay ? 'true' : 'false' );
				} );
				quickSave( box, { layout: lay.getAttribute( 'data-vsfy-quick-layout' ) } );
				return;
			}
			// Delete from the window: close it and ask (or delete) as the card's own button does.
			if ( e.target.closest( '[data-vsfy-galinfo-del]' ) ) {
				box.close();
				var del = $( '.vsfya-gal-tools [data-vsfy-delete]', box.closest( '[data-vsfy-gal]' ) );
				if ( del ) {
					del.click();
				}
			}
		} );
		// "Add to a page": the list of pages, searched as one types; a click puts the gallery at the page's end.
		document.addEventListener( 'click', function ( e ) {
			var open = e.target.closest( '[data-vsfy-place-open]' );
			var box = e.target.closest( 'dialog.vsfya-galinfo' );
			if ( open && box ) {
				var place = $( '[data-vsfy-place]', box );
				place.hidden = ! place.hidden;
				open.setAttribute( 'aria-expanded', place.hidden ? 'false' : 'true' );
				if ( ! place.hidden ) {
					var q = $( '[data-vsfy-place-q]', place );
					q.value = '';
					placeLoad( box, '' );
					q.focus();
				}
				return;
			}
			var row = e.target.closest( '[data-vsfy-place-page]' );
			if ( row && box && ! row.disabled ) {
				row.disabled = true;
				placeOn( box, row.getAttribute( 'data-vsfy-place-page' ) );
			}
		} );
		var placeTyping = 0;
		document.addEventListener( 'input', function ( e ) {
			if ( e.target.matches && e.target.matches( '[data-vsfy-place-q]' ) ) {
				var box = e.target.closest( 'dialog.vsfya-galinfo' );
				clearTimeout( placeTyping );
				placeTyping = setTimeout( function () {
					placeLoad( box, e.target.value );
				}, 220 );
			}
		} );
		function placeLoad( box, search ) {
			var list = $( '[data-vsfy-place-list]', box );
			list.setAttribute( 'aria-busy', 'true' );
			if ( ! list.children.length ) {
				list.innerHTML = '<li class="vsfya-galinfo-place-msg"></li>';
				list.firstChild.textContent = i18n.placeLoading;
			}
			var ask = ( box.placeAsk || 0 ) + 1;
			box.placeAsk = ask;
			restFetch( cfg.restUrl + 'galleries/' + encodeURIComponent( box.getAttribute( 'data-slug' ) ) + '/page-search?search=' + encodeURIComponent( search ), { method: 'GET', headers: {} } ).then( function ( res ) {
				return res.json();
			} ).then( function ( pages ) {
				if ( ask !== box.placeAsk ) {
					return; // An older answer after a newer search.
				}
				list.removeAttribute( 'aria-busy' );
				list.innerHTML = '';
				if ( ! Array.isArray( pages ) || ! pages.length ) {
					list.innerHTML = '<li class="vsfya-galinfo-place-msg"></li>';
					list.firstChild.textContent = i18n.placeNone;
					return;
				}
				pages.forEach( function ( p ) {
					var li = document.createElement( 'li' );
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.setAttribute( 'data-vsfy-place-page', p.id );
					b.innerHTML = '<span></span><small></small>';
					b.firstChild.textContent = p.title;
					b.lastChild.textContent = p.has ? i18n.placeHas : p.status;
					if ( p.has ) {
						b.disabled = true;
					}
					li.appendChild( b );
					list.appendChild( li );
				} );
			} ).catch( function () {
				list.removeAttribute( 'aria-busy' );
			} );
		}
		function placeOn( box, page ) {
			restFetch( cfg.restUrl + 'galleries/' + encodeURIComponent( box.getAttribute( 'data-slug' ) ) + '/place', {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: 'page=' + encodeURIComponent( page )
			} ).then( function ( res ) {
				return res.json().then( function ( data ) {
					if ( ! res.ok ) {
						throw new Error( ( data && data.message ) || i18n.saveError );
					}
					return data;
				} );
			} ).then( function ( data ) {
				box.setAttribute( 'data-changed', '1' );
				$( '[data-vsfy-place]', box ).hidden = true;
				$( '[data-vsfy-place-open]', box ).setAttribute( 'aria-expanded', 'false' );
				var done = $( '[data-vsfy-placed]', box );
				done.hidden = false;
				done.className = 'vsfya-galinfo-placed';
				done.textContent = i18n.placeDone.replace( '%s', data.title );
				// The page joins the list right away.
				var panel = $( '[data-vsfy-galtab-panel="pages"]', box );
				var ul = $( '[data-vsfy-pages-list]', panel );
				if ( ! ul ) {
					var none = $( '.vsfya-galinfo-none', panel );
					ul = document.createElement( 'ul' );
					ul.className = 'vsfya-galinfo-pages';
					ul.setAttribute( 'data-vsfy-pages-list', '' );
					if ( none ) {
						none.replaceWith( ul );
					} else {
						panel.appendChild( ul );
					}
				}
				var li = document.createElement( 'li' );
				li.innerHTML = '<span></span><a class="vsfya-galinfo-act" target="_blank" rel="noopener"></a><a class="vsfya-galinfo-act"></a>';
				li.children[ 0 ].textContent = data.title;
				li.children[ 1 ].href = data.view;
				li.children[ 1 ].textContent = i18n.placeOpen;
				li.children[ 2 ].href = data.edit;
				li.children[ 2 ].textContent = i18n.placeEdit;
				ul.insertBefore( li, ul.firstChild );
				var n = $( '[data-vsfy-galtab="pages"] b', box );
				if ( n ) {
					n.textContent = ul.children.length;
				}
			} ).catch( function ( err ) {
				var done = $( '[data-vsfy-placed]', box );
				done.hidden = false;
				done.className = 'vsfya-galinfo-placed is-err';
				done.textContent = err.message;
				$$( '[data-vsfy-place-page]', box ).forEach( function ( b ) {
					b.disabled = false;
				} );
			} );
		}
		// Tabs of the info window: one part at a time, the pages first.
		function galTab( box, name ) {
			$$( '[data-vsfy-galtab]', box ).forEach( function ( t ) {
				t.setAttribute( 'aria-selected', t.getAttribute( 'data-vsfy-galtab' ) === name ? 'true' : 'false' );
			} );
			$$( '[data-vsfy-galtab-panel]', box ).forEach( function ( panel ) {
				panel.hidden = panel.getAttribute( 'data-vsfy-galtab-panel' ) !== name;
			} );
			var body = $( '.vsfya-galinfo-body', box );
			if ( body ) {
				body.scrollTop = 0;
			}
		}
		// The number of videos: the label follows the slider, the value is saved once it rests.
		var quickTimer = 0;
		function quickOut( range ) {
			var out = $( '[data-vsfy-quick-out]', range.closest( 'dialog' ) );
			var max = parseInt( range.max, 10 ) || 1;
			var val = parseInt( range.value, 10 ) || 1;
			range.style.setProperty( '--p', ( max > 1 ? Math.round( ( val - 1 ) / ( max - 1 ) * 100 ) : 100 ) + '%' );
			if ( out ) {
				out.textContent = out.getAttribute( 'data-of' ).replace( '%1$s', val.toLocaleString() ).replace( '%2$s', max.toLocaleString() );
			}
		}
		grid.addEventListener( 'input', function ( e ) {
			if ( e.target.matches( '[data-vsfy-quick-count]' ) ) {
				quickOut( e.target );
				clearTimeout( quickTimer );
				var range = e.target;
				quickTimer = setTimeout( function () {
					quickSave( range.closest( 'dialog' ), { count: range.value } );
				}, 450 );
			}
		} );
		// Saves, then says so in the window; the card and its preview are redrawn when the window closes.
		function quickSave( box, values ) {
			var saved = $( '[data-vsfy-quick-saved]', box );
			if ( saved ) {
				saved.className = 'vsfya-galinfo-saved is-busy';
				saved.textContent = i18n.saving || 'Saving…';
			}
			restFetch( cfg.restUrl + 'galleries/' + encodeURIComponent( box.getAttribute( 'data-slug' ) ) + '/quick', {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: new URLSearchParams( values ).toString()
			} ).then( function ( res ) {
				if ( ! res.ok ) {
					throw new Error( 'save' );
				}
				return res.json();
			} ).then( function () {
				box.setAttribute( 'data-changed', '1' );
				if ( saved ) {
					saved.className = 'vsfya-galinfo-saved is-ok';
					saved.textContent = i18n.saved || 'Saved';
				}
			} ).catch( function () {
				if ( saved ) {
					saved.className = 'vsfya-galinfo-saved is-err';
					saved.textContent = i18n.saveError || 'Could not save';
				}
			} );
		}
		document.addEventListener( 'close', function ( e ) {
			if ( e.target.matches && e.target.matches( 'dialog.vsfya-galinfo[data-changed]' ) ) {
				window.location.reload();
			}
		}, true );
		q.addEventListener( 'input', filter );
		// A deleted card leaves (and an undone one comes back): the counts follow.
		new MutationObserver( function () {
			count();
		} ).observe( grid, { childList: true } );
		sort();
		filter();
	}() );

	( function () {
		var lib = $( '[data-vsfy-lib]' );
		if ( ! lib ) {
			return;
		}
		var tiles = $$( '[data-vsfy-vid]', lib );
		var bar = $( '[data-vsfy-lib-sel]', lib );
		var q = $( '[data-vsfy-lib-q]', lib );
		var grid = $( '[data-vsfy-lib-grid]', lib );
		var own = JSON.parse( lib.getAttribute( 'data-own' ) || '[]' );
		var last = null;
		var chosen = {}; // group => [ values ]; several in a group: or, across groups: and.
		var sortBy = 'newest';
		var STORE = 'vsfy-lib-view';
		var DAY = 86400;
		// Numbers in the format of the site language, like number_format_i18n() on the server.
		var NF = window.Intl && Intl.NumberFormat ? new Intl.NumberFormat( document.documentElement.lang || undefined ) : null;
		function fmt( n ) {
			return NF ? NF.format( n ) : String( n );
		}
		// "video"/"videos" by the plural rules of the site language: the server sends the forms for 1, 2 and 5,
		// which cover one/few/many in languages such as Polish.
		var PR = window.Intl && Intl.PluralRules ? new Intl.PluralRules( document.documentElement.lang || undefined ) : null;
		function videoWord( n ) {
			var forms = i18n.libVideoForms || {};
			var cat = PR ? PR.select( n ) : ( 1 === n ? 'one' : 'other' );
			return ( 'one' === cat ? forms[ 1 ] : 'many' === cat ? forms[ 5 ] : forms[ 2 ] ) || '';
		}
		var now = Date.now() / 1000;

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
		function num( t, key ) {
			return +t.getAttribute( 'data-' + key ) || 0;
		}
		// The values a video has in a filter group; read live, since hiding and adding change them.
		function tokens( t, group ) {
			switch ( group ) {
				case 'status':
					return [
						t.getAttribute( 'data-used' ) === '1' ? 'used' : 'unused',
						num( t, 'pages' ) ? 'onpage' : 'offpage'
					].concat( t.classList.contains( 'is-hidden' ) ? [ 'hidden' ] : [] );
				case 'kind':
					return [ t.getAttribute( 'data-kind' ) ];
				case 'gallery':
					return ( t.getAttribute( 'data-galleries' ) || '' ).split( ' ' ).filter( Boolean );
				case 'source':
					return ( t.getAttribute( 'data-src' ) || '' ).split( ' ' ).filter( Boolean );
				case 'date':
					var d = num( t, 'date' );
					return [ ! d ? 'nodate' : now - d <= 30 * DAY ? 'd30' : now - d <= 365 * DAY ? 'y1' : 'older' ].concat( d && now - d <= 30 * DAY ? [ 'y1' ] : [] );
				case 'views':
					var v = num( t, 'views' );
					return [ ! v ? 'noviews' : v < 1000 ? 'v1k' : v < 10000 ? 'v10k' : v < 100000 ? 'v100k' : 'vmore' ];
				case 'clicks':
					return [ num( t, 'clicks' ) ? 'some' : 'none' ];
			}
			return [];
		}
		function fits( t, term, skip ) {
			if ( term && t.getAttribute( 'data-q' ).indexOf( term ) === -1 ) {
				return false;
			}
			return Object.keys( chosen ).every( function ( group ) {
				if ( group === skip || ! chosen[ group ].length ) {
					return true;
				}
				var has = tokens( t, group );
				return chosen[ group ].some( function ( value ) {
					return has.indexOf( value ) !== -1;
				} );
			} );
		}
		function filter() {
			var term = q.value.trim().toLowerCase(), n = 0;
			tiles.forEach( function ( t ) {
				t.hidden = ! fits( t, term, '' );
				n += t.hidden ? 0 : 1;
			} );
			$( '[data-vsfy-lib-none]', lib ).hidden = n > 0;
			$( '[data-vsfy-lib-total]', lib ).textContent = fmt( n );
			$( '[data-vsfy-lib-word]', lib ).textContent = videoWord( n );
			count();
			chips();
			remember();
			update(); // "Select all" follows what the filters show
		}
		// Each option counts the videos it would show together with the other groups' filters.
		function count() {
			var term = q.value.trim().toLowerCase();
			$$( '[data-vsfy-fgroup]', lib ).forEach( function ( sect ) {
				var group = sect.getAttribute( 'data-vsfy-fgroup' );
				var c = {};
				tiles.forEach( function ( t ) {
					if ( fits( t, term, group ) ) {
						tokens( t, group ).forEach( function ( value ) {
							c[ value ] = ( c[ value ] || 0 ) + 1;
						} );
					}
				} );
				$$( '[data-vsfy-f]', sect ).forEach( function ( b ) {
					var value = b.getAttribute( 'data-vsfy-f' ).split( ':' ).slice( 1 ).join( ':' );
					var n = c[ value ] || 0;
					b.querySelector( '.vsfya-fopt-n' ).textContent = fmt( n );
					b.classList.toggle( 'is-empty', ! n && b.getAttribute( 'aria-pressed' ) !== 'true' );
				} );
			} );
		}
		// The active filters as pills in the row over the videos.
		function chips() {
			var box = $( '[data-vsfy-lib-active]', lib );
			box.innerHTML = '';
			$$( '[data-vsfy-f][aria-pressed="true"]', lib ).forEach( function ( b ) {
				var pill = document.createElement( 'button' );
				pill.type = 'button';
				pill.className = 'vsfya-lib-pill';
				pill.setAttribute( 'data-vsfy-unf', b.getAttribute( 'data-vsfy-f' ) );
				pill.textContent = b.querySelector( '.vsfya-fopt-name' ).textContent;
				pill.insertAdjacentHTML( 'beforeend', icon( '<path d="m5.5 5.5 9 9M14.5 5.5l-9 9"/>' ) );
				pill.setAttribute( 'aria-label', ( i18n.libUnfilter || '%s' ).replace( '%s', pill.textContent ) );
				box.appendChild( pill );
			} );
			var fcount = $( '[data-vsfy-fcount]', lib );
			if ( fcount ) {
				fcount.textContent = box.children.length ? fmt( box.children.length ) : '';
			}
			if ( box.children.length > 1 ) {
				var all = document.createElement( 'button' );
				all.type = 'button';
				all.className = 'vsfya-lib-reset';
				all.setAttribute( 'data-vsfy-unf', '*' );
				all.textContent = i18n.libReset || 'Reset';
				box.appendChild( all );
			}
		}
		function setFilter( key, on ) {
			var parts = key.split( ':' );
			var group = parts.shift();
			var value = parts.join( ':' );
			var list = chosen[ group ] || [];
			list = list.filter( function ( v ) {
				return v !== value;
			} );
			if ( on ) {
				list.push( value );
			}
			chosen[ group ] = list;
			var b = $( '[data-vsfy-f="' + key + '"]', lib );
			if ( b ) {
				b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			}
		}
		function sortValue( t ) {
			switch ( sortBy ) {
				case 'oldest':
					return num( t, 'date' ) || Infinity;
				case 'views':
				case 'likes':
				case 'clicks':
					return -num( t, sortBy );
				case 'added':
					return -num( t, 'added' );
				case 'title':
					return t.getAttribute( 'data-q' );
			}
			return num( t, 'date' ) ? -num( t, 'date' ) : Infinity; // newest; unknown dates last
		}
		function sort() {
			var order = tiles.slice().sort( function ( a, b ) {
				var x = sortValue( a ), y = sortValue( b );
				if ( 'string' === typeof x ) {
					return x.localeCompare( y );
				}
				return x === y ? 0 : x < y ? -1 : 1;
			} );
			order.forEach( function ( t ) {
				grid.appendChild( t );
			} );
			$$( '[data-vsfy-sort]', lib ).forEach( function ( b ) {
				b.setAttribute( 'aria-checked', b.getAttribute( 'data-vsfy-sort' ) === sortBy ? 'true' : 'false' );
				if ( b.getAttribute( 'data-vsfy-sort' ) === sortBy ) {
					$( '[data-vsfy-lib-sort-label]', lib ).textContent = b.textContent;
				}
			} );
		}
		function setView( view ) {
			grid.classList.toggle( 'is-list', 'list' === view );
			$$( '[data-vsfy-view]', lib ).forEach( function ( b ) {
				b.setAttribute( 'aria-pressed', b.getAttribute( 'data-vsfy-view' ) === view ? 'true' : 'false' );
			} );
		}
		// Filters, order and view stay for this browser; storage can be blocked, so nothing depends on it.
		function remember() {
			try {
				window.localStorage.setItem( STORE, JSON.stringify( { f: chosen, s: sortBy, v: grid.classList.contains( 'is-list' ) ? 'list' : 'grid' } ) );
			} catch ( e ) {}
		}
		( function restore() {
			var saved = null;
			try {
				saved = JSON.parse( window.localStorage.getItem( STORE ) || 'null' );
			} catch ( e ) {}
			if ( ! saved ) {
				return;
			}
			Object.keys( saved.f || {} ).forEach( function ( group ) {
				( saved.f[ group ] || [] ).forEach( function ( value ) {
					if ( $( '[data-vsfy-f="' + group + ':' + value + '"]', lib ) ) {
						setFilter( group + ':' + value, true );
					}
				} );
			} );
			if ( saved.s && $( '[data-vsfy-sort="' + saved.s + '"]', lib ) ) {
				sortBy = saved.s;
			}
			setView( 'list' === saved.v ? 'list' : 'grid' );
		}() );
		// From the "Sources" view: the videos of one source, without the filters left from before.
		( function fromSource() {
			var src = new URLSearchParams( window.location.search ).get( 'src' );
			var opt = src ? $$( '[data-vsfy-f]', lib ).filter( function ( b ) {
				return b.getAttribute( 'data-vsfy-f' ) === 'source:' + src;
			} )[ 0 ] : null;
			if ( ! opt ) {
				return;
			}
			$$( '[data-vsfy-f][aria-pressed="true"]', lib ).forEach( function ( b ) {
				setFilter( b.getAttribute( 'data-vsfy-f' ), false );
			} );
			setFilter( 'source:' + src, true );
		}() );

		lib.addEventListener( 'click', function ( e ) {
			var opt = e.target.closest( '[data-vsfy-f]' );
			if ( opt ) {
				setFilter( opt.getAttribute( 'data-vsfy-f' ), opt.getAttribute( 'aria-pressed' ) !== 'true' );
				filter();
				return;
			}
			var un = e.target.closest( '[data-vsfy-unf]' );
			if ( un ) {
				var key = un.getAttribute( 'data-vsfy-unf' );
				if ( '*' === key ) {
					$$( '[data-vsfy-f][aria-pressed="true"]', lib ).forEach( function ( b ) {
						setFilter( b.getAttribute( 'data-vsfy-f' ), false );
					} );
				} else {
					setFilter( key, false );
				}
				filter();
				return;
			}
			var ftoggle = e.target.closest( '[data-vsfy-ftoggle]' );
			if ( ftoggle ) {
				var opened = ftoggle.getAttribute( 'aria-expanded' ) !== 'true';
				ftoggle.setAttribute( 'aria-expanded', opened ? 'true' : 'false' );
				ftoggle.closest( '.vsfya-lib-side' ).classList.toggle( 'is-open', opened );
				return;
			}
			var more = e.target.closest( '[data-vsfy-fmore]' );
			if ( more ) {
				var open = more.getAttribute( 'aria-expanded' ) !== 'true';
				more.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				more.closest( '[data-vsfy-fgroup]' ).classList.toggle( 'is-open', open );
				more.textContent = open ? ( i18n.libLess || '–' ) : more.getAttribute( 'data-label' ) || more.textContent;
				return;
			}
			var view = e.target.closest( '[data-vsfy-view]' );
			if ( view ) {
				setView( view.getAttribute( 'data-vsfy-view' ) );
				remember();
				return;
			}
			var menu = $( '[data-vsfy-lib-sortmenu]', lib );
			var opener = e.target.closest( '[data-vsfy-lib-sort]' );
			if ( opener ) {
				menu.hidden = ! menu.hidden;
				opener.setAttribute( 'aria-expanded', menu.hidden ? 'false' : 'true' );
				if ( ! menu.hidden ) {
					$( '[aria-checked="true"]', menu ).focus();
				}
				return;
			}
			var s = e.target.closest( '[data-vsfy-sort]' );
			if ( s ) {
				sortBy = s.getAttribute( 'data-vsfy-sort' );
				closeSort( true );
				sort();
				remember();
			}
		} );
		function closeSort( refocus ) {
			var menu = $( '[data-vsfy-lib-sortmenu]', lib );
			var opener = $( '[data-vsfy-lib-sort]', lib );
			if ( ! menu || menu.hidden ) {
				return;
			}
			menu.hidden = true;
			opener.setAttribute( 'aria-expanded', 'false' );
			if ( refocus ) {
				opener.focus();
			}
		}
		document.addEventListener( 'mousedown', function ( e ) {
			if ( ! e.target.closest( '.vsfya-lib-sortwrap' ) ) {
				closeSort( false );
			}
		} );
		// The sort menu by keyboard: arrows move, Home/End jump, Escape closes, Tab leaves it.
		$( '[data-vsfy-lib-sortmenu]', lib ).addEventListener( 'keydown', function ( e ) {
			var items = $$( '[data-vsfy-sort]', this );
			var at = items.indexOf( document.activeElement );
			if ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) {
				e.preventDefault();
				items[ ( at + ( 'ArrowDown' === e.key ? 1 : items.length - 1 ) ) % items.length ].focus();
			} else if ( 'Home' === e.key || 'End' === e.key ) {
				e.preventDefault();
				items[ 'Home' === e.key ? 0 : items.length - 1 ].focus();
			} else if ( 'Escape' === e.key ) {
				e.preventDefault();
				e.stopPropagation();
				closeSort( true );
			} else if ( 'Tab' === e.key ) {
				closeSort( false );
			}
		} );
		$$( '[data-vsfy-fmore]', lib ).forEach( function ( b ) {
			b.setAttribute( 'data-label', b.textContent );
		} );
		// The bar stands at the bottom in the middle of the video column, also when there are few videos.
		var main = $( '.vsfya-lib-main', lib ) || lib;
		function placeBar() {
			var r = main.getBoundingClientRect();
			bar.style.setProperty( '--vsfya-sel-x', Math.round( r.left + r.width / 2 ) + 'px' );
		}
		window.addEventListener( 'resize', function () {
			if ( ! bar.hidden ) {
				placeBar();
			}
		} );
		var allBtn = $( '[data-vsfy-lib-do="all"]', lib );
		function shownTiles() {
			return tiles.filter( function ( t ) {
				return ! t.hidden;
			} );
		}
		function update() {
			var p = picked();
			if ( p.length && bar.hidden ) {
				placeBar();
			}
			bar.hidden = ! p.length;
			lib.classList.toggle( 'has-picks', p.length > 0 );
			if ( allBtn ) {
				var shown = shownTiles();
				var every = shown.length > 0 && shown.every( function ( t ) {
					return t.classList.contains( 'is-picked' );
				} );
				$( 'span', allBtn ).textContent = every ? ( i18n.libUnpick || 'Clear selection' ) : ( i18n.libAll || 'Select all' );
				allBtn.hidden = ! shown.length;
			}
			$( '[data-vsfy-lib-n]', bar ).textContent = p.length;
			var allHidden = p.length && p.every( function ( t ) {
				return t.classList.contains( 'is-hidden' );
			} );
			$( '[data-vsfy-lib-do="hide"] span', bar ).textContent = allHidden ? i18n.libShow : i18n.libHide;
			$( '[data-vsfy-lib-do="forget"]', bar ).hidden = ! p.length;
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
		var gals = JSON.parse( lib.getAttribute( 'data-gals' ) || '[]' );
		function galOf( slug ) {
			for ( var k = 0; k < gals.length; k++ ) {
				if ( gals[ k ].slug === slug ) {
					return gals[ k ];
				}
			}
			return null;
		}
		function words( t, attr ) {
			return ( t.getAttribute( attr ) || '' ).split( ' ' ).filter( Boolean );
		}
		// The button on a card: "In no gallery", the one gallery's name, or how many.
		function drawIn( t ) {
			var inG = words( t, 'data-galleries' );
			var btn = $( '[data-vsfy-vid-add]', t );
			var names = inG.map( function ( s ) {
				var g = galOf( s );
				return g ? g.name : s;
			} );
			t.setAttribute( 'data-used', inG.length ? '1' : '0' );
			t.setAttribute( 'data-gnames', JSON.stringify( names ) );
			if ( ! btn ) {
				return;
			}
			btn.classList.toggle( 'is-none', ! inG.length );
			btn.title = inG.length ? names.join( ', ' ) : i18n.libPickTo;
			var ic = btn.querySelector( 'svg' );
			var grid = '<rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="11" y="3" width="6" height="6" rx="1.5"/><rect x="3" y="11" width="6" height="6" rx="1.5"/><rect x="11" y="11" width="6" height="6" rx="1.5"/>';
			var plus = '<path d="M10 4v12M4 10h12"/>';
			if ( ic ) {
				ic.innerHTML = inG.length ? grid : plus;
			}
			$( 'span', btn ).textContent = ! inG.length ? i18n.libInNone : ( 1 === inG.length ? names[ 0 ] : i18n.libInN.replace( '%d', inG.length ) );
		}
		function setIn( t, slug, on, byHand ) {
			var inG = words( t, 'data-galleries' );
			var hand = words( t, 'data-hand' );
			var fromSrc = inG.indexOf( slug ) !== -1 && hand.indexOf( slug ) === -1;
			if ( on ) {
				if ( inG.indexOf( slug ) === -1 ) {
					inG.push( slug );
				}
				if ( byHand && hand.indexOf( slug ) === -1 ) {
					hand.push( slug );
				}
			} else {
				hand = hand.filter( function ( s ) {
					return s !== slug;
				} );
				if ( ! fromSrc ) {
					inG = inG.filter( function ( s ) {
						return s !== slug;
					} );
				}
			}
			t.setAttribute( 'data-galleries', inG.join( ' ' ) );
			t.setAttribute( 'data-hand', hand.join( ' ' ) );
			drawIn( t );
		}
		function markIn( list, name, url, slug ) {
			list.forEach( function ( t ) {
				setIn( t, slug, true, true );
			} );
			filter();
		}
		// One card: every gallery the video is in, and every gallery that takes single videos – with ticks.
		function galMenu( btn, t ) {
			$$( '.vsfya-ask' ).forEach( function ( el ) {
				el.remove();
			} );
			var box = document.createElement( 'div' );
			box.className = 'vsfya-ask vsfya-pickto vsfya-galmenu';
			box.setAttribute( 'role', 'dialog' );
			box.setAttribute( 'aria-label', i18n.libInGals );
			box.innerHTML = '<div class="vsfya-galmenu-head"><strong></strong><small></small></div><label class="vsfya-galmenu-find" hidden><input type="search" autocomplete="off"></label><div class="vsfya-pickto-list"></div><div class="vsfya-galmenu-foot"><button type="button" class="vsfya-galmenu-out"></button></div>';
			box.querySelector( 'strong' ).textContent = i18n.libInGals;
			var wrap = $( '.vsfya-pickto-list', box );
			var find = $( '.vsfya-galmenu-find', box );
			var findIn = $( 'input', find );
			findIn.placeholder = i18n.libFindGal;
			findIn.setAttribute( 'aria-label', i18n.libFindGal );
			find.insertAdjacentHTML( 'afterbegin', icon( '<circle cx="9" cy="9" r="5.5"/><path d="m13 13 4 4"/>' ) );
			var outAll = $( '.vsfya-galmenu-out', box );
			outAll.textContent = i18n.libOutAll;
			var busy = false;
			findIn.addEventListener( 'input', function () {
				rows();
			} );
			outAll.addEventListener( 'click', function () {
				var hand = words( t, 'data-hand' );
				if ( ! hand.length || busy ) {
					return;
				}
				busy = true;
				outAll.disabled = true;
				var id = t.getAttribute( 'data-vsfy-vid' );
				hand.reduce( function ( chain, slug ) {
					return chain.then( function () {
						return libPost( 'remove', { ids: [ id ], slug: slug } ).then( function () {
							var g = galOf( slug );
							if ( g ) {
								g.videos = Math.max( 0, ( g.videos || 1 ) - 1 );
							}
							setIn( t, slug, false, true );
						} );
					} );
				}, Promise.resolve() ).then( function () {
					toast( i18n.libOutDone.replace( '%d', hand.length ) );
				}, fail ).then( function () {
					busy = false;
					filter();
					rows();
				} );
			} );
			function rows() {
				wrap.innerHTML = '';
				var inG = words( t, 'data-galleries' );
				var hand = words( t, 'data-hand' );
				var all = gals.filter( function ( g ) {
					return g.own || inG.indexOf( g.slug ) !== -1;
				} );
				// What the video is in comes first.
				all.sort( function ( a, b ) {
					return ( inG.indexOf( b.slug ) !== -1 ) - ( inG.indexOf( a.slug ) !== -1 );
				} );
				$( 'small', box ).textContent = i18n.libInOf.replace( '%1$d', inG.length ).replace( '%2$d', all.length );
				find.hidden = all.length < 7;
				outAll.disabled = ! hand.length || busy;
				var q = findIn.value.trim().toLowerCase();
				var shown = q ? all.filter( function ( g ) {
					return g.name.toLowerCase().indexOf( q ) !== -1;
				} ) : all;
				if ( ! all.length ) {
					var p = document.createElement( 'p' );
					p.textContent = i18n.libNoOwn;
					wrap.appendChild( p );
					return;
				}
				shown.forEach( function ( g ) {
					var isIn = inG.indexOf( g.slug ) !== -1;
					var fixed = isIn && ( ! g.own || hand.indexOf( g.slug ) === -1 );
					var row = document.createElement( 'div' );
					row.className = 'vsfya-galmenu-row' + ( isIn ? ' is-in' : '' );
					var lab = document.createElement( 'label' );
					lab.innerHTML = '<input type="checkbox"><span class="vsfya-galmenu-pic"></span><span class="vsfya-galmenu-txt"><b></b><small></small></span>';
					var cb = lab.firstChild;
					cb.checked = isIn;
					cb.disabled = fixed || busy;
					var pic = $( '.vsfya-galmenu-pic', lab );
					if ( g.thumb ) {
						pic.style.backgroundImage = 'url("' + g.thumb.replace( /"/g, '%22' ) + '")';
					} else {
						pic.innerHTML = g.icon || '';
					}
					$( 'b', lab ).textContent = g.name;
					var meta = $( 'small', lab );
					meta.innerHTML = g.icon || '';
					meta.appendChild( document.createTextNode( ( 1 === g.videos ? i18n.libCountOne : ( i18n.libCount || '%d' ).replace( '%d', g.videos || 0 ) ) + ( g.layout ? ' · ' + g.layout : '' ) + ( fixed ? ' · ' + i18n.libFromSrc : '' ) ) );
					var open = document.createElement( 'a' );
					open.href = g.url;
					open.className = 'vsfya-galmenu-open';
					open.title = i18n.libOpenGal;
					open.setAttribute( 'aria-label', i18n.libOpenGal + ': ' + g.name );
					open.innerHTML = icon( '<path d="M8 5h7v7M15 5l-9 9"/>' );
					row.appendChild( lab );
					row.appendChild( open );
					cb.addEventListener( 'change', function () {
						cb.disabled = true;
						var on = cb.checked;
						libPost( on ? 'add' : 'remove', { ids: [ t.getAttribute( 'data-vsfy-vid' ) ], slug: g.slug } ).then( function ( data ) {
							if ( on && ! data.added && data.left ) {
								throw new Error( i18n.libLeft.replace( '%1$d', data.left ).replace( '%2$d', cfg.maxManual ) );
							}
							g.videos = Math.max( 0, ( g.videos || 0 ) + ( on ? ( data.added ? 1 : 0 ) : -1 ) );
							setIn( t, g.slug, on, true );
							filter();
							toast( on ? i18n.libAdded.replace( '%1$d', 1 ).replace( '%2$s', g.name ) : i18n.libTakenOut.replace( '%s', g.name ) );
							rows();
						}, function ( err ) {
							cb.checked = ! on;
							cb.disabled = false;
							fail( err );
						} );
					} );
					wrap.appendChild( row );
				} );
			}
			rows();
			lib.appendChild( box );
			// A dropdown: it hangs on its button and moves with it when the page scrolls; once the button is gone, it closes.
			var r0 = btn.getBoundingClientRect();
			var below = r0.bottom + 8 + box.offsetHeight <= window.innerHeight - 12 || r0.top - box.offsetHeight - 10 < 12;
			function place() {
				var r = btn.getBoundingClientRect();
				if ( r.bottom < 0 || r.top > window.innerHeight ) {
					close();
					return;
				}
				box.style.top = ( below ? r.bottom + 8 : r.top - box.offsetHeight - 10 ) + 'px';
				box.style.left = Math.max( 12, Math.min( r.left, window.innerWidth - box.offsetWidth - 12 ) ) + 'px';
			}
			place();
			window.addEventListener( 'scroll', place, { passive: true } );
			window.addEventListener( 'resize', place );
			function close() {
				window.removeEventListener( 'scroll', place );
				window.removeEventListener( 'resize', place );
				box.remove();
				document.removeEventListener( 'keydown', onKey );
				document.removeEventListener( 'mousedown', onOut );
			}
			function onKey( ev ) {
				if ( 'Escape' === ev.key ) {
					close();
					btn.focus();
				}
			}
			function onOut( ev ) {
				if ( ! box.contains( ev.target ) && ! btn.contains( ev.target ) ) {
					close();
				}
			}
			document.addEventListener( 'keydown', onKey );
			document.addEventListener( 'mousedown', onOut );
			var first = box.querySelector( 'input:not(:disabled)' );
			if ( first ) {
				first.focus();
			}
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
							markIn( list, data.name, data.url, g.slug );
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
			// Above the button when there is room (the selection bar sits at the bottom), else below it.
			box.style.top = ( r.top - box.offsetHeight - 10 >= 12 ? r.top - box.offsetHeight - 10 : Math.min( r.bottom + 8, window.innerHeight - box.offsetHeight - 12 ) ) + 'px';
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

		// Typing re-counts every option against all videos: wait for a short pause.
		var typing = 0;
		q.addEventListener( 'input', function () {
			clearTimeout( typing );
			typing = setTimeout( filter, 120 );
		} );
		sort();
		filter();
		lib.addEventListener( 'click', function ( e ) {
			// "In no gallery" on a card: pick a gallery for just this video.
			var addTo = e.target.closest( '[data-vsfy-vid-add]' );
			if ( addTo ) {
				var card = addTo.closest( '[data-vsfy-vid]' );
				if ( $( '.vsfya-galmenu' ) ) {
					$( '.vsfya-galmenu' ).remove();
					return;
				}
				galMenu( addTo, card );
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
				case 'all':
					var shownNow = shownTiles();
					var everyPicked = shownNow.every( function ( t ) {
						return t.classList.contains( 'is-picked' );
					} );
					shownNow.forEach( function ( t ) {
						pick( t, ! everyPicked );
					} );
					update();
					break;
				case 'forget':
					// Videos that a gallery shows stay: they would come back with the next refresh anyway.
					var inUse = list.filter( function ( t ) {
						return '1' === t.getAttribute( 'data-used' ) || '1' === t.getAttribute( 'data-live' );
					} );
					var go = list.filter( function ( t ) {
						return inUse.indexOf( t ) === -1;
					} );
					if ( inUse.length && ! act.hasAttribute( 'data-sure' ) ) {
						askForget( act, inUse, go.length );
						break;
					}
					act.removeAttribute( 'data-sure' );
					if ( ! go.length ) {
						break;
					}
					libPost( 'forget', { ids: idsOf( go ) } ).then( function () {
						go.forEach( function ( t ) {
							t.remove();
						} );
						tiles = tiles.filter( function ( t ) {
							return go.indexOf( t ) === -1;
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
		// Removing videos that galleries use: say first that the galleries keep them.
		function askForget( btn, inUse, rest ) {
			$$( '.vsfya-ask' ).forEach( function ( el ) {
				el.remove();
			} );
			var names = [];
			inUse.forEach( function ( t ) {
				JSON.parse( t.getAttribute( 'data-gnames' ) || '[]' ).forEach( function ( n ) {
					if ( -1 === names.indexOf( n ) ) {
						names.push( n );
					}
				} );
			} );
			var shown = names.slice( 0, 3 ).map( function ( n ) {
				return '„' + n + '“';
			} ).join( ', ' ) + ( names.length > 3 ? ' …' : '' );
			var box = document.createElement( 'div' );
			box.className = 'vsfya-ask';
			box.setAttribute( 'role', 'alertdialog' );
			box.innerHTML = '<strong></strong><p></p><div class="vsfya-ask-btns"><button type="button" class="vsfya-btn vsfya-btn--sm" data-no></button><button type="button" class="vsfya-btn vsfya-btn--sm vsfya-btn--danger" data-yes></button></div>';
			box.querySelector( 'strong' ).textContent = 1 === inUse.length ? ( i18n.libUsedOne || '' ) : ( i18n.libUsedTitle || '%d of them are in galleries' ).replace( '%d', inUse.length );
			box.querySelector( 'p' ).textContent = ( names.length ? ( i18n.libUsedText || '%s' ).replace( '%s', shown ) + ' ' : '' ) + ( i18n.libUsedHow || '' );
			box.querySelector( '[data-no]' ).textContent = rest ? ( i18n.cancel || 'Cancel' ) : ( i18n.okay || 'Okay' );
			box.querySelector( '[data-yes]' ).textContent = ( i18n.libRemoveRest || 'Remove the other %d' ).replace( '%d', rest );
			if ( ! rest ) {
				box.querySelector( '[data-yes]' ).remove();
			}
			box.setAttribute( 'aria-label', box.querySelector( 'strong' ).textContent );
			( lib.closest( '.vsfy-admin' ) || document.body ).appendChild( box );
			var r = btn.getBoundingClientRect();
			box.style.top = Math.max( 12, r.top - box.offsetHeight - 10 ) + 'px';
			box.style.left = Math.max( 12, Math.min( r.left + r.width / 2 - box.offsetWidth / 2, window.innerWidth - box.offsetWidth - 12 ) ) + 'px';
			function close() {
				box.remove();
				document.removeEventListener( 'keydown', onKey, true );
				document.removeEventListener( 'mousedown', onOut );
			}
			function onKey( ev ) {
				if ( 'Escape' === ev.key ) {
					ev.stopPropagation();
					close();
					btn.focus();
				}
			}
			function onOut( ev ) {
				if ( ! box.contains( ev.target ) ) {
					close();
				}
			}
			document.addEventListener( 'keydown', onKey, true );
			document.addEventListener( 'mousedown', onOut );
			box.querySelector( '[data-no]' ).addEventListener( 'click', function () {
				close();
				btn.focus();
			} );
			var yes = box.querySelector( '[data-yes]' );
			if ( yes ) {
				yes.addEventListener( 'click', function () {
					close();
					btn.setAttribute( 'data-sure', '1' );
					btn.click();
				} );
			}
			box.querySelector( '[data-no]' ).focus();
		}
	} )();

	// "Own selection": one row per video. The hidden field #vsfy-videos (one link per line) stays what is
	// saved; the rows are drawn from it and write back to it. Same link rule as Devenzi_Video_Feed::video_id().
	( function () {
		var area = document.getElementById( 'vsfy-videos' );
		var rows = $( '[data-vsfy-vrows]' );
		var add = $( '[data-vsfy-vadd]' );
		var addBtn = $( '[data-vsfy-vadd-btn]' );
		var note = $( '[data-vsfy-badlinks]' );
		if ( ! area || ! rows || ! add ) {
			return;
		}
		var idRe = /(?:youtube(?:-nocookie)?\.com\/(?:embed\/|watch\?(?:.*&)?v=|v\/|vi\/|shorts\/|live\/)|youtu\.be\/|ytimg\.com\/vi\/)([A-Za-z0-9_-]{11})|^([A-Za-z0-9_-]{11})$/;
		var meta = {};
		var dragged = null;

		function idOf( line ) {
			var m = String( line ).trim().match( idRe );
			return m ? m[ 1 ] || m[ 2 ] : '';
		}
		function startOf( line ) {
			var m = String( line ).match( /[?&#](?:t|start)=(?:(\d+)h)?(?:(\d+)m)?(\d+)?s?(?:&|$)/ );
			if ( ! m ) {
				return 0;
			}
			return ( +m[ 1 ] || 0 ) * 3600 + ( +m[ 2 ] || 0 ) * 60 + ( +m[ 3 ] || 0 );
		}
		function clock( s ) {
			var h = Math.floor( s / 3600 );
			var m = Math.floor( ( s % 3600 ) / 60 );
			var sec = ( '0' + ( s % 60 ) ).slice( -2 );
			return h ? h + ':' + ( '0' + m ).slice( -2 ) + ':' + sec : m + ':' + sec;
		}
		function lines() {
			return area.value.split( /\n/ ).map( function ( l ) {
				return l.trim();
			} ).filter( Boolean );
		}
		function write( list ) {
			area.value = list.join( '\n' );
			area.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		}
		function say( bad, dup ) {
			var parts = [];
			if ( bad.length ) {
				parts.push( ( i18n.badLinks || '%s' ).replace( '%s', bad.join( ', ' ) ) );
			}
			if ( dup.length ) {
				parts.push( ( i18n.dupLinks || '%s' ).replace( '%s', dup.join( ', ' ) ) );
			}
			if ( note ) {
				note.hidden = ! parts.length;
				note.textContent = parts.join( ' · ' );
			}
		}

		function draw() {
			var list = lines();
			rows.innerHTML = '';
			if ( ! list.length ) {
				var empty = document.createElement( 'li' );
				empty.className = 'vsfya-vrows-empty';
				empty.textContent = i18n.noVideosYet || '';
				rows.appendChild( empty );
				return;
			}
			list.forEach( function ( line, i ) {
				var id = idOf( line );
				var info = meta[ id ] || {};
				var start = startOf( line );
				var li = document.createElement( 'li' );
				li.className = 'vsfya-vrow';
				li.draggable = true;
				li.setAttribute( 'data-i', i );
				li.innerHTML = '<button type="button" class="vsfya-vrow-grip" data-vsfy-vmove>' + icon( '<circle cx="7.5" cy="5" r="1.2"/><circle cx="12.5" cy="5" r="1.2"/><circle cx="7.5" cy="10" r="1.2"/><circle cx="12.5" cy="10" r="1.2"/><circle cx="7.5" cy="15" r="1.2"/><circle cx="12.5" cy="15" r="1.2"/>' ) + '</button>' +
					'<span class="vsfya-vrow-thumb"></span>' +
					'<span class="vsfya-vrow-text"><span class="vsfya-vrow-title"></span><span class="vsfya-vrow-sub"></span></span>' +
					'<button type="button" class="vsfya-vrow-x" data-vsfy-vremove>' + icon( '<path d="M5 5l10 10M15 5 5 15"/>' ) + '</button>';
				var grip = li.querySelector( '[data-vsfy-vmove]' );
				grip.title = i18n.moveVideo || '';
				grip.setAttribute( 'aria-label', ( i18n.moveShort || '%s' ).replace( '%s', info.title || id ) );
				var x = li.querySelector( '[data-vsfy-vremove]' );
				x.title = i18n.removeVideo || '';
				x.setAttribute( 'aria-label', ( i18n.removeShort || '%s' ).replace( '%s', info.title || id ) );
				if ( info.thumb ) {
					var img = document.createElement( 'img' );
					img.alt = '';
					img.loading = 'lazy';
					img.src = info.thumb;
					li.querySelector( '.vsfya-vrow-thumb' ).appendChild( img );
				}
				li.querySelector( '.vsfya-vrow-title' ).textContent = info.title || ( i18n.videoN || 'Video %d' ).replace( '%d', i + 1 );
				li.querySelector( '.vsfya-vrow-sub' ).textContent = id + ( start ? ' · ' + ( i18n.startsAt || '%s' ).replace( '%s', clock( start ) ) : '' );
				rows.appendChild( li );
			} );
		}

		function addFrom( text ) {
			var list = lines();
			var have = list.map( idOf );
			var bad = [];
			var dup = [];
			text.split( /\s+/ ).filter( Boolean ).forEach( function ( part ) {
				var id = idOf( part );
				if ( ! id ) {
					bad.push( part );
				} else if ( have.indexOf( id ) !== -1 ) {
					dup.push( part );
				} else {
					have.push( id );
					list.push( part );
				}
			} );
			say( bad, dup );
			if ( list.length !== lines().length ) {
				write( list );
			}
			return bad;
		}
		// What is no video link stays in the field, so it can be corrected.
		function submitAdd() {
			if ( add.value.trim() ) {
				add.value = addFrom( add.value ).join( ' ' );
			}
		}
		function move( from, to ) {
			var list = lines();
			if ( to < 0 || to >= list.length || from === to ) {
				return;
			}
			list.splice( to, 0, list.splice( from, 1 )[ 0 ] );
			write( list );
		}

		// The add field is not part of the gallery: keep its typing away from autosave and preview.
		[ 'input', 'change' ].forEach( function ( type ) {
			add.addEventListener( type, function ( e ) {
				e.stopPropagation();
			} );
		} );
		add.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault();
				submitAdd();
			}
		} );
		// Pasting into the empty field adds right away, also several links at once; into a half-typed one it just pastes.
		add.addEventListener( 'paste', function ( e ) {
			var text = ( e.clipboardData || window.clipboardData ).getData( 'text' );
			if ( ! add.value.trim() && text && idOf( text.trim().split( /\s+/ )[ 0 ] ) ) {
				e.preventDefault();
				add.value = addFrom( text ).join( ' ' );
			}
		} );
		if ( addBtn ) {
			addBtn.addEventListener( 'click', submitAdd );
		}

		rows.addEventListener( 'click', function ( e ) {
			var x = e.target.closest( '[data-vsfy-vremove]' );
			if ( ! x ) {
				return;
			}
			var i = +x.closest( '[data-i]' ).getAttribute( 'data-i' );
			var list = lines();
			var gone = list.splice( i, 1 )[ 0 ];
			say( [], [] );
			write( list );
			var next = $$( '[data-vsfy-vremove]', rows )[ Math.min( i, list.length - 1 ) ];
			( next || add ).focus();
			// Removing is undone from the toast instead of asked before.
			toast( i18n.videoRemoved || '', function () {
				var now = lines();
				if ( now.map( idOf ).indexOf( idOf( gone ) ) !== -1 ) {
					return; // Added again in the meantime.
				}
				now.splice( Math.min( i, now.length ), 0, gone );
				write( now );
			} );
		} );
		rows.addEventListener( 'keydown', function ( e ) {
			var grip = e.target.closest( '[data-vsfy-vmove]' );
			if ( ! grip || ( 'ArrowUp' !== e.key && 'ArrowDown' !== e.key ) ) {
				return;
			}
			e.preventDefault();
			var i = +grip.closest( '[data-i]' ).getAttribute( 'data-i' );
			var to = 'ArrowUp' === e.key ? i - 1 : i + 1;
			move( i, to );
			var again = $$( '[data-vsfy-vmove]', rows )[ to ];
			if ( again ) {
				again.focus();
				// Says where the video is now, for screen readers.
				var live = $( '[data-vsfy-vlive]' );
				if ( live ) {
					live.textContent = ( i18n.position || '%1$d / %2$d' ).replace( '%1$d', to + 1 ).replace( '%2$d', lines().length );
				}
			}
		} );
		rows.addEventListener( 'dragstart', function ( e ) {
			var li = e.target.closest( '[data-i]' );
			if ( ! li ) {
				return;
			}
			dragged = +li.getAttribute( 'data-i' );
			li.classList.add( 'is-dragging' );
			e.dataTransfer.effectAllowed = 'move';
			e.dataTransfer.setData( 'text/plain', String( dragged ) );
		} );
		rows.addEventListener( 'dragover', function ( e ) {
			if ( null === dragged ) {
				return;
			}
			e.preventDefault();
			$$( '.is-drop', rows ).forEach( function ( r ) {
				r.classList.remove( 'is-drop' );
			} );
			var li = e.target.closest( '[data-i]' );
			if ( li ) {
				li.classList.add( 'is-drop' );
			}
		} );
		rows.addEventListener( 'drop', function ( e ) {
			e.preventDefault();
			var li = e.target.closest( '[data-i]' );
			if ( null !== dragged && li ) {
				move( dragged, +li.getAttribute( 'data-i' ) );
			}
		} );
		rows.addEventListener( 'dragend', function () {
			dragged = null;
			draw();
		} );

		document.addEventListener( 'vsfy:source', function ( e ) {
			var src = e.detail;
			if ( ! src || ! src.items ) {
				return;
			}
			src.items.forEach( function ( item ) {
				meta[ item.id ] = { title: item.title, thumb: item.thumb };
			} );
			fill();
		} );
		// Puts titles and thumbnails into the rows that are there, so focus and a running drag stay.
		function fill() {
			var list = lines();
			$$( '[data-i]', rows ).forEach( function ( li ) {
				var id = idOf( list[ +li.getAttribute( 'data-i' ) ] || '' );
				var info = meta[ id ];
				if ( ! info ) {
					return;
				}
				if ( info.title ) {
					li.querySelector( '.vsfya-vrow-title' ).textContent = info.title;
					li.querySelector( '[data-vsfy-vmove]' ).setAttribute( 'aria-label', ( i18n.moveShort || '%s' ).replace( '%s', info.title ) );
					li.querySelector( '[data-vsfy-vremove]' ).setAttribute( 'aria-label', ( i18n.removeShort || '%s' ).replace( '%s', info.title ) );
				}
				var box = li.querySelector( '.vsfya-vrow-thumb' );
				if ( info.thumb && ! box.querySelector( 'img' ) ) {
					var img = document.createElement( 'img' );
					img.alt = '';
					img.loading = 'lazy';
					img.src = info.thumb;
					box.appendChild( img );
				}
			} );
		}
		area.addEventListener( 'input', draw );

		// Lines that are no video link are dropped on save anyway: name them once and keep them out of the rows.
		var bad = lines().filter( function ( l ) {
			return ! idOf( l );
		} );
		if ( bad.length ) {
			area.value = lines().filter( idOf ).join( '\n' );
		}
		say( bad, [] );
		draw();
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
		// While a word is typed, a button shows that it still has to be added – and that Enter does it.
		var addBtn = document.createElement( 'button' );
		addBtn.type = 'button';
		addBtn.className = 'vsfya-tags-add';
		addBtn.hidden = true;
		addBtn.innerHTML = '<span></span><kbd aria-hidden="true">↵</kbd>';
		addBtn.firstChild.textContent = i18n.addIt || 'Add';
		addBtn.addEventListener( 'mousedown', function ( e ) {
			e.preventDefault(); // keeps the focus in the field
		} );
		addBtn.addEventListener( 'click', function () {
			take();
			typing.focus();
		} );
		box.appendChild( addBtn );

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
			if ( document.activeElement === typing && ! words().length ) {
				typing.placeholder = i18n.addWord || typing.placeholder;
			}
			addBtn.hidden = '' === typing.value.trim();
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
			addBtn.hidden = '' === typing.value.trim();
		} );
		// An empty field explains itself while focused: "Type a word, press Enter".
		typing.addEventListener( 'focus', function () {
			if ( ! words().length ) {
				typing.placeholder = i18n.addWord || typing.placeholder;
			}
		} );
		typing.addEventListener( 'blur', function () {
			take();
			draw();
		} );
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
	var saveFailed = false; // the last save did not work: leaving would lose the change
	var leavingOk = false; // the person chose "Leave anyway" in our popup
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
				saveFailed = false;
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
				saveFailed = true;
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
			freshEmbed( res.url, true );
		};
		// "Add to a page" as the server knows it now: the block and shortcode of a gallery that was just saved for
		// the first time, and the pages that show it.
		function freshEmbed( url, withCode ) {
			return fetch( url, { credentials: 'same-origin' } ).then( function ( r ) {
				return r.text();
			} ).then( function ( html ) {
				var doc = new DOMParser().parseFromString( html, 'text/html' );
				var fresh = doc.querySelector( '[data-vsfy-embed]' );
				var here = $( '[data-vsfy-embed]', form );
				if ( fresh && here && here.innerHTML !== fresh.innerHTML ) {
					here.innerHTML = fresh.innerHTML;
				}
				// The shortcode in the top bar: there from now on.
				var code = doc.querySelector( '[data-vsfs-code]' );
				var chip = $( '[data-vsfs-code]', form );
				if ( withCode && code && chip ) {
					chip.setAttribute( 'data-vsfy-copy', code.getAttribute( 'data-vsfy-copy' ) );
					chip.querySelector( 'code' ).textContent = code.querySelector( 'code' ).textContent;
					chip.hidden = false;
				}
			} ).catch( function () {} );
		}
		// "Change the name in the shortcode": its own request, apart from saving the gallery. The page then goes on
		// under the new name; the old one keeps working on the site.
		form.addEventListener( 'click', function ( e ) {
			var open = e.target.closest( '[data-vsfy-rename-open]' );
			var save = e.target.closest( '[data-vsfy-rename-save]' );
			var cancel = e.target.closest( '[data-vsfy-rename-cancel]' );
			if ( ! open && ! save && ! cancel ) {
				return;
			}
			var box = $( '[data-vsfy-rename]', form );
			var opener = $( '[data-vsfy-rename-open]', form );
			var input = $( '[data-vsfy-rename-input]', form );
			if ( ! box || ! input ) {
				return;
			}
			if ( open || cancel ) {
				box.hidden = !! cancel;
				opener.hidden = ! cancel;
				input.value = form.getAttribute( 'data-slug' ) || '';
				( cancel ? opener : input ).focus();
				if ( open ) {
					input.select();
				}
				return;
			}
			renameGallery( input, save );
		} );
		// Typing the new name is no change to the gallery: it must not start its saving.
		[ 'input', 'change' ].forEach( function ( type ) {
			form.addEventListener( type, function ( e ) {
				if ( e.target.matches && e.target.matches( '[data-vsfy-rename-input]' ) ) {
					e.stopImmediatePropagation();
				}
			}, true );
		} );
		form.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key && e.target.matches( '[data-vsfy-rename-input]' ) ) {
				e.preventDefault();
				renameGallery( e.target, $( '[data-vsfy-rename-save]', form ) );
			} else if ( 'Escape' === e.key && e.target.matches( '[data-vsfy-rename-input]' ) ) {
				e.preventDefault();
				$( '[data-vsfy-rename-cancel]', form ).click();
			}
		} );
		function renameGallery( input, button ) {
			var slug = form.getAttribute( 'data-slug' );
			var want = input.value.trim();
			if ( ! slug || ! cfg.restUrl || button.disabled ) {
				return;
			}
			if ( want === slug ) {
				$( '[data-vsfy-rename-cancel]', form ).click();
				return;
			}
			button.disabled = true;
			restFetch( cfg.restUrl + 'galleries/' + slug + '/rename', {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: new URLSearchParams( { to: want } ).toString()
			} ).then( function ( r ) {
				return r.json().then( function ( data ) {
					if ( ! r.ok ) {
						throw new Error( ( data && data.message ) || i18n.saveError );
					}
					return data;
				} );
			} ).then( function ( res ) {
				adopt( res );
				toast( i18n.renamed );
				// The block that opened the studio takes the new name.
				form.dispatchEvent( new CustomEvent( 'vsfy-saved', { detail: { slug: res.slug, dirty: dirty, renamed: slug } } ) );
			} ).catch( function ( err ) {
				button.disabled = false;
				toast( err.message, null, true );
				input.focus();
			} );
		}
		// Back from the editor (another tab, or the browser's "Back" out of its cache): the page that was just
		// made or published shows under "Used on" right away, with its "View" link.
		var embedSeen = 0;
		function embedAgain() {
			if ( ! form.getAttribute( 'data-slug' ) || Date.now() - embedSeen < 4000 ) {
				return;
			}
			embedSeen = Date.now();
			freshEmbed( location.href, false );
		}
		document.addEventListener( 'visibilitychange', function () {
			if ( 'visible' === document.visibilityState ) {
				embedAgain();
			}
		} );
		window.addEventListener( 'pageshow', function ( e ) {
			if ( e.persisted ) {
				embedAgain();
			}
		} );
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
	// Leaving only needs a warning when a change would really be lost: a pending save is sent on leaving
	// (pagehide, keepalive), and a new gallery without videos has nothing to save yet.
	function loseOnLeave() {
		if ( ! dirty || leavingOk || ! ( form.getAttribute( 'data-slug' ) || sourceOk ) ) {
			return false;
		}
		return saveFailed || ( 'undefined' !== typeof asking && asking ) || new URLSearchParams( new FormData( form ) ).toString().length > 60000;
	}
	// The browser's own warning cannot be styled; it only comes for closing the tab while a change is lost.
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( loseOnLeave() ) {
			e.preventDefault();
			e.returnValue = i18n.leave || '';
		}
	} );
	// Links inside the plugin ask with our own popup instead.
	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest && e.target.closest( 'a[href]' );
		if ( ! a || a.target || e.ctrlKey || e.metaKey || e.shiftKey || /^(#|javascript:)/.test( a.getAttribute( 'href' ) ) || ! loseOnLeave() ) {
			return;
		}
		e.preventDefault();
		askLeave( a );
	} );
	function askLeave( a ) {
		$$( '.vsfya-ask' ).forEach( function ( el ) {
			el.remove();
		} );
		var box = document.createElement( 'div' );
		box.className = 'vsfya-ask';
		box.setAttribute( 'role', 'alertdialog' );
		box.innerHTML = '<strong></strong><p></p><div class="vsfya-ask-btns"><button type="button" class="vsfya-btn vsfya-btn--sm" data-go></button><button type="button" class="vsfya-btn vsfya-btn--sm vsfya-btn--primary" data-stay></button></div>';
		box.querySelector( 'strong' ).textContent = i18n.leaveTitle || '';
		box.querySelector( 'p' ).textContent = i18n.leaveText || '';
		box.querySelector( '[data-go]' ).textContent = i18n.leaveGo || 'Leave anyway';
		box.querySelector( '[data-stay]' ).textContent = i18n.leaveStay || 'Stay';
		box.setAttribute( 'aria-label', box.querySelector( 'strong' ).textContent );
		( document.querySelector( '.vsfy-admin' ) || document.body ).appendChild( box ); // inside, for the button styles
		var r = a.getBoundingClientRect();
		box.style.top = Math.min( r.bottom + 8, window.innerHeight - box.offsetHeight - 12 ) + 'px';
		box.style.left = Math.max( 12, Math.min( r.left, window.innerWidth - box.offsetWidth - 12 ) ) + 'px';
		var stay = box.querySelector( '[data-stay]' );
		stay.focus();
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
			if ( ! box.contains( ev.target ) ) {
				close();
			}
		}
		document.addEventListener( 'keydown', onKey );
		document.addEventListener( 'mousedown', onOut );
		stay.addEventListener( 'click', function () {
			close();
			form.dispatchEvent( new Event( 'submit', { cancelable: true } ) );
		} );
		box.querySelector( '[data-go]' ).addEventListener( 'click', function () {
			leavingOk = true;
			location.href = a.href;
		} );
	}

	// "Own selection" only knows date and views of videos that were in a feed: say when some cannot be sorted.
	var lastSource = null;
	function orderNote() {
		var note = $( '[data-vsfy-order-note]', form );
		var source = $( '[data-vsfy-source]:checked', form );
		var order = $( 'input[name$="[order]"]:checked', form );
		if ( ! note ) {
			return;
		}
		var key = order && { newest: 'dated', oldest: 'dated', views: 'views' }[ order.value ];
		var items = lastSource && lastSource.items ? lastSource.items : [];
		// The videos of a channel or playlist bring both; only the ones added by hand can lack them.
		var list = $( 'textarea[name$="[videos]"]', form );
		var byHand = list ? list.value : '';
		var missing = key && source && items.some( function ( item ) {
			return ! item[ key ] && ( 'manual' === source.value || byHand.indexOf( item.id ) >= 0 );
		} );
		note.hidden = ! missing;
		note.textContent = missing ? ( 'views' === key ? i18n.noViews : i18n.noDate ) || '' : '';
		// Under the list of videos added by hand: why some show no date or description.
		var bare = $( '[data-vsfy-singles-bare]', form );
		if ( bare ) {
			bare.hidden = ! ( source && items.some( function ( item ) {
				return ! item.dated && ( 'manual' === source.value || byHand.indexOf( item.id ) >= 0 );
			} ) );
		}
	}
	form.addEventListener( 'change', function ( e ) {
		if ( e.target.matches( 'input[name$="[order]"], [data-vsfy-source]' ) ) {
			orderNote();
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
		// "Own selection" has no source order, but the order of the list.
		var keep = $( 'input[name$="[order]"][value="source"] + span', form );
		if ( keep && keep.lastChild && 3 === keep.lastChild.nodeType ) {
			keep.lastChild.nodeValue = 'manual' === checked.value ? ( i18n.orderList || keep.lastChild.nodeValue ) : ( i18n.orderSource || keep.lastChild.nodeValue );
		}
		// A design topic with nothing left for this source (e.g. "Extras" without a channel) goes away, with its rail button.
		$$( '.vsfs-sect[data-topic]', form ).forEach( function ( sect ) {
			var empty = ! Array.prototype.some.call( sect.children, function ( child ) {
				return ! child.classList.contains( 'vsfs-sh' ) && ! child.hidden;
			} );
			sect.hidden = empty;
			var rail = $( '[data-rail="' + sect.getAttribute( 'data-topic' ) + '"]', form );
			if ( rail ) {
				rail.hidden = empty;
			}
		} );
		dockFound();
	}
	// What YouTube found belongs right under the field it was typed into: the message moves to the field of the
	// chosen source (or to the end of its panel when that has no field).
	function dockFound() {
		var found = $( '[data-vsfy-found]', form );
		var panel = $$( '[data-vsfy-src-box] > [data-vsfy-panel]', form ).filter( function ( p ) {
			return ! p.hidden;
		} )[ 0 ];
		if ( ! found || ! panel ) {
			return;
		}
		var field = $( '.vsfya-input', panel );
		if ( field && field.nextElementSibling !== found ) {
			field.parentNode.insertBefore( found, field.nextSibling );
		} else if ( ! field && found.parentNode !== panel ) {
			panel.appendChild( found );
		}
	}
	updatePanels();

	// The source is a state, not three tabs side by side: once the gallery has videos, only the chosen source
	// shows, with "Change". The three choices come back for changing it, with a word on what that replaces.
	var srcNow = $( '[data-vsfy-src-now]', form );
	var srcTiles = $( '[data-vsfy-src-tiles]', form );
	var srcWarn = $( '[data-vsfy-src-warn]', form );
	var srcBtn = $( '[data-vsfy-src-change]', form );
	var srcChoosing = false;
	function paintSource() {
		var checked = $( '[data-vsfy-source]:checked', form );
		if ( ! srcNow || ! srcTiles || ! checked ) {
			return;
		}
		// The gallery made on install has a name and a place, but no source yet: it is as open as a new one.
		var settled = sourceOk || ( !! form.getAttribute( 'data-slug' ) && '1' === form.getAttribute( 'data-configured' ) );
		// Its shortcode is worth showing once there is something to show.
		var chip = $( '[data-vsfs-code]', form );
		if ( chip && form.getAttribute( 'data-slug' ) ) {
			chip.hidden = ! settled;
		}
		srcNow.hidden = ! settled;
		srcTiles.hidden = settled && ! srcChoosing;
		var mine = $( '[data-vsfy-src-mine]', form );
		if ( mine ) {
			mine.hidden = srcTiles.hidden;
		}
		// The field, its help and what was found always stay in view: nothing in the frame goes away.
		var srcBox = $( '[data-vsfy-src-box]', form );
		if ( srcBox ) {
			srcBox.classList.toggle( 'is-settled', settled );
			srcBox.classList.toggle( 'is-choosing', settled && srcChoosing );
		}
		if ( srcWarn ) {
			srcWarn.hidden = ! ( settled && srcChoosing );
		}
		// A channel or playlist first needs its own videos; single videos on top come after that.
		var singles = $( '[data-vsfy-singles]', form );
		if ( singles ) {
			singles.classList.toggle( 'is-waiting', ! settled && 'manual' !== checked.value );
		}
		if ( ! settled ) {
			return;
		}
		var tile = checked.closest( 'label' );
		var ic = $( '.vsfya-tile-ic', tile );
		$( '[data-vsfy-src-ic]', srcNow ).innerHTML = ic ? ic.innerHTML : '';
		// While choosing, the three tiles below name the sources: the line only says what is being done.
		$( '[data-vsfy-src-name]', srcNow ).textContent = srcChoosing ? i18n.srcPick || '' : $( 'strong', tile ).textContent;
		var what = '';
		if ( lastSource && lastSource.ok ) {
			what = 'manual' === checked.value
				? ( 1 === lastSource.count ? i18n.srcOne || '' : i18n.srcMany || '' ).replace( '%d', lastSource.count )
				: lastSource.label || '';
		}
		$( '[data-vsfy-src-what]', srcNow ).textContent = srcChoosing ? '' : what || $( 'small', tile ).textContent;
		if ( srcBtn ) {
			srcBtn.textContent = srcChoosing ? i18n.srcCancel || 'Cancel' : i18n.srcChange || 'Change';
			srcBtn.setAttribute( 'aria-expanded', srcChoosing ? 'true' : 'false' );
		}
	}
	if ( srcBtn ) {
		srcBtn.addEventListener( 'click', function () {
			srcChoosing = ! srcChoosing;
			paintSource();
			var checked = $( '[data-vsfy-source]:checked', form );
			if ( srcChoosing && checked ) {
				checked.focus();
			}
		} );
	}
	// One of the sources the site loads already: the tile, the field and what to show, as if typed.
	function pickSource( pick ) {
		var content = pick.getAttribute( 'data-content' );
		var show = content ? $( 'input[name$="[content]"][value="' + content + '"]', form ) : null;
		if ( show && ! show.checked ) {
			show.checked = true;
			show.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
		srcChoosing = false;
		useSource( pick.getAttribute( 'data-vsfy-pick-source' ), pick.getAttribute( 'data-value' ) );
		paintSource();
	}
	form.addEventListener( 'click', function ( e ) {
		var pick = e.target.closest ? e.target.closest( '[data-vsfy-pick-source]' ) : null;
		if ( pick ) {
			pickSource( pick );
		}
	} );
	// Picking the source that is chosen already is an answer too: the choices close.
	if ( srcTiles ) {
		srcTiles.addEventListener( 'click', function ( e ) {
			if ( srcChoosing && e.target.closest( 'label' ) ) {
				setTimeout( function () {
					if ( srcChoosing ) {
						srcChoosing = false;
						paintSource();
					}
				}, 0 );
			}
		} );
	}
	form.addEventListener( 'change', function ( e ) {
		if ( e.target.matches( '[data-vsfy-source]' ) ) {
			// The answer about the old source no longer describes this one.
			lastSource = null;
			srcChoosing = false;
			paintSource();
		}
	} );
	paintSource();

	var handleHint = $( '[data-vsfy-handle-hint]', form );
	function isHandle( value ) {
		value = String( value || '' ).trim();
		return value !== '' && ! /UC[A-Za-z0-9_-]{22}/.test( value ) && ( value.indexOf( '@' ) !== -1 || /youtube\.com\/c\//i.test( value ) );
	}
	function handleHintShown() {
		return !! handleHint && ! handleHint.hidden;
	}
	// Step 4 of the channel ID steps: what is pasted there goes into the channel field.
	$$( '[data-vsfy-ids-paste]', form || document ).forEach( function ( input ) {
		var target = $( '#vsfy-channel', form );
		var ok = $( '[data-vsfy-ids-ok]', input.closest( 'li' ) );
		input.addEventListener( 'input', function () {
			var v = input.value.trim();
			if ( ! target || ! v ) {
				ok.hidden = true;
				return;
			}
			target.value = v;
			target.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			target.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			ok.hidden = ! /UC[0-9A-Za-z_-]{22}/.test( v );
		} );
	} );
	if ( handleHint ) {
		var channelField = $( '#vsfy-channel', form );
		if ( channelField ) {
			channelField.addEventListener( 'input', function () {
				handleHint.hidden = ! isHandle( channelField.value );
			} );
		}
		// The note says what is wrong right under the field; the steps with pictures open on request.
		var openSteps = $( '[data-vsfy-open-idsteps]', handleHint );
		if ( openSteps ) {
			openSteps.addEventListener( 'click', function () {
				var steps = $( '[data-vsfy-idsteps]', form );
				if ( steps ) {
					steps.open = true;
					steps.scrollIntoView( { block: 'nearest', behavior: 'smooth' } );
				}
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
			var sub = name.match( /^([a-z_]+)\[([a-z_]+)\]\[([a-z0-9_]+)\]$/ );
			if ( sub && sub[ 1 ] === prefix ) {
				out[ sub[ 2 ] ] = out[ sub[ 2 ] ] || {};
				out[ sub[ 2 ] ][ sub[ 3 ] ] = value;
				return;
			}
			var m = name.match( /^([a-z_]+)\[([a-z0-9_]+)\](\[\])?$/ );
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
		if ( /\[(hover|play_style|play_fill|play_shape|play_icon|shadow|preset)]$/.test( changed ) ) {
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

	// A gallery without videos yet: one field for any YouTube link, and the three ways to start. The fields on
	// the left stay the only place where the source is edited; this card fills them and points at them.
	function kindOfLink( text ) {
		var t = String( text ).trim();
		var list = t.match( /[?&]list=([A-Za-z0-9_-]+)/ );
		if ( list && ! /^RD/.test( list[ 1 ] ) ) {
			return 'playlist'; // a mix ("RD…") is no real playlist: then the video counts
		}
		if ( /(?:youtube(?:-nocookie)?\.com\/(?:embed\/|watch\?(?:.*&)?v=|v\/|shorts\/|live\/)|youtu\.be\/)[A-Za-z0-9_-]{11}/.test( t ) ) {
			return 'manual';
		}
		if ( /UC[0-9A-Za-z_-]{22}/.test( t ) || /youtube\.com\/(?:channel\/|c\/|user\/|@)/.test( t ) || /^@[\w.-]+$/.test( t ) ) {
			return 'channel';
		}
		if ( /^PL[0-9A-Za-z_-]{10,}$/.test( t ) ) {
			return 'playlist';
		}
		return /^[A-Za-z0-9_-]{11}$/.test( t ) ? 'manual' : '';
	}
	function pointAt( el ) {
		if ( ! el ) {
			return;
		}
		// What is pointed at may sit in a closed "More …" fold (2.8.0): open it first.
		for ( var fold = el.closest( 'details:not([open])' ); fold; fold = fold.parentElement && fold.parentElement.closest( 'details:not([open])' ) ) {
			fold.open = true;
		}
		var box = el.closest( '.vsfs-scroll' );
		if ( box ) {
			box.scrollTop += el.getBoundingClientRect().top - box.getBoundingClientRect().top - 60;
		} else {
			el.scrollIntoView( { block: 'center' } );
		}
		el.classList.remove( 'vsfs-pointed' );
		void el.offsetWidth;
		el.classList.add( 'vsfs-pointed' );
		setTimeout( function () {
			el.classList.remove( 'vsfs-pointed' );
		}, 2600 );
	}
	function useSource( kind, value, then ) {
		var radio = $( '[data-vsfy-source][value="' + kind + '"]', form );
		if ( ! radio ) {
			return;
		}
		if ( ! radio.checked ) {
			radio.checked = true;
			radio.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
		setTimeout( function () {
			var panel = $( '[data-vsfy-panel="' + kind + '"]', form );
			if ( 'manual' === kind ) {
				var add = $( '[data-vsfy-vadd]', form );
				if ( value && add ) {
					add.value = value;
					$( '[data-vsfy-vadd-btn]', form ).click();
				} else if ( add ) {
					add.focus( { preventScroll: true } );
				}
			} else {
				var field = $( '.vsfya-input', panel );
				if ( field && value ) {
					field.value = value;
					field.dispatchEvent( new Event( 'input', { bubbles: true } ) );
					field.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				} else if ( field ) {
					field.focus( { preventScroll: true } );
				}
			}
			pointAt( panel );
			if ( then ) {
				then();
			}
		}, 60 );
	}
	// A link field with a plus button inside it. Its typing stays away from autosave and preview.
	function linkBox( placeholder, label, submit ) {
		var wrap = document.createElement( 'div' );
		wrap.className = 'vsfya-linkbox';
		wrap.innerHTML = icon( '<path d="M8.5 11.5a3 3 0 0 0 4.2 0l2.6-2.6a3 3 0 0 0-4.2-4.2l-.9.9M11.5 8.5a3 3 0 0 0-4.2 0l-2.6 2.6a3 3 0 0 0 4.2 4.2l.9-.9"/>' )
			+ '<input type="text" autocomplete="off" spellcheck="false"><button type="button" disabled>' + icon( '<path d="M10 4.5v11M4.5 10h11"/>' ) + '</button>';
		var input = $( 'input', wrap );
		var btn = $( 'button', wrap );
		input.placeholder = placeholder;
		input.setAttribute( 'aria-label', label );
		btn.setAttribute( 'aria-label', i18n.addIt || 'Add' );
		btn.title = i18n.addIt || 'Add';
		function go() {
			var v = input.value.trim();
			if ( v ) {
				submit( v, input );
			} else {
				input.focus();
			}
		}
		[ 'input', 'change' ].forEach( function ( type ) {
			input.addEventListener( type, function ( e ) {
				e.stopPropagation();
				btn.disabled = ! input.value.trim();
			} );
		} );
		input.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault();
				go();
			}
		} );
		input.addEventListener( 'paste', function () {
			setTimeout( function () {
				btn.disabled = ! input.value.trim();
				go();
			}, 0 );
		} );
		btn.addEventListener( 'click', go );
		return wrap;
	}

	// "Own selection": the empty slots after the videos take the next link right there.
	function markSlots() {
		var src = $( '[data-vsfy-source]:checked', form );
		var manual = !! src && 'manual' === src.value && !! $( '[data-vsfy-vadd]', form );
		preview.classList.toggle( 'is-manual', manual );
		if ( ! manual ) {
			return;
		}
		$$( '.vsfy-ghost-label', preview ).forEach( function ( l ) {
			l.innerHTML = icon( '<path d="M10 4.5v11M4.5 10h11"/>' ) + '<span></span>';
			$( 'span', l ).textContent = i18n.slotAdd || 'Add a video';
		} );
		$$( '.vsfy-ghost .vsfy-item-title', preview ).forEach( function ( t ) {
			t.textContent = '+ ' + ( i18n.slotAdd || 'Add a video' );
		} );
	}
	function openSlot( ghost ) {
		if ( $( '.vsfya-linkbox', ghost ) ) {
			$( '.vsfya-linkbox input', ghost ).focus();
			return;
		}
		var place = $( '.vsfy-media', ghost ) || $( '.vsfy-item-text', ghost ) || ghost;
		var note = document.createElement( 'span' );
		note.className = 'vsfya-slot-msg';
		var box = linkBox( i18n.slotPh || '', i18n.slotPh || '', function ( v, input ) {
			if ( 'manual' !== kindOfLink( v.split( /\s+/ )[ 0 ] ) ) {
				note.textContent = i18n.slotBad || '';
				input.focus();
				return;
			}
			var add = $( '[data-vsfy-vadd]', form );
			add.value = v;
			$( '[data-vsfy-vadd-btn]', form ).click();
		} );
		place.innerHTML = '';
		place.classList.add( 'is-adding' );
		place.appendChild( box );
		place.appendChild( note );
		$( 'input', box ).focus();
	}
	if ( preview && 'gallery' === kind ) {
		// Capture phase, before the studio's own click handling picks the slot as a video.
		preview.addEventListener( 'click', function ( e ) {
			var ghost = preview.classList.contains( 'is-manual' ) && e.target.closest ? e.target.closest( '.vsfy-ghost' ) : null;
			if ( ! ghost || e.target.closest( '.vsfya-linkbox' ) ) {
				return;
			}
			e.preventDefault();
			e.stopImmediatePropagation();
			openSlot( ghost );
		}, true );
	}

	function startCard( text ) {
		var box = document.createElement( 'div' );
		box.className = 'vsfya-empty is-start';
		box.innerHTML = '<div class="vsfya-empty-ghost" aria-hidden="true"><i></i><i></i><i></i></div>'
			+ '<div class="vsfya-start"><span class="vsfya-empty-ic">' + icon( '<path d="M10 4v12M4 10h12"/>' ) + '</span>'
			+ '<strong></strong><p class="vsfya-start-text"></p>'
			+ '<p class="vsfya-start-msg" hidden></p>'
			+ '<div class="vsfya-start-ways"><span></span></div></div>';
		var msg = $( '.vsfya-start-msg', box );
		$( 'strong', box ).textContent = i18n.startTitle || '';
		$( '.vsfya-start-text', box ).textContent = i18n.startText || text || '';
		$( '.vsfya-start-ways span', box ).textContent = i18n.startOr || '';
		var field = linkBox( 'https://www.youtube.com/…', i18n.startTitle || '', function ( v ) {
			var k = kindOfLink( v );
			// An @name only works with a YouTube API key: say so here, where it was pasted.
			var hint = 'channel' === k && handleHint && isHandle( v ) ? ( i18n.startHandle || '' ) : '';
			msg.hidden = !! k && ! hint;
			msg.textContent = k ? hint : ( i18n.startUnknown || '' );
			if ( k ) {
				useSource( k, v );
			}
		} );
		msg.parentNode.insertBefore( field, msg );
		var ways = $( '.vsfya-start-ways', box );
		function way( label, iconPath, run ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'vsfya-btn vsfya-btn--sm';
			b.innerHTML = icon( iconPath ) + '<span></span>';
			$( 'span', b ).textContent = label;
			b.addEventListener( 'click', run );
			ways.appendChild( b );
		}
		way( i18n.startChannel || 'Channel', '<circle cx="10" cy="7.5" r="3"/><path d="M4.5 17c.8-3 3-4.6 5.5-4.6s4.7 1.6 5.5 4.6"/>', function () {
			useSource( 'channel' );
		} );
		way( i18n.startPlaylist || 'Playlist', '<path d="M3 5h10M3 10h10M3 15h6M15 12v5l3-2.5z"/>', function () {
			useSource( 'playlist' );
		} );
		if ( cfg.libCount > 0 && $( '[data-vsfy-libpick-open]', form ) ) {
			way( ( i18n.startLib || 'From your videos (%d)' ).replace( '%d', cfg.libCount ), '<rect x="3" y="4" width="14" height="12" rx="2"/><path d="m8.5 8 4 2-4 2z"/>', function () {
				useSource( 'manual', '', function () {
					var open = $( '[data-vsfy-libpick-open]', form );
					if ( open && 'true' !== open.getAttribute( 'aria-expanded' ) ) {
						open.click();
					}
				} );
			} );
		}
		// The channels and playlists the site loads already: one click instead of their link again.
		var mine = $$( '[data-vsfy-src-mine] [data-vsfy-pick-source]', form ).slice( 0, 6 );
		if ( mine.length ) {
			var own = document.createElement( 'div' );
			own.className = 'vsfya-start-ways vsfya-start-mine';
			own.innerHTML = '<span></span>';
			$( 'span', own ).textContent = $( '.vsfya-src-mine-h', form ).textContent;
			mine.forEach( function ( pick ) {
				var b = document.createElement( 'button' );
				b.type = 'button';
				b.className = 'vsfya-btn vsfya-btn--sm';
				b.innerHTML = $( '.vsfya-src-pick-img .vsfya-icon', pick ).outerHTML + '<span></span>';
				$( 'span', b ).textContent = pick.getAttribute( 'data-label' ) || $( 'strong', pick ).textContent;
				b.title = $( 'small', pick ).textContent;
				b.addEventListener( 'click', function () {
					pickSource( pick );
				} );
				own.appendChild( b );
			} );
			ways.parentNode.appendChild( own );
		}
		preview.innerHTML = '';
		preview.appendChild( box );
	}

	// The look of the subscribe button only shows while the button is switched on.
	var subCfg = form ? $( '.vsfya-subcfg', form ) : null;
	function syncSub() {
		if ( ! subCfg ) {
			return;
		}
		var src = $( '[data-vsfy-source]:checked', form );
		var flag = $( 'input[name$="[' + ( src && 'playlist' === src.value ? 'pl_subscribe' : 'show_subscribe' ) + ']"]', form );
		subCfg.classList.toggle( 'is-off', ! flag || ! flag.checked );
	}
	if ( subCfg ) {
		form.addEventListener( 'change', syncSub );
		syncSub();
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
		var nameField = $( '#vsfy-name', form );
		if ( nameField && ( ! nameField.value.trim() || nameField.value.trim() === i18n.untitled ) && source.label ) {
			nameField.value = source.label;
			nameField.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		}
		box.innerHTML = icon( '<path d="m5 10.5 3 3 7-7" stroke-width="2.2"/>' ) + '<div><strong></strong><span></span></div>';
		box.querySelector( 'strong' ).textContent = ( i18n.found || 'Found: %s' ).replace( '%s', source.label || '–' );
		box.querySelector( 'span' ).textContent = ( i18n.available || '%d videos' ).replace( '%d', source.count );
	}

	// Pinned videos: hidden fields in [data-vsfy-pins], chips with thumbnail and an "Unpin" button.
	var pinMeta = {};
	function pinIds() {
		return $$( '[data-vsfy-pins] input[data-vsfy-pin]', form ).map( function ( i ) {
			return i.value;
		} );
	}
	function drawPins() {
		var box = $( '[data-vsfy-pins]', form );
		if ( ! box ) {
			return;
		}
		var list = $( '[data-vsfy-pin-list]', box );
		var ids = pinIds();
		list.innerHTML = '';
		ids.forEach( function ( id ) {
			var info = pinMeta[ id ] || {};
			var chip = document.createElement( 'span' );
			chip.className = 'vsfya-pin';
			if ( info.thumb ) {
				var img = document.createElement( 'img' );
				img.src = info.thumb;
				img.alt = '';
				chip.appendChild( img );
			}
			var name = document.createElement( 'span' );
			name.textContent = info.title || id;
			chip.appendChild( name );
			var x = document.createElement( 'button' );
			x.type = 'button';
			x.setAttribute( 'aria-label', ( box.getAttribute( 'data-l-unpin' ) || 'Unpin' ) + ': ' + ( info.title || id ) );
			x.innerHTML = icon( '<path d="m5.5 5.5 9 9M14.5 5.5l-9 9"/>' );
			x.addEventListener( 'click', function () {
				setPin( id, false );
			} );
			chip.appendChild( x );
			list.appendChild( chip );
		} );
		$( '[data-vsfy-pins-empty]', box ).hidden = ids.length > 0;
		markPins();
	}
	function markPins() {
		var ids = pinIds();
		$$( '[data-video]', preview || form ).forEach( function ( el ) {
			var card = el.closest( '.vsfy-card, [data-vsfy-item]' ) || el;
			card.classList.toggle( 'vsfya-is-pinned', ids.indexOf( el.getAttribute( 'data-video' ) ) !== -1 );
		} );
	}
	function setPin( id, on ) {
		var box = $( '[data-vsfy-pins]', form );
		if ( ! box || ! /^[A-Za-z0-9_-]{11}$/.test( id ) ) {
			return;
		}
		var old = $( 'input[data-vsfy-pin][value="' + id + '"]', box );
		if ( on && ! old ) {
			var input = document.createElement( 'input' );
			input.type = 'hidden';
			input.name = 'devenzi_video_gallery[pinned][]';
			input.value = id;
			input.setAttribute( 'data-vsfy-pin', '' );
			$( '[data-vsfy-pin-list]', box ).before( input );
			old = input;
		} else if ( ! on && old ) {
			old.remove();
			old = $( 'input[name$="[pinned][]"]', box );
		}
		drawPins();
		if ( old ) {
			old.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
		schedule( 150 ); // A hidden field does not refresh the preview by itself.
	}
	document.addEventListener( 'vsfy:pin', function ( e ) {
		if ( e.detail ) {
			setPin( e.detail.id, !! e.detail.on );
		}
	} );
	document.addEventListener( 'vsfy:source', function ( e ) {
		( ( e.detail && e.detail.items ) || [] ).forEach( function ( item ) {
			pinMeta[ item.id ] = { title: item.title, thumb: item.thumb };
		} );
		drawPins();
	} );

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

	var dimTimer = 0;
	function refreshPreview() {
		if ( ! preview ) {
			return;
		}
		var body = {};
		if ( kind === 'gallery' ) {
			// "Try it" in the studio: render as on the site, without the empty slots.
			body.site = document.body.classList.contains( 'is-trying' );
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
		// Not "is-loading": the gallery's own stylesheet turns the play button of a loading card into a spinner.
		// Dimmed only when the answer takes a moment, so a quick switch does not flicker.
		clearTimeout( dimTimer );
		dimTimer = setTimeout( function () {
			preview.classList.add( 'is-refreshing' );
		}, 600 );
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
				// The pictures that are already painted move into the new preview, so a switch does not make every
				// thumbnail blink while the browser loads and decodes it again.
				var painted = {};
				$$( 'img', preview ).forEach( function ( img ) {
					var src = img.getAttribute( 'src' );
					if ( src && img.complete && img.naturalWidth ) {
						( painted[ src ] = painted[ src ] || [] ).push( img );
					}
				} );
				preview.innerHTML = res.html;
				$$( 'img', preview ).forEach( function ( img ) {
					var old = ( painted[ img.getAttribute( 'src' ) ] || [] ).shift();
					if ( ! old ) {
						return;
					}
					// The new markup decides every attribute; only the decoded picture is kept.
					Array.prototype.slice.call( old.attributes ).forEach( function ( a ) {
						if ( ! img.hasAttribute( a.name ) ) {
							old.removeAttribute( a.name );
						}
					} );
					Array.prototype.slice.call( img.attributes ).forEach( function ( a ) {
						if ( old.getAttribute( a.name ) !== a.value ) {
							old.setAttribute( a.name, a.value );
						}
					} );
					img.parentNode.replaceChild( old, img );
				} );
				if ( window.DevenziVideo ) {
					window.DevenziVideo.init( preview );
				}
				showChange();
				if ( kind === 'gallery' ) {
					markSlots();
				}
			} else if ( kind === 'gallery' && res && 'start' === res.notice ) {
				startCard( res.message );
			} else {
				message( ( res && res.message ) || i18n.error, res && res.message ? res.notice || 'info' : 'warn' );
			}
			if ( kind === 'gallery' ) {
				showSource( res && res.source );
				showHideList( res && res.source );
				// Titles and thumbnails for the list of "Own selection".
				document.dispatchEvent( new CustomEvent( 'vsfy:source', { detail: ( res && res.source ) || null } ) );
				lastSource = ( res && res.source ) || null;
				orderNote();
				paintSource();
			}
			clearTimeout( dimTimer );
			preview.classList.remove( 'is-refreshing' );
		} ).catch( function ( err ) {
			if ( ! err || err.name !== 'AbortError' ) {
				message( i18n.error, 'warn' );
				clearTimeout( dimTimer );
				preview.classList.remove( 'is-refreshing' );
			}
		} );
	}

	// The studio switched between design and "Try it".
	document.addEventListener( 'vsfs:mode', function () {
		refreshPreview();
	} );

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
		// The compact list starts with the description on (it is most of a row); the switch turns it off again.
		if ( /\[layout\]$/.test( e.target.name || '' ) && 'list' === e.target.value && e.target.checked ) {
			var desc = $( 'input[type=checkbox][name$="[show_desc]"]', form );
			if ( desc && ! desc.checked ) {
				desc.checked = true;
			}
		}
		markDirty( 400 );
		changed = e.target.name || '';
		if ( e.target.matches( '[data-vsfy-source]' ) ) {
			updatePanels();
		}
		// [data-vsfy-refresh]: a hidden field a script fills (e.g. the fields of an own layout, Pro).
		if ( e.target.matches( 'select, input[type=radio], input[type=checkbox], input[type=number], [data-vsfy-refresh]' ) ) {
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
			// Desktop leaves the width to the stylesheet (a website-like column in the studio).
			frame.style.maxWidth = '100%' === btn.getAttribute( 'data-vsfy-device' ) ? '' : btn.getAttribute( 'data-vsfy-device' );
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
		var applying = false;
		var mineBox = $( '[data-vsfy-mine]', form );
		var mineList = $( '[data-vsfy-mine-list]', form );
		var ink = $( '[data-vsfy-ink]', form );
		var inkPick = $( '[data-vsfy-ink-pick]', form );
		var inkHex = $( '[data-vsfy-ink-hex]', form );
		var myColors = [];
		try {
			myColors = JSON.parse( ( mineBox && mineBox.getAttribute( 'data-colors' ) ) || '[]' );
		} catch ( err ) {}

		// Text colour: an empty value means the theme's text colour ("Automatic").
		var syncInk = function () {
			if ( ! ink ) {
				return;
			}
			var value = ink.value.toLowerCase();
			var known = false;
			$$( '[data-vsfy-ink-swatch]', form ).forEach( function ( s ) {
				var on = s.getAttribute( 'data-vsfy-ink-swatch' ) === value;
				s.classList.toggle( 'is-active', on );
				known = known || on;
			} );
			inkPick.parentNode.classList.toggle( 'is-active', ! known );
			if ( value ) {
				inkPick.value = value;
			}
			inkHex.textContent = value || inkHex.getAttribute( 'data-auto' );
		};
		var setInk = function ( value ) {
			ink.value = value;
			syncInk();
			ink.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			ink.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			schedule( 50 );
			form.dispatchEvent( new Event( 'vsfy-change' ) );
		};

		// Single color or gradient. A gradient has two color slots; the swatches color the slot that is chosen.
		var box = $( '[data-vsfy-colorbox]', form );
		var grad = $( '[data-vsfy-grad]', form );
		var gradPick = $( '[data-vsfy-grad-pick]', form );
		var slot = 1;
		var lastGrad = ( grad && grad.value ) || '#ff2e88';
		var isGrad = function () {
			return !! ( grad && grad.value );
		};
		// The "Accent color" tile of the play button shows the color chosen above, a gradient too.
		var fillRow = $( '[data-vsfy-play-fill]', form );
		// The play button tiles show the whole button: their own value with the other two choices as they are now.
		var pbSet = $( '[data-vsfy-pbset]', form );
		var paintButtons = function () {
			if ( ! pbSet ) {
				return;
			}
			var names = { m: 'play_style', s: 'play_shape' };
			var pre = { m: 'vsfya-pm-', s: 'vsfya-ps-' };
			// The other choice stays neutral on every tile (a solid round button): fixed pictures to find one's way by.
			var now = { m: 'solid', s: 'circle' };
			$$( '[data-vsfy-pb]', pbSet ).forEach( function ( b ) {
				var own = b.getAttribute( 'data-vsfy-pb' ).split( ':' );
				b.className = [ 'vsfya-pb' ].concat( Object.keys( names ).map( function ( k ) {
					return pre[ k ] + ( k === own[ 0 ] ? own[ 1 ] : now[ k ] );
				} ) ).join( ' ' );
			} );
		};
		var paintFill = function () {
			paintButtons();
		};
		form.addEventListener( 'input', paintFill );
		form.addEventListener( 'change', paintFill );
		paintFill();
		var paintBox = function () {
			paintFill();
			if ( ! box ) {
				return;
			}
			var on = isGrad();
			box.classList.toggle( 'is-grad', on );
			box.classList.toggle( 'is-slot2', on && 2 === slot );
			box.style.setProperty( '--a1', accent.value );
			box.style.setProperty( '--a2', grad.value || lastGrad );
			$$( '[data-vsfy-mode]', box ).forEach( function ( b ) {
				b.setAttribute( 'aria-pressed', ( 'grad' === b.getAttribute( 'data-vsfy-mode' ) ) === on ? 'true' : 'false' );
			} );
			$$( '[data-vsfy-slot]', box ).forEach( function ( b ) {
				b.classList.toggle( 'is-on', +b.getAttribute( 'data-vsfy-slot' ) === slot );
			} );
			$( '[data-vsfy-slot-hex="1"]', box ).textContent = accent.value;
			$( '[data-vsfy-slot-hex="2"]', box ).textContent = grad.value || lastGrad;
		};
		var setGrad = function ( value ) {
			grad.value = value;
			if ( value ) {
				lastGrad = value;
				gradPick.value = value;
			}
			syncSwatches();
			grad.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			grad.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			schedule( 50 );
			form.dispatchEvent( new Event( 'vsfy-change' ) );
		};
		if ( box && grad ) {
			$$( '[data-vsfy-mode]', box ).forEach( function ( b ) {
				b.addEventListener( 'click', function () {
					var toGrad = 'grad' === b.getAttribute( 'data-vsfy-mode' );
					if ( toGrad === isGrad() ) {
						return;
					}
					slot = toGrad ? 2 : 1;
					setGrad( toGrad ? lastGrad : '' );
				} );
			} );
			$$( '[data-vsfy-slot]', box ).forEach( function ( b ) {
				b.addEventListener( 'click', function () {
					slot = +b.getAttribute( 'data-vsfy-slot' );
					syncSwatches();
				} );
			} );
			gradPick.addEventListener( 'input', function () {
				grad.value = gradPick.value.toLowerCase();
				lastGrad = grad.value;
				syncSwatches();
				grad.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			} );
			gradPick.addEventListener( 'change', function () {
				setGrad( gradPick.value.toLowerCase() );
			} );
			accent.addEventListener( 'input', paintBox );
		}

		var syncSwatches = function () {
			var second = isGrad() && 2 === slot;
			var value = ( second ? grad.value : accent.value ).toLowerCase();
			var known = false;
			$$( '[data-vsfy-swatch]', form ).forEach( function ( s ) {
				var on = s.getAttribute( 'data-vsfy-swatch' ) === value;
				s.classList.toggle( 'is-active', on );
				known = known || on;
			} );
			accent.parentNode.classList.toggle( 'is-active', ! known && ! second );
			if ( gradPick ) {
				gradPick.parentNode.classList.toggle( 'is-active', ! known && second );
			}
			if ( hex ) {
				hex.textContent = value;
			}
			paintBox();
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
					var glyph = f.id ? $( '[data-vsfy-glyph="' + f.id + '"]', form ) : null;
					if ( glyph ) {
						glyph.style.setProperty( '--v', value );
					}
				}
			} );
		};

		// One handler for the fixed swatches and "Your colors" (which grow while working).
		form.addEventListener( 'click', function ( e ) {
			var k = e.target.closest( '[data-vsfy-ink-swatch]' );
			if ( k && ink ) {
				setInk( k.getAttribute( 'data-vsfy-ink-swatch' ) );
				return;
			}
			var s = e.target.closest( '[data-vsfy-swatch]' );
			if ( ! s ) {
				return;
			}
			if ( isGrad() && 2 === slot ) {
				setGrad( s.getAttribute( 'data-vsfy-swatch' ) );
				return;
			}
			accent.value = s.getAttribute( 'data-vsfy-swatch' );
			syncSwatches();
			accent.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			accent.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			schedule( 50 );
			form.dispatchEvent( new Event( 'vsfy-change' ) );
		} );
		accent.addEventListener( 'input', syncSwatches );

		// A colour picked with the colour field is remembered for this person, like in Map Studio.
		// One list for accent and text colour; each row leaves out its own fixed swatches.
		var addMine = function ( box, list, attr, c ) {
			if ( ! list || $( '[' + attr + '="' + c + '"]', box.parentNode ) ) {
				return;
			}
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'vsfya-swatch';
			b.style.setProperty( '--c', c );
			b.setAttribute( attr, c );
			b.title = c;
			b.setAttribute( 'aria-label', c );
			list.insertBefore( b, list.firstChild );
			$$( '[' + attr + ']', list ).slice( 10 ).forEach( function ( x ) {
				x.remove();
			} );
			box.hidden = false;
		};
		var rememberColor = function ( c ) {
			c = String( c || '' ).toLowerCase();
			if ( ! mineList || ! /^#[0-9a-f]{6}$/.test( c ) || -1 !== myColors.indexOf( c ) ) {
				return;
			}
			myColors = [ c ].concat( myColors ).slice( 0, 10 );
			addMine( mineBox, mineList, 'data-vsfy-swatch', c );
			addMine( $( '[data-vsfy-ink-mine]', form ), $( '[data-vsfy-ink-mine-list]', form ), 'data-vsfy-ink-swatch', c );
			syncSwatches();
			syncInk();
			var body = myColors.map( function ( x ) {
				return 'devenzi_video_prefs[colors][]=' + encodeURIComponent( x );
			} ).join( '&' );
			restFetch( cfg.restUrl + 'settings/prefs', {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body
			} ).catch( function () {} );
		};
		accent.addEventListener( 'change', function () {
			if ( ! applying && ! form.vsfyRestoring && ! $( '[data-vsfy-swatch="' + accent.value.toLowerCase() + '"]', form ) ) {
				rememberColor( accent.value );
			}
		} );
		if ( ink ) {
			inkPick.addEventListener( 'input', function () {
				ink.value = inkPick.value.toLowerCase();
				syncInk();
				ink.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			} );
			inkPick.addEventListener( 'change', function () {
				setInk( inkPick.value.toLowerCase() );
				if ( ! $( '[data-vsfy-ink-swatch="' + ink.value + '"]', form ) ) {
					rememberColor( ink.value );
				}
			} );
			ink.addEventListener( 'input', syncInk );
		}

		// Hover effect tiles: pointing at one plays the effect on the first video of the preview.
		var hoverTry = null;
		form.addEventListener( 'mouseover', function ( e ) {
			var pick = e.target.closest( '.vsfya-pick' );
			var input = pick ? $( 'input', pick ) : null;
			var root = $( '.vsfy', preview );
			if ( ! input || ! /\[hover\]$/.test( input.name ) || ! root || ( hoverTry && hoverTry.pick === pick ) ) {
				return;
			}
			if ( hoverTry ) {
				hoverTry.end();
			}
			var card = $( '.vsfy-card, .vsfy-stage', root );
			var cls = root.className;
			root.className = cls.replace( /\bvsfy--hover-\S+/g, '' ) + ' vsfy--hover-' + input.value;
			if ( card ) {
				card.classList.add( 'is-demo' );
			}
			root.dispatchEvent( new CustomEvent( 'vsfy:hover-demo', { bubbles: true, detail: { card: card } } ) );
			hoverTry = {
				pick: pick,
				end: function () {
					root.dispatchEvent( new CustomEvent( 'vsfy:hover-demo', { bubbles: true, detail: { card: null } } ) );
					root.className = cls;
					if ( card ) {
						card.classList.remove( 'is-demo' );
					}
					hoverTry = null;
				}
			};
		} );
		form.addEventListener( 'mouseout', function ( e ) {
			if ( hoverTry && ! hoverTry.pick.contains( e.relatedTarget ) ) {
				hoverTry.end();
			}
		} );
		form.addEventListener( 'change', function ( e ) {
			if ( hoverTry && /\[hover\]$/.test( e.target.name || '' ) ) {
				hoverTry.end();
			}
		} );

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
				syncInk();
				paintFill();
			} );
		} );

		// Any manual change turns the preset into "custom".
		form.addEventListener( 'change', function ( e ) {
			if ( applying || form.vsfyRestoring || e.target.matches( '[data-vsfy-preset], [data-vsfy-accent]' ) ) {
				return;
			}
			// A style world (Pro) is a look of its own on top of the values: it stays when one value changes.
			var current = form.querySelector( '[data-vsfy-preset]:checked' );
			if ( current && current.hasAttribute( 'data-vsfy-preset-keep' ) ) {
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
				syncInk();
				refreshPreview();
				form.dispatchEvent( new Event( 'vsfy-change' ) );
			} );
		}
		form.addEventListener( 'vsfy-filled', function () {
			syncSwatches();
			syncInk();
			$$( 'input[type=range]', form ).forEach( function ( r ) {
				var out = $( '[data-vsfy-output="' + r.id + '"]', form );
				if ( out ) {
					out.textContent = r.value;
				}
				var glyph = $( '[data-vsfy-glyph="' + r.id + '"]', form );
				if ( glyph ) {
					glyph.style.setProperty( '--v', r.value );
				}
			} );
			refreshPreview();
		} );

		// Tabs gallery: the arrows move a gallery up or down; the order of the boxes is the order of the tabs.
		form.addEventListener( 'click', function ( e ) {
			var move = e.target.closest( '[data-vsfy-tab-move]' );
			if ( ! move ) {
				return;
			}
			var row = move.closest( '.vsfya-tab-row' );
			var down = '1' === move.getAttribute( 'data-vsfy-tab-move' );
			var other = down ? row.nextElementSibling : row.previousElementSibling;
			if ( ! other ) {
				return;
			}
			row.parentNode.insertBefore( row, down ? other.nextElementSibling : other );
			move.focus();
			row.querySelector( 'input' ).dispatchEvent( new Event( 'change', { bubbles: true } ) );
		} );
		// "Switch to the grid" at the Shorts wall's image format: picks that layout as if clicked.
		form.addEventListener( 'click', function ( e ) {
			var go = e.target.closest( '[data-vsfy-use-layout]' );
			var radio = go ? $( 'input[name$="[layout]"][value="' + go.getAttribute( 'data-vsfy-use-layout' ) + '"]', form ) : null;
			if ( radio ) {
				radio.checked = true;
				radio.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
		} );
		// Player, single video and list always show 16:9, the Shorts wall 9:16: say so at the image format.
		var ratioNote = $( '[data-vsfy-ratio-note]', form );
		var syncRatio = function () {
			if ( ! ratioNote ) {
				return;
			}
			var picked = $( 'input[name$="[layout]"]:checked', form );
			var layout = picked ? picked.value : previewLayout;
			var kind = 'shorts' === layout ? 'tall' : ( -1 !== [ 'playlist', 'single', 'list' ].indexOf( layout ) ? 'wide' : '' );
			ratioNote.hidden = ! kind;
			ratioNote.textContent = kind ? ratioNote.getAttribute( 'data-' + kind ) : '';
			ratioNote.closest( '[data-vsfy-ratio-row]' ).classList.toggle( 'is-moot', !! kind );
		};
		form.addEventListener( 'change', syncRatio );
		$$( '[data-vsfy-preview-layout]' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', syncRatio );
		} );
		syncRatio();

		// The value and the small glyph at the label follow the slider (also on undo, which fires input).
		$$( 'input[type=range]', form ).forEach( function ( r ) {
			r.addEventListener( 'input', function () {
				var out = $( '[data-vsfy-output="' + r.id + '"]', form );
				if ( out ) {
					out.textContent = r.value;
				}
				var glyph = $( '[data-vsfy-glyph="' + r.id + '"]', form );
				if ( glyph ) {
					glyph.style.setProperty( '--v', r.value );
				}
			} );
		} );

		syncSwatches();
		syncInk();
	}

	refreshPreview();
} )();

// "On 2 pages" in the gallery list: one list open at a time; a click elsewhere or Escape closes it.
( function () {
	function closeAll( except ) {
		Array.prototype.forEach.call( document.querySelectorAll( '.vsfya-gal-pages details[open]' ), function ( d ) {
			if ( d !== except ) {
				d.open = false;
			}
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		closeAll( e.target.closest ? e.target.closest( '.vsfya-gal-pages details' ) : null );
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			closeAll( null );
		}
	} );
} )();

// Hover effects (motion and light are one choice): a click on the chosen tile switches the effect off again, so a
// light picked once can be left without looking for "Nothing" in the other row.
( function () {
	var was = null;
	document.addEventListener( 'pointerdown', function ( e ) {
		var input = e.target.closest ? e.target.closest( '.vsfya-picks--hover .vsfya-pick' ) : null;
		input = input ? input.querySelector( 'input[type=radio]' ) : null;
		was = input && input.checked && 'none' !== input.value ? input : null;
	}, true );
	document.addEventListener( 'click', function ( e ) {
		var pick = e.target.closest ? e.target.closest( '.vsfya-picks--hover .vsfya-pick' ) : null;
		if ( ! pick || ! was || ! pick.contains( was ) || 'INPUT' !== e.target.tagName ) {
			return;
		}
		var off = document.querySelector( 'input[type=radio][name="' + was.name + '"][value="none"]' );
		was = null;
		if ( off ) {
			off.checked = true;
			off.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
	} );
} )();

// "Aura in your colors": its color field shows while it is the chosen hover effect.
( function () {
	function sync() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-vsfy-aura-color]' ), function ( box ) {
			var form = box.closest( 'form' ) || document;
			var on = form.querySelector( '.vsfya-picks--hover input[type=radio][value="aurabrand"]:checked' );
			box.hidden = ! on;
		} );
	}
	document.addEventListener( 'change', function ( e ) {
		if ( e.target && e.target.closest && e.target.closest( '.vsfya-picks--hover' ) ) {
			sync();
		}
	} );
} )();

// The video guide plays in the galleries' own lightbox: youtube-nocookie, nothing before the click. Without the
// lightbox (or with a modifier key) the link opens YouTube as before.
document.addEventListener( 'click', function ( e ) {
	var a = e.target.closest && e.target.closest( '[data-vsfy-tutorial]' );
	if ( ! a || ! window.DevenziVideo || ! window.DevenziVideo.lightbox || e.ctrlKey || e.metaKey || e.shiftKey || e.button ) {
		return;
	}
	e.preventDefault();
	window.DevenziVideo.lightbox( a, [ { id: a.getAttribute( 'data-vsfy-tutorial' ), start: 0, title: a.getAttribute( 'data-title' ) || '', thumb: '', home: a } ], 0, { className: 'vsfy-lightbox--guide' } );
} );

// Welcome picture: a small coverflow. The card in front plays (the lightbox above); a side card, the arrows,
// the dots, the arrow keys or a swipe turn it.
Array.prototype.forEach.call( document.querySelectorAll( '[data-vsfy-flow]' ), function ( flow ) {
	var cards = Array.prototype.slice.call( flow.querySelectorAll( '[data-vsfy-flow-card]' ) );
	var dots = Array.prototype.slice.call( flow.querySelectorAll( '[data-vsfy-flow-to]' ) );
	var n = cards.length;
	var cur = +flow.getAttribute( 'data-current' ) || 0;
	if ( n < 2 ) {
		return;
	}
	function place() {
		cards.forEach( function ( c, i ) {
			var d = ( ( i - cur ) % n + n ) % n;
			var pos = d > n / 2 ? d - n : d;
			c.setAttribute( 'data-pos', pos );
			if ( 'A' === c.tagName ) {
				c.tabIndex = 0 === pos ? 0 : -1;
			}
		} );
		dots.forEach( function ( dot, i ) {
			dot.classList.toggle( 'is-on', i === cur );
			dot.setAttribute( 'aria-current', i === cur ? 'true' : 'false' );
		} );
	}
	function go( to ) {
		cur = ( ( to % n ) + n ) % n;
		place();
	}
	flow.addEventListener( 'click', function ( e ) {
		var card = e.target.closest( '[data-vsfy-flow-card]' );
		var step = e.target.closest( '[data-vsfy-flow-go]' );
		var dot = e.target.closest( '[data-vsfy-flow-to]' );
		if ( step ) {
			go( cur + +step.getAttribute( 'data-vsfy-flow-go' ) );
		} else if ( dot ) {
			go( +dot.getAttribute( 'data-vsfy-flow-to' ) );
		} else if ( card && '0' !== card.getAttribute( 'data-pos' ) ) {
			e.preventDefault();
			e.stopPropagation();
			go( cards.indexOf( card ) );
		}
	} );
	flow.addEventListener( 'keydown', function ( e ) {
		if ( 'ArrowLeft' === e.key || 'ArrowRight' === e.key ) {
			e.preventDefault();
			go( cur + ( 'ArrowLeft' === e.key ? -1 : 1 ) );
		}
	} );
	// A swipe turns it; the click that ends the swipe does not open anything.
	var x0 = null;
	var swiped = 0;
	flow.addEventListener( 'dragstart', function ( e ) {
		e.preventDefault();
	} );
	flow.addEventListener( 'pointerdown', function ( e ) {
		x0 = e.clientX;
	} );
	flow.addEventListener( 'pointerup', function ( e ) {
		if ( null !== x0 && Math.abs( e.clientX - x0 ) > 40 ) {
			go( cur + ( e.clientX < x0 ? 1 : -1 ) );
			swiped = Date.now();
		}
		x0 = null;
	} );
	flow.addEventListener( 'click', function ( e ) {
		if ( Date.now() - swiped < 400 ) {
			e.preventDefault();
			e.stopPropagation();
		}
	}, true );
	place();
} );

// Sources: "+N more" shows the further galleries of a source and goes away; the focus moves to the first of them.
document.addEventListener( 'click', function ( e ) {
	var more = e.target.closest && e.target.closest( '[data-vsfy-src-more]' );
	if ( ! more ) {
		return;
	}
	var first = null;
	Array.prototype.forEach.call( more.parentNode.querySelectorAll( '[hidden]' ), function ( c ) {
		c.hidden = false;
		first = first || c;
	} );
	more.remove();
	if ( first ) {
		first.focus();
	}
} );
