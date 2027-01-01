(() => {
	'use strict';

	const config = window.WPSwupAssetManager;
	if (!config) return;

	const status = document.getElementById('wpswup-asset-status');
	const saveButton = document.getElementById('wpswup-save-assets');

	if (!status || !saveButton) return;

	const say = (message, error = false) => {
		status.textContent = message;
		status.classList.toggle('wpswup-error', error);
	};

	const save = async () => {
		const policies = Array.from(document.querySelectorAll('.wpswup-asset-policy')).map((field) => ({
			type: field.dataset.type,
			handle: field.dataset.handle,
			policy: field.value,
		}));

		if (!policies.length) {
			say(config.strings.changed);
			return;
		}

		saveButton.disabled = true;
		say(config.strings.saving);

		try {
			const body = new URLSearchParams();
			body.set('action', 'wpswup_save_asset_registry');
			body.set('nonce', config.nonce);
			body.set('policies', JSON.stringify(policies));

			const response = await fetch(config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString(),
			});
			const result = await response.json();

			if (!response.ok || !result.success) {
				throw new Error(result?.data?.message || config.strings.failed);
			}

			say(config.strings.saved);
		} catch (error) {
			say(error.message || config.strings.failed, true);
		} finally {
			saveButton.disabled = false;
		}
	};

	saveButton.addEventListener('click', save);
})();
