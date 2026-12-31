(() => {
	'use strict';
	document.querySelectorAll('[data-content-share]').forEach((group) => {
		const copy = group.querySelector('[data-share-copy]');
		const native = group.querySelector('[data-share-native]');
		const status = group.querySelector('[data-share-status]');
		const fallback = group.querySelector('[data-share-fallback]');
		const url = group.dataset.shareUrl;
		const title = group.dataset.shareTitle;
		const showStatus = (message) => {
			status.hidden = false;
			status.textContent = message;
		};
		const copyLink = async () => {
			fallback.hidden = true;
			try {
				if (!navigator.clipboard || !navigator.clipboard.writeText) throw new Error('Clipboard unavailable');
				await navigator.clipboard.writeText(url);
				showStatus(group.dataset.shareCopied);
			} catch {
				showStatus(group.dataset.shareCopyManual);
				fallback.hidden = false;
				fallback.focus();
				fallback.select();
			}
		};
		copy.hidden = false;
		copy.addEventListener('click', copyLink);
		if (typeof navigator.share === 'function') {
			native.hidden = false;
			native.addEventListener('click', async () => {
				try {
					await navigator.share({ title, url });
				} catch (error) {
					if (error.name !== 'AbortError') await copyLink();
				}
			});
		}
	});
})();
