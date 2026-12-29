import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/preferences.dart';
import '../core/theme.dart';
import '../core/widgets.dart';
import '../models/blog_article.dart';
import 'guide.dart';
import 'photo_viewer.dart';

void openBlog(BuildContext context, String lang) {
  Navigator.of(context).push(MaterialPageRoute<void>(
    builder: (_) => BlogScreen(lang: lang),
  ));
}

void openArticle(BuildContext context, String lang, BlogArticle article) {
  Navigator.of(context).push(MaterialPageRoute<void>(
    builder: (_) => ArticleScreen(lang: lang, initialArticle: article),
  ));
}

String _metadata(BuildContext context, BlogArticle article) => [
      if (article.categories.isNotEmpty) article.categories.first,
      if (article.date != null)
        MaterialLocalizations.of(context).formatMediumDate(article.date!),
    ].join(' · ');

class LatestArticles extends ConsumerStatefulWidget {
  const LatestArticles({super.key, required this.lang});
  final String lang;
  @override
  ConsumerState<LatestArticles> createState() => _LatestArticlesState();
}

class _LatestArticlesState extends ConsumerState<LatestArticles> {
  late final Future<BlogPage> _request;
  @override
  void initState() {
    super.initState();
    _request = ref.read(localPreviewProvider)
        ? Future.value(const BlogPage([], 1, 0))
        : ref.read(apiProvider).blogArticles(language: widget.lang, perPage: 3);
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<BlogPage>(
        future: _request,
        builder: (context, snapshot) {
          final articles = snapshot.data?.items ?? [];
          if (articles.isEmpty) return const SizedBox.shrink();
          return Padding(
            padding: const EdgeInsets.only(top: 26),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(children: [
                  Expanded(
                    child: Text(
                      tr(widget.lang, 'Latest articles', 'नयाँ यात्रा लेखहरू'),
                      style: const TextStyle(
                          fontSize: 21, fontWeight: FontWeight.w700),
                    ),
                  ),
                  TextButton(
                    onPressed: () => openBlog(context, widget.lang),
                    child: Text(tr(widget.lang, 'View all', 'सबै हेर्नुहोस्')),
                  ),
                ]),
                const SizedBox(height: 8),
                for (final article in articles)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: _ArticleCard(article: article, lang: widget.lang),
                  ),
              ],
            ),
          );
        },
      );
}

class BlogScreen extends ConsumerStatefulWidget {
  const BlogScreen({super.key, required this.lang});
  final String lang;
  @override
  ConsumerState<BlogScreen> createState() => _BlogScreenState();
}

class _BlogScreenState extends ConsumerState<BlogScreen> {
  final _search = TextEditingController();
  final _items = <BlogArticle>[];
  Timer? _debounce;
  String _query = '';
  int _generation = 0, _page = 0;
  bool _hasMore = true, _loading = false, _error = false;

