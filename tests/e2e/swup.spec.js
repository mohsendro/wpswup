import { test, expect } from '@playwright/test';

test('Swup navigates between WordPress pages without a full reload and updates document metadata', async ({ page }) => {
	await page.goto('/');
	await expect(page.getByRole('heading', { name: 'WP Swup E2E A Content', exact: true })).toBeVisible();
	await page.waitForFunction(() => Boolean(window.WPSwup));
	await expect(page.locator('#wpswup-js')).toHaveAttribute('data-swup-ignore-script', '');

	const initialTitle = await page.title();
	const initialBodyClass = await page.locator('body').getAttribute('class');
	await page.evaluate(() => { window.__wpswupInitialInstance = window.WPSwup; });

	await page.locator('#wpswup-next').click();
	await expect(page).toHaveURL(/wpswup-e2e-b/);
	await expect(page.getByRole('heading', { name: 'WP Swup E2E B Content', exact: true })).toBeVisible();
	await expect.poll(() => page.title()).not.toBe(initialTitle);
	await expect.poll(() => page.locator('body').getAttribute('class')).not.toBe(initialBodyClass);
	expect(await page.evaluate(() => window.WPSwup === window.__wpswupInitialInstance)).toBe(true);

	const exclusions = await page.evaluate(() => {
		const noSpa = document.createElement('a');
		noSpa.setAttribute('data-no-swup', '');
		const externalLink = document.createElement('a');
		externalLink.className = 'external-link';
		const addToCart = document.querySelector('#wpswup-add-to-cart');
		return {
			admin: window.WPSwup.options.ignoreVisit('/wp-admin/', {}),
			login: window.WPSwup.options.ignoreVisit('/wp-login.php', {}),
			rest: window.WPSwup.options.ignoreVisit('/wp-json/wp/v2/posts', {}),
			restQuery: window.WPSwup.options.ignoreVisit('/?rest_route=/wp/v2/posts', {}),
			adminAjax: window.WPSwup.options.ignoreVisit('/wp-admin/admin-ajax.php?action=test', {}),
			cart: window.WPSwup.options.ignoreVisit('/cart/', {}),
			checkoutEndpoint: window.WPSwup.options.ignoreVisit('/checkout/order-pay/123/', {}),
			accountEndpoint: window.WPSwup.options.ignoreVisit('/my-account/edit-account/', {}),
			addToCart: window.WPSwup.options.ignoreVisit('/?add-to-cart=123', { el: addToCart }),
			dataAttribute: window.WPSwup.options.ignoreVisit('/target/', { el: noSpa }),
			externalClass: window.WPSwup.options.ignoreVisit('/target/', { el: externalLink }),
		};
	});
	expect(exclusions).toEqual({
		admin: true,
		login: true,
		rest: true,
		restQuery: true,
		adminAjax: true,
		cart: true,
		checkoutEndpoint: true,
		accountEndpoint: true,
		addToCart: true,
		dataAttribute: true,
		externalClass: true,
	});
});

test('Core callback options can be customized through the before-init event', async ({ page }) => {
	await page.addInitScript(() => {
		window.addEventListener('wpswup:before-init', (event) => {
			event.detail.options.resolveUrl = (url) => url;
			event.detail.options.skipPopStateHandling = (popstateEvent) => popstateEvent.state?.source !== 'swup';
			event.detail.options.hooks = { 'visit:start': () => { window.__wpswupHookCalled = true; } };
		});
	});
	await page.goto('/');
	await expect.poll(() => page.evaluate(() => Boolean(window.WPSwup))).toBe(true);
	const callbacks = await page.evaluate(() => ({
		resolveUrl: window.WPSwup.options.resolveUrl('/target/'),
		skipSwup: window.WPSwup.options.skipPopStateHandling({ state: { source: 'swup' } }),
		skipOther: window.WPSwup.options.skipPopStateHandling({ state: { source: 'other' } }),
		hook: typeof window.WPSwup.options.hooks['visit:start'],
		customSelectorPassedToSwup: Object.hasOwn(window.WPSwup.options, 'ignoreVisitSelectors'),
	}));
	expect(callbacks).toEqual({
		resolveUrl: '/target/',
		skipSwup: false,
		skipOther: true,
		hook: 'function',
		customSelectorPassedToSwup: false,
	});
});

