const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const script = fs.readFileSync(path.resolve(__dirname, '../../wordpress/ghumnajaun/assets/content-share.js'), 'utf8');
function fixture(navigator) {
	const elements = {};
	for (const name of ['copy', 'status', 'fallback']) {
		elements[name] = { hidden: true, textContent: '', addEventListener(_, callback) { this.click = callback; }, focus() { this.focused = true; }, select() { this.selected = true; } };
	}
	const group = {
		dataset: { shareUrl: 'https://example.test/ne/guide/', shareCopied: 'प्रतिलिपि भयो', shareCopyManual: 'लिङ्क छान्नुहोस्' },
		querySelector(selector) { const key = selector.match(/data-share-(\w+)/)[1]; assert.ok(elements[key], 'Unexpected control: ' + key); return elements[key]; }
	};
	vm.runInNewContext(script, {navigator, document: {querySelectorAll() {return [group];}}});
	return elements;
}
(async () => {
	let copied;
	const controls = fixture({clipboard: {async writeText(url) {copied = url;}}, async share() {throw new Error('Native share should not run');}});
	assert.equal(controls.copy.hidden, false);
	await controls.copy.click();
	assert.equal(copied, 'https://example.test/ne/guide/');
	assert.equal(controls.status.textContent, 'प्रतिलिपि भयो');
	console.log('PASS visitor copy uses current localized page URL, with no native share control');
	const rejected = fixture({clipboard: {async writeText() {throw new Error('Denied');}}});
	await rejected.copy.click();
	assert.equal(rejected.fallback.hidden, false);
	assert.equal(rejected.fallback.focused, true);
	assert.equal(rejected.fallback.selected, true);
	assert.equal(rejected.status.textContent, 'लिङ्क छान्नुहोस्');
	console.log('PASS denied clipboard offers usable fallback');
	const unavailable = fixture({});
	await unavailable.copy.click();
	assert.equal(unavailable.fallback.hidden, false);
	assert.equal(unavailable.fallback.selected, true);
	console.log('PASS unavailable clipboard provides manual link selection');
})().catch(error => { console.error(error); process.exitCode = 1; });
