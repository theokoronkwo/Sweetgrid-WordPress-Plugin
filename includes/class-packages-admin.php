<?php
namespace CEW;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything you see in the dashboard for Packages:
 *
 *  - Package editor: details box + the "What's included" rows that build the
 *    comparison table (with a paste-many-lines shortcut).
 *  - Package list columns, and a Groups screen that shows each group's
 *    ready-to-copy shortcode.
 *  - Packages > Settings: business and invoice details, WhatsApp number,
 *    notification email, button defaults, anti-spam, and a "send test invoice".
 *  - Packages > Requests: every visitor request, with status, notes, the
 *    invoice PDF, resend, and a WhatsApp link to the client.
 */
final class Packages_Admin {

	const NONCE_PKG = 'sweetgrid_package_save';
	const NONCE_REQ = 'sweetgrid_request_save';

	private static ?Packages_Admin $instance = null;

	public static function instance(): Packages_Admin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private static function statuses(): array {
		return [
			'new'       => __( 'New', 'sweetgrid' ),
			'contacted' => __( 'Contacted', 'sweetgrid' ),
			'progress'  => __( 'In progress', 'sweetgrid' ),
			'won'       => __( 'Won', 'sweetgrid' ),
			'lost'      => __( 'Lost', 'sweetgrid' ),
		];
	}

	private function __construct() {
		$pt  = Packages::POST_TYPE;
		$tax = Packages::TAXONOMY;
		$req = Packages::REQUEST_TYPE;

		add_action( 'admin_enqueue_scripts', [ $this, 'assets' ] );

		// Package editor + list.
		add_action( 'add_meta_boxes_' . $pt, [ $this, 'package_boxes' ] );
		add_action( 'save_post_' . $pt, [ $this, 'save_package' ], 10, 2 );
		add_filter( 'manage_' . $pt . '_posts_columns', [ $this, 'package_columns' ] );
		add_action( 'manage_' . $pt . '_posts_custom_column', [ $this, 'package_column_output' ], 10, 2 );

		// Groups.
		add_action( $tax . '_add_form_fields', [ $this, 'group_add_notice' ] );
		add_action( $tax . '_edit_form_fields', [ $this, 'group_edit_shortcodes' ] );
		add_filter( 'manage_edit-' . $tax . '_columns', [ $this, 'group_columns' ] );
		add_filter( 'manage_' . $tax . '_custom_column', [ $this, 'group_column_output' ], 10, 3 );

		// Settings.
		add_action( 'admin_menu', [ $this, 'settings_menu' ] );
		add_action( 'admin_menu', [ $this, 'requests_badge' ], 99 );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
		add_action( 'admin_post_sweetgrid_pkg_test_invoice', [ $this, 'handle_test_invoice' ] );

		// Requests.
		add_filter( 'manage_' . $req . '_posts_columns', [ $this, 'request_columns' ] );
		add_action( 'manage_' . $req . '_posts_custom_column', [ $this, 'request_column_output' ], 10, 2 );
		add_action( 'add_meta_boxes_' . $req, [ $this, 'request_boxes' ] );
		add_action( 'save_post_' . $req, [ $this, 'save_request' ], 10, 2 );
		add_action( 'admin_post_sweetgrid_pkg_pdf', [ $this, 'handle_pdf' ] );
		add_action( 'admin_post_sweetgrid_pkg_resend', [ $this, 'handle_resend' ] );
		add_action( 'admin_notices', [ $this, 'notices' ] );
	}

	/* =====================================================================
	 * Assets
	 * ================================================================== */

	public function assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$is_pkg_edit = Packages::POST_TYPE === $screen->post_type && in_array( $hook, [ 'post.php', 'post-new.php' ], true );
		$is_req_edit = Packages::REQUEST_TYPE === $screen->post_type;
		$is_settings = false !== strpos( (string) $screen->id, 'sweetgrid-packages-settings' );
		$is_groups   = Packages::TAXONOMY === $screen->taxonomy;
		$is_lists    = in_array( $screen->post_type, [ Packages::POST_TYPE, Packages::REQUEST_TYPE ], true );

		if ( ! ( $is_pkg_edit || $is_req_edit || $is_settings || $is_groups || $is_lists ) ) {
			return;
		}

		wp_enqueue_style( 'sweetgrid-packages-admin', CEW_PLUGIN_URL . 'assets/css/packages-admin.css', [], CEW_VERSION );

