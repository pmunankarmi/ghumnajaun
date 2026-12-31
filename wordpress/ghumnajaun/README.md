# Working on Ghumna Jaun

Ghumna Jaun is a native classic WordPress theme. WordPress, the existing ACF Pro fields and Polylang supply its editable content. It uses the classic editor and classic widgets.

## Where to edit

| Change | Source |
| --- | --- |
| Header, branding and site controls | `header.php` |
| Main navigation and search dialog | `header.php` |
| Homepage | `front-page.php` |
| Destination archive and filters | `archive-destination.php`, `template-parts/explore.php` |
| Destination guide structure, jumps and photo dialog | `single-destination.php` |
| Destination sections and their ACF reads | `template-parts/destination/` |
| Blog index and category archives | `home.php`, `category.php`, `template-parts/blog.php` |
| Blog article | `single.php` |
| Editorial pages and contact form placement | `page.php` |
| FAQ disclosures | `page-faq.php` |
| Footer | `footer.php` |
| Guide fields and site options | `includes/fields.php` |
| WordPress content passed to interactive controls | `includes/site-data.php` |
| Shared presentation helpers | `includes/templates.php` |
| Article links and formatting | `includes/content-formatting.php`, `includes/internal-links.php` |
| Language handling | `includes/languages.php` |
| Responsive images | `includes/performance.php` |
| Browser interactions | `assets/theme.js` |

`functions.php` loads these features in dependency order. Keep field keys, public function names, IDs and `data-*` attributes stable when making routine edits.

## Native templates and content

WordPress selects the root PHP template through its normal template hierarchy. The homepage layout is in `front-page.php`. The destination template loads seven substantial section templates using ordinary `get_template_part()` calls: hero, things to do, history and video, gallery, plan your visit (including transport), eat and stay, and day plan. Each section reads its own ACF fields directly. Shared cards and blog/explore layouts remain reusable template parts. Single-use navigation, search, social icons, contact form and dialog markup lives in the template that owns it. The server renders the page content; JavaScript adds search suggestions, filters, sliders, photo dialogs, section tracking and optional embeds.

There is no runtime `views/` or `data/` directory. Destinations, page bodies, articles, photos, categories and settings come from the database. Historical import fixtures remain outside the theme in `tools/data/legacy-theme/`; releases do not import or overwrite content.

Native `.po` and `.mo` translation catalogs live in `languages/`. The browser dictionary is generated from the same reviewed Nepali labels. English and Nepali content retains the existing linked Polylang workflow.

## ACF: where content is defined and read

ACF Pro provides `get_field()`; the theme does not define it. `includes/fields.php` registers the fields and options, while `includes/languages.php` keeps the existing English/Nepali formatting and linked translations.

- `front-page.php`: reads `home_title`, `home_eyebrow` and `home_intro` using `get_field( 'field_name', 'option' )`.
- `single-destination.php`: reads the fields needed for section navigation and directions.
- `template-parts/destination/`: sections call `get_field( 'field_name', get_the_ID() )` (using a local `$destination_id`) and loop through named repeater subfields directly. For example, `hero.php` reads `facts`, `things-to-do.php` reads `stops`, and `eat-and-stay.php` reads `dining_stays`.
- `includes/site-data.php`: builds the shared JSON data used by interactive search, filters, sliders and cards. Destination page copy no longer comes through this adapter.
- `includes/content.php`: supplies the existing public destination REST endpoints, including guide fields and image credits.

There are no `gj_value()`, `gj_option()`, `gj_template_html()` or card-rendering wrapper functions. Shared card markup is loaded directly with `get_template_part()`. Native post content, titles, excerpts and attachments use WordPress functions. ACF Pro remains a required dependency.

For a future Flutter app, the existing API routes are `/wp-json/ghumnajaun/v1/destinations`, `/destinations/{id}`, `/search` and `/filters` under the same namespace. The app supplies its own UI; PHP templates are website-only. App API behavior still needs end-to-end validation. Keep app-critical content registration and endpoints in a plugin when developing the app so they survive a theme change.

## Destination section headings and activity photos

