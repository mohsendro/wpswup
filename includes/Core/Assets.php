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
}
