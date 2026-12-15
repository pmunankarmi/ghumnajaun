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
console.log('PASS template completeness, homepage order/fallback, view-badge placement and classic WordPress defaults');