Edit a destination and open **Destination guide**. Fields are grouped in native ACF accordions. Overview and hero opens by default; other sections start collapsed and open one at a time. Each section heading sits immediately above its related content fields, in the same order as the frontend: About, Things to do, History, Video, Photos, Visit planning, Getting there, Food and accommodation, Day plan and Related destinations. Each heading uses a single-line English/Nepali field pair. Headings never use the page title. Empty fields show standard labels such as “About this destination” and “Things to do”; the “On this page” navigation keeps its short, fixed translated labels independently of the editable headings. The existing Video heading field controls the vlog title.

The History WYSIWYG field renders its complete sanitized content, including paragraphs, headings, lists and links. It is never reduced to the first paragraph.

Above 700px, the Things to do photo panel sticks below the header and section navigation. Its photo and caption follow the activity being read while scrolling in either direction. At mobile widths it uses the original static image in the stacked layout. Activity photos come from the existing Things to do repeater; no additional image fields are required.

Destination introduction text fills the content container, with the directions button below it. About and History copy also fill the container. Text-only sections and meal cards fill the available width. Plan your visit retains two columns of cards on desktop, and the day plan sits beside Nearby stops. These paired layouts stack on mobile; image and map layouts keep their visual columns.

## FAQs for individual destinations

In **Destinations → Edit → Destination guide**, open the **Frequently asked questions** accordion. The **FAQ section heading** sits directly above **Destination FAQs**. Add a question and formatted answer for each row. The existing English/Nepali field pairs and Polylang synchronization apply to these fields too. The heading never uses the page title.

Complete FAQ rows appear as native expandable questions after the day plan, with a short **FAQs** navigation link. Destinations without complete questions and answers show neither the section nor its navigation link. The separate site-wide FAQ page is unchanged. The public destination API includes the new ACF fields for future app use.

## Quick Visitor Information

Edit **Destination guide → Quick Visitor Information** to change the heading, two-column table rows and note. Labels and values use single-line inputs, with units in the same value field. The section appears directly after the introduction and directions button and is hidden when no complete rows are saved. English and Nepali values use the existing linked translation workflow.

## Best time and visitor tips

**Destination guide → Important Notice / Caution** provides an optional heading and full editor in English/Nepali. Enter content to display an amber notice with a caution icon above About this destination. Empty notices stay hidden. The notice uses contrasting colors in both light and dark themes and fills the available width on mobile.

Every destination has **Best Time to Visit** and **Visitor Information and Travel Tips** accordions under **Destination guide**. Each contains an optional single-line heading and a content editor, with English/Nepali field pairs. Enter content to show a full-width H2 section after Things to do, in that order. Empty sections and their navigation links stay hidden. Headings use the entered text or their standard label, without adding the page title. Existing destination content is not changed.

## Nearby stop images and descriptions

In **Destination guide → Day plan and nearby stops → Nearby stops**, each row has a Name, Photo, Description and Map or guide URL. Photo and description are optional: linked published destinations supply their featured image and a short excerpt when the overrides are empty. External map links use only the image and description you enter. Descriptions have English/Nepali field pairs; photos use a shared attachment. Nearby rows use a landscape thumbnail, destination name, short description and a separate Explore destination link. The day plan remains on the left and nearby stops on the right on desktop.

## Styles and assets

Edit `assets/styles.css` for the main design, `assets/wordpress.css` for WordPress integration, `assets/nepali.css` for Nepali typography and `assets/fonts.css` for local font declarations. Preserve cascade order unless you intend to change which rule wins.

Run from the repository root after editing stylesheet or translation sources:

```sh
node tools/build-design-runtime.cjs
```

This rebuilds `assets/site.css`, the gettext catalogs and the browser translation dictionary. It does not generate PHP templates or overwrite `assets/theme.js`. The repository's `design/` folder is a historical prototype, not a runtime dependency or the source of theme templates.

## Editing rules

Keep short labels in single-line fields and long descriptions in multiline fields. Store values with their units, such as `45°` or `125 ml`. Both logo controls reference the same light-mode attachment; the dark-mode logo remains a separate existing option. Classic editing, guarded shared slugs and linked translations are configured in theme code. No additional WordPress plugins are introduced.

## Checks

