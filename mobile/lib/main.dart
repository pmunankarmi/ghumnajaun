import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'core/preferences.dart';
import 'core/theme.dart';
import 'core/widgets.dart';
import 'features/catalog.dart';
import 'features/notification_shell.dart';
import 'services/push_notifications.dart';
import 'services/app_analytics.dart';

void registerFontLicenses() {
  LicenseRegistry.addLicense(() async* {
    final license = await rootBundle.loadString(
      'assets/fonts/OFL-Noto-Sans-Devanagari.txt',
    );
    yield LicenseEntryWithLineBreaks(['Noto Sans Devanagari'], license);
  });
}

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  registerFontLicenses();
  final preferences = AppPreferences(await SharedPreferences.getInstance());
  final transport = await FirebasePushTransport.create();
  final analytics = transport == null ? null : await AppAnalytics.create(preferences);
  runApp(
    ProviderScope(
      overrides: [
        preferencesProvider.overrideWith((ref) => preferences),
        if (analytics != null)
          appAnalyticsProvider.overrideWith((ref) => analytics),
        if (transport != null)
          pushNotificationsProvider
              .overrideWith((ref) => PushNotifications(preferences, transport)),
      ],
      child: const GhumnaJaunApp(),
    ),
  );
}

class GhumnaJaunApp extends ConsumerWidget {
  const GhumnaJaunApp({super.key});
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final prefs = ref.watch(preferencesProvider);
    final language = prefs.language;
    final localPreview = ref.watch(localPreviewProvider);
    final analytics = ref.read(appAnalyticsProvider);
    // Live web testing uses the same app and real API as the native entry
    // point, but optionally retains the phone-width development preview.
    final previewFrame =
        localPreview || const bool.fromEnvironment('GJ_PREVIEW_FRAME');
    return MaterialApp(
      title: 'Ghumna Jaun',
      debugShowCheckedModeBanner: false,
      theme: appTheme(language: language),
      darkTheme: appTheme(language: language, brightness: Brightness.dark),
      themeMode: switch (prefs.appearance) {
        AppAppearance.light => ThemeMode.light,
        AppAppearance.dark => ThemeMode.dark,
        AppAppearance.system => ThemeMode.system,
      },
      locale: Locale(language),
      supportedLocales: const [Locale('en'), Locale('ne')],
      localizationsDelegates: GlobalMaterialLocalizations.delegates,
      navigatorObservers: [
        if (analytics != null) analytics.observer,
      ],
      home: const NotificationShell(child: CatalogShell()),
      builder: (context, child) {
        if (!previewFrame) return child!;
        return ColoredBox(
          color: context.palette.previewBackdrop,
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 500),
              child: Column(
                children: [
                  Material(
                    color: context.palette.selected,
                    child: SafeArea(
                      bottom: false,
                      child: Padding(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 6,
                        ),
                        child: SizedBox(
                          width: double.infinity,
                          child: Text(
                            localPreview
                                ? tr(
                                    language,
                                    'Local preview · sample content',
                                    'स्थानीय परीक्षण · नमुना सामग्री',
                                  )
                                : tr(
                                    language,
                                    'Local preview · live website content',
                                    'स्थानीय परीक्षण · वेबसाइटको प्रत्यक्ष सामग्री',
                                  ),
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              color: context.palette.accent,
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                      ),
                    ),
                  ),
                  Expanded(
                    child: MediaQuery.removePadding(
                      context: context,
                      removeTop: true,
                      child: child!,
                    ),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }
}
