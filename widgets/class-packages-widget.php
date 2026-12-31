<?php
namespace CEW\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use CEW\Packages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Packages: drop onto a section, choose the package group, done.
 *
 * Shows the pricing cards and/or the auto-built comparison table for one
 * group (Website and Web Application, SEO and Digital Marketing, ...). Any
 * group you add later appears in the dropdown automatically. Rendering is
 * shared with the shortcodes via \CEW\Packages::render_group().
 */
class Packages_Widget extends Widget_Base {

	public function get_name(): string {
		return 'cew-packages';
	}

	public function get_title(): string {
		return esc_html__( 'Packages', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-price-table';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'packages', 'pricing', 'plans', 'comparison', 'table', 'price' ];
	}

	public function get_style_depends(): array {
		return [ 'sweetgrid-packages' ];
	}

	public function get_script_depends(): array {
		return [ 'sweetgrid-packages' ];
	}

	private function group_options(): array {
		$options = [];
		foreach ( Packages::get_groups() as $g ) {
			$options[ $g->slug ] = $g->name;
		}
		return $options;
	}

	private function color( string $id, string $label, string $selector, string $prop = 'color' ): void {
		$this->add_control(
			$id,
			[
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ $selector => $prop . ': {{VALUE}};' ],
			]
		);
	}

