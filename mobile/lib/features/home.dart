import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/preferences.dart';
import '../core/theme.dart';
import '../core/widgets.dart';
import '../models/destination.dart';
import '../models/explore_selection.dart';
import 'guide.dart';
import 'blog.dart';

class HomeScreen extends ConsumerStatefulWidget {
  const HomeScreen({
    super.key,
    required this.lang,
    required this.onExplore,
    this.active = true,
  });

  final String lang;
  final bool active;
  final ValueChanged<ExploreSelection> onExplore;

  @override
  ConsumerState<HomeScreen> createState() => _HomeScreenState();
}

class _HomeData {
  const _HomeData(this.items, this.filters);
  final List<Destination> items;
  final Map<String, List<FilterTerm>> filters;
}

class _HomeScreenState extends ConsumerState<HomeScreen>
    with WidgetsBindingObserver {
  late Future<_HomeData> _request;
  List<RankedDestination> _popular = [];
  Timer? _rankTimer;
  bool _rankLoading = false;
  bool _appVisible = true;
  int _articleRefresh = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _request = _load();
    _refreshPopularity();
    _rankTimer = Timer.periodic(const Duration(minutes: 1), (_) {
      if (widget.active &&
          _appVisible &&
          ModalRoute.of(context)?.isCurrent != false) {
        _refreshPopularity();
      }
    });
  }

  @override
  void didUpdateWidget(covariant HomeScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.active && !oldWidget.active) _refreshPopularity();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    _appVisible = state == AppLifecycleState.resumed;
    if (_appVisible && widget.active) _refreshPopularity();
  }

  @override
  void dispose() {
    _rankTimer?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  Future<void> _refreshPopularity() async {
    if (_rankLoading || ref.read(localPreviewProvider)) return;
    _rankLoading = true;
    try {
      final ranked =
          await ref.read(apiProvider).popularDestinations(widget.lang);
      if (mounted) setState(() => _popular = ranked);
    } catch (_) {
      // Keep the last successful ranking on a transient failure; until
      // verified totals arrive the home screen shows only recent guides.
    } finally {
      _rankLoading = false;
    }
  }

  Future<_HomeData> _load() async {
    final api = ref.read(apiProvider);
    // Start both requests together. A failed taxonomy request must not hide
    // destination guides, which are still independently usable.
    final filters = api.filters(widget.lang).catchError(
          (Object _) => <String, List<FilterTerm>>{},
        );
    final page = await api.destinations(language: widget.lang, perPage: 8);
    return _HomeData(page.items, await filters);
  }

  Future<void> _refresh() async {
    setState(() {
      _request = _load();
      _articleRefresh++;
    });
    unawaited(_refreshPopularity());
    try {
      await _request;
    } catch (_) {
      // The FutureBuilder displays an actionable connection error.
    }
  }

  void _openAll() => widget.onExplore(const ExploreSelection());

  @override
  Widget build(BuildContext context) {
    final lang = widget.lang;
    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView(
        key: const PageStorageKey('home-scroll'),
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(20, 12, 20, 28),
        children: [
          Text(
            tr(lang, 'Where shall we go today?', 'आज कहाँ घुम्न जाने?'),
            style: TextStyle(
              fontSize: lang == 'ne' ? 32 : 35,
              height: 1.13,
              letterSpacing: lang == 'ne' ? 0 : -1.5,
              fontWeight: FontWeight.w800,
              color: context.palette.text,
            ),
          ),
          const SizedBox(height: 9),
          Text(
            tr(
              lang,
              'Explore Nepal, one beautiful place at a time.',
              'नेपालका सुन्दर गन्तव्यहरू खोज्नुहोस्।',
            ),
            style: TextStyle(
                color: context.palette.secondary, fontSize: 15, height: 1.4),
          ),
          const SizedBox(height: 22),
          _SearchShortcut(
            lang: lang,
            onTap: () => widget.onExplore(
              const ExploreSelection(focusSearch: true),
            ),
          ),
          const SizedBox(height: 22),
          FutureBuilder<_HomeData>(
            future: _request,
            builder: (context, snapshot) {
              if (snapshot.connectionState != ConnectionState.done) {
                return Container(
                  height: 239,
                  alignment: Alignment.center,
                  decoration: BoxDecoration(
                    color: context.palette.placeholder,
                    borderRadius: BorderRadius.circular(24),
                  ),
                  child: const CircularProgressIndicator(),
                );
              }
              if (snapshot.hasError) {
                return StateMessage(
                  icon: Icons.cloud_off_outlined,
                  message: tr(
                    lang,
                    'Could not load destinations. Check your connection.',
                    'गन्तव्यहरू लोड भएनन्। इन्टरनेट जाँच गर्नुहोस्।',
                  ),
                  label: tr(lang, 'Try again', 'फेरि प्रयास गर्नुहोस्'),
                  action: _refresh,
                );
              }
              final data = snapshot.data!;
              if (data.items.isEmpty) {
                return StateMessage(
                  message: tr(
                    lang,
                    'No destinations available yet.',
                    'अहिले कुनै गन्तव्य उपलब्ध छैन।',
                  ),
                  label: tr(lang, 'Explore', 'घुम्न जानुहोस्'),
                  action: _openAll,
                );
              }
              // Use the website's actual Jetpack ranking when available.
              // Until it arrives, keep the existing recent-guide fallback.
              final latestLead = data.items.firstWhere(
                (destination) => destination.imageUrl != null,
                orElse: () => data.items.first,
              );
              final ranked = _popular;
              final lead =
                  ranked.isEmpty ? latestLead : ranked.first.destination;
              final rankedIds =
                  ranked.map((item) => item.destination.id).toSet();
              final others = data.items
                  .where((destination) =>
                      destination.id != lead.id &&
                      !rankedIds.contains(destination.id))
                  .take(6)
                  .toList();
              final types = data.filters['place_type'] ?? [];
              final cities = data.filters['place_city'] ?? [];
              final outings = data.filters['outing'] ?? [];

              return Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (ranked.isNotEmpty) ...[
                    _SectionHeading(
                      title: tr(lang, 'Most visited destinations',
                          'सबैभन्दा धेरै हेरिएका गन्तव्यहरू'),
                      actionLabel: tr(lang, 'View all', 'सबै हेर्नुहोस्'),
                      onAction: _openAll,
                    ),
                    const SizedBox(height: AppSpacing.related),
                  ],
                  _HomeHero(
                      destination: lead,
                      lang: lang,
                      views: ranked.isEmpty ? null : ranked.first.views),
                  if (ranked.length > 1) ...[
                    const SizedBox(height: AppSpacing.block),
                    _DestinationGrid(
                      items: ranked
                          .skip(1)
                          .map((item) => item.destination)
                          .toList(),
                      views: {
                        for (final item in ranked)
                          item.destination.id: item.views
                      },
                    ),
                  ],
                  if (types.isNotEmpty) ...[
                    const SizedBox(height: AppSpacing.section),
                    _SectionHeading(
                      title: tr(
                          lang, 'Explore by interest', 'रुचिअनुसार घुम्नुहोस्'),
                      actionLabel: tr(lang, 'See all', 'सबै हेर्नुहोस्'),
                      onAction: _openAll,
                    ),
                    const SizedBox(height: 12),
                    _InterestTiles(
                      terms: types,
                      onSelected: (term) =>
                          widget.onExplore(ExploreSelection(type: term.slug)),
                    ),
                  ],
                  if (others.isNotEmpty) ...[
                    const SizedBox(height: AppSpacing.section),
                    _SectionHeading(
                      title: tr(lang, 'Discover more places', 'थप गन्तव्यहरू'),
                      actionLabel: tr(lang, 'View all', 'सबै हेर्नुहोस्'),
                      onAction: _openAll,
                    ),
                    const SizedBox(height: 12),
                    _DestinationGrid(items: others),
                  ],
                  if (cities.isNotEmpty) ...[
                    const SizedBox(height: AppSpacing.section),
                    _SectionHeading(
                      title: tr(lang, 'Browse by city', 'सहरअनुसार खोज्नुहोस्'),
                    ),
                    const SizedBox(height: AppSpacing.related),
                    Wrap(
                      spacing: 8,
                      runSpacing: AppSpacing.compact,
                      children: [
                        for (final city in cities.take(12))
                          _BrowseChip(
                            label: city.name,
                            icon: Icons.location_on_outlined,
                            onPressed: () => widget.onExplore(
                              ExploreSelection(city: city.slug),
                            ),
                          ),
                      ],
                    ),
                  ],
                  if (outings.isNotEmpty) ...[
                    const SizedBox(height: AppSpacing.section),
                    _SectionHeading(
                      title:
                          tr(lang, 'Find your kind of trip', 'यात्राको प्रकार'),
                    ),
                    const SizedBox(height: AppSpacing.related),
                    Wrap(
                      spacing: 8,
                      runSpacing: AppSpacing.compact,
                      children: [
                        for (final outing in outings.take(10))
                          _BrowseChip(
                            label: outing.name,
                            icon: Icons.explore_outlined,
                            onPressed: () => widget.onExplore(
                              ExploreSelection(category: outing.slug),
                            ),
                          ),
                      ],
                    ),
                  ],
                ],
              );
            },
          ),
          LatestArticles(
              key: ValueKey('latest-articles-$lang-$_articleRefresh'),
              lang: lang),
        ],
      ),
    );
  }
}

