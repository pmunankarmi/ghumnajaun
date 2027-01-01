import "package:flutter/cupertino.dart" show CupertinoPageTransitionsBuilder;

import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:ghumnajaun/core/preferences.dart';
import 'package:ghumnajaun/core/navigation_icons.dart';
import 'package:ghumnajaun/core/theme.dart';
import 'package:ghumnajaun/core/widgets.dart';
import 'package:ghumnajaun/features/catalog.dart';
import 'package:ghumnajaun/features/home.dart';
import 'package:ghumnajaun/features/map_screen.dart';
import 'package:latlong2/latlong.dart';
import 'package:ghumnajaun/features/guide.dart';
import 'package:ghumnajaun/main.dart';
import 'package:ghumnajaun/models/destination.dart';
import 'package:ghumnajaun/models/blog_article.dart';
import 'package:ghumnajaun/models/app_notification.dart';
import 'package:ghumnajaun/features/notifications.dart';
import 'package:ghumnajaun/services/destination_api.dart';
import 'package:shared_preferences/shared_preferences.dart';

class _SampleApi extends DestinationApi {
  @override
  Future<List<AppNotification>> notifications(String language) async => [];

  @override
  Future<List<Destination>> mapDirectory(String language) async =>
      (await destinations(language: language)).items;
  @override
  Future<BlogPage> blogArticles({
    required String language,
    int page = 1,
    int perPage = 10,
    String query = '',
  }) async =>
      BlogPage([], page, 0);

  @override
  Future<List<RankedDestination>> popularDestinations(String language) async =>
      [];

  @override
  Future<DestinationPage> destinations({
    required String language,
    int page = 1,
    int perPage = 20,
    String query = '',
    String city = '',
    String type = '',
    String category = '',
    bool summaryOnly = false,
  }) async {
    final all = [
      Destination.fromJson({
        'id': 1,
        'title': language == 'ne' ? 'उदाहरण' : 'Example place',
        'language': language,
        'image': {'author': 'Example photographer'},
        'guide': {
          'card_label': 'Lalitpur · Temple',
          'latitude': 27.67,
          'longitude': 85.32
        },
      }),
      Destination.fromJson({
        'id': 2,
        'title': language == 'ne' ? 'अर्को ठाउँ' : 'Another place',
        'language': language,
        'image': {'author': 'Example photographer'},
        'guide': {'card_label': 'Lalitpur · Park'},
      }),
    ];
    return DestinationPage(
        all
            .where((d) =>
                (query.isEmpty ||
                    d.title.toLowerCase().contains(query.toLowerCase())) &&
                (type.isEmpty || d.subtitle.toLowerCase().contains(type)))
            .toList(),
        1,
        1);
  }

  @override
  Future<Map<String, List<FilterTerm>>> filters(String language) async => {
        'place_type': [
          const FilterTerm('temple', 'Temple'),
          const FilterTerm('park', 'Park'),
          const FilterTerm('forest-picnic-grounds', 'Forest picnic grounds'),
          const FilterTerm('science-centre', 'Science centre'),
        ],
      };

  @override
  Future<Destination> destination(int id) async =>
      (await destinations(language: 'en')).items.firstWhere((d) => d.id == id);
}

class _NotificationApi extends _SampleApi {
  @override
  Future<List<AppNotification>> notifications(String language) async => [
    AppNotification.fromJson({
      'notification_id': 1, 'id': 1, 'kind': 'destination',
      'lang': language, 'title': language == 'ne' ? 'उदाहरण' : 'New mountain guide',
      'published_at': 1798765200,
    }),
    AppNotification.fromJson({
      'notification_id': 2, 'id': 2, 'kind': 'destination',
      'lang': language, 'title': 'New park guide', 'published_at': null,
    }),
  ];
}

class _RankedSampleApi extends _SampleApi {
  @override
  Future<List<RankedDestination>> popularDestinations(String language) async {
    final all = (await destinations(language: language)).items;
    return [RankedDestination(all.last, 19), RankedDestination(all.first, 8)];
  }
}

