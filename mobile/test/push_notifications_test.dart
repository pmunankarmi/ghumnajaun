import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:ghumnajaun/core/preferences.dart';
import 'package:ghumnajaun/services/push_notifications.dart';
import 'package:shared_preferences/shared_preferences.dart';

class FakePush implements PushTransport {
  bool allowed = true;
  bool failDelete = false;
  final calls = <String>[];
  final topics = <String>{};

  @override
  Future<bool> permission({required bool request}) async {
    calls.add('permission:$request');
    return allowed;
  }

  @override
  Future<void> autoInit(bool enabled) async => calls.add('init:$enabled');

  @override
  Future<void> subscribe(String topic) async {
    calls.add('subscribe:$topic');
    topics.add(topic);
  }

  @override
  Future<void> unsubscribe(String topic) async {
    calls.add('unsubscribe:$topic');
    topics.remove(topic);
  }

  @override
  Future<void> deleteToken() async {
    calls.add('delete');
    if (failDelete) throw StateError('offline');
    topics.clear();
  }

  @override
  Stream<String> get tokenRefresh => const Stream.empty();
  @override
  Stream<ContentNotification> get foreground => const Stream.empty();
  @override
  Stream<ContentNotification> get opened => const Stream.empty();
  @override
  Future<ContentNotification?> initial() async => null;
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  late AppPreferences prefs;
  late FakePush transport;
  late PushNotifications push;

  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    prefs = AppPreferences(await SharedPreferences.getInstance());
    transport = FakePush();
    push = PushNotifications(prefs, transport);
  });

  tearDown(() {
    push.dispose();
    prefs.dispose();
  });

  test('validates typed content payloads, never arbitrary URLs', () {
    final message = ContentNotification.parse(
        {'kind': 'article', 'id': '9', 'lang': 'ne', 'notification_id': '7'}, 'New blog');
    expect(message?.id, 9);
    expect(message?.kind, 'article');
    expect(message?.notificationId, 7);
    for (final bad in [
      {'kind': 'link', 'id': '9', 'lang': 'en'},
      {'kind': 'destination', 'id': '-9', 'lang': 'en'},
      {'kind': 'destination', 'id': '9', 'lang': 'fr'},
      {'kind': 'article', 'id': 'https://example.com', 'lang': 'en'},
    ]) {
      expect(ContentNotification.parse(bad, null), isNull);
    }
  });

  test('starts opted out without asking permission or generating a token',
      () async {
    await push.reconcile();
    expect(prefs.notificationsEnabled, false);
    expect(transport.calls, ['init:false']);
  });

  test('permission denial keeps notifications off', () async {
    transport.allowed = false;
    await push.setEnabled(true);
    expect(prefs.notificationsEnabled, false);
    expect(push.denied, true);
    expect(transport.calls, ['permission:true']);
  });

  test('opt in, change language, then opt out', () async {
    await push.setEnabled(true);
    expect(transport.topics, {'gj_updates_en'});
    expect(prefs.notificationsEnabled, true);
    await prefs.setLanguage('ne');
    await push.reconcile();
    expect(transport.topics, {'gj_updates_ne'});
    await push.setEnabled(false);
    expect(transport.topics, isEmpty);
    expect(prefs.notificationsEnabled, false);
    expect(prefs.notificationCleanupPending, false);
    expect(transport.calls, containsAllInOrder(['init:false', 'delete']));
  });

  test('retries cleanup after failed opt out and stays locally disabled',
      () async {
    await push.setEnabled(true);
    transport.failDelete = true;
    await push.setEnabled(false);
    expect(prefs.notificationsEnabled, false);
    expect(prefs.notificationCleanupPending, true);
    expect(push.failed, true);
    transport.failDelete = false;
    await push.reconcile();
    expect(transport.topics, isEmpty);
    expect(prefs.notificationCleanupPending, false);
  });

  test('permission revoked in settings removes subscription on resume',
      () async {
    await push.setEnabled(true);
    transport.allowed = false;
    await push.reconcile();
    expect(prefs.notificationsEnabled, false);
    expect(transport.topics, isEmpty);
    expect(push.denied, true);
  });
}
