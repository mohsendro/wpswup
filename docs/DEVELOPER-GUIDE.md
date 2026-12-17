# WP Swup — Developer Guide

For WordPress theme authors, plugin developers and implementers integrating custom JavaScript with WP Swup.

## Runtime model

Swup intercepts eligible same-origin links, fetches destination HTML and replaces configured containers. The browser document is not recreated. Global JavaScript state remains alive, but DOM nodes inside replaced containers are new nodes.

- Do not expect DOMContentLoaded or window.load on every navigation.
- Remove event listeners attached to old page elements.
- Initialize widgets for destination elements.
- Cancel requests owned by the outgoing page.
- Server-rendered HTML remains the source of truth for each route.

## Excluding navigation

Core setting Ignore navigation selectors accepts one CSS selector per line. Default: [data-no-swup].

~~~html
<a href="/checkout/" data-no-swup>Checkout</a>
<div class="legacy-widget">
  <a href="/legacy-route/">Use native navigation</a>
</div>
~~~

WordPress admin/login, REST/AJAX endpoints, WooCommerce add-to-cart and sensitive store routes have built-in exclusions.

## Customize before initialization

Load custom code before the WP Swup bundle. The wpswup:before-init event exposes mutable Swup options and plugin/theme constructors.

~~~js
window.addEventListener('wpswup:before-init', (event) => {
  const { options, constructors, themes, plugins } = event.detail;

  options.resolveUrl = (url) => url;
  options.skipPopStateHandling = (popstateEvent) =>
    popstateEvent.state?.source !== 'swup';

  options.hooks = {
    'visit:start': (visit) => console.log('Visit started', visit)
  };

  // Optional: plugins.push(new MySwupPlugin());
});
~~~

Use callback signatures supported by installed Swup v4. Callback-valued options such as resolveUrl, skipPopStateHandling and hooks belong in JavaScript, not serialized WordPress settings.

Other window events: wpswup:initialized (event.detail.swup is the instance) and wpswup:error (event.detail.error).

Server-side integrations can use wpswup_swup_options, wpswup_plugins_config and wpswup_config filters.

## Lifecycle events

WP Swup dispatches these custom events on document:

| Event | When to use it |
| --- | --- |
| wpswup:before-request | Before the destination request. |
| wpswup:page-leave | Current page is leaving; abort requests and release resources. |
| wpswup:before-content-replace | Immediately before containers are replaced. |
| wpswup:content-replaced | New destination content has been inserted. |
| wpswup:assets-loaded | Destination WordPress scripts have been processed. |
| wpswup:asset-error | A destination script failed to load. |
| wpswup:page-ready | Destination assets and page modules are ready. |
| wpswup:transition-complete | Navigation and animations have completed. |

Event detail may contain swup, visit, from and to where available. Prefer the lifecycle manager for page-specific modules.

## Recommended lifecycle manager

Register page-specific behavior once. Return a cleanup callback from init; it runs before outgoing content is removed. Registration returns an unregister function.

~~~js
window.addEventListener('wpswup:initialized', () => {
  const unregister = window.WPSwupLifecycle.register({
    init({ to }) {
      const button = document.querySelector('[data-page-action]');
      if (!button) return;

      const onClick = () => console.log('Current destination:', to);
      button.addEventListener('click', onClick);

      return () => button.removeEventListener('click', onClick);
    }
  });

  // Call unregister() when this global integration is no longer needed.
});
~~~

Use cleanup to destroy sliders, editors, maps, observers and third-party widget instances. Avoid registering the same module repeatedly on every navigation.

## WordPress script loading

Enqueue scripts with wp_enqueue_script() and declare dependencies. WP Swup's built-in asset manager recognizes WordPress script handles (script tag IDs ending in -js), loads missing destination scripts and preserves dependency order. It also applies changed localized -js-extra data.

It does not re-execute arbitrary script tags without WordPress handle IDs. Prefer lifecycle registration for page modules. The official Swup Scripts plugin is an alternative re-evaluation strategy; do not let both systems process the same assets.

The Head plugin updates destination stylesheets and metadata. Stylesheets are awaited by default; change awaitAssets only after checking for flashes of unstyled content.

## Page-scoped AJAX and REST requests

WP Swup does not globally patch fetch, XMLHttpRequest or jQuery. REST and AJAX calls are separate from document navigation.

~~~js
window.addEventListener('wpswup:initialized', () => {
  window.WPSwupLifecycle.register({
    init() {
      const requests = window.WPSwupRequests.createScope();

      requests.fetch('/wp-json/my-plugin/v1/data')
        .then((response) => response.json())
        .then((data) => renderWidget(data))
        .catch((error) => {
          if (error.name !== 'AbortError') console.error(error);
        });

      // For jQuery AJAX: requests.track(jQuery.get(url));
      return () => requests.abort();
    }
  });
});
~~~

- scope.fetch() creates a fetch request linked to the scope's AbortController.
- scope.track() tracks abortable request objects such as jQuery jqXHR.
- The scope is aborted on page leave.
- createScope({ persistent: true }) survives navigation; manually call abort() when finished.

Request lifecycle events: wpswup:request-start, wpswup:request-end, wpswup:request-abort, wpswup:request-error and wpswup:request-scope-abort.

## Forms and WooCommerce

Forms is opt-in. Default selector: form[data-swup-form]. Do not opt in payment, upload, multi-step or security-sensitive forms unless the entire flow is designed for asynchronous submission.

WooCommerce compatibility leaves add-to-cart actions to WooCommerce and uses full browser navigation for Cart, Checkout and My Account routes. Variable product forms, galleries and legacy mini-cart fragments receive supported refresh behavior. Test active WooCommerce extensions.

## Analytics

GA, GTM and Matomo integrations track virtual page views after Swup navigation using existing global trackers. They do not inject tracking code or handle the initial page view. Avoid duplicate GA4 page views when a GTM container already tracks them.

## Debugging integration conflicts

1. Reproduce on staging with browser DevTools open.
2. Inspect the Swup HTML request and confirm the destination contains all configured containers.
3. Enable Debug and review console output.
4. Disable one optimization, cache, consent or script-management feature at a time.
5. Check that page scripts initialize once and old event listeners are cleaned up.
6. Exclude routes that require full-document navigation.
7. Re-test Back/Forward, mobile navigation, forms and WooCommerce journeys.

## Upstream references

- [Swup documentation](https://swup.js.org/)
- [Swup options](https://swup.js.org/options/)
- [Swup hooks](https://swup.js.org/hooks/)
- [Swup plugins](https://swup.js.org/plugins/)
- [Swup themes](https://swup.js.org/themes/)
