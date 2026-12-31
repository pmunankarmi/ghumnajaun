const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const script = fs.readFileSync(path.resolve(__dirname, '../../wordpress/ghumnajaun/assets/content-share.js'), 'utf8');
function fixture(navigator) {
	const elements = {};
	for (const name of ['copy', 'native', 'status', 'fallback']) {
		elements[name] = { hidden: true, textContent: '', addEventListener(_, callback) { this.click = callback; }, focus() { this.focused = true; }, select() { this.selected = true; } };
	}
	const group = {
		dataset: { shareUrl: 'https://example.test/ne/guide/', shareTitle: 'पाटन', shareCopied: 'प्रतिलिपि भयो', shareCopyManual: 'लिङ्क छान्नुहोस्' },
		querySelector(selector) { return elements[selector.match(/data-share-(\w+)/)[1]]; }
	};
	vm.runInNewContext(script, {navigator, document: {querySelectorAll() {return [group];}}});
	return elements;
}
(async () => {
	let copied;
	let payload;
	const controls = fixture({clipboard: {async writeText(url) {copied = url;}}, async share(data) {payload = data;}});
	assert.equal(controls.copy.hidden, false);
	assert.equal(controls.native.hidden, false);
	await controls.copy.click();
	assert.equal(copied, 'https://example.test/ne/guide/');
	assert.equal(controls.status.textContent, 'प्रतिलिपि भयो');
	await controls.native.click();
	assert.equal(payload.title, 'पाटन');
	assert.equal(payload.url, copied);
	console.log('PASS visitor copy and native share use current localized page URL');
	const rejected = fixture({clipboard: {async writeText() {throw new Error('Denied');}}});
	assert.equal(rejected.native.hidden, true);
	await rejected.copy.click();
	assert.equal(rejected.fallback.hidden, false);
	assert.equal(rejected.fallback.focused, true);
	assert.equal(rejected.fallback.selected, true);
	assert.equal(rejected.status.textContent, 'लिङ्क छान्नुहोस्');
	console.log('PASS unsupported share and denied clipboard offer usable fallback');
	const cancelled = fixture({async share() {const error = new Error('Cancelled'); error.name = 'AbortError'; throw error;}});
	await cancelled.native.click();
	assert.equal(cancelled.status.hidden, true);
	assert.equal(cancelled.fallback.hidden, true);
	console.log('PASS cancelled native share does not copy or show an error');
})().catch(error => { console.error(error); process.exitCode = 1; });
