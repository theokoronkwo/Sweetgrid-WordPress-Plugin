<?php
namespace CEW;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The visitor's package request, end to end.
 *
 *  popup form  ->  admin-ajax  ->  process():
 *    anti-spam checks -> validate -> save request (post type sg_pkg_request)
 *    -> invoice number -> email invoice PDF to client and owner
 *    -> build the pre-filled WhatsApp link the browser then opens.
 *
 * Anti-spam (no third-party service, and no nonce, so full-page caching
 * cannot break the form):
 *   1. hidden honeypot field,
 *   2. minimum time between opening the popup and sending,
 *   3. per-IP rate limit (default 5 requests / hour),
 *   4. strict validation and length limits,
 *   5. the `sweetgrid_packages_is_spam` filter, so another anti-spam plugin
 *      can veto a submission.
 *
 * The price and package details always come from the database, never from
 * the browser, so a visitor cannot alter what the invoice says.
 */
final class Package_Requests {

	private static ?Package_Requests $instance = null;

	public static function instance(): Package_Requests {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_ajax_nopriv_sweetgrid_package_request', [ $this, 'ajax' ] );
		add_action( 'wp_ajax_sweetgrid_package_request', [ $this, 'ajax' ] );
	}

	/* =====================================================================
	 * Endpoint
	 * ================================================================== */

	public function ajax(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- public form; protected by honeypot, timing and rate limit (a nonce would break on cached pages).
		$input = is_array( $_POST ) ? wp_unslash( $_POST ) : [];
		// phpcs:enable

		$result = self::process( $input, self::client_ip() );

		if ( ! empty( $result['ok'] ) ) {
			wp_send_json_success(
				[
					'message'  => $result['message'],
					'invoice'  => $result['invoice'],
					'whatsapp' => $result['whatsapp'],
					'emailed'  => $result['emailed'],
				]
			);
		}
		wp_send_json_error( [ 'message' => $result['message'] ], isset( $result['status'] ) ? (int) $result['status'] : 400 );
	}

