(() => {
	'use strict';
	const config = window.WPSwupAssetManager;
	if (!config) return;
	const body = document.querySelector('#wpswup-asset-table tbody');
	const dependencyBody = document.querySelector('#wpswup-dependency-table tbody');
	const status = document.getElementById('wpswup-asset-status');
	const urlsField = document.getElementById('wpswup-scan-urls');
	const search = document.getElementById('wpswup-asset-search');
	const typeFilter = document.getElementById('wpswup-asset-type');
	const scanButton = document.getElementById('wpswup-scan-assets');
	const saveButton = document.getElementById('wpswup-save-assets');
	const table = document.getElementById('wpswup-asset-table');
	let assets = [];
	let sort = { key: 'handle', direction: 'asc' };
	let dependencySort = { key: 'parent', direction: 'asc' };
	const perPage = Math.max(1, Number(config.perPage) || 20);
	let currentPage = 1;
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
	const isManagedAsset = (value) => {
		try {
			const url = new URL(value, config.homeUrl);
			const path = url.pathname.replace(/\/+$/, '') + '/';
			return (config.assetRoots || []).some((root) => {
				try {
					const rootUrl = new URL(root, config.homeUrl);
					const rootPath = rootUrl.pathname.replace(/\/+$/, '') + '/';
					return path.startsWith(rootPath);
				} catch { return false; }
			});
		} catch { return false; }
	};
	const hash = (value) => { let h = 2166136261; for (let i=0;i<value.length;i++) { h ^= value.charCodeAt(i); h = Math.imul(h,16777619); } return (h>>>0).toString(16); };
	const handleFromUrl = (url) => {
		const parsed = new URL(url);
		const base = parsed.pathname.split('/').filter(Boolean).pop() || 'stylesheet';
		return 'import-' + base.replace(/\.css$/i,'').replace(/[^a-z0-9_-]/gi,'-').toLowerCase().slice(0,32) + '-' + hash(url);
	};
	const add = (type, item, path) => {
		const handle = item.handle || item.src;
		if (!handle || !isManagedAsset(item.src)) return null;
		const key = type + ':' + handle;
		let asset = assets.find((entry) => entry.key === key || (item.src && entry.type === type && entry.src === item.src));
		if (!asset) {
			const saved = config.assets?.[type]?.[handle];
			asset = { key, type, handle, src: item.src || '', owner: item.owner || ownerOf(item.src), policy: saved?.policy || (type === 'scripts' ? 'once' : 'page'), pages: [], dependencies: Array.isArray(saved?.dependencies) ? saved.dependencies.slice() : [] };
			assets.push(asset);
		}
		if (item.src && !asset.src) asset.src = item.src;
		if (path && !asset.pages.includes(path)) asset.pages.push(path);
		if (Array.isArray(item.dependencies)) item.dependencies.forEach((dep) => { if (!asset.dependencies.includes(dep)) asset.dependencies.push(dep); });
		return asset;
	};
	const renderDependencies = () => {
		const edges = [];
		assets.forEach((a) => (a.dependencies || []).forEach((dep) => edges.push({ parent: a.src || a.handle, child: dep })));
		edges.sort((a,b) => { const cmp=String(a[dependencySort.key]).localeCompare(String(b[dependencySort.key]),undefined,{numeric:true,sensitivity:'base'}); return dependencySort.direction==='asc'?cmp:-cmp; });
		dependencyBody.replaceChildren();
		document.querySelectorAll('#wpswup-dependency-table thead th').forEach((th) => {
			const column = Array.from(th.classList).find((name) => name.indexOf('column-') === 0)?.slice(7);
			if (!column) return;
			const active = column === dependencySort.key;
			th.setAttribute('aria-sort', active ? (dependencySort.direction === 'asc' ? 'ascending' : 'descending') : 'none');
			th.classList.toggle('sorted', active);
			th.classList.toggle('asc', active && dependencySort.direction === 'asc');
			th.classList.toggle('desc', active && dependencySort.direction === 'desc');
		});
		if (!edges.length) {
			const tr=document.createElement('tr'),td=document.createElement('td'); td.colSpan=2; td.textContent=config.strings.noDependencies; tr.appendChild(td); dependencyBody.appendChild(tr); return;
		}
		edges.forEach((edge) => { const tr=document.createElement('tr'),a=document.createElement('td'),b=document.createElement('td'); a.textContent=edge.parent; b.textContent=edge.child; tr.append(a,b); dependencyBody.appendChild(tr); });
	};
	const sortValue = (asset,key) => {
		if (key === 'pages') return asset.pages.length;
		if (key === 'type') return asset.type === 'scripts' ? config.strings.assetTypes.script : config.strings.assetTypes.style;
		return key === 'handle' ? asset.handle + ' ' + asset.src : String(asset[key] || '');
	};
	const updateSortHeaders = () => {
		table.querySelectorAll('thead th').forEach((th) => {
			const column = Array.from(th.classList).find((name) => name.indexOf('column-') === 0)?.slice(7);
			if (!column) return;
			const active = column === sort.key;
			th.setAttribute('aria-sort', active ? (sort.direction === 'asc' ? 'ascending' : 'descending') : 'none');
			th.classList.toggle('sorted', active);
			th.classList.toggle('asc', active && sort.direction === 'asc');
			th.classList.toggle('desc', active && sort.direction === 'desc');
		});
	};
	const renderPagination = (total) => {
		const pageCount = Math.max(1, Math.ceil(total / perPage));
		currentPage = Math.min(currentPage, pageCount);
		const navs = [table.previousElementSibling, table.nextElementSibling].filter((node) => node && node.classList.contains('tablenav'));
		navs.forEach((nav) => {
			const container = nav.querySelector('.tablenav-pages');
			if (!container) return;
			container.replaceChildren();
			const count = document.createElement('span');
			count.className = 'displaying-num';
			count.textContent = total + ' ' + (total === 1 ? config.strings.item : config.strings.items);
			container.appendChild(count);
			const links = document.createElement('span');
			links.className = 'pagination-links';
			const previous = document.createElement('button');
			previous.type = 'button';
			previous.className = 'button';
			previous.textContent = '‹';
			previous.setAttribute('aria-label', config.strings.previousPage);
			previous.disabled = currentPage <= 1;
			previous.addEventListener('click', () => { if (currentPage > 1) { currentPage--; render(); } });
			const current = document.createElement('span');
			current.className = 'paging-input';
			current.textContent = currentPage + ' / ' + pageCount;
			const next = document.createElement('button');
			next.type = 'button';
			next.className = 'button';
			next.textContent = '›';
			next.setAttribute('aria-label', config.strings.nextPage);
			next.disabled = currentPage >= pageCount;
			next.addEventListener('click', () => { if (currentPage < pageCount) { currentPage++; render(); } });
			links.append(previous, current, next);
			container.appendChild(links);
		});
	};
	const render = () => {
		const q = (search.value || '').toLowerCase(), f = typeFilter.value;
		const visible = assets.filter((a) => (f === 'all' || f === a.type) && (a.handle + ' ' + a.src + ' ' + a.owner + ' ' + a.pages.join(' ')).toLowerCase().includes(q));
		visible.sort((a,b) => { const av=sortValue(a,sort.key), bv=sortValue(b,sort.key); let cmp=typeof av==='number'&&typeof bv==='number'?av-bv:String(av).localeCompare(String(bv),undefined,{numeric:true,sensitivity:'base'}); return sort.direction==='asc'?cmp:-cmp; });
		currentPage = Math.min(currentPage, Math.max(1, Math.ceil(visible.length / perPage)));
		const pageItems = visible.slice((currentPage - 1) * perPage, currentPage * perPage);
		body.replaceChildren();
		renderPagination(visible.length);
		if (!visible.length) { const tr=document.createElement('tr'),td=document.createElement('td'); td.colSpan=5; td.textContent=config.strings.noAssets; tr.appendChild(td); body.appendChild(tr); renderDependencies(); updateSortHeaders(); return; }
		pageItems.forEach((asset) => {
			const tr=document.createElement('tr'),name=document.createElement('td'),strong=document.createElement('strong');
			strong.textContent=asset.handle; name.appendChild(strong);
			if (asset.src) { const small=document.createElement('small'); small.className='wpswup-asset-url'; small.textContent=asset.src; name.appendChild(small); }
			const owner=document.createElement('td'); owner.textContent=asset.owner;
			const kind=document.createElement('td'); kind.textContent=asset.type==='scripts'?config.strings.assetTypes.script:config.strings.assetTypes.style;
			const policy=document.createElement('td'),select=document.createElement('select');
			select.setAttribute('aria-label',config.strings.policyFor.replace('%s',asset.handle));
			policies[asset.type].forEach(([value,label])=>{const option=document.createElement('option');option.value=value;option.textContent=label;select.appendChild(option);});
			select.value=asset.policy;select.addEventListener('change',()=>{asset.policy=select.value;});
			policy.appendChild(select);
			const pages=document.createElement('td'); pages.textContent=String(asset.pages.length);
			tr.append(name,owner,kind,policy,pages);body.appendChild(tr);
		});
		renderDependencies(); updateSortHeaders();
	};
	const importPattern = /@import\s+(?:url\(\s*)?(?:(['"])(.*?)\1|([^)'"\s]+))\s*\)?[^;]*;/gi;
	const followCssImports = async (css, cssBaseUrl, parentAsset, pagePath, visited, depth) => {
		if (depth > 8 || visited.size > 250) return;
		const matches=css.matchAll(importPattern);
		for (const match of matches) {
			const raw=(match[2]||match[3]||'').trim();
			if(!raw||raw.startsWith('data:')||raw.startsWith('#')) continue;
			let imported; try { imported=new URL(raw,cssBaseUrl); } catch { continue; }
			if(!/^https?:$/.test(imported.protocol) || !isManagedAsset(imported.href)) continue;
			const importedUrl=imported.href;
			if(!parentAsset.dependencies.includes(importedUrl)) parentAsset.dependencies.push(importedUrl);
			const child=add('styles',{handle:handleFromUrl(importedUrl),src:importedUrl,owner:ownerOf(importedUrl)},pagePath);
			if(child) await scanCssImports(importedUrl,child,pagePath,visited,depth+1);
		}
	};
	const scanCssImports = async (cssUrl, parentAsset, pagePath, visited, depth) => {
		if (depth > 8 || visited.has(cssUrl) || visited.size > 250) return;
		visited.add(cssUrl);
		let response;
		try { response=await fetch(cssUrl,{credentials:new URL(cssUrl).origin===location.origin?'same-origin':'omit',mode:'cors'}); if(!response.ok) return; }
		catch(error) { console.info('[WP Swup] CSS import could not be inspected (possibly CORS):',cssUrl); return; }
		await followCssImports(await response.text(),response.url||cssUrl,parentAsset,pagePath,visited,depth+1);
	};
	const scan = async () => {
		scanButton.disabled=true;say(config.strings.scanning);
		const urls=(urlsField.value||config.homeUrl).split(/\r?\n/).map(v=>v.trim()).filter(Boolean);
		try {
			for(const value of urls) {
				const url=new URL(value,config.homeUrl);
				if(url.origin!==new URL(config.homeUrl).origin) throw new Error(config.strings.urlRejected);
				const response=await fetch(url.href,{credentials:'same-origin',redirect:'follow'});
				if(!response.ok) throw new Error('HTTP '+response.status+': '+url.href);
				if(new URL(response.url).origin!==new URL(config.homeUrl).origin) throw new Error(config.strings.urlRejected);
				const doc=new DOMParser().parseFromString(await response.text(),'text/html');
				const pagePath=url.pathname+url.search;
				const manifestElement=doc.querySelector('#wpswup-asset-manifest');
				if(manifestElement) {
					try {
						const manifest=JSON.parse(manifestElement.textContent||'{}');
						['scripts','styles'].forEach((type)=>((manifest[type]||[]).forEach((entry)=>{
							if(!entry||!entry.handle)return;
							add(type,{handle:entry.handle,src:entry.src||'',owner:ownerOf(entry.src),dependencies:Array.isArray(entry.dependencies)?entry.dependencies:[]},url.pathname+url.search);
						})));
					} catch(error) { console.warn('[WP Swup] Invalid WordPress asset manifest:',error); }
				}
				const baseElement=doc.querySelector('base[href]');
				const baseUrl=baseElement?new URL(baseElement.getAttribute('href'),response.url).href:response.url;
				doc.querySelectorAll('script[src]').forEach((el)=>{const src=new URL(el.getAttribute('src'),baseUrl).href,handle=(el.id||'').replace(/-js$/,'');if(src||handle)add('scripts',{handle,src,owner:ownerOf(src)},pagePath);});
				for(const el of doc.querySelectorAll('link[rel~="stylesheet"][href]')) {
					const src=new URL(el.getAttribute('href'),baseUrl).href,handle=(el.id||'').replace(/-css$/,'');
					const asset=add('styles',{handle,src,owner:ownerOf(src)},pagePath);
					if(asset&&src) await scanCssImports(src,asset,pagePath,new Set(),0);
				}
				let inlineIndex=0;
				for(const styleElement of doc.querySelectorAll('style')) {
					const css=styleElement.textContent||'';
					if(!/@import\s/i.test(css)) continue;
					const inlineAsset=add('styles',{handle:'inline-style-'+hash(pagePath+'-'+inlineIndex++),src:'',owner:config.strings.owners.inline},pagePath);
					if(inlineAsset) await followCssImports(css,baseUrl,inlineAsset,pagePath,new Set(),0);
				}
			}
			render();say(config.strings.pageScanned.replace('%1$d',urls.length).replace('%2$d',assets.length));
		} catch(error) {console.error('[WP Swup Asset Manager]',error);say(error.message||config.strings.failed,true);}
		finally {scanButton.disabled=false;}
	};
	const save = async () => {
		saveButton.disabled=true;say(config.strings.saving);
		try {
			const data=new URLSearchParams();data.set('action','wpswup_save_asset_registry');data.set('nonce',config.nonce);
			data.set('assets',JSON.stringify(assets.map(({type,handle,src,owner,policy,pages,dependencies})=>({type:type==='scripts'?'script':'style',handle,src,owner,policy,pages,dependencies}))));
			const response=await fetch(config.ajaxUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:data});
			const result=await response.json();if(!response.ok||!result.success)throw new Error(result.data?.message||config.strings.failed);
			config.assets=result.data.assets;say(config.strings.saveDone);
		} catch(error) {console.error('[WP Swup Asset Manager]',error);say(error.message||config.strings.failed,true);}
		finally {saveButton.disabled=false;}
	};
	Object.entries(config.assets||{}).forEach(([type,entries])=>Object.values(entries||{}).forEach((entry)=>assets.push({key:type+':'+entry.handle,type,handle:entry.handle,src:entry.src||'',owner:entry.owner||config.strings.owners.unknown,policy:entry.policy||(type==='scripts'?'once':'page'),pages:Array.isArray(entry.pages)?entry.pages:[],dependencies:Array.isArray(entry.dependencies)?entry.dependencies:[]})));
	table.querySelectorAll('thead th a').forEach((link) => link.addEventListener('click', (event) => {
		event.preventDefault();
		const th = link.closest('th');
		const key = Array.from(th.classList).find((name) => name.indexOf('column-') === 0)?.slice(7);
		if (!key) return;
		sort = { key, direction: sort.key === key && sort.direction === 'asc' ? 'desc' : 'asc' };
		render();
	}));
	document.querySelectorAll('#wpswup-dependency-table thead th a').forEach((link) => link.addEventListener('click', (event) => {
		event.preventDefault();
		const th = link.closest('th');
		const key = Array.from(th.classList).find((name) => name.indexOf('column-') === 0)?.slice(7);
		if (!key) return;
		dependencySort = { key, direction: dependencySort.key === key && dependencySort.direction === 'asc' ? 'desc' : 'asc' };
		renderDependencies();
	}));
	scanButton.addEventListener('click',scan);saveButton.addEventListener('click',save);search.addEventListener('input',()=>{currentPage=1;render();});typeFilter.addEventListener('change',()=>{currentPage=1;render();});render();
})();