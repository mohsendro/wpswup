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
function add_settings_error( $setting, $code, $message ) {
	$GLOBALS['wpswup_test_errors'][] = compact( 'setting', 'code', 'message' );
}
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ); }
function wp_unslash( $value ) { return is_string( $value ) ? stripslashes( $value ) : $value; }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_textarea_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function apply_filters( $hook, $value ) { return $value; }

require_once __DIR__ . '/../../includes/Config/Defaults.php';
require_once __DIR__ . '/../../includes/Config/SettingsSchema.php';
require_once __DIR__ . '/../../includes/Admin/SettingsPage.php';
require_once __DIR__ . '/../../includes/Config/SwupConfig.php';

function assert_same( $expected, $actual, $message ) {
	if ( $expected !== $actual ) {
		fwrite( STDERR, "FAIL: {$message}\nExpected: " . var_export( $expected, true ) . "\nActual: " . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
}

$defaults = \WPSwup\Config\Defaults::get();
assert_same( 13, count( $defaults['plugins'] ), 'all 13 official plugins are represented in defaults' );

$page = new \WPSwup\Admin\SettingsPage();
$GLOBALS['wpswup_test_options']['wpswup_settings'] = $defaults;

$input = array(
	'enabled' => '1',
	'swup' => array(
		'containers' => "#app\n#site-header",
		'linkSelector' => 'a[href]:not([target="_blank"])',
		'animationSelector' => '.transition-main',
		'animateHistoryBrowsing' => '1',
		'linkToSelf' => 'navigate',
		'animationScope' => 'containers',
		'timeout' => '9000',
		'requestHeaders' => '{"X-Requested-With":"swup","X-WPSwup":"1"}',
	),
	'plugins' => array(
		'a11y' => array(
			'enabled' => '1',
			'options' => array(
				'headingSelector' => "main h1\nh1",
				'respectReducedMotion' => '1',
				'announcements' => '{"visit":"Visited: {title}","url":"{url}"}',
			),
		),
		'fragment' => array(
			'enabled' => '1',
			'options' => array( 'rules' => '[{"from":"/shop","to":"/shop/*","containers":["#products"]}]' ),
		),
		'progress' => array(
			'enabled' => '1',
			'options' => array( 'initialValue' => '0.4', 'delay' => '150' ),
		),
	),
);

$saved = $page->sanitize( $input );
assert_same( true, $saved['enabled'], 'global enable flag is saved' );
assert_same( array( '#app', '#site-header' ), $saved['swup']['containers'], 'container selectors are stored as an array' );
assert_same( 'navigate', $saved['swup']['linkToSelf'], 'select option is saved' );
assert_same( 9000, $saved['swup']['timeout'], 'numeric options are stored as numbers' );
assert_same( array( 'X-Requested-With' => 'swup', 'X-WPSwup' => '1' ), $saved['swup']['requestHeaders'], 'JSON object is decoded' );
assert_same( true, $saved['plugins']['a11y']['enabled'], 'plugin can be enabled independently' );
assert_same( array( 'main h1', 'h1' ), $saved['plugins']['a11y']['options']['headingSelector'], 'plugin selector list is decoded' );
assert_same( 0.4, $saved['plugins']['progress']['options']['initialValue'], 'decimal plugin option is stored as a float' );
assert_same( false, $saved['plugins']['debug']['enabled'], 'unchecked plugin toggles are disabled' );

// Invalid JSON must not overwrite the last known-good value.
$GLOBALS['wpswup_test_options']['wpswup_settings'] = $saved;
$invalid = $input;
$invalid['swup']['requestHeaders'] = '{not-json';
$invalid_saved = $page->sanitize( $invalid );
assert_same( $saved['swup']['requestHeaders'], $invalid_saved['swup']['requestHeaders'], 'invalid JSON preserves the previous value' );
assert_same( true, count( $GLOBALS['wpswup_test_errors'] ) > 0, 'invalid JSON reports a settings error' );

// The WordPress option API serializes the entire nested configuration under one option key.
$serialized = serialize( $saved );
assert_same( true, is_string( $serialized ) && false !== strpos( $serialized, 'wpswup' ) || false !== strpos( $serialized, 'containers' ), 'the complete settings tree is serializable as one option value' );

$GLOBALS['wpswup_test_options']['wpswup_settings'] = $saved;
$config = ( new \WPSwup\Config\SwupConfig() )->get();
assert_same( array( '#app', '#site-header' ), $config['swup']['containers'], 'runtime config reads the stored option' );
assert_same( false, isset( $config['swup']['resolveUrl'] ), 'callback-only core options are not accepted from serialized JSON' );
assert_same( true, $config['plugins']['fragment']['enabled'], 'enabled plugins reach the frontend config' );

echo "WP Swup settings/config tests passed.\n";
