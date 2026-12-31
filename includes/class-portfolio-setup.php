<?php
namespace CEW;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Portfolio > Page setup.
 *
 * 1. The Portfolio page: an ordinary page built with Elementor (hero, a
 *    filterable grid of all your projects, a call to action). Create it from
 *    the starter design, or put the design on a page you already have. Edit,
 *    restyle or delete anything on it in Elementor afterwards.
 * 2. Project pages: every project can be edited with Elementor. New projects
 *    get the starter project design automatically (a switch controls this);
 *    existing projects can be given it in one click. Each project keeps its
 *    own design, so editing one project never changes another.
 * 3. The web address: projects open under the Portfolio page, e.g.
 *    yoursite.com/portfolio/my-project/.
 *
 * The designs ship as standard Elementor template files in
 * assets/templates/ (portfolio-page.json, project-page.json). Applying a design
 * first backs up what was there, and the Portfolio page can be restored.
 */
final class Portfolio_Setup {

	const SLUG          = 'sweetgrid-portfolio-page';
	const PAGE_TEMPLATE = 'assets/templates/portfolio-page.json';
	const PROJ_TEMPLATE = 'assets/templates/project-page.json';
	const PAGE_BACKUP   = '_sgpf_page_backup';
	const PROJ_BACKUP   = '_sgpf_backup';

	private static ?Portfolio_Setup $instance = null;

	public static function instance(): Portfolio_Setup {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', [ $this, 'menu' ], 9 );
		add_action( 'admin_enqueue_scripts', [ $this, 'assets' ] );
		add_action( 'admin_notices', [ $this, 'notices' ] );
		foreach ( [ 'create', 'use', 'apply', 'restore', 'auto', 'projects', 'flush' ] as $a ) {
			add_action( 'admin_post_sweetgrid_pf_setup_' . $a, [ $this, 'handle_' . $a ] );
		}
	}

