import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/preferences.dart';
import '../models/destination.dart';

final appAnalyticsProvider = ChangeNotifierProvider<AppAnalytics?>(
  (ref) => null,
);

abstract interface class AnalyticsTransport {
  Future<void> configure(bool enabled);
  Future<void> logEvent(String name, Map<String, Object> parameters);
}

class AndroidAnalyticsTransport implements AnalyticsTransport {
  static const _channel = MethodChannel('com.ghumnajaun.app/analytics');

  @override
  Future<void> configure(bool enabled) =>
      _channel.invokeMethod<void>('configure', enabled);

  @override
  Future<void> logEvent(String name, Map<String, Object> parameters) => _channel
      .invokeMethod<void>('logEvent', {'name': name, 'parameters': parameters});
}

/// Analytics is deliberately separate from push notification permission.
class AppAnalytics extends ChangeNotifier {
  AppAnalytics(this.prefs, this.transport);

  final AppPreferences prefs;
  final AnalyticsTransport transport;
  late final NavigatorObserver observer = _AnalyticsObserver(this);
  static const _tabs = ['home', 'explore', 'map', 'saved', 'more'];
  String _tab = 'home';
  String? _screen;
  bool _enabled = false;
  bool get enabled => _enabled;
  bool busy = false;
  bool failed = false;
  bool _retryValue = false;

  static Future<AppAnalytics?> create(AppPreferences prefs) async {
    final service = AppAnalytics(prefs, AndroidAnalyticsTransport());
    await service.initialize();
    return service;
  }

  Future<void> initialize() async {
    try {
      await transport.configure(prefs.analyticsEnabled);
      _enabled = prefs.analyticsEnabled;
    } catch (_) {
      failed = true;
      _retryValue = prefs.analyticsEnabled;
    }
  }

  Future<void> setEnabled(bool value) async {
    if (busy) return;
    busy = true;
    _retryValue = value;
    failed = false;
    notifyListeners();
    try {
      if (value) {
        // Persist affirmative consent before starting collection.
        await prefs.setAnalyticsEnabled(true);
        await transport.configure(true);
        _enabled = true;
        if (_screen != null) _screenEvent(_screen!);
      } else {
        // Block new events immediately, then revoke consent in the SDK.
        _enabled = false;
        await transport.configure(false);
        await prefs.setAnalyticsEnabled(false);
      }
    } catch (_) {
      failed = true;
      _enabled = false;
      try {
        await transport.configure(false);
      } catch (_) {
        // A failed bridge must never block the rest of the app.
      }
      try {
        await prefs.setAnalyticsEnabled(false);
      } catch (_) {}
    } finally {
      busy = false;
      notifyListeners();
    }
  }

  Future<void> retry() => setEnabled(_retryValue);

  void selectTab(int index) {
    if (index < 0 || index >= _tabs.length) return;
    _tab = _tabs[index];
    showRoute('/');
  }

  void showRoute(String? route) {
    final screen = route == '/' ? _tab : route;
    if (screen == null ||
        ![
          ..._tabs,
          'destination',
          'blog',
          'article',
          'notifications',
          'privacy',
        ].contains(screen) ||
        screen == _screen) {
      return;
    }
    _screen = screen;
    _screenEvent(screen);
  }

  void _screenEvent(String screen) =>
      _log('screen_view', {'screen_name': screen, 'screen_class': screen});

  void destinationViewed(Destination item) =>
      _content('destination_view', item.canonicalId, item.title);

  void articleViewed(int id, String title) =>
      _content('article_view', id, title);

  void directionsTapped(Destination item) =>
      _content('get_directions', item.canonicalId, item.title);

  void savedChanged(Destination item, bool saved) => _content(
    saved ? 'destination_save' : 'destination_unsave',
    item.canonicalId,
    item.title,
  );

  void _content(String event, int id, String title) => _log(event, {
    'content_id': '$id',
    // Published guide titles, never user-generated input.
    'content_title': String.fromCharCodes(title.runes.take(100)),
  });

  /// Count successful searches without transmitting search text, even if it
  /// contains private addresses, names, or other personal information.
  void searchCompleted(String scope, int firstPageCount) {
    if (!['explore', 'blog', 'map'].contains(scope)) return;
    _log('content_search', {
      'search_scope': scope,
      'first_page_count': firstPageCount,
    });
  }

  void _log(String name, Map<String, Object> parameters) {
    if (!_enabled) return;
    unawaited(_send(name, {...parameters, 'content_language': prefs.language}));
  }

  Future<void> _send(String name, Map<String, Object> parameters) async {
    try {
      await transport.logEvent(name, parameters);
    } catch (_) {
      // Never block navigation, scrolling, searches or saved destinations.
    }
  }
}

class _AnalyticsObserver extends NavigatorObserver {
  _AnalyticsObserver(this.analytics);
  final AppAnalytics analytics;

  @override
  void didPush(Route<dynamic> route, Route<dynamic>? previousRoute) {
    analytics.showRoute(route.settings.name);
  }

  @override
  void didPop(Route<dynamic> route, Route<dynamic>? previousRoute) {
    analytics.showRoute(previousRoute?.settings.name);
  }

  @override
  void didReplace({Route<dynamic>? newRoute, Route<dynamic>? oldRoute}) {
    analytics.showRoute(newRoute?.settings.name);
  }
}
