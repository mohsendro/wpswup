<?php
update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules( true );
$defaults = \WPSwup\Config\Defaults::get();
$page_b = wp_insert_post(
	array(
		'post_type' => 'page',
		'post_status' => 'publish',
		'post_title' => 'WP Swup E2E B',
		'post_name' => 'wpswup-e2e-b',
		'post_content' => '<h1>WP Swup E2E B Content</h1><p><a id="wpswup-back" href="/">Back to page A</a></p>',
	),
	true
);
if ( is_wp_error( $page_b ) ) {
	fwrite( STDERR, $page_b->get_error_message() . PHP_EOL );
	exit( 1 );
}
$page_a = wp_insert_post(
	array(
		'post_type' => 'page',
		'post_status' => 'publish',
		'post_title' => 'WP Swup E2E A',
		'post_name' => 'wpswup-e2e-a',
		'post_content' => '<h1>WP Swup E2E A Content</h1><p><a id="wpswup-next" href="' . esc_url( get_permalink( $page_b ) ) . '">Go to page B</a></p>',
	),
	true
);
if ( is_wp_error( $page_a ) ) {
	fwrite( STDERR, $page_a->get_error_message() . PHP_EOL );
	exit( 1 );
}
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $page_a );
update_option( 'wpswup_core_settings', array( 'enabled' => true, 'swup' => $defaults['swup'] ) );
foreach ( $defaults['plugins'] as $key => $plugin_settings ) {
	update_option( 'wpswup_plugin_' . $key . '_settings', $plugin_settings );
}
echo 'WP Swup E2E fixtures created.' . PHP_EOL;