		if ( $is_pkg_edit || $is_settings || $is_groups ) {
			if ( $is_settings ) {
				wp_enqueue_media();
			}
			wp_enqueue_script( 'sweetgrid-packages-admin', CEW_PLUGIN_URL . 'assets/js/packages-admin.js', [ 'jquery', 'jquery-ui-sortable' ], CEW_VERSION, true );
			wp_localize_script(
				'sweetgrid-packages-admin',
				'sgPackagesAdmin',
				[
					'pickLogoTitle'  => esc_html__( 'Choose your logo', 'sweetgrid' ),
					'pickLogoButton' => esc_html__( 'Use this logo', 'sweetgrid' ),
					'copied'         => esc_html__( 'Copied', 'sweetgrid' ),
					'copy'           => esc_html__( 'Copy', 'sweetgrid' ),
				]
			);
		}
	}

	/* =====================================================================
	 * Package editor
	 * ================================================================== */

	public function package_boxes(): void {
		add_meta_box( 'sgp_details', esc_html__( 'Package details', 'sweetgrid' ), [ $this, 'render_details_box' ], Packages::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'sgp_rows', esc_html__( "What's included (this builds the comparison table)", 'sweetgrid' ), [ $this, 'render_rows_box' ], Packages::POST_TYPE, 'normal', 'default' );
	}

	private static function m( int $post_id, string $key, $default = '' ) {
		$v = get_post_meta( $post_id, '_sgp_' . $key, true );
		return ( '' === $v || null === $v || false === $v ) ? $default : $v;
	}

	private function input( string $name, string $label, string $value, string $placeholder = '', string $hint = '', string $type = 'text' ): void {
		?>
		<p class="sgp-field">
			<label for="sgp_<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="<?php echo esc_attr( $type ); ?>" class="widefat" id="sgp_<?php echo esc_attr( $name ); ?>" name="sgp_<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>">
			<?php if ( '' !== $hint ) : ?>
				<span class="description"><?php echo esc_html( $hint ); ?></span>
			<?php endif; ?>
		</p>
		<?php
	}

	public function render_details_box( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_PKG, 'sgp_nonce' );
		$id = $post->ID;

		$terms   = get_the_terms( $id, Packages::TAXONOMY );
		$current = ( is_array( $terms ) && ! empty( $terms ) ) ? (int) $terms[0]->term_id : 0;
		if ( ! $current && isset( $_GET['sg_group'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$pre = Packages::get_group( sanitize_text_field( wp_unslash( $_GET['sg_group'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$current = $pre ? (int) $pre->term_id : 0;
		}
		$billing = (string) self::m( $id, 'billing_type', 'one-time' );
		$action  = (string) self::m( $id, 'btn_action' );
		?>
		<div class="sgp">
			<div class="sgp-grid">
				<p class="sgp-field">
					<label for="sgp_group"><?php esc_html_e( 'Package group', 'sweetgrid' ); ?> <span class="sgp-req">*</span></label>
					<select id="sgp_group" name="sgp_group" class="widefat">
						<option value="0"><?php esc_html_e( '— Choose a group —', 'sweetgrid' ); ?></option>
						<?php foreach ( Packages::get_groups() as $g ) : ?>
							<option value="<?php echo (int) $g->term_id; ?>" <?php selected( $current, (int) $g->term_id ); ?>><?php echo esc_html( $g->name ); ?></option>
						<?php endforeach; ?>
					</select>
					<span class="description"><?php esc_html_e( 'Packages in the same group are compared side by side. Add groups under Packages → Groups.', 'sweetgrid' ); ?></span>
				</p>
				<?php $this->input( 'tagline', esc_html__( 'Tagline', 'sweetgrid' ), (string) self::m( $id, 'tagline' ), esc_attr__( 'Everything a small business needs online', 'sweetgrid' ), esc_html__( 'One short line under the price.', 'sweetgrid' ) ); ?>
			</div>

			<div class="sgp-grid sgp-grid--3">
				<?php
				$this->input( 'price', esc_html__( 'Price', 'sweetgrid' ), (string) self::m( $id, 'price' ), esc_attr( "\xE2\x82\xA6" . '250,000' ), esc_html__( 'Type it exactly as visitors should see it, with the currency. "From $400" or "Custom quote" also work.', 'sweetgrid' ) );
				$this->input( 'price_old', esc_html__( 'Old price (optional)', 'sweetgrid' ), (string) self::m( $id, 'price_old' ), '', esc_html__( 'Shown crossed out beside the price.', 'sweetgrid' ) );
				?>
				<p class="sgp-field">
					<label for="sgp_billing_type"><?php esc_html_e( 'Billing', 'sweetgrid' ); ?></label>
					<select id="sgp_billing_type" name="sgp_billing_type" class="widefat">
						<?php
						$opts = [
							''         => __( 'None', 'sweetgrid' ),
							'one-time' => __( 'One-time', 'sweetgrid' ),
							'month'    => __( 'Per month', 'sweetgrid' ),
							'quarter'  => __( 'Per quarter', 'sweetgrid' ),
							'year'     => __( 'Per year', 'sweetgrid' ),
							'project'  => __( 'Per project', 'sweetgrid' ),
							'custom'   => __( 'Custom text…', 'sweetgrid' ),
						];
						foreach ( $opts as $val => $label ) :
							?>
							<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $billing, $val ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<input type="text" class="widefat sgp-billing-custom" name="sgp_billing_custom" value="<?php echo esc_attr( (string) self::m( $id, 'billing_custom' ) ); ?>" placeholder="<?php esc_attr_e( 'e.g. per 6 months', 'sweetgrid' ); ?>" <?php echo 'custom' === $billing ? '' : 'hidden'; ?>>
				</p>
			</div>

			<div class="sgp-grid">
				<div class="sgp-field">
					<label class="sgp-check">
						<input type="checkbox" name="sgp_popular" value="1" <?php checked( '1', (string) self::m( $id, 'popular' ) ); ?>>
						<strong><?php esc_html_e( 'Mark as "Most popular"', 'sweetgrid' ); ?></strong>
					</label>
					<input type="text" class="widefat" name="sgp_badge" value="<?php echo esc_attr( (string) self::m( $id, 'badge' ) ); ?>" placeholder="<?php esc_attr_e( 'Badge text (default: Most popular)', 'sweetgrid' ); ?>">
				</div>
				<div class="sgp-field">
					<label for="sgp_btn_action"><?php esc_html_e( 'What the button does', 'sweetgrid' ); ?></label>
					<select id="sgp_btn_action" name="sgp_btn_action" class="widefat">
						<option value="" <?php selected( $action, '' ); ?>><?php esc_html_e( 'Use the default (Packages → Settings)', 'sweetgrid' ); ?></option>
						<option value="form" <?php selected( $action, 'form' ); ?>><?php esc_html_e( 'Open the request form (then WhatsApp)', 'sweetgrid' ); ?></option>
						<option value="whatsapp" <?php selected( $action, 'whatsapp' ); ?>><?php esc_html_e( 'Open WhatsApp directly', 'sweetgrid' ); ?></option>
						<option value="page" <?php selected( $action, 'page' ); ?>><?php esc_html_e( 'Go to a page (e.g. Contact us)', 'sweetgrid' ); ?></option>
					</select>
				</div>
			</div>

			<div class="sgp-grid">
				<?php
				$this->input( 'btn_label', esc_html__( 'Button text (optional)', 'sweetgrid' ), (string) self::m( $id, 'btn_label' ), esc_attr__( 'Default from Settings, e.g. Get started', 'sweetgrid' ) );
				$this->input( 'btn_url', esc_html__( 'Page link (for "Go to a page")', 'sweetgrid' ), (string) self::m( $id, 'btn_url' ), 'https://', esc_html__( 'Leave empty to use the Contact page chosen in Settings.', 'sweetgrid' ), 'url' );
				?>
			</div>
			<p class="description"><?php esc_html_e( 'Display order: use the "Order" box in the Page Attributes panel (lower numbers first).', 'sweetgrid' ); ?></p>
		</div>
		<?php
	}

	/** Every feature name already used, to suggest while typing (keeps names consistent). */
	private function known_feature_names(): array {
		$ids   = get_posts(
			[
				'post_type'      => Packages::POST_TYPE,
				'post_status'    => [ 'publish', 'draft', 'pending', 'private' ],
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			]
		);
		$names = [];
		foreach ( $ids as $pid ) {
			$rows = get_post_meta( $pid, '_sgp_rows', true );
			if ( is_array( $rows ) ) {
				foreach ( $rows as $r ) {
					$n = isset( $r['name'] ) ? trim( (string) $r['name'] ) : '';
					if ( '' !== $n ) {
						$names[ strtolower( $n ) ] = $n;
					}
				}
			}
		}
		return array_slice( array_values( $names ), 0, 500 );
	}

	private function row_html( string $i, array $r ): void {
		$type = isset( $r['type'] ) ? (string) $r['type'] : 'yes';
		?>
		<tr class="sgp-row">
			<td class="sgp-row__handle" title="<?php esc_attr_e( 'Drag to reorder', 'sweetgrid' ); ?>"><span class="dashicons dashicons-menu"></span></td>
			<td><input type="text" class="sgp-section" name="sgp_rows[<?php echo esc_attr( $i ); ?>][section]" value="<?php echo esc_attr( (string) ( $r['section'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Section', 'sweetgrid' ); ?>" aria-label="<?php esc_attr_e( 'Section', 'sweetgrid' ); ?>"></td>
			<td><input type="text" class="sgp-name" list="sgp-names" name="sgp_rows[<?php echo esc_attr( $i ); ?>][name]" value="<?php echo esc_attr( (string) ( $r['name'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Feature, e.g. Number of pages', 'sweetgrid' ); ?>" aria-label="<?php esc_attr_e( 'Feature', 'sweetgrid' ); ?>"></td>
			<td class="sgp-row__value">
				<select class="sgp-type" name="sgp_rows[<?php echo esc_attr( $i ); ?>][type]" aria-label="<?php esc_attr_e( 'Value', 'sweetgrid' ); ?>">
					<option value="yes" <?php selected( $type, 'yes' ); ?>><?php esc_html_e( '✓ Included', 'sweetgrid' ); ?></option>
					<option value="no" <?php selected( $type, 'no' ); ?>><?php esc_html_e( '✗ Not included', 'sweetgrid' ); ?></option>
					<option value="text" <?php selected( $type, 'text' ); ?>><?php esc_html_e( 'Text / number…', 'sweetgrid' ); ?></option>
				</select>
				<input type="text" class="sgp-text" name="sgp_rows[<?php echo esc_attr( $i ); ?>][text]" value="<?php echo esc_attr( (string) ( $r['text'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'e.g. 10 pages', 'sweetgrid' ); ?>" aria-label="<?php esc_attr_e( 'Value text', 'sweetgrid' ); ?>" <?php echo 'text' === $type ? '' : 'hidden'; ?>>
			</td>
			<td class="sgp-row__card"><input type="checkbox" name="sgp_rows[<?php echo esc_attr( $i ); ?>][card]" value="1" <?php checked( ! empty( $r['card'] ) ); ?> aria-label="<?php esc_attr_e( 'Show on the pricing card', 'sweetgrid' ); ?>"></td>
			<td class="sgp-row__del"><button type="button" class="button-link button-link-delete sgp-del" aria-label="<?php esc_attr_e( 'Remove row', 'sweetgrid' ); ?>">&times;</button></td>
		</tr>
		<?php
	}

	public function render_rows_box( \WP_Post $post ): void {
		$rows = self::m( $post->ID, 'rows', [] );
		$rows = is_array( $rows ) ? array_values( $rows ) : [];
		?>
		<div class="sgp">
			<p class="sgp-hint">
				<?php esc_html_e( 'List everything the client gets. Packages in the same group are matched by feature name, so the comparison table fills itself: a feature one package lists and another does not shows as ✓ on one and — on the other. Tip: reuse the same names (suggestions appear as you type).', 'sweetgrid' ); ?>
			</p>

			<details class="sgp-bulk">
				<summary><?php esc_html_e( 'Paste many lines at once', 'sweetgrid' ); ?></summary>
				<textarea rows="8" class="widefat" placeholder="<?php echo esc_attr( "## Design\nCustom pages: 8 pages *\nMobile responsive *\n- Online store\n## Support\nSupport period: 3 months" ); ?>"></textarea>
				<p class="description">
					<?php esc_html_e( 'One feature per line. "## Name" starts a section. "Feature: value" sets a text value (e.g. Pages: 8). A leading "- " means not included. End a line with * to also show it on the pricing card.', 'sweetgrid' ); ?>
				</p>
				<button type="button" class="button sgp-bulk-add"><?php esc_html_e( 'Add these rows', 'sweetgrid' ); ?></button>
			</details>

			<table class="sgp-table widefat">
				<thead>
					<tr>
						<th></th>
						<th><?php esc_html_e( 'Section', 'sweetgrid' ); ?></th>
						<th><?php esc_html_e( 'Feature', 'sweetgrid' ); ?></th>
						<th><?php esc_html_e( 'Value', 'sweetgrid' ); ?></th>
						<th><?php esc_html_e( 'On card', 'sweetgrid' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody class="sgp-rows">
					<?php foreach ( $rows as $i => $r ) : ?>
						<?php $this->row_html( (string) $i, is_array( $r ) ? $r : [] ); ?>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p><button type="button" class="button sgp-add"><?php esc_html_e( 'Add feature', 'sweetgrid' ); ?></button></p>
			<p class="description"><?php esc_html_e( 'Tick "On card" for the few highlights to list on the pricing card. If none are ticked, the first included features are used.', 'sweetgrid' ); ?></p>

			<script type="text/template" class="sgp-tpl">
				<?php $this->row_html( '__i__', [] ); ?>
			</script>
			<datalist id="sgp-names">
				<?php foreach ( $this->known_feature_names() as $n ) : ?>
					<option value="<?php echo esc_attr( $n ); ?>"></option>
				<?php endforeach; ?>
			</datalist>
		</div>
		<?php
	}

	public function save_package( int $post_id, \WP_Post $post ): void {
		if ( ! isset( $_POST['sgp_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sgp_nonce'] ) ), self::NONCE_PKG ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$text = [ 'tagline', 'price', 'price_old', 'billing_custom', 'badge', 'btn_label' ];
		foreach ( $text as $key ) {
			$this->put( $post_id, $key, isset( $_POST[ 'sgp_' . $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'sgp_' . $key ] ) ) : '' );
		}
		$this->put( $post_id, 'btn_url', isset( $_POST['sgp_btn_url'] ) ? esc_url_raw( wp_unslash( $_POST['sgp_btn_url'] ) ) : '' );

		$bt = isset( $_POST['sgp_billing_type'] ) ? sanitize_key( wp_unslash( $_POST['sgp_billing_type'] ) ) : '';
		$this->put( $post_id, 'billing_type', in_array( $bt, [ 'one-time', 'month', 'quarter', 'year', 'project', 'custom' ], true ) ? $bt : '' );

		$act = isset( $_POST['sgp_btn_action'] ) ? sanitize_key( wp_unslash( $_POST['sgp_btn_action'] ) ) : '';
		$this->put( $post_id, 'btn_action', in_array( $act, [ 'form', 'whatsapp', 'page' ], true ) ? $act : '' );

		$this->put( $post_id, 'popular', ! empty( $_POST['sgp_popular'] ) ? '1' : '' );

		// One group per package.
		$gid = isset( $_POST['sgp_group'] ) ? absint( $_POST['sgp_group'] ) : 0;
		if ( $gid && term_exists( $gid, Packages::TAXONOMY ) ) {
			wp_set_object_terms( $post_id, [ $gid ], Packages::TAXONOMY );
		} else {
			wp_set_object_terms( $post_id, [], Packages::TAXONOMY );
		}

		// Feature rows.
		$rows = [];
		if ( isset( $_POST['sgp_rows'] ) && is_array( $_POST['sgp_rows'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value sanitized below.
			foreach ( wp_unslash( $_POST['sgp_rows'] ) as $r ) {
				if ( ! is_array( $r ) || count( $rows ) >= 300 ) {
					continue;
				}
				$name = isset( $r['name'] ) ? trim( sanitize_text_field( $r['name'] ) ) : '';
				if ( '' === $name ) {
					continue;
				}
				$type = isset( $r['type'] ) ? sanitize_key( $r['type'] ) : 'yes';
				$type = in_array( $type, [ 'yes', 'no', 'text' ], true ) ? $type : 'yes';
				$rows[] = [
					'section' => isset( $r['section'] ) ? trim( sanitize_text_field( $r['section'] ) ) : '',
					'name'    => $name,
					'type'    => $type,
					'text'    => ( 'text' === $type && isset( $r['text'] ) ) ? trim( sanitize_text_field( $r['text'] ) ) : '',
					'card'    => ! empty( $r['card'] ) ? '1' : '',
				];
			}
		}
		$this->put( $post_id, 'rows', $rows );
	}

	private function put( int $post_id, string $key, $value ): void {
		if ( '' === $value || array() === $value ) {
			delete_post_meta( $post_id, '_sgp_' . $key );
		} else {
			update_post_meta( $post_id, '_sgp_' . $key, $value );
		}
	}

	/* ---- Package list columns ------------------------------------------ */

	public function package_columns( array $cols ): array {
		$out = [];
		foreach ( $cols as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['sgp_price']   = esc_html__( 'Price', 'sweetgrid' );
				$out['sgp_popular'] = esc_html__( 'Popular', 'sweetgrid' );
				$out['sgp_rows']    = esc_html__( 'Features', 'sweetgrid' );
			}
		}
		return $out;
	}

	public function package_column_output( string $col, int $post_id ): void {
		if ( 'sgp_price' === $col ) {
			$price = (string) self::m( $post_id, 'price' );
			echo '' !== $price ? esc_html( $price ) : '<span aria-hidden="true">—</span>';
		} elseif ( 'sgp_popular' === $col ) {
			echo '1' === (string) self::m( $post_id, 'popular' ) ? '<span title="' . esc_attr__( 'Most popular', 'sweetgrid' ) . '">&#9733;</span>' : '<span aria-hidden="true">—</span>';
		} elseif ( 'sgp_rows' === $col ) {
			$rows = self::m( $post_id, 'rows', [] );
			echo (int) ( is_array( $rows ) ? count( $rows ) : 0 );
		}
	}

	/* =====================================================================
	 * Groups
	 * ================================================================== */

	public function group_add_notice(): void {
		echo '<p class="description">' . esc_html__( 'After you save a group, its shortcode appears in the Shortcode column and when you edit it.', 'sweetgrid' ) . '</p>';
	}

	private function shortcode_box( \WP_Term $term ): string {
		$main  = Packages::shortcode_for( $term->slug );
		$cards = rtrim( $main, ']' ) . ' view="cards"]';
		$table = rtrim( $main, ']' ) . ' view="table"]';
		$rows  = [
			__( 'Pricing cards and comparison table', 'sweetgrid' ) => $main,
			__( 'Pricing cards only', 'sweetgrid' )                 => $cards,
			__( 'Comparison table only', 'sweetgrid' )              => $table,
		];
		$html = '<div class="sgp-codes">';
		foreach ( $rows as $label => $code ) {
			$html .= '<div class="sgp-code"><span class="sgp-code__label">' . esc_html( $label ) . '</span><code>' . esc_html( $code ) . '</code><button type="button" class="button button-small" data-sgp-copy="' . esc_attr( $code ) . '">' . esc_html__( 'Copy', 'sweetgrid' ) . '</button></div>';
		}
		return $html . '</div>';
	}

	public function group_edit_shortcodes( \WP_Term $term ): void {
		?>
		<tr class="form-field">
			<th scope="row"><?php esc_html_e( 'Shortcodes', 'sweetgrid' ); ?></th>
			<td>
				<?php echo $this->shortcode_box( $term ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in shortcode_box(). ?>
				<p class="description"><?php esc_html_e( 'Paste a shortcode into any page, or use the "Packages" widget in Elementor and pick this group. If you change this group\'s slug, its shortcode changes with it.', 'sweetgrid' ); ?></p>
			</td>
		</tr>
		<?php
	}

	public function group_columns( array $cols ): array {
		$cols['sgp_shortcode'] = esc_html__( 'Shortcode', 'sweetgrid' );
		return $cols;
	}

	public function group_column_output( $content, string $column, int $term_id ) {
		if ( 'sgp_shortcode' !== $column ) {
			return $content;
		}
		$term = get_term( $term_id, Packages::TAXONOMY );
		return ( $term instanceof \WP_Term ) ? '<code>' . esc_html( Packages::shortcode_for( $term->slug ) ) . '</code>' : '';
	}

	/* =====================================================================
	 * Settings
	 * ================================================================== */

	public function settings_menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . Packages::POST_TYPE,
			esc_html__( 'Packages Settings', 'sweetgrid' ),
			esc_html__( 'Settings', 'sweetgrid' ),
			'manage_options',
			'sweetgrid-packages-settings',
			[ $this, 'render_settings' ]
		);
	}

	public function register_settings(): void {
		register_setting(
			'sweetgrid_packages_group',
			Packages::OPTION,
			[
				'type'              => 'array',
				'sanitize_callback' => [ $this, 'sanitize_settings' ],
				'default'           => [],
			]
		);
	}

	public function sanitize_settings( $in ): array {
		$in  = is_array( $in ) ? $in : [];
		$out = [];

		$text = [ 'business_name', 'phone', 'button_label', 'popular_label' ];
		foreach ( $text as $k ) {
			$out[ $k ] = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : '';
		}
		$area = [ 'address', 'payment_details', 'invoice_notes', 'msg_template', 'wa_template', 'success_text' ];
		foreach ( $area as $k ) {
			$out[ $k ] = isset( $in[ $k ] ) ? sanitize_textarea_field( $in[ $k ] ) : '';
		}

		$out['email']          = isset( $in['email'] ) ? sanitize_email( $in['email'] ) : '';
		$out['notify_email']   = isset( $in['notify_email'] ) ? sanitize_email( $in['notify_email'] ) : '';
		$out['website']        = isset( $in['website'] ) ? esc_url_raw( $in['website'] ) : '';
		$out['invoice_prefix'] = isset( $in['invoice_prefix'] ) ? preg_replace( '/[^A-Za-z0-9\-_]/', '', (string) $in['invoice_prefix'] ) : 'INV-';
		$out['whatsapp']       = isset( $in['whatsapp'] ) ? preg_replace( '/[^0-9+]/', '', (string) $in['whatsapp'] ) : '';
		$out['valid_days']     = isset( $in['valid_days'] ) ? min( 365, max( 0, absint( $in['valid_days'] ) ) ) : 14;
		$out['rate_limit']     = isset( $in['rate_limit'] ) ? min( 100, max( 0, absint( $in['rate_limit'] ) ) ) : 5;
		$out['min_seconds']    = isset( $in['min_seconds'] ) ? min( 60, max( 0, absint( $in['min_seconds'] ) ) ) : 3;
		$out['logo_id']        = isset( $in['logo_id'] ) ? absint( $in['logo_id'] ) : 0;
		$out['contact_page_id'] = isset( $in['contact_page_id'] ) ? absint( $in['contact_page_id'] ) : 0;

		// The Packages page is chosen on the Page setup screen; saving Settings must not erase it.
		$current                = get_option( Packages::OPTION, [] );
		$out['packages_page_id'] = isset( $in['packages_page_id'] ) ? absint( $in['packages_page_id'] ) : (int) ( is_array( $current ) && isset( $current['packages_page_id'] ) ? $current['packages_page_id'] : 0 );

		$action               = isset( $in['default_action'] ) ? sanitize_key( $in['default_action'] ) : 'form';
		$out['default_action'] = in_array( $action, [ 'form', 'whatsapp', 'page' ], true ) ? $action : 'form';

		return $out;
	}

	private function sfield( string $key, string $label, string $hint = '', string $type = 'text', array $s = [], string $placeholder = '' ): void {
		$val = isset( $s[ $key ] ) ? (string) $s[ $key ] : '';
		?>
		<tr>
			<th scope="row"><label for="sgp_s_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<input type="<?php echo esc_attr( $type ); ?>" class="regular-text" id="sgp_s_<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( Packages::OPTION . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $val ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>">
				<?php if ( '' !== $hint ) : ?>
					<p class="description"><?php echo esc_html( $hint ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	private function sarea( string $key, string $label, string $hint = '', int $rows = 4, array $s = [] ): void {
		$val = isset( $s[ $key ] ) ? (string) $s[ $key ] : '';
		?>
		<tr>
			<th scope="row"><label for="sgp_s_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<textarea class="large-text" rows="<?php echo (int) $rows; ?>" id="sgp_s_<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( Packages::OPTION . '[' . $key . ']' ); ?>"><?php echo esc_textarea( $val ); ?></textarea>
				<?php if ( '' !== $hint ) : ?>
					<p class="description"><?php echo esc_html( $hint ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	public function render_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$d    = Packages::default_settings();
		$saved = get_option( Packages::OPTION, [] );
		$s    = array_merge( $d, is_array( $saved ) ? $saved : [] );
		$logo = (int) $s['logo_id'];
		$logo_url = $logo ? wp_get_attachment_image_url( $logo, 'medium' ) : '';
		$pdf_ok = file_exists( CEW_PLUGIN_DIR . 'lib/dompdf/autoload.inc.php' ) || class_exists( '\Dompdf\Dompdf' );
		?>
		<div class="wrap sgp-settings">
			<h1><?php esc_html_e( 'Packages Settings', 'sweetgrid' ); ?></h1>

			<form method="post" action="options.php">
				<?php settings_fields( 'sweetgrid_packages_group' ); ?>

				<h2 class="title"><?php esc_html_e( 'Your business (shown on invoices)', 'sweetgrid' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					$this->sfield( 'business_name', esc_html__( 'Business name', 'sweetgrid' ), '', 'text', $s );
					?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Logo', 'sweetgrid' ); ?></th>
						<td>
							<input type="hidden" id="sgp_logo_id" name="<?php echo esc_attr( Packages::OPTION ); ?>[logo_id]" value="<?php echo (int) $logo; ?>">
							<div class="sgp-logo-preview"><?php echo $logo_url ? '<img src="' . esc_url( $logo_url ) . '" alt="">' : ''; ?></div>
							<button type="button" class="button sgp-logo-pick"><?php esc_html_e( 'Choose logo', 'sweetgrid' ); ?></button>
							<button type="button" class="button-link button-link-delete sgp-logo-clear" <?php echo $logo ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'sweetgrid' ); ?></button>
							<p class="description"><?php esc_html_e( 'Use a PNG or JPG (PDF invoices cannot draw SVG logos). Without one, your business name is printed instead.', 'sweetgrid' ); ?></p>
						</td>
					</tr>
					<?php
					$this->sarea( 'address', esc_html__( 'Address', 'sweetgrid' ), '', 3, $s );
					$this->sfield( 'phone', esc_html__( 'Phone', 'sweetgrid' ), '', 'text', $s );
					$this->sfield( 'email', esc_html__( 'Business email', 'sweetgrid' ), esc_html__( 'Shown on invoices. Clients who reply to their invoice email write to this address.', 'sweetgrid' ), 'email', $s );
					$this->sfield( 'website', esc_html__( 'Website', 'sweetgrid' ), '', 'url', $s );
					$this->sarea( 'payment_details', esc_html__( 'Payment details', 'sweetgrid' ), esc_html__( 'Printed on every invoice, e.g. bank name, account name and number.', 'sweetgrid' ), 4, $s );
					$this->sarea( 'invoice_notes', esc_html__( 'Invoice notes', 'sweetgrid' ), esc_html__( 'Terms or a thank-you note printed at the bottom.', 'sweetgrid' ), 3, $s );
					$this->sfield( 'invoice_prefix', esc_html__( 'Invoice number prefix', 'sweetgrid' ), esc_html__( 'Numbers look like INV-2026-0001. Letters, numbers, dashes only.', 'sweetgrid' ), 'text', $s );
					$this->sfield( 'valid_days', esc_html__( 'Invoice valid for (days)', 'sweetgrid' ), esc_html__( 'Shows a "Valid until" date. Use 0 to hide it.', 'sweetgrid' ), 'number', $s );
					?>
				</table>

				<h2 class="title"><?php esc_html_e( 'WhatsApp and notifications', 'sweetgrid' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					$this->sfield( 'whatsapp', esc_html__( 'Your WhatsApp number', 'sweetgrid' ), esc_html__( 'International format with the country code, e.g. 2348012345678 (no spaces). After sending a request, visitors are taken to a chat with you here.', 'sweetgrid' ), 'text', $s, '2348012345678' );
					$this->sfield( 'notify_email', esc_html__( 'Send new requests to', 'sweetgrid' ), esc_html__( 'You get an email with the client details and a copy of their invoice (PDF attached).', 'sweetgrid' ), 'email', $s );
					$this->sarea( 'wa_template', esc_html__( 'WhatsApp message', 'sweetgrid' ), esc_html__( 'What appears pre-written in the chat. You can use {business} (your business) {package} {group} {price} {invoice} {name} {phone} {email} {client_business} {about} {message}. Lines with {client_business} or {about} are skipped when the client leaves them empty.', 'sweetgrid' ), 8, $s );
					?>
				</table>

				<h2 class="title"><?php esc_html_e( 'Buttons and the request form', 'sweetgrid' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="sgp_s_default_action"><?php esc_html_e( 'Default button action', 'sweetgrid' ); ?></label></th>
						<td>
							<select id="sgp_s_default_action" name="<?php echo esc_attr( Packages::OPTION ); ?>[default_action]">
								<option value="form" <?php selected( $s['default_action'], 'form' ); ?>><?php esc_html_e( 'Open the request form (then WhatsApp)', 'sweetgrid' ); ?></option>
								<option value="whatsapp" <?php selected( $s['default_action'], 'whatsapp' ); ?>><?php esc_html_e( 'Open WhatsApp directly', 'sweetgrid' ); ?></option>
								<option value="page" <?php selected( $s['default_action'], 'page' ); ?>><?php esc_html_e( 'Go to the Contact page', 'sweetgrid' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Each package can override this in its own settings.', 'sweetgrid' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="sgp_s_contact_page_id"><?php esc_html_e( 'Contact page', 'sweetgrid' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								[
									'name'              => Packages::OPTION . '[contact_page_id]',
									'id'                => 'sgp_s_contact_page_id',
									'selected'          => (int) $s['contact_page_id'],
									'show_option_none'  => esc_html__( '— Select a page —', 'sweetgrid' ),
									'option_none_value' => '0',
								]
							);
							?>
							<p class="description"><?php esc_html_e( 'Used by buttons set to "Go to a page". The package name and price are added to the link (?package=…&price=…).', 'sweetgrid' ); ?></p>
						</td>
					</tr>
					<?php
					$this->sfield( 'button_label', esc_html__( 'Default button text', 'sweetgrid' ), '', 'text', $s );
					$this->sfield( 'popular_label', esc_html__( '"Most popular" badge text', 'sweetgrid' ), '', 'text', $s );
					$this->sarea( 'msg_template', esc_html__( 'Pre-filled message in the form', 'sweetgrid' ), esc_html__( 'Visitors can edit it. Use {package} and {price}.', 'sweetgrid' ), 3, $s );
					$this->sarea( 'success_text', esc_html__( 'Thank-you message', 'sweetgrid' ), '', 2, $s );
					?>
				</table>

				<h2 class="title"><?php esc_html_e( 'Spam protection', 'sweetgrid' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					$this->sfield( 'rate_limit', esc_html__( 'Max requests per visitor per hour', 'sweetgrid' ), esc_html__( 'Use 0 for no limit.', 'sweetgrid' ), 'number', $s );
					$this->sfield( 'min_seconds', esc_html__( 'Minimum seconds to fill the form', 'sweetgrid' ), esc_html__( 'Bots that submit instantly are rejected.', 'sweetgrid' ), 'number', $s );
					?>
				</table>
				<p class="description"><?php esc_html_e( 'The form also has a hidden trap field, and the request is checked on the server. It does not need a CAPTCHA.', 'sweetgrid' ); ?></p>

				<?php submit_button(); ?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Check that emails and PDFs work', 'sweetgrid' ); ?></h2>
			<p>
				<?php
				echo $pdf_ok
					? '<span class="sgp-ok">&#10003;</span> ' . esc_html__( 'PDF library is installed.', 'sweetgrid' )
					: '<span class="sgp-bad">&#10007;</span> ' . esc_html__( 'The PDF library is missing from this plugin install (lib/dompdf). Reinstall the plugin.', 'sweetgrid' );
				?>
			</p>
			<p class="description"><?php esc_html_e( 'Emails are sent with WordPress. To keep them out of spam, install an SMTP plugin (such as Brevo or WP Mail SMTP) and connect your email service. Then send yourself a sample below.', 'sweetgrid' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="sweetgrid_pkg_test_invoice">
				<?php wp_nonce_field( 'sweetgrid_pkg_test_invoice' ); ?>
				<?php submit_button( esc_html__( 'Send me a sample invoice', 'sweetgrid' ), 'secondary', 'submit', false ); ?>
			</form>
			<p class="description"><?php esc_html_e( 'Save your settings first. The sample goes to the "Send new requests to" address.', 'sweetgrid' ); ?></p>
		</div>
		<?php
	}

	public function handle_test_invoice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'sweetgrid' ) );
		}
		check_admin_referer( 'sweetgrid_pkg_test_invoice' );

		$d    = Invoice::sample_data();
		$sent = Invoice::deliver( $d, 'both' );

		$args = [
			'post_type'  => Packages::POST_TYPE,
			'page'       => 'sweetgrid-packages-settings',
			'sgpk_test'  => ( $sent['client'] || $sent['owner'] ) ? '1' : '0',
			'sgpk_pdf'   => $sent['pdf'] ? '1' : '0',
		];
		wp_safe_redirect( add_query_arg( $args, admin_url( 'edit.php' ) ) );
		exit;
	}

	/* =====================================================================
	 * Requests
	 * ================================================================== */

	public function requests_badge(): void {
		global $submenu;
		$parent = 'edit.php?post_type=' . Packages::POST_TYPE;
		if ( empty( $submenu[ $parent ] ) ) {
			return;
		}
		$new = new \WP_Query(
			[
				'post_type'      => Packages::REQUEST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => [ [ 'key' => '_sgr_status', 'value' => 'new' ] ],
			]
		);
		$count = count( $new->posts );
		if ( $count < 1 ) {
			return;
		}
		foreach ( $submenu[ $parent ] as $i => $item ) {
			if ( isset( $item[2] ) && 'edit.php?post_type=' . Packages::REQUEST_TYPE === $item[2] ) {
				$submenu[ $parent ][ $i ][0] .= ' <span class="awaiting-mod">' . (int) $count . '</span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
				break;
			}
		}
	}

	public function request_columns( array $cols ): array {
		return [
			'cb'          => $cols['cb'] ?? '',
			'sgr_invoice' => esc_html__( 'Invoice', 'sweetgrid' ),
			'sgr_client'  => esc_html__( 'Client', 'sweetgrid' ),
			'sgr_package' => esc_html__( 'Package', 'sweetgrid' ),
			'sgr_status'  => esc_html__( 'Status', 'sweetgrid' ),
			'date'        => esc_html__( 'Received', 'sweetgrid' ),
		];
	}

	private static function rm( int $id, string $key, $default = '' ) {
		$v = get_post_meta( $id, '_sgr_' . $key, true );
		return ( '' === $v || null === $v || false === $v ) ? $default : $v;
	}

	public function request_column_output( string $col, int $post_id ): void {
		if ( 'sgr_invoice' === $col ) {
			$link = get_edit_post_link( $post_id );
			echo '<strong><a class="row-title" href="' . esc_url( (string) $link ) . '">' . esc_html( (string) self::rm( $post_id, 'invoice', '#' . $post_id ) ) . '</a></strong>';
		} elseif ( 'sgr_client' === $col ) {
			$biz = (string) self::rm( $post_id, 'business' );
			echo esc_html( (string) self::rm( $post_id, 'name' ) ) . ( '' !== $biz ? ' <span class="description">(' . esc_html( $biz ) . ')</span>' : '' ) . '<br><span class="description">' . esc_html( (string) self::rm( $post_id, 'phone' ) ) . '</span>';
		} elseif ( 'sgr_package' === $col ) {
			echo esc_html( (string) self::rm( $post_id, 'package_name' ) ) . '<br><span class="description">' . esc_html( (string) self::rm( $post_id, 'price' ) ) . '</span>';
		} elseif ( 'sgr_status' === $col ) {
			$st    = (string) self::rm( $post_id, 'status', 'new' );
			$names = self::statuses();
			echo '<span class="sgr-pill sgr-pill--' . esc_attr( $st ) . '">' . esc_html( $names[ $st ] ?? $st ) . '</span>';
		}
	}

	public function request_boxes(): void {
		add_meta_box( 'sgr_details', esc_html__( 'Request', 'sweetgrid' ), [ $this, 'render_request_box' ], Packages::REQUEST_TYPE, 'normal', 'high' );
		add_meta_box( 'sgr_follow', esc_html__( 'Follow-up', 'sweetgrid' ), [ $this, 'render_followup_box' ], Packages::REQUEST_TYPE, 'side', 'high' );
	}

	public function render_request_box( \WP_Post $post ): void {
		$id    = $post->ID;
		$phone = (string) self::rm( $id, 'phone' );
		$wa    = preg_replace( '/\D+/', '', $phone );
		$pkgid = (int) self::rm( $id, 'package_id' );

		$pdf_url = wp_nonce_url( admin_url( 'admin-post.php?action=sweetgrid_pkg_pdf&request=' . $id ), 'sgpk_pdf_' . $id );
		$re_cl   = wp_nonce_url( admin_url( 'admin-post.php?action=sweetgrid_pkg_resend&to=client&request=' . $id ), 'sgpk_resend_' . $id );
		$re_ow   = wp_nonce_url( admin_url( 'admin-post.php?action=sweetgrid_pkg_resend&to=owner&request=' . $id ), 'sgpk_resend_' . $id );

		$flag = static function ( string $key ): string {
			return '1' === $key ? '<span class="sgp-ok">&#10003; ' . esc_html__( 'Sent', 'sweetgrid' ) . '</span>' : '<span class="sgp-bad">&#10007; ' . esc_html__( 'Not sent', 'sweetgrid' ) . '</span>';
		};
		?>
		<table class="sgr-detail">
			<tr><th><?php esc_html_e( 'Invoice', 'sweetgrid' ); ?></th><td><strong><?php echo esc_html( (string) self::rm( $id, 'invoice' ) ); ?></strong> &middot; <?php echo esc_html( get_the_date( '', $post ) . ' ' . get_the_time( '', $post ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Name', 'sweetgrid' ); ?></th><td><?php echo esc_html( (string) self::rm( $id, 'name' ) ); ?></td></tr>
			<?php if ( '' !== (string) self::rm( $id, 'business' ) ) : ?>
				<tr><th><?php esc_html_e( 'Business', 'sweetgrid' ); ?></th><td><?php echo esc_html( (string) self::rm( $id, 'business' ) ); ?></td></tr>
			<?php endif; ?>
			<tr><th><?php esc_html_e( 'Phone', 'sweetgrid' ); ?></th><td>
				<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a>
				<?php if ( '' !== $wa ) : ?>
					&middot; <a href="<?php echo esc_url( 'https://wa.me/' . $wa ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Chat on WhatsApp', 'sweetgrid' ); ?></a>
				<?php endif; ?>
			</td></tr>
			<tr><th><?php esc_html_e( 'Email', 'sweetgrid' ); ?></th><td><a href="mailto:<?php echo esc_attr( (string) self::rm( $id, 'email' ) ); ?>"><?php echo esc_html( (string) self::rm( $id, 'email' ) ); ?></a></td></tr>
			<tr><th><?php esc_html_e( 'Package', 'sweetgrid' ); ?></th><td>
				<?php
				$pname = esc_html( (string) self::rm( $id, 'package_name' ) );
				echo $pkgid && get_post( $pkgid ) ? '<a href="' . esc_url( (string) get_edit_post_link( $pkgid ) ) . '">' . $pname . '</a>' : $pname; // phpcs:ignore WordPress.Security.EscapeOutput
				$grp = (string) self::rm( $id, 'group_name' );
				echo '' !== $grp ? ' <span class="description">(' . esc_html( $grp ) . ')</span>' : '';
				?>
			</td></tr>
			<tr><th><?php esc_html_e( 'Price', 'sweetgrid' ); ?></th><td><?php echo esc_html( trim( (string) self::rm( $id, 'price' ) . ' ' . (string) self::rm( $id, 'billing' ) ) ); ?></td></tr>
			<?php if ( '' !== (string) self::rm( $id, 'about' ) ) : ?>
				<tr><th><?php esc_html_e( 'About their business', 'sweetgrid' ); ?></th><td><?php echo nl2br( esc_html( (string) self::rm( $id, 'about' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
			<?php endif; ?>
			<tr><th><?php esc_html_e( 'Message', 'sweetgrid' ); ?></th><td><?php echo '' !== (string) self::rm( $id, 'message' ) ? nl2br( esc_html( (string) self::rm( $id, 'message' ) ) ) : '<span class="description">—</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
			<tr><th><?php esc_html_e( 'Emails', 'sweetgrid' ); ?></th><td>
				<?php esc_html_e( 'Client:', 'sweetgrid' ); ?> <?php echo $flag( (string) self::rm( $id, 'sent_client', '0' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?> &nbsp;
				<?php esc_html_e( 'You:', 'sweetgrid' ); ?> <?php echo $flag( (string) self::rm( $id, 'sent_owner', '0' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?> &nbsp;
				<?php esc_html_e( 'PDF:', 'sweetgrid' ); ?> <?php echo '1' === (string) self::rm( $id, 'pdf_ok', '0' ) ? '<span class="sgp-ok">&#10003;</span>' : '<span class="sgp-bad">&#10007;</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</td></tr>
		</table>
		<p class="sgr-actions">
			<a class="button button-primary" href="<?php echo esc_url( $pdf_url ); ?>"><?php esc_html_e( 'Download invoice PDF', 'sweetgrid' ); ?></a>
			<a class="button" href="<?php echo esc_url( $re_cl ); ?>"><?php esc_html_e( 'Resend invoice to client', 'sweetgrid' ); ?></a>
			<a class="button" href="<?php echo esc_url( $re_ow ); ?>"><?php esc_html_e( 'Resend copy to me', 'sweetgrid' ); ?></a>
		</p>
		<?php
	}

	public function render_followup_box( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_REQ, 'sgr_nonce' );
		$status = (string) self::rm( $post->ID, 'status', 'new' );
		?>
		<p>
			<label for="sgr_status"><strong><?php esc_html_e( 'Status', 'sweetgrid' ); ?></strong></label>
			<select id="sgr_status" name="sgr_status" class="widefat">
				<?php foreach ( self::statuses() as $val => $label ) : ?>
					<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $status, $val ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="sgr_notes"><strong><?php esc_html_e( 'Private notes', 'sweetgrid' ); ?></strong></label>
			<textarea id="sgr_notes" name="sgr_notes" rows="6" class="widefat"><?php echo esc_textarea( (string) self::rm( $post->ID, 'notes' ) ); ?></textarea>
		</p>
		<p class="description"><?php esc_html_e( 'Only you can see these. Click Update to save.', 'sweetgrid' ); ?></p>
		<?php
	}

	public function save_request( int $post_id, \WP_Post $post ): void {
		if ( ! isset( $_POST['sgr_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sgr_nonce'] ) ), self::NONCE_REQ ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$status = isset( $_POST['sgr_status'] ) ? sanitize_key( wp_unslash( $_POST['sgr_status'] ) ) : 'new';
		if ( isset( self::statuses()[ $status ] ) ) {
			update_post_meta( $post_id, '_sgr_status', $status );
		}
		$notes = isset( $_POST['sgr_notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['sgr_notes'] ) ) : '';
		if ( '' === $notes ) {
			delete_post_meta( $post_id, '_sgr_notes' );
		} else {
			update_post_meta( $post_id, '_sgr_notes', $notes );
		}
	}

	/* ---- Actions (download / resend) ------------------------------------ */

	private function request_id_from_get( string $nonce_prefix ): int {
		$id = isset( $_GET['request'] ) ? absint( $_GET['request'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $id || Packages::REQUEST_TYPE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'sweetgrid' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( $nonce_prefix . $id );
		return $id;
	}

	public function handle_pdf(): void {
		$id    = $this->request_id_from_get( 'sgpk_pdf_' );
		$d     = Invoice::data( $id );
		$bytes = Invoice::pdf( $d );
		if ( is_wp_error( $bytes ) ) {
			wp_die( esc_html( 'Could not create the PDF: ' . $bytes->get_error_message() ) );
		}
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="Invoice-' . sanitize_file_name( $d['invoice'] ) . '.pdf"' );
		header( 'Content-Length: ' . strlen( $bytes ) );
		echo $bytes; // phpcs:ignore WordPress.Security.EscapeOutput -- binary PDF.
		exit;
	}

	public function handle_resend(): void {
		$id = $this->request_id_from_get( 'sgpk_resend_' );
		$to = isset( $_GET['to'] ) && 'owner' === $_GET['to'] ? 'owner' : 'client'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$sent = Invoice::deliver( Invoice::data( $id ), $to );
		$ok   = 'owner' === $to ? $sent['owner'] : $sent['client'];
		if ( $ok ) {
			update_post_meta( $id, '_sgr_sent_' . $to, '1' );
		}

		wp_safe_redirect( add_query_arg( [ 'sgpk_resent' => $ok ? '1' : '0' ], (string) get_edit_post_link( $id, 'raw' ) ) );
		exit;
	}

	public function notices(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['sgpk_resent'] ) ) {
			$ok = '1' === $_GET['sgpk_resent'];
			printf(
				'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
				esc_attr( $ok ? 'success' : 'error' ),
				esc_html( $ok ? __( 'Invoice email sent.', 'sweetgrid' ) : __( 'The email could not be sent. Check your SMTP / email settings.', 'sweetgrid' ) )
			);
		}
		if ( isset( $_GET['sgpk_test'] ) ) {
			$ok  = '1' === $_GET['sgpk_test'];
			$pdf = isset( $_GET['sgpk_pdf'] ) && '1' === $_GET['sgpk_pdf'];
			if ( $ok ) {
				$msg = $pdf ? __( 'Sample invoice sent, with the PDF attached. Check your inbox (and spam).', 'sweetgrid' ) : __( 'Sample email sent, but the PDF could not be created on this server. Check that the PHP "dom" and "mbstring" extensions are enabled.', 'sweetgrid' );
			} else {
				$msg = __( 'The sample email could not be sent. Install and connect an SMTP plugin (Brevo or WP Mail SMTP), then try again.', 'sweetgrid' );
			}
			printf(
				'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
				esc_attr( $ok && $pdf ? 'success' : ( $ok ? 'warning' : 'error' ) ),
				esc_html( $msg )
			);
		}
		// phpcs:enable
	}
}
