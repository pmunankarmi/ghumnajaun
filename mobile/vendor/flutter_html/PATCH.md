# Local compatibility patch

This is the library source of the MIT-licensed `flutter_html` 3.0.0
package already downloaded by Dart pub. See LICENSE, README and CHANGELOG
for the original notices and attribution.

Only `lib/src/tree/styled_element.dart` differs from the downloaded
library. The old `qs.matches(element, selector)` helper was removed by
`html` 0.15.7. Parse the selector with csslib and use the existing
`SelectorEvaluator.matches` method instead, preserving error checking and
the same evaluation semantics. No changes to the HTML or CSS output are
intended. The patch keeps the newer HTML parser, including bug and security
fixes, rather than downgrading it.

Once an upstream flutter_html release supports the current html package,
replace the local path dependency and rerun the application tests.
