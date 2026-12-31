import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:ghumnajaun/core/theme.dart';
import 'package:ghumnajaun/core/widgets.dart';
import 'package:ghumnajaun/features/guide.dart';

void main() {
  test('photo decode dimensions follow the display and avoid huge bitmaps', () {
    expect(photoDecodeWidth(150, 3), 512);
    expect(photoDecodeWidth(360, 3), 1280);
    expect(photoDecodeWidth(900, 3), 1536);
    expect(photoDecodeWidth(50, 1), 256);
  });

  test('short lists and larger text keep an appropriate responsive width', () {
    expect(peekCardWidth(340, 1, 1), 340);
    expect(peekCardWidth(340, 2, 1), 165);
    expect(peekCardWidth(340, 3, 1.5), 264);
    expect(peekCardWidth(340, 0, 1), 0);
  });

  for (final width in [320.0, 390.0, 500.0, 768.0, 1024.0]) {
    testWidgets(
      'visit facts scroll with a quarter-card peek at ${width.toInt()}px',
      (tester) async {
        tester.view.devicePixelRatio = 1;
        tester.view.physicalSize = Size(width, 750);
        addTearDown(tester.view.resetPhysicalSize);
        addTearDown(tester.view.resetDevicePixelRatio);
        await tester.pumpWidget(
          MaterialApp(
            theme: appTheme(),
            home: const Scaffold(
              body: Padding(
                padding: EdgeInsets.all(20),
                child: Align(
                  alignment: Alignment.topLeft,
                  child: GuideFactsCarousel(
                    facts: [
                      {
                        'fact_label': 'Outing',
                        'fact_value': 'Pilgrimage circuit',
                        'fact_note': 'Four stops across the valley',
                      },
                      {
                        'fact_label': 'Visiting',
                        'fact_value': 'Check local access',
                      },
                      {
                        'fact_label': 'Visit plan',
                        'fact_value': 'See places to visit',
                      },
                    ],
                  ),
                ),
              ),
            ),
          ),
        );
        await tester.pumpAndSettle();
        final first = find.byKey(const ValueKey('guide-fact-0'));
        final second = find.byKey(const ValueKey('guide-fact-1'));
        final third = find.byKey(const ValueKey('guide-fact-2'));
        expect(tester.getSize(first).height, tester.getSize(second).height);
        expect(tester.getSize(first).height, tester.getSize(third).height);
        expect(tester.getTopLeft(first).dy, tester.getTopLeft(third).dy);
        final viewport = tester.getRect(
          find.byKey(const ValueKey('guide-facts-carousel')),
        );
        final thirdRect = tester.getRect(third);
        expect(
          (viewport.right - thirdRect.left) / thirdRect.width,
          closeTo(0.25, 0.01),
        );
        final initialX = thirdRect.left;
        await tester.drag(
          find.byKey(const ValueKey('guide-facts-carousel')),
          Offset(-width * 0.45, 0),
        );
        await tester.pumpAndSettle();
        expect(tester.getTopLeft(third).dx, lessThan(initialX));
        expect(tester.getTopRight(third).dx, lessThanOrEqualTo(width - 19));
        expect(tester.takeException(), isNull);
      },
    );
  }
}
