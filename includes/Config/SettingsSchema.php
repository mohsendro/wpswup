<?php
namespace WPSwup\Config;

defined( 'ABSPATH' ) || exit;

/**
 * Declarative schema for the WordPress settings UI.
 *
 * Callback-valued Swup options are intentionally exposed through JS hooks,
 * not JSON, because PHP/JSON settings cannot safely serialize functions.
 */
final class SettingsSchema {
	public static function core(): array {
		return array(
			'containers' => array( 'label' => __( 'Content containers', 'wpswup' ), 'type' => 'list', 'description' => __( 'CSS selectors replaced during navigation. One selector per line. Must exist on every frontend page.', 'wpswup' ) ),
			'theme' => array( 'label' => __( 'Page transition theme', 'wpswup' ), 'type' => 'select', 'choices' => array( 'none' => __( 'None (custom CSS)', 'wpswup' ), 'fade' => __( 'Fade', 'wpswup' ), 'slide' => __( 'Slide', 'wpswup' ), 'overlay' => __( 'Overlay', 'wpswup' ) ), 'description' => __( 'Choose one official Swup theme. Selecting a theme automatically adds its bundled animation styles and plugin.', 'wpswup' ) ),
			'themeMainElement' => array( 'label' => __( 'Theme element selector', 'wpswup' ), 'type' => 'text', 'description' => __( 'Main element animated by Fade and Slide themes. Defaults to main.', 'wpswup' ) ),
			'themeSlideReversed' => array( 'label' => __( 'Reverse Slide direction', 'wpswup' ), 'type' => 'boolean' ),
			'themeOverlayDirection' => array( 'label' => __( 'Overlay direction', 'wpswup' ), 'type' => 'select', 'choices' => array( 'to-right' => __( 'Right', 'wpswup' ), 'to-left' => __( 'Left', 'wpswup' ), 'to-bottom' => __( 'Bottom', 'wpswup' ), 'to-top' => __( 'Top', 'wpswup' ) ) ),
			'ignoreVisitSelectors' => array( 'label' => __( 'Ignore navigation selectors', 'wpswup' ), 'type' => 'list', 'description' => __( 'Links inside these elements use normal browser navigation. WordPress admin, REST, AJAX and WooCommerce exclusions always remain active. One CSS selector per line.', 'wpswup' ) ),
			'linkSelector' => array( 'label' => __( 'Link selector', 'wpswup' ), 'type' => 'text', 'description' => __( 'CSS selector for links intercepted by Swup.', 'wpswup' ) ),
			'navigationTriggers' => array( 'label' => __( 'Custom navigation triggers', 'wpswup' ), 'type' => 'list', 'description' => __( 'One CSS selector per line for non-link controls (buttons, divs, custom elements or GET forms). Clickable elements need data-swup-to or data-url with a destination URL. GET forms can use their action and query fields automatically. POST forms are never intercepted.', 'wpswup' ) ),
			'animationSelector' => array( 'label' => __( 'Animation selector', 'wpswup' ), 'type' => 'text', 'description' => __( 'Selector Swup watches to determine when CSS animations finish.', 'wpswup' ) ),
			'cache' => array( 'label' => __( 'Page cache', 'wpswup' ), 'type' => 'boolean', 'description' => __( 'Keep fetched pages in memory for faster repeat visits.', 'wpswup' ) ),
			'animateHistoryBrowsing' => array( 'label' => __( 'Animate browser history', 'wpswup' ), 'type' => 'boolean', 'description' => __( 'Animate back/forward visits. Enabling this changes native scroll restoration behavior.', 'wpswup' ) ),
			'linkToSelf' => array( 'label' => __( 'Current-page links', 'wpswup' ), 'type' => 'select', 'choices' => array( 'scroll' => __( 'Scroll to top', 'wpswup' ), 'navigate' => __( 'Perform navigation', 'wpswup' ) ) ),
			'animationScope' => array( 'label' => __( 'Animation scope', 'wpswup' ), 'type' => 'select', 'choices' => array( 'html' => 'HTML', 'containers' => __( 'Content containers', 'wpswup' ) ) ),
			'native' => array( 'label' => __( 'Native View Transitions', 'wpswup' ), 'type' => 'boolean', 'description' => __( 'Use the browser View Transitions API where supported.', 'wpswup' ) ),
			'timeout' => array( 'label' => __( 'Request timeout (ms)', 'wpswup' ), 'type' => 'number', 'description' => __( '0 disables the timeout and uses the normal browser fallback behavior.', 'wpswup' ) ),
			'requestHeaders' => array( 'label' => __( 'Request headers (JSON)', 'wpswup' ), 'type' => 'json', 'description' => __( 'An object of HTTP headers sent with Swup requests.', 'wpswup' ) ),
		);
	}

