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
 * Team Organogram / Org Chart widget.
 *
 * A single flat "People" repeater rather than three separate hard-coded
 * repeaters (Leadership / Executives / Reporting Lines) — this is what
 * lets it flex to fit a small leadership team, a large board of
 * directors, or a mixed structure: every person gets a Tier (which row
 * they sit in) and a "Reports To" dropdown (who they connect up to),
 * and you can add as many people at any tier as the org needs.
 *
 * "Reports To" is a real dropdown, populated live in the editor from
 * everyone else already added (see organogram-editor.js), and it
 * stores the OTHER person's Elementor-assigned repeater row "_id" —
 * a stable, unique identifier Elementor generates the moment a row is
 * created — rather than their typed name. That means the connection
 * survives renaming or reordering people later.
 *
 * Layout/connector math (grouping people into tier rows, and drawing
 * the parent → children "trunk + bus + drops" connector lines) is done
 * client-side in organogram-frontend.js from the data-cew-* attributes
 * rendered below, since it depends on actual rendered box positions
 * (photo aspect ratios, responsive column wrapping, etc.) that PHP
 * can't know ahead of time.
 */
class Organogram_Widget extends Widget_Base {

	const TIERS = [
		'leadership' => 'Leadership / Top Executive',
		'executive'  => 'Executive / Management',
		'board'      => 'Board Member',
		'advisor'    => 'Advisor / Indirect Report',
		'staff'      => 'Staff / Support',
	];

	// Fixed top-to-bottom row order. Only tiers actually used get a row.
	const TIER_ORDER = [ 'leadership', 'executive', 'board', 'advisor', 'staff' ];

	public function get_name(): string {
		return 'cew-organogram';
	}

