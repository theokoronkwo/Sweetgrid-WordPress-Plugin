<?php
namespace CEW\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor wrapper around WooCommerce's native checkout shortcode.
 * Deliberately does NOT reimplement checkout logic.
 */
class Woo_Checkout_Widget extends Widget_Base {

	public function get_name(): string {
		return 'cew-woo-checkout';
	}

	public function get_title(): string {
		return esc_html__( 'Woo Checkout', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-cart-medium';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'woocommerce', 'checkout', 'order', 'payment' ];
	}

	protected function register_controls(): void {

		$this->start_controls_section(
			'section_content',
			[ 'label' => esc_html__( 'Layout', 'sweetgrid' ) ]
		);

		$this->add_control(
			'layout',
			[
				'label'   => esc_html__( 'Column Layout', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'two-column',
				'options' => [
					'two-column' => esc_html__( 'Two Columns', 'sweetgrid' ),
					'one-column' => esc_html__( 'Single Column (order summary below)', 'sweetgrid' ),
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			[
				'label' => esc_html__( 'Style', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'field_border_color',
			[
				'label'     => esc_html__( 'Field Border Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#d1d5db',
				'selectors' => [
					'{{WRAPPER}} .woocommerce-checkout input.input-text, {{WRAPPER}} .woocommerce-checkout select' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_bg_color',
			[
				'label'     => esc_html__( 'Place Order Button Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#2563eb',
				'selectors' => [
					'{{WRAPPER}} #place_order' => 'background-color: {{VALUE}}; color: #fff;',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		if ( ! function_exists( 'WC' ) ) {
			echo '<p>' . esc_html__( 'WooCommerce is not available.', 'sweetgrid' ) . '</p>';
			return;
		}

		$settings = $this->get_settings_for_display();

		printf(
			'<div class="cew-woo-checkout cew-woo-checkout--%s">',
			esc_attr( $settings['layout'] )
		);
		echo do_shortcode( '[woocommerce_checkout]' );
		echo '</div>';
	}
}
