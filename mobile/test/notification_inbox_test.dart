import 'dart:async';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:ghumnajaun/core/preferences.dart';
import 'package:ghumnajaun/models/app_notification.dart';
import 'package:ghumnajaun/services/destination_api.dart';
import 'package:ghumnajaun/services/notification_inbox.dart';
import 'package:shared_preferences/shared_preferences.dart';

Map<String, dynamic> row(int source, String lang, {int? id}) => {
  'notification_id': source,
  'id': id ?? source,
  'kind': 'destination',
  'lang': lang,
  'title': 'Travel update $source',
  'published_at': 1798765200,
};

class _TestApi extends DestinationApi {
  final requests = <String, Completer<List<AppNotification>>>{};
  @override
  Future<List<AppNotification>> notifications(String language) {
    final request = Completer<List<AppNotification>>();
    requests[language] = request;
    return request.future;
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test(
    'public feed parses only valid typed rows and deduplicates by source',
    () async {
      final dio = Dio(BaseOptions(baseUrl: 'https://ghumnajaun.com/wp-json/'));
      dio.interceptors.add(
        InterceptorsWrapper(
          onRequest: (options, handler) {
            expect(options.method, 'GET');
            expect(options.path, 'ghumnajaun/v1/notifications');
            expect(options.queryParameters, {'lang': 'ne'});
            handler.resolve(
              Response(
                requestOptions: options,
                data: [
                  row(1, 'ne', id: 11),
                  row(1, 'ne', id: 12),
                  row(2, 'en'),
                  {...row(3, 'ne'), 'kind': 'link'},
                  {...row(4, 'ne'), 'title': ''},
                ],
              ),
            );
          },
        ),
      );
      final items = await DestinationApi(client: dio).notifications('ne');
      expect(items.length, 1);
      expect(items.first.notificationId, 1);
      expect(items.first.id, 11);
    },
  );

  test(
    'inbox persists read and cached history, language switch is race-safe',
    () async {
      SharedPreferences.setMockInitialValues({});
      final shared = await SharedPreferences.getInstance();
      final prefs = AppPreferences(shared);
      final api = _TestApi();
      final inbox = NotificationInbox(prefs, api);
      final first = inbox.refresh();
      await Future<void>.delayed(Duration.zero);
      api.requests['en']!.complete([
        AppNotification.fromJson(row(1, 'en')),
        AppNotification.fromJson(row(2, 'en')),
      ]);
      await first;
      expect(inbox.unreadCount, 2);
      await inbox.markRead(1);
      expect(inbox.unreadCount, 1);
      final stale = inbox.refresh();
      await Future<void>.delayed(Duration.zero);
      await prefs.setLanguage('ne');
      await Future<void>.delayed(Duration.zero);
      final current = inbox.refresh();
      api.requests['ne']!.complete([
        AppNotification.fromJson(row(1, 'ne', id: 11)),
      ]);
      await current;
      api.requests['en']!.complete([AppNotification.fromJson(row(3, 'en'))]);
      await stale;
      expect(inbox.items.single.id, 11);
      expect(inbox.unreadCount, 0);
      final offline = inbox.refresh();
      await Future<void>.delayed(Duration.zero);
      api.requests['ne']!.completeError(StateError('offline'));
      await offline;
      expect(inbox.failed, true);
      expect(inbox.items.single.id, 11);
      inbox.dispose();
      final restored = NotificationInbox(AppPreferences(shared), _TestApi());
      expect(restored.items.single.id, 11);
      expect(restored.unreadCount, 0);
      restored.dispose();
      prefs.dispose();
    },
  );
}
