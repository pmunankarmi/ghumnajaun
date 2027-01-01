import 'dart:async';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/preferences.dart';

final pushNotificationsProvider = ChangeNotifierProvider<PushNotifications?>(
  (ref) => null,
);

class ContentNotification {
  const ContentNotification(this.kind, this.id, this.language, this.title,
      {this.notificationId});

  final String kind;
  final int id;
  final String language;
  final String title;
  final int? notificationId;

  static ContentNotification? parse(Map<String, dynamic> data, String? title) {
    final kind = data['kind'];
    final id = int.tryParse('${data['id']}');
    final lang = data['lang'];
    if ((kind != 'destination' && kind != 'article') ||
        id == null ||
        id <= 0 ||
        (lang != 'en' && lang != 'ne')) {
      return null;
    }
    final canonical = int.tryParse('${data['notification_id']}');
    return ContentNotification(kind as String, id, lang as String, title ?? '',
        notificationId: canonical != null && canonical > 0 ? canonical : null);
  }
}

abstract interface class PushTransport {
  Future<bool> permission({required bool request});
  Future<void> autoInit(bool enabled);
  Future<void> subscribe(String topic);
  Future<void> unsubscribe(String topic);
  Future<void> deleteToken();
  Stream<String> get tokenRefresh;
  Stream<ContentNotification> get foreground;
  Stream<ContentNotification> get opened;
  Future<ContentNotification?> initial();
}

class FirebasePushTransport implements PushTransport {
  final FirebaseMessaging messaging = FirebaseMessaging.instance;

  static Future<PushTransport?> create() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) return null;
    try {
      await Firebase.initializeApp();
      return FirebasePushTransport();
    } catch (_) {
      // The app must remain functional on builds without Firebase config.
      return null;
    }
  }

  @override
  Future<bool> permission({required bool request}) async {
    final settings = request
        ? await messaging.requestPermission()
        : await messaging.getNotificationSettings();
    return settings.authorizationStatus == AuthorizationStatus.authorized ||
        settings.authorizationStatus == AuthorizationStatus.provisional;
  }

  @override
  Future<void> autoInit(bool enabled) => messaging.setAutoInitEnabled(enabled);
  @override
  Future<void> subscribe(String topic) => messaging.subscribeToTopic(topic);
  @override
  Future<void> unsubscribe(String topic) =>
      messaging.unsubscribeFromTopic(topic);
  @override
  Future<void> deleteToken() => messaging.deleteToken();
  @override
  Stream<String> get tokenRefresh => messaging.onTokenRefresh;

  static ContentNotification? _parse(RemoteMessage m) =>
      ContentNotification.parse(m.data, m.notification?.body ?? m.notification?.title);

  @override
  Stream<ContentNotification> get foreground =>
      FirebaseMessaging.onMessage.map(_parse).where((m) => m != null).cast();
  @override
  Stream<ContentNotification> get opened => FirebaseMessaging.onMessageOpenedApp
      .map(_parse)
      .where((m) => m != null)
      .cast();
  @override
  Future<ContentNotification?> initial() async {
    final message = await messaging.getInitialMessage();
    return message == null ? null : _parse(message);
  }
}

class PushNotifications extends ChangeNotifier {
  PushNotifications(this.prefs, this.transport) : _language = prefs.language {
    prefs.addListener(_preferencesChanged);
    _refresh = transport.tokenRefresh.listen((_) => unawaited(reconcile()));
  }

  final AppPreferences prefs;
  final PushTransport transport;
  late String _language;
  late StreamSubscription<String> _refresh;
  Future<void> _tail = Future.value();
  bool busy = false;
  bool failed = false;
  bool denied = false;
  bool _disposed = false;

  static String topic(String language) =>
      'gj_updates_${language == 'ne' ? 'ne' : 'en'}';

  void _preferencesChanged() {
    if (_language == prefs.language) return;
    _language = prefs.language;
    unawaited(reconcile());
  }

  Future<void> _run(Future<void> Function() work) {
    _tail = _tail.then((_) async {
      if (_disposed) return;
      busy = true;
      failed = false;
      denied = false;
      notifyListeners();
      try {
        await work();
      } catch (_) {
        failed = true;
      } finally {
        busy = false;
        if (!_disposed) notifyListeners();
      }
    });
    return _tail;
  }

  Future<void> _sync() async {
    if (!prefs.notificationsEnabled) {
      await transport.autoInit(false);
      if (prefs.notificationCleanupPending) {
        // Deleting the registration token also removes delivery to this device.
        // Do not create a token merely to unsubscribe an already opted-out user.
        await transport.deleteToken();
        await prefs.setNotificationCleanupPending(false);
      }
      return;
    }
    if (!await transport.permission(request: false)) {
      denied = true;
      await prefs.setNotificationCleanupPending(true);
      await prefs.setNotificationsEnabled(false);
      await _sync();
      return;
    }
    await transport.autoInit(true);
    final language = prefs.language;
    await transport.unsubscribe(topic(language == 'en' ? 'ne' : 'en'));
    await transport.subscribe(topic(language));
  }

  Future<void> reconcile() => _run(_sync);

  Future<void> setEnabled(bool enabled) => _run(() async {
        if (enabled) {
          if (!await transport.permission(request: true)) {
            denied = true;
            return;
          }
          await prefs.setNotificationCleanupPending(false);
          await prefs.setNotificationsEnabled(true);
        } else {
          await prefs.setNotificationCleanupPending(true);
          await prefs.setNotificationsEnabled(false);
        }
        await _sync();
      });

  @override
  void dispose() {
    _disposed = true;
    prefs.removeListener(_preferencesChanged);
    unawaited(_refresh.cancel());
    super.dispose();
  }
}