	protected function register_controls(): void {
		$groups  = $this->group_options();
		$default = ! empty( $groups ) ? (string) array_key_first( $groups ) : '';

		// ---- Content ------------------------------------------------------
		$this->start_controls_section( 'section_content', [ 'label' => esc_html__( 'Packages', 'sweetgrid' ) ] );

		$this->add_control(
			'group',
			[
				'label'       => esc_html__( 'Package group', 'sweetgrid' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => $groups,
				'default'     => $default,
				'description' => esc_html__( 'Add or edit groups and packages under Packages in your dashboard.', 'sweetgrid' ),
			]
		);

		$this->add_control(
			'view',
			[
				'label'   => esc_html__( 'Show', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'all',
				'options' => [
					'all'   => esc_html__( 'Pricing cards and comparison table', 'sweetgrid' ),
					'cards' => esc_html__( 'Pricing cards only', 'sweetgrid' ),
					'table' => esc_html__( 'Comparison table only', 'sweetgrid' ),
				],
			]
		);

		$this->add_control(
			'show_title',
			[
				'label'     => esc_html__( 'Table heading', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => 'yes',
				'condition' => [ 'view!' => 'cards' ],
			]
		);

		$this->add_control(
			'title',
			[
				'label'       => esc_html__( 'Heading text', 'sweetgrid' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Compare packages', 'sweetgrid' ),
				'label_block' => true,
				'condition'   => [ 'view!' => 'cards', 'show_title' => 'yes' ],
			]
		);

		$this->add_control(
			'corner',
			[
				'label'     => esc_html__( 'Top-left table label', 'sweetgrid' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Package features', 'sweetgrid' ),
				'condition' => [ 'view!' => 'cards' ],
			]
		);

		$this->end_controls_section();

		// ---- Style: cards --------------------------------------------------
		$this->start_controls_section( 'section_style_cards', [ 'label' => esc_html__( 'Pricing Cards', 'sweetgrid' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_control(
			'accent',
			[
				'label'       => esc_html__( 'Accent color', 'sweetgrid' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( '"Most popular" badge, highlighted card and column, buttons.', 'sweetgrid' ),
				'selectors'   => [ '{{WRAPPER}} .sg-pk' => '--sg-pk-brand: {{VALUE}};' ],
			]
		);

		$this->color( 'card_bg', esc_html__( 'Card background', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__card', 'background-color' );
		$this->color( 'card_border', esc_html__( 'Card border', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__card:not(.is-popular)', 'border-color' );

		$this->add_responsive_control(
			'card_radius',
			[
				'label'      => esc_html__( 'Card corner radius', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
				'selectors'  => [ '{{WRAPPER}} .sg-pk__card' => 'border-radius: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'cards_gap',
			[
				'label'      => esc_html__( 'Gap between cards', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
				'selectors'  => [ '{{WRAPPER}} .sg-pk__cards' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [ 'name' => 'card_shadow', 'selector' => '{{WRAPPER}} .sg-pk__card' ] );

		$this->add_control(
			'card_lift',
			[
				'label'      => esc_html__( 'Lift on hover', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 16 ] ],
				'default'    => [ 'size' => 4, 'unit' => 'px' ],
				'selectors'  => [ '{{WRAPPER}} .sg-pk__card:hover' => 'transform: translateY(-{{SIZE}}{{UNIT}});' ],
			]
		);

		$this->color( 'name_color', esc_html__( 'Package name color', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__name' );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'name_typo', 'selector' => '{{WRAPPER}} .sg-pk__name' ] );
		$this->color( 'price_color', esc_html__( 'Price color', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__amount' );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'price_typo', 'selector' => '{{WRAPPER}} .sg-pk__amount' ] );
		$this->color( 'tag_color', esc_html__( 'Tagline color', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__tag' );
		$this->color( 'feat_color', esc_html__( 'Feature text color', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__feats li' );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'feat_typo', 'selector' => '{{WRAPPER}} .sg-pk__feats li' ] );
		$this->color( 'check_color', esc_html__( 'Check mark color', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__ic' );

		$this->end_controls_section();

		// ---- Style: buttons -------------------------------------------------
		$this->start_controls_section( 'section_style_btn', [ 'label' => esc_html__( 'Buttons', 'sweetgrid' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'btn_typo', 'selector' => '{{WRAPPER}} .sg-pk__btn' ] );

		$this->start_controls_tabs( 'btn_tabs' );
		$this->start_controls_tab( 'btn_normal', [ 'label' => esc_html__( 'Normal', 'sweetgrid' ) ] );
		$this->color( 'btn_color', esc_html__( 'Text', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__btn' );
		$this->color( 'btn_bg', esc_html__( 'Background', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__btn', 'background-color' );
		$this->color( 'btn_border', esc_html__( 'Border', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__btn', 'border-color' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'btn_hover', [ 'label' => esc_html__( 'Hover', 'sweetgrid' ) ] );
		$this->color( 'btn_color_h', esc_html__( 'Text', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__btn:hover, {{WRAPPER}} .sg-pk__btn:focus-visible' );
		$this->color( 'btn_bg_h', esc_html__( 'Background', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__btn:hover, {{WRAPPER}} .sg-pk__btn:focus-visible', 'background-color' );
		$this->color( 'btn_border_h', esc_html__( 'Border', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__btn:hover, {{WRAPPER}} .sg-pk__btn:focus-visible', 'border-color' );
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_responsive_control(
			'btn_radius',
			[
				'label'      => esc_html__( 'Corner radius', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
				'selectors'  => [ '{{WRAPPER}} .sg-pk__btn' => 'border-radius: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		// ---- Style: table ---------------------------------------------------
		$this->start_controls_section(
			'section_style_table',
			[
				'label'     => esc_html__( 'Comparison Table', 'sweetgrid' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [ 'view!' => 'cards' ],
			]
		);

		$this->color( 'table_title_color', esc_html__( 'Heading color', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__compare-title' );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'table_title_typo', 'selector' => '{{WRAPPER}} .sg-pk__compare-title' ] );

		$this->add_control(
			'th_bg',
			[
				'label'     => esc_html__( 'Header background', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => [ '{{WRAPPER}} .sg-pk' => '--sg-pk-head: {{VALUE}};' ],
			]
		);

		$this->color( 'th_color', esc_html__( 'Header text', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__table thead th' );
		$this->color( 'section_bg', esc_html__( 'Section row background', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__section th', 'background-color' );
		$this->color( 'row_alt', esc_html__( 'Striped row background', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__table tbody tr:nth-child(even):not(.sg-pk__section) > *:not(.is-popular)', 'background-color' );
		$this->color( 'cell_text', esc_html__( 'Text color', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__table tbody th, {{WRAPPER}} .sg-pk__table tbody td' );
		$this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'cell_typo', 'selector' => '{{WRAPPER}} .sg-pk__table tbody th, {{WRAPPER}} .sg-pk__table tbody td' ] );
		$this->color( 'table_border', esc_html__( 'Line color', 'sweetgrid' ), '{{WRAPPER}} .sg-pk__table th, {{WRAPPER}} .sg-pk__table td', 'border-color' );

		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();

		$group = (string) ( $s['group'] ?? '' );
		if ( '' === $group ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Choose a package group in the widget settings.', 'sweetgrid' ) . '</p>';
			}
			return;
		}

		echo Packages::render_group( // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside render_group().
			$group,
			[
				'view'       => $s['view'] ?? 'all',
				'title'      => $s['title'] ?? '',
				'show_title' => ( 'yes' === ( $s['show_title'] ?? 'yes' ) ) ? 'yes' : 'no',
				'corner'     => $s['corner'] ?? '',
			]
		);
	}
}
