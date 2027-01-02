const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const script = fs.readFileSync(path.resolve(__dirname, '../../wordpress/ghumnajaun/assets/destination-feedback.js'), 'utf8');
const endpoint = 'https://example.test/wp-admin/admin-ajax.php';

async function submit(responses, business = false) {
	const button = { disabled: true };
	const status = { hidden: true, dataset: {} };
	const fields = {action: business ? 'gj_business_request' : 'gj_destination_feedback', destination_id: '10', topic: 'missing', body: 'Test suggestion'};
	const requests = [];
	const form = {
		// A real form exposes the named hidden input instead of the action URL.
		action: { tagName: 'INPUT', value: fields.action },
		dataset: { ...(business ? {nonceAction: 'gj_business_nonce'} : {}), sending: 'Sending', success: 'Received', invalid: 'Invalid', limited: 'Wait', failed: 'Failed' },
		getAttribute(name) { assert.equal(name, 'action'); return endpoint; },
		querySelector(selector) { return selector === 'button[type="submit"]' ? button : status; },
		addEventListener(name, callback) { assert.equal(name, 'submit'); this.submit = callback; },
		reportValidity() { return true; },
		setAttribute(name, value) { this[name] = value; },
		removeAttribute(name) { delete this[name]; },
		reset() { this.resetCalled = true; },
	};
	class FormDataMock extends URLSearchParams {
		constructor(source) { assert.equal(source, form); super(fields); }
	}
	vm.runInNewContext(script, {
		document: { querySelectorAll() { return [form]; } },
		URLSearchParams, FormData: FormDataMock, AbortController, setTimeout, clearTimeout,
		async fetch(url, options) {
			requests.push({url, action: options.body.get('action'), body: Object.fromEntries(options.body)});
			assert.equal(options.credentials, 'same-origin');
			assert.equal(options.method, 'POST');
			return { async json() { return responses.shift(); } };
		},
	});
	assert.equal(button.disabled, false);
	await form.submit({ preventDefault() {} });
	assert.equal(button.disabled, false);
	assert.equal(form['aria-busy'], undefined);
	assert.equal(status.hidden, false);
	assert.ok(requests.every(request => request.url === endpoint), 'Use the real form endpoint, not the named action input');
	return { requests, status, form };
}

(async () => {
	const nonce = {success: true, data: {nonce: 'fresh-token'}};
	const result = await submit([nonce, {success: true}]);
	assert.deepEqual(result.requests.map(r => r.action), ['gj_feedback_nonce', 'gj_destination_feedback']);
	assert.equal(result.requests[1].body.gj_nonce, 'fresh-token');
	assert.equal(result.requests[1].body.destination_id, '10');
	assert.equal(result.requests[1].body.topic, 'missing');
	assert.equal(result.requests[1].body.body, 'Test suggestion');
	assert.equal(result.status.dataset.state, 'success');
	assert.equal(result.status.textContent, 'Received');
	assert.equal(result.form.resetCalled, true);
	console.log('PASS feedback requests reach admin AJAX despite named action input, with fresh nonce and selected topic');
	for (const [code, label] of [['invalid', 'Invalid'], ['limited', 'Wait'], ['failed', 'Failed']]) {
		const result = await submit([nonce, {success: false, data: {code}}]);
		assert.equal(result.status.dataset.state, 'error');
		assert.equal(result.status.textContent, label);
		assert.equal(result.form.resetCalled, undefined);
	}
	console.log('PASS rejected suggestions retain form contents and allow retry');
	const failed = await submit([{success: false}]);
	assert.equal(failed.requests.length, 1);
	assert.equal(failed.status.textContent, 'Failed');
	assert.equal(failed.form.resetCalled, undefined);
	console.log('PASS nonce failure prevents submission');
	const listing = await submit([nonce, {success: true}], true);
	assert.deepEqual(listing.requests.map(r => r.action), ['gj_business_nonce', 'gj_business_request']);
	assert.equal(listing.status.dataset.state, 'success');
	console.log('PASS business form uses its own fresh nonce and request action');
})().catch(error => { console.error(error); process.exitCode = 1; });
