import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:ghumnajaun/core/preferences.dart';
import 'package:ghumnajaun/core/theme.dart';
import 'package:ghumnajaun/core/widgets.dart';
import 'package:ghumnajaun/features/guide.dart';

void main() {
  for (final brightness in [Brightness.light, Brightness.dark]) {
    testWidgets('WordPress floated photo fills the content in $brightness mode', (
      tester,
    ) async {
      final wrapper = brightness == Brightness.light ? 'figure' : 'div';
      final caption = brightness == Brightness.light ? 'figcaption' : 'p';
      await tester.pumpWidget(
        ProviderScope(
          overrides: [localPreviewProvider.overrideWithValue(true)],
          child: MaterialApp(
            theme: appTheme(brightness: brightness),
            home: Scaffold(
              body: Align(
                alignment: Alignment.topLeft,
                child: SizedBox(
                  width: 320,
                  child: GuideHtml(
                    data:
                        '<h3>Post Office</h3>'
                        '<$wrapper class="wp-caption alignleft" style="float:left;width:50%;margin:40px 0;height:420px">'
                        '<img src="https://local-preview.invalid/media/karya-binayak-img-9140.jpg" '
                        'alt="Photo" width="240" height="240" style="width:240px;height:240px">'
                        '<$caption class="wp-caption-text">Original caption</$caption></$wrapper>'
                        '<p>Children can experience the post office.</p>',
                  ),
                ),
              ),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();
      final photo = find.byType(DestinationPhoto);
      expect(photo, findsOneWidget);
      expect(tester.getSize(photo).width, closeTo(320, 1));
      final clip = find.ancestor(of: photo, matching: find.byType(ClipRRect));
      expect(clip, findsOneWidget);
      expect(
        tester.widget<ClipRRect>(clip).borderRadius,
        BorderRadius.circular(12),
      );
      // Asset decoding uses real async work; wait for its native dimensions
      // before measuring the rendered photo rather than its loading frame.
      await tester.runAsync(() async {
        await precacheImage(
          const AssetImage('assets/demo/karya-binayak-img-9140.jpg'),
          tester.element(photo),
        );
      });
      await tester.pumpAndSettle();
      final image = find.descendant(of: photo, matching: find.byType(Image));
      expect(image, findsOneWidget);
      expect(tester.getSize(image).width, closeTo(320, 1));
      expect(tester.getSize(image).height, closeTo(180, 1));
      expect(tester.widget<Image>(image).fit, BoxFit.fitWidth);
      expect(
        find.textContaining('Original caption', findRichText: true),
        findsWidgets,
      );
      expect(tester.takeException(), isNull);
    });
  }
}