class _SearchShortcut extends StatelessWidget {
  const _SearchShortcut({required this.lang, required this.onTap});
  final String lang;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Material(
        color: context.palette.card,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(18),
          side: BorderSide(color: context.palette.outline),
        ),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 15, vertical: 14),
            child: Row(
              children: [
                Icon(Icons.search_rounded,
                    size: 25, color: context.palette.accent),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    tr(lang, 'Search destinations', 'गन्तव्य खोज्नुहोस्'),
                    style: TextStyle(
                        fontSize: 15, color: context.palette.secondary),
                  ),
                ),
                Container(
                  width: 38,
                  height: 38,
                  decoration: BoxDecoration(
                    color: context.palette.accent,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Icon(Icons.arrow_forward_rounded,
                      color: context.palette.onAccent, size: 21),
                ),
              ],
            ),
          ),
        ),
      );
}

void _openGuide(BuildContext context, Destination destination) {
  Navigator.of(context).push(MaterialPageRoute<void>(
    builder: (_) => GuideScreen(initial: destination),
  ));
}

class _HomeHero extends StatelessWidget {
  const _HomeHero({required this.destination, required this.lang, this.views});
  final Destination destination;
  final String lang;
  final int? views;

  @override
  Widget build(BuildContext context) {
    final scale = MediaQuery.textScalerOf(context).scale(1);
    return LayoutBuilder(
      builder: (context, constraints) {
        final height =
            (constraints.maxWidth * .70).clamp(220.0, 310.0).toDouble() +
                math.max(0.0, (scale - 1) * 58);
        return Material(
          color: forest,
          borderRadius: BorderRadius.circular(24),
          clipBehavior: Clip.antiAlias,
          child: SizedBox(
            height: height,
            child: Stack(
              fit: StackFit.expand,
              children: [
                DestinationPhoto(
                  url: destination.imageUrl,
                  mediaId: destination.imageId,
                  alt: destination.imageAlt,
                ),
                const DecoratedBox(
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      begin: Alignment.topCenter,
                      end: Alignment.bottomCenter,
                      colors: [
                        Color(0x000d2117),
                        Color(0x080d2117),
                        Color(0xdd0d2117),
                      ],
                      stops: [0, .28, 1],
                    ),
                  ),
                ),
                Material(
                  color: Colors.transparent,
                  child: InkWell(
                    onTap: () => _openGuide(context, destination),
                    child: Padding(
                      padding: const EdgeInsets.fromLTRB(18, 16, 18, 17),
                      child: Align(
                        alignment: Alignment.bottomCenter,
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.end,
                          children: [
                            Expanded(
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  if (destination.subtitle.isNotEmpty) ...[
                                    Row(
                                      children: [
                                        Icon(Icons.location_on_outlined,
                                            color: Color(0xffe5eddf), size: 16),
                                        const SizedBox(width: 4),
                                        Expanded(
                                          child: Text(
                                            destination.subtitle,
                                            maxLines: 2,
                                            overflow: TextOverflow.ellipsis,
                                            style: TextStyle(
                                              fontSize: 13,
                                              color: Color(0xffe5eddf),
                                              fontWeight: FontWeight.w500,
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 6),
                                  ],
                                  Text(
                                    destination.title,
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 29,
                                      fontWeight: FontWeight.w800,
                                      height: 1.12,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(width: 10),
                            Tooltip(
                              message:
                                  tr(lang, 'Open guide', 'गाइड हेर्नुहोस्'),
                              child: Container(
                                width: 46,
                                height: 46,
                                decoration: BoxDecoration(
                                  color: Color(0xfff8f4e9),
                                  shape: BoxShape.circle,
                                ),
                                child: const Icon(Icons.arrow_outward_rounded,
                                    color: forest, size: 24),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
                Positioned(
                  top: 11,
                  right: views == null ? 11 : null,
                  left: views == null ? null : 11,
                  child: SaveButton(destination: destination, compact: true),
                ),
                if (views != null && views! > 0)
                  Positioned(
                      top: 13, right: 12, child: _ViewBadge(views: views!)),
              ],
            ),
          ),
        );
      },
    );
  }
}

class _SectionHeading extends StatelessWidget {
  const _SectionHeading({required this.title, this.actionLabel, this.onAction});
  final String title;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) => Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Expanded(
            child: Text(
              title,
              style: TextStyle(
                color: context.palette.text,
                fontSize: 21,
                height: 1.25,
                letterSpacing: -.35,
                fontWeight: FontWeight.w800,
              ),
            ),
          ),
          if (onAction != null && actionLabel != null) ...[
            const SizedBox(width: AppSpacing.compact),
            TextButton(
              onPressed: onAction,
              style: TextButton.styleFrom(
                foregroundColor: context.palette.accent,
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 8),
              ),
              child: Text(actionLabel!),
            ),
          ],
        ],
      );
}

/// Match real WordPress term slugs, including their Nepali variants.
IconData interestIcon(String slug) {
  final normalized = slug.toLowerCase().replaceFirst(RegExp(r'-ne$'), '');
  if (normalized.contains('amusement')) return Icons.attractions_outlined;
  if (normalized.contains('trampoline')) return Icons.sports_gymnastics;
  if (normalized.contains('science')) return Icons.science_outlined;
  if (normalized.contains('zoo')) return Icons.pets_outlined;
  if (normalized.contains('stupa') || normalized.contains('monastery')) {
    return Icons.temple_buddhist_outlined;
  }
  if (normalized.contains('temple') ||
      normalized.contains('pilgrimage') ||
      normalized.contains('relig')) {
    return Icons.temple_hindu_outlined;
  }
  if (normalized.contains('forest') || normalized.contains('pine')) {
    return Icons.forest_outlined;
  }
  if (normalized.contains('garden')) return Icons.local_florist_outlined;
  if (normalized.contains('picnic')) return Icons.deck_outlined;
  if (normalized.contains('food')) return Icons.restaurant_outlined;
  if (normalized.contains('heritage') || normalized.contains('museum')) {
    return Icons.account_balance_outlined;
  }
  if (normalized.contains('walk') ||
      normalized.contains('hiking') ||
      normalized.contains('trek')) {
    return Icons.hiking_rounded;
  }
  if (normalized.contains('village') || normalized.contains('countryside')) {
    return Icons.agriculture_outlined;
  }
  if (normalized.contains('town')) return Icons.location_city_outlined;
  if (normalized.contains('water-park')) return Icons.pool_outlined;
  if (normalized.contains('lake') || normalized.contains('water')) {
    return Icons.water_outlined;
  }
  if (normalized.contains('hill') || normalized.contains('view')) {
    return Icons.landscape_outlined;
  }
  if (normalized.contains('park') || normalized.contains('nature')) {
    return Icons.park_outlined;
  }
  if (normalized.contains('family') || normalized.contains('fun')) {
    return Icons.family_restroom_rounded;
  }
  return Icons.explore_outlined;
}

class _InterestTiles extends StatelessWidget {
  const _InterestTiles({required this.terms, required this.onSelected});
  final List<FilterTerm> terms;
  final ValueChanged<FilterTerm> onSelected;

  @override
  Widget build(BuildContext context) => LayoutBuilder(
        builder: (context, constraints) {
          // Match a small sample catalog gracefully and allow horizontal
          // scrolling once the real site's catalog has more categories.
          final scale = MediaQuery.textScalerOf(context).scale(1);
          final visibleCount = math.min(scale > 1.3 ? 2 : 3, terms.length);
          final tileHeight = 88 + 40 * scale;
          final tileWidth =
              ((constraints.maxWidth - 10 * (visibleCount - 1)) / visibleCount)
                  .clamp(96.0, 230.0)
                  .toDouble();
          return SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                for (var i = 0; i < terms.length; i++)
                  Padding(
                    padding:
                        EdgeInsets.only(right: i == terms.length - 1 ? 0 : 10),
                    child: SizedBox(
                      width: tileWidth,
                      height: tileHeight,
                      child: _InterestTile(
                        key: ValueKey('interest-${terms[i].slug}'),
                        term: terms[i],
                        onTap: () => onSelected(terms[i]),
                        tint: context.palette.interestTints[i % 3],
                      ),
                    ),
                  ),
              ],
            ),
          );
        },
      );
}

class _InterestTile extends StatelessWidget {
  const _InterestTile(
      {super.key, required this.term, required this.onTap, required this.tint});
  final FilterTerm term;
  final VoidCallback onTap;
  final Color tint;

  @override
  Widget build(BuildContext context) => Material(
        color: context.palette.card,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(17),
          side: BorderSide(color: context.palette.outline),
        ),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.all(13),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 44,
                  height: 44,
                  alignment: Alignment.center,
                  decoration: BoxDecoration(
                    color: tint,
                    borderRadius: BorderRadius.circular(13),
                  ),
                  child: Icon(interestIcon(term.slug),
                      color: context.palette.accent, size: 25),
                ),
                const SizedBox(height: 11),
                Tooltip(
                  message: term.name,
                  child: Text(
                    term.name,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      color: context.palette.text,
                      fontSize: 14,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      );
}

class _BrowseChip extends StatelessWidget {
  const _BrowseChip(
      {required this.label, required this.icon, required this.onPressed});
  final String label;
  final IconData icon;
  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) => ActionChip(
        avatar: Icon(icon, size: 17, color: context.palette.accent),
        label: Text(label),
        onPressed: onPressed,
        backgroundColor: context.palette.card,
        side: BorderSide(color: context.palette.outline),
        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 8),
      );
}

class _DestinationGrid extends StatelessWidget {
  const _DestinationGrid({required this.items, this.views = const {}});
  final List<Destination> items;
  final Map<int, int> views;

  @override
  Widget build(BuildContext context) => LayoutBuilder(
        builder: (context, constraints) {
          final twoColumns = constraints.maxWidth >= 280 &&
              MediaQuery.textScalerOf(context).scale(1) < 1.5;
          final width = twoColumns
              ? (constraints.maxWidth - 12) / 2
              : constraints.maxWidth;
          final columns = twoColumns ? 2 : 1;
          return Column(
            children: [
              for (var index = 0; index < items.length; index += columns)
                Padding(
                  padding: EdgeInsets.only(
                      bottom: index + columns < items.length
                          ? AppSpacing.block
                          : 0),
                  child: twoColumns
                      ? IntrinsicHeight(
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              Expanded(
                                  child: _SmallDestinationCard(
                                      destination: items[index],
                                      views: views[items[index].id])),
                              const SizedBox(width: 12),
                              Expanded(
                                  child: index + 1 < items.length
                                      ? _SmallDestinationCard(
                                          destination: items[index + 1],
                                          views: views[items[index + 1].id])
                                      : const SizedBox.shrink()),
                            ],
                          ),
                        )
                      : SizedBox(
                          width: width,
                          child: _SmallDestinationCard(
                              destination: items[index],
                              views: views[items[index].id])),
                ),
            ],
          );
        },
      );
}

