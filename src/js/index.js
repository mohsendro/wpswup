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
import SwupGaPlugin from '@swup/ga-plugin';
import SwupGtmPlugin from '@swup/gtm-plugin';
import SwupMatomoPlugin from '@swup/matomo-plugin';
import SwupFadeTheme from '@swup/fade-theme';
import SwupSlideTheme from '@swup/slide-theme';
import SwupOverlayTheme from '@swup/overlay-theme';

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
		ga: SwupGaPlugin,
		gtm: SwupGtmPlugin,
		matomo: SwupMatomoPlugin,
	};

	const themeConstructors = {
		fade: SwupFadeTheme,
		slide: SwupSlideTheme,
		overlay: SwupOverlayTheme,
	};
	const themeOptions = {
		mainElement: config.swup?.themeMainElement || containers[0] || 'main',
	};
	const theme = config.swup?.theme || 'none';
	const themePlugin = theme === 'fade'
		? new themeConstructors.fade(themeOptions)
		: theme === 'slide'
			? new themeConstructors.slide({ ...themeOptions, reversed: config.swup?.themeSlideReversed === true })
			: theme === 'overlay'
				? new themeConstructors.overlay({ direction: config.swup?.themeOverlayDirection || 'to-right' })
				: null;

	const plugins = [ ...(themePlugin ? [themePlugin] : []), ...Object.entries(config.plugins || {})
		.filter(([key, settings]) => settings?.enabled && constructors[key] && !(key === 'scripts' && settings.options?.optin))
		.map(([key, settings]) => new constructors[key](settings.options || {})) ];

	const isWooCommerceFullPageRoute = (pathname) => {
		const destination = pathname.replace(/\/+$/, '') || '/';
		const routes = config.woocommerce?.fullPageRoutes || [];
		return routes.some((route) => {
			try {
				const routePath = new URL(route, window.location.href).pathname.replace(/\/+$/, '') || '/';
				return destination === routePath || destination.startsWith(routePath + '/');
			} catch {
				return false;
			}
		});
	};

	const configuredIgnoreSelectors = Array.isArray(config.swup?.ignoreVisitSelectors)
		? config.swup.ignoreVisitSelectors
		: ['[data-no-swup]'];

	const ignoreVisit = (url, { el } = {}) => {
		if (el && configuredIgnoreSelectors.some((selector) => {
			try {
				return Boolean(el.closest(selector));
			} catch {
				console.warn(`[WP Swup] Invalid ignore navigation selector: ${selector}`);
				return false;
			}
		})) return true;
		if (el?.closest('.add_to_cart_button, .ajax_add_to_cart')) return true;

		try {
			const destination = new URL(url, window.location.href);
			const pathname = destination.pathname;
			if (/\/wp-admin(?:\/|$)|\/wp-login\.php$/i.test(pathname)) return true;
			if (pathname.indexOf('/wp-json/') !== -1 || pathname.endsWith('/wp-json') || pathname.endsWith('/admin-ajax.php')) return true;
			if (destination.searchParams.has('rest_route') || destination.searchParams.has('wc-ajax')) return true;
			if (destination.searchParams.has('add-to-cart')) return true;
			return isWooCommerceFullPageRoute(pathname);
		} catch {
			return true;
		}
	};

	const swupOptions = { ...(config.swup || {}) };
	delete swupOptions.ignoreVisitSelectors;
	delete swupOptions.theme;
	delete swupOptions.themeMainElement;
	delete swupOptions.themeSlideReversed;
	delete swupOptions.themeOverlayDirection;

	const init = {
		options: { ...swupOptions, ignoreVisit, plugins },
		constructors,
		themes: themeConstructors,
		plugins,
	};
	window.dispatchEvent(new CustomEvent('wpswup:before-init', { detail: init }));

	try {
		window.WPSwup = new Swup(init.options);
		document.documentElement.classList.add('wpswup-enabled');
		window.dispatchEvent(new CustomEvent('wpswup:initialized', { detail: { swup: window.WPSwup } }));
	} catch (error) {
		console.error('[WP Swup] Initialization failed:', error);
		window.dispatchEvent(new CustomEvent('wpswup:error', { detail: { error } }));
	}
})();
