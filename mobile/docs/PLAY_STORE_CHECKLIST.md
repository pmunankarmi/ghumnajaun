# Android release preparation

The Android test channel is separate from Google Play. Keep the existing testing
certificate for the rolling APK and use a new, private production upload key for
Play App Signing. Do not upload a debug/test APK to production.

## Prepared
- Application ID: `com.ghumnajaun.app`
- Native launcher branding; English/Nepali content; light/dark mode.
- Foreground location is optional; distances are calculated locally.
- No background location, login or payment flow.
- Offline guide downloads use app-specific storage, bounded at 250 MiB for photos.
- Optional Firebase Analytics (off by default; no advertising ID, GPS coordinates,
  or raw searches are sent to Analytics). Verify consent and revocation on a real
  device in GA4 Realtime before launch. Disclose Analytics data collection and
  preferences in the Play Data safety form and public privacy policy.
- App privacy/location explanation in More. The existing website privacy policy
  should be reviewed and updated for the app, including map tile requests and
  network logs, before listing it as the Play privacy URL.
- Release signing uses an ignored `android/key.properties` when provided, and
  does not fall back to the debug certificate.

## Owner / release steps
1. Create or use the verified Play Console account and register the application.
2. Choose the production map tile service and verify its limits/attribution.
   The test app uses OpenStreetMap public raster tiles with visible attribution
   and identifiable client requests; no bulk tile downloads. If needed define
   GJ_MAP_TILE_URL and GJ_MAP_ATTRIBUTION at build time.
3. Create and securely back up the production upload key. Put these values into
   ignored `android/key.properties`: storeFile, storePassword, keyAlias,
   keyPassword. Never commit those values or use the testing key.
4. Build from mobile/ with `flutter build appbundle --release` after signing is
   configured. Select a fresh production version code and verify the signature.
5. Test on real Android devices (slow connection, photos, denied location
   permission, Nearby, offline guide downloads, back gesture, EN/NE, text
   scaling, light/dark mode). Capture actual Play listing screenshots.
6. Review Play Console's current policy questions, testing eligibility, target
   SDK requirements and data safety declaration against the actual release.
   Do not submit declarations until the account owner has verified them.
7. Upload the signed AAB to an internal test track; review the Play pre-launch
   report. Promote to production only after owner approval.

## Listing draft
Name: Ghumna Jaun
Short description: Discover Nepal's travel destinations, maps and local guides.
Full description: Explore places to visit in Nepal, discover popular destinations,
read travel articles and plan your next outing. Search by location and trip type,
view destination photos, check nearby places, share guides and download guides for
offline reading. Available in English and Nepali, with light and dark themes.
