/**
 * Front-end behavior for the Video Playlist widget: creates a YouTube
 * IFrame Player per widget instance, wires item clicks to swap videos,
 * handles "watched" state via localStorage, autoplay-next-up, and lazy
 * loading. On mobile/tablet the two sections stack in one column via
 * CSS alone — no JS tab switcher, both stay visible at all times.
 *
 * Uses the official YouTube IFrame Player API (loaded on demand), not
 * raw iframe src swapping — that's what makes onStateChange (needed
 * for "watched" and "next up") possible at all.
 */
( function () {
	'use strict';

	var youtubeApiPromise = null;

	function loadYouTubeApi() {
		if ( youtubeApiPromise ) {
			return youtubeApiPromise;
		}
		youtubeApiPromise = new Promise( function ( resolve ) {
			if ( window.YT && window.YT.Player ) {
				resolve( window.YT );
				return;
			}
			var previousReady = window.onYouTubeIframeAPIReady;
			window.onYouTubeIframeAPIReady = function () {
				if ( typeof previousReady === 'function' ) {
					previousReady();
				}
				resolve( window.YT );
			};
			var tag = document.createElement( 'script' );
			tag.src = 'https://www.youtube.com/iframe_api';
			document.head.appendChild( tag );
		} );
		return youtubeApiPromise;
	}

	function CewVideoPlaylist( root ) {
		this.root = root;
		this.widgetId = root.getAttribute( 'data-widget-id' );
		this.autoplayOnLoad = '1' === root.getAttribute( 'data-autoplay-load' );
		this.autoplayNext = '1' === root.getAttribute( 'data-autoplay-next' );
		this.indicateWatched = '1' === root.getAttribute( 'data-indicate-watched' );
		this.lazyLoad = '1' === root.getAttribute( 'data-lazy-load' );

		this.playerFrame = root.querySelector( '.cew-video-playlist__player-frame' );
		this.playerWrap = root.querySelector( '.cew-video-playlist__player' );
		this.items = Array.prototype.slice.call( root.querySelectorAll( '.cew-video-playlist__item' ) );
		this.metaTitle = root.querySelector( '.cew-video-playlist__meta-title' );
		this.metaGuest = root.querySelector( '.cew-video-playlist__meta-guest' );
		this.metaTeaser = root.querySelector( '.cew-video-playlist__meta-teaser' );
		this.playerBadge = root.querySelector( '.cew-video-playlist__player-badge' );

		this.player = null;
		this.watchedKey = 'cew_watched_' + this.widgetId;

		this.bindItems();
		this.applyWatchedState();

		if ( ! this.lazyLoad ) {
			this.ensurePlayer();
		} else {
			this.setupLazyLoad();
		}
	}

	CewVideoPlaylist.prototype.bindItems = function () {
		var self = this;
		this.items.forEach( function ( item ) {
			item.addEventListener( 'click', function () {
				self.setActiveItem( item );
				self.loadVideo( item.getAttribute( 'data-video-id' ), true );
			} );
		} );
	};

	CewVideoPlaylist.prototype.setActiveItem = function ( item ) {
		this.items.forEach( function ( i ) {
			i.classList.remove( 'is-active' );
		} );
		item.classList.add( 'is-active' );

		if ( this.metaTitle ) {
			this.metaTitle.textContent = item.getAttribute( 'data-title' ) || '';
		}
		if ( this.metaGuest ) {
			var guest = item.getAttribute( 'data-guest' ) || '';
			this.metaGuest.textContent = guest;
			this.metaGuest.hidden = ! guest;
		}
		if ( this.metaTeaser ) {
			var teaser = item.getAttribute( 'data-teaser' ) || '';
			this.metaTeaser.textContent = teaser;
			this.metaTeaser.hidden = ! teaser;
		}
		if ( this.playerBadge ) {
			var category = item.getAttribute( 'data-category' ) || '';
			this.playerBadge.textContent = category;
			this.playerBadge.hidden = ! category;
		}
	};

	CewVideoPlaylist.prototype.ensurePlayer = function ( videoId ) {
		var self = this;
		var startId = videoId || this.playerWrap.getAttribute( 'data-video-id' );
		if ( ! startId ) {
			return;
		}

		if ( this.player ) {
			this.loadVideo( startId, false );
			return;
		}

		loadYouTubeApi().then( function ( YT ) {
			self.player = new YT.Player( self.playerFrame, {
				videoId: startId,
				playerVars: {
					autoplay: self.autoplayOnLoad ? 1 : 0,
					mute: self.autoplayOnLoad ? 1 : 0,
					rel: 0,
				},
				events: {
					onStateChange: function ( event ) {
						self.handleStateChange( event );
					},
				},
			} );
		} );
	};

	CewVideoPlaylist.prototype.loadVideo = function ( videoId, userInitiated ) {
		if ( ! videoId ) {
			return;
		}
		if ( ! this.player ) {
			this.ensurePlayer( videoId );
			return;
		}
		if ( userInitiated ) {
			this.player.loadVideoById( videoId );
		} else {
			this.player.cueVideoById( videoId );
		}
	};

	CewVideoPlaylist.prototype.handleStateChange = function ( event ) {
		// 0 = YT.PlayerState.ENDED
		if ( 0 !== event.data ) {
			return;
		}

		var activeItem = this.root.querySelector( '.cew-video-playlist__item.is-active' );
		if ( activeItem && this.indicateWatched ) {
			this.markWatched( activeItem.getAttribute( 'data-video-id' ) );
		}

		if ( this.autoplayNext && activeItem ) {
			var next = activeItem.nextElementSibling;
			if ( next && next.classList.contains( 'cew-video-playlist__item' ) ) {
				this.setActiveItem( next );
				this.loadVideo( next.getAttribute( 'data-video-id' ), true );
			}
		}
	};

	CewVideoPlaylist.prototype.markWatched = function ( videoId ) {
		if ( ! videoId ) {
			return;
		}
		var watched = this.getWatchedList();
		if ( -1 === watched.indexOf( videoId ) ) {
			watched.push( videoId );
			try {
				localStorage.setItem( this.watchedKey, JSON.stringify( watched ) );
			} catch ( e ) {
				// Storage unavailable (private browsing, quota, etc.) — the
				// watched indicator just won't persist across visits.
			}
		}
		this.applyWatchedState();
	};

	CewVideoPlaylist.prototype.getWatchedList = function () {
		try {
			var raw = localStorage.getItem( this.watchedKey );
			return raw ? JSON.parse( raw ) : [];
		} catch ( e ) {
			return [];
		}
	};

	CewVideoPlaylist.prototype.applyWatchedState = function () {
		if ( ! this.indicateWatched ) {
			return;
		}
		var watched = this.getWatchedList();
		this.items.forEach( function ( item ) {
			var isWatched = -1 !== watched.indexOf( item.getAttribute( 'data-video-id' ) );
			var icon = item.querySelector( '.cew-video-playlist__watched-icon' );
			if ( icon ) {
				icon.hidden = ! isWatched;
			}
			item.classList.toggle( 'is-watched', isWatched );
		} );
	};

	CewVideoPlaylist.prototype.setupLazyLoad = function () {
		var self = this;
		if ( ! window.IntersectionObserver ) {
			this.ensurePlayer();
			return;
		}
		var observer = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					self.ensurePlayer();
					observer.disconnect();
				}
			} );
		}, { rootMargin: '200px' } );
		observer.observe( this.root );
	};

	function init() {
		var widgets = document.querySelectorAll( '.cew-video-playlist' );
		widgets.forEach( function ( root ) {
			if ( ! root.cewInitialized ) {
				root.cewInitialized = true;
				new CewVideoPlaylist( root );
			}
		} );
	}

	document.addEventListener( 'DOMContentLoaded', init );

	if ( window.elementorFrontend ) {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/cew-video-playlist.default', function ( $scope ) {
			var root = $scope[0].querySelector ? $scope[0].querySelector( '.cew-video-playlist' ) : null;
			if ( root && ! root.cewInitialized ) {
				root.cewInitialized = true;
				new CewVideoPlaylist( root );
			}
		} );
	}
} )();
