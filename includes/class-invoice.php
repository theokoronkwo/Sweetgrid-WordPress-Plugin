<?php
namespace CEW;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Invoice for a package request.
 *
 * - data()        gathers everything an invoice needs from a saved request.
 * - body()        the invoice markup (table based, inline styles) shared by
 *                 the emails and the PDF so they always match.
 * - pdf()         renders that markup to a PDF with the bundled Dompdf
 *                 (lib/dompdf), using DejaVu Sans so symbols like the Naira
 *                 sign print correctly.
 * - deliver()     emails the client (PDF attached) and the site owner (a
 *                 copy of the invoice, PDF attached, Reply-To the client).
 *
 * PDFs are generated on demand and never stored publicly: a temporary file
 * is attached to the email and deleted straight after.
 */
final class Invoice {

	const BRAND  = '#0b5563';
	const INK    = '#0b1f26';
	const MUTED  = '#5b6b72';
	const LINE   = '#e1e7ea';
	const SOFT   = '#f2f5f6';
	const ACCENT = '#2fb5a0';

	/* =====================================================================
	 * Data
	 * ================================================================== */

	public static function data( int $req_id ): array {
		$m = static function ( string $key ) use ( $req_id ) {
			return get_post_meta( $req_id, '_sgr_' . $key, true );
		};

		$s    = Packages::get_settings();
		$ts   = (int) get_post_time( 'U', true, $req_id );
		$fmt  = get_option( 'date_format' );
		$rows = $m( 'rows' );

		return [
			'id'          => $req_id,
			'invoice'     => (string) $m( 'invoice' ),
			'date'        => wp_date( $fmt, $ts ),
			'valid_until' => (int) $s['valid_days'] > 0 ? wp_date( $fmt, $ts + (int) $s['valid_days'] * DAY_IN_SECONDS ) : '',
			'name'        => (string) $m( 'name' ),
			'phone'       => (string) $m( 'phone' ),
			'email'       => (string) $m( 'email' ),
			'business'    => (string) $m( 'business' ),
			'about'       => (string) $m( 'about' ),
			'message'     => (string) $m( 'message' ),
			'package'     => (string) $m( 'package_name' ),
			'group'       => (string) $m( 'group_name' ),
			'tagline'     => (string) $m( 'tagline' ),
			'price'       => (string) $m( 'price' ),
			'billing'     => (string) $m( 'billing' ),
			'rows'        => is_array( $rows ) ? $rows : [],
			'settings'    => $s,
		];
	}

	/** Sample data for the "send a test invoice" button. */
	public static function sample_data(): array {
		$s   = Packages::get_settings();
		$fmt = get_option( 'date_format' );
		return [
			'id'          => 0,
			'invoice'     => $s['invoice_prefix'] . wp_date( 'Y' ) . '-TEST',
			'date'        => wp_date( $fmt ),
			'valid_until' => (int) $s['valid_days'] > 0 ? wp_date( $fmt, time() + (int) $s['valid_days'] * DAY_IN_SECONDS ) : '',
			'name'        => 'Sample Client',
			'phone'       => '+234 800 000 0000',
			'email'       => (string) $s['notify_email'],
			'business'    => 'Sample Trading Ltd',
			'about'       => 'We sell home appliances in Port Harcourt and want to start selling online.',
			'message'     => 'This is a sample message so you can see how a client request looks.',
			'package'     => 'Business Website',
			'group'       => 'Website and Web Application',
			'tagline'     => 'Everything a growing business needs online',
			'price'       => "\xE2\x82\xA6" . '250,000',
			'billing'     => 'one-time',
			'rows'        => [
				[ 'section' => 'Design', 'name' => 'Custom pages', 'type' => 'text', 'text' => '8 pages' ],
				[ 'section' => 'Design', 'name' => 'Mobile responsive', 'type' => 'yes', 'text' => '' ],
				[ 'section' => 'Support', 'name' => 'SEO setup', 'type' => 'yes', 'text' => '' ],
				[ 'section' => 'Support', 'name' => 'Support period', 'type' => 'text', 'text' => '3 months' ],
			],
			'settings'    => $s,
		];
	}

	/* =====================================================================
	 * Markup
	 * ================================================================== */

	private static function e( $v ): string {
		return esc_html( (string) $v );
	}

	private static function multiline( string $text ): string {
		return nl2br( esc_html( $text ) );
	}

