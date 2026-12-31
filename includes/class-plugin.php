<?php
namespace CEW;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin singleton.
 *
 * Responsible for:
 * - Verifying Elementor (and PHP version) requirements are met.
 * - Registering our custom Elementor widget category.
 * - Loading and registering each widget class with Elementor.
 * - Enqueueing shared front-end and editor CSS/JS.
 * - Booting the admin settings page (YouTube API key) and the
 *   YouTube data-fetch AJAX endpoints used by the Video Playlist widget.
 * - Booting the bundled Portfolio module (post type, services, shortcode).
 * - Booting the bundled Packages module (groups, packages, requests, invoices).
 */
final class Plugin {

	const CATEGORY_SLUG = 'custom-elementor-widgets';

	private static ?Plugin $instance = null;

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		if ( ! $this->is_compatible() ) {
			return;
		}

		add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );
		add_action( 'elementor/elements/categories_registered', [ $this, 'register_category' ] );
		add_action( 'elementor/frontend/after_enqueue_styles', [ $this, 'enqueue_styles' ] );
		add_action( 'elementor/frontend/after_register_scripts', [ $this, 'register_scripts' ] );
		add_action( 'elementor/editor/after_enqueue_scripts', [ $this, 'enqueue_editor_scripts' ] );

		require_once CEW_PLUGIN_DIR . 'admin/class-settings.php';
		require_once CEW_PLUGIN_DIR . 'includes/class-youtube-service.php';
		require_once CEW_PLUGIN_DIR . 'includes/class-ajax.php';
		require_once CEW_PLUGIN_DIR . 'includes/class-elementor-tools.php';
		require_once CEW_PLUGIN_DIR . 'includes/class-portfolio.php';
		require_once CEW_PLUGIN_DIR . 'includes/class-portfolio-setup.php';
		require_once CEW_PLUGIN_DIR . 'includes/class-invoice.php';
		require_once CEW_PLUGIN_DIR . 'includes/class-package-requests.php';
		require_once CEW_PLUGIN_DIR . 'includes/class-packages-admin.php';
		require_once CEW_PLUGIN_DIR . 'includes/class-packages-setup.php';
		require_once CEW_PLUGIN_DIR . 'includes/class-packages.php';

		\CEW\Admin\Settings::instance();
		\CEW\Ajax::instance();
		\CEW\Portfolio::instance();
		\CEW\Portfolio_Setup::instance();
		\CEW\Packages::instance();
	}

	/**
	 * Checks PHP version and that Elementor is active and new enough.
	 * Shows an admin notice and bails instead of fatal-erroring if not.
	 */
	private function is_compatible(): bool {
		if ( ! did_action( 'elementor/loaded' ) && ! defined( 'ELEMENTOR_VERSION' ) ) {
			add_action( 'admin_notices', [ $this, 'notice_missing_elementor' ] );
			return false;
		}

		if ( defined( 'ELEMENTOR_VERSION' ) && version_compare( ELEMENTOR_VERSION, CEW_MIN_ELEMENTOR_VERSION, '<' ) ) {
			add_action( 'admin_notices', [ $this, 'notice_minimum_elementor_version' ] );
			return false;
		}

		if ( version_compare( PHP_VERSION, CEW_MIN_PHP_VERSION, '<' ) ) {
			add_action( 'admin_notices', [ $this, 'notice_minimum_php_version' ] );
			return false;
		}

		return true;
	}

	public function notice_missing_elementor(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			esc_html__( 'Sweetgrid requires Elementor to be installed and activated.', 'sweetgrid' )
		);
	}

	public function notice_minimum_elementor_version(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			/* translators: %s: Required Elementor version */
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			sprintf( esc_html__( 'Sweetgrid requires Elementor version %s or greater.', 'sweetgrid' ), CEW_MIN_ELEMENTOR_VERSION )
		);
	}

	public function notice_minimum_php_version(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			/* translators: %s: Required PHP version */
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			sprintf( esc_html__( 'Sweetgrid requires PHP version %s or greater.', 'sweetgrid' ), CEW_MIN_PHP_VERSION )
		);
	}

	/**
	 * Whether WooCommerce is active. The four WooCommerce-dependent widgets
	 * check this before registering, so the plugin degrades gracefully
	 * (other widgets still work) if WooCommerce is missing or deactivated.
	 */
	public static function is_woocommerce_active(): bool {
		return class_exists( '\WooCommerce' );
	}

	/**
	 * Whether the companion Episode Manager plugin is active. The two
	 * Episode-* widgets check this before registering, same pattern as
	 * is_woocommerce_active() above — Sweetgrid stays a general-purpose
	 * widget pack and never registers the `episode` post type itself.
	 */
	public static function is_episode_manager_active(): bool {
		return post_type_exists( 'episode' ) && class_exists( '\EpisodeManager\Helpers' );
	}

	/**
	 * Separately gated from is_episode_manager_active() because the
	 * `guest` post type only exists from Episode Manager v1.1.0 —
	 * a site running an older Episode Manager (episodes only, no
	 * guests) should still get the Episode widgets without Guest Grid
	 * showing up and immediately erroring.
	 */
	public static function is_guest_manager_active(): bool {
		return post_type_exists( 'guest' ) && class_exists( '\EpisodeManager\Helpers' );
	}

	public function register_category( $elements_manager ): void {
		$elements_manager->add_category(
			self::CATEGORY_SLUG,
			[
				'title' => esc_html__( 'Sweetgrid', 'sweetgrid' ),
				'icon'  => 'eicon-apps',
			]
		);
	}

	public function register_widgets( $widgets_manager ): void {
		require_once CEW_PLUGIN_DIR . 'widgets/class-dual-button-widget.php';
		require_once CEW_PLUGIN_DIR . 'widgets/class-vertical-timeline-widget.php';
		require_once CEW_PLUGIN_DIR . 'widgets/class-comparison-table-widget.php';
		require_once CEW_PLUGIN_DIR . 'widgets/class-video-playlist-widget.php';
		require_once CEW_PLUGIN_DIR . 'widgets/class-organogram-widget.php';
		require_once CEW_PLUGIN_DIR . 'widgets/class-portfolio-grid-widget.php';
		require_once CEW_PLUGIN_DIR . 'widgets/class-portfolio-project-widget.php';
		require_once CEW_PLUGIN_DIR . 'widgets/class-packages-widget.php';

		$widgets_manager->register( new \CEW\Widgets\Dual_Button_Widget() );
		$widgets_manager->register( new \CEW\Widgets\Vertical_Timeline_Widget() );
		$widgets_manager->register( new \CEW\Widgets\Comparison_Table_Widget() );
		$widgets_manager->register( new \CEW\Widgets\Video_Playlist_Widget() );
		$widgets_manager->register( new \CEW\Widgets\Organogram_Widget() );
		$widgets_manager->register( new \CEW\Widgets\Portfolio_Grid_Widget() );
		$widgets_manager->register( new \CEW\Widgets\Portfolio_Project_Widget() );
		$widgets_manager->register( new \CEW\Widgets\Packages_Widget() );

		if ( self::is_woocommerce_active() ) {
			require_once CEW_PLUGIN_DIR . 'widgets/class-woo-mini-cart-widget.php';
			require_once CEW_PLUGIN_DIR . 'widgets/class-woo-my-account-widget.php';
			require_once CEW_PLUGIN_DIR . 'widgets/class-woo-checkout-widget.php';
			require_once CEW_PLUGIN_DIR . 'widgets/class-woo-user-profile-widget.php';

			$widgets_manager->register( new \CEW\Widgets\Woo_Mini_Cart_Widget() );
			$widgets_manager->register( new \CEW\Widgets\Woo_My_Account_Widget() );
			$widgets_manager->register( new \CEW\Widgets\Woo_Checkout_Widget() );
			$widgets_manager->register( new \CEW\Widgets\Woo_User_Profile_Widget() );
		}

		// Header composes the logo/menu/button UI plus, if available, the
		// mini cart and user profile render logic above — registered last
		// so those classes already exist when it needs them.
		require_once CEW_PLUGIN_DIR . 'widgets/class-header-widget.php';
		$widgets_manager->register( new \CEW\Widgets\Header_Widget() );

		if ( self::is_episode_manager_active() ) {
			require_once CEW_PLUGIN_DIR . 'widgets/class-episode-grid-widget.php';
			require_once CEW_PLUGIN_DIR . 'widgets/class-episode-player-widget.php';

			$widgets_manager->register( new \CEW\Widgets\Episode_Grid_Widget() );
			$widgets_manager->register( new \CEW\Widgets\Episode_Player_Widget() );
		}

		if ( self::is_guest_manager_active() ) {
			require_once CEW_PLUGIN_DIR . 'widgets/class-guest-grid-widget.php';
			$widgets_manager->register( new \CEW\Widgets\Guest_Grid_Widget() );
		}
	}

	public function register_scripts(): void {
		wp_register_script(
			'cew-widgets',
			CEW_PLUGIN_URL . 'assets/js/widgets.js',
			[ 'jquery' ],
			CEW_VERSION,
			true
		);
		wp_enqueue_script( 'cew-widgets' );

		wp_register_script(
			'cew-video-playlist',
			CEW_PLUGIN_URL . 'assets/js/video-playlist.js',
			[],
			CEW_VERSION,
			true
		);
		wp_enqueue_script( 'cew-video-playlist' );

		// Registered (not force-enqueued) — declared as a dependency via
		// Organogram_Widget::get_script_depends(), so Elementor only
		// loads it on pages that actually contain the widget.
		wp_register_script(
			'cew-organogram-frontend',
			CEW_PLUGIN_URL . 'assets/js/organogram-frontend.js',
			[],
			CEW_VERSION,
			true
		);
	}

	/**
	 * Editor-only script: powers the "Fetch Video Data" and "Fetch
	 * Playlist / Channel" buttons inside the Elementor panel for the
	 * Video Playlist widget. Only loaded in the editor, never on the
	 * front end, since it talks to Elementor's internal panel APIs.
	 */
	public function enqueue_editor_scripts(): void {
		wp_enqueue_script(
			'cew-video-playlist-editor',
			CEW_PLUGIN_URL . 'assets/js/video-playlist-editor.js',
			[ 'elementor-editor' ],
			CEW_VERSION,
			true
		);

		wp_localize_script(
			'cew-video-playlist-editor',
			'cewVideoPlaylist',
			[
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'cew_video_playlist_nonce' ),
			]
		);

		// Editor-only: powers the live name-suggestion list for the
		// Team Organogram widget's "Reports To" field. See the file
		// header in organogram-editor.js for why it needs the widget's
		// Backbone settings model rather than just the DOM.
		wp_enqueue_script(
			'cew-organogram-editor',
			CEW_PLUGIN_URL . 'assets/js/organogram-editor.js',
			[ 'elementor-editor' ],
			CEW_VERSION,
			true
		);
	}

	public function enqueue_styles(): void {
		wp_enqueue_style(
			'cew-widgets',
			CEW_PLUGIN_URL . 'assets/css/widgets.css',
			[],
			CEW_VERSION
		);
	}
}
