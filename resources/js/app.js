import '../css/app.css';

const form = document.querySelector('#shortener-form');

if (form) {
	const error = document.querySelector('#shortener-error');
	const results = document.querySelector('#results');
	const note = document.querySelector('#demo-note');
	const bulkFields = document.querySelector('#bulk-fields');
	const singleFields = document.querySelector('#single-fields');

	const menuToggle = document.querySelector('.menu-toggle');
	if (menuToggle) {
		menuToggle.textContent = 'Menu';
	}

	menuToggle?.addEventListener('click', (event) => {
		const button = event.currentTarget;
		const expanded = button.getAttribute('aria-expanded') === 'true';

		button.setAttribute('aria-expanded', String(!expanded));
		button.textContent = expanded ? 'Menu' : 'Close';
		document.querySelector('.nav-links')?.classList.toggle('is-open', !expanded);
	});

	document.querySelectorAll('.mode-button').forEach((button) => {
		button.addEventListener('click', () => {
			const isBulk = button.dataset.mode === 'bulk';

			document.querySelectorAll('.mode-button').forEach((option) => {
				option.setAttribute('aria-pressed', String(option === button));
			});

			singleFields.hidden = isBulk;
			bulkFields.hidden = !isBulk;
			error.hidden = true;
			results.replaceChildren();
			note.hidden = true;
		});
	});

	const advancedToggle = document.querySelector('.advanced-toggle');
	advancedToggle?.addEventListener('click', () => {
		const expanded = advancedToggle.getAttribute('aria-expanded') === 'true';

		advancedToggle.setAttribute('aria-expanded', String(!expanded));
		document.querySelector('#advanced-panel').hidden = expanded;
	});

	const appendResults = (links) => {
		results.replaceChildren();

		for (const link of links) {
			const item = document.createElement('article');
			const details = document.createElement('div');
			const shortUrl = document.createElement('a');
			const destination = document.createElement('p');
			const controls = document.createElement('div');
			const copy = document.createElement('button');
			const qr = document.createElement('button');

			item.className = 'result-item';
			shortUrl.className = 'result-url';
			shortUrl.href = link.short_url;
			shortUrl.target = '_blank';
			shortUrl.rel = 'noreferrer';
			shortUrl.textContent = link.short_url;
			destination.className = 'result-destination';
			destination.textContent = link.destination_url;
			controls.className = 'result-controls';
			copy.className = 'button';
			copy.type = 'button';
			copy.textContent = 'Copy';
			copy.addEventListener('click', async () => {
				try {
					await navigator.clipboard.writeText(link.short_url);
					copy.textContent = 'Copied';
				} catch {
					error.textContent = 'Clipboard access is unavailable in this browser.';
					error.hidden = false;
				}
			});
			qr.className = 'button';
			qr.type = 'button';
			qr.textContent = 'QR code';
			qr.addEventListener('click', () => {
				const modal = document.createElement('div');
				const dialog = document.createElement('section');
				const close = document.createElement('button');
				const code = document.createElement('div');
				const label = document.createElement('p');

				modal.className = 'qr-modal-backdrop';
				dialog.className = 'qr-modal';
				dialog.setAttribute('role', 'dialog');
				dialog.setAttribute('aria-modal', 'true');
				close.type = 'button';
				close.textContent = 'Close';
				label.textContent = link.short_url;
				dialog.append(close, code, label);
				modal.append(dialog);
				document.body.append(modal);
				close.addEventListener('click', () => modal.remove());
				modal.addEventListener('click', (clickEvent) => {
					if (clickEvent.target === modal) {
						modal.remove();
					}
				});

				if (window.QRCode) {
					new window.QRCode(code, {
						text: link.short_url,
						width: 180,
						height: 180,
						correctLevel: window.QRCode.CorrectLevel.M,
					});
				} else {
					code.textContent = 'QR code library is unavailable.';
				}
			});

			details.append(shortUrl, destination);
			controls.append(copy, qr);
			item.append(details, controls);
			results.append(item);
		}
	};

	form.addEventListener('submit', async (event) => {
		event.preventDefault();

		const isBulk = !bulkFields.hidden;
		const urls = isBulk
			? document.querySelector('#bulk-urls').value.split(/\r?\n/).map((url) => url.trim()).filter(Boolean)
			: [form.elements.url.value.trim()];
		const submitButton = event.submitter;

		if (urls.length === 0 || urls.length > 10 || urls.some((value) => {
			try {
				return !['http:', 'https:'].includes(new URL(value).protocol);
			} catch {
				return true;
			}
		})) {
			error.textContent = urls.length > 10
				? 'You can shorten up to 10 URLs at a time.'
				: 'Enter up to 10 valid HTTP or HTTPS URLs.';
			error.hidden = false;
			return;
		}

		error.hidden = true;
		submitButton.disabled = true;

		try {
			const customCode = form.elements.custom_code?.value.trim();
			const destinations = urls.map((value) => {
				const destination = new URL(value);

				for (const name of ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content']) {
					const trackingValue = form.elements[name]?.value.trim();

					if (trackingValue) {
						destination.searchParams.set(name, trackingValue);
					}
				}

				return destination.toString();
			});
			const payload = { urls: destinations };

			if (!isBulk && customCode) {
				payload.custom_code = customCode;
			}

			const response = await fetch(form.action, {
				method: 'POST',
				headers: {
					Accept: 'application/json',
					'Content-Type': 'application/json',
					'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
				},
				body: JSON.stringify(payload),
			});
			const body = await response.json();

			if (!response.ok) {
				const message = Object.values(body.errors ?? {}).flat().find((value) => typeof value === 'string');

				throw new Error(message ?? body.message ?? 'Unable to shorten these URLs right now.');
			}

			appendResults(body.links);
			note.hidden = false;
		} catch (requestError) {
			error.textContent = requestError instanceof Error
				? requestError.message
				: 'Unable to shorten these URLs right now.';
			error.hidden = false;
		} finally {
			submitButton.disabled = false;
		}
	});
}

