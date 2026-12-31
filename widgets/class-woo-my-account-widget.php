<?php
namespace CEW\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor wrapper around WooCommerce's native My Account page.
 * Tab visibility is controlled via the woocommerce_account_menu_items
 * filter, which is WooCommerce's own supported extension point.
 */
class Woo_My_Account_Widget extends Widget_Base {

	private array $hidden_endpoints = [];

	public function get_name(): string {
		return 'cew-woo-my-account';
	}

	public function get_title(): string {
		return esc_html__( 'Woo My Account', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-my-account';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'woocommerce', 'account', 'dashboard', 'profile' ];
	}

	protected function register_controls(): void {

		$this->start_controls_section(
			'section_fields',
			[ 'label' => esc_html__( 'Visible Tabs', 'sweetgrid' ) ]
		);

		$fields = [
			'dashboard'       => esc_html__( 'Dashboard', 'sweetgrid' ),
			'orders'          => esc_html__( 'Orders', 'sweetgrid' ),
			'downloads'       => esc_html__( 'Downloads', 'sweetgrid' ),
			'edit-address'    => esc_html__( 'Addresses', 'sweetgrid' ),
			'edit-account'    => esc_html__( 'Account Details', 'sweetgrid' ),
			'customer-logout' => esc_html__( 'Logout', 'sweetgrid' ),
		];

		foreach ( $fields as $key => $label ) {
			$this->add_control(
				'show_' . str_replace( '-', '_', $key ),
				[
					'label'   => $label,
					'type'    => Controls_Manager::SWITCHER,
					'default' => 'yes',
				]
			);
		}

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			[
				'label' => esc_html__( 'Style', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'nav_active_color',
			[
				'label'     => esc_html__( 'Active Tab Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#2563eb',
				'selectors' => [
					'{{WRAPPER}} .woocommerce-MyAccount-navigation ul li.is-active a' => 'color: {{VALUE}}; border-color: {{VALUE}};',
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

		$this->hidden_endpoints = [];
		foreach ( [ 'dashboard', 'orders', 'downloads', 'edit_address', 'edit_account', 'customer_logout' ] as $key ) {
			if ( 'yes' !== ( $settings[ 'show_' . $key ] ?? 'yes' ) ) {
				$this->hidden_endpoints[] = str_replace( '_', '-', $key );
			}
		}

		if ( ! empty( $this->hidden_endpoints ) ) {
			add_filter( 'woocommerce_account_menu_items', [ $this, 'filter_menu_items' ] );
		}

		echo '<div class="cew-woo-my-account">';
		echo do_shortcode( '[woocommerce_my_account]' );
		echo '</div>';

		if ( ! empty( $this->hidden_endpoints ) ) {
			remove_filter( 'woocommerce_account_menu_items', [ $this, 'filter_menu_items' ] );
		}
	}

	/**
	 * @param array<string,string> $items
	 * @return array<string,string>
	 */
	public function filter_menu_items( array $items ): array {
		foreach ( $this->hidden_endpoints as $endpoint ) {
			unset( $items[ $endpoint ] );
		}
		return $items;
	}
}