Use the existing PHP formatter with the repository configuration, check PHP syntax and run `git diff --check`. The formatting configuration follows WordPress presentation conventions but is not a full WordPress Coding Standards certification.

Before publishing, check desktop and mobile pages in both languages, including search, filters, origin changes, photo dialogs, theme switching, map/video consent, article categories and contact validation. Never send a real contact message as an automated test.


## Analytics business events

Site Kit owns the GA4 tag (`G-6L88WJ5X6E`). The theme loads `assets/analytics.js` only for signed-out visitors, matching Site Kit's logged-in exclusion. It never creates a replacement tag or changes consent settings.

- `get_directions`: one event per click on either `[data-trip-directions]` link. Parameters: `destination_name` (canonical shared name), `button_location` (`guide_header` or `mobile_bar`), and `page_language`.
- `contact_submit`: one event after an HTTP-success response containing `success: true` from the contact endpoint. Topic is captured before resetting the form and mapped to an allowlisted category. Names, email addresses, message text and map URLs are not event parameters.

Both names are marked as GA4 key events, once per event, without an invented monetary value. Do not create a second GA4 event rule based on these same events. `form_submit` remains an engagement signal, not a successful enquiry. The form reads its endpoint with `getAttribute('action')` because its hidden WordPress `action` input shadows `form.action`.

Verification scripts and evidence are in `analytics-tracking/` at the repository root. The browser fixture serves copies of public page HTML with simulated contact responses; it sends no email. Fixture-only events use `debug_mode` and `analytics_test`. Production events do not set those flags. Final inbox delivery was not tested.


## Contact sender identity

Contact mail uses `Ghumna Jaun <noreply@ghumnajaun.com>` as the From address and the existing monitored `hello@ghumnajaun.com` mailbox as the SMTP envelope sender. The visitor's validated address is used only for Reply-To. This is scoped to the contact send operation; the PHPMailer hook and prior envelope sender are restored afterward, including delivery failures. Existing host MailChannels routing and DKIM signing remain in use. No SMTP secrets are stored in the theme. If the domain or mailbox changes, update the sender constant in `includes/contact.php` and verify authentication and delivery before publishing.


## Most visited destinations

The homepage shows up to six guides ranked by the English guides’ all-time Jetpack views, directly after the hero and before Browse by city. If no totals are available, it shows the existing ACF featured selection. Cards and guide badges use the linked English guide’s Jetpack total on both languages, matching the English post in Jetpack admin without adding Nepali views. Zero counts stay hidden and labels remain translated.

The server reads the same lifetime `views` field as Jetpack admin through Jetpack’s existing authenticated blog connection, with an eight-second timeout and a five-minute cache per English guide. The current guide can refresh immediately; other guides refresh in background batches of five so archive pages do not wait for multiple remote requests. Only published, unprotected destination totals are public. Errors retain the last verified lifetime snapshot and retry after one minute; the legacy CSV export and custom totals are never substituted or added. Jetpack’s own processing can introduce a delay. Cached HTML badges refresh through the uncached totals endpoint on load and when the tab becomes visible again. The endpoint explicitly opts out of LiteSpeed caching. On the homepage, every successful totals refresh also reselects and orders the top six eligible destinations, including guides outside the cached selection, and updates the heading. Positive totals sort descending with canonical English names breaking ties; if no views are available, the existing featured selection returns. Open homepages check every minute while visible and when returning to the tab; Jetpack totals retain their five-minute cache. Unchanged card sets keep their existing nodes and photos.

The independent theme visit recorder is retired. Existing custom count options are preserved but no longer read or incremented. Its legacy script is inert, and old cached POSTs return 204 without recording a view. Reading totals never increments Jetpack views, loads tracking scripts or changes analytics consent or Jetpack tracking settings.

**Destination guide → Things to do** provides an optional heading, introduction and activity title/description rows, with English/Nepali field pairs. It appears immediately before History. The introduction and descriptions use the classic rich-text editor; use **Add Media** to insert images anywhere within the copy, with no separate image field. Existing plain-text content and field keys are preserved. Empty sections and navigation links are hidden. The existing photographed Places to Visit list is preserved.

