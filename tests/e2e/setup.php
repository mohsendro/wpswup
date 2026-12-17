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
update_option( 'wpswup_settings', $defaults );
echo 'WP Swup E2E fixtures created.' . PHP_EOL;


$asset_directory = WPMU_PLUGIN_DIR . '/wpswup-e2e-assets';
if ( ! is_dir( $asset_directory ) ) {
	wp_mkdir_p( $asset_directory );
}
file_put_contents(
	$asset_directory . '/dependency.js',
	'window.__wpswupE2EDependency = (window.__wpswupE2EDependency || 0) + 1;'
);
file_put_contents(
	$asset_directory . '/page.js',
	'window.__wpswupE2EPageScript = (window.__wpswupE2EPageScript || 0) + 1; window.__wpswupE2EOrder = window.__wpswupE2EDependency || 0; window.__wpswupE2EJQuery = typeof window.jQuery === "function";'
);
file_put_contents(
	$asset_directory . '/page.css',
	'body { --wpswup-e2e-page-style: loaded; }'
);
file_put_contents(
	WPMU_PLUGIN_DIR . '/wpswup-e2e-assets.php',
	'<?php
add_action( "wp_enqueue_scripts", function () {
	if ( ! is_page( "wpswup-e2e-b" ) ) {
		return;
	}
	$base = WPMU_PLUGIN_URL . "/wpswup-e2e-assets";
	wp_enqueue_script( "wpswup-e2e-dependency", $base . "/dependency.js", array(), "1.0", true );
	wp_enqueue_script( "wpswup-e2e-page", $base . "/page.js", array( "jquery", "wpswup-e2e-dependency" ), "1.0", true );
	wp_localize_script( "wpswup-e2e-page", "wpswupE2EData", array( "page" => "b" ) );
	wp_add_inline_script( "wpswup-e2e-page", "window.__wpswupE2EBefore = window.__wpswupE2EDependency || 0;", "before" );
	wp_add_inline_script( "wpswup-e2e-page", "window.__wpswupE2EAfter = (window.__wpswupE2EAfter || 0) + 1;", "after" );
	wp_enqueue_style( "wpswup-e2e-page", $base . "/page.css", array(), "1.0" );
} );
'
);
