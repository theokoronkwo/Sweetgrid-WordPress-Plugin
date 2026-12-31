/**
 * Sweetgrid Packages: request popup.
 *
 * Opens from any [data-sg-pk-open] button, fills in the chosen package,
 * submits to admin-ajax (action sweetgrid_package_request) and, on success,
 * sends the visitor to the pre-filled WhatsApp chat.
 *
 * Delegated listeners on `document`: nothing to initialise, and it keeps
 * working when Elementor re-renders a widget in the editor.
 */
( function () {
	'use strict';

	var cfg = window.sgPackages || { ajaxUrl: '', msgTemplate: '', i18n: {} };
	var i18n = cfg.i18n || {};

	var modal = null;
	var opener = null;
	var redirectTimer = null;

	function $( sel, root ) {
		return ( root || document ).querySelector( sel );
	}

	function getModal() {
		if ( ! modal ) {
			modal = document.getElementById( 'sg-pkm' );
		}
		return modal;
	}

	function setStatus( text ) {
		var el = $( '.sg-pkm__status', modal );
		if ( el ) {
			el.textContent = text || '';
		}
	}

	function open( btn ) {
		var m = getModal();
		if ( ! m ) {
			return;
		}
		opener = btn;

		var name = btn.getAttribute( 'data-package-name' ) || '';
		var price = btn.getAttribute( 'data-package-price' ) || '';

		$( '.sg-pkm__title', m ).textContent = name;
		$( '.sg-pkm__price', m ).textContent = price;

		var form = $( '.sg-pkm__form', m );
		form.elements.package_id.value = btn.getAttribute( 'data-package-id' ) || '';
		form.elements.sg_ts.value = String( Date.now() );
		form.elements.sg_hp.value = '';

		// Pre-fill the message, keeping anything the visitor already typed for this package.
		var msg = form.elements.message;
		if ( msg.getAttribute( 'data-for' ) !== String( form.elements.package_id.value ) ) {
			msg.value = ( cfg.msgTemplate || '' ).replace( /\{package\}/g, name ).replace( /\{price\}/g, price || '' );
			msg.setAttribute( 'data-for', String( form.elements.package_id.value ) );
		}

		resetViews();
		m.hidden = false;
		document.body.classList.add( 'sg-pkm-open' );
		form.elements.name.focus();
	}

	function resetViews() {
		var m = getModal();
		$( '.sg-pkm__form-view', m ).hidden = false;
		$( '.sg-pkm__done-view', m ).hidden = true;
		setStatus( '' );
		var submit = $( '.sg-pkm__submit', m.querySelector( '.sg-pkm__form' ) );
		submit.disabled = false;
		submit.textContent = i18n.send || 'Send request';
		Array.prototype.forEach.call( m.querySelectorAll( '.is-invalid' ), function ( el ) {
			el.classList.remove( 'is-invalid' );
		} );
	}

	function close() {
		var m = getModal();
		if ( ! m || m.hidden ) {
			return;
		}
		if ( redirectTimer ) {
			clearTimeout( redirectTimer );
			redirectTimer = null;
		}
		m.hidden = true;
		document.body.classList.remove( 'sg-pkm-open' );
		if ( opener && opener.focus ) {
			opener.focus();
		}
	}

	function showDone( data ) {
		var m = getModal();
		$( '.sg-pkm__form-view', m ).hidden = true;
		var done = $( '.sg-pkm__done-view', m );
		done.hidden = false;
		$( '.sg-pkm__done-text', m ).textContent = data.message || '';

		var wa = $( '.sg-pkm__wa', m );
		if ( data.whatsapp ) {
			wa.href = data.whatsapp;
			wa.hidden = false;
			wa.focus();
			// Give the visitor a moment to read the confirmation, then open WhatsApp.
			redirectTimer = setTimeout( function () {
				window.location.href = data.whatsapp;
			}, 1800 );
		} else {
			wa.hidden = true;
		}
	}

	function submit( form ) {
		setStatus( '' );

		// Native validation first, with friendly highlighting.
		var firstBad = null;
		Array.prototype.forEach.call( form.querySelectorAll( 'input[required], textarea[required]' ), function ( el ) {
			var bad = ! el.value.trim() || ( el.type === 'email' && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( el.value.trim() ) );
			el.classList.toggle( 'is-invalid', bad );
			if ( bad && ! firstBad ) {
				firstBad = el;
			}
		} );
		if ( firstBad ) {
			setStatus( firstBad.type === 'email' && firstBad.value.trim() ? 'Please enter a valid email address.' : 'Please fill in the highlighted fields.' );
			firstBad.focus();
			return;
		}

		var btn = $( '.sg-pkm__submit', form );
		btn.disabled = true;
		btn.textContent = i18n.sending || 'Sending…';

		fetch( cfg.ajaxUrl, {
			method: 'POST',
			body: new FormData( form ),
			credentials: 'same-origin'
		} )
			.then( function ( res ) {
				return res.json().catch( function () {
					return null;
				} );
			} )
			.then( function ( json ) {
				if ( json && json.success ) {
					showDone( json.data || {} );
					return;
				}
				var msg = json && json.data && json.data.message ? json.data.message : ( i18n.error || 'Something went wrong.' );
				setStatus( msg );
				btn.disabled = false;
				btn.textContent = i18n.send || 'Send request';
			} )
			.catch( function () {
				setStatus( i18n.network || 'We could not reach the server.' );
				btn.disabled = false;
				btn.textContent = i18n.send || 'Send request';
			} );
	}

	/* ---- Events -------------------------------------------------------- */

	document.addEventListener( 'click', function ( e ) {
		var t = e.target;
		if ( ! t.closest ) {
			return;
		}
		var opener_btn = t.closest( '[data-sg-pk-open]' );
		if ( opener_btn ) {
			e.preventDefault();
			open( opener_btn );
			return;
		}
		if ( t.closest( '[data-sg-pk-close]' ) ) {
			e.preventDefault();
			close();
		}
	} );

	document.addEventListener( 'submit', function ( e ) {
		if ( e.target && e.target.classList && e.target.classList.contains( 'sg-pkm__form' ) ) {
			e.preventDefault();
			submit( e.target );
		}
	} );

	document.addEventListener( 'input', function ( e ) {
		if ( e.target && e.target.classList && e.target.classList.contains( 'is-invalid' ) ) {
			e.target.classList.remove( 'is-invalid' );
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( ! modal || modal.hidden ) {
			return;
		}
		if ( e.key === 'Escape' ) {
			close();
		} else if ( e.key === 'Tab' ) {
			// Keep keyboard focus inside the dialog.
			var items = Array.prototype.filter.call(
				modal.querySelectorAll( 'a[href], button:not([disabled]), input:not([type="hidden"]):not([tabindex="-1"]), textarea, select' ),
				function ( el ) {
					return el.offsetParent !== null;
				}
			);
			if ( ! items.length ) {
				return;
			}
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
	} );
} )();
