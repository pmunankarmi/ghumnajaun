import 'package:html/parser.dart' as html;

Map<String, dynamic> jsonMap(Object? value) =>
    value is Map ? Map<String, dynamic>.from(value) : <String, dynamic>{};

String stringValue(Object? value) => value is String
    ? value.trim()
    : value is num
        ? value.toString()
        : '';

String plainText(Object? value) {
  final text = stringValue(value);
  // Card titles, subtitles and image alt text are usually already plain.
  return text.contains('<') || text.contains('&')
      ? html.parseFragment(text).text?.trim() ?? ''
      : text;
}

int? intValue(Object? value) => int.tryParse(stringValue(value));

Uri? webUri(Object? value, {Uri? base}) {
  final raw = stringValue(value);
  if (raw.isEmpty) return null;
  final parsed = Uri.tryParse(raw);
  if (parsed == null) return null;
  var uri = base == null ? parsed : base.resolveUri(parsed);
  // Legacy WordPress upload URLs can retain HTTP after an HTTPS migration.
  // Upgrade only our own site; never relax Android cleartext protections.
  if (uri.scheme == 'http' &&
      const {'ghumnajaun.com', 'www.ghumnajaun.com'}.contains(uri.host)) {
    uri = uri.replace(scheme: 'https');
  }
  return (uri.scheme == 'https' || uri.scheme == 'http') && uri.host.isNotEmpty
      ? uri
      : null;
}

class Destination {
  Destination.fromJson(Map<String, dynamic> json)
      : raw = Map.unmodifiable(json),
        id = intValue(json['id']) ?? 0,
        title = plainText(json['title']),
        slug = stringValue(json['slug']),
        language = stringValue(json['language']),
        summary = stringValue(json['summary']),
        guide = jsonMap(json['guide']),
        image = jsonMap(json['image']),
        translations = jsonMap(json['translations']) {
    if (id <= 0 || title.isEmpty) {
      throw const FormatException('Invalid destination');
    }
  }

  final Map<String, dynamic> raw;
  final int id;
  final String title, slug, language, summary;
  final Map<String, dynamic> guide, image, translations;

  int get canonicalId => intValue(translations['en']) ?? id;
  int translationId(String lang) =>
      language == lang ? id : intValue(translations[lang]) ?? id;
  String get subtitle => plainText(guide['card_label']).isNotEmpty
      ? plainText(guide['card_label'])
      : plainText(guide['guide_location']);
  Uri? get url => webUri(raw['url']);
  int? get imageId {
    final id = intValue(image['id']);
    return id != null && id > 0 ? id : null;
  }

  Uri? get imageUrl => webUri(image['url']);
  String get imageAlt => plainText(image['alt']);
  String get imageCredit => plainText(image['author']);
  String get imageLicense => plainText(image['license']);
  Uri? get imageSource => webUri(image['source']);

  PhotoRecord? get primaryPhoto => imageUrl == null
      ? null
      : PhotoRecord(
          url: imageUrl!,
          fullUrl: imageUrl!,
          alt: imageAlt,
          author: imageCredit,
          license: imageLicense,
          source: imageSource,
        );

  double? get latitude => _coordinate('latitude', 90);
  double? get longitude => _coordinate('longitude', 180);
  double? _coordinate(String key, double limit) {
    final value = double.tryParse(stringValue(guide[key]));
    return value != null && value.isFinite && value.abs() <= limit
        ? value
        : null;
  }

  String text(String key) => stringValue(guide[key]);
  String heading(String key, String fallback) =>
      plainText(guide[key]).isEmpty ? fallback : plainText(guide[key]);

  List<Map<String, dynamic>> rows(String key) {
    final value = guide[key];
    return value is List
        ? value.whereType<Map>().map(jsonMap).toList()
        : const [];
  }

  List<int> get galleryIds {
    final value = guide['gallery'];
    return value is List
        ? value.map(intValue).whereType<int>().where((id) => id > 0).toList()
        : const [];
  }

