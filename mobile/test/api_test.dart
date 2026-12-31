import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter/foundation.dart';
import 'package:ghumnajaun/services/network_identity.dart';
import 'package:ghumnajaun/services/destination_api.dart';

void main() {
  test('native REST and public image requests share the identified client', () {
    debugDefaultTargetPlatformOverride = TargetPlatform.android;
    addTearDown(() => debugDefaultTargetPlatformOverride = null);
    expect(nativeRequestHeaders['User-Agent'],
        'GhumnaJaun/0.9.4 (Android; travel guide)');
    expect(nativeImageHeaders, nativeRequestHeaders);
  });

  test('compact catalogue projection preserves details on open', () async {
    final dio = Dio(BaseOptions(baseUrl: 'https://ghumnajaun.com/wp-json/'));
    dio.interceptors.add(InterceptorsWrapper(onRequest: (options, handler) {
      final isList = options.uri.path.endsWith('/destinations');
      if (isList) {
        final fields = options.queryParameters['_fields'] as String;
        expect(fields, contains('guide.destination_description'));
        expect(fields, contains('guide.facts'));
        expect(fields, isNot(contains('guide.gallery')));
        expect(fields, isNot(contains('guide.activity_description')));
      } else {
        expect(options.queryParameters.containsKey('_fields'), false);
      }
      final record = {
        'id': 8,
        'title': 'Temple',
        'guide': {
          'destination_description': 'A temple',
          if (!isList) 'gallery': [10, 11],
        },
      };
      handler.resolve(Response(
        requestOptions: options,
        statusCode: 200,
        data: isList ? [record] : record,
      ));
    }));
    final api = DestinationApi(client: dio);
    final list = await api.destinations(language: 'en', summaryOnly: true);
    expect(list.items.single.id, 8);
    expect(list.items.single.galleryIds, isEmpty);
    final detail = await api.destination(8);
    expect(detail.galleryIds, [10, 11]);
  });

  test('missing thumbnail is recovered from public WordPress attachment',
      () async {
    final dio = Dio(BaseOptions(baseUrl: 'https://ghumnajaun.com/wp-json/'));
    var calls = 0;
    dio.interceptors.add(InterceptorsWrapper(onRequest: (options, handler) {
      calls++;
      final data = options.uri.path.endsWith('/media/97')
          ? {
              'source_url': 'https://ghumnajaun.com/uploads/telkot.webp',
              'alt_text': 'Temple'
            }
          : {
              'id': 15,
              'title': 'Temple',
              'image': {'id': 97, 'url': null, 'author': 'Original author'}
            };
      handler.resolve(
          Response(requestOptions: options, statusCode: 200, data: data));
    }));
    final result = await DestinationApi(client: dio).destination(15);
    expect(result.imageId, 97);
    expect(result.imageUrl.toString(),
        'https://ghumnajaun.com/uploads/telkot.webp');
    expect(result.imageCredit, 'Original author');
    expect(result.imageAlt, 'Temple');
    expect(calls, 2);
  });

  test('website popularity uses shared English totals and linked Nepali IDs',
      () async {
    final dio = Dio(BaseOptions(baseUrl: 'https://ghumnajaun.com/wp-json/'));
    var counters = 0;
    var directoryRequests = 0;
    dio.interceptors.add(InterceptorsWrapper(onRequest: (options, handler) {
      expect(options.method, 'GET');
      final path = options.uri.path;
      dynamic data;
      Map<String, List<String>> headers = {};
      if (path.endsWith('/destination-views')) {
        counters++;
        data = {
          'counts': {'First': 3, 'A & B': 9, 'Zero': 0, 'Unlisted': 99}
        };
      } else if (path.endsWith('/destinations')) {
        directoryRequests++;
        expect(options.queryParameters['lang'], 'en');
        expect(options.queryParameters['_fields'], contains('translations'));
        final page = options.queryParameters['page'];
        headers = {
          'x-wp-totalpages': ['2']
        };
        data = page == 1
            ? [
                {
                  'id': 1,
                  'title': 'First',
                  'language': 'en',
                  'translations': {'en': 1, 'ne': 11}
                },
                {
                  'id': 2,
                  'title': 'Zero',
                  'language': 'en',
                  'translations': {'en': 2, 'ne': 12}
                },
              ]
            : [
                {
                  'id': 1,
                  'title': 'First',
                  'language': 'en',
                  'translations': {'en': 1, 'ne': 11}
                },
              ];
      } else if (path.endsWith('/search')) {
        data = options.queryParameters['q'] == 'A & B'
            ? [
                {
                  'id': 3,
                  'title': 'A &amp; B',
                  'language': 'en',
                  'translations': {'en': 3, 'ne': 13}
                },
              ]
            : [];
      } else {
        final id = int.parse(path.split('/').last);
        data = {
          'id': id,
          'title': 'Destination $id',
          'language': id > 10 ? 'ne' : 'en'
        };
      }
      handler.resolve(Response(
          requestOptions: options,
          statusCode: 200,
          data: data,
          headers: Headers.fromMap(headers)));
    }));
    final api = DestinationApi(client: dio);
    final english = await api.popularDestinations('en');
    final nepali = await api.popularDestinations('ne');
    expect(english.map((item) => item.destination.id), [3, 1]);
    expect(nepali.map((item) => item.destination.id), [13, 11]);
    expect(nepali.map((item) => item.views), [9, 3]);
    expect(counters, 2);
    expect(directoryRequests, 2); // cached directory, fresh count requests
  });

  test('filter groups accept sparse WordPress term objects and arrays',
      () async {
    final dio = Dio(BaseOptions(baseUrl: 'https://ghumnajaun.com/wp-json/'));
    dio.interceptors.add(InterceptorsWrapper(onRequest: (options, handler) {
      expect(options.method, 'GET');
      expect(options.uri.path, '/wp-json/ghumnajaun/v1/filters');
      expect(options.queryParameters, {'lang': 'ne'});
      handler.resolve(Response(
        requestOptions: options,
        statusCode: 200,
        data: {
          'place_city': {
            '1': {'slug': 'kathmandu-ne', 'name': 'काठमाडौं'},
            '3': {'slug': 'lalitpur-ne', 'name': 'ललितपुर'},
          },
          'place_type': [
            {'slug': 'temple-ne', 'name': 'मन्दिर'},
            {'slug': 'temple-ne', 'name': 'मन्दिर'},
            {'slug': '', 'name': 'Invalid'},
          ],
          'outing': false,
        },
      ));
    }));
    final filters = await DestinationApi(client: dio).filters('ne');
    expect(filters['place_city']!.map((term) => term.slug),
        ['kathmandu-ne', 'lalitpur-ne']);
    expect(filters['place_type']!.single.name, 'मन्दिर');
    expect(filters['outing'], isEmpty);
  });

  test(
    'destination list requests only the existing public read endpoint',
    () async {
      final dio = Dio(BaseOptions(baseUrl: 'https://ghumnajaun.com/wp-json/'));
      dio.interceptors.add(
        InterceptorsWrapper(
          onRequest: (options, handler) {
            expect(options.method, 'GET');
            expect(options.uri.path, '/wp-json/ghumnajaun/v1/destinations');
            expect(options.queryParameters, {
              'lang': 'ne',
              'page': 2,
              'per_page': 20,
              'q': 'test',
              'city': 'test-city',
            });
            handler.resolve(
              Response(
                requestOptions: options,
                data: [
                  {'id': 15, 'title': 'Test', 'language': 'ne'},
                ],
                headers: Headers.fromMap({
                  'x-wp-totalpages': ['3'],
                }),
                statusCode: 200,
              ),
            );
          },
        ),
      );
      final result = await DestinationApi(
        client: dio,
      ).destinations(language: 'ne', page: 2, query: 'test', city: 'test-city');
      expect(result.items.single.id, 15);
      expect(result.hasMore, true);
      expect(result.totalPages, 3);
    },
  );
}