test('Selected official Fade theme is bundled and registered with Swup', async ({ page }) => {
	await page.addInitScript(() => {
		window.addEventListener('wpswup:before-init', (event) => {
			window.__wpswupThemePlugins = event.detail.plugins.map((plugin) => plugin instanceof event.detail.themes.fade);
			window.__wpswupThemeConstructors = Object.keys(event.detail.themes).sort();
		});
	});
	await page.goto('/');
	await expect.poll(() => page.evaluate(() => window.__wpswupThemePlugins)).toContain(true);
	await expect.poll(() => page.evaluate(() => window.__wpswupThemeConstructors)).toEqual(['fade', 'overlay', 'slide']);
	await page.locator('#wpswup-next').click();
	await expect(page).toHaveURL(/wpswup-e2e-b/);
	await expect(page.getByRole('heading', { name: 'WP Swup E2E B Content', exact: true })).toBeVisible();
});

test('All official Swup plugins and analytics integration constructors are bundled', async ({ page }) => {
	await page.addInitScript(() => {
		window.addEventListener('wpswup:before-init', (event) => {
			window.__wpswupPluginConstructors = Object.keys(event.detail.constructors).sort();
		});
	});
	await page.goto('/');
	await expect.poll(() => page.evaluate(() => window.__wpswupPluginConstructors)).toEqual([
		'a11y', 'bodyClass', 'debug', 'forms', 'fragment', 'ga', 'gtm', 'head', 'js',
		'matomo', 'parallel', 'preload', 'progress', 'routeName', 'scripts', 'scroll',
	]);
});

test('Analytics integrations track virtual page views after Swup navigation', async ({ page }) => {
	await page.addInitScript(() => {
		window.__wpswupAnalytics = { gtag: [], dataLayer: [], matomo: [] };
		window.gtag = (...args) => window.__wpswupAnalytics.gtag.push(args);
		window.ga = (...args) => window.__wpswupAnalytics.ga = (window.__wpswupAnalytics.ga || []).concat([args]);
		window.dataLayer = [];
		const originalPush = window.dataLayer.push.bind(window.dataLayer);
		window.dataLayer.push = (event) => {
			window.__wpswupAnalytics.dataLayer.push(event);
			return originalPush(event);
		};
		window._paq = {
			push: (event) => window.__wpswupAnalytics.matomo.push(event),
		};
	});
	await page.goto('/');
	await expect.poll(() => page.evaluate(() => Boolean(window.WPSwup))).toBe(true);
	expect(await page.evaluate(() => window.__wpswupAnalytics)).toEqual({
		gtag: [], dataLayer: [], matomo: [],
	});
	await page.locator('#wpswup-next').click();
	await expect(page).toHaveURL(/wpswup-e2e-b/);
	await expect(page.getByRole('heading', { name: 'WP Swup E2E B Content', exact: true })).toBeVisible();

	const tracked = await page.evaluate(() => window.__wpswupAnalytics);
	const expectedUrl = new URL(page.url()).pathname + new URL(page.url()).search;
	const expectedTitle = await page.title();
	expect(tracked.gtag).toEqual([['config', 'G-TEST123', {
		page_title: expectedTitle,
		page_path: expectedUrl,
	}]]);
	expect(tracked.dataLayer).toEqual([{
		event: 'VirtualPageview',
		virtualPageURL: expectedUrl,
		virtualPageTitle: expectedTitle,
	}]);
	expect(tracked.matomo).toEqual([
		['setDocumentTitle', expectedTitle],
		['setCustomUrl', expectedUrl],
		['trackPageView'],
	]);
});

