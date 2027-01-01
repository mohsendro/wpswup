<?php
namespace WPSwup\Admin;

use WPSwup\Config\Defaults;
use WPSwup\Config\SettingsSchema;

defined( 'ABSPATH' ) || exit;

final class SettingsPage {
	private const CORE_OPTION = 'wpswup_core_settings';
	private const PLUGIN_PREFIX = 'wpswup_plugin_';
	private const LEGACY_OPTION = 'wpswup_settings';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_menu', array( $this, 'hide_documentation_menu' ), 99 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
		add_action( 'admin_init', array( $this, 'settings' ) );
	}

	public function admin_assets( string $hook ): void {
		if ( ! in_array( $hook, array( 'settings_page_wpswup', 'settings_page_wpswup-documentation' ), true ) ) {
			return;
		}
		$style = WPSWUP_PATH . 'assets/css/admin.css';
		if ( is_readable( $style ) ) {
			wp_enqueue_style( 'wpswup-admin', WPSWUP_URL . 'assets/css/admin.css', array(), (string) filemtime( $style ) );
			if ( 'settings_page_wpswup-documentation' === $hook ) {
				$script = WPSWUP_PATH . 'assets/js/admin-docs.js';
				if ( is_readable( $script ) ) {
					wp_enqueue_script( 'wpswup-admin-docs', WPSWUP_URL . 'assets/js/admin-docs.js', array(), (string) filemtime( $script ), true );
				}
			}
		}
	}

	public function menu(): void {
		add_options_page( __( 'WP Swup', 'wpswup' ), __( 'WP Swup', 'wpswup' ), 'manage_options', 'wpswup', array( $this, 'render' ) );
		add_submenu_page( 'options-general.php', __( 'WP Swup Documentation', 'wpswup' ), __( 'Documentation', 'wpswup' ), 'manage_options', 'wpswup-documentation', array( $this, 'render_documentation' ) );
	}

	public function hide_documentation_menu(): void {
		remove_submenu_page( 'options-general.php', 'wpswup-documentation' );
	}

	private function plugin_option( string $key ): string {
		return self::PLUGIN_PREFIX . sanitize_key( $key ) . '_settings';
	}

	public function settings(): void {
		$this->migrate_legacy_settings();

		register_setting( 'wpswup_core_group', self::CORE_OPTION, array(
			'type' => 'array',
			'default' => array( 'enabled' => true, 'swup' => Defaults::get()['swup'] ),
			'show_in_rest' => false,
			'sanitize_callback' => array( $this, 'sanitize_core' ),
		) );

		$core_page = 'wpswup_core';
		add_settings_section( 'wpswup_core_section', __( 'Swup core settings', 'wpswup' ), array( $this, 'core_section_description' ), $core_page );
		add_settings_field( 'core_enabled', __( 'Enable Swup', 'wpswup' ), array( $this, 'enabled_field' ), $core_page, 'wpswup_core_section' );
		foreach ( SettingsSchema::core() as $key => $field ) {
			add_settings_field( 'core_' . $key, esc_html( $field['label'] ), array( $this, 'core_field' ), $core_page, 'wpswup_core_section', array( 'key' => $key, 'field' => $field ) );
		}

		foreach ( SettingsSchema::plugins() as $key => $plugin ) {
			$option = $this->plugin_option( $key );
			$group = 'wpswup_plugin_group_' . $key;
			$page = 'wpswup_plugin_' . $key;
			register_setting( $group, $option, array(
				'type' => 'array',
				'default' => Defaults::get()['plugins'][ $key ],
				'show_in_rest' => false,
				'sanitize_callback' => function ( $input ) use ( $key ) { return $this->sanitize_plugin( $key, $input ); },
			) );
			$section_id = 'wpswup_plugin_section_' . $key;
			add_settings_section( $section_id, esc_html( $plugin['label'] ) . ' ' . __( 'settings', 'wpswup' ), array( $this, 'plugin_section_description' ), $page, array( 'key' => $key, 'plugin' => $plugin ) );
			add_settings_field( 'plugin_' . $key . '_enabled', __( 'Enable plugin', 'wpswup' ), array( $this, 'plugin_enabled_field' ), $page, $section_id, array( 'key' => $key ) );
			foreach ( $plugin['fields'] as $option_key => $field ) {
				add_settings_field( 'plugin_' . $key . '_' . $option_key, esc_html( $field['label'] ), array( $this, 'plugin_option_field' ), $page, $section_id, array( 'key' => $key, 'option_key' => $option_key, 'field' => $field ) );
			}
		}
	}

	/**
	 * Move the previous combined option into the new 14-option structure once.
	 * Existing new-format values always win, so this migration is safe to retry.
	 */
	private function migrate_legacy_settings(): void {
		$legacy = get_option( self::LEGACY_OPTION, null );
		$core_option = self::CORE_OPTION;

		if ( is_array( $legacy ) ) {
			if ( null === get_option( $core_option, null ) ) {
				update_option( $core_option, array(
					'enabled' => isset( $legacy['enabled'] ) ? (bool) $legacy['enabled'] : true,
					'swup' => isset( $legacy['swup'] ) && is_array( $legacy['swup'] ) ? $legacy['swup'] : Defaults::get()['swup'],
				) );
			}

			foreach ( Defaults::get()['plugins'] as $key => $default ) {
				$option = $this->plugin_option( $key );
				if ( null !== get_option( $option, null ) ) {
					continue;
				}
				$stored = isset( $legacy['plugins'][ $key ] ) && is_array( $legacy['plugins'][ $key ] ) ? $legacy['plugins'][ $key ] : $default;
				update_option( $option, array(
					'enabled' => isset( $stored['enabled'] ) ? (bool) $stored['enabled'] : (bool) $default['enabled'],
					'options' => isset( $stored['options'] ) && is_array( $stored['options'] ) ? array_replace( $default['options'], $stored['options'] ) : $default['options'],
				) );
			}
			delete_option( self::LEGACY_OPTION );
		}

		// Ensure a fresh install has all 14 option rows before any settings are changed.
		if ( null === get_option( $core_option, null ) ) {
			update_option( $core_option, array( 'enabled' => true, 'swup' => Defaults::get()['swup'] ) );
		}
		foreach ( Defaults::get()['plugins'] as $key => $default ) {
			if ( null === get_option( $this->plugin_option( $key ), null ) ) {
				update_option( $this->plugin_option( $key ), $default );
			}
		}
	}

	public function sanitize_core( $input ): array {
		$defaults = array( 'enabled' => true, 'swup' => Defaults::get()['swup'] );
		$current = get_option( self::CORE_OPTION, $defaults );
		$current = is_array( $current ) ? $current : $defaults;
		$input = is_array( $input ) ? $input : array();
		$output = array(
			'enabled' => ! empty( $input['enabled'] ),
			'swup' => array_replace( $defaults['swup'], isset( $current['swup'] ) && is_array( $current['swup'] ) ? $current['swup'] : array() ),
		);

		foreach ( SettingsSchema::core() as $key => $field ) {
			if ( 'boolean' === $field['type'] ) {
				$output['swup'][ $key ] = ! empty( $input['swup'][ $key ] );
				continue;
			}
			if ( ! isset( $input['swup'] ) || ! is_array( $input['swup'] ) || ! array_key_exists( $key, $input['swup'] ) ) {
				continue;
			}
			$value = $this->sanitize_field_value( $input['swup'][ $key ], $field );
			if ( null !== $value ) {
				$output['swup'][ $key ] = $value;
			} else {
				$this->add_invalid_setting_error( self::CORE_OPTION, 'core_' . $key, $field['label'] );
			}
		}
		return $output;
	}

	public function sanitize_plugin( string $key, $input ): array {
		$plugins = SettingsSchema::plugins();
		if ( ! isset( $plugins[ $key ] ) ) {
			return array();
		}
		$default = Defaults::get()['plugins'][ $key ];
		$option = $this->plugin_option( $key );
		$current = get_option( $option, $default );
		$current = is_array( $current ) ? $current : $default;
		$input = is_array( $input ) ? $input : array();
		$options = array_replace( $default['options'], isset( $current['options'] ) && is_array( $current['options'] ) ? $current['options'] : array() );
		$input_options = isset( $input['options'] ) && is_array( $input['options'] ) ? $input['options'] : array();

		foreach ( $plugins[ $key ]['fields'] as $option_key => $field ) {
			if ( 'boolean' === $field['type'] ) {
				$options[ $option_key ] = ! empty( $input_options[ $option_key ] );
				continue;
			}
			if ( ! array_key_exists( $option_key, $input_options ) ) {
				continue;
			}
			$value = $this->sanitize_field_value( $input_options[ $option_key ], $field );
			if ( null !== $value ) {
				$options[ $option_key ] = $value;
			} else {
				$this->add_invalid_setting_error( $option, $key . '_' . $option_key, $field['label'] );
			}
		}

		return array( 'enabled' => ! empty( $input['enabled'] ), 'options' => $options );
	}

	private function sanitize_field_value( $value, array $field ) {
		switch ( $field['type'] ) {
			case 'boolean':
				return ! empty( $value );
			case 'text':
				return sanitize_text_field( wp_unslash( (string) $value ) );
			case 'number':
				if ( '' === (string) $value || ! is_numeric( $value ) ) {
					return null;
				}
				$raw = trim( (string) $value );
				return preg_match( '/^-?\d+$/', $raw ) ? (int) $raw : (float) $raw;
			case 'list':
				$items = is_array( $value ) ? $value : preg_split( '/\r\n|\r|\n/', sanitize_textarea_field( wp_unslash( (string) $value ) ) );
				$items = array_map( 'sanitize_text_field', $items );
				return array_values( array_filter( $items, static function ( $item ) { return '' !== trim( $item ); } ) );
			case 'select':
				$value = sanitize_text_field( wp_unslash( (string) $value ) );
				return isset( $field['choices'][ $value ] ) ? $value : null;
			case 'json':
				if ( is_array( $value ) ) {
					return $value;
				}
				$raw = trim( wp_unslash( (string) $value ) );
				if ( '' === $raw ) {
					return null;
				}
				$decoded = json_decode( $raw );
				if ( JSON_ERROR_NONE !== json_last_error() || null === $decoded ) {
					return null;
				}
				if ( is_object( $decoded ) ) {
					return json_decode( $raw, true );
				}
				return is_array( $decoded ) || is_bool( $decoded ) || is_numeric( $decoded ) ? $decoded : null;
		}
		return null;
	}

	private function add_invalid_setting_error( string $option, string $code, string $label ): void {
		add_settings_error( $option, 'invalid_' . sanitize_key( $code ), sprintf(
			/* translators: %s: setting label */
			__( 'Invalid value for %s. The previous saved value has been kept.', 'wpswup' ),
			$label
		) );
	}

	private function get_core_settings(): array {
		$defaults = array( 'enabled' => true, 'swup' => Defaults::get()['swup'] );
		$saved = get_option( self::CORE_OPTION, $defaults );
		return is_array( $saved ) ? array_replace_recursive( $defaults, $saved ) : $defaults;
	}

	private function get_plugin_settings( string $key ): array {
		$default = Defaults::get()['plugins'][ $key ];
		$saved = get_option( $this->plugin_option( $key ), $default );
		return is_array( $saved ) ? array_replace_recursive( $default, $saved ) : $default;
	}

	public function core_section_description(): void {
		echo '<p>' . esc_html__( 'Configure the Swup core behavior and navigation options. These settings control the main page-transition engine.', 'wpswup' ) . '</p>';
	}

	public function enabled_field(): void {
		$settings = $this->get_core_settings();
		printf( '<label><input type="checkbox" name="%1$s[enabled]" value="1" %2$s> %3$s</label>',
			esc_attr( self::CORE_OPTION ), checked( ! empty( $settings['enabled'] ), true, false ),
			esc_html__( 'Enable page transitions on the frontend', 'wpswup' )
		);
	}

	public function core_field( array $args ): void {
		$settings = $this->get_core_settings();
		$key = $args['key'];
		$value = isset( $settings['swup'][ $key ] ) ? $settings['swup'][ $key ] : '';
		$this->render_control( self::CORE_OPTION . '[swup][' . $key . ']', $args['field'], $value );
	}

	public function plugin_section_description( array $args ): void {
		if ( ! empty( $args['plugin']['description'] ) ) {
			echo '<p>' . esc_html( $args['plugin']['description'] ) . '</p>';
		}
	}

	public function plugin_enabled_field( array $args ): void {
		$key = $args['key'];
		$option = $this->plugin_option( $key );
		$value = $this->get_plugin_settings( $key );
		printf(
			'<label><input type="checkbox" id="%1$s" name="%2$s[enabled]" value="1" %3$s> %4$s</label>',
			esc_attr( 'wpswup-' . $key . '-enabled' ),
			esc_attr( $option ),
			checked( ! empty( $value['enabled'] ), true, false ),
			esc_html__( 'Enable this Swup plugin', 'wpswup' )
		);
	}

	public function plugin_option_field( array $args ): void {
		$key = $args['key'];
		$option_key = $args['option_key'];
		$field = $args['field'];
		$value = $this->get_plugin_settings( $key );
		$option = $this->plugin_option( $key );
		$option_value = isset( $value['options'][ $option_key ] ) ? $value['options'][ $option_key ] : '';
		$this->render_control( $option . '[options][' . $option_key . ']', $field, $option_value, 'wpswup-' . $key . '-' . $option_key );
	}


	private function render_control( string $name, array $field, $value, string $id = '' ): void {
		$id = $id ? $id : 'wpswup-' . sanitize_key( str_replace( array( '[', ']' ), '-', $name ) );
		$type = $field['type'];
		if ( 'boolean' === $type ) {
			printf( '<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s></label>', esc_attr( $id ), esc_attr( $name ), checked( (bool) $value, true, false ) );
		} elseif ( 'select' === $type ) {
			printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
			foreach ( $field['choices'] as $choice => $label ) {
				printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $choice ), selected( $value, $choice, false ), esc_html( $label ) );
			}
			echo '</select>';
		} elseif ( 'json' === $type ) {
			$json = wp_json_encode( $value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			printf( '<textarea class="large-text code" rows="5" id="%1$s" name="%2$s">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( false === $json ? '' : $json ) );
		} elseif ( 'list' === $type ) {
			$list = is_array( $value ) ? implode( "\n", $value ) : (string) $value;
			printf( '<textarea class="large-text" rows="3" id="%1$s" name="%2$s">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $list ) );
		} else {
			$input_type = 'number' === $type ? 'number' : 'text';
			$step = 'number' === $type ? ' step="any"' : '';
			printf( '<input class="regular-text" type="%1$s"%2$s id="%3$s" name="%4$s" value="%5$s">', esc_attr( $input_type ), $step, esc_attr( $id ), esc_attr( $name ), esc_attr( is_scalar( $value ) ? (string) $value : '' ) );
		}
		if ( ! empty( $field['description'] ) ) {
			echo '<p class="description">' . esc_html( $field['description'] ) . '</p>';
		}
	}

	public function plugins_description(): void {
		echo '<p>' . esc_html__( 'Enable only the features you need. Advanced structures use JSON. Callback-based options are available through the JavaScript initialization event.', 'wpswup' ) . '</p>';
	}

	public function render_documentation(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		( new DocumentationPage() )->render();
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( isset( $_GET['view'] ) && 'enqueue' === sanitize_key( wp_unslash( $_GET['view'] ) ) ) {
			( new EnqueueManagerPage() )->render();
			return;
		}
		if ( isset( $_GET['view'] ) && 'assets' === sanitize_key( wp_unslash( $_GET['view'] ) ) ) {
			( new AssetManagerPage() )->render();
			return;
		}
		if ( isset( $_GET['view'] ) && 'assistant' === sanitize_key( wp_unslash( $_GET['view'] ) ) ) {
			( new CompatibilityAssistantPage() )->render();
			return;
		}
		$plugins = SettingsSchema::plugins();
		$tabs = array( 'core' => __( 'Core', 'wpswup' ) );
		$tab_plugins = array();
		foreach ( $plugins as $key => $plugin ) {
			$tab_id = sanitize_key( $key );
			$tabs[ $tab_id ] = $plugin['label'];
			$tab_plugins[ $tab_id ] = $key;
		}
		$active = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'core';
		if ( ! isset( $tabs[ $active ] ) ) {
			$active = 'core';
		}
		$plugin_key = 'core' === $active ? '' : $tab_plugins[ $active ];
		$page = 'core' === $active ? 'wpswup_core' : 'wpswup_plugin_' . $plugin_key;
		$group = 'core' === $active ? 'wpswup_core_group' : 'wpswup_plugin_group_' . $plugin_key;
		$option = 'core' === $active ? self::CORE_OPTION : $this->plugin_option( $plugin_key );
		?>
		<div class="wrap wpswup-settings">
			<h1><?php esc_html_e( 'WP Swup', 'wpswup' ); ?></h1>
			<p><?php esc_html_e( 'Configure Swup v4, its 13 official plugins and analytics integrations. All frontend dependencies are bundled locally.', 'wpswup' ); ?></p>
			<p class="wpswup-settings-actions">
				<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'options-general.php?page=wpswup&view=enqueue' ) ); ?>"><?php esc_html_e( 'Enqueue Manager', 'wpswup' ); ?></a>
				<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'options-general.php?page=wpswup&view=assets' ) ); ?>"><?php esc_html_e( 'Manage frontend assets', 'wpswup' ); ?></a>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'options-general.php?page=wpswup&view=assistant' ) ); ?>"><?php esc_html_e( 'Compatibility Assistant', 'wpswup' ); ?></a>
				<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'options-general.php?page=wpswup-documentation' ) ); ?>"><?php esc_html_e( 'Documentation', 'wpswup' ); ?></a>
			</p>
			<h2 class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'WP Swup settings tabs', 'wpswup' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
					<a class="nav-tab <?php echo $active === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'page' => 'wpswup', 'tab' => $tab ), admin_url( 'options-general.php' ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</h2>
			<?php settings_errors( $option ); ?>
			<form action="options.php" method="post">
				<?php
				settings_fields( $group );
				do_settings_sections( $page );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}
