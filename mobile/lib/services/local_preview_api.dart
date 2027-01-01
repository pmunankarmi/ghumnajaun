import 'dart:convert';
import 'dart:math' as math;

import 'package:dio/dio.dart';
import 'package:flutter/services.dart';

import '../models/destination.dart';
import 'destination_api.dart';

const localPreviewHost = 'local-preview.invalid';

/// The reserved preview origin never makes an actual HTTP request. All paths
/// are resolved by this interceptor, including unsupported paths (404/405).
Future<DestinationApi> createLocalPreviewApi() async {
  final raw = jsonDecode(
    await rootBundle.loadString('assets/demo/fixtures.json'),
  );
  return DestinationApi(client: createLocalPreviewClient(jsonMap(raw)));
}

Dio createLocalPreviewClient(Map<String, dynamic> fixtures) {
  final records = (fixtures['destinations'] as List).map(jsonMap).toList();
  final media = jsonMap(fixtures['media']);
  final dio = Dio(BaseOptions(baseUrl: 'https://$localPreviewHost/wp-json/'));
  dio.interceptors.add(
    InterceptorsWrapper(
      onRequest: (options, handler) {
        final request = options.uri;
        final path = request.path;
        final query = options.queryParameters;
        void respond(
          Object? data, {
          int status = 200,
          Map<String, List<String>>? headers,
        }) {
          final response = Response<dynamic>(
            requestOptions: options,
            statusCode: status,
            data: data,
            headers: headers == null ? null : Headers.fromMap(headers),
          );
          if (status >= 400) {
            handler.reject(
              DioException.badResponse(
                statusCode: status,
                requestOptions: options,
                response: response,
              ),
            );
          } else {
            handler.resolve(response);
          }
        }

        if (request.host != localPreviewHost || options.method != 'GET') {
          respond({'code': 'preview_read_only'}, status: 405);
          return;
        }
        final lang = stringValue(query['lang']);
        final language = lang.isEmpty ? 'en' : lang;
        final languageRecords =
            records.where((row) => row['language'] == language).toList();
        if (path == '/wp-json/ghumnajaun/v1/notifications') {
          // The sample dataset has no actual Facebook publication events.
          respond([]);
          return;
        }
        if (path == '/wp-json/ghumnajaun/v1/destinations' ||
            path == '/wp-json/ghumnajaun/v1/search') {
          final needle = stringValue(query['q']).toLowerCase();
          final matched = languageRecords.where((row) {
            final terms = jsonMap(row['terms']);
            for (final pair in {
              'city': 'place_city',
              'type': 'place_type',
              'category': 'outing',
            }.entries) {
              final selected = stringValue(query[pair.key]);
              if (selected.isNotEmpty &&
                  jsonMap(terms[pair.value])['slug'] != selected) {
                return false;
              }
            }
            final searchable =
                '${row['title']} ${row['summary']} ${jsonMap(row['guide'])['card_label']}'
                    .toLowerCase();
            return needle.isEmpty || searchable.contains(needle);
          }).toList();
          final perPage =
              (intValue(query['per_page']) ?? 12).clamp(1, 50).toInt();
          final page = math.max(1, intValue(query['page']) ?? 1);
          final offset = math.min(matched.length, (page - 1) * perPage);
          final end = math.min(matched.length, offset + perPage);
          respond(
            matched.sublist(offset, end),
            headers: {
              'x-wp-total': ['${matched.length}'],
              'x-wp-totalpages': ['${(matched.length / perPage).ceil()}'],
            },
          );
          return;
        }
        if (path == '/wp-json/ghumnajaun/v1/filters') {
          final filters = <String, List<Map<String, dynamic>>>{};
          for (final taxonomy in ['place_city', 'place_type', 'outing']) {
            final terms = <String, Map<String, dynamic>>{};
            for (final row in languageRecords) {
              final term = jsonMap(jsonMap(row['terms'])[taxonomy]);
              final slug = stringValue(term['slug']);
              if (slug.isNotEmpty) terms[slug] = term;
            }
            filters[taxonomy] = terms.values.toList();
          }
          respond(filters);
          return;
        }
        final detail = RegExp(r'^/wp-json/ghumnajaun/v1/destinations/(\d+)$')
            .firstMatch(path);
        if (detail != null) {
          final id = int.parse(detail.group(1)!);
          for (final row in records) {
            if (intValue(row['id']) == id) {
              respond(row);
              return;
            }
          }
          respond({'code': 'not_found'}, status: 404);
          return;
        }
        final attachment =
            RegExp(r'^/wp-json/wp/v2/media/(\d+)$').firstMatch(path);
        if (attachment != null && media.containsKey(attachment.group(1))) {
          respond(media[attachment.group(1)]);
          return;
        }
        respond({'code': 'not_found'}, status: 404);
      },
    ),
  );
  return dio;
}

/// Resolve only the exact bundled image paths. Preview URLs are not opened over
/// the network; the production client does not enable this mapping.
String? localPreviewImageAsset(Uri? uri) {
  if (uri == null ||
      uri.scheme != 'https' ||
      uri.host != localPreviewHost ||
      uri.pathSegments.length != 2 ||
      uri.pathSegments.first != 'media') {
    return null;
  }
  final name = uri.pathSegments.last;
  const images = {
    'karya-binayak-img-9140.jpg',
    'karya-binayak-img-9132.jpg',
    'bungamati-village.jpg',
    'khokana-mustard-oil.jpg',
  };
  return images.contains(name) ? 'assets/demo/$name' : null;
}
