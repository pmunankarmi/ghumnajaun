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
