<?php
namespace WPSwup\Admin;

defined( 'ABSPATH' ) || exit;

/** Admin interface for conditional WordPress enqueue rules. */
final class EnqueueManagerPage {
	private const OPTION = 'wpswup_enqueue_settings';

	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_init', array( $this, 'settings' ) );
	}

	public function assets( string $hook ): void {
		if ( 'settings_page_wpswup' !== $hook || ! isset( $_GET['view'] ) || 'enqueue' !== sanitize_key( wp_unslash( $_GET['view'] ) ) ) {
			return;
		}
		$file = WPSWUP_PATH . 'assets/js/admin-enqueue-manager.js';
		if ( ! is_readable( $file ) ) return;
		wp_enqueue_script( 'wpswup-admin-enqueue', WPSWUP_URL . 'assets/js/admin-enqueue-manager.js', array(), (string) filemtime( $file ), true );
		wp_localize_script( 'wpswup-admin-enqueue', 'WPSwupEnqueueManager', array(
			'homeUrl' => home_url( '/' ),
			'strings' => array(
				'scanning' => __( 'Checking pages for directly printed link and script tags…', 'wpswup' ),
				'done' => __( 'Scan complete. Review the direct HTML assets below.', 'wpswup' ),
				'failed' => __( 'Some pages could not be scanned. Check that they are publicly accessible.', 'wpswup' ),
				'none' => __( 'No direct stylesheet or script tags were detected outside the WordPress enqueue manifest.', 'wpswup' ),
				'found' => __( 'Direct HTML asset(s) found: %d', 'wpswup' ),
				'open' => __( 'Open source page', 'wpswup' ),
			),
		) );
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
		$raw = isset( $input['rules_json'] ) ? trim( (string) wp_unslash( $input['rules_json'] ) ) : '';
		if ( '' === $raw ) return array( 'rules' => array() );
		$decoded = json_decode( $raw, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) || count( $decoded ) > 300 ) {
			add_settings_error( self::OPTION, 'invalid_rules_json', __( 'The rules JSON is invalid or contains more than 300 rules. The previous saved rules have been kept.', 'wpswup' ) );
			$current = get_option( self::OPTION, array( 'rules' => array() ) );
			return is_array( $current ) ? $current : array( 'rules' => array() );
		}
		$rules = array();
		foreach ( $decoded as $rule ) {
			if ( ! is_array( $rule ) ) continue;
			$type = isset( $rule['type'] ) ? sanitize_key( $rule['type'] ) : 'both';
			$action = isset( $rule['action'] ) ? sanitize_key( $rule['action'] ) : 'keep';
			$location = isset( $rule['location'] ) ? sanitize_key( $rule['location'] ) : 'head';
			$strategy = isset( $rule['strategy'] ) ? sanitize_key( $rule['strategy'] ) : 'normal';
			$target = isset( $rule['target'] ) ? trim( sanitize_text_field( $rule['target'] ) ) : '';
			$conditions = isset( $rule['conditions'] ) && is_array( $rule['conditions'] ) ? $rule['conditions'] : array( 'scope' => 'global' );
			if ( ! in_array( $type, array( 'script', 'style', 'both' ), true ) ||
				! in_array( $action, array( 'keep', 'dequeue' ), true ) ||
				! in_array( $location, array( 'head', 'body-start', 'footer' ), true ) ||
				! in_array( $strategy, array( 'normal', 'defer', 'async' ), true ) ||
				! preg_match( '/^(handle:|url:|path:).+/', $target ) ) {
				continue;
			}
			$scope = isset( $conditions['scope'] ) ? sanitize_key( $conditions['scope'] ) : 'global';
			$valid_scopes = array( 'global', 'front_page', 'blog_home', 'singular', 'post_type_archive', 'taxonomy', 'category', 'tag', 'author', 'date', 'search', '404', 'archive', 'woocommerce_shop', 'woocommerce_product', 'woocommerce_product_taxonomy', 'woocommerce_cart', 'woocommerce_checkout', 'woocommerce_account' );
			if ( ! in_array( $scope, $valid_scopes, true ) ) continue;
			$clean_conditions = array( 'scope' => $scope );
			foreach ( array( 'post_type', 'taxonomy', 'term' ) as $key ) {
				if ( isset( $conditions[ $key ] ) ) $clean_conditions[ $key ] = sanitize_key( $conditions[ $key ] );
			}
			foreach ( array( 'post_id', 'author' ) as $key ) {
				if ( isset( $conditions[ $key ] ) && is_numeric( $conditions[ $key ] ) ) $clean_conditions[ $key ] = absint( $conditions[ $key ] );
			}
			$rules[] = array(
				'enabled' => ! array_key_exists( 'enabled', $rule ) || (bool) $rule['enabled'],
				'type' => $type,
				'target' => $target,
				'action' => $action,
				'location' => $location,
				'strategy' => 'style' === $type ? 'normal' : $strategy,
				'conditions' => $clean_conditions,
			);
		}
		return array( 'rules' => $rules, 'rules_json' => wp_json_encode( $rules, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) return;
		$saved = get_option( self::OPTION, array( 'rules' => array() ) );
		$rules = isset( $saved['rules'] ) && is_array( $saved['rules'] ) ? $saved['rules'] : array();
		$json = isset( $saved['rules_json'] ) && is_string( $saved['rules_json'] ) ? $saved['rules_json'] : wp_json_encode( $rules, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		?>
		<div class="wrap wpswup-enqueue-manager">
			<p><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'options-general.php?page=wpswup' ) ); ?>">&larr; <?php esc_html_e( 'Back to WP Swup settings', 'wpswup' ); ?></a></p>
			<h1><?php esc_html_e( 'WP Swup Enqueue Manager', 'wpswup' ); ?></h1>
			<p><?php esc_html_e( 'Control WordPress-registered CSS and JavaScript after themes and plugins have run their normal enqueue callbacks. Rules are checked again immediately before WordPress prints each queue, including assets enqueued by rendered modules.', 'wpswup' ); ?></p>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'This manager does not replace theme/plugin enqueue calls. It applies only explicit rules to assets registered with wp_register_style/wp_register_script and enqueued with wp_enqueue_style/wp_enqueue_script. Dependencies remain registered with WordPress. Late CSS cannot be moved retroactively into the document head; choose Body start or Footer for assets enqueued after wp_head.', 'wpswup' ); ?></p></div>

			<h2><?php esc_html_e( 'Conditional rules', 'wpswup' ); ?></h2>
			<p><?php esc_html_e( 'Add one JSON object per rule. Rules are evaluated from top to bottom; the first matching rule wins. Use handle:, url: or path: to target an asset.', 'wpswup' ); ?></p>
			<?php settings_errors( self::OPTION ); ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'wpswup_enqueue_group' ); ?>
				<textarea class="large-text code" rows="22" name="<?php echo esc_attr( self::OPTION ); ?>[rules_json]" spellcheck="false"><?php echo esc_textarea( $json ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Target examples: handle:contact-form, url:https://example.com/wp-content/plugins/demo/app.js, path:/wp-content/themes/site/assets/app.css. Actions: keep or dequeue. Locations: head, body-start, footer. Script strategies: normal, defer, async.', 'wpswup' ); ?></p>
				<?php submit_button( __( 'Save Enqueue rules', 'wpswup' ) ); ?>
			</form>

			<h3><?php esc_html_e( 'WordPress content hierarchy', 'wpswup' ); ?></h3>
			<p><?php esc_html_e( 'Available scopes: global, front_page, blog_home, singular, post_type_archive, taxonomy, category, tag, author, date, search, 404, archive, woocommerce_shop, woocommerce_product, woocommerce_product_taxonomy, woocommerce_cart, woocommerce_checkout and woocommerce_account. Singular rules can additionally specify post_type and post_id; taxonomy/category/tag rules can specify taxonomy or term.', 'wpswup' ); ?></p>
			<pre class="wpswup-doc-code"><code>[
  {
    "enabled": true,
    "type": "script",
    "target": "handle:gallery",
    "action": "keep",
    "location": "footer",
    "strategy": "defer",
    "conditions": { "scope": "singular", "post_type": "page", "post_id": 42 }
  },
  {
    "type": "style",
    "target": "path:/wp-content/themes/site/assets/product.css",
    "action": "keep",
    "location": "head",
    "conditions": { "scope": "taxonomy", "taxonomy": "product_cat", "term": "valves" }
  }
]</code></pre>

			<hr>
			<h2><?php esc_html_e( 'Discovered WordPress assets', 'wpswup' ); ?></h2>
			<p><?php esc_html_e( 'The scan also reads the WordPress enqueue manifest. Use the discovered handles or paths as targets in your conditional rules above.', 'wpswup' ); ?></p>
			<div id="wpswup-enqueue-registry" aria-live="polite"></div>

			<hr>
			<h2><?php esc_html_e( 'Direct HTML asset warnings', 'wpswup' ); ?></h2>
			<p><?php esc_html_e( 'Some themes and plugins print link or script tags directly instead of using WordPress enqueue APIs. Scan representative pages to identify those tags. They are reported separately because WordPress cannot safely dequeue or reposition markup it did not register.', 'wpswup' ); ?></p>
			<label for="wpswup-enqueue-scan-urls"><strong><?php esc_html_e( 'Pages to inspect (one URL per line)', 'wpswup' ); ?></strong></label>
			<textarea id="wpswup-enqueue-scan-urls" class="large-text code" rows="4"><?php echo esc_textarea( home_url( '/' ) ); ?></textarea>
			<p><button type="button" class="button button-secondary" id="wpswup-enqueue-scan"><?php esc_html_e( 'Scan direct HTML tags', 'wpswup' ); ?></button> <span id="wpswup-enqueue-scan-status" role="status" aria-live="polite"></span></p>
			<div id="wpswup-enqueue-warnings" aria-live="polite"></div>

			<h3><?php esc_html_e( 'Manual path targeting', 'wpswup' ); ?></h3>
			<p><?php esc_html_e( 'Use url: or path: targets in the rules above when a handle is unknown or when you want a rule to follow the registered asset URL across different handles. This still targets WordPress-enqueued assets; directly printed HTML tags are warning-only and must be converted to enqueue calls in the originating theme/plugin to become manageable.', 'wpswup' ); ?></p>
		</div>
		<?php
	}
}
