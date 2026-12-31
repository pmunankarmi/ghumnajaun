/* Native WordPress page enhancements: search, filters, galleries, maps and consent. */
(() => {
	const root = document.getElementById('gj');
	const themeRoot = document.documentElement;
	const themeToggle = document.getElementById('gj-theme-toggle');
	const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
	function activeTheme() {
		return themeRoot.dataset.theme || (systemTheme.matches ? 'dark' : 'light');
	}
	function updateThemeToggle() {
		const nextTheme = activeTheme() === 'dark' ? 'light' : 'dark';
		themeToggle.dataset.nextTheme = nextTheme;
		themeToggle.setAttribute('aria-label', 'Switch to ' + nextTheme + ' mode');
		themeToggle.title = 'Switch to ' + nextTheme + ' mode';
	}
	themeToggle.addEventListener('click', () => {
		const theme = activeTheme() === 'dark' ? 'light' : 'dark';
		themeRoot.dataset.theme = theme;
		try {
			window.localStorage.setItem('ghumna-jaun-theme', theme);
		} catch {}
		updateThemeToggle();
	});
	systemTheme.addEventListener('change', updateThemeToggle);
	updateThemeToggle();
	themeToggle.hidden = false;

	const photos = window.GJ.photos;
	const picnicCategory = 'Picnic Spot';
	const categories = [
		'Family',
		'Couple',
		'Friends',
		'Group',
		'Honeysun',
		'Honeymoon',
		'Dharmik',
		picnicCategory,
		'Kids',
	];
	const places = window.GJ.places;
	const dayPlans = window.GJ.dayPlans;
	const origins = window.GJ.origins;
	const placePoints = window.GJ.placePoints;
	function distanceFrom(origin, point) {
		if (!point) return Infinity;
		const radians = (angle) => (angle * Math.PI) / 180;
		const lat = radians(point[0] - origin[0]);
		const lon = radians(point[1] - origin[1]);
		const chord =
			Math.sin(lat / 2) ** 2 +
			Math.cos(radians(origin[0])) *
				Math.cos(radians(point[0])) *
				Math.sin(lon / 2) ** 2;
		return 6371 * 2 * Math.asin(Math.sqrt(Math.min(1, chord)));
	}
	const citySightseeing = window.GJ.citySightseeing;
	const cityPlaces = (name) =>
		places.filter(([placeName]) => citySightseeing[name].includes(placeName));
	const familyTrips = [
		'Kathmandu Fun Park',
		'Central Zoo',
		'Natural History Museum',
	];
	const entryFeeSource =
		'https://ntb.gov.np/en/plan-your-trip/before-you-come/heritage-site-entry-fees';
	const entryFees = {
		'Kathmandu Durbar Square': [500, 1000],
		'Patan Durbar Square': [500, 1000],
		'Bhaktapur Durbar Square': [500, 1800],
		Swayambhunath: [50, 200],
		'Changu Narayan Temple': [100, 300],
	};
	const destinationGuides = window.GJ.destinationGuides;
	const find = (id) => document.getElementById('gj-' + id);
	const view = root.dataset.view;
	const query = new URLSearchParams(window.location.search);
	if (window.GJ.currentPlace) query.set('place', window.GJ.currentPlace);
	if (window.GJ.currentPost) query.set('slug', window.GJ.currentPost);
	if (window.GJ.category) query.set('category', window.GJ.category);
	if (window.GJ.city) query.set('city', window.GJ.city);
	const availableFilters = ['All', ...categories, 'Scenic dining'];
	const startSelect = find('start');
	const requestedOrigin = query.get('from');
	const startingFrom = Object.hasOwn(origins, requestedOrigin)
		? requestedOrigin
		: 'Kathmandu Valley';
	const from = () => startSelect?.value || startingFrom;
	if (startSelect) startSelect.value = startingFrom;
	const requestedCity = query.get('city');
	const city = Object.hasOwn(citySightseeing, requestedCity)
		? requestedCity
		: null;
	const requestedFilter = query.get('category');
	const filter = availableFilters.includes(requestedFilter)
		? requestedFilter
		: 'All';
	const place = places.find(([name]) => name === query.get('place'));
	const searchQuery = (query.get('q') || '').trim().slice(0, 100);
	const normalizeSearch = (value) =>
		value
			.normalize('NFKC')
			.toLowerCase()
			.replace(/[^\p{L}\p{M}\p{N}]+/gu, ' ')
			.trim();
	const searchIndex = new Map(
		places.map(([name, type, tags]) => {
			const cities = Object.keys(citySightseeing).filter((city) =>
				citySightseeing[city].includes(name),
			);
			return [
				name,
				normalizeSearch(
					[
						name,
						type,
						tags,
						...cities,
						...(window.GJ.searchAliases?.[name] || []),
						...[name, type, ...tags.split('|'), ...cities].map(
							(label) => window.GJ_NE?.[label] || label,
						),
					].join(' '),
				),
			];
		}),
	);
	function matchingPlaces(entries, value) {
		const terms = normalizeSearch(value).split(' ').filter(Boolean);
		return entries.filter(
			([name]) =>
				terms.length &&
				terms.every((term) => searchIndex.get(name).includes(term)),
		);
	}

	const searchToggle = find('search-toggle');
	const searchDialog = find('search-dialog');
	const headerSearch = find('header-search');
	const searchInput = find('search-input');
	const suggestions = find('search-suggestions');
	const searchMatches = find('search-matches');
	const searchStatus = find('search-status');
	const searchAll = find('search-all');

	function showSuggestions() {
		const q = searchInput.value.trim();
		suggestions.hidden = !q;
		if (!q) return;
		const matches = matchingPlaces(places, q);
		const phrase = normalizeSearch(q);
		const rank = (name) => {
			const label = normalizeSearch(name);
			if (label === phrase) return 0;
			if (label.startsWith(phrase)) return 1;
			return label.includes(phrase) ? 2 : 3;
		};
		matches.sort(([a], [b]) => rank(a) - rank(b) || a.localeCompare(b));
		const items = matches.slice(0, 6).map(([name, type, , , dining]) => {
			const item = document.createElement('li');
			const link = document.createElement('a');
			link.className = 'page-link search-match';
			link.href = pageUrl('destination.html', { place: name, q });
			const preview = document.createElement('span');
			preview.className = 'search-match-photo';
			const photo = photoFor(name, dining);
			if (photo) {
				const image = document.createElement('img');
				image.loading = 'lazy';
				image.decoding = 'async';
				setPhoto(image, photo, 120);
				image.alt = '';
				preview.append(image);
			}
			const text = document.createElement('span');
			text.className = 'search-match-copy';
			const title = document.createElement('strong');
			title.textContent = name;
			const description = document.createElement('small');
			description.textContent = type;
			text.append(title, description);
			link.append(preview, text);
			item.append(link);
			return item;
		});
		searchMatches.replaceChildren(...items);
		searchStatus.textContent =
			matches.length === 1
				? '1 matching destination'
				: matches.length
					? matches.length + ' matching destinations'
					: 'No matching destinations';
		searchAll.hidden = !matches.length;
		searchAll.href = pageUrl('explore.html', { q });
	}
	searchToggle.hidden = false;
	searchInput.value = searchQuery;
	searchToggle.addEventListener('click', () => {
		searchDialog.showModal();
		showSuggestions();
	});
	find('search-close').addEventListener('click', () => searchDialog.close());
	searchDialog.addEventListener('click', (event) => {
		if (event.target !== searchDialog) return;
		const { left, right, top, bottom } = searchDialog.getBoundingClientRect();
		if (
			event.clientX < left ||
			event.clientX > right ||
			event.clientY < top ||
			event.clientY > bottom
		)
			searchDialog.close();
	});
	searchInput.addEventListener('input', showSuggestions);
	headerSearch.addEventListener('keydown', (event) => {
		if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
		if (event.target === searchInput && suggestions.hidden) showSuggestions();
		if (suggestions.hidden) return;
		const links = [...suggestions.querySelectorAll('a:not([hidden])')];
		if (!links.length) return;
		const current = links.indexOf(event.target);
		if (current === -1 && event.target !== searchInput) return;
		event.preventDefault();
		const direction = event.key === 'ArrowDown' ? 1 : -1;
		const next =
			event.target === searchInput && direction === -1
				? links.length - 1
				: current + direction;
		(links[next] || searchInput).focus();
	});
	headerSearch.addEventListener('submit', (event) => {
		searchInput.value = searchInput.value.trim();
		if (!searchInput.value) {
			event.preventDefault();
			searchInput.reportValidity();
			return;
		}
		const originInput = headerSearch.elements.namedItem('from');
		originInput.value = from();
		originInput.disabled = originInput.value === 'Kathmandu Valley';
	});

	function pageUrl(path, params = {}) {
		let target = window.GJ.pages[path] || path;
		if (path === 'explore.html') {
			const kind = params.city ? 'city' : 'category',
				key = params[kind];
			if (key && window.GJ.collectionUrls?.[kind]?.[key]) {
				target = window.GJ.collectionUrls[kind][key];
				params = { ...params };
				delete params[kind];
			}
		}
		if (path === 'destination.html' && window.GJ.urls[params.place]) {
			target = window.GJ.urls[params.place];
			params = { ...params };
			delete params.place;
		}
		if (path === 'post.html' && window.GJ.postUrls[params.slug]) {
			target = window.GJ.postUrls[params.slug];
			params = { ...params };
			delete params.slug;
		}
		const search = new URLSearchParams();
		if (from() !== 'Kathmandu Valley') search.set('from', from());
		Object.entries(params).forEach(([key, value]) => {
			if (value) search.set(key, value);
		});
		return target + (search.size ? '?' + search : '');
	}
	function updateLinks() {
		root
			.querySelectorAll(
				'a[data-filter],a[data-city],a[data-place],a[data-page],a[data-post]',
			)
			.forEach((link) => {
				const data = link.dataset;
				if (data.post) {
					link.href = pageUrl('post.html', { slug: data.post });
				} else if (data.page === 'blog') {
					link.href = pageUrl('blog.html');
				} else if (data.place) {
					link.href = pageUrl('destination.html', {
						place: data.place,
						city,
						category: filter === 'All' ? null : filter,
						q: searchQuery,
					});
				} else if (data.city) {
					link.href = pageUrl('explore.html', { city: data.city });
				} else if (data.filter) {
					link.href = pageUrl('explore.html', {
						city: link.closest('#gj-filters') ? city : null,
						category: data.filter === 'All' ? null : data.filter,
						q: link.closest('#gj-filters') ? searchQuery : null,
					});
				} else if (data.page === 'home') {
					link.href = pageUrl('index.html');
				} else {
					link.href = pageUrl('explore.html', {
						city,
						category: filter === 'All' ? null : filter,
						q: searchQuery,
					});
				}
			});
	}
	const chips = (items, active) =>
		items
			.map((label) => {
				const extra =
					label === 'Honeysun'
						? ' aria-label="Honeysun, one-day trip for newlyweds"'
						: '';
				const current = active === label ? ' aria-current="true"' : '';
				return `<a class="page-link" href="${pageUrl('explore.html', { city, category: label === 'All' ? null : label })}" data-filter="${label}" data-reveal="fade-up"${current}${extra}>${label}</a>`;
			})
			.join('');
	const destinationGalleries = window.GJ.destinationGalleries;
	const photoFor = (name, dining) => (dining ? photos.Dining : photos[name]);
	const thumbnail = (photo, width = 960) =>
		(width <= 400 ? photo?.thumbnail : photo?.src) || photo?.src || '';
	const responsiveAttrs = (photo, sizes = '100vw') => {
		if (!photo) return '';
		const escape = (value) =>
			String(value).replaceAll('&', '&amp;').replaceAll('"', '&quot;');
		return (
			(photo.width
				? ' width="' + photo.width + '" height="' + photo.height + '"'
				: '') +
			(photo.srcset
				? ' srcset="' + escape(photo.srcset) + '" sizes="' + escape(sizes) + '"'
				: '')
		);
	};
	const destinationViews = (name) => {
		const count = Number(window.GJ.viewCounts?.[name] || 0);
		if (!Number.isSafeInteger(count) || count < 0) return '';
		const attribute = name.replaceAll('&', '&amp;').replaceAll('\"', '&quot;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
		const hidden = count < (window.GJ.viewCountMinimum ?? 1) ? ' hidden' : '';
		const label = (count === 1 ? (window.GJ.viewCountSingleLabel || '%s view') : (window.GJ.viewCountLabel || '%s views'))
			.replace('%s', count.toLocaleString(document.documentElement.lang || 'en'))
			.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
		return `<span class="destination-views" data-destination-views="${attribute}"${hidden}><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><span>${label}</span></span>`;
	};
	const cards = (entries, distances) =>
		entries
			.map(([name, type, tags, , dining]) => {
				const photo = photoFor(name, dining);
				return `<div class="col" data-reveal="fade-up"><a class="place page-link" href="${pageUrl('destination.html', { place: name })}" data-place="${name}">
   <span class="art">${photo ? `<img src="${thumbnail(photo)}" data-original="${photo.src}"${responsiveAttrs(photo, '(max-width:575px) calc(100vw - 32px), (max-width:991px) calc(50vw - 32px), 360px')} alt="${photo.alt}" loading="lazy">` : '<span class="photo-pending">Photo pending</span>'}${destinationViews(name)}</span>
   <span class="info"><span class="meta">${type}${dining ? ' · Sample listing' : ''}</span><strong>${name}</strong>${distances ? `<span class="place-distance">${Number.isFinite(distances[name]) ? (distances[name] < 1 ? 'Under 1' : '≈ ' + Math.round(distances[name])) + ' km away' : 'Distance unavailable'}</span>` : ''}<span class="card-foot">${dining ? dining.view + ' · About 1 hr (sample)' : tags.split('|').slice(0, 2).join(' · ')} <span aria-hidden="true">↗</span></span></span>
 </a></div>`;
			})
			.join('');
	function results() {
		let title = window.GJ.resultsTitle || 'Explore nearby';
		if (searchQuery) title = 'Search results for “' + searchQuery + '”';
		else if (city) title = 'Sightseeing in ' + city;
		else if (filter === 'Scenic dining') title = filter;
		else if (filter === picnicCategory) title = 'Picnic spots';
		else if (filter === 'Kids') title = 'Places to go with kids';
		if (window.GJ.archiveTitle) title = window.GJ.archiveTitle;
		find('results-title').textContent = title;

		find('origin').textContent = city
			? 'Browse by city'
			: 'From ' + startingFrom;
		find('distance-note').hidden = Boolean(city);
		const startDialog = find('start-dialog');
		const originSelect = find('start-origin');
		find('change-start').addEventListener('click', () => {
			originSelect.value = startingFrom;
			startDialog.showModal();
		});
		find('start-close').addEventListener('click', () => startDialog.close());
		startDialog.addEventListener('click', (event) => {
			if (event.target !== startDialog) return;
			const bounds = startDialog.getBoundingClientRect();
			if (
				event.clientX < bounds.left ||
				event.clientX > bounds.right ||
				event.clientY < bounds.top ||
				event.clientY > bounds.bottom
			)
				startDialog.close();
		});
		find('start-form').addEventListener('submit', (event) => {
			event.preventDefault();
			const url = new URL(window.location.href);
			if (originSelect.value === 'Kathmandu Valley')
				url.searchParams.delete('from');
			else url.searchParams.set('from', originSelect.value);
			url.searchParams.delete('gj_page');
			url.hash = '';
			window.location.assign(url.href);
		});
		const filters = ['All', ...categories, 'Scenic dining'].filter(
			(label) =>
				!city ||
				label === 'All' ||
				cityPlaces(city).some(
					([, type, tags]) => label === type || tags.split('|').includes(label),
				),
		);
		find('filters').innerHTML = chips(filters, filter);
		// The paginated native grid is authoritative; keep its count, order and links.
	}
	function mapSearch(query) {
		return (
			'https://www.google.com/maps/search/?' +
			new URLSearchParams({ api: '1', query })
		);
	}
	function externalLink(url, label, className = 'page-link') {
		return `<a class="${className}" href="${url}" target="_blank" rel="noopener">${label} <span class="link-arrow" aria-hidden="true">↗</span></a>`;
	}
	function embedPlaceholder(label) {
		return `<div class="consent-placeholder"><p>${label} loads after you accept optional embedded content.</p><button type="button" data-cookie-preferences>Cookie preferences</button></div>`;
	}
	function destinationMap(name, point) {
		const [lat, lon] = point;
		const params = new URLSearchParams({
			bbox: [lon - 0.025, lat - 0.015, lon + 0.025, lat + 0.015].join(','),
			layer: 'mapnik',
			marker: point.join(','),
		});
		const mapUrl = document.documentElement.lang.startsWith('ne')
			? 'https://www.openstreetmap.org/export/embed.html?' + params
			: 'https://maps.google.com/maps?' +
				new URLSearchParams({
					q: point.join(','),
					z: '13',
					hl: 'en',
					output: 'embed',
				});
		return `<div class="consent-embed consent-map">${embedPlaceholder('This map')}<iframe class="guide-map" title="Map of ${name}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" data-consent-src="${mapUrl}" hidden></iframe></div>`;
	}
	const tripDetails = window.GJ.tripDetails;
	// Enhance the guide already rendered by WordPress; never clone or replace its content.
	function renderTrip(name, destination, directionsUrl, type, dining) {
		const trip = root.querySelector('[data-screen="detail"]');
		const slot = (key) => trip.querySelector('[data-trip-' + key + ']');
		const details = tripDetails[name] || {};
		const isGarden = false;
		const point =
			name === 'Four Binayak Ganesh Temples'
				? placePoints['Kathmandu Durbar Square']
				: placePoints[name];
		const originLabel =
			startingFrom === 'Kathmandu Valley' ? 'central Kathmandu' : startingFrom;
		const distance = distanceFrom(origins[startingFrom], point);
		if (slot('origin')) slot('origin').textContent = 'From ' + originLabel;
		if (slot('distance'))
			slot('distance').textContent =
				distance < 1 ? 'Under 1 km' : 'About ' + Math.round(distance) + ' km';
		if (!point && slot('origin')) slot('origin').parentElement.remove();
		const photoDialog = find('stop-photo-dialog');
		const largePhoto = find('stop-photo-large');
		const photoStatus = find('stop-photo-status');
		const featurePanel = trip.querySelector('[data-trip-feature]');
		const featureImage = featurePanel?.querySelector('img');
		const featureLink = featurePanel?.querySelector('[data-trip-feature-photo-link]');
		const photoTriggers = [...trip.querySelectorAll('.trip-stop-photo, .trip-gallery-photo')].filter((image) => photos[image.dataset.tripPhoto]?.src);
		const photoTitle = (image) => image.dataset.photoTitle || image.closest('li')?.querySelector('h3')?.textContent || image.alt;
		// Keep immutable keys: the sticky feature image itself changes as the reader scrolls.
		const photoCandidates = [...photoTriggers, ...(featureImage && photos[featureImage.dataset.tripPhoto]?.src ? [featureImage] : [])];
		const stopImages = photoCandidates
			.filter((image, index) => photoCandidates.findIndex((candidate) => candidate.dataset.tripPhoto === image.dataset.tripPhoto) === index)
			.map((image) => ({ key: image.dataset.tripPhoto, title: photoTitle(image) }));
		const photoPosition = find('stop-photo-position');
		const photoThumbnails = find('stop-photo-thumbnails');
		const thumbnailButtons = stopImages.map((image, index) => {
			const button = document.createElement('button');
			button.type = 'button';
			button.setAttribute(
				'aria-label',
				'Show photo of ' + image.title,
			);
			button.setAttribute('aria-pressed', 'false');
			const preview = document.createElement('img');
			preview.width = 60;
			preview.height = 44;
			preview.loading = 'lazy';
			preview.decoding = 'async';
			setPhoto(preview, photos[image.key], 120);
			preview.alt = '';
			button.append(preview);
			button.addEventListener('click', () => {
				if (index !== activePhoto) showStopPhoto(index);
			});
			return button;
		});
		photoThumbnails.replaceChildren(...thumbnailButtons);
		photoThumbnails.hidden = stopImages.length < 2;
		const photoMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
		let activePhoto = 0;
		let photoChange = 0;
		let photoFade = null;
		function revealActiveThumbnail() {
			if (!photoDialog.open || photoThumbnails.hidden) return;
			const strip = photoThumbnails.getBoundingClientRect();
			const selected = thumbnailButtons[activePhoto].getBoundingClientRect();
			const centered =
				photoThumbnails.scrollLeft +
				selected.left -
				strip.left -
				(photoThumbnails.clientWidth - selected.width) / 2;
			const maximum = photoThumbnails.scrollWidth - photoThumbnails.clientWidth;
			photoThumbnails.scrollTo({
				left: Math.max(0, Math.min(maximum, centered)),
				behavior: photoMotion.matches ? 'instant' : 'smooth',
			});
		}
		new ResizeObserver(revealActiveThumbnail).observe(photoThumbnails);
		async function showStopPhoto(index) {
			const change = ++photoChange;
			activePhoto = (index + stopImages.length) % stopImages.length;
			const image = stopImages[activePhoto];
			const photo = photos[image.key];
			const opacity = getComputedStyle(largePhoto).opacity;
			photoFade?.cancel();
			if (photoDialog.open && !largePhoto.hidden && !photoMotion.matches) {
				photoFade = largePhoto.animate([{ opacity }, { opacity: 0 }], {
					duration: 120,
					easing: 'ease-out',
					fill: 'forwards',
				});
				await photoFade.finished.catch(() => {});
				if (change !== photoChange) return;
			}
			largePhoto.style.opacity = '0';
			photoFade?.cancel();
			find('stop-photo-title').textContent = image.title;
			find('stop-photo-caption').textContent = photo.caption || photo.alt;
			photoPosition.textContent = activePhoto + 1 + ' of ' + stopImages.length;
			thumbnailButtons.forEach((button, index) =>
				button.setAttribute('aria-pressed', String(index === activePhoto)),
			);
			revealActiveThumbnail();
			photoStatus.textContent = 'Loading photo…';
			largePhoto.hidden = false;
			largePhoto.removeAttribute('srcset');
			largePhoto.removeAttribute('sizes');
			setPhoto(largePhoto, photo, 1280);
		}
		find('stop-photo-controls').hidden = stopImages.length < 2;
		find('stop-photo-previous').addEventListener('click', () =>
			showStopPhoto(activePhoto - 1),
		);
		find('stop-photo-next').addEventListener('click', () =>
			showStopPhoto(activePhoto + 1),
		);
		let photoSwipe = null;
		largePhoto.addEventListener('pointerdown', (event) => {
			if (!event.isPrimary) {
				photoSwipe = null;
				return;
			}
			if (event.pointerType === 'mouse' || stopImages.length < 2) return;
			photoSwipe = { id: event.pointerId, x: event.clientX, y: event.clientY };
			largePhoto.setPointerCapture(event.pointerId);
		});
		largePhoto.addEventListener('pointerup', (event) => {
			const start = photoSwipe;
			photoSwipe = null;
			if (!start || start.id !== event.pointerId) return;
			const horizontal = event.clientX - start.x;
			const vertical = event.clientY - start.y;
			if (
				Math.abs(horizontal) < 48 ||
				Math.abs(horizontal) < Math.abs(vertical) * 1.3
			)
				return;
			showStopPhoto(activePhoto + (horizontal < 0 ? 1 : -1));
		});
		const cancelPhotoSwipe = () => {
			photoSwipe = null;
		};
		largePhoto.addEventListener('pointercancel', cancelPhotoSwipe);
		largePhoto.addEventListener('lostpointercapture', cancelPhotoSwipe);
		photoDialog.addEventListener('close', cancelPhotoSwipe);
		photoDialog.addEventListener('keydown', (event) => {
			if (
				!['ArrowLeft', 'ArrowRight'].includes(event.key) ||
				stopImages.length < 2
			)
				return;
			event.preventDefault();
			showStopPhoto(activePhoto + (event.key === 'ArrowRight' ? 1 : -1));
		});
		function openPhoto(event, key) {
			if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
			const index = stopImages.findIndex((candidate) => candidate.key === key);
			if (index < 0) return; // Leave the original-image link usable without runtime data.
			event.preventDefault();
			showStopPhoto(index);
			photoDialog.showModal();
			revealActiveThumbnail();
		}
		photoTriggers.forEach((image) => {
			const button = image.closest('[data-gallery-link]') || document.createElement('button');
			const title = photoTitle(image);
			if (button.tagName === 'BUTTON') {
				button.type = 'button';
				button.className = 'trip-stop-photo-button';
				image.before(button);
				button.append(image);
			}
			button.setAttribute('aria-label', 'View larger photo of ' + title);
			button.setAttribute('aria-haspopup', 'dialog');
			button.setAttribute('aria-controls', photoDialog.id);
			button.addEventListener('click', (event) => openPhoto(event, image.dataset.tripPhoto));
		});
		if (featureLink && featureImage) {
			featureLink.setAttribute('aria-haspopup', 'dialog');
			featureLink.setAttribute('aria-controls', photoDialog.id);
			featureLink.addEventListener('click', (event) => openPhoto(event, featureImage.dataset.tripPhoto));
		}
		largePhoto.addEventListener('load', () => {
			photoStatus.textContent = '';
			photoFade?.cancel();
			largePhoto.style.opacity = '1';
			if (photoDialog.open && !photoMotion.matches) {
				photoFade = largePhoto.animate([{ opacity: 0 }, { opacity: 1 }], {
					duration: 220,
					easing: 'ease-out',
				});
			}
		});
		largePhoto.addEventListener('error', () => {
			if (!largePhoto.dataset.original)
				photoStatus.textContent =
					'This photo could not load. Try another photo or close the popup and try again.';
		});
		find('stop-photo-close').addEventListener('click', () =>
			photoDialog.close(),
		);
		photoDialog.addEventListener('close', () => {
			photoChange++;
			photoFade?.cancel();
			largePhoto.style.opacity = '1';
		});
		photoDialog.addEventListener('click', (event) => {
			if (event.target !== photoDialog) return;
			const bounds = photoDialog.getBoundingClientRect();
			if (
				event.clientX < bounds.left ||
				event.clientX > bounds.right ||
				event.clientY < bounds.top ||
				event.clientY > bounds.bottom
			)
				photoDialog.close();
		});
		trip.querySelectorAll('[data-trip-directions]').forEach((link) => {
			if (dining) {
				link.hidden = true;
				return;
			}
			link.href = directionsUrl;
			if (name === 'Four Binayak Ganesh Temples')
				link.textContent = 'Open temple route ↗';
			link.setAttribute(
				'aria-label',
				'Get directions from ' + originLabel + ' in Google Maps',
			);
		});
		trip.querySelectorAll('[data-trip-venue]').forEach((link) => {
			link.href = mapSearch(link.dataset.tripVenue);
		});
		trip.querySelectorAll('[data-trip-stop]').forEach((link) => {
			const route = new URL(directionsUrl);
			const params = route.searchParams;
			if (link.hasAttribute('data-trip-return')) {
				const origin = params.get('origin');
				params.set('origin', params.get('destination'));
				params.set('destination', origin);
			}
			params.set('waypoints', link.dataset.tripStop);
			link.href = route.href;
		});
		const mapSlot = slot('map');
		if (point && mapSlot) {
			mapSlot.insertAdjacentHTML('afterbegin', destinationMap(name, point));
			const mapPin =
				name === 'Four Binayak Ganesh Temples'
					? 'Ashok Binayak Temple, Maru'
					: destination;
			slot('map-link').href =
				destinationGuides[name]?.mapUrl || mapSearch(mapPin + ', Nepal');
		} else if (mapSlot) {
			mapSlot.remove();
		}
		const transportPin = isGarden
			? ['Godawari Bus Park, Lalitpur, Nepal', 'Godawari Bus Park']
			: details.transportPin;
		const travelLinks = slot('travel-links');
		if (travelLinks) travelLinks.innerHTML = [
			...(transportPin ? [transportPin] : []),
			['Petrol pumps near ' + destination, 'Nearby petrol pumps'],
			['EV charging near ' + destination, 'Nearby EV charging'],
		]
			.map(([query, label]) => externalLink(mapSearch(query), label))
			.join('');
		if (dining) travelLinks?.remove();
		const screen = trip;
		const header = root.querySelector('header');
		const jumpMenu = screen.querySelector('.trip-jumps');
		const jumpLinks = [...jumpMenu.querySelectorAll('a:not([hidden])')];
		const jumpSections = jumpLinks.map((link) =>
			document.getElementById(link.hash.slice(1)),
		);
		// Match the sticky preview to the activity currently being read.
		const featureCaption = featurePanel?.querySelector('figcaption');
		const desktopActivities = window.matchMedia('(min-width: 701px)');
		const activityPhotos = [...screen.querySelectorAll('[data-trip-activities] .trip-stop-photo')]
			.map((image) => ({
				row: image.closest('li'),
				key: image.dataset.tripPhoto,
				title: image.closest('li')?.querySelector('h3')?.textContent.trim(),
			}))
			.filter((activity) => activity.row && photos[activity.key]?.src);
		const originalFeature = featureImage && {
			src: featureImage.getAttribute('src'),
			srcset: featureImage.getAttribute('srcset'),
			sizes: featureImage.getAttribute('sizes'),
			alt: featureImage.getAttribute('alt'),
			width: featureImage.getAttribute('width'),
			height: featureImage.getAttribute('height'),
			'data-trip-photo': featureImage.getAttribute('data-trip-photo'),
			'data-photo-title': featureImage.getAttribute('data-photo-title'),
		};
		const originalCaption = featureCaption?.textContent;
		const originalFeatureHref = featureLink?.getAttribute('href');
		const originalFeatureLabel = featureLink?.getAttribute('aria-label');
		let activeActivityPhoto = null;
		function updateActivityPhoto() {
			if (!featureImage || !activityPhotos.length) return;
			if (!desktopActivities.matches) {
				if (activeActivityPhoto) {
					for (const [attribute, value] of Object.entries(originalFeature)) {
						if (value === null) featureImage.removeAttribute(attribute);
						else featureImage.setAttribute(attribute, value);
					}
					if (featureCaption) featureCaption.textContent = originalCaption;
					if (featureLink) {
						featureLink.setAttribute('href', originalFeatureHref);
						featureLink.setAttribute('aria-label', originalFeatureLabel);
					}
					activeActivityPhoto = null;
				}
				featurePanel.style.removeProperty('top');
				return;
			}
			const menuBottom = jumpMenu.getBoundingClientRect().bottom;
			featurePanel.style.top = Math.max(0, menuBottom + 20) + 'px';
			if (activityPhotos[0].row.getBoundingClientRect().top > window.innerHeight) return;
			const readingLine = menuBottom + Math.min(120, window.innerHeight * 0.18);
			let active = activityPhotos[0];
			for (const activity of activityPhotos) {
				if (activity.row.getBoundingClientRect().top <= readingLine) active = activity;
				else break;
			}
			if (active.key === activeActivityPhoto) return;
			const photo = photos[active.key];
			// Drop responsive attributes from the previous photo before applying the new one.
			featureImage.removeAttribute('srcset');
			featureImage.removeAttribute('sizes');
			setPhoto(featureImage, photo, Math.ceil(featurePanel.getBoundingClientRect().width));
			if (featureCaption) featureCaption.textContent = photo.caption || active.title || photo.alt || '';
			featureImage.dataset.tripPhoto = active.key;
			featureImage.dataset.photoTitle = active.title || photo.alt || '';
			if (featureLink) {
				featureLink.setAttribute('href', photo.full_src || photo.original_src || photo.src);
				featureLink.setAttribute('aria-label', 'View larger photo of ' + photoTitle(featureImage));
			}
			activeActivityPhoto = active.key;
		}
		let activeLink = null;
		let scrollFrame = 0;
		function updateActiveSection() {
			scrollFrame = 0;
			updateActivityPhoto();
			const menuBounds = jumpMenu.getBoundingClientRect();
			const atPageEnd =
				window.scrollY + window.innerHeight >=
				document.documentElement.scrollHeight - 2;
			const activeIndex = atPageEnd
				? jumpLinks.length - 1
				: jumpSections.findLastIndex(
						(section) =>
							section.getBoundingClientRect().top <= menuBounds.bottom + 24,
					);
			const nextLink = jumpLinks[activeIndex] || null;
			if (nextLink === activeLink) return;
			activeLink?.removeAttribute('aria-current');
			activeLink = nextLink;
			if (!activeLink) return;
			activeLink.setAttribute('aria-current', 'location');
			const linkBounds = activeLink.getBoundingClientRect();
			const leftEdge = menuBounds.left + 5;
			const rightEdge = menuBounds.right - 5;
			if (linkBounds.left < leftEdge)
				jumpMenu.scrollLeft += linkBounds.left - leftEdge;
			if (linkBounds.right > rightEdge)
				jumpMenu.scrollLeft += linkBounds.right - rightEdge;
		}
		function scheduleActiveSection() {
			if (!scrollFrame)
				scrollFrame = requestAnimationFrame(updateActiveSection);
		}
		const updateHeaderHeight = () => {
			screen.style.setProperty(
				'--trip-header-height',
				header.offsetHeight + 'px',
			);
			scheduleActiveSection();
		};
		updateHeaderHeight();
		new ResizeObserver(updateHeaderHeight).observe(header);
		window.addEventListener('scroll', scheduleActiveSection, { passive: true });
		window.addEventListener('resize', scheduleActiveSection);
		const slider = screen.querySelector('[data-trip-slider]');
		const heroCaption = screen.querySelector('[data-trip-hero-caption]');
		function updateHeroCaption(index) {
			if (!heroCaption) return;
			const caption = slider?.querySelectorAll('.swiper-slide')[index]?.dataset.heroCaption || '';
			heroCaption.textContent = caption;
			heroCaption.hidden = !caption;
		}
		updateHeroCaption(0);
		if (
			slider &&
			window.Swiper &&
			slider.querySelectorAll('.swiper-slide').length > 1
		) {
			function loadTripPhoto(index) {
				const image = slider
					.querySelector('.swiper-wrapper')
					?.children[index]?.querySelector('img');
				if (image && !image.getAttribute('src'))
					setPhoto(image, photos[image.dataset.tripPhoto]);
			}
			setTimeout(() => loadTripPhoto(1), 3000);
			const reduceMotion = window.matchMedia(
				'(prefers-reduced-motion: reduce)',
			).matches;
			const timer = slider.querySelector('[data-trip-timer]');
			new window.Swiper(slider, {
				rewind: true,
				speed: reduceMotion ? 0 : 550,
				effect: 'fade',
				fadeEffect: { crossFade: true },
				autoplay: reduceMotion
					? false
					: {
							delay: 6000,
							disableOnInteraction: true,
							pauseOnMouseEnter: true,
						},
				pagination: {
					el: slider.querySelector('.trip-photo-dots'),
					clickable: true,
					bulletElement: 'button',
				},
				a11y: {
					paginationBulletMessage: details
						? 'Show destination photo {{index}}'
						: 'Show garden photo {{index}}',
				},
				on: {
					autoplayStart() {
						timer.hidden = false;
					},
					autoplayStop() {
						timer.hidden = true;
					},
					slideChange() {
						updateHeroCaption(this.realIndex);
						loadTripPhoto(this.realIndex);
						setTimeout(
							() =>
								loadTripPhoto(
									(this.realIndex + 1) %
										slider.querySelectorAll('.swiper-slide').length,
								),
							1000,
						);
						timer.style.setProperty('--elapsed', 0);
					},
					autoplayTimeLeft(_slider, _timeLeft, remaining) {
						timer.style.setProperty(
							'--elapsed',
							Math.max(0, Math.min(1, 1 - remaining)),
						);
					},
				},
			});
		}
	}
	function detail() {
		const [name, type, , , dining] = place || [window.GJ.currentPlace, ''];
		const destination = window.GJ.currentAddress || name;
		const route = new URLSearchParams({
			api: '1',
			origin:
				(startingFrom === 'Kathmandu Valley' ? 'Kathmandu' : startingFrom) +
				', Nepal',
			destination: destination + ', Nepal',
		});
		if (name === 'Sankhu & Bajrayogini')
			route.set('waypoints', 'Sankhu, Nepal');
		if (name === 'Four Binayak Ganesh Temples') {
			const temples = destinationGuides[name]?.stops || [];
			route.set(
				'waypoints',
				temples
					.slice(0, -1)
					.map(([temple]) => temple + ', Nepal')
					.join('|'),
			);
		}
		const directionsUrl = 'https://www.google.com/maps/dir/?' + route;
		renderTrip(name, destination, directionsUrl, type, dining);
	}
	if (view === 'home') {
		startSelect.addEventListener('change', updateLinks);
	} else if (view === 'results') {
		results();
	} else if (view === 'about') {
		setPhoto(find('about-image'), photos.Kulekhani);
	} else if (view === 'contact') {
		const contactForm = find('contact-form');
		let sending = false;
		const sendContactMessage = async () => {
			if (sending) return;
			sending = true;
			const button = contactForm.querySelector('button[type="submit"]');
			const status = find('contact-status');
			const contactTopic = contactForm.elements.namedItem('subject').value;
			const controller = new AbortController();
			const timeout = setTimeout(() => controller.abort(), 20000);
			button.disabled = true;
			button.textContent = 'Sending…';
			contactForm.setAttribute('aria-busy', 'true');
			status.hidden = false;
			status.textContent = 'Sending your message…';
			delete status.dataset.state;
			try {
				const response = await fetch(contactForm.getAttribute('action'), {
					method: 'POST',
					body: new FormData(contactForm),
					headers: { Accept: 'application/json', 'X-GhumnaJaun-Contact': '1' },
					signal: controller.signal,
				});
				const wpResult = await response.json();
				const result = {
					ok: wpResult.success === true,
					message:
						wpResult.data?.message || 'Unable to send. Please try again.',
				};
				if (!response.ok || result.ok !== true) {
					if (result.errors && window.jQuery?.fn.validate) {
						window.jQuery(contactForm).validate().showErrors(result.errors);
					}
					throw new Error(
						result.message ||
							'Your message could not be sent. Please try again later.',
					);
				}
				contactForm.reset();
				if (window.jQuery?.fn.validate)
					window.jQuery(contactForm).validate().resetForm();
				find('contact-errors').hidden = true;
				status.dataset.state = 'success';
				status.textContent = result.message;
				contactForm.dispatchEvent(new CustomEvent('gj:contact-success', {
					bubbles: true,
					detail: { topic: contactTopic },
				}));
			} catch (error) {
				status.dataset.state = 'error';
				status.textContent =
					error.name === 'AbortError'
						? 'We could not confirm whether your message was sent. Please wait before trying again, or email hello@ghumnajaun.com.'
						: error instanceof SyntaxError || error instanceof TypeError
							? 'Your message could not be sent. Please try again later or email hello@ghumnajaun.com.'
							: error.message;
			} finally {
				clearTimeout(timeout);
				sending = false;
				button.disabled = false;
				button.textContent = 'Send message';
				contactForm.removeAttribute('aria-busy');
			}
		};
		if (window.jQuery?.fn.validate) {
			const summary = find('contact-errors');
			const trim = (value) => value.trim();
			window.jQuery(contactForm).validate({
				errorElement: 'span',
				errorClass: 'contact-field-error',
				rules: {
					name: { required: true, maxlength: 100, normalizer: trim },
					email: {
						required: true,
						email: true,
						maxlength: 254,
						normalizer: trim,
					},
					subject: { required: true },
					body: { required: true, maxlength: 3000, normalizer: trim },
				},
				messages: {
					name: {
						required: 'Please enter your name.',
						maxlength: 'Use 100 characters or fewer.',
					},
					email: {
						required: 'Please enter your email address.',
						email: 'Enter a valid email address.',
						maxlength: 'Use 254 characters or fewer.',
					},
					subject: { required: 'Please choose a topic.' },
					body: {
						required: 'Please enter your message.',
						maxlength: 'Use 3,000 characters or fewer.',
					},
				},
				highlight(element) {
					element.setAttribute('aria-invalid', 'true');
				},
				unhighlight(element) {
					element.removeAttribute('aria-invalid');
				},
				invalidHandler() {
					summary.hidden = false;
				},
				showErrors() {
					this.defaultShowErrors();
					const count = this.numberOfInvalids();
					summary.textContent = count
						? `Please check ${count === 1 ? 'the highlighted field' : 'the ' + count + ' highlighted fields'}.`
						: '';
					if (!count) summary.hidden = true;
				},
				submitHandler() {
					summary.hidden = true;
					sendContactMessage();
					return false;
				},
			});
		} else {
			contactForm.addEventListener('submit', (event) => {
				event.preventDefault();
				if (contactForm.reportValidity()) sendContactMessage();
			});
		}
	} else if (view === 'detail' && window.GJ.currentPlace && root.querySelector('[data-screen="detail"]')) {
		// WordPress has already rendered the destination, including authorized
		// unpublished previews. Never hide it just because search omits drafts.
		detail();
	}
	updateLinks();
	function setPhoto(image, photo, width) {
		if (!image || !photo) return;
		image.alt = photo.alt;
		if (photo.width && photo.height) {
			image.width = photo.width;
			image.height = photo.height;
		}
		if (photo.srcset) {
			image.srcset = photo.srcset;
			image.sizes = width ? width + 'px' : '100vw';
		}
		image.dataset.original = photo.src;
		image.src = thumbnail(photo, width);
	}
	const bannerPlaces = window.GJ.bannerPlaces;
	const bannerPhotos = window.GJ.bannerPhotos || {};
	if (view === 'home' && !find('banner-slides').querySelector('img'))
		find('banner-slides').innerHTML = bannerPlaces
			.map((name, index) => {
				const photo = bannerPhotos[name] || photos[name];
				return `<div class="swiper-slide"><img src="${thumbnail(photo)}" data-original="${photo.src}"${bannerPhotos[name] ? ` data-fallback="${photos[name].src}"` : ''} alt="" loading="${index === 0 ? 'eager' : 'lazy'}"></div>`;
			})
			.join('');
	function loadBannerPhoto(index) {
		const image = find('banner-slides')?.children[index]?.querySelector('img');
		if (image && !image.getAttribute('src'))
			setPhoto(
				image,
				bannerPhotos[bannerPlaces[index]] || photos[bannerPlaces[index]],
			);
	}
	const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
	const bannerElement = find('banner');
	const bannerTimer = find('banner-timer');
	const banner =
		bannerElement && window.Swiper
			? new window.Swiper(bannerElement, {
					rewind: true,
					effect: 'fade',
					fadeEffect: { crossFade: true },
					speed: motion.matches ? 0 : 550,
					autoplay: motion.matches
						? false
						: { delay: 6000, disableOnInteraction: false },
					pagination: {
						el: bannerElement.querySelector('.banner-pagination'),
						clickable: true,
					},
					a11y: {
						enabled: true,
						paginationBulletMessage: 'Show featured destination {{index}}',
					},
					on: {
						slideChange(slider) {
							loadBannerPhoto(slider.realIndex);
							setTimeout(
								() =>
									loadBannerPhoto((slider.realIndex + 1) % bannerPlaces.length),
								1000,
							);
							const name = bannerPlaces[slider.realIndex];
							const label = find('banner-place');
							label.dataset.place = name;
							label.textContent = name + ' ↗';
							decorateArrows(label);
							label.href = pageUrl('destination.html', { place: name });
							bannerTimer.style.setProperty('--elapsed', 0);
						},
						autoplayTimeLeft(_slider, _timeLeft, remaining) {
							bannerTimer.style.setProperty(
								'--elapsed',
								Math.max(0, Math.min(1, 1 - remaining)),
							);
						},
					},
				})
			: null;
	if (banner && !motion.matches) bannerTimer.hidden = false;
	if (banner) setTimeout(() => loadBannerPhoto(1), 3000);
	const aos = motion.matches ? null : window.AOS;
	let revealFrame;
	function refreshReveals() {
		if (!aos) return;
		root
			.querySelectorAll('[data-reveal]:not([data-aos])')
			.forEach((element) => {
				element.dataset.aos = element.dataset.reveal;
			});
		cancelAnimationFrame(revealFrame);
		revealFrame = requestAnimationFrame(() => aos.refreshHard());
	}
	if (aos) {
		root.classList.add('aos-enabled');
		refreshReveals();
		aos.init({
			once: true,
			duration: 600,
			offset: 35,
			easing: 'ease-out-cubic',
			disableMutationObserver: true,
		});
		// Filters replace cards after initialization; register their reveal targets too.
		new MutationObserver((records) => {
			if (
				records.some((record) =>
					[...record.addedNodes].some(
						(node) =>
							node.nodeType === 1 &&
							(node.matches('[data-reveal]') ||
								node.querySelector('[data-reveal]')),
					),
				)
			) refreshReveals();
		}).observe(root, { childList: true, subtree: true });
		// Late images and fonts can move the scroll positions of subsequent sections.
		root.addEventListener(
			'load',
			(event) => {
				if (event.target.tagName === 'IMG') refreshReveals();
			},
			true,
		);
		document.fonts?.ready.then(refreshReveals);
	}

	root.addEventListener(
		'error',
		(event) => {
			const image = event.target;
			if (image.tagName !== 'IMG') return;
			const original = image.dataset.original;
			if (original && image.src !== original) {
				delete image.dataset.original;
				image.src = original;
			} else if (
				image.dataset.fallback &&
				image.src !== image.dataset.fallback
			) {
				delete image.dataset.original;
				image.src = image.dataset.fallback;
				delete image.dataset.fallback;
			} else {
				image.hidden = true;
			}
		},
		true,
	);
	decorateArrows(root);
	initializeCookieConsent();
	function decorateArrows(container) {
		const icon =
			'<svg viewBox="0 0 24 24" focusable="false"><path d="M4 2h18v18h-4V8.8L4.8 22 2 19.2 15.2 6H4z"/></svg>';
		container
			.querySelectorAll('.link-arrow:empty')
			.forEach((arrow) => (arrow.innerHTML = icon));
		const walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT);
		const nodes = [];
		while (walker.nextNode()) {
			if (walker.currentNode.textContent.includes('↗'))
				nodes.push(walker.currentNode);
		}
		nodes.forEach((node) => {
			if (
				node.textContent === '↗' &&
				node.parentElement.classList.contains('link-arrow')
			) {
				node.parentElement.innerHTML = icon;
				return;
			}
			const fragment = document.createDocumentFragment();
			node.textContent.split('↗').forEach((part, index) => {
				if (index) {
					const arrow = document.createElement('span');
					arrow.className = 'link-arrow';
					arrow.setAttribute('aria-hidden', 'true');
					arrow.innerHTML = icon;
					fragment.append(arrow);
				}
				fragment.append(document.createTextNode(part));
			});
			node.replaceWith(fragment);
		});
	}
	function initializeCookieConsent() {
		const storageKey = 'ghumna-jaun-consent';
		const lifetime = 180 * 24 * 60 * 60 * 1000;
		function readChoice() {
			try {
				const saved = JSON.parse(localStorage.getItem(storageKey));
				if (
					saved?.version === 3 &&
					typeof saved.analytics === 'boolean' &&
					typeof saved.embeds === 'boolean' &&
					Number.isFinite(saved.savedAt) &&
					saved.savedAt <= Date.now() &&
					Date.now() - saved.savedAt < lifetime
				)
					return saved;
			} catch {}
			return null;
		}
		let choice = readChoice();
		root.insertAdjacentHTML(
			'beforeend',
			`
   <section class="cookie-banner" id="gj-cookie-banner" aria-labelledby="gj-cookie-title" hidden>
     <div class="cookie-banner-copy"><h2 id="gj-cookie-title">Your privacy choices</h2>
       <p>Optional analytics helps us understand site use. Maps and videos connect to external providers. Accept all, reject all, or choose each separately in Cookie preferences. <a href="${window.GJ.pages['privacy-policy.html']}">Privacy Policy</a></p>
     </div>
     <div class="cookie-actions"><button type="button" data-embed-consent="reject">Reject all</button><button type="button" data-embed-consent="accept">Accept all</button><button type="button" data-cookie-preferences>Cookie preferences</button></div>
   </section>
   <dialog class="search-dialog cookie-dialog" id="gj-cookie-dialog" aria-labelledby="gj-cookie-dialog-title">
     <div class="search-dialog-heading"><h2 id="gj-cookie-dialog-title">Cookie preferences</h2>
       <button class="search-close" type="button" id="gj-cookie-close" aria-label="Close cookie preferences"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
     </div>
     <p>Choose optional analytics separately from maps and videos. Rejecting keeps those services blocked. Ads are not enabled.</p>
     <p>Your theme preference is stored separately. Photos, fonts and site files also load from their providers. <a href="${window.GJ.pages['privacy-policy.html']}">Read our Privacy Policy</a>.</p>
     <p><label><input type="checkbox" id="gj-consent-analytics"> Google Analytics</label></p>
     <p><label><input type="checkbox" id="gj-consent-embeds"> Optional maps and videos</label></p>
     <p id="gj-cookie-current" role="status"></p>
     <div class="cookie-actions"><button type="button" data-embed-consent="reject" autofocus>Reject all</button><button type="button" data-embed-consent="accept">Accept all</button><button type="button" id="gj-consent-save">Save choices</button></div>
   </dialog>`,
		);
		const banner = find('cookie-banner');
		const dialog = find('cookie-dialog');
		const bannerMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
		let preferencesAnimation = null;
		let preferencesClosing = false;
		function openPreferences() {
			if (dialog.open) return;
			dialog.showModal();
			if (!bannerMotion.matches) {
				preferencesAnimation = dialog.animate(
					[{ opacity: 0 }, { opacity: 1 }],
					{ duration: 220, easing: 'ease-out' },
				);
			}
		}
		async function closePreferences() {
			if (!dialog.open || preferencesClosing) return;
			preferencesClosing = true;
			const opacity = getComputedStyle(dialog).opacity;
			preferencesAnimation?.cancel();
			if (!bannerMotion.matches) {
				dialog.classList.add('is-closing');
				preferencesAnimation = dialog.animate([{ opacity }, { opacity: 0 }], {
					duration: 220,
					easing: 'ease-out',
					fill: 'forwards',
				});
				await preferencesAnimation.finished.catch(() => {});
			}
			dialog.close();
			dialog.classList.remove('is-closing');
			preferencesAnimation?.cancel();
			preferencesClosing = false;
		}
		let bannerTarget = false;
		let bannerTransition = 0;
		let bannerAnimation = null;
		const updateBannerSpace = () =>
			root.style.setProperty(
				'--cookie-banner-height',
				banner.hidden ? '0px' : banner.offsetHeight + 'px',
			);
		async function updateBannerVisibility() {
			const show = choice === null;
			if (show === bannerTarget) return;
			bannerTarget = show;
			const transition = ++bannerTransition;
			const wasHidden = banner.hidden;
			const style = getComputedStyle(banner);
			const opacity = style.opacity;
			const transform = style.transform;
			bannerAnimation?.cancel();
			banner.hidden = false;
			banner.inert = !show;
			updateBannerSpace();
			if (!bannerMotion.matches) {
				const frames = show
					? [
							{
								opacity: wasHidden ? 0 : opacity,
								transform: wasHidden ? 'translateY(100%)' : transform,
							},
							{ opacity: 1, transform: 'translateY(0)' },
						]
					: [
							{ opacity, transform },
							{ opacity: 0, transform },
						];
				bannerAnimation = banner.animate(frames, {
					duration: show ? 280 : 180,
					easing: 'ease-out',
					fill: 'forwards',
				});
				await bannerAnimation.finished.catch(() => {});
				if (transition !== bannerTransition) return;
			}
			banner.hidden = !show;
			banner.inert = false;
			bannerAnimation?.cancel();
			updateBannerSpace();
		}
		let analyticsLoaded = false;
		function applyAnalyticsConsent(allowed) {
			const wasAllowed = window.gjAnalyticsConsent === true;
			window.gjAnalyticsConsent = allowed;
			window['ga-disable-G-6L88WJ5X6E'] = !allowed;
			if (allowed && !analyticsLoaded) {
				analyticsLoaded = true;
				// Site Kit emits inert tags using its documented block_on_consent hook.
				document.querySelectorAll('script[type="text/plain"][data-block-on-consent]').forEach((blocked) => {
					const script = document.createElement('script');
					for (const attribute of blocked.attributes) {
						if (!['type', 'data-block-on-consent'].includes(attribute.name))
							script.setAttribute(attribute.name, attribute.value);
					}
					script.textContent = blocked.textContent;
					blocked.replaceWith(script);
				});
			}
			if (typeof window.gtag === 'function') {
				window.gtag('consent', 'update', {
					analytics_storage: allowed ? 'granted' : 'denied',
					ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied',
				});
			}
			if (!allowed) {
				for (const cookie of document.cookie.split(';')) {
					const name = cookie.trim().split('=')[0];
					if (!/^_ga(?:_|$)|^_gid$|^_gat/.test(name)) continue;
					const domains = ['', location.hostname, '.' + location.hostname];
					for (const domain of domains)
						document.cookie = name + '=; Max-Age=0; path=/' + (domain ? '; domain=' + domain : '') + '; SameSite=Lax';
				}
				// Unload an already accepted tag when consent is withdrawn (including another tab).
				if (wasAllowed) location.reload();
			}
		}
		function applyChoice() {
			applyAnalyticsConsent(choice?.analytics === true);
			find('consent-analytics').checked = choice?.analytics === true;
			find('consent-embeds').checked = choice?.embeds === true;
			updateBannerVisibility();
			const ne = document.documentElement.lang.startsWith('ne');
			find('cookie-current').textContent = choice === null
				? (ne ? 'अहिलेसम्म रोजाइ सुरक्षित गरिएको छैन।' : 'No choice saved yet.')
				: (ne ? 'एनालिटिक्स: ' : 'Analytics: ') + (choice.analytics ? (ne ? 'स्वीकृत' : 'accepted') : (ne ? 'अस्वीकृत' : 'rejected')) +
				  (ne ? ' · नक्सा र भिडियो: ' : ' · Maps and videos: ') + (choice.embeds ? (ne ? 'स्वीकृत' : 'accepted') : (ne ? 'अस्वीकृत' : 'rejected'));
			root.querySelectorAll('.consent-embed').forEach((container) => {
				const frame = container.querySelector('iframe[data-consent-src]');
				const allowed = choice?.embeds === true;
				container.querySelector('.consent-placeholder').hidden = allowed;
				frame.hidden = !allowed;
				if (allowed && !frame.hasAttribute('src'))
					frame.src = frame.dataset.consentSrc;
				if (!allowed) frame.removeAttribute('src');
			});
			updateBannerSpace();
		}
		root.querySelectorAll('[data-cookie-preferences]').forEach((button) => {
			button.hidden = false;
			button.addEventListener('click', openPreferences);
		});
		function saveChoice(analytics, embeds) {
			choice = { version: 3, analytics, embeds, savedAt: Date.now() };
			try { localStorage.setItem(storageKey, JSON.stringify(choice)); } catch {}
			applyChoice();
			closePreferences();
		}
		root.querySelectorAll('[data-embed-consent]').forEach((button) =>
			button.addEventListener('click', () => {
				const accepted = button.dataset.embedConsent === 'accept';
				saveChoice(accepted, accepted);
			}),
		);
		find('consent-save').addEventListener('click', () =>
			saveChoice(find('consent-analytics').checked, find('consent-embeds').checked),
		);
		find('cookie-close').addEventListener('click', closePreferences);
		dialog.addEventListener('cancel', (event) => {
			event.preventDefault();
			closePreferences();
		});
		dialog.addEventListener('click', (event) => {
			if (event.target !== dialog) return;
			const bounds = dialog.getBoundingClientRect();
			if (
				event.clientX < bounds.left ||
				event.clientX > bounds.right ||
				event.clientY < bounds.top ||
				event.clientY > bounds.bottom
			)
				closePreferences();
		});
		window.addEventListener('storage', (event) => {
			if (event.key === storageKey || event.key === null) {
				choice = readChoice();
				applyChoice();
			}
		});
		new ResizeObserver(updateBannerSpace).observe(banner);
		applyChoice();
	}
	// Rebuild the top six from fresh totals, including guides outside the cached selection.
	const mostVisitedCards = new Map();
	function refreshMostVisitedDestinations() {
		const row = root.querySelector('#gj-featured');
		if (!row || !Array.isArray(window.GJ.places)) return;
		const available = new Map(window.GJ.places.filter(([name]) => window.GJ.urls?.[name]).map(entry => [entry[0], entry]));
		const counts = window.GJ.viewCounts || {};
		const ranked = [...available.keys()].filter(name => Number.isSafeInteger(counts[name]) && counts[name] > 0)
			.sort((a, b) => counts[b] - counts[a] || a.localeCompare(b, 'en'))
			.slice(0, 6);
		const names = ranked.length ? ranked : (window.GJ.featured || []).filter(name => available.has(name));
		const heading = root.querySelector('#gj-popular-heading');
		if (heading) heading.textContent = ranked.length
			? (window.GJ.mostVisitedHeading || 'Most visited destinations')
			: (window.GJ.popularDestinationsHeading || 'Popular destinations');
		const current = [...row.children].map(node => node.querySelector('[data-place]')?.dataset.place);
		if (names.length === current.length && names.every((name, index) => name === current[index])) return;
		// Leave a focused card alone until the next refresh; keyboard navigation stays stable.
		if (row.contains(document.activeElement)) return;
		for (const node of row.children) {
			const name = node.querySelector('[data-place]')?.dataset.place;
			if (name) mostVisitedCards.set(name, node);
		}
		const nodes = names.map(name => {
			if (!mostVisitedCards.has(name)) {
				const template = document.createElement('template');
				template.innerHTML = cards([available.get(name)]);
				mostVisitedCards.set(name, template.content.firstElementChild);
			}
			return mostVisitedCards.get(name);
		});
		row.replaceChildren(...nodes);
	}
	// Page HTML may be cached for days; view totals must come from a fresh read.
	let refreshingViewCounts = false;
	let viewCountsRequestedAgain = false;
	async function refreshDestinationViews() {
		if (!window.GJ.viewCountsUrl || (!root.querySelector('[data-destination-views]') && !root.querySelector('#gj-featured'))) return;
		if (refreshingViewCounts) { viewCountsRequestedAgain = true; return; }
		refreshingViewCounts = true;
		try {
			const response = await fetch(window.GJ.viewCountsUrl, { credentials: 'omit', cache: 'no-store' });
			if (!response.ok) return;
			const payload = await response.json();
			if (!payload.counts || typeof payload.counts !== 'object' || Array.isArray(payload.counts)) return;
			window.GJ.viewCounts = payload.counts;
			refreshMostVisitedDestinations();
			root.querySelectorAll('[data-destination-views]').forEach((badge) => {
				const name = badge.dataset.destinationViews;
				const count = Number(payload.counts[name] || 0);
				if (!Number.isSafeInteger(count) || count < 0) return;
				const label = (count === 1 ? (window.GJ.viewCountSingleLabel || '%s view') : (window.GJ.viewCountLabel || '%s views')).replace('%s', count.toLocaleString(document.documentElement.lang || 'en'));
				badge.querySelector('span').textContent = label;
				badge.hidden = count < (window.GJ.viewCountMinimum ?? 1);
			});
		} catch { /* Keep the server-rendered count if the connection fails. */ }
		finally {
			refreshingViewCounts = false;
			if (viewCountsRequestedAgain) { viewCountsRequestedAgain = false; refreshDestinationViews(); }
		}
	}
	// Refresh returning tabs without creating a tracking event.
	document.addEventListener('visibilitychange', () => {
		if (document.visibilityState === 'visible') refreshDestinationViews();
	});
	refreshDestinationViews();
	// Keep an open homepage current; hidden tabs wait until they become visible again.
	if (root.querySelector('#gj-featured')) window.setInterval(() => {
		if (document.visibilityState === 'visible') refreshDestinationViews();
	}, 60 * 1000);

    // Follow ordinary pagination links; the server renders each batch in its current language.
    function initListingScroll() {
        if (!('IntersectionObserver' in window) || !('DOMParser' in window)) return;
        let pager = root.querySelector('[data-listing-pagination]');
        if (!pager) return;
        const grid = document.getElementById(pager.dataset.listingPagination);
        if (!grid) return;
        let loading = false;
        const cardKey = (card) => {
            const link = card.querySelector('a[href]');
            return link?.dataset.place || link?.href;
        };
        const keys = new Set([...grid.children].map(cardKey).filter(Boolean));
        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) loadNext();
        }, { rootMargin: '0px 0px 240px 0px' });

        function watchNext() {
            if (pager.querySelector('[data-listing-next]')) observer.observe(pager);
        }

        async function loadNext() {
            const next = pager.querySelector('[data-listing-next]');
            if (loading || !next || pager.contains(document.activeElement)) return;
            const url = new URL(next.href, window.location.href);
            if (url.origin !== window.location.origin) return;
            loading = true;
            observer.unobserve(pager);
            const status = pager.querySelector('[data-listing-status]');
            if (status) {
                status.hidden = false;
                status.textContent = status.dataset.loading;
            }
            grid.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(url.href, { credentials: 'same-origin' });
                if (!response.ok || new URL(response.url || url.href).origin !== url.origin) throw new Error('Page unavailable');
                const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                const nextGrid = doc.getElementById(grid.id);
                const nextPager = doc.querySelector('[data-listing-pagination="' + grid.id + '"]');
                if (!nextGrid || !nextPager || Number(nextPager.dataset.currentPage) !== Number(pager.dataset.currentPage) + 1) {
                    throw new Error('Invalid next page');
                }
                // Never steal focus from a visitor using the pagination links.
                if (pager.contains(document.activeElement)) {
                    if (status) status.hidden = true;
                    return;
                }
                const fragment = document.createDocumentFragment();
                for (const card of nextGrid.children) {
                    if (!card.classList.contains('col')) continue;
                    // Resolve relative links against the requested page, not the inert document.
                    const link = card.querySelector('a[href]');
                    const key = link?.dataset.place || (link ? new URL(link.getAttribute('href'), url.href).href : '');
                    if (!key || keys.has(key)) continue;
                    keys.add(key);
                    fragment.append(document.importNode(card, true));
                }
                grid.append(fragment);
                const replacement = document.importNode(nextPager, true);
                pager.replaceWith(replacement);
                pager = replacement;
                updateLinks();
                refreshDestinationViews();
                watchNext();
            } catch {
                // Leave normal links usable; a failed network request must not retry endlessly.
                if (status) {
                    status.hidden = false;
                    status.textContent = status.dataset.error;
                }
            } finally {
                loading = false;
                grid.removeAttribute('aria-busy');
            }
        }
        watchNext();
    }
    initListingScroll();

})();
