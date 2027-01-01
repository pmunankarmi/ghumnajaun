# Ghumna Jaun mobile — local development

Flutter/Dart app in a separate project folder. The existing WordPress theme,
database and translations have **not** been modified. Android analytics uses the existing website GA4 property with a separate Android stream.

## What is implemented in source

- Branded home screen with the latest published destination guides and existing
  website imagery. No fabricated destination records or popularity rankings.
- Explore: debounced server search, city/place type/outing filters and paging.
- Explore and Saved: responsive two-column destination cards, list-view switch,
  loaded-result counts, filter reset, and direct discovery from an empty saved list.
- Fixed forest-green bottom navigation with Home, Explore, Map, Saved and More
  in English and Nepali, with a rounded inset bar and circular selected tab.
  The Map tab is a searchable destination directory with
  Google Maps pin/address/name links, not yet an embedded street map. More
  provides language settings, native guide access, external website articles,
  help and policy links, and a copyable website link.
- English/Nepali UI selection persisted locally; requests specify the language.
- Light, Dark and System appearance preferences persist locally. A quick
  moon/sun toggle is available in the main header; More > Appearance offers
  all three options. The same semantic palette applies throughout the app.
- The main home hero and cards use the website's six highest positive
  Jetpack lifetime totals when available. English titles resolve against a
  lightweight canonical directory, and Nepali guides use linked translation
  IDs. Counts refresh on Home, while visible, independently of the latest
  guide listing. If rankings are unavailable initially, the app retains
  its recent-guide layout without labeling it as popular; the WordPress
  featured-options fallback is not exposed by the current public REST API.
- Photographer names no longer appear on cards or the main guide. The photo
  viewer retains an explicit Photo credits panel with the author, licence and
  source where available. No attribution data is removed from WordPress.
- Guide screen: read-only native destination information, visitor facts, notice,
  places to visit, activities, best time, travel tips, history, gallery, transport,
  dining, nearby stops, FAQs and link to the complete website guide. Empty
  sections stay hidden and saved headings override default headings.
- Guide navigation: a fixed directions/map and Sections action bar, a section
  picker generated from the actually rendered sections, and full-screen,
  zoomable photos with previous/next and swipe gallery browsing. Public media
  credits are displayed when exposed by WordPress; otherwise the production
  viewer links to the site's photo credits. The local fixtures preserve the
  original photo-manifest attribution.
- Getting there includes bus, car and motorcycle in the website's saved order,
  custom transport headings, bus references, transport-specific tips and
  destination-based Google Maps searches for petrol pumps and EV charging.
- Directions open Google Maps using existing coordinates or address.
- Favourites saved on the device, keyed by the English translation ID when present.
  Saved text is available without refreshing the guide; photos may require internet.
  Saved cards retain their original language until opened/refreshed.
- Loading, empty and connection-failure states.
- Test sources for API contract, data parsing and local preferences.

This is a first increment, not a release-ready app. Full website rendering parity
  (e.g. hero slides, complete media attribution when not exposed by WordPress, linked stops,
  sources, video and related guides), shared Jetpack badges on every catalog
  and guide screen (Home ranking is implemented), native map,
GPS/nearby discovery, complete offline image downloads, accessibility/device QA and
app icons are next milestones. Android usage analytics is optional (More > Preferences); when enabled it records screen activity, public destination/article views, searches without search text, and save actions. No visit counter POSTs are sent. Local/web previews do not send app analytics.
The web guide is always linked when its URL exists. No authentication, notifications,
ads or booking features have been introduced.

## Local-first workflow (recommended)

The offline Flutter preview uses a separate entry point, `lib/main_local.dart`,
with a read-only simulated REST API driven by bundled fixtures. It contains
three bilingual destination pairs (Karya Binayak, Bungamati and Khokana) and
existing project photos with preserved credits. The sample descriptions are
explicitly labeled as local test content; they are not current visitor advice
and are never imported into WordPress. Preview language and saved places have
their own separate preference keys. The regular entry point reads the live
WordPress API and does not silently substitute sample destinations if a
connection fails.

