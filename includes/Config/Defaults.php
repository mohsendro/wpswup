<?php
namespace WPSwup\Config;

defined( 'ABSPATH' ) || exit;

final class Defaults {
	public static function get(): array {
		return array(
			'enabled' => true,
			'swup' => array(
				'containers' => array( 'main' ),
				'theme' => 'none',
				'themeMainElement' => '',
				'themeSlideReversed' => false,
				'themeOverlayDirection' => 'to-right',
				'ignoreVisitSelectors' => array( '[data-no-swup]' ),
				'linkSelector' => 'a[href]',
				'navigationTriggers' => array(),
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
				'a11y' => array(
					'enabled' => true,
					'options' => array(
						'headingSelector' => array( 'main h1', 'h1' ),
						'respectReducedMotion' => true,
						'autofocus' => false,
						'announcements' => array(
							'visit' => __( 'Navigated to: {title}', 'wpswup' ),
							'url' => __( 'New page at {url}', 'wpswup' ),
						),
					),
				),
				'bodyClass' => array(
					'enabled' => true,
					'options' => array( 'prefix' => '', 'attributes' => array( 'lang', 'dir' ) ),
				),
				'debug' => array( 'enabled' => false, 'options' => array( 'globalInstance' => false ) ),
				'forms' => array(
					'enabled' => false,
					'options' => array(
						'formSelector' => 'form[data-swup-form]',
						'inlineFormSelector' => 'form[data-swup-inline-form]',
						'stripEmptyParams' => false,
					),
				),
				'fragment' => array( 'enabled' => false, 'options' => array( 'rules' => array(), 'debug' => false ) ),
				'head' => array(
					'enabled' => true,
					'options' => array(
						'persistAssets' => false,
						'persistTags' => '',
						'awaitAssets' => true,
						'attributes' => array( 'lang', 'dir' ),
					),
				),
				'js' => array( 'enabled' => false, 'options' => array( 'animations' => array() ) ),
				'parallel' => array( 'enabled' => false, 'options' => array( 'containers' => array(), 'keep' => 0 ) ),
				'preload' => array(
					'enabled' => false,
					'options' => array(
						'throttle' => 5,
						'preloadHoveredLinks' => true,
						'preloadTouchLinks' => true,
						'preloadVisibleLinks' => false,
						'preloadInitialPage' => true,
					),
				),
				'progress' => array(
					'enabled' => false,
					'options' => array(
						'className' => 'swup-progress-bar',
						'transition' => 300,
						'delay' => 300,
						'initialValue' => 0.25,
						'finishAnimation' => true,
					),
				),
				'routeName' => array(
					'enabled' => false,
					'options' => array(
						'routes' => array(),
						'unknownRoute' => 'unknown',
						'matchOptions' => array(),
						'paths' => false,
					),
				),
				'scripts' => array( 'enabled' => false, 'options' => array( 'head' => true, 'body' => true, 'optin' => true ) ),
				'scroll' => array(
					'enabled' => false,
					'options' => array(
						'doScrollingRightAway' => false,
						'animateScroll' => array( 'betweenPages' => true, 'samePageWithHash' => true, 'samePage' => true ),
						'offset' => 0,
						'scrollContainers' => '[data-swup-scroll-container]',
						'markScrollTarget' => false,
					),
				),
				'ga' => array(
					'enabled' => false,
					'options' => array( 'gaMeasurementId' => '' ),
				),
				'gtm' => array( 'enabled' => false, 'options' => array() ),
				'matomo' => array( 'enabled' => false, 'options' => array() ),
			),
		);
	}
}
