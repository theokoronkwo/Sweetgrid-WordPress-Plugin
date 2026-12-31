/**
 * Team Organogram — draws the connecting lines between each person and
 * whoever they report to.
 *
 * Layout math happens here, not in PHP, because it depends on actual
 * rendered box positions (photo sizes, responsive wrapping, font
 * scaling) that only the browser knows. For every distinct
 * (parent, line-style) pair we draw one classic org-chart connector:
 * a vertical "trunk" down from the parent, a horizontal "bus" line
 * spanning the children (skipped when there's only one), and a
 * vertical "drop" down into each child. Solid and dashed groups under
 * the same parent are drawn as separate connectors so a parent can
 * have both direct (solid) and indirect/advisory (dashed) reports at
 * once, same as the reference chart this widget was built to match.
 */
( function () {
	'use strict';

	var SVG_NS = 'http://www.w3.org/2000/svg';

	function debounce( fn, wait ) {
		var timeout;
		return function () {
			var args = arguments;
			clearTimeout( timeout );
			timeout = setTimeout( function () {
				fn.apply( null, args );
			}, wait );
		};
	}

	function readTrunkOffset( container ) {
		var raw = getComputedStyle( container ).getPropertyValue( '--cew-org-row-gap' );
		var parsed = parseFloat( raw );
		if ( isNaN( parsed ) || parsed <= 0 ) {
			return 24;
		}
		return Math.max( 12, Math.min( 48, parsed / 2 ) );
	}

	function drawConnectors( container ) {
		var svg = container.querySelector( '.cew-organogram__lines' );
		if ( ! svg ) {
			return;
		}

		var cards = Array.prototype.slice.call( container.querySelectorAll( '.cew-organogram__card' ) );
		if ( ! cards.length ) {
			return;
		}

		var containerRect = container.getBoundingClientRect();
		var width = container.scrollWidth;
		var height = container.scrollHeight;

		svg.setAttribute( 'width', width );
		svg.setAttribute( 'height', height );
		svg.setAttribute( 'viewBox', '0 0 ' + width + ' ' + height );
		while ( svg.firstChild ) {
			svg.removeChild( svg.firstChild );
		}

		// Group children by (parent id, line style) so each combination
		// gets its own connector.
		var groups = {};
		cards.forEach( function ( card ) {
			var parentId = card.getAttribute( 'data-cew-parent' );
			if ( ! parentId ) {
				return;
			}
			var parentEl = document.getElementById( parentId );
			if ( ! parentEl || ! container.contains( parentEl ) ) {
				return;
			}
			var lineStyle = card.getAttribute( 'data-cew-line' ) === 'dashed' ? 'dashed' : 'solid';
			var key = parentId + '|' + lineStyle;
			if ( ! groups[ key ] ) {
				groups[ key ] = { parentEl: parentEl, lineStyle: lineStyle, children: [] };
			}
			groups[ key ].children.push( card );
		} );

		var trunkOffset = readTrunkOffset( container );

		Object.keys( groups ).forEach( function ( key ) {
			var group = groups[ key ];
			var parentRect = group.parentEl.getBoundingClientRect();
			var parentCx = parentRect.left + parentRect.width / 2 - containerRect.left;
			var parentBottom = parentRect.bottom - containerRect.top;

			var childPoints = group.children.map( function ( child ) {
				var rect = child.getBoundingClientRect();
				return {
					cx: rect.left + rect.width / 2 - containerRect.left,
					top: rect.top - containerRect.top,
				};
			} );

			var trunkY = parentBottom + trunkOffset;
			var dSegments = [];

			if ( 1 === childPoints.length ) {
				var only = childPoints[ 0 ];
				dSegments.push(
					'M ' + parentCx + ' ' + parentBottom +
					' L ' + parentCx + ' ' + trunkY +
					' L ' + only.cx + ' ' + trunkY +
					' L ' + only.cx + ' ' + only.top
				);
			} else {
				dSegments.push( 'M ' + parentCx + ' ' + parentBottom + ' L ' + parentCx + ' ' + trunkY );

				var xs = childPoints.map( function ( p ) { return p.cx; } );
				var minX = Math.min.apply( null, xs );
				var maxX = Math.max.apply( null, xs );
				dSegments.push( 'M ' + minX + ' ' + trunkY + ' L ' + maxX + ' ' + trunkY );

				childPoints.forEach( function ( p ) {
					dSegments.push( 'M ' + p.cx + ' ' + trunkY + ' L ' + p.cx + ' ' + p.top );
				} );
			}

			var path = document.createElementNS( SVG_NS, 'path' );
			path.setAttribute( 'd', dSegments.join( ' ' ) );
			path.setAttribute( 'class', 'cew-organogram__connector cew-organogram__connector--' + group.lineStyle );
			svg.appendChild( path );
		} );
	}

	function initOrganogram( container ) {
		if ( container.getAttribute( 'data-cew-org-init' ) === '1' ) {
			// Already wired up (e.g. re-fired by the Elementor editor
			// preview) — just redraw with current positions.
			drawConnectors( container );
			return;
		}
		container.setAttribute( 'data-cew-org-init', '1' );

		var redraw = function () {
			drawConnectors( container );
		};

		redraw();

		// Photos loading changes card heights, which changes trunk/bus
		// positions — redraw once each finishes (and once more with a
		// small delay to catch any late layout/font shifts).
		var images = container.querySelectorAll( '.cew-organogram__photo-wrap img' );
		images.forEach( function ( img ) {
			if ( img.complete ) {
				return;
			}
			img.addEventListener( 'load', redraw );
			img.addEventListener( 'error', redraw );
		} );
		setTimeout( redraw, 300 );

		var debouncedRedraw = debounce( redraw, 150 );
		window.addEventListener( 'resize', debouncedRedraw );

		// Rows become individually horizontally-scrollable on tablet/mobile
		// (see widgets.css) — capture:true catches the scroll event as it
		// fires on an inner row, since 'scroll' doesn't bubble normally.
		container.addEventListener( 'scroll', debouncedRedraw, true );

		if ( 'function' === typeof ResizeObserver ) {
			var observer = new ResizeObserver( debouncedRedraw );
			observer.observe( container );
		}
	}

	function initAll( scope ) {
		var root = scope || document;
		var containers = root.querySelectorAll ? root.querySelectorAll( '.cew-organogram' ) : [];
		Array.prototype.forEach.call( containers, initOrganogram );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		initAll( document );
	} );

	if ( window.elementorFrontend ) {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/cew-organogram.default', function ( $scope ) {
			var el = $scope && $scope[ 0 ] ? $scope[ 0 ] : $scope;
			if ( el ) {
				initAll( el );
			}
		} );
	}
} )();
