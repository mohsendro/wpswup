<?php
namespace WPSwup\Core;

use WPSwup\Config\SwupConfig;

defined( 'ABSPATH' ) || exit;

final class Assets {
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 20 );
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

		add_filter( 'script_loader_tag', array( $this, 'mark_swup_script' ), 10, 3 );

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

	/** Keep the Swup bootstrap out of the Scripts plugin re-evaluation pass. */
	public function mark_swup_script( string $tag, string $handle, string $src ): string {
		if ( 'wpswup' !== $handle || false !== strpos( $tag, 'data-swup-ignore-script' ) ) {
			return $tag;
		}
		return preg_replace( '/<script\\b/', '<script data-swup-ignore-script', $tag, 1 );
	}
}
