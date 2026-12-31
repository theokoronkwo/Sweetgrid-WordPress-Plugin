<?php
namespace CEW\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thin Elementor wrapper around WooCommerce's own mini-cart template.
 */
class Woo_Mini_Cart_Widget extends Widget_Base {

	public function get_name(): string {
		return 'cew-woo-mini-cart';
	}

	public function get_title(): string {
		return esc_html__( 'Woo Mini Cart', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-cart';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'woocommerce', 'cart', 'basket', 'shop' ];
	}

	protected function register_controls(): void {

		$this->start_controls_section(
			'section_content',
			[ 'label' => esc_html__( 'Content', 'sweetgrid' ) ]
		);

		$this->add_control(
			'icon',
			[
				'label'   => esc_html__( 'Cart Icon', 'sweetgrid' ),
				'type'    => Controls_Manager::ICONS,
				'default' => [ 'value' => 'fas fa-shopping-basket', 'library' => 'fa-solid' ],
			]
		);

		$this->add_control(
			'show_count',
			[
				'label'   => esc_html__( 'Show Item Count Badge', 'sweetgrid' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'show_dropdown',
			[
				'label'       => esc_html__( 'Show Dropdown on Click', 'sweetgrid' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => esc_html__( 'If off, the icon links straight to the cart page instead.', 'sweetgrid' ),
			]
		);

		$this->end_controls_section();

		// ---- Style -------------------------------------------------------
		$this->start_controls_section(
			'section_style',
			[
				'label' => esc_html__( 'Style', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'icon_color',
			[
				'label'     => esc_html__( 'Icon Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => [ '{{WRAPPER}} .cew-mini-cart__icon' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'icon_size',
			[
				'label'      => esc_html__( 'Icon Size', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 10, 'max' => 60 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 22 ],
				'selectors'  => [ '{{WRAPPER}} .cew-mini-cart__icon' => 'font-size: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'badge_bg_color',
			[
				'label'     => esc_html__( 'Badge Background', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ef4444',
				'selectors' => [ '{{WRAPPER}} .cew-mini-cart__badge' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'badge_text_color',
			[
				'label'     => esc_html__( 'Badge Text Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [ '{{WRAPPER}} .cew-mini-cart__badge' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name'     => 'badge_typography',
				'label'    => esc_html__( 'Badge Typography', 'sweetgrid' ),
				'selector' => '{{WRAPPER}} .cew-mini-cart__badge',
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Static, dependency-free renderer. Callable without instantiating
	 * this class through `new` — see class-header-widget.php for why
	 * that matters (instantiating Elementor Widget_Base outside its own
	 * registration/render pipeline is not reliably safe).
	 *
	 * @param array<string,mixed> $settings
	 */
	public static function output( array $settings = [] ): void {
		$defaults = [
			'icon'          => [ 'value' => 'fas fa-shopping-basket', 'library' => 'fa-solid' ],
			'show_count'    => 'yes',
			'show_dropdown' => 'yes',
		];
		$settings = array_merge( $defaults, $settings );

		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}

		$count    = WC()->cart->get_cart_contents_count();
		$cart_url = wc_get_cart_url();
		$dropdown = 'yes' === $settings['show_dropdown'];
		?>
		<div class="cew-mini-cart" data-dropdown="<?php echo $dropdown ? '1' : '0'; ?>">
			<a href="<?php echo esc_url( $cart_url ); ?>" class="cew-mini-cart__toggle" aria-label="<?php esc_attr_e( 'View cart', 'sweetgrid' ); ?>">
				<span class="cew-mini-cart__icon">
					<?php \Elementor\Icons_Manager::render_icon( $settings['icon'], [ 'aria-hidden' => 'true' ] ); ?>
				</span>
				<?php if ( 'yes' === $settings['show_count'] ) : ?>
					<span class="cew-mini-cart__badge"><?php echo esc_html( $count ); ?></span>
				<?php endif; ?>
			</a>

			<?php if ( $dropdown ) : ?>
				<div class="cew-mini-cart__dropdown widget_shopping_cart_content">
					<?php woocommerce_mini_cart(); ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	protected function render(): void {
		self::output( $this->get_settings_for_display() );
	}
}
