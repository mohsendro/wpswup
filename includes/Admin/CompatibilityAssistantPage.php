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
		add_action( 'load-settings_page_wpswup', array( $this, 'screen_options' ) );
		add_filter( 'set-screen-option', array( $this, 'save_screen_option' ), 10, 3 );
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
			'assetRoots' => array_values( array_filter( array( content_url( 'plugins/' ), content_url( 'mu-plugins/' ), get_stylesheet_directory_uri(), get_template_directory_uri() ) ) ),
			'structureUrls' => $this->get_structure_urls(),
			'report' => $this->get_report(),
			'perPage' => WPListTable::per_page( 'wpswup_assistant_per_page', 20 ),
			'strings' => array(
				'scanning' => __( 'Checking the WordPress template structure…', 'wpswup' ),
				'scanDone' => __( '%1$d pages inspected. Review each page manually before marking it as compatible.', 'wpswup' ),
				'scanFailed' => __( 'Some pages could not be inspected. Check the URL and try again.', 'wpswup' ),
				'saving' => __( 'Saving your review…', 'wpswup' ),
				'saved' => __( 'Compatibility report saved.', 'wpswup' ),
				'saveFailed' => __( 'The report could not be saved. Please try again.', 'wpswup' ),
				'empty' => __( 'No structure URLs are available yet. Add a manual URL or check your public content types.', 'wpswup' ),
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
				'result' => __( 'Result', 'wpswup' ),
				'total' => __( 'Total pages', 'wpswup' ),
				'failedCount' => __( '%d page(s) could not be inspected.', 'wpswup' ),
				'failedPages' => __( 'Pages that could not be inspected', 'wpswup' ),
				'failedReason' => __( 'Check that this address is public and accessible to logged-in administrators.', 'wpswup' ),
				'noItems' => __( 'No items found.', 'wpswup' ),
				'previousPage' => __( 'Previous page', 'wpswup' ),
				'nextPage' => __( 'Next page', 'wpswup' ),
				'item' => __( 'item', 'wpswup' ),
				'items' => __( 'items', 'wpswup' ),
				'guidanceSelect' => __( 'Select a problem type on a page marked as having a problem to see suggested next steps.', 'wpswup' ),
				'guideCssTitle' => __( 'Check the stylesheets used on this page.', 'wpswup' ),
				'guideCssText' => __( 'If the page looks correct after a full refresh but not after an internal visit, inspect the page-specific and shared stylesheets in Asset Manager. Shared layout styles are usually persistent; styles used only on this page should normally remain page-specific.', 'wpswup' ),
				'guideJsTitle' => __( 'Check the scripts responsible for the interactive component.', 'wpswup' ),
				'guideJsText' => __( 'Find the script related to the slider, menu, popup or button in Asset Manager. Do not set every script to Reload. Vendor libraries are usually loaded once; page widgets need a supported reinitialization lifecycle.', 'wpswup' ),
				'guideNavigationTitle' => __( 'Check the Swup content containers and navigation exclusions.', 'wpswup' ),
				'guideNavigationText' => __( 'Check that the configured content container exists on both the source and destination pages. Normal links should use href. A non-link button needs a configured Custom navigation trigger and a same-site destination.', 'wpswup' ),
				'guideFormTitle' => __( 'Check the form behavior and whether it should submit normally.', 'wpswup' ),
				'guideFormText' => __( 'Check whether the form uses GET or POST. Search forms that only navigate to results can often use GET. Payments, uploads and forms that change data should normally keep native submission unless explicitly supported.', 'wpswup' ),
				'guideWhiteTitle' => __( 'Compare a Swup visit with a normal browser refresh.', 'wpswup' ),
				'guideWhiteText' => __( 'Open the same URL directly in a new tab and refresh it. If the direct page works but a Swup visit fails, record the source URL and destination URL and check the browser console for a JavaScript error.', 'wpswup' ),
				'guideOtherTitle' => __( 'Record the steps and provide the report to the site developer.', 'wpswup' ),
				'guideOtherText' => __( 'Do not change several asset policies at once. Keep the page URL, steps to reproduce, screenshot and browser console error together for the developer.', 'wpswup' ),
				'guideFooter' => __( 'The assistant only recommends changes. Review and apply asset policies yourself in Asset Manager; if the fix requires code changes, send this report to your developer.', 'wpswup' ),
				'guideAssets' => __( 'Detected assets', 'wpswup' ),
			),
		) );
	}

	public function screen_options(): void {
		if ( ! isset( $_GET['view'] ) || 'assistant' !== sanitize_key( wp_unslash( $_GET['view'] ) ) ) {
			return;
		}
		add_screen_option(
			'per_page',
			array(
				'label'   => __( 'Template routes per page', 'wpswup' ),
				'default' => 20,
				'option'  => 'wpswup_assistant_per_page',
			)
		);
	}

	public function save_screen_option( $status, $option, $value ) {
		return 'wpswup_assistant_per_page' === $option ? max( 1, absint( $value ) ) : $status;
	}

	private function get_report(): array {
		$report = get_option( self::OPTION, array() );
		return is_array( $report ) && isset( $report['pages'] ) && is_array( $report['pages'] )
			? array( 'pages' => array_map( function ( $page ) {
				if ( ! is_array( $page ) ) return array();
				$page['styles'] = $this->sanitize_assets( isset( $page['styles'] ) ? $page['styles'] : array() );
				$page['scripts'] = $this->sanitize_assets( isset( $page['scripts'] ) ? $page['scripts'] : array() );
				return $page;
			}, array_values( $report['pages'] ) ), 'updated' => isset( $report['updated'] ) ? (string) $report['updated'] : '' )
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
			$url = esc_url_raw( substr( (string) $page['url'], 0, 2048 ), array( 'http', 'https' ) );
			$parsed = wp_parse_url( $url );
			$same_origin = is_array( $parsed )
				&& isset( $parsed['scheme'], $parsed['host'], $home['scheme'], $home['host'] )
				&& strtolower( $parsed['scheme'] ) === strtolower( $home['scheme'] )
				&& strtolower( $parsed['host'] ) === strtolower( $home['host'] )
				&& ( isset( $parsed['port'] ) ? (int) $parsed['port'] : null ) === ( isset( $home['port'] ) ? (int) $home['port'] : null );
			if ( ! $url || ! $same_origin ) {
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
				'title' => isset( $page['title'] ) ? substr( sanitize_text_field( $page['title'] ), 0, 250 ) : '',
				'status' => $status,
				'issue' => $issue,
				'note' => isset( $page['note'] ) ? substr( sanitize_textarea_field( $page['note'] ), 0, 2000 ) : '',
				'styles' => $this->sanitize_assets( isset( $page['styles'] ) ? $page['styles'] : array() ),
				'scripts' => $this->sanitize_assets( isset( $page['scripts'] ) ? $page['scripts'] : array() ),
				'checkedAt' => isset( $page['checkedAt'] ) ? substr( sanitize_text_field( $page['checkedAt'] ), 0, 64 ) : '',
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
			$src = isset( $asset['src'] ) ? esc_url_raw( substr( (string) $asset['src'], 0, 2048 ), array( 'http', 'https' ) ) : '';
			$handle = isset( $asset['handle'] ) ? substr( sanitize_text_field( $asset['handle'] ), 0, 200 ) : '';
			if ( $src && \WPSwup\Core\AssetScope::is_managed_url( $src ) ) {
				$clean[] = array( 'handle' => $handle, 'src' => $src );
			}
		}
		return $clean;
	}

	/**
	 * Build a bounded list of representative WordPress template routes.
	 * This deliberately does not crawl the site's navigation or arbitrary links.
	 */
	private function get_structure_urls(): array {
		$items = array();
		$add = static function ( $url, $label, $type ) use ( &$items ) {
			if ( is_string( $url ) && '' !== $url ) {
				$items[] = array( 'url' => esc_url_raw( $url ), 'title' => $label, 'type' => $type );
			}
		};

		$add( home_url( '/' ), __( 'Front page / index fallback', 'wpswup' ), 'front-page' );
		$posts_page_id = (int) get_option( 'page_for_posts' );
		if ( $posts_page_id > 0 ) {
			$add( get_permalink( $posts_page_id ), __( 'Blog home / home template', 'wpswup' ), 'home' );
		}
		$add( home_url( '/?s=wpswup-template-check' ), __( 'Search results template', 'wpswup' ), 'search' );
		$add( home_url( '__wpswup-404-template-check__/' ), __( '404 template', 'wpswup' ), '404' );

		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		foreach ( $post_types as $post_type ) {
			if ( ! empty( $post_type->has_archive ) ) {
				$add( get_post_type_archive_link( $post_type->name ), sprintf( __( '%s archive', 'wpswup' ), $post_type->labels->singular_name ), 'post-type-archive' );
			}
			$posts = get_posts( array(
				'post_type' => $post_type->name,
				'post_status' => 'publish',
				'numberposts' => 1,
				'orderby' => 'date',
				'order' => 'DESC',
				'no_found_rows' => true,
			) );
			if ( $posts ) {
				$add( get_permalink( $posts[0] ), sprintf( __( '%s single template', 'wpswup' ), $post_type->labels->singular_name ), 'single' );
			}
		}

		$taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );
		foreach ( $taxonomies as $taxonomy ) {
			$terms = get_terms( array( 'taxonomy' => $taxonomy->name, 'hide_empty' => true, 'number' => 1 ) );
			if ( ! is_wp_error( $terms ) && $terms ) {
				$term_url = get_term_link( $terms[0] );
				if ( ! is_wp_error( $term_url ) ) {
					$add( $term_url, sprintf( __( '%s taxonomy archive', 'wpswup' ), $taxonomy->labels->singular_name ), 'taxonomy' );
				}
			}
		}

		$theme = wp_get_theme();
		$page_templates = $theme->get_page_templates();
		foreach ( $page_templates as $template_file => $template_name ) {
			$pages = get_posts( array(
				'post_type' => 'page',
				'post_status' => 'publish',
				'numberposts' => 1,
				'meta_key' => '_wp_page_template',
				'meta_value' => $template_file,
				'no_found_rows' => true,
			) );
			if ( $pages ) {
				$add( get_permalink( $pages[0] ), sprintf( __( 'Theme template: %s', 'wpswup' ), $template_name ), 'page-template' );
			}
		}

		$unique = array();
		foreach ( $items as $item ) {
			$unique[ $item['url'] ] = $item;
		}
		return array_values( $unique );
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$structure_urls = $this->get_structure_urls();
		$structure_table = new WPListTable(
			$structure_urls,
			array(
				'title' => __( 'Template or route', 'wpswup' ),
				'url' => __( 'Representative URL', 'wpswup' ),
			),
			array(
				'title' => array( 'title', true ),
				'url' => array( 'url', false ),
			),
			null,
			WPListTable::per_page( 'wpswup_assistant_per_page', 20 ),
			'route',
			'routes',
			'wpswup-assistant-structure-table',
			array( 'wpswup-assistant-structure-table' )
		);
		?>
		<div class="wrap wpswup-assistant">
			<h1><?php esc_html_e( 'Compatibility Assistant', 'wpswup' ); ?></h1>
			<p><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'options-general.php?page=wpswup' ) ); ?>">&larr; <?php esc_html_e( 'Back to WP Swup settings', 'wpswup' ); ?></a></p>
			<p><?php esc_html_e( 'Check representative routes generated from public post types, public taxonomies and assigned theme templates. The assistant does not crawl every page or follow site navigation links.', 'wpswup' ); ?></p>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'Automatic inspection can discover same-site links and WordPress-enqueued CSS/JavaScript files. Visual appearance, sliders, menus, forms and other interactive behavior must still be checked in the browser by you.', 'wpswup' ); ?></p></div>
			<div class="card wpswup-assistant-panel">
				<h2><?php esc_html_e( '1. WordPress structure', 'wpswup' ); ?></h2>
				<p><?php esc_html_e( 'These URLs are selected automatically from the active WordPress content structure. The index.php fallback is exercised through representative routes because it has no standalone URL. Only representative routes are checked; links are never crawled.', 'wpswup' ); ?></p>
				<?php $structure_table->display(); ?>
				<table class="form-table" role="presentation"><tbody><tr>
					<th scope="row"><label for="wpswup-assistant-seeds"><?php esc_html_e( 'Additional URLs (manual)', 'wpswup' ); ?></label></th>
					<td><textarea id="wpswup-assistant-seeds" class="large-text code" rows="4" placeholder="https://example.com/important-page/"></textarea>
					<p class="description"><?php esc_html_e( 'Enter one same-site URL per line. Use this for fixed landing pages or important URLs that are not represented by the standard template routes.', 'wpswup' ); ?></p></td>
				</tr></tbody></table>
				<p><button type="button" class="button button-primary" id="wpswup-assistant-scan"><?php esc_html_e( 'Check structure and manual URLs', 'wpswup' ); ?></button> <span id="wpswup-assistant-status" role="status" aria-live="polite"></span></p>
				<div id="wpswup-assistant-failures" aria-live="polite" hidden>
				<?php
				$failures_table = new WPListTable(
					array(),
					array(
						'url' => __( 'Page', 'wpswup' ),
						'reason' => __( 'Reason', 'wpswup' ),
					),
					array(),
					null,
					1000,
					'failure',
					'failures',
					'wpswup-assistant-failures-table'
				);
				$failures_table->display();
				?>
				</div>
			</div>
			<div class="card wpswup-assistant-panel">
				<h2><?php esc_html_e( '2. Review representative pages', 'wpswup' ); ?></h2>
				<p><?php esc_html_e( 'Open each page to inspect it directly. Then return to your homepage, reach that page using the site menu or an internal link, and check it again after the Swup transition. Finally, refresh the destination page normally and compare both results. Mark the result and describe any problem you find.', 'wpswup' ); ?></p>
				<div id="wpswup-assistant-summary" class="wpswup-assistant-summary"></div>
				<div class="wpswup-assistant-pages">
				<?php
				$review_table = new WPListTable(
					array(),
					array( 'review' => __( 'Page review', 'wpswup' ) ),
					array(),
					null,
					1000,
					'review',
					'reviews',
				'wpswup-assistant-pages-table'
				);
				$review_table->display();
				?>
			</div>
				<p><button type="button" class="button button-primary" id="wpswup-assistant-save"><?php esc_html_e( 'Save compatibility report', 'wpswup' ); ?></button> <span id="wpswup-assistant-save-status" role="status" aria-live="polite"></span></p>
			</div>
			<div class="card wpswup-assistant-panel">
				<h2><?php esc_html_e( '3. Follow the suggested fix', 'wpswup' ); ?></h2>
				<div id="wpswup-assistant-guidance"><p><?php esc_html_e( 'When you mark a page as having a problem, guidance for that problem will appear here.', 'wpswup' ); ?></p></div>
				<p><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'options-general.php?page=wpswup&view=assets' ) ); ?>"><?php esc_html_e( 'Open Asset Manager', 'wpswup' ); ?></a></p>
			</div>
			<p class="description"><?php esc_html_e( 'This report is stored in a separate WP Swup setting and is not added to your public pages. Scanning is read-only; asset policies are never changed automatically.', 'wpswup' ); ?></p>
		</div>
		<?php
	}
}