test('Core and each plugin have separate tabs and serialized options', async ({ page }) => {
	await page.goto('/wp-login.php');
	await page.locator('#user_login').fill('admin');
	await page.locator('#user_pass').fill('password');
	await page.locator('#wp-submit').click();
	await expect(page).toHaveURL(/wp-admin/);

	await page.goto('/wp-admin/options-general.php?page=wpswup&tab=core');
	await expect(page.locator('.nav-tab-active')).toHaveText('Core');
	const timeout = page.locator('input[name="wpswup_core_settings[swup][timeout]"]');
	await timeout.fill('2500');
	await page.locator('form[action="options.php"] input[type="submit"]').click();
	await page.waitForLoadState('domcontentloaded');

	await page.goto('/wp-admin/options-general.php?page=wpswup&tab=progress');
	await expect(page.locator('.nav-tab-active')).toHaveText('Progress Bar');
	const progress = page.locator('input[name="wpswup_plugin_progress_settings[enabled]"]');
	await progress.check();
	await page.locator('form[action="options.php"] input[type="submit"]').click();
	await page.waitForLoadState('domcontentloaded');

	await page.reload();
	await expect(progress).toBeChecked();

	// The progress plugin injects its own layout CSS and only appears after its delay.
	await page.route('**/wpswup-e2e-b/**', async (route) => {
		await new Promise((resolve) => setTimeout(resolve, 700));
		await route.continue();
	});
	await page.goto('/');
	await page.locator('#wpswup-next').click();
	const progressBar = page.locator('.swup-progress-bar');
	await expect(progressBar).toBeVisible();
	await expect.poll(() => progressBar.evaluate((element) => Number.parseFloat(getComputedStyle(element).width))).toBeGreaterThan(0);
	await expect(progressBar).toHaveCSS('height', '3px');
	await expect(page.getByRole('heading', { name: 'WP Swup E2E B Content', exact: true })).toBeVisible();
	await expect(progressBar).toHaveCount(0);

	await page.goto('/wp-admin/options-general.php?page=wpswup&tab=core');
	await expect(timeout).toHaveValue('2500');
});

test('Dedicated documentation screen provides site owner and developer guidance', async ({ page }) => {
	await page.goto('/wp-login.php');
	await page.locator('#user_login').fill('admin');
	await page.locator('#user_pass').fill('password');
	await page.locator('#wp-submit').click();
	await expect(page).toHaveURL(/wp-admin/);

	await page.goto('/wp-admin/options-general.php?page=wpswup-documentation');
	await expect(page.getByRole('heading', { name: 'WP Swup Documentation' })).toBeVisible();
	await expect(page.getByRole('button', { name: 'Working with WP Swup' })).toBeVisible();
	await expect(page.getByRole('button', { name: 'Enqueue Manager' })).toBeVisible();
	await expect(page.getByRole('button', { name: 'PHP plugin lifecycle' })).toBeVisible();
	await expect(page.getByRole('button', { name: 'JavaScript lifecycle' })).toBeVisible();
	await page.getByRole('button', { name: 'Enqueue Manager' }).click();
	await expect(page.locator('#wpswup-doc-enqueue')).toBeVisible();
});

test('Enqueue Manager provides repeatable rows and dependent WordPress condition selectors', async ({ page }) => {
	await page.goto('/wp-login.php');
	await page.locator('#user_login').fill('admin');
	await page.locator('#user_pass').fill('password');
	await page.locator('#wp-submit').click();
	await expect(page).toHaveURL(/wp-admin/);

	await page.goto('/wp-admin/options-general.php?page=wpswup&view=enqueue');
	await expect(page.locator('#wpswup-enqueue-rules')).toBeVisible();
	await expect(page.locator('textarea[name="wpswup_enqueue_settings[rules_json]"]')).toHaveCount(0);
	await expect(page.locator('[data-rule-row]')).toHaveCount(1);

	const firstRule = page.locator('[data-rule-row]').first();
	await firstRule.locator('[data-field="scope"]').selectOption('singular');
	const contentType = firstRule.locator('[data-field="context"]');
	await expect(contentType).toBeVisible();
	await contentType.selectOption('page');
	await expect(firstRule.locator('[data-field="item"]')).toBeVisible();

	await page.locator('#wpswup-enqueue-add').click();
	await expect(page.locator('[data-rule-row]')).toHaveCount(2);
});

