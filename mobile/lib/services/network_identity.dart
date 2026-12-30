import 'package:flutter/foundation.dart';

/// Identify the native client honestly. The live site rejects the default
/// Dart HTTP user-agent for both REST requests and public media. Browsers
/// manage their own User-Agent; adding one on web would break CORS image loads.
String get nativeAppUserAgent {
  final platform = switch (defaultTargetPlatform) {
    TargetPlatform.android => 'Android',
    TargetPlatform.iOS => 'iOS',
    _ => defaultTargetPlatform.name,
  };
  return 'GhumnaJaun/0.9.1 ($platform; travel guide)';
}

Map<String, String> get nativeRequestHeaders =>
    kIsWeb ? const {} : {'User-Agent': nativeAppUserAgent};

Map<String, String>? get nativeImageHeaders =>
    kIsWeb ? null : nativeRequestHeaders;
