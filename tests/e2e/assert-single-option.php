<?php
global $wpdb;
$count = (int) $wpdb->get_var(
	"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name = 'wpswup_core_settings' OR option_name LIKE 'wpswup_plugin_%_settings'"
);
if ( 14 !== $count ) {
	fwrite( STDERR, 'Expected exactly 14 WP Swup option rows (core + 13 plugins); found ' . $count . PHP_EOL );
	exit( 1 );
}

$core = get_option( 'wpswup_core_settings' );
$progress = get_option( 'wpswup_plugin_progress_settings' );
if ( ! is_array( $core ) || 2500 !== (int) $core['swup']['timeout'] || ! is_array( $progress ) || empty( $progress['enabled'] ) ) {
	fwrite( STDERR, 'Split settings were not persisted correctly.' . PHP_EOL );
	exit( 1 );
}

$legacy_count = (int) $wpdb->get_var(
	$wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name = %s", 'wpswup_settings' )
);
if ( 0 !== $legacy_count ) {
	fwrite( STDERR, 'Legacy combined settings option still exists.' . PHP_EOL );
	exit( 1 );
}

echo 'Verified 14 independent serialized wp_options rows: one core option and 13 plugin options.' . PHP_EOL;