test('Asset Manager passively collects enqueued, inline, direct HTML and imported assets', async ({ page }) => {
	await page.goto('/wp-login.php');
	await page.locator('#user_login').fill('admin');
	await page.locator('#user_pass').fill('password');
	await page.locator('#wp-submit').click();
	await expect(page).toHaveURL(/wp-admin/);

	// Keep fixture CDN requests deterministic and offline.
	await page.route('https://cdn.example.test/**', (route) => {
		const isStyle = route.request().url().split('?')[0].endsWith('.css');
		return route.fulfill({
			status: 200,
			contentType: isStyle ? 'text/css' : 'application/javascript',
			body: isStyle ? 'body { --wpswup-e2e-cdn-style: loaded; }' : 'window.__wpswupE2ECdnScript = true;',
		});
	});

	// A normal frontend visit populates the inventory through WordPress hooks.
	await page.goto('/wpswup-e2e-b/');
	const inventory = await page.evaluate(async () => (await fetch('/wp-json/wpswup-e2e/v1/inventory')).json());
	expect(inventory.scripts).toHaveProperty('wpswup-e2e-page');
	await page.goto('/wp-admin/options-general.php?page=wpswup&view=assets');

	await expect(page.locator('#wpswup-asset-table.wp-list-table')).toBeVisible();
	await expect(page.locator('#wpswup-inline-table.wp-list-table')).toBeVisible();
	await expect(page.locator('#wpswup-import-table.wp-list-table')).toBeVisible();
	await expect(page.locator('#wpswup-asset-table')).toContainText('wpswup-e2e-page');
	await expect(page.locator('#wpswup-asset-table')).toContainText('wpswup-e2e-external-inline-style');
	await expect(page.locator('#wpswup-asset-table')).not.toContainText('wp-block-library');
	await expect(page.locator('#wpswup-inline-table')).toContainText('wpswup-e2e-page');
	await expect(page.locator('#wpswup-inline-table')).toContainText('wpswup-e2e-external-inline-style');
	await expect(page.locator('#wpswup-import-table')).toContainText('page-import.css');
	await expect(page.locator('#wpswup-import-table')).toContainText('external.css');
	await expect(page.locator('#wpswup-inline-table')).toContainText('direct-html');
	await expect(page.locator('#wpswup-inline-table')).not.toContainText('wp-emoji-styles');
	await expect(page.locator('#wpswup-inline-table')).toContainText('wpswup-e2e-external-inline');
	await expect(page.locator('#wpswup-save-assets')).toBeVisible();
	await expect(page.locator('#wpswup-scan-assets')).toHaveCount(0);
	await expect(page.locator('#wpswup-scan-urls')).toHaveCount(0);

	const policy = page.locator('.wpswup-asset-policy[data-type="scripts"][data-handle="wpswup-e2e-page"]');
	await expect(policy).toHaveValue('once');
	await policy.selectOption('reinitialize');
	await page.locator('#wpswup-save-assets').click();
	await expect(page.locator('#wpswup-asset-status')).toHaveText('Asset policies saved.');
	await page.reload();
	await expect(page.locator('.wpswup-asset-policy[data-type="scripts"][data-handle="wpswup-e2e-page"]')).toHaveValue('reinitialize');

	const externalStylePolicy = page.locator('.wpswup-asset-policy[data-type="styles"][data-handle="wpswup-e2e-external-inline-style"]');
	await expect(externalStylePolicy).toHaveValue('page');
	await externalStylePolicy.selectOption('persist');
	await page.locator('#wpswup-save-assets').click();
	await expect(page.locator('#wpswup-asset-status')).toHaveText('Asset policies saved.');
	await page.reload();
	await expect(page.locator('.wpswup-asset-policy[data-type="styles"][data-handle="wpswup-e2e-external-inline-style"]')).toHaveValue('persist');
});

test('Compatibility Assistant renders WordPress list tables for routes and page reviews', async ({ page }) => {
	await page.goto('/wp-login.php');
	await page.locator('#user_login').fill('admin');
	await page.locator('#user_pass').fill('password');
	await page.locator('#wp-submit').click();
	await expect(page).toHaveURL(/wp-admin/);

	await page.goto('/wp-admin/options-general.php?page=wpswup&view=assistant');
	await expect(page.locator('#wpswup-assistant-structure-table.wp-list-table')).toBeVisible();
	await expect(page.locator('#wpswup-assistant-pages-table.wp-list-table')).toBeVisible();
	await expect(page.locator('#wpswup-assistant-failures-table.wp-list-table')).toHaveCount(1);
});

