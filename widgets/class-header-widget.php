<?php
namespace CEW\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One widget, one flex container, one breakpoint — avoids the truncation
 * problem that comes from stacking several independent widgets that each
 * define "mobile" differently. Cart and profile rendering are delegated
 * to Woo_Mini_Cart_Widget::output() / Woo_User_Profile_Widget::output()
 * (static methods, not instantiated objects) when WooCommerce is active.
 */
class Header_Widget extends Widget_Base {

	public function get_name(): string {
		return 'cew-header';
	}

	public function get_title(): string {
		return esc_html__( 'Header', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-header';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'header', 'nav', 'menu', 'logo' ];
	}

	protected function register_controls(): void {

		// ---- Content: Logo -------------------------------------------------
		$this->start_controls_section(
			'section_logo',
			[ 'label' => esc_html__( 'Logo', 'sweetgrid' ) ]
		);

		$this->add_control(
			'logo_type',
			[
				'label'   => esc_html__( 'Logo Type', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'site_logo',
				'options' => [
					'site_logo' => esc_html__( 'Site Logo (Customizer)', 'sweetgrid' ),
					'custom'    => esc_html__( 'Custom Image', 'sweetgrid' ),
					'text'      => esc_html__( 'Site Title (Text)', 'sweetgrid' ),
				],
			]
		);

		$this->add_control(
			'custom_logo',
			[
				'label'     => esc_html__( 'Custom Logo', 'sweetgrid' ),
				'type'      => Controls_Manager::MEDIA,
				'condition' => [ 'logo_type' => 'custom' ],
			]
		);

		$this->end_controls_section();

		// ---- Content: Menu -------------------------------------------------
		$this->start_controls_section(
			'section_menu',
			[ 'label' => esc_html__( 'Menu', 'sweetgrid' ) ]
		);

		$this->add_control(
			'menu',
			[
				'label'   => esc_html__( 'WordPress Menu', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $this->get_available_menus(),
				'default' => '',
			]
		);

		$this->add_control(
			'mobile_breakpoint',
			[
				'label'       => esc_html__( 'Collapse to Hamburger Below (px)', 'sweetgrid' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 1024,
				'description' => esc_html__( 'One breakpoint governs the whole header — menu, cart, and profile all collapse together, so nothing truncates independently.', 'sweetgrid' ),
			]
		);

		$this->end_controls_section();

		// ---- Content: Icons & Button ----------------------------------------
		$this->start_controls_section(
			'section_actions',
			[ 'label' => esc_html__( 'Cart, Profile & Button', 'sweetgrid' ) ]
		);

		$this->add_control(
			'show_cart',
			[
				'label'   => esc_html__( 'Show Cart Icon', 'sweetgrid' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'show_profile',
			[
				'label'   => esc_html__( 'Show Profile Icon', 'sweetgrid' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'show_button',
			[
				'label'   => esc_html__( 'Show Button', 'sweetgrid' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'button_text',
			[
				'label'     => esc_html__( 'Button Text', 'sweetgrid' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Get Started', 'sweetgrid' ),
				'condition' => [ 'show_button' => 'yes' ],
			]
		);

		$this->add_control(
			'button_link',
			[
				'label'     => esc_html__( 'Button Link', 'sweetgrid' ),
				'type'      => Controls_Manager::URL,
				'default'   => [ 'url' => '#' ],
				'condition' => [ 'show_button' => 'yes' ],
			]
		);

		$this->end_controls_section();

		// ---- Style: Layout ---------------------------------------------------
		$this->start_controls_section(
			'section_style_layout',
			[
				'label' => esc_html__( 'Layout', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'header_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [ '{{WRAPPER}} .cew-header' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_responsive_control(
			'header_padding',
			[
				'label'      => esc_html__( 'Padding', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'default'    => [ 'top' => '16', 'right' => '24', 'bottom' => '16', 'left' => '24', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-header' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'items_gap',
			[
				'label'      => esc_html__( 'Gap Between Items', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 20 ],
				'selectors'  => [ '{{WRAPPER}} .cew-header__actions' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		// ---- Style: Logo ------------------------------------------------------
		$this->start_controls_section(
			'section_style_logo',
			[
				'label' => esc_html__( 'Logo', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name'      => 'logo_text_typography',
				'label'     => esc_html__( 'Site Title Typography', 'sweetgrid' ),
				'selector'  => '{{WRAPPER}} .cew-header__site-title',
				'condition' => [ 'logo_type!' => 'custom' ],
			]
		);

		$this->add_control(
			'logo_text_color',
			[
				'label'     => esc_html__( 'Site Title Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => [ '{{WRAPPER}} .cew-header__site-title' => 'color: {{VALUE}};' ],
				'condition' => [ 'logo_type!' => 'custom' ],
			]
		);

		$this->add_responsive_control(
			'logo_max_height',
			[
				'label'      => esc_html__( 'Logo Image Max Height', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 16, 'max' => 120 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 40 ],
				'selectors'  => [ '{{WRAPPER}} .cew-header__logo img' => 'max-height: {{SIZE}}{{UNIT}};' ],
				'condition'  => [ 'logo_type' => 'custom' ],
			]
		);

		$this->end_controls_section();

		// ---- Style: Menu --------------------------------------------------------
		$this->start_controls_section(
			'section_style_menu',
			[
				'label' => esc_html__( 'Menu', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name'     => 'menu_typography',
				'selector' => '{{WRAPPER}} .cew-header__menu a',
			]
		);

		$this->add_responsive_control(
			'menu_item_gap',
			[
				'label'      => esc_html__( 'Space Between Items', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 24 ],
				'selectors'  => [ '{{WRAPPER}} .cew-header__menu' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->start_controls_tabs( 'menu_style_tabs' );

		$this->start_controls_tab( 'menu_style_normal', [ 'label' => esc_html__( 'Normal', 'sweetgrid' ) ] );

		$this->add_control(
			'menu_color',
			[
				'label'     => esc_html__( 'Text Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => [ '{{WRAPPER}} .cew-header__menu a' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'menu_style_hover', [ 'label' => esc_html__( 'Hover', 'sweetgrid' ) ] );

		$this->add_control(
			'menu_color_hover',
			[
				'label'     => esc_html__( 'Text Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#2563eb',
				'selectors' => [ '{{WRAPPER}} .cew-header__menu a:hover' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'menu_underline_hover',
			[
				'label'                => esc_html__( 'Underline on Hover', 'sweetgrid' ),
				'type'                 => Controls_Manager::SWITCHER,
				'default'              => '',
				'selectors_dictionary' => [
					'yes' => 'underline',
					''    => 'none',
				],
				'selectors'            => [
					'{{WRAPPER}} .cew-header__menu a:hover' => 'text-decoration: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();

		// ---- Style: Button --------------------------------------------------------
		$this->start_controls_section(
			'section_style_button',
			[
				'label'     => esc_html__( 'Button', 'sweetgrid' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [ 'show_button' => 'yes' ],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name'     => 'header_button_typography',
				'selector' => '{{WRAPPER}} .cew-header__button',
			]
		);

		$this->start_controls_tabs( 'header_button_style_tabs' );

		$this->start_controls_tab( 'header_button_style_normal', [ 'label' => esc_html__( 'Normal', 'sweetgrid' ) ] );

		$this->add_control(
			'header_button_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [ '{{WRAPPER}} .cew-header__button' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'header_button_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#2563eb',
				'selectors' => [ '{{WRAPPER}} .cew-header__button' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'header_button_style_hover', [ 'label' => esc_html__( 'Hover', 'sweetgrid' ) ] );

		$this->add_control(
			'header_button_text_color_hover',
			[
				'label'     => esc_html__( 'Text Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .cew-header__button:hover' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'header_button_bg_color_hover',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .cew-header__button:hover' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_responsive_control(
			'header_button_padding',
			[
				'label'      => esc_html__( 'Padding', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'default'    => [ 'top' => '10', 'right' => '20', 'bottom' => '10', 'left' => '20', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-header__button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'header_button_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'default'    => [ 'top' => '6', 'right' => '6', 'bottom' => '6', 'left' => '6', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-header__button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * @return array<string,string>
	 */
	private function get_available_menus(): array {
		if ( ! function_exists( 'wp_get_nav_menus' ) ) {
			return [];
		}
		$menus   = wp_get_nav_menus();
		$options = [ '' => esc_html__( '— Select a Menu —', 'sweetgrid' ) ];
		foreach ( $menus as $menu ) {
			$options[ $menu->term_id ] = $menu->name;
		}
		return $options;
	}

	protected function render(): void {
		$settings   = $this->get_settings_for_display();
		$breakpoint = ! empty( $settings['mobile_breakpoint'] ) ? (int) $settings['mobile_breakpoint'] : 1024;
		$uid        = 'cew-header-' . $this->get_id();
		?>
		<div class="cew-header" id="<?php echo esc_attr( $uid ); ?>" style="--cew-header-breakpoint: <?php echo esc_attr( $breakpoint ); ?>px;">
			<div class="cew-header__logo">
				<?php $this->render_logo( $settings ); ?>
			</div>

			<button type="button" class="cew-header__toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $uid ); ?>-nav">
				<span class="cew-header__toggle-bar"></span>
				<span class="cew-header__toggle-bar"></span>
				<span class="cew-header__toggle-bar"></span>
			</button>

			<nav class="cew-header__nav" id="<?php echo esc_attr( $uid ); ?>-nav">
				<?php $this->render_menu( $settings ); ?>
			</nav>

			<div class="cew-header__actions">
				<?php if ( 'yes' === $settings['show_cart'] ) : ?>
					<?php $this->render_cart(); ?>
				<?php endif; ?>

				<?php if ( 'yes' === $settings['show_profile'] ) : ?>
					<?php $this->render_profile(); ?>
				<?php endif; ?>

				<?php if ( 'yes' === $settings['show_button'] && ! empty( $settings['button_text'] ) ) : ?>
					<a class="cew-header__button" href="<?php echo esc_url( $settings['button_link']['url'] ?? '#' ); ?>">
						<?php echo esc_html( $settings['button_text'] ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * @param array<string,mixed> $settings
	 */
	private function render_logo( array $settings ): void {
		switch ( $settings['logo_type'] ) {
			case 'custom':
				if ( ! empty( $settings['custom_logo']['url'] ) ) {
					printf(
						'<a href="%1$s"><img src="%2$s" alt="%3$s" /></a>',
						esc_url( home_url( '/' ) ),
						esc_url( $settings['custom_logo']['url'] ),
						esc_attr( get_bloginfo( 'name' ) )
					);
				}
				break;

			case 'text':
				printf(
					'<a href="%1$s" class="cew-header__site-title">%2$s</a>',
					esc_url( home_url( '/' ) ),
					esc_html( get_bloginfo( 'name' ) )
				);
				break;

			case 'site_logo':
			default:
				if ( function_exists( 'has_custom_logo' ) && has_custom_logo() ) {
					the_custom_logo();
				} else {
					printf(
						'<a href="%1$s" class="cew-header__site-title">%2$s</a>',
						esc_url( home_url( '/' ) ),
						esc_html( get_bloginfo( 'name' ) )
					);
				}
				break;
		}
	}

	/**
	 * @param array<string,mixed> $settings
	 */
	private function render_menu( array $settings ): void {
		if ( empty( $settings['menu'] ) ) {
			echo '<p class="cew-header__nav-placeholder">' . esc_html__( 'Select a menu in the widget settings.', 'sweetgrid' ) . '</p>';
			return;
		}

		wp_nav_menu(
			[
				'menu'        => (int) $settings['menu'],
				'container'   => false,
				'menu_class'  => 'cew-header__menu',
				'fallback_cb' => false,
				'echo'        => true,
			]
		);
	}

	private function render_cart(): void {
		if ( class_exists( '\CEW\Widgets\Woo_Mini_Cart_Widget' ) && function_exists( 'WC' ) ) {
			Woo_Mini_Cart_Widget::output(
				[
					'icon'          => [ 'value' => 'fas fa-shopping-basket', 'library' => 'fa-solid' ],
					'show_count'    => 'yes',
					'show_dropdown' => 'yes',
				]
			);
			return;
		}
		printf( '<a href="%s" class="cew-header__cart-fallback">%s</a>', esc_url( home_url( '/cart/' ) ), esc_html__( 'Cart', 'sweetgrid' ) );
	}

	private function render_profile(): void {
		if ( class_exists( '\CEW\Widgets\Woo_User_Profile_Widget' ) ) {
			Woo_User_Profile_Widget::output( [ 'display_mode' => 'icon' ] );
			return;
		}
		printf( '<a href="%s" class="cew-header__profile-fallback">%s</a>', esc_url( admin_url( 'profile.php' ) ), esc_html__( 'Account', 'sweetgrid' ) );
	}
}
