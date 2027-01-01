import 'package:dio/dio.dart';

import '../models/destination.dart';
import '../models/app_notification.dart';
import '../models/blog_article.dart';
import 'network_identity.dart';

class DestinationApi {
  DestinationApi({Dio? client, String? siteUrl})
      : _dio = client ??
            Dio(
              BaseOptions(
                baseUrl: _apiBase(siteUrl),
                connectTimeout: const Duration(seconds: 12),
                receiveTimeout: const Duration(seconds: 30),
                headers: {
                  'Accept': 'application/json',
                  ...nativeRequestHeaders
                },
              ),
            );

  static String _apiBase(String? siteUrl) {
    final origin = siteUrl ??
        const String.fromEnvironment(
          'GJ_SITE_URL',
          defaultValue: 'https://ghumnajaun.com',
        );
    return '${origin.replaceFirst(RegExp(r'/+$'), '')}/wp-json/';
  }

  final Dio _dio;

  Future<List<Destination>>? _englishDirectory;
  DateTime? _directoryExpiry;
  final Set<String> _missingFromDirectory = {};
  final Map<int, (Destination, DateTime)> _rankedDetails = {};

  /// Resolve the website's title-keyed Jetpack totals to canonical English
  /// records, then use Polylang's linked IDs for Nepali. The small directory
  /// request omits full guide bodies; only the selected six are downloaded.
  Future<List<RankedDestination>> popularDestinations(String language) async {
    final response = await _dio.get<dynamic>('ghumnajaun/v1/destination-views');
    final totals = jsonMap(jsonMap(response.data)['counts']);
    final counts = <String, int>{};
    for (final entry in totals.entries) {
      final count = intValue(entry.value);
      if (count != null && count > 0) {
        counts[plainText(entry.key)] = count;
      }
    }
    if (counts.isEmpty) return [];
    final directory = await _canonicalDirectory();
    final titleToRecord = {for (final item in directory) item.title: item};
    final ordered = counts.entries.toList()
      ..sort((a, b) {
        final byViews = b.value.compareTo(a.value);
        // Preserve the server's order when totals match.
        return byViews != 0
            ? byViews
            : counts.keys
                .toList()
                .indexOf(a.key)
                .compareTo(counts.keys.toList().indexOf(b.key));
      });
    final selected = <(int, int)>[];
    for (final entry in ordered) {
      var record = titleToRecord[entry.key];
      // Date-based WordPress pages can overlap when records share dates or
      // cached pages come from different snapshots. Never skip a higher
      // Jetpack rank merely because its title was absent from that directory.
      if (record == null && !_missingFromDirectory.contains(entry.key)) {
        final response = await _dio.get<dynamic>(
          'ghumnajaun/v1/search',
          queryParameters: {
            'lang': 'en',
            'q': entry.key,
            'per_page': 10,
            '_fields': 'id,title,language,translations',
          },
        );
        if (response.data is List) {
          for (final row in response.data as List) {
            final candidate = Destination.fromJson(jsonMap(row));
            if (candidate.title == entry.key && candidate.language == 'en') {
              record = candidate;
              if (!directory.any((item) => item.id == candidate.id)) {
                directory.add(candidate);
              }
              break;
            }
          }
        }
        if (record == null) _missingFromDirectory.add(entry.key);
      }
      if (record == null) continue;
      final id = language == 'en'
          ? record.id
          : intValue(record.translations[language]);
      if (id == null || id <= 0) continue;
      selected.add((id, entry.value));
      if (selected.length == 6) break;
    }
    return Future.wait(selected.map((item) async {
      final now = DateTime.now();
      final cached = _rankedDetails[item.$1];
      final record = cached != null && now.isBefore(cached.$2)
          ? cached.$1
          : await destination(item.$1);
      _rankedDetails[item.$1] = (record, now.add(const Duration(minutes: 5)));
      return RankedDestination(record, item.$2);
    }));
  }

