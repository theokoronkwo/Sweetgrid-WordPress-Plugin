( function () {
	'use strict';

	function updateHeaderMode( header ) {
		var breakpoint = parseInt(
			getComputedStyle( header ).getPropertyValue( '--cew-header-breakpoint' ),
			10
		);
		if ( isNaN( breakpoint ) ) {
			breakpoint = 1024;
		}
		var isMobile = window.innerWidth < breakpoint;
		header.classList.toggle( 'is-mobile', isMobile );
		if ( ! isMobile ) {
			header.classList.remove( 'is-nav-open' );
			var toggle = header.querySelector( '.cew-header__toggle' );
			if ( toggle ) {
				toggle.setAttribute( 'aria-expanded', 'false' );
			}
		}
	}

	function initHeaders() {
		var headers = document.querySelectorAll( '.cew-header' );
		headers.forEach( function ( header ) {
			updateHeaderMode( header );

			var toggle = header.querySelector( '.cew-header__toggle' );
			if ( toggle ) {
				toggle.addEventListener( 'click', function () {
					var isOpen = header.classList.toggle( 'is-nav-open' );
					toggle.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
				} );
			}
		} );

		window.addEventListener(
			'resize',
			debounce( function () {
				headers.forEach( updateHeaderMode );
			}, 150 )
		);
	}

	function initMiniCarts() {
		var carts = document.querySelectorAll( '.cew-mini-cart[data-dropdown="1"]' );
		carts.forEach( function ( cart ) {
			var toggle = cart.querySelector( '.cew-mini-cart__toggle' );
			if ( ! toggle ) {
				return;
			}
			toggle.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				closeAllMiniCartsExcept( cart );
				cart.classList.toggle( 'is-open' );
			} );
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( ! event.target.closest( '.cew-mini-cart' ) ) {
				closeAllMiniCartsExcept( null );
			}
		} );
	}

	function closeAllMiniCartsExcept( exceptCart ) {
		document.querySelectorAll( '.cew-mini-cart.is-open' ).forEach( function ( cart ) {
			if ( cart !== exceptCart ) {
				cart.classList.remove( 'is-open' );
			}
		} );
	}

	function debounce( fn, wait ) {
		var timeout;
		return function () {
			clearTimeout( timeout );
			timeout = setTimeout( fn, wait );
		};
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		initHeaders();
		initMiniCarts();
	} );

	if ( window.elementorFrontend ) {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/cew-header.default', initHeaders );
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/cew-woo-mini-cart.default', initMiniCarts );
	}
} )();
