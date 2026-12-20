/* A cached homepage must replace its selection as fresh Jetpack totals change. */
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const assert = require('assert/strict');
const source = fs.readFileSync(path.join(__dirname,'../../wordpress/ghumnajaun/assets/theme.js'),'utf8');
const refresh = source.slice(source.indexOf('\tconst mostVisitedCards ='),source.lastIndexOf('\n})();'));
const tick = () => new Promise(resolve=>setImmediate(resolve));
function fixture() {
 const listeners={},timers=[],calls=[];
 let counts={A:1,B:2,C:3,D:4,E:5,F:6,G:50,Unavailable:999,Z:0},failure=false;
 const node = name => {
  const label={textContent:'cached'};
  const badge={dataset:{destinationViews:name},hidden:false,querySelector:()=>label};
  return {name,label,badge,photo:{name},querySelector:selector=>selector==='[data-place]'?{dataset:{place:name}}:null};
 };
 const original=['A','B','C','D','E','F'].map(node);
 const row={children:[...original],focused:false,replacements:0,contains(){return this.focused},replaceChildren(...nodes){this.children=nodes;++this.replacements}};
 const heading={textContent:'Cached heading'};
 const config={viewCountsUrl:'/wp-json/ghumnajaun/v1/destination-views',viewCounts:{A:15},viewCountMinimum:1,places:['A','B','C','D','E','F','G','Z','Unavailable'].map(name=>[name]),urls:Object.fromEntries(['A','B','C','D','E','F','G','Z'].map(name=>[name,'/'+name])),featured:['A','Z'],mostVisitedHeading:'धेरै हेरिएका गन्तव्यहरू',popularDestinationsHeading:'लोकप्रिय गन्तव्यहरू'};
 const context={
  window:{GJ:config,setInterval:(callback,ms)=>timers.push({callback,ms})},
  document:{visibilityState:'visible',activeElement:{},documentElement:{lang:'en-US'},addEventListener:(name,fn)=>listeners[name]=fn,createElement:()=>{const template={content:{}};Object.defineProperty(template,'innerHTML',{set(name){template.content.firstElementChild=node(name)}});return template}},
  root:{querySelector:selector=>selector==='#gj-featured'?row:selector==='#gj-popular-heading'?heading:selector==='[data-destination-views]'?row.children[0]?.badge:null,querySelectorAll:()=>row.children.map(n=>n.badge)},
  cards:entries=>entries[0][0],
  fetch:async(url,options)=>{calls.push({url,options});if(failure)throw Error('offline');return {ok:true,json:async()=>({counts})}},
 };
 vm.runInNewContext(refresh,context);
 return {context,row,heading,original,timers,calls,listeners,setCounts:value=>counts=value,setFailure:value=>failure=value,names:()=>row.children.map(n=>n.name)};
}
(async()=>{
 const f=fixture();await tick();
 assert.deepEqual(f.names(),['G','F','E','D','C','B'],'A new leader outside the cached six enters the section');
 assert.equal(f.heading.textContent,'धेरै हेरिएका गन्तव्यहरू');
 assert.equal(f.row.children[0].label.textContent,'50 views');
 assert.equal(f.row.children[1],f.original[5],'Existing card and photo nodes are reused');
 assert.equal(f.timers.length,1);assert.equal(f.timers[0].ms,60000);
 const replacements=f.row.replacements;
 f.timers[0].callback();await tick();assert.equal(f.row.replacements,replacements,'Unchanged ranks do not redraw photos');
 f.setCounts({A:100,B:2,C:3,D:4,E:5,F:6,G:0,Unavailable:999,Z:-1});
 f.timers[0].callback();await tick();
 assert.deepEqual(f.names(),['A','F','E','D','C','B'],'Zero, invalid and unavailable guides leave; former leader can re-enter');
 assert.equal(f.row.children[0],f.original[0],'Re-entering card retains its original node');
 assert.equal(f.row.children[0].label.textContent,'100 views');
 const calls=f.calls.length;
 f.context.document.visibilityState='hidden';f.timers[0].callback();await tick();assert.equal(f.calls.length,calls,'Hidden tabs do not poll');
 f.context.document.visibilityState='visible';f.listeners.visibilitychange();await tick();assert.equal(f.calls.length,calls+1);
 f.setCounts({A:1,G:1,B:1,F:1,E:1,D:1,C:1});f.timers[0].callback();await tick();
 assert.deepEqual(f.names(),['A','B','C','D','E','F'],'Ties have deterministic canonical-name order');
 f.row.focused=true;f.setCounts({G:100});f.timers[0].callback();await tick();assert.deepEqual(f.names(),['A','B','C','D','E','F'],'Focused cards are not moved');
 f.row.focused=false;f.timers[0].callback();await tick();assert.deepEqual(f.names(),['G']);
 f.setCounts({});f.timers[0].callback();await tick();
 assert.deepEqual(f.names(),['A','Z'],'Featured selection returns when no positive totals exist');
 assert.equal(f.heading.textContent,'लोकप्रिय गन्तव्यहरू');
 assert.ok(f.row.children.every(n=>n.badge.hidden),'Zero-count fallback badges stay hidden');
 f.setFailure(true);f.setCounts({G:999});f.timers[0].callback();await tick();assert.deepEqual(f.names(),['A','Z'],'Offline fallback preserves cards');
 assert.ok(f.calls.every(call=>call.options.cache==='no-store'&&call.options.credentials==='omit'&&!call.options.method),'Refreshing ranking only reads uncached totals');
 console.log('PASS cached top-six replacement, re-entry, node reuse, ties, translated headings, featured fallback, polling, focus and offline behavior');
})().catch(error=>{console.error(error);process.exit(1)});
