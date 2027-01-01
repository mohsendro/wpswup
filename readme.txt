=== WP Swup ===
Contributors: mohsen
Tags: swup, spa, page-transitions, ajax
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 2.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Modular page transitions for WordPress, powered by Swup 4, its 13 official plugins, 3 official themes and 3 analytics integrations.

== Description ==

WP Swup integrates the Swup page transition library with WordPress. The frontend runtime, official plugins and supported analytics integrations are bundled locally; no CDN is used.

Features:
* Swup v4 core.
* All 13 official Swup plugins, independently configurable.
* Official Fade, Slide and Overlay themes with selectable transition effects.
* Official GA, GTM and Matomo integrations for virtual page-view tracking.
* WordPress Settings API.
* Enqueue Manager for conditional control of WordPress-registered assets, hierarchical content rules, head/body-start/footer placement, defer/async strategies, and manual handle/URL/path targeting.
* Direct HTML asset scanner that warns about stylesheet and script tags printed outside the WordPress enqueue APIs.
* Smart Asset Manager with per-page WordPress enqueue manifests, conditional component/module asset detection, recursive script/style dependency tracking, CSS @import discovery and a Dependency Inspector.
* Compatibility Assistant to inspect representative WordPress structure routes (public post type archives and singles, public taxonomy archives, assigned theme page templates, search, front page and 404) alongside user-entered same-origin URLs. It records manual review results and provides guided troubleshooting suggestions.
* JSON configuration for core and plugin-specific options.
* WordPress translation support with a Persian fa_IR catalog.
* Schema-driven settings controls for Swup core, all 13 official plugins, 3 official themes and 3 analytics integrations.
* Core settings, each official plugin and each analytics integration have their own WordPress admin tab.
* Core and plugin configuration uses 17 serialized `wp_options` rows: one for core, 13 official plugins and 3 analytics integrations. Enqueue Manager rules are stored separately in `wpswup_enqueue_settings`; Asset Manager and Compatibility Assistant data also use separate options.
* Existing installations are migrated automatically from the previous combined `wpswup_settings` option.
* Production bundle generated before distribution. Site owners do not need Node.js or npm.
* A dedicated documentation screen provides vertical tabs for site owners, settings, theme development, code examples and PHP/JavaScript lifecycle guides.
* WordPress admin and login routes are excluded from intercepted navigation.

== Enqueue Manager ==

Open Settings > WP Swup > Enqueue Manager. Add rules through the repeatable table: choose an asset type, handle/URL/path target, action, placement and WordPress page conditions. Dependent selectors show content types, taxonomies, posts and terms based on the previous selection. Rules run after normal theme/plugin enqueue callbacks and are checked again immediately before WordPress prints scripts and styles, so assets enqueued by rendered modules can be matched. Targets can use a WordPress handle (handle:), an absolute URL (url:) or a URL path (path:).

Rules support global, front page, blog home, singular content (including post type and ID), post type archives, taxonomy, category, tag, author, date, search, 404, archive and WooCommerce shop/product/product-taxonomy/cart/checkout/account contexts. JavaScript can be placed in the head, immediately after the body opens, or in the footer, with normal, defer or async strategy. Stylesheets can be placed in the head, body start or footer. WordPress dependency registration is retained.

The direct HTML scanner checks selected pages for link[rel=stylesheet] and script[src] elements not represented by the WordPress enqueue manifest. These are warnings, not automatic rewrites: direct markup cannot safely be dequeued or repositioned by the WordPress dependency system. Convert those tags to wp_register_* and wp_enqueue_* calls to manage them with rules. Manual url:/path: targets still apply to WordPress-enqueued assets, not raw HTML.

CSS enqueued after wp_head cannot be inserted retroactively into the document head. Assets enqueued after wp_body_open fall back to the footer even when body-start is selected. Register/enqueue assets before the relevant output hook when an earlier placement is required.

== Compatibility Assistant ==

Open Settings > WP Swup > Compatibility Assistant. The automatic list is generated from representative WordPress template routes: the front page, search, a 404 route, public post type archives and single entries, public taxonomy archives, and published pages assigned to registered theme templates. Add any extra same-origin URLs in the manual field. The assistant checks only these selected routes; it does not crawl navigation links or attempt to inspect every page. Open each result, test it after an internal Swup visit and after a full refresh, then record whether it looks correct or describe the problem. Save the report to keep the review across admin sessions.

