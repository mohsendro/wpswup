<?php
/**
 * Plugin Name: WP Swup
 * Plugin URI: https://github.com/mohsendro/wpswup
 * Description: Add modular page transitions to WordPress using the official Swup library and plugins.
 * Version: 2.2.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Mohsen Dro
 * License: GPL-2.0-or-later
 * Text Domain: wpswup
 * Domain Path: /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'WPSWUP_VERSION', '2.2.0' );
define( 'WPSWUP_FILE', __FILE__ );
define( 'WPSWUP_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPSWUP_URL', plugin_dir_url( __FILE__ ) );

require_once WPSWUP_PATH . 'includes/Autoloader.php';

\WPSwup\Autoloader::register();

add_action(
	'plugins_loaded',
	static function () {
		\WPSwup\Core\Plugin::instance()->boot();
	}
);
