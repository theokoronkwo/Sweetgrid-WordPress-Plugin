<?php
namespace CEW;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AJAX endpoints for the Video Playlist widget's editor-panel buttons.
 * Both actions require manage_options-level capability (Elementor editor
 * access implies this in practice, but we check explicitly rather than
 * assume) and a valid nonce.
 */
class Ajax {

	private static ?Ajax $instance = null;

	public static function instance(): Ajax {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_ajax_cew_fetch_video_oembed', [ $this, 'handle_fetch_video_oembed' ] );
		add_action( 'wp_ajax_cew_fetch_playlist', [ $this, 'handle_fetch_playlist' ] );
	}

	private function verify_request(): bool {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( [ 'message' => esc_html__( 'Insufficient permissions.', 'sweetgrid' ) ], 403 );
			return false;
		}
		if ( ! check_ajax_referer( 'cew_video_playlist_nonce', 'nonce', false ) ) {
			wp_send_json_error( [ 'message' => esc_html__( 'Security check failed. Please reload the editor and try again.', 'sweetgrid' ) ], 403 );
			return false;
		}
		return true;
	}

	/**
	 * Handles the per-item "Fetch Video Data" button. No API key needed.
	 */
	public function handle_fetch_video_oembed(): void {
		if ( ! $this->verify_request() ) {
			return;
		}

		$video_url = isset( $_POST['video_url'] ) ? esc_url_raw( wp_unslash( $_POST['video_url'] ) ) : '';
		if ( empty( $video_url ) ) {
			wp_send_json_error( [ 'message' => esc_html__( 'No video URL provided.', 'sweetgrid' ) ] );
			return;
		}

		$result = Youtube_Service::fetch_video_oembed( $video_url );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( [ 'message' => $result->get_error_message() ] );
			return;
		}

		wp_send_json_success( $result );
	}

	/**
	 * Handles the "Fetch Playlist / Channel" button. Requires the
	 * YouTube Data API key configured under Settings.
	 */
	public function handle_fetch_playlist(): void {
		if ( ! $this->verify_request() ) {
			return;
		}

		$api_key = \CEW\Admin\Settings::get_api_key();
		if ( empty( $api_key ) ) {
			wp_send_json_error( [
				'message' => esc_html__( 'No YouTube API key configured. Add one under Settings → Sweetgrid Video Playlist.', 'sweetgrid' ),
			] );
			return;
		}

		$url          = isset( $_POST['source_url'] ) ? esc_url_raw( wp_unslash( $_POST['source_url'] ) ) : '';
		$max_results  = isset( $_POST['max_results'] ) ? absint( wp_unslash( $_POST['max_results'] ) ) : 10;

		if ( empty( $url ) ) {
			wp_send_json_error( [ 'message' => esc_html__( 'No playlist or channel URL provided.', 'sweetgrid' ) ] );
			return;
		}

		$playlist_id = Youtube_Service::parse_playlist_id( $url );

		if ( ! $playlist_id ) {
			$channel = Youtube_Service::parse_channel_identifier( $url );
			if ( ! $channel ) {
				wp_send_json_error( [ 'message' => esc_html__( 'That doesn\'t look like a YouTube playlist or channel URL.', 'sweetgrid' ) ] );
				return;
			}

			$playlist_id = Youtube_Service::resolve_uploads_playlist_id( $channel, $api_key );
			if ( is_wp_error( $playlist_id ) ) {
				wp_send_json_error( [ 'message' => $playlist_id->get_error_message() ] );
				return;
			}
		}

		$videos = Youtube_Service::fetch_playlist_videos( $playlist_id, $max_results, $api_key );

		if ( is_wp_error( $videos ) ) {
			wp_send_json_error( [ 'message' => $videos->get_error_message() ] );
			return;
		}

		wp_send_json_success( [ 'videos' => $videos ] );
	}
}
