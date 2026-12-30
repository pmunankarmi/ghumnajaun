import 'package:flutter_test/flutter_test.dart';
import 'package:ghumnajaun/core/widgets.dart';

void main() {
  test('social sharing preserves canonical URLs and multilingual titles', () {
    final url =
        Uri.parse('https://ghumnajaun.com/ne/destination/temple/?a=1&b=2');
    const title = 'घुम्न जाऔँ & travel';
    final facebook = facebookShareUrl(url);
    expect(facebook.host, 'www.facebook.com');
    expect(facebook.queryParameters['u'], url.toString());
    final whatsapp = whatsappShareUrl(url, title);
    expect(whatsapp.host, 'wa.me');
    expect(whatsapp.queryParameters['text'], '$title\n$url');
  });
}
