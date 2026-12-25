<?php
/**
 * Lightweight WordPress-function harness for settings/config regression tests.
 * Run with: php tests/php/run.php
 */
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['wpswup_test_options'] = array();
$GLOBALS['wpswup_test_errors'] = array();

function __( $text, $domain = null ) { return $text; }
function get_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['wpswup_test_options'] ) ? $GLOBALS['wpswup_test_options'][ $name ] : $default;
}
function add_settings_error( $setting, $code, $message ) { $GLOBALS['wpswup_test_errors'][] = compact( 'setting', 'code', 'message' ); }
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ); }
function wp_unslash( $value ) { return is_string( $value ) ? stripslashes( $value ) : $value; }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_textarea_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function apply_filters( $hook, $value ) { return $value; }
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
function absint( $value ) { return abs( (int) $value ); }

require_once __DIR__ . '/../../includes/Config/Defaults.php';
require_once __DIR__ . '/../../includes/Config/SettingsSchema.php';
require_once __DIR__ . '/../../includes/Admin/SettingsPage.php';
require_once __DIR__ . '/../../includes/Admin/CompatibilityAssistantPage.php';
require_once __DIR__ . '/../../includes/Admin/EnqueueManagerPage.php';
require_once __DIR__ . '/../../includes/Config/SwupConfig.php';

