<?php
namespace WPSwup\Core;

defined( 'ABSPATH' ) || exit;

final class Plugin {
	private static ?Plugin $instance = null;

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function boot(): void {
		( new I18n() )->load();
		( new Assets() )->register();
		( new AssetInventory() )->register();
		( new EnqueueManager() )->register();

		if ( is_admin() ) {
			( new \WPSwup\Admin\SettingsPage() )->register();
			( new \WPSwup\Admin\AssetManagerPage() )->register();
			( new \WPSwup\Admin\EnqueueManagerPage() )->register();
			( new \WPSwup\Admin\CompatibilityAssistantPage() )->register();
		}
	}
}
