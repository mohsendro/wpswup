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
* JSON configuration for the core and plugin-specific options.
* WordPress translation support.
* Production bundle generated before distribution. Site owners do not need Node.js or npm.

== Installation ==

1. Upload the plugin folder to /wp-content/plugins/wpswup/ or install the ZIP.
2. Activate WP Swup.
3. Open Settings > WP Swup.
4. Keep the content container selector aligned across pages. The default is the main element.
5. Configure transitions and enable the required plugins.

== Development ==

Node.js is only required by contributors who build the frontend bundle.

1. Run npm install.
2. Run npm run build.
3. Commit assets/dist/wpswup.js with the plugin source.

The GitHub Actions workflow builds and commits the production bundle on the rebuild branch.

== License ==

WP Swup is licensed under GPL-2.0-or-later. Swup and its official plugins are distributed under their respective MIT licenses.
