<?php
namespace WPSwup\Core;

defined( 'ABSPATH' ) || exit;

final class I18n {
	public function load(): void {
		load_plugin_textdomain(
			'wpswup',
			false,
			dirname( plugin_basename( WPSWUP_FILE ) ) . '/languages'
		);
	}
}
