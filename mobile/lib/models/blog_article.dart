import 'destination.dart';

class BlogArticle {
  BlogArticle.fromJson(Map<String, dynamic> json)
      : id = intValue(json['id']) ?? 0,
        title = plainText(jsonMap(json['title'])['rendered']),
        summary = plainText(jsonMap(json['excerpt'])['rendered']),
        contentHtml = stringValue(jsonMap(json['content'])['rendered']),
        date = DateTime.tryParse(stringValue(json['date'])),
        url = webUri(json['link']),
        photo = _featuredPhoto(jsonMap(json['_embedded'])),
        categories = _categories(jsonMap(json['_embedded'])) {
    if (id <= 0 || title.isEmpty) {
      throw const FormatException('Invalid blog article');
    }
  }

  final int id;
  final String title, summary, contentHtml;
  final DateTime? date;
  final Uri? url;
  final PhotoRecord? photo;
  final List<String> categories;

  static PhotoRecord? _featuredPhoto(Map<String, dynamic> embedded) {
    final media = embedded['wp:featuredmedia'];
    return media is List && media.isNotEmpty
        ? PhotoRecord.fromMedia(jsonMap(media.first))
        : null;
  }

  static List<String> _categories(Map<String, dynamic> embedded) {
    final groups = embedded['wp:term'];
    if (groups is! List) return const [];
    return [
      for (final group in groups.whereType<List>())
        for (final term in group.map(jsonMap))
          if (term['taxonomy'] == 'category' &&
              plainText(term['name']).isNotEmpty)
            plainText(term['name']),
    ];
  }
}

class BlogPage {
  const BlogPage(this.items, this.page, this.totalPages);
  final List<BlogArticle> items;
  final int page, totalPages;
  bool get hasMore => page < totalPages;
}
