<?php
namespace CEW\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Utils;
use CEW\Portfolio;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Portfolio Grid: the homepage / portfolio-page card grid.
 *
 * Each card shows ONLY the project's featured image, its service label,
 * title, short description and a button. All the rendering lives in
 * \CEW\Portfolio::render_grid() so the [sweetgrid_portfolio] shortcode
 * produces the exact same cards.
 *
 * An optional section header (heading, intro text and a "View Portfolio"
 * button) sits above the cards, like the Aqentris homepage design.
 */
class Portfolio_Grid_Widget extends Widget_Base {

	public function get_name(): string {
		return 'cew-portfolio-grid';
	}

	public function get_title(): string {
		return esc_html__( 'Portfolio Grid', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-gallery-grid';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'portfolio', 'projects', 'work', 'case study', 'grid', 'cards' ];
	}

	public function get_style_depends(): array {
		return [ 'sweetgrid-portfolio' ];
	}

	public function get_script_depends(): array {
		return [ 'sweetgrid-portfolio' ];
	}

	private function service_options(): array {
		$options = [];
		$terms   = get_terms(
			[
				'taxonomy'   => Portfolio::TAXONOMY,
				'hide_empty' => false,
			]
		);
		if ( is_wp_error( $terms ) ) {
			return $options;
		}
		foreach ( $terms as $term ) {
			$options[ $term->slug ] = $term->name;
		}
		return $options;
	}

	protected function register_controls(): void {

		// =====================================================================
		// CONTENT TAB
		// =====================================================================

		// ---- Section header ------------------------------------------------
		$this->start_controls_section(
			'section_header',
			[ 'label' => esc_html__( 'Section Header', 'sweetgrid' ) ]
		);

		$this->add_control(
			'show_header',
			[
				'label'     => esc_html__( 'Show header', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => 'yes',
			]
		);

		$this->add_control(
			'heading',
			[
				'label'       => esc_html__( 'Heading', 'sweetgrid' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Ideas made visible.', 'sweetgrid' ),
				'label_block' => true,
				'condition'   => [ 'show_header' => 'yes' ],
			]
		);

		$this->add_control(
			'heading_tag',
			[
				'label'     => esc_html__( 'Heading tag', 'sweetgrid' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h2',
				'options'   => [
					'h1' => 'H1',
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
					'div' => 'div',
				],
				'condition' => [ 'show_header' => 'yes' ],
			]
		);

		$this->add_control(
			'subheading',
			[
				'label'     => esc_html__( 'Intro text', 'sweetgrid' ),
				'type'      => Controls_Manager::TEXTAREA,
				'default'   => esc_html__( 'Explore the work, design decisions and digital concepts behind the Aqentris approach.', 'sweetgrid' ),
				'rows'      => 3,
				'condition' => [ 'show_header' => 'yes' ],
			]
		);

		$this->add_control(
			'show_header_button',
			[
				'label'     => esc_html__( 'Header button', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => 'yes',
				'condition' => [ 'show_header' => 'yes' ],
			]
		);

		$this->add_control(
			'header_button_text',
			[
				'label'     => esc_html__( 'Button text', 'sweetgrid' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'View Portfolio', 'sweetgrid' ),
				'condition' => [
					'show_header'        => 'yes',
					'show_header_button' => 'yes',
				],
			]
		);

		$this->add_control(
			'header_button_link',
			[
				'label'       => esc_html__( 'Button link', 'sweetgrid' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://your-site.com/portfolio/',
				'default'     => [ 'url' => '/portfolio/' ],
				'condition'   => [
					'show_header'        => 'yes',
					'show_header_button' => 'yes',
				],
			]
		);

		$this->end_controls_section();

		// ---- Query ---------------------------------------------------------
		$this->start_controls_section(
			'section_query',
			[ 'label' => esc_html__( 'Projects', 'sweetgrid' ) ]
		);

		$this->add_control(
			'limit',
			[
				'label'       => esc_html__( 'Number of projects', 'sweetgrid' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => -1,
				'max'         => 60,
				'default'     => 4,
				'description' => esc_html__( 'Use -1 to show every project.', 'sweetgrid' ),
			]
		);

		$this->add_control(
			'services',
			[
				'label'       => esc_html__( 'Only these services', 'sweetgrid' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => $this->service_options(),
				'description' => esc_html__( 'Leave empty to show all services.', 'sweetgrid' ),
			]
		);

		$this->add_control(
			'featured_only',
			[
				'label'       => esc_html__( 'Featured projects only', 'sweetgrid' ),
				'type'        => Controls_Manager::SWITCHER,
				'label_on'    => esc_html__( 'Yes', 'sweetgrid' ),
				'label_off'   => esc_html__( 'No', 'sweetgrid' ),
				'default'     => '',
				'description' => esc_html__( 'Tick "Featured project" on a project (Display tab) to include it.', 'sweetgrid' ),
			]
		);

		$this->add_control(
			'orderby',
			[
				'label'   => esc_html__( 'Order by', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'menu_order',
				'options' => [
					'menu_order' => esc_html__( 'My custom order (Page Attributes > Order)', 'sweetgrid' ),
					'date'       => esc_html__( 'Date', 'sweetgrid' ),
					'title'      => esc_html__( 'Title', 'sweetgrid' ),
					'rand'       => esc_html__( 'Random', 'sweetgrid' ),
				],
			]
		);

		$this->add_control(
			'order',
			[
				'label'     => esc_html__( 'Direction', 'sweetgrid' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'ASC',
				'options'   => [
					'ASC'  => esc_html__( 'Ascending (oldest / A-Z / lowest first)', 'sweetgrid' ),
					'DESC' => esc_html__( 'Descending (newest / Z-A / highest first)', 'sweetgrid' ),
				],
				'condition' => [ 'orderby!' => 'rand' ],
			]
		);

		$this->end_controls_section();

		// ---- Cards ---------------------------------------------------------
		$this->start_controls_section(
			'section_cards',
			[ 'label' => esc_html__( 'Cards', 'sweetgrid' ) ]
		);

		$this->add_responsive_control(
			'columns',
			[
				'label'          => esc_html__( 'Columns', 'sweetgrid' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '2',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => [
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				],
				'selectors'      => [
					'{{WRAPPER}} .sg-pf__grid' => '--sg-cols: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'show_category',
			[
				'label'     => esc_html__( 'Service label', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => 'yes',
			]
		);

		$this->add_control(
			'show_desc',
			[
				'label'     => esc_html__( 'Description', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => 'yes',
			]
		);

		$this->add_control(
			'desc_words',
			[
				'label'       => esc_html__( 'Description length (words)', 'sweetgrid' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 120,
				'default'     => 30,
				'description' => esc_html__( 'Use 0 for no limit.', 'sweetgrid' ),
				'condition'   => [ 'show_desc' => 'yes' ],
			]
		);

		$this->add_control(
			'button_text',
			[
				'label'   => esc_html__( 'Card button text', 'sweetgrid' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'View Project', 'sweetgrid' ),
			]
		);

		$this->add_control(
			'show_arrow',
			[
				'label'     => esc_html__( 'Button arrow', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => 'yes',
			]
		);

		$this->add_control(
			'show_filters',
			[
				'label'       => esc_html__( 'Service filter tabs', 'sweetgrid' ),
				'type'        => Controls_Manager::SWITCHER,
				'label_on'    => esc_html__( 'Show', 'sweetgrid' ),
				'label_off'   => esc_html__( 'Hide', 'sweetgrid' ),
				'default'     => '',
				'description' => esc_html__( 'Handy on the full Portfolio page. Visitors click a service to narrow the cards.', 'sweetgrid' ),
			]
		);

		$this->add_control(
			'all_label',
			[
				'label'     => esc_html__( '"All" tab text', 'sweetgrid' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'All', 'sweetgrid' ),
				'condition' => [ 'show_filters' => 'yes' ],
			]
		);

		$this->add_control(
			'empty_text',
			[
				'label'   => esc_html__( 'Message when there are no projects', 'sweetgrid' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Projects will appear here soon.', 'sweetgrid' ),
			]
		);

		$this->end_controls_section();

		// =====================================================================
		// STYLE TAB
		// =====================================================================

		// ---- Header style --------------------------------------------------
		$this->start_controls_section(
			'section_style_header',
			[
				'label'     => esc_html__( 'Section Header', 'sweetgrid' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [ 'show_header' => 'yes' ],
			]
		);

		$this->add_responsive_control(
			'header_align',
			[
				'label'     => esc_html__( 'Button position', 'sweetgrid' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'flex-end',
				'options'   => [
					'flex-start' => esc_html__( 'Top', 'sweetgrid' ),
					'center'     => esc_html__( 'Middle', 'sweetgrid' ),
					'flex-end'   => esc_html__( 'Bottom', 'sweetgrid' ),
				],
				'selectors' => [
					'{{WRAPPER}} .sg-pf-header' => 'align-items: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'header_gap',
			[
				'label'      => esc_html__( 'Space below header', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'rem' ],
				'range'      => [
					'px'  => [ 'min' => 0, 'max' => 120 ],
					'rem' => [ 'min' => 0, 'max' => 8, 'step' => 0.25 ],
				],
				'selectors'  => [
					'{{WRAPPER}} .sg-pf-header' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'heading_color',
			[
				'label'     => esc_html__( 'Heading color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf-header__heading' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'heading_typography',
				'selector' => '{{WRAPPER}} .sg-pf-header__heading',
			]
		);

		$this->add_control(
			'subheading_color',
			[
				'label'     => esc_html__( 'Intro text color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf-header__sub' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'subheading_typography',
				'selector' => '{{WRAPPER}} .sg-pf-header__sub',
			]
		);

		$this->add_control(
			'hbtn_heading',
			[
				'label'     => esc_html__( 'Header button', 'sweetgrid' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'hbtn_typography',
				'selector' => '{{WRAPPER}} .sg-pf-header__btn',
			]
		);

		$this->start_controls_tabs( 'hbtn_tabs' );

		$this->start_controls_tab( 'hbtn_normal', [ 'label' => esc_html__( 'Normal', 'sweetgrid' ) ] );
		$this->add_control(
			'hbtn_color',
			[
				'label'     => esc_html__( 'Text', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf-header__btn' => 'color: {{VALUE}};' ],
			]
		);
		$this->add_control(
			'hbtn_bg',
			[
				'label'     => esc_html__( 'Background', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf-header__btn' => 'background-color: {{VALUE}};' ],
			]
		);
		$this->add_control(
			'hbtn_border',
			[
				'label'     => esc_html__( 'Border', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf-header__btn' => 'border-color: {{VALUE}};' ],
			]
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'hbtn_hover', [ 'label' => esc_html__( 'Hover', 'sweetgrid' ) ] );
		$this->add_control(
			'hbtn_color_h',
			[
				'label'     => esc_html__( 'Text', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf-header__btn:hover, {{WRAPPER}} .sg-pf-header__btn:focus-visible' => 'color: {{VALUE}};' ],
			]
		);
		$this->add_control(
			'hbtn_bg_h',
			[
				'label'     => esc_html__( 'Background', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf-header__btn:hover, {{WRAPPER}} .sg-pf-header__btn:focus-visible' => 'background-color: {{VALUE}};' ],
			]
		);
		$this->add_control(
			'hbtn_border_h',
			[
				'label'     => esc_html__( 'Border', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf-header__btn:hover, {{WRAPPER}} .sg-pf-header__btn:focus-visible' => 'border-color: {{VALUE}};' ],
			]
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'hbtn_radius',
			[
				'label'      => esc_html__( 'Border radius', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .sg-pf-header__btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'hbtn_padding',
			[
				'label'      => esc_html__( 'Padding', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'selectors'  => [
					'{{WRAPPER}} .sg-pf-header__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		// ---- Cards style ---------------------------------------------------
		$this->start_controls_section(
			'section_style_cards',
			[
				'label' => esc_html__( 'Cards', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'grid_gap',
			[
				'label'      => esc_html__( 'Gap between cards', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'rem' ],
				'range'      => [
					'px'  => [ 'min' => 0, 'max' => 80 ],
					'rem' => [ 'min' => 0, 'max' => 5, 'step' => 0.25 ],
				],
				'selectors'  => [
					'{{WRAPPER}} .sg-pf__grid' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'image_ratio',
			[
				'label'     => esc_html__( 'Image shape', 'sweetgrid' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => [
					''        => esc_html__( 'Widescreen 16:9 (default)', 'sweetgrid' ),
					'2.4 / 1' => esc_html__( 'Banner 2.4:1', 'sweetgrid' ),
					'16 / 10' => esc_html__( '16:10', 'sweetgrid' ),
					'3 / 2'   => esc_html__( 'Photo 3:2', 'sweetgrid' ),
					'4 / 3'   => esc_html__( 'Standard 4:3', 'sweetgrid' ),
					'1 / 1'   => esc_html__( 'Square 1:1', 'sweetgrid' ),
				],
				'selectors' => [
					'{{WRAPPER}} .sg-pf' => '--sg-ratio: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'image_position',
			[
				'label'     => esc_html__( 'Image focus', 'sweetgrid' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'top center',
				'options'   => [
					'top center'    => esc_html__( 'Top (best for website screenshots)', 'sweetgrid' ),
					'center center' => esc_html__( 'Center', 'sweetgrid' ),
					'bottom center' => esc_html__( 'Bottom', 'sweetgrid' ),
				],
				'selectors' => [
					'{{WRAPPER}} .sg-pf__img' => 'object-position: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'card_bg',
			[
				'label'     => esc_html__( 'Card background', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf__card' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .sg-pf__card',
			]
		);

		$this->add_responsive_control(
			'card_radius',
			[
				'label'      => esc_html__( 'Border radius', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .sg-pf__card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'body_padding',
			[
				'label'      => esc_html__( 'Text area padding', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'selectors'  => [
					'{{WRAPPER}} .sg-pf__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .sg-pf__card',
			]
		);

		$this->add_control(
			'hover_heading',
			[
				'label'     => esc_html__( 'Hover effect', 'sweetgrid' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'hover_lift',
			[
				'label'      => esc_html__( 'Lift on hover', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
				'default'    => [ 'size' => 6, 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .sg-pf__card:hover, {{WRAPPER}} .sg-pf__card:focus-within' => 'transform: translateY(-{{SIZE}}{{UNIT}});',
				],
			]
		);

		$this->add_control(
			'hover_zoom',
			[
				'label'     => esc_html__( 'Image zoom on hover', 'sweetgrid' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [ 'px' => [ 'min' => 1, 'max' => 1.2, 'step' => 0.005 ] ],
				'default'   => [ 'size' => 1.045 ],
				'selectors' => [
					'{{WRAPPER}} .sg-pf__card:hover .sg-pf__img, {{WRAPPER}} .sg-pf__card:focus-within .sg-pf__img' => 'transform: scale({{SIZE}});',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'card_shadow_hover',
				'label'    => esc_html__( 'Hover shadow', 'sweetgrid' ),
				'selector' => '{{WRAPPER}} .sg-pf__card:hover, {{WRAPPER}} .sg-pf__card:focus-within',
			]
		);

		$this->add_control(
			'card_border_hover',
			[
				'label'     => esc_html__( 'Hover border color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf__card:hover, {{WRAPPER}} .sg-pf__card:focus-within' => 'border-color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();

		// ---- Card text style ----------------------------------------------
		$this->start_controls_section(
			'section_style_text',
			[
				'label' => esc_html__( 'Card Text', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'cat_color',
			[
				'label'     => esc_html__( 'Service label color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf__cat' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'cat_typography',
				'selector' => '{{WRAPPER}} .sg-pf__cat',
			]
		);

		$this->add_control(
			'title_color',
			[
				'label'     => esc_html__( 'Title color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => [ '{{WRAPPER}} .sg-pf__title' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .sg-pf__title',
			]
		);

		$this->add_control(
			'desc_color',
			[
				'label'     => esc_html__( 'Description color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => [ '{{WRAPPER}} .sg-pf__desc' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'desc_typography',
				'selector' => '{{WRAPPER}} .sg-pf__desc',
			]
		);

		$this->add_control(
			'btn_color',
			[
				'label'     => esc_html__( 'Button color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => [ '{{WRAPPER}} .sg-pf__btn' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'btn_color_hover',
			[
				'label'     => esc_html__( 'Button hover color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf__card:hover .sg-pf__btn, {{WRAPPER}} .sg-pf__btn:focus-visible' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'btn_typography',
				'selector' => '{{WRAPPER}} .sg-pf__btn',
			]
		);

		$this->end_controls_section();

		// ---- Filter tabs style --------------------------------------------
		$this->start_controls_section(
			'section_style_filters',
			[
				'label'     => esc_html__( 'Filter Tabs', 'sweetgrid' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [ 'show_filters' => 'yes' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'tab_typography',
				'selector' => '{{WRAPPER}} .sg-pf__tab',
			]
		);

		$this->add_control(
			'tab_color',
			[
				'label'     => esc_html__( 'Text', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf__tab' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'tab_border',
			[
				'label'     => esc_html__( 'Border', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf__tab' => 'border-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'tab_active_color',
			[
				'label'     => esc_html__( 'Active text', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf__tab.is-active' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'tab_active_bg',
			[
				'label'     => esc_html__( 'Active background', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .sg-pf__tab.is-active' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();

		if ( 'yes' === ( $s['show_header'] ?? '' ) ) {
			$tag = Utils::validate_html_tag( $s['heading_tag'] ?? 'h2' );

			$has_btn = 'yes' === ( $s['show_header_button'] ?? '' )
				&& '' !== (string) ( $s['header_button_text'] ?? '' )
				&& ! empty( $s['header_button_link']['url'] );

			if ( $has_btn ) {
				$this->add_link_attributes( 'header_button', $s['header_button_link'] );
				$this->add_render_attribute( 'header_button', 'class', 'sg-pf-header__btn' );
			}

			echo '<div class="sg-pf-header">';
			echo '<div class="sg-pf-header__text">';
			if ( '' !== (string) $s['heading'] ) {
				printf(
					'<%1$s class="sg-pf-header__heading">%2$s</%1$s>',
					esc_attr( $tag ),
					esc_html( $s['heading'] )
				);
			}
			if ( '' !== (string) $s['subheading'] ) {
				echo '<p class="sg-pf-header__sub">' . esc_html( $s['subheading'] ) . '</p>';
			}
			echo '</div>';
			if ( $has_btn ) {
				echo '<a ' . $this->get_render_attribute_string( 'header_button' ) . '>' . esc_html( $s['header_button_text'] ) . '<svg class="sg-pf__arrow" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false"><path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</div>';
		}

		echo Portfolio::render_grid( // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside render_grid().
			[
				'limit'         => isset( $s['limit'] ) ? (int) $s['limit'] : 4,
				'service'       => is_array( $s['services'] ?? null ) ? $s['services'] : [],
				'featured'      => ( 'yes' === ( $s['featured_only'] ?? '' ) ) ? 'yes' : 'no',
				'orderby'       => $s['orderby'] ?? 'menu_order',
				'order'         => $s['order'] ?? 'ASC',
				'columns'       => 2, // Real column count comes from the responsive control's CSS variable.
				'button_text'   => $s['button_text'] ?? '',
				'show_category' => ( 'yes' === ( $s['show_category'] ?? '' ) ) ? 'yes' : 'no',
				'show_desc'     => ( 'yes' === ( $s['show_desc'] ?? '' ) ) ? 'yes' : 'no',
				'desc_words'    => $s['desc_words'] ?? 30,
				'arrow'         => ( 'yes' === ( $s['show_arrow'] ?? '' ) ) ? 'yes' : 'no',
				'filter'        => ( 'yes' === ( $s['show_filters'] ?? '' ) ) ? 'yes' : 'no',
				'all_label'     => $s['all_label'] ?? esc_html__( 'All', 'sweetgrid' ),
				'empty_text'    => $s['empty_text'] ?? '',
			]
		);
	}
}
