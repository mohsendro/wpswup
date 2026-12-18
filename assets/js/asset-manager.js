(() => {
	'use strict';

	if (window.WPSwupAssets) return;

	const loadedHandles = new Map();
	const loadedSources = new Set();
	const processedInline = new Set();
	const scriptPattern = /^(.*)-js(?:-(before|extra|after))?$/;
	const timeout = 15000;

	const dispatch = (name, detail) => {
		document.dispatchEvent(new CustomEvent('wpswup:' + name, { detail }));
	};

	const getHandle = (script) => {
		const match = script.id && script.id.match(scriptPattern);
		return match ? { handle: match[1], part: match[2] || 'main' } : null;
	};

	const getSource = (script) => {
		if (!script.src) return '';
		try {
			return new URL(script.src, document.baseURI).href;
		} catch (error) {
			return '';
		}
	};

	const isExecutable = (script) => {
		const type = (script.getAttribute('type') || '').trim().toLowerCase();
		return !type || type === 'text/javascript' || type === 'application/javascript' || type === 'module';
	};

	const inlineKey = (handle, part, script) => handle + ':' + part + ':' + script.textContent;

	const seedCurrentPage = () => {
		document.querySelectorAll('script[id]').forEach((script) => {
			const parsed = getHandle(script);
			if (!parsed) return;

			if (parsed.part === 'main') {
				const source = getSource(script);
				loadedHandles.set(parsed.handle, source);
				if (source) loadedSources.add(source);
			} else {
				processedInline.add(inlineKey(parsed.handle, parsed.part, script));
			}
		});
	};

	const executeInline = (sourceScript) => {
		if (!isExecutable(sourceScript)) return Promise.resolve();

		const script = document.createElement('script');
		Array.from(sourceScript.attributes).forEach((attribute) => {
			if (attribute.name !== 'id') script.setAttribute(attribute.name, attribute.value);
		});
		script.textContent = sourceScript.textContent;

		if ((script.type || '').toLowerCase() === 'module') {
			return new Promise((resolve) => {
				script.onload = resolve;
				script.onerror = resolve;
				document.head.appendChild(script);
			});
		}

		document.head.appendChild(script);
		script.remove();
		return Promise.resolve();
	};

	const loadExternal = (sourceScript, source) => new Promise((resolve) => {
		const script = document.createElement('script');
		Array.from(sourceScript.attributes).forEach((attribute) => {
			script.setAttribute(attribute.name, attribute.value);
		});
		script.async = sourceScript.hasAttribute('async');
		script.dataset.wpswupManaged = 'true';

		let settled = false;
		const finish = (loaded) => {
			if (settled) return;
			settled = true;
			window.clearTimeout(timer);
			if (loaded) {
				loadedSources.add(source);
			} else {
				script.remove();
				const parsed = getHandle(sourceScript);
				dispatch('asset-error', { source, handle: parsed ? parsed.handle : undefined });
			}
			resolve(loaded);
		};

		const timer = window.setTimeout(() => finish(false), timeout);
		script.addEventListener('load', () => finish(true), { once: true });
		script.addEventListener('error', () => finish(false), { once: true });
		document.head.appendChild(script);
	});

	const loadPageAssets = async (visit) => {
		const nextDocument = visit && visit.to && visit.to.document;
		if (!nextDocument) return;

		const scriptsSettings = window.WPSwupConfig?.plugins?.scripts;
		const selectiveReload = Boolean(scriptsSettings?.enabled && scriptsSettings?.options?.optin);

		// In safe Scripts mode, explicitly marked scripts are re-executed from
		// the destination document on every visit, including footer assets that
		// live outside Swup's replaced content containers.
		if (selectiveReload) {
			const reloadedSources = new Set();
			const markedScripts = Array.from(nextDocument.querySelectorAll('script[data-swup-reload-script]'));
			for (const sourceScript of markedScripts) {
				if (!isExecutable(sourceScript)) continue;
				const source = getSource(sourceScript);
				if (source) {
					if (reloadedSources.has(source)) continue;
					reloadedSources.add(source);
					await loadExternal(sourceScript, source);
				} else {
					await executeInline(sourceScript);
				}
			}
		}

		const scripts = Array.from(nextDocument.querySelectorAll('script[id]'));
		for (const sourceScript of scripts) {
			const parsed = getHandle(sourceScript);
			if (!parsed || sourceScript.hasAttribute('data-no-wpswup-assets')) continue;

			const { handle, part } = parsed;
			const source = getSource(sourceScript);

			// Marked scripts were already handled above in safe opt-in mode.
			if (selectiveReload && sourceScript.hasAttribute('data-swup-reload-script')) continue;

			if (part === 'extra') {
				const key = inlineKey(handle, part, sourceScript);
				if (!processedInline.has(key)) {
					await executeInline(sourceScript);
					processedInline.add(key);
				}
				continue;
			}

			if (part === 'before' || part === 'after') {
				const key = inlineKey(handle, part, sourceScript);
				if (!processedInline.has(key)) {
					await executeInline(sourceScript);
					processedInline.add(key);
				}
				continue;
			}

			if (loadedHandles.get(handle) === source || (source && loadedSources.has(source))) {
				loadedHandles.set(handle, source);
				continue;
			}

			if (source) {
				if (await loadExternal(sourceScript, source)) {
					loadedHandles.set(handle, source);
				}
			} else {
				loadedHandles.set(handle, '');
			}
		}

		dispatch('assets-loaded', {
			swup: window.WPSwup,
			visit,
			from: visit.from && visit.from.url,
			to: visit.to && visit.to.url,
		});
	};
	const connect = (swup) => {
		if (!swup || !swup.hooks) return;

		const scriptsPlugin = window.WPSwupConfig?.plugins?.scripts;
		if (scriptsPlugin?.enabled && !scriptsPlugin?.options?.optin) {
			console.warn('[WP Swup] WordPress asset manager is disabled because global script re-evaluation is enabled. Turn on Scripts > opt-in mode to keep one-time asset loading and selectively re-run scripts.');
			dispatch('assets-manager-disabled', { reason: 'scripts-plugin-global-mode' });
			return;
		}

		seedCurrentPage();
		swup.hooks.on('page:view', loadPageAssets, { priority: -100 });
	};

	window.WPSwupAssets = Object.freeze({ connect });

	window.addEventListener('wpswup:initialized', (event) => {
		connect((event.detail && event.detail.swup) || window.WPSwup);
	}, { once: true });

	if (window.WPSwup) connect(window.WPSwup);
})();
