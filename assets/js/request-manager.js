(() => {
	'use strict';

	if (window.WPSwupRequests) return;

	const scopes = new Set();
	let nextScopeId = 1;

	const dispatch = (name, detail) => {
		document.dispatchEvent(new CustomEvent('wpswup:' + name, { detail }));
	};

	const abortError = () => {
		const error = new Error('This page request scope has been aborted.');
		error.name = 'AbortError';
		return error;
	};

	const createScope = (options = {}) => {
		const id = nextScopeId++;
		const persistent = options.persistent === true;
		const scopeController = typeof window.AbortController === 'function' ? new window.AbortController() : null;
		const controllers = new Set();
		const tracked = new Set();
		let disposed = false;

		const fetch = (input, init = {}) => {
			if (disposed) return Promise.reject(abortError());

			const controller = typeof window.AbortController === 'function' ? new window.AbortController() : null;
			const externalSignal = init.signal || null;
			const url = typeof input === 'string' ? input : (input && input.url) || '';
			const method = (init.method || (input && input.method) || 'GET').toUpperCase();
			const requestInit = Object.assign({}, init);

			const abortFromScope = () => {
				if (controller && !controller.signal.aborted) controller.abort();
			};
			const abortFromExternal = () => {
				if (controller && !controller.signal.aborted) controller.abort();
			};

			if (controller) {
				controllers.add(controller);
				if (scopeController) scopeController.signal.addEventListener('abort', abortFromScope, { once: true });
				if (externalSignal) {
					if (externalSignal.aborted) abortFromExternal();
					else externalSignal.addEventListener('abort', abortFromExternal, { once: true });
				}
				requestInit.signal = controller.signal;
			}

			dispatch('request-start', { id, url, method });
			return Promise.resolve()
				.then(() => window.fetch(input, requestInit))
				.then((response) => {
					dispatch('request-end', { id, url, method, status: response.status });
					return response;
				})
				.catch((error) => {
					dispatch(error && error.name === 'AbortError' ? 'request-abort' : 'request-error', {
						id, url, method, error,
					});
					throw error;
				})
				.finally(() => {
					if (controller) {
						controllers.delete(controller);
						if (scopeController) scopeController.signal.removeEventListener('abort', abortFromScope);
						if (externalSignal) externalSignal.removeEventListener('abort', abortFromExternal);
					}
				});
		};

		const track = (request) => {
			if (!request || typeof request.abort !== 'function') return request;
			if (disposed) {
				request.abort();
				return request;
			}

			tracked.add(request);
			const release = () => tracked.delete(request);
			if (typeof request.always === 'function') request.always(release);
			else if (typeof request.then === 'function') Promise.resolve(request).then(release, release);
			return request;
		};

		const abort = () => {
			if (disposed) return;
			disposed = true;
			if (scopeController) scopeController.abort();
			controllers.forEach((controller) => controller.abort());
			tracked.forEach((request) => {
				try { request.abort(); } catch (error) {
					console.warn('[WP Swup] Could not abort a tracked request:', error);
				}
			});
			controllers.clear();
			tracked.clear();
			scopes.delete(scope);
			dispatch('request-scope-abort', { id });
		};

		const scope = Object.freeze({
			fetch,
			track,
			abort,
			persistent,
			get active() { return !disposed; },
		});
		scopes.add(scope);
		return scope;
	};

	document.addEventListener('wpswup:page-leave', () => {
		Array.from(scopes).forEach((scope) => {
			if (scope.active && !scope.persistent) scope.abort();
		});
	});

	window.WPSwupRequests = Object.freeze({ createScope });
})();
