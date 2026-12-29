import 'package:flutter_test/flutter_test.dart';
import 'package:ghumnajaun/models/destination.dart';

void main() {
  test('old HTTP WordPress image links use HTTPS without weakening TLS', () {
    expect(webUri('http://ghumnajaun.com/photo.jpg').toString(),
        'https://ghumnajaun.com/photo.jpg');
    expect(webUri('http://example.org/photo.jpg').toString(),
        'http://example.org/photo.jpg');
  });
  test('reads the public WordPress record and linked language IDs', () {
    final d = Destination.fromJson({
      'id': 12,
      'title': 'A &amp; B',
      'language': 'ne',
      'translations': {'en': 10, 'ne': 12},
      'url': 'https://ghumnajaun.com/destination/example/',
      'image': {'url': 'https://ghumnajaun.com/photo.jpg'},
      'guide': {
        'latitude': '27.7',
        'longitude': 85.3,
        'activities_heading': 'Custom heading',
        'stops': [
          {'stop_title': 'Place'},
        ],
        'gallery': [1, '2', false],
      },
    });
    expect(d.title, 'A & B');
    expect(d.canonicalId, 10);
    expect(d.translationId('en'), 10);
    expect(d.translationId('ne'), 12);
    expect(d.heading('activities_heading', 'Things to do'), 'Custom heading');
    expect(d.rows('stops').single['stop_title'], 'Place');
    expect(d.galleryIds, [1, 2]);
    expect(d.directionsUrl!.queryParameters['destination'], '27.7,85.3');
    expect(d.mapSearchUrl.queryParameters['query'], '27.7,85.3');
  });

  test(
    'handles absent or empty ACF fields and rejects invalid coordinates',
    () {
      final d = Destination.fromJson({
        'id': 1,
        'title': 'Example',
        'guide': {
          'latitude': 'NaN',
          'longitude': 200,
          'faqs': false,
          'quick_info_heading': '',
          'gallery': false,
        },
        'image': false,
        'translations': [],
      });
      expect(d.rows('faqs'), isEmpty);
      expect(d.galleryIds, isEmpty);
      expect(
        d.heading('quick_info_heading', 'Quick Visitor Information'),
        'Quick Visitor Information',
      );
      expect(d.directionsUrl, isNull);
      expect(d.mapSearchUrl.queryParameters['query'], 'Example, Nepal');
      expect(d.imageUrl, isNull);
      expect(d.canonicalId, 1);
      expect(webUri('javascript:alert(1)'), isNull);
    },
  );

  test('map search uses existing address without inventing a coordinate', () {
    final d = Destination.fromJson({
      'id': 1,
      'title': 'Example',
      'guide': {'address': 'Lalitpur'},
    });
    expect(d.mapSearchUrl.host, 'www.google.com');
    expect(d.mapSearchUrl.path, '/maps/search/');
    expect(d.mapSearchUrl.queryParameters['query'], 'Example, Lalitpur, Nepal');
    expect(d.nearbyServiceSearchUrl('petrol pump').queryParameters['query'],
        'petrol pump near Example, Lalitpur, Nepal');
  });

  test('transport modes preserve the website ordering', () {
    final d = Destination.fromJson({
      'id': 1,
      'title': 'Example',
      'guide': {'transport_first': 'motorcycle'},
    });
    expect(d.transportModes, ['motorcycle', 'bus', 'car']);
  });

  test('public media preserves available attribution and large/full URLs', () {
    final photo = PhotoRecord.fromMedia({
      'source_url': 'https://example.com/full.jpg',
      'media_details': {
        'sizes': {
          'large': {'source_url': 'https://example.com/large.jpg'}
        }
      },
      'alt_text': 'Temple &amp; courtyard',
      'caption': {'rendered': '<p>Caption</p>'},
      'acf': {
        'photo_author': 'Photographer',
        'photo_license': 'CC BY 4.0',
        'photo_source': 'https://example.com/source'
      },
    })!;
    expect(photo.url.toString(), 'https://example.com/large.jpg');
    expect(photo.fullUrl.toString(), 'https://example.com/full.jpg');
    expect(photo.alt, 'Temple & courtyard');
    expect(photo.caption, 'Caption');
    expect(photo.author, 'Photographer');
    expect(photo.license, 'CC BY 4.0');
    expect(photo.source!.host, 'example.com');
    expect(
        PhotoRecord.fromMedia({'source_url': 'javascript:alert(1)'}), isNull);
  });

  test('rejects a malformed destination record', () {
    expect(
      () => Destination.fromJson({'title': 'Example'}),
      throwsFormatException,
    );
  });
}
