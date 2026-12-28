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
assert.match(styles, /#gj #gj-visit \.trip-section-grid:has\(> \.trip-card ~ \.trip-card\):not\(:has\(> :not\(\.trip-card, p:empty, br\)\)\)\s*\{\s*grid-auto-rows:\s*1fr;/, 'Equal-height rows apply only to a cards-only visit grid, not other editorial blocks');
assert.match(styles, /#gj \.trip-map\s*\{\s*position:\s*sticky;/, 'Keep the map independently sticky');
console.log('PASS equal-height desktop visit cards with natural mobile and mixed editorial layouts');
console.log('PASS template completeness, homepage order/fallback, view-badge placement and classic WordPress defaults');