The assistant does not automatically certify visual or interactive behavior, modify asset policies, or change theme/plugin code. Its recommendations are guidance; use Asset Manager to review policies and involve a developer when code changes or component-specific initialization are required. The report is stored separately in the `wpswup_assistant_report` option and is not output on public pages.

== Installation ==

1. Upload the plugin folder to /wp-content/plugins/wpswup/ or install the ZIP.
2. Activate WP Swup.
3. Open Settings > WP Swup.
4. Ensure the configured content container selector exists on every frontend page. The default is main.
5. Choose an optional official theme in the Core tab, configure transitions and enable the required plugins.

== Development ==

Node.js is only required by contributors who build the frontend bundle.

1. Run npm install.
2. Run npm run build.
3. Commit assets/dist/wpswup.js with the plugin source.

The GitHub Actions workflow installs dependencies, builds the production bundle, compiles the Persian translation, and commits generated assets. End users do not run npm.

== JavaScript extension points ==

A script enqueued before the WP Swup bundle can listen for the initialization event and adjust options or add custom plugin instances:

window.addEventListener('wpswup:before-init', (event) => {
  const defaultIgnoreVisit = event.detail.options.ignoreVisit;
  event.detail.options.ignoreVisit = (url, context = {}) => {
    return defaultIgnoreVisit(url, context) || context.el?.closest('.my-no-swup');
  };
});

The event detail contains options, plugin constructors, and the instantiated plugin list. The bundle also dispatches wpswup:initialized and wpswup:error events. The Core settings tab provides **Ignore navigation selectors** (one CSS selector per line); these selectors are evaluated against the clicked link and its ancestors. The built-in WordPress admin, login, REST, AJAX, WooCommerce endpoint and add-to-cart exclusions cannot be disabled by this setting.

Callback-valued Swup core options are intentionally configured in this event, not in the database settings UI. This includes `resolveUrl`, `skipPopStateHandling`, and `hooks`:

```js
window.addEventListener('wpswup:before-init', (event) => {
  const options = event.detail.options;

  options.resolveUrl = (url) => url;
  options.skipPopStateHandling = (popstateEvent) =>
    popstateEvent.state?.source !== 'swup';

  options.hooks = {
    'visit:start': (visit) => console.log('Visit started', visit)
  };
});
```

Use the callback signatures and hook names documented by the installed Swup version. These functions must be assigned from a script loaded before the WP Swup bundle. PHP filters (`wpswup_swup_options`, `wpswup_plugins_config`, and `wpswup_config`) remain available for server-side customization.

== Page lifecycle API ==

WP Swup exposes lifecycle events on the document:

* `wpswup:before-request`: a visit has started, before its page request.
* `wpswup:page-leave`: the current page is about to leave.
* `wpswup:before-content-replace`: immediately before Swup replaces the configured containers.
* `wpswup:content-replaced`: after the new content has been inserted.
* `wpswup:transition-complete`: the visit and its animations have finished.
* `wpswup:assets-loaded`: new WordPress-enqueued scripts for the destination page have loaded.
* `wpswup:asset-error`: a destination script failed to load.
* `wpswup:page-ready`: destination assets are ready and page modules have been initialized.

Lifecycle event details include `swup`, `visit`, `from`, and `to` where available.

Use `WPSwupLifecycle.register()` for page-specific code that needs initialization and cleanup. The `init` callback runs once on the initial page and again after destination WordPress scripts have loaded. Return a cleanup function from `init`, or provide a `destroy` callback. Cleanup runs before the old page content is replaced. Registration returns an unregister function.

== WordPress asset handling ==

WP Swup uses the official Head plugin to update destination stylesheets and metadata. Stylesheet loading is awaited by default before the incoming page is shown; this can be changed with the Head plugin's `awaitAssets` option.

The built-in asset manager detects WordPress-enqueued script tags in the destination document, loads scripts that are not already present, and preserves the dependency order emitted by WordPress. It applies destination WordPress inline -js-extra localized data when its contents change, while avoiding repeated execution of already-loaded external scripts and unchanged before/after inline code.

