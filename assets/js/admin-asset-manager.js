(() => {
	'use strict';
	const config = window.WPSwupAssetManager;
	if (!config) return;
	const body = document.querySelector('#wpswup-asset-table tbody');
	const status = document.getElementById('wpswup-asset-status');
	const urlsField = document.getElementById('wpswup-scan-urls');
	const search = document.getElementById('wpswup-asset-search');
	const typeFilter = document.getElementById('wpswup-asset-type');
	const scanButton = document.getElementById('wpswup-scan-assets');
	const saveButton = document.getElementById('wpswup-save-assets');
	let assets = [];
	const policies = {
		scripts: [['once',config.strings.policies.once],['ignore',config.strings.policies.ignore],['reload',config.strings.policies.reload],['reinitialize',config.strings.policies.reinitialize],['preload',config.strings.policies.preloadScript]],
		styles: [['page',config.strings.policies.page],['persist',config.strings.policies.persist],['preload',config.strings.policies.preloadStyle]]
	};
	const say = (message, error = false) => { status.textContent = message; status.classList.toggle('wpswup-error', error); };
	const ownerOf = (src) => {
		if (!src) return config.strings.owners.inline;
		try {
			const u = new URL(src), p = u.pathname;
			const plugin = p.match(/\/wp-content\/plugins\/([^/]+)/);
			const theme = p.match(/\/wp-content\/themes\/([^/]+)/);
			if (plugin) return config.strings.owners.plugin + ': ' + plugin[1];
			if (theme) return config.strings.owners.theme + ': ' + theme[1];
			if (p.includes('/wp-includes/')) return config.strings.owners.core;
			return u.origin === location.origin ? config.strings.owners.site : config.strings.owners.external;
		} catch { return config.strings.owners.unknown; }
	};
	const getHandle = (id, type) => id ? id.replace(type === 'scripts' ? /-js$/ : /-css$/, '') : '';
	const add = (type, item, path) => {
		const handle = item.handle || item.src;
		if (!handle) return;
		const key = type + ':' + handle;
		let asset = assets.find((entry) => entry.key === key);
		if (!asset) {
			const saved = config.assets?.[type]?.[handle];
			asset = { key, type, handle, src: item.src || '', owner: item.owner || ownerOf(item.src), policy: saved?.policy || (type === 'scripts' ? 'once' : 'page'), pages: [] };
			assets.push(asset);
		}
		if (item.src && !asset.src) asset.src = item.src;
		if (path && !asset.pages.includes(path)) asset.pages.push(path);
	};
	const render = () => {
		const q = (search.value || '').toLowerCase(), f = typeFilter.value;
		const visible = assets.filter((a) => (f === 'all' || f === a.type) && (a.handle + ' ' + a.src + ' ' + a.owner).toLowerCase().includes(q));
		body.replaceChildren();
		if (!visible.length) {
			const tr = document.createElement('tr'), td = document.createElement('td');
			td.colSpan = 4; td.textContent = config.strings.noAssets; tr.appendChild(td); body.appendChild(tr); return;
		}
		visible.forEach((asset) => {
			const tr = document.createElement('tr'), name = document.createElement('td'), strong = document.createElement('strong');
			strong.textContent = asset.handle; name.appendChild(strong);
			if (asset.src) { const small = document.createElement('small'); small.className = 'wpswup-asset-url'; small.textContent = asset.src; name.appendChild(small); }
			const owner = document.createElement('td'); owner.textContent = asset.owner;
			const kind = document.createElement('td'); kind.textContent = asset.type === 'scripts' ? config.strings.assetTypes.script : config.strings.assetTypes.style;
			const policy = document.createElement('td'), select = document.createElement('select');
			select.setAttribute('aria-label', config.strings.policyFor.replace('%s', asset.handle));
			policies[asset.type].forEach(([value,label]) => { const option = document.createElement('option'); option.value = value; option.textContent = label; select.appendChild(option); });
			select.value = asset.policy; select.addEventListener('change', () => { asset.policy = select.value; });
			policy.appendChild(select); tr.append(name,owner,kind,policy); body.appendChild(tr);
		});
	};
	const scan = async () => {
		scanButton.disabled = true; say(config.strings.scanning);
		const urls = (urlsField.value || config.homeUrl).split(/\r?\n/).map((v) => v.trim()).filter(Boolean);
		try {
			for (const value of urls) {
				const url = new URL(value, config.homeUrl);
				if (url.origin !== new URL(config.homeUrl).origin) throw new Error(config.strings.urlRejected);
				const response = await fetch(url.href, { credentials: 'same-origin', redirect: 'follow' });
				if (!response.ok) throw new Error('HTTP ' + response.status + ': ' + url.href);
				if (new URL(response.url).origin !== new URL(config.homeUrl).origin) throw new Error(config.strings.urlRejected);
				const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
				const pagePath = url.pathname + url.search;
				doc.querySelectorAll('script[src]').forEach((el) => {
					const src = el.src || '', handle = getHandle(el.id, 'scripts');
					if (src || handle) add('scripts', { handle, src, owner: ownerOf(src) }, pagePath);
				});
				doc.querySelectorAll('link[rel~="stylesheet"][href]').forEach((el) => {
					const src = el.href || '', handle = getHandle(el.id, 'styles');
					if (src || handle) add('styles', { handle, src, owner: ownerOf(src) }, pagePath);
				});
				
			}
			render(); say(config.strings.pageScanned.replace('%1$d', urls.length).replace('%2$d', assets.length));
		} catch (error) { console.error('[WP Swup Asset Manager]', error); say(error.message || config.strings.failed, true); }
		finally { scanButton.disabled = false; }
	};
	const save = async () => {
		saveButton.disabled = true; say(config.strings.saving);
		try {
			const data = new URLSearchParams();
			data.set('action','wpswup_save_asset_registry'); data.set('nonce',config.nonce);
			data.set('assets',JSON.stringify(assets.map(({type,handle,src,owner,policy,pages}) => ({type:type === 'scripts' ? 'script' : 'style',handle,src,owner,policy,pages}))));
			const response = await fetch(config.ajaxUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:data});
			const result = await response.json();
			if (!response.ok || !result.success) throw new Error(result.data?.message || config.strings.failed);
			config.assets = result.data.assets; say(config.strings.saveDone);
		} catch (error) { console.error('[WP Swup Asset Manager]',error); say(error.message || config.strings.failed,true); }
		finally { saveButton.disabled = false; }
	};
	Object.entries(config.assets || {}).forEach(([type,entries]) => Object.values(entries || {}).forEach((entry) => {
		assets.push({key:type+':'+entry.handle,type,handle:entry.handle,src:entry.src||'',owner:entry.owner||config.strings.owners.unknown,policy:entry.policy||(type==='scripts'?'once':'page'),pages:Array.isArray(entry.pages)?entry.pages:[]});
	}));
	scanButton.addEventListener('click',scan); saveButton.addEventListener('click',save);
	search.addEventListener('input',render); typeFilter.addEventListener('change',render); render();
})();
