<?php
namespace CEW\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Small profile icon/summary widget for logged-in customers, linking
 * through to the WooCommerce My Account page.
 */
class Woo_User_Profile_Widget extends Widget_Base {

	public function get_name(): string {
		return 'cew-woo-user-profile';
	}

	public function get_title(): string {
		return esc_html__( 'Woo User Profile', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-person';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'woocommerce', 'profile', 'account', 'avatar' ];
	}

	protected function register_controls(): void {

		$this->start_controls_section(
			'section_content',
			[ 'label' => esc_html__( 'Content', 'sweetgrid' ) ]
		);

		$this->add_control(
			'display_mode',
			[
				'label'   => esc_html__( 'Display Mode', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'icon',
				'options' => [
					'icon'        => esc_html__( 'Icon Only', 'sweetgrid' ),
					'avatar'      => esc_html__( 'Avatar Only', 'sweetgrid' ),
					'avatar_name' => esc_html__( 'Avatar + Name', 'sweetgrid' ),
				],
			]
		);

		$this->add_control(
			'fallback_icon',
			[
				'label'     => esc_html__( 'Logged-out / Fallback Icon', 'sweetgrid' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => [ 'value' => 'far fa-user', 'library' => 'fa-regular' ],
				'condition' => [ 'display_mode' => 'icon' ],
			]
		);

		$this->add_control(
			'link_target',
			[
				'label'   => esc_html__( 'Link Target', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'account',
				'options' => [
					'account' => esc_html__( 'My Account Page', 'sweetgrid' ),
					'custom'  => esc_html__( 'Custom URL', 'sweetgrid' ),
				],
			]
		);

		$this->add_control(
			'custom_link',
			[
				'label'     => esc_html__( 'Custom URL', 'sweetgrid' ),
				'type'      => Controls_Manager::URL,
				'condition' => [ 'link_target' => 'custom' ],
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
			'icon_color',
			[
				'label'     => esc_html__( 'Icon Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => [ '{{WRAPPER}} .cew-user-profile__icon' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'icon_size',
			[
				'label'      => esc_html__( 'Icon / Avatar Size', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 12, 'max' => 80 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 22 ],
				'selectors'  => [
					'{{WRAPPER}} .cew-user-profile__icon'       => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .cew-user-profile__avatar img' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name'      => 'name_typography',
				'label'     => esc_html__( 'Name Typography', 'sweetgrid' ),
				'selector'  => '{{WRAPPER}} .cew-user-profile__name',
				'condition' => [ 'display_mode' => 'avatar_name' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Static, dependency-free renderer — see Woo_Mini_Cart_Widget::output()
	 * for why this replaced instantiating this class with `new`.
	 *
	 * @param array<string,mixed> $settings
	 */
	public static function output( array $settings = [] ): void {
		$defaults = [
			'display_mode'  => 'icon',
			'fallback_icon' => [ 'value' => 'far fa-user', 'library' => 'fa-regular' ],
			'link_target'   => 'account',
			'custom_link'   => [ 'url' => '' ],
		];
		$settings = array_merge( $defaults, $settings );
		$mode     = $settings['display_mode'];

		$url = ( 'custom' === $settings['link_target'] && ! empty( $settings['custom_link']['url'] ) )
			? $settings['custom_link']['url']
			: ( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : admin_url( 'profile.php' ) );

		$is_logged_in = is_user_logged_in();
		$user         = $is_logged_in ? wp_get_current_user() : null;
		?>
		<a href="<?php echo esc_url( $url ); ?>" class="cew-user-profile">
			<?php if ( 'icon' === $mode || ! $is_logged_in ) : ?>
				<span class="cew-user-profile__icon">
					<?php \Elementor\Icons_Manager::render_icon( $settings['fallback_icon'], [ 'aria-hidden' => 'true' ] ); ?>
				</span>
			<?php else : ?>
				<span class="cew-user-profile__avatar">
					<?php echo get_avatar( $user->ID, 64 ); ?>
				</span>
				<?php if ( 'avatar_name' === $mode ) : ?>
					<span class="cew-user-profile__name"><?php echo esc_html( $user->display_name ); ?></span>
				<?php endif; ?>
			<?php endif; ?>
		</a>
		<?php
	}

	protected function render(): void {
		self::output( $this->get_settings_for_display() );
	}
}