Once Flutter is installed, use Chrome to test the actual Flutter UI locally
before setting up Android or iOS simulators:

```sh
cd mobile
./scripts/run-local.sh
```

This launch creates missing runners, installs Dart dependencies, runs analysis
and tests, then launches the preview. No requests are sent to the WordPress
website or Jetpack by the preview API. Fixture images work without internet.
Photo credit links, if clicked, open external attribution sources.

Use `python3 scripts/verify_local_fixtures.py` for a no-Flutter integrity check.
It verifies translation pairs, fixture IDs, references and the existing asset
hashes. Full Flutter verification still requires the SDK.

## Native Android/iOS development on macOS

Install the Flutter stable SDK, Android Studio/Android SDK for Android testing,
and Xcode/CocoaPods as needed for iOS. Use Flutter's official installation
instructions: https://docs.flutter.dev/get-started/install

From this repository:

```sh
flutter doctor
cd mobile
./scripts/bootstrap.sh
flutter devices
flutter run --target lib/main_local.dart
```

The bootstrap script creates missing Android/iOS/web runners in a temporary folder
and copies only missing runner folders. It sets the app name and the Android
Internet permission, then resolves packages, runs the analyzer and tests.
It never overwrites the existing Dart source or existing native runners.
Provisional application/bundle identifier: `com.ghumnajaun.app`. Review it before
store registration. Commit generated native runner files and `pubspec.lock` after
successful setup. No Google Maps API key is needed for external directions.

To run the real read-only WordPress API on an Android/iOS device:

```sh
flutter run --target lib/main.dart
```

To target an approved staging site:

```sh
flutter run --dart-define=GJ_SITE_URL=https://staging.example.com
```

Provide a site origin. Default:
`https://ghumnajaun.com`.

## Backend contract

The API is defined by `wordpress/ghumnajaun/includes/content.php` in the current
theme. The app consumes only GET endpoints:

| Endpoint | Purpose |
| --- | --- |
| `/wp-json/ghumnajaun/v1/destinations` | Published destination list |
| `/wp-json/ghumnajaun/v1/destinations/{id}` | Destination record |
| `/wp-json/ghumnajaun/v1/filters` | City, place type, outing filters |
| `/wp-json/ghumnajaun/v1/destination-views` | Existing public, read-only Jetpack lifetime view totals |
| `/wp-json/wp/v2/media/{id}` | Resolve public gallery and stop attachment IDs |

List request: `lang=en\|ne`, `page`, `per_page`, optional `q`, `city`,
`type`, `category`. Pagination uses `X-WP-TotalPages`. Response records contain
`id`, `slug`, `title`, `summary`, `content`, `url`, `language`,
`translations`, `image`, `guide`. ACF repeater empty values may be false.

## Open the already compiled preview

A standalone build of the Flutter app is available in `build/web/`. Version
0.5.0 uses the live, read-only website API in the phone-width browser frame.
Double-click `Preview Ghumna Jaun.command` in Finder, or run:

```sh
cd ~/Documents/ChatGPT/Ghumnajaun/mobile
./"Preview Ghumna Jaun.command"
```

It serves the compiled preview only on `127.0.0.1:8765` and opens the
browser. Keep Terminal open while using the app; Ctrl+C stops the server.
For subsequent development:

```sh
# Live data in the local mobile-width preview:
flutter run -d chrome --target lib/main.dart --dart-define=GJ_PREVIEW_FRAME=true

# Rebuild the standalone live preview (refresh the existing browser page):
flutter build web --target lib/main.dart --dart-define=GJ_PREVIEW_FRAME=true --no-web-resources-cdn

# Offline, separately labeled sample-data mode:
flutter run -d chrome --target lib/main_local.dart
```

