<?php
namespace WPSwup\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * In-dashboard documentation for site owners and WordPress developers.
 */
final class DocumentationPage {
	public function render(): void {
		?>
		<div class="wpswup-docs">
			<p class="description"><?php esc_html_e( 'A practical guide for setting up WP Swup, understanding page transitions, and extending the plugin safely.', 'wpswup' ); ?></p>
			<p><a href="https://github.com/mohsendro/wpswup/blob/main/docs/README.fa_IR.md" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Read the complete Persian guide', 'wpswup' ); ?></a></p>

			<div class="notice notice-info inline">
				<p><strong><?php esc_html_e( 'What is Swup?', 'wpswup' ); ?></strong>
				<?php esc_html_e( 'Swup turns eligible links into smooth page transitions. The browser requests the next page, then Swup replaces selected content containers and updates the URL without a full document reload. WordPress still renders each page on the server; Swup enhances navigation rather than converting WordPress into a headless application.', 'wpswup' ); ?></p>
			</div>

			<h2><?php esc_html_e( 'For site owners', 'wpswup' ); ?></h2>
			<div class="card">
				<h3><?php esc_html_e( '1. Before you enable it', 'wpswup' ); ?></h3>
				<ul>
					<li><?php esc_html_e( 'Make a backup and test on a staging site first.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'Use a modern theme that renders the same main content container on every page. The default selector is main.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'Check that page URLs return complete HTML and that caching, security and optimization plugins do not block Swup requests.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'Keep WordPress, the active theme and plugins updated. Test important journeys such as login, search, forms and checkout.', 'wpswup' ); ?></li>
				</ul>
			</div>

			<div class="card">
				<h3><?php esc_html_e( '2. First-time setup', 'wpswup' ); ?></h3>
				<ol>
					<li><?php esc_html_e( 'Open Settings → WP Swup and enable page transitions in the Core tab.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'Set Content containers to the element that wraps the page content on every page. Start with main; use a different selector only when your theme requires it.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'Choose Fade, Slide or Overlay in Page transition theme. Leave the theme set to None if you use your own CSS animations.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'Save settings, clear page/CDN caches, then test links between several different page types.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'Enable optional plugins one at a time. Save and retest after each change.', 'wpswup' ); ?></li>
				</ol>
				<p><strong><?php esc_html_e( 'Important:', 'wpswup' ); ?></strong> <?php esc_html_e( 'The content container must exist in the returned HTML for every page you want to navigate to with Swup. If a page has a different layout, exclude its links from Swup.', 'wpswup' ); ?></p>
			</div>

			<div class="card">
				<h3><?php esc_html_e( '3. Themes and optional features', 'wpswup' ); ?></h3>
				<ul>
					<li><strong>Fade</strong> — <?php esc_html_e( 'fades the configured main element between pages.', 'wpswup' ); ?></li>
					<li><strong>Slide</strong> — <?php esc_html_e( 'slides the main element; you can reverse its direction.', 'wpswup' ); ?></li>
					<li><strong>Overlay</strong> — <?php esc_html_e( 'moves a colored overlay across the page; choose its direction.', 'wpswup' ); ?></li>
				</ul>
				<p><?php esc_html_e( 'The official theme styles are bundled with WP Swup and do not require a CDN. Fade and Slide use Theme element selector (blank falls back to the first content container). Overlay has its own direction setting.', 'wpswup' ); ?></p>
				<p><?php esc_html_e( 'Optional plugins are independent. Accessibility and Head are enabled by default; preload, progress, forms, fragment, scripts, scroll and other features can be enabled when needed. Do not enable every feature without testing its purpose and compatibility.', 'wpswup' ); ?></p>
			</div>

			<div class="card">
				<h3><?php esc_html_e( '4. Forms, WooCommerce and analytics', 'wpswup' ); ?></h3>
				<ul>
					<li><?php esc_html_e( 'Forms: the Swup Forms integration is opt-in. Only forms matching its selector (default: form[data-swup-form]) are intercepted. Keep uploads, payment and complex forms on normal browser submission unless specifically tested.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'WooCommerce: add-to-cart actions remain with WooCommerce. Cart, Checkout and My Account routes use full browser navigation for compatibility.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'Analytics: GA, GTM and Matomo integrations use trackers already installed on your site. They do not install tracking snippets or send the initial page view.', 'wpswup' ); ?></li>
				</ul>
				<p><?php esc_html_e( 'Avoid duplicate analytics: do not enable the GA integration when your GTM container already sends the same GA4 page view. Enable multiple analytics destinations only when you intend to track each one.', 'wpswup' ); ?></p>
			</div>

			<div class="card">
				<h3><?php esc_html_e( '5. Compatibility test checklist', 'wpswup' ); ?></h3>
				<ul class="wpswup-checklist">
					<li><?php esc_html_e( 'Navigate between the homepage, an archive, a single post, a page and search results.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'Use browser Back and Forward; confirm the URL, title, body classes and scroll position.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'Test mobile navigation, menus, modals, tabs, sliders and any JavaScript-driven widgets.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'Submit contact/search forms and test validation, success and error states.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'If WooCommerce is installed, test product variations, galleries, cart, checkout and account pages.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'Verify analytics page views once per navigation and check that no duplicate events are sent.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'Repeat with caching, optimization, consent and security plugins enabled as they are on the live site.', 'wpswup' ); ?></li>
				</ul>
			</div>

			<div class="card">
				<h3><?php esc_html_e( '6. Troubleshooting', 'wpswup' ); ?></h3>
				<dl>
					<dt><strong><?php esc_html_e( 'A link causes a full page load', 'wpswup' ); ?></strong></dt>
					<dd><?php esc_html_e( 'Check that the link matches Link selector, is same-origin, and is not inside an Ignore navigation selector. Admin, login, REST, AJAX and sensitive WooCommerce routes are intentionally excluded.', 'wpswup' ); ?></dd>
					<dt><strong><?php esc_html_e( 'Navigation stops or the new page is blank', 'wpswup' ); ?></strong></dt>
					<dd><?php esc_html_e( 'Confirm every configured container exists in the destination page response. Temporarily disable optimization/minification and inspect the browser console and Network panel for failed HTML requests or JavaScript errors.', 'wpswup' ); ?></dd>
					<dt><strong><?php esc_html_e( 'A widget works only after a manual refresh', 'wpswup' ); ?></strong></dt>
					<dd><?php esc_html_e( 'Its initialization code may only run on the first document load. Ask the theme/plugin developer to initialize it after Swup navigation using the lifecycle API described below.', 'wpswup' ); ?></dd>
					<dt><strong><?php esc_html_e( 'A form, payment or account flow behaves incorrectly', 'wpswup' ); ?></strong></dt>
					<dd><?php esc_html_e( 'Keep that flow native by adding a selector to Ignore navigation selectors, for example .checkout-link or .my-sensitive-flow. Do not force SPA navigation on critical flows.', 'wpswup' ); ?></dd>
				</dl>
				<p><?php esc_html_e( 'For diagnosis, enable the Debug plugin temporarily, reproduce the issue, inspect the browser console, then disable Debug on production.', 'wpswup' ); ?></p>
			</div>

			<h2><?php esc_html_e( 'For WordPress developers', 'wpswup' ); ?></h2>
			<div class="card">
				<h3><?php esc_html_e( 'Navigation lifecycle', 'wpswup' ); ?></h3>
				<p><?php esc_html_e( 'Swup replaces containers; it does not reload the whole document. Code that binds events to elements inside the old container must be cleaned up and initialized for the new content.', 'wpswup' ); ?></p>
				<ul>
					<li><code>wpswup:before-request</code> — <?php esc_html_e( 'before the destination request.', 'wpswup' ); ?></li>
					<li><code>wpswup:page-leave</code> — <?php esc_html_e( 'when the current page is leaving; abort page-scoped requests and release resources.', 'wpswup' ); ?></li>
					<li><code>wpswup:before-content-replace</code> / <code>wpswup:content-replaced</code> — <?php esc_html_e( 'immediately before and after container replacement.', 'wpswup' ); ?></li>
					<li><code>wpswup:assets-loaded</code> / <code>wpswup:page-ready</code> — <?php esc_html_e( 'after destination WordPress assets and page modules are ready.', 'wpswup' ); ?></li>
					<li><code>wpswup:transition-complete</code> — <?php esc_html_e( 'after the navigation transition finishes.', 'wpswup' ); ?></li>
				</ul>
			</div>

			<div class="card">
				<h3><?php esc_html_e( 'Recommended page-module pattern', 'wpswup' ); ?></h3>
				<p><?php esc_html_e( 'Register page-specific behavior once. Return a cleanup function to remove listeners, destroy widgets and release resources before the old page is replaced.', 'wpswup' ); ?></p>
				<?php $this->code( "window.addEventListener('wpswup:initialized', () => {\n  window.WPSwupLifecycle.register({\n    init({ to }) {\n      const button = document.querySelector('[data-page-action]');\n      if (!button) return;\n\n      const onClick = () => console.log('Page:', to);\n      button.addEventListener('click', onClick);\n\n      return () => button.removeEventListener('click', onClick);\n    }\n  });\n});" ); ?>
			</div>

			<div class="card">
				<h3><?php esc_html_e( 'Customize Swup before initialization', 'wpswup' ); ?></h3>
				<p><?php esc_html_e( 'Load your customization before the WP Swup bundle. Use this event for callback-valued options; JavaScript functions cannot be stored in WordPress settings or JSON.', 'wpswup' ); ?></p>
				<?php $this->code( "window.addEventListener('wpswup:before-init', (event) => {\n  const options = event.detail.options;\n\n  options.resolveUrl = (url) => url;\n  options.hooks = {\n    'visit:start': (visit) => console.log('Visit:', visit)\n  };\n\n  // Add a custom Swup plugin if needed:\n  // event.detail.plugins.push(new MySwupPlugin());\n});" ); ?>
				<p><?php esc_html_e( 'The event detail also exposes plugin constructors in constructors, theme constructors in themes, and the selected plugin instances in plugins. Use the official Swup documentation for supported option names and hook signatures.', 'wpswup' ); ?></p>
			</div>

			<div class="card">
				<h3><?php esc_html_e( 'PHP filters and request handling', 'wpswup' ); ?></h3>
				<p><?php esc_html_e( 'Server-side integrations can use the wpswup_swup_options, wpswup_plugins_config and wpswup_config filters. AJAX and REST calls are separate from page navigation; WP Swup does not globally patch fetch, XMLHttpRequest or jQuery.', 'wpswup' ); ?></p>
				<p><?php esc_html_e( 'Use WPSwupRequests.createScope() for page-owned fetch requests and track() for abortable objects such as jQuery jqXHR. The scope is aborted on page leave. Use { persistent: true } only when a request must survive navigation, and abort it manually when finished.', 'wpswup' ); ?></p>
				<?php $this->code( "const requests = window.WPSwupRequests.createScope();\nrequests.fetch('/wp-json/my-plugin/v1/data')\n  .then((response) => response.json())\n  .then((data) => console.log(data))\n  .catch((error) => {\n    if (error.name !== 'AbortError') console.error(error);\n  });\n\n// Clean up when the page module is destroyed:\nrequests.abort();" ); ?>
			</div>

			<div class="card">
				<h3><?php esc_html_e( 'WordPress scripts and compatibility', 'wpswup' ); ?></h3>
				<ul>
					<li><?php esc_html_e( 'Enqueue scripts with WordPress APIs and declare dependencies. The built-in asset manager uses WordPress script handle IDs and preserves dependency order.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'Prefer WPSwupLifecycle.register() for page-specific initialization instead of relying on external scripts to execute again.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'The official Scripts plugin is an alternative script re-evaluation strategy. Do not run both script managers for the same assets.', 'wpswup' ); ?></li>
					<li><?php esc_html_e( 'Exclude links that trigger downloads, external navigation, payment, authentication or other full-document workflows.', 'wpswup' ); ?></li>
				</ul>
			</div>

			<p class="description"><?php esc_html_e( 'WP Swup bundles Swup and its selected official packages locally. For package-specific options, consult the official Swup documentation and the documentation for each official plugin or theme.', 'wpswup' ); ?></p>
		</div>
		<?php
	}

	private function code( string $code ): void {
		echo '<pre class="wpswup-doc-code"><code>' . esc_html( $code ) . '</code></pre>';
	}
}
