(() => {
	'use strict';

	if (window.WPSwupLifecycle) return;

	const registrations = new Set();
	let swup = null;
	let activeVisit = null;
	let contentReplaced = false;
	let pageLeaving = false;
	let initialPageReady = false;
	let pendingVisit = null;

	const getContext = (visit) => {
		const currentVisit = visit || activeVisit;
		return {
			swup,
			visit: currentVisit,
			from: currentVisit && currentVisit.from && currentVisit.from.url || window.location.href,
			to: currentVisit && currentVisit.to && currentVisit.to.url || window.location.href,
		};
	};

	const emit = (name, visit) => {
		document.dispatchEvent(new CustomEvent('wpswup:' + name, {
			detail: getContext(visit),
		}));
	};

	const initialize = (registration, visit) => {
		if (!swup || registration.active) return;

		registration.active = true;
		try {
			const cleanup = registration.init(getContext(visit));
			registration.cleanup = typeof cleanup === 'function' ? cleanup : null;
		} catch (error) {
			registration.active = false;
			console.error('[WP Swup] Lifecycle init failed:', error);
		}
	};

	const destroy = (registration, visit) => {
		if (!registration.active) return;

		registration.active = false;
		try {
			if (registration.cleanup) {
				registration.cleanup(getContext(visit));
			} else if (typeof registration.destroy === 'function') {
				registration.destroy(getContext(visit));
			}
		} catch (error) {
			console.error('[WP Swup] Lifecycle cleanup failed:', error);
		} finally {
			registration.cleanup = null;
		}
	};

	const initializeAll = (visit) => {
		registrations.forEach((registration) => initialize(registration, visit));
	};

	const destroyAll = (visit) => {
		registrations.forEach((registration) => destroy(registration, visit));
	};

	const initializeInitialPage = () => {
		const ready = () => {
			initialPageReady = true;
			initializeAll(pendingVisit);
			emit('page-ready', pendingVisit);
			pendingVisit = null;
		};

		if (document.readyState === 'complete') {
			ready();
		} else {
			window.addEventListener('load', ready, { once: true });
		}
	};

	const leavePage = (visit) => {
		if (pageLeaving) return;
		pageLeaving = true;
		emit('page-leave', visit);
		destroyAll(visit);
	};

	const connect = (instance) => {
		if (!instance || !instance.hooks || swup === instance) return;

		swup = instance;

		swup.hooks.on('visit:start', (visit) => {
			activeVisit = visit;
			contentReplaced = false;
			pageLeaving = false;
			emit('before-request', visit);
		});

		swup.hooks.on('animation:out:start', leavePage);
		swup.hooks.on('animation:skip', leavePage);

		swup.hooks.before('content:replace', (visit) => {
			leavePage(visit);
			emit('before-content-replace', visit);
		});

		swup.hooks.on('content:replace', (visit) => {
			contentReplaced = true;
			emit('content-replaced', visit);
		});

		swup.hooks.on('page:view', (visit) => {
			if (!initialPageReady) {
				pendingVisit = visit;
				return;
			}
			initializeAll(visit);
			emit('page-ready', visit);
		});

		swup.hooks.on('visit:abort', (visit) => {
			if (!contentReplaced) {
				pageLeaving = false;
				if (initialPageReady) initializeAll(visit);
			}
			activeVisit = null;
		});

		swup.hooks.on('visit:end', (visit) => {
			emit('transition-complete', visit);
			activeVisit = null;
			contentReplaced = false;
			pageLeaving = false;
		});

		initializeInitialPage();
	};

	const register = (callbacks) => {
		if (!callbacks || typeof callbacks.init !== 'function') {
			throw new TypeError('WPSwupLifecycle.register() requires an init function.');
		}

		const registration = {
			init: callbacks.init,
			destroy: callbacks.destroy,
			active: false,
			cleanup: null,
		};

		registrations.add(registration);
		if (swup && initialPageReady) initialize(registration, activeVisit);

		return () => {
			destroy(registration, activeVisit);
			registrations.delete(registration);
		};
	};

	window.WPSwupLifecycle = Object.freeze({ register });

	window.addEventListener('wpswup:initialized', (event) => {
		connect((event.detail && event.detail.swup) || window.WPSwup);
	}, { once: true });

	if (window.WPSwup) connect(window.WPSwup);
})();
