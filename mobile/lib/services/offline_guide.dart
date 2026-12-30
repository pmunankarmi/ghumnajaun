import 'package:html/parser.dart' as html;

import '../models/destination.dart';
import 'destination_api.dart';
import 'offline_photos.dart';

class OfflineGuideResult {
  const OfflineGuideResult(this.photos, this.complete);
  final Map<int, PhotoRecord> photos;
  final bool complete;
}

/// Only explicit guide downloads store original website photos persistently.
/// No tiles, location data or external image origins are downloaded.
Future<OfflineGuideResult> downloadGuidePhotos(
    Destination d, DestinationApi api) async {
  final ids = <int>{...d.galleryIds};
  final urls = <Uri>{if (d.imageUrl != null) d.imageUrl!};
  void scan(Object? value) {
    if (value is Map) {
      for (final entry in value.entries) {
        if (['stop_image', 'nearby_image'].contains(entry.key)) {
          final id = intValue(entry.value);
          if (id != null && id > 0) ids.add(id);
        } else {
          scan(entry.value);
        }
      }
    } else if (value is List) {
      for (final item in value) {
        scan(item);
      }
    } else if (value is String && value.contains('<img')) {
      for (final image in html.parseFragment(value).querySelectorAll('img')) {
        final url = webUri(image.attributes['src'], base: d.url);
        if (url != null) urls.add(url);
      }
    }
  }

  scan(d.guide);
  final photos = <int, PhotoRecord>{};
  var complete = ids.length <= 40;
  for (final id in ids.take(40)) {
    try {
      final photo = await api.mediaPhoto(id);
      if (photo == null) {
        complete = false;
        continue;
      }
      photos[id] = photo;
      urls.add(photo.url);
      urls.add(photo.fullUrl);
    } catch (_) {
      complete = false;
    }
  }
  if (urls.length > 60) complete = false;
  for (final url in urls.take(60)) {
    if (!await cacheOfflinePhoto(url)) complete = false;
  }
  return OfflineGuideResult(photos, complete);
}
