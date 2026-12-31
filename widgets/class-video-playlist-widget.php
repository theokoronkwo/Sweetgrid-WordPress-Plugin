<?php
namespace CEW\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Card-based YouTube video playlist: a main player plus a scrollable
 * list of videos, either entered manually (with oEmbed autofill, no API
 * key needed) or auto-fetched from a playlist/channel URL (needs a
 * YouTube Data API key — see admin/class-settings.php).
 *
 * The editor-panel "Fetch" buttons are powered by assets/js/video-playlist-editor.js,
 * which hooks Elementor's BUTTON control event system. That integration
 * is the one piece of this widget I could not exercise against a live
 * Elementor install while building it — verify it on a real site before
 * relying on it for client work.
 */
class Video_Playlist_Widget extends Widget_Base {

	public function get_name(): string {
		return 'cew-video-playlist';
	}

	public function get_title(): string {
		return esc_html__( 'Video Playlist', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-playlist';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'video', 'youtube', 'playlist', 'channel' ];
	}

	protected function register_controls(): void {

		// =====================================================================
		// CONTENT TAB
		// =====================================================================

		// ---- Content: Playlist Title -------------------------------------------
		$this->start_controls_section(
			'section_playlist_title',
			[ 'label' => esc_html__( 'Playlist Title', 'sweetgrid' ) ]
		);

		$this->add_control(
			'playlist_title',
			[
				'label'       => esc_html__( 'Playlist Title (sidebar heading)', 'sweetgrid' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Playlist', 'sweetgrid' ),
				'placeholder' => esc_html__( 'e.g. Playlist, Watch Next, Episodes', 'sweetgrid' ),
				'description' => esc_html__( 'This is the small heading above the video list, not the heading under the main video — that comes from each video\'s own Title field under Videos below.', 'sweetgrid' ),
			]
		);

		$this->end_controls_section();

		// ---- Content: Video Source ---------------------------------------------
		$this->start_controls_section(
			'section_source',
			[ 'label' => esc_html__( 'Video Source', 'sweetgrid' ) ]
		);

		$this->add_control(
			'number_of_videos',
			[
				'label'       => esc_html__( 'Number of Videos to Show', 'sweetgrid' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 50,
				'default'     => 3,
				'description' => esc_html__( 'Caps how many videos display, whichever source you use below.', 'sweetgrid' ),
			]
		);

		$this->add_control(
			'source_mode',
			[
				'label'   => esc_html__( 'Add Videos By', 'sweetgrid' ),
				'type'    => Controls_Manager::CHOOSE,
				'toggle'  => false,
				'default' => 'manual',
				'options' => [
					'manual' => [ 'title' => esc_html__( 'Manual List', 'sweetgrid' ), 'icon' => 'eicon-list' ],
					'auto'   => [ 'title' => esc_html__( 'Playlist / Channel URL', 'sweetgrid' ), 'icon' => 'eicon-youtube' ],
				],
			]
		);

		$this->add_control(
			'playlist_source_url',
			[
				'label'       => esc_html__( 'Playlist or Channel URL', 'sweetgrid' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'https://www.youtube.com/playlist?list=... or https://www.youtube.com/@channel', 'sweetgrid' ),
				'condition'   => [ 'source_mode' => 'auto' ],
			]
		);

		$this->add_control(
			'fetch_playlist_button',
			[
				'type'        => Controls_Manager::BUTTON,
				'label'       => esc_html__( 'Fetch Videos', 'sweetgrid' ),
				'text'        => esc_html__( 'Fetch Playlist / Channel', 'sweetgrid' ),
				'event'       => 'cew:fetch_playlist',
				'condition'   => [ 'source_mode' => 'auto' ],
				'description' => esc_html__( 'Requires a YouTube API key under Settings → Sweetgrid Video Playlist. Populates the video list below — you can still edit it manually afterward.', 'sweetgrid' ),
			]
		);

		$this->end_controls_section();

		// ---- Content: Videos (manual list + fetch results land here too) -------
		$this->start_controls_section(
			'section_videos',
			[ 'label' => esc_html__( 'Videos', 'sweetgrid' ) ]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'video_url',
			[
				'label'       => esc_html__( 'YouTube Video URL', 'sweetgrid' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'https://www.youtube.com/watch?v=...', 'sweetgrid' ),
			]
		);

		$repeater->add_control(
			'fetch_video_data_button',
			[
				'type'  => Controls_Manager::BUTTON,
				'label' => esc_html__( 'Fetch Video Data', 'sweetgrid' ),
				'text'  => esc_html__( 'Fetch Video Data', 'sweetgrid' ),
				'event' => 'cew:fetch_video_data',
			]
		);

		$repeater->add_control(
			'title_override',
			[
				'label'       => esc_html__( 'Video Title (shown as the big heading)', 'sweetgrid' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'Filled by Fetch Video Data, or type your own', 'sweetgrid' ),
			]
		);

		$repeater->add_control(
			'thumbnail_override',
			[
				'label' => esc_html__( 'Thumbnail', 'sweetgrid' ),
				'type'  => Controls_Manager::MEDIA,
			]
		);

		$repeater->add_control(
			'duration_override',
			[
				'label'       => esc_html__( 'Duration (optional)', 'sweetgrid' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'e.g. 4:13', 'sweetgrid' ),
				'description' => esc_html__( 'oEmbed does not return duration — only the "Fetch Playlist / Channel" auto-fetch path can fill this automatically. Otherwise, enter it by hand.', 'sweetgrid' ),
			]
		);

		$repeater->add_control(
			'category_label',
			[
				'label'       => esc_html__( 'Category Badge (optional)', 'sweetgrid' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'e.g. Entrepreneurship', 'sweetgrid' ),
			]
		);

		$repeater->add_control(
			'guest_name',
			[
				'label'       => esc_html__( 'Subtitle / Guest Name (optional)', 'sweetgrid' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'e.g. Jane Doe · Founder', 'sweetgrid' ),
			]
		);

		$repeater->add_control(
			'teaser',
			[
				'label'       => esc_html__( 'Teaser Text (optional)', 'sweetgrid' ),
				'type'        => Controls_Manager::TEXTAREA,
				'placeholder' => esc_html__( 'One-line description shown under the main video when this item is active.', 'sweetgrid' ),
			]
		);

		$this->add_control(
			'videos',
			[
				'label'       => esc_html__( 'Videos', 'sweetgrid' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => [
					[ 'title_override' => esc_html__( 'Sample Video', 'sweetgrid' ) ],
				],
				'title_field' => '{{{ title_override }}}',
			]
		);

		$this->end_controls_section();

		// ---- Content: Additional Options ----------------------------------------
		$this->start_controls_section(
			'section_additional_options',
			[ 'label' => esc_html__( 'Additional Options', 'sweetgrid' ) ]
		);

		$this->add_control(
			'heading_autoplay',
			[
				'label' => esc_html__( 'Autoplay', 'sweetgrid' ),
				'type'  => Controls_Manager::HEADING,
			]
		);

		$this->add_control(
			'autoplay_on_load',
			[
				'label'        => esc_html__( 'On Load', 'sweetgrid' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Show', 'sweetgrid' ),
				'label_off'    => esc_html__( 'Hide', 'sweetgrid' ),
				'default'      => '',
				'description'  => esc_html__( 'Browsers block unmuted autoplay; the player loads muted when this is on.', 'sweetgrid' ),
			]
		);

		$this->add_control(
			'autoplay_next_up',
			[
				'label'     => esc_html__( 'Next Up', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => '',
			]
		);

		$this->add_control(
			'indicate_watched',
			[
				'label'     => esc_html__( 'Indicate Watched', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Yes', 'sweetgrid' ),
				'label_off' => esc_html__( 'No', 'sweetgrid' ),
				'default'   => '',
				'separator' => 'before',
			]
		);

		$this->add_control(
			'show_video_count',
			[
				'label'     => esc_html__( 'Video Count', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Yes', 'sweetgrid' ),
				'label_off' => esc_html__( 'No', 'sweetgrid' ),
				'default'   => 'yes',
			]
		);

		$this->add_control(
			'show_duration',
			[
				'label'     => esc_html__( 'Duration', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => 'yes',
			]
		);

		$this->add_control(
			'show_thumbnails',
			[
				'label'     => esc_html__( 'Thumbnails', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => 'yes',
			]
		);

		$this->add_control(
			'play_icon',
			[
				'label'     => esc_html__( 'Play Icon', 'sweetgrid' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => [ 'value' => 'fas fa-play', 'library' => 'fa-solid' ],
			]
		);

		$this->add_control(
			'watched_icon',
			[
				'label'     => esc_html__( 'Watched Icon', 'sweetgrid' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => [ 'value' => 'fas fa-check-circle', 'library' => 'fa-solid' ],
				'condition' => [ 'indicate_watched' => 'yes' ],
			]
		);

		$this->add_control(
			'lazy_load',
			[
				'label'       => esc_html__( 'Lazy Load', 'sweetgrid' ),
				'type'        => Controls_Manager::SWITCHER,
				'label_on'    => esc_html__( 'Yes', 'sweetgrid' ),
				'label_off'   => esc_html__( 'No', 'sweetgrid' ),
				'default'     => '',
				'separator'   => 'before',
				'description' => esc_html__( 'Delays creating the YouTube player until the widget scrolls into view.', 'sweetgrid' ),
			]
		);

		$this->end_controls_section();

		// =====================================================================
		// STYLE TAB
		// =====================================================================

		// ---- Style: Layout ---------------------------------------------------
		$this->start_controls_section(
			'section_style_layout',
			[
				'label' => esc_html__( 'Layout', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'main_video_position',
			[
				'label'   => esc_html__( 'Main Video Position', 'sweetgrid' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'left',
				'options' => [
					'left'  => [ 'title' => esc_html__( 'Left', 'sweetgrid' ), 'icon' => 'eicon-h-align-left' ],
					'right' => [ 'title' => esc_html__( 'Right', 'sweetgrid' ), 'icon' => 'eicon-h-align-right' ],
				],
				'selectors_dictionary' => [
					'left'  => 'row',
					'right' => 'row-reverse',
				],
				'selectors' => [
					'{{WRAPPER}} .cew-video-playlist' => 'flex-direction: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();

		// ---- Style: Playlist Name -----------------------------------------------
		$this->start_controls_section(
			'section_style_playlist_name',
			[
				'label' => esc_html__( 'Playlist Name', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'playlist_title_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .cew-video-playlist__list-header' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'playlist_title_color',
			[
				'label'     => esc_html__( 'Title Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => [ '{{WRAPPER}} .cew-video-playlist__title' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'playlist_title_typography',
				'label'    => esc_html__( 'Title Typography', 'sweetgrid' ),
				'selector' => '{{WRAPPER}} .cew-video-playlist__title',
			]
		);

		$this->add_control(
			'playlist_count_color',
			[
				'label'     => esc_html__( 'Video Count Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#6b7280',
				'selectors' => [ '{{WRAPPER}} .cew-video-playlist__count' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'playlist_count_typography',
				'label'    => esc_html__( 'Video Count Typography', 'sweetgrid' ),
				'selector' => '{{WRAPPER}} .cew-video-playlist__count',
			]
		);

		$this->end_controls_section();

		// ---- Style: Main Video Info (guest / title / teaser under the player) ----
		$this->start_controls_section(
			'section_style_main_meta',
			[
				'label'       => esc_html__( 'Main Video Info', 'sweetgrid' ),
				'tab'         => Controls_Manager::TAB_STYLE,
				'description' => esc_html__( 'Styles the guest name, title, and teaser text shown below the main video — this is the big heading (e.g. a video\'s own title).', 'sweetgrid' ),
			]
		);

		$this->add_control(
			'heading_meta_guest',
			[
				'label' => esc_html__( 'Guest / Subtitle', 'sweetgrid' ),
				'type'  => Controls_Manager::HEADING,
			]
		);

		$this->add_control(
			'meta_guest_color',
			[
				'label'     => esc_html__( 'Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .cew-video-playlist__meta-guest' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'meta_guest_typography',
				'selector' => '{{WRAPPER}} .cew-video-playlist__meta-guest',
			]
		);

		$this->add_control(
			'heading_meta_title',
			[
				'label'     => esc_html__( 'Title', 'sweetgrid' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'meta_title_color',
			[
				'label'     => esc_html__( 'Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => [ '{{WRAPPER}} .cew-video-playlist__meta-title' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'meta_title_typography',
				'selector' => '{{WRAPPER}} .cew-video-playlist__meta-title',
			]
		);

		$this->add_responsive_control(
			'meta_title_margin',
			[
				'label'      => esc_html__( 'Margin', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'default'    => [ 'top' => '0', 'right' => '0', 'bottom' => '8', 'left' => '0', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-video-playlist__meta-title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'heading_meta_teaser',
			[
				'label'     => esc_html__( 'Teaser Text', 'sweetgrid' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'meta_teaser_color',
			[
				'label'     => esc_html__( 'Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#4b5563',
				'selectors' => [ '{{WRAPPER}} .cew-video-playlist__meta-teaser' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'meta_teaser_typography',
				'selector' => '{{WRAPPER}} .cew-video-playlist__meta-teaser',
			]
		);

		$this->add_responsive_control(
			'meta_padding',
			[
				'label'      => esc_html__( 'Section Padding', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'default'    => [ 'top' => '20', 'right' => '20', 'bottom' => '20', 'left' => '20', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-video-playlist__meta' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'separator'  => 'before',
			]
		);

		$this->end_controls_section();

		// ---- Style: Item -------------------------------------------------------
		$this->start_controls_section(
			'section_style_item',
			[
				'label' => esc_html__( 'Item', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->start_controls_tabs( 'item_style_tabs' );

		$this->start_controls_tab( 'item_style_normal', [ 'label' => esc_html__( 'Normal', 'sweetgrid' ) ] );

		$this->add_control(
			'item_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .cew-video-playlist__item' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'item_color',
			[
				'label'     => esc_html__( 'Title Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => [ '{{WRAPPER}} .cew-video-playlist__item-title' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'item_style_active', [ 'label' => esc_html__( 'Active', 'sweetgrid' ) ] );

		$this->add_control(
			'item_bg_color_active',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#f3f4f6',
				'selectors' => [ '{{WRAPPER}} .cew-video-playlist__item.is-active' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'item_color_active',
			[
				'label'     => esc_html__( 'Title Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .cew-video-playlist__item.is-active .cew-video-playlist__item-title' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'item_typography',
				'label'    => esc_html__( 'Typography', 'sweetgrid' ),
				'selector' => '{{WRAPPER}} .cew-video-playlist__item-title',
			]
		);

		$this->end_controls_section();

		// ---- Style: Duration -----------------------------------------------------
		$this->start_controls_section(
			'section_style_duration',
			[
				'label' => esc_html__( 'Duration', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'duration_color',
			[
				'label'     => esc_html__( 'Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#6b7280',
				'selectors' => [ '{{WRAPPER}} .cew-video-playlist__duration' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'duration_typography',
				'selector' => '{{WRAPPER}} .cew-video-playlist__duration',
			]
		);

		$this->end_controls_section();

		// ---- Style: Icon -----------------------------------------------------------
		$this->start_controls_section(
			'section_style_icon',
			[
				'label' => esc_html__( 'Icon', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'icon_color',
			[
				'label'     => esc_html__( 'Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [
					'{{WRAPPER}} .cew-video-playlist__play-icon, {{WRAPPER}} .cew-video-playlist__watched-icon' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'icon_size',
			[
				'label'      => esc_html__( 'Size', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 8, 'max' => 60 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 16 ],
				'selectors'  => [
					'{{WRAPPER}} .cew-video-playlist__play-icon, {{WRAPPER}} .cew-video-playlist__watched-icon' => 'font-size: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'icon_shadow',
				'selector' => '{{WRAPPER}} .cew-video-playlist__play-icon, {{WRAPPER}} .cew-video-playlist__watched-icon',
			]
		);

		$this->end_controls_section();

		// ---- Style: Sections (widget container) -------------------------------------
		$this->start_controls_section(
			'section_style_sections',
			[
				'label' => esc_html__( 'Sections', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'sections_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [
					'{{WRAPPER}} .cew-video-playlist__main, {{WRAPPER}} .cew-video-playlist__list' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'sections_color',
			[
				'label'     => esc_html__( 'Text Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .cew-video-playlist' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'sections_typography',
				'selector' => '{{WRAPPER}} .cew-video-playlist',
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'sections_border',
				'selector' => '{{WRAPPER}} .cew-video-playlist__main, {{WRAPPER}} .cew-video-playlist__list',
			]
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$videos   = $settings['videos'];
		$limit    = ! empty( $settings['number_of_videos'] ) ? (int) $settings['number_of_videos'] : count( $videos );
		$videos   = array_slice( $videos, 0, max( 1, $limit ) );

		if ( empty( $videos ) ) {
			echo '<p>' . esc_html__( 'Add at least one video to display the playlist.', 'sweetgrid' ) . '</p>';
			return;
		}

		$widget_id     = 'cew-video-playlist-' . $this->get_id();
		$first_video   = $videos[0];
		$first_id      = \CEW\Youtube_Service::parse_video_id( $first_video['video_url'] ?? '' );

		$data_attrs = [
			'data-widget-id'      => $widget_id,
			'data-autoplay-load'  => 'yes' === $settings['autoplay_on_load'] ? '1' : '0',
			'data-autoplay-next'  => 'yes' === $settings['autoplay_next_up'] ? '1' : '0',
			'data-indicate-watched' => 'yes' === $settings['indicate_watched'] ? '1' : '0',
			'data-lazy-load'      => 'yes' === $settings['lazy_load'] ? '1' : '0',
		];
		$data_attr_string = '';
		foreach ( $data_attrs as $key => $value ) {
			$data_attr_string .= sprintf( ' %s="%s"', esc_attr( $key ), esc_attr( $value ) );
		}
		?>
		<div class="cew-video-playlist" id="<?php echo esc_attr( $widget_id ); ?>"<?php echo $data_attr_string; // phpcs:ignore ?>>

			<div class="cew-video-playlist__main">
				<div class="cew-video-playlist__player" data-video-id="<?php echo esc_attr( $first_id ?: '' ); ?>">
					<div class="cew-video-playlist__player-frame"></div>
					<?php if ( ! empty( $first_video['category_label'] ) ) : ?>
						<span class="cew-video-playlist__player-badge"><?php echo esc_html( $first_video['category_label'] ); ?></span>
					<?php endif; ?>
				</div>
				<div class="cew-video-playlist__meta">
					<?php if ( ! empty( $first_video['guest_name'] ) ) : ?>
						<div class="cew-video-playlist__meta-guest"><?php echo esc_html( $first_video['guest_name'] ); ?></div>
					<?php endif; ?>
					<h3 class="cew-video-playlist__meta-title"><?php echo esc_html( $first_video['title_override'] ?? '' ); ?></h3>
					<?php if ( ! empty( $first_video['teaser'] ) ) : ?>
						<p class="cew-video-playlist__meta-teaser"><?php echo esc_html( $first_video['teaser'] ); ?></p>
					<?php endif; ?>
				</div>
			</div>

			<div class="cew-video-playlist__list">
				<div class="cew-video-playlist__list-header">
					<span class="cew-video-playlist__title"><?php echo esc_html( $settings['playlist_title'] ); ?></span>
					<?php if ( 'yes' === $settings['show_video_count'] ) : ?>
						<span class="cew-video-playlist__count">
							<?php
							printf(
								/* translators: %d: number of videos */
								esc_html( _n( '%d Video', '%d Videos', count( $videos ), 'sweetgrid' ) ),
								count( $videos )
							);
							?>
						</span>
					<?php endif; ?>
				</div>

				<div class="cew-video-playlist__items">
					<?php foreach ( $videos as $index => $video ) :
						$video_id = \CEW\Youtube_Service::parse_video_id( $video['video_url'] ?? '' );
						if ( ! $video_id ) {
							continue;
						}
						$is_active = ( 0 === $index );
						?>
						<button
							type="button"
							class="cew-video-playlist__item<?php echo $is_active ? ' is-active' : ''; ?>"
							data-video-id="<?php echo esc_attr( $video_id ); ?>"
							data-title="<?php echo esc_attr( $video['title_override'] ?? '' ); ?>"
							data-guest="<?php echo esc_attr( $video['guest_name'] ?? '' ); ?>"
							data-teaser="<?php echo esc_attr( $video['teaser'] ?? '' ); ?>"
							data-category="<?php echo esc_attr( $video['category_label'] ?? '' ); ?>"
						>
							<?php if ( 'yes' === $settings['show_thumbnails'] ) : ?>
								<span class="cew-video-playlist__item-thumb">
									<?php if ( ! empty( $video['thumbnail_override']['url'] ) ) : ?>
										<img src="<?php echo esc_url( $video['thumbnail_override']['url'] ); ?>" alt="" />
									<?php endif; ?>
									<span class="cew-video-playlist__play-icon">
										<?php \Elementor\Icons_Manager::render_icon( $settings['play_icon'], [ 'aria-hidden' => 'true' ] ); ?>
									</span>
									<?php if ( 'yes' === $settings['indicate_watched'] ) : ?>
										<span class="cew-video-playlist__watched-icon" hidden>
											<?php \Elementor\Icons_Manager::render_icon( $settings['watched_icon'], [ 'aria-hidden' => 'true' ] ); ?>
										</span>
									<?php endif; ?>
								</span>
							<?php endif; ?>

							<span class="cew-video-playlist__item-body">
								<?php if ( ! empty( $video['category_label'] ) ) : ?>
									<span class="cew-video-playlist__item-badge"><?php echo esc_html( $video['category_label'] ); ?></span>
								<?php endif; ?>
								<span class="cew-video-playlist__item-title"><?php echo esc_html( $video['title_override'] ?? '' ); ?></span>
								<?php if ( ! empty( $video['guest_name'] ) ) : ?>
									<span class="cew-video-playlist__item-guest"><?php echo esc_html( $video['guest_name'] ); ?></span>
								<?php endif; ?>
							</span>

							<?php if ( 'yes' === $settings['show_duration'] && ! empty( $video['duration_override'] ) ) : ?>
								<span class="cew-video-playlist__duration"><?php echo esc_html( $video['duration_override'] ); ?></span>
							<?php endif; ?>
						</button>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}
}
