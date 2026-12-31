import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:ghumnajaun/core/theme.dart';
import 'package:ghumnajaun/core/social_icons.dart';
import 'package:ghumnajaun/core/widgets.dart';

void main() {
  testWidgets('Share actions are icon-only with accessible 48dp targets', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: appTheme(),
        home: Scaffold(
          body: SocialShareActions(
            url: Uri.parse('https://ghumnajaun.com/destination/example/'),
            title: 'Example',
            lang: 'en',
          ),
        ),
      ),
    );
    expect(find.byType(IconButton), findsNWidgets(4));
    expect(find.byType(SocialBrandIcon), findsNWidgets(2));
    final brands = tester.widgetList<SocialBrandIcon>(find.byType(SocialBrandIcon));
    expect(brands.map((icon) => icon.brand), [SocialBrand.facebook, SocialBrand.whatsapp]);
    for (final label in ['Facebook', 'WhatsApp', 'Copy link', 'Share']) {
      final button = find.byTooltip(label);
      expect(button, findsOneWidget);
      expect(find.text(label), findsNothing);
      expect(tester.getSize(button).width, greaterThanOrEqualTo(48));
      expect(tester.getSize(button).height, greaterThanOrEqualTo(48));
    }
  });

  test('social sharing preserves canonical URLs and multilingual titles', () {
    final url = Uri.parse(
      'https://ghumnajaun.com/ne/destination/temple/?a=1&b=2',
    );
    const title = 'घुम्न जाऔँ & travel';
    final facebook = facebookShareUrl(url);
    expect(facebook.host, 'www.facebook.com');
    expect(facebook.queryParameters['u'], url.toString());
    final whatsapp = whatsappShareUrl(url, title);
    expect(whatsapp.host, 'wa.me');
    expect(whatsapp.queryParameters['text'], '$title\n$url');
  });
}
