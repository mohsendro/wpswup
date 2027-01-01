<?php
namespace WPSwup\Core;

use WPSwup\Config\SwupConfig;

defined( 'ABSPATH' ) || exit;

final class Assets {
	private $asset_policies = array();

	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 20 );
		add_action( 'wp_head', array( $this, 'print_preloads' ), 1 );
		add_action( 'wp_footer', array( $this, 'print_asset_manifest' ), 1 );
	}

	public function enqueue(): void {
		$config = ( new SwupConfig() )->get();
		if ( empty( $config ) ) {
			return;
		}

		$script = WPSWUP_PATH . 'assets/dist/wpswup.js';
		if ( ! is_readable( $script ) ) {
			return;
		}

		$this->asset_policies = isset( $config['assets'] ) && is_array( $config['assets'] ) ? $config['assets'] : array();
		add_filter( 'wp_script_attributes', array( $this, 'mark_swup_script_attributes' ) );
		add_filter( 'style_loader_tag', array( $this, 'mark_style_attributes' ), 10, 4 );

		$style = WPSWUP_PATH . 'assets/css/wpswup.css';
		if ( is_readable( $style ) ) {
			wp_enqueue_style( 'wpswup', WPSWUP_URL . 'assets/css/wpswup.css', array(), (string) filemtime( $style ) );
		}

		$dependencies = array();
		$asset_manager = WPSWUP_PATH . 'assets/js/asset-manager.js';
		if ( is_readable( $asset_manager ) ) {
			wp_enqueue_script(
				'wpswup-asset-manager',
				WPSWUP_URL . 'assets/js/asset-manager.js',
				array(),
				(string) filemtime( $asset_manager ),
				true
			);
			$dependencies[] = 'wpswup-asset-manager';
		}

		$lifecycle = WPSWUP_PATH . 'assets/js/lifecycle.js';
		if ( is_readable( $lifecycle ) ) {
			wp_enqueue_script(
				'wpswup-lifecycle',
				WPSWUP_URL . 'assets/js/lifecycle.js',
				$dependencies,
				(string) filemtime( $lifecycle ),
				true
			);
			$dependencies[] = 'wpswup-lifecycle';
		}

		$request_manager = WPSWUP_PATH . 'assets/js/request-manager.js';
		if ( is_readable( $request_manager ) ) {
			wp_enqueue_script(
				'wpswup-request-manager',
				WPSWUP_URL . 'assets/js/request-manager.js',
				$dependencies,
				(string) filemtime( $request_manager ),
				true
			);
			$dependencies[] = 'wpswup-request-manager';
		}

		if ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_cart_url' ) && function_exists( 'wc_get_checkout_url' ) ) {
			$routes = array(
				wp_parse_url( wc_get_cart_url(), PHP_URL_PATH ),
				wp_parse_url( wc_get_checkout_url(), PHP_URL_PATH ),
				function_exists( 'wc_get_page_permalink' ) ? wp_parse_url( wc_get_page_permalink( 'myaccount' ), PHP_URL_PATH ) : '',
			);
			$config['woocommerce'] = array(
				'fullPageRoutes' => array_values( array_unique( array_filter( $routes ) ) ),
			);

			$woocommerce_script = WPSWUP_PATH . 'assets/js/woocommerce.js';
			if ( is_readable( $woocommerce_script ) ) {
				wp_enqueue_script(
					'wpswup-woocommerce',
					WPSWUP_URL . 'assets/js/woocommerce.js',
					array_merge( array( 'jquery' ), $dependencies ),
					(string) filemtime( $woocommerce_script ),
					true
				);
				$dependencies[] = 'wpswup-woocommerce';
			}
		}

		wp_enqueue_script(
			'wpswup',
			WPSWUP_URL . 'assets/dist/wpswup.js',
			$dependencies,
			(string) filemtime( $script ),
			true
		);

		wp_add_inline_script(
			'wpswup',
			'window.WPSwupConfig = ' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';',
			'before'
		);
	}


	/**
	 * Expose the assets actually enqueued for this rendered page, including
	 * handles registered globally but enqueued conditionally by components.
	 */
	public function print_asset_manifest(): void {
		if ( is_admin() || ! function_exists( 'wp_scripts' ) || ! function_exists( 'wp_styles' ) ) {
			return;
		}

		$manifest = array(
			'scripts' => $this->get_enqueued_manifest( wp_scripts() ),
			'styles'  => $this->get_enqueued_manifest( wp_styles() ),
		);

		echo '<script type="application/json" id="wpswup-asset-manifest">' .
			wp_json_encode( $manifest, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) .
			'</script>';
	}

	/**
	 * Resolve enqueued handles and their registered dependency tree.
	 *
	 * @param \_WP_Dependency $registry WordPress script or style registry.
	 * @return array
	 */
	private function get_enqueued_manifest( $registry ): array {
		$items = array();
		$visited = array();

		$collect = function ( $handle ) use ( &$collect, &$items, &$visited, $registry ) {
			if ( isset( $visited[ $handle ] ) || empty( $registry->registered[ $handle ] ) ) {
				return;
			}

			$visited[ $handle ] = true;
			$dependency = $registry->registered[ $handle ];
			$src = isset( $dependency->src ) && is_string( $dependency->src ) ? $dependency->src : '';
			if ( $src && ! preg_match( '#^(https?:)?//#i', $src ) ) {
				$src = 0 === strpos( $src, '/' )
					? home_url( $src )
					: ( isset( $registry->base_url ) ? trailingslashit( $registry->base_url ) : '' ) . $src;
			}

			$dependencies = isset( $dependency->deps ) && is_array( $dependency->deps ) ? AssetScope::filter_dependency_handles( array_values( $dependency->deps ), $registry ) : array();
			if ( ! AssetScope::is_managed_url( $src ) ) {
				foreach ( $dependencies as $child ) {
					$collect( $child );
				}
				return;
			}

			$items[ $handle ] = array(
				'handle'       => (string) $handle,
				'src'          => $src,
				'dependencies' => $dependencies,
			);

			foreach ( $dependencies as $child ) {
				$collect( $child );
			}
		};

		foreach ( (array) $registry->queue as $handle ) {
			$collect( $handle );
		}

		return array_values( $items );
	}

	/** Apply saved JavaScript policies to WordPress-enqueued script tags. */
	public function mark_swup_script_attributes( array $attributes ): array {
		$id = isset( $attributes['id'] ) ? (string) $attributes['id'] : '';
		if ( 'wpswup-js' === $id ) {
			$attributes['data-swup-ignore-script'] = true;
			return $attributes;
		}
		if ( preg_match( '/^(.*)-js$/', $id, $matches ) ) {
			$handle = sanitize_key( $matches[1] );
			$scripts = wp_scripts();
			$src = isset( $scripts->registered[ $handle ]->src ) ? (string) $scripts->registered[ $handle ]->src : '';
			if ( '' !== $src && ! preg_match( '#^(https?:)?//#i', $src ) ) $src = 0 === strpos( $src, '/' ) ? home_url( $src ) : trailingslashit( $scripts->base_url ) . $src;
			if ( ! AssetInventory::is_trackable_url( $src ) ) return $attributes;
			$policy = isset( $this->asset_policies['scripts'][ $handle ]['policy'] ) ? $this->asset_policies['scripts'][ $handle ]['policy'] : 'once';
			$attributes['data-wpswup-asset'] = $handle;
			$attributes['data-wpswup-policy'] = $policy;
			if ( 'reload' === $policy ) $attributes['data-swup-reload-script'] = true;
			if ( 'reinitialize' === $policy ) $attributes['data-wpswup-reinitialize'] = true;
		}
		return $attributes;
	}

	public function mark_style_attributes( string $html, string $handle, string $href, string $media ): string {
		if ( ! AssetInventory::is_trackable_url( $href ) ) return $html;
		$policy = isset( $this->asset_policies['styles'][ $handle ]['policy'] ) ? $this->asset_policies['styles'][ $handle ]['policy'] : 'page';
		$attributes = ' data-wpswup-asset="' . esc_attr( $handle ) . '" data-wpswup-policy="' . esc_attr( $policy ) . '"';
		if ( 'persist' === $policy ) $attributes .= ' data-wpswup-persist';
		return preg_replace( '/<link\b/', '<link' . $attributes, $html, 1 );
	}

	public function print_preloads(): void {
		$current_path = wp_parse_url( home_url( add_query_arg( array() ) ), PHP_URL_PATH );
		$current_path = is_string( $current_path ) ? $current_path : '/';
		$printed = array();
		foreach ( array( 'scripts' => 'script', 'styles' => 'style' ) as $collection => $type ) {
			if ( empty( $this->asset_policies[ $collection ] ) || ! is_array( $this->asset_policies[ $collection ] ) ) continue;
			foreach ( $this->asset_policies[ $collection ] as $asset ) {
				if ( empty( $asset['policy'] ) || 'preload' !== $asset['policy'] || empty( $asset['src'] ) ) continue;
				$pages = isset( $asset['pages'] ) && is_array( $asset['pages'] ) ? $asset['pages'] : array();
				$paths = array_map( static function ( $page ) { return wp_parse_url( $page, PHP_URL_PATH ); }, $pages );
				if ( $paths && ! in_array( $current_path, $paths, true ) ) continue;
				$src = esc_url( $asset['src'] );
				if ( ! $src || isset( $printed[ $src ] ) ) continue;
				$printed[ $src ] = true;
				printf( '<link rel="preload" href="%1$s" as="%2$s"%3$s>' . "\n", $src, esc_attr( $type ), 'script' === $type ? ' crossorigin' : '' );
			}
		}
	}
}