class _LongCatalogApi extends _SampleApi {
  @override
  Future<DestinationPage> destinations({
    required String language,
    int page = 1,
    int perPage = 20,
    String query = '',
    String city = '',
    String type = '',
    String category = '',
    bool summaryOnly = false,
  }) async =>
      DestinationPage(
        List.generate(
                20,
                (i) => Destination.fromJson({
                      'id': i + 1,
                      'title': 'Destination ${i + 1}',
                      'language': language,
                      'guide': {'card_label': 'Lalitpur · Temple'},
                    }))
            .where((item) =>
                item.title.toLowerCase().contains(query.toLowerCase()))
            .toList(),
        1,
        1,
      );
}

class _FakeLocation extends NearbyLocation {
  @override
  Future<LatLng> locate() async => const LatLng(27.67, 85.32);
}

void main() {
  testWidgets('notification bell replaces header language switch and opens unread inbox',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = AppPreferences(await SharedPreferences.getInstance());
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(340, 720);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    await tester.pumpWidget(ProviderScope(
      overrides: [
        preferencesProvider.overrideWith((_) => prefs),
        apiProvider.overrideWithValue(_NotificationApi()),
      ],
      child: const GhumnaJaunApp(),
    ));
    await tester.pumpAndSettle();
    expect(find.byTooltip('Language'), findsNothing);
    expect(find.byKey(const ValueKey('notification-bell')), findsOneWidget);
    expect(find.byTooltip('Notifications · 2'), findsOneWidget);
    await tester.tap(find.byKey(const ValueKey('notification-bell')));
    await tester.pumpAndSettle();
    expect(find.byType(NotificationsScreen), findsOneWidget);
    expect(find.text('New mountain guide'), findsOneWidget);
    expect(find.text('Earlier update'), findsOneWidget);
    await tester.tap(find.byKey(const ValueKey('notification-1')));
    await tester.pumpAndSettle();
    expect(find.byType(GuideScreen), findsOneWidget);
    expect(prefs.readNotificationIds, contains(1));
    await tester.pageBack();
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const ValueKey('mark-all-notifications-read')));
    await tester.pumpAndSettle();
    expect(prefs.readNotificationIds, {1, 2});
    await tester.pageBack();
    await tester.pumpAndSettle();
    expect(find.byTooltip('Notifications'), findsOneWidget);
    await tester.tap(find.text('More'));
    await tester.pumpAndSettle();
    await tester.scrollUntilVisible(find.text('English'), 150,
      scrollable: find.byType(Scrollable).first);
    expect(find.text('English'), findsOneWidget);
    expect(find.text('नेपाली'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('compact photo save circle preserves an accessible touch area',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = AppPreferences(await SharedPreferences.getInstance());
    final destination = Destination.fromJson({
      'id': 1,
      'title': 'Example place',
      'language': 'en',
    });
    await tester.pumpWidget(ProviderScope(
      overrides: [preferencesProvider.overrideWith((_) => prefs)],
      child: MaterialApp(
        theme: appTheme(),
        home: Scaffold(
          body: Center(
            child: SaveButton(destination: destination, compact: true),
          ),
        ),
      ),
    ));
    final button = find.byType(IconButton);
    final style = tester.widget<IconButton>(button).style!;
    expect(style.fixedSize!.resolve({}), const Size.square(28));
    expect(style.iconSize!.resolve({}), 16);
    expect(tester.getSize(button), const Size.square(48));
    await tester.tapAt(tester.getCenter(button) + const Offset(21, 0));
    await tester.pumpAndSettle();
    expect(prefs.isSaved(destination), isTrue);
    expect(find.byTooltip('Remove saved destination'), findsOneWidget);
  });

  testWidgets('photo view pill and favourite circle share height and alignment',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = AppPreferences(await SharedPreferences.getInstance());
    final destination = Destination.fromJson({
      'id': 1,
      'title': 'Example place',
      'language': 'en',
    });
    for (final scale in [1.0, 2.0]) {
      await tester.pumpWidget(ProviderScope(
        overrides: [preferencesProvider.overrideWith((_) => prefs)],
        child: MaterialApp(
          theme: appTheme(),
          builder: (context, child) => MediaQuery(
            data: MediaQuery.of(context)
                .copyWith(textScaler: TextScaler.linear(scale)),
            child: child!,
          ),
          home: Scaffold(
              body: Center(
                  child: SizedBox(
            width: 145,
            height: 145,
            child: Stack(children: [
              DestinationPhotoBadges(destination: destination, views: 18)
            ]),
          ))),
        ),
      ));
      await tester.pumpAndSettle();
      final save = find.byKey(const ValueKey('photo-save-1'));
      final circle = find.descendant(of: save, matching: find.byType(Material));
      final pill = find.byKey(const ValueKey('photo-views-1'));
      expect(circle, findsOneWidget);
      expect(tester.getSize(circle).height, tester.getSize(pill).height);
      expect(tester.getTopLeft(circle).dy,
          closeTo(tester.getTopLeft(pill).dy, .01));
      expect(tester.getSize(save).height, greaterThanOrEqualTo(48));
      expect(tester.takeException(), isNull);
    }
  });

  testWidgets('Explore pins only search and retains filters and view access',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = AppPreferences(await SharedPreferences.getInstance());
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(320, 700);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    await tester.pumpWidget(ProviderScope(
      overrides: [
        preferencesProvider.overrideWith((_) => prefs),
        apiProvider.overrideWithValue(_LongCatalogApi()),
      ],
      child: MaterialApp(
          theme: appTheme(),
          home: const Scaffold(body: ExploreScreen(lang: 'en'))),
    ));
    await tester.pumpAndSettle();
    final scroll = find.byKey(const ValueKey('explore-scroll'));
    final sticky = find.byKey(const ValueKey('explore-sticky-search'));
    final initialTop = tester.getTopLeft(sticky).dy;
    expect(initialTop, greaterThan(30));
    expect(find.text('20 places'), findsOneWidget);
    await tester.drag(scroll, const Offset(0, -450));
    await tester.pumpAndSettle();
    expect(tester.getTopLeft(sticky).dy, closeTo(0, 1));
    expect(tester.getSize(sticky).height, lessThan(90));
    expect(find.byType(TextField).hitTestable(), findsOneWidget);
    expect(find.text('Explore destinations').hitTestable(), findsNothing);
    expect(find.text('20 places').hitTestable(), findsNothing);
    await tester.tap(find.byTooltip('Filters and view'));
    await tester.pumpAndSettle();
    final sheet = find.byType(BottomSheet);
    expect(find.descendant(of: sheet, matching: find.text('Place type')),
        findsOneWidget);
    await tester
        .tap(find.descendant(of: sheet, matching: find.byTooltip('List view')));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Done'));
    await tester.pumpAndSettle();
    expect(
        tester
            .widgetList<DestinationCard>(find.byType(DestinationCard))
            .every((card) => !card.compact),
        isTrue);
    expect(tester.takeException(), isNull);
  });

  test('map distances are local and use correct units', () {
    expect(distanceKm(const LatLng(27.7, 85.3), const LatLng(27.7, 85.3)), 0);
    expect(distanceKm(const LatLng(27.7, 85.3), const LatLng(28.7, 85.3)),
        closeTo(111.2, 1));
  });

  testWidgets('Home ranks verified places first and aligns interest cards',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = AppPreferences(await SharedPreferences.getInstance());
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(390, 844);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    await tester.pumpWidget(ProviderScope(
      overrides: [
        preferencesProvider.overrideWith((_) => prefs),
        apiProvider.overrideWithValue(_RankedSampleApi()),
      ],
      child: const GhumnaJaunApp(),
    ));
    await tester.pumpAndSettle();
    expect(find.text('Most visited destinations'), findsOneWidget);
    expect(find.text('19'), findsOneWidget);
    expect(tester.getTopLeft(find.text('Another place')).dy,
        lessThan(tester.getTopLeft(find.text('Example place')).dy));
    final temple = find.byKey(const ValueKey('interest-temple'));
    final forestTile =
        find.byKey(const ValueKey('interest-forest-picnic-grounds'));
    await tester.scrollUntilVisible(temple, 220,
        scrollable: find.byType(Scrollable).first);
    expect(tester.getSize(temple).height, tester.getSize(forestTile).height);
    expect(tester.takeException(), isNull);
  });

  for (final width in [320.0, 390.0, 500.0, 768.0, 1024.0]) {
    testWidgets('Interest carousel peeks a quarter card at ${width.toInt()}px',
        (tester) async {
      SharedPreferences.setMockInitialValues({});
      final prefs = AppPreferences(await SharedPreferences.getInstance());
      tester.view.devicePixelRatio = 1;
      tester.view.physicalSize = Size(width, 900);
      addTearDown(tester.view.resetDevicePixelRatio);
      addTearDown(tester.view.resetPhysicalSize);
      await tester.pumpWidget(ProviderScope(
        overrides: [
          preferencesProvider.overrideWith((_) => prefs),
          apiProvider.overrideWithValue(_RankedSampleApi()),
        ],
        child: const GhumnaJaunApp(),
      ));
      await tester.pumpAndSettle();
      final carousel = find.byKey(const ValueKey('interest-carousel'));
      await tester.scrollUntilVisible(carousel, 220,
          scrollable: find.byType(Scrollable).first);
      await tester.pumpAndSettle();
      final viewport = tester.getRect(carousel);
      final first = tester.getRect(find.byKey(const ValueKey('interest-temple')));
      final second = tester.getRect(find.byKey(const ValueKey('interest-park')));
      final third = tester.getRect(
          find.byKey(const ValueKey('interest-forest-picnic-grounds')));
      expect(first.left, closeTo(viewport.left, 0.01));
      expect(second.right, lessThan(viewport.right));
      expect((viewport.right - third.left) / third.width, closeTo(0.25, 0.01));
      expect(first.height, third.height);
      expect(tester.takeException(), isNull);
    });
  }

  test('interest icons use distinct semantic icons and Nepali slug variants',
      () {
    expect(interestIcon('forest-picnic-grounds'), Icons.forest_outlined);
    expect(interestIcon('garden-outing-ne'), Icons.local_florist_outlined);
    expect(interestIcon('science-centre'), Icons.science_outlined);
    expect(interestIcon('amusement-rides'), Icons.attractions_outlined);
    expect(interestIcon('village-getaway'), Icons.agriculture_outlined);
  });

  testWidgets('dark theme covers every tab and guide at narrow width',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = AppPreferences(await SharedPreferences.getInstance());
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(320, 750);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    await tester.pumpWidget(ProviderScope(
      overrides: [
        preferencesProvider.overrideWith((_) => prefs),
        apiProvider.overrideWithValue(_SampleApi()),
        mapTilesProvider.overrideWithValue(false),
        nearbyLocationProvider.overrideWithValue(_FakeLocation()),
      ],
      child: const GhumnaJaunApp(),
    ));
    await tester.pumpAndSettle();
    await tester.tap(find.byTooltip('Switch to dark mode'));
    await tester.pumpAndSettle();
    expect(prefs.appearance, AppAppearance.dark);
    final nav = find.byType(NavigationBar);
    expect(Theme.of(tester.element(nav)).brightness, Brightness.dark);
    expect(Theme.of(tester.element(nav)).navigationBarTheme.backgroundColor,
        forest);
    expect(find.text('Example photographer'), findsNothing);
    Future<void> tab(String name) async {
      await tester.tap(find.descendant(of: nav, matching: find.text(name)));
      await tester.pumpAndSettle();
      expect(tester.takeException(), isNull);
    }

    await tab('Explore');
    final search = find.byType(TextField);
    final filter = find.text('Place type');
    expect(tester.getTopLeft(filter).dy - tester.getBottomLeft(search).dy,
        greaterThanOrEqualTo(12));
    final toggle = find.byType(CatalogViewToggle);
    final cards = find.byType(DestinationCard);
    expect(tester.getTopLeft(cards.first).dy - tester.getBottomLeft(toggle).dy,
        greaterThanOrEqualTo(AppSpacing.block));
    expect(find.text('Example photographer'), findsNothing);
    await tester.tap(find.text('Example place'));
    await tester.pumpAndSettle();
    expect(find.byType(GuideScreen), findsOneWidget);
    expect(find.text('Example photographer'), findsNothing);
    expect(tester.takeException(), isNull);
    await tester.pageBack();
    await tester.pumpAndSettle();
    await tab('Map');
    await tab('Saved');
    await tab('More');
    await tester.ensureVisible(find.text('Light'));
    await tester.tap(find.text('Light'));
    await tester.pumpAndSettle();
    expect(prefs.appearance, AppAppearance.light);
    expect(Theme.of(tester.element(nav)).brightness, Brightness.light);
    expect(tester.takeException(), isNull);
  });

  testWidgets('five green tabs, map access, saved and More language setting',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = AppPreferences(await SharedPreferences.getInstance());
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(320, 750);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    await tester.pumpWidget(ProviderScope(
      overrides: [
        preferencesProvider.overrideWith((_) => prefs),
        apiProvider.overrideWithValue(_SampleApi()),
        mapTilesProvider.overrideWithValue(false),
        nearbyLocationProvider.overrideWithValue(_FakeLocation()),
      ],
      child: const GhumnaJaunApp(),
    ));
    await tester.pumpAndSettle();
    final nav = find.byType(NavigationBar);
    expect(tester.widget<NavigationBar>(nav).destinations, hasLength(5));
    expect(
      tester.widget<NavigationBar>(nav).destinations.map((destination) =>
          ((destination as NavigationDestination).icon as BottomNavIcon).glyph),
      NavGlyph.values,
    );
    expect(tester.getSize(nav).width, 320);
    expect(tester.getTopLeft(nav).dx, 0);
    expect(
        Theme.of(tester.element(nav))
            .pageTransitionsTheme
            .builders[TargetPlatform.android],
        isA<CupertinoPageTransitionsBuilder>());
    final theme = Theme.of(tester.element(nav)).navigationBarTheme;
    expect(theme.backgroundColor, forest);
    expect(theme.indicatorColor, navigationIndicator);
    Future<void> tapTab(String label) async {
      await tester.tap(find.descendant(of: nav, matching: find.text(label)));
      await tester.pumpAndSettle();
    }

    await tapTab('Map');
    expect(find.text('Find places on the map'), findsOneWidget);
    expect(find.textContaining('Search on Google Maps'), findsWidgets);
    expect(find.byType(DestinationMapScreen), findsOneWidget);
    await tester.tap(find.text('Nearby'));
    await tester.pumpAndSettle();
    expect(find.textContaining('straight-line distance'), findsOneWidget);
    tester.view.viewInsets = const FakeViewPadding(bottom: 380);
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
    tester.view.resetViewInsets();
    await tester.pumpAndSettle();
    await tapTab('Saved');
    expect(find.text('Saved places'), findsOneWidget);
    await tester.tap(find.descendant(of: nav, matching: find.text('More')));
    await tester.pump();
    final slide = find.byKey(const ValueKey('more-slide'));
    expect(tester.widget<SlideTransition>(slide).position.value.dx, 0);
    expect(tester.widget<SlideTransition>(slide).position.value.dy,
        greaterThan(0));
    await tester.pumpAndSettle();
    expect(tester.widget<SlideTransition>(slide).position.value, Offset.zero);
    expect(find.text('Travel guides & tips'), findsOneWidget);
    await tester.binding.handlePopRoute();
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 100));
    expect(tester.widget<SlideTransition>(slide).position.value.dy,
        greaterThan(0));
    await tester.pumpAndSettle();
    expect(find.text('Saved places'), findsOneWidget);
    await tapTab('More');
    await tester.tap(find.text('Travel guides & tips'));
    await tester.pumpAndSettle();
    expect(find.text('Explore destinations'), findsOneWidget);
    await tapTab('More');
    await tester.tap(find.text('नेपाली'));
    await tester.pumpAndSettle();
    expect(prefs.language, 'ne');
    expect(
        find.descendant(of: nav, matching: find.text('नक्सा')), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('bottom bar swipe moves one tab and More back restores the tab',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = AppPreferences(await SharedPreferences.getInstance());
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(320, 750);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    await tester.pumpWidget(ProviderScope(
      overrides: [
        preferencesProvider.overrideWith((_) => prefs),
        apiProvider.overrideWithValue(_SampleApi()),
        mapTilesProvider.overrideWithValue(false),
        nearbyLocationProvider.overrideWithValue(_FakeLocation()),
      ],
      child: const GhumnaJaunApp(),
    ));
    await tester.pumpAndSettle();
    final nav = find.byType(NavigationBar);
    int selected() => tester.widget<NavigationBar>(nav).selectedIndex;
    Future<void> swipe(double dx, int expected) async {
      await tester.drag(nav, Offset(dx, 0));
      await tester.pumpAndSettle();
      expect(selected(), expected);
      expect(tester.takeException(), isNull);
    }

    expect(selected(), 0);
    expect(find.byType(BackButton), findsNothing);
    await swipe(110, 0); // No wrap at Home.
    await swipe(-22, 0); // Avoid accidental small swipes.
    await swipe(-110, 1);
    expect(find.text('Explore destinations'), findsOneWidget);
    await tester.enterText(find.byType(TextField), 'Another');
    await tester.pump(const Duration(milliseconds: 450));
    await tester.pumpAndSettle();
    expect(find.text('Another place'), findsOneWidget);
    await swipe(-110, 2);
    expect(find.byType(DestinationMapScreen), findsOneWidget);
    await swipe(-110, 3);
    await swipe(-110, 4);
    expect(find.text('Travel guides & tips'), findsOneWidget);
    expect(find.byType(BackButton), findsOneWidget);
    await swipe(-110, 4); // No wrap at More.
    await tester.tap(find.byType(BackButton));
    await tester.pumpAndSettle();
    expect(selected(), 3);
    expect(find.text('Saved places'), findsOneWidget);
    await swipe(110, 2);
    await swipe(110, 1);
    expect(find.text('Another'), findsOneWidget);
    // Tapping More from a nonadjacent tab restores that actual tab.
    await tester.tap(find.descendant(of: nav, matching: find.text('More')));
    await tester.pumpAndSettle();
    expect(selected(), 4);
    await tester.tap(find.byType(BackButton));
    await tester.pumpAndSettle();
    expect(selected(), 1);
    expect(find.text('Another'), findsOneWidget);
    expect(find.byType(BackButton), findsNothing);
    await swipe(110, 0);
  });

  testWidgets('Map search keeps its input connection when keyboard opens',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = AppPreferences(await SharedPreferences.getInstance());
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(320, 750);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetViewInsets);
    await tester.pumpWidget(ProviderScope(
      overrides: [
        preferencesProvider.overrideWith((_) => prefs),
        apiProvider.overrideWithValue(_SampleApi()),
        mapTilesProvider.overrideWithValue(false),
      ],
      child: const GhumnaJaunApp(),
    ));
    await tester.pumpAndSettle();
    final nav = find.byType(NavigationBar);
    await tester.tap(find.descendant(of: nav, matching: find.text('Map')));
    await tester.pumpAndSettle();

    final field = find.descendant(
        of: find.byType(DestinationMapScreen),
        matching: find.byType(TextField));
    final editable =
        find.descendant(of: field, matching: find.byType(EditableText));
    await tester.tap(field);
    await tester.pump();
    final originalState = tester.state<EditableTextState>(editable);
    expect(tester.testTextInput.isVisible, isTrue);
    expect(tester.widget<EditableText>(editable).focusNode.hasFocus, isTrue);

    // A real Android keyboard changes viewInsets after input has gained focus.
    tester.view.viewInsets = const FakeViewPadding(bottom: 380);
    await tester.pumpAndSettle();
    expect(find.text('Find places on the map'), findsNothing);
    expect(tester.state<EditableTextState>(editable), same(originalState));
    expect(tester.widget<EditableText>(editable).focusNode.hasFocus, isTrue);
    expect(tester.testTextInput.isVisible, isTrue);
    // Use the open connection; do not re-focus via tester.enterText.
    tester.testTextInput.enterText('Another');
    await tester.pumpAndSettle();
    expect(find.text('Another place'), findsOneWidget);
    expect(find.text('Example place'), findsNothing);
    expect(tester.widget<EditableText>(editable).focusNode.hasFocus, isTrue);

    tester.view.resetViewInsets();
    await tester.pumpAndSettle();
    expect(tester.state<EditableTextState>(editable), same(originalState));
    expect(tester.widget<EditableText>(editable).controller.text, 'Another');
    expect(tester.takeException(), isNull);
  });

  testWidgets('Map header hides on list scroll and returns on reverse scroll',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = AppPreferences(await SharedPreferences.getInstance());
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(390, 844);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    await tester.pumpWidget(ProviderScope(
      overrides: [
        preferencesProvider.overrideWith((_) => prefs),
        apiProvider.overrideWithValue(_LongCatalogApi()),
        mapTilesProvider.overrideWithValue(false),
      ],
      child: const GhumnaJaunApp(),
    ));
    await tester.pumpAndSettle();
    final nav = find.byType(NavigationBar);
    await tester.tap(find.descendant(of: nav, matching: find.text('Map')));
    await tester.pumpAndSettle();
    final scroll = find.byKey(const ValueKey('map-scroll-view'));
    final header = find.byKey(const ValueKey('map-header-content'));
    final map = find.byType(FlutterMap);
    final mapState = tester.state(map);
    final scrollController = tester.widget<CustomScrollView>(scroll).controller!;
    final mapController = tester.widget<FlutterMap>(map).mapController!;
    final viewport = tester.getRect(scroll);
    final initialHeader = tester.getRect(header);
    expect(initialHeader.top, closeTo(viewport.top, 1));
    // Dragging the map pans it instead of collapsing the page header.
    final cameraBefore = mapController.camera.center;
    await tester.drag(map, const Offset(0, -65));
    await tester.pumpAndSettle();
    expect(mapController.camera.center, isNot(cameraBefore));
    expect(scrollController.offset, closeTo(0, 1));
    final cameraAfter = mapController.camera.center;
    // The result list and header are one scroll view; scrolling into the
    // directory frees the entire screen under the fixed app bar.
    await tester.dragFrom(
        tester.getCenter(find.byKey(const ValueKey('map-result-1'))),
        const Offset(0, -650));
    await tester.pumpAndSettle();
    expect(scrollController.offset, greaterThan(initialHeader.height));
    expect(header, findsNothing); // The sliver is not in the paint viewport.
    expect(find.byKey(const ValueKey('map-header-content'), skipOffstage: false),
        findsOneWidget); // It remains mounted and keeps the map camera.
    expect(tester.widget<NavigationBar>(nav).selectedIndex, 2);
    // A reversal reveals the header without returning all the way to the
    // top of the list or resetting the map camera.
    await tester.dragFrom(Offset(viewport.center.dx, viewport.bottom - 50),
        const Offset(0, 120));
    await tester.pumpAndSettle();
    expect(tester.getRect(header).top, closeTo(viewport.top, 2));
    expect(scrollController.offset, greaterThan(0));
    expect(tester.state(map), same(mapState));
    expect(mapController.camera.center, cameraAfter);
    expect(tester.takeException(), isNull);
  });

  testWidgets(
      'page swipes navigate while map gestures and scrolling stay local',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = AppPreferences(await SharedPreferences.getInstance());
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(390, 844);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    await tester.pumpWidget(ProviderScope(
      overrides: [
        preferencesProvider.overrideWith((_) => prefs),
        apiProvider.overrideWithValue(_SampleApi()),
        mapTilesProvider.overrideWithValue(false),
        nearbyLocationProvider.overrideWithValue(_FakeLocation()),
      ],
      child: const GhumnaJaunApp(),
    ));
    await tester.pumpAndSettle();
    final nav = find.byType(NavigationBar);
    int selected() => tester.widget<NavigationBar>(nav).selectedIndex;
    Future<void> dragAt(Offset start, Offset delta, int expected) async {
      await tester.dragFrom(start, delta);
      await tester.pumpAndSettle();
      expect(selected(), expected);
      expect(tester.takeException(), isNull);
    }

    // Actual content rather than the navigation bar. A finger moving
    // left advances one tab; a finger moving right goes back one tab.
    await dragAt(const Offset(100, 300), const Offset(130, 0), 0);
    await dragAt(const Offset(260, 300), const Offset(-130, 0), 1);
    await dragAt(const Offset(100, 480), const Offset(130, 0), 0);
    await dragAt(const Offset(260, 300), const Offset(-130, 0), 1);
    await dragAt(const Offset(260, 480), const Offset(-130, 0), 2);
    final map = find.byType(FlutterMap);
    expect(map, findsOneWidget);
    final controller = tester.widget<FlutterMap>(map).mapController!;
    final before = controller.camera.center;
    await dragAt(tester.getCenter(map), const Offset(100, 0), 2);
    expect(controller.camera.center, isNot(before));

    final mapResult = find.byKey(const ValueKey('map-result-1'));
    await dragAt(tester.getCenter(mapResult) + const Offset(60, 0),
        const Offset(-125, 0), 3);
    await dragAt(const Offset(260, 300), const Offset(-130, 0), 4);
    await dragAt(const Offset(260, 320), const Offset(-130, 0), 4);
    await dragAt(const Offset(100, 320), const Offset(130, 0), 3);
    await dragAt(const Offset(100, 300), const Offset(130, 0), 2);
    await dragAt(tester.getCenter(mapResult) - const Offset(60, 0),
        const Offset(125, 0), 1);
    await dragAt(const Offset(175, 480), const Offset(0, -200), 1);
    await dragAt(const Offset(100, 480), const Offset(130, 0), 0);
  });

  testWidgets(
      'Explore grid/list, filters, search, and saved places are functional',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = AppPreferences(await SharedPreferences.getInstance());
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(390, 844);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    await tester.pumpWidget(ProviderScope(
      overrides: [
        preferencesProvider.overrideWith((_) => prefs),
        apiProvider.overrideWithValue(_SampleApi()),
        mapTilesProvider.overrideWithValue(false),
        nearbyLocationProvider.overrideWithValue(_FakeLocation()),
      ],
      child: const GhumnaJaunApp(),
    ));
    await tester.pumpAndSettle();
    final nav = find.byType(NavigationBar);
    Future<void> tapTab(String label) async {
      await tester.tap(find.descendant(of: nav, matching: find.text(label)));
      await tester.pumpAndSettle();
    }

    await tapTab('Explore');
    expect(find.text('2 places'), findsOneWidget);
    expect(
        tester
            .widgetList<DestinationCard>(find.byType(DestinationCard))
            .every((card) => card.compact),
        isTrue);
    await tester.tap(find.byTooltip('List view'));
    await tester.pumpAndSettle();
    expect(
        tester
            .widgetList<DestinationCard>(find.byType(DestinationCard))
            .every((card) => !card.compact),
        isTrue);
    await tester.tap(find.text('Place type'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Temple').last);
    await tester.pumpAndSettle();
    expect(find.text('1 place'), findsOneWidget);
    expect(find.text('Example place'), findsOneWidget);
    await tester.tap(find.text('Clear filters'));
    await tester.pumpAndSettle();
    tester.view.viewInsets = const FakeViewPadding(bottom: 420);
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
    tester.view.resetViewInsets();
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField), 'Another');
    await tester.pump(const Duration(milliseconds: 450));
    await tester.pumpAndSettle();
    expect(find.text('Another place'), findsOneWidget);
    await tester.tap(find.byTooltip('Save destination'));
    await tester.pumpAndSettle();
    await tapTab('Saved');
    expect(find.text('Another place'), findsOneWidget);
    expect(prefs.saved.single.title, 'Another place');
    await tester.tap(find.byTooltip('Remove saved destination'));
    await tester.pumpAndSettle();
    expect(find.text('Explore destinations'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}
