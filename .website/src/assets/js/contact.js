(function () {
	const form = document.querySelector('[data-contact-form]');
	const result = document.querySelector('[data-contact-result]');
	if (!form || !result) return;
	const button = form.querySelector('button[type="submit"]');
	const failed = 'We couldn’t send your message right now. Please try again later.';

	function clearError(field) {
		field.removeAttribute('aria-invalid');
		field.closest('.field').classList.remove('field--error');
		const error = document.getElementById(field.getAttribute('aria-describedby'));
		error.hidden = true;
		error.textContent = '';
	}

	form.addEventListener('input', (event) => {
		if (event.target.matches('[aria-invalid="true"]')) clearError(event.target);
	});

	form.addEventListener('submit', async (event) => {
		event.preventDefault();
		if (button.disabled) return;
		form.querySelectorAll('[aria-invalid="true"]').forEach(clearError);
		button.disabled = true;
		result.textContent = 'Sending your message…';

		try {
			const response = await fetch(form.action, {
				method: 'POST',
				headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
				body: JSON.stringify(Object.fromEntries(new FormData(form))),
			});
			const data = await response.json();
			if (response.ok && data.ok) {
				form.reset();
				result.textContent = 'Message sent. Thanks for contacting Formwright.';
			} else {
				const message = data.message || failed;
				const field = form.elements.namedItem(data.field);
				if (field instanceof HTMLElement && field.closest('.field')) {
					const error = document.getElementById(field.getAttribute('aria-describedby'));
					field.setAttribute('aria-invalid', 'true');
					field.closest('.field').classList.add('field--error');
					error.textContent = message;
					error.hidden = false;
				}
				result.textContent = message;
			}
		} catch {
			result.textContent = failed;
		} finally {
			button.disabled = false;
			result.focus();
			window.turnstile?.reset();
		}
	});
})();
