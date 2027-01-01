import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/preferences.dart';
import '../models/app_notification.dart';
import '../models/destination.dart';
import 'destination_api.dart';

final notificationInboxProvider = ChangeNotifierProvider<NotificationInbox>(
  (ref) =>
      NotificationInbox(ref.read(preferencesProvider), ref.read(apiProvider)),
);

/// Public update history; per-device read state shared across languages.
class NotificationInbox extends ChangeNotifier {
  NotificationInbox(this._prefs, this._api)
    : _language = _prefs.language,
      _read = _prefs.readNotificationIds {
    _items = _cached(_language);
    _prefs.addListener(_languageChanged);
  }

  final AppPreferences _prefs;
  final DestinationApi _api;
  String _language;
  final Set<int> _read;
  List<AppNotification> _items = [];
  List<AppNotification> get items => List.unmodifiable(_items);
  int get unreadCount => _items.where((item) => !isRead(item)).length;
  bool isRead(AppNotification item) => _read.contains(item.notificationId);
  bool loading = false;
  bool failed = false;
  bool loaded = false;
  bool _disposed = false;
  int _generation = 0;
  Future<void>? _pending;
  Future<void> _writes = Future.value();

  List<AppNotification> _cached(String language) {
    final cached = <AppNotification>[];
    for (final row in _prefs.notificationCache(language)) {
      try {
        final item = AppNotification.fromJson(jsonMap(jsonDecode(row)));
        if (item.language == language) cached.add(item);
      } catch (_) {
        // Ignore individual corrupt cached records.
      }
    }
    return cached;
  }

  void _languageChanged() {
    if (_language == _prefs.language || _disposed) return;
    _language = _prefs.language;
    _generation++;
    _pending = null;
    _items = _cached(_language);
    loaded = false;
    failed = false;
    unawaited(refresh());
  }

  Future<void> refresh() {
    if (_disposed) return Future.value();
    if (_pending != null) return _pending!;
    final language = _language;
    final generation = _generation;
    loading = true;
    failed = false;
    notifyListeners();
    final task = Future<void>.microtask(() => _fetch(language, generation));
    _pending = task;
    return task;
  }

  Future<void> _fetch(String language, int generation) async {
    try {
      final result = await _api.notifications(language);
      if (_disposed || generation != _generation) return;
      _items = result;
      loaded = true;
      try {
        await _prefs.saveNotificationCache(
          language,
          result.map((item) => jsonEncode(item.toJson())).toList(),
        );
      } catch (_) {
        // A storage failure should not hide the live results.
      }
    } catch (_) {
      if (!_disposed && generation == _generation) failed = true;
    } finally {
      if (!_disposed && generation == _generation) {
        loading = false;
        _pending = null;
        notifyListeners();
      }
    }
  }

  Future<void> markRead(int notificationId) {
    if (notificationId <= 0 || !_read.add(notificationId)) {
      return Future.value();
    }
    return _persistRead();
  }

  Future<void> markAllRead() {
    _read.addAll(_items.map((item) => item.notificationId));
    return _persistRead();
  }

  Future<void> markOpened(String kind, int id, {int? notificationId}) async {
    if (notificationId != null) {
      await markRead(notificationId);
      return;
    }
    // Older payloads did not identify the canonical English event.
    await refresh();
    if (_disposed) return;
    for (final item in _items) {
      if (item.kind == kind && item.id == id) {
        await markRead(item.notificationId);
        return;
      }
    }
  }

  Future<void> _persistRead() {
    if (!_disposed) notifyListeners();
    final snapshot = Set<int>.of(_read);
    _writes = _writes.then((_) async {
      try {
        await _prefs.saveReadNotificationIds(snapshot);
      } catch (_) {
        // The read state is still available for this app session.
      }
    });
    return _writes;
  }

  @override
  void dispose() {
    _disposed = true;
    _prefs.removeListener(_languageChanged);
    super.dispose();
  }
}
