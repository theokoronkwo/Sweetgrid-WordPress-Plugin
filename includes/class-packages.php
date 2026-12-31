<?php
namespace CEW;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Packages module (bundled in Sweetgrid since v3.5.0).
 *
 * Data model
 * - Package group  (taxonomy `sg_package_group`): Website and Web Application,
 *   SEO and Digital Marketing, Branding and Printing, Managed Care, and any
 *   group you add later. Every group gets its own shortcode automatically.
 * - Package        (post type `sg_package`): name, tagline, price, billing,
 *   "most popular" toggle, button settings, and a list of feature rows.
 * - Request        (post type `sg_pkg_request`): a saved visitor request.
 *
 * The comparison table is BUILT from the feature rows entered in each
 * package: rows are matched by name across the packages of a group, and a
 * package that does not list a row shows it as "not included".
 *
 * Rendering (cards, table, request popup) lives here; the admin screens are
 * in class-packages-admin.php, the request flow in class-package-requests.php
 * and the invoice/PDF in class-invoice.php.
 */
final class Packages {

	const POST_TYPE    = 'sg_package';
	const TAXONOMY     = 'sg_package_group';
	const REQUEST_TYPE = 'sg_pkg_request';
	const OPTION       = 'sweetgrid_packages_settings';

	private static ?Packages $instance = null;

	/** Set when a request-form button is printed, so the popup is added once in the footer. */
	private static bool $needs_modal = false;

	public static function instance(): Packages {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', [ $this, 'register_types' ], 5 );
		add_action( 'init', [ $this, 'maybe_seed' ], 20 );
		add_action( 'init', [ $this, 'register_shortcodes' ], 30 );

		add_action( 'wp_enqueue_scripts', [ $this, 'register_assets' ], 5 );
		add_action( 'elementor/frontend/after_register_scripts', [ $this, 'register_assets' ] );
		add_action( 'elementor/frontend/after_register_styles', [ $this, 'register_assets' ] );
		add_action( 'wp_footer', [ $this, 'print_modal' ], 20 );

		add_shortcode( 'sweetgrid_packages', [ $this, 'shortcode' ] );

		Packages_Admin::instance();
		Packages_Setup::instance();
		Package_Requests::instance();
	}

	/* =====================================================================
	 * Types
	 * ================================================================== */

	public function register_types(): void {
		register_post_type(
			self::POST_TYPE,
			[
				'labels'              => [
					'name'               => esc_html__( 'Packages', 'sweetgrid' ),
					'singular_name'      => esc_html__( 'Package', 'sweetgrid' ),
					'menu_name'          => esc_html__( 'Packages', 'sweetgrid' ),
					'all_items'          => esc_html__( 'All Packages', 'sweetgrid' ),
					'add_new'            => esc_html__( 'Add Package', 'sweetgrid' ),
					'add_new_item'       => esc_html__( 'Add New Package', 'sweetgrid' ),
					'edit_item'          => esc_html__( 'Edit Package', 'sweetgrid' ),
					'new_item'           => esc_html__( 'New Package', 'sweetgrid' ),
					'search_items'       => esc_html__( 'Search Packages', 'sweetgrid' ),
					'not_found'          => esc_html__( 'No packages found.', 'sweetgrid' ),
					'not_found_in_trash' => esc_html__( 'No packages found in Trash.', 'sweetgrid' ),
					'enter_title_here'   => esc_html__( 'Package name, e.g. Business Website', 'sweetgrid' ),
				],
				'public'              => false,
				'show_ui'             => true,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'exclude_from_search' => true,
				'menu_position'       => 22,
				'menu_icon'           => 'dashicons-money-alt',
				'supports'            => [ 'title', 'page-attributes' ],
				'taxonomies'          => [ self::TAXONOMY ],
			]
		);

		register_taxonomy(
			self::TAXONOMY,
			self::POST_TYPE,
			[
				'labels'            => [
					'name'          => esc_html__( 'Package Groups', 'sweetgrid' ),
					'singular_name' => esc_html__( 'Package Group', 'sweetgrid' ),
					'menu_name'     => esc_html__( 'Groups', 'sweetgrid' ),
					'all_items'     => esc_html__( 'All Groups', 'sweetgrid' ),
					'edit_item'     => esc_html__( 'Edit Group', 'sweetgrid' ),
					'add_new_item'  => esc_html__( 'Add New Group', 'sweetgrid' ),
					'search_items'  => esc_html__( 'Search Groups', 'sweetgrid' ),
				],
				'hierarchical'      => true,
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => false,
				'meta_box_cb'       => false, // We render our own single-choice "Group" select.
			]
		);

		register_post_type(
			self::REQUEST_TYPE,
			[
				'labels'              => [
					'name'               => esc_html__( 'Requests', 'sweetgrid' ),
					'singular_name'      => esc_html__( 'Request', 'sweetgrid' ),
					'menu_name'          => esc_html__( 'Requests', 'sweetgrid' ),
					'all_items'          => esc_html__( 'Requests', 'sweetgrid' ),
					'edit_item'          => esc_html__( 'Package Request', 'sweetgrid' ),
					'search_items'       => esc_html__( 'Search Requests', 'sweetgrid' ),
					'not_found'          => esc_html__( 'No requests yet.', 'sweetgrid' ),
					'not_found_in_trash' => esc_html__( 'No requests in Trash.', 'sweetgrid' ),
				],
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'edit.php?post_type=' . self::POST_TYPE,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'supports'            => [ 'title' ],
				'capability_type'     => 'post',
				'capabilities'        => [ 'create_posts' => 'do_not_allow' ],
				'map_meta_cap'        => true,
			]
		);
	}

