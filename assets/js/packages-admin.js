/**
 * Sweetgrid Packages: admin.
 * Package editor rows, bulk paste, billing toggle, shortcode copy buttons,
 * and the logo picker on the settings screen.
 */
( function ( $ ) {
	'use strict';

	var i18n = window.sgPackagesAdmin || {};

	/* ---- Billing: show the custom text only for "Custom text…" --------- */
	$( document ).on( 'change', '#sgp_billing_type', function () {
		$( '.sgp-billing-custom' ).prop( 'hidden', this.value !== 'custom' );
	} );

	/* ---- Feature rows --------------------------------------------------- */
	var $rows = $( '.sgp-rows' );

	function nextIndex() {
		var max = -1;
		$rows.find( '[name]' ).each( function () {
			var m = /\[(\d+)\]/.exec( this.name );
			if ( m ) {
				max = Math.max( max, parseInt( m[ 1 ], 10 ) );
			}
		} );
		return max + 1;
	}

	function rowFromTemplate() {
		var tpl = $( '.sgp-tpl' ).html() || '';
		return $( $.trim( tpl.replace( /__i__/g, String( nextIndex() ) ) ) );
	}

	function addRow( data ) {
		var $row = rowFromTemplate();
		data = data || {};

		// New rows start in the same section as the row above them.
		var $last = $rows.children().last();
		var section = data.section !== undefined ? data.section : ( $last.length ? $last.find( '.sgp-section' ).val() : '' );

		$row.find( '.sgp-section' ).val( section || '' );
		if ( data.name ) {
			$row.find( '.sgp-name' ).val( data.name );
		}
		if ( data.type ) {
			$row.find( '.sgp-type' ).val( data.type );
		}
		if ( data.text ) {
			$row.find( '.sgp-text' ).val( data.text );
		}
		$row.find( '.sgp-text' ).prop( 'hidden', $row.find( '.sgp-type' ).val() !== 'text' );
		if ( data.card ) {
			$row.find( 'input[type="checkbox"]' ).prop( 'checked', true );
		}
		$rows.append( $row );
		return $row;
	}

	if ( $rows.length ) {
		$rows.sortable( {
			handle: '.sgp-row__handle',
			items: '> tr',
			tolerance: 'pointer',
			placeholder: 'sgp-row-placeholder',
			helper: function ( e, tr ) {
				// Keep column widths while dragging.
				var $cells = tr.children();
				var $helper = tr.clone();
				$helper.children().each( function ( i ) {
					$( this ).width( $cells.eq( i ).width() );
				} );
				return $helper;
			},
			start: function ( e, ui ) {
				ui.placeholder.html( '<td colspan="6"></td>' );
			}
		} );
	}

	$( document ).on( 'click', '.sgp-add', function () {
		addRow().find( '.sgp-name' ).trigger( 'focus' );
	} );

	$( document ).on( 'click', '.sgp-del', function () {
		$( this ).closest( 'tr' ).remove();
	} );

	$( document ).on( 'change', '.sgp-type', function () {
		$( this ).closest( 'td' ).find( '.sgp-text' ).prop( 'hidden', this.value !== 'text' );
	} );

	/* ---- Paste many lines ----------------------------------------------- */
	function parseLines( text ) {
		var out = [];
		var section = null;
		$.each( text.split( /\r\n|\r|\n/ ), function ( _, raw ) {
			var line = $.trim( raw );
			if ( ! line ) {
				return;
			}
			var m = /^#{2,}\s*(.+)$/.exec( line );
			if ( m ) {
				section = $.trim( m[ 1 ] );
				return;
			}
			var card = false;
			if ( /\*$/.test( line ) ) {
				card = true;
				line = $.trim( line.replace( /\*+$/, '' ) );
			}
			var type = 'yes';
			var value = '';
			if ( /^(-|\u2717|\u2718|x\s)/i.test( line ) ) {
				type = 'no';
				line = $.trim( line.replace( /^(-|\u2717|\u2718|x\s)/i, '' ) );
			}
			var idx = line.indexOf( ':' );
			if ( type === 'yes' && idx > 0 && idx < line.length - 1 ) {
				value = $.trim( line.slice( idx + 1 ) );
				line = $.trim( line.slice( 0, idx ) );
				if ( value ) {
					type = 'text';
				}
			}
			if ( ! line ) {
				return;
			}
			out.push( { section: section === null ? undefined : section, name: line, type: type, text: value, card: card } );
		} );
		return out;
	}

	$( document ).on( 'click', '.sgp-bulk-add', function () {
		var $ta = $( this ).closest( '.sgp-bulk' ).find( 'textarea' );
		var items = parseLines( $ta.val() );
		$.each( items, function ( _, item ) {
			addRow( item );
		} );
		if ( items.length ) {
			$ta.val( '' );
		}
	} );

	/* ---- Copy shortcode -------------------------------------------------- */
	$( document ).on( 'click', '[data-sgp-copy]', function () {
		var $btn = $( this );
		var text = $btn.attr( 'data-sgp-copy' );
		var done = function () {
			var old = $btn.text();
			$btn.text( i18n.copied || 'Copied' );
			setTimeout( function () {
				$btn.text( old );
			}, 1500 );
		};
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( done );
		} else {
			var $tmp = $( '<textarea>' ).val( text ).css( { position: 'fixed', opacity: 0 } ).appendTo( 'body' );
			$tmp[ 0 ].select();
			try {
				document.execCommand( 'copy' );
				done();
			} catch ( e ) {}
			$tmp.remove();
		}
	} );

	/* ---- Logo picker (settings) ------------------------------------------ */
	$( document ).on( 'click', '.sgp-logo-pick', function ( e ) {
		e.preventDefault();
		var frame = wp.media( {
			title: i18n.pickLogoTitle,
			button: { text: i18n.pickLogoButton },
			library: { type: 'image' },
			multiple: false
		} );
		frame.on( 'select', function () {
			var att = frame.state().get( 'selection' ).first().toJSON();
			var url = ( att.sizes && att.sizes.medium ) ? att.sizes.medium.url : att.url;
			$( '#sgp_logo_id' ).val( att.id );
			$( '.sgp-logo-preview' ).empty().append( $( '<img>' ).attr( { src: url, alt: '' } ) );
			$( '.sgp-logo-clear' ).prop( 'hidden', false );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.sgp-logo-clear', function () {
		$( '#sgp_logo_id' ).val( '0' );
		$( '.sgp-logo-preview' ).empty();
		$( this ).prop( 'hidden', true );
	} );

} )( jQuery );
