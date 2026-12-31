<?php
namespace CEW;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Talks to YouTube on behalf of the Video Playlist widget.
 *
 * Two entirely separate data paths, deliberately kept apart:
 *
 * 1. oEmbed (fetch_video_oembed) — no API key required, works for any
 *    single public video URL, returns title/thumbnail/author only (no
 *    duration — oEmbed doesn't expose it). This backs the per-item
 *    "Fetch Video Data" button.
 *
 * 2. YouTube Data API v3 (fetch_playlist_videos) — REQUIRES an API key
 *    from Settings, and burns quota per call (cached via transient to
 *    limit that). This backs the "Fetch Playlist / Channel" button and
 *    is the only way to enumerate a playlist or channel's contents;
 *    oEmbed cannot do this. I have no network path to
 *    googleapis.com from the sandbox this was built in, so the request
 *    shapes below follow the documented API spec but have not been
 *    exercised against a live key — test this against a real playlist
 *    before trusting it in production.
 */
class Youtube_Service {

	const CACHE_TTL = 6 * HOUR_IN_SECONDS;

	/**
	 * Extract a YouTube video ID from a watch, youtu.be, or embed URL.
	 */
	public static function parse_video_id( string $url ): ?string {
		$url = trim( $url );

		if ( preg_match( '~youtu\.be/([A-Za-z0-9_-]{6,})~', $url, $m ) ) {
			return $m[1];
		}
		if ( preg_match( '~[?&]v=([A-Za-z0-9_-]{6,})~', $url, $m ) ) {
			return $m[1];
		}
		if ( preg_match( '~/embed/([A-Za-z0-9_-]{6,})~', $url, $m ) ) {
			return $m[1];
		}
		if ( preg_match( '~/shorts/([A-Za-z0-9_-]{6,})~', $url, $m ) ) {
			return $m[1];
		}
		return null;
	}

	/**
	 * Extract a YouTube playlist ID from a URL containing ?list=...
	 */
	public static function parse_playlist_id( string $url ): ?string {
		if ( preg_match( '~[?&]list=([A-Za-z0-9_-]+)~', trim( $url ), $m ) ) {
			return $m[1];
		}
		return null;
	}

	/**
	 * Extract a channel identifier from a URL: a raw channel ID
	 * (/channel/UC...), a handle (/@name), a legacy custom URL (/c/name),
	 * or a legacy username (/user/name). Returns ['type' => ..., 'value' => ...]
	 * or null if the URL doesn't look like a channel URL at all.
	 */
	public static function parse_channel_identifier( string $url ): ?array {
		$url = trim( $url );

		if ( preg_match( '~youtube\.com/channel/(UC[A-Za-z0-9_-]{20,})~', $url, $m ) ) {
			return [ 'type' => 'id', 'value' => $m[1] ];
		}
		if ( preg_match( '~youtube\.com/@([A-Za-z0-9_.-]+)~', $url, $m ) ) {
			return [ 'type' => 'handle', 'value' => $m[1] ];
		}
		if ( preg_match( '~youtube\.com/c/([A-Za-z0-9_.-]+)~', $url, $m ) ) {
			return [ 'type' => 'custom', 'value' => $m[1] ];
		}
		if ( preg_match( '~youtube\.com/user/([A-Za-z0-9_.-]+)~', $url, $m ) ) {
			return [ 'type' => 'username', 'value' => $m[1] ];
		}
		return null;
	}

	/**
	 * Fetch title/thumbnail/author for a single public video via
	 * YouTube's oEmbed endpoint. No API key needed.
	 *
	 * @return array{title:string,thumbnail:string,author:string}|WP_Error
	 */
	public static function fetch_video_oembed( string $video_url ) {
		$endpoint = add_query_arg(
			[
				'url'    => rawurlencode( $video_url ),
				'format' => 'json',
			],
			'https://www.youtube.com/oembed'
		);

		$response = wp_remote_get( $endpoint, [ 'timeout' => 10 ] );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return new \WP_Error( 'cew_oembed_failed', sprintf(
				/* translators: %d: HTTP status code */
				esc_html__( 'YouTube oEmbed request failed (HTTP %d). The video may be private, deleted, or the URL is not a valid YouTube link.', 'sweetgrid' ),
				$code
			) );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['title'] ) ) {
			return new \WP_Error( 'cew_oembed_empty', esc_html__( 'YouTube did not return video data for that URL.', 'sweetgrid' ) );
		}

		$video_id = self::parse_video_id( $video_url );

		return [
			'video_id'  => $video_id,
			'title'     => (string) $body['title'],
			'thumbnail' => (string) ( $body['thumbnail_url'] ?? '' ),
			'author'    => (string) ( $body['author_name'] ?? '' ),
		];
	}

	/**
	 * Resolve any channel identifier to its "uploads" playlist ID.
	 * Every YouTube channel has an auto-generated uploads playlist; for
	 * canonical channel IDs (UC...) it can be derived without an API
	 * call by swapping the UC prefix for UU — a well-known, documented
	 * YouTube convention. Handles and legacy custom URLs/usernames still
	 * require one channels.list call to resolve first.
	 *
	 * @return string|WP_Error
	 */
	public static function resolve_uploads_playlist_id( array $channel, string $api_key ) {
		if ( 'id' === $channel['type'] && 0 === strpos( $channel['value'], 'UC' ) ) {
			return 'UU' . substr( $channel['value'], 2 );
		}

		$params = [
			'part' => 'contentDetails',
			'key'  => $api_key,
		];

		switch ( $channel['type'] ) {
			case 'handle':
				$params['forHandle'] = '@' . ltrim( $channel['value'], '@' );
				break;
			case 'username':
				$params['forUsername'] = $channel['value'];
				break;
			case 'custom':
				// Legacy /c/ custom URLs aren't directly resolvable via
				// channels.list; search.list is the documented fallback,
				// at a higher quota cost (100 units vs 1).
				return self::resolve_uploads_playlist_id_via_search( $channel['value'], $api_key );
			default:
				return new \WP_Error( 'cew_channel_unresolvable', esc_html__( 'Could not determine the channel from that URL.', 'sweetgrid' ) );
		}

		$response = self::youtube_api_get( 'channels', $params );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$uploads = $response['items'][0]['contentDetails']['relatedPlaylists']['uploads'] ?? null;
		if ( ! $uploads ) {
			return new \WP_Error( 'cew_channel_not_found', esc_html__( 'No channel found for that handle or username.', 'sweetgrid' ) );
		}

		return $uploads;
	}

	/**
	 * @return string|WP_Error
	 */
	private static function resolve_uploads_playlist_id_via_search( string $query, string $api_key ) {
		$response = self::youtube_api_get( 'search', [
			'part'       => 'snippet',
			'type'       => 'channel',
			'q'          => $query,
			'maxResults' => 1,
			'key'        => $api_key,
		] );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$channel_id = $response['items'][0]['snippet']['channelId'] ?? null;
		if ( ! $channel_id ) {
			return new \WP_Error( 'cew_channel_not_found', esc_html__( 'No channel found for that custom URL.', 'sweetgrid' ) );
		}

		return self::resolve_uploads_playlist_id( [ 'type' => 'id', 'value' => $channel_id ], $api_key );
	}

	/**
	 * Fetch up to $max_results videos from a playlist ID (which may be
	 * a real playlist or a channel's derived uploads playlist — YouTube
	 * treats both identically via playlistItems.list).
	 *
	 * @return array<int,array{video_id:string,title:string,thumbnail:string,duration:string}>|WP_Error
	 */
	public static function fetch_playlist_videos( string $playlist_id, int $max_results, string $api_key ) {
		$max_results  = max( 1, min( 50, $max_results ) ); // playlistItems.list caps at 50 per call.
		$cache_key    = 'cew_yt_playlist_' . md5( $playlist_id . '|' . $max_results );
		$cached       = get_transient( $cache_key );
		if ( false !== $cached ) {
			return $cached;
		}

		$items_response = self::youtube_api_get( 'playlistItems', [
			'part'       => 'snippet',
			'playlistId' => $playlist_id,
			'maxResults' => $max_results,
			'key'        => $api_key,
		] );
		if ( is_wp_error( $items_response ) ) {
			return $items_response;
		}

		$raw_items = $items_response['items'] ?? [];
		if ( empty( $raw_items ) ) {
			return new \WP_Error( 'cew_playlist_empty', esc_html__( 'That playlist returned no videos (it may be empty, private, or the ID is wrong).', 'sweetgrid' ) );
		}

		$video_ids = [];
		$videos    = [];
		foreach ( $raw_items as $item ) {
			$vid = $item['snippet']['resourceId']['videoId'] ?? null;
			if ( ! $vid ) {
				continue;
			}
			$video_ids[] = $vid;
			$videos[ $vid ] = [
				'video_id'  => $vid,
				'title'     => (string) ( $item['snippet']['title'] ?? '' ),
				'thumbnail' => (string) ( $item['snippet']['thumbnails']['medium']['url'] ?? $item['snippet']['thumbnails']['default']['url'] ?? '' ),
				'duration'  => '',
			];
		}

		// One extra call to get durations, which playlistItems.list doesn't
		// return — videos.list accepts a comma-separated batch of IDs.
		if ( ! empty( $video_ids ) ) {
			$durations_response = self::youtube_api_get( 'videos', [
				'part' => 'contentDetails',
				'id'   => implode( ',', $video_ids ),
				'key'  => $api_key,
			] );
			if ( ! is_wp_error( $durations_response ) ) {
				foreach ( $durations_response['items'] ?? [] as $video ) {
					$vid = $video['id'] ?? null;
					if ( $vid && isset( $videos[ $vid ] ) ) {
						$videos[ $vid ]['duration'] = self::format_iso8601_duration( $video['contentDetails']['duration'] ?? '' );
					}
				}
			}
			// If the durations call fails, we still return titles/thumbnails —
			// duration is a nice-to-have, not worth failing the whole fetch over.
		}

		$result = array_values( $videos );
		set_transient( $cache_key, $result, self::CACHE_TTL );

		return $result;
	}

	/**
	 * Converts an ISO 8601 duration (e.g. "PT4M13S") to "4:13" / "1:04:13".
	 */
	public static function format_iso8601_duration( string $iso ): string {
		if ( empty( $iso ) || ! preg_match( '/^PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/', $iso, $m ) ) {
			return '';
		}
		$hours   = isset( $m[1] ) ? (int) $m[1] : 0;
		$minutes = isset( $m[2] ) ? (int) $m[2] : 0;
		$seconds = isset( $m[3] ) ? (int) $m[3] : 0;

		if ( $hours > 0 ) {
			return sprintf( '%d:%02d:%02d', $hours, $minutes, $seconds );
		}
		return sprintf( '%d:%02d', $minutes, $seconds );
	}

	/**
	 * @return array<string,mixed>|WP_Error
	 */
	private static function youtube_api_get( string $endpoint, array $params ) {
		$url = add_query_arg( $params, "https://www.googleapis.com/youtube/v3/{$endpoint}" );

		$response = wp_remote_get( $url, [ 'timeout' => 15 ] );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code ) {
			$message = $body['error']['message'] ?? sprintf( 'HTTP %d', $code );
			return new \WP_Error( 'cew_youtube_api_error', sprintf(
				/* translators: %s: error message returned by the YouTube API */
				esc_html__( 'YouTube API error: %s', 'sweetgrid' ),
				$message
			) );
		}

		return is_array( $body ) ? $body : [];
	}
}
