import { defineConfig } from '@playwright/test';

export default defineConfig({
	testDir: './tests/e2e',
	fullyParallel: false,
	retries: 1,
	reporter: 'list',
	use: {
		baseURL: 'http://localhost:8888',
		browserName: 'chromium',
		headless: true,
		trace: 'retain-on-failure',
	},
});
