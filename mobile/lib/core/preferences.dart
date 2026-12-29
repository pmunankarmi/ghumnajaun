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
  }

  final SharedPreferences _prefs;
  final String namespace;
  late String language;
  late AppAppearance appearance;
  final Map<int, Destination> _saved = {};
  bool isSaved(Destination destination) =>
      _saved.containsKey(destination.canonicalId);
  List<Destination> get saved => _saved.values.toList().reversed.toList();

  Future<void> setAppearance(AppAppearance value) async {
    if (value == appearance) return;
    appearance = value;
    notifyListeners();
    await _prefs.setString('${namespace}appearance', value.name);
  }

  Future<void> setLanguage(String value) async {
    if (!['en', 'ne'].contains(value) || value == language) return;
    language = value;
    notifyListeners();
    await _prefs.setString('${namespace}language', value);
  }

  Future<void> toggleSaved(Destination destination) async {
    if (isSaved(destination)) {
      _saved.remove(destination.canonicalId);
    } else {
      _saved[destination.canonicalId] = destination;
    }
    notifyListeners();
    await _prefs.setStringList(
      '${namespace}saved_destinations',
      _saved.values.map((item) => jsonEncode(item.raw)).toList(),
    );
  }
}
