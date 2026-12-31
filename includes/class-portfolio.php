<?php
namespace CEW;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Portfolio module (bundled in Sweetgrid since v3.4.0).
 *
 * Owns everything portfolio-related that is NOT an Elementor widget:
 *
 * - The `sg_project` post type ("Portfolio" in the admin menu) and the
 *   `sg_service` taxonomy (the six services, seeded on first load).
 * - The admin editing screen: card summary, tabbed project details
 *   (overview, videos, gallery, case study, testimonial, display).
 * - A Settings screen (Portfolio > Settings) with the portfolio page
 *   link and the single-project layout switches.
 * - The [sweetgrid_portfolio] shortcode.
 * - Two render functions shared by the shortcode and the Elementor
 *   widgets, so cards and project pages look identical everywhere:
 *   render_grid() and render_single().
 * - A the_content filter that gives every project a ready-made detail
 *   page (unless the project is built with Elementor, or the layout is
 *   switched off in Settings).
 *
 * The card shows ONLY: featured image, service label, title, short
 * description and a button. Everything else lives on the project page.
 */
final class Portfolio {

	const POST_TYPE = 'sg_project';
	const TAXONOMY  = 'sg_service';
	const OPTION    = 'sweetgrid_portfolio_settings';
	const NONCE     = 'sweetgrid_portfolio_save';

	private static ?Portfolio $instance = null;

	/** Guards against the_content filter recursion while we render. */
	private static bool $rendering = false;

