<script nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>">
	document.addEventListener('submit', function (event) {
		const form = event.target;
		if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post' || event.defaultPrevented) {
			return;
		}
		if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
			event.preventDefault();
			return;
		}
		if (form.dataset.submitting === 'true') {
			event.preventDefault();
			return;
		}
		const submitter = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
		if (submitter && submitter.name) {
			const value = document.createElement('input');
			value.type = 'hidden';
			value.name = submitter.name;
			value.value = submitter.value;
			form.appendChild(value);
		}
		form.dataset.submitting = 'true';
		form.setAttribute('aria-busy', 'true');
		form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (button) {
			button.disabled = true;
			if (button instanceof HTMLButtonElement) {
				button.dataset.originalText = button.textContent;
				button.textContent = button.dataset.loadingText || 'Traitement en cours…';
			} else {
				button.dataset.originalText = button.value;
				button.value = button.dataset.loadingText || 'Traitement en cours…';
			}
		});
	});
	window.addEventListener('pageshow', function () {
		document.querySelectorAll('form[data-submitting="true"]').forEach(function (form) {
			form.dataset.submitting = 'false';
			form.removeAttribute('aria-busy');
			form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (button) {
				button.disabled = false;
				if (button.dataset.originalText !== undefined) {
					if (button instanceof HTMLButtonElement) {
						button.textContent = button.dataset.originalText;
					} else {
						button.value = button.dataset.originalText;
					}
					delete button.dataset.originalText;
				}
			});
		});
	});
</script>
