<?php
namespace CEW\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Dual_Button_Widget extends Widget_Base {

	public function get_name(): string {
		return 'cew-dual-button';
	}

	public function get_title(): string {
		return esc_html__( 'Dual Button', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-flex';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'button', 'dual', 'two', 'cta' ];
	}

	protected function register_controls(): void {

		// ---- Content: Button One -------------------------------------
		$this->start_controls_section(
			'section_button_one',
			[ 'label' => esc_html__( 'Button One', 'sweetgrid' ) ]
		);

		$this->add_control(
			'button_one_text',
			[
				'label'   => esc_html__( 'Text', 'sweetgrid' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Learn More', 'sweetgrid' ),
			]
		);

		$this->add_control(
			'button_one_link',
			[
				'label'       => esc_html__( 'Link', 'sweetgrid' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://example.com',
				'default'     => [ 'url' => '#' ],
			]
		);

		$this->add_control(
			'button_one_icon',
			[
				'label' => esc_html__( 'Icon', 'sweetgrid' ),
				'type'  => Controls_Manager::ICONS,
			]
		);

		$this->end_controls_section();

		// ---- Content: Button Two ---------------------------------------
		$this->start_controls_section(
			'section_button_two',
			[ 'label' => esc_html__( 'Button Two', 'sweetgrid' ) ]
		);

		$this->add_control(
			'button_two_text',
			[
				'label'   => esc_html__( 'Text', 'sweetgrid' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Contact Us', 'sweetgrid' ),
			]
		);

		$this->add_control(
			'button_two_link',
			[
				'label'       => esc_html__( 'Link', 'sweetgrid' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://example.com',
				'default'     => [ 'url' => '#' ],
			]
		);

		$this->add_control(
			'button_two_icon',
			[
				'label' => esc_html__( 'Icon', 'sweetgrid' ),
				'type'  => Controls_Manager::ICONS,
			]
		);

		$this->end_controls_section();

		// ---- Content: Divider -------------------------------------------
		$this->start_controls_section(
			'section_divider',
			[ 'label' => esc_html__( 'Divider', 'sweetgrid' ) ]
		);

		$this->add_control(
			'divider_show',
			[
				'label'        => esc_html__( 'Show Divider', 'sweetgrid' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'divider_text',
			[
				'label'     => esc_html__( 'Divider Text', 'sweetgrid' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'OR', 'sweetgrid' ),
				'condition' => [ 'divider_show' => 'yes' ],
			]
		);

		$this->end_controls_section();

		// ---- Style: Layout ------------------------------------------------
		$this->start_controls_section(
			'section_style_layout',
			[
				'label' => esc_html__( 'Layout', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'layout_direction',
			[
				'label'   => esc_html__( 'Direction', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'row',
				'options' => [
					'row'    => esc_html__( 'Row', 'sweetgrid' ),
					'column' => esc_html__( 'Column', 'sweetgrid' ),
				],
				'selectors' => [
					'{{WRAPPER}} .cew-dual-button' => 'flex-direction: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'gap',
			[
				'label'      => esc_html__( 'Gap', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 16 ],
				'selectors'  => [
					'{{WRAPPER}} .cew-dual-button' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'alignment',
			[
				'label'   => esc_html__( 'Alignment', 'sweetgrid' ),
				'type'    => Controls_Manager::CHOOSE,
				'options' => [
					'flex-start' => [ 'title' => esc_html__( 'Start', 'sweetgrid' ), 'icon' => 'eicon-text-align-left' ],
					'center'     => [ 'title' => esc_html__( 'Center', 'sweetgrid' ), 'icon' => 'eicon-text-align-center' ],
					'flex-end'   => [ 'title' => esc_html__( 'End', 'sweetgrid' ), 'icon' => 'eicon-text-align-right' ],
				],
				'default'   => 'center',
				'selectors' => [
					'{{WRAPPER}} .cew-dual-button' => 'justify-content: {{VALUE}}; flex-wrap: wrap;',
				],
			]
		);

		$this->end_controls_section();

		// ---- Style: Buttons ------------------------------------------------
		$this->start_controls_section(
			'section_style_buttons',
			[
				'label' => esc_html__( 'Buttons', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .cew-dual-button__btn',
			]
		);

		$this->start_controls_tabs( 'button_style_tabs' );

		$this->start_controls_tab( 'button_style_normal', [ 'label' => esc_html__( 'Normal', 'sweetgrid' ) ] );

		$this->add_control(
			'button_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [ '{{WRAPPER}} .cew-dual-button__btn' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'button_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#2563eb',
				'selectors' => [ '{{WRAPPER}} .cew-dual-button__btn' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'button_style_hover', [ 'label' => esc_html__( 'Hover', 'sweetgrid' ) ] );

		$this->add_control(
			'button_text_color_hover',
			[
				'label'     => esc_html__( 'Text Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .cew-dual-button__btn:hover' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'button_bg_color_hover',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .cew-dual-button__btn:hover' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'button_border',
				'selector' => '{{WRAPPER}} .cew-dual-button__btn',
			]
		);

		$this->add_responsive_control(
			'button_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-dual-button__btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'button_padding',
			[
				'label'      => esc_html__( 'Padding', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'default'    => [ 'top' => '12', 'right' => '24', 'bottom' => '12', 'left' => '24', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-dual-button__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();

		$this->add_render_attribute( 'button_one', 'class', 'cew-dual-button__btn cew-dual-button__btn--one' );
		$this->add_render_attribute( 'button_two', 'class', 'cew-dual-button__btn cew-dual-button__btn--two' );

		if ( ! empty( $settings['button_one_link']['url'] ) ) {
			$this->add_link_attributes( 'button_one', $settings['button_one_link'] );
		}
		if ( ! empty( $settings['button_two_link']['url'] ) ) {
			$this->add_link_attributes( 'button_two', $settings['button_two_link'] );
		}
		?>
		<div class="cew-dual-button">
			<a <?php $this->print_render_attribute_string( 'button_one' ); ?>>
				<?php if ( ! empty( $settings['button_one_icon']['value'] ) ) : ?>
					<?php \Elementor\Icons_Manager::render_icon( $settings['button_one_icon'], [ 'aria-hidden' => 'true' ] ); ?>
				<?php endif; ?>
				<span><?php echo esc_html( $settings['button_one_text'] ); ?></span>
			</a>

			<?php if ( 'yes' === $settings['divider_show'] ) : ?>
				<span class="cew-dual-button__divider"><?php echo esc_html( $settings['divider_text'] ); ?></span>
			<?php endif; ?>

			<a <?php $this->print_render_attribute_string( 'button_two' ); ?>>
				<?php if ( ! empty( $settings['button_two_icon']['value'] ) ) : ?>
					<?php \Elementor\Icons_Manager::render_icon( $settings['button_two_icon'], [ 'aria-hidden' => 'true' ] ); ?>
				<?php endif; ?>
				<span><?php echo esc_html( $settings['button_two_text'] ); ?></span>
			</a>
		</div>
		<?php
	}
}
