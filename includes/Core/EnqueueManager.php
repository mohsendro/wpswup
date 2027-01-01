<?php
namespace WPSwup\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Applies explicit, conditional loading rules to assets registered with WordPress.
 *
 * Theme and plugin enqueue callbacks run first. Rules are then evaluated both
 * after wp_enqueue_scripts and immediately before WordPress prints each queue,
 * so assets enqueued by rendered modules are included as well.
 */
final class EnqueueManager {
	private const OPTION = 'wpswup_enqueue_settings';
	private $body_start_scripts = array();
	private $body_start_styles = array();
	private $footer_styles = array();
	private $footer_scripts = array();
	private $manual_print = false;
	private $body_start_printed = false;

	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'apply_rules' ), PHP_INT_MAX );
		add_filter( 'script_loader_tag', array( $this, 'filter_script_tag' ), 10, 3 );
		add_action( 'wp_print_scripts', array( $this, 'apply_script_rules' ), PHP_INT_MAX );
		add_action( 'wp_print_styles', array( $this, 'apply_style_rules' ), PHP_INT_MAX );
		add_action( 'wp_body_open', array( $this, 'print_body_start_assets' ), 1 );
		add_action( 'wp_footer', array( $this, 'print_deferred_assets' ), 99 );
	}

	private function get_rules(): array {
		$settings = get_option( self::OPTION, array() );
		return isset( $settings['rules'] ) && is_array( $settings['rules'] ) ? $settings['rules'] : array();
	}

	public function apply_rules(): void {
		if ( is_admin() || $this->manual_print ) {
			return;
		}
		$this->apply_script_rules();
		$this->apply_style_rules();
	}

	public function apply_script_rules(): void {
		if ( is_admin() || $this->manual_print || ! function_exists( 'wp_scripts' ) ) {
			return;
		}
		$scripts = wp_scripts();
		foreach ( (array) $scripts->queue as $handle ) {
			$rule = $this->find_rule( 'script', $handle, $scripts );
			if ( ! $rule ) {
				continue;
			}
			if ( 'dequeue' === $rule['action'] ) {
				wp_dequeue_script( $handle );
				continue;
			}
			$location = $rule['location'];
			if ( in_array( $rule['strategy'], array( 'defer', 'async' ), true ) ) {
				wp_script_add_data( $handle, 'strategy', $rule['strategy'] );
			}
			if ( 'body-start' === $location ) {
				if ( did_action( 'wp_body_open' ) ) {
					$this->footer_scripts[] = $handle;
				} else {
					$this->body_start_scripts[] = $handle;
				}
				wp_dequeue_script( $handle );
				continue;
			}
			wp_script_add_data( $handle, 'group', 'footer' === $location ? 1 : 0 );
		}
	}

	/** Add async/defer attributes on WordPress versions without native strategy support. */
	public function filter_script_tag( string $tag, string $handle, string $src ): string {
		if ( is_admin() ) return $tag;
		$rule = $this->find_rule( 'script', $handle, wp_scripts() );
		if ( ! $rule || 'keep' !== $rule['action'] || ! in_array( $rule['strategy'], array( 'defer', 'async' ), true ) ) {
			return $tag;
		}
		if ( preg_match( '/\\b(?:defer|async)\\b/i', $tag ) ) return $tag;
		return preg_replace( '/^<script\\b/i', '<script ' . esc_attr( $rule['strategy'] ), $tag, 1 );
	}

	public function apply_style_rules(): void {
		if ( is_admin() || $this->manual_print || ! function_exists( 'wp_styles' ) ) {
			return;
		}
		$styles = wp_styles();
		foreach ( (array) $styles->queue as $handle ) {
			$rule = $this->find_rule( 'style', $handle, $styles );
			if ( ! $rule ) {
				continue;
			}
			if ( 'dequeue' === $rule['action'] ) {
				wp_dequeue_style( $handle );
				continue;
			}
			if ( 'body-start' === $rule['location'] && ! did_action( 'wp_body_open' ) ) {
				$this->body_start_styles[] = $handle;
				wp_dequeue_style( $handle );
			} elseif ( 'body-start' === $rule['location'] || 'footer' === $rule['location'] ) {
				$this->footer_styles[] = $handle;
				wp_dequeue_style( $handle );
			}
		}
	}

	private function find_rule( string $type, string $handle, $registry ): ?array {
		$dependency = isset( $registry->registered[ $handle ] ) ? $registry->registered[ $handle ] : null;
		$src = $dependency && isset( $dependency->src ) ? (string) $dependency->src : '';
		if ( '' !== $src && 0 !== strpos( $src, '/' ) && ! preg_match( '#^(https?:)?//#i', $src ) && isset( $registry->base_url ) ) {
			$src = trailingslashit( $registry->base_url ) . ltrim( $src, '/' );
		}
		if ( ! AssetScope::is_managed_url( $src ) ) {
			return null;
		}
		foreach ( $this->get_rules() as $rule ) {
			if ( empty( $rule['enabled'] ) || ! in_array( $rule['type'], array( $type, 'both' ), true ) ) {
				continue;
			}
			if ( ! $this->matches_target( $rule['target'], $handle, $src ) || ! $this->matches_conditions( $rule['conditions'] ) ) {
				continue;
			}
			return $rule;
		}
		return null;
	}

	private function matches_target( string $target, string $handle, string $src ): bool {
		if ( 0 === strpos( $target, 'handle:' ) ) {
			return sanitize_key( substr( $target, 7 ) ) === $handle;
		}
		if ( 0 === strpos( $target, 'url:' ) ) {
			$wanted = trim( substr( $target, 4 ) );
			return '' !== $wanted && untrailingslashit( $wanted ) === untrailingslashit( $this->absolute_src( $src ) );
		}
		if ( 0 === strpos( $target, 'path:' ) ) {
			$wanted = '/' . ltrim( trim( substr( $target, 5 ) ), '/' );
			$path = wp_parse_url( $this->absolute_src( $src ), PHP_URL_PATH );
			return is_string( $path ) && untrailingslashit( $wanted ) === untrailingslashit( $path );
		}
		return false;
	}

	private function absolute_src( string $src ): string {
		if ( '' === $src ) {
			return '';
		}
		if ( 0 === strpos( $src, '//' ) ) {
			return set_url_scheme( $src );
		}
		if ( preg_match( '#^https?://#i', $src ) ) {
			return $src;
		}
		if ( 0 === strpos( $src, '/' ) ) {
			return home_url( $src );
		}
		return $src;
	}

	private function matches_conditions( array $conditions ): bool {
		$scope = isset( $conditions['scope'] ) ? $conditions['scope'] : 'global';
		switch ( $scope ) {
			case 'global':
				return true;
			case 'front_page':
				return is_front_page();
			case 'blog_home':
				return is_home();
			case 'singular':
				if ( ! is_singular() ) return false;
				if ( ! empty( $conditions['post_type'] ) && ! is_singular( $conditions['post_type'] ) ) return false;
				return empty( $conditions['post_id'] ) || (int) get_queried_object_id() === (int) $conditions['post_id'];
			case 'post_type_archive':
				return is_post_type_archive( ! empty( $conditions['post_type'] ) ? $conditions['post_type'] : '' );
			case 'taxonomy':
				return is_tax(
					! empty( $conditions['taxonomy'] ) ? $conditions['taxonomy'] : '',
					! empty( $conditions['term'] ) ? $conditions['term'] : ''
				);
			case 'category':
				return is_category( ! empty( $conditions['term'] ) ? $conditions['term'] : '' );
			case 'tag':
				return is_tag( ! empty( $conditions['term'] ) ? $conditions['term'] : '' );
			case 'author':
				return is_author( ! empty( $conditions['author'] ) ? (int) $conditions['author'] : '' );
			case 'date':
				return is_date();
			case 'search':
				return is_search();
			case '404':
				return is_404();
			case 'archive':
				return is_archive();
			case 'woocommerce_shop':
				return function_exists( 'is_shop' ) && is_shop();
			case 'woocommerce_product':
				return function_exists( 'is_product' ) && is_product();
			case 'woocommerce_product_taxonomy':
				if ( ! function_exists( 'is_product_taxonomy' ) || ! is_product_taxonomy() ) return false;
				return empty( $conditions['taxonomy'] ) || is_tax( $conditions['taxonomy'], ! empty( $conditions['term'] ) ? $conditions['term'] : '' );
			case 'woocommerce_cart':
				return function_exists( 'is_cart' ) && is_cart();
			case 'woocommerce_checkout':
				return function_exists( 'is_checkout' ) && is_checkout();
			case 'woocommerce_account':
				return function_exists( 'is_account_page' ) && is_account_page();
		}
		return false;
	}

	public function print_body_start_assets(): void {
		$this->body_start_printed = true;
		$this->print_manual_queue( 'script', $this->body_start_scripts );
		$this->print_manual_queue( 'style', $this->body_start_styles );
	}

	public function print_deferred_assets(): void {
		// Catch scripts/styles conditionally enqueued during template/module rendering.
		$this->apply_script_rules();
		$this->apply_style_rules();
		$this->print_body_start_assets();
		$this->print_manual_queue( 'script', $this->footer_scripts );
		$this->print_manual_queue( 'style', $this->footer_styles );
		// Catch late scripts and styles which were enqueued after their normal print hooks.
		wp_scripts()->do_items();
		wp_styles()->do_items();
	}

	private function print_manual_queue( string $type, array $handles ): void {
		$handles = array_values( array_unique( array_filter( $handles ) ) );
		if ( ! $handles ) {
			return;
		}
		$this->manual_print = true;
		if ( 'script' === $type ) {
			wp_scripts()->do_items( $handles );
		} else {
			wp_styles()->do_items( $handles );
		}
		$this->manual_print = false;
	}

	/** Return a normalized snapshot for the Enqueue Manager admin screen. */
	public static function get_manifest(): array {
		$manifest = array( 'scripts' => array(), 'styles' => array() );
		foreach ( array( 'scripts' => 'script', 'styles' => 'style' ) as $key => $type ) {
			$registry = 'script' === $type ? wp_scripts() : wp_styles();
			foreach ( (array) $registry->queue as $handle ) {
				if ( empty( $registry->registered[ $handle ] ) ) continue;
				$item = $registry->registered[ $handle ];
				$src = isset( $item->src ) ? (string) $item->src : '';
				if ( '' !== $src && ! preg_match( '#^(https?:)?//#i', $src ) ) {
					$src = 0 === strpos( $src, '/' ) ? home_url( $src ) : ( isset( $registry->base_url ) ? trailingslashit( $registry->base_url ) . $src : '' );
				}
				if ( ! AssetScope::is_managed_url( $src ) ) continue;
				$manifest[ $key ][] = array(
					'handle' => (string) $handle,
					'src' => $src,
					'dependencies' => isset( $item->deps ) ? AssetScope::filter_dependency_handles( array_values( (array) $item->deps ), $registry ) : array(),
				);
			}
		}
		return $manifest;
	}
}
