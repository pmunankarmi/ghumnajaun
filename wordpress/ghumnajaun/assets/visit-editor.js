/* global acf */
// ACF's Classic Editor: wrap selected blocks in an existing frontend visit card.
if (typeof acf !== 'undefined') {
	acf.addFilter('wysiwyg_tinymce_settings', function (settings, id, field) {
		if (!['field_gj_visit_notes', 'field_gj_visit_notes_ne'].includes(field.get('key'))) {
			return settings;
		}
		let formats = settings.style_formats || [];
		if (typeof formats === 'string') {
			try {
				formats = JSON.parse(formats);
			} catch {
				return settings;
			}
		}
		if (!Array.isArray(formats)) return settings;
		settings.style_formats = formats.concat({
			title: 'Visit card',
			block: 'div',
			classes: 'trip-card',
			wrapper: true,
			merge_siblings: false,
		});
		if (settings.style_formats_merge === undefined) settings.style_formats_merge = true;
		const toolbar = String(settings.toolbar1 || '').split(',').map((item) => item.trim()).filter(Boolean);
		if (!toolbar.includes('styleselect') && !String(settings.toolbar2 || '').split(',').map((item) => item.trim()).includes('styleselect')) toolbar.push('styleselect');
		settings.toolbar1 = toolbar.join(',');
		settings.content_style = (settings.content_style || '') +
			' .trip-card{border:1px solid #d7ddd6;border-radius:10px;background:#f8faf7;padding:16px;margin:12px 0;} .trip-card p{margin:0 0 16px;} .trip-card p:last-child{margin-bottom:0;}';
		return settings;
	});
}
