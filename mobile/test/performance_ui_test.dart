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

  testWidgets('visit facts scroll horizontally in a row of equal heights', (
    tester,
  ) async {
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(320, 750);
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
    final initialX = tester.getTopLeft(third).dx;
    await tester.drag(
      find.byKey(const ValueKey('guide-facts-carousel')),
      const Offset(-250, 0),
    );
    await tester.pumpAndSettle();
    expect(tester.getTopLeft(third).dx, lessThan(initialX));
    expect(tester.getTopRight(third).dx, lessThanOrEqualTo(301));
    expect(tester.takeException(), isNull);
  });
}
