import 'package:flutter_test/flutter_test.dart';
import 'package:ghumnajaun/core/preferences.dart';
import 'package:ghumnajaun/models/destination.dart';
import 'package:ghumnajaun/services/app_analytics.dart';
import 'package:shared_preferences/shared_preferences.dart';

class FakeAnalytics implements AnalyticsTransport {
  final configurations = <bool>[];
  final events = <(String, Map<String, Object>)>[];
  bool failEnable = false;

  @override
  Future<void> configure(bool enabled) async {
    configurations.add(enabled);
    if (enabled && failEnable) throw StateError('Unavailable');
  }

  @override
  Future<void> logEvent(String name, Map<String, Object> parameters) async {
    events.add((name, parameters));
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  late AppPreferences prefs;
  late FakeAnalytics transport;
  late AppAnalytics analytics;

  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    prefs = AppPreferences(await SharedPreferences.getInstance());
    transport = FakeAnalytics();
    analytics = AppAnalytics(prefs, transport);
    await analytics.initialize();
  });

  test('starts disabled and never sends usage without consent', () async {
    analytics.showRoute('/');
    analytics.selectTab(1);
    analytics.searchCompleted('explore', 4);
    expect(transport.configurations, [false]);
    expect(transport.events, isEmpty);
    expect(prefs.analyticsEnabled, false);
  });

  test(
    'consent persists, events are bounded, revocation stops sending',
    () async {
      analytics.showRoute('/');
      await analytics.setEnabled(true);
      analytics.selectTab(1);
      analytics.searchCompleted('explore', 3);
      analytics.searchCompleted('invalid', 2);
      final destination = Destination.fromJson({
        'id': 7,
        'title': 'Public destination',
        'language': 'en',
        'translations': {'en': 2, 'ne': 7},
      });
      analytics.destinationViewed(destination);
      analytics.savedChanged(destination, true);
      analytics.directionsTapped(destination);
      analytics.articleViewed(8, 'Public article');
      expect(transport.events.map((event) => event.$1), [
        'screen_view',
        'screen_view',
        'content_search',
        'destination_view',
        'destination_save',
        'get_directions',
        'article_view',
      ]);
      expect(transport.events[2].$2, {
        'search_scope': 'explore',
        'first_page_count': 3,
        'content_language': 'en',
      });
      expect(transport.events[3].$2['content_id'], '2');
      final storage = await SharedPreferences.getInstance();
      expect(AppPreferences(storage).analyticsEnabled, true);
      await analytics.setEnabled(false);
      analytics.searchCompleted('map', 2);
      analytics.articleViewed(9, 'Another article');
      expect(transport.events.length, 7);
      expect(AppPreferences(storage).analyticsEnabled, false);
      expect(transport.configurations, [false, true, false]);
    },
  );

  test('failure rolls back consent and retry can restore it', () async {
    transport.failEnable = true;
    await analytics.setEnabled(true);
    expect(analytics.failed, true);
    expect(analytics.enabled, false);
    expect(prefs.analyticsEnabled, false);
    expect(transport.configurations, [false, true, false]);
    transport.failEnable = false;
    await analytics.retry();
    expect(analytics.failed, false);
    expect(analytics.enabled, true);
  });
}
