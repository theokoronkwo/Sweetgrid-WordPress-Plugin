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
 * Drag-and-drop grid of Episode post-type cards. Requires the
 * companion "Episode Manager" plugin (not bundled here — see
 * Plugin::is_episode_manager_active()) since that's what owns the
 * `episode` post type, the Topic/Type taxonomies, and the guest/video
 * fields this widget reads.
 *
 * Deliberately source-agnostic: this widget only ever shows the
 * post's Featured Image as the card thumbnail, regardless of whether
 * the episode's video is self-hosted, YouTube, or Vimeo. That
 * source-switching logic lives entirely in Episode_Player_Widget,
 * which is meant for the single-episode template, not the grid.
 */
class Episode_Grid_Widget extends Widget_Base {

	public function get_name(): string {
		return 'cew-episode-grid';
	}

	public function get_title(): string {
		return esc_html__( 'Episode Grid', 'sweetgrid' );
	}

	public function get_icon(): string {
		return 'eicon-posts-grid';
	}

	public function get_categories(): array {
		return [ \CEW\Plugin::CATEGORY_SLUG ];
	}

	public function get_keywords(): array {
		return [ 'episode', 'podcast', 'grid', 'archive' ];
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
			'number_of_episodes',
			[
				'label'   => esc_html__( 'Number of Episodes', 'sweetgrid' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 50,
				'default' => 8,
			]
		);

		$this->add_control(
			'order',
			[
				'label'   => esc_html__( 'Order', 'sweetgrid' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'newest',
				'options' => [
					'newest' => esc_html__( 'Newest First', 'sweetgrid' ),
					'oldest' => esc_html__( 'Oldest First', 'sweetgrid' ),
				],
			]
		);

		$this->add_control(
			'topic_filter',
			[
				'label'       => esc_html__( 'Filter by Topic', 'sweetgrid' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => $this->get_taxonomy_options( 'episode_category' ),
				'description' => esc_html__( 'Leave empty to show all topics.', 'sweetgrid' ),
			]
		);

		$this->add_control(
			'type_filter',
			[
				'label'       => esc_html__( 'Filter by Episode Type', 'sweetgrid' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => $this->get_taxonomy_options( 'episode_type' ),
				'description' => esc_html__( 'Leave empty to show all types (Full Episode, Highlight, Special).', 'sweetgrid' ),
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
					'{{WRAPPER}} .cew-episode-grid' => 'grid-template-columns: repeat({{VALUE}}, 1fr);',
				],
			]
		);

		$this->add_control(
			'show_topic_badge',
			[
				'label'     => esc_html__( 'Topic Badge', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => 'yes',
			]
		);

		$this->add_control(
			'show_guest',
			[
				'label'     => esc_html__( 'Guest Name', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => 'yes',
			]
		);

		$this->add_control(
			'show_teaser',
			[
				'label'     => esc_html__( 'Teaser (Excerpt)', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => '',
			]
		);

		$this->add_control(
			'show_date',
			[
				'label'     => esc_html__( 'Publish Date', 'sweetgrid' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'sweetgrid' ),
				'label_off' => esc_html__( 'Hide', 'sweetgrid' ),
				'default'   => '',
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
				'selectors'  => [ '{{WRAPPER}} .cew-episode-grid' => 'gap: {{SIZE}}{{UNIT}};' ],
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
				'selectors' => [ '{{WRAPPER}} .cew-episode-grid__item' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .cew-episode-grid__item',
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
					'{{WRAPPER}} .cew-episode-grid__item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow: hidden;',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .cew-episode-grid__item',
			]
		);

		$this->end_controls_section();

		// ---- Style: Badge ----------------------------------------------------
		$this->start_controls_section(
			'section_style_badge',
			[
				'label'     => esc_html__( 'Topic Badge', 'sweetgrid' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => [ 'show_topic_badge' => 'yes' ],
			]
		);

		$this->add_control(
			'badge_bg_color',
			[
				'label'     => esc_html__( 'Background Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#E8BFA9',
				'selectors' => [ '{{WRAPPER}} .cew-episode-grid__badge' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'badge_text_color',
			[
				'label'     => esc_html__( 'Text Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#362110',
				'selectors' => [ '{{WRAPPER}} .cew-episode-grid__badge' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'badge_typography',
				'selector' => '{{WRAPPER}} .cew-episode-grid__badge',
			]
		);

		$this->end_controls_section();

		// ---- Style: Text -----------------------------------------------------
		$this->start_controls_section(
			'section_style_text',
			[
				'label' => esc_html__( 'Title & Guest', 'sweetgrid' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'title_color',
			[
				'label'     => esc_html__( 'Title Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#362110',
				'selectors' => [ '{{WRAPPER}} .cew-episode-grid__title' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'title_typography',
				'label'    => esc_html__( 'Title Typography', 'sweetgrid' ),
				'selector' => '{{WRAPPER}} .cew-episode-grid__title',
			]
		);

		$this->add_control(
			'guest_color',
			[
				'label'     => esc_html__( 'Guest Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#866855',
				'selectors' => [ '{{WRAPPER}} .cew-episode-grid__guest' => 'color: {{VALUE}};' ],
				'condition' => [ 'show_guest' => 'yes' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'guest_typography',
				'label'     => esc_html__( 'Guest Typography', 'sweetgrid' ),
				'selector'  => '{{WRAPPER}} .cew-episode-grid__guest',
				'condition' => [ 'show_guest' => 'yes' ],
			]
		);

		$this->add_control(
			'teaser_heading',
			[
				'label'     => esc_html__( 'Teaser', 'sweetgrid' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [ 'show_teaser' => 'yes' ],
			]
		);

		$this->add_control(
			'teaser_color',
			[
				'label'     => esc_html__( 'Teaser Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#6B4A38',
				'selectors' => [ '{{WRAPPER}} .cew-episode-grid__teaser' => 'color: {{VALUE}};' ],
				'condition' => [ 'show_teaser' => 'yes' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'teaser_typography',
				'label'     => esc_html__( 'Teaser Typography', 'sweetgrid' ),
				'selector'  => '{{WRAPPER}} .cew-episode-grid__teaser',
				'condition' => [ 'show_teaser' => 'yes' ],
			]
		);

		$this->add_control(
			'date_heading',
			[
				'label'     => esc_html__( 'Publish Date', 'sweetgrid' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => [ 'show_date' => 'yes' ],
			]
		);

		$this->add_control(
			'date_color',
			[
				'label'     => esc_html__( 'Date Color', 'sweetgrid' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#9C7A64',
				'selectors' => [ '{{WRAPPER}} .cew-episode-grid__date' => 'color: {{VALUE}};' ],
				'condition' => [ 'show_date' => 'yes' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'date_typography',
				'label'     => esc_html__( 'Date Typography', 'sweetgrid' ),
				'selector'  => '{{WRAPPER}} .cew-episode-grid__date',
				'condition' => [ 'show_date' => 'yes' ],
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Builds SELECT2 options from a live taxonomy — the widget panel
	 * always reflects whatever topics/types actually exist right now,
	 * rather than a hardcoded list that drifts out of sync as terms
	 * are added or renamed.
	 */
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

	private function is_episode_manager_active(): bool {
		return post_type_exists( 'episode' ) && class_exists( '\EpisodeManager\Helpers' );
	}

	protected function render(): void {
		if ( ! $this->is_episode_manager_active() ) {
			echo '<p>' . esc_html__( 'Episode Grid requires the Episode Manager plugin to be installed and active.', 'sweetgrid' ) . '</p>';
			return;
		}

		$settings = $this->get_settings_for_display();

		$args = [
			'post_type'      => 'episode',
			'posts_per_page' => ! empty( $settings['number_of_episodes'] ) ? (int) $settings['number_of_episodes'] : 8,
			'orderby'        => 'date',
			'order'          => 'oldest' === $settings['order'] ? 'ASC' : 'DESC',
		];

		$tax_query = [];
		if ( ! empty( $settings['topic_filter'] ) ) {
			$tax_query[] = [ 'taxonomy' => 'episode_category', 'field' => 'slug', 'terms' => (array) $settings['topic_filter'] ];
		}
		if ( ! empty( $settings['type_filter'] ) ) {
			$tax_query[] = [ 'taxonomy' => 'episode_type', 'field' => 'slug', 'terms' => (array) $settings['type_filter'] ];
		}
		if ( ! empty( $tax_query ) ) {
			$args['tax_query'] = $tax_query; // phpcs:ignore -- deliberate, small filter set, not a perf concern here.
		}

		$query = new \WP_Query( $args );

		if ( ! $query->have_posts() ) {
			echo '<p>' . esc_html__( 'No episodes found for this selection.', 'sweetgrid' ) . '</p>';
			return;
		}
		?>
		<div class="cew-episode-grid">
			<?php while ( $query->have_posts() ) : $query->the_post();
				$post_id = get_the_ID();
				$topics  = \EpisodeManager\Helpers::get_topic_terms( $post_id );
				$badge   = ! empty( $topics ) ? $topics[0]->name : '';
				?>
				<a class="cew-episode-grid__item" href="<?php the_permalink(); ?>">
					<div class="cew-episode-grid__thumb">
						<?php if ( has_post_thumbnail() ) : ?>
							<?php the_post_thumbnail( 'medium_large' ); ?>
						<?php endif; ?>
						<?php if ( 'yes' === $settings['show_topic_badge'] && $badge ) : ?>
							<span class="cew-episode-grid__badge"><?php echo esc_html( $badge ); ?></span>
						<?php endif; ?>
					</div>
					<div class="cew-episode-grid__body">
						<h3 class="cew-episode-grid__title"><?php the_title(); ?></h3>
						<?php if ( 'yes' === $settings['show_guest'] ) :
							$guest_line = \EpisodeManager\Helpers::get_guest_names_line( $post_id );
							if ( $guest_line ) : ?>
								<div class="cew-episode-grid__guest"><?php echo esc_html( $guest_line ); ?></div>
							<?php endif;
						endif; ?>
						<?php if ( 'yes' === $settings['show_teaser'] && has_excerpt() ) : ?>
							<p class="cew-episode-grid__teaser"><?php echo esc_html( get_the_excerpt() ); ?></p>
						<?php endif; ?>
						<?php if ( 'yes' === $settings['show_date'] ) : ?>
							<span class="cew-episode-grid__date"><?php echo esc_html( get_the_date() ); ?></span>
						<?php endif; ?>
					</div>
				</a>
			<?php endwhile;
			wp_reset_postdata(); ?>
		</div>
		<?php
	}
}