	private static function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return (string) apply_filters( 'sweetgrid_packages_client_ip', $ip );
	}

	/* =====================================================================
	 * Processing
	 * ================================================================== */

	private static function fail( string $message, int $status = 400 ): array {
		return [ 'ok' => false, 'message' => $message, 'status' => $status ];
	}

	/**
	 * @param array  $in Raw (unslashed) form fields.
	 * @param string $ip Visitor IP, for the rate limit only (never stored).
	 */
	public static function process( array $in, string $ip ): array {
		$s = Packages::get_settings();

		// 1. Honeypot. Bots get a fake "success" so they do not retry.
		if ( ! empty( $in['sg_hp'] ) ) {
			return [ 'ok' => true, 'message' => (string) $s['success_text'], 'invoice' => '', 'whatsapp' => '', 'emailed' => true ];
		}

		// 2. Timing: the popup stamps the time it opened.
		$ts  = isset( $in['sg_ts'] ) ? (float) $in['sg_ts'] : 0;
		$now = microtime( true ) * 1000;
		$min = max( 0, (int) $s['min_seconds'] ) * 1000;
		if ( $ts <= 0 || ( $now - $ts ) < $min ) {
			return self::fail( __( 'Please take a moment to fill in the form, then send it again.', 'sweetgrid' ) );
		}
		if ( ( $now - $ts ) > 12 * HOUR_IN_SECONDS * 1000 ) {
			return self::fail( __( 'This form has expired. Please close it, reopen it and try again.', 'sweetgrid' ) );
		}

		// 3. Rate limit per IP.
		$limit = (int) $s['rate_limit'];
		$rl    = '';
		if ( $limit > 0 && '' !== $ip ) {
			$rl    = 'sgpk_rl_' . md5( $ip );
			$count = (int) get_transient( $rl );
			if ( $count >= $limit ) {
				return self::fail( __( 'You have sent several requests recently. Please try again later, or message us on WhatsApp.', 'sweetgrid' ), 429 );
			}
			set_transient( $rl, $count + 1, HOUR_IN_SECONDS );
		}

		// 4. Validate.
		$name    = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( (string) ( $in['name'] ?? '' ) ) ) );
		$email   = sanitize_email( (string) ( $in['email'] ?? '' ) );
		$phone   = trim( preg_replace( '/[^0-9+\-\s().]/', '', (string) ( $in['phone'] ?? '' ) ) );
		$message = trim( sanitize_textarea_field( (string) ( $in['message'] ?? '' ) ) );
		$pkg_id  = isset( $in['package_id'] ) ? absint( $in['package_id'] ) : 0;
		$business = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( (string) ( $in['business'] ?? '' ) ) ) );
		$about    = trim( sanitize_textarea_field( (string) ( $in['about'] ?? '' ) ) );

		if ( '' === $name || mb_strlen( $name ) > 100 ) {
			return self::fail( __( 'Please enter your name.', 'sweetgrid' ) );
		}
		if ( ! is_email( $email ) ) {
			return self::fail( __( 'Please enter a valid email address.', 'sweetgrid' ) );
		}
		if ( strlen( preg_replace( '/\D+/', '', $phone ) ) < 7 || strlen( preg_replace( '/\D+/', '', $phone ) ) > 16 ) {
			return self::fail( __( 'Please enter a valid phone number.', 'sweetgrid' ) );
		}
		if ( mb_strlen( $message ) > 2000 ) {
			$message = mb_substr( $message, 0, 2000 );
		}
		$business = mb_substr( $business, 0, 120 );
		$about    = mb_substr( $about, 0, 1000 );

		$pkg = Packages::get_package( $pkg_id );
		if ( ! $pkg ) {
			return self::fail( __( 'That package is no longer available. Please refresh the page.', 'sweetgrid' ) );
		}

		// 5. Other anti-spam plugins.
		if ( apply_filters( 'sweetgrid_packages_is_spam', false, [ 'name' => $name, 'email' => $email, 'phone' => $phone, 'message' => $message, 'package_id' => $pkg_id ] ) ) {
			return self::fail( __( 'Your request could not be sent. Please contact us on WhatsApp instead.', 'sweetgrid' ), 403 );
		}

		// ---- Save -------------------------------------------------------
		$invoice = self::next_invoice_number( $s );

		$snapshot = [];
		foreach ( (array) $pkg['rows'] as $r ) {
			$rname = trim( (string) ( $r['name'] ?? '' ) );
			$type  = (string) ( $r['type'] ?? 'yes' );
			if ( '' === $rname || 'no' === $type || count( $snapshot ) >= 120 ) {
				continue;
			}
			$snapshot[] = [
				'section' => (string) ( $r['section'] ?? '' ),
				'name'    => $rname,
				'type'    => $type,
				'text'    => (string) ( $r['text'] ?? '' ),
			];
		}

		$req_id = wp_insert_post(
			[
				'post_type'   => Packages::REQUEST_TYPE,
				'post_status' => 'publish',
				'post_title'  => $invoice . ' — ' . $name,
			],
			true
		);
		if ( is_wp_error( $req_id ) || ! $req_id ) {
			return self::fail( __( 'We could not save your request. Please try again or message us on WhatsApp.', 'sweetgrid' ), 500 );
		}

		$meta = [
			'invoice'      => $invoice,
			'package_id'   => $pkg['id'],
			'package_name' => $pkg['name'],
			'group_name'   => $pkg['group'],
			'tagline'      => $pkg['tagline'],
			'price'        => $pkg['price'],
			'billing'      => $pkg['billing'],
			'name'         => $name,
			'phone'        => $phone,
			'email'        => $email,
			'business'     => $business,
			'about'        => $about,
			'message'      => $message,
			'rows'         => $snapshot,
			'status'       => 'new',
		];
		foreach ( $meta as $k => $v ) {
			update_post_meta( $req_id, '_sgr_' . $k, $v );
		}

		// ---- Email (invoice PDF to client + copy to owner) ---------------
		$sent = Invoice::deliver( Invoice::data( (int) $req_id ) );
		update_post_meta( $req_id, '_sgr_sent_client', $sent['client'] ? '1' : '0' );
		update_post_meta( $req_id, '_sgr_sent_owner', $sent['owner'] ? '1' : '0' );
		update_post_meta( $req_id, '_sgr_pdf_ok', $sent['pdf'] ? '1' : '0' );

		do_action( 'sweetgrid_packages_request_created', (int) $req_id, $meta );

		return [
			'ok'       => true,
			'message'  => (string) $s['success_text'],
			'invoice'  => $invoice,
			'whatsapp' => self::whatsapp_url( $s, $pkg, $invoice, $name, $phone, $email, $message, $business, $about ),
			'emailed'  => $sent['client'],
		];
	}

	/* =====================================================================
	 * Invoice numbers
	 * ================================================================== */

	/**
	 * Sequential invoice number: prefix + year + running number, e.g. INV-2026-0007.
	 * A short lock stops two simultaneous requests from taking the same number.
	 */
	private static function next_invoice_number( array $s ): string {
		$lock    = 'sweetgrid_pk_lock';
		$have    = false;
		$tries   = 0;
		while ( $tries < 20 ) {
			if ( add_option( $lock, (string) microtime( true ), '', false ) ) {
				$have = true;
				break;
			}
			$held = (float) get_option( $lock, 0 );
			if ( $held && ( microtime( true ) - $held ) > 5 ) {
				delete_option( $lock ); // Stale lock from a crashed request.
				continue;
			}
			usleep( 100000 );
			$tries++;
		}

		$seq = (int) get_option( 'sweetgrid_pk_seq', 0 ) + 1;
		update_option( 'sweetgrid_pk_seq', $seq, false );
		if ( $have ) {
			delete_option( $lock );
		}

		$prefix = preg_replace( '/[^A-Za-z0-9\-_]/', '', (string) $s['invoice_prefix'] );
		return $prefix . wp_date( 'Y' ) . '-' . str_pad( (string) $seq, 4, '0', STR_PAD_LEFT );
	}

	/* =====================================================================
	 * WhatsApp
	 * ================================================================== */

	/**
	 * The wa.me link with the chat message already written. '' when no
	 * WhatsApp number is set in Packages > Settings.
	 */
	public static function whatsapp_url( array $s, array $pkg, string $invoice, string $name, string $phone, string $email, string $message, string $business = '', string $about = '' ): string {
		$digits = preg_replace( '/\D+/', '', (string) $s['whatsapp'] );
		if ( '' === $digits ) {
			return '';
		}

		$price = trim( $pkg['price'] . ' ' . $pkg['billing'] );

		// A line that mentions the client's business or "about" text is left out when they did not fill it in.
		$optional = [ '{client_business}' => $business, '{about}' => $about ];
		$kept     = [];
		foreach ( explode( "\n", (string) $s['wa_template'] ) as $line ) {
			foreach ( $optional as $placeholder => $value ) {
				if ( false !== strpos( $line, $placeholder ) && '' === trim( $value ) ) {
					continue 2;
				}
			}
			$kept[] = $line;
		}
		$template = trim( (string) preg_replace( "/\n{3,}/", "\n\n", implode( "\n", $kept ) ) );

		$text  = strtr(
			$template,
			[
				'{client_business}' => $business,
				'{about}'           => mb_strlen( $about ) > 400 ? mb_substr( $about, 0, 400 ) . '…' : $about,
				'{business}' => (string) $s['business_name'],
				'{package}'  => $pkg['name'],
				'{group}'    => $pkg['group'],
				'{price}'    => '' !== $price ? $price : '-',
				'{invoice}'  => $invoice,
				'{name}'     => $name,
				'{phone}'    => $phone,
				'{email}'    => $email,
				'{message}'  => mb_strlen( $message ) > 500 ? mb_substr( $message, 0, 500 ) . '…' : $message,
			]
		);

		return 'https://wa.me/' . $digits . '?text=' . rawurlencode( $text );
	}
}
