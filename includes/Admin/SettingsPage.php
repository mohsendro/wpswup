<?php
namespace WPSwup\Admin;

use WPSwup\Config\Defaults;
use WPSwup\Config\SettingsSchema;

defined( 'ABSPATH' ) || exit;

final class SettingsPage {
	private const OPTION = 'wpswup_settings';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'settings' ) );
	}

	public function menu(): void {
		add_options_page(
			__( 'WP Swup', 'wpswup' ),
			__( 'WP Swup', 'wpswup' ),
			'manage_options',
			'wpswup',
			array( $this, 'render' )
		);
	}

	public function settings(): void {
		register_setting(
			'wpswup_settings_group',
			self::OPTION,
			array(
				'type' => 'array',
				'default' => Defaults::get(),
				'show_in_rest' => false,
				'sanitize_callback' => array( $this, 'sanitize' ),
			)
		);

		add_settings_section( 'wpswup_general', __( 'General', 'wpswup' ), '__return_false', 'wpswup' );
		add_settings_field(
			'enabled',
			__( 'Enable Swup', 'wpswup' ),
			array( $this, 'enabled_field' ),
			'wpswup',
			'wpswup_general'
		);

		foreach ( SettingsSchema::core() as $key => $field ) {
			add_settings_field(
				'core_' . $key,
				esc_html( $field['label'] ),
				array( $this, 'core_field' ),
				'wpswup',
				'wpswup_general',
				array( 'key' => $key, 'field' => $field )
			);
		}

		add_settings_section(
			'wpswup_plugins',
			__( 'Official Swup plugins', 'wpswup' ),
			array( $this, 'plugins_description' ),
			'wpswup'
		);

		foreach ( SettingsSchema::plugins() as $key => $plugin ) {
			add_settings_field(
				'plugin_' . $key,
				esc_html( $plugin['label'] ),
				array( $this, 'plugin_field' ),
				'wpswup',
				'wpswup_plugins',
				array( 'key' => $key, 'plugin' => $plugin )
			);
		}
	}

	/**
	 * WordPress stores this complete nested array as one serialized option_value
	 * in one wp_options row: option_name = wpswup_settings.
	 */
	public function sanitize( $input ): array {
		$defaults = Defaults::get();
		$current  = get_option( self::OPTION, $defaults );
		$current  = is_array( $current ) ? $current : $defaults;
		$input    = is_array( $input ) ? $input : array();

		$output = array(
			'enabled' => ! empty( $input['enabled'] ),
			'swup' => array_replace( $defaults['swup'], isset( $current['swup'] ) && is_array( $current['swup'] ) ? $current['swup'] : array() ),
			'plugins' => $defaults['plugins'],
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
				$this->add_invalid_setting_error( 'core_' . $key, $field['label'] );
			}
		}

		$current_plugins = isset( $current['plugins'] ) && is_array( $current['plugins'] ) ? $current['plugins'] : array();
		$input_plugins   = isset( $input['plugins'] ) && is_array( $input['plugins'] ) ? $input['plugins'] : array();

		foreach ( SettingsSchema::plugins() as $key => $plugin ) {
			$old_plugin = isset( $current_plugins[ $key ] ) && is_array( $current_plugins[ $key ] ) ? $current_plugins[ $key ] : array();
			$old_options = isset( $old_plugin['options'] ) && is_array( $old_plugin['options'] ) ? $old_plugin['options'] : array();
			$plugin_input = isset( $input_plugins[ $key ] ) && is_array( $input_plugins[ $key ] ) ? $input_plugins[ $key ] : array();
			$options = array_replace( $defaults['plugins'][ $key ]['options'], $old_options );

			foreach ( $plugin['fields'] as $option_key => $field ) {
				if ( 'boolean' === $field['type'] ) {
					$options[ $option_key ] = ! empty( $plugin_input['options'][ $option_key ] );
					continue;
				}
				if ( ! isset( $plugin_input['options'] ) || ! is_array( $plugin_input['options'] ) || ! array_key_exists( $option_key, $plugin_input['options'] ) ) {
					continue;
				}
				$value = $this->sanitize_field_value( $plugin_input['options'][ $option_key ], $field );
				if ( null !== $value ) {
					$options[ $option_key ] = $value;
				} else {
					$this->add_invalid_setting_error( $key . '_' . $option_key, $field['label'] );
				}
			}

			$output['plugins'][ $key ] = array(
				'enabled' => ! empty( $plugin_input['enabled'] ),
				'options' => $options,
			);
		}

		return $output;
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
				return preg_match( '/^-?\\d+$/', $raw ) ? (int) $raw : (float) $raw;
			case 'list':
				if ( is_array( $value ) ) {
					$items = $value;
				} else {
					$value = sanitize_textarea_field( wp_unslash( (string) $value ) );
					$items = preg_split( '/\r\n|\r|\n/', $value );
				}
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

	private function add_invalid_setting_error( string $code, string $label ): void {
		add_settings_error(
			self::OPTION,
			'invalid_' . sanitize_key( $code ),
			sprintf(
				/* translators: %s: setting label */
				__( 'Invalid value for %s. The previous saved value has been kept.', 'wpswup' ),
				$label
			)
		);
	}

	private function get_settings(): array {
		$settings = get_option( self::OPTION, Defaults::get() );
		return is_array( $settings ) ? array_replace_recursive( Defaults::get(), $settings ) : Defaults::get();
	}

	public function enabled_field(): void {
		$settings = $this->get_settings();
		printf(
			'<label><input type="checkbox" name="%1$s[enabled]" value="1" %2$s> %3$s</label>',
			esc_attr( self::OPTION ),
			checked( ! empty( $settings['enabled'] ), true, false ),
			esc_html__( 'Enable page transitions on the frontend', 'wpswup' )
		);
	}

	public function core_field( array $args ): void {
		$settings = $this->get_settings();
		$key = $args['key'];
		$value = isset( $settings['swup'][ $key ] ) ? $settings['swup'][ $key ] : '';
		$this->render_control( self::OPTION . '[swup][' . $key . ']', $args['field'], $value );
	}

	public function plugin_field( array $args ): void {
		$settings = $this->get_settings();
		$key = $args['key'];
		$plugin = $args['plugin'];
		$value = isset( $settings['plugins'][ $key ] ) ? $settings['plugins'][ $key ] : Defaults::get()['plugins'][ $key ];
		?>
		<fieldset class="wpswup-plugin-settings">
			<p><?php echo esc_html( $plugin['description'] ); ?></p>
			<label>
				<input type="checkbox" name="<?php echo esc_attr( self::OPTION . '[plugins][' . $key . '][enabled]' ); ?>" value="1" <?php checked( ! empty( $value['enabled'] ) ); ?>>
				<strong><?php esc_html_e( 'Enable this plugin', 'wpswup' ); ?></strong>
			</label>
			<div class="wpswup-plugin-options">
				<?php foreach ( $plugin['fields'] as $option_key => $field ) :
					$option_value = isset( $value['options'][ $option_key ] ) ? $value['options'][ $option_key ] : '';
					?>
					<div class="wpswup-option-field">
						<label for="<?php echo esc_attr( 'wpswup-' . $key . '-' . $option_key ); ?>"><strong><?php echo esc_html( $field['label'] ); ?></strong></label>
						<?php $this->render_control( self::OPTION . '[plugins][' . $key . '][options][' . $option_key . ']', $field, $option_value, 'wpswup-' . $key . '-' . $option_key ); ?>
					</div>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<?php
	}

	private function render_control( string $name, array $field, $value, string $id = '' ): void {
		$id = $id ? $id : 'wpswup-' . sanitize_key( str_replace( array( '[', ']' ), '-', $name ) );
		$type = $field['type'];
		if ( 'boolean' === $type ) {
			printf(
				'<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s></label>',
				esc_attr( $id ),
				esc_attr( $name ),
				checked( (bool) $value, true, false )
			);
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
			printf( '<textarea class="regular-text" rows="3" id="%1$s" name="%2$s">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $list ) );
		} else {
			$input_type = 'number' === $type ? 'number' : 'text';
			$step = ( 'number' === $type ) ? ' step="any"' : '';
			printf( '<input class="regular-text" type="%1$s"%2$s id="%3$s" name="%4$s" value="%5$s">', esc_attr( $input_type ), $step, esc_attr( $id ), esc_attr( $name ), esc_attr( is_scalar( $value ) ? (string) $value : '' ) );
		}

		if ( ! empty( $field['description'] ) ) {
			echo '<p class="description">' . esc_html( $field['description'] ) . '</p>';
		}
	}

	public function plugins_description(): void {
		echo '<p>' . esc_html__( 'Enable only the features you need. Simple options use native controls; advanced structures use JSON. Callback-based options are available through the JavaScript initialization event.', 'wpswup' ) . '</p>';
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap wpswup-settings">
			<h1><?php esc_html_e( 'WP Swup', 'wpswup' ); ?></h1>
			<p><?php esc_html_e( 'Configure Swup v4 and its 13 official plugins. All frontend dependencies are bundled locally.', 'wpswup' ); ?></p>
			<?php settings_errors(); ?>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'wpswup_settings_group' );
				do_settings_sections( 'wpswup' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}
