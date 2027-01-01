<?php
namespace WPSwup\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Collects frontend assets as WordPress enqueues them.
 *
 * This is a passive inventory: it never requests frontend URLs or crawls pages.
 */
final class AssetInventory {
	private const OPTION = 'wpswup_asset_inventory';
	private $page = '';
	private $inventory_cache = null;
	private $inventory_dirty = false;
	private $seen_assets = array();

	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'capture' ), PHP_INT_MAX );
		add_action( 'wp_head', array( $this, 'capture' ), 99 );
		add_action( 'wp_print_footer_scripts', array( $this, 'capture' ), 0 );
		add_action( 'wp_footer', array( $this, 'capture' ), 19 );
		add_action( 'template_redirect', array( $this, 'start_output_capture' ), 0 );
	}

	/**
	 * Track enqueued resources outside WordPress core, including site-local
	 * generated assets and external files registered by plugins or themes.
	 */
	public static function is_trackable_url( string $url ): bool {
		if ( AssetScope::is_managed_url( $url ) ) {
			return true;
		}
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			return false;
		}
		$home_host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		if ( is_string( $home_host ) && 0 === strcasecmp( $host, $home_host ) ) {
			$path = wp_parse_url( $url, PHP_URL_PATH );
			return ! is_string( $path ) || ! preg_match( '#/(?:wp-admin|wp-includes)(?:/|$)#', $path );
		}
		return true;
	}

	private function is_core_handle( string $handle ): bool {
		$core_handles = array(
			'wp-img-auto-sizes-contain',
			'wp-emoji-styles',
			'wp-emoji-release',
			'wp-emoji',
			'wp-block-library',
			'wp-block-library-theme',
			'wp-block-styles',
			'wp-block-styles-placeholder',
			'wp-global-styles',
			'wp-global-styles-placeholder',
			'global-styles',
			'classic-theme-styles',
			'core-block-supports',
			'wp-fonts-local',
			'wp-fonts',
			'admin-bar',
		);
		return in_array( $handle, $core_handles, true );
	}

	public function capture(): void {
		if ( is_admin() || ! function_exists( 'wp_scripts' ) || ! function_exists( 'wp_styles' ) ) {
			return;
		}
		$this->page = $this->current_page();
		$this->collect_registry( 'scripts', wp_scripts() );
		$this->collect_registry( 'styles', wp_styles() );
		$this->flush_inventory();
	}

	public function start_output_capture(): void {
		if ( is_admin() || is_feed() || is_robots() || is_trackback() ) {
			return;
		}
		ob_start( array( $this, 'inspect_output' ) );
	}

	/**
	 * Inspect only the current response for tags that bypass WordPress enqueue APIs.
	 * Inline source text is never stored; only its type, size and fingerprint are kept.
	 */
	public function inspect_output( string $html ): string {
		$page = $this->current_page();

		if ( preg_match_all( '/<style\b([^>]*)>(.*?)<\/style\s*>/is', $html, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				if ( $this->is_wordpress_enqueued_tag( $match[1], 'style' ) ) {
					continue;
				}
				$css = (string) $match[2];
				if ( '' !== trim( $css ) ) {
					$this->record_inline( 'style', 'direct-html', 'tag', $css, $page, 'Direct <style> tag; PHP source is not exposed by HTML.' );
					$this->collect_imports_from_css( $css, $page, 'Direct <style> tag', $page );
				}
			}
		}

		if ( preg_match_all( '/<script\b([^>]*)>(.*?)<\/script\s*>/is', $html, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				$attributes = (string) $match[1];
				$code       = (string) $match[2];
				if ( preg_match( '/\btype\s*=\s*["\']?(?:application\/json|application\/ld\+json|text\/template)/i', $attributes ) ) {
					continue;
				}
				$is_wordpress_script = $this->is_wordpress_enqueued_tag( $attributes, 'script' );
				if ( ! $is_wordpress_script && '' !== trim( $code ) ) {
					$this->record_inline( 'script', 'direct-html', 'tag', $code, $page, 'Direct <script> tag; PHP source is not exposed by HTML.' );
				}
				if ( ! $is_wordpress_script && preg_match( '/\\bsrc\\s*=\\s*["\\']([^"\\']+)["\\']/i', $attributes, $src_match ) ) {
					$src = esc_url_raw( html_entity_decode( $src_match[1] ), array( 'http', 'https' ) );
					if ( self::is_trackable_url( $src ) ) {
						$this->record_asset( 'scripts', 'html-' . substr( md5( $src ), 0, 12 ), $src, array(), $page, true );
					}
				}
			}
		}

		if ( preg_match_all( '/<link\b([^>]*\brel\s*=\s*["\'][^"\']*stylesheet[^"\']*["\'][^>]*)>/is', $html, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				if ( $this->is_wordpress_enqueued_tag( $match[1], 'style-link' ) ) {
					continue;
				}
				if ( preg_match( '/\bhref\s*=\s*["\']([^"\']+)["\']/i', $match[1], $href_match ) ) {
					$src = esc_url_raw( html_entity_decode( $href_match[1] ), array( 'http', 'https' ) );
					if ( self::is_trackable_url( $src ) ) {
						$this->record_asset( 'styles', 'html-' . substr( md5( $src ), 0, 12 ), $src, array(), $page, true );
					}
				}
			}
		}

		$this->flush_inventory();
		return $html;
	}

	private function is_wordpress_enqueued_tag( string $attributes, string $type ): bool {
		if ( 'script' === $type && preg_match( '/\\bid\\s*=\\s*"([^"]+)-js(?:-(?:before|extra|after))?"/i', $attributes, $match ) ) {
			return isset( wp_scripts()->registered[ $match[1] ] );
		}
		if ( 'style' === $type && preg_match( '/\\bid\\s*=\\s*"([^"]+)-inline-css"/i', $attributes, $match ) ) {
			return isset( wp_styles()->registered[ $match[1] ] );
		}
		if ( 'style-link' === $type && preg_match( '/\\bid\\s*=\\s*"([^"]+)-css"/i', $attributes, $match ) ) {
			return isset( wp_styles()->registered[ $match[1] ] );
		}
		return false;
	}

	private function collect_registry( string $type, $registry ): void {
		$visited = array();
		$collect = function ( $handle ) use ( &$collect, &$visited, $registry, $type ) {
			$handle = (string) $handle;
			if ( isset( $visited[ $handle ] ) || empty( $registry->registered[ $handle ] ) ) {
				return;
			}
			$visited[ $handle ] = true;
			$dependency = $registry->registered[ $handle ];
			$src = isset( $dependency->src ) && is_string( $dependency->src ) ? $dependency->src : '';
			if ( '' !== $src && ! preg_match( '#^(https?:)?//#i', $src ) ) {
				$src = 0 === strpos( $src, '/' ) ? home_url( $src ) : trailingslashit( $registry->base_url ) . $src;
			}
			$dependencies = isset( $dependency->deps ) && is_array( $dependency->deps ) ? array_values( $dependency->deps ) : array();
			$extra = isset( $dependency->extra ) && is_array( $dependency->extra ) ? $dependency->extra : array();
			$fingerprint = md5( $src . serialize( $dependencies ) . serialize( $extra ) );
			$seen_key = $type . '|' . $handle . '|' . $fingerprint;
			if ( isset( $this->seen_assets[ $seen_key ] ) ) {
				foreach ( $dependencies as $child ) {
					$collect( $child );
				}
				return;
			}
			$this->seen_assets[ $seen_key ] = true;
			$inline = $this->inline_payloads( $extra, $type );
			$trackable = '' !== $src && self::is_trackable_url( $src );
			$inline_only = $inline && '' === $src && ! $this->is_core_inline_handle( $handle );
			$is_core_inline = $this->is_core_inline_handle( $handle );

			if ( $trackable && ! $is_core_inline ) {
				$this->record_asset( $type, $handle, $src, $dependencies, $this->page, false );
			}

			// Inline code belongs to its enqueue handle even when the external file
			// itself is hosted on a CDN. Core inline handles are intentionally skipped.
			if ( ! $is_core_inline ) {
				foreach ( $inline as $entry ) {
					$this->record_inline( 'scripts' === $type ? 'script' : 'style', $handle, $entry['position'], $entry['code'], $this->page, $src ? $src : $handle );
					if ( 'style' === $entry['kind'] ) {
						$this->collect_imports_from_css( $entry['code'], $this->page, $src ? $src : $handle, $src ? $src : $this->page );
					}
				}
			}

			if ( 'styles' === $type && '' !== $src && self::is_trackable_url( $src ) ) {
				$this->collect_imports_from_file( $src, $handle, $this->page, 0, array() );
			}
			foreach ( $dependencies as $child ) {
				$collect( $child );
			}
		};

		foreach ( (array) $registry->queue as $handle ) {
			$collect( $handle );
		}
	}

	private function inline_payloads( array $extra, string $type ): array {
		$entries = array();
		if ( 'scripts' === $type ) {
			foreach ( array( 'before', 'after' ) as $position ) {
				if ( ! empty( $extra[ $position ] ) ) {
					foreach ( (array) $extra[ $position ] as $code ) {
						if ( is_string( $code ) && '' !== trim( $code ) ) {
							$entries[] = array( 'position' => $position, 'kind' => 'script', 'code' => $code );
						}
					}
				}
			}
			if ( ! empty( $extra['data'] ) && is_string( $extra['data'] ) ) {
				$entries[] = array( 'position' => 'localized data', 'kind' => 'script', 'code' => $extra['data'] );
			}
		} elseif ( ! empty( $extra['after'] ) ) {
			foreach ( (array) $extra['after'] as $code ) {
				if ( is_string( $code ) && '' !== trim( $code ) ) {
					$entries[] = array( 'position' => 'after', 'kind' => 'style', 'code' => $code );
				}
			}
		}
		return $entries;
	}

	private function record_asset( string $type, string $handle, string $src, array $dependencies, string $page, bool $direct ): void {
		$inventory = $this->get_inventory();
		$handle = sanitize_key( $handle );
		if ( '' === $handle ) {
			return;
		}
		if ( ! isset( $inventory[ $type ][ $handle ] ) ) {
			$inventory[ $type ][ $handle ] = array(
				'handle'       => $handle,
				'src'          => $src,
				'owner'        => $this->owner( $src ),
				'dependencies' => array(),
				'pages'        => array(),
				'direct'       => $direct,
			);
		}
		$item = &$inventory[ $type ][ $handle ];
		if ( '' !== $src ) {
			$item['src'] = $src;
			$item['owner'] = $this->owner( $src );
		}
		$item['direct'] = ! empty( $item['direct'] ) || $direct;
		foreach ( $dependencies as $dependency ) {
			if ( is_string( $dependency ) && ! in_array( $dependency, $item['dependencies'], true ) ) {
				$item['dependencies'][] = sanitize_text_field( $dependency );
			}
		}
		if ( ! in_array( $page, $item['pages'], true ) ) {
			$item['pages'][] = $page;
			$item['pages'] = array_slice( $item['pages'], -30 );
		}
		unset( $item );
		$this->save_inventory( $inventory );
	}

	private function record_inline( string $type, string $handle, string $position, string $code, string $page, string $source ): void {
		$inventory = $this->get_inventory();
		$id = md5( $type . '|' . $handle . '|' . $position . '|' . $source . '|' . $code );
		if ( ! isset( $inventory['inline'][ $id ] ) ) {
			$inventory['inline'][ $id ] = array(
				'id'       => $id,
				'type'     => $type,
				'handle'   => sanitize_text_field( $handle ),
				'position' => sanitize_text_field( $position ),
				'source'   => preg_match( '#^(https?:)?//#i', $source ) ? esc_url_raw( $source, array( 'http', 'https' ) ) : sanitize_text_field( $source ),
				'bytes'    => strlen( $code ),
				'fingerprint' => substr( hash( 'sha256', $code ), 0, 16 ),
				'pages'    => array(),
			);
		}
		if ( ! in_array( $page, $inventory['inline'][ $id ]['pages'], true ) ) {
			$inventory['inline'][ $id ]['pages'][] = $page;
			$inventory['inline'][ $id ]['pages'] = array_slice( $inventory['inline'][ $id ]['pages'], -30 );
		}
		$this->save_inventory( $inventory );
	}

	private function collect_imports_from_file( string $url, string $handle, string $page, int $depth, array $visited ): void {
		if ( $depth > 5 || isset( $visited[ $url ] ) ) {
			return;
		}
		$visited[ $url ] = true;
		$path = $this->url_to_path( $url );
		if ( ! $path || ! is_readable( $path ) || (int) @filesize( $path ) > 524288 ) {
			return;
		}
		$css = @file_get_contents( $path );
		if ( is_string( $css ) && '' !== $css ) {
			$this->collect_imports_from_css( $css, $page, $handle, $url, $depth, $visited );
		}
	}

	private function collect_imports_from_css( string $css, string $page, string $parent, string $base_url = '', int $depth = 0, array $visited = array() ): void {
		if ( $depth > 5 || ! preg_match_all( '/@import\s+(?:url\(\s*)?(?:["\']([^"\']+)["\']|([^\s;)]+))\s*\)?[^;]*;/i', $css, $matches, PREG_SET_ORDER ) ) {
			return;
		}
		foreach ( $matches as $match ) {
			$raw = isset( $match[1] ) && '' !== $match[1] ? $match[1] : ( isset( $match[2] ) ? $match[2] : '' );
			if ( '' === $raw || 0 === strpos( $raw, 'data:' ) ) {
				continue;
			}
			$base = $base_url ? $base_url : home_url( '/' );
			$imported = class_exists( '\WP_Http' ) ? \WP_Http::make_absolute_url( $raw, $base ) : $raw;
			if ( ! self::is_trackable_url( $imported ) ) {
				continue;
			}
			$id = md5( $parent . '|' . $imported );
			$inventory = $this->get_inventory();
			if ( ! isset( $inventory['imports'][ $id ] ) ) {
				$inventory['imports'][ $id ] = array(
					'id'       => $id,
					'parent'   => sanitize_text_field( $parent ),
					'imported' => esc_url_raw( $imported ),
					'pages'    => array(),
				);
			}
			if ( ! in_array( $page, $inventory['imports'][ $id ]['pages'], true ) ) {
				$inventory['imports'][ $id ]['pages'][] = $page;
				$inventory['imports'][ $id ]['pages'] = array_slice( $inventory['imports'][ $id ]['pages'], -30 );
			}
			$this->save_inventory( $inventory );
			if ( $depth < 5 && ! isset( $visited[ $imported ] ) ) {
				$this->collect_imports_from_file( $imported, $imported, $page, $depth + 1, $visited );
			}
		}
	}

	private function url_to_path( string $url ): string {
		$path = wp_parse_url( $url, PHP_URL_PATH );
		if ( ! is_string( $path ) ) {
			return '';
		}
		$roots = array(
			array( content_url( 'plugins/' ), WP_PLUGIN_DIR ),
			array( content_url( 'mu-plugins/' ), WPMU_PLUGIN_DIR ),
			array( get_stylesheet_directory_uri(), get_stylesheet_directory() ),
			array( get_template_directory_uri(), get_template_directory() ),
			array( content_url( '/' ), WP_CONTENT_DIR ),
		);
		foreach ( $roots as $root ) {
			$root_url_path = wp_parse_url( $root[0], PHP_URL_PATH );
			if ( ! is_string( $root_url_path ) ) {
				continue;
			}
			$root_url_path = trailingslashit( untrailingslashit( rawurldecode( $root_url_path ) ) );
			$asset_path = rawurldecode( $path );
			if ( 0 === strpos( trailingslashit( $asset_path ), $root_url_path ) ) {
				$relative = ltrim( substr( $asset_path, strlen( $root_url_path ) ), '/' );
				return trailingslashit( $root[1] ) . $relative;
			}
		}
		return '';
	}

	private function owner( string $src ): string {
		$path = wp_parse_url( $src, PHP_URL_PATH );
		if ( ! is_string( $path ) ) {
			return __( 'Inline / unknown', 'wpswup' );
		}
		if ( preg_match( '#/plugins/([^/]+)#', $path, $match ) || preg_match( '#/mu-plugins/([^/]+)#', $path, $match ) ) {
			return sprintf( __( 'Plugin: %s', 'wpswup' ), sanitize_text_field( $match[1] ) );
		}
		if ( preg_match( '#/themes/([^/]+)#', $path, $match ) ) {
			return sprintf( __( 'Theme: %s', 'wpswup' ), sanitize_text_field( $match[1] ) );
		}
		$host = wp_parse_url( $src, PHP_URL_HOST );
		$home_host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		if ( is_string( $host ) && is_string( $home_host ) && 0 !== strcasecmp( $host, $home_host ) ) {
			return __( 'External resource', 'wpswup' );
		}
		if ( is_string( $host ) && is_string( $home_host ) && 0 === strcasecmp( $host, $home_host ) ) {
			return __( 'Site asset (source not inferred)', 'wpswup' );
		}
		return __( 'Unknown', 'wpswup' );
	}

	private function current_page(): string {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
		$path = wp_parse_url( $request_uri, PHP_URL_PATH );
		$path = is_string( $path ) && '' !== $path ? $path : '/';
		return esc_url_raw( home_url( '/' . ltrim( $path, '/' ) ) );
	}

	private function get_inventory(): array {
		if ( is_array( $this->inventory_cache ) ) {
			return $this->inventory_cache;
		}
		$inventory = get_option( self::OPTION, array() );
		$defaults = array( 'scripts' => array(), 'styles' => array(), 'inline' => array(), 'imports' => array() );
		$this->inventory_cache = is_array( $inventory ) ? array_replace( $defaults, $inventory ) : $defaults;
		return $this->inventory_cache;
	}

	private function save_inventory( array $inventory ): void {
		foreach ( array( 'scripts', 'styles', 'inline', 'imports' ) as $key ) {
			if ( isset( $inventory[ $key ] ) && is_array( $inventory[ $key ] ) ) {
				$inventory[ $key ] = array_slice( $inventory[ $key ], -500, null, true );
			}
		}
		$this->inventory_cache = $inventory;
		$this->inventory_dirty = true;
	}

	private function flush_inventory(): void {
		if ( $this->inventory_dirty && is_array( $this->inventory_cache ) ) {
			update_option( self::OPTION, $this->inventory_cache, false );
			$this->inventory_dirty = false;
		}
	}
}