function assert_same( $expected, $actual, $message ) {
	if ( $expected !== $actual ) {
		fwrite( STDERR, "FAIL: {$message}\nExpected: " . var_export( $expected, true ) . "\nActual: " . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
}

$defaults = \WPSwup\Config\Defaults::get();
assert_same( 16, count( $defaults['plugins'] ), '13 official plugins and 3 analytics integrations are represented in defaults' );
assert_same( false, $defaults['plugins']['ga']['enabled'], 'Google Analytics is disabled by default' );
assert_same( false, $defaults['plugins']['gtm']['enabled'], 'Google Tag Manager is disabled by default' );
assert_same( false, $defaults['plugins']['matomo']['enabled'], 'Matomo is disabled by default' );
assert_same( true, $defaults['plugins']['scripts']['options']['optin'], 'Scripts plugin uses safe opt-in mode by default' );
$page = new \WPSwup\Admin\SettingsPage();
assert_same( true, class_exists( '\WPSwup\Admin\CompatibilityAssistantPage' ), 'compatibility assistant admin class is available' );
assert_same( true, class_exists( '\WPSwup\Admin\EnqueueManagerPage' ), 'enqueue manager admin class is available' );
$enqueue_page = new \WPSwup\Admin\EnqueueManagerPage();
$enqueue_rules = $enqueue_page->sanitize( array( 'rules_json' => '[{"type":"script","target":"handle:gallery","action":"keep","location":"footer","strategy":"defer","conditions":{"scope":"singular","post_type":"page","post_id":42}},{"type":"style","target":"path:/wp-content/themes/site/product.css","action":"keep","location":"head","conditions":{"scope":"taxonomy","taxonomy":"product_cat","term":"valves"}}]' ) );
assert_same( 2, count( $enqueue_rules['rules'] ), 'enqueue rules JSON is normalized and saved' );
assert_same( 'handle:gallery', $enqueue_rules['rules'][0]['target'], 'enqueue rule can target a registered handle' );
assert_same( 42, $enqueue_rules['rules'][0]['conditions']['post_id'], 'enqueue rule supports singular content IDs' );
assert_same( 'path:/wp-content/themes/site/product.css', $enqueue_rules['rules'][1]['target'], 'enqueue rule supports absolute path targets' );
assert_same( 'taxonomy', $enqueue_rules['rules'][1]['conditions']['scope'], 'enqueue rule supports taxonomy hierarchy' );
$enqueue_table_rules = $enqueue_page->sanitize( array( 'rules' => array(
	array( 'enabled' => '1', 'type' => 'script', 'target_type' => 'handle', 'target_value' => 'gallery', 'action' => 'keep', 'location' => 'footer', 'strategy' => 'defer', 'conditions' => array( 'scope' => 'singular', 'post_type' => 'page', 'post_id' => '42' ) ),
	array( 'enabled' => '0', 'type' => 'style', 'target_type' => 'path', 'target_value' => '/wp-content/themes/site/product.css', 'action' => 'dequeue', 'location' => 'head', 'strategy' => 'normal', 'conditions' => array( 'scope' => 'taxonomy', 'taxonomy' => 'product_cat', 'term' => 'valves' ) ),
) ) );
assert_same( 2, count( $enqueue_table_rules['rules'] ), 'repeatable Enqueue table rows are normalized' );
assert_same( 'handle:gallery', $enqueue_table_rules['rules'][0]['target'], 'Enqueue table builds handle targets' );
assert_same( 42, $enqueue_table_rules['rules'][0]['conditions']['post_id'], 'Enqueue table stores nested singular conditions' );
assert_same( false, $enqueue_table_rules['rules'][1]['enabled'], 'Enqueue table preserves disabled rules' );
assert_same( 'valves', $enqueue_table_rules['rules'][1]['conditions']['term'], 'Enqueue table stores nested taxonomy term conditions' );

$core_input = array(
	'enabled' => '1',
	'swup' => array(
		'containers' => "#app\n#site-header",
		'theme' => 'slide',
		'themeMainElement' => '#app',
		'themeSlideReversed' => '1',
		'themeOverlayDirection' => 'to-left',
		'ignoreVisitSelectors' => "[data-no-swup]\n.external-link",
		'linkSelector' => 'a[href]:not([target="_blank"])',
		'animationSelector' => '.transition-main',
		'animateHistoryBrowsing' => '1',
		'linkToSelf' => 'navigate',
		'animationScope' => 'containers',
		'timeout' => '9000',
		'requestHeaders' => '{"X-Requested-With":"swup","X-WPSwup":"1"}',
	),
);
$core = $page->sanitize_core( $core_input );
assert_same( true, $core['enabled'], 'global enable flag is stored with core settings' );
assert_same( array( '#app', '#site-header' ), $core['swup']['containers'], 'container selectors are stored as an array' );
assert_same( 'slide', $core['swup']['theme'], 'official theme selection is saved' );
assert_same( '#app', $core['swup']['themeMainElement'], 'theme main element selector is saved' );
assert_same( true, $core['swup']['themeSlideReversed'], 'slide direction option is saved' );
assert_same( 'to-left', $core['swup']['themeOverlayDirection'], 'overlay direction option is saved' );
assert_same( array( '[data-no-swup]', '.external-link' ), $core['swup']['ignoreVisitSelectors'], 'ignore navigation selectors are stored as an array' );
assert_same( 'navigate', $core['swup']['linkToSelf'], 'select option is saved' );
assert_same( 9000, $core['swup']['timeout'], 'numeric core option is stored' );
assert_same( array( 'X-Requested-With' => 'swup', 'X-WPSwup' => '1' ), $core['swup']['requestHeaders'], 'JSON core option is decoded' );

$a11y = $page->sanitize_plugin( 'a11y', array(
	'enabled' => '1',
	'options' => array(
		'headingSelector' => "main h1\nh1",
		'respectReducedMotion' => '1',
		'announcements' => '{"visit":"Visited: {title}","url":"{url}"}',
	),
) );
assert_same( true, $a11y['enabled'], 'plugin can be enabled independently' );
assert_same( array( 'main h1', 'h1' ), $a11y['options']['headingSelector'], 'plugin selector list is decoded' );
assert_same( false, $page->sanitize_plugin( 'debug', array() )['enabled'], 'unchecked plugin toggle is disabled' );
$ga = $page->sanitize_plugin( 'ga', array( 'enabled' => '1', 'options' => array( 'gaMeasurementId' => 'G-TEST123' ) ) );
assert_same( true, $ga['enabled'], 'Google Analytics integration can be enabled' );
assert_same( 'G-TEST123', $ga['options']['gaMeasurementId'], 'GA4 measurement ID is sanitized and stored' );
$head = $page->sanitize_plugin( 'head', array( 'enabled' => '1', 'options' => array( 'persistTags' => 'style[data-keep-style]', 'awaitAssets' => '1' ) ) );
assert_same( 'style[data-keep-style]', $head['options']['persistTags'], 'Head persistTags accepts a CSS selector string' );
assert_same( 'text', \WPSwup\Config\SettingsSchema::plugins()['head']['fields']['persistTags']['type'], 'Head persistTags is exposed as a selector text field' );
assert_same( true, $head['options']['awaitAssets'], 'Head awaitAssets setting is saved' );
$scripts = $page->sanitize_plugin( 'scripts', array( 'enabled' => '1', 'options' => array( 'head' => '1', 'body' => '1', 'optin' => '1' ) ) );
assert_same( true, $scripts['enabled'], 'Scripts plugin can be enabled independently' );
assert_same( true, $scripts['options']['optin'], 'Scripts plugin stores opt-in mode' );
$progress = $page->sanitize_plugin( 'progress', array( 'enabled' => '1', 'options' => array( 'initialValue' => '0.4', 'delay' => '150' ) ) );
assert_same( 0.4, $progress['options']['initialValue'], 'decimal plugin option is stored as float' );
assert_same( 150, $progress['options']['delay'], 'plugin numeric option is stored as integer' );

// Invalid JSON must preserve the previous valid value.
$GLOBALS['wpswup_test_options']['wpswup_core_settings'] = $core;
$invalid = $core_input;
$invalid['swup']['requestHeaders'] = '{not-json';
$invalid_core = $page->sanitize_core( $invalid );
assert_same( $core['swup']['requestHeaders'], $invalid_core['swup']['requestHeaders'], 'invalid JSON preserves previous core value' );
assert_same( true, count( $GLOBALS['wpswup_test_errors'] ) > 0, 'invalid JSON reports a settings error' );

// Each serialized option is independently stored under its own option name.
$GLOBALS['wpswup_test_options']['wpswup_core_settings'] = $core;
$GLOBALS['wpswup_test_options']['wpswup_plugin_a11y_settings'] = $a11y;
$GLOBALS['wpswup_test_options']['wpswup_plugin_progress_settings'] = $progress;
$GLOBALS['wpswup_test_options']['wpswup_plugin_ga_settings'] = $ga;
$GLOBALS['wpswup_test_options']['wpswup_plugin_bodyclass_settings'] = array( 'enabled' => true, 'options' => array( 'prefix' => 'page-' ) );
assert_same( true, is_string( serialize( $core ) ), 'core settings are serializable as one option value' );
assert_same( true, is_string( serialize( $a11y ) ), 'plugin settings are serializable as one option value' );

$config = ( new \WPSwup\Config\SwupConfig() )->get();
assert_same( array( '#app', '#site-header' ), $config['swup']['containers'], 'runtime reads split core option' );
assert_same( 'slide', $config['swup']['theme'], 'runtime exposes selected official theme' );
assert_same( true, $config['swup']['themeSlideReversed'], 'runtime exposes slide direction option' );
assert_same( array( '[data-no-swup]', '.external-link' ), $config['swup']['ignoreVisitSelectors'], 'runtime exposes configured ignore navigation selectors' );
assert_same( false, isset( $config['swup']['resolveUrl'] ), 'callback-only core options are not accepted from JSON' );
assert_same( true, $config['plugins']['a11y']['enabled'], 'runtime reads a plugin option' );
assert_same( true, $config['plugins']['progress']['enabled'], 'runtime reads a second plugin option' );
assert_same( true, $config['plugins']['ga']['enabled'], 'runtime reads the Google Analytics integration option' );
assert_same( 'G-TEST123', $config['plugins']['ga']['options']['gaMeasurementId'], 'runtime reads the GA4 measurement ID' );
assert_same( false, $config['plugins']['gtm']['enabled'], 'analytics integrations remain disabled unless enabled' );
assert_same( true, $config['plugins']['bodyClass']['enabled'], 'runtime reads camelCase plugin option names correctly' );
assert_same( 'page-', $config['plugins']['bodyClass']['options']['prefix'], 'runtime reads camelCase plugin option values correctly' );
assert_same( false, $config['plugins']['debug']['enabled'], 'missing plugin option falls back to defaults' );

echo "WP Swup split settings/config tests passed.\n";