	public static function instance(): Portfolio {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', [ $this, 'register_types' ], 5 );
		add_action( 'init', [ $this, 'maybe_seed_and_flush' ], 20 );

		add_action( 'wp_enqueue_scripts', [ $this, 'register_assets' ], 5 );
		add_action( 'elementor/frontend/after_register_scripts', [ $this, 'register_assets' ] );
		add_action( 'elementor/frontend/after_register_styles', [ $this, 'register_assets' ] );

		add_action( 'admin_enqueue_scripts', [ $this, 'admin_assets' ] );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, [ $this, 'add_meta_boxes' ] );
		add_action( 'save_post_' . self::POST_TYPE, [ $this, 'save_meta' ], 10, 2 );

		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', [ $this, 'admin_columns' ] );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', [ $this, 'admin_column_output' ], 10, 2 );

		add_action( self::TAXONOMY . '_add_form_fields', [ $this, 'term_add_field' ] );
		add_action( self::TAXONOMY . '_edit_form_fields', [ $this, 'term_edit_field' ] );
		add_action( 'created_' . self::TAXONOMY, [ $this, 'term_save' ] );
		add_action( 'edited_' . self::TAXONOMY, [ $this, 'term_save' ] );

		add_action( 'admin_menu', [ $this, 'register_settings_page' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
		add_action( 'admin_init', [ $this, 'enable_elementor_editing' ] );

		add_shortcode( 'sweetgrid_portfolio', [ $this, 'shortcode' ] );
		add_filter( 'the_content', [ $this, 'filter_content' ], 20 );
		add_filter( 'the_content', [ $this, 'inject_grid' ], 21 );

		add_action( 'template_redirect', [ $this, 'redirect_old_urls' ] );
		add_filter( 'wp_insert_post_data', [ $this, 'mirror_description' ], 10, 2 );
		add_action( 'save_post_' . self::POST_TYPE, [ $this, 'maybe_apply_design' ], 20, 2 );
		add_action( 'admin_head', [ $this, 'hide_main_editor' ] );
	}

	/* =====================================================================
	 * Post type + taxonomy
	 * ================================================================== */

	public function register_types(): void {
		register_post_type(
			self::POST_TYPE,
			[
				'labels'              => [
					'name'               => esc_html__( 'Portfolio', 'sweetgrid' ),
					'singular_name'      => esc_html__( 'Project', 'sweetgrid' ),
					'menu_name'          => esc_html__( 'Portfolio', 'sweetgrid' ),
					'all_items'          => esc_html__( 'All Projects', 'sweetgrid' ),
					'add_new'            => esc_html__( 'Add Project', 'sweetgrid' ),
					'add_new_item'       => esc_html__( 'Add New Project', 'sweetgrid' ),
					'edit_item'          => esc_html__( 'Edit Project', 'sweetgrid' ),
					'new_item'           => esc_html__( 'New Project', 'sweetgrid' ),
					'view_item'          => esc_html__( 'View Project', 'sweetgrid' ),
					'search_items'       => esc_html__( 'Search Projects', 'sweetgrid' ),
					'not_found'          => esc_html__( 'No projects found.', 'sweetgrid' ),
					'not_found_in_trash' => esc_html__( 'No projects found in Trash.', 'sweetgrid' ),
					'featured_image'     => esc_html__( 'Card image (featured image)', 'sweetgrid' ),
					'set_featured_image' => esc_html__( 'Set card image', 'sweetgrid' ),
					'remove_featured_image' => esc_html__( 'Remove card image', 'sweetgrid' ),
					'use_featured_image' => esc_html__( 'Use as card image', 'sweetgrid' ),
				],
				'public'              => true,
				'publicly_queryable'  => true,
				'show_ui'             => true,
				'show_in_rest'        => true,
				'has_archive'         => false,
				'exclude_from_search' => false,
				'menu_position'       => 21,
				'menu_icon'           => 'dashicons-portfolio',
				'supports'            => [ 'title', 'editor', 'thumbnail', 'page-attributes', 'revisions' ],
				'taxonomies'          => [ self::TAXONOMY ],
				'rewrite'             => [
					'slug'       => self::url_base(),
					'with_front' => false,
				],
			]
		);

		register_taxonomy(
			self::TAXONOMY,
			self::POST_TYPE,
			[
				'labels'            => [
					'name'          => esc_html__( 'Services', 'sweetgrid' ),
					'singular_name' => esc_html__( 'Service', 'sweetgrid' ),
					'menu_name'     => esc_html__( 'Services', 'sweetgrid' ),
					'all_items'     => esc_html__( 'All Services', 'sweetgrid' ),
					'edit_item'     => esc_html__( 'Edit Service', 'sweetgrid' ),
					'add_new_item'  => esc_html__( 'Add New Service', 'sweetgrid' ),
					'search_items'  => esc_html__( 'Search Services', 'sweetgrid' ),
				],
				'hierarchical'      => true,
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => [
					'slug'       => 'project-service',
					'with_front' => false,
				],
			]
		);
	}

	/**
	 * Default services: [ name, slug, short card label ].
	 */
	private static function default_services(): array {
		return [
			[ 'Website and Web Application', 'website-web-application', 'Websites' ],
			[ 'UI/UX', 'ui-ux', 'UI/UX' ],
			[ 'Digital Marketing', 'digital-marketing', 'Digital Marketing' ],
			[ 'SEO', 'seo', 'SEO' ],
			[ 'Branding and Printing', 'branding-printing', 'Branding' ],
			[ 'Managed Services', 'managed-services', 'Managed Services' ],
		];
	}

	/**
	 * The web-address prefix of project pages.
	 *
	 * Projects live under your Portfolio page, so with a page at /portfolio/ a
	 * project is /portfolio/my-project/. Until you choose a Portfolio page the
	 * prefix is "project". (Filter: sweetgrid_portfolio_slug.)
	 */
	public static function url_base(): string {
		$base  = 'project';
		$saved = get_option( self::OPTION, [] );
		$pid   = ( is_array( $saved ) && ! empty( $saved['page_id'] ) ) ? (int) $saved['page_id'] : 0;
		if ( $pid && 'page' === get_post_type( $pid ) && 'publish' === get_post_status( $pid ) ) {
			$uri = trim( (string) get_page_uri( $pid ), '/' );
			if ( '' !== $uri ) {
				$base = $uri;
			}
		}
		$base     = (string) apply_filters( 'sweetgrid_portfolio_slug', $base );
		$segments = array_filter( array_map( 'sanitize_title', explode( '/', trim( $base, '/' ) ) ) );
		return empty( $segments ) ? 'project' : implode( '/', $segments );
	}

	/** Old /project/my-project/ links keep working after the prefix moves under the Portfolio page. */
	public function redirect_old_urls(): void {
		if ( ! is_404() || 'project' === self::url_base() ) {
			return;
		}
		global $wp;
		$req = isset( $wp->request ) ? trim( (string) $wp->request, '/' ) : '';
		if ( ! preg_match( '#^project/([^/]+)$#', $req, $m ) ) {
			return;
		}
		$post = get_page_by_path( sanitize_title( $m[1] ), OBJECT, self::POST_TYPE );
		if ( $post && 'publish' === $post->post_status ) {
			wp_safe_redirect( (string) get_permalink( $post ), 301 );
			exit;
		}
	}

	/**
	 * One-time: create the six services, and flush rewrite rules once per
	 * plugin version, and whenever the project address prefix changes, so
	 * project links work straight away.
	 */
	public function maybe_seed_and_flush(): void {
		if ( ! get_option( 'sweetgrid_pf_seeded' ) ) {
			foreach ( self::default_services() as $svc ) {
				if ( term_exists( $svc[1], self::TAXONOMY ) ) {
					continue;
				}
				$created = wp_insert_term( $svc[0], self::TAXONOMY, [ 'slug' => $svc[1] ] );
				if ( ! is_wp_error( $created ) ) {
					update_term_meta( $created['term_id'], 'sg_short_label', $svc[2] );
				}
			}
			update_option( 'sweetgrid_pf_seeded', 1 );
		}

		// Remember when the project designs arrived: only projects created after this get the design automatically.
		add_option( 'sweetgrid_pf_design_epoch', time(), '', false );

		$base = self::url_base();
		if ( get_option( 'sweetgrid_pf_rewrite_ver' ) !== CEW_VERSION || get_option( 'sweetgrid_pf_base' ) !== $base ) {
			flush_rewrite_rules( false );
			update_option( 'sweetgrid_pf_rewrite_ver', CEW_VERSION );
			update_option( 'sweetgrid_pf_base', $base );
		}
	}

	/**
	 * Lets the free Elementor edit Projects with its visual editor
	 * (Elementor > Settings > Post Types). Added once, never removed.
	 */
	public function enable_elementor_editing(): void {
		if ( get_option( 'sweetgrid_pf_el_support' ) ) {
			return;
		}
		$supported = get_option( 'elementor_cpt_support', [ 'page', 'post' ] );
		if ( ! is_array( $supported ) ) {
			$supported = [ 'page', 'post' ];
		}
		if ( ! in_array( self::POST_TYPE, $supported, true ) ) {
			$supported[] = self::POST_TYPE;
			update_option( 'elementor_cpt_support', $supported );
		}
		update_option( 'sweetgrid_pf_el_support', 1 );
	}

	/* =====================================================================
	 * Service term: optional short card label
	 * ================================================================== */

	public function term_add_field(): void {
		?>
		<div class="form-field">
			<label for="sg-short-label"><?php esc_html_e( 'Card label (short)', 'sweetgrid' ); ?></label>
			<input type="text" name="sg_short_label" id="sg-short-label" value="">
			<p><?php esc_html_e( 'Optional. The short name shown on project cards, e.g. "Websites" for "Website and Web Application". Leave empty to use the full name.', 'sweetgrid' ); ?></p>
		</div>
		<?php
	}

	public function term_edit_field( $term ): void {
		$value = (string) get_term_meta( $term->term_id, 'sg_short_label', true );
		?>
		<tr class="form-field">
			<th scope="row"><label for="sg-short-label"><?php esc_html_e( 'Card label (short)', 'sweetgrid' ); ?></label></th>
			<td>
				<input type="text" name="sg_short_label" id="sg-short-label" value="<?php echo esc_attr( $value ); ?>">
				<p class="description"><?php esc_html_e( 'Optional. The short name shown on project cards. Leave empty to use the full name.', 'sweetgrid' ); ?></p>
			</td>
		</tr>
		<?php
	}

	public function term_save( $term_id ): void {
		if ( ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- core verifies the term-form nonce before these hooks fire.
		if ( isset( $_POST['sg_short_label'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$label = sanitize_text_field( wp_unslash( $_POST['sg_short_label'] ) );
			if ( '' === $label ) {
				delete_term_meta( $term_id, 'sg_short_label' );
			} else {
				update_term_meta( $term_id, 'sg_short_label', $label );
			}
		}
	}

	public static function service_label( \WP_Term $term ): string {
		$short = (string) get_term_meta( $term->term_id, 'sg_short_label', true );
		return '' !== $short ? $short : $term->name;
	}

	/* =====================================================================
	 * Settings
	 * ================================================================== */

	public static function get_settings(): array {
		$saved = get_option( self::OPTION, [] );
		if ( ! is_array( $saved ) ) {
			$saved = [];
		}
		return wp_parse_args(
			$saved,
			[
				'page_id'     => 0,
				'auto_layout' => 1,
				'related'     => 1,
				'auto_design' => 1,
			]
		);
	}

	public function register_settings_page(): void {
		add_submenu_page(
			'edit.php?post_type=' . self::POST_TYPE,
			esc_html__( 'Portfolio Settings', 'sweetgrid' ),
			esc_html__( 'Settings', 'sweetgrid' ),
			'manage_options',
			'sweetgrid-portfolio-settings',
			[ $this, 'render_settings_page' ]
		);
	}

	public function register_settings(): void {
		register_setting(
			'sweetgrid_portfolio_group',
			self::OPTION,
			[
				'type'              => 'array',
				'sanitize_callback' => [ $this, 'sanitize_settings' ],
				'default'           => [],
			]
		);
	}

	public function sanitize_settings( $input ): array {
		$input   = is_array( $input ) ? $input : [];
		$current = get_option( self::OPTION, [] );
		$current = is_array( $current ) ? $current : [];
		return [
			'page_id'     => isset( $input['page_id'] ) ? absint( $input['page_id'] ) : ( isset( $current['page_id'] ) ? (int) $current['page_id'] : 0 ),
			'auto_layout' => empty( $input['auto_layout'] ) ? 0 : 1,
			'related'     => empty( $input['related'] ) ? 0 : 1,
			// Set on the Page setup screen too; keep it when a form does not send it.
			'auto_design' => isset( $input['auto_design'] ) ? ( empty( $input['auto_design'] ) ? 0 : 1 ) : ( isset( $current['auto_design'] ) ? (int) $current['auto_design'] : 1 ),
		];
	}

	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = self::get_settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Portfolio Settings', 'sweetgrid' ); ?></h1>

			<form method="post" action="options.php">
				<?php settings_fields( 'sweetgrid_portfolio_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="sg-pf-page"><?php esc_html_e( 'Portfolio page', 'sweetgrid' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								[
									'name'              => self::OPTION . '[page_id]',
									'id'                => 'sg-pf-page',
									'selected'          => (int) $s['page_id'],
									'show_option_none'  => esc_html__( '— Select a page —', 'sweetgrid' ),
									'option_none_value' => '0',
								]
							);
							?>
							<p class="description"><?php esc_html_e( 'The page that shows all your projects. Project pages live under it (for example yoursite.com/portfolio/my-project/) and link back to it. Use Portfolio → Page setup to create or design this page with Elementor.', 'sweetgrid' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Project page layout', 'sweetgrid' ); ?></th>
						<td>
							<fieldset>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[auto_layout]" value="1" <?php checked( 1, (int) $s['auto_layout'] ); ?>>
									<?php esc_html_e( 'Use the built-in project layout (video, details, gallery, case study, testimonial)', 'sweetgrid' ); ?>
								</label>
								<p class="description"><?php esc_html_e( 'Turn this off if you design project pages yourself with an Elementor Theme Builder template and the "Project Details" widget. Projects you build with Elementor are never wrapped.', 'sweetgrid' ); ?></p>
								<br>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[related]" value="1" <?php checked( 1, (int) $s['related'] ); ?>>
									<?php esc_html_e( 'Show "More projects" at the bottom of each project page', 'sweetgrid' ); ?>
								</label>
								<br><br>
								<input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[auto_design]" value="0">
								<label>
									<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[auto_design]" value="1" <?php checked( 1, (int) $s['auto_design'] ); ?>>
									<?php esc_html_e( 'Give every new project the starter Elementor design, so it can be edited with Elementor', 'sweetgrid' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Show your portfolio on a page', 'sweetgrid' ); ?></h2>
			<p><?php esc_html_e( 'Two ways to display project cards:', 'sweetgrid' ); ?></p>
			<ol>
				<li><?php esc_html_e( 'Elementor: drag the "Portfolio Grid" widget from the Sweetgrid category onto any page (homepage, Portfolio page).', 'sweetgrid' ); ?></li>
				<li><?php esc_html_e( 'Shortcode: paste this into any page, post or Elementor Shortcode widget:', 'sweetgrid' ); ?></li>
			</ol>
			<p><code>[sweetgrid_portfolio]</code></p>
			<p><?php esc_html_e( 'Options (all optional):', 'sweetgrid' ); ?></p>
			<ul style="list-style:disc;margin-left:20px">
				<li><code>limit="6"</code> — <?php esc_html_e( 'how many projects (-1 shows all)', 'sweetgrid' ); ?></li>
				<li><code>columns="3"</code> — <?php esc_html_e( '1 to 4 columns on desktop', 'sweetgrid' ); ?></li>
				<li><code>service="seo,ui-ux"</code> — <?php esc_html_e( 'only these services (use the service slugs)', 'sweetgrid' ); ?></li>
				<li><code>featured="yes"</code> — <?php esc_html_e( 'only projects marked Featured', 'sweetgrid' ); ?></li>
				<li><code>filter="yes"</code> — <?php esc_html_e( 'show service filter tabs above the cards', 'sweetgrid' ); ?></li>
				<li><code>button_text="View Project"</code>, <code>show_category="no"</code>, <code>show_description="no"</code>, <code>arrow="no"</code></li>
				<li><code>ratio="16/9"</code> — <?php esc_html_e( 'image shape, e.g. 16/9, 3/2, 4/3, 1/1 or 2.4/1', 'sweetgrid' ); ?></li>
				<li><code>orderby="menu_order"</code> <?php esc_html_e( '(or date, title, rand)', 'sweetgrid' ); ?>, <code>order="ASC"</code></li>
			</ul>
			<p><?php esc_html_e( 'Example for a full Portfolio page:', 'sweetgrid' ); ?></p>
			<p><code>[sweetgrid_portfolio limit="-1" columns="2" filter="yes"]</code></p>
		</div>
		<?php
	}

	/* =====================================================================
	 * Assets
	 * ================================================================== */

	public function register_assets(): void {
		wp_register_style(
			'sweetgrid-portfolio',
			CEW_PLUGIN_URL . 'assets/css/portfolio.css',
			[],
			CEW_VERSION
		);
		wp_register_script(
			'sweetgrid-portfolio',
			CEW_PLUGIN_URL . 'assets/js/portfolio.js',
			[],
			CEW_VERSION,
			true
		);
	}

	private static function enqueue_front_assets(): void {
		wp_enqueue_style( 'sweetgrid-portfolio' );
		wp_enqueue_script( 'sweetgrid-portfolio' );
	}

	public function admin_assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}
		if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style(
			'sweetgrid-portfolio-admin',
			CEW_PLUGIN_URL . 'assets/css/portfolio-admin.css',
			[],
			CEW_VERSION
		);
		wp_enqueue_script(
			'sweetgrid-portfolio-admin',
			CEW_PLUGIN_URL . 'assets/js/portfolio-admin.js',
			[ 'jquery', 'jquery-ui-sortable' ],
			CEW_VERSION,
			true
		);
		wp_localize_script(
			'sweetgrid-portfolio-admin',
			'sgPortfolioAdmin',
			[
				'pickVideoTitle'   => esc_html__( 'Select or upload a video', 'sweetgrid' ),
				'pickVideoButton'  => esc_html__( 'Use this video', 'sweetgrid' ),
				'pickImagesTitle'  => esc_html__( 'Select gallery images', 'sweetgrid' ),
				'pickImagesButton' => esc_html__( 'Add to gallery', 'sweetgrid' ),
				'remove'           => esc_html__( 'Remove', 'sweetgrid' ),
			]
		);
	}

	/* =====================================================================
	 * Admin list columns
	 * ================================================================== */

	public function admin_columns( array $columns ): array {
		$out = [];
		foreach ( $columns as $key => $label ) {
			if ( 'title' === $key ) {
				$out['sg_thumb'] = esc_html__( 'Card image', 'sweetgrid' );
			}
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['sg_featured'] = esc_html__( 'Featured', 'sweetgrid' );
			}
		}
		return $out;
	}

	public function admin_column_output( string $column, int $post_id ): void {
		if ( 'sg_thumb' === $column ) {
			if ( has_post_thumbnail( $post_id ) ) {
				echo get_the_post_thumbnail( $post_id, [ 90, 56 ], [ 'style' => 'width:90px;height:56px;object-fit:cover;border-radius:4px' ] ); // phpcs:ignore WordPress.Security.EscapeOutput
			} else {
				echo '<span aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'No card image', 'sweetgrid' ) . '</span>';
			}
		} elseif ( 'sg_featured' === $column ) {
			echo '1' === get_post_meta( $post_id, '_sg_featured', true )
				? '<span title="' . esc_attr__( 'Featured', 'sweetgrid' ) . '">&#9733;</span>'
				: '<span aria-hidden="true">—</span>';
		}
	}

	/* =====================================================================
	 * Admin meta boxes
	 * ================================================================== */

	public function add_meta_boxes(): void {
		add_meta_box(
			'sg_pf_summary',
			esc_html__( 'Card summary (what visitors see on the portfolio grid)', 'sweetgrid' ),
			[ $this, 'render_summary_box' ],
			self::POST_TYPE,
			'normal',
			'high'
		);
		add_meta_box(
			'sg_pf_details',
			esc_html__( 'Project details (shown on the project page)', 'sweetgrid' ),
			[ $this, 'render_details_box' ],
			self::POST_TYPE,
			'normal',
			'default'
		);
	}

	public static function meta( int $post_id, string $key, $default = '' ) {
		$v = get_post_meta( $post_id, '_sg_' . $key, true );
		return ( '' === $v || null === $v || false === $v ) ? $default : $v;
	}

	public function render_summary_box( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE, 'sg_pf_nonce' );
		$id = $post->ID;
		?>
		<div class="sg-admin">
			<p class="sg-admin__hint">
				<?php esc_html_e( 'The card shows the featured image (set it in the right sidebar as "Card image"), the Service you tick on the right, the title above, and the short description below.', 'sweetgrid' ); ?>
			</p>
			<p>
				<label for="sg_short_desc"><strong><?php esc_html_e( 'Short description', 'sweetgrid' ); ?></strong></label>
				<textarea id="sg_short_desc" name="sg_short_desc" rows="3" class="widefat" placeholder="<?php esc_attr_e( 'One or two sentences about the project.', 'sweetgrid' ); ?>"><?php echo esc_textarea( (string) self::meta( $id, 'short_desc' ) ); ?></textarea>
			</p>
			<p>
				<label for="sg_card_link"><strong><?php esc_html_e( 'Card button link (optional)', 'sweetgrid' ); ?></strong></label>
				<input type="url" id="sg_card_link" name="sg_card_link" class="widefat" value="<?php echo esc_attr( (string) self::meta( $id, 'card_link' ) ); ?>" placeholder="<?php esc_attr_e( 'Leave empty to open this project\'s own page', 'sweetgrid' ); ?>">
			</p>
		</div>
		<?php
	}

	private function text_field( string $name, string $label, string $value, string $placeholder = '', string $type = 'text' ): void {
		?>
		<p class="sg-admin__field">
			<label for="sg_<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="<?php echo esc_attr( $type ); ?>" class="widefat" id="sg_<?php echo esc_attr( $name ); ?>" name="sg_<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>">
		</p>
		<?php
	}

	private function area_field( string $name, string $label, string $value, string $hint = '', int $rows = 4 ): void {
		?>
		<p class="sg-admin__field">
			<label for="sg_<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
			<textarea class="widefat" rows="<?php echo (int) $rows; ?>" id="sg_<?php echo esc_attr( $name ); ?>" name="sg_<?php echo esc_attr( $name ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
			<?php if ( '' !== $hint ) : ?>
				<span class="description"><?php echo esc_html( $hint ); ?></span>
			<?php endif; ?>
		</p>
		<?php
	}

	public function render_details_box( \WP_Post $post ): void {
		$id = $post->ID;

		$videos  = self::meta( $id, 'videos', [] );
		$metrics = self::meta( $id, 'metrics', [] );
		$gallery = self::meta( $id, 'gallery', [] );
		$videos  = is_array( $videos ) ? array_values( $videos ) : [];
		$metrics = is_array( $metrics ) ? array_values( $metrics ) : [];
		$gallery = is_array( $gallery ) ? array_map( 'absint', $gallery ) : [];

		$tabs = [
			'overview'    => esc_html__( 'Overview', 'sweetgrid' ),
			'videos'      => esc_html__( 'Videos', 'sweetgrid' ),
			'gallery'     => esc_html__( 'Gallery', 'sweetgrid' ),
			'case'        => esc_html__( 'Case study', 'sweetgrid' ),
			'testimonial' => esc_html__( 'Testimonial', 'sweetgrid' ),
			'display'     => esc_html__( 'Display', 'sweetgrid' ),
		];
		?>
		<div class="sg-admin sg-tabs">
			<div class="sg-tabs__nav" role="tablist">
				<?php $first = true; foreach ( $tabs as $key => $label ) : ?>
					<button type="button" role="tab" class="sg-tabs__btn<?php echo $first ? ' is-active' : ''; ?>" data-tab="<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
					<?php $first = false; ?>
				<?php endforeach; ?>
			</div>

			<!-- Overview -->
			<div class="sg-tabs__panel is-active" data-panel="overview" role="tabpanel">
				<p class="sg-admin__field"><label for="sg_overview"><strong><?php esc_html_e( 'Project description', 'sweetgrid' ); ?></strong></label><br>
					<span class="description"><?php esc_html_e( 'The full story of the project, shown on its page. Use the fields below for the quick facts shown beside it.', 'sweetgrid' ); ?></span></p>
				<?php
				wp_editor(
					self::overview_raw( $id ),
					'sg_overview',
					[
						'textarea_name' => 'sg_overview',
						'textarea_rows' => 10,
						'media_buttons' => true,
					]
				);
				?>
				<br>
				<div class="sg-admin__grid">
					<?php
					$this->text_field( 'client', esc_html__( 'Client', 'sweetgrid' ), (string) self::meta( $id, 'client' ) );
					$this->text_field( 'industry', esc_html__( 'Industry', 'sweetgrid' ), (string) self::meta( $id, 'industry' ) );
					$this->text_field( 'location', esc_html__( 'Location', 'sweetgrid' ), (string) self::meta( $id, 'location' ), esc_attr__( 'e.g. Lagos, Nigeria', 'sweetgrid' ) );
					$this->text_field( 'year', esc_html__( 'Year completed', 'sweetgrid' ), (string) self::meta( $id, 'year' ), '2026' );
					$this->text_field( 'duration', esc_html__( 'Duration', 'sweetgrid' ), (string) self::meta( $id, 'duration' ), esc_attr__( 'e.g. 6 weeks', 'sweetgrid' ) );
					$this->text_field( 'role', esc_html__( 'Our role', 'sweetgrid' ), (string) self::meta( $id, 'role' ), esc_attr__( 'e.g. Design and development', 'sweetgrid' ) );
					?>
				</div>
				<?php
				$this->text_field( 'tools', esc_html__( 'Tools and technologies', 'sweetgrid' ), (string) self::meta( $id, 'tools' ), esc_attr__( 'WordPress, Elementor, WooCommerce, Figma', 'sweetgrid' ) );
				?>
				<p class="description sg-admin__after"><?php esc_html_e( 'Separate tools with commas. Each becomes a small tag on the project page.', 'sweetgrid' ); ?></p>
				<div class="sg-admin__grid">
					<?php
					$this->text_field( 'live_url', esc_html__( 'Live project link', 'sweetgrid' ), (string) self::meta( $id, 'live_url' ), 'https://', 'url' );
					$this->text_field( 'live_label', esc_html__( 'Live link button text', 'sweetgrid' ), (string) self::meta( $id, 'live_label' ), esc_attr__( 'Visit live site', 'sweetgrid' ) );
					?>
				</div>
				<?php
				$this->area_field( 'features', esc_html__( 'Key features', 'sweetgrid' ), (string) self::meta( $id, 'features' ), esc_html__( 'One feature per line. Shown as a bullet list.', 'sweetgrid' ), 5 );
				?>
			</div>

			<!-- Videos -->
			<div class="sg-tabs__panel" data-panel="videos" role="tabpanel" hidden>
				<p class="sg-admin__hint"><?php esc_html_e( 'Add a YouTube or Vimeo link, or upload a video file (MP4 or WebM). Videos play at the top of the project page.', 'sweetgrid' ); ?></p>
				<div class="sg-rep" data-name="sg_videos">
					<div class="sg-rep__rows">
						<?php foreach ( $videos as $i => $row ) : ?>
							<?php $this->video_row( (string) $i, is_array( $row ) ? $row : [] ); ?>
						<?php endforeach; ?>
					</div>
					<button type="button" class="button sg-rep__add"><?php esc_html_e( 'Add video', 'sweetgrid' ); ?></button>
					<script type="text/template" class="sg-rep__tpl">
						<?php $this->video_row( '__i__', [] ); ?>
					</script>
				</div>
			</div>

			<!-- Gallery -->
			<div class="sg-tabs__panel" data-panel="gallery" role="tabpanel" hidden>
				<p class="sg-admin__hint"><?php esc_html_e( 'Screenshots and project images. Drag to reorder. Visitors can click any image to view it full size.', 'sweetgrid' ); ?></p>
				<div class="sg-gal" data-gallery>
					<input type="hidden" name="sg_gallery" value="<?php echo esc_attr( implode( ',', $gallery ) ); ?>">
					<ul class="sg-gal__list">
						<?php foreach ( $gallery as $att_id ) : ?>
							<?php $thumb = wp_get_attachment_image_url( $att_id, 'thumbnail' ); ?>
							<?php if ( $thumb ) : ?>
								<li data-id="<?php echo (int) $att_id; ?>">
									<img src="<?php echo esc_url( $thumb ); ?>" alt="">
									<button type="button" class="sg-gal__remove" aria-label="<?php esc_attr_e( 'Remove image', 'sweetgrid' ); ?>">&times;</button>
								</li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
					<button type="button" class="button sg-gal__add"><?php esc_html_e( 'Add images', 'sweetgrid' ); ?></button>
				</div>
			</div>

			<!-- Case study -->
			<div class="sg-tabs__panel" data-panel="case" role="tabpanel" hidden>
				<?php
				$this->area_field( 'challenge', esc_html__( 'The challenge', 'sweetgrid' ), (string) self::meta( $id, 'challenge' ), esc_html__( 'What problem did the client have?', 'sweetgrid' ), 5 );
				$this->area_field( 'solution', esc_html__( 'Our solution', 'sweetgrid' ), (string) self::meta( $id, 'solution' ), esc_html__( 'What did you build or do?', 'sweetgrid' ), 5 );
				$this->area_field( 'results', esc_html__( 'The results', 'sweetgrid' ), (string) self::meta( $id, 'results' ), esc_html__( 'What changed for the client?', 'sweetgrid' ), 5 );
				?>
				<p class="sg-admin__field"><strong><?php esc_html_e( 'Key numbers', 'sweetgrid' ); ?></strong><br>
					<span class="description"><?php esc_html_e( 'Short results shown as big numbers, e.g. "+120%" with the label "Organic traffic".', 'sweetgrid' ); ?></span></p>
				<div class="sg-rep" data-name="sg_metrics">
					<div class="sg-rep__rows">
						<?php foreach ( $metrics as $i => $row ) : ?>
							<?php $this->metric_row( (string) $i, is_array( $row ) ? $row : [] ); ?>
						<?php endforeach; ?>
					</div>
					<button type="button" class="button sg-rep__add"><?php esc_html_e( 'Add number', 'sweetgrid' ); ?></button>
					<script type="text/template" class="sg-rep__tpl">
						<?php $this->metric_row( '__i__', [] ); ?>
					</script>
				</div>
			</div>

			<!-- Testimonial -->
			<div class="sg-tabs__panel" data-panel="testimonial" role="tabpanel" hidden>
				<?php
				$this->area_field( 'quote', esc_html__( 'Client testimonial', 'sweetgrid' ), (string) self::meta( $id, 'quote' ), '', 4 );
				?>
				<div class="sg-admin__grid">
					<?php
					$this->text_field( 'quote_name', esc_html__( 'Name', 'sweetgrid' ), (string) self::meta( $id, 'quote_name' ) );
					$this->text_field( 'quote_role', esc_html__( 'Role and company', 'sweetgrid' ), (string) self::meta( $id, 'quote_role' ) );
					?>
				</div>
			</div>

			<!-- Display -->
			<div class="sg-tabs__panel" data-panel="display" role="tabpanel" hidden>
				<p class="sg-admin__field">
					<label>
						<input type="checkbox" name="sg_featured" value="1" <?php checked( '1', (string) self::meta( $id, 'featured' ) ); ?>>
						<?php esc_html_e( 'Featured project', 'sweetgrid' ); ?>
					</label><br>
					<span class="description"><?php esc_html_e( 'Lets you show only your best work: set "Featured only" in the Portfolio Grid widget, or featured="yes" in the shortcode.', 'sweetgrid' ); ?></span>
				</p>
				<p class="sg-admin__field">
					<strong><?php esc_html_e( 'Order', 'sweetgrid' ); ?></strong><br>
					<span class="description"><?php esc_html_e( 'Use the "Order" box in the Page Attributes panel on the right. Lower numbers appear first. Projects with the same number show newest first.', 'sweetgrid' ); ?></span>
				</p>
			</div>
		</div>
		<?php
	}

	private function video_row( string $i, array $row ): void {
		$url   = isset( $row['url'] ) ? (string) $row['url'] : '';
		$title = isset( $row['title'] ) ? (string) $row['title'] : '';
		?>
		<div class="sg-rep__row">
			<div class="sg-rep__fields">
				<label><?php esc_html_e( 'Video link or file', 'sweetgrid' ); ?>
					<span class="sg-rep__inline">
						<input type="url" class="widefat" name="sg_videos[<?php echo esc_attr( $i ); ?>][url]" value="<?php echo esc_attr( $url ); ?>" placeholder="https://www.youtube.com/watch?v=…">
						<button type="button" class="button sg-pick-video"><?php esc_html_e( 'Upload', 'sweetgrid' ); ?></button>
					</span>
				</label>
				<label><?php esc_html_e( 'Caption (optional)', 'sweetgrid' ); ?>
					<input type="text" class="widefat" name="sg_videos[<?php echo esc_attr( $i ); ?>][title]" value="<?php echo esc_attr( $title ); ?>">
				</label>
			</div>
			<button type="button" class="button-link button-link-delete sg-rep__remove"><?php esc_html_e( 'Remove', 'sweetgrid' ); ?></button>
		</div>
		<?php
	}

	private function metric_row( string $i, array $row ): void {
		$value = isset( $row['value'] ) ? (string) $row['value'] : '';
		$label = isset( $row['label'] ) ? (string) $row['label'] : '';
		?>
		<div class="sg-rep__row">
			<div class="sg-rep__fields sg-rep__fields--pair">
				<label><?php esc_html_e( 'Number', 'sweetgrid' ); ?>
					<input type="text" class="widefat" name="sg_metrics[<?php echo esc_attr( $i ); ?>][value]" value="<?php echo esc_attr( $value ); ?>" placeholder="+120%">
				</label>
				<label><?php esc_html_e( 'Label', 'sweetgrid' ); ?>
					<input type="text" class="widefat" name="sg_metrics[<?php echo esc_attr( $i ); ?>][label]" value="<?php echo esc_attr( $label ); ?>" placeholder="<?php esc_attr_e( 'Organic traffic', 'sweetgrid' ); ?>">
				</label>
			</div>
			<button type="button" class="button-link button-link-delete sg-rep__remove"><?php esc_html_e( 'Remove', 'sweetgrid' ); ?></button>
		</div>
		<?php
	}

	/* =====================================================================
	 * Save
	 * ================================================================== */

	public function save_meta( int $post_id, \WP_Post $post ): void {
		if ( ! isset( $_POST['sg_pf_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sg_pf_nonce'] ) ), self::NONCE ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['sg_overview'] ) ) {
			$this->save_one( $post_id, 'overview', wp_kses_post( wp_unslash( $_POST['sg_overview'] ) ) );
		}

		$text_keys = [ 'client', 'industry', 'location', 'year', 'duration', 'role', 'tools', 'live_label', 'quote_name', 'quote_role' ];
		foreach ( $text_keys as $key ) {
			$this->save_one( $post_id, $key, isset( $_POST[ 'sg_' . $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'sg_' . $key ] ) ) : '' );
		}

		$url_keys = [ 'live_url', 'card_link' ];
		foreach ( $url_keys as $key ) {
			$this->save_one( $post_id, $key, isset( $_POST[ 'sg_' . $key ] ) ? esc_url_raw( wp_unslash( $_POST[ 'sg_' . $key ] ) ) : '' );
		}

		$area_keys = [ 'short_desc', 'features', 'challenge', 'solution', 'results', 'quote' ];
		foreach ( $area_keys as $key ) {
			$this->save_one( $post_id, $key, isset( $_POST[ 'sg_' . $key ] ) ? wp_kses_post( wp_unslash( $_POST[ 'sg_' . $key ] ) ) : '' );
		}

		$this->save_one( $post_id, 'featured', ! empty( $_POST['sg_featured'] ) ? '1' : '' );

		// Videos.
		$videos = [];
		if ( isset( $_POST['sg_videos'] ) && is_array( $_POST['sg_videos'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value sanitized below.
			foreach ( wp_unslash( $_POST['sg_videos'] ) as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$url = isset( $row['url'] ) ? esc_url_raw( $row['url'] ) : '';
				if ( '' === $url ) {
					continue;
				}
				$videos[] = [
					'url'   => $url,
					'title' => isset( $row['title'] ) ? sanitize_text_field( $row['title'] ) : '',
				];
			}
		}
		$this->save_one( $post_id, 'videos', $videos );

		// Metrics.
		$metrics = [];
		if ( isset( $_POST['sg_metrics'] ) && is_array( $_POST['sg_metrics'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value sanitized below.
			foreach ( wp_unslash( $_POST['sg_metrics'] ) as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$value = isset( $row['value'] ) ? sanitize_text_field( $row['value'] ) : '';
				$label = isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '';
				if ( '' === $value && '' === $label ) {
					continue;
				}
				$metrics[] = [
					'value' => $value,
					'label' => $label,
				];
			}
		}
		$this->save_one( $post_id, 'metrics', $metrics );

		// Gallery (comma-separated attachment IDs, order preserved).
		$gallery = [];
		if ( ! empty( $_POST['sg_gallery'] ) ) {
			$raw = sanitize_text_field( wp_unslash( $_POST['sg_gallery'] ) );
			foreach ( explode( ',', $raw ) as $att_id ) {
				$att_id = absint( $att_id );
				if ( $att_id && 'attachment' === get_post_type( $att_id ) ) {
					$gallery[] = $att_id;
				}
			}
		}
		$this->save_one( $post_id, 'gallery', $gallery );
	}

	private function save_one( int $post_id, string $key, $value ): void {
		if ( '' === $value || array() === $value ) {
			delete_post_meta( $post_id, '_sg_' . $key );
		} else {
			update_post_meta( $post_id, '_sg_' . $key, $value );
		}
	}

	/* =====================================================================
	 * Querying + shared rendering
	 * ================================================================== */

	private static function truthy( $v, bool $default = true ): bool {
		if ( is_bool( $v ) ) {
			return $v;
		}
		if ( null === $v || '' === $v ) {
			return $default;
		}
		return in_array( strtolower( (string) $v ), [ 'yes', 'true', '1', 'on' ], true );
	}

	private static function arrow_svg(): string {
		return '<svg class="sg-pf__arrow" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false"><path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	}

	/**
	 * @param array $a limit, service (csv or array of slugs), featured, orderby, order, exclude
	 */
	public static function query_projects( array $a ): \WP_Query {
		$limit   = isset( $a['limit'] ) ? (int) $a['limit'] : 6;
		$orderby = isset( $a['orderby'] ) ? (string) $a['orderby'] : 'menu_order';
		$order   = ( isset( $a['order'] ) && 'DESC' === strtoupper( (string) $a['order'] ) ) ? 'DESC' : 'ASC';

		$args = [
			'post_type'           => self::POST_TYPE,
			'post_status'         => 'publish',
			'posts_per_page'      => ( 0 === $limit ) ? -1 : $limit,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		];

		switch ( $orderby ) {
			case 'date':
				$args['orderby'] = 'date';
				$args['order']   = $order;
				break;
			case 'title':
				$args['orderby'] = 'title';
				$args['order']   = $order;
				break;
			case 'rand':
				$args['orderby'] = 'rand';
				break;
			default:
				$args['orderby'] = [
					'menu_order' => $order,
					'date'       => 'DESC',
				];
		}

		$services = $a['service'] ?? [];
		if ( is_string( $services ) ) {
			$services = array_filter( array_map( 'trim', explode( ',', $services ) ) );
		}
		if ( ! empty( $services ) ) {
			$args['tax_query'] = [
				[
					'taxonomy' => self::TAXONOMY,
					'field'    => 'slug',
					'terms'    => array_map( 'sanitize_title', (array) $services ),
				],
			];
		}

		if ( self::truthy( $a['featured'] ?? '', false ) ) {
			$args['meta_query'] = [
				[
					'key'   => '_sg_featured',
					'value' => '1',
				],
			];
		}

		if ( ! empty( $a['exclude'] ) ) {
			$args['post__not_in'] = array_map( 'absint', (array) $a['exclude'] );
		}

		return new \WP_Query( $args );
	}

	private static function clean_ratio( $ratio ): string {
		$ratio = trim( (string) $ratio );
		if ( preg_match( '/^(\d+(?:\.\d+)?)\s*[\/:]\s*(\d+(?:\.\d+)?)$/', $ratio, $m ) ) {
			return $m[1] . ' / ' . $m[2];
		}
		return '';
	}

	/**
	 * The card grid. Used by the shortcode, the Elementor widget and the
	 * "More projects" block. Returns '' when empty and empty_text is ''.
	 */
	public static function render_grid( array $a = [] ): string {
		$a = array_merge(
			[
				'limit'         => 6,
				'service'       => '',
				'featured'      => 'no',
				'orderby'       => 'menu_order',
				'order'         => 'ASC',
				'exclude'       => 0,
				'columns'       => 2,
				'button_text'   => esc_html__( 'View Project', 'sweetgrid' ),
				'show_category' => 'yes',
				'show_desc'     => 'yes',
				'desc_words'    => 30,
				'arrow'         => 'yes',
				'filter'        => 'no',
				'all_label'     => esc_html__( 'All', 'sweetgrid' ),
				'ratio'         => '',
				'class'         => '',
				'empty_text'    => esc_html__( 'Projects will appear here soon.', 'sweetgrid' ),
			],
			$a
		);

		$q = self::query_projects( $a );

		if ( ! $q->have_posts() ) {
			wp_reset_postdata();
			if ( '' === (string) $a['empty_text'] ) {
				return '';
			}
			self::enqueue_front_assets();
			return '<div class="sg-pf"><p class="sg-pf__empty">' . esc_html( $a['empty_text'] ) . '</p></div>';
		}

		self::enqueue_front_assets();

		$show_cat   = self::truthy( $a['show_category'] );
		$show_desc  = self::truthy( $a['show_desc'] );
		$show_arrow = self::truthy( $a['arrow'] );
		$words      = max( 0, (int) $a['desc_words'] );
		$cols       = min( 4, max( 1, (int) $a['columns'] ) );
		$ratio      = self::clean_ratio( $a['ratio'] );

		$style = '--sg-cols-d:' . $cols . ';';
		if ( '' !== $ratio ) {
			$style .= '--sg-ratio:' . $ratio . ';';
		}

		$cards    = '';
		$filters  = []; // slug => label.
		$btn_text = (string) $a['button_text'];

		while ( $q->have_posts() ) {
			$q->the_post();
			$pid   = get_the_ID();
			$terms = get_the_terms( $pid, self::TAXONOMY );
			$slugs = [];
			$names = [];
			if ( is_array( $terms ) ) {
				foreach ( $terms as $t ) {
					$slugs[]               = $t->slug;
					$names[]               = self::service_label( $t );
					$filters[ $t->slug ]   = self::service_label( $t );
				}
			}

			$link = (string) self::meta( $pid, 'card_link' );
			if ( '' === $link ) {
				$link = get_permalink( $pid );
			}

			$desc = (string) self::meta( $pid, 'short_desc' );
			if ( '' === $desc ) {
				$desc = wp_strip_all_tags( strip_shortcodes( self::overview_raw( $pid ) ) );
			}
			if ( $words > 0 ) {
				$desc = wp_trim_words( $desc, $words, '…' );
			}

			$thumb_id = get_post_thumbnail_id( $pid );
			if ( $thumb_id ) {
				$alt   = trim( wp_strip_all_tags( (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) ) );
				$media = '<div class="sg-pf__media">' . wp_get_attachment_image(
					$thumb_id,
					'large',
					false,
					[
						'class'    => 'sg-pf__img',
						'loading'  => 'lazy',
						'decoding' => 'async',
						'alt'      => $alt,
					]
				) . '</div>';
			} else {
				$media = '<div class="sg-pf__media sg-pf__media--empty" aria-hidden="true"></div>';
			}

			$card  = '<article class="sg-pf__card" data-services="' . esc_attr( implode( ' ', $slugs ) ) . '">';
			$card .= $media;
			$card .= '<div class="sg-pf__body">';
			if ( $show_cat && ! empty( $names ) ) {
				$card .= '<p class="sg-pf__cat">' . esc_html( implode( ' · ', $names ) ) . '</p>';
			}
			$card .= '<h3 class="sg-pf__title">' . esc_html( get_the_title( $pid ) ) . '</h3>';
			if ( $show_desc && '' !== $desc ) {
				$card .= '<p class="sg-pf__desc">' . esc_html( $desc ) . '</p>';
			}
			if ( '' !== $btn_text ) {
				$card .= '<a class="sg-pf__btn" href="' . esc_url( $link ) . '">' . esc_html( $btn_text );
				$card .= '<span class="sg-sr-only">: ' . esc_html( get_the_title( $pid ) ) . '</span>';
				if ( $show_arrow ) {
					$card .= self::arrow_svg();
				}
				$card .= '</a>';
			}
			$card .= '</div></article>';

			$cards .= $card;
		}
		wp_reset_postdata();

		$tabs = '';
		if ( self::truthy( $a['filter'], false ) && count( $filters ) > 1 ) {
			$tabs  = '<div class="sg-pf__filters" role="group" aria-label="' . esc_attr__( 'Filter projects by service', 'sweetgrid' ) . '">';
			$tabs .= '<button type="button" class="sg-pf__tab is-active" data-filter="*" aria-pressed="true">' . esc_html( $a['all_label'] ) . '</button>';
			foreach ( $filters as $slug => $label ) {
				$tabs .= '<button type="button" class="sg-pf__tab" data-filter="' . esc_attr( $slug ) . '" aria-pressed="false">' . esc_html( $label ) . '</button>';
			}
			$tabs .= '</div>';
		}

		$extra = '';
		if ( '' !== (string) $a['class'] ) {
			$extra = ' ' . esc_attr( implode( ' ', array_map( 'sanitize_html_class', explode( ' ', (string) $a['class'] ) ) ) );
		}

		return '<div class="sg-pf' . $extra . '" style="' . esc_attr( $style ) . '">' . $tabs . '<div class="sg-pf__grid">' . $cards . '</div></div>';
	}

	public function shortcode( $atts ): string {
		$atts = shortcode_atts(
			[
				'limit'            => 6,
				'service'          => '',
				'featured'         => 'no',
				'orderby'          => 'menu_order',
				'order'            => 'ASC',
				'columns'          => 2,
				'button_text'      => esc_html__( 'View Project', 'sweetgrid' ),
				'show_category'    => 'yes',
				'show_description' => 'yes',
				'desc_words'       => 30,
				'arrow'            => 'yes',
				'filter'           => 'no',
				'all_label'        => esc_html__( 'All', 'sweetgrid' ),
				'ratio'            => '',
				'class'            => '',
			],
			$atts,
			'sweetgrid_portfolio'
		);

		$atts['show_desc'] = $atts['show_description'];
		unset( $atts['show_description'] );

		return self::render_grid( $atts );
	}

	/* =====================================================================
	 * Single project page
	 * ================================================================== */

	/**
	 * The project description. It lives in its own field (so it survives when a
	 * project is designed with Elementor); older projects fall back to the main
	 * editor text.
	 */
	public static function overview_raw( int $post_id ): string {
		$m = (string) self::meta( $post_id, 'overview' );
		if ( '' !== trim( $m ) ) {
			return $m;
		}
		return self::is_built_with_elementor( $post_id ) ? '' : (string) get_post_field( 'post_content', $post_id );
	}

	public static function overview_html( int $post_id ): string {
		$raw = self::overview_raw( $post_id );
		if ( '' === trim( $raw ) ) {
			return '';
		}
		$prev            = self::$rendering;
		self::$rendering = true;
		$html            = (string) apply_filters( 'the_content', $raw ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		self::$rendering = $prev;
		return $html;
	}

	/** Keep the main post text in step with the description field (search, feeds), unless Elementor owns the post. */
	public function mirror_description( $data, $postarr ) {
		if ( ( $data['post_type'] ?? '' ) !== self::POST_TYPE || ! isset( $_POST['sg_overview'], $_POST['sg_pf_nonce'] ) ) {
			return $data;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sg_pf_nonce'] ) ), self::NONCE ) || ! current_user_can( 'edit_posts' ) ) {
			return $data;
		}
		$id = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
		if ( $id && self::is_built_with_elementor( $id ) ) {
			return $data;
		}
		$data['post_content'] = wp_slash( wp_kses_post( wp_unslash( $_POST['sg_overview'] ) ) );
		return $data;
	}

	/** One description box (in Project details). The big main editor is hidden so there is a single place to write. */
	public function hide_main_editor(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && self::POST_TYPE === $screen->post_type && 'post' === $screen->base ) {
			echo '<style>#postdivrich{display:none!important}</style>';
		}
	}

	/** New projects get the starter Elementor design so they can be edited with Elementor straight away. */
	public function maybe_apply_design( int $post_id, \WP_Post $post ): void {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( in_array( $post->post_status, [ 'auto-draft', 'trash', 'inherit' ], true ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_REQUEST['action'] ) && 'elementor_ajax' === $_REQUEST['action'] ) {
			return;
		}
		if ( get_post_meta( $post_id, '_sgpf_designed', true ) ) {
			return;
		}
		// Projects that existed before the designs arrived are left as they are (use Portfolio > Page setup to give them the design).
		$epoch   = (int) get_option( 'sweetgrid_pf_design_epoch', 0 );
		$created = (int) get_post_timestamp( $post, 'date' );
		if ( $epoch && $created && $created < $epoch - 60 ) {
			return;
		}
		$s = self::get_settings();
		if ( empty( $s['auto_design'] ) || ! apply_filters( 'sweetgrid_portfolio_auto_design', true, $post_id ) || ! class_exists( '\CEW\Portfolio_Setup' ) ) {
			return;
		}
		if ( Elementor_Tools::is_designed( $post_id ) ) {
			update_post_meta( $post_id, '_sgpf_designed', 1 );
			return;
		}
		Portfolio_Setup::apply_project_design( $post_id );
	}

	/** The selected Portfolio page is never empty: if it is a normal (non-Elementor) page it gets the project grid. */
	public function inject_grid( $content ) {
		if ( self::$rendering || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$pid = (int) self::get_settings()['page_id'];
		if ( ! $pid || ! is_page( $pid ) || self::is_built_with_elementor( $pid ) || false !== strpos( (string) $content, 'sg-pf' ) ) {
			return $content;
		}
		return $content . self::render_grid(
			[
				'limit'  => -1,
				'filter' => 'yes',
			]
		);
	}

	public static function is_built_with_elementor( int $post_id ): bool {
		if ( 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true ) ) {
			return true;
		}
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance->documents ) ) {
			return false;
		}
		try {
			$doc = \Elementor\Plugin::$instance->documents->get( $post_id );
			return $doc && $doc->is_built_with_elementor();
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	public function filter_content( $content ) {
		if ( self::$rendering ) {
			return $content;
		}
		if ( ! is_singular( self::POST_TYPE ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$settings = self::get_settings();
		if ( empty( $settings['auto_layout'] ) ) {
			return $content;
		}
		$id = (int) get_the_ID();
		if ( self::is_built_with_elementor( $id ) ) {
			return $content;
		}

		return self::render_single(
			$id,
			[
				'show_header'  => false,
				'show_related' => ! empty( $settings['related'] ),
			]
		);
	}

	/**
	 * Embed for a video row: self-hosted file, or YouTube/Vimeo/etc. via oEmbed.
	 */
	private static function video_html( string $url, string $caption ): string {
		$path = (string) strtok( $url, '?' );
		$ext  = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );

		if ( in_array( $ext, [ 'mp4', 'webm', 'ogv', 'm4v' ], true ) ) {
			$inner = '<video controls preload="metadata" playsinline src="' . esc_url( $url ) . '"></video>';
		} else {
			$embed = wp_oembed_get( $url, [ 'width' => 1200 ] );
			if ( ! $embed ) {
				return '';
			}
			$inner = $embed;
		}

		$html  = '<figure class="sg-proj__videoitem"><div class="sg-proj__video">' . $inner . '</div>';
		if ( '' !== $caption ) {
			$html .= '<figcaption>' . esc_html( $caption ) . '</figcaption>';
		}
		return $html . '</figure>';
	}

	/**
	 * Full project page markup.
	 *
	 * @param int   $post_id Project ID.
	 * @param array $o       content (overview HTML; null = fetch), show_header, show_video,
	 *                       show_overview, show_facts, show_features, show_case, show_gallery,
	 *                       show_testimonial, show_related, show_back.
	 */
	public static function render_single( int $post_id, array $o = [] ): string {
		if ( self::POST_TYPE !== get_post_type( $post_id ) ) {
			return '';
		}

		$o = array_merge(
			[
				'content'          => null,
				'show_header'      => true,
				'show_video'       => 'yes',
				'show_overview'    => 'yes',
				'show_facts'       => 'yes',
				'show_features'    => 'yes',
				'show_case'        => 'yes',
				'show_gallery'     => 'yes',
				'show_testimonial' => 'yes',
				'show_related'     => false,
				'show_back'        => 'yes',
			],
			$o
		);

		self::enqueue_front_assets();
		self::$rendering = true;

		$post = get_post( $post_id );

		// Overview text.
		$overview = '';
		if ( self::truthy( $o['show_overview'] ) ) {
			if ( null !== $o['content'] ) {
				$overview = (string) $o['content'];
			} else {
				$overview = self::overview_html( $post_id );
			}
		}

		$short = (string) self::meta( $post_id, 'short_desc' );
		$terms = get_the_terms( $post_id, self::TAXONOMY );
		$terms = is_array( $terms ) ? $terms : [];

		// ---- Main column pieces -------------------------------------
		$main = '';

		if ( self::truthy( $o['show_video'] ) ) {
			$videos = self::meta( $post_id, 'videos', [] );
			if ( is_array( $videos ) ) {
				foreach ( $videos as $v ) {
					if ( empty( $v['url'] ) ) {
						continue;
					}
					$main .= self::video_html( (string) $v['url'], isset( $v['title'] ) ? (string) $v['title'] : '' );
				}
			}
		}

		if ( '' !== trim( $overview ) ) {
			$main .= '<div class="sg-proj__prose">' . $overview . '</div>';
		}

		if ( self::truthy( $o['show_features'] ) ) {
			$features = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) self::meta( $post_id, 'features' ) ) ) );
			if ( ! empty( $features ) ) {
				$main .= '<section class="sg-proj__section"><h2 class="sg-proj__h">' . esc_html__( 'Key features', 'sweetgrid' ) . '</h2><ul class="sg-proj__list">';
				foreach ( $features as $f ) {
					$main .= '<li>' . esc_html( $f ) . '</li>';
				}
				$main .= '</ul></section>';
			}
		}

		if ( self::truthy( $o['show_case'] ) ) {
			$blocks = [
				'challenge' => esc_html__( 'The challenge', 'sweetgrid' ),
				'solution'  => esc_html__( 'Our solution', 'sweetgrid' ),
				'results'   => esc_html__( 'The results', 'sweetgrid' ),
			];
			foreach ( $blocks as $key => $heading ) {
				$text = (string) self::meta( $post_id, $key );
				if ( '' === trim( $text ) ) {
					continue;
				}
				$main .= '<section class="sg-proj__section"><h2 class="sg-proj__h">' . esc_html( $heading ) . '</h2><div class="sg-proj__prose">' . wpautop( wp_kses_post( $text ) ) . '</div>';
				if ( 'results' === $key ) {
					$main .= self::metrics_html( $post_id );
				}
				$main .= '</section>';
			}
			// Metrics with no "results" text still deserve to show.
			if ( '' === trim( (string) self::meta( $post_id, 'results' ) ) ) {
				$m = self::metrics_html( $post_id );
				if ( '' !== $m ) {
					$main .= '<section class="sg-proj__section">' . $m . '</section>';
				}
			}
		}

		if ( self::truthy( $o['show_gallery'] ) ) {
			$gallery = self::meta( $post_id, 'gallery', [] );
			$items   = '';
			if ( is_array( $gallery ) ) {
				foreach ( $gallery as $att_id ) {
					$full = wp_get_attachment_image_url( (int) $att_id, 'full' );
					if ( ! $full ) {
						continue;
					}
					$cap   = wp_get_attachment_caption( (int) $att_id );
					$alt   = trim( wp_strip_all_tags( (string) get_post_meta( (int) $att_id, '_wp_attachment_image_alt', true ) ) );
					$img   = wp_get_attachment_image(
						(int) $att_id,
						'large',
						false,
						[
							'loading'  => 'lazy',
							'decoding' => 'async',
							'alt'      => $alt,
						]
					);
					$label = '' !== $alt ? $alt : esc_html__( 'View image full size', 'sweetgrid' );
					$items .= '<li><a class="sg-proj__shot" href="' . esc_url( $full ) . '" data-caption="' . esc_attr( (string) $cap ) . '" aria-label="' . esc_attr( $label ) . '">' . $img . '</a></li>';
				}
			}
			if ( '' !== $items ) {
				$main .= '<section class="sg-proj__section"><h2 class="sg-proj__h">' . esc_html__( 'Project gallery', 'sweetgrid' ) . '</h2><ul class="sg-proj__gallery">' . $items . '</ul></section>';
			}
		}

		if ( self::truthy( $o['show_testimonial'] ) ) {
			$quote = (string) self::meta( $post_id, 'quote' );
			if ( '' !== trim( $quote ) ) {
				$who  = trim( (string) self::meta( $post_id, 'quote_name' ) );
				$role = trim( (string) self::meta( $post_id, 'quote_role' ) );
				$main .= '<section class="sg-proj__section"><figure class="sg-proj__quote"><blockquote>' . wpautop( wp_kses_post( $quote ) ) . '</blockquote>';
				if ( '' !== $who || '' !== $role ) {
					$main .= '<figcaption>';
					if ( '' !== $who ) {
						$main .= '<strong>' . esc_html( $who ) . '</strong>';
					}
					if ( '' !== $role ) {
						$main .= ' <span>' . esc_html( $role ) . '</span>';
					}
					$main .= '</figcaption>';
				}
				$main .= '</figure></section>';
			}
		}

		// ---- Aside (facts) ------------------------------------------
		$aside = '';
		if ( self::truthy( $o['show_facts'] ) ) {
			$rows = [];
			if ( ! empty( $terms ) ) {
				$names = [];
				foreach ( $terms as $t ) {
					$names[] = $t->name;
				}
				$rows[ esc_html__( 'Service', 'sweetgrid' ) ] = implode( ', ', $names );
			}
			$map = [
				'client'   => esc_html__( 'Client', 'sweetgrid' ),
				'industry' => esc_html__( 'Industry', 'sweetgrid' ),
				'location' => esc_html__( 'Location', 'sweetgrid' ),
				'year'     => esc_html__( 'Year', 'sweetgrid' ),
				'duration' => esc_html__( 'Duration', 'sweetgrid' ),
				'role'     => esc_html__( 'Our role', 'sweetgrid' ),
			];
			foreach ( $map as $key => $label ) {
				$val = trim( (string) self::meta( $post_id, $key ) );
				if ( '' !== $val ) {
					$rows[ $label ] = $val;
				}
			}

			if ( ! empty( $rows ) ) {
				$aside .= '<h2 class="sg-proj__h sg-proj__h--aside">' . esc_html__( 'Project details', 'sweetgrid' ) . '</h2><dl class="sg-proj__facts">';
				foreach ( $rows as $label => $val ) {
					$aside .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $val ) . '</dd></div>';
				}
				$aside .= '</dl>';
			}

			$tools = array_filter( array_map( 'trim', explode( ',', (string) self::meta( $post_id, 'tools' ) ) ) );
			if ( ! empty( $tools ) ) {
				$aside .= '<h2 class="sg-proj__h sg-proj__h--aside">' . esc_html__( 'Tools and technologies', 'sweetgrid' ) . '</h2><ul class="sg-proj__chips">';
				foreach ( $tools as $tool ) {
					$aside .= '<li>' . esc_html( $tool ) . '</li>';
				}
				$aside .= '</ul>';
			}

			$live = (string) self::meta( $post_id, 'live_url' );
			if ( '' !== $live ) {
				$label  = trim( (string) self::meta( $post_id, 'live_label' ) );
				$label  = '' !== $label ? $label : esc_html__( 'Visit live site', 'sweetgrid' );
				$aside .= '<a class="sg-proj__btn" href="' . esc_url( $live ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $label ) . self::arrow_svg() . '<span class="sg-sr-only"> ' . esc_html__( '(opens in a new tab)', 'sweetgrid' ) . '</span></a>';
			}
		}

		if ( self::truthy( $o['show_back'] ) ) {
			$settings = self::get_settings();
			$page_id  = (int) $settings['page_id'];
			if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
				$aside .= '<a class="sg-proj__back" href="' . esc_url( get_permalink( $page_id ) ) . '">' . esc_html__( 'Back to portfolio', 'sweetgrid' ) . '</a>';
			}
		}

		// ---- Header (title block) -----------------------------------
		$head = '';
		if ( ! empty( $o['show_header'] ) ) {
			$cats = [];
			foreach ( $terms as $t ) {
				$cats[] = self::service_label( $t );
			}
			$head .= '<header class="sg-proj__head">';
			if ( ! empty( $cats ) ) {
				$head .= '<p class="sg-proj__cats">' . esc_html( implode( ' · ', $cats ) ) . '</p>';
			}
			$head .= '<h1 class="sg-proj__title">' . esc_html( get_the_title( $post_id ) ) . '</h1>';
			if ( '' !== $short ) {
				$head .= '<p class="sg-proj__lead">' . esc_html( $short ) . '</p>';
			}
			$head .= '</header>';
		}

		// ---- Related ------------------------------------------------
		$related = '';
		if ( ! empty( $o['show_related'] ) ) {
			$slugs = [];
			foreach ( $terms as $t ) {
				$slugs[] = $t->slug;
			}
			$grid = self::render_grid(
				[
					'limit'      => 2,
					'service'    => $slugs,
					'exclude'    => [ $post_id ],
					'columns'    => 2,
					'empty_text' => '',
				]
			);
			if ( '' === $grid && ! empty( $slugs ) ) {
				$grid = self::render_grid(
					[
						'limit'      => 2,
						'exclude'    => [ $post_id ],
						'columns'    => 2,
						'empty_text' => '',
					]
				);
			}
			if ( '' !== $grid ) {
				$related = '<section class="sg-proj__related"><h2 class="sg-proj__h">' . esc_html__( 'More projects', 'sweetgrid' ) . '</h2>' . $grid . '</section>';
			}
		}

		self::$rendering = false;

		$layout = '<div class="sg-proj__layout' . ( '' === $aside ? ' sg-proj__layout--solo' : '' ) . '">';
		$layout .= '<div class="sg-proj__main">' . $main . '</div>';
		if ( '' !== $aside ) {
			$layout .= '<aside class="sg-proj__aside">' . $aside . '</aside>';
		}
		$layout .= '</div>';

		return '<div class="sg-proj">' . $head . $layout . $related . '</div>';
	}

	private static function metrics_html( int $post_id ): string {
		$metrics = self::meta( $post_id, 'metrics', [] );
		if ( ! is_array( $metrics ) || empty( $metrics ) ) {
			return '';
		}
		$html = '<ul class="sg-proj__metrics">';
		foreach ( $metrics as $m ) {
			$value = isset( $m['value'] ) ? (string) $m['value'] : '';
			$label = isset( $m['label'] ) ? (string) $m['label'] : '';
			if ( '' === $value && '' === $label ) {
				continue;
			}
			$html .= '<li><span class="sg-proj__metric-value">' . esc_html( $value ) . '</span><span class="sg-proj__metric-label">' . esc_html( $label ) . '</span></li>';
		}
		return $html . '</ul>';
	}
}
