# Android push notifications — setup and release plan

Firebase Cloud Messaging (FCM) is the intended transport. This is a setup
checklist, not an enabled notification service. The existing app continues
working normally while Firebase is not configured.

## 1. Register the existing Android app
- In https://console.firebase.google.com/ create a project named Ghumna Jaun.
  Google Analytics is optional for basic messaging.
- Add an Android app with the **existing** package ID:
  `com.ghumnajaun.app`. Do not change the package ID or APK signing key.
- Download the Android client configuration `google-services.json`.
  Keep it in the Android app directory (`mobile/android/app/`) locally
  or configure the CI build to materialize it from a protected variable.
  The file is client configuration; it is not a server service account.
- Do not send or commit a service account private key, OAuth token, a real
  device's FCM token, or production signing credentials to the public
  GitHub repository.

## 2. App integration
- Configure the Flutter Firebase core and messaging plugins for Android,
  leaving the web preview and iOS build unaffected.
- Offer notification opt-in for new destinations and travel articles in
  More > Preferences; ask for Android notification permission only when
  the user enables it.
- Subscribe to language-specific update topics after permission is granted.
  On language change or opt-out, reconcile the previous subscriptions.
- Open the matching guide or article when a notification is tapped.
  Validate the content type and ID; use the real public content API.
- Test foreground, background and cold-start behavior on an Android phone,
  including denied permission, notification disablement and language changes.

## 3. WordPress publishing (server side)
- Use the existing WordPress site as the trusted sender. Enable FCM HTTP v1;
  store a least-privilege sender credential in a protected server location
  outside the public web root. Never put a sender credential in Flutter.
- Queue notifications only for first public publication or a scheduled
  post becoming public, for the destination post type and regular blog posts.
  Do not notify for edits, drafts, private posts, imports or republishing.
- Respect linked English/Nepali versions and user preferences so each device
  receives the appropriate language and no duplicate alerts. Record
  publication and send state, with bounded retries on transient failures.
- Test with a dedicated test topic/device first. Enable real broadcasts
  only after the owner approves test results; do not send old content.

Official setup:
- https://firebase.google.com/docs/flutter/setup
- https://firebase.google.com/docs/cloud-messaging/flutter/get-started
- https://firebase.google.com/docs/cloud-messaging/send/v1-api

## Implemented in 0.9.0

- Registered project `ghumna-jaun`, Android package `com.ghumnajaun.app`.
- The client configuration is ignored by Git. The Android Actions workflow
  reads the owner-approved `GJ_FIREBASE_ANDROID_CONFIG` repository secret,
  validates its project and app IDs, and fails rather than publish an APK
  silently missing Firebase. No server credentials belong in this secret.
- The native app offers opt-in in More > Preferences when Firebase is
  configured. Foreground updates show an in-app banner; Android handles
  background alerts. Payloads route by type and ID, never an arbitrary URL.
- `wordpress/ghumnajaun-push/ghumnajaun-push.php` is the standalone,
  **not deployed or enabled** publishing plugin. The PHP smoke test can be
  run with `php wordpress/ghumnajaun-push/test-publication.php`.

### Remaining: server setup and device testing

1. Install the newly built Android test APK using the same signing identity.
2. Turn on More > Preferences > Push notifications, grant Android permission,
   and verify test delivery/tap behavior in foreground, background, terminated
   state, and after a language change and opt-out.
3. Create a dedicated Google Cloud service account with only permission to
   send FCM messages for this project (for example a narrowly scoped custom
   IAM role with `cloudmessaging.messages.create` if supported). Do not use
   the default broad Firebase Admin service account. Store the private key
   outside the web root with restrictive permissions; never paste it in chat,
   copy it into Flutter, or commit it to GitHub.
4. Install only the plugin PHP file in WordPress. Configure its absolute
   credential path in private server configuration, not tracked source:
   `GJ_FCM_CREDENTIALS_FILE`. Keep `GJ_PUSH_ENABLED` false or undefined.
5. Test server authentication and FCM delivery to a controlled test recipient
   before setting `GJ_PUSH_ENABLED` to boolean true. Review the site privacy
   policy before production. Verify that WordPress Cron is running reliably.
6. Publication states are stored as non-autoloaded options
   `gj_push_publication_<post_id>`. Errors are recorded without secrets;
   inspect them from trusted server tooling. The activation date prevents
   a backlog send, and edits of already published items do not send. If an
   old draft is republished with a reset publication date and no historical
   marker, WordPress cannot reliably distinguish that from a first publish.
   No notification is retried after an ambiguous network timeout; transient
   explicit HTTP error responses have bounded retries.

No analytics or Gemini feature was configured for this project. iOS and web
push are not enabled.
