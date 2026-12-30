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
        categories = _terms(jsonMap(json['_embedded']), 'category'),
        tags = _terms(jsonMap(json['_embedded']), 'post_tag'),
        faqHeading = plainText(jsonMap(json['acf'])['blog_faq_heading']),
        faqs = _faqs(jsonMap(json['acf'])['blog_faqs']) {
    if (id <= 0 || title.isEmpty) {
      throw const FormatException('Invalid blog article');
    }
  }

  final int id;
  final String title, summary, contentHtml;
  final DateTime? date;
  final Uri? url;
  final PhotoRecord? photo;
  final List<String> categories, tags;
  final String faqHeading;
  final List<(String, String)> faqs;

  static List<(String, String)> _faqs(Object? value) => value is List
      ? value
          .whereType<Map>()
          .map((row) => (
                plainText(row['blog_faq_question']),
                stringValue(row['blog_faq_answer']),
              ))
          .where((row) => row.$1.isNotEmpty && plainText(row.$2).isNotEmpty)
          .toList()
      : const [];

  static PhotoRecord? _featuredPhoto(Map<String, dynamic> embedded) {
    final media = embedded['wp:featuredmedia'];
    return media is List && media.isNotEmpty
        ? PhotoRecord.fromMedia(jsonMap(media.first))
        : null;
  }

  static List<String> _terms(Map<String, dynamic> embedded, String taxonomy) {
    final groups = embedded['wp:term'];
    if (groups is! List) return const [];
    return [
      for (final group in groups.whereType<List>())
        for (final term in group.map(jsonMap))
          if (term['taxonomy'] == taxonomy &&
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
