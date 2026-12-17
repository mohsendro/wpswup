import { test, expect } from '@playwright/test';

test('Swup navigates between WordPress pages without a full reload and updates document metadata', async ({ page }) => {
	await page.goto('/');
	await expect(page.getByRole('heading', { name: 'WP Swup E2E A Content', exact: true })).toBeVisible();
	await page.waitForFunction(() => Boolean(window.WPSwup));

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
		return {
			admin: window.WPSwup.options.ignoreVisit('/wp-admin/', {}),
			login: window.WPSwup.options.ignoreVisit('/wp-login.php', {}),
			dataAttribute: window.WPSwup.options.ignoreVisit('/target/', { el: noSpa }),
		};
	});
	expect(exclusions).toEqual({ admin: true, login: true, dataAttribute: true });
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
	await page.goto('/wp-admin/options-general.php?page=wpswup&tab=core');
	await expect(timeout).toHaveValue('2500');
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


test('WordPress page assets load in dependency order without duplicate script execution', async ({ page }) => {
	await page.goto('/');
	await page.locator('#wpswup-next').click();
	await expect(page).toHaveURL(/wpswup-e2e-b/);
	await expect(page.getByRole('heading', { name: 'WP Swup E2E B Content', exact: true })).toBeVisible();

	await expect.poll(() => page.evaluate(() => window.__wpswupE2EPageScript || 0)).toBe(1);
	const firstVisit = await page.evaluate(() => ({
		dependencyCount: window.__wpswupE2EDependency,
		dependencyOrder: window.__wpswupE2EOrder,
		jQueryLoaded: window.__wpswupE2EJQuery,
		beforeDependency: window.__wpswupE2EBefore,
		afterCount: window.__wpswupE2EAfter,
		localizedPage: window.wpswupE2EData && window.wpswupE2EData.page,
		style: getComputedStyle(document.body).getPropertyValue('--wpswup-e2e-page-style').trim(),
	}));
	expect(firstVisit).toEqual({
		dependencyCount: 1,
		dependencyOrder: 1,
		jQueryLoaded: true,
		beforeDependency: 1,
		afterCount: 1,
		localizedPage: 'b',
		style: 'loaded',
	});

	await page.locator('#wpswup-back').click();
	await expect(page).toHaveURL(/\/$/);
	await page.locator('#wpswup-next').click();
	await expect(page).toHaveURL(/wpswup-e2e-b/);
	await expect.poll(() => page.evaluate(() => window.__wpswupE2EPageScript || 0)).toBe(1);
	await expect.poll(() => page.evaluate(() => window.wpswupE2EData && window.wpswupE2EData.page)).toBe('b');
	await expect.poll(() => page.evaluate(() => window.__wpswupE2EAfter)).toBe(1);
});
