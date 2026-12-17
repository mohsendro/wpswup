<?php
namespace WPSwup\Admin;

use WPSwup\Config\Defaults;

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
			array( 'sanitize_callback' => array( $this, 'sanitize' ) )
		);

		add_settings_section(
			'wpswup_general',
			__( 'General', 'wpswup' ),
			'__return_false',
			'wpswup'
		);

		add_settings_field(
			'enabled',
			__( 'Enable Swup', 'wpswup' ),
			array( $this, 'checkbox' ),
			'wpswup',
			'wpswup_general',
			array( 'key' => 'enabled', 'label' => __( 'Enable page transitions on the frontend', 'wpswup' ) )
		);

		add_settings_field(
			'swup_options',
			__( 'Core options (JSON)', 'wpswup' ),
			array( $this, 'json_field' ),
			'wpswup',
			'wpswup_general',
			array( 'key' => 'swup', 'description' => __( 'Swup v4 options. Leave as an object; see the official Swup options reference.', 'wpswup' ) )
		);

		add_settings_section(
			'wpswup_plugins',
			__( 'Official Swup plugins', 'wpswup' ),
			array( $this, 'plugins_description' ),
			'wpswup'
		);

		foreach ( $this->plugin_labels() as $key => $label ) {
			add_settings_field(
				'plugin_' . $key,
				esc_html( $label ),
				array( $this, 'plugin_fields' ),
				'wpswup',
				'wpswup_plugins',
				array( 'key' => $key )
			);
		}
	}

	public function sanitize( $input ): array {
		$defaults = Defaults::get();
		$input    = is_array( $input ) ? $input : array();
		$output   = $defaults;
		$output['enabled'] = ! empty( $input['enabled'] );

		if ( isset( $input['swup'] ) ) {
			$decoded = $this->decode_json_field( $input['swup'] );
			if ( is_array( $decoded ) ) {
				$output['swup'] = array_replace( $defaults['swup'], $decoded );
			} else {
				add_settings_error( self::OPTION, 'invalid_swup_json', __( 'Swup options must be a valid JSON object.', 'wpswup' ) );
			}
		}

		foreach ( $defaults['plugins'] as $key => $default ) {
			$plugin_input = isset( $input['plugins'][ $key ] ) && is_array( $input['plugins'][ $key ] ) ? $input['plugins'][ $key ] : array();
			$output['plugins'][ $key ]['enabled'] = ! empty( $plugin_input['enabled'] );
			if ( isset( $plugin_input['options'] ) ) {
				$decoded = $this->decode_json_field( $plugin_input['options'] );
				if ( is_array( $decoded ) ) {
					$output['plugins'][ $key ]['options'] = $decoded;
				} else {
					add_settings_error(
						self::OPTION,
						'invalid_' . $key . '_json',
						sprintf( /* translators: %s: plugin name */ __( 'Options for %s must be a valid JSON object.', 'wpswup' ), $this->plugin_labels()[ $key ] )
					);
				}
			}
		}
		return $output;
	}

	private function decode_json_field( $value ) {
		if ( is_array( $value ) ) {
			return $value;
		}
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return array();
		}
		$decoded = json_decode( wp_unslash( $value ), true );
		return JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ? $decoded : null;
	}

	public function checkbox( array $args ): void {
		$value = get_option( self::OPTION, Defaults::get() );
		$checked = ! empty( $value[ $args['key'] ] );
		printf(
			'<label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s> %4$s</label>',
			esc_attr( self::OPTION ),
			esc_attr( $args['key'] ),
			checked( $checked, true, false ),
			esc_html( $args['label'] )
		);
	}

	public function json_field( array $args ): void {
		$settings = get_option( self::OPTION, Defaults::get() );
		$value    = isset( $settings[ $args['key'] ] ) ? $settings[ $args['key'] ] : array();
		printf(
			'<textarea class="large-text code" rows="9" name="%1$s[%2$s]">%3$s</textarea><p class="description">%4$s</p>',
			esc_attr( self::OPTION ),
			esc_attr( $args['key'] ),
			esc_textarea( wp_json_encode( $value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ),
			esc_html( $args['description'] )
		);
	}

	public function plugin_fields( array $args ): void {
		$settings = get_option( self::OPTION, Defaults::get() );
		$key      = $args['key'];
		$value    = isset( $settings['plugins'][ $key ] ) ? $settings['plugins'][ $key ] : Defaults::get()['plugins'][ $key ];
		?>
		<fieldset>
			<label>
				<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[plugins][<?php echo esc_attr( $key ); ?>][enabled]" value="1" <?php checked( ! empty( $value['enabled'] ) ); ?>>
				<?php esc_html_e( 'Enable this plugin', 'wpswup' ); ?>
			</label>
			<p><textarea class="large-text code" rows="5" name="<?php echo esc_attr( self::OPTION ); ?>[plugins][<?php echo esc_attr( $key ); ?>][options]"><?php echo esc_textarea( wp_json_encode( $value['options'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); ?></textarea></p>
			<p class="description"><?php esc_html_e( 'Plugin-specific options as a JSON object. Leave {} to use the plugin defaults.', 'wpswup' ); ?></p>
		</fieldset>
		<?php
	}

	public function plugins_description(): void {
		echo '<p>' . esc_html__( 'Each plugin is bundled locally. Enable only the features you need and optionally provide its official options as JSON.', 'wpswup' ) . '</p>';
	}

	private function plugin_labels(): array {
		return array(
			'a11y' => __( 'Accessibility', 'wpswup' ),
			'bodyClass' => __( 'Body Class', 'wpswup' ),
			'debug' => __( 'Debug', 'wpswup' ),
			'forms' => __( 'Forms', 'wpswup' ),
			'fragment' => __( 'Fragment', 'wpswup' ),
			'head' => __( 'Head', 'wpswup' ),
			'js' => __( 'JavaScript animations', 'wpswup' ),
			'parallel' => __( 'Parallel', 'wpswup' ),
			'preload' => __( 'Preload', 'wpswup' ),
			'progress' => __( 'Progress Bar', 'wpswup' ),
			'routeName' => __( 'Route Name', 'wpswup' ),
			'scripts' => __( 'Scripts', 'wpswup' ),
			'scroll' => __( 'Scroll', 'wpswup' ),
		);
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'WP Swup', 'wpswup' ); ?></h1>
			<p><?php esc_html_e( 'Configure Swup v4 and its official plugins. The frontend bundle is served from this plugin; no CDN is used.', 'wpswup' ); ?></p>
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
