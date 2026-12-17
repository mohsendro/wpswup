<?php
global $wpdb;
$count = (int) $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name = %s",
		'wpswup_settings'
	)
);
if ( 1 !== $count ) {
	fwrite( STDERR, 'Expected exactly one wpswup_settings row; found ' . $count . PHP_EOL );
	exit( 1 );
}
$settings = get_option( 'wpswup_settings' );
if ( ! is_array( $settings ) || 2500 !== (int) $settings['swup']['timeout'] || empty( $settings['plugins']['progress']['enabled'] ) ) {
	fwrite( STDERR, 'Settings were not persisted correctly.' . PHP_EOL );
	exit( 1 );
}
echo 'Verified one serialized wp_options row for all WP Swup settings.' . PHP_EOL;
