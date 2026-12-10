/* Aggregate destination visits only after the existing analytics consent. */
(() => {
	const config = window.GJ_VISIT;
	if (!config || /bot|crawl|spider|slurp|preview|headless|lighthouse/i.test(navigator.userAgent)) return;
	const key = `gj-destination-visit-${config.canonicalId}`;
	let pending = false;
	let counted = false;
	async function countVisit() {
		if (pending || counted || window.gjAnalyticsConsent !== true || document.visibilityState !== 'visible') return;
		// One visit per destination per 30 minutes in this tab, across translations.
		try {
			const previous = Number(sessionStorage.getItem(key));
			if (previous && Date.now() - previous < 30 * 60 * 1000) return;
		} catch { /* Counting still works when browser storage is unavailable. */ }
		pending = true;
		try {
			const response = await fetch(config.endpoint, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ id: config.id, consent: true }),
				keepalive: true,
			});
			if (response.ok) {
				counted = true;
				document.dispatchEvent(new CustomEvent('gj:destination-visit-recorded'));
				try { sessionStorage.setItem(key, String(Date.now())); } catch { /* Optional storage. */ }
			}
		} catch { /* Visits never interrupt the guide. A later interaction can retry. */ }
		finally { pending = false; }
	}
	// The runtime initializes saved consent before this dependent script executes.
	countVisit();
	// Consent controls update synchronously; check after their click handlers finish.
	document.addEventListener('click', (event) => {
		if (event.target.closest?.('[data-embed-consent], #gj-consent-save')) setTimeout(countVisit, 0);
	});
	window.addEventListener('storage', countVisit);
	document.addEventListener('visibilitychange', countVisit);
})();