  Future<List<Destination>> _canonicalDirectory() async {
    final now = DateTime.now();
    final existing = _englishDirectory;
    if (existing != null && now.isBefore(_directoryExpiry!)) return existing;
    final future = _loadCanonicalDirectory();
    _missingFromDirectory.clear();
    _englishDirectory = future;
    _directoryExpiry = now.add(const Duration(minutes: 5));
    try {
      return await future;
    } catch (_) {
      if (identical(_englishDirectory, future)) {
        _englishDirectory = null;
        _directoryExpiry = null;
      }
      rethrow;
    }
  }

  Future<List<Destination>> _loadCanonicalDirectory() async {
    final result = <Destination>[];
    var page = 1;
    var hasMore = true;
    while (hasMore) {
      final response = await _dio.get<dynamic>(
        'ghumnajaun/v1/destinations',
        queryParameters: {
          'lang': 'en',
          'per_page': 50,
          'page': page,
          '_fields': 'id,title,language,translations',
        },
      );
      if (response.data is! List) {
        throw const FormatException('Expected a destination directory');
      }
      final items = (response.data as List)
          .map((row) => Destination.fromJson(jsonMap(row)))
          .toList();
      result.addAll(items);
      final totalPages =
          int.tryParse(response.headers.value('x-wp-totalpages') ?? '');
      hasMore = items.isNotEmpty &&
          (totalPages != null ? page < totalPages : items.length == 50);
      page++;
    }
    return result;
  }

  /// Public inbox of confirmed Facebook publications, never an arbitrary URL.
  Future<List<AppNotification>> notifications(String language) async {
    final response = await _dio.get<dynamic>(
      'ghumnajaun/v1/notifications',
      queryParameters: {'lang': language},
    );
    if (response.data is! List) {
      throw const FormatException('Expected a notification list');
    }
    final unique = <int, AppNotification>{};
    for (final row in response.data as List) {
      try {
        final item = AppNotification.fromJson(jsonMap(row));
        if (item.language == language) {
          unique.putIfAbsent(item.notificationId, () => item);
        }
      } on FormatException {
        // A malformed item should not prevent access to other updates.
      }
    }
    return unique.values.toList();
  }

  static const _blogFields =
      'id,date,link,title,excerpt,featured_media,_links,_embedded';
  static const _blogEmbed = 'wp:featuredmedia,wp:term';

  /// Public, read-only WordPress posts. Polylang filters by the chosen language.
  Future<BlogPage> blogArticles({
    required String language,
    int page = 1,
    int perPage = 10,
    String query = '',
  }) async {
    final response = await _dio.get<dynamic>(
      'wp/v2/posts',
      queryParameters: {
        'lang': language,
        'page': page,
        'per_page': perPage,
        'orderby': 'date',
        'order': 'desc',
        if (query.isNotEmpty) 'search': query,
        '_embed': _blogEmbed,
        '_fields': _blogFields,
      },
    );
    if (response.data is! List) {
      throw const FormatException('Expected an article list');
    }
    final items = (response.data as List)
        .map((row) => BlogArticle.fromJson(jsonMap(row)))
        .toList();
    final totalPages =
        int.tryParse(response.headers.value('x-wp-totalpages') ?? '') ??
            (items.length < perPage ? page : page + 1);
    return BlogPage(items, page, totalPages);
  }

  Future<BlogArticle> blogArticle(int id) async {
    final response = await _dio.get<dynamic>(
      'wp/v2/posts/$id',
      queryParameters: {
        '_embed': _blogEmbed,
        '_fields': '$_blogFields,content,acf',
      },
    );
    return BlogArticle.fromJson(jsonMap(response.data));
  }

  /// Map pins use an explicitly restricted public projection (no full guide
  /// bodies and no user location in the request). Fetch every published page.
  Future<List<Destination>> mapDirectory(String language) async {
    final records = <int, Destination>{};
    var page = 1;
    while (true) {
      final response = await _dio.get<dynamic>(
        'ghumnajaun/v1/destinations',
        queryParameters: {
          'lang': language,
          'page': page,
          'per_page': 50,
          '_fields':
              'id,title,language,translations,url,image,guide.latitude,guide.longitude,guide.address,guide.card_label,guide.guide_location',
        },
      );
      if (response.data is! List) {
        throw const FormatException('Expected a map directory');
      }
      final rows = (response.data as List)
          .map((row) => Destination.fromJson(jsonMap(row)))
          .toList();
      for (final item in rows) {
        records[item.id] = item;
      }
      final pages =
          int.tryParse(response.headers.value('x-wp-totalpages') ?? '');
      if (rows.isEmpty || (pages != null ? page >= pages : rows.length < 50)) {
        break;
      }
      page++;
    }
    return records.values.toList();
  }

