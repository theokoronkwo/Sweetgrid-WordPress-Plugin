<?php
namespace CEW\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Drop this on the single-episode Theme Builder template (Elementor
 * Pro > Theme Builder > Single, condition: Post Type > Episode). It
 * reads whichever episode is currently being viewed and renders the
 * matching player automatically — self-hosted <video>, YouTube
 * iframe, or Vimeo iframe — with zero per-episode configuration.
 *
 * This is the counterpart to Episode_Grid_Widget: the grid never
 * needs to know a video's source (it only shows the Featured Image),
 * and this widget never needs to build a grid — each does one job.
 */
class Episode_Player_Widget extends Widget_Base {

	public function get_name(): string {
		return 'cew-episode-player';
	}

	public function get_title(): string {
		return esc_html__( 'Episode Player', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-play';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'episode', 'video', 'player', 'youtube', 'vimeo' ];
	}

	protected function register_controls(): void {

		$this->start_controls_section(
			'section_content',
			[ 'label' => esc_html__( 'Content', 'sweetgrid' ) ]
		);

		$this->add_control(
			'no_video_message',
			[
				'label'   => esc_html__( 'Message When No Video Is Set', 'sweetgrid' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'No video has been added for this episode yet.', 'sweetgrid' ),
			]
		);

		$this->end_controls_section();

		// ---- Style -------------------------------------------------------
		$this->start_controls_section(
			'section_style',
			[
				'label' => esc_html__( 'Player', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'aspect_ratio',
			[
				'label'   => esc_html__( 'Aspect Ratio', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '16/9',
				'tablet_default' => '16/9',
				'mobile_default' => '9/16',
				'options' => [
					'16/9'  => esc_html__( '16:9 — Widescreen', 'sweetgrid' ),
					'9/16'  => esc_html__( '9:16 — Vertical / Shorts / Reels', 'sweetgrid' ),
					'1/1'   => esc_html__( '1:1 — Square', 'sweetgrid' ),
					'4/3'   => esc_html__( '4:3 — Standard', 'sweetgrid' ),
					'21/9'  => esc_html__( '21:9 — Cinematic', 'sweetgrid' ),
				],
				'description' => esc_html__( 'Match this to the actual video — a vertical YouTube Short forced into 16:9 will look wrong. Set separately per device if desktop and mobile need different ratios.', 'sweetgrid' ),
				'selectors' => [
					'{{WRAPPER}} .cew-episode-player' => 'aspect-ratio: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'player_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px' ],
				'default'    => [ 'top' => '12', 'right' => '12', 'bottom' => '12', 'left' => '12', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-episode-player' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow: hidden;',
				],
			]
		);

		$this->end_controls_section();
	}

	private function is_episode_manager_active(): bool {
		return post_type_exists( 'episode' ) && class_exists( '\EpisodeManager\Helpers' );
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();

		if ( ! $this->is_episode_manager_active() ) {
			echo '<p>' . esc_html__( 'Episode Player requires the Episode Manager plugin to be installed and active.', 'sweetgrid' ) . '</p>';
			return;
		}

		$post_id = get_the_ID();
		if ( ! $post_id || 'episode' !== get_post_type( $post_id ) ) {
			echo '<p>' . esc_html__( 'Episode Player only works on a single Episode template — add it to your Episode Single template in Theme Builder.', 'sweetgrid' ) . '</p>';
			return;
		}

		$embed = \EpisodeManager\Helpers::get_video_embed_html( $post_id );

		if ( ! $embed ) {
			echo '<p class="cew-episode-player__empty">' . esc_html( $settings['no_video_message'] ) . '</p>';
			return;
		}
		?>
		<div class="cew-episode-player">
			<?php echo $embed; // phpcs:ignore -- built from wp_video_shortcode()/wp_oembed_get(), both already-escaped core WP output. ?>
		</div>
		<?php
	}
}
