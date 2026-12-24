/* Photo changes and text captions must always use the same slide index. */
const fs=require('fs'),path=require('path'),vm=require('vm'),assert=require('assert/strict');
const source=fs.readFileSync(path.join(__dirname,'../../wordpress/ghumnajaun/assets/theme.js'),'utf8');
const start=source.indexOf('\t\tconst heroCaption =');
const end=source.indexOf('\n\t\tif (',start);
const caption={textContent:'',hidden:true};
const slides=[{dataset:{heroCaption:'First view'}},{dataset:{heroCaption:'दोस्रो दृश्य'}},{dataset:{heroCaption:''}},{dataset:{heroCaption:'<b>Literal caption</b>'}}];
const context={screen:{querySelector:()=>caption},slider:{querySelectorAll:()=>slides}};
vm.runInNewContext(source.slice(start,end)+'\nthis.update=updateHeroCaption;',context);
assert.equal(caption.textContent,'First view');assert.equal(caption.hidden,false);
context.update(1);assert.equal(caption.textContent,'दोस्रो दृश्य');
context.update(2);assert.equal(caption.hidden,true);
context.update(3);assert.equal(caption.textContent,'<b>Literal caption</b>','Caption is assigned as text, not HTML');
context.update(99);assert.equal(caption.hidden,true);
assert.match(source,/slideChange\(\)\s*\{\s*updateHeroCaption\(this.realIndex\)/);
console.log('PASS initial caption, active-slide synchronization, translated captions, empty captions and literal text');
