/* Preserve release entry points and user-visible features without freezing code hashes. */
const fs = require('fs');
const path = require('path');
const assert = require('assert/strict');
const theme = path.resolve(__dirname,'../../wordpress/ghumnajaun');
const read = file => fs.readFileSync(path.join(theme,file),'utf8');
const phpFiles = [];
function walk(dir) { for (const item of fs.readdirSync(dir,{withFileTypes:true})) { const file=path.join(dir,item.name); if(item.isDirectory()) walk(file); else if(file.endsWith('.php')) phpFiles.push(file); } }
walk(theme);
for (const file of phpFiles) {
 const text=fs.readFileSync(file,'utf8');
 for (const match of text.matchAll(/get_template_part\(\s*'([^']+)'/g)) {
  assert.ok(fs.existsSync(path.join(theme,match[1]+'.php')), `Missing template ${match[1]} referenced by ${file}`);
 }
}
const home=read('front-page.php');
assert.ok(home.indexOf('hero home-hero') < home.indexOf('id="gj-popular-heading"') && home.indexOf('id="gj-popular-heading"') < home.indexOf('id="gj-city-heading"'),'Homepage popularity must remain between hero and cities');
assert.ok(home.includes('gj_most_visited_destinations') && home.includes("$data['featured']"),'Keep ranking and featured fallback');
const card=read('template-parts/cards/destinations.php');
assert.match(card, /<span class="art">[\s\S]*?gj_destination_views_html[\s\S]*?<span class="info">/, 'Card counts belong on photos');
assert.ok(!card.slice(card.indexOf('class="card-foot"')).includes('gj_destination_views_html'),'Do not move counts back into footers');
assert.ok(read('template-parts/destination/hero.php').indexOf('data-trip-title') < read('template-parts/destination/hero.php').indexOf('gj_destination_views_html'),'Retain guide counts below titles');
const setup=read('includes/setup.php');
for (const name of ['use_block_editor_for_post','use_block_editor_for_post_type','use_widgets_block_editor']) assert.ok(setup.includes(`'${name}', '__return_false'`),`Keep classic editing: ${name}`);
assert.ok(setup.includes("acf/update_value/name=site_logo") && setup.includes("set_theme_mod( 'custom_logo'") && setup.includes("update_field( 'field_gj_site_logo'"),'Preserve both directions of logo synchronization');
assert.ok(setup.includes("! function_exists( 'polylang_slug_unique_slug_in_language' )"),'Preserve guarded shared slugs');
assert.ok(['screenshot.jpg','screenshot.png'].some(file=>fs.existsSync(path.join(theme,file)) && fs.statSync(path.join(theme,file)).size>1024),'Keep the real theme screenshot');
assert.ok(!read('functions.php').includes('includes/design.php'),'Do not restore the historical design runtime');
const consent=read('includes/readiness.php');
assert.ok(!consent.includes('googlesitekit_analytics-4_tag_block_on_consent'), 'Do not register the deprecated Site Kit consent hook');
assert.ok(consent.includes("analytics_storage:'denied'") && consent.includes("ad_storage:'denied'") && consent.includes("ga-disable-G-6L88WJ5X6E"), 'Keep denied-by-default analytics and advertising consent');
assert.ok(read('assets/theme.js').includes("window.gtag('consent', 'update'"), 'Keep banner-driven Consent Mode updates');
// Only the two visit-note fields gain a card format; all existing tools remain.
let visitEditorFilter;
require('node:vm').runInNewContext(read('assets/visit-editor.js'), {
 acf: {addFilter(name, callback) {assert.equal(name,'wysiwyg_tinymce_settings'); visitEditorFilter=callback;}}
});
for (const key of ['field_gj_visit_notes','field_gj_visit_notes_ne']) {
 const settings = visitEditorFilter({toolbar1:'bold,italic,link',style_formats:'[{"title":"Existing format","inline":"span"}]'},'fixture',{get:()=>key});
 assert.ok(settings.toolbar1.includes('bold,italic,link,styleselect'));
 assert.equal(settings.style_formats[0].title,'Existing format');
 const cardFormat=settings.style_formats[1];
 assert.equal(cardFormat.title,'Visit card');
 assert.equal(cardFormat.block,'div');
 assert.equal(cardFormat.classes,'trip-card');
 assert.equal(cardFormat.wrapper,true);
 assert.equal(cardFormat.merge_siblings,false);
 assert.ok(settings.content_style.includes('.trip-card'));
}
const unrelatedEditor={toolbar1:'bold,link'};
assert.equal(visitEditorFilter(unrelatedEditor,'fixture',{get:()=> 'field_gj_history'}),unrelatedEditor);
assert.equal(unrelatedEditor.toolbar1,'bold,link');
assert.ok(read('includes/fields.php').includes("'acf/input/admin_enqueue_scripts'") && read('includes/fields.php').includes('/assets/visit-editor.js'));
console.log('PASS bilingual Visual editor visit-card format and unchanged unrelated editors');
const styles=read('assets/styles.css');
assert.match(styles, /@media \(min-width: 701px\)\s*\{[^}]*#gj #gj-visit \.trip-section-grid:has\(> \.trip-card ~ \.trip-card\)[^}]*\}[\s\S]*?#gj #gj-visit \.trip-section-grid > \.trip-card\s*\{\s*align-self:\s*stretch;/, 'Desktop visit cards stretch without changing the mobile grid');
assert.match(styles, /#gj #gj-visit \.trip-section-grid:has\(> \.trip-card ~ \.trip-card\):not\(:has\(> :not\(\.trip-card, p:empty, br\)\)\)\s*\{\s*grid-auto-rows:\s*auto;/, 'Desktop visit rows size independently to their own content while cards within each row stretch equally');
assert.match(styles, /#gj \.trip-map\s*\{\s*position:\s*sticky;/, 'Keep the map independently sticky');
console.log('PASS row-wise equal-height desktop visit cards with natural mobile and mixed editorial layouts');
// Exercise the actual feature-photo lightbox selection and the sticky preview synchronization.
const runtime=read('assets/theme.js');
const vm=require('node:vm');
const img=(key,title)=>({dataset:{tripPhoto:key,photoTitle:title},alt:title,closest:()=>null});
const first=img('media-1','First temple'),second=img('media-2','Second temple'),feature=img('media-3','Feature only');
const photos={'media-1':{src:'one.jpg',full_src:'one-full.jpg',alt:'First temple'},'media-2':{src:'two.jpg',full_src:'two-full.jpg',alt:'Second temple'},'media-3':{src:'three.jpg',full_src:'three-full.jpg',alt:'Feature only'}};
let featureClick, opened, modalCount=0, prevented=0;
const featureLink={attributes:{href:'three-full.jpg','aria-label':'View larger photo of Feature only'},getAttribute(k){return this.attributes[k]??null},setAttribute(k,v){this.attributes[k]=v},addEventListener(_,fn){featureClick=fn}};
const featureCaption={textContent:'Feature only'};
const featureAttributes={src:'three.jpg',alt:'Feature only'};
feature.getAttribute=function(k){return k==='data-trip-photo'?this.dataset.tripPhoto:k==='data-photo-title'?this.dataset.photoTitle:featureAttributes[k]??null};
feature.setAttribute=function(k,v){if(k==='data-trip-photo')this.dataset.tripPhoto=v;else if(k==='data-photo-title')this.dataset.photoTitle=v;else featureAttributes[k]=v};
feature.removeAttribute=k=>delete featureAttributes[k];
const featurePanel={querySelector(s){return s==='img'?feature:s==='[data-trip-feature-photo-link]'?featureLink:featureCaption},getBoundingClientRect:()=>({width:400}),style:{removeProperty(){}}};
const trip={querySelector:()=>featurePanel,querySelectorAll:()=>[first,second]};
const rows=[{getBoundingClientRect:()=>({top:10})},{getBoundingClientRect:()=>({top:20})}];
const activityImages=[first,second].map((image,i)=>({...image,closest:()=>i===0?{...rows[i],querySelector:()=>({textContent:'First temple'})}:{...rows[i],querySelector:()=>({textContent:'Second temple'})}}));
const desktop={matches:true};
const context={trip,photos,photoDialog:{id:'dialog',showModal(){modalCount++}},showStopPhoto:index=>opened=index,revealActiveThumbnail(){},screen:{querySelectorAll:()=>activityImages},window:{matchMedia:()=>desktop,innerHeight:800},jumpMenu:{getBoundingClientRect:()=>({bottom:70})},setPhoto:(image,photo)=>{image.setAttribute('src',photo.src)}};
const collect=runtime.slice(runtime.indexOf('\t\tconst featurePanel = trip.querySelector'),runtime.indexOf('\t\tconst photoPosition ='));
const open=runtime.slice(runtime.indexOf('\t\tfunction openPhoto(event, key)'),runtime.indexOf('\t\tphotoTriggers.forEach'));
const link=runtime.slice(runtime.indexOf('\t\tif (featureLink && featureImage)'),runtime.indexOf("\t\tlargePhoto.addEventListener('load'"));
const sync=runtime.slice(runtime.indexOf('\t\tconst featureCaption = featurePanel'),runtime.indexOf('\t\tlet activeLink = null;'));
vm.runInNewContext(collect+open+link+sync+'\nthis.entries=stopImages;this.sync=updateActivityPhoto;',context);
assert.deepEqual(Array.from(context.entries,p=>p.key),['media-1','media-2','media-3'],'A distinct feature image joins the lightbox once');
featureClick({preventDefault(){prevented++}});assert.equal(opened,2);assert.equal(modalCount,1);
context.sync();assert.equal(feature.dataset.tripPhoto,'media-2');assert.equal(featureLink.attributes.href,'two-full.jpg');assert.equal(featureLink.attributes['aria-label'],'View larger photo of Second temple');
featureClick({preventDefault(){prevented++}});assert.equal(opened,1,'Clicking the sticky preview opens the currently displayed photo');
assert.deepEqual(Array.from(context.entries,p=>p.key),['media-1','media-2','media-3'],'Changing the preview cannot mutate the gallery list');
desktop.matches=false;context.sync();assert.equal(featureLink.attributes.href,'three-full.jpg');assert.equal(feature.dataset.tripPhoto,'media-3');
featureClick({preventDefault(){prevented++}});assert.equal(opened,2,'Mobile restores the original feature photo and its lightbox target');
featureClick({ctrlKey:true,preventDefault(){prevented++}});assert.equal(prevented,3,'Modified clicks keep their normal original-image link behavior');
assert.match(styles, /\.stop-photo-dialog figure img\s*\{[^}]*object-fit: contain;/,'Lightbox shows the entire photo without cropping');
console.log('PASS feature-photo lightbox opens original or currently visible sticky photo; mobile restores the original');
const article=read('single.php');
assert.match(article, /<header class="post-heading"[\s\S]*?id="gj-post-title"[\s\S]*?<\/header>\s*<\?php the_post_thumbnail[\s\S]*?class="blog-layout/, 'Blog title and featured image span the full article above the two-column layout');
assert.ok(!article.includes('gj-post-intro') && !article.includes('get_the_excerpt()'), 'Blog details do not repeat the excerpt');
const byline=read('includes/readiness.php').split('function gj_publisher_byline()')[1].split('// These fields')[0];
assert.ok(byline.includes("'Posted on'") && byline.includes('get_the_date') && byline.includes('data-blog-view-label') && !byline.includes('get_the_author'), 'Use translated Posted on date and views, not the author name');
assert.ok(article.indexOf('id="gj-post-body"') < article.indexOf("get_template_part( 'template-parts/destination/faq'") && article.indexOf("get_template_part( 'template-parts/destination/faq'") < article.indexOf('gj_blog_article_footer'), 'Article FAQs follow the article and precede related articles');
assert.ok(article.includes("get_template_part( 'template-parts/blog-sidebar'"),'Article includes native sidebar');
assert.match(article, /get_template_part\( 'template-parts\/blog-sidebar'[\s\S]*?<\/div>\s*<\?php if \( ! \$protected \) : \?>\s*<\?php echo gj_blog_article_footer/, 'Related articles and pagination span the full width outside the sidebar grid');
const sidebar=read('template-parts/blog-sidebar.php');
for (const section of ['Most viewed posts','Categories','Related destinations']) assert.ok(sidebar.includes(section),`Sidebar contains ${section}`);
assert.match(styles, /#gj \.blog-main \.post-body img\s*\{[^}]*max-width:\s*100%[^}]*height:\s*auto[^}]*border-radius:\s*14px/, 'Inline article images scale proportionally and have rounded corners');
assert.match(styles, /#gj \.post-image\s*\{[^}]*max-width:\s*100%[^}]*border-radius:\s*14px/, 'Featured images remain responsive and rounded');
assert.match(styles, /#gj \.blog-layout\s*\{[^}]*grid-template-columns:\s*minmax\(0, 1fr\)/, 'Blog is one column on narrow screens');
assert.match(styles, /#gj \.blog-main \.post-body\s*\{[^}]*width:\s*100%[^}]*max-width:\s*100%/, 'Article uses the complete left column with no narrow reading-width cap');
assert.match(styles, /@media \(min-width: 992px\)\s*\{[\s\S]*?#gj:has\(\.blog-layout:not\(\.blog-layout-protected\)\)\s*\{\s*overflow:\s*clip;\s*\}\s*#gj \.blog-layout:not\(\.blog-layout-protected\)\s*\{[^}]*grid-template-columns:\s*minmax\(0, 1fr\) clamp\(240px, 24%, 310px\)/, 'Desktop sidebar occupies roughly a quarter of the container and the outer scroll clipping permits sticky positioning');
const tripJumps=styles.match(/#gj \.trip-jumps\s*\{[^}]*\}/)?.[0];
assert.ok(tripJumps, 'Destination section navigation exists');
assert.match(tripJumps, /position:\s*sticky;[\s\S]*overflow-x:\s*auto;[\s\S]*scrollbar-width:\s*none;/, 'Sticky destination section navigation keeps horizontal scrolling but hides the native scrollbar');
assert.match(styles, /#gj \.trip-jumps::-webkit-scrollbar\s*\{[^}]*display:\s*none;[^}]*height:\s*0;/, 'Hide the native WebKit scrollbar without clipping horizontal navigation');
assert.match(runtime, /jumpMenu\.scrollLeft\s*\+=/, 'Keep automatic scrolling to the selected destination section');
const stickySidebar=styles.match(/#gj \.blog-sidebar\s*\{\s*position:\s*sticky;[^}]*\}/)?.[0];
assert.ok(stickySidebar, 'Desktop sidebar remains sticky');
assert.match(stickySidebar, /align-self:\s*start;[^}]*top:\s*min\(calc\(var\(--gj-admin-offset, 0px\) \+ 20px\), calc\(100dvh - var\(--cookie-banner-height, 0px\) - 20px - var\(--gj-blog-sidebar-height, 0px\)\)\);/, 'Tall sidebars follow the page until their bottom reaches the available viewport');
assert.doesNotMatch(stickySidebar, /(?:max-height|overflow(?:-[xy])?|scrollbar-width)\s*:/, 'Sidebar must not have an independent scrollbar or height limit');
assert.match(styles, /#gj \.related-article-grid\s*\{[^}]*grid-template-columns:\s*repeat\(3, minmax\(0, 1fr\)\)/, 'Related article cards retain the original three-column desktop layout');
assert.match(styles, /#gj \.post-body table\s*\{[^}]*width:\s*100%[^}]*border:\s*1px solid var\(--line\)[^}]*border-collapse:\s*separate[^}]*border-radius:\s*12px/, 'Blog tables fill the content width with rounded borders');
assert.match(styles, /#gj \.post-body table :is\(th, td\)\s*\{[^}]*padding:\s*12px 16px[^}]*border-block-end:[^}]*border-inline-end:[^}]*text-align:\s*start/, 'Table headers and cells have readable padding, aligned text and row and column borders');
assert.match(styles, /#gj \.post-body table th\s*\{[^}]*font-weight:\s*700[^}]*background:\s*var\(--dining-surface\)/, 'Table headers have a theme-aware background');
assert.match(styles, /#gj \.post-body \.blog-table-scroll\s*\{[^}]*max-width:\s*100%[^}]*overflow-x:\s*auto/, 'Wide tables scroll horizontally without widening the article');
console.log('PASS responsive blog layout, featured and inline images, shared FAQs and sidebar discovery');
console.log('PASS template completeness, homepage order/fallback, view-badge placement and classic WordPress defaults');

// A draft is rendered by native WordPress templates but intentionally not
// present in the public search index. Execute the detail dispatch and helper.
const detailCode = runtime.slice(runtime.indexOf('\tfunction detail() {'), runtime.indexOf("\n\tif (view === 'home')"));
const detailDispatch = runtime.slice(runtime.indexOf("\t} else if (view === 'detail' && window.GJ.currentPlace"), runtime.indexOf('\n\tupdateLinks();', runtime.indexOf("\t} else if (view === 'detail' && window.GJ.currentPlace")));
assert.ok(detailCode.length > 0 && detailDispatch.length > 0, 'Native destination preview dispatch is present');
let previewRendered;
const draftCtx={view:'detail',window:{GJ:{currentPlace:'Draft',currentAddress:'Bhaktapur'}},place:undefined,startingFrom:'Kathmandu Valley',destinationGuides:{},URLSearchParams,root:{querySelector:()=>({hidden:false})},renderTrip:(...args)=>{previewRendered=args;}};
vm.runInNewContext(detailCode+'\nif (false) {\n'+detailDispatch,draftCtx);
assert.equal(previewRendered[0],'Draft','Unlisted draft still initializes the server-rendered destination');
assert.match(previewRendered[2],/Bhaktapur/,'Draft retains its saved directions destination');
assert.doesNotMatch(runtime,/destination-missing.*hidden|\[data-screen="detail"\]'\)\.hidden\s*=\s*true/,'Public discovery cannot hide native destination preview');
console.log('PASS native guide and its directions remain visible outside the public discovery index');
