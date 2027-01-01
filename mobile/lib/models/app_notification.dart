import 'destination.dart';

/// A public, Facebook-confirmed update. The canonical ID stays the same
/// across English and Nepali; [id] is the currently available linked content.
class AppNotification {
  AppNotification.fromJson(Map<String, dynamic> json)
    : notificationId = intValue(json['notification_id']) ?? 0,
      id = intValue(json['id']) ?? 0,
      kind = stringValue(json['kind']),
      language = stringValue(json['lang']),
      title = stringValue(json['title']),
      publishedAt = _date(json['published_at']) {
    if (notificationId <= 0 ||
        id <= 0 ||
        !const ['destination', 'article'].contains(kind) ||
        !const ['en', 'ne'].contains(language) ||
        title.isEmpty) {
      throw const FormatException('Invalid notification');
    }
  }

  final int notificationId, id;
  final String kind, language, title;
  final DateTime? publishedAt;

  static DateTime? _date(Object? value) {
    final seconds = intValue(value);
    if (seconds == null || seconds <= 1 || seconds > 253402300799) return null;
    return DateTime.fromMillisecondsSinceEpoch(seconds * 1000, isUtc: true);
  }

  Map<String, dynamic> toJson() => {
    'notification_id': notificationId,
    'id': id,
    'kind': kind,
    'lang': language,
    'title': title,
    'published_at': publishedAt == null
        ? null
        : publishedAt!.millisecondsSinceEpoch ~/ 1000,
  };
}
