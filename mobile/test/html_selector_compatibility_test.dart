import 'package:flutter_html/flutter_html.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:html/parser.dart' as html;

void main() {
  test('rich guide CSS selectors match using the current html parser', () {
    final document = html.parse(
      '<main id="guide"><p class="notice">Notice</p><p>Other</p></main>',
    );
    final element = document.querySelector('p.notice')!;
    final styled = StyledElement(node: element, style: Style());
    expect(styled.matchesSelector('p.notice'), isTrue);
    expect(styled.matchesSelector('#guide > p.notice'), isTrue);
    expect(styled.matchesSelector('p.other'), isFalse);
    expect(styled.matchesSelector('p['), isFalse);
  });
}
