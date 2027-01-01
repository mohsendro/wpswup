(function () {
	'use strict';
	const root = document.querySelector('.wpswup-enqueue-manager');
	const config = window.WPSwupEnqueueManager;
	if (!root || !config) return;
	const urlsField = document.getElementById('wpswup-enqueue-scan-urls');
	const scanButton = document.getElementById('wpswup-enqueue-scan');
	const status = document.getElementById('wpswup-enqueue-scan-status');
	const output = document.querySelector('#wpswup-enqueue-warnings-table tbody');
	const registryOutput = document.querySelector('#wpswup-enqueue-registry-table tbody');
	const strings = config.strings || {};
	const perPage = Math.max(1, Number(config.perPage) || 20);
	const listPages = { registry: 1, warnings: 1 };
	const ruleList = document.querySelector('#wpswup-enqueue-rules tbody');
	const ruleTemplate = document.getElementById('wpswup-enqueue-rule-template');
	const addRuleButton = document.getElementById('wpswup-enqueue-add');
	let nextIndex = Math.max(0, ...Array.from(ruleList.querySelectorAll('[data-rule-row]')).map((row) => {
		const match = row.querySelector('[data-field="type"]')?.name.match(/\[rules\]\[(\d+)\]/);
		return match ? Number(match[1]) + 1 : 0;
	}));

	const makeOption = (value, label) => {
		const option = document.createElement('option');
		option.value = String(value);
		option.textContent = label;
		return option;
	};
	const fillSelect = (select, items, selected, includeAny = true) => {
		select.replaceChildren();
		if (includeAny) select.appendChild(makeOption('', strings.any || 'All'));
		Object.entries(items || {}).forEach(([value, label]) => select.appendChild(makeOption(value, label)));
		if (selected !== undefined && selected !== null) select.value = String(selected);
	};
	const scopeOptions = (scope) => {
		const postTypes = config.postTypes || {};
		const taxonomies = config.taxonomies || {};
		switch (scope) {
			case 'singular': return { kind: 'post', items: postTypes, field: 'post_type', itemField: 'post_id', itemKind: 'posts' };
			case 'post_type_archive': return { kind: 'post', items: postTypes, field: 'post_type' };
			case 'taxonomy': return { kind: 'taxonomy', items: taxonomies, field: 'taxonomy', itemField: 'term', itemKind: 'terms' };
			case 'category': return { kind: 'taxonomy', items: { category: 'Category' }, field: 'taxonomy', fixed: 'category', itemField: 'term', itemKind: 'terms' };
			case 'tag': return { kind: 'taxonomy', items: { post_tag: 'Tag' }, field: 'taxonomy', fixed: 'post_tag', itemField: 'term', itemKind: 'terms' };
			case 'woocommerce_product_taxonomy': {
				const items = {};
				['product_cat', 'product_tag'].forEach((key) => { if (taxonomies[key]) items[key] = taxonomies[key]; });
				return { kind: 'taxonomy', items, field: 'taxonomy', itemField: 'term', itemKind: 'terms' };
			}
			case 'author': return { kind: 'author', items: config.users || {}, field: 'author' };
			default: return null;
		}
	};
	const initRule = (row) => {
		const scope = row.querySelector('[data-field="scope"]');
		const context = row.querySelector('[data-field="context"]');
		const item = row.querySelector('[data-field="item"]');
		const type = row.querySelector('[data-field="type"]');
		const action = row.querySelector('[data-field="action"]');
		const strategy = row.querySelector('[data-field="strategy"]');
		const targetType = row.querySelector('[data-field="target_type"]');
		const targetValue = row.querySelector('[data-field="target_value"]');
		const savedContext = context.dataset.current || '';
		const savedItem = item.dataset.current || '';
		const renderConditions = (restore) => {
			let restoreSavedItem = restore;
			const definition = scopeOptions(scope.value);
			context.replaceChildren();
			item.replaceChildren();
			context.removeAttribute('name');
			item.removeAttribute('name');
			context.hidden = !definition;
			item.hidden = true;
			if (!definition) return;
			fillSelect(context, definition.items, restore ? (definition.fixed || savedContext) : definition.fixed || '', true);
			context.name = scope.name.replace(/\[scope\]$/, '[' + definition.field + ']');
			if (definition.fixed) {
				context.value = definition.fixed;
				context.disabled = false;
			} else context.disabled = false;
			if (definition.itemKind) {
				const renderItems = () => {
					const selectedContext = definition.fixed || context.value;
					let options = {};
					if (definition.itemKind === 'posts') options = (config.posts || {})[selectedContext] || {};
					if (definition.itemKind === 'terms') options = (config.terms || {})[selectedContext] || {};
					fillSelect(item, options, restoreSavedItem ? savedItem : '', true);
					restoreSavedItem = false;
					item.hidden = false;
					item.name = scope.name.replace(/\[scope\]$/, '[' + definition.itemField + ']');
				};
				context.onchange = renderItems;
				renderItems();
			}
		};
		renderConditions(true);
		scope.addEventListener('change', () => {
			context.dataset.current = '';
			item.dataset.current = '';
			renderConditions(false);
		});
		const updateStrategy = () => {
			const isStyle = type.value === 'style';
			strategy.disabled = isStyle || action.value === 'dequeue';
			strategy.closest('td').classList.toggle('is-muted', strategy.disabled);
			row.querySelector('[data-field="location"]').disabled = action.value === 'dequeue';
		};
		const updateTarget = () => {
			targetValue.placeholder = targetType.value === 'handle'
				? 'e.g. gallery'
				: (targetType.value === 'url' ? 'https://example.com/assets/app.js' : '/wp-content/themes/site/assets/app.css');
		};
		type.addEventListener('change', updateStrategy);
		action.addEventListener('change', updateStrategy);
		targetType.addEventListener('change', updateTarget);
		updateStrategy();
		updateTarget();
		row.querySelector('[data-remove-rule]').addEventListener('click', () => {
			row.remove();
			renumberRules();
		});
		row.querySelector('[data-move-up]').addEventListener('click', () => {
			const previous = row.previousElementSibling;
			if (previous) ruleList.insertBefore(row, previous);
			renumberRules();
		});
		row.querySelector('[data-move-down]').addEventListener('click', () => {
			const next = row.nextElementSibling;
			if (next) ruleList.insertBefore(next, row);
			renumberRules();
		});
	};
	const renumberRules = () => {
		Array.from(ruleList.querySelectorAll('[data-rule-row]')).forEach((row, index) => {
			row.querySelector('.wpswup-enqueue-rule-number').textContent = String(index + 1);
			row.querySelector('[data-move-up]').disabled = index === 0;
			row.querySelector('[data-move-down]').disabled = index === ruleList.querySelectorAll('[data-rule-row]').length - 1;
		});
	};
	const addRule = () => {
		const html = ruleTemplate.innerHTML.replaceAll('[999]', '[' + nextIndex + ']').replaceAll('-999', '-' + nextIndex);
		const wrapper = document.createElement('tbody');
		wrapper.innerHTML = html.trim();
		const row = wrapper.querySelector('[data-rule-row]');
		if (!row) return;
		nextIndex++;
		ruleList.appendChild(row);
		initRule(row);
		renumberRules();
	};
	Array.from(ruleList.querySelectorAll('[data-rule-row]')).forEach(initRule);
	addRuleButton?.addEventListener('click', addRule);
	renumberRules();

	function absolute(value, base) {
		try { return new URL(value, base).href; } catch (error) { return ''; }
	}
	function isManagedAsset(value, base) {
		try {
			const url = new URL(value, base || config.homeUrl);
			return (config.assetRoots || []).some(function (root) {
				try {
					const rootUrl = new URL(root, config.homeUrl);
					const rootPath = rootUrl.pathname.replace(/\/+$/, '') + '/';
					const path = url.pathname.replace(/\/+$/, '') + '/';
					return path.startsWith(rootPath);
				} catch (error) { return false; }
			});
		} catch (error) { return false; }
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
				if (!isManagedAsset(src, pageUrl)) return;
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
				if (element.id !== 'wpswup-asset-manifest' && /^(?:module|(?:text|application)\/(?:javascript|ecmascript))$/.test(scriptType) && (element.textContent || '').trim()) direct.push({ type: 'inline-script', src: 'Inline script' + (element.id ? ' #' + element.id : '') });
				return;
			}
			const src = absolute(isScript ? element.getAttribute('src') : element.getAttribute('href'), pageUrl);
			if (!src || !isManagedAsset(src, pageUrl) || known.has(assetKey(src, pageUrl))) return;
			direct.push({ type: isScript ? 'script' : 'style', src: src });
		});
		return { direct: direct, registered: registered };
	}
	function renderPagedTable(tbody, rows, key, colspan) {
		const table = tbody.closest('table');
		const pageCount = Math.max(1, Math.ceil(rows.length / perPage));
		listPages[key] = Math.min(listPages[key], pageCount);
		const start = (listPages[key] - 1) * perPage;
		tbody.replaceChildren();
		const pageRows = rows.slice(start, start + perPage);
		if (!pageRows.length) {
			const row = document.createElement('tr');
			const cell = document.createElement('td');
			cell.colSpan = colspan;
			cell.textContent = strings.noItems || 'No items found.';
			row.appendChild(cell);
			tbody.appendChild(row);
		}
		pageRows.forEach((row) => tbody.appendChild(row));
		[table.previousElementSibling, table.nextElementSibling].forEach((nav) => {
			if (!nav || !nav.classList.contains('tablenav')) return;
			const container = nav.querySelector('.tablenav-pages');
			if (!container) return;
			container.replaceChildren();
			const count = document.createElement('span');
			count.className = 'displaying-num';
			count.textContent = rows.length + ' ' + (rows.length === 1 ? strings.item : strings.items);
			const links = document.createElement('span');
			links.className = 'pagination-links';
			const previous = document.createElement('button');
			previous.type = 'button'; previous.className = 'button'; previous.textContent = '‹';
			previous.setAttribute('aria-label', strings.previousPage); previous.disabled = listPages[key] <= 1;
			previous.addEventListener('click', () => { if (listPages[key] > 1) { listPages[key]--; renderPagedTable(tbody, rows, key, colspan); } });
			const current = document.createElement('span');
			current.className = 'paging-input'; current.textContent = listPages[key] + ' / ' + pageCount;
			const next = document.createElement('button');
			next.type = 'button'; next.className = 'button'; next.textContent = '›';
			next.setAttribute('aria-label', strings.nextPage); next.disabled = listPages[key] >= pageCount;
			next.addEventListener('click', () => { if (listPages[key] < pageCount) { listPages[key]++; renderPagedTable(tbody, rows, key, colspan); } });
			links.append(previous, current, next);
			container.append(count, links);
		});
	}
	function makePageLink(url) {
		const link = document.createElement('a');
		link.href = url; link.target = '_blank'; link.rel = 'noopener noreferrer'; link.textContent = url;
		return link;
	}
	function render(results) {
		const registryRows = [];
		const warningRows = [];
		let total = 0;
		results.forEach(function (result) {
			if (result.error) {
				const registryRow = document.createElement('tr');
				const registryCell = document.createElement('td');
				registryCell.colSpan = 4;
				registryCell.textContent = result.url + ' — ' + result.error;
				registryRow.appendChild(registryCell);
				registryRows.push(registryRow);
				const warningRow = document.createElement('tr');
				const warningCell = document.createElement('td');
				warningCell.colSpan = 3;
				warningCell.textContent = result.url + ' — ' + result.error;
				warningRow.appendChild(warningCell);
				warningRows.push(warningRow);
				return;
			}
			result.registered.forEach(function (asset) {
				const row = document.createElement('tr');
				const page = document.createElement('td'); page.appendChild(makePageLink(result.url));
				const handle = document.createElement('td'), handleCode = document.createElement('code');
				handleCode.textContent = 'handle:' + asset.handle; handle.appendChild(handleCode);
				const path = document.createElement('td'), pathCode = document.createElement('code');
				pathCode.textContent = asset.src ? 'path:' + new URL(asset.src).pathname : '—'; path.appendChild(pathCode);
				const dependencies = document.createElement('td');
				dependencies.textContent = asset.dependencies.length ? asset.dependencies.join(', ') : '—';
				row.append(page, handle, path, dependencies); registryRows.push(row);
			});
			if (!result.direct.length) {
				const row = document.createElement('tr');
				const cell = document.createElement('td'); cell.colSpan = 3;
				cell.textContent = result.url + ' — ' + (strings.none || 'No direct assets detected.');
				row.appendChild(cell); warningRows.push(row);
			}
			result.direct.forEach((asset) => {
				const row = document.createElement('tr');
				const page = document.createElement('td'); page.appendChild(makePageLink(result.url));
				const type = document.createElement('td'); type.textContent = asset.type.toUpperCase();
				const value = document.createElement('td'), code = document.createElement('code');
				code.textContent = asset.src; value.appendChild(code);
				row.append(page, type, value); warningRows.push(row); total++;
			});
		});
		listPages.registry = 1; listPages.warnings = 1;
		renderPagedTable(registryOutput, registryRows, 'registry', 4);
		renderPagedTable(output, warningRows, 'warnings', 3);
	}
	scanButton?.addEventListener('click', async function () {
		const urls = (urlsField.value || '').split(/\r?\n/).map((value) => value.trim()).filter(Boolean).slice(0, 100);
		if (!urls.length) return;
		scanButton.disabled = true;
		status.textContent = strings.scanning || 'Scanning…';
		const origin = new URL(config.homeUrl).origin;
		const results = await Promise.all(urls.map(async function (url) {
			try {
				const parsed = new URL(url, config.homeUrl);
				if (parsed.origin !== origin || !/^https?:$/.test(parsed.protocol)) throw new Error('Only same-origin HTTP(S) pages can be scanned.');
				const response = await fetch(parsed.href, { credentials: 'same-origin', redirect: 'follow' });
				if (!response.ok) throw new Error('HTTP ' + response.status);
				const finalUrl = new URL(response.url || parsed.href);
				if (finalUrl.origin !== origin) throw new Error('The page redirected outside this WordPress site.');
				const found = assetSources(new DOMParser().parseFromString(await response.text(), 'text/html'), finalUrl.href);
				return { url: parsed.href, direct: found.direct, registered: found.registered };
			} catch (error) {
				return { url: url, direct: [], registered: [], error: error.message || 'Could not scan this page.' };
			}
		}));
		render(results);
		status.textContent = results.some((result) => result.error) ? (strings.failed || 'Some pages could not be scanned.') : (strings.done || 'Scan complete.');
		scanButton.disabled = false;
	});
})();