	public function get_title(): string {
		return esc_html__( 'Team Organogram', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-person';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'organogram', 'org chart', 'team', 'hierarchy', 'board', 'directors', 'structure' ];
	}

	public function get_script_depends(): array {
		return [ 'cew-organogram-frontend' ];
	}

	protected function register_controls(): void {

		// =====================================================================
		// CONTENT TAB
		// =====================================================================

		$this->start_controls_section(
			'section_people',
			[ 'label' => esc_html__( 'People', 'sweetgrid' ) ]
		);

		$this->add_control(
			'people_help',
			[
				'type' => Controls_Manager::RAW_HTML,
				'raw'  => esc_html__( 'Add everyone in the chart here. Set each person\'s Tier (which row they appear in) and who they Report To. Start typing in "Reports To" to pick from names already added above it.', 'sweetgrid' ),
				'content_classes' => 'elementor-descriptor',
			]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'photo',
			[
				'label'   => esc_html__( 'Photo', 'sweetgrid' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => [ 'url' => \Elementor\Utils::get_placeholder_image_src() ],
			]
		);

		$repeater->add_control(
			'name',
			[
				'label'       => esc_html__( 'Name', 'sweetgrid' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Full Name', 'sweetgrid' ),
				'label_block' => true,
			]
		);

		$repeater->add_control(
			'title',
			[
				'label'       => esc_html__( 'Title / Office', 'sweetgrid' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Job Title', 'sweetgrid' ),
				'label_block' => true,
			]
		);

		$repeater->add_control(
			'tier',
			[
				'label'   => esc_html__( 'Tier (Row)', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'executive',
				'options' => self::TIERS,
			]
		);

		$repeater->add_control(
			'reports_to',
			[
				'label'       => esc_html__( 'Reports To', 'sweetgrid' ),
				'type'        => Controls_Manager::SELECT2,
				'label_block' => true,
				'default'     => '',
				'options'     => [
					'' => esc_html__( '— Top of chart (no manager) —', 'sweetgrid' ),
				],
				'description' => esc_html__( 'Choose who this person reports to. The list fills in with names as you add people above.', 'sweetgrid' ),
				'classes'     => 'cew-organogram-reports-to-field',
			]
		);

		$repeater->add_control(
			'connector_style',
			[
				'label'       => esc_html__( 'Connector Line (Manual mode only)', 'sweetgrid' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'solid',
				'options'     => [
					'solid'  => esc_html__( 'Solid', 'sweetgrid' ),
					'dashed' => esc_html__( 'Dashed', 'sweetgrid' ),
				],
				'description' => esc_html__( 'Only used when "Connector Line Mode" (Layout section) is set to Manual.', 'sweetgrid' ),
			]
		);

		$repeater->add_control(
			'link',
			[
				'label'       => esc_html__( 'Link (optional)', 'sweetgrid' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://your-site.com/team/name',
				'default'     => [ 'url' => '' ],
			]
		);

		$this->add_control(
			'people',
			[
				'label'       => esc_html__( 'People', 'sweetgrid' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ name }}} — {{{ title }}}',
				'default'     => [
					[
						'name'  => esc_html__( 'Capt. Mack Agbatutu', 'sweetgrid' ),
						'title' => esc_html__( 'Chief Executive Officer', 'sweetgrid' ),
						'tier'  => 'leadership',
					],
					[
						'name'  => esc_html__( 'Fredrick Okonji', 'sweetgrid' ),
						'title' => esc_html__( 'Chief Operating Officer', 'sweetgrid' ),
						'tier'  => 'executive',
					],
					[
						'name'  => esc_html__( 'Obizolu Johnson', 'sweetgrid' ),
						'title' => esc_html__( 'Chief Financial Officer', 'sweetgrid' ),
						'tier'  => 'board',
					],
					[
						'name'  => esc_html__( 'Jabari Rushin', 'sweetgrid' ),
						'title' => esc_html__( 'Special Adviser', 'sweetgrid' ),
						'tier'  => 'advisor',
					],
					[
						'name'  => esc_html__( 'Blessing Ikhane', 'sweetgrid' ),
						'title' => esc_html__( 'Company Secretary', 'sweetgrid' ),
						'tier'  => 'staff',
					],
				],
			]
		);

		$this->add_control(
			'people_reports_to_help',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Note: sample rows above aren\'t pre-connected — open each one and set "Reports To" once, and it\'ll stick from then on.', 'sweetgrid' ),
				'content_classes' => 'elementor-descriptor',
			]
		);

		$this->end_controls_section();

		// ---- Content: Layout & Connectors ------------------------------------
		$this->start_controls_section(
			'section_layout',
			[ 'label' => esc_html__( 'Layout & Connectors', 'sweetgrid' ) ]
		);

		$this->add_control(
			'connector_mode',
			[
				'label'       => esc_html__( 'Connector Line Mode', 'sweetgrid' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'automatic',
				'options'     => [
					'automatic' => esc_html__( 'Automatic — by Tier', 'sweetgrid' ),
					'manual'    => esc_html__( 'Manual — set per person', 'sweetgrid' ),
				],
				'description' => esc_html__( 'Automatic: lines are dashed for the tiers chosen below. Manual: each person\'s own "Connector Line" field (above) decides. Try both and keep whichever fits your chart.', 'sweetgrid' ),
			]
		);

		$this->add_control(
			'dashed_tiers',
			[
				'label'       => esc_html__( 'Tiers with Dashed Lines', 'sweetgrid' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => self::TIERS,
				'default'     => [ 'advisor', 'staff' ],
				'condition'   => [ 'connector_mode' => 'automatic' ],
			]
		);

		$this->add_control(
			'image_shape',
			[
				'label'   => esc_html__( 'Photo Shape', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'circle',
				'options' => [
					'circle'  => esc_html__( 'Circle', 'sweetgrid' ),
					'rounded' => esc_html__( 'Rounded Square', 'sweetgrid' ),
					'square'  => esc_html__( 'Square', 'sweetgrid' ),
				],
			]
		);

		$this->add_responsive_control(
			'row_alignment',
			[
				'label'   => esc_html__( 'Row Alignment', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'center',
				'options' => [
					'center'        => esc_html__( 'Center', 'sweetgrid' ),
					'flex-start'    => esc_html__( 'Left', 'sweetgrid' ),
					'space-around'  => esc_html__( 'Space Around', 'sweetgrid' ),
					'space-between' => esc_html__( 'Space Between', 'sweetgrid' ),
				],
				'selectors' => [
					'{{WRAPPER}} .cew-organogram__row' => 'justify-content: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();

		// =====================================================================
		// STYLE TAB
		// =====================================================================

		// ---- Style: Spacing ---------------------------------------------------
		$this->start_controls_section(
			'section_style_spacing',
			[
				'label' => esc_html__( 'Spacing', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'row_gap',
			[
				'label'      => esc_html__( 'Space Between Rows', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 20, 'max' => 160 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 56 ],
				'selectors'  => [
					'{{WRAPPER}} .cew-organogram' => '--cew-org-row-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'card_gap',
			[
				'label'      => esc_html__( 'Space Between Cards', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 24 ],
				'selectors'  => [
					'{{WRAPPER}} .cew-organogram' => '--cew-org-card-gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'card_width',
			[
				'label'      => esc_html__( 'Card Width', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 120, 'max' => 400 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 200 ],
				'selectors'  => [
					'{{WRAPPER}} .cew-organogram' => '--cew-org-card-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		// ---- Style: Photo -------------------------------------------------------
		$this->start_controls_section(
			'section_style_photo',
			[
				'label' => esc_html__( 'Photo', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'photo_width',
			[
				'label'      => esc_html__( 'Width', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [ 'min' => 24, 'max' => 300 ],
					'%'  => [ 'min' => 10, 'max' => 100 ],
				],
				'default'    => [ 'unit' => 'px', 'size' => 72 ],
				'selectors'  => [
					'{{WRAPPER}} .cew-organogram' => '--cew-org-photo-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'photo_height',
			[
				'label'      => esc_html__( 'Height', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [ 'min' => 24, 'max' => 300 ],
					'%'  => [ 'min' => 10, 'max' => 100 ],
				],
				'default'    => [ 'unit' => 'px', 'size' => 72 ],
				'selectors'  => [
					'{{WRAPPER}} .cew-organogram' => '--cew-org-photo-height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'photo_object_position',
			[
				'label'     => esc_html__( 'Image Position', 'sweetgrid' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'center center',
				'options'   => [
					'top left'      => esc_html__( 'Top Left', 'sweetgrid' ),
					'top center'    => esc_html__( 'Top Center', 'sweetgrid' ),
					'top right'     => esc_html__( 'Top Right', 'sweetgrid' ),
					'center left'   => esc_html__( 'Center Left', 'sweetgrid' ),
					'center center' => esc_html__( 'Center Center', 'sweetgrid' ),
					'center right'  => esc_html__( 'Center Right', 'sweetgrid' ),
					'bottom left'   => esc_html__( 'Bottom Left', 'sweetgrid' ),
					'bottom center' => esc_html__( 'Bottom Center', 'sweetgrid' ),
					'bottom right'  => esc_html__( 'Bottom Right', 'sweetgrid' ),
				],
				'selectors' => [
					'{{WRAPPER}} .cew-organogram__photo-wrap img' => 'object-position: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'photo_border',
				'selector' => '{{WRAPPER}} .cew-organogram__photo-wrap img',
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'photo_shadow',
				'selector' => '{{WRAPPER}} .cew-organogram__photo-wrap img',
			]
		);

		$this->end_controls_section();

		// ---- Style: Name & Title ------------------------------------------------
		$this->start_controls_section(
			'section_style_text',
			[
				'label' => esc_html__( 'Name & Title', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'heading_name',
			[ 'label' => esc_html__( 'Name', 'sweetgrid' ), 'type' => Controls_Manager::HEADING ]
		);

		$this->add_control(
			'name_color',
			[
				'label'     => esc_html__( 'Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cew-organogram' => '--cew-org-name-color: {{VALUE}};',
				],
				'description' => esc_html__( 'Leave empty to use each tier\'s text color (set in "Card Colors by Tier").', 'sweetgrid' ),
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'           => 'name_typography',
				'selector'       => '{{WRAPPER}} .cew-organogram__name',
				'fields_options' => [
					'typography'  => [ 'default' => 'yes' ],
					'font_family' => [ 'default' => 'Inter' ],
					'font_weight' => [ 'default' => '700' ],
					'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 16 ] ],
				],
			]
		);

		$this->add_control(
			'heading_title',
			[ 'label' => esc_html__( 'Title', 'sweetgrid' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ]
		);

		$this->add_control(
			'title_color',
			[
				'label'     => esc_html__( 'Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cew-organogram' => '--cew-org-title-color: {{VALUE}};',
				],
				'description' => esc_html__( 'Leave empty to use each tier\'s text color (set in "Card Colors by Tier").', 'sweetgrid' ),
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'           => 'title_typography',
				'selector'       => '{{WRAPPER}} .cew-organogram__title',
				'fields_options' => [
					'typography'  => [ 'default' => 'yes' ],
					'font_family' => [ 'default' => 'Montserrat' ],
					'font_weight' => [ 'default' => '400' ],
					'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 13 ] ],
				],
			]
		);

		$this->end_controls_section();

		// ---- Style: Card ----------------------------------------------------------
		$this->start_controls_section(
			'section_style_card',
			[
				'label' => esc_html__( 'Card', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .cew-organogram__card',
			]
		);

		$this->add_responsive_control(
			'card_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'default'    => [ 'top' => '12', 'right' => '12', 'bottom' => '12', 'left' => '12', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-organogram__card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .cew-organogram__card',
			]
		);

		$this->add_responsive_control(
			'card_padding',
			[
				'label'      => esc_html__( 'Padding', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'default'    => [ 'top' => '20', 'right' => '16', 'bottom' => '20', 'left' => '16', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-organogram__card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		// ---- Style: Card Colors by Tier -------------------------------------------
		$this->start_controls_section(
			'section_style_tier_colors',
			[
				'label' => esc_html__( 'Card Colors by Tier', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->start_controls_tabs( 'tier_color_tabs' );

		$tier_defaults = [
			'leadership' => [ 'bg' => '#5c0f2e', 'text' => '#ffffff', 'border' => '#5c0f2e' ],
			'executive'  => [ 'bg' => '#fbeef3', 'text' => '#5c0f2e', 'border' => '#5c0f2e' ],
			'board'      => [ 'bg' => '#ffffff', 'text' => '#1f1f1f', 'border' => '#e5c7d3' ],
			'advisor'    => [ 'bg' => '#fdf3f7', 'text' => '#5c0f2e', 'border' => '#5c0f2e' ],
			'staff'      => [ 'bg' => '#fdf3f7', 'text' => '#5c0f2e', 'border' => '#5c0f2e' ],
		];

		foreach ( self::TIERS as $tier_key => $tier_label ) {
			$defaults = $tier_defaults[ $tier_key ];

			$this->start_controls_tab(
				"tier_color_tab_{$tier_key}",
				[ 'label' => $tier_label ]
			);

			$this->add_control(
				"tier_bg_{$tier_key}",
				[
					'label'     => esc_html__( 'Background', 'sweetgrid' ),
					'type'      => Controls_Manager::COLOR,
					'default'   => $defaults['bg'],
					'selectors' => [
						"{{WRAPPER}} .cew-organogram__card--{$tier_key}" => 'background-color: {{VALUE}};',
					],
				]
			);

			$this->add_control(
				"tier_text_{$tier_key}",
				[
					'label'     => esc_html__( 'Text Color', 'sweetgrid' ),
					'type'      => Controls_Manager::COLOR,
					'default'   => $defaults['text'],
					'selectors' => [
						"{{WRAPPER}} .cew-organogram__card--{$tier_key}" => '--cew-org-card-text: {{VALUE}};',
					],
				]
			);

			$this->add_control(
				"tier_border_{$tier_key}",
				[
					'label'     => esc_html__( 'Border Color', 'sweetgrid' ),
					'type'      => Controls_Manager::COLOR,
					'default'   => $defaults['border'],
					'selectors' => [
						"{{WRAPPER}} .cew-organogram__card--{$tier_key}" => 'border-color: {{VALUE}};',
					],
				]
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->end_controls_section();

		// ---- Style: Connector Lines ------------------------------------------------
		$this->start_controls_section(
			'section_style_lines',
			[
				'label' => esc_html__( 'Connector Lines', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'line_color',
			[
				'label'     => esc_html__( 'Solid Line Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#5c0f2e',
				'selectors' => [ '{{WRAPPER}} .cew-organogram' => '--cew-org-line-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'line_color_dashed',
			[
				'label'     => esc_html__( 'Dashed Line Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#5c0f2e',
				'selectors' => [ '{{WRAPPER}} .cew-organogram' => '--cew-org-line-dashed-color: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'line_width',
			[
				'label'      => esc_html__( 'Line Width', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 1, 'max' => 8 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 2 ],
				'selectors'  => [
					'{{WRAPPER}} .cew-organogram' => '--cew-org-line-width: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$people   = $settings['people'];

		if ( empty( $people ) ) {
			return;
		}

		$widget_id     = $this->get_id();
		$connector_mode = $settings['connector_mode'];
		$dashed_tiers   = $settings['dashed_tiers'] ?? [];
		$image_shape    = $settings['image_shape'];

		// Elementor auto-assigns a stable, unique "_id" to every repeater
		// row the moment it's created in the editor — matching "Reports
		// To" against that (rather than the typed name) means the
		// connecting line survives renames and reordering.
		$id_lookup = [];
		foreach ( $people as $index => $person ) {
			$pid = $person['_id'] ?? '';
			if ( '' !== $pid ) {
				$id_lookup[ $pid ] = $index;
			}
		}

		// Resolve each person's parent index (if any) and their
		// resolved connector line style, then group into tier rows.
		$rows = [];
		foreach ( $people as $index => $person ) {
			$reports_to_id = $person['reports_to'] ?? '';
			$parent_index  = '';
			if ( '' !== $reports_to_id && isset( $id_lookup[ $reports_to_id ] ) && $id_lookup[ $reports_to_id ] !== $index ) {
				$parent_index = $id_lookup[ $reports_to_id ];
			}

			if ( 'manual' === $connector_mode ) {
				$line_style = ( 'dashed' === ( $person['connector_style'] ?? 'solid' ) ) ? 'dashed' : 'solid';
			} else {
				$line_style = in_array( $person['tier'], $dashed_tiers, true ) ? 'dashed' : 'solid';
			}

			$tier = in_array( $person['tier'], self::TIER_ORDER, true ) ? $person['tier'] : 'executive';

			$rows[ $tier ][] = [
				'index'       => $index,
				'parent'      => $parent_index,
				'line_style'  => $line_style,
				'person'      => $person,
			];
		}

		// Cluster siblings together within each row (stable sort: people
		// sharing the same parent stay adjacent, original order otherwise
		// preserved) so the chart doesn't zig-zag when items are added
		// out of visual order.
		foreach ( $rows as $tier => $row_items ) {
			usort(
				$row_items,
				function ( $a, $b ) {
					$pa = ( '' === $a['parent'] ) ? -1 : $a['parent'];
					$pb = ( '' === $b['parent'] ) ? -1 : $b['parent'];
					if ( $pa === $pb ) {
						return $a['index'] <=> $b['index'];
					}
					return $pa <=> $pb;
				}
			);
			$rows[ $tier ] = $row_items;
		}
		?>
		<div
			class="cew-organogram cew-organogram--shape-<?php echo esc_attr( $image_shape ); ?>"
			data-widget-id="<?php echo esc_attr( $widget_id ); ?>"
		>
			<?php foreach ( self::TIER_ORDER as $tier ) :
				if ( empty( $rows[ $tier ] ) ) {
					continue;
				}
				?>
				<div class="cew-organogram__row" data-tier="<?php echo esc_attr( $tier ); ?>">
					<?php foreach ( $rows[ $tier ] as $row_item ) :
						$person      = $row_item['person'];
						$dom_id      = 'cew-org-' . $widget_id . '-' . $row_item['index'];
						$parent_dom  = ( '' !== $row_item['parent'] ) ? 'cew-org-' . $widget_id . '-' . $row_item['parent'] : '';
						$has_photo   = ! empty( $person['photo']['url'] );
						$has_link    = ! empty( $person['link']['url'] );
						$tag         = $has_link ? 'a' : 'div';
						?>
						<<?php echo esc_html( $tag ); ?>
							id="<?php echo esc_attr( $dom_id ); ?>"
							class="cew-organogram__card cew-organogram__card--<?php echo esc_attr( $tier ); ?>"
							data-cew-parent="<?php echo esc_attr( $parent_dom ); ?>"
							data-cew-line="<?php echo esc_attr( $row_item['line_style'] ); ?>"
							<?php if ( $has_link ) : ?>
								href="<?php echo esc_url( $person['link']['url'] ); ?>"
								<?php echo ! empty( $person['link']['is_external'] ) ? 'target="_blank"' : ''; ?>
								<?php echo ! empty( $person['link']['nofollow'] ) ? 'rel="nofollow"' : ''; ?>
							<?php endif; ?>
						>
							<?php if ( $has_photo ) : ?>
								<div class="cew-organogram__photo-wrap">
									<img src="<?php echo esc_url( $person['photo']['url'] ); ?>" alt="<?php echo esc_attr( $person['name'] ); ?>" />
								</div>
							<?php endif; ?>
							<div class="cew-organogram__name"><?php echo esc_html( $person['name'] ); ?></div>
							<?php if ( ! empty( $person['title'] ) ) : ?>
								<div class="cew-organogram__title"><?php echo esc_html( $person['title'] ); ?></div>
							<?php endif; ?>
						</<?php echo esc_html( $tag ); ?>>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
			<svg class="cew-organogram__lines" preserveAspectRatio="none"></svg>
		</div>
		<?php
	}
}
