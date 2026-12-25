<?php
namespace WPSwup\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Guided, human-assisted compatibility checks for frontend pages.
 */
final class CompatibilityAssistantPage {
	private const OPTION = 'wpswup_assistant_report';
	private const ACTION = 'wpswup_save_compatibility_report';

	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'save' ) );
	}

	public function assets( string $hook ): void {
		if ( 'settings_page_wpswup' !== $hook || ! isset( $_GET['view'] ) || 'assistant' !== sanitize_key( wp_unslash( $_GET['view'] ) ) ) {
			return;
		}
		$file = WPSWUP_PATH . 'assets/js/admin-assistant.js';
		if ( ! is_readable( $file ) ) {
			return;
		}
		wp_enqueue_script( 'wpswup-admin-assistant', WPSWUP_URL . 'assets/js/admin-assistant.js', array(), (string) filemtime( $file ), true );
		wp_localize_script( 'wpswup-admin-assistant', 'WPSwupAssistant', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( self::ACTION ),
			'homeUrl' => home_url( '/' ),
			'report' => $this->get_report(),
			'strings' => array(
				'scanning' => __( 'Discovering pages and reading their WordPress asset manifests…', 'wpswup' ),
				'scanDone' => __( '%1$d pages inspected. Review each page manually before marking it as compatible.', 'wpswup' ),
				'scanFailed' => __( 'Some pages could not be inspected. Check the URL and try again.', 'wpswup' ),
				'saving' => __( 'Saving your review…', 'wpswup' ),
				'saved' => __( 'Compatibility report saved.', 'wpswup' ),
				'saveFailed' => __( 'The report could not be saved. Please try again.', 'wpswup' ),
				'empty' => __( 'No pages discovered yet. Start a scan to build your page list.', 'wpswup' ),
				'open' => __( 'Open page and test it', 'wpswup' ),
				'pending' => __( 'Not checked', 'wpswup' ),
				'passed' => __( 'Looks good', 'wpswup' ),
				'issue' => __( 'Problem found', 'wpswup' ),
				'issueType' => __( 'What went wrong?', 'wpswup' ),
				'css' => __( 'Styles or layout', 'wpswup' ),
				'javascript' => __( 'Slider, menu, popup or button', 'wpswup' ),
				'navigation' => __( 'Page navigation', 'wpswup' ),
				'form' => __( 'Form or search', 'wpswup' ),
				'white' => __( 'Blank page or error', 'wpswup' ),
				'other' => __( 'Something else', 'wpswup' ),
				'note' => __( 'Describe what happened (optional)', 'wpswup' ),
				'assets' => __( 'Detected assets', 'wpswup' ),
				'styles' => __( 'Stylesheets', 'wpswup' ),
				'scripts' => __( 'Scripts', 'wpswup' ),
				'noAssets' => __( 'No WordPress asset manifest was found for this page.', 'wpswup' ),
				'remove' => __( 'Remove', 'wpswup' ),
			),
		) );
	}

	private function get_report(): array {
		$report = get_option( self::OPTION, array() );
		return is_array( $report ) && isset( $report['pages'] ) && is_array( $report['pages'] )
			? array( 'pages' => array_values( $report['pages'] ), 'updated' => isset( $report['updated'] ) ? (string) $report['updated'] : '' )
			: array( 'pages' => array(), 'updated' => '' );
	}

	public function save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'wpswup' ) ), 403 );
		}
		check_ajax_referer( self::ACTION, 'nonce' );
		$raw = isset( $_POST['report'] ) ? wp_unslash( $_POST['report'] ) : '';
		$input = json_decode( (string) $raw, true );
		if ( ! is_array( $input ) || empty( $input['pages'] ) || ! is_array( $input['pages'] ) || count( $input['pages'] ) > 200 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid compatibility report.', 'wpswup' ) ), 400 );
		}

		$home = wp_parse_url( home_url( '/' ) );
		$pages = array();
		foreach ( $input['pages'] as $page ) {
			if ( ! is_array( $page ) || empty( $page['url'] ) ) {
				continue;
			}
			$url = esc_url_raw( (string) $page['url'], array( 'http', 'https' ) );
			$parsed = wp_parse_url( $url );
			if ( ! $url || ! is_array( $parsed ) || empty( $parsed['host'] ) || strtolower( $parsed['host'] ) !== strtolower( $home['host'] ) ) {
				continue;
			}
			$status = isset( $page['status'] ) ? sanitize_key( $page['status'] ) : 'pending';
			if ( ! in_array( $status, array( 'pending', 'passed', 'issue' ), true ) ) {
				$status = 'pending';
			}
			$issue = isset( $page['issue'] ) ? sanitize_key( $page['issue'] ) : '';
			if ( ! in_array( $issue, array( '', 'css', 'javascript', 'navigation', 'form', 'white', 'other' ), true ) ) {
				$issue = '';
			}
			$pages[] = array(
				'url' => $url,
				'title' => isset( $page['title'] ) ? sanitize_text_field( $page['title'] ) : '',
				'status' => $status,
				'issue' => $issue,
				'note' => isset( $page['note'] ) ? sanitize_textarea_field( $page['note'] ) : '',
				'styles' => $this->sanitize_assets( isset( $page['styles'] ) ? $page['styles'] : array() ),
				'scripts' => $this->sanitize_assets( isset( $page['scripts'] ) ? $page['scripts'] : array() ),
				'checkedAt' => isset( $page['checkedAt'] ) ? sanitize_text_field( $page['checkedAt'] ) : '',
			);
		}
		if ( ! $pages ) {
			wp_send_json_error( array( 'message' => __( 'No valid same-site pages were included.', 'wpswup' ) ), 400 );
		}
		$report = array( 'pages' => $pages, 'updated' => current_time( 'mysql' ) );
		update_option( self::OPTION, $report, false );
		wp_send_json_success( array( 'report' => $report ) );
	}

	private function sanitize_assets( $assets ): array {
		if ( ! is_array( $assets ) ) {
			return array();
		}
		$clean = array();
		foreach ( array_slice( $assets, 0, 100 ) as $asset ) {
			if ( ! is_array( $asset ) ) {
				continue;
			}
			$src = isset( $asset['src'] ) ? esc_url_raw( (string) $asset['src'], array( 'http', 'https' ) ) : '';
			$handle = isset( $asset['handle'] ) ? sanitize_text_field( $asset['handle'] ) : '';
			if ( $src || $handle ) {
				$clean[] = array( 'handle' => $handle, 'src' => $src );
			}
		}
		return $clean;
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap wpswup-assistant">
			<p><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'options-general.php?page=wpswup' ) ); ?>">&larr; <?php esc_html_e( 'Back to WP Swup settings', 'wpswup' ); ?></a></p>
			<h2><?php esc_html_e( 'Compatibility Assistant', 'wpswup' ); ?></h2>
			<p><?php esc_html_e( 'Build a list of your site pages, inspect the assets detected on each page, then open and test the pages yourself. The assistant records your findings and suggests next steps; it does not change theme or plugin code.', 'wpswup' ); ?></p>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'Automatic inspection can discover same-site links and WordPress-enqueued CSS/JavaScript files. Visual appearance, sliders, menus, forms and other interactive behavior must still be checked in the browser by you.', 'wpswup' ); ?></p></div>
			<div class="wpswup-assistant-panel">
				<h3><?php esc_html_e( '1. Discover pages', 'wpswup' ); ?></h3>
				<label for="wpswup-assistant-seeds"><strong><?php esc_html_e( 'Starting page addresses (one per line)', 'wpswup' ); ?></strong></label>
				<textarea id="wpswup-assistant-seeds" class="large-text code" rows="4"><?php echo esc_textarea( home_url( '/' ) ); ?></textarea>
				<p class="description"><?php esc_html_e( 'The assistant follows same-site links up to two levels deep and inspects up to 100 pages. Add important pages here if they are not linked from your homepage.', 'wpswup' ); ?></p>
				<p><button type="button" class="button button-primary" id="wpswup-assistant-scan"><?php esc_html_e( 'Discover and inspect pages', 'wpswup' ); ?></button> <span id="wpswup-assistant-status" role="status" aria-live="polite"></span></p>
			</div>
			<div class="wpswup-assistant-panel">
				<h3><?php esc_html_e( '2. Test every page', 'wpswup' ); ?></h3>
				<p><?php esc_html_e( 'Open each page, test it after navigating to it with WP Swup, and compare the result with a normal page refresh. Mark the result and describe any problem you find.', 'wpswup' ); ?></p>
				<div id="wpswup-assistant-summary" class="wpswup-assistant-summary"></div>
				<div id="wpswup-assistant-pages" class="wpswup-assistant-pages"><p><?php esc_html_e( 'No pages discovered yet. Start a scan to build your page list.', 'wpswup' ); ?></p></div>
				<p><button type="button" class="button button-primary" id="wpswup-assistant-save"><?php esc_html_e( 'Save compatibility report', 'wpswup' ); ?></button> <span id="wpswup-assistant-save-status" role="status" aria-live="polite"></span></p>
			</div>
			<div class="wpswup-assistant-panel">
				<h3><?php esc_html_e( '3. Follow the suggested fix', 'wpswup' ); ?></h3>
				<div id="wpswup-assistant-guidance"><p><?php esc_html_e( 'When you mark a page as having a problem, guidance for that problem will appear here.', 'wpswup' ); ?></p></div>
				<p><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'options-general.php?page=wpswup&view=assets' ) ); ?>"><?php esc_html_e( 'Open Asset Manager', 'wpswup' ); ?></a></p>
			</div>
			<p class="description"><?php esc_html_e( 'This report is stored in a separate WP Swup setting and is not added to your public pages. Scanning is read-only; asset policies are never changed automatically.', 'wpswup' ); ?></p>
		</div>
		<?php
	}
}
