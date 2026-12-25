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

Enqueue scripts with wp_enqueue_script() and declare dependencies. WP Swup's built-in asset manager recognizes WordPress script handles (script tag IDs ending in -js), loads missing destination scripts once and preserves dependency order. It also applies changed localized -js-extra data.

**Keep vendor libraries global and load them once.** Libraries such as Fancybox, Swiper, Bootstrap, maps SDKs and analytics clients often define global classes or non-configurable properties. Do not mark their vendor files for re-evaluation. Initialize or destroy the page-specific widget instance through WPSwupLifecycle instead.

The Scripts setting's recommended opt-in mode is enabled by default in WP Swup and is handled by the built-in asset manager. In Settings → WP Swup → Scripts, keep **Only reload scripts marked data-swup-reload-script** enabled. Only scripts explicitly marked with that attribute are re-evaluated from the destination document, in document/dependency order; all other WordPress assets remain loaded once. In this mode WP Swup does not instantiate the official Swup Scripts plugin, avoiding competing script runners. Global re-evaluation (opt-in disabled) is a legacy fallback: the official Scripts plugin is used and the built-in asset manager stands down.

Mark only a page initializer that is safe to run again — never the vendor library itself. For a WordPress-enqueued handle, add the marker conditionally:

~~~php
add_filter( 'wp_script_attributes', function ( $attributes ) {
    if ( 'my-page-initializer-js' === ( $attributes['id'] ?? '' ) ) {
        $attributes['data-swup-reload-script'] = true;
    }
    return $attributes;
} );
~~~

Use the marker on an inline script tag in a page template in the same way. Scripts Plugin's head/body toggles limit which areas are scanned. WP Swup marks its own bootstrap with data-swup-ignore-script so it is never re-evaluated.

### Page-specific stylesheets

Use wp_enqueue_style() conditionally in WordPress for each template, post type or route. The Head plugin compares the destination document's head, adds newly required stylesheets, removes orphaned page-specific stylesheets and can wait for new stylesheets before the transition completes. Keep **Persist all orphaned assets** disabled for normal page-specific CSS. Use **Persist selected tags** only for third-party styles injected into the head that must remain global, for example the selector style[data-keep-style]. The **Wait for stylesheets to load** option is enabled by default to reduce flashes of unstyled content.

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


## Asset Manager

Open **Settings → WP Swup → Smart asset manager** and scan representative same-origin frontend URLs. WP Swup adds a small JSON manifest to each frontend response, generated from WordPress's script and style registries after the page template has rendered. This lets the scanner identify assets that were registered globally with `wp_register_style()` / `wp_register_script()` but only enqueued conditionally by a rendered component/module. It also records the registered WordPress dependency handles for scripts and styles, including their recursive dependency trees, and stores policies separately from Swup core/plugin options.

JavaScript policies:
- **Once**: use the built-in WordPress asset manager; load a handle once and preserve dependency order.
- **Ignore**: load the handle once if first encountered, then do not re-evaluate it if its source changes on later pages.
- **Reload**: re-evaluate that script on each destination visit. Use only for initializers explicitly safe to run repeatedly; never use for vendor libraries by default.
- **Reinitialize**: keep the script loaded once and initialize/destroy its page widget through WPSwupLifecycle.
- **Preload**: add a resource preload hint for scanned pages and still load the script once when needed.

Stylesheet policies:
- **Page-specific**: let the Head plugin add/remove destination stylesheets.
- **Persist**: mark the stylesheet for Head plugin persistence.
- **Preload**: emit a preload hint for the scanned page and let normal stylesheet loading apply it.

The scanner is intentionally conservative. It discovers assets enqueued by WordPress for URLs that you scan, plus recursively discovered CSS `@import` files. It cannot see runtime-injected scripts, JavaScript dynamic imports, shadow DOM resources, or conditional states not represented by the scanned URLs. CSS imports are tracked as URL dependencies, not as independent WordPress handles. Cross-origin stylesheets may be blocked from inspection by CORS. Re-scan after changing plugins, themes, page templates or component enqueue logic. The scanner performs same-origin GET requests from the administrator's browser; it does not crawl external pages.

The reinitialize policy is a lifecycle instruction, not a script reload. Register modules once and return a cleanup callback:

~~~js
window.addEventListener('wpswup:initialized', () => {
  window.WPSwupLifecycle.register({
    init() {
      const root = document.querySelector('.my-widget');
      if (!root) return;
      const instance = createWidget(root);
      return () => instance.destroy();
    }
  });
});
~~~

Do not choose Reload for libraries that define globals or non-configurable properties. This includes many carousel, lightbox, maps and analytics vendor bundles.

## Navigation modes and full-document compatibility

The default Container mode preserves the document runtime and replaces the configured body containers. Multiple selectors are supported. Use the existing Ignore navigation selectors setting or data-no-swup for routes that must use native browser navigation.

WPSwup does not replace the html or body element as an ordinary Swup container. Replacing those roots can conflict with Swup document bookkeeping, event listeners, focus/scroll state and plugin lifecycle. For broad theme compatibility, configure multiple body containers and enable the Head and Body Class plugins. A true browser-runtime reset requires native navigation; a future full-document adapter must be separately implemented and tested rather than treating html as a normal container.


## Custom non-link navigation triggers