Destination cards place the view badge at the top right of the photo. Guide-page counts remain below the title.


## Preserve existing changes when publishing

Read the repository AGENTS.md before future work. Start from current origin/main and reconcile the complete working theme, including untracked source. This workspace may retain an older branch while its files contain newer work; never rebuild a release from that older snapshot or discard unrelated edits.

Commit reviewed release changes, then run `bash tools/publish-theme.sh`. The publisher fetches main, rejects stale/diverged checkouts and uncommitted/staged/untracked release source, runs the release checks, and pushes without force. It never stages files, creates commits, resets the worktree or imports database content. The legacy update-fix script delegates to this same guarded entry point.

GitHub checks template completeness, destination field/section rendering, card badge placement, counter behavior and WordPress defaults. Builds must reproduce committed theme assets. Main is checked both before building and immediately before publishing, so an older queued/manual run cannot replace a newer source release.

FAQPage schema must use the same complete questions and answers visitors can read on that page, including user-expandable answers. Empty or hidden FAQ sections must never produce FAQPage data. Destination FAQPage JSON-LD is emitted beside the visible FAQ section from the same filtered, language-specific rows. Empty or incomplete rows, previews and protected/unpublished pages produce no FAQ schema. External SEO plugins retain control of structured data.


FAQ schema is generated at render time, not stored separately. Classic ACF saves synchronize the linked bilingual fields before invalidating both guides’ object/page caches. Destination REST saves synchronize only the FAQ bundle when FAQ fields are supplied, preserving unrelated guide fields. Both language pages are purged through LiteSpeed’s post-specific hook after final saves, including additions, edits, row removals and clearing the final FAQ. No manual schema rebuild or whole-site purge is needed.


## Destination hero slides

Under Destination → Overview and hero, **Hero banner slides** pairs each Media Library image with a short English/Nepali caption. Drag rows to choose the rotation order. The active caption follows the photo, with the existing six-second autoplay, dots and reduced-motion behavior. Empty captions stay hidden. New slides take priority; an empty or invalid repeater keeps the existing single hero image, then the gallery, then the featured image. Saved media selections and captions are never seeded or overwritten by theme updates. The first selected slide is also the responsive high-priority preload; subsequent images stay lazy.

## Facebook Page sharing

The integration is disabled until configured. In WordPress **Site settings**, enter
the numeric Facebook Page ID and select a Graph API version supported by the Meta app. Store the
Page access token on the server in `wp-config.php` (before WordPress loads), or
provide the constant from the hosting secret configuration:

```php
define( 'GJ_FACEBOOK_PAGE_TOKEN', 'REPLACE_ON_THE_SERVER_ONLY' );
```

Never commit the real token or paste it into a public form. Meta must grant the
Page access token the required Page permissions (`pages_manage_posts`,
`pages_read_engagement`, and `pages_show_list`) and the submitting account must
have Page content creation access. See
https://developers.facebook.com/docs/graph-api/reference/page/feed/.

No publication, update, republish, scheduled publication, or old sharing Cron
event sends a Facebook post. After reviewing and saving a public English
destination or blog article, an administrator can click **Publish on Facebook**
in the Facebook Page sharing editor box. The action uses a separate nonce-backed
POST form; it never submits unsaved changes in the post editor. Drafts, protected
posts and Nepali posts are ineligible. A persistent claim prevents concurrent or
ambiguous retries; check the Facebook Page if an attempt has an unconfirmed
result. Explicit Graph rejections allow a manual retry after fixing configuration.
Facebook uses the URL's Open Graph data for the link preview; its own crawler and
cache determine the displayed image.

Public destination guides and blog articles also have four icon-only visitor
share controls (Facebook, WhatsApp, X and copy link), using the current
language's permalink. These do not publish to the website's Facebook Page.

## Destination feedback

Every public destination guide has a **Suggest an update** disclosure in its
current language. Suggestions (including optional name/email) are saved in the
private **Contact submissions** inbox with the source destination ID, title,
URL, language and review status. Administrators can mark them reviewed or
resolved. The existing contact mail recipient and short rate limit are reused,
and a failed email does not discard the saved suggestion. No published guide
content is changed automatically.
