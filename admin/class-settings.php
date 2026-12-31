<?php
namespace CEW\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin settings page for the YouTube Data API v3 key used by the Video
 * Playlist widget's "Fetch Playlist / Channel" feature.
 *
 * Note: this key is only required for the auto-fetch (playlist/channel
 * URL) path. Manual video entry with the per-item "Fetch Video Data"
 * button uses YouTube's public oEmbed endpoint instead, which needs no
 * key at all — see class-youtube-service.php.
 */
class Settings {

	const OPTION_KEY = 'cew_youtube_api_key';

	private static ?Settings $instance = null;

	public static function instance(): Settings {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', [ $this, 'register_menu' ] );
		add_action( 'admin_init', [ $this, 'register_setting' ] );
	}

	public function register_menu(): void {
		add_options_page(
			esc_html__( 'Sweetgrid Video Playlist', 'sweetgrid' ),
			esc_html__( 'Sweetgrid Video Playlist', 'sweetgrid' ),
			'manage_options',
			'cew-video-playlist-settings',
			[ $this, 'render_page' ]
		);
	}

	public function register_setting(): void {
		register_setting(
			'cew_video_playlist_settings',
			self::OPTION_KEY,
			[
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => '',
			]
		);
	}

	public static function get_api_key(): string {
		return (string) get_option( self::OPTION_KEY, '' );
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Sweetgrid — Video Playlist Settings', 'sweetgrid' ); ?></h1>
			<p>
				<?php esc_html_e( 'Needed only if you want the Video Playlist widget to auto-fetch an entire YouTube playlist or channel from a pasted URL. Manually adding individual videos works without any key at all — use the "Fetch Video Data" button on each item instead.', 'sweetgrid' ); ?>
			</p>
			<ol>
				<li><?php esc_html_e( 'Go to the Google Cloud Console and create (or select) a project.', 'sweetgrid' ); ?></li>
				<li><?php esc_html_e( 'Enable the "YouTube Data API v3" for that project.', 'sweetgrid' ); ?></li>
				<li><?php esc_html_e( 'Create an API key under Credentials, and (recommended) restrict it to the YouTube Data API v3 and to your site\'s domain.', 'sweetgrid' ); ?></li>
				<li><?php esc_html_e( 'Paste the key below.', 'sweetgrid' ); ?></li>
			</ol>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'cew_video_playlist_settings' );
				do_settings_sections( 'cew_video_playlist_settings' );
				?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="cew_youtube_api_key"><?php esc_html_e( 'YouTube Data API Key', 'sweetgrid' ); ?></label>
						</th>
						<td>
							<input
								type="text"
								id="cew_youtube_api_key"
								name="<?php echo esc_attr( self::OPTION_KEY ); ?>"
								value="<?php echo esc_attr( self::get_api_key() ); ?>"
								class="regular-text"
								autocomplete="off"
							/>
							<p class="description">
								<?php esc_html_e( 'Stored as a WordPress option. Never printed into page HTML or exposed to visitors — all requests using it happen server-side.', 'sweetgrid' ); ?>
							</p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
