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
 * Feature / pricing comparison table (e.g. "Free vs Full").
 *
 * Elementor's Repeater control cannot nest another Repeater inside its
 * own fields — so a true row × column matrix isn't buildable with native
 * controls. Instead: Columns is one repeater (plan name, price,
 * highlight), Rows is a second repeater, and each row exposes a fixed
 * MAX_COLUMNS value slots (value_1 .. value_6). Only as many are read
 * on render as there are actual columns; unused slots are ignored.
 */
class Comparison_Table_Widget extends Widget_Base {

	const MAX_COLUMNS = 6;

	public function get_name(): string {
		return 'cew-comparison-table';
	}

	public function get_title(): string {
		return esc_html__( 'Comparison Table', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-table';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'comparison', 'pricing', 'table', 'plans', 'features' ];
	}

	protected function register_controls(): void {

		// ---- Content: Columns -------------------------------------------------
		$this->start_controls_section(
			'section_columns',
			[ 'label' => esc_html__( 'Columns (Plans)', 'sweetgrid' ) ]
		);

		$columns_repeater = new Repeater();

		$columns_repeater->add_control(
			'column_title',
			[
				'label'   => esc_html__( 'Title', 'sweetgrid' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Plan', 'sweetgrid' ),
			]
		);

		$columns_repeater->add_control(
			'column_price',
			[
				'label'       => esc_html__( 'Price / Subtitle (optional)', 'sweetgrid' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'e.g. £29 or Free', 'sweetgrid' ),
			]
		);

		$columns_repeater->add_control(
			'column_highlight',
			[
				'label'   => esc_html__( 'Highlight This Column', 'sweetgrid' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			]
		);

		$columns_repeater->add_control(
			'column_badge_text',
			[
				'label'       => esc_html__( 'Badge Text', 'sweetgrid' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'e.g. Most Popular', 'sweetgrid' ),
				'condition'   => [ 'column_highlight' => 'yes' ],
			]
		);

		$this->add_control(
			'columns',
			[
				'label'       => esc_html__( 'Columns', 'sweetgrid' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $columns_repeater->get_controls(),
				'default'     => [
					[ 'column_title' => esc_html__( 'Free', 'sweetgrid' ) ],
					[ 'column_title' => esc_html__( 'Full', 'sweetgrid' ), 'column_price' => '£29' ],
				],
				'title_field' => '{{{ column_title }}}',
				'description' => sprintf(
					/* translators: %d: max column count */
					esc_html__( 'Add up to %d columns. Each row below has a value slot for each column position.', 'sweetgrid' ),
					self::MAX_COLUMNS
				),
			]
		);

		$this->add_control(
			'feature_column_title',
			[
				'label'       => esc_html__( 'Feature Column Title', 'sweetgrid' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'e.g. Features (leave blank for none)', 'sweetgrid' ),
				'default'     => '',
			]
		);

		$this->end_controls_section();

		// ---- Content: Rows (Features) -----------------------------------------
		$this->start_controls_section(
			'section_rows',
			[ 'label' => esc_html__( 'Rows (Features)', 'sweetgrid' ) ]
		);

		$rows_repeater = new Repeater();

		$rows_repeater->add_control(
			'row_icon',
			[
				'label' => esc_html__( 'Icon (optional)', 'sweetgrid' ),
				'type'  => Controls_Manager::ICONS,
			]
		);

		$rows_repeater->add_control(
			'row_label',
			[
				'label'   => esc_html__( 'Feature Label', 'sweetgrid' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Feature name', 'sweetgrid' ),
			]
		);

		for ( $i = 1; $i <= self::MAX_COLUMNS; $i++ ) {
			$rows_repeater->add_control(
				"value_{$i}",
				[
					/* translators: %d: column position number */
					'label'     => sprintf( esc_html__( 'Column %d Value', 'sweetgrid' ), $i ),
					'type'      => Controls_Manager::SELECT,
					'default'   => 'dash',
					'options'   => [
						'check' => esc_html__( '✓ Included', 'sweetgrid' ),
						'cross' => esc_html__( '✕ Not Included', 'sweetgrid' ),
						'dash'  => esc_html__( '— Not Applicable', 'sweetgrid' ),
						'text'  => esc_html__( 'Custom Text', 'sweetgrid' ),
					],
				]
			);

			$rows_repeater->add_control(
				"value_{$i}_text",
				[
					'label'     => sprintf( esc_html__( 'Column %d Custom Text', 'sweetgrid' ), $i ),
					'type'      => Controls_Manager::TEXT,
					'condition' => [ "value_{$i}" => 'text' ],
				]
			);
		}

		$this->add_control(
			'rows',
			[
				'label'       => esc_html__( 'Rows', 'sweetgrid' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $rows_repeater->get_controls(),
				'default'     => [
					[ 'row_label' => esc_html__( 'Total score and result band', 'sweetgrid' ), 'value_1' => 'check', 'value_2' => 'check' ],
					[ 'row_label' => esc_html__( 'Score for all sixteen dimensions', 'sweetgrid' ), 'value_1' => 'dash', 'value_2' => 'check' ],
					[ 'row_label' => esc_html__( 'Personalised workbook recommendation', 'sweetgrid' ), 'value_1' => 'dash', 'value_2' => 'check' ],
				],
				'title_field' => '{{{ row_label }}}',
			]
		);

		$this->end_controls_section();

		// ---- Style: Table ----------------------------------------------------
		$this->start_controls_section(
			'section_style_table',
			[
				'label' => esc_html__( 'Table', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'table_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [ '{{WRAPPER}} .cew-compare-table' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'table_border',
				'selector' => '{{WRAPPER}} .cew-compare-table',
			]
		);

		$this->add_responsive_control(
			'table_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'default'    => [ 'top' => '16', 'right' => '16', 'bottom' => '16', 'left' => '16', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-compare-table' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow: hidden;',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'table_box_shadow',
				'selector' => '{{WRAPPER}} .cew-compare-table',
			]
		);

		$this->end_controls_section();

		// ---- Style: Header ------------------------------------------------------
		$this->start_controls_section(
			'section_style_header',
			[
				'label' => esc_html__( 'Header', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'header_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .cew-compare-table__row--header' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'column_title_typography',
				'label'    => esc_html__( 'Title Typography', 'sweetgrid' ),
				'selector' => '{{WRAPPER}} .cew-compare-table__title',
			]
		);

		$this->add_control(
			'column_title_color',
			[
				'label'     => esc_html__( 'Title Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => [ '{{WRAPPER}} .cew-compare-table__title' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'column_price_typography',
				'label'    => esc_html__( 'Price Typography', 'sweetgrid' ),
				'selector' => '{{WRAPPER}} .cew-compare-table__price',
			]
		);

		$this->add_control(
			'column_price_color',
			[
				'label'     => esc_html__( 'Price Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#b45309',
				'selectors' => [ '{{WRAPPER}} .cew-compare-table__price' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'header_padding',
			[
				'label'          => esc_html__( 'Cell Padding', 'sweetgrid' ),
				'type'           => Controls_Manager::DIMENSIONS,
				'size_units'     => [ 'px', 'em' ],
				'default'        => [ 'top' => '16', 'right' => '16', 'bottom' => '16', 'left' => '16', 'unit' => 'px' ],
				'tablet_default' => [ 'top' => '12', 'right' => '10', 'bottom' => '12', 'left' => '10', 'unit' => 'px' ],
				'mobile_default' => [ 'top' => '10', 'right' => '6', 'bottom' => '10', 'left' => '6', 'unit' => 'px' ],
				'selectors'      => [
					'{{WRAPPER}} .cew-compare-table__row--header .cew-compare-table__cell' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		// ---- Style: Rows ---------------------------------------------------------
		$this->start_controls_section(
			'section_style_rows',
			[
				'label' => esc_html__( 'Rows', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'row_divider_color',
			[
				'label'     => esc_html__( 'Divider Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e9d5ff',
				'selectors' => [ '{{WRAPPER}} .cew-compare-table__cell' => 'border-top-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'row_zebra_stripe',
			[
				'label'   => esc_html__( 'Zebra Striping', 'sweetgrid' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			]
		);

		$this->add_control(
			'row_zebra_color',
			[
				'label'     => esc_html__( 'Stripe Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#faf5ff',
				'condition' => [ 'row_zebra_stripe' => 'yes' ],
				'selectors' => [
					'{{WRAPPER}} .cew-compare-table__row:nth-child(even) .cew-compare-table__cell' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'row_hover_color',
			[
				'label'     => esc_html__( 'Hover Background', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cew-compare-table__row:hover .cew-compare-table__cell' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'row_padding',
			[
				'label'          => esc_html__( 'Cell Padding', 'sweetgrid' ),
				'type'           => Controls_Manager::DIMENSIONS,
				'size_units'     => [ 'px', 'em' ],
				'default'        => [ 'top' => '16', 'right' => '16', 'bottom' => '16', 'left' => '16', 'unit' => 'px' ],
				'tablet_default' => [ 'top' => '12', 'right' => '10', 'bottom' => '12', 'left' => '10', 'unit' => 'px' ],
				'mobile_default' => [ 'top' => '10', 'right' => '6', 'bottom' => '10', 'left' => '6', 'unit' => 'px' ],
				'selectors'      => [
					'{{WRAPPER}} .cew-compare-table__row:not(.cew-compare-table__row--header) .cew-compare-table__cell' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		// ---- Style: Row Label -----------------------------------------------------
		$this->start_controls_section(
			'section_style_label',
			[
				'label' => esc_html__( 'Row Label', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'label_typography',
				'selector' => '{{WRAPPER}} .cew-compare-table__label-text',
			]
		);

		$this->add_control(
			'label_color',
			[
				'label'     => esc_html__( 'Text Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#374151',
				'selectors' => [ '{{WRAPPER}} .cew-compare-table__label-text' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'label_icon_color',
			[
				'label'     => esc_html__( 'Icon Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#7c3aed',
				'selectors' => [ '{{WRAPPER}} .cew-compare-table__label-icon' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'label_icon_size',
			[
				'label'      => esc_html__( 'Icon Size', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 8, 'max' => 40 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 16 ],
				'selectors'  => [ '{{WRAPPER}} .cew-compare-table__label-icon' => 'font-size: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		// ---- Style: Value Cells --------------------------------------------------
		$this->start_controls_section(
			'section_style_values',
			[
				'label' => esc_html__( 'Value Cells', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'check_color',
			[
				'label'     => esc_html__( 'Checkmark Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#16a34a',
				'selectors' => [ '{{WRAPPER}} .cew-compare-table__cell--check' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'cross_color',
			[
				'label'     => esc_html__( 'Cross Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#dc2626',
				'selectors' => [ '{{WRAPPER}} .cew-compare-table__cell--cross' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'dash_color',
			[
				'label'     => esc_html__( 'Dash Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#9ca3af',
				'selectors' => [ '{{WRAPPER}} .cew-compare-table__cell--dash' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'value_icon_size',
			[
				'label'      => esc_html__( 'Icon Size', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 8, 'max' => 40 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 18 ],
				'selectors'  => [
					'{{WRAPPER}} .cew-compare-table__cell--check, {{WRAPPER}} .cew-compare-table__cell--cross, {{WRAPPER}} .cew-compare-table__cell--dash' => 'font-size: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'value_text_typography',
				'label'    => esc_html__( 'Custom Text Typography', 'sweetgrid' ),
				'selector' => '{{WRAPPER}} .cew-compare-table__cell--text',
			]
		);

		$this->add_control(
			'value_text_color',
			[
				'label'     => esc_html__( 'Custom Text Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#374151',
				'selectors' => [ '{{WRAPPER}} .cew-compare-table__cell--text' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();

		// ---- Style: Highlighted Column --------------------------------------------
		$this->start_controls_section(
			'section_style_highlight',
			[
				'label' => esc_html__( 'Highlighted Column', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'highlight_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#faf5ff',
				'selectors' => [ '{{WRAPPER}} .cew-compare-table__cell--highlight' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'highlight_border_color',
			[
				'label'     => esc_html__( 'Side Border Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#a855f7',
				'selectors' => [
					'{{WRAPPER}} .cew-compare-table__cell--highlight' => 'box-shadow: inset 2px 0 0 {{VALUE}}, inset -2px 0 0 {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'badge_typography',
				'label'    => esc_html__( 'Badge Typography', 'sweetgrid' ),
				'selector' => '{{WRAPPER}} .cew-compare-table__badge',
			]
		);

		$this->add_control(
			'badge_text_color',
			[
				'label'     => esc_html__( 'Badge Text Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [ '{{WRAPPER}} .cew-compare-table__badge' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'badge_bg_color',
			[
				'label'     => esc_html__( 'Badge Background', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#a855f7',
				'selectors' => [ '{{WRAPPER}} .cew-compare-table__badge' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$columns  = $settings['columns'];
		$rows     = $settings['rows'];
		$count    = min( count( $columns ), self::MAX_COLUMNS );

		if ( empty( $columns ) ) {
			echo '<p>' . esc_html__( 'Add at least one column to display the comparison table.', 'sweetgrid' ) . '</p>';
			return;
		}
		?>
		<div class="cew-compare-table-wrap">
			<div class="cew-compare-table" style="--cew-compare-columns: <?php echo esc_attr( $count ); ?>;">

				<div class="cew-compare-table__row cew-compare-table__row--header">
					<div class="cew-compare-table__cell cew-compare-table__cell--spacer cew-compare-table__cell--feature-header">
						<?php if ( ! empty( $settings['feature_column_title'] ) ) : ?>
							<div class="cew-compare-table__title"><?php echo esc_html( $settings['feature_column_title'] ); ?></div>
						<?php endif; ?>
					</div>
					<?php foreach ( array_slice( $columns, 0, $count ) as $column ) :
						$is_highlight = 'yes' === ( $column['column_highlight'] ?? '' );
						?>
						<div class="cew-compare-table__cell cew-compare-table__cell--column-title<?php echo $is_highlight ? ' cew-compare-table__cell--highlight' : ''; ?>">
							<?php if ( $is_highlight && ! empty( $column['column_badge_text'] ) ) : ?>
								<span class="cew-compare-table__badge"><?php echo esc_html( $column['column_badge_text'] ); ?></span>
							<?php endif; ?>
							<div class="cew-compare-table__title"><?php echo esc_html( $column['column_title'] ); ?></div>
							<?php if ( ! empty( $column['column_price'] ) ) : ?>
								<div class="cew-compare-table__price"><?php echo esc_html( $column['column_price'] ); ?></div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>

				<?php foreach ( $rows as $row ) : ?>
					<div class="cew-compare-table__row">
						<div class="cew-compare-table__cell cew-compare-table__cell--label">
							<?php if ( ! empty( $row['row_icon']['value'] ) ) : ?>
								<span class="cew-compare-table__label-icon">
									<?php \Elementor\Icons_Manager::render_icon( $row['row_icon'], [ 'aria-hidden' => 'true' ] ); ?>
								</span>
							<?php endif; ?>
							<span class="cew-compare-table__label-text"><?php echo esc_html( $row['row_label'] ); ?></span>
						</div>

						<?php for ( $i = 0; $i < $count; $i++ ) :
							$col_index    = $i + 1;
							$value        = $row[ "value_{$col_index}" ] ?? 'dash';
							$is_highlight = 'yes' === ( $columns[ $i ]['column_highlight'] ?? '' );
							$cell_classes = "cew-compare-table__cell cew-compare-table__cell--value cew-compare-table__cell--{$value}";
							$cell_classes .= $is_highlight ? ' cew-compare-table__cell--highlight' : '';
							?>
							<div class="<?php echo esc_attr( $cell_classes ); ?>">
								<?php
								switch ( $value ) {
									case 'check':
										echo '<span aria-hidden="true">&#10003;</span>';
										break;
									case 'cross':
										echo '<span aria-hidden="true">&#10005;</span>';
										break;
									case 'text':
										echo esc_html( $row[ "value_{$col_index}_text" ] ?? '' );
										break;
									case 'dash':
									default:
										echo '<span aria-hidden="true">&mdash;</span>';
										break;
								}
								?>
							</div>
						<?php endfor; ?>
					</div>
				<?php endforeach; ?>

			</div>
		</div>
		<?php
	}
}
