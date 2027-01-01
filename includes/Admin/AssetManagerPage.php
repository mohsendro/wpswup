<?php
namespace WPSwup\Admin;

defined( 'ABSPATH' ) || exit;

final class AssetManagerPage {
	private const INVENTORY_OPTION = 'wpswup_asset_inventory';
	private const POLICY_OPTION = 'wpswup_asset_registry';
	private const ACTION = 'wpswup_save_asset_registry';

	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'load-settings_page_wpswup', array( $this, 'screen_options' ) );
		add_filter( 'set-screen-option', array( $this, 'save_screen_option' ), 10, 3 );
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'save' ) );
	}

	public function assets( string $hook ): void {
		if ( 'settings_page_wpswup' !== $hook || ! isset( $_GET['view'] ) || 'assets' !== sanitize_key( wp_unslash( $_GET['view'] ) ) ) {
			return;
		}
		$file = WPSWUP_PATH . 'assets/js/admin-asset-manager.js';
		if ( ! is_readable( $file ) ) {
			return;
		}
		wp_enqueue_script( 'wpswup-admin-assets', WPSWUP_URL . 'assets/js/admin-asset-manager.js', array(), (string) filemtime( $file ), true );
		wp_localize_script(
			'wpswup-admin-assets',
			'WPSwupAssetManager',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::ACTION ),
				'strings' => array(
					'saving'  => __( 'Saving asset policies…', 'wpswup' ),
					'saved'   => __( 'Asset policies saved.', 'wpswup' ),
					'failed'  => __( 'The operation failed. Please try again.', 'wpswup' ),
					'changed' => __( 'No asset policy changes to save.', 'wpswup' ),
				),
			)
		);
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

	private function inventory(): array {
		$inventory = get_option( self::INVENTORY_OPTION, array() );
		$defaults = array( 'scripts' => array(), 'styles' => array(), 'inline' => array(), 'imports' => array() );
		return is_array( $inventory ) ? array_replace( $defaults, $inventory ) : $defaults;
	}

	private function policy_registry(): array {
		$registry = get_option( self::POLICY_OPTION, array() );
		return is_array( $registry ) ? array_replace( array( 'scripts' => array(), 'styles' => array() ), $registry ) : array( 'scripts' => array(), 'styles' => array() );
	}

	private function asset_rows(): array {
		$inventory = $this->inventory();
		$policies = $this->policy_registry();
		$rows = array();
		foreach ( array( 'scripts', 'styles' ) as $type ) {
			foreach ( $inventory[ $type ] as $handle => $asset ) {
				if ( ! is_array( $asset ) ) {
					continue;
				}
				$saved = isset( $policies[ $type ][ $handle ] ) && is_array( $policies[ $type ][ $handle ] ) ? $policies[ $type ][ $handle ] : array();
				$asset['handle'] = isset( $asset['handle'] ) ? (string) $asset['handle'] : (string) $handle;
				$asset['type'] = $type;
				$asset['policy'] = isset( $saved['policy'] ) ? $saved['policy'] : ( 'scripts' === $type ? 'once' : 'page' );
				$asset['pages'] = isset( $asset['pages'] ) && is_array( $asset['pages'] ) ? $asset['pages'] : array();
				$asset['dependencies'] = isset( $asset['dependencies'] ) && is_array( $asset['dependencies'] ) ? $asset['dependencies'] : array();
				$rows[] = $asset;
			}
		}
		return $rows;
	}

	public function save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'wpswup' ) ), 403 );
		}
		check_ajax_referer( self::ACTION, 'nonce' );
		$raw = isset( $_POST['policies'] ) ? wp_unslash( $_POST['policies'] ) : '';
		$items = json_decode( (string) $raw, true );
		if ( ! is_array( $items ) || count( $items ) > 1000 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid asset policy list.', 'wpswup' ) ), 400 );
		}

		$inventory = $this->inventory();
		$registry = $this->policy_registry();
		$allowed = array(
			'scripts' => array( 'once', 'ignore', 'reload', 'reinitialize', 'preload' ),
			'styles'  => array( 'page', 'persist', 'preload' ),
		);
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || empty( $item['type'] ) || empty( $item['handle'] ) ) {
				continue;
			}
			$type = sanitize_key( $item['type'] );
			$handle = sanitize_key( $item['handle'] );
			$policy = isset( $item['policy'] ) ? sanitize_key( $item['policy'] ) : '';
			if ( ! isset( $allowed[ $type ] ) || ! in_array( $policy, $allowed[ $type ], true ) || empty( $inventory[ $type ][ $handle ] ) ) {
				continue;
			}
			$asset = $inventory[ $type ][ $handle ];
			$src = isset( $asset['src'] ) ? esc_url_raw( $asset['src'], array( 'http', 'https' ) ) : '';
			if ( ! $src || ! \WPSwup\Core\AssetInventory::is_trackable_url( $src ) || ! empty( $asset['direct'] ) ) {
				continue;
			}
			$registry[ $type ][ $handle ] = array(
				'handle'       => $handle,
				'src'          => $src,
				'owner'        => isset( $asset['owner'] ) ? sanitize_text_field( $asset['owner'] ) : '',
				'policy'       => $policy,
				'pages'        => isset( $asset['pages'] ) && is_array( $asset['pages'] ) ? array_slice( array_map( 'esc_url_raw', $asset['pages'] ), -30 ) : array(),
				'dependencies' => isset( $asset['dependencies'] ) && is_array( $asset['dependencies'] ) ? array_slice( array_map( 'sanitize_text_field', $asset['dependencies'] ), 0, 100 ) : array(),
			);
		}
		update_option( self::POLICY_OPTION, $registry, false );
		wp_send_json_success( array( 'assets' => $registry ) );
	}

	public function render_asset_row( $index, array $asset ): void {
		$type = isset( $asset['type'] ) ? $asset['type'] : 'scripts';
		$handle = isset( $asset['handle'] ) ? $asset['handle'] : '';
		$src = isset( $asset['src'] ) ? $asset['src'] : '';
		$direct = ! empty( $asset['direct'] );
		echo '<tr>';
		echo '<td><strong>' . esc_html( $handle ) . '</strong>';
		if ( $src ) {
			echo '<code class="wpswup-asset-url">' . esc_html( $src ) . '</code>';
		}
		if ( ! empty( $asset['dependencies'] ) ) {
			echo '<small class="description">' . esc_html__( 'Dependencies: ', 'wpswup' ) . esc_html( implode( ', ', $asset['dependencies'] ) ) . '</small>';
		}
		echo '</td>';
		echo '<td>' . esc_html( isset( $asset['owner'] ) ? $asset['owner'] : __( 'Unknown', 'wpswup' ) ) . '</td>';
		echo '<td>' . esc_html( 'scripts' === $type ? __( 'JavaScript', 'wpswup' ) : __( 'CSS stylesheet', 'wpswup' ) ) . '</td>';
		echo '<td>';
		if ( $direct ) {
			echo '<span class="description">' . esc_html__( 'Direct HTML (not enqueued)', 'wpswup' ) . '</span>';
		} else {
			$choices = 'scripts' === $type
				? array( 'once' => __( 'Once', 'wpswup' ), 'ignore' => __( 'Ignore', 'wpswup' ), 'reload' => __( 'Reload', 'wpswup' ), 'reinitialize' => __( 'Reinitialize', 'wpswup' ), 'preload' => __( 'Preload', 'wpswup' ) )
				: array( 'page' => __( 'Page-specific', 'wpswup' ), 'persist' => __( 'Persist', 'wpswup' ), 'preload' => __( 'Preload', 'wpswup' ) );
			echo '<select class="wpswup-asset-policy" data-type="' . esc_attr( $type ) . '" data-handle="' . esc_attr( $handle ) . '" aria-label="' . esc_attr( sprintf( __( 'Policy for %s', 'wpswup' ), $handle ) ) . '">';
			foreach ( $choices as $value => $label ) {
				echo '<option value="' . esc_attr( $value ) . '" ' . selected( isset( $asset['policy'] ) ? $asset['policy'] : '', $value, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		}
		echo '</td>';
		echo '<td>';
		$pages = isset( $asset['pages'] ) && is_array( $asset['pages'] ) ? $asset['pages'] : array();
		echo esc_html( (string) count( $pages ) );
		if ( $pages ) {
			echo '<details><summary>' . esc_html__( 'View pages', 'wpswup' ) . '</summary><ul>';
			foreach ( $pages as $page ) {
				echo '<li><a href="' . esc_url( $page ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $page ) . '</a></li>';
			}
			echo '</ul></details>';
		}
		echo '</td>';
		echo '</tr>';
	}

	public function render_inline_row( $index, array $item ): void {
		echo '<tr>';
		echo '<td>' . esc_html( isset( $item['type'] ) ? strtoupper( $item['type'] ) : '' ) . '</td>';
		echo '<td><strong>' . esc_html( isset( $item['handle'] ) ? $item['handle'] : '' ) . '</strong><br><small>' . esc_html( isset( $item['position'] ) ? $item['position'] : '' ) . '</small></td>';
		echo '<td><code>' . esc_html( isset( $item['source'] ) ? $item['source'] : '' ) . '</code></td>';
		echo '<td>' . esc_html( isset( $item['bytes'] ) ? size_format( (int) $item['bytes'] ) : '' ) . '</td>';
		echo '<td>';
		$pages = isset( $item['pages'] ) && is_array( $item['pages'] ) ? $item['pages'] : array();
		foreach ( $pages as $page ) {
			echo '<a href="' . esc_url( $page ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $page ) . '</a><br>';
		}
		echo '</td></tr>';
	}

	public function render_import_row( $index, array $item ): void {
		echo '<tr><td><code>' . esc_html( isset( $item['parent'] ) ? $item['parent'] : '' ) . '</code></td>';
		echo '<td><code>' . esc_html( isset( $item['imported'] ) ? $item['imported'] : '' ) . '</code></td><td>';
		$pages = isset( $item['pages'] ) && is_array( $item['pages'] ) ? $item['pages'] : array();
		foreach ( $pages as $page ) {
			echo '<a href="' . esc_url( $page ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $page ) . '</a><br>';
		}
		echo '</td></tr>';
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$inventory = $this->inventory();
		$assets = $this->asset_rows();
		$inline = array_values( $inventory['inline'] );
		$imports = array_values( $inventory['imports'] );
		$per_page = WPListTable::per_page( 'wpswup_assets_per_page', 20 );
		?>
		<div class="wrap wpswup-asset-manager">
			<h1><?php esc_html_e( 'WP Swup Asset Manager', 'wpswup' ); ?></h1>
			<p><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'options-general.php?page=wpswup' ) ); ?>">&larr; <?php esc_html_e( 'Back to WP Swup settings', 'wpswup' ); ?></a></p>
			<p><?php esc_html_e( 'Assets are collected automatically from WordPress enqueue hooks as frontend pages are visited. No site scan or manual URL list is required.', 'wpswup' ); ?></p>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'The inventory includes registered and enqueued plugin/theme files plus other site-local and external resources, their WordPress dependencies, inline code attached with wp_add_inline_script/wp_add_inline_style, and CSS @import references (local files are inspected recursively; remote imports are listed without fetching them). Direct HTML tags are reported separately when their source is visible in the rendered response.', 'wpswup' ); ?></p></div>
			<p>
				<button type="button" class="button button-primary" id="wpswup-save-assets"><?php esc_html_e( 'Save asset policies', 'wpswup' ); ?></button>
				<span id="wpswup-asset-status" role="status" aria-live="polite"></span>
			</p>
			<h2><?php esc_html_e( 'Enqueued JavaScript and CSS', 'wpswup' ); ?></h2>
			<?php
			$asset_table = new WPListTable(
				$assets,
				array( 'handle' => __( 'Asset', 'wpswup' ), 'owner' => __( 'Plugin / theme', 'wpswup' ), 'type' => __( 'Type', 'wpswup' ), 'policy' => __( 'Swup behavior', 'wpswup' ), 'pages' => __( 'Used on pages', 'wpswup' ) ),
				array( 'handle' => array( 'handle', true ), 'owner' => array( 'owner', false ), 'type' => array( 'type', false ) ),
				array( $this, 'render_asset_row' ),
				$per_page,
				'asset',
				'assets',
				'wpswup-asset-table'
			);
			$asset_table->display();
			?>
			<p class="description"><?php esc_html_e( 'Reinitialize keeps the script loaded once. Register per-visit setup and cleanup with WPSwupLifecycle.register().', 'wpswup' ); ?></p>
			<h2><?php esc_html_e( 'Inline dependencies', 'wpswup' ); ?></h2>
			<p class="description"><?php esc_html_e( 'These snippets were attached to an enqueued handle or printed directly in a style/script tag. The code itself is not stored; the source, page, size and fingerprint are recorded.', 'wpswup' ); ?></p>
			<?php
			$inline_table = new WPListTable(
				$inline,
				array( 'type' => __( 'Type', 'wpswup' ), 'handle' => __( 'Handle / position', 'wpswup' ), 'source' => __( 'Source / origin', 'wpswup' ), 'bytes' => __( 'Size', 'wpswup' ), 'pages' => __( 'Page', 'wpswup' ) ),
				array( 'type' => array( 'type', false ), 'handle' => array( 'handle', false ) ),
				array( $this, 'render_inline_row' ),
				$per_page,
				'inline',
				'inline',
				'wpswup-inline-table'
			);
			$inline_table->display();

			$import_table = new WPListTable(
				$imports,
				array( 'parent' => __( 'Parent stylesheet', 'wpswup' ), 'imported' => __( 'Imported stylesheet', 'wpswup' ), 'pages' => __( 'Page', 'wpswup' ) ),
				array( 'parent' => array( 'parent', false ), 'imported' => array( 'imported', false ) ),
				array( $this, 'render_import_row' ),
				$per_page,
				'import',
				'imports',
				'wpswup-import-table'
			);
			?>
			<h2><?php esc_html_e( 'CSS @import dependencies', 'wpswup' ); ?></h2>
			<?php $import_table->display(); ?>
			<p class="description"><?php esc_html_e( 'Local CSS files under the WordPress content directory are inspected for nested @import rules; remote import URLs are listed but never fetched by the plugin. Dynamically inserted assets may not expose their source file to PHP.', 'wpswup' ); ?></p>
		</div>
		<?php
	}
}
