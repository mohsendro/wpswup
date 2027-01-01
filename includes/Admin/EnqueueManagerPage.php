<?php
namespace WPSwup\Admin;

defined( 'ABSPATH' ) || exit;

/** Admin interface for conditional WordPress enqueue rules. */
final class EnqueueManagerPage {
	private const OPTION = 'wpswup_enqueue_settings';

	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_init', array( $this, 'settings' ) );
		add_action( 'load-settings_page_wpswup', array( $this, 'screen_options' ) );
		add_filter( 'set-screen-option', array( $this, 'save_screen_option' ), 10, 3 );
	}

	public function assets( string $hook ): void {
		if ( 'settings_page_wpswup' !== $hook || ! isset( $_GET['view'] ) || 'enqueue' !== sanitize_key( wp_unslash( $_GET['view'] ) ) ) return;
		$file = WPSWUP_PATH . 'assets/js/admin-enqueue-manager.js';
		if ( ! is_readable( $file ) ) return;
		wp_enqueue_script( 'wpswup-admin-enqueue', WPSWUP_URL . 'assets/js/admin-enqueue-manager.js', array(), (string) filemtime( $file ), true );

		$post_types = array();
		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $type ) {
			$post_types[ $type->name ] = $type->labels->singular_name;
		}
		$taxonomies = array();
		$terms = array();
		foreach ( get_taxonomies( array( 'show_ui' => true ), 'objects' ) as $taxonomy ) {
			$found = get_terms( array( 'taxonomy' => $taxonomy->name, 'hide_empty' => false, 'number' => 300 ) );
			$terms[ $taxonomy->name ] = array();
			if ( ! is_wp_error( $found ) ) {
				foreach ( $found as $term ) $terms[ $taxonomy->name ][ $term->slug ] = $term->name;
			}
			if ( ! in_array( $taxonomy->name, array( 'category', 'post_tag' ), true ) ) $taxonomies[ $taxonomy->name ] = $taxonomy->labels->singular_name;
		}
		$posts = array();
		foreach ( array_keys( $post_types ) as $post_type ) {
			$posts[ $post_type ] = array();
			foreach ( get_posts( array( 'post_type' => $post_type, 'post_status' => 'any', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) ) as $post ) {
				$posts[ $post_type ][ (string) $post->ID ] = get_the_title( $post );
			}
		}
		$users = array();
		foreach ( get_users( array( 'fields' => array( 'ID', 'display_name' ), 'number' => 300 ) ) as $user ) $users[ (string) $user->ID ] = $user->display_name;

		wp_localize_script( 'wpswup-admin-enqueue', 'WPSwupEnqueueManager', array(
			'homeUrl' => home_url( '/' ),
			'perPage' => WPListTable::per_page( 'wpswup_enqueue_per_page', 20 ),
			'assetRoots' => array_values( array_filter( array( content_url( 'plugins/' ), content_url( 'mu-plugins/' ), get_stylesheet_directory_uri(), get_template_directory_uri() ) ) ),
			'postTypes' => $post_types,
			'taxonomies' => $taxonomies,
			'terms' => $terms,
			'posts' => $posts,
			'users' => $users,
			'strings' => array(
				'scanning' => __( 'Checking pages for directly printed link and script tags…', 'wpswup' ),
				'done' => __( 'Scan complete. Review the direct HTML assets below.', 'wpswup' ),
				'failed' => __( 'Some pages could not be scanned. Check that they are publicly accessible.', 'wpswup' ),
				'none' => __( 'No direct stylesheet or script tags were detected outside the WordPress enqueue manifest.', 'wpswup' ),
				'open' => __( 'Open source page', 'wpswup' ),
				'addRule' => __( 'Add rule', 'wpswup' ),
				'removeRule' => __( 'Remove', 'wpswup' ),
				'any' => __( 'All', 'wpswup' ),
				'choose' => __( 'Select…', 'wpswup' ),
				'noItems' => __( 'No matching items found', 'wpswup' ),
				'previousPage' => __( 'Previous page', 'wpswup' ),
				'nextPage' => __( 'Next page', 'wpswup' ),
				'item' => __( 'item', 'wpswup' ),
				'items' => __( 'items', 'wpswup' ),
			),
		) );
	}

	public function screen_options(): void {
		if ( ! isset( $_GET['view'] ) || 'enqueue' !== sanitize_key( wp_unslash( $_GET['view'] ) ) ) {
			return;
		}
		add_screen_option(
			'per_page',
			array(
				'label'   => __( 'Assets per page', 'wpswup' ),
				'default' => 20,
				'option'  => 'wpswup_enqueue_per_page',
			)
		);
	}

	public function save_screen_option( $status, $option, $value ) {
		return 'wpswup_enqueue_per_page' === $option ? max( 1, absint( $value ) ) : $status;
	}

	public function settings(): void {
		register_setting( 'wpswup_enqueue_group', self::OPTION, array(
			'type' => 'array',
			'default' => array( 'rules' => array() ),
			'show_in_rest' => false,
			'sanitize_callback' => array( $this, 'sanitize' ),
		) );
	}

	public function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$decoded = array();
		if ( isset( $input['rules'] ) && is_array( $input['rules'] ) ) {
			$decoded = $input['rules'];
		} elseif ( isset( $input['rules_json'] ) ) {
			$raw = trim( (string) wp_unslash( $input['rules_json'] ) );
			if ( '' !== $raw ) {
				$decoded = json_decode( $raw, true );
				if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
					add_settings_error( self::OPTION, 'invalid_rules_json', __( 'The previous rules could not be read. Existing settings have been kept.', 'wpswup' ) );
					$current = get_option( self::OPTION, array( 'rules' => array() ) );
					return is_array( $current ) ? $current : array( 'rules' => array() );
				}
			}
		}
		if ( count( $decoded ) > 300 ) {
			add_settings_error( self::OPTION, 'too_many_rules', __( 'You can save up to 300 rules. Existing settings have been kept.', 'wpswup' ) );
			$current = get_option( self::OPTION, array( 'rules' => array() ) );
			return is_array( $current ) ? $current : array( 'rules' => array() );
		}
		$rules = array();
		$valid_scopes = array( 'global', 'front_page', 'blog_home', 'singular', 'post_type_archive', 'taxonomy', 'category', 'tag', 'author', 'date', 'search', '404', 'archive', 'woocommerce_shop', 'woocommerce_product', 'woocommerce_product_taxonomy', 'woocommerce_cart', 'woocommerce_checkout', 'woocommerce_account' );
		foreach ( $decoded as $rule ) {
			if ( ! is_array( $rule ) ) continue;
			$type = isset( $rule['type'] ) ? sanitize_key( $rule['type'] ) : 'both';
			$action = isset( $rule['action'] ) ? sanitize_key( $rule['action'] ) : 'keep';
			$location = isset( $rule['location'] ) ? sanitize_key( $rule['location'] ) : 'head';
			$strategy = isset( $rule['strategy'] ) ? sanitize_key( $rule['strategy'] ) : 'normal';
			$target = isset( $rule['target'] ) ? trim( sanitize_text_field( $rule['target'] ) ) : '';
			if ( ! $target && isset( $rule['target_type'], $rule['target_value'] ) ) $target = sanitize_key( $rule['target_type'] ) . ':' . trim( sanitize_text_field( $rule['target_value'] ) );
			$conditions = isset( $rule['conditions'] ) && is_array( $rule['conditions'] ) ? $rule['conditions'] : array( 'scope' => 'global' );
			if ( ! in_array( $type, array( 'script', 'style', 'both' ), true ) || ! in_array( $action, array( 'keep', 'dequeue' ), true ) || ! in_array( $location, array( 'head', 'body-start', 'footer' ), true ) || ! in_array( $strategy, array( 'normal', 'defer', 'async' ), true ) || ! preg_match( '/^(handle:|url:|path:).+/', $target ) ) continue;
			$scope = isset( $conditions['scope'] ) ? sanitize_key( $conditions['scope'] ) : 'global';
			if ( ! in_array( $scope, $valid_scopes, true ) ) continue;
			$clean_conditions = array( 'scope' => $scope );
			foreach ( array( 'post_type', 'taxonomy', 'term' ) as $key ) if ( isset( $conditions[ $key ] ) && '' !== (string) $conditions[ $key ] ) $clean_conditions[ $key ] = sanitize_key( $conditions[ $key ] );
			foreach ( array( 'post_id', 'author' ) as $key ) if ( isset( $conditions[ $key ] ) && is_numeric( $conditions[ $key ] ) && absint( $conditions[ $key ] ) > 0 ) $clean_conditions[ $key ] = absint( $conditions[ $key ] );
			$rules[] = array(
				'enabled' => ! array_key_exists( 'enabled', $rule ) || (bool) $rule['enabled'],
				'type' => $type, 'target' => $target, 'action' => $action, 'location' => $location,
				'strategy' => 'style' === $type ? 'normal' : $strategy,
				'conditions' => $clean_conditions,
			);
		}
		return array( 'rules' => $rules, 'rules_json' => wp_json_encode( $rules, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
	}

	private function render_rule( int $index, array $rule ): void {
		$target = isset( $rule['target'] ) ? (string) $rule['target'] : 'handle:';
		$parts = explode( ':', $target, 2 );
		$target_type = in_array( $parts[0], array( 'handle', 'url', 'path' ), true ) ? $parts[0] : 'handle';
		$target_value = isset( $parts[1] ) ? $parts[1] : '';
		$conditions = isset( $rule['conditions'] ) && is_array( $rule['conditions'] ) ? $rule['conditions'] : array( 'scope' => 'global' );
		$scope = isset( $conditions['scope'] ) ? $conditions['scope'] : 'global';
		$context_value = isset( $conditions['post_type'] ) ? $conditions['post_type'] : ( isset( $conditions['taxonomy'] ) ? $conditions['taxonomy'] : ( isset( $conditions['author'] ) ? $conditions['author'] : '' ) );
		$item_value = isset( $conditions['post_id'] ) ? $conditions['post_id'] : ( isset( $conditions['term'] ) ? $conditions['term'] : '' );
		?>
		<tr class="wpswup-enqueue-rule" data-rule-row>
			<td class="wpswup-enqueue-rule-number"><?php echo esc_html( (string) ( $index + 1 ) ); ?></td>
			<td><label class="screen-reader-text" for="wpswup-rule-type-<?php echo esc_attr( (string) $index ); ?>"><?php esc_html_e( 'Asset type', 'wpswup' ); ?></label>
				<select id="wpswup-rule-type-<?php echo esc_attr( (string) $index ); ?>" name="<?php echo esc_attr( self::OPTION . "[rules][$index][type]" ); ?>" data-field="type">
					<?php foreach ( array( 'both' => __( 'CSS + JavaScript', 'wpswup' ), 'style' => __( 'CSS only', 'wpswup' ), 'script' => __( 'JavaScript only', 'wpswup' ) ) as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( isset( $rule['type'] ) ? $rule['type'] : 'both', $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
				</select>
				<div class="wpswup-enqueue-target">
					<select name="<?php echo esc_attr( self::OPTION . "[rules][$index][target_type]" ); ?>" data-field="target_type">
						<?php foreach ( array( 'handle' => __( 'WordPress handle', 'wpswup' ), 'url' => __( 'Full URL', 'wpswup' ), 'path' => __( 'URL path', 'wpswup' ) ) as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $target_type, $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
					</select>
					<input type="text" class="regular-text" name="<?php echo esc_attr( self::OPTION . "[rules][$index][target_value]" ); ?>" value="<?php echo esc_attr( $target_value ); ?>" placeholder="<?php esc_attr_e( 'e.g. gallery or /assets/app.css', 'wpswup' ); ?>" data-field="target_value">
				</div>
			</td>
			<td><select name="<?php echo esc_attr( self::OPTION . "[rules][$index][action]" ); ?>" data-field="action">
				<option value="keep" <?php selected( isset( $rule['action'] ) ? $rule['action'] : 'keep', 'keep' ); ?>><?php esc_html_e( 'Keep and configure', 'wpswup' ); ?></option>
				<option value="dequeue" <?php selected( isset( $rule['action'] ) ? $rule['action'] : 'keep', 'dequeue' ); ?>><?php esc_html_e( 'Do not load', 'wpswup' ); ?></option>
			</select></td>
			<td><select name="<?php echo esc_attr( self::OPTION . "[rules][$index][location]" ); ?>" data-field="location">
				<?php foreach ( array( 'head' => __( 'Head', 'wpswup' ), 'body-start' => __( 'Body start', 'wpswup' ), 'footer' => __( 'Footer', 'wpswup' ) ) as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( isset( $rule['location'] ) ? $rule['location'] : 'head', $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
			</select>
			<select name="<?php echo esc_attr( self::OPTION . "[rules][$index][strategy]" ); ?>" data-field="strategy">
				<?php foreach ( array( 'normal' => __( 'Normal', 'wpswup' ), 'defer' => __( 'Defer', 'wpswup' ), 'async' => __( 'Async', 'wpswup' ) ) as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( isset( $rule['strategy'] ) ? $rule['strategy'] : 'normal', $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
			</select></td>
			<td>
				<div class="wpswup-enqueue-condition-levels">
					<select name="<?php echo esc_attr( self::OPTION . "[rules][$index][conditions][scope]" ); ?>" data-field="scope">
						<?php foreach ( $this->scope_labels() as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $scope, $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
					</select>
					<select name="<?php echo esc_attr( self::OPTION . "[rules][$index][conditions][context]" ); ?>" data-field="context" data-current="<?php echo esc_attr( (string) $context_value ); ?>" aria-label="<?php esc_attr_e( 'Content type or taxonomy', 'wpswup' ); ?>"></select>
					<select name="<?php echo esc_attr( self::OPTION . "[rules][$index][conditions][item]" ); ?>" data-field="item" data-current="<?php echo esc_attr( (string) $item_value ); ?>" aria-label="<?php esc_attr_e( 'Specific content or term', 'wpswup' ); ?>"></select>
				</div>
			</td>
			<td><label><input type="hidden" name="<?php echo esc_attr( self::OPTION . "[rules][$index][enabled]" ); ?>" value="0"><input type="checkbox" name="<?php echo esc_attr( self::OPTION . "[rules][$index][enabled]" ); ?>" value="1" <?php checked( ! isset( $rule['enabled'] ) || $rule['enabled'] ); ?> data-field="enabled"> <?php esc_html_e( 'Enabled', 'wpswup' ); ?></label>
				<div class="wpswup-enqueue-row-actions"><button type="button" class="button-link" data-move-up aria-label="<?php esc_attr_e( 'Move rule up', 'wpswup' ); ?>">↑</button> <button type="button" class="button-link" data-move-down aria-label="<?php esc_attr_e( 'Move rule down', 'wpswup' ); ?>">↓</button></div>
				<button type="button" class="button-link-delete" data-remove-rule><?php esc_html_e( 'Remove', 'wpswup' ); ?></button></td>
		</tr>
		<?php
	}

	private function scope_labels(): array {
		return array(
			'global' => __( 'Everywhere', 'wpswup' ), 'front_page' => __( 'Front page', 'wpswup' ), 'blog_home' => __( 'Posts page', 'wpswup' ),
			'singular' => __( 'Single content', 'wpswup' ), 'post_type_archive' => __( 'Content type archive', 'wpswup' ),
			'taxonomy' => __( 'Taxonomy archive', 'wpswup' ), 'category' => __( 'Category archive', 'wpswup' ), 'tag' => __( 'Tag archive', 'wpswup' ),
			'author' => __( 'Author archive', 'wpswup' ), 'date' => __( 'Date archive', 'wpswup' ), 'search' => __( 'Search results', 'wpswup' ),
			'404' => __( '404 page', 'wpswup' ), 'archive' => __( 'Other archives', 'wpswup' ),
			'woocommerce_shop' => __( 'WooCommerce shop', 'wpswup' ), 'woocommerce_product' => __( 'WooCommerce product', 'wpswup' ),
			'woocommerce_product_taxonomy' => __( 'WooCommerce product category/tag', 'wpswup' ), 'woocommerce_cart' => __( 'WooCommerce cart', 'wpswup' ),
			'woocommerce_checkout' => __( 'WooCommerce checkout', 'wpswup' ), 'woocommerce_account' => __( 'WooCommerce account', 'wpswup' ),
		);
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) return;
		$saved = get_option( self::OPTION, array( 'rules' => array() ) );
		$rules = isset( $saved['rules'] ) && is_array( $saved['rules'] ) ? array_values( $saved['rules'] ) : array();
		if ( ! $rules ) $rules[] = array( 'type' => 'both', 'target' => 'handle:', 'action' => 'keep', 'location' => 'head', 'strategy' => 'normal', 'conditions' => array( 'scope' => 'global' ) );
		?>
		<div class="wrap wpswup-enqueue-manager">
			<h1><?php esc_html_e( 'WP Swup Enqueue Manager', 'wpswup' ); ?></h1>
			<p><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'options-general.php?page=wpswup' ) ); ?>">&larr; <?php esc_html_e( 'Back to WP Swup settings', 'wpswup' ); ?></a></p>
			<p><?php esc_html_e( 'Manage when WordPress-registered CSS and JavaScript files load. Theme and plugin defaults run first; these rules only change the assets you select.', 'wpswup' ); ?></p>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'Direct HTML link/script tags are shown as warnings below. Only WordPress-registered and enqueued assets can be moved or dequeued here. Late CSS cannot be moved back into the head after wp_head has run.', 'wpswup' ); ?></p></div>
			<?php settings_errors( self::OPTION ); ?>
			<form method="post" action="options.php" id="wpswup-enqueue-form">
				<?php settings_fields( 'wpswup_enqueue_group' ); ?>
				<div class="wpswup-enqueue-section-heading"><div><h2><?php esc_html_e( 'Loading rules', 'wpswup' ); ?></h2><p class="description"><?php esc_html_e( 'Each row is one rule. More specific rules should be placed above general rules.', 'wpswup' ); ?></p></div><button type="button" class="button" id="wpswup-enqueue-add"><?php esc_html_e( 'Add rule', 'wpswup' ); ?></button></div>
				<div class="wpswup-enqueue-table-wrap">
				<?php
				$rules_table = new WPListTable(
					$rules,
					array(
						'number' => __( '#', 'wpswup' ),
						'target' => __( 'Asset and target', 'wpswup' ),
						'action' => __( 'Action', 'wpswup' ),
						'placement' => __( 'Placement', 'wpswup' ),
						'conditions' => __( 'When should it apply?', 'wpswup' ),
						'status' => __( 'Enabled / order', 'wpswup' ),
					),
					array(),
					function ( $index, $rule ) { $this->render_rule( (int) $index, $rule ); },
					300,
					'rule',
					'rules',
					'wpswup-enqueue-rules',
					array( 'wpswup-enqueue-rules' )
				);
				$rules_table->display();
				?>
			</div>
				<template id="wpswup-enqueue-rule-template"><?php $this->render_rule( 999, array( 'type' => 'both', 'target' => 'handle:', 'action' => 'keep', 'location' => 'head', 'strategy' => 'normal', 'conditions' => array( 'scope' => 'global' ) ) ); ?></template>
				<p><?php submit_button( __( 'Save loading rules', 'wpswup' ), 'primary', 'submit', false ); ?> <span class="description"><?php esc_html_e( 'Rules are saved in WordPress and remain active on future visits.', 'wpswup' ); ?></span></p>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Detected plugin and active theme assets', 'wpswup' ); ?></h2>
			<p><?php esc_html_e( 'Scan a page to see the registered handles and paths. You can copy these values into a rule above.', 'wpswup' ); ?></p>
			<?php
			$registry_table = new WPListTable(
				array(),
				array(
					'page' => __( 'Page', 'wpswup' ),
					'handle' => __( 'WordPress handle', 'wpswup' ),
					'path' => __( 'Asset URL', 'wpswup' ),
					'dependencies' => __( 'Dependencies', 'wpswup' ),
				),
				array(),
				null,
				1000,
				'asset',
				'assets',
				'wpswup-enqueue-registry-table'
			);
			$registry_table->display();
			?>

			<hr>
			<h2><?php esc_html_e( 'Direct HTML warnings', 'wpswup' ); ?></h2>
			<p><?php esc_html_e( 'These tags are printed directly by a theme or plugin rather than through WordPress enqueue functions. They cannot be moved automatically; ask your developer to register and enqueue them.', 'wpswup' ); ?></p>
			<table class="form-table" role="presentation"><tbody><tr>
				<th scope="row"><label for="wpswup-enqueue-scan-urls"><?php esc_html_e( 'Pages to scan (one address per line)', 'wpswup' ); ?></label></th>
				<td><textarea id="wpswup-enqueue-scan-urls" class="large-text code" rows="3"><?php echo esc_textarea( home_url( '/' ) ); ?></textarea></td>
			</tr></tbody></table>
			<p><button type="button" class="button button-secondary" id="wpswup-enqueue-scan"><?php esc_html_e( 'Scan pages', 'wpswup' ); ?></button> <span id="wpswup-enqueue-scan-status" role="status" aria-live="polite"></span></p>
			<?php
			$warnings_table = new WPListTable(
				array(),
				array(
					'page' => __( 'Page', 'wpswup' ),
					'type' => __( 'Asset type', 'wpswup' ),
					'asset' => __( 'Direct HTML asset', 'wpswup' ),
				),
				array(),
				null,
				1000,
				'warning',
				'warnings',
				'wpswup-enqueue-warnings-table'
			);
			$warnings_table->display();
			?>
		</div>
		<?php
	}
}