The live browser backend requires internet access and WordPress REST CORS
support. Website photos whose servers do not expose image CORS headers fall
back to Flutter's browser HTML image rendering; guides without featured images
show the existing landscape placeholder. Live and sample favourites remain
separate.

## Current verification status

Flutter 3.50.1 / Dart 3.14.0 is installed. Android, iOS and web runners
are generated; the user downloaded all dependencies. Dart analysis found no
errors or warnings in the initial app source. The current Flutter SDK reports
informational deprecations for the older Material API, which is retained to
support the app's original minimum Flutter version and renderer dependency.

The first web build exposed an upstream flutter_html/html selector incompatibility.
A narrowly scoped, documented MIT-licensed local renderer patch (see
`vendor/flutter_html/PATCH.md`) preserves rich guide content with the current
HTML parser. The local web release build then succeeded with bundled CanvasKit
resources and was copied into `build/web/`. No live WordPress request is made by
the local preview. The fixture integrity check and all seven isolated pure-Dart model, API contract and local interceptor tests passed (using the same fixture bytes and source logic with a file loader instead of Flutter asset binding).

Version 0.3.0: the local web build succeeded again. All 12 Flutter tests passed,
including the new five-tab navigation and language-switch widget test at a
320-pixel viewport. The compiled preview was opened in Chrome and the Home,
Map and More layouts were visually checked. The preview server now starts in
this local environment; the regular macOS Terminal launcher remains available.
Native device builds, native map/GPS integration, release art/signing and live
API verification are pending.

Version 0.4.0: the local preview build was rebuilt and all 16 Flutter tests
passed. The new tests cover catalog grid/list, search and filter reset,
favourite persistence, narrow-screen keyboard layout, actual section
navigation, transport ordering, media metadata and gallery navigation.
Chrome visual checks confirmed the Explore grid, destination guide, section
picker, gallery thumbnail strip and full-screen viewer. Live WordPress media
attribution depends on the attachment REST response; the preview uses the
verified original asset manifest. Start the preview via the Terminal launcher
above, because the development session's temporary HTTP server ends with the
session.

Version 0.5.0 connects the local preview to the existing public GET API,
without deploying or editing the WordPress theme. The live endpoints returned
60 published destinations per language, and language-specific term filters,
search and individual guide requests succeeded. Flutter now accepts both
arrays and sparse numeric-keyed objects returned by WordPress taxonomy
queries, including Nepali terms. The offline entry point remains available
for fixture-only testing.

Version 0.6.2 adds the website’s exact dark-mode logo (bundled as a high-resolution transparent PNG), persisted light/dark/system appearance, the rounded green
navigation, 12-pixel space between search and filters, taller buttons,
equal-height interest tiles with relevant icons, and the shared grid/list
pill selector. Home now presents the six most viewed live destinations;
the existing website view endpoint is read without incrementing any counter.

Version 0.7.0 introduces native Travel Articles in More and the three latest
articles on Home. The app reads the public WordPress `wp/v2/posts` API using
the selected Polylang language, descending publication date, search and
pagination; full content is fetched only when an article is opened. The
reader supports responsive images, photo viewing, and links to the website.
The offline sample app does not invent blog content.

The v0.7.0 live web build succeeded; all 24 Flutter tests passed, including blog
API and dark-mode narrow-screen list/search/pagination/reader tests. Static
analysis reported only Flutter SDK deprecation notices (no errors/warnings).

### 0.7.1 Android test update

The live website returns HTTP 403 to the default Dart HTTP user-agent for
REST and uploaded images. Native requests now identify themselves as Ghumna
Jaun with an honest application user-agent (web browsers retain their own).
Public media IDs recover omitted thumbnail URLs. Legacy HTTP URLs on the
Ghumna Jaun domain are upgraded to HTTPS; no certificate validation or
cleartext protections are disabled. The launch icon uses the website logo
mark in brand colors, including the Android adaptive launcher icon.
Destination and other pushed pages use horizontal Cupertino transitions,
and tab navigation slides horizontally without discarding tab state. The
green navigation surface fills the available width and bottom safe area.

