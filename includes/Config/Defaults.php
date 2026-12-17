<?php
namespace WPSwup\Config;

defined( 'ABSPATH' ) || exit;

final class Defaults {
	public static function get(): array {
		return array(
			'enabled' => true,
			'swup' => array(
				'containers' => array( 'main' ),
				'linkSelector' => 'a[href]',
				'animationSelector' => 'main',
				'cache' => true,
				'animateHistoryBrowsing' => false,
				'linkToSelf' => 'scroll',
				'animationScope' => 'html',
				'timeout' => 0,
				'native' => false,
				'requestHeaders' => array(
					'X-Requested-With' => 'swup',
					'Accept' => 'text/html, application/xhtml+xml',
				),
			),
			'plugins' => array(
				'a11y' => array( 'enabled' => false, 'options' => array() ),
				'bodyClass' => array( 'enabled' => false, 'options' => array() ),
				'debug' => array( 'enabled' => false, 'options' => array() ),
				'forms' => array( 'enabled' => false, 'options' => array() ),
				'fragment' => array( 'enabled' => false, 'options' => array( 'rules' => array() ) ),
				'head' => array( 'enabled' => false, 'options' => array() ),
				'js' => array( 'enabled' => false, 'options' => array() ),
				'parallel' => array( 'enabled' => false, 'options' => array() ),
				'preload' => array( 'enabled' => false, 'options' => array() ),
				'progress' => array( 'enabled' => false, 'options' => array() ),
				'routeName' => array( 'enabled' => false, 'options' => array() ),
				'scripts' => array( 'enabled' => false, 'options' => array() ),
				'scroll' => array( 'enabled' => false, 'options' => array() ),
			),
		);
	}
}