  Uri? get directionsUrl {
    final lat = latitude, lng = longitude;
    final address = text('address');
    final target = lat != null && lng != null
        ? '$lat,$lng'
        : address.isNotEmpty
            ? address
            : null;
    if (target == null) return null;
    return Uri.https('www.google.com', '/maps/dir/', {
      'api': '1',
      'destination': target,
    });
  }

  /// A coordinate pin when available, otherwise an explicitly named search.
  /// This never invents a map pin for a destination without coordinates.
  Uri get mapSearchUrl {
    final lat = latitude, lng = longitude;
    final address = text('address');
    final query = lat != null && lng != null
        ? '$lat,$lng'
        : <String>[
            title,
            if (address.isNotEmpty)
              address
            else if (subtitle.isNotEmpty)
              subtitle,
            'Nepal',
          ].join(', ');
    return Uri.https('www.google.com', '/maps/search/', {
      'api': '1',
      'query': query,
    });
  }

  /// Keep the same saved ordering as the site, including motorcycle.
  List<String> get transportModes {
    const defaults = ['bus', 'car', 'motorcycle'];
    final first = text('transport_first');
    return defaults.contains(first)
        ? [first, ...defaults.where((mode) => mode != first)]
        : defaults;
  }

  Uri nearbyServiceSearchUrl(String service) => Uri.https(
        'www.google.com',
        '/maps/search/',
        {
          'api': '1',
          'query': '$service near ${mapSearchUrl.queryParameters['query']}',
        },
      );
}

/// Attribution is optional because not every public media endpoint exposes
/// the WordPress attachment's custom fields.
class PhotoRecord {
  const PhotoRecord({
    required this.url,
    required this.fullUrl,
    this.alt = '',
    this.author = '',
    this.license = '',
    this.caption = '',
    this.source,
  });
  final Uri url, fullUrl;
  final String alt, author, license, caption;
  final Uri? source;

  Map<String, dynamic> toOfflineJson() => {
        'url': url.toString(),
        'fullUrl': fullUrl.toString(),
        'alt': alt,
        'author': author,
        'license': license,
        'caption': caption,
        'source': source?.toString(),
      };

  static PhotoRecord? fromOfflineJson(Map<String, dynamic> data) {
    final url = webUri(data['url']);
    if (url == null) return null;
    return PhotoRecord(
        url: url,
        fullUrl: webUri(data['fullUrl']) ?? url,
        alt: plainText(data['alt']),
        author: plainText(data['author']),
        license: plainText(data['license']),
        caption: plainText(data['caption']),
        source: webUri(data['source']));
  }

  static PhotoRecord? fromMedia(Map<String, dynamic> data) {
    final sizes = jsonMap(jsonMap(data['media_details'])['sizes']);
    final full = webUri(data['source_url']);
    final large = webUri(jsonMap(sizes['large'])['source_url']) ?? full;
    if (large == null) return null;
    final acf = jsonMap(data['acf']);
    return PhotoRecord(
      url: large,
      fullUrl: full ?? large,
      alt: plainText(data['alt_text']),
      caption: plainText(jsonMap(data['caption'])['rendered']),
      author: plainText(acf['photo_author']),
      license: plainText(acf['photo_license']),
      source: webUri(acf['photo_source']),
    );
  }
}

class DestinationPage {
  const DestinationPage(this.items, this.page, this.totalPages);
  final List<Destination> items;
  final int page, totalPages;
  bool get hasMore => page < totalPages;
}

class RankedDestination {
  const RankedDestination(this.destination, this.views);
  final Destination destination;
  final int views;
}

class FilterTerm {
  const FilterTerm(this.slug, this.name);
  final String slug, name;
  factory FilterTerm.fromJson(Map<String, dynamic> json) =>
      FilterTerm(stringValue(json['slug']), plainText(json['name']));
}
