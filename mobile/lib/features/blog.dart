import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:html/parser.dart' as html;
import '../models/destination.dart';

import '../core/preferences.dart';
import '../services/app_analytics.dart';
import '../core/theme.dart';
import '../core/widgets.dart';
import '../models/blog_article.dart';
import 'guide.dart';
import 'photo_viewer.dart';

void openBlog(BuildContext context, String lang) {
  Navigator.of(context).push(MaterialPageRoute<void>(
    settings: const RouteSettings(name: 'blog'),
    builder: (_) => BlogScreen(lang: lang),
  ));
}

void openArticle(BuildContext context, String lang, BlogArticle article) {
  Navigator.of(context).push(MaterialPageRoute<void>(
    settings: const RouteSettings(name: 'article'),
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
            padding: const EdgeInsets.only(top: AppSpacing.section),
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
                const SizedBox(height: AppSpacing.related),
                Column(
                  spacing: AppSpacing.block,
                  children: [
                    for (final article in articles)
                      _ArticleCard(article: article, lang: widget.lang),
                  ],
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
  String _query = '', _lastTrackedSearch = '';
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
    final query = _query;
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
              .blogArticles(language: widget.lang, page: page, query: query);
      if (!mounted || token != _generation) return;
      if (reset && query == _search.text.trim() && query != _lastTrackedSearch) {
        _lastTrackedSearch = query;
        if (query.isNotEmpty) {
          ref.read(appAnalyticsProvider)?.searchCompleted('blog', result.items.length);
        }
      }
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
            for (final (index, article) in _items.indexed)
              Padding(
                padding: EdgeInsets.only(
                    bottom: index + 1 < _items.length ||
                            _loading ||
                            _hasMore ||
                            _error
                        ? AppSpacing.block
                        : 0),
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
          padding: const EdgeInsets.all(14),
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
                    decodeLogicalWidth: 150,
                  ),
                ),
              ),
              const SizedBox(width: 13),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (meta.isNotEmpty) ...[
                      Text(meta,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                              fontSize: 12, color: context.palette.secondary)),
                      const SizedBox(height: AppSpacing.compact),
                    ],
                    Text(article.title,
                        maxLines: 3,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                            fontSize: 17,
                            height: 1.35,
                            fontWeight: FontWeight.w700)),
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
    ref.read(appAnalyticsProvider)?.articleViewed(widget.initialArticle.id, widget.initialArticle.title);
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
            ShareLinkButton(
                url: widget.initialArticle.url!,
                title: widget.initialArticle.title,
                lang: lang),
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
              if (meta.isNotEmpty) ...[
                Text(meta,
                    style: TextStyle(
                        fontSize: 13, color: context.palette.secondary)),
                const SizedBox(height: AppSpacing.compact),
              ],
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
              if (article.url != null) ...[
                const SizedBox(height: AppSpacing.block),
                SocialShareActions(
                    url: article.url!, title: article.title, lang: lang),
              ],
              const SizedBox(height: 24),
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
              if (article.faqs.isNotEmpty) ...[
                const SizedBox(height: AppSpacing.section),
                Text(
                    article.faqHeading.isEmpty
                        ? tr(lang, 'Frequently asked questions',
                            'प्रायः सोधिने प्रश्नहरू')
                        : article.faqHeading,
                    style: const TextStyle(
                        fontSize: 23, fontWeight: FontWeight.w800)),
                const SizedBox(height: AppSpacing.block),
                Column(
                  spacing: AppSpacing.block,
                  children: [
                    for (final faq in article.faqs)
                      GuideFaqTile(
                          question: faq.$1, answer: faq.$2, base: article.url),
                  ],
                ),
              ],
              if (article.tags.isNotEmpty) ...[
                const SizedBox(height: AppSpacing.section),
                Text(tr(lang, 'Tags', 'ट्यागहरू'),
                    style: const TextStyle(
                        fontSize: 20, fontWeight: FontWeight.w700)),
                const SizedBox(height: 12),
                Wrap(spacing: 8, runSpacing: 8, children: [
                  for (final tag in article.tags) Chip(label: Text(tag))
                ]),
              ],
              if (snapshot.hasData)
                _RelatedGuides(
                    key: ValueKey(article.id), article: article, lang: lang),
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

class _RelatedGuides extends ConsumerStatefulWidget {
  const _RelatedGuides({super.key, required this.article, required this.lang});
  final BlogArticle article;
  final String lang;
  @override
  ConsumerState<_RelatedGuides> createState() => _RelatedGuidesState();
}

class _RelatedGuidesState extends ConsumerState<_RelatedGuides> {
  late final Future<List<Destination>> _request;
  @override
  void initState() {
    super.initState();
    _request = _load();
  }

  Future<List<Destination>> _load() async {
    String path(Uri url) => url.path.replaceFirst(RegExp(r'/+$'), '');
    final links = html
        .parseFragment(widget.article.contentHtml)
        .querySelectorAll('a')
        .map((a) => webUri(a.attributes['href'], base: widget.article.url))
        .whereType<Uri>()
        .where((u) =>
            const {'ghumnajaun.com', 'www.ghumnajaun.com'}.contains(u.host) &&
            u.path.contains('/destination/'))
        .map(path)
        .toSet();
    if (links.isEmpty) return [];
    try {
      return (await ref.read(apiProvider).mapDirectory(widget.lang))
          .where((d) => d.url != null && links.contains(path(d.url!)))
          .take(6)
          .toList();
    } catch (_) {
      return [];
    }
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<List<Destination>>(
      future: _request,
      builder: (context, snapshot) {
        final guides = snapshot.data ?? [];
        if (guides.isEmpty) return const SizedBox.shrink();
        return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          const SizedBox(height: AppSpacing.section),
          Text(tr(widget.lang, 'Related destinations', 'सम्बन्धित गन्तव्यहरू'),
              style:
                  const TextStyle(fontSize: 23, fontWeight: FontWeight.w800)),
          const SizedBox(height: AppSpacing.block),
          for (final (index, guide) in guides.indexed)
            Padding(
                padding: EdgeInsets.only(
                    bottom: index + 1 < guides.length ? AppSpacing.block : 0),
                child: Material(
                    color: context.palette.card,
                    shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(14),
                        side: BorderSide(color: context.palette.outline)),
                    child: ListTile(
                      contentPadding: const EdgeInsets.symmetric(
                          horizontal: 16, vertical: 8),
                      title: Text(guide.title,
                          style: const TextStyle(
                              fontWeight: FontWeight.w700, height: 1.35)),
                      subtitle:
                          guide.subtitle.isEmpty ? null : Text(guide.subtitle),
                      trailing: const Icon(Icons.chevron_right),
                      onTap: () => Navigator.of(context).push(
                          MaterialPageRoute<void>(
                              settings: const RouteSettings(name: 'destination'),
                              builder: (_) => GuideScreen(initial: guide))),
                    ))),
        ]);
      });
}
