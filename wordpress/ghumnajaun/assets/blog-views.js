(() => {
	// Keep every sidebar link reachable via normal page scrolling, even when rankings change.
	const sidebar = document.querySelector('#gj .blog-sidebar');
	if (sidebar) {
		const updateSidebarHeight = () => sidebar.style.setProperty('--gj-blog-sidebar-height', `${sidebar.offsetHeight}px`);
		updateSidebarHeight();
		if ('ResizeObserver' in window) new window.ResizeObserver(updateSidebarHeight).observe(sidebar);
	}
	// Preserve native table semantics and editor content; only add a scrolling wrapper.
	const body = document.querySelector('#gj-post-body');
	if (body) {
		for (const table of body.querySelectorAll('table')) {
			if (table.parentElement.closest('table')) continue; // Nested cells stay within the outer scroll region.
			let wrapper = table.parentElement;
			if (!wrapper.matches('.blog-table-scroll, .wp-block-table, [role="region"]')) {
				wrapper = document.createElement('div');
				table.before(wrapper);
				wrapper.append(table);
			}
			wrapper.classList.add('blog-table-scroll');
			if (!wrapper.hasAttribute('role')) wrapper.setAttribute('role', 'region');
			if (!wrapper.hasAttribute('aria-label') && !wrapper.hasAttribute('aria-labelledby')) {
				wrapper.setAttribute('aria-label', table.caption?.textContent.trim() || body.dataset.tableLabel || 'Scrollable table');
			}
			if (!wrapper.hasAttribute('tabindex')) wrapper.tabIndex = 0;
		}
	}
	const article = document.querySelector('[data-blog-views-url]');
	if (!article) return;
	const meta = article.querySelector('[data-blog-view-meta]');
	const label = article.querySelector('[data-blog-view-label]');
	const popular = article.querySelector('[data-blog-popular]');
	const list = article.querySelector('[data-blog-popular-list]');
	let pending = false;
	const validCount = (count) => Number.isSafeInteger(count) && count >= 0;
	const formatter = new Intl.NumberFormat(document.documentElement.lang || undefined);
	const countLabel = (count) =>
		(count === 1 ? article.dataset.viewSingular : article.dataset.viewPlural)
			.replace('%s', formatter.format(count));

	async function refresh() {
		if (document.hidden || pending) return;
		pending = true;
		try {
			const response = await fetch(article.dataset.blogViewsUrl, { cache: 'no-store', credentials: 'omit' });
			if (!response.ok) return;
			const data = await response.json();
			if (!validCount(data.count) || !Array.isArray(data.posts)) return;
			if (meta && label) {
				label.textContent = countLabel(data.count);
				meta.hidden = data.count === 0;
			}
			if (popular && list) {
				const rows = [];
				for (const post of data.posts.slice(0, 5)) {
					if (!post || typeof post.title !== 'string' || !validCount(post.count) || post.count === 0) continue;
					let url;
					try { url = new URL(post.url, window.location.href); } catch { continue; }
					if (url.origin !== window.location.origin || !/^https?:$/.test(url.protocol)) continue;
					const li = document.createElement('li');
					const link = document.createElement('a');
					link.href = url.href;
					link.textContent = post.title;
					const count = document.createElement('span');
					count.className = 'blog-sidebar-count';
					count.textContent = countLabel(post.count);
					li.append(link, count);
					rows.push(li);
				}
				list.replaceChildren(...rows);
				popular.hidden = rows.length === 0;
			}
		} catch {
			// Preserve the last verified server-rendered snapshot during an outage.
		} finally {
			pending = false;
		}
	}
	refresh();
	window.setInterval(refresh, 60000);
	document.addEventListener('visibilitychange', refresh);
})();
