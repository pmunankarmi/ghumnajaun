import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:ghumnajaun/core/preferences.dart';
import 'package:ghumnajaun/core/theme.dart';
import 'package:ghumnajaun/core/widgets.dart';
import 'package:ghumnajaun/features/blog.dart';
import 'package:ghumnajaun/models/blog_article.dart';
import 'package:ghumnajaun/services/destination_api.dart';

Map<String, dynamic> articleJson(int id, {bool detail = false}) => {
      'id': id,
      'title': {'rendered': 'Travel &amp; tips $id'},
      'excerpt': {'rendered': '<p>Short article summary.</p>'},
      'date': '2026-12-25T12:00:00',
      'link': 'https://ghumnajaun.com/article-$id/',
      if (detail)
        'acf': {
          'blog_faq_heading': 'Travel FAQs',
          'blog_faqs': [
            {
              'blog_faq_question': 'When to visit?',
              'blog_faq_answer': '<p>On a clear day.</p>'
            }
          ]
        },
      if (detail)
        'content': {
          'rendered':
              '<p>Full travel article.</p><h2>What to see</h2><p>Visit the garden.</p>'
        },
      '_embedded': <String, dynamic>{
        'wp:term': [
          [
            {'taxonomy': 'post_tag', 'name': 'Weekend'}
          ],
          [
            {'taxonomy': 'category', 'name': 'Travel'}
          ]
        ],
      },
    };

class _BlogApi extends DestinationApi {
  @override
  Future<BlogPage> blogArticles({
    required String language,
    int page = 1,
    int perPage = 10,
    String query = '',
  }) async =>
      BlogPage(
          query.isNotEmpty
              ? [BlogArticle.fromJson(articleJson(3))]
              : [BlogArticle.fromJson(articleJson(page))],
          page,
          query.isNotEmpty ? 1 : 2);

  @override
  Future<BlogArticle> blogArticle(int id) async =>
      BlogArticle.fromJson(articleJson(id, detail: true));
}

void main() {
  test('blog uses public language-filtered list and full-detail requests',
      () async {
    final dio = Dio(BaseOptions(baseUrl: 'https://ghumnajaun.com/wp-json/'));
    dio.interceptors.add(InterceptorsWrapper(onRequest: (options, handler) {
      expect(options.method, 'GET');
      final isList = options.path == 'wp/v2/posts';
      if (isList) {
        expect(options.queryParameters['lang'], 'ne');
        expect(options.queryParameters['search'], 'trip');
        expect(options.queryParameters['page'], 2);
        expect(options.queryParameters['_fields'], isNot(contains('content')));
      } else {
        expect(options.path, 'wp/v2/posts/3');
        expect(options.queryParameters['_fields'], contains('content'));
      }
      expect(options.queryParameters['_embed'], 'wp:featuredmedia,wp:term');
      final json = articleJson(3, detail: !isList);
      (json['_embedded'] as Map)['wp:featuredmedia'] = [
        {'source_url': 'https://ghumnajaun.com/image.jpg', 'alt_text': 'Garden'}
      ];
      handler.resolve(Response(
        requestOptions: options,
        statusCode: 200,
        data: isList ? [json] : json,
        headers: Headers.fromMap({
          'x-wp-totalpages': ['3']
        }),
      ));
    }));
    final api = DestinationApi(client: dio);
    final page = await api.blogArticles(language: 'ne', page: 2, query: 'trip');
    expect(page.hasMore, isTrue);
    expect(page.items.single.title, 'Travel & tips 3');
    expect(page.items.single.categories, ['Travel']);
    expect(page.items.single.photo!.alt, 'Garden');
    expect(page.items.single.summary, 'Short article summary.');
    final article = await api.blogArticle(3);
    expect(article.contentHtml, contains('Full travel article'));
    expect(article.tags, ['Weekend']);
    expect(article.faqs.single.$1, 'When to visit?');
  });

  testWidgets('native blog search, pagination and full reader in dark at 320px',
      (tester) async {
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(320, 680);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    await tester.pumpWidget(ProviderScope(
      overrides: [apiProvider.overrideWithValue(_BlogApi())],
      child: MaterialApp(
        theme: appTheme(brightness: Brightness.dark),
        home: const BlogScreen(lang: 'en'),
      ),
    ));
    await tester.pumpAndSettle();
    expect(find.text('Travel & tips 1'), findsOneWidget);
    expect(find.textContaining('Travel · Fri, Dec 25'), findsOneWidget);
    expect(find.text('Short article summary.'), findsNothing);
    await tester.tap(find.text('Load more'));
    await tester.pumpAndSettle();
    expect(find.text('Travel & tips 2'), findsOneWidget);
    await tester.enterText(find.byType(TextField), 'garden');
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pumpAndSettle();
    expect(find.text('Travel & tips 1'), findsNothing);
    await tester.tap(find.text('Travel & tips 3'));
    await tester.pumpAndSettle();
    expect(find.text('Travel article'), findsOneWidget);
    expect(find.byType(SocialShareActions), findsOneWidget);
    expect(find.byTooltip('Facebook'), findsOneWidget);
    expect(find.text('Facebook'), findsNothing);
    expect(find.byTooltip('WhatsApp'), findsOneWidget);
    expect(find.text('WhatsApp'), findsNothing);
    expect(
        find.text('Full travel article.', findRichText: true), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('home article cards keep title and metadata without excerpts',
      (tester) async {
    await tester.pumpWidget(ProviderScope(
      overrides: [apiProvider.overrideWithValue(_BlogApi())],
      child: MaterialApp(
        theme: appTheme(brightness: Brightness.light),
        home: const Scaffold(body: LatestArticles(lang: 'en')),
      ),
    ));
    await tester.pumpAndSettle();
    expect(find.text('Travel & tips 1'), findsOneWidget);
    expect(find.textContaining('Travel · Fri, Dec 25'), findsOneWidget);
    expect(find.text('Short article summary.'), findsNothing);
    expect(tester.takeException(), isNull);
  });
}