	public function menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . Portfolio::POST_TYPE,
			esc_html__( 'Portfolio page setup', 'sweetgrid' ),
			esc_html__( 'Page setup', 'sweetgrid' ),
			'manage_options',
			self::SLUG,
			[ $this, 'render' ]
		);
	}

	public function assets( string $hook ): void {
		if ( false !== strpos( $hook, self::SLUG ) ) {
			wp_enqueue_style( 'sweetgrid-packages-admin', CEW_PLUGIN_URL . 'assets/css/packages-admin.css', [], CEW_VERSION );
		}
	}

	/* =====================================================================
	 * State
	 * ================================================================== */

	private static function url( array $extra = [] ): string {
		return add_query_arg(
			array_merge( [ 'post_type' => Portfolio::POST_TYPE, 'page' => self::SLUG ], $extra ),
			admin_url( 'edit.php' )
		);
	}

	public static function page_id(): int {
		$id = (int) Portfolio::get_settings()['page_id'];
		if ( ! $id ) {
			return 0;
		}
		$status = get_post_status( $id );
		return ( $status && 'trash' !== $status && 'page' === get_post_type( $id ) ) ? $id : 0;
	}

	private static function set_option( string $key, $value ): void {
		$saved = get_option( Portfolio::OPTION, [] );
		$saved = is_array( $saved ) ? $saved : [];
		$saved[ $key ] = $value;
		update_option( Portfolio::OPTION, $saved );
	}

	/** @return int[] */
	private static function project_ids(): array {
		return array_map(
			'intval',
			get_posts(
				[
					'post_type'      => Portfolio::POST_TYPE,
					'post_status'    => [ 'publish', 'draft', 'pending', 'private', 'future' ],
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'orderby'        => 'ID',
					'order'          => 'ASC',
					'no_found_rows'  => true,
				]
			)
		);
	}

	/** Placeholder links used in the templates, and where they go. */
	public static function link_map(): array {
		$map = [];
		$pf  = self::page_id();
		if ( $pf ) {
			$map['#sg-portfolio'] = (string) get_permalink( $pf );
		}
		if ( class_exists( '\CEW\Packages' ) ) {
			$contact = (int) Packages::get_settings()['contact_page_id'];
			if ( $contact && 'publish' === get_post_status( $contact ) ) {
				foreach ( [ '#sg-contact', '#sg-quote', '#sg-consult' ] as $t ) {
					$map[ $t ] = (string) get_permalink( $contact );
				}
			}
			if ( class_exists( '\CEW\Packages_Setup' ) ) {
				$pk = Packages_Setup::page_id();
				if ( $pk ) {
					$map['#sg-packages'] = (string) get_permalink( $pk );
				}
			}
		}
		return $map;
	}

	/* =====================================================================
	 * Applying designs
	 * ================================================================== */

	/** @return true|\WP_Error */
	public static function apply_page_design( int $page_id ) {
		if ( 'page' !== get_post_type( $page_id ) ) {
			return new \WP_Error( 'sg_not_page', 'That is not a page.' );
		}
		return Elementor_Tools::apply( $page_id, self::PAGE_TEMPLATE, self::link_map(), self::PAGE_BACKUP );
	}

	/** @return true|\WP_Error */
	public static function apply_project_design( int $project_id ) {
		if ( Portfolio::POST_TYPE !== get_post_type( $project_id ) ) {
			return new \WP_Error( 'sg_not_project', 'That is not a project.' );
		}

		// Elementor takes over a post's main text, so keep the description in its own field first.
		if ( '' === trim( (string) Portfolio::meta( $project_id, 'overview' ) ) && ! Elementor_Tools::is_designed( $project_id ) ) {
			$text = (string) get_post_field( 'post_content', $project_id );
			if ( '' !== trim( $text ) ) {
				update_post_meta( $project_id, '_sg_overview', wp_kses_post( $text ) );
			}
		}

		$done = Elementor_Tools::apply( $project_id, self::PROJ_TEMPLATE, self::link_map(), self::PROJ_BACKUP );
		if ( true === $done ) {
			update_post_meta( $project_id, '_sgpf_designed', 1 );
		}
		return $done;
	}

	/**
	 * @param string $mode "missing" (projects without an Elementor design) or "all".
	 * @return int How many projects were given the design.
	 */
	public static function apply_to_projects( string $mode ): int {
		$n = 0;
		foreach ( self::project_ids() as $id ) {
			if ( 'missing' === $mode && Elementor_Tools::is_designed( $id ) ) {
				continue;
			}
			if ( true === self::apply_project_design( $id ) ) {
				$n++;
			}
		}
		return $n;
	}

	/* =====================================================================
	 * Handlers
	 * ================================================================== */

	private function guard( string $nonce ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'sweetgrid' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( $nonce );
	}

	private function back( string $code, array $extra = [] ): void {
		wp_safe_redirect( self::url( array_merge( [ 'sgpf_setup' => $code ], $extra ) ) );
		exit;
	}

	public function handle_create(): void {
		$this->guard( 'sgpf_setup_create' );
		$id = wp_insert_post(
			[
				'post_type'   => 'page',
				'post_status' => 'draft',
				'post_title'  => __( 'Portfolio', 'sweetgrid' ),
				'post_name'   => 'portfolio',
				'post_author' => get_current_user_id(),
			],
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			$this->back( 'error' );
		}
		self::set_option( 'page_id', (int) $id );
		if ( is_wp_error( self::apply_page_design( (int) $id ) ) ) {
			$this->back( 'error' );
		}
		$this->back( 'created' );
	}

	public function handle_use(): void {
		$this->guard( 'sgpf_setup_use' );
		$id = isset( $_POST['page_id'] ) ? absint( $_POST['page_id'] ) : 0;
		if ( ! $id || 'page' !== get_post_type( $id ) ) {
			$this->back( 'error' );
		}
		self::set_option( 'page_id', $id );
		if ( ! empty( $_POST['replace'] ) ) {
			if ( is_wp_error( self::apply_page_design( $id ) ) ) {
				$this->back( 'error' );
			}
			$this->back( 'applied' );
		}
		$this->back( 'used' );
	}

	public function handle_apply(): void {
		$this->guard( 'sgpf_setup_apply' );
		$id = self::page_id();
		if ( ! $id || is_wp_error( self::apply_page_design( $id ) ) ) {
			$this->back( 'error' );
		}
		$this->back( 'applied' );
	}

	public function handle_restore(): void {
		$this->guard( 'sgpf_setup_restore' );
		$id = self::page_id();
		if ( ! $id || is_wp_error( Elementor_Tools::restore( $id, self::PAGE_BACKUP ) ) ) {
			$this->back( 'error' );
		}
		$this->back( 'restored' );
	}

	public function handle_auto(): void {
		$this->guard( 'sgpf_setup_auto' );
		self::set_option( 'auto_design', empty( $_POST['auto_design'] ) ? 0 : 1 );
		$this->back( 'saved' );
	}

	public function handle_projects(): void {
		$this->guard( 'sgpf_setup_projects' );
		$mode = ( isset( $_POST['mode'] ) && 'all' === $_POST['mode'] ) ? 'all' : 'missing';
		$n    = self::apply_to_projects( $mode );
		$this->back( 'projects', [ 'n' => $n ] );
	}

	public function handle_flush(): void {
		$this->guard( 'sgpf_setup_flush' );
		delete_option( 'sweetgrid_pf_base' ); // Forces a rebuild of the links on the next page load.
		flush_rewrite_rules( false );
		$this->back( 'flushed' );
	}

	public function notices(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['sgpf_setup'] ) && isset( $_GET['page'] ) && self::SLUG === $_GET['page'] ) {
			$code = sanitize_key( wp_unslash( $_GET['sgpf_setup'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$n    = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$msgs = [
				'created'  => [ 'success', __( 'Your Portfolio page has been created as a draft. Open it in Elementor to review it, then publish.', 'sweetgrid' ) ],
				'applied'  => [ 'success', __( 'The starter design is now on your Portfolio page. Your previous design was saved and can be restored below.', 'sweetgrid' ) ],
				'restored' => [ 'success', __( 'Your previous design has been restored.', 'sweetgrid' ) ],
				'used'     => [ 'success', __( 'Done. That page is now your Portfolio page, and your projects open under it.', 'sweetgrid' ) ],
				'saved'    => [ 'success', __( 'Saved.', 'sweetgrid' ) ],
				'flushed'  => [ 'success', __( 'Links refreshed.', 'sweetgrid' ) ],
				'projects' => [ 'success', sprintf( /* translators: %d: number of projects */ _n( 'The project design was applied to %d project.', 'The project design was applied to %d projects.', $n, 'sweetgrid' ), $n ) ],
				'error'    => [ 'error', __( 'That did not work. Please try again.', 'sweetgrid' ) ],
			];
			if ( isset( $msgs[ $code ] ) ) {
				printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $msgs[ $code ][0] ), esc_html( $msgs[ $code ][1] ) );
			}
		}

		// A designed Portfolio page that does not show the projects yet.
		$pid = self::page_id();
		if ( $pid && $screen && ( Portfolio::POST_TYPE === $screen->post_type ) && current_user_can( 'manage_options' )
			&& Elementor_Tools::is_designed( $pid ) && ! Elementor_Tools::contains( $pid, [ 'cew-portfolio-grid', 'sweetgrid_portfolio' ] ) ) {
			printf(
				'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
				esc_html__( 'Your Portfolio page is built with Elementor but does not show your projects yet. Add the "Portfolio Grid" widget to it, or start from the starter design.', 'sweetgrid' ),
				esc_url( self::url() ),
				esc_html__( 'Open Page setup', 'sweetgrid' )
			);
		}
	}

	/* =====================================================================
	 * Screen
	 * ================================================================== */

	private function form_open( string $action, string $nonce ): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		wp_nonce_field( $nonce );
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$pid      = self::page_id();
		$backup   = $pid ? get_post_meta( $pid, self::PAGE_BACKUP, true ) : false;
		$ids      = self::project_ids();
		$designed = 0;
		foreach ( $ids as $id ) {
			if ( Elementor_Tools::is_designed( $id ) ) {
				$designed++;
			}
		}
		$auto = (int) Portfolio::get_settings()['auto_design'];
		?>
		<div class="wrap sgp-setup">
			<h1><?php esc_html_e( 'Portfolio page setup', 'sweetgrid' ); ?></h1>
			<p class="description" style="max-width:46rem"><?php esc_html_e( 'Your Portfolio page shows all your projects, and each project has its own page. Both are built with Elementor, so you can edit, restyle, reorder or delete anything on them.', 'sweetgrid' ); ?></p>

			<h2><?php esc_html_e( '1. Your Portfolio page', 'sweetgrid' ); ?></h2>
			<div class="sgp-card">
			<?php if ( $pid ) : ?>
				<?php
				$status = get_post_status( $pid );
				$labels = [ 'publish' => __( 'Published', 'sweetgrid' ), 'draft' => __( 'Draft', 'sweetgrid' ), 'private' => __( 'Private', 'sweetgrid' ), 'pending' => __( 'Pending review', 'sweetgrid' ) ];
				?>
				<p class="sgp-card__title">
					<strong><?php echo esc_html( get_the_title( $pid ) ); ?></strong>
					<span class="sgr-pill sgr-pill--<?php echo 'publish' === $status ? 'won' : 'contacted'; ?>"><?php echo esc_html( $labels[ $status ] ?? $status ); ?></span>
				</p>
				<?php if ( 'publish' !== $status ) : ?>
					<p class="description"><?php esc_html_e( 'This page is not published yet, so project links will use the "project" address until you publish it.', 'sweetgrid' ); ?></p>
				<?php endif; ?>
				<p class="sgr-actions">
					<a class="button button-primary" href="<?php echo esc_url( Elementor_Tools::edit_url( $pid ) ); ?>"><?php esc_html_e( 'Edit with Elementor', 'sweetgrid' ); ?></a>
					<a class="button" href="<?php echo esc_url( (string) get_edit_post_link( $pid, 'raw' ) ); ?>"><?php esc_html_e( 'Edit in WordPress', 'sweetgrid' ); ?></a>
					<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=page&s=' . rawurlencode( get_the_title( $pid ) ) ) ); ?>"><?php esc_html_e( 'Quick Edit (in Pages list)', 'sweetgrid' ); ?></a>
					<a class="button" href="<?php echo esc_url( 'publish' === $status ? (string) get_permalink( $pid ) : (string) get_preview_post_link( $pid ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( 'publish' === $status ? __( 'View page', 'sweetgrid' ) : __( 'Preview page', 'sweetgrid' ) ); ?></a>
					<?php $trash = get_delete_post_link( $pid ); ?>
					<?php if ( $trash ) : ?>
						<a class="button button-link-delete" href="<?php echo esc_url( $trash ); ?>"><?php esc_html_e( 'Move to Trash', 'sweetgrid' ); ?></a>
					<?php endif; ?>
				</p>
				<?php if ( Elementor_Tools::is_designed( $pid ) && ! Elementor_Tools::contains( $pid, [ 'cew-portfolio-grid', 'sweetgrid_portfolio' ] ) ) : ?>
					<p style="color:#8a6d00"><strong><?php esc_html_e( 'Heads up:', 'sweetgrid' ); ?></strong> <?php esc_html_e( 'this page is built with Elementor but does not contain the Portfolio Grid, so it shows no projects. Add the "Portfolio Grid" widget (Sweetgrid category), or apply the starter design below.', 'sweetgrid' ); ?></p>
				<?php endif; ?>
			<?php else : ?>
				<p><?php esc_html_e( 'No Portfolio page chosen yet. Pick one of these:', 'sweetgrid' ); ?></p>
				<?php $this->form_open( 'sweetgrid_pf_setup_create', 'sgpf_setup_create' ); ?>
					<p><strong><?php esc_html_e( 'Create a new page', 'sweetgrid' ); ?></strong><br>
					<span class="description"><?php esc_html_e( 'Makes a draft page called "Portfolio" with the starter design and all your projects.', 'sweetgrid' ); ?></span></p>
					<?php submit_button( esc_html__( 'Create the Portfolio page', 'sweetgrid' ), 'primary', 'submit', false ); ?>
				</form>
				<hr>
				<?php $this->form_open( 'sweetgrid_pf_setup_use', 'sgpf_setup_use' ); ?>
					<p><strong><?php esc_html_e( 'Or use a page you already have', 'sweetgrid' ); ?></strong></p>
					<p>
						<?php
						wp_dropdown_pages(
							[
								'name'              => 'page_id',
								'show_option_none'  => esc_html__( '— Select a page —', 'sweetgrid' ),
								'option_none_value' => '0',
								'post_status'       => 'publish,draft,pending,private',
							]
						);
						?>
					</p>
					<p><label><input type="checkbox" name="replace" value="1" checked> <?php esc_html_e( 'Put the starter design on this page (replaces what it shows now; your current design is backed up and can be restored)', 'sweetgrid' ); ?></label></p>
					<?php submit_button( esc_html__( 'Use this page', 'sweetgrid' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
			</div>

			<?php if ( $pid ) : ?>
				<h2><?php esc_html_e( 'Starter design for the Portfolio page', 'sweetgrid' ); ?></h2>
				<div class="sgp-card">
					<p class="description"><?php esc_html_e( 'Applying the starter design replaces everything on the page. Your current design is saved first.', 'sweetgrid' ); ?></p>
					<p class="sgr-actions">
						<?php $this->form_open( 'sweetgrid_pf_setup_apply', 'sgpf_setup_apply' ); ?>
							<?php submit_button( esc_html__( 'Apply the starter design', 'sweetgrid' ), 'secondary', 'submit', false, [ 'onclick' => "return confirm('" . esc_js( __( 'This replaces the page content with the starter design. Your current design is backed up. Continue?', 'sweetgrid' ) ) . "');" ] ); ?>
						</form>
						<?php if ( is_array( $backup ) ) : ?>
							<?php $this->form_open( 'sweetgrid_pf_setup_restore', 'sgpf_setup_restore' ); ?>
								<?php submit_button( esc_html( sprintf( /* translators: %s: date */ __( 'Restore previous design (saved %s)', 'sweetgrid' ), wp_date( get_option( 'date_format' ), (int) $backup['time'] ) ) ), 'secondary', 'submit', false ); ?>
							</form>
						<?php endif; ?>
						<a class="button" href="<?php echo esc_url( CEW_PLUGIN_URL . self::PAGE_TEMPLATE ); ?>" download><?php esc_html_e( 'Download the page template (.json)', 'sweetgrid' ); ?></a>
					</p>
				</div>
			<?php endif; ?>

			<h2><?php esc_html_e( '2. Project pages', 'sweetgrid' ); ?></h2>
			<div class="sgp-card">
				<p><?php echo esc_html( sprintf( /* translators: 1: designed, 2: total */ __( '%1$d of %2$d projects have an Elementor design.', 'sweetgrid' ), $designed, count( $ids ) ) ); ?>
				<span class="description"><?php esc_html_e( 'Open any project and click "Edit with Elementor" to restyle it. Each project keeps its own design.', 'sweetgrid' ); ?></span></p>

				<?php $this->form_open( 'sweetgrid_pf_setup_auto', 'sgpf_setup_auto' ); ?>
					<p><label>
						<input type="checkbox" name="auto_design" value="1" <?php checked( 1, $auto ); ?>>
						<?php esc_html_e( 'Give every new project the starter design automatically (projects you already have are never changed unless you press a button below)', 'sweetgrid' ); ?>
					</label></p>
					<?php submit_button( esc_html__( 'Save', 'sweetgrid' ), 'secondary', 'submit', false ); ?>
				</form>

				<hr>
				<p class="sgr-actions">
					<?php $this->form_open( 'sweetgrid_pf_setup_projects', 'sgpf_setup_projects' ); ?>
						<input type="hidden" name="mode" value="missing">
						<?php submit_button( esc_html__( 'Give the starter design to projects that do not have one', 'sweetgrid' ), 'primary', 'submit', false ); ?>
					</form>
					<?php $this->form_open( 'sweetgrid_pf_setup_projects', 'sgpf_setup_projects' ); ?>
						<input type="hidden" name="mode" value="all">
						<?php submit_button( esc_html__( 'Reset ALL projects to the starter design', 'sweetgrid' ), 'secondary', 'submit', false, [ 'onclick' => "return confirm('" . esc_js( __( 'This replaces the Elementor design of every project with the starter design (descriptions and project details are kept). Continue?', 'sweetgrid' ) ) . "');" ] ); ?>
					</form>
				</p>
				<p class="description"><?php esc_html_e( 'Descriptions, videos, galleries and all project details are kept: the design shows them, it does not replace them. Projects without an Elementor design still show the built-in layout.', 'sweetgrid' ); ?></p>
			</div>

			<h2><?php esc_html_e( '3. Web addresses', 'sweetgrid' ); ?></h2>
			<div class="sgp-card">
				<p><?php esc_html_e( 'Projects open under your Portfolio page:', 'sweetgrid' ); ?> <code><?php echo esc_html( home_url( '/' . Portfolio::url_base() . '/your-project/' ) ); ?></code></p>
				<p class="description"><?php esc_html_e( 'Links people saved with the older /project/… address are redirected automatically. If a project link ever shows "page not found", press the button below.', 'sweetgrid' ); ?></p>
				<?php $this->form_open( 'sweetgrid_pf_setup_flush', 'sgpf_setup_flush' ); ?>
					<?php submit_button( esc_html__( 'Refresh links', 'sweetgrid' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>
		</div>
		<?php
	}
}