### 0.7.2 More navigation
More now slides up from the bottom over the previous tab, and slides down
when dismissed with Back or another navigation destination. The green
navigation bar stays stationary and the underlying scroll/search state is
retained. Horizontal transitions remain for destination detail pages.

## Automatic Android test builds (GitHub Actions)

Changes under `mobile/` pushed to the `codex/mobile-app` branch automatically
run the Flutter checks and build an Android test APK using Flutter 3.50.1.
No manual local APK build/upload is required. The separate WordPress theme
release workflow and its update channel are unchanged.

1. Open the repository's [Actions runs](https://github.com/pmunankarmi/ghumnajaun/actions/workflows/android-test.yml).
2. Select the newest successful **Build Ghumna Jaun Android test APK** run.
3. Download the **Ghumnajaun-Android-test** artifact, extract the ZIP, and
   open `Ghumnajaun-test.apk` on the phone. Android asks you to approve installation.
4. The APK has the existing application ID and verified test signing certificate.
   The CI build number is `10000 + github.run_number`; subsequent local test
   builds must use an equal or higher `--build-number` if installed over a CI build.
   CI build numbers are not production Play Store version numbers.

The GitHub Actions secret `GJ_ANDROID_TEST_KEYSTORE_BASE64` contains only the
existing Android **testing** keystore, not a production upload/signing key.
The workflow uses it only after compilation and verifies the APK certificate
fingerprint against the original installed version. Keep
`android/ghumnajaun-test.keystore` locally and backed up securely; it is ignored
by Git. Never commit or share that file, or put a production key into the
test workflow.

If the owner chooses public APK distribution, the repository variable
`GJ_PUBLISH_ANDROID_TEST=true` additionally publishes a separate rolling
Android prerelease and direct APK URL, without marking it as the latest
WordPress theme release. If unset, the APK is only distributed as a
GitHub Actions artifact (sign-in and ZIP extraction are required; artifacts
expire after 30 days). Neither method silently installs updates on Android.

The automated store upload and production signing flow are intentionally
not configured until Google Play Console internal testing is ready.

### 0.8.0 Android test update
- Increased card padding, heading size, image-to-heading and heading-to-copy
  spacing; improved line height, section margins, article cards and More groups.
- Interactive OpenStreetMap map with actual published coordinates, search,
  directions, optional foreground Nearby sorting and local distance calculation.
  Places without coordinates remain in the list with a maps search fallback.
- Native sharing of canonical guide/article links; explicit guide downloads
  store the latest guide snapshot and available first-party photos locally.
  Downloaded photo storage is capped at 250 MiB; text remains available if
  photos fail. Offline maps and automatic bulk downloads are not supported.
- Blog details include published FAQ rows, tags, and related destination links
  when the website article actually links to a matching guide.
- Production signing no longer defaults to the debug key. See
  [Play Store preparation](docs/PLAY_STORE_CHECKLIST.md) for release steps.

### 0.8.1
- Shared 8 / 12 / 16 / 28-pixel spacing rhythm for content and sections.
  Fix the Quick Visitor Information card/note gap and other guide blocks,
  gallery controls, FAQs, article lists, result rows, More groups and photo
  credits. Optional content does not introduce empty trailing gaps.
  Verify at narrow widths in light and dark modes.

### 0.8.2
- Simplify Home and blog listing article cards: retain the thumbnail, title,
  category and date; omit summary excerpts. Full article reading is unchanged.
- Use matching rounded-outline Home, Explore, Map, Saved and two-line More
  navigation icons, retaining the full-width green navigation bar.
- Reduce photo favourite circles to 32dp and hearts to 18dp while retaining
  48dp touch targets on destination cards.

