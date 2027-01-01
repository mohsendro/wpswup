<?php
namespace WPSwup\Admin;

defined( 'ABSPATH' ) || exit;

final class DocumentationPage {
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) return;
		$sections = array(
			'usage' => __( 'Working with WP Swup', 'wpswup' ),
			'settings' => __( 'Settings reference', 'wpswup' ),
			'enqueue' => __( 'Enqueue Manager', 'wpswup' ),
			'theme' => __( 'Theme development', 'wpswup' ),
			'examples' => __( 'Developer examples', 'wpswup' ),
			'php-lifecycle' => __( 'PHP plugin lifecycle', 'wpswup' ),
			'js-lifecycle' => __( 'JavaScript lifecycle', 'wpswup' ),
		);
		?>
		<div class="wrap wpswup-documentation">
			<h1><?php esc_html_e( 'WP Swup Documentation', 'wpswup' ); ?></h1>
			<p class="description"><?php esc_html_e( 'Guides for site owners, theme authors and WordPress developers.', 'wpswup' ); ?></p>
			<p><a class="button" href="<?php echo esc_url( admin_url( 'options-general.php?page=wpswup' ) ); ?>">&larr; <?php esc_html_e( 'Back to settings', 'wpswup' ); ?></a>
			<a class="button button-secondary" href="https://swup.js.org/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Official Swup documentation', 'wpswup' ); ?></a></p>
			<div class="wpswup-doc-layout">
				<nav class="wpswup-doc-nav" aria-label="<?php esc_attr_e( 'Documentation sections', 'wpswup' ); ?>">
					<?php foreach ( $sections as $id => $label ) : ?>
						<button type="button" class="wpswup-doc-tab<?php echo 'usage' === $id ? ' is-active' : ''; ?>" data-doc-tab="<?php echo esc_attr( $id ); ?>" aria-controls="wpswup-doc-<?php echo esc_attr( $id ); ?>" aria-selected="<?php echo 'usage' === $id ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
					<?php endforeach; ?>
				</nav>
				<div class="wpswup-doc-content">
					<section id="wpswup-doc-usage" class="wpswup-doc-panel" data-doc-panel="usage">
						<h2><?php esc_html_e( 'Working with WP Swup', 'wpswup' ); ?></h2>
						<p><?php esc_html_e( 'WP Swup adds Swup page transitions to a server-rendered WordPress site. WordPress continues to generate complete HTML responses; Swup intercepts eligible internal links and replaces configured content containers without reloading the whole document.', 'wpswup' ); ?></p>
						<h3><?php esc_html_e( 'Before enabling', 'wpswup' ); ?></h3>
						<ul>
							<li><?php esc_html_e( 'Back up the site and test on staging first.', 'wpswup' ); ?></li>
							<li><?php esc_html_e( 'Use the same unique content container on every navigable page, for example main or #primary.', 'wpswup' ); ?></li>
							<li><?php esc_html_e( 'Check that navigation responses contain complete HTML and that security or cache layers do not block Swup requests.', 'wpswup' ); ?></li>
							<li><?php esc_html_e( 'Test forms, menus, modal dialogs, search, login, WooCommerce and browser Back/Forward.', 'wpswup' ); ?></li>
						</ul>
						<h3><?php esc_html_e( 'First setup', 'wpswup' ); ?></h3>
						<ol>
							<li><?php esc_html_e( 'Open Settings → WP Swup and enable Swup in the هسته tab.', 'wpswup' ); ?></li>
							<li><?php esc_html_e( 'Set Content containers to the element that wraps changing page content on every destination page.', 'wpswup' ); ?></li>
							<li><?php esc_html_e( 'Select Fade, Slide or Overlay, or choose None when the theme provides custom transitions.', 'wpswup' ); ?></li>
							<li><?php esc_html_e( 'Save, clear page and CDN caches, then navigate between different page types.', 'wpswup' ); ?></li>
							<li><?php esc_html_e( 'Enable optional Swup plugins one at a time and repeat compatibility tests.', 'wpswup' ); ?></li>
						</ol>
						<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'Important', 'wpswup' ); ?>:</strong> <?php esc_html_e( 'If a destination does not contain every configured container, Swup cannot replace it reliably. Exclude exceptional routes and critical payment or account flows from Swup navigation.', 'wpswup' ); ?></p></div>
						<h3><?php esc_html_e( 'Asset Manager and Dependency Inspector', 'wpswup' ); ?></h3>
						<p><?php esc_html_e( 'Use Asset Manager from settings to view the stylesheets and scripts collected automatically through WordPress enqueue hooks as visitors load frontend pages, including plugin/theme files, other site-local assets and external resources. No site scan or URL list is needed. It records enqueued handles, dependencies, inline code attached with wp_add_inline_script/wp_add_inline_style, and CSS @import references; local imports are inspected recursively, while remote URLs are listed without being fetched. It also reports direct style/script tags found in the rendered HTML and shows the page where each item appeared. Direct inline HTML does not expose its originating PHP file, so its source is reported as unknown; for enqueue-based inline code, the associated handle and source file are shown.', 'wpswup' ); ?></p>
						<h3><?php esc_html_e( 'Custom navigation triggers', 'wpswup' ); ?></h3>
						<p><?php esc_html_e( 'Add CSS selectors (one per line) for buttons, custom elements or GET forms that should navigate without a normal link. Buttons need a same-origin destination in data-swup-to or data-url. GET forms are serialized into their action URL; POST forms and file uploads are not intercepted.', 'wpswup' ); ?></p>
						<?php $this->code( '<button type="button" class="open-search-results" data-swup-to="/search/?s=valve">Search</button>' . "\n" . '<form method="get" action="/"><input name="s"><button type="submit">Search</button></form>' ); ?>
						<h3><?php esc_html_e( 'Compatibility Assistant', 'wpswup' ); ?></h3>
						<p><?php esc_html_e( 'Open Compatibility Assistant from the WP Swup settings page. Enter your homepage and any important pages, discover same-site links, then open each page and test it after an internal visit and a full refresh. Mark the result, choose the problem type and save your report. The assistant reads detected WordPress assets and suggests where to investigate, but it does not automatically certify visual or interactive behavior or change asset policies.', 'wpswup' ); ?></p>
						<p><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'options-general.php?page=wpswup&view=assistant' ) ); ?>"><?php esc_html_e( 'Open Compatibility Assistant', 'wpswup' ); ?></a></p>
						<h3><?php esc_html_e( 'Compatibility notes', 'wpswup' ); ?></h3>
						<ul>
							<li><?php esc_html_e( 'Swup does not automatically execute every script element found in the next page. Use WPSwupLifecycle for page initialization.', 'wpswup' ); ?></li>
							<li><?php esc_html_e( 'Page-specific stylesheets should be handled by the Head plugin or asset policies; global styles should remain persistent.', 'wpswup' ); ?></li>
							<li><?php esc_html_e( 'GA, GTM and Matomo integrations rely on trackers already installed on the site. Avoid duplicate virtual page views.', 'wpswup' ); ?></li>
						</ul>
						<p><a href="https://swup.js.org/getting-started/common-issues/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Swup common issues and troubleshooting', 'wpswup' ); ?></a></p>
					</section>

					<section id="wpswup-doc-enqueue" class="wpswup-doc-panel" data-doc-panel="enqueue" hidden>
						<h2><?php esc_html_e( 'Enqueue Manager', 'wpswup' ); ?></h2>
						<p><?php esc_html_e( 'Enqueue Manager applies explicit rules to assets registered and enqueued through WordPress. Theme and plugin defaults run first; WPSwup then applies matching rules after enqueue callbacks and immediately before the script/style queues are printed. This includes assets enqueued conditionally while page modules are rendered.', 'wpswup' ); ?></p>
						<p><?php esc_html_e( 'The repeatable rules table lets site owners choose an asset type, target, action and placement without editing JSON. Condition selectors are hierarchical: after choosing a WordPress context, the next selector offers relevant post types or taxonomies, followed by matching posts or terms when applicable. Rules can target a registered handle, an absolute URL or a URL path. Conditions follow WordPress query context: front page, blog home, singular post/page/custom post type (optionally by ID), post type archive, taxonomy, category, tag, author, date, search, 404, archive and WooCommerce shop, product, product taxonomy, cart, checkout and account contexts. Scripts support head, body-start or footer placement and normal/defer/async strategies. Stylesheets support head, body-start or footer placement.', 'wpswup' ); ?></p>
						<p><?php esc_html_e( 'The direct HTML scanner warns about stylesheet links and external script tags that are not present in the WordPress enqueue manifest. These tags are not automatically rewritten. Convert them to wp_register_* and wp_enqueue_* calls to manage their location and conditions safely.', 'wpswup' ); ?></p>
						<div class="notice notice-warning inline"><p><?php esc_html_e( 'CSS enqueued after wp_head cannot be moved back into the document head. Module styles enqueued after wp_body_open are printed in the footer; body-start placement only works for assets queued before that hook. Use early enqueueing when head placement is required. If the theme does not call wp_body_open(), body-start assets fall back to the footer.', 'wpswup' ); ?></p></div>
						<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'options-general.php?page=wpswup&view=enqueue' ) ); ?>"><?php esc_html_e( 'Open Enqueue Manager', 'wpswup' ); ?></a></p>
					</section>

					<section id="wpswup-doc-settings" class="wpswup-doc-panel" data-doc-panel="settings" hidden>
						<h2><?php esc_html_e( 'Settings reference', 'wpswup' ); ?></h2>
						<h3><?php esc_html_e( 'Core settings', 'wpswup' ); ?></h3>
						<ul>
							<li><strong>Containers</strong> — <?php esc_html_e( 'CSS selectors replaced on every visit. In Swup 4 each selector must identify one unique element.', 'wpswup' ); ?></li>
							<li><strong>Link selector</strong> — <?php esc_html_e( 'Links Swup is allowed to intercept. Keep external links, downloads and sensitive flows outside this selector.', 'wpswup' ); ?></li>
							<li><strong>Ignore navigation selectors</strong> — <?php esc_html_e( 'Links inside matching elements use normal browser navigation.', 'wpswup' ); ?></li>
							<li><strong>Animation selector and scope</strong> — <?php esc_html_e( 'Controls which elements Swup watches for animation completion and where animation state classes are applied.', 'wpswup' ); ?></li>
							<li><strong>Cache, timeout and request headers</strong> — <?php esc_html_e( 'Controls response caching, request timeout and headers sent with Swup requests.', 'wpswup' ); ?></li>
						</ul>
						<h3><?php esc_html_e( 'Official plugins and integrations', 'wpswup' ); ?></h3>
						<p><?php esc_html_e( 'Each plugin has its own settings tab. Enable only required capabilities. Advanced callback options are configured through the JavaScript before-init event where applicable; JSON fields cannot contain executable functions.', 'wpswup' ); ?></p>
						<ul>
							<li><?php esc_html_e( 'Accessibility and Head: accessibility announcements and head metadata/assets.', 'wpswup' ); ?></li>
							<li><?php esc_html_e( 'Preload and Progress: faster perceived navigation and request progress feedback.', 'wpswup' ); ?></li>
							<li><?php esc_html_e( 'Forms, Fragment, Scroll and Scripts: enable only for matching forms, fragment rules, custom scrolling or legacy script needs.', 'wpswup' ); ?></li>
							<li><?php esc_html_e( 'GA, GTM and Matomo: virtual page-view integrations for an existing analytics installation.', 'wpswup' ); ?></li>
						</ul>
						<p><a href="https://swup.js.org/options/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Swup core options reference', 'wpswup' ); ?></a></p>
					</section>

					<section id="wpswup-doc-theme" class="wpswup-doc-panel" data-doc-panel="theme" hidden>
						<h2><?php esc_html_e( 'Theme development', 'wpswup' ); ?></h2>
						<p><?php esc_html_e( 'A theme should render the same container markup on every navigable page. Enqueue global CSS and JavaScript with WordPress APIs; do not print duplicate library bundles inside templates.', 'wpswup' ); ?></p>
						<h3><?php esc_html_e( 'Minimal template markup', 'wpswup' ); ?></h3>
						<?php $this->code( '<main id="primary" class="transition-fade">' . "\n" . '  <!-- Page-specific WordPress content -->' . "\n" . '</main>' ); ?>
						<h3><?php esc_html_e( 'Fade transition CSS', 'wpswup' ); ?></h3>
						<?php $this->code( "html.is-changing .transition-fade {\n  transition: opacity .25s ease;\n  opacity: 1;\n}\nhtml.is-animating .transition-fade {\n  opacity: 0;\n}" ); ?>
						<h3><?php esc_html_e( 'Enqueue theme assets', 'wpswup' ); ?></h3>
						<?php $this->code( "add_action( 'wp_enqueue_scripts', function () {\n  wp_enqueue_style( 'my-theme', get_stylesheet_uri(), array(), '1.0' );\n  wp_enqueue_script( 'my-theme', get_theme_file_uri( 'assets/js/theme.js' ), array(), '1.0', true );\n} );" ); ?>
						<p><?php esc_html_e( 'Use Asset Manager to inspect stylesheets enqueued only on selected templates. Keep shared layout styles persistent and allow page-specific CSS to change with the destination.', 'wpswup' ); ?></p>
					</section>

					<section id="wpswup-doc-examples" class="wpswup-doc-panel" data-doc-panel="examples" hidden>
						<h2><?php esc_html_e( 'Developer examples', 'wpswup' ); ?></h2>
						<h3><?php esc_html_e( 'Initialize and clean up a page widget', 'wpswup' ); ?></h3>
						<?php $this->code( "window.addEventListener('wpswup:initialized', () => {\n  window.WPSwupLifecycle.register({\n    init({ to }) {\n      const button = document.querySelector('[data-page-action]');\n      if (!button) return;\n      const onClick = () => console.log('Page:', to);\n      button.addEventListener('click', onClick);\n      return () => button.removeEventListener('click', onClick);\n    }\n  });\n});" ); ?>
						<h3><?php esc_html_e( 'Customize Swup callbacks', 'wpswup' ); ?></h3>
						<?php $this->code( "window.addEventListener('wpswup:before-init', (event) => {\n  const options = event.detail.options;\n  options.resolveUrl = (url) => url;\n  options.hooks = {\n    'visit:start': (visit) => console.log('Visit:', visit)\n  };\n});" ); ?>
						<h3><?php esc_html_e( 'Page-scoped requests', 'wpswup' ); ?></h3>
						<?php $this->code( "const requests = window.WPSwupRequests.createScope();\nrequests.fetch('/wp-json/example/v1/data')\n  .then((response) => response.json())\n  .then(console.log)\n  .catch((error) => {\n    if (error.name !== 'AbortError') console.error(error);\n  });\n// Call requests.abort() when the page module is destroyed." ); ?>
						<h3><?php esc_html_e( 'PHP filters', 'wpswup' ); ?></h3>
						<?php $this->code( 'add_filter( \'wpswup_swup_options\', function ( $options ) {' . "\n" . '  $options[\'cache\'] = true;' . "\n" . '  return $options;' . "\n" . '} );' ); ?>
					</section>

					<section id="wpswup-doc-php-lifecycle" class="wpswup-doc-panel" data-doc-panel="php-lifecycle" hidden>
						<h2><?php esc_html_e( 'PHP plugin lifecycle', 'wpswup' ); ?></h2>
						<p><?php esc_html_e( 'This is the server-side lifecycle of WP Swup. It prepares configuration and enqueues the browser runtime; it does not run once for every Swup navigation.', 'wpswup' ); ?></p>
						<ol class="wpswup-lifecycle-steps">
							<li><strong>Plugin file loaded</strong> — <?php esc_html_e( 'wpswup.php defines plugin constants and registers the autoloader.', 'wpswup' ); ?></li>
							<li><strong>plugins_loaded</strong> — <?php esc_html_e( 'Plugin::instance()->boot() starts the plugin after WordPress has loaded active plugins.', 'wpswup' ); ?></li>
							<li><strong>I18n::load()</strong> — <?php esc_html_e( 'Loads the WP Swup translation domain.', 'wpswup' ); ?></li>
							<li><strong>Assets::register()</strong> — <?php esc_html_e( 'Registers wp_enqueue_scripts and wp_head callbacks for frontend resources and preloads.', 'wpswup' ); ?></li>
							<li><strong>wp_enqueue_scripts</strong> — <?php esc_html_e( 'Assets::enqueue() obtains SwupConfig, checks whether Swup is enabled, and enqueues local CSS, asset manager, lifecycle, request manager and Swup bundle in dependency order.', 'wpswup' ); ?></li>
							<li><strong>wp_add_inline_script()</strong> — <?php esc_html_e( 'Serializes PHP configuration into window.WPSwupConfig before the main WPSwup bundle executes.', 'wpswup' ); ?></li>
							<li><strong>Browser output</strong> — <?php esc_html_e( 'WordPress prints the enqueued resources and the browser executes the Swup bootstrap. The PHP request lifecycle is complete; subsequent internal visits are handled in JavaScript.', 'wpswup' ); ?></li>
						</ol>
						<p><?php esc_html_e( 'PHP prepares settings and resources once per full WordPress request. It does not re-run the PHP boot sequence for each client-side Swup visit because those visits request HTML in the background.', 'wpswup' ); ?></p>
					</section>

					<section id="wpswup-doc-js-lifecycle" class="wpswup-doc-panel" data-doc-panel="js-lifecycle" hidden>
						<h2><?php esc_html_e( 'JavaScript lifecycle', 'wpswup' ); ?></h2>
						<p><?php esc_html_e( 'The diagram below is the official Swup lifecycle illustration. WP Swup builds on Swup hooks and exposes WPSwupLifecycle for page modules.', 'wpswup' ); ?></p>
						<figure class="wpswup-lifecycle-figure">
							<img src="<?php echo esc_url( WPSWUP_URL . 'assets/images/swup-lifecycle.svg' ); ?>" alt="<?php esc_attr_e( 'Official Swup page visit lifecycle diagram', 'wpswup' ); ?>" loading="lazy">
							<figcaption><?php esc_html_e( 'Swup lifecycle diagram — source: swup.js.org, bundled locally with WP Swup.', 'wpswup' ); ?></figcaption>
						</figure>
						<h3><?php esc_html_e( 'A navigation, step by step', 'wpswup' ); ?></h3>
						<ol class="wpswup-lifecycle-steps">
							<li><strong>Link interception</strong> — <?php esc_html_e( 'Swup catches an eligible same-origin link and starts a visit.', 'wpswup' ); ?></li>
							<li><strong>visit:start</strong> — <?php esc_html_e( 'WP Swup emits wpswup:before-request with the visit, from and to context.', 'wpswup' ); ?></li>
							<li><strong>animation:out:start / animation:skip</strong> — <?php esc_html_e( 'The current page is leaving. WP Swup emits wpswup:page-leave and calls cleanup functions registered with WPSwupLifecycle.', 'wpswup' ); ?></li>
							<li><strong>before content:replace</strong> — <?php esc_html_e( 'WP Swup emits wpswup:before-content-replace immediately before the content is replaced.', 'wpswup' ); ?></li>
							<li><strong>content:replace</strong> — <?php esc_html_e( 'Swup replaces configured containers; WP Swup emits wpswup:content-replaced.', 'wpswup' ); ?></li>
							<li><strong>page:view</strong> — <?php esc_html_e( 'The destination page is ready. Registered init callbacks run and WP Swup emits wpswup:page-ready.', 'wpswup' ); ?></li>
							<li><strong>visit:end</strong> — <?php esc_html_e( 'The transition finishes and WP Swup emits wpswup:transition-complete.', 'wpswup' ); ?></li>
						</ol>
						<h3><?php esc_html_e( 'Register a page module', 'wpswup' ); ?></h3>
						<?php $this->code( "window.addEventListener('wpswup:initialized', () => {\n  window.WPSwupLifecycle.register({\n    init(context) {\n      // Initialize widgets for the current page.\n      return () => {\n        // Remove listeners and destroy page-scoped widgets.\n      };\n    }\n  });\n});" ); ?>
						<p><?php esc_html_e( 'The init callback runs for the initial page and after each successful Swup page:view. Return a cleanup function to release resources before the old content is removed. If a visit aborts before content replacement, WP Swup restores active page modules.', 'wpswup' ); ?></p>
						<p><a href="https://swup.js.org/lifecycle/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Official Swup lifecycle and hooks reference', 'wpswup' ); ?></a></p>
					</section>
				</div>
			</div>
		</div>
		<?php
	}

	private function code( string $code ): void {
		echo '<pre class="wpswup-doc-code"><code>' . esc_html( $code ) . '</code></pre>';
	}
}