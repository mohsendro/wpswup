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
