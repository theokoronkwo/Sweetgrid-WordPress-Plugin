<?php
namespace CEW\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Vertical_Timeline_Widget extends Widget_Base {

	public function get_name(): string {
		return 'cew-vertical-timeline';
	}

	public function get_title(): string {
		return esc_html__( 'Vertical Timeline', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-time-line';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'timeline', 'history', 'milestones', 'vertical' ];
	}

	protected function register_controls(): void {

		$this->start_controls_section(
			'section_items',
			[ 'label' => esc_html__( 'Timeline Items', 'sweetgrid' ) ]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'date',
			[
				'label'   => esc_html__( 'Date / Eyebrow Text', 'sweetgrid' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( '2024', 'sweetgrid' ),
			]
		);

		$repeater->add_control(
			'title',
			[
				'label'   => esc_html__( 'Title', 'sweetgrid' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Milestone Title', 'sweetgrid' ),
			]
		);

		$repeater->add_control(
			'description',
			[
				'label'   => esc_html__( 'Description', 'sweetgrid' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => esc_html__( 'Describe this milestone or event.', 'sweetgrid' ),
			]
		);

		$repeater->add_control(
			'bullet_icon',
			[
				'label'     => esc_html__( 'Bullet Icon', 'sweetgrid' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => [ 'value' => 'fas fa-flag', 'library' => 'fa-solid' ],
			]
		);

		$repeater->add_control(
			'image',
			[
				'label'   => esc_html__( 'Image (optional)', 'sweetgrid' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => [ 'url' => '' ],
			]
		);

		$this->add_control(
			'items',
			[
				'label'       => esc_html__( 'Items', 'sweetgrid' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => [
					[
						'date'        => esc_html__( 'Jan 2023', 'sweetgrid' ),
						'title'       => esc_html__( 'Project Started', 'sweetgrid' ),
						'description' => esc_html__( 'Kicked off research and initial planning.', 'sweetgrid' ),
					],
					[
						'date'        => esc_html__( 'Jun 2023', 'sweetgrid' ),
						'title'       => esc_html__( 'First Milestone', 'sweetgrid' ),
						'description' => esc_html__( 'Delivered the first working version.', 'sweetgrid' ),
					],
					[
						'date'        => esc_html__( 'Dec 2023', 'sweetgrid' ),
						'title'       => esc_html__( 'Launch', 'sweetgrid' ),
						'description' => esc_html__( 'Went live to the public.', 'sweetgrid' ),
					],
				],
				'title_field' => '{{{ title }}}',
			]
		);

		$this->end_controls_section();

		// ---- Content: Layout -----------------------------------------------
		$this->start_controls_section(
			'section_layout',
			[ 'label' => esc_html__( 'Layout', 'sweetgrid' ) ]
		);

		$this->add_control(
			'timeline_position',
			[
				'label'   => esc_html__( 'Line Position', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'left',
				'options' => [
					'left'   => esc_html__( 'Left (Cards on One Side)', 'sweetgrid' ),
					'center' => esc_html__( 'Center (Alternating)', 'sweetgrid' ),
				],
			]
		);

		$this->add_control(
			'bullet_content',
			[
				'label'   => esc_html__( 'Bullet Content', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'icon',
				'options' => [
					'icon'   => esc_html__( 'Icon', 'sweetgrid' ),
					'number' => esc_html__( 'Item Number (01, 02, 03…)', 'sweetgrid' ),
					'none'   => esc_html__( 'Empty', 'sweetgrid' ),
				],
			]
		);

		$this->add_control(
			'image_position',
			[
				'label'   => esc_html__( 'Image Position', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'top',
				'options' => [
					'top'   => esc_html__( 'Above Content', 'sweetgrid' ),
					'start' => esc_html__( 'Beside Content — Image First', 'sweetgrid' ),
					'end'   => esc_html__( 'Beside Content — Image Last', 'sweetgrid' ),
				],
				'description' => esc_html__( 'Beside Content lays the card out horizontally, image on one side and text on the other.', 'sweetgrid' ),
			]
		);

		$this->end_controls_section();

		// =====================================================================
		// STYLE TAB
		// =====================================================================

		// ---- Style: Spacing --------------------------------------------------
		$this->start_controls_section(
			'section_style_spacing',
			[
				'label' => esc_html__( 'Spacing', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'space_between',
			[
				'label'      => esc_html__( 'Space Between Items', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 32 ],
				'selectors'  => [
					'{{WRAPPER}} .cew-timeline__item:not(:last-child)' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'space_bottom',
			[
				'label'      => esc_html__( 'Space Below Widget', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 120 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 0 ],
				'selectors'  => [
					'{{WRAPPER}} .cew-timeline' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		// ---- Style: Bullet, Icon & Line ---------------------------------------
		$this->start_controls_section(
			'section_style_line',
			[
				'label' => esc_html__( 'Bullet, Icon & Line', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'heading_line',
			[
				'label' => esc_html__( 'Line', 'sweetgrid' ),
				'type'  => Controls_Manager::HEADING,
			]
		);

		$this->add_control(
			'line_color',
			[
				'label'     => esc_html__( 'Line Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e5e7eb',
				'selectors' => [ '{{WRAPPER}} .cew-timeline__line' => 'border-left-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'line_width',
			[
				'label'      => esc_html__( 'Line Width', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 1, 'max' => 10 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 2 ],
				'selectors'  => [ '{{WRAPPER}} .cew-timeline__line' => 'border-left-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'line_style',
			[
				'label'   => esc_html__( 'Line Style', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'solid',
				'options' => [
					'solid'  => esc_html__( 'Solid', 'sweetgrid' ),
					'dashed' => esc_html__( 'Dashed', 'sweetgrid' ),
					'dotted' => esc_html__( 'Dotted', 'sweetgrid' ),
				],
				'selectors' => [ '{{WRAPPER}} .cew-timeline__line' => 'border-left-style: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'heading_bullet',
			[
				'label'     => esc_html__( 'Bullet', 'sweetgrid' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'bullet_size',
			[
				'label'      => esc_html__( 'Bullet Size', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 16, 'max' => 80 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 32 ],
				'selectors'  => [
					'{{WRAPPER}} .cew-timeline__bullet' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .cew-timeline'         => '--cew-bullet-size: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'bullet_border_radius',
			[
				'label'      => esc_html__( 'Bullet Shape (Border Radius)', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'default'    => [ 'top' => '50', 'right' => '50', 'bottom' => '50', 'left' => '50', 'unit' => '%' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-timeline__bullet' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'bullet_style_tabs' );

		$this->start_controls_tab( 'bullet_style_normal', [ 'label' => esc_html__( 'Normal', 'sweetgrid' ) ] );

		$this->add_control(
			'bullet_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#2563eb',
				'selectors' => [ '{{WRAPPER}} .cew-timeline__bullet' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'bullet_icon_color',
			[
				'label'     => esc_html__( 'Icon / Number Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [ '{{WRAPPER}} .cew-timeline__bullet' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'bullet_style_hover', [ 'label' => esc_html__( 'Hover', 'sweetgrid' ) ] );

		$this->add_control(
			'bullet_bg_color_hover',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .cew-timeline__item:hover .cew-timeline__bullet' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'bullet_icon_color_hover',
			[
				'label'     => esc_html__( 'Icon / Number Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .cew-timeline__item:hover .cew-timeline__bullet' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_responsive_control(
			'bullet_icon_size',
			[
				'label'      => esc_html__( 'Icon / Number Size', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 8, 'max' => 40 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 14 ],
				'selectors'  => [ '{{WRAPPER}} .cew-timeline__bullet' => 'font-size: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'bullet_border',
				'selector' => '{{WRAPPER}} .cew-timeline__bullet',
			]
		);

		$this->end_controls_section();

		// ---- Style: Title & Date --------------------------------------------
		$this->start_controls_section(
			'section_style_title_date',
			[
				'label' => esc_html__( 'Title & Date', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'heading_title',
			[
				'label' => esc_html__( 'Title', 'sweetgrid' ),
				'type'  => Controls_Manager::HEADING,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .cew-timeline__title',
			]
		);

		$this->start_controls_tabs( 'title_style_tabs' );

		$this->start_controls_tab( 'title_style_normal', [ 'label' => esc_html__( 'Normal', 'sweetgrid' ) ] );

		$this->add_control(
			'title_color',
			[
				'label'     => esc_html__( 'Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => [ '{{WRAPPER}} .cew-timeline__title' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'title_style_hover', [ 'label' => esc_html__( 'Hover', 'sweetgrid' ) ] );

		$this->add_control(
			'title_color_hover',
			[
				'label'     => esc_html__( 'Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .cew-timeline__item:hover .cew-timeline__title' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_responsive_control(
			'title_margin',
			[
				'label'      => esc_html__( 'Margin', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'default'    => [ 'top' => '0', 'right' => '0', 'bottom' => '8', 'left' => '0', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-timeline__title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'heading_date',
			[
				'label'     => esc_html__( 'Date', 'sweetgrid' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'date_typography',
				'selector' => '{{WRAPPER}} .cew-timeline__date',
			]
		);

		$this->start_controls_tabs( 'date_style_tabs' );

		$this->start_controls_tab( 'date_style_normal', [ 'label' => esc_html__( 'Normal', 'sweetgrid' ) ] );

		$this->add_control(
			'date_color',
			[
				'label'     => esc_html__( 'Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#6b7280',
				'selectors' => [ '{{WRAPPER}} .cew-timeline__date' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'date_style_hover', [ 'label' => esc_html__( 'Hover', 'sweetgrid' ) ] );

		$this->add_control(
			'date_color_hover',
			[
				'label'     => esc_html__( 'Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .cew-timeline__item:hover .cew-timeline__date' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_responsive_control(
			'date_margin',
			[
				'label'      => esc_html__( 'Margin', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'default'    => [ 'top' => '0', 'right' => '0', 'bottom' => '4', 'left' => '0', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-timeline__date' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		// ---- Style: Description ------------------------------------------------
		$this->start_controls_section(
			'section_style_description',
			[
				'label' => esc_html__( 'Description', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'description_typography',
				'selector' => '{{WRAPPER}} .cew-timeline__description',
			]
		);

		$this->start_controls_tabs( 'description_style_tabs' );

		$this->start_controls_tab( 'description_style_normal', [ 'label' => esc_html__( 'Normal', 'sweetgrid' ) ] );

		$this->add_control(
			'description_color',
			[
				'label'     => esc_html__( 'Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#4b5563',
				'selectors' => [ '{{WRAPPER}} .cew-timeline__description' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'description_style_hover', [ 'label' => esc_html__( 'Hover', 'sweetgrid' ) ] );

		$this->add_control(
			'description_color_hover',
			[
				'label'     => esc_html__( 'Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .cew-timeline__item:hover .cew-timeline__description' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_responsive_control(
			'description_margin',
			[
				'label'      => esc_html__( 'Margin', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'default'    => [ 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-timeline__description' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		// ---- Style: Image -----------------------------------------------------
		$this->start_controls_section(
			'section_style_image',
			[
				'label' => esc_html__( 'Image', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'image_width',
			[
				'label'      => esc_html__( 'Width', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [ 'min' => 40, 'max' => 800 ],
					'%'  => [ 'min' => 10, 'max' => 100 ],
				],
				'default'    => [ 'unit' => '%', 'size' => 35 ],
				'selectors'  => [ '{{WRAPPER}} .cew-timeline__image-wrap' => 'width: {{SIZE}}{{UNIT}}; flex: 0 0 {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'image_max_width',
			[
				'label'      => esc_html__( 'Max Width', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [ 'min' => 40, 'max' => 800 ],
					'%'  => [ 'min' => 10, 'max' => 100 ],
				],
				'default'    => [ 'unit' => '%', 'size' => 100 ],
				'selectors'  => [ '{{WRAPPER}} .cew-timeline__image-wrap' => 'max-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'image_min_height',
			[
				'label'      => esc_html__( 'Min Height', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 500 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 0 ],
				'selectors'  => [ '{{WRAPPER}} .cew-timeline__image-wrap img' => 'min-height: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'image_object_fit',
			[
				'label'   => esc_html__( 'Size (Object Fit)', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'cover',
				'options' => [
					'cover'   => esc_html__( 'Cover', 'sweetgrid' ),
					'contain' => esc_html__( 'Contain', 'sweetgrid' ),
					'fill'    => esc_html__( 'Fill', 'sweetgrid' ),
				],
				'selectors' => [ '{{WRAPPER}} .cew-timeline__image-wrap img' => 'object-fit: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'image_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'default'    => [ 'top' => '12', 'right' => '12', 'bottom' => '12', 'left' => '12', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-timeline__image-wrap img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'image_space_between',
			[
				'label'      => esc_html__( 'Space Between Image & Text', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 24 ],
				'selectors'  => [ '{{WRAPPER}} .cew-timeline__content' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		// ---- Style: Content Box (Card) ------------------------------------------
		$this->start_controls_section(
			'section_style_content_box',
			[
				'label' => esc_html__( 'Content Box', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'content_width',
			[
				'label'      => esc_html__( 'Width', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [ 'min' => 200, 'max' => 1200 ],
					'%'  => [ 'min' => 10, 'max' => 100 ],
				],
				'default'    => [ 'unit' => '%', 'size' => 100 ],
				'selectors'  => [ '{{WRAPPER}} .cew-timeline__content' => 'width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->start_controls_tabs( 'content_box_tabs' );

		$this->start_controls_tab( 'content_box_tab_normal', [ 'label' => esc_html__( 'Normal', 'sweetgrid' ) ] );

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'     => 'content_background',
				'types'    => [ 'classic', 'gradient' ],
				'selector' => '{{WRAPPER}} .cew-timeline__content',
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'content_box_tab_hover', [ 'label' => esc_html__( 'Hover', 'sweetgrid' ) ] );

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'     => 'content_background_hover',
				'types'    => [ 'classic', 'gradient' ],
				'selector' => '{{WRAPPER}} .cew-timeline__content:hover',
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'content_border',
				'selector' => '{{WRAPPER}} .cew-timeline__content',
			]
		);

		$this->add_responsive_control(
			'content_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'default'    => [ 'top' => '16', 'right' => '16', 'bottom' => '16', 'left' => '16', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-timeline__content' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'content_box_shadow',
				'selector' => '{{WRAPPER}} .cew-timeline__content',
			]
		);

		$this->add_responsive_control(
			'content_padding',
			[
				'label'      => esc_html__( 'Padding', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'default'    => [ 'top' => '24', 'right' => '24', 'bottom' => '24', 'left' => '24', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-timeline__content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings       = $this->get_settings_for_display();
		$items          = $settings['items'];
		$position       = $settings['timeline_position'];
		$image_position = $settings['image_position'];
		$bullet_content = $settings['bullet_content'];
		?>
		<div class="cew-timeline cew-timeline--<?php echo esc_attr( $position ); ?>">
			<div class="cew-timeline__line"></div>
			<?php foreach ( $items as $index => $item ) :
				$side = ( 0 === $index % 2 ) ? 'left' : 'right';
				$has_image = ! empty( $item['image']['url'] );
				?>
				<div class="cew-timeline__item cew-timeline__item--<?php echo esc_attr( $side ); ?>">
					<div class="cew-timeline__bullet">
						<?php
						if ( 'icon' === $bullet_content && ! empty( $item['bullet_icon']['value'] ) ) {
							\Elementor\Icons_Manager::render_icon( $item['bullet_icon'], [ 'aria-hidden' => 'true' ] );
						} elseif ( 'number' === $bullet_content ) {
							echo esc_html( sprintf( '%02d', $index + 1 ) );
						}
						?>
					</div>
					<div class="cew-timeline__content cew-timeline__content--img-<?php echo esc_attr( $has_image ? $image_position : 'top' ); ?>">
						<?php if ( $has_image && 'top' === $image_position ) : ?>
							<div class="cew-timeline__image-wrap">
								<img src="<?php echo esc_url( $item['image']['url'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" />
							</div>
						<?php endif; ?>

						<?php if ( $has_image && 'start' === $image_position ) : ?>
							<div class="cew-timeline__image-wrap">
								<img src="<?php echo esc_url( $item['image']['url'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" />
							</div>
						<?php endif; ?>

						<div class="cew-timeline__text">
							<div class="cew-timeline__date"><?php echo esc_html( $item['date'] ); ?></div>
							<h3 class="cew-timeline__title"><?php echo esc_html( $item['title'] ); ?></h3>
							<div class="cew-timeline__description"><?php echo esc_html( $item['description'] ); ?></div>
						</div>

						<?php if ( $has_image && 'end' === $image_position ) : ?>
							<div class="cew-timeline__image-wrap">
								<img src="<?php echo esc_url( $item['image']['url'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" />
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}
}