	/** Four starter groups, created once. */
	private static function default_groups(): array {
		return [
			[ 'Website and Web Application', 'website' ],
			[ 'SEO and Digital Marketing', 'seo-marketing' ],
			[ 'Branding and Printing', 'branding-printing' ],
			[ 'Managed Care', 'managed-care' ],
		];
	}

	public function maybe_seed(): void {
		if ( get_option( 'sweetgrid_pk_seeded' ) ) {
			return;
		}
		foreach ( self::default_groups() as $g ) {
			if ( ! term_exists( $g[1], self::TAXONOMY ) ) {
				wp_insert_term( $g[0], self::TAXONOMY, [ 'slug' => $g[1] ] );
			}
		}
		update_option( 'sweetgrid_pk_seeded', 1 );
	}

	/* =====================================================================
	 * Settings
	 * ================================================================== */

	public static function default_settings(): array {
		return [
			'business_name'   => (string) get_bloginfo( 'name' ),
			'logo_id'         => 0,
			'address'         => '',
			'phone'           => '',
			'email'           => (string) get_option( 'admin_email' ),
			'website'         => (string) home_url(),
			'payment_details' => '',
			'invoice_notes'   => '',
			'invoice_prefix'  => 'INV-',
			'valid_days'      => 14,
			'whatsapp'        => '',
			'notify_email'    => (string) get_option( 'admin_email' ),
			'default_action'  => 'form',
			'contact_page_id' => 0,
			'button_label'    => 'Get started',
			'popular_label'   => 'Most popular',
			'packages_page_id' => 0,
			'msg_template'    => "Hello, I'm interested in the {package} package ({price}). Please contact me with more details.",
			'wa_template'     => "Hello {business}, I just requested the *{package}* package ({price}).\nInvoice: {invoice}\n\nName: {name}\nBusiness: {client_business}\nPhone: {phone}\nEmail: {email}\n\nAbout my business: {about}\n\nMessage: {message}",
			'success_text'    => 'Thank you! Your request has been received and your invoice is on its way to your email.',
			'rate_limit'      => 5,
			'min_seconds'     => 3,
		];
	}

	public static function get_settings(): array {
		$saved = get_option( self::OPTION, [] );
		$saved = is_array( $saved ) ? $saved : [];
		$out   = array_merge( self::default_settings(), $saved );
		// Settings saved by v3.5 stored the old default WhatsApp message. If it was never edited, move it to the new default (which adds the client's business details).
		$old_wa = "Hello {business}, I just requested the *{package}* package ({price}).\nInvoice: {invoice}\n\nName: {name}\nPhone: {phone}\nEmail: {email}\n\nMessage: {message}";
		if ( trim( str_replace( "\r\n", "\n", (string) $out['wa_template'] ) ) === $old_wa ) {
			$out['wa_template'] = self::default_settings()['wa_template'];
		}
		// Empty strings for required-ish text fall back to defaults.
		foreach ( [ 'business_name', 'invoice_prefix', 'button_label', 'popular_label', 'msg_template', 'wa_template', 'success_text' ] as $k ) {
			if ( '' === trim( (string) $out[ $k ] ) ) {
				$out[ $k ] = self::default_settings()[ $k ];
			}
		}
		return $out;
	}