	public static function plugins(): array {
		return array(
			'a11y' => array( 'label' => __( 'Accessibility', 'wpswup' ), 'description' => __( 'Announces page changes, restores focus and respects reduced-motion preferences.', 'wpswup' ), 'fields' => array(
				'headingSelector' => array( 'label' => __( 'Heading selectors', 'wpswup' ), 'type' => 'list' ),
				'respectReducedMotion' => array( 'label' => __( 'Respect reduced motion', 'wpswup' ), 'type' => 'boolean' ),
				'autofocus' => array( 'label' => __( 'Focus autofocus elements', 'wpswup' ), 'type' => 'boolean' ),
				'announcements' => array( 'label' => __( 'Announcements (JSON)', 'wpswup' ), 'type' => 'json' ),
			) ),
			'bodyClass' => array( 'label' => __( 'Body Class', 'wpswup' ), 'description' => __( 'Updates body classes and selected attributes after navigation.', 'wpswup' ), 'fields' => array(
				'prefix' => array( 'label' => __( 'Class prefix', 'wpswup' ), 'type' => 'text' ),
				'attributes' => array( 'label' => __( 'Additional attributes', 'wpswup' ), 'type' => 'list' ),
			) ),
			'debug' => array( 'label' => __( 'Debug', 'wpswup' ), 'description' => __( 'Logs Swup hooks and common integration warnings. Recommended only during development.', 'wpswup' ), 'fields' => array(
				'globalInstance' => array( 'label' => __( 'Expose instance as window.swup', 'wpswup' ), 'type' => 'boolean' ),
			) ),
			'forms' => array( 'label' => __( 'Forms', 'wpswup' ), 'description' => __( 'Submits opted-in forms through Swup. Mark forms with data-swup-form.', 'wpswup' ), 'fields' => array(
				'formSelector' => array( 'label' => __( 'Form selector', 'wpswup' ), 'type' => 'text' ),
				'inlineFormSelector' => array( 'label' => __( 'Inline form selector', 'wpswup' ), 'type' => 'text' ),
				'stripEmptyParams' => array( 'label' => __( 'Strip empty GET parameters', 'wpswup' ), 'type' => 'boolean' ),
			) ),
			'fragment' => array( 'label' => __( 'Fragment', 'wpswup' ), 'description' => __( 'Replaces selected page fragments when URL rules match. Rules are entered as JSON.', 'wpswup' ), 'fields' => array(
				'rules' => array( 'label' => __( 'Fragment rules (JSON)', 'wpswup' ), 'type' => 'json' ),
				'debug' => array( 'label' => __( 'Debug fragment matching', 'wpswup' ), 'type' => 'boolean' ),
			) ),
			'head' => array( 'label' => __( 'Head', 'wpswup' ), 'description' => __( 'Loads and removes page-specific stylesheets as the destination page changes. Use WordPress wp_enqueue_style() conditionally for each page; new stylesheets are loaded automatically.', 'wpswup' ), 'fields' => array(
				'persistAssets' => array( 'label' => __( 'Persist all orphaned assets', 'wpswup' ), 'type' => 'boolean', 'description' => __( 'Keep all old stylesheet, style and external script tags even when absent from the destination. Usually leave disabled for page-specific CSS.', 'wpswup' ) ),
				'persistTags' => array( 'label' => __( 'Persist selected tags (CSS selector)', 'wpswup' ), 'type' => 'text', 'description' => __( 'Keep only matching tags from the old head. Enter a CSS selector, for example style[data-keep-style] or link[data-global-style].', 'wpswup' ) ),
				'awaitAssets' => array( 'label' => __( 'Wait for stylesheets to load', 'wpswup' ), 'type' => 'boolean', 'description' => __( 'Wait for newly added stylesheets before showing the destination page to reduce CSS flashes.', 'wpswup' ) ),
				'attributes' => array( 'label' => __( 'HTML attributes to update', 'wpswup' ), 'type' => 'list' ),
			) ),
			'js' => array( 'label' => __( 'JavaScript animations', 'wpswup' ), 'description' => __( 'Advanced callback-based animations. Configure executable animation functions through the wpswup:before-init JavaScript event; JSON cannot represent functions.', 'wpswup' ), 'fields' => array(
				'animations' => array( 'label' => __( 'Animation definitions (JSON)', 'wpswup' ), 'type' => 'json' ),
			) ),
			'parallel' => array( 'label' => __( 'Parallel', 'wpswup' ), 'description' => __( 'Runs outgoing and incoming container animations in parallel.', 'wpswup' ), 'fields' => array(
				'containers' => array( 'label' => __( 'Parallel containers', 'wpswup' ), 'type' => 'list' ),
				'keep' => array( 'label' => __( 'Previous containers to keep (JSON number/object)', 'wpswup' ), 'type' => 'json' ),
			) ),
			'preload' => array( 'label' => __( 'Preload', 'wpswup' ), 'description' => __( 'Preloads links on hover, touch, explicit opt-in or viewport visibility.', 'wpswup' ), 'fields' => array(
				'throttle' => array( 'label' => __( 'Concurrent requests', 'wpswup' ), 'type' => 'number' ),
				'preloadHoveredLinks' => array( 'label' => __( 'Preload hovered links', 'wpswup' ), 'type' => 'boolean' ),
				'preloadTouchLinks' => array( 'label' => __( 'Preload touched links', 'wpswup' ), 'type' => 'boolean' ),
				'preloadVisibleLinks' => array( 'label' => __( 'Preload visible links (JSON)', 'wpswup' ), 'type' => 'json' ),
				'preloadInitialPage' => array( 'label' => __( 'Preload initial page', 'wpswup' ), 'type' => 'boolean' ),
			) ),
			'progress' => array( 'label' => __( 'Progress Bar', 'wpswup' ), 'description' => __( 'Displays a progress indicator after the configured delay (300 ms by default). Set the delay to 0 to show it on every navigation.', 'wpswup' ), 'fields' => array(
				'className' => array( 'label' => __( 'CSS class', 'wpswup' ), 'type' => 'text' ),
				'transition' => array( 'label' => __( 'Transition duration (ms)', 'wpswup' ), 'type' => 'number' ),
				'delay' => array( 'label' => __( 'Display delay (ms)', 'wpswup' ), 'type' => 'number', 'description' => __( 'Wait this long before showing the bar. Set to 0 to show it immediately on every navigation.', 'wpswup' ) ),
				'initialValue' => array( 'label' => __( 'Initial progress (0–1)', 'wpswup' ), 'type' => 'number' ),
				'finishAnimation' => array( 'label' => __( 'Finish animation before hiding', 'wpswup' ), 'type' => 'boolean' ),
			) ),
			'routeName' => array( 'label' => __( 'Route Name', 'wpswup' ), 'description' => __( 'Matches URL patterns and adds route classes for route-specific transitions.', 'wpswup' ), 'fields' => array(
				'routes' => array( 'label' => __( 'Routes (JSON)', 'wpswup' ), 'type' => 'json' ),
				'unknownRoute' => array( 'label' => __( 'Unknown route name', 'wpswup' ), 'type' => 'text' ),
				'matchOptions' => array( 'label' => __( 'Match options (JSON)', 'wpswup' ), 'type' => 'json' ),
				'paths' => array( 'label' => __( 'Add raw path classes', 'wpswup' ), 'type' => 'boolean' ),
			) ),
			'scripts' => array( 'label' => __( 'Scripts', 'wpswup' ), 'description' => __( 'Safely re-evaluates only scripts explicitly marked for reload by default. Keep vendor libraries such as Fancybox and Swiper unmarked and initialize their page instances with the Lifecycle API.', 'wpswup' ), 'fields' => array(
				'head' => array( 'label' => __( 'Allow marked head scripts', 'wpswup' ), 'type' => 'boolean' ),
				'body' => array( 'label' => __( 'Allow marked body scripts', 'wpswup' ), 'type' => 'boolean' ),
				'optin' => array( 'label' => __( 'Only reload scripts marked data-swup-reload-script (recommended)', 'wpswup' ), 'type' => 'boolean', 'description' => __( 'When enabled, only script tags with data-swup-reload-script are re-evaluated. Leave vendor/library files unmarked to prevent duplicate global definitions. Disable only for legacy sites that explicitly require global script re-evaluation.', 'wpswup' ) ),
			) ),
			'ga' => array( 'label' => __( 'Google Analytics', 'wpswup' ), 'description' => __( 'Tracks virtual page views through an existing gtag.js or analytics.js installation. The initial page view is handled by your tracking snippet. Do not enable this together with GTM if GTM already sends Google Analytics page views.', 'wpswup' ), 'fields' => array(
				'gaMeasurementId' => array( 'label' => __( 'GA4 Measurement ID (gtag.js only)', 'wpswup' ), 'type' => 'text', 'description' => __( 'Required when using gtag.js (for example G-XXXXXXXXXX). Leave empty when using analytics.js.', 'wpswup' ) ),
			) ),
			'gtm' => array( 'label' => __( 'Google Tag Manager', 'wpswup' ), 'description' => __( 'Pushes a VirtualPageview event to an existing dataLayer after each Swup navigation. Configure a matching trigger in Google Tag Manager. The initial page view is handled by your GTM container.', 'wpswup' ), 'fields' => array() ),
			'matomo' => array( 'label' => __( 'Matomo Analytics', 'wpswup' ), 'description' => __( 'Tracks virtual page views through an existing Matomo _paq tracker. The initial page view is handled by your Matomo tracking snippet.', 'wpswup' ), 'fields' => array() ),
			'scroll' => array( 'label' => __( 'Scroll', 'wpswup' ), 'description' => __( 'Customizes animated scrolling, offsets and nested scroll containers.', 'wpswup' ), 'fields' => array(
				'doScrollingRightAway' => array( 'label' => __( 'Scroll immediately', 'wpswup' ), 'type' => 'boolean' ),
				'animateScroll' => array( 'label' => __( 'Animated scrolling (JSON boolean/object)', 'wpswup' ), 'type' => 'json' ),
				'offset' => array( 'label' => __( 'Scroll offset (JSON number/object)', 'wpswup' ), 'type' => 'json' ),
				'scrollContainers' => array( 'label' => __( 'Scroll container selector', 'wpswup' ), 'type' => 'text' ),
				'markScrollTarget' => array( 'label' => __( 'Mark scroll target', 'wpswup' ), 'type' => 'boolean' ),
			) ),
		);
	}
}
