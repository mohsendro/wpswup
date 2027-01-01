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
		'post_content' => '<h1>WP Swup E2E B Content</h1><p><a id="wpswup-back" href="/">Back to page A</a></p><form id="wpswup-e2e-search" data-swup-form method="get" action="' . esc_url( home_url( '/' ) ) . '"><label>Search <input name="wpswup-e2e-search" value=""></label><button type="submit">Search</button></form><form class="variations_form"><select name="attribute_size"><option value="small">Small</option></select></form><div class="woocommerce-product-gallery"></div><div class="widget_shopping_cart_content"></div><a id="wpswup-add-to-cart" class="ajax_add_to_cart" href="/?add-to-cart=123">Add to cart</a>',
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
$core_settings = array( 'enabled' => true, 'swup' => array_replace( $defaults['swup'], array( 'ignoreVisitSelectors' => array( '[data-no-swup]', '.external-link' ), 'theme' => 'fade' ) ) );
update_option( 'wpswup_core_settings', $core_settings );
$forms_settings = $defaults['plugins']['forms'];
$forms_settings['enabled'] = true;
update_option( 'wpswup_plugin_forms_settings', $forms_settings );
$ga_settings = $defaults['plugins']['ga'];
$ga_settings['enabled'] = true;
$ga_settings['options']['gaMeasurementId'] = 'G-TEST123';
update_option( 'wpswup_plugin_ga_settings', $ga_settings );
$gtm_settings = $defaults['plugins']['gtm'];
$gtm_settings['enabled'] = true;
update_option( 'wpswup_plugin_gtm_settings', $gtm_settings );
$matomo_settings = $defaults['plugins']['matomo'];
$matomo_settings['enabled'] = true;
update_option( 'wpswup_plugin_matomo_settings', $matomo_settings );
$scripts_settings = $defaults['plugins']['scripts'];
$scripts_settings['enabled'] = true;
update_option( 'wpswup_plugin_scripts_settings', $scripts_settings );

$asset_directory = WPMU_PLUGIN_DIR . '/wpswup-e2e-assets';
if ( ! is_dir( $asset_directory ) ) {
	wp_mkdir_p( $asset_directory );
}
file_put_contents(
	$asset_directory . '/dependency.js',
	'window.__wpswupE2EDependency = (window.__wpswupE2EDependency || 0) + 1;'
);
file_put_contents(
	$asset_directory . '/jquery-plugin.js',
	'jQuery.fn.wpswupE2EPlugin = function () { return "ready"; }; window.__wpswupE2EJQueryPlugin = true;'
);
file_put_contents(
	$asset_directory . '/page.js',
	'window.__wpswupE2EPageScript = (window.__wpswupE2EPageScript || 0) + 1; window.__wpswupE2EOrder = window.__wpswupE2EDependency || 0; window.__wpswupE2EJQuery = typeof window.jQuery === "function"; window.__wpswupE2EJQueryPluginReady = !!(window.jQuery && jQuery.fn.wpswupE2EPlugin);'
);
file_put_contents(
	$asset_directory . '/woocommerce-mock.js',
	'window.wc_cart_fragments_params = {}; jQuery.fn.wc_variation_form = function () { window.__wpswupWooVariationInit = (window.__wpswupWooVariationInit || 0) + 1; return this; }; jQuery.fn.wc_product_gallery = function () { window.__wpswupWooGalleryInit = (window.__wpswupWooGalleryInit || 0) + 1; return this; }; jQuery(document.body).on("wc_fragment_refresh", function () { window.__wpswupWooFragmentRefresh = (window.__wpswupWooFragmentRefresh || 0) + 1; });'
);
file_put_contents(
	$asset_directory . '/page.css',
	'@import url("https://cdn.example.test/external.css"); @import url("page-import.css"); body { --wpswup-e2e-page-style: loaded; }'
);
file_put_contents( $asset_directory . '/page-import.css', 'body { --wpswup-e2e-imported-style: loaded; }' );
file_put_contents(
	$asset_directory . '/page-a.css',
	'body { --wpswup-e2e-page-style: page-a; }'
);
file_put_contents(
	$asset_directory . '/reinit.js',
	'window.__wpswupE2EReinitScript = (window.__wpswupE2EReinitScript || 0) + 1;'
);

$theme_directory = WP_CONTENT_DIR . '/themes/wpswup-e2e-theme';
wp_mkdir_p( $theme_directory . '/assets' );
file_put_contents(
	$theme_directory . '/style.css',
	"/*\nTheme Name: WP Swup E2E Theme\nVersion: 1.0\n*/\n"
);
file_put_contents(
	$theme_directory . '/index.php',
	'<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( "charset" ); ?>">
<?php wp_head(); ?>
<style id="wpswup-e2e-direct-style">body { --wpswup-e2e-direct-style: loaded; }</style>
<script id="wpswup-e2e-direct-script">window.__wpswupE2EDirectScript = true;</script>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<main>
<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); the_content(); endwhile; endif; ?>
</main>
<?php wp_footer(); ?>
</body>
</html>
'
);
file_put_contents(
	$theme_directory . '/assets/theme-page.js',
	'window.__wpswupE2EThemeScript = (window.__wpswupE2EThemeScript || 0) + 1; window.__wpswupE2EThemeJQuery = !!(window.jQuery && jQuery.fn.wpswupE2EPlugin);'
);
file_put_contents(
	$theme_directory . '/functions.php',
	'<?php
add_theme_support( "title-tag" );
add_action( "wp_enqueue_scripts", function () {
	if ( is_page( "wpswup-e2e-b" ) ) {
		wp_enqueue_script( "wpswup-e2e-theme-page", get_template_directory_uri() . "/assets/theme-page.js", array( "jquery", "wpswup-e2e-jquery-plugin" ), "1.0", true );
	}
}, 11 );
'
);
switch_theme( 'wpswup-e2e-theme' );