test('Lifecycle API dispatches transition events and cleans up page modules', async ({ page }) => {
	await page.addInitScript(() => {
		window.__wpswupLifecycle = { events: [], initCount: 0, destroyCount: 0 };

		[
			'before-request',
			'page-leave',
			'before-content-replace',
			'content-replaced',
			'transition-complete',
		].forEach((name) => {
			document.addEventListener('wpswup:' + name, () => {
				window.__wpswupLifecycle.events.push(name);
			});
		});

		window.addEventListener('wpswup:initialized', () => {
			window.__wpswupLifecycle.unregister = window.WPSwupLifecycle.register({
				init() {
					window.__wpswupLifecycle.initCount += 1;
					return () => {
						window.__wpswupLifecycle.destroyCount += 1;
					};
				},
			});
		});
	});

	await page.goto('/');
	await page.waitForFunction(() => window.__wpswupLifecycle?.initCount === 1);
	await page.locator('#wpswup-next').click();
	await expect(page).toHaveURL(/wpswup-e2e-b/);
	await expect(page.getByRole('heading', { name: 'WP Swup E2E B Content', exact: true })).toBeVisible();
	await expect.poll(() => page.evaluate(() => window.__wpswupLifecycle.initCount)).toBe(2);
	await expect.poll(() => page.evaluate(() => window.__wpswupLifecycle.destroyCount)).toBe(1);

	await expect.poll(() => page.evaluate(() => window.__wpswupLifecycle.events.includes('transition-complete'))).toBe(true);

	const lifecycle = await page.evaluate(() => window.__wpswupLifecycle);
	expect(lifecycle.events).toEqual([
		'before-request',
		'page-leave',
		'before-content-replace',
		'content-replaced',
		'transition-complete',
	]);
});

test('WordPress, theme and jQuery-dependent assets load once in dependency order', async ({ page }) => {
	await page.goto('/');
	await expect.poll(() => page.locator('body').evaluate((body) => getComputedStyle(body).getPropertyValue('--wpswup-e2e-page-style').trim())).toBe('page-a');
	await page.locator('#wpswup-next').click();
	await expect(page).toHaveURL(/wpswup-e2e-b/);
	await expect(page.getByRole('heading', { name: 'WP Swup E2E B Content', exact: true })).toBeVisible();

	await expect.poll(() => page.evaluate(() => window.__wpswupE2EPageScript || 0)).toBe(1);
	await expect.poll(() => page.evaluate(() => window.__wpswupE2EReinitScript || 0)).toBe(1);
	await expect.poll(() => page.evaluate(() => window.__wpswupWooVariationInit || 0)).toBe(1);
	const firstVisit = await page.evaluate(() => ({
		dependencyCount: window.__wpswupE2EDependency,
		dependencyOrder: window.__wpswupE2EOrder,
		jQueryLoaded: typeof window.jQuery === 'function',
		jQueryPluginReady: window.__wpswupE2EJQueryPluginReady,
		themeScript: window.__wpswupE2EThemeScript,
		themeJQuery: window.__wpswupE2EThemeJQuery,
		beforeDependency: window.__wpswupE2EBefore,
		afterCount: window.__wpswupE2EAfter,
		localizedPage: window.wpswupE2EData && window.wpswupE2EData.page,
		style: getComputedStyle(document.body).getPropertyValue('--wpswup-e2e-page-style').trim(),
		reinitScript: window.__wpswupE2EReinitScript,
		wooGallery: window.__wpswupWooGalleryInit,
		wooFragments: window.__wpswupWooFragmentRefresh,
	}));
	expect(firstVisit).toEqual({
		dependencyCount: 1,
		dependencyOrder: 1,
		jQueryLoaded: true,
		jQueryPluginReady: true,
		themeScript: 1,
		themeJQuery: true,
		beforeDependency: 1,
		afterCount: 1,
		localizedPage: 'b',
		style: 'loaded',
		reinitScript: 1,
		wooGallery: 1,
		wooFragments: 1,
	});

	await page.locator('#wpswup-back').click();
	await expect(page).toHaveURL(/\/$/);
	await expect.poll(() => page.locator('body').evaluate((body) => getComputedStyle(body).getPropertyValue('--wpswup-e2e-page-style').trim())).toBe('page-a');
	await page.locator('#wpswup-next').click();
	await expect(page).toHaveURL(/wpswup-e2e-b/);
	await expect.poll(() => page.evaluate(() => window.__wpswupE2EPageScript || 0)).toBe(1);
	await expect.poll(() => page.evaluate(() => window.__wpswupE2EThemeScript || 0)).toBe(1);
	await expect.poll(() => page.evaluate(() => window.__wpswupE2EReinitScript || 0)).toBe(2);
	await expect.poll(() => page.evaluate(() => window.__wpswupE2EAfter)).toBe(1);
	await expect.poll(() => page.evaluate(() => window.__wpswupWooVariationInit)).toBe(2);
	await expect.poll(() => page.evaluate(() => window.__wpswupWooGalleryInit)).toBe(2);
	await expect.poll(() => page.evaluate(() => window.__wpswupWooFragmentRefresh)).toBe(2);
});

