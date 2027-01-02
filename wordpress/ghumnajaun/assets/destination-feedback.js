document.querySelectorAll('.trip-feedback-form, .trip-business-form').forEach((form) => {
	// The hidden AJAX field named "action" shadows the form.action property.
	const endpoint = form.getAttribute('action');
	const button = form.querySelector('button[type="submit"]');
	const status = form.querySelector('[role="status"]');
	button.disabled = false;
	form.addEventListener('submit', async (event) => {
		event.preventDefault();
		if (button.disabled || !form.reportValidity()) return;
		button.disabled = true;
		form.setAttribute('aria-busy', 'true');
		status.hidden = false;
		status.textContent = form.dataset.sending;
		delete status.dataset.state;
		const controller = new AbortController();
		const timeout = setTimeout(() => controller.abort(), 30000);
		const request = async (body) => {
			const response = await fetch(endpoint, {
				method: 'POST', body, credentials: 'same-origin', cache: 'no-store',
				headers: { Accept: 'application/json' }, signal: controller.signal,
			});
			return response.json();
		};
		try {
			const fresh = await request(new URLSearchParams({ action: form.dataset.nonceAction || 'gj_feedback_nonce' }));
			if (!fresh.success || !fresh.data?.nonce) throw new Error('failed');
			const data = new FormData(form);
			data.set('gj_nonce', fresh.data.nonce);
			const result = await request(data);
			if (!result.success) throw new Error(result.data?.code || 'failed');
			form.reset();
			status.dataset.state = 'success';
			status.textContent = form.dataset.success;
		} catch (error) {
			status.dataset.state = 'error';
			status.textContent = ['invalid', 'limited'].includes(error.message)
				? form.dataset[error.message] : form.dataset.failed;
		} finally {
			clearTimeout(timeout);
			form.removeAttribute('aria-busy');
			button.disabled = false;
		}
	});
});
