import Swup from 'swup';
import SwupA11yPlugin from '@swup/a11y-plugin';
import SwupBodyClassPlugin from '@swup/body-class-plugin';
import SwupDebugPlugin from '@swup/debug-plugin';
import SwupFormsPlugin from '@swup/forms-plugin';
import SwupFragmentPlugin from '@swup/fragment-plugin';
import SwupHeadPlugin from '@swup/head-plugin';
import SwupJsPlugin from '@swup/js-plugin';
import SwupParallelPlugin from '@swup/parallel-plugin';
import SwupPreloadPlugin from '@swup/preload-plugin';
import SwupProgressPlugin from '@swup/progress-plugin';
import SwupRouteNamePlugin from '@swup/route-name-plugin';
import SwupScriptsPlugin from '@swup/scripts-plugin';
import SwupScrollPlugin from '@swup/scroll-plugin';

(() => {
	if (window.WPSwup) return;

	const config = window.WPSwupConfig;
	if (!config || config.enabled !== true) return;

	const containers = config.swup?.containers || [];
	if (!Array.isArray(containers) || !containers.length || !containers.every((selector) => {
		try {
			return document.querySelector(selector) !== null;
		} catch {
			return false;
		}
	})) {
		console.warn('[WP Swup] One or more configured content containers were not found. Swup was not initialized.');
		return;
	}

	const constructors = {
		a11y: SwupA11yPlugin,
		bodyClass: SwupBodyClassPlugin,
		debug: SwupDebugPlugin,
		forms: SwupFormsPlugin,
		fragment: SwupFragmentPlugin,
		head: SwupHeadPlugin,
		js: SwupJsPlugin,
		parallel: SwupParallelPlugin,
		preload: SwupPreloadPlugin,
		progress: SwupProgressPlugin,
		routeName: SwupRouteNamePlugin,
		scripts: SwupScriptsPlugin,
		scroll: SwupScrollPlugin,
	};

	const plugins = Object.entries(config.plugins || {})
		.filter(([key, settings]) => settings?.enabled && constructors[key])
		.map(([key, settings]) => new constructors[key](settings.options || {}));

	try {
		window.WPSwup = new Swup({
			...(config.swup || {}),
			plugins,
		});
		document.documentElement.classList.add('wpswup-enabled');
	} catch (error) {
		console.error('[WP Swup] Initialization failed:', error);
	}
})();
