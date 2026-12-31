/**
 * Sweetgrid Portfolio: admin editing screen.
 * Tabs, repeater rows (videos, key numbers), video picker, gallery picker.
 */
( function ( $ ) {
	'use strict';

	var i18n = window.sgPortfolioAdmin || {};

	/* ---- Tabs ----------------------------------------------------------- */
	$( document ).on( 'click', '.sg-tabs__btn', function () {
		var $btn = $( this );
		var $root = $btn.closest( '.sg-tabs' );
		var key = $btn.data( 'tab' );

		$root.find( '.sg-tabs__btn' ).removeClass( 'is-active' ).attr( 'aria-selected', 'false' );
		$btn.addClass( 'is-active' ).attr( 'aria-selected', 'true' );

		$root.find( '.sg-tabs__panel' ).each( function () {
			var show = $( this ).data( 'panel' ) === key;
			$( this ).prop( 'hidden', ! show ).toggleClass( 'is-active', show );
		} );
	} );

	/* ---- Repeaters ------------------------------------------------------ */
	function nextIndex( $rep ) {
		var max = -1;
		$rep.find( '.sg-rep__rows [name]' ).each( function () {
			var m = /\[(\d+)\]/.exec( this.name );
			if ( m ) {
				max = Math.max( max, parseInt( m[ 1 ], 10 ) );
			}
		} );
		return max + 1;
	}

	$( document ).on( 'click', '.sg-rep__add', function () {
		var $rep = $( this ).closest( '.sg-rep' );
		var tpl = $rep.find( '.sg-rep__tpl' ).html() || '';
		var html = tpl.replace( /__i__/g, String( nextIndex( $rep ) ) );
		var $row = $( $.trim( html ) );
		$rep.find( '.sg-rep__rows' ).append( $row );
		$row.find( 'input:visible' ).first().trigger( 'focus' );
	} );

	$( document ).on( 'click', '.sg-rep__remove', function () {
		$( this ).closest( '.sg-rep__row' ).remove();
	} );

	/* ---- Video picker (uploads) ---------------------------------------- */
	$( document ).on( 'click', '.sg-pick-video', function ( e ) {
		e.preventDefault();
		var $input = $( this ).closest( '.sg-rep__inline' ).find( 'input' );

		var frame = wp.media( {
			title: i18n.pickVideoTitle,
			button: { text: i18n.pickVideoButton },
			library: { type: 'video' },
			multiple: false
		} );

		frame.on( 'select', function () {
			var att = frame.state().get( 'selection' ).first().toJSON();
			$input.val( att.url ).trigger( 'change' );
		} );

		frame.open();
	} );

	/* ---- Gallery -------------------------------------------------------- */
	function syncGallery( $root ) {
		var ids = $root.find( '.sg-gal__list li' ).map( function () {
			return $( this ).data( 'id' );
		} ).get();
		$root.find( 'input[name="sg_gallery"]' ).val( ids.join( ',' ) );
	}

	function initGallery( $root ) {
		$root.find( '.sg-gal__list' ).sortable( {
			placeholder: 'sg-gal__placeholder',
			tolerance: 'pointer',
			update: function () {
				syncGallery( $root );
			}
		} );
	}

	$( '[data-gallery]' ).each( function () {
		initGallery( $( this ) );
	} );

	$( document ).on( 'click', '.sg-gal__add', function ( e ) {
		e.preventDefault();
		var $root = $( this ).closest( '[data-gallery]' );

		var frame = wp.media( {
			title: i18n.pickImagesTitle,
			button: { text: i18n.pickImagesButton },
			library: { type: 'image' },
			multiple: 'add'
		} );

		frame.on( 'select', function () {
			var existing = {};
			$root.find( '.sg-gal__list li' ).each( function () {
				existing[ $( this ).data( 'id' ) ] = true;
			} );

			frame.state().get( 'selection' ).each( function ( model ) {
				var att = model.toJSON();
				if ( existing[ att.id ] ) {
					return;
				}
				var thumb = ( att.sizes && att.sizes.thumbnail ) ? att.sizes.thumbnail.url : att.url;
				var $li = $( '<li></li>' ).attr( 'data-id', att.id ).data( 'id', att.id );
				$( '<img>' ).attr( { src: thumb, alt: '' } ).appendTo( $li );
				$( '<button type="button" class="sg-gal__remove">&times;</button>' )
					.attr( 'aria-label', i18n.remove || 'Remove' )
					.appendTo( $li );
				$root.find( '.sg-gal__list' ).append( $li );
			} );

			$root.find( '.sg-gal__list' ).sortable( 'refresh' );
			syncGallery( $root );
		} );

		frame.open();
	} );

	$( document ).on( 'click', '.sg-gal__remove', function () {
		var $root = $( this ).closest( '[data-gallery]' );
		$( this ).closest( 'li' ).remove();
		syncGallery( $root );
	} );

} )( jQuery );