	private static function logo_src( array $s, bool $pdf ): string {
		$id = (int) $s['logo_id'];
		if ( ! $id ) {
			return '';
		}
		if ( ! $pdf ) {
			return (string) wp_get_attachment_url( $id );
		}
		// Dompdf renders PNG/JPEG; embed as a data URI so no remote fetch is needed.
		$path = get_attached_file( $id );
		$mime = (string) get_post_mime_type( $id );
		if ( ! $path || ! is_readable( $path ) || ! in_array( $mime, [ 'image/png', 'image/jpeg' ], true ) || filesize( $path ) > 1500000 ) {
			return '';
		}
		return 'data:' . $mime . ';base64,' . base64_encode( (string) file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	/**
	 * The invoice itself.
	 */
	public static function body( array $d, bool $pdf = false ): string {
		$s     = $d['settings'];
		$brand = self::BRAND;
		$ink   = self::INK;
		$muted = self::MUTED;
		$line  = self::LINE;
		$soft  = self::SOFT;

		$logo = self::logo_src( $s, $pdf );
		$head_left = '' !== $logo
			? '<img src="' . esc_attr( $logo ) . '" alt="' . esc_attr( $s['business_name'] ) . '" style="max-height:52px;max-width:220px;display:block">'
			: '<div style="font-size:20px;font-weight:bold;color:' . $ink . '">' . self::e( $s['business_name'] ) . '</div>';

		$meta = '<div style="font-size:26px;font-weight:bold;letter-spacing:1px;color:' . $brand . '">INVOICE</div>'
			. '<div style="font-size:12px;color:' . $muted . ';margin-top:6px">No. <strong style="color:' . $ink . '">' . self::e( $d['invoice'] ) . '</strong></div>'
			. '<div style="font-size:12px;color:' . $muted . '">Date: ' . self::e( $d['date'] ) . '</div>';
		if ( '' !== $d['valid_until'] ) {
			$meta .= '<div style="font-size:12px;color:' . $muted . '">Valid until: ' . self::e( $d['valid_until'] ) . '</div>';
		}

		// From / Bill to.
		$from = '<div style="font-size:11px;letter-spacing:1px;color:' . $muted . ';text-transform:uppercase;margin-bottom:6px">From</div>'
			. '<div style="font-size:13px;font-weight:bold;color:' . $ink . '">' . self::e( $s['business_name'] ) . '</div>';
		foreach ( [ 'address' => true, 'phone' => false, 'email' => false, 'website' => false ] as $key => $multi ) {
			if ( '' !== trim( (string) $s[ $key ] ) ) {
				$from .= '<div style="font-size:12px;color:' . $muted . ';line-height:1.5">' . ( $multi ? self::multiline( (string) $s[ $key ] ) : self::e( $s[ $key ] ) ) . '</div>';
			}
		}

		$to = '<div style="font-size:11px;letter-spacing:1px;color:' . $muted . ';text-transform:uppercase;margin-bottom:6px">Billed to</div>'
			. '<div style="font-size:13px;font-weight:bold;color:' . $ink . '">' . self::e( $d['name'] ) . '</div>'
			. ( '' !== trim( (string) $d['business'] ) ? '<div style="font-size:12px;color:' . $ink . ';line-height:1.5">' . self::e( $d['business'] ) . '</div>' : '' )
			. '<div style="font-size:12px;color:' . $muted . ';line-height:1.5">' . self::e( $d['phone'] ) . '</div>'
			. '<div style="font-size:12px;color:' . $muted . ';line-height:1.5">' . self::e( $d['email'] ) . '</div>';

		// Item.
		$desc = '<div style="font-size:14px;font-weight:bold;color:' . $ink . '">' . self::e( $d['package'] ) . '</div>';
		if ( '' !== $d['group'] ) {
			$desc .= '<div style="font-size:12px;color:' . $muted . ';margin-top:2px">' . self::e( $d['group'] ) . '</div>';
		}
		if ( '' !== $d['tagline'] ) {
			$desc .= '<div style="font-size:12px;color:' . $muted . ';margin-top:2px">' . self::e( $d['tagline'] ) . '</div>';
		}

		$items = '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin-top:22px">'
			. '<tr style="background:' . $ink . '">'
			. '<td style="padding:10px 12px;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#ffffff">Package</td>'
			. '<td style="padding:10px 12px;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#ffffff;width:22%">Billing</td>'
			. '<td align="right" style="padding:10px 12px;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#ffffff;width:26%">Amount</td></tr>'
			. '<tr><td style="padding:14px 12px;border-bottom:1px solid ' . $line . ';vertical-align:top">' . $desc . '</td>'
			. '<td style="padding:14px 12px;border-bottom:1px solid ' . $line . ';vertical-align:top;font-size:12px;color:' . $muted . '">' . self::e( '' !== $d['billing'] ? $d['billing'] : "\xE2\x80\x94" ) . '</td>'
			. '<td align="right" style="padding:14px 12px;border-bottom:1px solid ' . $line . ';vertical-align:top;font-size:14px;font-weight:bold;color:' . $ink . '">' . self::e( $d['price'] ) . '</td></tr>'
			. '<tr><td colspan="2" align="right" style="padding:12px;font-size:12px;color:' . $muted . ';text-transform:uppercase;letter-spacing:1px">Total due</td>'
			. '<td align="right" style="padding:12px;background:' . $soft . ';font-size:16px;font-weight:bold;color:' . $brand . '">' . self::e( $d['price'] ) . '</td></tr>'
			. '</table>';

		// What's included.
		$included = '';
		if ( ! empty( $d['rows'] ) ) {
			$last = null;
			$list = '';
			foreach ( $d['rows'] as $r ) {
				$section = isset( $r['section'] ) ? (string) $r['section'] : '';
				if ( $section !== $last && '' !== $section ) {
					$list .= '<tr><td colspan="2" style="padding:12px 0 4px;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:' . $brand . ';font-weight:bold">' . self::e( $section ) . '</td></tr>';
				}
				$last  = $section;
				$value = ( isset( $r['type'] ) && 'text' === $r['type'] && '' !== (string) $r['text'] ) ? (string) $r['text'] : '';
				$list .= '<tr><td width="22" style="padding:4px 0;font-size:13px;color:' . self::ACCENT . ';vertical-align:top">&#10003;</td>'
					. '<td style="padding:4px 0;font-size:12px;color:' . $ink . ';line-height:1.5">' . self::e( $r['name'] ) . ( '' !== $value ? ' <span style="color:' . $muted . '">&mdash; ' . self::e( $value ) . '</span>' : '' ) . '</td></tr>';
			}
			$included = '<div style="margin-top:26px;font-size:13px;font-weight:bold;color:' . $ink . ';border-bottom:1px solid ' . $line . ';padding-bottom:6px">What is included</div>'
				. '<table role="presentation" width="100%" cellspacing="0" cellpadding="0">' . $list . '</table>';
		}

		$message = '';
		if ( '' !== trim( $d['message'] ) ) {
			$message = '<div style="margin-top:24px;padding:12px 14px;background:' . $soft . ';border-left:3px solid ' . $brand . ';font-size:12px;color:' . $ink . ';line-height:1.6">'
				. '<div style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:' . $muted . ';margin-bottom:4px">Your message</div>'
				. self::multiline( $d['message'] ) . '</div>';
		}

		$about = '';
		if ( '' !== trim( (string) $d['about'] ) ) {
			$about = '<div style="margin-top:14px;padding:12px 14px;background:' . $soft . ';border-left:3px solid ' . self::ACCENT . ';font-size:12px;color:' . $ink . ';line-height:1.6">'
				. '<div style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:' . $muted . ';margin-bottom:4px">About your business</div>'
				. self::multiline( (string) $d['about'] ) . '</div>';
		}

		$notes = '';
		if ( '' !== trim( (string) $s['payment_details'] ) ) {
			$notes .= '<div style="margin-top:24px;font-size:13px;font-weight:bold;color:' . $ink . '">Payment details</div>'
				. '<div style="font-size:12px;color:' . $muted . ';line-height:1.6;margin-top:4px">' . self::multiline( (string) $s['payment_details'] ) . '</div>';
		}
		if ( '' !== trim( (string) $s['invoice_notes'] ) ) {
			$notes .= '<div style="margin-top:18px;font-size:13px;font-weight:bold;color:' . $ink . '">Notes</div>'
				. '<div style="font-size:12px;color:' . $muted . ';line-height:1.6;margin-top:4px">' . self::multiline( (string) $s['invoice_notes'] ) . '</div>';
		}

		$out  = '<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr>'
			. '<td style="vertical-align:top">' . $head_left . '</td>'
			. '<td align="right" style="vertical-align:top">' . $meta . '</td></tr></table>';
		$out .= '<div style="height:3px;background:' . self::ACCENT . ';margin:18px 0 20px"></div>';
		$out .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr>'
			. '<td width="50%" style="vertical-align:top;padding-right:12px">' . $from . '</td>'
			. '<td width="50%" style="vertical-align:top;padding-left:12px">' . $to . '</td></tr></table>';
		$out .= $items . $included . $message . $about . $notes;
		$out .= '<div style="margin-top:28px;padding-top:14px;border-top:1px solid ' . $line . ';font-size:12px;color:' . $muted . ';text-align:center">Thank you for choosing ' . self::e( $s['business_name'] ) . '.</div>';

		return $out;
	}

	/**
	 * Email wrapper: page background, white card, optional intro above the invoice.
	 */
	public static function email_html( array $d, string $intro_html ): string {
		return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>'
			. '<body style="margin:0;padding:24px 12px;background:' . self::SOFT . ';font-family:Arial,Helvetica,sans-serif;color:' . self::INK . '">'
			. '<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center">'
			. '<table role="presentation" width="680" cellspacing="0" cellpadding="0" style="max-width:680px;width:100%;background:#ffffff;border:1px solid ' . self::LINE . ';border-radius:10px">'
			. '<tr><td style="padding:28px">' . $intro_html . self::body( $d, false ) . '</td></tr></table>'
			. '</td></tr></table></body></html>';
	}

	public static function pdf_html( array $d ): string {
		return '<!doctype html><html><head><meta charset="utf-8"><style>'
			. '@page { margin: 36px 40px; } body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: ' . self::INK . '; }'
			. '</style></head><body>' . self::body( $d, true ) . '</body></html>';
	}

	/* =====================================================================
	 * PDF
	 * ================================================================== */

	private static function cache_dir(): string {
		$u   = wp_upload_dir();
		$dir = trailingslashit( $u['basedir'] ) . 'sweetgrid-cache/';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			@file_put_contents( $dir . '.htaccess', "Deny from all\n" ); // phpcs:ignore
			@file_put_contents( $dir . 'index.php', "<?php // Silence is golden.\n" ); // phpcs:ignore
		}
		return is_dir( $dir ) && is_writable( $dir ) ? $dir : trailingslashit( get_temp_dir() );
	}

	/**
	 * @return string|\WP_Error Raw PDF bytes.
	 */
	public static function pdf( array $d ) {
		try {
			if ( ! class_exists( '\Dompdf\Dompdf' ) ) {
				$auto = CEW_PLUGIN_DIR . 'lib/dompdf/autoload.inc.php';
				if ( ! file_exists( $auto ) ) {
					return new \WP_Error( 'sgpk_no_pdf_lib', 'The bundled PDF library is missing.' );
				}
				require_once $auto;
			}

			$cache = self::cache_dir();
			$opts  = new \Dompdf\Options();
			$opts->set( 'isRemoteEnabled', false );
			$opts->set( 'isHtml5ParserEnabled', true );
			$opts->set( 'defaultFont', 'DejaVu Sans' );
			$opts->set( 'fontCache', $cache );
			$opts->set( 'tempDir', $cache );
			$opts->set( 'chroot', [ CEW_PLUGIN_DIR ] );

			$dompdf = new \Dompdf\Dompdf( $opts );
			$dompdf->loadHtml( self::pdf_html( $d ), 'UTF-8' );
			$dompdf->setPaper( 'A4', 'portrait' );
			$dompdf->render();
			return (string) $dompdf->output();
		} catch ( \Throwable $e ) {
			return new \WP_Error( 'sgpk_pdf_failed', $e->getMessage() );
		}
	}

	/** Write the PDF to a temp file named Invoice-XXXX.pdf; returns the path or ''. */
	private static function pdf_tempfile( array $d ): string {
		$bytes = self::pdf( $d );
		if ( is_wp_error( $bytes ) || '' === $bytes ) {
			return '';
		}
		$name = 'Invoice-' . sanitize_file_name( $d['invoice'] ) . '-' . wp_generate_password( 6, false, false ) . '.pdf';
		$path = trailingslashit( get_temp_dir() ) . $name;
		return false !== file_put_contents( $path, $bytes ) ? $path : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	/* =====================================================================
	 * Delivery
	 * ================================================================== */

	private static function clean_header_value( string $v ): string {
		return trim( preg_replace( '/[\r\n]+/', ' ', $v ) );
	}

	/** A name that is safe inside "Name <address>": no quotes, commas, colons, angle brackets or @. */
	private static function display_name( string $v ): string {
		$v = str_replace( '\\', ' ', $v );
		$v = preg_replace( '/[\r\n\t"<>,;:@]+/', ' ', $v );
		return trim( preg_replace( '/\s+/', ' ', (string) $v ) );
	}

	/**
	 * Email the client and the owner. Returns [ client => bool, owner => bool, pdf => bool ].
	 * $owner_only sends just the owner copy (used by "send a test").
	 */
	public static function deliver( array $d, string $mode = 'both' ): array {
		$s       = $d['settings'];
		$result  = [ 'client' => false, 'owner' => false, 'pdf' => false ];
		$pdfpath = self::pdf_tempfile( $d );
		$attach  = '' !== $pdfpath ? [ $pdfpath ] : [];
		$result['pdf'] = '' !== $pdfpath;

		$business = self::clean_header_value( (string) $s['business_name'] );
		$head     = [ 'Content-Type: text/html; charset=UTF-8' ];

		// ---- Client ------------------------------------------------------
		if ( 'owner' !== $mode && is_email( $d['email'] ) ) {
			$intro = '<p style="margin:0 0 6px;font-size:16px;font-weight:bold">Hi ' . self::e( $d['name'] ) . ',</p>'
				. '<p style="margin:0 0 22px;font-size:14px;line-height:1.6;color:' . self::MUTED . '">Thank you for choosing ' . self::e( $s['business_name'] ) . '. Your invoice for the <strong style="color:' . self::INK . '">' . self::e( $d['package'] ) . '</strong> package is below'
				. ( $result['pdf'] ? ' and attached as a PDF' : '' ) . '. We will be in touch shortly to discuss the next steps.</p>';
			$headers = $head;
			if ( is_email( $s['email'] ) ) {
				$headers[] = 'Reply-To: ' . self::display_name( (string) $s['business_name'] ) . ' <' . $s['email'] . '>';
			}
			$subject = sprintf( 'Your invoice %s: %s package | %s', self::clean_header_value( $d['invoice'] ), self::clean_header_value( $d['package'] ), $business );
			$result['client'] = (bool) wp_mail( $d['email'], $subject, self::email_html( $d, $intro ), $headers, $attach );
		}

		// ---- Owner -------------------------------------------------------
		if ( 'client' !== $mode && is_email( $s['notify_email'] ) ) {
			$rows = [
				'Name'    => $d['name'],
				'Business' => $d['business'],
				'Phone'   => $d['phone'],
				'Email'   => $d['email'],
				'Package' => $d['package'] . ( '' !== $d['price'] ? ' (' . $d['price'] . ')' : '' ),
			];
			$info = '<table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 0 14px;border-collapse:collapse">';
			foreach ( $rows as $label => $val ) {
				if ( '' === trim( (string) $val ) ) {
					continue;
				}
				$info .= '<tr><td style="padding:3px 16px 3px 0;font-size:13px;color:' . self::MUTED . '">' . self::e( $label ) . '</td><td style="padding:3px 0;font-size:13px;font-weight:bold">' . self::e( $val ) . '</td></tr>';
			}
			$info .= '</table>';
			$link  = $d['id'] ? get_edit_post_link( $d['id'], 'raw' ) : '';
			$intro = '<p style="margin:0 0 6px;font-size:16px;font-weight:bold">New package request</p>'
				. '<p style="margin:0 0 14px;font-size:14px;color:' . self::MUTED . '">A visitor has requested a package. Their invoice copy is below' . ( $result['pdf'] ? ' and attached as a PDF' : '' ) . '.</p>'
				. $info
				. ( $link ? '<p style="margin:0 0 22px"><a href="' . esc_url( $link ) . '" style="color:' . self::BRAND . ';font-size:13px">Open this request in your dashboard</a></p>' : '<div style="height:12px"></div>' );

			$headers = $head;
			if ( is_email( $d['email'] ) ) {
				$headers[] = 'Reply-To: ' . self::display_name( (string) $d['name'] ) . ' <' . $d['email'] . '>';
			}
			$subject = sprintf( 'New package request %s: %s from %s', self::clean_header_value( $d['invoice'] ), self::clean_header_value( $d['package'] ), self::clean_header_value( $d['name'] ) );
			$result['owner'] = (bool) wp_mail( $s['notify_email'], $subject, self::email_html( $d, $intro ), $headers, $attach );
		}

		if ( '' !== $pdfpath && file_exists( $pdfpath ) ) {
			@unlink( $pdfpath ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}

		return $result;
	}
}
