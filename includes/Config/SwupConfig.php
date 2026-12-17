<?php
namespace WPSwup\Config;

defined( 'ABSPATH' ) || exit;

final class SwupConfig {
	public function get(): array {
		$defaults = Defaults::get();
		$saved    = get_option( 'wpswup_settings', array() );
		$saved    = is_array( $saved ) ? $saved : array();
		$config   = array_replace_recursive( $defaults, $saved );

		if ( empty( $config['enabled'] ) ) {
			return array();
		}

		$config['swup'] = $this->sanitize_swup_options( $config['swup'] );
		foreach ( $config['plugins'] as $key => $plugin ) {
			$config['plugins'][ $key ] = array(
				'enabled' => ! empty( $plugin['enabled'] ),
				'options' => is_array( $plugin['options'] ) ? $plugin['options'] : array(),
			);
		}

		$config['swup'] = apply_filters( 'wpswup_swup_options', $config['swup'] );
		$config['plugins'] = apply_filters( 'wpswup_plugins_config', $config['plugins'] );

		return $config;
	}

	private function sanitize_swup_options( array $options ): array {
		$allowed = array(
			'containers', 'linkSelector', 'animationSelector', 'cache', 'preload',
			'skipPopStateHandling', 'linkToSelf', 'animateHistoryBrowsing',
			'animationScope', 'native', 'resolveUrl', 'requestHeaders', 'timeout',
		);
		return array_intersect_key( $options, array_flip( $allowed ) );
	}
}