document.addEventListener('click', (event) => {
	if (!(event.target instanceof Element)) {
		return;
	}

	const trigger = event.target.closest('[data-qr-code-url]');
	if (!trigger) {
		return;
	}

	const modal = document.createElement('div');
	const dialog = document.createElement('section');
	const close = document.createElement('button');
	const title = document.createElement('h2');
	const code = document.createElement('div');
	const url = document.createElement('p');

	modal.className = 'fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4';
	dialog.className = 'w-full max-w-sm rounded-lg border border-neutral-200 bg-white p-6 text-center shadow-xl dark:border-neutral-700 dark:bg-neutral-900';
	dialog.setAttribute('role', 'dialog');
	dialog.setAttribute('aria-modal', 'true');
	dialog.setAttribute('aria-labelledby', 'dashboard-qr-title');
	dialog.tabIndex = -1;
	close.type = 'button';
	close.className = 'float-right rounded border border-neutral-300 px-3 py-1 text-sm dark:border-neutral-600';
	close.textContent = 'Close';
	title.id = 'dashboard-qr-title';
	title.className = 'text-lg font-semibold text-neutral-900 dark:text-white';
	title.textContent = 'QR code';
	code.className = 'mx-auto my-5 flex min-h-48 items-center justify-center';
	url.className = 'break-all text-sm text-neutral-600 dark:text-neutral-300';
	url.textContent = trigger.dataset.qrCodeUrl;
	dialog.append(close, title, code, url);
	modal.append(dialog);
	document.body.append(modal);

	const dismiss = () => modal.remove();
	close.addEventListener('click', dismiss);
	modal.addEventListener('click', (clickEvent) => {
		if (clickEvent.target === modal) {
			dismiss();
		}
	});
	modal.addEventListener('keydown', (keyEvent) => {
		if (keyEvent.key === 'Escape') {
			dismiss();
		}
	});
	dialog.focus();

	if (window.QRCode) {
		new window.QRCode(code, {
			text: trigger.dataset.qrCodeUrl,
			width: 180,
			height: 180,
			correctLevel: window.QRCode.CorrectLevel.M,
		});
	} else {
		code.textContent = 'QR code generator is unavailable.';
	}
});