Safe opt-in mode is enabled by default in the Scripts settings: the built-in asset manager re-evaluates only scripts marked data-swup-reload-script from the destination document, preserving document/dependency order, while other WordPress assets are loaded once. WP Swup does not instantiate the official Swup Scripts plugin in this mode. Disable opt-in only as a legacy fallback; the official Scripts plugin then performs global re-evaluation and the built-in asset manager stands down. WP Swup's own bootstrap is marked data-swup-ignore-script.

Keep vendor libraries (for example Fancybox and Swiper) unmarked and load them once. Mark only page initializers that are safe to run again. Prefer WPSwupLifecycle.register() for page-specific initialization and cleanup.

The Head plugin adds stylesheets from the destination document and removes orphaned page-specific stylesheets. Use conditional wp_enqueue_style() calls for route-specific CSS. Keep persistAssets disabled for ordinary page styles; use persistTags only for global styles injected dynamically by third-party libraries.

```js
window.addEventListener('wpswup:initialized', () => {
  const unregister = window.WPSwupLifecycle.register({
    init({ to }) {
      const button = document.querySelector('[data-page-action]');
      if (!button) return;

      const handleClick = () => console.log('Action on', to);
      button.addEventListener('click', handleClick);

      return () => button.removeEventListener('click', handleClick);
    }
  });
});
```

This prevents duplicate event listeners when navigating between pages and provides a cleanup point for page-specific instances. It does not automatically re-execute WordPress-enqueued scripts; asset loading and script dependency management are a separate phase.

== AJAX and REST requests ==

WP Swup does not intercept `fetch()`, XMLHttpRequest, jQuery AJAX, WordPress REST API calls, or `admin-ajax.php` requests. Links pointing to WordPress REST and AJAX endpoints, and URLs using `rest_route` or `wc-ajax`, are excluded from page navigation.

Use `WPSwupRequests.createScope()` for requests that belong to a page. Requests made through the scope's `fetch()` method are aborted automatically when that page leaves. The scope's `track()` method can track abortable requests such as jQuery jqXHR objects.

```js
window.addEventListener('wpswup:initialized', () => {
  window.WPSwupLifecycle.register({
    init() {
      const requests = window.WPSwupRequests.createScope();

      requests.fetch('/wp-json/my-plugin/v1/data')
        .then((response) => response.json())
        .then((data) => console.log(data))
        .catch((error) => {
          if (error.name !== 'AbortError') console.error(error);
        });

      // For jQuery AJAX:
      // requests.track(jQuery.get('/wp-admin/admin-ajax.php?action=my_action'));

      return () => requests.abort();
    }
  });
});
```

Pass `{ persistent: true }` to `createScope()` only for requests that must survive page navigation. Such scopes are not automatically aborted; call `abort()` when they are no longer needed. Fetch-based request lifecycle events are dispatched as `wpswup:request-start`, `wpswup:request-end`, `wpswup:request-abort`, `wpswup:request-error`, and `wpswup:request-scope-abort`.

The request manager is opt-in. It does not monkey-patch global `fetch`, XMLHttpRequest, or jQuery, so unrelated plugin and background requests retain their normal behavior.

== Forms and WooCommerce ==

The official Swup Forms plugin is disabled by default and uses an opt-in selector. Enable it and mark simple forms with `data-swup-form`; unmarked forms continue to submit natively. The plugin is intended for simple search and contact forms. Keep file uploads, payment submissions, and other complex form flows native unless they are explicitly implemented and tested for Swup.

When WooCommerce is active, WP Swup:
* Leaves add-to-cart links to WooCommerce's own handlers.
* Uses full browser navigation for Cart, Checkout, and My Account routes and their endpoint paths.
* Re-initializes newly inserted variable-product forms and product galleries after page assets load.
* Requests a legacy mini-cart fragment refresh after navigation when the cart-fragments script and widget are present.
* Exposes `wpswup:woocommerce-ready` after the compatibility refresh.

WooCommerce Blocks continue to use their own Store API and native block event handling. The adapter does not replace WooCommerce's AJAX or Store API implementation.

== Official themes ==

