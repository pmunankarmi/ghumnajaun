import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:ghumnajaun/core/preferences.dart';
import 'package:ghumnajaun/core/theme.dart';
import 'package:ghumnajaun/features/guide.dart';
import 'package:ghumnajaun/features/photo_viewer.dart';
import 'package:ghumnajaun/models/destination.dart';
import 'package:ghumnajaun/services/destination_api.dart';
import 'package:shared_preferences/shared_preferences.dart';

class _GuideApi extends DestinationApi {
  _GuideApi(this.record);
  final Destination record;
  @override
  Future<Destination> destination(int id) async => record;
  @override
  Future<PhotoRecord?> mediaPhoto(int id) async => PhotoRecord(
        url: Uri.parse(
            'https://local-preview.invalid/media/karya-binayak-img-9140.jpg'),
        fullUrl: Uri.parse(
            'https://local-preview.invalid/media/karya-binayak-img-9140.jpg'),
        author: 'Ghumna Jaun',
        alt: 'Sample photo $id',
      );
}

void main() {
  testWidgets(
      'guide jump menu hides absent sections and retains transport order and gallery controls',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final preferences = AppPreferences(await SharedPreferences.getInstance());
    final guide = Destination.fromJson({
      'id': 1,
      'title': 'Sample destination',
      'language': 'en',
      'guide': {
        'card_label': 'Lalitpur · Temple',
        'destination_description': '<p>Sample guide.</p>',
        'transport_heading': 'Custom transport heading',
        'transport_first': 'motorcycle',
        'motorcycle': '<p>Sample motorcycle information.</p>',
        'motorcycle_heading': 'Motorcycle option',
        'bus': '<p>Sample bus information.</p>',
        'car': '<p>Sample car information.</p>',
        'transport_tips': '<p>Sample travel tips.</p>',
        'transport_tips_heading': 'Transport tips heading',
        'gallery': [100, 101],
      },
    });
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(390, 844);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    await tester.pumpWidget(ProviderScope(
      overrides: [
        preferencesProvider.overrideWith((_) => preferences),
        apiProvider.overrideWithValue(_GuideApi(guide)),
        localPreviewProvider.overrideWithValue(true),
      ],
      child: MaterialApp(theme: appTheme(), home: GuideScreen(initial: guide)),
    ));
    await tester.pumpAndSettle();
    expect(find.text('Find on map'), findsOneWidget);
    await tester.tap(find.text('Sections'));
    await tester.pumpAndSettle();
    final sheet = find.byType(BottomSheet);
    expect(
        find.descendant(of: sheet, matching: find.text('Best Time to Visit')),
        findsNothing);
    final transport = find.descendant(
        of: sheet, matching: find.text('Custom transport heading'));
    expect(transport, findsOneWidget);
    await tester.tap(transport);
    await tester.pumpAndSettle();
    expect(tester.getTopLeft(find.text('Motorcycle option')).dy,
        lessThan(tester.getTopLeft(find.text('By bus')).dy));
    expect(tester.getTopLeft(find.text('Transport tips heading')).dy,
        lessThan(tester.getTopLeft(find.text('Petrol pumps')).dy));
    await tester.tap(find.text('Sections'));
    await tester.pumpAndSettle();
    await tester
        .tap(find.descendant(of: sheet, matching: find.text('Photo gallery')));
    await tester.pumpAndSettle();
    final all = find.text('View all 2 photos');
    await tester.ensureVisible(all);
    await tester.tap(all);
    await tester.pumpAndSettle();
    expect(find.byType(PhotoViewer), findsOneWidget);
    expect(find.text('1 / 2'), findsWidgets);
    // Credits are preserved but no photographer name is printed on the
    // default photo view; the user can explicitly open the attribution panel.
    expect(find.text('Ghumna Jaun'), findsNothing);
    await tester.tap(find.text('Photo credits'));
    await tester.pumpAndSettle();
    expect(find.text('Ghumna Jaun'), findsOneWidget);
    await tester.tapAt(const Offset(10, 20));
    await tester.pumpAndSettle();
    expect(find.text('Ghumna Jaun'), findsNothing);
    await tester.tap(find.byTooltip('Next photo'));
    await tester.pumpAndSettle();
    expect(find.text('2 / 2'), findsWidgets);
    expect(tester.takeException(), isNull);
  });
  testWidgets('stop cards have visible image and heading gaps at narrow width',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = AppPreferences(await SharedPreferences.getInstance());
    final guide = Destination.fromJson({
      'id': 1,
      'title': 'Temple guide',
      'language': 'en',
      'guide': {
        'stops': [
          {
            'stop_title': 'Surya Binayak Temple, Bhaktapur',
            'stop_description':
                '<p>A comfortable description with space to read.</p>',
            'stop_image': 100
          }
        ]
      }
    });
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(320, 750);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    await tester.pumpWidget(ProviderScope(
        overrides: [
          preferencesProvider.overrideWith((_) => prefs),
          apiProvider.overrideWithValue(_GuideApi(guide)),
          localPreviewProvider.overrideWithValue(true),
        ],
        child:
            MaterialApp(theme: appTheme(), home: GuideScreen(initial: guide))));
    await tester.pumpAndSettle();
    final title = find.text('Surya Binayak Temple, Bhaktapur');
    await tester.ensureVisible(title);
    await tester.pumpAndSettle();
    final heading = tester.widget<Text>(title);
    expect(heading.style!.fontSize, greaterThanOrEqualTo(21));
    final photo = find.byType(AttachmentImage);
    expect(tester.getTopLeft(title).dy - tester.getBottomLeft(photo).dy,
        greaterThanOrEqualTo(18));
    final body = find.byWidgetPredicate(
        (w) => w is GuideHtml && w.data.contains('comfortable description'));
    expect(tester.getTopLeft(body).dy - tester.getBottomLeft(title).dy,
        greaterThanOrEqualTo(12));
    expect(tester.takeException(), isNull);
  });
}
