<?php
namespace CEW;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Packages > Page setup.
 *
 * Manages the main "Packages & Pricing" landing page (hero, one box per
 * package group, call-to-action sections). The page itself is an ordinary
 * WordPress page built with Elementor, so it can be edited, quick-edited,
 * restyled or deleted like any other page.
 *
 * The starter design ships as a standard Elementor template file
 * (assets/templates/packages-page.json). This screen can
 *   - create a new page from it,
 *   - apply it to a page you already have (the previous design is backed up
 *     and can be restored),
 *   - fill in each box's "Learn More" link from the "group page" you choose
 *     for every package group.
 *
 * Nothing here runs on the front end: after the page is created the plugin
 * does not touch it again, so what you edit in Elementor stays yours.
 */
final class Packages_Setup {

	const SLUG     = 'sweetgrid-packages-page';
	const TEMPLATE = 'assets/templates/packages-page.json';

	private static ?Packages_Setup $instance = null;

	public static function instance(): Packages_Setup {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', [ $this, 'menu' ], 9 );
		add_action( 'admin_enqueue_scripts', [ $this, 'assets' ] );
		add_action( 'admin_notices', [ $this, 'notices' ] );
		add_action( 'admin_post_sweetgrid_pkg_setup_create', [ $this, 'handle_create' ] );
		add_action( 'admin_post_sweetgrid_pkg_setup_use', [ $this, 'handle_use' ] );
		add_action( 'admin_post_sweetgrid_pkg_setup_apply', [ $this, 'handle_apply' ] );
		add_action( 'admin_post_sweetgrid_pkg_setup_restore', [ $this, 'handle_restore' ] );
		add_action( 'admin_post_sweetgrid_pkg_setup_groups', [ $this, 'handle_groups' ] );
	}

	public function menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . Packages::POST_TYPE,
			esc_html__( 'Packages page setup', 'sweetgrid' ),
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
	 * Helpers
	 * ================================================================== */

	private static function url( string $action, array $extra = [] ): string {
		return add_query_arg(
			array_merge( [ 'post_type' => Packages::POST_TYPE, 'page' => self::SLUG ], $extra ),
			admin_url( 'edit.php' )
		);
	}

	private function guard( string $nonce_action ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'sweetgrid' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( $nonce_action );
	}

	private function back( string $code, array $extra = [] ): void {
		wp_safe_redirect( self::url( '', array_merge( [ 'sgpk_setup' => $code ], $extra ) ) );
		exit;
	}

	/** The page chosen as the Packages page, or 0 when none / trashed / deleted. */
	public static function page_id(): int {
		$id = (int) Packages::get_settings()['packages_page_id'];
		if ( ! $id ) {
			return 0;
		}
		$status = get_post_status( $id );
		return ( $status && 'trash' !== $status && 'page' === get_post_type( $id ) ) ? $id : 0;
	}

	private static function set_page_id( int $id ): void {
		$saved = get_option( Packages::OPTION, [] );
		$saved = is_array( $saved ) ? $saved : [];
		$saved['packages_page_id'] = $id;
		update_option( Packages::OPTION, $saved );
	}