  @override
  void initState() {
    super.initState();
    _fetch(reset: true);
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  void _searchChanged(String value) {
    setState(() {});
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), () {
      final query = value.trim();
      if (_query == query) return;
      _query = query;
      _fetch(reset: true);
    });
  }

  Future<void> _fetch({bool reset = false}) async {
    if (!reset && (_loading || !_hasMore)) return;
    final token = ++_generation;
    final page = reset ? 1 : _page + 1;
    setState(() {
      if (reset) {
        _items.clear();
        _page = 0;
        _hasMore = true;
      }
      _error = false;
      _loading = true;
    });
    try {
      final result = ref.read(localPreviewProvider)
          ? const BlogPage([], 1, 0)
          : await ref
              .read(apiProvider)
              .blogArticles(language: widget.lang, page: page, query: _query);
      if (!mounted || token != _generation) return;
      setState(() {
        final ids = _items.map((a) => a.id).toSet();
        _items.addAll(result.items.where((a) => ids.add(a.id)));
        _page = result.page;
        _hasMore = result.hasMore;
        _loading = false;
      });
    } catch (_) {
      if (!mounted || token != _generation) return;
      setState(() {
        _error = true;
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final lang = widget.lang;
    return Scaffold(
      appBar: AppBar(
        title: Text(tr(lang, 'Travel articles', 'यात्रा लेखहरू'),
            style: const TextStyle(fontWeight: FontWeight.w700)),
      ),
      body: RefreshIndicator(
        onRefresh: () => _fetch(reset: true),
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(20, 10, 20, 28),
          children: [
            TextField(
              controller: _search,
              onChanged: _searchChanged,
              textInputAction: TextInputAction.search,
              decoration: InputDecoration(
                hintText: tr(lang, 'Search articles', 'लेखहरू खोज्नुहोस्'),
                prefixIcon: const Icon(Icons.search),
                suffixIcon: _search.text.isEmpty
                    ? null
                    : IconButton(
                        tooltip: tr(lang, 'Clear search', 'खोज हटाउनुहोस्'),
                        icon: const Icon(Icons.close),
                        onPressed: () {
                          _search.clear();
                          _searchChanged('');
                        }),
              ),
            ),
            const SizedBox(height: 18),
            if (_items.isEmpty && _error)
              StateMessage(
                icon: Icons.cloud_off_outlined,
                message: tr(
                    lang, 'Could not load articles.', 'लेखहरू लोड गर्न सकिएन।'),
                label: tr(lang, 'Try again', 'फेरि प्रयास गर्नुहोस्'),
                action: () => _fetch(reset: true),
              )
            else if (_items.isEmpty && !_loading)
              StateMessage(
                icon: Icons.article_outlined,
                message: _query.isEmpty
                    ? tr(lang, 'No articles available yet.',
                        'अहिले लेखहरू उपलब्ध छैनन्।')
                    : tr(lang, 'No matching articles.', 'मिल्ने लेख भेटिएनन्।'),
              ),
            for (final article in _items)
              Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: _ArticleCard(article: article, lang: lang),
              ),
            if (_loading)
              const Padding(
                padding: EdgeInsets.all(24),
                child: Center(child: CircularProgressIndicator()),
              )
            else if (_items.isNotEmpty && (_hasMore || _error))
              OutlinedButton(
                onPressed: _fetch,
                child: Text(_error
                    ? tr(lang, 'Try again', 'फेरि प्रयास गर्नुहोस्')
                    : tr(lang, 'Load more', 'थप हेर्नुहोस्')),
              ),
          ],
        ),
      ),
    );
  }
}

class _ArticleCard extends StatelessWidget {
  const _ArticleCard({required this.article, required this.lang});
  final BlogArticle article;
  final String lang;

  @override
  Widget build(BuildContext context) {
    final meta = _metadata(context, article);
    return Material(
      color: context.palette.card,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(17),
        side: BorderSide(color: context.palette.outline),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => openArticle(context, lang, article),
        child: Padding(
          padding: const EdgeInsets.all(10),
          child: Row(
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(11),
                child: SizedBox(
                  width: 94,
                  height: 100,
                  child: DestinationPhoto(
                    url: article.photo?.url,
                    alt: article.photo?.alt ?? '',
                  ),
                ),
              ),
              const SizedBox(width: 13),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (meta.isNotEmpty)
                      Text(meta,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                              fontSize: 12, color: context.palette.secondary)),
                    const SizedBox(height: 5),
                    Text(article.title,
                        maxLines: 3,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                            fontSize: 15,
                            height: 1.3,
                            fontWeight: FontWeight.w700)),
                    if (article.summary.isNotEmpty) ...[
                      const SizedBox(height: 5),
                      Text(article.summary,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                              fontSize: 12,
                              height: 1.35,
                              color: context.palette.secondary)),
                    ],
                  ],
                ),
              ),
              const SizedBox(width: 4),
              Icon(Icons.chevron_right,
                  color: context.palette.accent, size: 19),
            ],
          ),
        ),
      ),
    );
  }
}

