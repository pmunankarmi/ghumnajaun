/* Cached destination pages must refresh counts without recording extra visits. */
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const assert = require('assert/strict');
const source = fs.readFileSync(path.join(__dirname, '../../wordpress/ghumnajaun/assets/theme.js'), 'utf8');
const render = source.slice(source.indexOf('const destinationViews ='), source.indexOf('\tconst cards ='));
const refresh = source.slice(source.indexOf('\tconst mostVisitedCards ='), source.lastIndexOf('\n})();'));
const tick = () => new Promise(resolve => setImmediate(resolve));
function fixture({minimum = 10, counts = { Guide: 12 }, failure = false, initial = 0} = {}) {
 const label = {textContent: `${initial} views`};
 const badge = {dataset: {destinationViews: 'Guide'}, hidden: true, querySelector: () => label};
 const calls = [], listeners = {};
 const context = {
  window: {GJ: {viewCounts: {Guide: initial}, viewCountMinimum: minimum, viewCountsUrl: '/wp-json/ghumnajaun/v1/destination-views', viewCountLabel: '%s views'}},
  root: {querySelector: selector => selector === '[data-destination-views]' ? badge : null, querySelectorAll: () => [badge]},
  document: {visibilityState: 'visible', documentElement: {lang: 'en-US'}, addEventListener: (name, callback) => listeners[name] = callback},
  fetch: async (url, options) => { calls.push({url, options}); if (failure) throw new Error('offline'); return {ok:true, json:async () => ({counts})}; },
 };
 vm.createContext(context); vm.runInContext(render + '\nthis.render = destinationViews;\n' + refresh, context);
 return {context, calls, label, badge, listeners};
}
(async () => {
 let test = fixture(); await tick();
 assert.equal(test.label.textContent, '12 views'); assert.equal(test.badge.hidden, false);
 assert.equal(test.calls[0].options.cache, 'no-store'); assert.equal(test.calls[0].options.credentials, 'omit');
 assert.equal(test.calls[0].options.method, undefined); // Reading totals never increments visits.
 assert.ok(!test.context.render('Guide').includes(' hidden'));
 test = fixture({counts:{Guide:9}}); await tick(); assert.equal(test.badge.hidden, true);
 test = fixture({minimum:1, counts:{Guide:1}}); await tick(); assert.equal(test.badge.hidden, false);
 test.listeners.visibilitychange(); await tick(); assert.equal(test.calls.length,2);
 test = fixture({counts:{}}); await tick(); assert.equal(test.label.textContent,'0 views'); assert.equal(test.badge.hidden,true);
 test = fixture({failure:true, initial:50}); await tick(); assert.equal(test.label.textContent,'50 views');
 test = fixture({counts:{Guide:1234}}); await tick(); assert.equal(test.label.textContent,'1,234 views');
 test.context.window.GJ.viewCountLabel = '%s पटक हेरिएको';
 test.listeners.visibilitychange(); await tick(); assert.ok(test.label.textContent.includes('पटक हेरिएको'));
 assert.ok(test.context.render('new').includes(' hidden')); // Hidden placeholders can become visible after a fresh read.
 console.log('PASS fresh counts on cached pages, thresholds, returning-tab refresh, empty totals, offline fallback and translated labels');
})().catch(error => { console.error(error); process.exit(1); });
