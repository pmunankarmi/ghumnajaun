# Android push notifications — setup and release plan

Firebase Cloud Messaging (FCM) is the transport for the Android app. The existing app continues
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
- Queue notifications only after the WordPress **Publish on Facebook** button
  successfully publishes a public English destination or blog to the configured
  Facebook Page. Website publication (including scheduled content), Nepali
  publications, failed or uncertain Facebook requests, edits, drafts, private
  posts and imports do not send.
- One confirmed English Facebook publication targets both language topics, each with its own
  delivery state and bounded retries. Nepali-interface users receive the
  published Nepali translation if available; otherwise the English content.
  Each opted-in device normally belongs to only one language topic.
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
  publishing plugin. The PHP smoke test can be
  run with `php wordpress/ghumnajaun-push/test-publication.php`.

### Production server status (31 December 2026)

The standalone WordPress plugin v0.2.0 is installed and active on ghumnajaun.com;
`GJ_PUSH_ENABLED` is explicitly **true**. The dedicated service account is
granted the custom role `GhumnaJaunFcmSender` with only
`cloudmessaging.messages.create`.

An RSA private key was generated directly on the hosting server. Only its
public X.509 certificate was registered with Google Cloud. Its fingerprint
was verified before upload; the key and certificate matched before the
server-only credential JSON was assembled. The credential is in a private
directory outside all verified document roots, with directory mode 0700
and file mode 0600. The redundant temporary PEM private key was removed
after verifying the JSON retained an identical key. No private key was
downloaded, copied to GitHub, or embedded in the app.

Google Cloud reports the uploaded certificate expires 31 December 2027.
Rotate it before that date, again generating the private key on the
server; remove the previous Cloud key only after its replacement validates.

Completed checks:
- Plugin source matched the checked-in commit's SHA-256 and passed server PHP lint.
- WordPress config was backed up outside the web root and passed PHP lint.
- Sender obtained a Firebase OAuth access token.
- Firebase HTTP v1 returned 200 for validation-only destination and
  article payloads in both languages. No notifications were delivered.
- WP-Cron spawning works; the public homepage returned HTTP 200.

### Android device test and English-only publication rule

1. The owner installed Android v0.9.0, enabled push notifications and
   confirmed receipt and tap navigation for an explicitly approved English
   test notification linking to Nala Gadhi. Other app/device states remain
   to be checked before Play Store release.
2. Plugin v0.2.0 limits publication triggers to English and delivers to both
   audiences, as requested. Locally tested with 15 mocked WordPress checks.
   Deployed and verified using real WordPress posts: four validation-only
   Firebase requests passed (HTTP 200) and Nepali destination and blog
   payloads were blocked for both audiences. Before enabling, marked all
   158 existing publications and confirmed no queued notification jobs.
   Automatic broadcasts are now enabled; the homepage returned HTTP 200.
   No additional test notifications or old-content alerts were sent.
3. Review the site privacy policy before Play Store production release.
4. Publication states are stored as non-autoloaded options
   `gj_push_publication_<post_id>`, with `_en` and `_ne` delivery state
   suffixes. Errors are recorded without secrets;
   inspect them from trusted server tooling. The activation date prevents
   a backlog send, and edits of already published items do not send. If an
   old draft is republished with a reset publication date and no historical
   marker, WordPress cannot reliably distinguish that from a first publish.
   No notification is retried after an ambiguous network timeout; transient
   explicit HTTP error responses have bounded retries.

No analytics or Gemini feature was configured for this project. iOS and web
push are not enabled.

### Persistent publication outbox (plugin v0.3.0)

The first real English blog published after activation (Lakure Bhanjyang
day trip, ID 1126) was correctly marked queued for both audiences, but
neither one-off WP-Cron event remained scheduled and both delivery states
were still queued. The Nepali post (1134) was correctly skipped. Both
Firebase HTTP v1 validation-only requests returned 200. This isolates the
observed failure to dispatch; the exact reason WordPress lost the events
is not proven.

The plugin now stores each scheduled attempt as a durable non-autoloaded
option `gj_push_publication_<id>_<audience>_job` (attempt and due timestamp).
A dedicated hosting-account cron invokes WP-CLI's
`gj_push_run_due_queue()` every minute; it does not depend on page traffic
or the shared WP-Cron event list. A heartbeat option
`gj_push_worker_heartbeat` records successful queue reads. The old event
hook requires a valid durable job, so older queued records are not sent
automatically. Recover an explicitly approved missed publication only
after checking its existing per-audience states and locks. A terminal
delivery state removes its outbox record; transient explicit FCM errors
retain a bounded delayed retry, and ambiguous failures are not resent.
This was the policy in v0.3.0; the Facebook confirmation policy below supersedes it.

### Facebook-confirmed notification policy (plugin v0.4.0)

The plugin observes the theme's manual Facebook admin action and the final
`_gj_facebook_status=shared` metadata write, requiring a recorded Facebook post
ID. WordPress saves, scheduled publication, and Facebook shares made outside
the WordPress button are not triggers. Both added and updated metadata hooks
are supported; language eligibility and Facebook success are checked again by
the worker. New jobs carry a Facebook source marker; legacy WordPress-only jobs
are retired without sending. Existing delivery results and uncertain locks are
preserved, so previously delivered notifications cannot be duplicated. There
is no retrospective scanning or resending of previously shared content.

No Android update is required. The existing cPanel cron and Firebase topics
remain unchanged. With the sender enabled, the next successful English Facebook
publication durably queues the two language audiences. Plugin v0.4.1 attempts
both sends immediately in the WordPress shutdown hook after the Facebook admin
handler completes. The hosting provider changed the cron schedule to
15-minute intervals; the existing cron worker remains the fallback for
pending/retry jobs, with the same per-audience deduplication and locks.
The live v0.4.0 upgrade passed its source hash and PHP lint, both metadata
hooks and the manual Facebook handler were active, the website returned HTTP
200, and the queue was empty. No live test alert was issued.

### Public notification inbox (plugin v0.5.0, Android v0.9.6)

The GET-only `ghumnajaun/v1/notifications?lang=en|ne` endpoint exposes up to
50 latest confirmed Facebook publication events from the durable event ledger.
Only still-public, non-password-protected English destinations/posts are
eligible; titles and target IDs use published Nepali translations when
available. New event markers store the exact confirmation time. Existing
v0.4 markers have unknown dates and the app labels them “Earlier update.”
The endpoint never enqueues or sends push messages and contains no device
tokens, credentials or audience delivery status. Reading works without push
permission. The app caches public entries and stores canonical IDs read on
the device, with the same read status across languages. New push payloads
include the canonical notification ID so opening an alert marks the inbox item
read. Earlier push events without Facebook confirmation do not appear.
