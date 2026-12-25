(() => {
	'use strict';
	const root=document.querySelector('.wpswup-documentation');
	if(!root)return;
	const tabs=[...root.querySelectorAll('[data-doc-tab]')];
	const panels=[...root.querySelectorAll('[data-doc-panel]')];
	const activate=(id,focus=false)=>{
		tabs.forEach((tab)=>{const active=tab.dataset.docTab===id;tab.classList.toggle('is-active',active);tab.setAttribute('aria-selected',active?'true':'false');if(active&&focus)tab.focus();});
		panels.forEach((panel)=>{panel.hidden=panel.dataset.docPanel!==id;});
	};
	tabs.forEach((tab)=>tab.addEventListener('click',()=>activate(tab.dataset.docTab)));
	const requested=window.location.hash.replace('#wpswup-doc-','');
	activate(tabs.some(tab=>tab.dataset.docTab===requested)?requested:'usage');
})();