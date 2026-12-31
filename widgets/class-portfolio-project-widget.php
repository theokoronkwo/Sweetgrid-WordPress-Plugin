<?php
namespace CEW\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use CEW\Portfolio;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Project Details: the full project page (video, description, facts,
 * features, case study, gallery, testimonial) as one Elementor widget.
 *
 * Use it when you want to design a project page yourself:
 *  - in an Elementor Theme Builder "Single" template for Projects
 *    (Elementor Pro), where it reads the project being viewed; or
 *  - inside any page / a project built with Elementor, by picking a
 *    specific project in the "Project" control.
 *
 * Rendering is shared with the built-in layout via
 * \CEW\Portfolio::render_single().
 */
class Portfolio_Project_Widget extends Widget_Base {

	public function get_name(): string {
		return 'cew-portfolio-project';
	}

	public function get_title(): string {
		return esc_html__( 'Project Details', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-single-post';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'portfolio', 'project', 'case study', 'single', 'gallery', 'video' ];
	}

	public function get_style_depends(): array {
		return [ 'sweetgrid-portfolio' ];
	}

	public function get_script_depends(): array {
		return [ 'sweetgrid-portfolio' ];
	}

	private function project_options(): array {
		$options = [];
		$posts   = get_posts(
			[
				'post_type'        => Portfolio::POST_TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => 200,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => true,
			]
		);
		foreach ( $posts as $p ) {
			$options[ $p->ID ] = $p->post_title;
		}
		return $options;
	}

	private function switcher( string $id, string $label, string $default = 'yes' ): void {
		$this->add_control(
			$id,
			[
				'label'     => $label,
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => $default,
			]
		);
	}

	protected function register_controls(): void {

		$this->start_controls_section(
			'section_source',
			[ 'label' => esc_html__( 'Project', 'sweetgrid' ) ]
		);

		$this->add_control(
			'source',
			[
				'label'   => esc_html__( 'Which project?', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'current',
				'options' => [
					'current' => esc_html__( 'The project being viewed (for templates)', 'sweetgrid' ),
					'pick'    => esc_html__( 'Pick a project', 'sweetgrid' ),
				],
			]
		);

		$this->add_control(
			'project_id',
			[
				'label'     => esc_html__( 'Project', 'sweetgrid' ),
				'type'      => Controls_Manager::SELECT2,
				'options'   => $this->project_options(),
				'condition' => [ 'source' => 'pick' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_parts',
			[ 'label' => esc_html__( 'What to show', 'sweetgrid' ) ]
		);

		$this->switcher( 'show_header', esc_html__( 'Title block (service, title, summary)', 'sweetgrid' ) );
		$this->switcher( 'show_video', esc_html__( 'Videos', 'sweetgrid' ) );
		$this->switcher( 'show_overview', esc_html__( 'Project description', 'sweetgrid' ) );
		$this->switcher( 'show_features', esc_html__( 'Key features', 'sweetgrid' ) );
		$this->switcher( 'show_case', esc_html__( 'Case study (challenge, solution, results)', 'sweetgrid' ) );
		$this->switcher( 'show_gallery', esc_html__( 'Gallery', 'sweetgrid' ) );
		$this->switcher( 'show_testimonial', esc_html__( 'Testimonial', 'sweetgrid' ) );
		$this->switcher( 'show_facts', esc_html__( 'Details sidebar (client, tools, live link)', 'sweetgrid' ) );
		$this->switcher( 'show_back', esc_html__( '"Back to portfolio" link', 'sweetgrid' ) );
		$this->switcher( 'show_related', esc_html__( '"More projects" cards', 'sweetgrid' ), '' );

		$this->end_controls_section();

		// ---- Style ---------------------------------------------------------
		$this->start_controls_section(
			'section_style',
			[
				'label' => esc_html__( 'Style', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'accent_color',
			[
				'label'       => esc_html__( 'Accent color', 'sweetgrid' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( 'Buttons, links, key numbers and the quote line.', 'sweetgrid' ),
				'selectors'   => [ '{{WRAPPER}} .sg-proj' => '--sg-brand: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'muted_color',
			[
				'label'       => esc_html__( 'Secondary text color', 'sweetgrid' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( 'Service label and small print. Useful when the title block sits on a dark background.', 'sweetgrid' ),
				'selectors'   => [ '{{WRAPPER}} .sg-proj' => '--sg-muted: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'heading_color',
			[
				'label'     => esc_html__( 'Heading color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .sg-proj__title, {{WRAPPER}} .sg-proj__h' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'title_typography',
				'label'    => esc_html__( 'Title typography', 'sweetgrid' ),
				'selector' => '{{WRAPPER}} .sg-proj__title',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'heading_typography',
				'label'    => esc_html__( 'Section heading typography', 'sweetgrid' ),
				'selector' => '{{WRAPPER}} .sg-proj__h',
			]
		);

		$this->add_control(
			'text_color',
			[
				'label'     => esc_html__( 'Text color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .sg-proj__prose, {{WRAPPER}} .sg-proj__list, {{WRAPPER}} .sg-proj__facts dd, {{WRAPPER}} .sg-proj__lead' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'text_typography',
				'label'    => esc_html__( 'Text typography', 'sweetgrid' ),
				'selector' => '{{WRAPPER}} .sg-proj__prose, {{WRAPPER}} .sg-proj__list',
			]
		);

		$this->add_responsive_control(
			'sidebar_width',
			[
				'label'      => esc_html__( 'Sidebar width', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 220, 'max' => 480 ] ],
				'selectors'  => [
					'{{WRAPPER}} .sg-proj' => '--sg-aside: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Which project to render. In the editor, falls back to the newest
	 * project so a template has something to preview.
	 */
	private function resolve_project_id( array $s ): int {
		if ( 'pick' === ( $s['source'] ?? 'current' ) ) {
			return ! empty( $s['project_id'] ) ? (int) $s['project_id'] : 0;
		}

		$current = (int) get_the_ID();
		if ( $current && Portfolio::POST_TYPE === get_post_type( $current ) ) {
			return $current;
		}

		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			$latest = get_posts(
				[
					'post_type'      => Portfolio::POST_TYPE,
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
				]
			);
			return ! empty( $latest ) ? (int) $latest[0] : 0;
		}

		return 0;
	}

	protected function render(): void {
		$s  = $this->get_settings_for_display();
		$id = $this->resolve_project_id( $s );

		if ( ! $id ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Add a project under Portfolio, then pick it here (or use this widget in a Single Project template).', 'sweetgrid' ) . '</p>';
			}
			return;
		}

		$on = static function ( $key ) use ( $s ) {
			return ( 'yes' === ( $s[ $key ] ?? '' ) ) ? 'yes' : 'no';
		};

		echo Portfolio::render_single( // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside render_single().
			$id,
			[
				'show_header'      => 'yes' === $on( 'show_header' ),
				'show_video'       => $on( 'show_video' ),
				'show_overview'    => $on( 'show_overview' ),
				'show_facts'       => $on( 'show_facts' ),
				'show_features'    => $on( 'show_features' ),
				'show_case'        => $on( 'show_case' ),
				'show_gallery'     => $on( 'show_gallery' ),
				'show_testimonial' => $on( 'show_testimonial' ),
				'show_back'        => $on( 'show_back' ),
				'show_related'     => 'yes' === $on( 'show_related' ),
			]
		);
	}
}