file_put_contents(
	WPMU_PLUGIN_DIR . '/wpswup-e2e-assets.php',
	'<?php
if ( ! class_exists( "WooCommerce" ) ) {
	class WooCommerce {}
}
if ( ! function_exists( "wc_get_cart_url" ) ) {
	function wc_get_cart_url() { return home_url( "/cart/" ); }
}
if ( ! function_exists( "wc_get_checkout_url" ) ) {
	function wc_get_checkout_url() { return home_url( "/checkout/" ); }
}
if ( ! function_exists( "wc_get_page_permalink" ) ) {
	function wc_get_page_permalink( $page ) { return home_url( "/my-account/" ); }
}
add_action( "rest_api_init", function () {
	register_rest_route( "wpswup-e2e/v1", "/echo", array(
		"methods" => "POST",
		"callback" => function ( $request ) {
			return rest_ensure_response( array( "value" => $request->get_param( "value" ) ) );
		},
		"permission_callback" => "__return_true",
	) );
	register_rest_route( "wpswup-e2e/v1", "/slow", array(
		"methods" => "GET",
		"callback" => function () {
			usleep( 2000000 );
			return rest_ensure_response( array( "done" => true ) );
		},
		"permission_callback" => "__return_true",
	) );
	register_rest_route( "wpswup-e2e/v1", "/inventory", array(
		"methods" => "GET",
		"callback" => function () {
			return rest_ensure_response( get_option( "wpswup_asset_inventory", array() ) );
		},
		"permission_callback" => "__return_true",
	) );
} );
add_filter( "wp_script_attributes", function ( $attributes ) {
	if ( isset( $attributes["id"] ) && "wpswup-e2e-reinit-js" === $attributes["id"] ) {
		$attributes["data-swup-reload-script"] = true;
	}
	return $attributes;
} );
add_action( "wp_enqueue_scripts", function () {
	$base = WPMU_PLUGIN_URL . "/wpswup-e2e-assets";
	if ( is_page( "wpswup-e2e-a" ) ) {
		wp_enqueue_style( "wpswup-e2e-page-a", $base . "/page-a.css", array(), "1.0" );
		return;
	}
	if ( ! is_page( "wpswup-e2e-b" ) ) {
		return;
	}
	wp_enqueue_script( "wpswup-e2e-dependency", $base . "/dependency.js", array(), "1.0", true );
	wp_enqueue_script( "wpswup-e2e-jquery-plugin", $base . "/jquery-plugin.js", array( "jquery", "wpswup-e2e-dependency" ), "1.0", true );
	wp_enqueue_script( "wpswup-e2e-page", $base . "/page.js", array( "jquery", "wpswup-e2e-dependency", "wpswup-e2e-jquery-plugin" ), "1.0", true );
	wp_enqueue_script( "wpswup-e2e-reinit", $base . "/reinit.js", array(), "1.0", true );
	wp_enqueue_script( "wpswup-e2e-woocommerce-mock", $base . "/woocommerce-mock.js", array( "jquery" ), "1.0", true );
	wp_localize_script( "wpswup-e2e-page", "wpswupE2EData", array( "page" => "b" ) );
	wp_add_inline_script( "wpswup-e2e-page", "window.__wpswupE2EBefore = window.__wpswupE2EDependency || 0;", "before" );
	wp_add_inline_script( "wpswup-e2e-page", "window.__wpswupE2EAfter = (window.__wpswupE2EAfter || 0) + 1;", "after" );
	wp_enqueue_script( "wpswup-e2e-external-inline", "https://cdn.example.test/library.js", array(), "1.0", true );
	wp_add_inline_script( "wpswup-e2e-external-inline", "window.__wpswupE2EExternalInlineScript = true;", "after" );
	wp_enqueue_style( "wpswup-e2e-page", $base . "/page.css", array(), "1.0" );
	wp_add_inline_style( "wpswup-e2e-page", "body { --wpswup-e2e-inline-style: yes; }" );
	wp_enqueue_style( "wpswup-e2e-external-inline-style", "https://cdn.example.test/library.css", array(), "1.0" );
	wp_add_inline_style( "wpswup-e2e-external-inline-style", "body { --wpswup-e2e-external-inline-style: yes; }" );
} );
'
);

echo 'WP Swup E2E fixtures created.' . PHP_EOL;