class ArticleScreen extends ConsumerStatefulWidget {
  const ArticleScreen(
      {super.key, required this.lang, required this.initialArticle});
  final String lang;
  final BlogArticle initialArticle;
  @override
  ConsumerState<ArticleScreen> createState() => _ArticleScreenState();
}

class _ArticleScreenState extends ConsumerState<ArticleScreen> {
  late Future<BlogArticle> _request;

  @override
  void initState() {
    super.initState();
    _request = _load();
  }

  Future<BlogArticle> _load() =>
      ref.read(apiProvider).blogArticle(widget.initialArticle.id);

  @override
  Widget build(BuildContext context) {
    final lang = widget.lang;
    return Scaffold(
      appBar: AppBar(
        title: Text(tr(lang, 'Travel article', 'यात्रा लेख')),
        actions: [
          if (widget.initialArticle.url != null)
            IconButton(
              tooltip: tr(lang, 'Read on website', 'वेबसाइटमा पढ्नुहोस्'),
              onPressed: () => openWeb(context, widget.initialArticle.url!),
              icon: const Icon(Icons.open_in_new),
            ),
        ],
      ),
      body: FutureBuilder<BlogArticle>(
        future: _request,
        builder: (context, snapshot) {
          final article = snapshot.data ?? widget.initialArticle;
          final photo = article.photo;
          final meta = _metadata(context, article);
          return ListView(
            padding: const EdgeInsets.fromLTRB(20, 10, 20, 32),
            children: [
              if (meta.isNotEmpty)
                Text(meta,
                    style: TextStyle(
                        fontSize: 13, color: context.palette.secondary)),
              const SizedBox(height: 8),
              Text(article.title,
                  style: const TextStyle(
                      fontSize: 28, height: 1.18, fontWeight: FontWeight.w800)),
              if (photo != null) ...[
                const SizedBox(height: 18),
                Semantics(
                  button: true,
                  label: tr(lang, 'View full photo', 'पूरा फोटो हेर्नुहोस्'),
                  child: GestureDetector(
                    onTap: () => Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) => PhotoViewer.single(
                            photo: photo, lang: lang, creditsUrl: article.url),
                      ),
                    ),
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(18),
                      child: AspectRatio(
                        aspectRatio: 16 / 10,
                        child: DestinationPhoto(url: photo.url, alt: photo.alt),
                      ),
                    ),
                  ),
                ),
              ],
              const SizedBox(height: 20),
              if (article.contentHtml.isNotEmpty)
                GuideHtml(
                    data: article.contentHtml,
                    base: article.url,
                    responsiveImages: true)
              else if (article.summary.isNotEmpty)
                Text(article.summary,
                    style: const TextStyle(fontSize: 16, height: 1.55)),
              if (snapshot.connectionState != ConnectionState.done)
                const Padding(
                  padding: EdgeInsets.all(24),
                  child: Center(child: CircularProgressIndicator()),
                )
              else if (snapshot.hasError)
                StateMessage(
                  icon: Icons.cloud_off_outlined,
                  message: tr(lang, 'Could not load the full article.',
                      'पूरा लेख लोड गर्न सकिएन।'),
                  label: tr(lang, 'Try again', 'फेरि प्रयास गर्नुहोस्'),
                  action: () => setState(() => _request = _load()),
                ),
              if (article.url != null) ...[
                const SizedBox(height: 20),
                OutlinedButton.icon(
                    onPressed: () => openWeb(context, article.url!),
                    icon: const Icon(Icons.open_in_new, size: 18),
                    label: Text(
                        tr(lang, 'Read on website', 'वेबसाइटमा पढ्नुहोस्'))),
              ],
            ],
          );
        },
      ),
    );
  }
}
