import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:ghumnajaun/core/preferences.dart';
import 'package:ghumnajaun/core/theme.dart';
import 'package:ghumnajaun/core/widgets.dart';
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
      'url': 'https://ghumnajaun.com/destination/sample/',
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
    expect(find.byType(SocialShareActions), findsOneWidget);
    expect(find.byTooltip('Facebook'), findsOneWidget);
    expect(find.text('Facebook'), findsNothing);
    expect(find.byTooltip('WhatsApp'), findsOneWidget);
    expect(find.text('WhatsApp'), findsNothing);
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
  testWidgets('visitor information panel has 16px separation from its note',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = AppPreferences(await SharedPreferences.getInstance());
    final guide = Destination.fromJson({
      'id': 1,
      'title': 'Four Binayak Ganesh Temples',
      'language': 'en',
      'guide': {
        'quick_info': [
          {
            'quick_info_label': 'Trip type',
            'quick_info_value': 'Religious, cultural and heritage pilgrimage'
          }
        ],
        'quick_info_note':
            '<p>Facilities such as parking and toilets vary by temple.</p>',
      }
    });
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(320, 750);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    for (final brightness in Brightness.values) {
      await tester.pumpWidget(ProviderScope(
        overrides: [
          preferencesProvider.overrideWith((_) => prefs),
          apiProvider.overrideWithValue(_GuideApi(guide)),
          localPreviewProvider.overrideWithValue(true),
        ],
        child: MaterialApp(
          theme: appTheme(brightness: brightness),
          home: GuideScreen(initial: guide),
        ),
      ));
      await tester.pumpAndSettle();
      final panel = find.byKey(const ValueKey('quick-info-panel'));
      final note = find.byWidgetPredicate((w) =>
          w is GuideHtml && w.data.contains('Facilities such as parking'));
      await tester.ensureVisible(note);
      await tester.pumpAndSettle();
      expect(tester.getTopLeft(note).dy - tester.getBottomLeft(panel).dy,
          greaterThanOrEqualTo(16));
      expect(tester.takeException(), isNull);
    }
  });
  testWidgets('guide intros, card rows, visit notes and FAQs share block gaps',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = AppPreferences(await SharedPreferences.getInstance());
    final guide = Destination.fromJson({
      'id': 2,
      'title': 'Spacing check',
      'language': 'en',
      'guide': {
        'activities_intro': '<p>Choose an activity.</p>',
        'activities': [
          {
            'activity_title': 'Walk',
            'activity_description': '<p>Walk along the trail.</p>'
          },
          {
            'activity_title': 'Picnic',
            'activity_description': '<p>Enjoy the scenery.</p>'
          },
        ],
        'visit_notes': '<p>Plan ahead.</p>',
        'facilities': '<p>Bring drinking water.</p>',
        'faqs': [
          {
            'faq_question': 'When can I visit?',
            'faq_answer': '<p>Check opening hours.</p>'
          },
          {
            'faq_question': 'What should I bring?',
            'faq_answer': '<p>Bring a water bottle.</p>'
          },
        ],
      },
    });
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(390, 844);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    await tester.pumpWidget(ProviderScope(
      overrides: [
        preferencesProvider.overrideWith((_) => prefs),
        apiProvider.overrideWithValue(_GuideApi(guide)),
        localPreviewProvider.overrideWithValue(true),
      ],
      child: MaterialApp(theme: appTheme(), home: GuideScreen(initial: guide)),
    ));
    await tester.pumpAndSettle();
    Finder rich(String text) =>
        find.byWidgetPredicate((w) => w is GuideHtml && w.data.contains(text));
    final first = find.byKey(const ValueKey('activities-card-0'));
    final second = find.byKey(const ValueKey('activities-card-1'));
    await tester.ensureVisible(first);
    await tester.pumpAndSettle();
    expect(
        tester.getTopLeft(first).dy -
            tester.getBottomLeft(rich('Choose an activity.')).dy,
        greaterThanOrEqualTo(AppSpacing.block));
    expect(tester.getTopLeft(second).dy - tester.getBottomLeft(first).dy,
        closeTo(AppSpacing.block, .01));
    await tester.ensureVisible(rich('Bring drinking water.'));
    await tester.pumpAndSettle();
    expect(
        tester.getTopLeft(rich('Bring drinking water.')).dy -
            tester.getBottomLeft(rich('Plan ahead.')).dy,
        greaterThanOrEqualTo(AppSpacing.block));
    final faqs = find.byType(GuideFaqTile);
    await tester.ensureVisible(faqs.first);
    await tester.pumpAndSettle();
    expect(
        tester.getTopLeft(faqs.last).dy - tester.getBottomLeft(faqs.first).dy,
        closeTo(AppSpacing.block, .01));
    await tester.tap(find.text('When can I visit?'));
    await tester.pumpAndSettle();
    expect(
        find.text('Check opening hours.', findRichText: true), findsOneWidget);
    expect(
        tester.getTopLeft(rich('Check opening hours.')).dy -
            tester.getBottomLeft(find.text('When can I visit?')).dy,
        greaterThanOrEqualTo(AppSpacing.compact));
    expect(tester.takeException(), isNull);
  });
}