### 0.8.3
- Swipe right across the bottom navigation to advance one tab, or left to
  go back one tab. The gesture is limited to the bar, so map pans and
  horizontal content carousels keep their existing gestures.
- More has a visible app-bar back button that closes the slide-up panel
  and returns to the previous tab, retaining its search and scroll state.

### 0.8.4
- Match the photo save circle and view pill at 28dp, with a 16dp heart,
  matching vertical alignment and an unchanged 48dp minimum touch target.
  Badge heights grow together for larger text sizes.
- Explore uses one lazy scrolling list with a compact pinned search and
  filter button. The title, filters and result count scroll away, with
  filter and view choices still available from the sticky row.

### 0.8.5
- Swipe horizontally across the bottom menu or Home, Explore, Saved and
  More page content to switch tabs (right advances, left returns).
- On Map, swipe the destination list or bottom menu; leave the interactive
  map canvas free for panning and zooming. Vertical lists and horizontal
  content carousels retain their own scrolling gestures.
- Destination and blog detail pages expose Facebook, WhatsApp, Copy link
  and the native share sheet using the published website URL.

### 0.8.6
- Keep the Map search field and its Android keyboard connection alive when
  the viewport resizes on keyboard opening. Search still filters the live
  map and results, and retains its query when the keyboard closes.

### 0.9.0
- Firebase Cloud Messaging Android client integration, opt-in permission and
  language-specific topics; content notifications open the relevant guide or blog.
- Protected CI Firebase configuration, automatic test APK signing unchanged.
- Standalone WordPress publishing integration deployed and Firebase validation
  successful; real Android test notification received and tap navigation confirmed. See
  [push notification setup](docs/PUSH_NOTIFICATIONS.md).


### 0.9.1
- Full-width, naturally sized, rounded inline photos on destination and blog
  pages, independent of desktop WordPress photo widths and floats.
- Icon-only social sharing with consistent circular buttons and accessible
  tooltips.
- Server notifications enabled: only first English publication triggers a
  notification to opted-in users, in either app language. No separate alert
  for the Nepali publication.

### 0.9.2
- Reverse the tab-swipe direction to match natural paging: swipe left for
  the next tab (Home → Explore), right for the previous tab (Explore → Home).
  This works on the page body and bottom bar. Map panning, horizontal
  carousels, vertical scrolling and the More slide-up panel keep their
  existing behavior.

### 0.9.3
- Reduce catalog loading and image decoding overhead on Android. Home and Explore
  use compact destination summaries; full guides are fetched on opening, with
  downloaded guides retained for offline reading. Photos decode to screen-size
  buffers; the zoomable viewer keeps full resolution.
- Pause animations in inactive tabs; use a 360ms horizontal transition and a
  380ms More panel animation for a more visible, deliberate swipe.
- Solid circular share controls use the genuine Facebook and WhatsApp glyphs.
  Brand icon source: Font Awesome Free 6.7.2, CC BY 4.0 (see social_icons.dart).
- Quick visit facts use a horizontal swipeable row with aligned card heights.

### 0.9.4
- Home interest and guide visit facts carousels show two full cards and a
  quarter of the next card across phone and tablet widths. Larger accessibility
  text uses wider cards while preserving a partial-card scroll cue.

### 0.9.5
- Map controls, search and map float as one scroll-aware header. The result
  list uses the full viewport when scrolling into the list, and the header
  reappears on the reverse gesture. Map pan/zoom and search focus are retained.

### 0.9.6
- Main header keeps the appearance toggle and replaces the language selector
  with a notification bell and unread count. Language remains in More >
  Preferences.
- Dedicated notification history reads confirmed Facebook publication events
  directly from WordPress (plugin v0.5.0); it also works if Android push
  permission is off, without registering for push. Read state is stored on the
  device and shared between languages. Pull to refresh, mark all read and
  opening the relevant guide/article are supported.
