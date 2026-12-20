# Ghumna Jaun project instructions

## Preserve the complete current implementation

- Preserve existing behavior unless the user explicitly requests a change. Start from current `origin/main`, inspect the full working tree including untracked theme files, and compare unpublished local changes before editing or publishing.
- This workspace can have an older branch checked out while its theme files contain newer work. Do not infer the current implementation from `HEAD` alone. Never publish a partial feature against an older theme snapshot without reconciling all current theme differences.
- Do not reset, discard, stash or overwrite unrelated working changes. Do not force-push. Use the guarded `tools/publish-theme.sh` only after reviewed changes have been committed on top of current main. It deliberately does not stage files or create commits.
- `wordpress/ghumnajaun/` is the theme source. Root PHP templates and native template parts are authoritative. `design/` and legacy import fixtures are historical material; do not regenerate PHP templates or restore database content from them.
- Preserve the destination FAQs, Quick Visitor Information, Important Notice, Best Time to Visit, Travel Tips, editable section headings, nearby-stop photos/descriptions, complete History content, activity photo behavior, galleries and responsive layout.
- The original photographed section is **Places to visit** (`stops`, `things_heading`). The optional title/description section is **Things to do** (`activities`, `activities_heading`, `activities_intro`), immediately before History, without images. Preserve existing field keys and saved heading overrides. Hide empty sections and their navigation links.
- Preserve the homepage Most visited destinations section after the hero and before Browse by city, including its featured-selection fallback.
- Frontend views use the English guide’s Jetpack all-time count shared across English/Nepali, matching the English post in Jetpack admin. Preserve existing analytics consent and Jetpack tracking settings; the independent theme recorder is retired and old custom totals must remain untouched. Show view badges from the first recorded view, hide zero counts, place card badges at the top right of photos, and retain guide badges below titles. Refresh public totals and the homepage’s top-six selection/order independently of cached HTML, including visible-tab polling and the featured fallback. Reading counts must never increment them.
- Theme releases update code only. Do not bulk import, seed, reset or overwrite WordPress posts, ACF values, options, visit totals, translations or uploads during builds or theme updates. Content changes require a user request and should update only the intended fields. Panauti's supplied activities are editable database content, not hardcoded theme defaults.
- Before publishing, run the complete release checks. Do not remove, bypass or weaken protection checks merely to pass a release. If a requested redesign intentionally changes protected behavior, update the relevant test with that explicit request.

## FAQ structured data

- Add `FAQPage` schema only when its questions and answers are rendered on that same page for visitors. Expandable FAQ answers are acceptable when users can open them.
- Derive schema from the same complete, language-specific FAQ rows used by the visible section. Do not add hidden questions, different answers or SEO-only FAQs. Empty or unavailable FAQ sections must not emit `FAQPage` schema. The theme emits FAQPage beside a rendered destination FAQ section using its exact filtered rows, and defers to external SEO plugins. FAQ saves through the classic editor or REST must keep the linked FAQ bundle current and invalidate both language page caches after synchronization; preserve the FAQ save-path regression tests.

## WordPress defaults

- Disable Gutenberg for posts and all post types; use the classic editor and classic widgets.
- Keep a real theme screenshot for Appearance → Themes, preferably 1200 × 900.
- Use ACF Pro for custom fields and theme options; prefer native WordPress fields/functions where practical.
- Use Polylang's standard linked translation workflow and the existing guarded `polylang-slug.php` integration. Do not load multiple copies.
- Keep the ACF theme-options logo and WordPress Customizer `custom_logo` synchronized in both directions using the same attachment.
- Keep values and units in one editable field, such as `45°` or `125 ml`.
- Use single-line inputs for short content; reserve textareas/editors for long or multiline copy.
