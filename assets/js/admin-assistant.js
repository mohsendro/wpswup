(() => {
	'use strict';
	const config = window.WPSwupAssistant;
	if (!config) return;

	const seeds = document.getElementById('wpswup-assistant-seeds');
	const scanButton = document.getElementById('wpswup-assistant-scan');
	const saveButton = document.getElementById('wpswup-assistant-save');
	const status = document.getElementById('wpswup-assistant-status');
	const saveStatus = document.getElementById('wpswup-assistant-save-status');
	const list = document.querySelector('#wpswup-assistant-pages-table tbody');
	const summary = document.getElementById('wpswup-assistant-summary');
	const guidance = document.getElementById('wpswup-assistant-guidance');
	const failuresNode = document.getElementById('wpswup-assistant-failures');
	const strings = config.strings || {};
	const labels = {
		pending: strings.pending || 'Not checked',
		passed: strings.passed || 'Looks good',
		issue: strings.issue || 'Problem found'
	};
	const issueLabels = {
		css: strings.css || 'Styles or layout',
		javascript: strings.javascript || 'Slider, menu, popup or button',
		navigation: strings.navigation || 'Page navigation',
		form: strings.form || 'Form or search',
		white: strings.white || 'Blank page or error',
		other: strings.other || 'Something else'
	};
	let pages = Array.isArray(config.report?.pages) ? config.report.pages : [];
	const perPage = Math.max(1, Number(config.perPage) || 20);
	let currentPage = 1;

	const say = (node, message, error = false) => {
		node.textContent = message;
		node.classList.toggle('wpswup-error', error);
	};
	const canonical = (value, base = config.homeUrl) => {
		const url = new URL(value, base);
		if (url.origin !== new URL(config.homeUrl).origin || !/^https?:$/.test(url.protocol)) return null;
		url.hash = '';
		return url.href;
	};
	const shouldVisit = (url) => {
		if (!url) return false;
		const parsed = new URL(url);
		if (/\.(?:pdf|jpg|jpeg|png|gif|webp|svg|zip|xml|json|css|js|mp4|mp3|woff2?)$/i.test(parsed.pathname)) return false;
		if (/\/wp-admin(?:\/|$)|\/wp-login\.php$|\/wp-json(?:\/|$)|\/xmlrpc\.php$|\/logout(?:\/|$)/i.test(parsed.pathname)) return false;
		if (parsed.searchParams.has('add-to-cart') || parsed.searchParams.has('wc-ajax') || parsed.searchParams.has('rest_route') || parsed.searchParams.has('action') && /^(?:logout|log-out)$/i.test(parsed.searchParams.get('action')) || parsed.searchParams.has('customer-logout') || parsed.searchParams.has('logout')) return false;
		return true;
	};
	const isManagedAsset = (value) => {
		try {
			const url = new URL(value, config.homeUrl);
			return (config.assetRoots || []).some((root) => {
				try {
					const rootUrl = new URL(root, config.homeUrl);
					const rootPath = rootUrl.pathname.replace(/\/+$/, '') + '/';
					const path = url.pathname.replace(/\/+$/, '') + '/';
					return path.startsWith(rootPath);
				} catch { return false; }
			});
		} catch { return false; }
	};
	const assetsFromDocument = (doc, type) => {
		const manifestNode = doc.querySelector('#wpswup-asset-manifest');
		if (manifestNode) {
			try {
				const manifest = JSON.parse(manifestNode.textContent || '{}');
				const entries = Array.isArray(manifest[type]) ? manifest[type] : [];
				return entries.filter((item) => isManagedAsset(item.src || '')).map((item) => ({ handle: item.handle || '', src: item.src || '' }));
			} catch (error) {
				console.info('[WP Swup Assistant] Could not parse asset manifest.', error);
			}
		}
		const selector = type === 'styles' ? 'link[rel~="stylesheet"][href]' : 'script[src]';
		return Array.from(doc.querySelectorAll(selector)).map((node) => ({
			handle: (node.id || '').replace(/-(?:css|js)$/, ''),
			src: node.href || node.src || ''
		})).filter((item) => isManagedAsset(item.src));
	};
	const uniqueAssets = (items) => {
		const seen = new Set();
		return items.filter((item) => {
			const key = item.src || item.handle;
			if (!key || seen.has(key)) return false;
			seen.add(key);
			return true;
		}).slice(0, 100);
	};
	const renderSummary = () => {
		const counts = pages.reduce((result, page) => {
			result[page.status || 'pending'] = (result[page.status || 'pending'] || 0) + 1;
			return result;
		}, {});
		summary.replaceChildren();
		[['total', pages.length], ['passed', counts.passed || 0], ['issue', counts.issue || 0], ['pending', counts.pending || 0]].forEach(([key, value]) => {
			const item = document.createElement('span');
			item.className = 'wpswup-assistant-count';
			const strong = document.createElement('strong');
			strong.textContent = String(value);
			const label = document.createElement('small');
			label.textContent = key === 'total' ? (strings.total || 'Total pages') : labels[key];
			item.append(strong, label);
			summary.appendChild(item);
		});
	};
	const renderGuidance = (page) => {
		guidance.replaceChildren();
		if (!page || page.status !== 'issue' || !page.issue) {
			const p = document.createElement('p');
			p.textContent = strings.guidanceSelect || 'Select a problem type on a page marked as having a problem to see suggested next steps.';
			guidance.appendChild(p);
			return;
		}
		const headings = {
			css: strings.guideCssTitle, javascript: strings.guideJsTitle,
			navigation: strings.guideNavigationTitle, form: strings.guideFormTitle,
			white: strings.guideWhiteTitle, other: strings.guideOtherTitle
		};
		const details = {
			css: strings.guideCssText, javascript: strings.guideJsText,
			navigation: strings.guideNavigationText, form: strings.guideFormText,
			white: strings.guideWhiteText, other: strings.guideOtherText
		};
		const title = document.createElement('h4');
		title.textContent = headings[page.issue] || headings.other;
		const p = document.createElement('p');
		p.textContent = details[page.issue] || details.other;
		guidance.append(title, p);
		const selected = page.issue === 'css' ? page.styles : (page.issue === 'javascript' ? page.scripts : []);
		if (selected && selected.length) {
			const heading = document.createElement('strong');
			heading.textContent = page.issue === 'css' ? (strings.styles || 'Stylesheets') : (strings.scripts || 'Scripts');
			const ul = document.createElement('ul');
			selected.slice(0, 12).forEach((asset) => {
				const li = document.createElement('li');
				li.textContent = (asset.handle ? asset.handle + ' — ' : '') + (asset.src || '');
				ul.appendChild(li);
			});
			guidance.append(heading, ul);
		}
		const note = document.createElement('p');
		note.className = 'description';
		note.textContent = strings.guideFooter || 'The assistant only recommends changes.';
		guidance.appendChild(note);
	};
	const renderReviewPagination = () => {
		const table = list.closest('table');
		const pageCount = Math.max(1, Math.ceil(pages.length / perPage));
		currentPage = Math.min(currentPage, pageCount);
		[table.previousElementSibling, table.nextElementSibling].forEach((nav) => {
			if (!nav || !nav.classList.contains('tablenav')) return;
			const container = nav.querySelector('.tablenav-pages');
			if (!container) return;
			container.replaceChildren();
			const count = document.createElement('span');
			count.className = 'displaying-num';
			count.textContent = pages.length + ' ' + (pages.length === 1 ? (strings.item || 'item') : (strings.items || 'items'));
			const links = document.createElement('span');
			links.className = 'pagination-links';
			const previous = document.createElement('button');
			previous.type = 'button'; previous.className = 'button'; previous.textContent = '‹';
			previous.setAttribute('aria-label', strings.previousPage || 'Previous page');
			previous.disabled = currentPage <= 1;
			previous.addEventListener('click', () => { if (currentPage > 1) { currentPage--; render(); } });
			const current = document.createElement('span');
			current.className = 'paging-input'; current.textContent = currentPage + ' / ' + pageCount;
			const next = document.createElement('button');
			next.type = 'button'; next.className = 'button'; next.textContent = '›';
			next.setAttribute('aria-label', strings.nextPage || 'Next page');
			next.disabled = currentPage >= pageCount;
			next.addEventListener('click', () => { if (currentPage < pageCount) { currentPage++; render(); } });
			links.append(previous, current, next);
			container.append(count, links);
		});
	};
	const render = () => {
		list.replaceChildren();
		if (!pages.length) {
			const row = document.createElement('tr');
			const cell = document.createElement('td');
			const p = document.createElement('p');
			p.textContent = strings.empty || 'No pages discovered yet.';
			cell.appendChild(p);
			row.appendChild(cell);
			list.appendChild(row);
			renderReviewPagination();
			renderSummary();
			renderGuidance(null);
			return;
		}
		currentPage = Math.min(currentPage, Math.max(1, Math.ceil(pages.length / perPage)));
		const startIndex = (currentPage - 1) * perPage;
		const visiblePages = pages.slice(startIndex, startIndex + perPage);
		visiblePages.forEach((page, localIndex) => {
			const index = startIndex + localIndex;
			const card = document.createElement('details');
			card.className = 'wpswup-assistant-page';
			card.open = index === 0;
			const header = document.createElement('summary');
			header.className = 'wpswup-assistant-page-header';
			const title = document.createElement('strong');
			title.textContent = page.title || page.url;
			const statusBadge = document.createElement('span');
			statusBadge.className = 'wpswup-assistant-status-badge is-' + (page.status || 'pending');
			statusBadge.textContent = labels[page.status || 'pending'];
			const assetCount = document.createElement('small');
			assetCount.className = 'wpswup-assistant-asset-count';
			assetCount.textContent = (page.styles || []).length + ' CSS · ' + (page.scripts || []).length + ' JS';
			header.append(title, assetCount, statusBadge);
			const pageActions = document.createElement('div');
			pageActions.className = 'wpswup-assistant-page-actions';
			const link = document.createElement('a');
			link.href = page.url;
			link.target = '_blank';
			link.rel = 'noopener noreferrer';
			link.textContent = strings.open || 'Open page and test it';
			pageActions.appendChild(link);
			const address = document.createElement('code');
			address.className = 'wpswup-assistant-url';
			address.textContent = page.url;
			const controls = document.createElement('div');
			controls.className = 'wpswup-assistant-controls';
			const statusLabel = document.createElement('label');
			statusLabel.textContent = strings.result || 'Result';
			const statusSelect = document.createElement('select');
			[['pending', labels.pending], ['passed', labels.passed], ['issue', labels.issue]].forEach(([value, label]) => {
				const option = document.createElement('option');
				option.value = value;
				option.textContent = label;
				statusSelect.appendChild(option);
			});
			statusSelect.value = page.status || 'pending';
			statusLabel.appendChild(statusSelect);
			const issueLabel = document.createElement('label');
			issueLabel.textContent = strings.issueType || 'Problem type';
			const issueSelect = document.createElement('select');
			const blank = document.createElement('option');
			blank.value = '';
			blank.textContent = '—';
			issueSelect.appendChild(blank);
			Object.entries(issueLabels).forEach(([value, label]) => {
				const option = document.createElement('option');
				option.value = value;
				option.textContent = label;
				issueSelect.appendChild(option);
			});
			issueSelect.value = page.issue || '';
			issueLabel.appendChild(issueSelect);
			const note = document.createElement('textarea');
			note.rows = 2;
			note.maxLength = 2000;
			note.placeholder = strings.note || 'Describe what happened (optional)';
			note.value = page.note || '';
			note.className = 'large-text';
			const noteLabel = document.createElement('label');
			noteLabel.textContent = strings.note || 'Describe what happened (optional)';
			noteLabel.appendChild(note);
			controls.append(statusLabel, issueLabel);
			const assetSummary = document.createElement('p');
			assetSummary.className = 'description';
			assetSummary.textContent = (strings.assets || 'Detected assets') + ': ' +
				(strings.styles || 'Stylesheets') + ' ' + (page.styles || []).length + ' · ' +
				(strings.scripts || 'Scripts') + ' ' + (page.scripts || []).length;
			const assetDetails = document.createElement('details');
			const assetTitle = document.createElement('summary');
			assetTitle.textContent = strings.guideAssets || strings.assets || 'Detected assets';
			assetDetails.appendChild(assetTitle);
			[['styles', strings.styles || 'Stylesheets'], ['scripts', strings.scripts || 'Scripts']].forEach(([key, label]) => {
				const h = document.createElement('strong');
				h.textContent = label;
				const ul = document.createElement('ul');
				(page[key] || []).slice(0, 15).forEach((asset) => {
					const li = document.createElement('li');
					li.textContent = (asset.handle ? asset.handle + ' — ' : '') + (asset.src || '');
					ul.appendChild(li);
				});
				assetDetails.append(h, ul);
			});
			if (!(page.styles || []).length && !(page.scripts || []).length) {
				const p = document.createElement('p');
				p.textContent = strings.noAssets || 'No WordPress asset manifest was found for this page.';
				assetDetails.appendChild(p);
			}
			card.append(header, pageActions, address, controls, noteLabel, assetSummary, assetDetails);
			const row = document.createElement('tr');
			const cell = document.createElement('td');
			cell.appendChild(card);
			row.appendChild(cell);
			list.appendChild(row);
			statusSelect.addEventListener('change', () => {
				page.status = statusSelect.value;
				if (page.status !== 'issue') page.issue = '';
				if (page.status !== 'pending') page.checkedAt = new Date().toISOString();
				issueSelect.value = page.issue || '';
				statusBadge.textContent = labels[page.status];
				statusBadge.className = 'wpswup-assistant-status-badge is-' + page.status;
				renderSummary();
				renderGuidance(page);
			});
			issueSelect.addEventListener('change', () => {
				page.issue = issueSelect.value;
				if (page.issue) {
					page.status = 'issue';
					statusSelect.value = 'issue';
					page.checkedAt = new Date().toISOString();
				}
				statusBadge.textContent = labels[page.status || 'pending'];
				statusBadge.className = 'wpswup-assistant-status-badge is-' + (page.status || 'pending');
				renderSummary();
				renderGuidance(page);
			});
			note.addEventListener('input', () => { page.note = note.value; });
		});
		renderReviewPagination();
		renderSummary();
		renderGuidance(pages.find((page) => page.status === 'issue' && page.issue) || null);
	};

	const renderFailures = (failures) => {
		const table = failuresNode.querySelector('#wpswup-assistant-failures-table');
		const tbody = table ? table.querySelector('tbody') : null;
		if (!tbody) return;
		failuresNode.hidden = !failures.length;
		tbody.replaceChildren();
		failures.forEach((failure) => {
			const row = document.createElement('tr');
			const page = document.createElement('td');
			const link = document.createElement('a');
			link.href = failure.url;
			link.target = '_blank';
			link.rel = 'noopener noreferrer';
			link.textContent = failure.url;
			page.appendChild(link);
			const reason = document.createElement('td');
			reason.textContent = failure.reason || strings.failedReason || 'Page could not be inspected.';
			row.append(page, reason);
			tbody.appendChild(row);
		});
		if (!failures.length) {
			const row = document.createElement('tr');
			const cell = document.createElement('td');
			cell.colSpan = 2;
			cell.textContent = strings.noItems || 'No items found.';
			row.appendChild(cell);
			tbody.appendChild(row);
		}
	};
	const scan = async () => {
		scanButton.disabled = true;
		say(status, strings.scanning || 'Checking WordPress structure…');
		const candidates = [
			...(Array.isArray(config.structureUrls) ? config.structureUrls : []),
			...(seeds.value || '').split(/\r?\n/).map((value) => ({ url: value.trim(), title: 'Manual URL', type: 'manual' })).filter((item) => item.url)
		];
		const boundedCandidates = candidates.slice(0, 100);
		const previous = new Map(pages.map((page) => [page.url, page]));
		const discovered = new Map();
		const failures = [];
		for (const item of boundedCandidates) {
			try {
				const url = canonical(item.url);
				if (!url || !shouldVisit(url)) continue;
				if (discovered.has(url)) continue;
				const response = await fetch(url, { credentials: 'same-origin', redirect: 'follow', cache: 'no-store' });
				const finalUrl = canonical(response.url, url);
				if (!response.ok || !finalUrl) throw new Error('HTTP ' + response.status);
				const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
				const old = previous.get(finalUrl) || previous.get(url) || {};
				discovered.set(finalUrl, {
					url: finalUrl,
					title: item.title || (doc.querySelector('title')?.textContent || finalUrl).trim().slice(0, 250),
					type: item.type || 'manual',
					status: old.status || 'pending',
					issue: old.issue || '',
					note: old.note || '',
					styles: uniqueAssets(assetsFromDocument(doc, 'styles')),
					scripts: uniqueAssets(assetsFromDocument(doc, 'scripts')),
					checkedAt: old.checkedAt || ''
				});
			} catch (error) {
				failures.push({ url: item.url, reason: error?.message || 'Inspection failed' });
			}
		}
		pages = Array.from(discovered.values());
		currentPage = 1;
		renderFailures(failures);
		render();
		const message = (strings.scanDone || '%1$d pages inspected.').replace('%1$d', String(pages.length));
		const failureMessage = failures.length ? ' ' + (strings.failedCount || '%d page(s) could not be inspected.').replace('%d', String(failures.length)) : '';
		say(status, message + failureMessage);
		scanButton.disabled = false;
	};

	const save = async () => {
		if (!pages.length) return;
		saveButton.disabled = true;
		say(saveStatus, strings.saving || 'Saving…');
		try {
			const body = new URLSearchParams();
			body.set('action', 'wpswup_save_compatibility_report');
			body.set('nonce', config.nonce);
			body.set('report', JSON.stringify({ pages }));
			const response = await fetch(config.ajaxUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body });
			const result = await response.json();
			if (!response.ok || !result.success) throw new Error(result.data?.message || 'Save failed');
			config.report = result.data.report;
			say(saveStatus, strings.saved || 'Saved.');
		} catch (error) {
			say(saveStatus, strings.saveFailed || 'Could not save report.', true);
		} finally {
			saveButton.disabled = false;
		}
	};

	scanButton.addEventListener('click', scan);
	saveButton.addEventListener('click', save);
	render();
})();