	public static function elementor_url( int $id ): string {
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->documents ) ) {
			try {
				$doc = \Elementor\Plugin::$instance->documents->get( $id );
				if ( $doc ) {
					return (string) $doc->get_edit_url();
				}
			} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement
			}
		}
		return admin_url( 'post.php?post=' . $id . '&action=elementor' );
	}

	private static function view_url( int $id ): string {
		return 'publish' === get_post_status( $id ) ? (string) get_permalink( $id ) : (string) get_preview_post_link( $id );
	}

	/* =====================================================================
	 * Template
	 * ================================================================== */

	/** @return array|\WP_Error Decoded Elementor template. */
	public static function template() {
		$file = CEW_PLUGIN_DIR . self::TEMPLATE;
		if ( ! is_readable( $file ) ) {
			return new \WP_Error( 'sgpk_no_template', 'The starter design file is missing from the plugin.' );
		}
		$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) || empty( $data['content'] ) ) {
			return new \WP_Error( 'sgpk_bad_template', 'The starter design file could not be read.' );
		}
		return $data;
	}

	/** Placeholder links in the template and what they become. */
	public static function link_map(): array {
		$map = [];
		foreach ( Packages::get_groups() as $term ) {
			$pid = (int) get_term_meta( $term->term_id, 'sgp_page_id', true );
			if ( $pid && in_array( get_post_status( $pid ), [ 'publish', 'draft', 'pending', 'private' ], true ) ) {
				$map[ '#sg-group-' . $term->slug ] = (string) get_permalink( $pid );
			}
		}
		$contact = (int) Packages::get_settings()['contact_page_id'];
		if ( $contact && 'publish' === get_post_status( $contact ) ) {
			$url = (string) get_permalink( $contact );
			foreach ( [ '#sg-contact', '#sg-quote', '#sg-consult' ] as $token ) {
				$map[ $token ] = $url;
			}
		}
		return $map;
	}

	private static function replace_links( $node, array $map ) {
		if ( is_array( $node ) ) {
			foreach ( $node as $k => $v ) {
				$node[ $k ] = self::replace_links( $v, $map );
			}
			return $node;
		}
		return ( is_string( $node ) && isset( $map[ $node ] ) ) ? $map[ $node ] : $node;
	}

	/**
	 * Put the starter design on a page. The page's previous Elementor design
	 * and content are saved first so "Restore previous design" can bring them back.
	 *
	 * @return true|\WP_Error
	 */
	public static function apply_design( int $page_id ) {
		$tpl = self::template();
		if ( is_wp_error( $tpl ) ) {
			return $tpl;
		}
		if ( 'page' !== get_post_type( $page_id ) ) {
			return new \WP_Error( 'sgpk_not_page', 'That is not a page.' );
		}

		$tpl['content'] = self::replace_links( $tpl['content'], self::link_map() );
		$json           = wp_json_encode( $tpl['content'] );
		if ( ! is_string( $json ) ) {
			return new \WP_Error( 'sgpk_json', 'The design could not be prepared.' );
		}

		// Back up what is there now (only the first time, so repeated applies keep the original).
		if ( ! get_post_meta( $page_id, '_sgp_backup', true ) ) {
			update_post_meta(
				$page_id,
				'_sgp_backup',
				[
					'time'     => time(),
					'content'  => (string) get_post_field( 'post_content', $page_id ),
					'data'     => (string) get_post_meta( $page_id, '_elementor_data', true ),
					'mode'     => (string) get_post_meta( $page_id, '_elementor_edit_mode', true ),
					'type'     => (string) get_post_meta( $page_id, '_elementor_template_type', true ),
					'template' => (string) get_post_meta( $page_id, '_wp_page_template', true ),
					'settings' => get_post_meta( $page_id, '_elementor_page_settings', true ),
				]
			);
		}

		update_post_meta( $page_id, '_elementor_data', wp_slash( $json ) );
		update_post_meta( $page_id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $page_id, '_elementor_template_type', 'wp-page' );
		update_post_meta( $page_id, '_elementor_page_settings', isset( $tpl['page_settings'] ) && is_array( $tpl['page_settings'] ) ? $tpl['page_settings'] : [] );
		update_post_meta( $page_id, '_wp_page_template', 'elementor_header_footer' );
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			update_post_meta( $page_id, '_elementor_version', ELEMENTOR_VERSION );
		}
		self::clear_elementor_cache( $page_id );
		return true;
	}

	/** @return true|\WP_Error */
	public static function restore_backup( int $page_id ) {
		$b = get_post_meta( $page_id, '_sgp_backup', true );
		if ( ! is_array( $b ) ) {
			return new \WP_Error( 'sgpk_no_backup', 'There is no earlier design to restore.' );
		}

		$restore = static function ( string $key, $value ) use ( $page_id ): void {
			if ( '' === $value || null === $value || false === $value || array() === $value ) {
				delete_post_meta( $page_id, $key );
			} else {
				update_post_meta( $page_id, $key, is_string( $value ) ? wp_slash( $value ) : $value );
			}
		};
		$restore( '_elementor_data', (string) $b['data'] );
		$restore( '_elementor_edit_mode', (string) $b['mode'] );
		$restore( '_elementor_template_type', (string) $b['type'] );
		$restore( '_wp_page_template', (string) $b['template'] );
		$restore( '_elementor_page_settings', $b['settings'] );
		wp_update_post( [ 'ID' => $page_id, 'post_content' => wp_slash( (string) $b['content'] ) ] );

		delete_post_meta( $page_id, '_sgp_backup' );
		self::clear_elementor_cache( $page_id );
		return true;
	}

	private static function clear_elementor_cache( int $page_id ): void {
		delete_post_meta( $page_id, '_elementor_css' );
		delete_post_meta( $page_id, '_elementor_element_cache' );
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			try {
				\Elementor\Plugin::$instance->files_manager->clear_cache();
			} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement
			}
		}
	}

	/* =====================================================================
	 * Handlers
	 * ================================================================== */

	public function handle_create(): void {
		$this->guard( 'sgpk_setup_create' );

		$id = wp_insert_post(
			[
				'post_type'   => 'page',
				'post_status' => 'draft',
				'post_title'  => __( 'Packages & Pricing', 'sweetgrid' ),
				'post_name'   => 'packages-pricing',
				'post_author' => get_current_user_id(),
			],
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			$this->back( 'error' );
		}
		$done = self::apply_design( (int) $id );
		if ( is_wp_error( $done ) ) {
			$this->back( 'error' );
		}
		self::set_page_id( (int) $id );
		$this->back( 'created' );
	}

	public function handle_use(): void {
		$this->guard( 'sgpk_setup_use' );

		$id = isset( $_POST['page_id'] ) ? absint( $_POST['page_id'] ) : 0;
		if ( ! $id || 'page' !== get_post_type( $id ) ) {
			$this->back( 'error' );
		}
		self::set_page_id( $id );

		if ( ! empty( $_POST['replace'] ) ) {
			if ( is_wp_error( self::apply_design( $id ) ) ) {
				$this->back( 'error' );
			}
			$this->back( 'applied' );
		}
		$this->back( 'used' );
	}

	public function handle_apply(): void {
		$this->guard( 'sgpk_setup_apply' );
		$id = self::page_id();
		if ( ! $id || is_wp_error( self::apply_design( $id ) ) ) {
			$this->back( 'error' );
		}
		$this->back( 'applied' );
	}

	public function handle_restore(): void {
		$this->guard( 'sgpk_setup_restore' );
		$id = self::page_id();
		if ( ! $id || is_wp_error( self::restore_backup( $id ) ) ) {
			$this->back( 'error' );
		}
		$this->back( 'restored' );
	}

	public function handle_groups(): void {
		$this->guard( 'sgpk_setup_groups' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is cast to int below.
		$posted = isset( $_POST['group_page'] ) && is_array( $_POST['group_page'] ) ? wp_unslash( $_POST['group_page'] ) : [];
		foreach ( Packages::get_groups() as $term ) {
			$pid = isset( $posted[ $term->term_id ] ) ? absint( $posted[ $term->term_id ] ) : 0;
			if ( $pid && 'page' === get_post_type( $pid ) ) {
				update_term_meta( $term->term_id, 'sgp_page_id', $pid );
			} else {
				delete_term_meta( $term->term_id, 'sgp_page_id' );
			}
		}
		$this->back( 'groups' );
	}

	public function notices(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['sgpk_setup'] ) || empty( $_GET['page'] ) || self::SLUG !== $_GET['page'] ) {
			return;
		}
		$code = sanitize_key( wp_unslash( $_GET['sgpk_setup'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$msgs = [
			'created'  => [ 'success', __( 'Your Packages page has been created as a draft. Open it in Elementor to review it, then publish.', 'sweetgrid' ) ],
			'applied'  => [ 'success', __( 'The starter design is now on your Packages page. Your previous design was saved, and you can restore it below.', 'sweetgrid' ) ],
			'restored' => [ 'success', __( 'Your previous design has been restored.', 'sweetgrid' ) ],
			'used'     => [ 'success', __( 'Done. That page is now your Packages page.', 'sweetgrid' ) ],
			'groups'   => [ 'success', __( 'Group pages saved. Apply the starter design again (or edit the links in Elementor) to use them in the boxes.', 'sweetgrid' ) ],
			'error'    => [ 'error', __( 'That did not work. Please try again.', 'sweetgrid' ) ],
		];
		if ( isset( $msgs[ $code ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $msgs[ $code ][0] ), esc_html( $msgs[ $code ][1] ) );
		}
	}

	/* =====================================================================
	 * Screen
	 * ================================================================== */

	private function post_form_open( string $action, string $nonce ): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		wp_nonce_field( $nonce );
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$pid    = self::page_id();
		$backup = $pid ? get_post_meta( $pid, '_sgp_backup', true ) : false;
		$groups = Packages::get_groups();
		?>
		<div class="wrap sgp-setup">
			<h1><?php esc_html_e( 'Packages page setup', 'sweetgrid' ); ?></h1>
			<p class="description" style="max-width:46rem"><?php esc_html_e( 'This is your main "Packages & Pricing" page: a hero, one box for each package group linking to that group\'s own page, and call-to-action sections. It is an ordinary page built with Elementor, so you can edit, restyle, reorder or delete anything on it.', 'sweetgrid' ); ?></p>

			<h2><?php esc_html_e( '1. Your Packages page', 'sweetgrid' ); ?></h2>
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
				<p class="description"><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Last edited %s', 'sweetgrid' ), get_the_modified_date( '', $pid ) . ' ' . get_the_modified_time( '', $pid ) ) ); ?></p>
				<p class="sgr-actions">
					<a class="button button-primary" href="<?php echo esc_url( self::elementor_url( $pid ) ); ?>"><?php esc_html_e( 'Edit with Elementor', 'sweetgrid' ); ?></a>
					<a class="button" href="<?php echo esc_url( (string) get_edit_post_link( $pid, 'raw' ) ); ?>"><?php esc_html_e( 'Edit in WordPress', 'sweetgrid' ); ?></a>
					<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=page&s=' . rawurlencode( get_the_title( $pid ) ) ) ); ?>"><?php esc_html_e( 'Quick Edit (in Pages list)', 'sweetgrid' ); ?></a>
					<a class="button" href="<?php echo esc_url( self::view_url( $pid ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( 'publish' === $status ? __( 'View page', 'sweetgrid' ) : __( 'Preview page', 'sweetgrid' ) ); ?></a>
					<?php $trash = get_delete_post_link( $pid ); ?>
					<?php if ( $trash ) : ?>
						<a class="button button-link-delete" href="<?php echo esc_url( $trash ); ?>"><?php esc_html_e( 'Move to Trash', 'sweetgrid' ); ?></a>
					<?php endif; ?>
				</p>
			<?php else : ?>
				<p><?php esc_html_e( 'No Packages page chosen yet. Pick one of these:', 'sweetgrid' ); ?></p>

				<?php $this->post_form_open( 'sweetgrid_pkg_setup_create', 'sgpk_setup_create' ); ?>
					<p><strong><?php esc_html_e( 'Create a new page', 'sweetgrid' ); ?></strong><br>
					<span class="description"><?php esc_html_e( 'Makes a draft page called "Packages & Pricing" with the starter design.', 'sweetgrid' ); ?></span></p>
					<?php submit_button( esc_html__( 'Create the Packages page', 'sweetgrid' ), 'primary', 'submit', false ); ?>
				</form>

				<hr>
				<?php $this->post_form_open( 'sweetgrid_pkg_setup_use', 'sgpk_setup_use' ); ?>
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
					<p><label><input type="checkbox" name="replace" value="1"> <?php esc_html_e( 'Also put the starter design on this page (replaces what it shows now; your current design is backed up and can be restored)', 'sweetgrid' ); ?></label></p>
					<?php submit_button( esc_html__( 'Use this page', 'sweetgrid' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
			</div>

			<?php if ( $pid ) : ?>
				<h2><?php esc_html_e( 'Starter design', 'sweetgrid' ); ?></h2>
				<div class="sgp-card">
					<p class="description"><?php esc_html_e( 'Want to start over? Applying the starter design replaces everything on the page. Your current design is saved first.', 'sweetgrid' ); ?></p>
					<p class="sgr-actions">
						<?php $this->post_form_open( 'sweetgrid_pkg_setup_apply', 'sgpk_setup_apply' ); ?>
							<?php submit_button( esc_html__( 'Apply the starter design again', 'sweetgrid' ), 'secondary', 'submit', false, [ 'onclick' => "return confirm('" . esc_js( __( 'This replaces the page content with the starter design. Your current design is backed up. Continue?', 'sweetgrid' ) ) . "');" ] ); ?>
						</form>
						<?php if ( is_array( $backup ) ) : ?>
							<?php $this->post_form_open( 'sweetgrid_pkg_setup_restore', 'sgpk_setup_restore' ); ?>
								<?php submit_button( esc_html( sprintf( /* translators: %s: date */ __( 'Restore previous design (saved %s)', 'sweetgrid' ), wp_date( get_option( 'date_format' ), (int) $backup['time'] ) ) ), 'secondary', 'submit', false ); ?>
							</form>
						<?php endif; ?>
						<a class="button" href="<?php echo esc_url( CEW_PLUGIN_URL . self::TEMPLATE ); ?>" download><?php esc_html_e( 'Download the template file (.json)', 'sweetgrid' ); ?></a>
					</p>
					<p class="description"><?php esc_html_e( 'The .json file is a normal Elementor template: you can also import it under Elementor → Templates → Import.', 'sweetgrid' ); ?></p>
				</div>
			<?php endif; ?>

			<h2><?php esc_html_e( '2. Each group\'s own page', 'sweetgrid' ); ?></h2>
			<div class="sgp-card">
				<p class="description"><?php esc_html_e( 'Choose the page where each package group is shown (the page where you placed that group\'s widget or shortcode). The "Learn More" link in each box goes there.', 'sweetgrid' ); ?></p>
				<?php $this->post_form_open( 'sweetgrid_pkg_setup_groups', 'sgpk_setup_groups' ); ?>
					<table class="form-table" role="presentation">
						<?php foreach ( $groups as $term ) : ?>
							<?php $sel = (int) get_term_meta( $term->term_id, 'sgp_page_id', true ); ?>
							<tr>
								<th scope="row"><label for="gp-<?php echo (int) $term->term_id; ?>"><?php echo esc_html( $term->name ); ?></label></th>
								<td>
									<?php
									wp_dropdown_pages(
										[
											'name'              => 'group_page[' . (int) $term->term_id . ']',
											'id'                => 'gp-' . (int) $term->term_id,
											'selected'          => $sel,
											'show_option_none'  => esc_html__( '— Select a page —', 'sweetgrid' ),
											'option_none_value' => '0',
											'post_status'       => 'publish,draft,pending,private',
										]
									);
									?>
									<?php if ( $sel && get_post( $sel ) ) : ?>
										<a href="<?php echo esc_url( self::elementor_url( $sel ) ); ?>"><?php esc_html_e( 'Edit with Elementor', 'sweetgrid' ); ?></a>
									<?php endif; ?>
									<p class="description"><code><?php echo esc_html( Packages::shortcode_for( $term->slug ) ); ?></code></p>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
					<?php submit_button( esc_html__( 'Save group pages', 'sweetgrid' ), 'secondary', 'submit', false ); ?>
				</form>
				<p class="description" style="margin-top:12px"><?php esc_html_e( 'Links are written into the boxes when the starter design is applied. After that you can change any link in Elementor.', 'sweetgrid' ); ?></p>
			</div>

			<h2><?php esc_html_e( '3. Contact links', 'sweetgrid' ); ?></h2>
			<div class="sgp-card">
				<?php $contact = (int) Packages::get_settings()['contact_page_id']; ?>
				<p><?php
				echo $contact && get_post( $contact )
					? esc_html( sprintf( /* translators: %s: page title */ __( 'The "Request a Quote", "Start a Project" and "Book a Consultation" buttons will go to: %s.', 'sweetgrid' ), get_the_title( $contact ) ) )
					: esc_html__( 'The call-to-action buttons have no destination yet. Choose your Contact page under Packages → Settings, then apply the starter design again (or set the links in Elementor).', 'sweetgrid' );
				?></p>
			</div>
		</div>
		<?php
	}
}