  Future<DestinationPage> destinations({
    required String language,
    int page = 1,
    int perPage = 20,
    String query = '',
    String city = '',
    String type = '',
    String category = '',
    bool summaryOnly = false,
  }) async {
    final response = await _dio.get<dynamic>(
      'ghumnajaun/v1/destinations',
      queryParameters: {
        'lang': language,
        'page': page,
        'per_page': perPage,
        if (query.isNotEmpty) 'q': query,
        if (city.isNotEmpty) 'city': city,
        if (type.isNotEmpty) 'type': type,
        if (category.isNotEmpty) 'category': category,
        if (summaryOnly) '_fields':
            'id,title,slug,language,translations,url,summary,image,modified,'
            'guide.card_label,guide.guide_location,guide.latitude,guide.longitude,guide.address,'
            'guide.facts,guide.quick_info,guide.quick_info_heading,guide.quick_info_note,'
            'guide.destination_description,guide.about_heading,'
            'guide.important_notice_content,guide.important_notice_heading',
      },
    );
    if (response.data is! List) {
      throw const FormatException('Expected a destination list');
    }
    final objects = (response.data as List)
        .map((row) => Destination.fromJson(jsonMap(row)))
        .toList();
    final totalPages =
        int.tryParse(response.headers.value('x-wp-totalpages') ?? '') ??
            (objects.length < perPage ? page : page + 1);
    return DestinationPage(objects, page, totalPages);
  }

  Future<Destination> destination(int id) async {
    final response = await _dio.get<dynamic>('ghumnajaun/v1/destinations/$id');
    final record = Destination.fromJson(jsonMap(response.data));
    // Some WordPress responses omit the generated thumbnail even though the
    // attachment is valid. Recover its original/large image for the guide.
    final mediaId = record.imageId;
    if (record.imageUrl == null && mediaId != null) {
      final photo = await mediaPhoto(mediaId);
      if (photo != null) {
        return Destination.fromJson({
          ...record.raw,
          'image': {
            ...record.image,
            'url': photo.url.toString(),
            if (record.imageAlt.isEmpty) 'alt': photo.alt,
          },
        });
      }
    }
    return record;
  }

  Future<Map<String, List<FilterTerm>>> filters(String language) async {
    final response = await _dio.get<dynamic>(
      'ghumnajaun/v1/filters',
      queryParameters: {'lang': language},
    );
    final data = jsonMap(response.data);
    return {
      for (final key in ['place_city', 'place_type', 'outing'])
        key: _filterTerms(data[key]),
    };
  }

  // WordPress get_terms() can retain sparse PHP array indices after filtering
  // by language. JSON then contains an object with numeric keys, not an array.
  List<FilterTerm> _filterTerms(Object? value) {
    final Iterable<Object?> rows = switch (value) {
      List<dynamic> items => items,
      Map<dynamic, dynamic> items => items.values,
      _ => const [],
    };
    final seen = <String>{};
    return rows
        .whereType<Map>()
        .map((row) => FilterTerm.fromJson(jsonMap(row)))
        .where((term) =>
            term.slug.isNotEmpty && term.name.isNotEmpty && seen.add(term.slug))
        .toList();
  }

  final Map<int, Future<PhotoRecord?>> _media = {};
  Future<Uri?> mediaUrl(int id) async => (await mediaPhoto(id))?.url;
  Future<PhotoRecord?> mediaPhoto(int id) => _media.putIfAbsent(id, () async {
        try {
          final response = await _dio.get<dynamic>(
            'wp/v2/media/$id',
            queryParameters: {
              '_fields': 'source_url,media_details,alt_text,caption,acf'
            },
          );
          final data = jsonMap(response.data);
          final photo = PhotoRecord.fromMedia(data);
          if (photo == null) _media.remove(id);
          return photo;
        } catch (_) {
          _media.remove(id);
          return null;
        }
      });
}