WP Swup can also navigate when a configured non-anchor control is activated. In **Settings → WP Swup → Core**, add one CSS selector per line under **Custom navigation triggers**. This is opt-in and does not change the default anchor-link behavior.

For a button or custom element, provide a destination using `data-swup-to` (preferred) or `data-url`:

```html
<button type="button" class="open-search-results" data-swup-to="/search/?s=valve">
  Search
</button>
```

A GET form can be selected directly; WP Swup serializes its successful controls into the form action URL and performs a Swup visit. POST forms, file uploads, external URLs, links, disabled controls and modified clicks are left to the browser or their existing integration.

Example selectors:

```css
.open-search-results
#catalog-search-button
[data-swup-to]
form[data-swup-navigate]
```

For dynamic search forms, prefer selecting the form itself (for example `form[data-swup-navigate]`). The form must use GET. For custom buttons, set `data-swup-to` or `data-url` to a same-origin URL. This feature navigates to a page; it does not turn arbitrary elements into Swup content containers. The configured content container still needs to exist on both pages.


## Compatibility Assistant

The administrator-facing Compatibility Assistant is available from **Settings → WP Swup → Compatibility Assistant**. It discovers same-origin pages by following links from user-supplied starting URLs (maximum 100 pages and two link levels), reads the WordPress `#wpswup-asset-manifest` when present, and stores the site's review status and issue notes in the separate `wpswup_assistant_report` option.

The assistant is intentionally human-assisted: it cannot reliably determine whether a visual layout, slider, menu, popup or form behaves correctly just by parsing HTML. Site owners open each discovered URL, test it after an internal Swup visit and after a full browser refresh, then mark the result and select an issue category. It provides contextual troubleshooting guidance and lists the detected stylesheets or scripts. Scanning is read-only and does not automatically change Asset Manager policies, add persistent DOM attributes, or modify theme/plugin files.

The report is private WordPress option data and is not printed into public page markup. A fresh scan preserves existing review status for URLs that were already in the report. The assistant only inspects same-origin HTML pages; authentication-protected, dynamically generated, unlinked or otherwise inaccessible routes may need to be added as starting URLs or checked manually. The asset manifest remains limited to WordPress-enqueued resources and does not include every runtime-injected asset.


## Enqueue Manager

The Enqueue Manager is separate from the Swup Asset Manager. It changes how WordPress-registered assets are printed; Asset Manager continues to control how Swup treats already-rendered assets during client-side navigation.

The runtime lets normal theme and plugin enqueue callbacks run first. It then evaluates saved rules at the end of `wp_enqueue_scripts` and again immediately before WordPress prints scripts/styles. The second pass is important for component-driven themes that call `wp_enqueue_style()` or `wp_enqueue_script()` while rendering a module.

Rules are stored in the separate `wpswup_enqueue_settings` option. The admin interface provides a repeatable table rather than requiring users to write JSON. Choose the asset target, action, placement and query scope; dependent selectors then expose the relevant post type, taxonomy, post, term or author. Rules are ordered: the first enabled rule whose target and WordPress query conditions match an asset wins. Internally, a rule contains:

- `type`: `script`, `style` or `both`.
- `target`: `handle:<registered-handle>`, `url:<absolute-url>` or `path:/absolute/url/path`.
- `action`: `keep` or `dequeue`.
- `location`: `head`, `body-start` or `footer`.
- `strategy`: `normal`, `defer` or `async` for scripts.
- `conditions.scope`: `global`, `front_page`, `blog_home`, `singular`, `post_type_archive`, `taxonomy`, `category`, `tag`, `author`, `date`, `search`, `404`, `archive`, `woocommerce_shop`, `woocommerce_product`, `woocommerce_product_taxonomy`, `woocommerce_cart`, `woocommerce_checkout` or `woocommerce_account`.

For singular rules, optional `post_type` and `post_id` narrow the match. Taxonomy rules accept `taxonomy` and `term`; category/tag rules accept `term`; author rules accept an author ID. The manager preserves WordPress registered dependencies and only dequeues an asset when a matching explicit rule requests it.

Example of the saved internal representation (users do not need to enter this JSON):

```json
[
  {
    "type": "script",
    "target": "handle:gallery",
    "action": "keep",
    "location": "footer",
    "strategy": "defer",
    "conditions": { "scope": "singular", "post_type": "page", "post_id": 42 }
  },
  {
    "type": "style",
    "target": "path:/wp-content/themes/site/assets/product.css",
    "action": "keep",
    "location": "head",
    "conditions": { "scope": "taxonomy", "taxonomy": "product_cat", "term": "valves" }
  }
]
```

The Direct HTML Asset scanner compares stylesheet links and external script tags in selected pages against the WordPress enqueue manifest. It reports unmatched tags as warnings. It does not rewrite them: markup printed directly by a theme/plugin is outside the WordPress dependency queues. Convert such tags to `wp_register_*`/`wp_enqueue_*` calls before applying Enqueue Manager rules.

WordPress prints normal styles in `wp_head`; styles enqueued after that hook cannot be retroactively inserted into the head. A body-start rule works only for assets queued before `wp_body_open()`. Assets enqueued later during module rendering fall back to the footer, as do body-start assets when a theme does not call `wp_body_open()`. For deterministic head placement, register/enqueue the stylesheet before `wp_head`.
