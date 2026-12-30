import "package:flutter/cupertino.dart" show CupertinoPageTransitionsBuilder;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

const forest = Color(0xff214638);
const paper = Color(0xfff8f4e9);
const ink = Color(0xff203a2f);
const surface = Color(0xfffffdf7);
const muted = Color(0xff5e5342);
const borderColor = Color(0xffdcd8ca);
const navigationIndicator = Color(0xff416452);
const navigationInactive = Color(0xffd4e2d7);

/// Shared rhythm for mobile pages. Separate unrelated blocks without adding
/// empty space when an optional widget is absent.
abstract final class AppSpacing {
  static const double compact = 8;
  static const double related = 12;
  static const double block = 16;
  static const double section = 28;
}

/// Semantic colors shared by all screens. The green navigation and photo
/// overlays intentionally retain their own contrast in either appearance.
class AppPalette {
  const AppPalette(this.dark);
  final bool dark;
  Color get background => dark ? const Color(0xff121d18) : paper;
  Color get card => dark ? const Color(0xff1e2b24) : surface;
  Color get text => dark ? const Color(0xffeef2ea) : ink;
  Color get secondary => dark ? const Color(0xffbbc8bb) : muted;
  Color get outline => dark ? const Color(0xff3e5145) : borderColor;
  Color get accent => dark ? const Color(0xffa9d6b4) : forest;
  Color get onAccent => dark ? const Color(0xff173425) : Colors.white;
  Color get selected =>
      dark ? const Color(0xff304d3b) : const Color(0xffdfe8d9);
  Color get placeholder =>
      dark ? const Color(0xff29382d) : const Color(0xffe8e9dc);
  Color get notice => dark ? const Color(0xff493b27) : const Color(0xffffe8cc);
  Color get previewBackdrop =>
      dark ? const Color(0xff0c120f) : const Color(0xffe6e4dc);
  List<Color> get interestTints => dark
      ? const [Color(0xff304d3b), Color(0xff493b27), Color(0xff2c4149)]
      : const [Color(0xffe0eadb), Color(0xffeee2cc), Color(0xffe3e8ed)];
}

extension AppPaletteContext on BuildContext {
  AppPalette get palette =>
      AppPalette(Theme.of(this).brightness == Brightness.dark);
}

ThemeData appTheme(
    {String language = 'en', Brightness brightness = Brightness.light}) {
  final p = AppPalette(brightness == Brightness.dark);
  final scheme =
      ColorScheme.fromSeed(seedColor: forest, brightness: brightness).copyWith(
    primary: p.accent,
    onPrimary: p.onAccent,
    surface: p.card,
    onSurface: p.text,
    onSurfaceVariant: p.secondary,
    outline: p.outline,
    outlineVariant: p.outline,
    secondaryContainer: p.selected,
    onSecondaryContainer: p.accent,
    surfaceContainer: p.card,
    surfaceContainerHigh: p.card,
    surfaceContainerHighest: p.placeholder,
  );
  return ThemeData(
    useMaterial3: true,
    // Match the horizontal push/pop animation across Android and iOS,
    // including the reverse slide on back and the edge-back gesture.
    pageTransitionsTheme: const PageTransitionsTheme(builders: {
      TargetPlatform.android: CupertinoPageTransitionsBuilder(),
      TargetPlatform.iOS: CupertinoPageTransitionsBuilder(),
      TargetPlatform.macOS: CupertinoPageTransitionsBuilder(),
      TargetPlatform.linux: CupertinoPageTransitionsBuilder(),
      TargetPlatform.windows: CupertinoPageTransitionsBuilder(),
      TargetPlatform.fuchsia: CupertinoPageTransitionsBuilder(),
    }),
    brightness: brightness,
    fontFamily: language == 'ne' ? 'NotoSansDevanagari' : null,
    fontFamilyFallback: const ['NotoSansDevanagari'],
    colorScheme: scheme,
    scaffoldBackgroundColor: p.background,
    dividerColor: p.outline,
    appBarTheme: AppBarTheme(
      backgroundColor: p.background,
      foregroundColor: p.text,
      elevation: 0,
      scrolledUnderElevation: 0,
      systemOverlayStyle: brightness == Brightness.dark
          ? SystemUiOverlayStyle.light
          : SystemUiOverlayStyle.dark,
    ),
    navigationBarTheme: NavigationBarThemeData(
      backgroundColor: forest,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      indicatorColor: navigationIndicator,
      indicatorShape: const CircleBorder(),
      iconTheme: WidgetStateProperty.resolveWith((states) => IconThemeData(
            color: states.contains(WidgetState.selected)
                ? Colors.white
                : navigationInactive,
            size: 24,
          )),
      labelTextStyle: WidgetStateProperty.resolveWith((states) => TextStyle(
            color: states.contains(WidgetState.selected)
                ? Colors.white
                : navigationInactive,
            fontFamily: language == 'ne' ? 'NotoSansDevanagari' : null,
            fontFamilyFallback: const ['NotoSansDevanagari'],
            fontSize: 12,
            fontWeight: states.contains(WidgetState.selected)
                ? FontWeight.w700
                : FontWeight.w500,
          )),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: p.card,
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(16),
        borderSide: BorderSide(color: p.outline),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(16),
        borderSide: BorderSide(color: p.outline),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(16),
        borderSide: BorderSide(color: p.accent, width: 1.6),
      ),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
          visualDensity: VisualDensity.standard,
          minimumSize: const Size(0, 48),
          padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 12)),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
          visualDensity: VisualDensity.standard,
          minimumSize: const Size(0, 48),
          side: BorderSide(color: p.outline),
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12)),
    ),
    popupMenuTheme:
        PopupMenuThemeData(color: p.card, surfaceTintColor: Colors.transparent),
    bottomSheetTheme: BottomSheetThemeData(
        backgroundColor: p.card, surfaceTintColor: Colors.transparent),
  );
}
