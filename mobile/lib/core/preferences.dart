import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../models/destination.dart';
import '../services/destination_api.dart';

final localPreviewProvider = Provider<bool>((ref) => false);
final apiProvider = Provider<DestinationApi>((ref) => DestinationApi());
final preferencesProvider = ChangeNotifierProvider<AppPreferences>(
  (ref) => throw StateError('Preferences must be initialized'),
);

enum AppAppearance { light, dark, system }

class AppPreferences extends ChangeNotifier {
  AppPreferences(this._prefs, {this.namespace = ''}) {
    appearance = AppAppearance.values.firstWhere(
      (value) => value.name == _prefs.getString('${namespace}appearance'),
      orElse: () => AppAppearance.light,
    );
    analyticsEnabled = _prefs.getBool('${namespace}analytics_enabled') ?? false;
    notificationsEnabled =
        _prefs.getBool('${namespace}notifications_enabled') ?? false;
    notificationCleanupPending =
        _prefs.getBool('${namespace}notification_cleanup_pending') ?? false;
    language = _prefs.getString('${namespace}language') == 'ne' ? 'ne' : 'en';
    for (final entry
        in _prefs.getStringList('${namespace}saved_destinations') ?? []) {
      try {
        final item = Destination.fromJson(jsonMap(jsonDecode(entry)));
        _saved[item.canonicalId] = item;
      } catch (_) {
        // A damaged individual cache entry should not prevent app startup.
      }
    }
    for (final id in _prefs.getStringList('${namespace}offline_guides') ?? []) {
      final value = int.tryParse(id);
      if (value != null) _offlineIds.add(value);
    }
    try {
      final stored = jsonMap(
          jsonDecode(_prefs.getString('${namespace}offline_media') ?? '{}'));
      for (final entry in stored.entries) {
        final id = int.tryParse(entry.key);
        final photo = PhotoRecord.fromOfflineJson(jsonMap(entry.value));
        if (id != null && photo != null) _offlinePhotos[id] = photo;
      }
    } catch (_) {/* Ignore a corrupt optional download cache. */}
  }

  final SharedPreferences _prefs;
  final String namespace;
  late String language;
  late bool analyticsEnabled;
  late bool notificationsEnabled;
  late bool notificationCleanupPending;
  late AppAppearance appearance;
  final Map<int, Destination> _saved = {};
  final Set<int> _offlineIds = {};
  final Map<int, PhotoRecord> _offlinePhotos = {};
  bool isOffline(Destination d) => _offlineIds.contains(d.id);
  bool get hasDownloadedGuides => _offlineIds.isNotEmpty;
  Destination? downloadedGuide(Destination d) {
    final saved = _saved[d.canonicalId];
    return saved != null && saved.id == d.id && isOffline(saved) ? saved : null;
  }
  PhotoRecord? offlinePhoto(int id) => _offlinePhotos[id];
  Future<void> saveOffline(Destination d, Map<int, PhotoRecord> photos) async {
    final previous = _saved[d.canonicalId];
    if (previous != null && previous.id != d.id)
      _offlineIds.remove(previous.id);
    _saved[d.canonicalId] = d;
    _offlineIds.add(d.id);
    _offlinePhotos.addAll(photos);
    await _prefs.setStringList(
        '${namespace}offline_guides', _offlineIds.map((id) => '$id').toList());
    await _prefs.setString(
        '${namespace}offline_media',
        jsonEncode(_offlinePhotos
            .map((id, photo) => MapEntry('$id', photo.toOfflineJson()))));
    await _storeSaved();
    notifyListeners();
  }

  Future<void> refreshSaved(Destination d) async {
    // Do not overwrite the downloaded language/guide with a partial snapshot.
    if (!isSaved(d) || isOffline(_saved[d.canonicalId]!)) return;
    _saved[d.canonicalId] = d;
    await _storeSaved();
  }

  Future<void> _storeSaved() async {
    await _prefs.setStringList('${namespace}saved_destinations',
        _saved.values.map((item) => jsonEncode(item.raw)).toList());
  }

  bool isSaved(Destination destination) =>
      _saved.containsKey(destination.canonicalId);
  List<Destination> get saved => _saved.values.toList().reversed.toList();

  List<String> notificationCache(String lang) =>
      _prefs.getStringList('${namespace}notification_cache_$lang') ?? [];

  Future<void> saveNotificationCache(String lang, List<String> rows) async {
    await _prefs.setStringList('${namespace}notification_cache_$lang', rows);
  }

  Set<int> get readNotificationIds =>
      (_prefs.getStringList('${namespace}read_notifications') ?? [])
          .map(int.tryParse)
          .whereType<int>()
          .toSet();

  Future<void> saveReadNotificationIds(Set<int> ids) async {
    await _prefs.setStringList(
      '${namespace}read_notifications',
      ids.map((id) => '$id').toList(),
    );
  }

  Future<void> setAppearance(AppAppearance value) async {
    if (value == appearance) return;
    appearance = value;
    notifyListeners();
    await _prefs.setString('${namespace}appearance', value.name);
  }

  Future<void> setAnalyticsEnabled(bool value) async {
    final saved = await _prefs.setBool('${namespace}analytics_enabled', value);
    if (!saved) throw StateError('Could not save analytics preference');
    analyticsEnabled = value;
    notifyListeners();
  }

  Future<void> setNotificationsEnabled(bool value) async {
    notificationsEnabled = value;
    await _prefs.setBool('${namespace}notifications_enabled', value);
    notifyListeners();
  }

  Future<void> setNotificationCleanupPending(bool value) async {
    notificationCleanupPending = value;
    await _prefs.setBool('${namespace}notification_cleanup_pending', value);
  }

  Future<void> setLanguage(String value) async {
    if (!['en', 'ne'].contains(value) || value == language) return;
    language = value;
    notifyListeners();
    await _prefs.setString('${namespace}language', value);
  }

  Future<void> toggleSaved(Destination destination) async {
    if (isSaved(destination)) {
      final removed = _saved.remove(destination.canonicalId);
      _offlineIds.remove(destination.id);
      if (removed != null) _offlineIds.remove(removed.id);
      for (final id in destination.translations.values.map(intValue)) {
        _offlineIds.remove(id);
      }
      await _prefs.setStringList('${namespace}offline_guides',
          _offlineIds.map((id) => '$id').toList());
    } else {
      _saved[destination.canonicalId] = destination;
    }
    notifyListeners();
    await _storeSaved();
  }
}
