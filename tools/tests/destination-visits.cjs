/* Consent, duplicate suppression and failed requests must remain intact. */
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const assert = require('assert/strict');
const code = fs.readFileSync(path.resolve(__dirname,'../../wordpress/ghumnajaun/assets/destination-visits.js'),'utf8');
const tick = () => new Promise(resolve=>setImmediate(resolve));
function fixture({consent=true,visible=true,previous=null,storageBlocked=false,ok=true,agent='Mozilla/5.0'}={}) {
 const listeners={},calls=[],events=[],storage=new Map(previous ? [['gj-destination-visit-10',String(previous)]] : []);
 const context={
  CustomEvent:class {constructor(type){this.type=type}},
  window:{GJ_VISIT:{id:20,canonicalId:10,endpoint:'/wp-json/ghumnajaun/v1/destination-visit'},gjAnalyticsConsent:consent,addEventListener:(n,f)=>listeners[n]=f},
  document:{visibilityState:visible?'visible':'hidden',addEventListener:(n,f)=>listeners[n]=f,dispatchEvent:e=>events.push(e.type)},
  navigator:{userAgent:agent},
  sessionStorage:{getItem:k=>{if(storageBlocked)throw Error('blocked');return storage.get(k)},setItem:(k,v)=>{if(storageBlocked)throw Error('blocked');storage.set(k,v)}},
  setTimeout:f=>f(),fetch:async(...args)=>{calls.push(args);return {ok}},
 };
 vm.runInNewContext(code,context);
 return {...context,listeners,calls,events,storage};
}
(async()=>{
 let f=fixture({consent:false});await tick();assert.equal(f.calls.length,0);
 f.window.gjAnalyticsConsent=true;f.listeners.click({target:{closest:()=>true}});await tick();assert.equal(f.calls.length,1);
 assert.deepEqual(JSON.parse(f.calls[0][1].body),{id:20,consent:true});
 assert.equal(f.calls[0][1].method,'POST');assert.ok(f.storage.has('gj-destination-visit-10'));
 assert.deepEqual(f.events,['gj:destination-visit-recorded']);
 f.listeners.visibilitychange();await tick();assert.equal(f.calls.length,1);
 f=fixture({previous:Date.now()});await tick();assert.equal(f.calls.length,0);
 f=fixture({previous:Date.now()-31*60000});await tick();assert.equal(f.calls.length,1);
 f=fixture({visible:false});await tick();assert.equal(f.calls.length,0);f.document.visibilityState='visible';f.listeners.visibilitychange();await tick();assert.equal(f.calls.length,1);
 f=fixture({agent:'Googlebot'});await tick();assert.equal(f.calls.length,0);
 f=fixture({storageBlocked:true});await tick();assert.equal(f.calls.length,1);
 f=fixture({ok:false});await tick();assert.equal(f.storage.size,0);assert.equal(f.events.length,0);f.listeners.visibilitychange();await tick();assert.equal(f.calls.length,2);
 console.log('PASS consent, one visit per interval, shared translation key, bots, hidden pages, optional storage and retries');
})().catch(error=>{console.error(error);process.exit(1)});