test('REST requests stay separate from navigation and page-scoped AJAX is aborted on leave', async ({ page }) => {
	await page.goto('/');
	await page.locator('#wpswup-next').click();
	await expect(page).toHaveURL(/wpswup-e2e-b/);
	await expect(page.getByRole('heading', { name: 'WP Swup E2E B Content', exact: true })).toBeVisible();

	const currentUrl = page.url();
	const apiResult = await page.evaluate(async () => {
		const scope = window.WPSwupRequests.createScope();
		const response = await scope.fetch('/wp-json/wpswup-e2e/v1/echo', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ value: 'rest-ok' }),
		});
		const data = await response.json();
		scope.abort();
		return { status: response.status, data, url: window.location.href };
	});
	expect(apiResult).toEqual({ status: 200, data: { value: 'rest-ok' }, url: currentUrl });
	expect(page.url()).toBe(currentUrl);

	const abortResult = await page.evaluate(async () => {
		const scope = window.WPSwupRequests.createScope();
		const pending = scope.fetch('/wp-json/wpswup-e2e/v1/slow').then(
			() => 'completed',
			(error) => error.name
		);
		await new Promise((resolve) => window.setTimeout(resolve, 40));
		document.dispatchEvent(new CustomEvent('wpswup:page-leave'));
		return pending;
	});
	expect(abortResult).toBe('AbortError');

	const trackedResult = await page.evaluate(() => new Promise((resolve) => {
		const scope = window.WPSwupRequests.createScope();
		const request = window.jQuery.get('/wp-json/wpswup-e2e/v1/slow');
		scope.track(request);
		request.fail((xhr, status) => resolve(status));
		document.dispatchEvent(new CustomEvent('wpswup:page-leave'));
	}));
	expect(trackedResult).toBe('abort');

	const persistentScopeSurvives = await page.evaluate(() => {
		const scope = window.WPSwupRequests.createScope({ persistent: true });
		document.dispatchEvent(new CustomEvent('wpswup:page-leave'));
		const active = scope.active;
		scope.abort();
		return active;
	});
	expect(persistentScopeSurvives).toBe(true);
});

test('Opt-in WordPress forms submit through Swup', async ({ page }) => {
	await page.goto('/');
	await page.locator('#wpswup-next').click();
	await expect(page).toHaveURL(/wpswup-e2e-b/);
	await page.evaluate(() => { window.__wpswupFormInstance = window.WPSwup; });
	await page.locator('#wpswup-e2e-search input[name="wpswup-e2e-search"]').fill('swup-form');
	await page.locator('#wpswup-e2e-search button[type="submit"]').click();

	await expect(page).toHaveURL(/wpswup-e2e-search=swup-form/);
	await expect(page.getByRole('heading', { name: 'WP Swup E2E A Content', exact: true })).toBeVisible();
	expect(await page.evaluate(() => window.WPSwup === window.__wpswupFormInstance)).toBe(true);
});