class _SmallDestinationCard extends StatelessWidget {
  const _SmallDestinationCard({required this.destination, this.views});
  final Destination destination;
  final int? views;

  @override
  Widget build(BuildContext context) => Material(
        color: context.palette.card,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(18),
          side: BorderSide(color: context.palette.outline),
        ),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: () => _openGuide(context, destination),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              AspectRatio(
                aspectRatio: 1.27,
                child: Stack(
                  fit: StackFit.expand,
                  children: [
                    DestinationPhoto(
                      url: destination.imageUrl,
                      mediaId: destination.imageId,
                      alt: destination.imageAlt,
                    ),
                    Positioned(
                      top: 7,
                      right: views == null ? 7 : null,
                      left: views == null ? null : 7,
                      child:
                          SaveButton(destination: destination, compact: true),
                    ),
                    if (views != null && views! > 0)
                      Positioned(
                          top: 9, right: 7, child: _ViewBadge(views: views!)),
                  ],
                ),
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(14, 14, 14, 16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      destination.title,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        color: context.palette.text,
                        fontSize: 17,
                        fontWeight: FontWeight.w800,
                        height: 1.2,
                      ),
                    ),
                    if (destination.subtitle.isNotEmpty) ...[
                      const SizedBox(height: 9),
                      Row(
                        children: [
                          Icon(Icons.location_on_outlined,
                              size: 14, color: context.palette.secondary),
                          const SizedBox(width: 3),
                          Expanded(
                            child: Text(
                              destination.subtitle,
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                  fontSize: 12,
                                  color: context.palette.secondary),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ),
        ),
      );
}

class _ViewBadge extends StatelessWidget {
  const _ViewBadge({required this.views});
  final int views;
  @override
  Widget build(BuildContext context) => Semantics(
        label: '$views views',
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
          decoration: BoxDecoration(
            color: const Color(0xdd214638),
            borderRadius: BorderRadius.circular(18),
          ),
          child: Row(mainAxisSize: MainAxisSize.min, children: [
            const Icon(Icons.visibility_outlined,
                color: Colors.white, size: 15),
            const SizedBox(width: 4),
            Text('$views',
                style: const TextStyle(
                    color: Colors.white,
                    fontSize: 12,
                    fontWeight: FontWeight.w600)),
          ]),
        ),
      );
}