	/* =====================================================================
	 * Assets
	 * ================================================================== */

	public function register_assets(): void {
		wp_register_style( 'sweetgrid-packages', CEW_PLUGIN_URL . 'assets/css/packages.css', [], CEW_VERSION );
		wp_register_script( 'sweetgrid-packages', CEW_PLUGIN_URL . 'assets/js/packages.js', [], CEW_VERSION, true );

		$s = self::get_settings();
		wp_localize_script(
			'sweetgrid-packages',
			'sgPackages',
			[
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'msgTemplate' => (string) $s['msg_template'],
				'i18n'        => [
					'sending' => esc_html__( 'Sending…', 'sweetgrid' ),
					'send'    => esc_html__( 'Send request', 'sweetgrid' ),
					'error'   => esc_html__( 'Something went wrong. Please try again, or contact us on WhatsApp.', 'sweetgrid' ),
					'network' => esc_html__( 'We could not reach the server. Please check your connection and try again.', 'sweetgrid' ),
				],
			]
		);
	}

	private static function enqueue_front(): void {
		wp_enqueue_style( 'sweetgrid-packages' );
		wp_enqueue_script( 'sweetgrid-packages' );
	}

	/* =====================================================================
	 * Data access
	 * ================================================================== */

	/** @return \WP_Term[] */
	public static function get_groups(): array {
		$terms = get_terms(
			[
				'taxonomy'   => self::TAXONOMY,
				'hide_empty' => false,
				'orderby'    => 'term_id',
				'order'      => 'ASC',
			]
		);
		return is_wp_error( $terms ) ? [] : $terms;
	}

	public static function get_group( string $slug ): ?\WP_Term {
		$term = get_term_by( 'slug', sanitize_title( $slug ), self::TAXONOMY );
		return ( $term instanceof \WP_Term ) ? $term : null;
	}

	public static function shortcode_for( string $slug ): string {
		return '[sweetgrid_packages_' . self::slug_to_tag( $slug ) . ']';
	}

	private static function slug_to_tag( string $slug ): string {
		return preg_replace( '/[^a-z0-9_]/', '_', strtolower( $slug ) );
	}

	public static function billing_label( string $type, string $custom ): string {
		switch ( $type ) {
			case 'one-time':
				return __( 'one-time', 'sweetgrid' );
			case 'month':
				return __( '/ month', 'sweetgrid' );
			case 'quarter':
				return __( '/ quarter', 'sweetgrid' );
			case 'year':
				return __( '/ year', 'sweetgrid' );
			case 'project':
				return __( 'per project', 'sweetgrid' );
			case 'custom':
				return trim( $custom );
		}
		return '';
	}

	private static function meta( int $post_id, string $key, $default = '' ) {
		$v = get_post_meta( $post_id, '_sgp_' . $key, true );
		return ( '' === $v || null === $v || false === $v ) ? $default : $v;
	}

	/** Normalised view of one package. */
	public static function package_data( \WP_Post $p ): array {
		$id   = (int) $p->ID;
		$rows = self::meta( $id, 'rows', [] );
		$rows = is_array( $rows ) ? $rows : [];

		$group = '';
		$terms = get_the_terms( $id, self::TAXONOMY );
		if ( is_array( $terms ) && ! empty( $terms ) ) {
			$group = $terms[0]->name;
		}

		return [
			'id'        => $id,
			'name'      => get_the_title( $id ),
			'group'     => $group,
			'tagline'   => (string) self::meta( $id, 'tagline' ),
			'price'     => (string) self::meta( $id, 'price' ),
			'price_old' => (string) self::meta( $id, 'price_old' ),
			'billing'   => self::billing_label( (string) self::meta( $id, 'billing_type' ), (string) self::meta( $id, 'billing_custom' ) ),
			'popular'   => '1' === (string) self::meta( $id, 'popular' ),
			'badge'     => (string) self::meta( $id, 'badge' ),
			'action'    => (string) self::meta( $id, 'btn_action' ),
			'btn_label' => (string) self::meta( $id, 'btn_label' ),
			'btn_url'   => (string) self::meta( $id, 'btn_url' ),
			'rows'      => $rows,
		];
	}

