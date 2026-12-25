<?php
namespace WPSwup\Config;

defined( 'ABSPATH' ) || exit;

final class SwupConfig {
	public function get(): array {
		$defaults = Defaults::get();
		$core_defaults = array( 'enabled' => true, 'swup' => $defaults['swup'] );
		$core = get_option( 'wpswup_core_settings', $core_defaults );
		$core = is_array( $core ) ? array_replace_recursive( $core_defaults, $core ) : $core_defaults;

		// Read the old combined option as a fallback until the admin migration runs.
		if ( false === get_option( 'wpswup_core_settings', false ) ) {
			$legacy = get_option( 'wpswup_settings', array() );
			if ( is_array( $legacy ) ) {
				$core['enabled'] = isset( $legacy['enabled'] ) ? (bool) $legacy['enabled'] : $core['enabled'];
				if ( isset( $legacy['swup'] ) && is_array( $legacy['swup'] ) ) {
					$core['swup'] = array_replace( $defaults['swup'], $legacy['swup'] );
				}
			}
		}

		$config = array(
			'enabled' => (bool) $core['enabled'],
			'swup' => $core['swup'],
			'plugins' => $defaults['plugins'],
			'assets' => get_option( 'wpswup_asset_registry', array( 'scripts' => array(), 'styles' => array() ) ),
		);

		if ( empty( $config['enabled'] ) ) {
			return array();
		}

		foreach ( $defaults['plugins'] as $key => $default ) {
			$stored = get_option( 'wpswup_plugin_' . strtolower( $key ) . '_settings', null );
			if ( ! is_array( $stored ) ) {
				$legacy = get_option( 'wpswup_settings', array() );
				$stored = isset( $legacy['plugins'][ $key ] ) && is_array( $legacy['plugins'][ $key ] ) ? $legacy['plugins'][ $key ] : array();
			}
			$config['plugins'][ $key ]['enabled'] = isset( $stored['enabled'] )
				? (bool) $stored['enabled']
				: (bool) $default['enabled'];
			if ( isset( $stored['options'] ) && is_array( $stored['options'] ) ) {
				$config['plugins'][ $key ]['options'] = array_replace( $default['options'], $stored['options'] );
			}
		}

		$config['swup'] = $this->sanitize_swup_options( $config['swup'] );
		$config['swup'] = apply_filters( 'wpswup_swup_options', $config['swup'] );
		$config['plugins'] = apply_filters( 'wpswup_plugins_config', $config['plugins'] );

		$persist_selector = 'link[data-wpswup-persist],style[data-wpswup-persist]';
		if ( ! empty( $config['plugins']['head']['enabled'] ) ) {
			$current = isset( $config['plugins']['head']['options']['persistTags'] ) ? trim( (string) $config['plugins']['head']['options']['persistTags'] ) : '';
			$config['plugins']['head']['options']['persistTags'] = '' === $current ? $persist_selector : $current . ', ' . $persist_selector;
		}
		$config = apply_filters( 'wpswup_config', $config );

		return is_array( $config ) ? $config : array();
	}

	private function sanitize_swup_options( array $options ): array {
		$allowed = array( 'containers', 'ignoreVisitSelectors', 'navigationTriggers', 'theme', 'themeMainElement', 'themeSlideReversed', 'themeOverlayDirection', 'linkSelector', 'animationSelector', 'cache', 'animateHistoryBrowsing', 'linkToSelf', 'animationScope', 'native', 'requestHeaders', 'timeout' );
		$options = array_intersect_key( $options, array_flip( $allowed ) );
		$options['containers'] = isset( $options['containers'] ) && is_array( $options['containers'] )
			? array_values( array_filter( $options['containers'], 'is_string' ) )
			: array( 'main' );
		$options['ignoreVisitSelectors'] = isset( $options['ignoreVisitSelectors'] ) && is_array( $options['ignoreVisitSelectors'] )
			? array_values( array_filter( $options['ignoreVisitSelectors'], 'is_string' ) )
			: array( '[data-no-swup]' );
		$options['navigationTriggers'] = isset( $options['navigationTriggers'] ) && is_array( $options['navigationTriggers'] )
			? array_values( array_filter( $options['navigationTriggers'], 'is_string' ) )
			: array();
		$options['requestHeaders'] = isset( $options['requestHeaders'] ) && is_array( $options['requestHeaders'] )
			? $options['requestHeaders']
			: array();
		return $options;
	}
}
