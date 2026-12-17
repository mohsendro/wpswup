=== WP Swup ===
Contributors: mohsen
Tags: swup, spa, page-transitions, ajax
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Modular page transitions for WordPress, powered by Swup 4 and its 13 official plugins.

== Description ==

WP Swup integrates the Swup page transition library with WordPress. The frontend runtime and all official plugins are bundled locally; no CDN is used.

Features:
* Swup v4 core.
* All 13 official Swup plugins, independently configurable.
* WordPress Settings API.
* JSON configuration for core and plugin-specific options.
* WordPress translation support with a Persian fa_IR catalog.
* Schema-driven settings controls for Swup core and all 13 official plugins.
* Core settings and each official plugin have their own WordPress admin tab.
* Settings are stored as 14 serialized `wp_options` rows: one for core and one for each of the 13 official plugins.
* Existing installations are migrated automatically from the previous combined `wpswup_settings` option.
* Production bundle generated before distribution. Site owners do not need Node.js or npm.
* WordPress admin and login routes are excluded from intercepted navigation.

== Installation ==

1. Upload the plugin folder to /wp-content/plugins/wpswup/ or install the ZIP.
2. Activate WP Swup.
3. Open Settings > WP Swup.
4. Ensure the configured content container selector exists on every frontend page. The default is main.
5. Configure transitions and enable the required plugins.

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

The event detail contains options, plugin constructors, and the instantiated plugin list. The bundle also dispatches wpswup:initialized and wpswup:error events.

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

The built-in asset manager detects WordPress-enqueued script tags in the destination document, loads scripts that are not already present, and preserves the dependency order emitted by WordPress. It applies destination WordPress inline `-js-extra` localized data when its contents change, while avoiding repeated execution of already-loaded external scripts and unchanged before/after inline code.

The asset manager handles WordPress script handles (script tag IDs ending in `-js`). It does not reload arbitrary script tags without WordPress handle IDs. If the official Swup Scripts plugin is enabled, the built-in manager automatically stands down to prevent both systems from executing the same scripts. Choose one script-management strategy.

Page-specific code should preferably use `WPSwupLifecycle.register()` rather than relying on a global script being executed again.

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

== License ==

WP Swup is licensed under GPL-2.0-or-later. Swup and its official plugins are distributed under their respective MIT licenses. See licenses/THIRD-PARTY-LICENSES.md.
