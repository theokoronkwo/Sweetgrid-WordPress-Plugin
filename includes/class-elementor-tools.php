<?php
namespace CEW;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Small helpers for putting a bundled Elementor design (a template .json file)
 * onto a page or project, and for undoing it.
 *
 * Every apply first backs up whatever the post had (design, content, page
 * template) under a backup meta key, so "Restore previous design" can put it
 * all back. Nothing here runs on the front end.
 */
final class Elementor_Tools {

	/** A post is built with Elementor when its edit mode is "builder" (this is exactly what Elementor itself checks). */
	public static function is_designed( int $post_id ): bool {
		return 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true )
			&& '' !== (string) get_post_meta( $post_id, '_elementor_data', true );
	}

	/** True when the post's Elementor design contains a widget (by widget name) or a shortcode (by tag). */
	public static function contains( int $post_id, array $needles ): bool {
		$data = (string) get_post_meta( $post_id, '_elementor_data', true );
		if ( '' === $data ) {
			return false;
		}
		foreach ( $needles as $n ) {
			if ( false !== strpos( $data, $n ) ) {
				return true;
			}
		}
		return false;
	}

	/** @return array|\WP_Error Decoded template file. */
	public static function template( string $relative_path ) {
		$file = CEW_PLUGIN_DIR . ltrim( $relative_path, '/' );
		if ( ! is_readable( $file ) ) {
			return new \WP_Error( 'sg_no_template', 'The starter design file is missing from the plugin.' );
		}
		$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) || empty( $data['content'] ) ) {
			return new \WP_Error( 'sg_bad_template', 'The starter design file could not be read.' );
		}
		return $data;
	}

	/** Swap placeholder links (e.g. "#sg-contact") for real addresses. */
	public static function replace_links( $node, array $map ) {
		if ( is_array( $node ) ) {
			foreach ( $node as $k => $v ) {
				$node[ $k ] = self::replace_links( $v, $map );
			}
			return $node;
		}
		return ( is_string( $node ) && isset( $map[ $node ] ) ) ? $map[ $node ] : $node;
	}

	public static function edit_url( int $post_id ): string {
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->documents ) ) {
			try {
				$doc = \Elementor\Plugin::$instance->documents->get( $post_id );
				if ( $doc ) {
					return (string) $doc->get_edit_url();
				}
			} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement
			}
		}
		return admin_url( 'post.php?post=' . $post_id . '&action=elementor' );
	}

	public static function clear_cache( int $post_id ): void {
		delete_post_meta( $post_id, '_elementor_css' );
		delete_post_meta( $post_id, '_elementor_element_cache' );
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			try {
				\Elementor\Plugin::$instance->files_manager->clear_cache();
			} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement
			}
		}
	}

	/**
	 * Put a template on a post.
	 *
	 * @param string $backup_key Meta key under which the previous state is kept (only the first time).
	 * @return true|\WP_Error
	 */
	public static function apply( int $post_id, string $template_file, array $link_map, string $backup_key ) {
		$tpl = self::template( $template_file );
		if ( is_wp_error( $tpl ) ) {
			return $tpl;
		}

		$tpl['content'] = self::replace_links( $tpl['content'], $link_map );
		$json           = wp_json_encode( $tpl['content'] );
		if ( ! is_string( $json ) ) {
			return new \WP_Error( 'sg_json', 'The design could not be prepared.' );
		}

		if ( ! get_post_meta( $post_id, $backup_key, true ) ) {
			update_post_meta(
				$post_id,
				$backup_key,
				[
					'time'     => time(),
					'content'  => (string) get_post_field( 'post_content', $post_id ),
					'data'     => (string) get_post_meta( $post_id, '_elementor_data', true ),
					'mode'     => (string) get_post_meta( $post_id, '_elementor_edit_mode', true ),
					'type'     => (string) get_post_meta( $post_id, '_elementor_template_type', true ),
					'template' => (string) get_post_meta( $post_id, '_wp_page_template', true ),
					'settings' => get_post_meta( $post_id, '_elementor_page_settings', true ),
				]
			);
		}

		update_post_meta( $post_id, '_elementor_data', wp_slash( $json ) );
		update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $post_id, '_elementor_template_type', 'wp-page' );
		update_post_meta( $post_id, '_elementor_page_settings', isset( $tpl['page_settings'] ) && is_array( $tpl['page_settings'] ) ? $tpl['page_settings'] : [] );
		update_post_meta( $post_id, '_wp_page_template', 'elementor_header_footer' );
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			update_post_meta( $post_id, '_elementor_version', ELEMENTOR_VERSION );
		}
		self::clear_cache( $post_id );
		return true;
	}

	/** @return true|\WP_Error */
	public static function restore( int $post_id, string $backup_key ) {
		$b = get_post_meta( $post_id, $backup_key, true );
		if ( ! is_array( $b ) ) {
			return new \WP_Error( 'sg_no_backup', 'There is no earlier design to restore.' );
		}

		$put = static function ( string $key, $value ) use ( $post_id ): void {
			if ( '' === $value || null === $value || false === $value || array() === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, is_string( $value ) ? wp_slash( $value ) : $value );
			}
		};
		$put( '_elementor_data', (string) $b['data'] );
		$put( '_elementor_edit_mode', (string) $b['mode'] );
		$put( '_elementor_template_type', (string) $b['type'] );
		$put( '_wp_page_template', (string) $b['template'] );
		$put( '_elementor_page_settings', $b['settings'] );

		delete_post_meta( $post_id, $backup_key );
		self::clear_cache( $post_id );
		return true;
	}
}
