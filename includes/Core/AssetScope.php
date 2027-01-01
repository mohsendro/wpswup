<?php
namespace WPSwup\\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Restricts asset inspection and management to plugins and the active theme.
 * WordPress core assets (including wp-includes and wp-admin) are intentionally excluded.
 */
final class AssetScope {
	public static function is_managed_url( string $url ): bool {
		if ( '' === trim( $url ) ) {
			return false;
		}
		$absolute = preg_match( '#^(https?:)?//#i', $url ) ? $url : ( 0 === strpos( $url, '/' ) ? home_url( $url ) : home_url( '/' . ltrim( $url, '/' ) ) );
		$path = wp_parse_url( $absolute, PHP_URL_PATH );
		if ( ! is_string( $path ) || '' === $path ) {
			return false;
		}
		$path = trailingslashit( untrailingslashit( rawurldecode( $path ) ) );
		$roots = array(
			content_url( 'plugins/' ),
			content_url( 'mu-plugins/' ),
			get_stylesheet_directory_uri(),
			get_template_directory_uri(),
		);
		foreach ( $roots as $root ) {
			$root_path = wp_parse_url( $root, PHP_URL_PATH );
			if ( ! is_string( $root_path ) || '' === $root_path ) {
				continue;
			}
			$root_path = trailingslashit( untrailingslashit( rawurldecode( $root_path ) ) );
			if ( 0 === strpos( $path, $root_path ) ) {
				return true;
			}
		}
		return false;
	}

	/** Return only registered dependency handles whose files belong to managed locations. */
	public static function filter_dependency_handles( array $handles, $registry ): array {
		$filtered = array();
		foreach ( $handles as $handle ) {
			if ( empty( $registry->registered[ $handle ] ) ) {
				continue;
			}
			$dependency = $registry->registered[ $handle ];
			$src = isset( $dependency->src ) && is_string( $dependency->src ) ? $dependency->src : '';
			if ( '' !== $src && ! preg_match( '#^(https?:)?//#i', $src ) ) {
				$src = 0 === strpos( $src, '/' ) ? home_url( $src ) : ( isset( $registry->base_url ) ? trailingslashit( $registry->base_url ) . $src : '' );
			}
			if ( self::is_managed_url( $src ) ) {
				$filtered[] = (string) $handle;
			}
		}
		return array_values( array_unique( $filtered ) );
	}
}
