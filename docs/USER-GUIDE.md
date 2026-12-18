# WP Swup — Site Owner Guide

## What is Swup?

Swup is a progressive page-navigation library. When a visitor follows an eligible same-site link, Swup requests the destination HTML, replaces configured content containers, updates the browser URL and runs the transition. WordPress still generates each page on the server. Swup enhances navigation; it does not turn WordPress into a headless application.

WP Swup bundles Swup v4, supported official plugins and official transition themes locally. Site owners do not need a CDN, Node.js or npm on the production server.

## Requirements and preparation

- WordPress 6.2+ and PHP 7.4+.
- A theme with a stable content wrapper on all pages intended for Swup navigation.
- A backup and a staging site before enabling transitions on production.
- No cache, security or optimization rule blocking the HTML requests made by Swup.

The default content container is main. Confirm that the selector exists in every destination response. If templates use different wrappers, choose a shared wrapper or keep incompatible routes on native navigation.

## Install and configure

1. Install and activate WP Swup.
2. Open Settings → WP Swup → Core.
3. Enable frontend page transitions.
4. Set Content containers to the common wrapper selector. Start with main.
5. Choose Fade, Slide or Overlay. Choose None if you supply custom CSS.
6. Save settings and clear WordPress, host and CDN caches.
7. Test links across the homepage, archives, posts, pages and search results.
8. Enable optional plugins one at a time and repeat the test.

## Official transition themes

- **Fade:** fades the selected main element.
- **Slide:** slides the selected main element and supports a reversed direction.
- **Overlay:** animates a colored overlay; choose its direction.
- **None:** leaves animation styling to your own CSS.

Theme packages and styles are bundled locally. Fade and Slide use Theme element selector; when blank, WP Swup uses the first configured content container. Overlay uses its own direction setting.

## Core settings

- **Content containers:** CSS selectors Swup replaces. Each selector should exist in every destination response.
- **Ignore navigation selectors:** links inside matching elements use normal browser navigation. Enter one selector per line. Default: [data-no-swup].
- **Link selector:** links Swup may intercept. Default: a[href].
- **Animation selector:** selector Swup watches to detect the end of CSS animations.
- **Page cache:** keeps fetched pages in memory for faster repeat visits.
- **Animate browser history:** enables transitions for Back/Forward navigation.
- **Current-page links:** choose scrolling or a new navigation when the current page link is clicked.
- **Animation scope:** controls whether animation classes apply to the document or content containers.
- **Native View Transitions:** uses the browser API where supported.
- **Request timeout:** zero disables the configured timeout.
- **Request headers:** JSON object of headers sent with Swup page requests.

WordPress admin, login, REST API, AJAX and sensitive WooCommerce routes are excluded automatically. These safeguards cannot be removed through custom ignore selectors.

## Optional plugins

Each integration has its own settings tab. Enable only what the site needs.

- **Accessibility:** page announcements, focus handling and reduced-motion support.
- **Body Class:** updates body classes and selected HTML attributes.
- **Debug:** logs diagnostics; use during troubleshooting, then disable on production.
- **Forms:** opt-in form navigation. Default selector: form[data-swup-form]. Unmarked forms remain native.
- **Fragment:** replaces selected fragments when URL rules match.
- **Head:** updates page title, metadata, HTML attributes and destination stylesheets.
- **JavaScript animations / Parallel:** advanced animation behavior.
- **Preload:** preloads links on hover, touch or visibility.
- **Progress Bar:** displays request progress.
- **Route Name:** adds route classes based on URL patterns.
- **Scripts:** alternative script re-evaluation behavior; do not overlap it with the built-in WordPress asset manager for the same files.
- **Scroll:** configures animated scrolling and nested scroll containers.
- **Google Analytics, Google Tag Manager and Matomo:** send virtual page views to trackers already installed on the site.

## Page-specific CSS and JavaScript

WP Swup's **Head** integration automatically adds stylesheets present in the destination page and removes page-specific stylesheets that are no longer needed. Enqueue CSS conditionally with WordPress for the relevant template or post type. Keep **Persist all orphaned assets** disabled for ordinary page styles; use **Persist selected tags** only for styles injected dynamically by third-party libraries that must stay global. **Wait for stylesheets to load** helps avoid showing a page before its CSS is ready.

The **Scripts** integration is optional and uses safe opt-in mode by default. WP Swup's asset manager re-evaluates only script tags explicitly marked with data-swup-reload-script, while keeping other WordPress assets one-time. Keep vendor/library files such as Fancybox and Swiper unmarked so they are not initialized more than once. Page-specific widgets should use the developer Lifecycle API for initialization and cleanup. Disabling opt-in activates the official global Scripts plugin and is intended only as a legacy fallback.

## Forms, payments and WooCommerce

The Forms integration is opt-in. Mark only simple forms that have been tested with asynchronous navigation. Keep file uploads, payment gateways, complex multi-step forms and authentication flows on native browser navigation unless their complete flow has been specifically implemented and tested.

When WooCommerce is active, WP Swup leaves add-to-cart behavior to WooCommerce and uses full browser navigation for Cart, Checkout and My Account routes. Test product variations, galleries, payment, shipping and account extensions on staging.

## Analytics setup

The integrations do not inject tracking scripts, create containers or configure consent. They expect existing trackers:

- **Google Analytics:** existing gtag.js (enter the GA4 Measurement ID) or legacy analytics.js.
- **Google Tag Manager:** pushes a VirtualPageview event with virtualPageURL and virtualPageTitle to the existing dataLayer. Configure a matching Custom Event trigger in GTM.
- **Matomo:** pushes setDocumentTitle, setCustomUrl and trackPageView to the existing _paq queue.

The initial page view is handled by the existing tracking snippet. Do not enable GA integration if GTM already sends the same GA4 page view, or analytics may be duplicated.

## Site acceptance checklist

- [ ] Navigate between homepage, archives, posts, pages and search results.
- [ ] Back and Forward update URL, title, body classes and scroll position.
- [ ] Menus, modals, tabs, sliders and JavaScript widgets work after navigation.
- [ ] Contact and search forms handle validation, success and error states.
- [ ] Downloads, external links, login, payment and sensitive flows use native navigation.
- [ ] WooCommerce product, cart, checkout and account journeys work.
- [ ] Analytics records exactly one virtual page view per navigation.
- [ ] Tests pass with production cache, optimization, security and consent plugins enabled.
- [ ] Keyboard navigation and reduced-motion preferences remain usable.

## Troubleshooting

**A link causes a full page load:** check Link selector, same-origin URL and Ignore navigation selectors. Some routes are intentionally excluded.

**The destination is blank or navigation is cancelled:** confirm every configured container exists in the destination HTML. Inspect the browser console and Network panel. Temporarily disable minification and cache layers to isolate conflicts.

**A widget works only after manual refresh:** its initialization probably runs only on the first document load. Use the developer lifecycle API or ask the theme/plugin author to support Swup navigation.

**A form or checkout flow breaks:** keep it native by adding a selector to Ignore navigation selectors. Do not force SPA navigation on critical flows that have not been tested.

**Need diagnostics:** enable Debug temporarily, reproduce the issue, inspect the console and disable Debug again on production.

## Learn more

- [Swup documentation](https://swup.js.org/)
- [Swup options](https://swup.js.org/options/)
- [Swup plugins](https://swup.js.org/plugins/)
- [Swup themes](https://swup.js.org/themes/)
- [Developer guide](DEVELOPER-GUIDE.md)
