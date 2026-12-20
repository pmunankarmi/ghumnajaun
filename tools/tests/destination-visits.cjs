/* User requested Jetpack totals: the retired recorder must stay inert even on cached pages. */
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const assert = require('assert/strict');
const code = fs.readFileSync(path.resolve(__dirname,'../../wordpress/ghumnajaun/assets/destination-visits.js'),'utf8');
for (const consent of [false,true]) {
 let requests=0;
 vm.runInNewContext(code, {window:{GJ_VISIT:{id:29,canonicalId:29,endpoint:'/destination-visit'},gjAnalyticsConsent:consent},fetch:()=>{requests++;throw Error('Recorder must remain retired')}});
 assert.equal(requests,0,'Cached pages must not send custom visit events');
}
console.log('PASS retired recorder is inert for accepted and rejected consent');
