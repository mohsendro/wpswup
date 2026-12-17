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
* All settings are stored as one serialized array in a single `wp_options` row (`wpswup_settings`).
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

== License ==

WP Swup is licensed under GPL-2.0-or-later. Swup and its official plugins are distributed under their respective MIT licenses. See licenses/THIRD-PARTY-LICENSES.md.
