/**
 * Editor-only script for the Team Organogram widget's "Reports To"
 * field: it's a real dropdown (Elementor SELECT2 control), and this
 * file is what keeps its option list in sync with the "People"
 * repeater as people are added, renamed, or removed — Elementor has
 * no built-in way for one repeater row's dropdown to list values
 * typed into sibling rows, so this fills that gap.
 *
 * Data source: `model.get('settings').get('people')`, a
 * Backbone.Collection — this is the repeater's actual value, always
 * complete and correct (unlike scraping the panel DOM, which would
 * miss any row not currently rendered/expanded). Each row model's
 * `_id` is the same stable identifier Elementor stores in the saved
 * settings (see class-organogram-widget.php's render() for the PHP
 * side of this), so "Reports To" is stored as an _id reference, not
 * a name — renaming someone doesn't break who they're connected to.
 *
 * DOM: for each currently-rendered "Reports To" <select>, we rebuild
 * its <option> list directly (everyone except that row itself). This
 * works because Elementor's SELECT2 control is a plain jQuery Select2
 * wrapping a normal <select> — for local (non-AJAX) data, Select2
 * reads its option list from that <select> fresh each time it's
 * opened, so updating the DOM is enough; no need to reach into
 * Select2's or Marionette's internals.
 *
 * Registration waits for the 'elementor:init' event (not just script
 * load) for the same reason video-playlist-editor.js does: Elementor's
 * editor app finishes booting asynchronously, so `elementor.hooks` may
 * not exist yet the instant this file runs.
 */
( function () {
	'use strict';

	var WIDGET_NAME = 'cew-organogram';
	var REPEATER_CONTROL_NAME = 'people';
	var REPORTS_TO_SELECTOR = 'select[data-setting="reports_to"]';
	var TOP_LEVEL_LABEL = 'Top of chart (no manager)';

	function log() {
		if ( window.console && console.log ) {
			console.log.apply( console, [ '[Sweetgrid Organogram]' ].concat( Array.prototype.slice.call( arguments ) ) );
		}
	}

	function debounce( fn, wait ) {
		var timeout;
		return function () {
			clearTimeout( timeout );
			timeout = setTimeout( fn, wait );
		};
	}

	/**
	 * Locates the "people" repeater's Backbone.Collection on the widget
	 * model. Falls back gracefully (returns null) if Elementor's
	 * internal shape ever changes, rather than throwing and breaking
	 * the rest of the editor.
	 */
	function getPeopleCollection( model ) {
		try {
			var settings = model.get( 'settings' );
			if ( ! settings ) {
				return null;
			}
			var people = settings.get( REPEATER_CONTROL_NAME );
			if ( people && typeof people.forEach === 'function' ) {
				return people;
			}
		} catch ( err ) {
			log( 'error', 'Could not resolve the People repeater collection.', err );
		}
		return null;
	}

	/**
	 * Rebuilds every currently-rendered "Reports To" <select>'s options
	 * from the current state of the collection, excluding each select's
	 * own row. Row-to-select matching is positional (the Nth rendered
	 * "Reports To" select belongs to the Nth item in the collection) —
	 * repeater rows render in collection order, so this holds even if
	 * not every row's fields are expanded/visible at once.
	 */
	function refreshSelects( panelEl, collection ) {
		var selects = panelEl.querySelectorAll( REPORTS_TO_SELECTOR );
		if ( ! selects.length ) {
			return;
		}

		var people = [];
		collection.forEach( function ( item ) {
			var name = ( item.get( 'name' ) || '' ).toString().trim();
			people.push( {
				id: item.get( '_id' ),
				name: name || '(Untitled)',
			} );
		} );

		Array.prototype.forEach.call( selects, function ( select, rowIndex ) {
			var selfId = people[ rowIndex ] ? people[ rowIndex ].id : null;
			var previousValue = select.value;

			while ( select.firstChild ) {
				select.removeChild( select.firstChild );
			}

			var placeholder = document.createElement( 'option' );
			placeholder.value = '';
			placeholder.textContent = TOP_LEVEL_LABEL;
			select.appendChild( placeholder );

			people.forEach( function ( person ) {
				if ( person.id === selfId ) {
					return;
				}
				var option = document.createElement( 'option' );
				option.value = person.id;
				option.textContent = person.name;
				select.appendChild( option );
			} );

			var stillValid = Array.prototype.some.call( select.options, function ( opt ) {
				return opt.value === previousValue;
			} );
			select.value = stillValid ? previousValue : '';

			if ( window.jQuery ) {
				window.jQuery( select ).trigger( 'change' );
			}
		} );
	}

	function setupWidget( panel, model, view ) {
		var collection = getPeopleCollection( model );
		if ( ! collection ) {
			log( 'error', 'People repeater not found on this widget model — Reports To dropdowns will not populate.' );
			return;
		}

		var panelEl = view.$el ? view.$el[ 0 ] : view.el;
		if ( ! panelEl ) {
			return;
		}

		var isSyncing = false;

		var scheduleRefresh = debounce( function () {
			isSyncing = true;
			refreshSelects( panelEl, collection );
			// Push the guard release to a macrotask so it stays up
			// through the MutationObserver microtask queue below,
			// covering the <option> changes we just made ourselves.
			setTimeout( function () {
				isSyncing = false;
			}, 0 );
		}, 120 );

		scheduleRefresh();

		// Backbone.Collection fires these natively on add/remove/reset,
		// and re-fires each model's 'change:name' — no Elementor-internal
		// assumptions here, just standard Backbone behavior.
		collection.on( 'add remove reset change:name', scheduleRefresh );

		// Catches structural changes the collection events don't cover:
		// a row's fields rendering for the first time when it's opened.
		var observer = new MutationObserver( function () {
			if ( isSyncing ) {
				return;
			}
			scheduleRefresh();
		} );
		observer.observe( panelEl, { childList: true, subtree: true } );
	}

	function registerHandlers() {
		log( 'Registering Reports To dropdown sync handler.' );
		elementor.hooks.addAction( 'panel/open_editor/widget/' + WIDGET_NAME, setupWidget );
	}

	if ( window.elementor && window.elementor.hooks ) {
		registerHandlers();
	} else {
		window.addEventListener( 'elementor:init', registerHandlers );
	}
} )();
