<?php
namespace WPSwup\Admin;
defined( 'ABSPATH' ) || exit;

final class AssetManagerPage {
	private const OPTION = 'wpswup_asset_registry';
	private const ACTION = 'wpswup_save_asset_registry';

	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'load-settings_page_wpswup', array( $this, 'screen_options' ) );
		add_filter( 'set-screen-option', array( $this, 'save_screen_option' ), 10, 3 );
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'save' ) );
	}

	public function assets( string $hook ): void {
		if ( 'settings_page_wpswup' !== $hook || ! isset( $_GET['view'] ) || 'assets' !== sanitize_key( wp_unslash( $_GET['view'] ) ) ) return;
		$file = WPSWUP_PATH . 'assets/js/admin-asset-manager.js';
		if ( ! is_readable( $file ) ) return;
		wp_enqueue_script( 'wpswup-admin-assets', WPSWUP_URL . 'assets/js/admin-asset-manager.js', array(), (string) filemtime( $file ), true );
		wp_localize_script( 'wpswup-admin-assets', 'WPSwupAssetManager', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( self::ACTION ),
			'homeUrl' => home_url( '/' ),
			'assetRoots' => array_values( array_filter( array( content_url( 'plugins/' ), content_url( 'mu-plugins/' ), get_stylesheet_directory_uri(), get_template_directory_uri() ) ) ),
			'assets' => $this->get_registry(),
			'perPage' => WPListTable::per_page( 'wpswup_assets_per_page', 20 ),
			'strings' => array(
				'scanning' => __( 'Scanning pages…', 'wpswup' ),
				'saving' => __( 'Saving asset policies…', 'wpswup' ),
				'saveDone' => __( 'Asset policies saved.', 'wpswup' ),
				'failed' => __( 'The operation failed. Check the browser console and try again.', 'wpswup' ),
				'noAssets' => __( 'No assets found yet. Enter same-origin page URLs and scan them.', 'wpswup' ),
				'urlRejected' => __( 'Only URLs on this WordPress site can be scanned.', 'wpswup' ),
				'pageScanned' => __( '%1$d page(s) scanned. %2$d unique assets found.', 'wpswup' ),
				'policies' => array(
					'once' => __( 'Once', 'wpswup' ),
					'ignore' => __( 'Ignore re-evaluation (load once)', 'wpswup' ),
					'reload' => __( 'Reload on each navigation', 'wpswup' ),
					'reinitialize' => __( 'Reinitialize with Lifecycle API', 'wpswup' ),
					'preloadScript' => __( 'Preload + load once', 'wpswup' ),
					'page' => __( 'Page-specific (Head managed)', 'wpswup' ),
					'persist' => __( 'Persist between pages', 'wpswup' ),
					'preloadStyle' => __( 'Preload stylesheet', 'wpswup' ),
				),
				'owners' => array(
					'inline' => __( 'Inline / unknown', 'wpswup' ),
					'plugin' => __( 'Plugin', 'wpswup' ),
					'theme' => __( 'Theme', 'wpswup' ),
					'core' => __( 'WordPress Core', 'wpswup' ),
					'site' => __( 'Site / custom', 'wpswup' ),
					'external' => __( 'External', 'wpswup' ),
					'unknown' => __( 'Unknown', 'wpswup' ),
				),
				'assetTypes' => array(
					'script' => __( 'JavaScript', 'wpswup' ),
					'style' => __( 'CSS stylesheet', 'wpswup' ),
				),
				'pages' => __( 'Pages', 'wpswup' ),
				'dependencies' => __( 'Dependencies', 'wpswup' ),
				'noDependencies' => __( 'No stylesheet or script dependencies were discovered. Scan pages to inspect their dependency trees.', 'wpswup' ),
				'policyFor' => __( 'Policy for %s', 'wpswup' ),
				'importedFrom' => __( 'Imported by', 'wpswup' ),
				'imports' => __( 'Imports', 'wpswup' ),
				'sort' => __( 'Sort by %s', 'wpswup' ),
				'previousPage' => __( 'Previous page', 'wpswup' ),
				'nextPage' => __( 'Next page', 'wpswup' ),
				'item' => __( 'item', 'wpswup' ),
				'items' => __( 'items', 'wpswup' ),
			),
		) );
	}

	public function screen_options(): void {
		if ( ! isset( $_GET['view'] ) || 'assets' !== sanitize_key( wp_unslash( $_GET['view'] ) ) ) {
			return;
		}
		add_screen_option(
			'per_page',
			array(
				'label'   => __( 'Assets per page', 'wpswup' ),
				'default' => 20,
				'option'  => 'wpswup_assets_per_page',
			)
		);
	}

	public function save_screen_option( $status, $option, $value ) {
		return 'wpswup_assets_per_page' === $option ? max( 1, absint( $value ) ) : $status;
	}

	private function get_registry(): array {
		$registry = get_option( self::OPTION, array() );
		if ( is_array( $registry ) ) {
			foreach ( array( 'scripts', 'styles' ) as $kind ) {
				if ( empty( $registry[ $kind ] ) || ! is_array( $registry[ $kind ] ) ) continue;
				foreach ( $registry[ $kind ] as $handle => $asset ) {
					if ( ! is_array( $asset ) || empty( $asset['src'] ) || ! \WPSwup\Core\AssetScope::is_managed_url( (string) $asset['src'] ) ) unset( $registry[ $kind ][ $handle ] );
				}
			}
		}
		return is_array( $registry ) ? array(
			'scripts' => isset( $registry['scripts'] ) && is_array( $registry['scripts'] ) ? $registry['scripts'] : array(),
			'styles' => isset( $registry['styles'] ) && is_array( $registry['styles'] ) ? $registry['styles'] : array(),
		) : array( 'scripts' => array(), 'styles' => array() );
	}

	public function save(): void {
		if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Permission denied.', 'wpswup' ) ), 403 );
		check_ajax_referer( self::ACTION, 'nonce' );
		$raw = isset( $_POST['assets'] ) ? wp_unslash( $_POST['assets'] ) : '';
		$items = json_decode( (string) $raw, true );
		if ( ! is_array( $items ) || count( $items ) > 1000 ) wp_send_json_error( array( 'message' => __( 'Invalid asset list.', 'wpswup' ) ), 400 );

		$registry = $this->get_registry();
		$allowed = array(
			'script' => array( 'once', 'ignore', 'reload', 'reinitialize', 'preload' ),
			'style' => array( 'page', 'persist', 'preload' ),
		);
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || empty( $item['type'] ) || empty( $item['handle'] ) ) continue;
			$kind = 'script' === $item['type'] ? 'scripts' : ( 'style' === $item['type'] ? 'styles' : '' );
			if ( '' === $kind ) continue;
			$handle = sanitize_key( $item['handle'] );
			$policy = isset( $item['policy'] ) ? sanitize_key( $item['policy'] ) : '';
			if ( '' === $handle || ! in_array( $policy, $allowed[ 'script' === $item['type'] ? 'script' : 'style' ], true ) ) continue;
			$src = isset( $item['src'] ) ? esc_url_raw( $item['src'], array( 'http', 'https' ) ) : '';
			if ( ! \WPSwup\Core\AssetScope::is_managed_url( $src ) ) continue;
			$owner = isset( $item['owner'] ) ? sanitize_text_field( $item['owner'] ) : __( 'Unknown', 'wpswup' );
			$pages = isset( $item['pages'] ) && is_array( $item['pages'] ) ? array_slice( array_values( array_unique( array_map( 'sanitize_text_field', $item['pages'] ) ) ), 0, 100 ) : array();
			$dependencies = array();
			if ( isset( $item['dependencies'] ) && is_array( $item['dependencies'] ) ) {
				$dependencies = array_slice(
					array_values(
						array_unique(
							array_filter(
								array_map(
									static function ( $dependency ) {
										return is_string( $dependency ) ? sanitize_text_field( $dependency ) : '';
									},
									$item['dependencies']
								)
							)
						)
					),
					0,
					100
				);
			}
			$registry[ $kind ][ $handle ] = array( 'handle' => $handle, 'src' => $src, 'owner' => $owner, 'policy' => $policy, 'pages' => $pages, 'dependencies' => $dependencies );
		}
		update_option( self::OPTION, $registry, false );
		wp_send_json_success( array( 'assets' => $registry ) );
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) return;
		?>
		<div class="wrap wpswup-asset-manager">
			<h1><?php esc_html_e( 'WP Swup Asset Manager', 'wpswup' ); ?></h1>
			<p><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'options-general.php?page=wpswup' ) ); ?>">&larr; <?php esc_html_e( 'Back to WP Swup settings', 'wpswup' ); ?></a></p>
			<p><?php esc_html_e( 'Scan rendered frontend pages to discover CSS/JavaScript files from installed plugins and the active theme. WordPress core assets are excluded. Scanning is read-only; policies apply after saving.', 'wpswup' ); ?></p>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'The scanner reads the WordPress enqueue manifest for each page to detect conditionally enqueued component assets and registered dependency handles, then recursively follows CSS @import rules. Runtime-injected assets, cross-origin CSS blocked by CORS, and unscanned pages may remain undiscovered.', 'wpswup' ); ?></p></div>
			<table class="form-table" role="presentation"><tr>
				<th scope="row"><label for="wpswup-scan-urls"><?php esc_html_e( 'Pages to scan', 'wpswup' ); ?></label></th>
				<td><textarea id="wpswup-scan-urls" class="large-text code" rows="5"><?php echo esc_textarea( home_url( '/' ) ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Enter one same-origin URL per line. Include representative posts, archives, products and Elementor pages.', 'wpswup' ); ?></p></td>
			</tr></table>
			<p>
				<button type="button" class="button button-secondary" id="wpswup-scan-assets"><?php esc_html_e( 'Scan pages', 'wpswup' ); ?></button>
				<button type="button" class="button button-primary" id="wpswup-save-assets"><?php esc_html_e( 'Save asset policies', 'wpswup' ); ?></button>
				<span id="wpswup-asset-status" role="status" aria-live="polite"></span>
			</p>
			<table class="form-table" role="presentation"><tbody><tr>
				<th scope="row"><label for="wpswup-asset-search"><?php esc_html_e( 'Search assets', 'wpswup' ); ?></label></th>
				<td><input type="search" class="regular-text" id="wpswup-asset-search" placeholder="<?php esc_attr_e( 'Search handle, URL or owner…', 'wpswup' ); ?>">
				<select id="wpswup-asset-type"><option value="all"><?php esc_html_e( 'All assets', 'wpswup' ); ?></option><option value="scripts"><?php esc_html_e( 'JavaScript', 'wpswup' ); ?></option><option value="styles"><?php esc_html_e( 'Stylesheets', 'wpswup' ); ?></option></select></td>
			</tr></tbody></table>
			<?php
			$asset_table = new WPListTable(
				array(),
				array(
					'handle' => __( 'Asset', 'wpswup' ),
					'owner' => __( 'Owner', 'wpswup' ),
					'type' => __( 'Type', 'wpswup' ),
					'policy' => __( 'Policy', 'wpswup' ),
					'pages' => __( 'Pages', 'wpswup' ),
				),
				array(
					'handle' => array( 'handle', true ),
					'owner' => array( 'owner', false ),
					'type' => array( 'type', false ),
					'policy' => array( 'policy', false ),
					'pages' => array( 'pages', false ),
				),
				null,
				1000,
				'asset',
				'assets',
				'wpswup-asset-table'
			);
			$asset_table->display();
			?>
			<section class="wpswup-dependency-inspector" aria-labelledby="wpswup-dependency-title">
				<h3 id="wpswup-dependency-title"><?php esc_html_e( 'Dependency Inspector', 'wpswup' ); ?></h3>
				<p><?php esc_html_e( 'Relationships include WordPress registered dependencies (scripts and styles) and discovered CSS @import rules. Scan pages with representative modules rendered to capture conditional enqueue calls.', 'wpswup' ); ?></p>
				<?php
			$dependency_table = new WPListTable(
				array(),
				array(
					'parent' => __( 'Parent asset', 'wpswup' ),
					'child' => __( 'Dependency', 'wpswup' ),
				),
				array(
					'parent' => array( 'parent', true ),
					'child' => array( 'child', false ),
				),
				null,
				1000,
				'dependency',
				'dependencies',
				'wpswup-dependency-table'
			);
			$dependency_table->display();
			?>
			</section>
			<p class="description"><?php esc_html_e( 'Ignore keeps an already-loaded script from being re-evaluated; if first encountered on a later page it is loaded once. Reinitialize uses WPSwupLifecycle and does not reload the vendor library. Avoid Reload for global libraries.', 'wpswup' ); ?></p>
		</div>
		<?php
	}
}
