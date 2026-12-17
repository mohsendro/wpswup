<?php
namespace WPSwup\Config;

defined( 'ABSPATH' ) || exit;

final class SwupConfig {
	public function get(): array {
		$defaults = Defaults::get();
		$saved    = get_option( 'wpswup_settings', array() );
		$saved    = is_array( $saved ) ? $saved : array();

		$config = array(
			'enabled' => isset( $saved['enabled'] ) ? (bool) $saved['enabled'] : $defaults['enabled'],
			'swup' => isset( $saved['swup'] ) && is_array( $saved['swup'] )
				? array_replace( $defaults['swup'], $saved['swup'] )
				: $defaults['swup'],
			'plugins' => $defaults['plugins'],
		);

		if ( empty( $config['enabled'] ) ) {
			return array();
		}

		if ( isset( $saved['plugins'] ) && is_array( $saved['plugins'] ) ) {
			foreach ( $defaults['plugins'] as $key => $default ) {
				$stored = isset( $saved['plugins'][ $key ] ) && is_array( $saved['plugins'][ $key ] )
					? $saved['plugins'][ $key ]
					: array();
				$config['plugins'][ $key ]['enabled'] = isset( $stored['enabled'] )
					? (bool) $stored['enabled']
					: (bool) $default['enabled'];
				if ( isset( $stored['options'] ) && is_array( $stored['options'] ) ) {
					$config['plugins'][ $key ]['options'] = array_replace( $default['options'], $stored['options'] );
				}
			}
		}

		$config['swup'] = $this->sanitize_swup_options( $config['swup'] );
		$config['swup'] = apply_filters( 'wpswup_swup_options', $config['swup'] );
		$config['plugins'] = apply_filters( 'wpswup_plugins_config', $config['plugins'] );
		$config = apply_filters( 'wpswup_config', $config );

		return is_array( $config ) ? $config : array();
	}

	private function sanitize_swup_options( array $options ): array {
		$allowed = array(
			'containers',
			'linkSelector',
			'animationSelector',
			'cache',
			'animateHistoryBrowsing',
			'linkToSelf',
			'animationScope',
			'native',
			'requestHeaders',
			'timeout',
		);

		$options = array_intersect_key( $options, array_flip( $allowed ) );
		$options['containers'] = isset( $options['containers'] ) && is_array( $options['containers'] )
			? array_values( array_filter( $options['containers'], 'is_string' ) )
			: array( 'main' );
		$options['requestHeaders'] = isset( $options['requestHeaders'] ) && is_array( $options['requestHeaders'] )
			? $options['requestHeaders']
			: array();

		return $options;
	}
}