WP Swup bundles the three official Swup v4 themes locally. Choose one theme from **Settings > WP Swup > Core**; only one theme can be active at a time. Choose **None (custom CSS)** to disable the bundled themes and provide your own transition styles.

* **Fade** fades the configured main element in and out. By default, the first configured content container is animated; optionally override it with Theme element selector.
* **Slide** slides and fades the configured main element. Configure its selector and optionally reverse the direction.
* **Overlay** slides a transition overlay over the page. Choose its direction (right, left, bottom or top).

The theme packages include their animation styles in the local production bundle. The themes use Swup's `swup-transition-*` animation classes and set the appropriate animation selector. For visual customization, override their CSS custom properties: `--swup-fade-theme-duration`, `--swup-slide-theme-translate`, `--swup-slide-theme-duration-fade`, `--swup-slide-theme-duration-slide`, `--swup-overlay-theme-color`, `--swup-overlay-theme-duration`, `--swup-overlay-theme-delay`, `--swup-overlay-theme-scale`, and `--swup-overlay-theme-skew`.

== Analytics integrations ==

WP Swup bundles the official Swup GA, GTM and Matomo integrations. Each integration is disabled by default and has its own settings tab.

* Google Analytics supports an existing `gtag.js` installation (requires the GA4 Measurement ID) or the legacy `analytics.js` `window.ga` API.
* Google Tag Manager pushes a `VirtualPageview` event with `virtualPageURL` and `virtualPageTitle` to the existing `dataLayer`. Configure a matching Custom Event trigger in GTM.
* Matomo pushes `setDocumentTitle`, `setCustomUrl` and `trackPageView` commands to the existing `_paq` queue.

The initial page view is not sent by these integrations; the existing tracking snippet handles it. WP Swup does not inject Google or Matomo tracking scripts, create tracking containers, or configure consent. Keep only one integration responsible for a given analytics destination: for example, do not enable both GA and GTM when your GTM container already sends the same GA4 page view, or visits may be counted twice. GA and Matomo can be enabled together when both destinations are intentionally used.

== Compatibility and automated tests ==

The WordPress/Playwright suite covers:
* All 13 official plugin constructors, all 3 official theme constructors, and GA, GTM and Matomo integration constructors.
* Virtual page-view payloads for `gtag.js`, Google Tag Manager `dataLayer` and Matomo `_paq`.
* WordPress dependency ordering, jQuery and jQuery plugin availability, localized data, inline scripts and page-specific theme scripts.
* Duplicate script prevention when navigating away and back.
* REST requests, page-scoped fetch cancellation, and tracked jQuery AJAX cancellation.
* Opt-in Swup form submission.
* WooCommerce add-to-cart and sensitive-route exclusions, variable-product/gallery reinitialization, and mini-cart fragment refresh.
* A generated test theme and MU plugin fixture, in addition to the WordPress integration environment.

== License ==

WP Swup is licensed under GPL-2.0-or-later. Swup and its official plugins are distributed under their respective MIT licenses. See licenses/THIRD-PARTY-LICENSES.md.


== Changelog ==

= 2.4.1 =
* Replaced the Enqueue Manager JSON editor with a repeatable, accessible rules table and dependent WordPress hierarchy selectors.
* Added a compact accordion layout for Compatibility Assistant page reviews.
* Improved Persian translations and Enqueue Manager rule validation coverage.

= 2.3.0 =
* Added Compatibility Assistant with same-site page discovery, WordPress asset manifest inspection, persistent manual review status and issue-specific troubleshooting guidance.
* Added a separate compatibility report option; scans remain read-only and never change asset policies automatically.
* Added Persian translations for the assistant interface.

= 2.2.0 =
* Added sortable columns to the Asset Manager and Dependency Inspector.
* Added recursive discovery of CSS @import dependencies in linked and inline stylesheets.
* Added a dedicated Dependency Inspector for discovered stylesheet relationships.
* Moved documentation to a dedicated admin page with vertical navigation tabs.
* Added detailed PHP and JavaScript lifecycle guides and bundled the official Swup lifecycle diagram locally.
* Updated Persian translations and version metadata.

= 2.1.0 =
* Add a frontend asset scanner and per-handle asset policies.
* Add WordPress script and stylesheet policy attributes, stylesheet persistence and resource preloads.
