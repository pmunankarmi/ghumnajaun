import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:ghumnajaun/core/preferences.dart';
import 'package:ghumnajaun/models/destination.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  test('appearance persists independently for real and sample apps', () async {
    SharedPreferences.setMockInitialValues({});
    final storage = await SharedPreferences.getInstance();
    final live = AppPreferences(storage);
    expect(live.appearance, AppAppearance.light);
    await live.setAppearance(AppAppearance.dark);
    expect(AppPreferences(storage).appearance, AppAppearance.dark);
    final preview = AppPreferences(storage, namespace: 'preview_');
    expect(preview.appearance, AppAppearance.light);
    await preview.setAppearance(AppAppearance.system);
    expect(AppPreferences(storage, namespace: 'preview_').appearance,
        AppAppearance.system);
    expect(AppPreferences(storage).appearance, AppAppearance.dark);
  });
  test(
    'persists language and stores one favourite for linked translations',
    () async {
      SharedPreferences.setMockInitialValues({});
      final storage = await SharedPreferences.getInstance();
      final en = Destination.fromJson({
        'id': 1,
        'title': 'Example',
        'language': 'en',
        'translations': {'en': 1, 'ne': 2},
      });
      final ne = Destination.fromJson({
        'id': 2,
        'title': 'उदाहरण',
        'language': 'ne',
        'translations': {'en': 1, 'ne': 2},
      });
      final prefs = AppPreferences(storage);
      await prefs.toggleSaved(en);
      await prefs.setLanguage('ne');
      final restored = AppPreferences(storage);
      expect(restored.saved.single.id, 1);
      expect(restored.language, 'ne');
      expect(restored.isSaved(ne), true);
      await restored.toggleSaved(ne);
      expect(AppPreferences(storage).saved, isEmpty);
    },
  );
  test('local preview data never leaks into live favourites', () async {
    SharedPreferences.setMockInitialValues({});
    final storage = await SharedPreferences.getInstance();
    final sample = Destination.fromJson({
      'id': 910001,
      'title': 'Sample',
      'language': 'en',
    });
    final preview = AppPreferences(storage, namespace: 'preview_');
    await preview.toggleSaved(sample);
    await preview.setLanguage('ne');
    expect(AppPreferences(storage).saved, isEmpty);
    expect(AppPreferences(storage).language, 'en');
    expect(
      AppPreferences(storage, namespace: 'preview_').saved.single.id,
      910001,
    );
  });
  test('offline guide snapshot and media record persist across restart',
      () async {
    SharedPreferences.setMockInitialValues({});
    final store = await SharedPreferences.getInstance();
    final prefs = AppPreferences(store);
    final guide = Destination.fromJson({
      'id': 7,
      'title': 'Offline guide',
      'language': 'en',
      'guide': {'destination_description': 'Full guide text'}
    });
    final photo = PhotoRecord(
        url: Uri.parse('https://ghumnajaun.com/photo.jpg'),
        fullUrl: Uri.parse('https://ghumnajaun.com/photo.jpg'),
        alt: 'Temple');
    await prefs.saveOffline(guide, {42: photo});
    final restored = AppPreferences(store);
    expect(restored.isOffline(guide), isTrue);
    expect(restored.saved.single.text('destination_description'),
        'Full guide text');
    expect(restored.offlinePhoto(42)!.alt, 'Temple');
    await restored.toggleSaved(guide);
    expect(AppPreferences(store).isOffline(guide), isFalse);
  });
}
