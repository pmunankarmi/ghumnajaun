import 'dart:convert';

import 'package:dio/dio.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:ghumnajaun/models/destination.dart';
import 'package:ghumnajaun/services/destination_api.dart';
import 'package:ghumnajaun/services/local_preview_api.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  late Map<String, dynamic> fixtures;
  late Dio client;
  late DestinationApi api;

  setUp(() async {
    fixtures = jsonMap(
      jsonDecode(await rootBundle.loadString('assets/demo/fixtures.json')),
    );
    client = createLocalPreviewClient(fixtures);
    api = DestinationApi(client: client);
  });

  test('local list filters, searches and paginates by language', () async {
    final first = await api.destinations(language: 'en', perPage: 2);
    expect(first.items, hasLength(2));
    expect(first.hasMore, isTrue);
    final second = await api.destinations(language: 'en', page: 2, perPage: 2);
    expect(second.items, hasLength(1));
    expect(second.hasMore, isFalse);
    final search = await api.destinations(language: 'ne', query: 'खोकना');
    expect(search.items.single.title, 'खोकना');
    final filtered = await api.destinations(language: 'en', type: 'temple');
    expect(filtered.items.single.title, 'Karya Binayak');
    final filters = await api.filters('ne');
    expect(filters['place_city']!.single.name, 'ललितपुर');
  });

  test('details and attachment references resolve to local content', () async {
    final en = await api.destination(910001);
    final ne = await api.destination(en.translationId('ne'));
    expect(ne.canonicalId, en.id);
    expect(ne.language, 'ne');
    expect(
      localPreviewImageAsset(en.imageUrl),
      'assets/demo/karya-binayak-img-9140.jpg',
    );
    expect(
      localPreviewImageAsset(await api.mediaUrl(en.galleryIds.last)),
      'assets/demo/karya-binayak-img-9132.jpg',
    );
    final galleryPhoto = await api.mediaPhoto(en.galleryIds.last);
    expect(galleryPhoto!.author, 'Ghumna Jaun');
    expect(galleryPhoto.alt,
        'Another view of Karya Binayak Temple and its courtyard');
    expect(
      localPreviewImageAsset(
        Uri.parse('https://local-preview.invalid/media/unknown.jpg'),
      ),
      isNull,
    );
  });

  test(
    'local preview rejects writes and unrecognized routes without network',
    () async {
      await expectLater(
        client.post('ghumnajaun/v1/destination-visit'),
        throwsA(
          isA<DioException>().having(
            (e) => e.response?.statusCode,
            'status',
            405,
          ),
        ),
      );
      await expectLater(
        client.get('https://ghumnajaun.com/wp-json/ghumnajaun/v1/destinations'),
        throwsA(
          isA<DioException>().having(
            (e) => e.response?.statusCode,
            'status',
            405,
          ),
        ),
      );
      await expectLater(
        client.get('unknown'),
        throwsA(
          isA<DioException>().having(
            (e) => e.response?.statusCode,
            'status',
            404,
          ),
        ),
      );
    },
  );
}
