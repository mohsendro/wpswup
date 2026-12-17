(() => {
	'use strict';

	if (window.WPSwupAssets) return;

	const loadedHandles = new Set();
	const loadedSources = new Set();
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

	const seedCurrentPage = () => {
		document.querySelectorAll('script[id$="-js"][src]').forEach((script) => {
			const parsed = getHandle(script);
			const source = getSource(script);
			if (parsed && source) {
				loadedHandles.add(parsed.handle);
				loadedSources.add(source);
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
				dispatch('asset-error', { source, handle: getHandle(sourceScript)?.handle });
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

		const scripts = Array.from(nextDocument.querySelectorAll('script[id]'));
		for (const sourceScript of scripts) {
			const parsed = getHandle(sourceScript);
			if (!parsed || sourceScript.hasAttribute('data-no-wpswup-assets')) continue;

			const { handle, part } = parsed;
			const source = getSource(sourceScript);
			const alreadyLoaded = loadedHandles.has(handle) || (source && loadedSources.has(source));

			if (part === 'extra') {
				await executeInline(sourceScript);
				continue;
			}

			if (alreadyLoaded) {
				if (part === 'main') loadedHandles.add(handle);
				continue;
			}

			if (part === 'main') {
				if (source) {
					const loaded = await loadExternal(sourceScript, source);
					if (loaded) loadedHandles.add(handle);
				} else {
					loadedHandles.add(handle);
				}
				continue;
			}

			await executeInline(sourceScript);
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

		if (window.WPSwupConfig && window.WPSwupConfig.plugins &&
			window.WPSwupConfig.plugins.scripts && window.WPSwupConfig.plugins.scripts.enabled) {
			console.warn('[WP Swup] WordPress asset manager is disabled because the Swup Scripts plugin is enabled.');
			dispatch('assets-manager-disabled', { reason: 'scripts-plugin-enabled' });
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
