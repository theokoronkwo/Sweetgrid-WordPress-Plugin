<?php
namespace CEW\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Drag-and-drop directory grid of Guest posts (photo, name, role,
 * optional short bio). Requires the companion Episode Manager plugin
 * v1.1.0+, which is what owns the `guest` post type and the
 * `guest_role` taxonomy this widget reads.
 *
 * Deliberately its own widget rather than a "mode" bolted onto
 * Episode_Grid_Widget — a guest card and an episode card are
 * different shapes (no video/topic-badge/date on a guest card, no
 * bio/role on an episode card), so splitting them keeps each
 * widget's Content tab free of settings that don't apply.
 */
class Guest_Grid_Widget extends Widget_Base {

	public function get_name(): string {
		return 'cew-guest-grid';
	}

	public function get_title(): string {
		return esc_html__( 'Guest Grid', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-person';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'guest', 'guests', 'directory', 'grid', 'people' ];
	}

	protected function register_controls(): void {

		// =====================================================================
		// CONTENT TAB
		// =====================================================================

		$this->start_controls_section(
			'section_query',
			[ 'label' => esc_html__( 'Query', 'sweetgrid' ) ]
		);

		$this->add_control(
			'number_of_guests',
			[
				'label'   => esc_html__( 'Number of Guests', 'sweetgrid' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 100,
				'default' => 8,
			]
		);

		$this->add_control(
			'order',
			[
				'label'   => esc_html__( 'Order', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'title',
				'options' => [
					'title'   => esc_html__( 'Name (A-Z)', 'sweetgrid' ),
					'newest'  => esc_html__( 'Newest Added First', 'sweetgrid' ),
				],
			]
		);

		$this->add_control(
			'role_filter',
			[
				'label'       => esc_html__( 'Filter by Guest Role', 'sweetgrid' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => $this->get_taxonomy_options( 'guest_role' ),
				'description' => esc_html__( 'Leave empty to show all roles.', 'sweetgrid' ),
			]
		);

		$this->end_controls_section();

		// ---- Content: Card Content ---------------------------------------
		$this->start_controls_section(
			'section_card_content',
			[ 'label' => esc_html__( 'Card Content', 'sweetgrid' ) ]
		);

		$this->add_responsive_control(
			'columns',
			[
				'label'   => esc_html__( 'Columns', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '4',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options' => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4' ],
				'selectors' => [
					'{{WRAPPER}} .cew-guest-grid' => 'grid-template-columns: repeat({{VALUE}}, 1fr);',
				],
			]
		);

		$this->add_control(
			'show_role',
			[
				'label'     => esc_html__( 'Role', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => 'yes',
			]
		);

		$this->add_control(
			'show_bio',
			[
				'label'     => esc_html__( 'Short Bio', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => '',
			]
		);

		$this->add_control(
			'bio_word_count',
			[
				'label'     => esc_html__( 'Bio Word Count', 'sweetgrid' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 5,
				'max'       => 60,
				'default'   => 15,
				'condition' => [ 'show_bio' => 'yes' ],
			]
		);

		$this->add_control(
			'empty_state_message',
			[
				'label'   => esc_html__( 'Message When No Guests Match', 'sweetgrid' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'This gallery fills in as episodes go live.', 'sweetgrid' ),
			]
		);

		$this->end_controls_section();

		// =====================================================================
		// STYLE TAB
		// =====================================================================

		$this->start_controls_section(
			'section_style_grid',
			[
				'label' => esc_html__( 'Grid', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'grid_gap',
			[
				'label'      => esc_html__( 'Gap', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 24 ],
				'selectors'  => [ '{{WRAPPER}} .cew-guest-grid' => 'gap: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		// ---- Style: Card ---------------------------------------------------
		$this->start_controls_section(
			'section_style_card',
			[
				'label' => esc_html__( 'Card', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'card_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [ '{{WRAPPER}} .cew-guest-grid__item' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .cew-guest-grid__item',
			]
		);

		$this->add_responsive_control(
			'card_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'sweetgrid' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px' ],
				'default'    => [ 'top' => '12', 'right' => '12', 'bottom' => '12', 'left' => '12', 'unit' => 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cew-guest-grid__item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .cew-guest-grid__item',
			]
		);

		$this->end_controls_section();

		// ---- Style: Photo ------------------------------------------------------
		$this->start_controls_section(
			'section_style_photo',
			[
				'label' => esc_html__( 'Photo', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'photo_size',
			[
				'label'      => esc_html__( 'Photo Size', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 60, 'max' => 260 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 140 ],
				'selectors'  => [
					'{{WRAPPER}} .cew-guest-grid__photo' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'photo_border_color',
			[
				'label'     => esc_html__( 'Photo Border Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [ '{{WRAPPER}} .cew-guest-grid__photo' => 'border-color: {{VALUE}}; border-style: solid;' ],
			]
		);

		$this->add_control(
			'photo_border_width',
			[
				'label'      => esc_html__( 'Photo Border Width', 'sweetgrid' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 12 ] ],
				'default'    => [ 'unit' => 'px', 'size' => 0 ],
				'selectors'  => [ '{{WRAPPER}} .cew-guest-grid__photo' => 'border-width: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->end_controls_section();

		// ---- Style: Text -----------------------------------------------------
		$this->start_controls_section(
			'section_style_text',
			[
				'label' => esc_html__( 'Name, Role & Bio', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'name_color',
			[
				'label'     => esc_html__( 'Name Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#362110',
				'selectors' => [ '{{WRAPPER}} .cew-guest-grid__name' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'name_typography',
				'label'    => esc_html__( 'Name Typography', 'sweetgrid' ),
				'selector' => '{{WRAPPER}} .cew-guest-grid__name',
			]
		);

		$this->add_control(
			'role_heading',
			[
				'label'     => esc_html__( 'Role', 'sweetgrid' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [ 'show_role' => 'yes' ],
			]
		);

		$this->add_control(
			'role_color',
			[
				'label'     => esc_html__( 'Role Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#B3907B',
				'selectors' => [ '{{WRAPPER}} .cew-guest-grid__role' => 'color: {{VALUE}};' ],
				'condition' => [ 'show_role' => 'yes' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'role_typography',
				'label'     => esc_html__( 'Role Typography', 'sweetgrid' ),
				'selector'  => '{{WRAPPER}} .cew-guest-grid__role',
				'condition' => [ 'show_role' => 'yes' ],
			]
		);

		$this->add_control(
			'bio_heading',
			[
				'label'     => esc_html__( 'Bio', 'sweetgrid' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [ 'show_bio' => 'yes' ],
			]
		);

		$this->add_control(
			'bio_color',
			[
				'label'     => esc_html__( 'Bio Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#6B4A38',
				'selectors' => [ '{{WRAPPER}} .cew-guest-grid__bio' => 'color: {{VALUE}};' ],
				'condition' => [ 'show_bio' => 'yes' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'bio_typography',
				'label'     => esc_html__( 'Bio Typography', 'sweetgrid' ),
				'selector'  => '{{WRAPPER}} .cew-guest-grid__bio',
				'condition' => [ 'show_bio' => 'yes' ],
			]
		);

		$this->end_controls_section();
	}

	private function get_taxonomy_options( string $taxonomy ): array {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return [];
		}
		$terms   = get_terms( [ 'taxonomy' => $taxonomy, 'hide_empty' => false ] );
		$options = [];
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$options[ $term->slug ] = $term->name;
			}
		}
		return $options;
	}

	private function is_guest_manager_active(): bool {
		return post_type_exists( 'guest' ) && class_exists( '\EpisodeManager\Helpers' );
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();

		if ( ! $this->is_guest_manager_active() ) {
			echo '<p>' . esc_html__( 'Guest Grid requires Episode Manager v1.1.0+ (which adds the Guest post type) to be installed and active.', 'sweetgrid' ) . '</p>';
			return;
		}

		$args = [
			'post_type'      => 'guest',
			'post_status'    => 'publish',
			'posts_per_page' => ! empty( $settings['number_of_guests'] ) ? (int) $settings['number_of_guests'] : 8,
		];

		if ( 'newest' === $settings['order'] ) {
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
		} else {
			$args['orderby'] = 'title';
			$args['order']   = 'ASC';
		}

		if ( ! empty( $settings['role_filter'] ) ) {
			$args['tax_query'] = [ // phpcs:ignore -- single filter, not a perf concern here.
				[
					'taxonomy' => 'guest_role',
					'field'    => 'slug',
					'terms'    => (array) $settings['role_filter'],
				],
			];
		}

		$query = new \WP_Query( $args );

		if ( ! $query->have_posts() ) {
			echo '<p class="cew-guest-grid__empty">' . esc_html( $settings['empty_state_message'] ) . '</p>';
			return;
		}
		?>
		<div class="cew-guest-grid">
			<?php while ( $query->have_posts() ) : $query->the_post();
				$guest_id = get_the_ID();
				$role     = \EpisodeManager\Helpers::get_guest_role( $guest_id );
				?>
				<div class="cew-guest-grid__item">
					<div class="cew-guest-grid__photo-wrap">
						<?php if ( has_post_thumbnail() ) :
							$position = \EpisodeManager\Helpers::get_guest_photo_position( $guest_id );
							?>
							<div class="cew-guest-grid__photo">
								<?php the_post_thumbnail( 'medium', [ 'style' => 'object-fit:cover;width:100%;height:100%;object-position:' . esc_attr( $position ) . ';' ] ); ?>
							</div>
						<?php else : ?>
							<div class="cew-guest-grid__photo cew-guest-grid__photo--placeholder"></div>
						<?php endif; ?>
					</div>
					<h3 class="cew-guest-grid__name"><?php the_title(); ?></h3>
					<?php if ( 'yes' === $settings['show_role'] && $role ) : ?>
						<div class="cew-guest-grid__role"><?php echo esc_html( $role->name ); ?></div>
					<?php endif; ?>
					<?php if ( 'yes' === $settings['show_bio'] && get_the_content() ) : ?>
						<p class="cew-guest-grid__bio"><?php echo esc_html( wp_trim_words( get_the_content(), (int) $settings['bio_word_count'] ) ); ?></p>
					<?php endif; ?>
				</div>
			<?php endwhile;
			wp_reset_postdata(); ?>
		</div>
		<?php
	}
}
