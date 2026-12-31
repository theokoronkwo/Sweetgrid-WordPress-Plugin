/**
 * Editor-only script for the Video Playlist widget's "Fetch Video Data"
 * and "Fetch Playlist / Channel" buttons.
 *
 * Registration is deferred until Elementor's editor app has actually
 * finished initializing (the 'elementor:init' event), not just until
 * this script file has loaded. Those are different things: script load
 * order guarantees this file runs after elementor-editor.js has been
 * parsed, but Elementor's Backbone/React app still boots asynchronously
 * after that — elementor.channels may not exist yet the instant this
 * file executes. Binding elementor.channels.editor.on(...) at top-level
 * script-execution time (as an earlier version of this file did) throws
 * if that object isn't ready yet, which silently kills the whole file —
 * neither Fetch button's handler ever gets attached, and clicking does
 * nothing with no visible error. This version waits for the right
 * moment instead of assuming script load order is enough.
 */
( function () {
	'use strict';

	function log() {
		if ( window.console && console.log ) {
			console.log.apply( console, [ '[Sweetgrid Video Playlist]' ].concat( Array.prototype.slice.call( arguments ) ) );
		}
	}

	function ajaxRequest( action, data ) {
		return jQuery.post( cewVideoPlaylist.ajaxUrl, Object.assign( {
			action: action,
			nonce: cewVideoPlaylist.nonce,
		}, data ) );
	}

	/**
	 * Resolve the settings container for a control view. Different
	 * Elementor versions expose this differently — try each in order
	 * rather than assuming one specific shape.
	 */
	function resolveContainer( view ) {
		if ( view.getContainer && typeof view.getContainer === 'function' ) {
			var c = view.getContainer();
			if ( c ) {
				return c;
			}
		}
		if ( view.container ) {
			return view.container;
		}
		if ( view.options && view.options.container ) {
			return view.options.container;
		}
		if ( view.model && view.model.get && view.model.get( 'container' ) ) {
			return view.model.get( 'container' );
		}
		return null;
	}

	function setContainerSettings( container, settings ) {
		if ( window.$e && $e.run ) {
			try {
				$e.run( 'document/elements/settings', {
					container: container,
					settings: settings,
				} );
				return true;
			} catch ( err ) {
				log( 'error', '$e.run failed, falling back to direct settings mutation.', err );
			}
		}
		if ( container && container.settings && container.settings.set ) {
			container.settings.set( settings );
			if ( container.render ) {
				container.render();
			}
			return true;
		}
		log( 'error', 'Could not resolve a way to write settings back to this container.', container );
		return false;
	}

	function registerHandlers() {
		log( 'Registering Fetch button handlers.' );

		/**
		 * Per-row "Fetch Video Data" button (oEmbed, no API key).
		 */
		elementor.channels.editor.on( 'cew:fetch_video_data', function ( view ) {
			log( 'fetch_video_data clicked', view );

			var container = resolveContainer( view );
			if ( ! container || ! container.settings ) {
				log( 'error', 'Could not resolve a settings container for this row.', view );
				alert( 'Sweetgrid: something went wrong reading this row\'s fields. Check the browser console for details.' );
				return;
			}

			var videoUrl = container.settings.get( 'video_url' );
			if ( ! videoUrl ) {
				alert( 'Enter a YouTube video URL first.' );
				return;
			}

			ajaxRequest( 'cew_fetch_video_oembed', { video_url: videoUrl } )
				.done( function ( response ) {
					log( 'fetch_video_data response', response );
					if ( ! response || ! response.success ) {
						alert( ( response && response.data && response.data.message ) || 'Could not fetch video data.' );
						return;
					}
					var data = response.data;
					var newSettings = { title_override: data.title || '' };
					if ( data.thumbnail ) {
						newSettings.thumbnail_override = { url: data.thumbnail, id: '' };
					}
					setContainerSettings( container, newSettings );
				} )
				.fail( function ( xhr ) {
					log( 'error', 'fetch_video_data AJAX failed', xhr );
					alert( 'Network error while fetching video data. Check the browser console (Network tab) for details.' );
				} );
		} );

		/**
		 * Top-level "Fetch Playlist / Channel" button (Data API, needs key).
		 * Replaces the whole `videos` repeater with the fetched result.
		 */
		elementor.channels.editor.on( 'cew:fetch_playlist', function ( view ) {
			log( 'fetch_playlist clicked', view );

			var container = resolveContainer( view );
			if ( ! container || ! container.settings ) {
				log( 'error', 'Could not resolve the widget\'s settings container.', view );
				alert( 'Sweetgrid: something went wrong reading the widget\'s settings. Check the browser console for details.' );
				return;
			}

			var sourceUrl  = container.settings.get( 'playlist_source_url' );
			var maxResults = container.settings.get( 'number_of_videos' ) || 10;

			if ( ! sourceUrl ) {
				alert( 'Enter a playlist or channel URL first.' );
				return;
			}

			log( 'Fetching', sourceUrl, 'max', maxResults );

			ajaxRequest( 'cew_fetch_playlist', { source_url: sourceUrl, max_results: maxResults } )
				.done( function ( response ) {
					log( 'fetch_playlist response', response );
					if ( ! response || ! response.success ) {
						alert( ( response && response.data && response.data.message ) || 'Could not fetch playlist. Check the browser console for the full response.' );
						return;
					}

					var videos = ( response.data.videos || [] ).map( function ( v ) {
						return {
							video_url: 'https://www.youtube.com/watch?v=' + v.video_id,
							title_override: v.title || '',
							thumbnail_override: v.thumbnail ? { url: v.thumbnail, id: '' } : { url: '', id: '' },
							duration_override: v.duration || '',
						};
					} );

					if ( 0 === videos.length ) {
						alert( 'The fetch succeeded but returned zero videos — the playlist/channel may be empty or private.' );
						return;
					}

					setContainerSettings( container, { videos: videos } );
				} )
				.fail( function ( xhr ) {
					log( 'error', 'fetch_playlist AJAX failed', xhr );
					alert( 'Network error while fetching the playlist. Check the browser console (Network tab) for details.' );
				} );
		} );
	}

	// The actual fix: wait for Elementor's editor app to confirm it's
	// ready, rather than assuming this script executing means Elementor
	// is ready. Also handle the case where 'elementor:init' already
	// fired before this listener was attached (a real race condition,
	// not a hypothetical one — script execution timing varies).
	if ( window.elementor && window.elementor.channels && window.elementor.channels.editor ) {
		registerHandlers();
	} else {
		jQuery( window ).on( 'elementor:init', registerHandlers );
	}
} )();
