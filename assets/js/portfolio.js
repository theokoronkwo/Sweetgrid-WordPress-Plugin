/**
 * Sweetgrid Portfolio front-end.
 *
 * 1. Service filter tabs on the card grid (.sg-pf__tab).
 * 2. A small accessible lightbox for the project gallery (.sg-proj__shot).
 *
 * Both use delegated listeners on `document`, so they keep working for
 * content Elementor re-renders in the editor, with no init step.
 */
( function () {
	'use strict';

	/* ---------------------------------------------------------------------
	 * Filter tabs
	 * ------------------------------------------------------------------ */
	document.addEventListener( 'click', function ( e ) {
		var tab = e.target.closest ? e.target.closest( '.sg-pf__tab' ) : null;
		if ( ! tab ) {
			return;
		}

		var root = tab.closest( '.sg-pf' );
		if ( ! root ) {
			return;
		}

		var filter = tab.getAttribute( 'data-filter' ) || '*';

		Array.prototype.forEach.call( root.querySelectorAll( '.sg-pf__tab' ), function ( t ) {
			var on = t === tab;
			t.classList.toggle( 'is-active', on );
			t.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		} );

		Array.prototype.forEach.call( root.querySelectorAll( '.sg-pf__card' ), function ( card ) {
			var services = ( card.getAttribute( 'data-services' ) || '' ).split( ' ' );
			card.hidden = ! ( filter === '*' || services.indexOf( filter ) > -1 );
		} );
	} );

	/* ---------------------------------------------------------------------
	 * Lightbox
	 * ------------------------------------------------------------------ */
	var lb = null;
	var items = [];
	var index = 0;
	var opener = null;

	function build() {
		lb = document.createElement( 'div' );
		lb.className = 'sg-lb';
		lb.hidden = true;
		lb.setAttribute( 'role', 'dialog' );
		lb.setAttribute( 'aria-modal', 'true' );
		lb.setAttribute( 'aria-label', 'Image viewer' );
		lb.innerHTML =
			'<button type="button" class="sg-lb__btn sg-lb__close" aria-label="Close">&times;</button>' +
			'<button type="button" class="sg-lb__btn sg-lb__prev" aria-label="Previous image">&#8249;</button>' +
			'<img class="sg-lb__img" alt="">' +
			'<p class="sg-lb__cap"></p>' +
			'<button type="button" class="sg-lb__btn sg-lb__next" aria-label="Next image">&#8250;</button>';
		document.body.appendChild( lb );

		lb.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '.sg-lb__close' ) || e.target === lb ) {
				close();
			} else if ( e.target.closest( '.sg-lb__prev' ) ) {
				show( index - 1 );
			} else if ( e.target.closest( '.sg-lb__next' ) ) {
				show( index + 1 );
			}
		} );
	}

	function show( i ) {
		if ( ! items.length ) {
			return;
		}
		index = ( i + items.length ) % items.length;

		var a = items[ index ];
		var img = lb.querySelector( '.sg-lb__img' );
		var cap = lb.querySelector( '.sg-lb__cap' );
		var thumb = a.querySelector( 'img' );

		img.src = a.getAttribute( 'href' );
		img.alt = thumb ? thumb.getAttribute( 'alt' ) || '' : '';
		cap.textContent = a.getAttribute( 'data-caption' ) || '';
		cap.hidden = ! cap.textContent;
	}

	function open( anchor ) {
		if ( ! lb ) {
			build();
		}
		var gallery = anchor.closest( '.sg-proj__gallery' );
		items = gallery ? Array.prototype.slice.call( gallery.querySelectorAll( '.sg-proj__shot' ) ) : [ anchor ];
		opener = anchor;

		lb.classList.toggle( 'sg-lb--single', items.length < 2 );
		lb.hidden = false;
		document.body.classList.add( 'sg-lb-open' );
		show( items.indexOf( anchor ) );
		lb.querySelector( '.sg-lb__close' ).focus();
	}

	function close() {
		if ( ! lb || lb.hidden ) {
			return;
		}
		lb.hidden = true;
		lb.querySelector( '.sg-lb__img' ).removeAttribute( 'src' );
		document.body.classList.remove( 'sg-lb-open' );
		if ( opener && opener.focus ) {
			opener.focus();
		}
	}

	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest ? e.target.closest( '.sg-proj__shot' ) : null;
		if ( ! a ) {
			return;
		}
		e.preventDefault();
		open( a );
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( ! lb || lb.hidden ) {
			return;
		}
		if ( e.key === 'Escape' ) {
			close();
		} else if ( e.key === 'ArrowLeft' ) {
			show( index - 1 );
		} else if ( e.key === 'ArrowRight' ) {
			show( index + 1 );
		} else if ( e.key === 'Tab' ) {
			// Keep keyboard focus inside the dialog.
			var focusable = lb.querySelectorAll( 'button:not([hidden])' );
			var visible = Array.prototype.filter.call( focusable, function ( b ) {
				return b.offsetParent !== null;
			} );
			if ( ! visible.length ) {
				return;
			}
			var first = visible[ 0 ];
			var last = visible[ visible.length - 1 ];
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
