(function () {
	'use strict';
	const root = document.querySelector('.wpswup-enqueue-manager');
	if (!root || !window.WPSwupEnqueueManager) return;
	const urlsField = document.getElementById('wpswup-enqueue-scan-urls');
	const scanButton = document.getElementById('wpswup-enqueue-scan');
	const status = document.getElementById('wpswup-enqueue-scan-status');
	const output = document.getElementById('wpswup-enqueue-warnings');
	const registryOutput = document.getElementById('wpswup-enqueue-registry');
	const strings = window.WPSwupEnqueueManager.strings || {};

	function absolute(value, base) {
		try { return new URL(value, base).href; } catch (error) { return ''; }
	}
	function assetKey(value, base) {
		try { const url = new URL(value, base); return url.origin + url.pathname; } catch (error) { return ''; }
	}
	function addText(parent, tag, value) {
		const node = document.createElement(tag);
		node.textContent = value;
		parent.appendChild(node);
		return node;
	}
	function assetSources(documentNode, pageUrl) {
		const manifestNode = documentNode.querySelector('#wpswup-asset-manifest');
		let manifest = { scripts: [], styles: [] };
		if (manifestNode) {
			try { manifest = JSON.parse(manifestNode.textContent || '{}'); } catch (error) {}
		}
		const known = new Set();
		const registered = [];
		['scripts', 'styles'].forEach(function (type) {
			(manifest[type] || []).forEach(function (asset) {
				const src = absolute(asset.src || '', pageUrl);
				const key = assetKey(src, pageUrl);
				if (key) known.add(key);
				registered.push({ type: 'scripts' === type ? 'script' : 'style', handle: asset.handle || '', src: src, dependencies: asset.dependencies || [] });
			});
		});
		const direct = [];
		documentNode.querySelectorAll('script, link[rel~="stylesheet"][href]').forEach(function (element) {
			const isScript = element.tagName.toLowerCase() === 'script';
			if (isScript && !element.hasAttribute('src')) {
				const scriptType = (element.getAttribute('type') || 'text/javascript').toLowerCase();
				if (element.id !== 'wpswup-asset-manifest' && /^(?:module|(?:text|application)\/(?:javascript|ecmascript))$/.test(scriptType) && (element.textContent || '').trim()) {
					direct.push({ type: 'inline-script', src: 'Inline script' + (element.id ? ' #' + element.id : '') });
				}
				return;
			}
			const raw = isScript ? element.getAttribute('src') : element.getAttribute('href');
			const src = absolute(raw, pageUrl);
			if (!src || known.has(assetKey(src, pageUrl))) return;
			direct.push({ type: isScript ? 'script' : 'style', src: src });
		});
		return { direct: direct, registered: registered };
	}

	function render(results) {
		output.replaceChildren();
		registryOutput.replaceChildren();
		let total = 0;
		results.forEach(function (result) {
			if (!result.error && result.registered.length) {
				const inventory = document.createElement('section');
				inventory.className = 'wpswup-enqueue-registry-page';
				addText(inventory, 'h3', result.url);
				result.registered.forEach(function (asset) {
					const item = document.createElement('p');
					item.className = 'wpswup-enqueue-registry-item';
					addText(item, 'strong', asset.type.toUpperCase() + ' · ');
					addText(item, 'code', 'handle:' + asset.handle);
					if (asset.src) {
						const parsed = new URL(asset.src);
						addText(item, 'code', 'path:' + parsed.pathname);
						addText(item, 'span', asset.src);
					}
					if (asset.dependencies.length) addText(item, 'small', 'Dependencies: ' + asset.dependencies.join(', '));
					inventory.appendChild(item);
				});
				registryOutput.appendChild(inventory);
			}
			const section = document.createElement('section');
			section.className = 'wpswup-enqueue-warning';
			addText(section, 'h3', result.url);
			if (result.error) {
				addText(section, 'p', result.error);
			} else if (!result.direct.length) {
				addText(section, 'p', strings.none || 'No direct assets detected.');
			} else {
				result.direct.forEach(function (asset) {
					const item = document.createElement('p');
					item.className = 'wpswup-enqueue-warning-item';
					addText(item, 'strong', asset.type.toUpperCase() + ': ');
					addText(item, 'code', asset.src);
					section.appendChild(item);
					total++;
				});
			}
			const link = document.createElement('a');
			link.href = result.url;
			link.target = '_blank';
			link.rel = 'noopener noreferrer';
			link.textContent = strings.open || 'Open source page';
			section.appendChild(link);
			output.appendChild(section);
		});
		if (!total && results.every(function (result) { return !result.error; })) {
			const note = document.createElement('p');
			note.className = 'notice notice-success inline';
			note.textContent = strings.none || 'No direct assets detected.';
			output.prepend(note);
		}
	}

	scanButton.addEventListener('click', async function () {
		const urls = (urlsField.value || '').split(/\r?\n/).map(function (value) { return value.trim(); }).filter(Boolean).slice(0, 100);
		if (!urls.length) return;
		scanButton.disabled = true;
		status.textContent = strings.scanning || 'Scanning…';
		const origin = new URL(window.WPSwupEnqueueManager.homeUrl).origin;
		const results = await Promise.all(urls.map(async function (url) {
			try {
				const parsed = new URL(url, window.WPSwupEnqueueManager.homeUrl);
				if (parsed.origin !== origin || !/^https?:$/.test(parsed.protocol)) throw new Error('Only same-origin HTTP(S) pages can be scanned.');
				const response = await fetch(parsed.href, { credentials: 'same-origin', redirect: 'follow' });
				if (!response.ok) throw new Error('HTTP ' + response.status);
				const finalUrl = new URL(response.url || parsed.href);
				if (finalUrl.origin !== origin) throw new Error('The page redirected outside this WordPress site.');
				const html = await response.text();
				const documentNode = new DOMParser().parseFromString(html, 'text/html');
				const found = assetSources(documentNode, finalUrl.href);
				return { url: parsed.href, direct: found.direct, registered: found.registered };
			} catch (error) {
				return { url: url, direct: [], registered: [], error: error.message || 'Could not scan this page.' };
			}
		}));
		render(results);
		const failures = results.filter(function (result) { return result.error; }).length;
		status.textContent = failures ? (strings.failed || 'Some pages could not be scanned.') : (strings.done || 'Scan complete.');
		scanButton.disabled = false;
	});
})();
