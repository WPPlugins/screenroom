/**
 * Feedback (taken over from Map Studio): a button next to "Add to a page" in the studio and next to "New gallery" on
 * the admin pages opens a small window with one field – no category, no e-mail needed. On the plugins screen,
 * deactivating Screenroom first asks briefly what did not fit (skippable). Nothing is sent without "Send"; messages go
 * through this site's REST route to devenzi.com.
 */
( function () {
	'use strict';

	var conf = window.devenziVideoFeedback || {};
	var __ = window.wp.i18n.__;
	var ICON = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/><path d="M8.5 10.5h7M8.5 13.5h4.5"/></svg>';

	function esc( s ) {
		return String( s ).replace( /[&<>"]/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ];
		} );
	}
	function browser() {
		var ua = navigator.userAgent;
		var m = /(Edg|OPR|Firefox|Chrome|Version)\/(\d+)/.exec( ua );
		var name = ! m ? 'Browser' : ( { Edg: 'Edge', OPR: 'Opera', Version: /Safari/.test( ua ) ? 'Safari' : 'Browser' }[ m[ 1 ] ] || m[ 1 ] );
		var os = /Windows/.test( ua ) ? 'Windows' : ( /iPhone|iPad/.test( ua ) ? 'iOS' : ( /Mac/.test( ua ) ? 'macOS' : ( /Android/.test( ua ) ? 'Android' : ( /Linux/.test( ua ) ? 'Linux' : '' ) ) ) );
		return ( m ? name + ' ' + m[ 2 ] : name ) + ( os ? ', ' + os : '' ) + ', ' + window.innerWidth + '×' + window.innerHeight;
	}
	function send( body ) {
		return window.wp.apiFetch( { path: '/devenzi-video/v1/feedback', method: 'POST', data: Object.assign( { screen: conf.screen, browser: browser() }, body ) } );
	}

	// An update is waiting: say how far behind this version is, maybe the matter is solved there already.
	function hint() {
		var u = conf.update;
		if ( ! u || ! u.text ) {
			return '';
		}
		return '<div class="dvf-update" role="note"><span>' + esc( u.text ) + '</span>'
			+ ( u.url ? '<a class="dvf-update-go" href="' + esc( u.url ) + '">' + esc( u.button ) + '</a>' : '' ) + '</div>';
	}

	// The window: one field, an optional address for an answer, and what goes with it.
	function panel( anchor ) {
		var box = document.createElement( 'div' );
		box.className = 'dvf-panel dvf-panel--pop';
		box.setAttribute( 'role', 'dialog' );
		box.setAttribute( 'aria-label', __( 'Feedback', 'screenroom' ) );
		box.innerHTML = '<div class="dvf-head"><span class="dvf-ic">' + ICON + '</span><div><strong>' + esc( __( 'What bothers you, what is missing?', 'screenroom' ) ) + '</strong>'
			+ '<small>' + esc( __( 'Just write it down – a sentence is enough. Every message is read by a person.', 'screenroom' ) ) + '</small></div>'
			+ '<button type="button" class="dvf-x" aria-label="' + esc( __( 'Close', 'screenroom' ) ) + '">×</button></div>'
			+ hint()
			+ '<textarea class="dvf-text" rows="5" maxlength="5000" placeholder="' + esc( __( 'Something unclear, a bug, an idea …', 'screenroom' ) ) + '"></textarea>'
			+ '<input type="email" class="dvf-text dvf-mail" autocomplete="email" placeholder="' + esc( __( 'Your e-mail, if you would like an answer (optional)', 'screenroom' ) ) + '">'
			+ '<div class="dvf-foot"><small class="dvf-note">' + esc( __( 'Sent with it: Screenroom and WordPress version, language, this screen and your browser – not your site address.', 'screenroom' ) ) + '</small>'
			+ '<button type="button" class="dvf-send">' + esc( __( 'Send', 'screenroom' ) ) + '</button></div>'
			+ '<a class="dvf-forum" href="' + esc( conf.forum ) + '" target="_blank" rel="noopener">' + esc( __( 'Or ask in the public support forum on WordPress.org', 'screenroom' ) ) + ' →</a>';
		document.body.appendChild( box );
		var text = box.querySelector( '.dvf-text' );
		function place() {
			var r = anchor.getBoundingClientRect();
			var w = box.offsetWidth;
			box.style.top = Math.round( r.bottom + 10 ) + 'px';
			box.style.left = Math.round( Math.max( 12, Math.min( window.innerWidth - w - 12, r.right - w ) ) ) + 'px';
		}
		function close() {
			box.remove();
			anchor.classList.remove( 'is-on' );
			anchor.setAttribute( 'aria-expanded', 'false' );
			document.removeEventListener( 'pointerdown', outside, true );
			window.removeEventListener( 'resize', place );
		}
		// A click outside closes the window only while nothing was typed: no text gets lost.
		function outside( e ) {
			if ( ! box.contains( e.target ) && ! anchor.contains( e.target ) && box.isConnected && '' === text.value.trim() ) {
				close();
			}
		}
		place();
		anchor.classList.add( 'is-on' );
		anchor.setAttribute( 'aria-expanded', 'true' );
		text.focus();
		window.addEventListener( 'resize', place );
		document.addEventListener( 'pointerdown', outside, true );
		box.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				e.stopPropagation();
				close();
				anchor.focus();
			} else if ( 'Enter' === e.key && ( e.ctrlKey || e.metaKey ) ) {
				box.querySelector( '.dvf-send' ).click();
			}
		} );
		box.querySelector( '.dvf-x' ).addEventListener( 'click', close );
		var mail = box.querySelector( '.dvf-mail' );
		var asked = false;
		box.querySelector( '.dvf-send' ).addEventListener( 'click', function ( e ) {
			var btn = e.currentTarget;
			if ( '' === text.value.trim() ) {
				text.focus();
				return;
			}
			// Without an address there is no way to answer: say so once, then sending goes ahead.
			if ( '' === mail.value.trim() && ! asked ) {
				asked = true;
				var ask = document.createElement( 'p' );
				ask.className = 'dvf-ask';
				ask.textContent = __( 'Without your e-mail we cannot answer you. Add it above, or send it anyway.', 'screenroom' );
				mail.after( ask );
				btn.textContent = __( 'Send without e-mail', 'screenroom' );
				mail.focus();
				mail.addEventListener( 'input', function () {
					btn.textContent = '' === mail.value.trim() ? __( 'Send without e-mail', 'screenroom' ) : __( 'Send', 'screenroom' );
				} );
				return;
			}
			btn.disabled = true;
			btn.textContent = __( 'Sending …', 'screenroom' );
			send( { kind: 'feedback', text: text.value, email: box.querySelector( '.dvf-mail' ).value } ).then( function () {
				box.innerHTML = '<div class="dvf-done"><span class="dvf-ic">' + ICON + '</span><strong>' + esc( __( 'Thank you – it has arrived!', 'screenroom' ) ) + '</strong>'
					+ '<small>' + esc( __( 'It helps make Screenroom better. If you left your e-mail, you will hear back.', 'screenroom' ) ) + '</small>'
					+ '<button type="button" class="dvf-send">' + esc( __( 'Close', 'screenroom' ) ) + '</button></div>';
				box.querySelector( '.dvf-send' ).addEventListener( 'click', close );
				box.querySelector( '.dvf-send' ).focus();
			}, function () {
				btn.disabled = false;
				btn.textContent = __( 'Send', 'screenroom' );
				var note = box.querySelector( '.dvf-err' ) || document.createElement( 'p' );
				note.className = 'dvf-err';
				/* translators: %s: e-mail address */
				note.innerHTML = esc( __( 'That did not work. Please try again in a moment, or write to %s.', 'screenroom' ) ).replace( '%s', '<a href="mailto:' + esc( conf.mail ) + '">' + esc( conf.mail ) + '</a>' );
				box.querySelector( '.dvf-foot' ).before( note );
			} );
		} );
		return close;
	}

	function button( cls, label ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = cls;
		b.innerHTML = ICON + ( label ? '<span>' + esc( label ) + '</span>' : '' );
		b.title = __( 'Feedback', 'screenroom' );
		b.setAttribute( 'aria-label', __( 'Feedback', 'screenroom' ) );
		b.setAttribute( 'aria-expanded', 'false' );
		var close = null;
		b.addEventListener( 'click', function () {
			if ( close && document.querySelector( '.dvf-panel--pop' ) ) {
				close();
				close = null;
				return;
			}
			close = panel( b );
		} );
		return b;
	}

	// Studio: a round button next to "Add to a page" (in the block editor overlay next to "Done").
	function studio() {
		var wrap = document.querySelector( '.vsfs-embedwrap' );
		var done = document.querySelector( '[data-vsfs-done]' );
		if ( wrap ) {
			wrap.classList.add( 'dvf-with' );
			wrap.prepend( button( 'vsfs-btn dvf-studio' ) );
		} else if ( done ) {
			done.before( button( 'vsfs-btn dvf-studio' ) );
		}
	}

	// Admin pages: next to "New gallery" in the head.
	function admin() {
		var at = document.querySelector( '.vsfya-head .vsfya-new' );
		if ( at ) {
			at.before( button( 'dvf-headbtn', __( 'Feedback', 'screenroom' ) ) );
		}
	}

	// Deactivating from the plugins screen: a short, skippable question first.
	function deactivate() {
		var row = document.querySelector( 'tr[data-plugin="' + conf.plugin + '"]' );
		var link = row && row.querySelector( '.deactivate a' );
		if ( ! link ) {
			return;
		}
		link.addEventListener( 'click', function ( e ) {
			if ( e.ctrlKey || e.metaKey || e.shiftKey ) {
				return;
			}
			e.preventDefault();
			var href = link.href;
			// Each reason asks its own question in the text field; the field stays optional.
			var reasons = [
				[ 'hard', __( 'Too complicated', 'screenroom' ), __( 'Where did you get stuck? (optional)', 'screenroom' ) ],
				[ 'missing', __( 'A feature is missing', 'screenroom' ), __( 'Which feature were you looking for? (optional)', 'screenroom' ) ],
				[ 'bug', __( 'Something did not work', 'screenroom' ), __( 'What did not work? One sentence helps us fix it. (optional)', 'screenroom' ) ],
				[ 'testing', __( 'I was only trying it out', 'screenroom' ), __( 'What were you looking for? (optional)', 'screenroom' ) ],
				[ 'other', __( 'I chose another plugin', 'screenroom' ), __( 'Which plugin, and what does it do better? (optional)', 'screenroom' ) ],
				[ 'temp', __( 'I’m just pausing it', 'screenroom' ), __( 'What should we know? (optional)', 'screenroom' ) ]
			];
			var ask = __( 'What should we know? (optional)', 'screenroom' );
			var wrap = document.createElement( 'div' );
			wrap.className = 'dvf-modal';
			wrap.innerHTML = '<div class="dvf-panel" role="dialog" aria-modal="true" aria-labelledby="dvf-q">'
				+ '<div class="dvf-head"><span class="dvf-ic">' + ICON + '</span><div><strong id="dvf-q">' + esc( __( 'Before you go – what did not fit?', 'screenroom' ) ) + '</strong>'
				+ '<small>' + esc( __( 'One click helps make Screenroom better. You can also skip this. Your galleries stay.', 'screenroom' ) ) + '</small></div></div>'
				+ hint()
				+ '<div class="dvf-reasons">' + reasons.map( function ( r ) {
					return '<label><input type="radio" name="dvf-reason" value="' + r[ 0 ] + '"><span>' + esc( r[ 1 ] ) + '</span></label>';
				} ).join( '' ) + '</div>'
				// A click is easier than a sentence: each reason offers a few buttons, several can be picked.
				+ '<div class="dvf-picks" hidden><small>' + esc( __( 'What exactly? Pick all that fit.', 'screenroom' ) ) + '</small><div class="dvf-picks-list" role="group" aria-label="' + esc( __( 'What exactly? Pick all that fit.', 'screenroom' ) ) + '"></div></div>'
				+ '<textarea class="dvf-text" rows="3" maxlength="5000" placeholder="' + esc( ask ) + '" aria-label="' + esc( ask ) + '"></textarea>'
				+ '<small class="dvf-note">' + esc( __( 'Sent with it: Screenroom and WordPress version, language and your browser – not your site address.', 'screenroom' ) ) + '</small>'
				+ '<div class="dvf-foot"><button type="button" class="dvf-skip">' + esc( __( 'Skip and deactivate', 'screenroom' ) ) + '</button>'
				+ '<button type="button" class="dvf-send">' + esc( __( 'Send and deactivate', 'screenroom' ) ) + '</button></div></div>';
			document.body.appendChild( wrap );
			var go = function () {
				window.location.href = href;
			};
			wrap.querySelector( 'input' ).focus();
			wrap.querySelector( '.dvf-reasons' ).addEventListener( 'change', function ( ev ) {
				var q = reasons.filter( function ( r ) {
					return r[ 0 ] === ev.target.value;
				} )[ 0 ];
				var field = wrap.querySelector( '.dvf-text' );
				field.placeholder = q ? q[ 2 ] : ask;
				field.setAttribute( 'aria-label', field.placeholder );
				// The buttons of this reason; another reason starts with none picked.
				var set = ( conf.picks || {} )[ ev.target.value ] || [];
				var box = wrap.querySelector( '.dvf-picks' );
				box.hidden = ! set.length;
				box.querySelector( '.dvf-picks-list' ).innerHTML = set.map( function ( p ) {
					return '<button type="button" class="dvf-pick" aria-pressed="false" data-pick="' + esc( p[ 0 ] ) + '">' + esc( p[ 1 ] ) + '</button>';
				} ).join( '' );
			} );
			wrap.querySelector( '.dvf-picks' ).addEventListener( 'click', function ( ev ) {
				var b = ev.target.closest( '.dvf-pick' );
				if ( b ) {
					b.setAttribute( 'aria-pressed', 'true' === b.getAttribute( 'aria-pressed' ) ? 'false' : 'true' );
				}
			} );
			wrap.addEventListener( 'click', function ( ev ) {
				if ( ev.target === wrap ) {
					wrap.remove();
				}
			} );
			wrap.addEventListener( 'keydown', function ( ev ) {
				if ( 'Escape' === ev.key ) {
					wrap.remove();
					link.focus();
				}
			} );
			wrap.querySelector( '.dvf-skip' ).addEventListener( 'click', go );
			wrap.querySelector( '.dvf-send' ).addEventListener( 'click', function ( ev ) {
				var r = wrap.querySelector( 'input[name="dvf-reason"]:checked' );
				var t = wrap.querySelector( '.dvf-text' ).value;
				if ( ! r && '' === t.trim() ) {
					go();
					return;
				}
				ev.currentTarget.disabled = true;
				ev.currentTarget.textContent = __( 'Sending …', 'screenroom' );
				// Deactivating never waits long for an answer.
				var done = false;
				var once = function () {
					if ( ! done ) {
						done = true;
						go();
					}
				};
				setTimeout( once, 4000 );
				var picks = Array.prototype.map.call( wrap.querySelectorAll( '.dvf-pick[aria-pressed="true"]' ), function ( b ) {
					return b.getAttribute( 'data-pick' );
				} );
				send( { kind: 'deactivate', reason: r ? r.value : '', text: t, picks: picks } ).then( once, once );
			} );
		} );
	}

	function start() {
		if ( 'studio' === conf.where ) {
			studio();
		} else if ( 'admin' === conf.where ) {
			admin();
		} else if ( 'deactivate' === conf.where ) {
			deactivate();
		}
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