	/** @return array[] package_data() for each published package in a group, in order. */
	public static function get_packages( string $group_slug ): array {
		$q = new \WP_Query(
			[
				'post_type'           => self::POST_TYPE,
				'post_status'         => 'publish',
				'posts_per_page'      => -1,
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
				'orderby'             => [ 'menu_order' => 'ASC', 'date' => 'ASC' ],
				'tax_query'           => [
					[
						'taxonomy' => self::TAXONOMY,
						'field'    => 'slug',
						'terms'    => sanitize_title( $group_slug ),
					],
				],
			]
		);
		$out = [];
		foreach ( $q->posts as $p ) {
			$out[] = self::package_data( $p );
		}
		wp_reset_postdata();
		return $out;
	}

	/** One published package by ID, or null. */
	public static function get_package( int $id ): ?array {
		$p = get_post( $id );
		if ( ! $p || self::POST_TYPE !== $p->post_type || 'publish' !== $p->post_status ) {
			return null;
		}
		return self::package_data( $p );
	}

	/* =====================================================================
	 * Comparison table logic
	 * ================================================================== */

	private static function row_key( string $name ): string {
		$name = trim( preg_replace( '/\s+/u', ' ', $name ) );
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $name, 'UTF-8' ) : strtolower( $name );
	}

	/**
	 * Merge the feature rows of several packages into one table.
	 *
	 * Rows are matched by name (case and spacing ignored). Order follows the
	 * first package; a row that first appears in a later package is inserted
	 * right after the row that precedes it in that package, so the table
	 * reads naturally instead of dumping extras at the bottom.
	 *
	 * @param array[] $packages package_data() arrays.
	 * @return array[] [ [ label, section, cells => [ index => [ type, text ] ] ], ... ]
	 */
	public static function comparison( array $packages ): array {
		$order = []; // list of keys.
		$info  = []; // key => [ label, section ].
		$cells = []; // key => [ pkgIndex => [ type, text ] ].

		foreach ( array_values( $packages ) as $i => $pkg ) {
			$ptr = -1;
			foreach ( (array) $pkg['rows'] as $r ) {
				$name = isset( $r['name'] ) ? trim( (string) $r['name'] ) : '';
				if ( '' === $name ) {
					continue;
				}
				$key = self::row_key( $name );

				if ( ! isset( $info[ $key ] ) ) {
					array_splice( $order, $ptr + 1, 0, [ $key ] );
					$info[ $key ] = [
						'label'   => $name,
						'section' => isset( $r['section'] ) ? trim( (string) $r['section'] ) : '',
					];
				}

				$type = isset( $r['type'] ) ? (string) $r['type'] : 'yes';
				$text = isset( $r['text'] ) ? trim( (string) $r['text'] ) : '';
				if ( ! isset( $cells[ $key ][ $i ] ) ) {
					$cells[ $key ][ $i ] = [ 'type' => $type, 'text' => $text ];
				}

				$found = array_search( $key, $order, true );
				$ptr   = ( false === $found ) ? $ptr : (int) $found;
			}
		}

		$rows = [];
		foreach ( $order as $key ) {
			$rows[] = [
				'label'   => $info[ $key ]['label'],
				'section' => $info[ $key ]['section'],
				'cells'   => $cells[ $key ] ?? [],
			];
		}
		return $rows;
	}

	/** Rows to list on a pricing card: flagged rows, or a sensible fallback. */
	private static function card_rows( array $pkg ): array {
		$flagged = [];
		foreach ( (array) $pkg['rows'] as $r ) {
			if ( ! empty( $r['card'] ) && '' !== trim( (string) ( $r['name'] ?? '' ) ) ) {
				$flagged[] = $r;
			}
		}
		if ( ! empty( $flagged ) ) {
			return $flagged;
		}
		$fallback = [];
		foreach ( (array) $pkg['rows'] as $r ) {
			if ( '' !== trim( (string) ( $r['name'] ?? '' ) ) && isset( $r['type'] ) && 'no' !== $r['type'] ) {
				$fallback[] = $r;
			}
			if ( count( $fallback ) >= 8 ) {
				break;
			}
		}
		return $fallback;
	}

	/* =====================================================================
	 * Rendering
	 * ================================================================== */

	private static function icon_yes(): string {
		return '<svg class="sg-pk__ic" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false"><path d="M3 8.5l3.2 3.2L13 4.8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	}

	private static function wa_link( string $text ): string {
		$s      = self::get_settings();
		$digits = preg_replace( '/\D+/', '', (string) $s['whatsapp'] );
		if ( '' === $digits ) {
			return '';
		}
		return 'https://wa.me/' . $digits . ( '' !== $text ? '?text=' . rawurlencode( $text ) : '' );
	}

	/**
	 * The call-to-action for a package: opens the request popup, links
	 * straight to WhatsApp, or goes to a page, depending on settings.
	 */
	public static function button_html( array $pkg, string $extra_class = '' ): string {
		$s      = self::get_settings();
		$action = '' !== $pkg['action'] ? $pkg['action'] : (string) $s['default_action'];
		$label  = '' !== $pkg['btn_label'] ? $pkg['btn_label'] : (string) $s['button_label'];
		$class  = 'sg-pk__btn' . ( $pkg['popular'] ? ' is-popular' : '' ) . ( '' !== $extra_class ? ' ' . $extra_class : '' );
		$sr     = '<span class="sg-sr-only"> ' . esc_html( $pkg['name'] ) . '</span>';

		if ( 'whatsapp' === $action ) {
			$text = sprintf(
				/* translators: 1: business name, 2: package name, 3: price */
				'Hello %1$s, I am interested in the %2$s package%3$s. Please send me more details.',
				$s['business_name'],
				$pkg['name'],
				'' !== $pkg['price'] ? ' (' . $pkg['price'] . ')' : ''
			);
			$url = self::wa_link( $text );
			if ( '' !== $url ) {
				return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $label ) . $sr . '</a>';
			}
			$action = 'form'; // No WhatsApp number set: fall back to the form.
		}

		if ( 'page' === $action ) {
			$url = '' !== $pkg['btn_url'] ? $pkg['btn_url'] : ( (int) $s['contact_page_id'] ? (string) get_permalink( (int) $s['contact_page_id'] ) : '' );
			if ( '' !== $url ) {
				$url = add_query_arg(
					[
						'package' => rawurlencode( $pkg['name'] ),
						'price'   => rawurlencode( $pkg['price'] ),
					],
					$url
				);
				return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . $sr . '</a>';
			}
		}

		self::$needs_modal = true;
		return '<button type="button" class="' . esc_attr( $class ) . '" data-sg-pk-open data-package-id="' . (int) $pkg['id'] . '" data-package-name="' . esc_attr( $pkg['name'] ) . '" data-package-price="' . esc_attr( trim( $pkg['price'] . ' ' . $pkg['billing'] ) ) . '">' . esc_html( $label ) . $sr . '</button>';
	}

	private static function price_html( array $pkg ): string {
		if ( '' === $pkg['price'] ) {
			return '';
		}
		$html = '<div class="sg-pk__price">';
		if ( '' !== $pkg['price_old'] ) {
			$html .= '<s class="sg-pk__old"><span class="sg-sr-only">' . esc_html__( 'Was', 'sweetgrid' ) . ' </span>' . esc_html( $pkg['price_old'] ) . '</s> ';
		}
		$html .= '<span class="sg-pk__amount">' . esc_html( $pkg['price'] ) . '</span>';
		if ( '' !== $pkg['billing'] ) {
			$html .= ' <span class="sg-pk__per">' . esc_html( $pkg['billing'] ) . '</span>';
		}
		return $html . '</div>';
	}

	private static function badge_html( array $pkg ): string {
		if ( ! $pkg['popular'] ) {
			return '';
		}
		$s     = self::get_settings();
		$label = '' !== $pkg['badge'] ? $pkg['badge'] : (string) $s['popular_label'];
		return '<span class="sg-pk__badge">' . esc_html( $label ) . '</span>';
	}

	public static function cards_html( array $packages ): string {
		$html = '<div class="sg-pk__cards" data-count="' . count( $packages ) . '" style="--sg-pk-count:' . count( $packages ) . '">';
		foreach ( $packages as $pkg ) {
			$html .= '<article class="sg-pk__card' . ( $pkg['popular'] ? ' is-popular' : '' ) . '">';
			$html .= self::badge_html( $pkg );
			$html .= '<h3 class="sg-pk__name">' . esc_html( $pkg['name'] ) . '</h3>';
			$html .= self::price_html( $pkg );
			if ( '' !== $pkg['tagline'] ) {
				$html .= '<p class="sg-pk__tag">' . esc_html( $pkg['tagline'] ) . '</p>';
			}

			$rows = self::card_rows( $pkg );
			if ( ! empty( $rows ) ) {
				$html .= '<ul class="sg-pk__feats">';
				foreach ( $rows as $r ) {
					$type = isset( $r['type'] ) ? (string) $r['type'] : 'yes';
					$name = (string) $r['name'];
					$text = isset( $r['text'] ) ? trim( (string) $r['text'] ) : '';
					if ( 'no' === $type ) {
						$html .= '<li class="is-off"><span class="sg-pk__x" aria-hidden="true">&times;</span><span class="sg-sr-only">' . esc_html__( 'Not included:', 'sweetgrid' ) . ' </span>' . esc_html( $name ) . '</li>';
					} elseif ( 'text' === $type && '' !== $text ) {
						$html .= '<li>' . self::icon_yes() . '<span><strong>' . esc_html( $text ) . '</strong> ' . esc_html( $name ) . '</span></li>';
					} else {
						$html .= '<li>' . self::icon_yes() . '<span>' . esc_html( $name ) . '</span></li>';
					}
				}
				$html .= '</ul>';
			}

			$html .= '<div class="sg-pk__cta">' . self::button_html( $pkg ) . '</div>';
			$html .= '</article>';
		}
		return $html . '</div>';
	}

	private static function cell_html( ?array $cell = null ): string {
		if ( null === $cell || 'no' === ( $cell['type'] ?? 'no' ) ) {
			return '<span class="sg-pk__x" aria-hidden="true">&mdash;</span><span class="sg-sr-only">' . esc_html__( 'Not included', 'sweetgrid' ) . '</span>';
		}
		if ( 'text' === $cell['type'] && '' !== $cell['text'] ) {
			return '<span class="sg-pk__val">' . esc_html( $cell['text'] ) . '</span>';
		}
		return self::icon_yes() . '<span class="sg-sr-only">' . esc_html__( 'Included', 'sweetgrid' ) . '</span>';
	}

	public static function table_html( array $packages, string $title = '', string $corner = '' ): string {
		$rows = self::comparison( $packages );
		if ( empty( $rows ) ) {
			return '';
		}
		$cols = count( $packages );

		$html = '<div class="sg-pk__compare">';
		if ( '' !== $title ) {
			$html .= '<h2 class="sg-pk__compare-title">' . esc_html( $title ) . '</h2>';
		}
		$html .= '<div class="sg-pk__scroll" role="region" tabindex="0" aria-label="' . esc_attr( '' !== $title ? $title : __( 'Package comparison', 'sweetgrid' ) ) . '">';
		$html .= '<table class="sg-pk__table"><thead><tr><th scope="col" class="sg-pk__corner">' . esc_html( '' !== $corner ? $corner : __( 'Package features', 'sweetgrid' ) ) . '</th>';
		foreach ( $packages as $pkg ) {
			$html .= '<th scope="col" class="' . ( $pkg['popular'] ? 'is-popular' : '' ) . '">' . self::badge_html( $pkg ) . '<span class="sg-pk__th-name">' . esc_html( $pkg['name'] ) . '</span>';
			if ( '' !== $pkg['price'] ) {
				$html .= '<span class="sg-pk__th-price">' . esc_html( trim( $pkg['price'] . ' ' . $pkg['billing'] ) ) . '</span>';
			}
			$html .= '</th>';
		}
		$html .= '</tr></thead><tbody>';

		$section = null;
		foreach ( $rows as $row ) {
			if ( $row['section'] !== $section && '' !== $row['section'] ) {
				$html .= '<tr class="sg-pk__section"><th scope="colgroup" colspan="' . ( $cols + 1 ) . '">' . esc_html( $row['section'] ) . '</th></tr>';
			}
			$section = $row['section'];

			$html .= '<tr><th scope="row">' . esc_html( $row['label'] ) . '</th>';
			foreach ( $packages as $i => $pkg ) {
				$html .= '<td class="' . ( $pkg['popular'] ? 'is-popular' : '' ) . '">' . self::cell_html( $row['cells'][ $i ] ?? null ) . '</td>';
			}
			$html .= '</tr>';
		}

		$html .= '</tbody><tfoot><tr><td class="sg-pk__corner"></td>';
		foreach ( $packages as $pkg ) {
			$html .= '<td class="' . ( $pkg['popular'] ? 'is-popular' : '' ) . '">' . self::button_html( $pkg, 'sg-pk__btn--table' ) . '</td>';
		}
		$html .= '</tr></tfoot></table></div></div>';

		return $html;
	}

	/**
	 * A whole group: pricing cards and/or comparison table.
	 *
	 * @param array $a group (slug), view (all|cards|table), title, show_title, corner.
	 */
	public static function render_group( string $slug, array $a = [] ): string {
		$a = array_merge(
			[
				'view'       => 'all',
				'title'      => __( 'Compare packages', 'sweetgrid' ),
				'show_title' => 'yes',
				'corner'     => '',
				'class'      => '',
			],
			$a
		);

		$group = self::get_group( $slug );
		if ( ! $group ) {
			return current_user_can( 'edit_posts' )
				? '<p class="sg-pk__notice">' . esc_html__( 'Sweetgrid Packages: that package group was not found. Check the group in Packages → Groups.', 'sweetgrid' ) . '</p>'
				: '';
		}

		$packages = self::get_packages( $group->slug );
		if ( empty( $packages ) ) {
			return current_user_can( 'edit_posts' )
				? '<p class="sg-pk__notice">' . esc_html__( 'Sweetgrid Packages: this group has no published packages yet.', 'sweetgrid' ) . '</p>'
				: '';
		}

		self::enqueue_front();

		$view  = in_array( $a['view'], [ 'all', 'cards', 'table' ], true ) ? $a['view'] : 'all';
		$title = ( 'no' === strtolower( (string) $a['show_title'] ) ) ? '' : (string) $a['title'];

		$extra = '';
		if ( '' !== (string) $a['class'] ) {
			$extra = ' ' . esc_attr( implode( ' ', array_map( 'sanitize_html_class', explode( ' ', (string) $a['class'] ) ) ) );
		}

		$html = '<div class="sg-pk' . $extra . '" data-group="' . esc_attr( $group->slug ) . '">';
		if ( 'all' === $view || 'cards' === $view ) {
			$html .= self::cards_html( $packages );
		}
		if ( 'all' === $view || 'table' === $view ) {
			$html .= self::table_html( $packages, $title, (string) $a['corner'] );
		}
		return $html . '</div>';
	}

	/* =====================================================================
	 * Shortcodes
	 * ================================================================== */

	public function shortcode( $atts ): string {
		$atts = shortcode_atts(
			[
				'group'      => '',
				'view'       => 'all',
				'title'      => __( 'Compare packages', 'sweetgrid' ),
				'show_title' => 'yes',
				'corner'     => '',
				'class'      => '',
			],
			$atts,
			'sweetgrid_packages'
		);
		return self::render_group( (string) $atts['group'], $atts );
	}

	/**
	 * One shortcode per group, created automatically from the group's slug:
	 * [sweetgrid_packages_website], [sweetgrid_packages_seo_marketing], ...
	 */
	public function register_shortcodes(): void {
		foreach ( self::get_groups() as $term ) {
			$slug = $term->slug;
			add_shortcode(
				'sweetgrid_packages_' . self::slug_to_tag( $slug ),
				static function ( $atts ) use ( $slug ) {
					$atts = shortcode_atts(
						[
							'view'       => 'all',
							'title'      => __( 'Compare packages', 'sweetgrid' ),
							'show_title' => 'yes',
							'corner'     => '',
							'class'      => '',
						],
						$atts
					);
					return Packages::render_group( $slug, $atts );
				}
			);
		}
	}

	/* =====================================================================
	 * Request popup (printed once in the footer)
	 * ================================================================== */

	public function print_modal(): void {
		if ( ! self::$needs_modal ) {
			return;
		}
		$s = self::get_settings();
		?>
		<div class="sg-pkm" id="sg-pkm" hidden>
			<div class="sg-pkm__backdrop" data-sg-pk-close></div>
			<div class="sg-pkm__dialog" role="dialog" aria-modal="true" aria-labelledby="sg-pkm-title">
				<button type="button" class="sg-pkm__x" data-sg-pk-close aria-label="<?php esc_attr_e( 'Close', 'sweetgrid' ); ?>">&times;</button>

				<div class="sg-pkm__form-view">
					<p class="sg-pkm__eyebrow"><?php esc_html_e( 'Package request', 'sweetgrid' ); ?></p>
					<h2 class="sg-pkm__title" id="sg-pkm-title"></h2>
					<p class="sg-pkm__price"></p>

					<form class="sg-pkm__form" novalidate>
						<input type="hidden" name="action" value="sweetgrid_package_request">
						<input type="hidden" name="package_id" value="">
						<input type="hidden" name="sg_ts" value="">
						<div class="sg-pkm__hp" aria-hidden="true">
							<label>Leave this empty <input type="text" name="sg_hp" tabindex="-1" autocomplete="off"></label>
						</div>

						<p class="sg-pkm__field">
							<label for="sg-pkm-name"><?php esc_html_e( 'Full name', 'sweetgrid' ); ?> <span aria-hidden="true">*</span></label>
							<input type="text" id="sg-pkm-name" name="name" autocomplete="name" required maxlength="100">
						</p>
						<div class="sg-pkm__row">
							<p class="sg-pkm__field">
								<label for="sg-pkm-phone"><?php esc_html_e( 'Phone / WhatsApp', 'sweetgrid' ); ?> <span aria-hidden="true">*</span></label>
								<input type="tel" id="sg-pkm-phone" name="phone" autocomplete="tel" required maxlength="30" inputmode="tel">
							</p>
							<p class="sg-pkm__field">
								<label for="sg-pkm-email"><?php esc_html_e( 'Email', 'sweetgrid' ); ?> <span aria-hidden="true">*</span></label>
								<input type="email" id="sg-pkm-email" name="email" autocomplete="email" required maxlength="120">
							</p>
						</div>
						<p class="sg-pkm__field">
							<label for="sg-pkm-business"><?php esc_html_e( 'Business name', 'sweetgrid' ); ?></label>
							<input type="text" id="sg-pkm-business" name="business" autocomplete="organization" maxlength="120" placeholder="<?php esc_attr_e( 'If you have one', 'sweetgrid' ); ?>">
						</p>
						<p class="sg-pkm__field">
							<label for="sg-pkm-about"><?php esc_html_e( 'Tell us about your business', 'sweetgrid' ); ?></label>
							<textarea id="sg-pkm-about" name="about" rows="3" maxlength="1000" placeholder="<?php esc_attr_e( 'What you do, who your customers are, what you want to achieve online', 'sweetgrid' ); ?>"></textarea>
						</p>
						<p class="sg-pkm__field">
							<label for="sg-pkm-message"><?php esc_html_e( 'Message', 'sweetgrid' ); ?></label>
							<textarea id="sg-pkm-message" name="message" rows="4" maxlength="2000"></textarea>
						</p>

						<p class="sg-pkm__status" role="alert" aria-live="polite"></p>
						<button type="submit" class="sg-pkm__submit"><?php esc_html_e( 'Send request', 'sweetgrid' ); ?></button>
						<p class="sg-pkm__fine">
							<?php
							echo '' !== preg_replace( '/\D+/', '', (string) $s['whatsapp'] )
								? esc_html__( 'We will email you an invoice, then open WhatsApp so we can chat about your project.', 'sweetgrid' )
								: esc_html__( 'We will email you an invoice and get back to you shortly.', 'sweetgrid' );
							?>
						</p>
					</form>
				</div>

				<div class="sg-pkm__done-view" hidden>
					<div class="sg-pkm__tick" aria-hidden="true">
						<svg width="28" height="28" viewBox="0 0 16 16" fill="none"><path d="M3 8.5l3.2 3.2L13 4.8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</div>
					<h2 class="sg-pkm__title"><?php esc_html_e( 'Request sent', 'sweetgrid' ); ?></h2>
					<p class="sg-pkm__done-text"></p>
					<p class="sg-pkm__fine sg-pkm__spam"><?php esc_html_e( 'Cannot see the email? Check your spam folder.', 'sweetgrid' ); ?></p>
					<a class="sg-pkm__submit sg-pkm__wa" href="#" hidden target="_self"><?php esc_html_e( 'Continue on WhatsApp', 'sweetgrid' ); ?></a>
					<button type="button" class="sg-pkm__ghost" data-sg-pk-close><?php esc_html_e( 'Close', 'sweetgrid' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}
}
