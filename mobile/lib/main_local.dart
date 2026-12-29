// Local prototype entry point. Does not contact WordPress or cPanel.
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'core/preferences.dart';
import 'main.dart' show GhumnaJaunApp, registerFontLicenses;
import 'services/local_preview_api.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  registerFontLicenses();
  final api = await createLocalPreviewApi();
  final prefs = AppPreferences(
    await SharedPreferences.getInstance(),
    namespace: 'preview_',
  );
  runApp(
    ProviderScope(
      overrides: [
        preferencesProvider.overrideWith((ref) => prefs),
        apiProvider.overrideWithValue(api),
        localPreviewProvider.overrideWithValue(true),
      ],
      child: const GhumnaJaunApp(),
    ),
  );
}
