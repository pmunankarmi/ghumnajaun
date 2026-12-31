import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/preferences.dart';
import '../core/navigation_icons.dart';
import '../core/theme.dart';
import '../core/tab_swipe.dart';
import '../core/widgets.dart';
import '../models/destination.dart';
import '../models/explore_selection.dart';
import 'guide.dart';
import 'home.dart';
import 'more.dart';
import 'map_screen.dart';

class CatalogShell extends ConsumerStatefulWidget {
  const CatalogShell({super.key});
  @override
  ConsumerState<CatalogShell> createState() => _CatalogShellState();
}

class _CatalogShellState extends ConsumerState<CatalogShell>
    with TickerProviderStateMixin {
  late final AnimationController _tabAnimation = AnimationController(
    vsync: this,
    duration: const Duration(milliseconds: 360),
    value: 1,
  );
  late final AnimationController _moreAnimation = AnimationController(
    vsync: this,
    duration: const Duration(milliseconds: 380),
    reverseDuration: const Duration(milliseconds: 320),
  );
  double _tabDirection = 1;
  int _tab = 0;
  int _contentTab = 0;
  bool _mapVisited = false;
  int _exploreLaunch = 0;
  String _exploreLanguage = '';
  ExploreSelection _selection = const ExploreSelection();

  void _openExplore(ExploreSelection selection) {
    setState(() {
      _selection = selection;
      _exploreLanguage = ref.read(preferencesProvider).language;
      _exploreLaunch++;
    });
    _selectTab(1);
  }

  void _selectTab(int index) {
    FocusManager.instance.primaryFocus?.unfocus();
    if (_tab == index) return;
    final wasMore = _tab == 4;
    final openingMore = index == 4;
    final reduceMotion = MediaQuery.disableAnimationsOf(context);
    _tabDirection = index > _contentTab ? 1 : -1;
    setState(() {
      _tab = index;
      if (!openingMore) _contentTab = index;
      if (index == 2) _mapVisited = true;
    });
    if (openingMore) {
      // Leave the current page behind the moving panel; keep the green
      // bottom bar fixed rather than sliding the entire Scaffold.
      _tabAnimation.value = 1;
      if (reduceMotion) {
        _moreAnimation.value = 1;
      } else {
        _moreAnimation.forward();
      }
    } else if (wasMore || !_moreAnimation.isDismissed) {
      _tabAnimation.value = 1;
      if (reduceMotion) {
        _moreAnimation.value = 0;
      } else {
        _moreAnimation.reverse();
      }
    } else if (reduceMotion) {
      _tabAnimation.value = 1;
    } else {
      _tabAnimation.forward(from: 0);
    }
  }

  Widget _retainedTab(int index, Widget child) => TickerMode(
      enabled: _tab == index, child: child);

  void _closeMore() {
    if (_tab == 4) _selectTab(_contentTab);
  }

  void _navigateBySwipe(int direction) {
    final next = _tab + direction;
    if (next >= 0 && next <= 4) _selectTab(next);
  }

  @override
  void dispose() {
    _tabAnimation.dispose();
    _moreAnimation.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final prefs = ref.watch(preferencesProvider);
    final lang = prefs.language;
    return PopScope<void>(
      canPop: _tab != 4,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _closeMore();
      },
      child: Scaffold(
        appBar: AppBar(
          toolbarHeight: 62,
          leading: _tab == 4 ? BackButton(onPressed: _closeMore) : null,
          leadingWidth: _tab == 4 ? 48 : null,
          titleSpacing: _tab == 4 ? 0 : 20,
          title: Align(
            alignment: Alignment.centerLeft,
            child: SizedBox(
              width: 179,
              height: 36,
              child: Image.asset(
                context.palette.dark
                    ? 'assets/logo-dark.png'
                    : 'assets/logo.png',
                fit: BoxFit.contain,
                alignment: Alignment.centerLeft,
                semanticLabel: 'Ghumna Jaun',
              ),
            ),
          ),
          actions: [
            IconButton(
              tooltip: context.palette.dark
                  ? tr(lang, 'Switch to light mode', 'उज्यालो मोड')
                  : tr(lang, 'Switch to dark mode', 'अँध्यारो मोड'),
              onPressed: () => prefs.setAppearance(context.palette.dark
                  ? AppAppearance.light
                  : AppAppearance.dark),
              icon: Icon(
                  context.palette.dark
                      ? Icons.light_mode_outlined
                      : Icons.dark_mode_outlined,
                  color: context.palette.accent),
            ),
            PopupMenuButton<String>(
              tooltip: tr(lang, 'Language', 'भाषा'),
              initialValue: lang,
              onSelected: prefs.setLanguage,
              itemBuilder: (_) => const [
                PopupMenuItem(value: 'en', child: Text('English')),
                PopupMenuItem(value: 'ne', child: Text('नेपाली')),
              ],
              child: Padding(
                padding: const EdgeInsets.only(right: 12, top: 10, bottom: 10),
                child: Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                  decoration: BoxDecoration(
                    color: context.palette.card,
                    border: Border.all(color: context.palette.outline),
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.language,
                          size: 19, color: context.palette.accent),
                      const SizedBox(width: 5),
                      Text(lang == 'en' ? 'EN' : 'ने',
                          style: TextStyle(
                              fontWeight: FontWeight.w700,
                              color: context.palette.accent)),
                      Icon(Icons.expand_more,
                          size: 17, color: context.palette.accent),
                    ],
                  ),
                ),
              ),
            ),
          ],
        ),
        body: ClipRect(
          child: Stack(
            fit: StackFit.expand,
            children: [
              AnimatedBuilder(
                animation: _moreAnimation,
                builder: (context, child) => Offstage(
                  offstage: _tab == 4 && _moreAnimation.isCompleted,
                  child: IgnorePointer(
                    ignoring: _tab == 4,
                    child:
                        ExcludeSemantics(excluding: _tab == 4, child: child!),
                  ),
                ),
                child: SlideTransition(
                  key: const ValueKey('tab-slide'),
                  position: _tabAnimation.drive(
                    Tween<Offset>(
                      begin: Offset(_tabDirection * .40, 0),
                      end: Offset.zero,
                    ).chain(CurveTween(curve: Curves.easeOutCubic)),
                  ),
                  child: IndexedStack(
                    index: _contentTab,
                    children: [
                      _retainedTab(0, TabSwipeRegion(
                        onSwipe: _navigateBySwipe,
                        child: HomeScreen(
                          key: ValueKey('home-$lang'),
                          lang: lang,
                          active: _tab == 0,
                          onExplore: _openExplore,
                        ),
                      )),
                      _retainedTab(1, TabSwipeRegion(
                        onSwipe: _navigateBySwipe,
                        child: ExploreScreen(
                          key: ValueKey('explore-$lang-$_exploreLaunch'),
                          lang: lang,
                          initialSelection: _exploreLanguage == lang
                              ? _selection
                              : const ExploreSelection(),
                        ),
                      )),
                      if (_mapVisited)
                        _retainedTab(2, DestinationMapScreen(
                          key: ValueKey('map-$lang'),
                          lang: lang,
                          onTabSwipe: _navigateBySwipe,
                        ))
                      else
                        const SizedBox.shrink(),
                      _retainedTab(3, TabSwipeRegion(
                        onSwipe: _navigateBySwipe,
                        child: SavedScreen(
                          lang: lang,
                          onExplore: () =>
                              _openExplore(const ExploreSelection()),
                        ),
                      )),
                    ],
                  ),
                ),
              ),
              AnimatedBuilder(
                animation: _moreAnimation,
                builder: (context, child) => Offstage(
                  offstage: _tab != 4 && _moreAnimation.isDismissed,
                  child: IgnorePointer(
                    ignoring: _tab != 4,
                    child:
                        ExcludeSemantics(excluding: _tab != 4, child: child!),
                  ),
                ),
                child: SlideTransition(
                  key: const ValueKey('more-slide'),
                  position: _moreAnimation.drive(
                    Tween<Offset>(begin: const Offset(0, 1), end: Offset.zero)
                        .chain(CurveTween(curve: Curves.easeOutCubic)),
                  ),
                  child: ColoredBox(
                    color: context.palette.background,
                    child: _retainedTab(4, TabSwipeRegion(
                      onSwipe: _navigateBySwipe,
                      child: MoreScreen(
                        lang: lang,
                        onExplore: () => _openExplore(const ExploreSelection()),
                      ),
                    )),
                  ),
                ),
              ),
            ],
          ),
        ),
        bottomNavigationBar: AnnotatedRegion<SystemUiOverlayStyle>(
          value: const SystemUiOverlayStyle(
            systemNavigationBarColor: forest,
            systemNavigationBarIconBrightness: Brightness.light,
            systemNavigationBarContrastEnforced: false,
          ),
          child: TabSwipeRegion(
            onSwipe: _navigateBySwipe,
            child: NavigationBar(
              height: 76,
              selectedIndex: _tab,
              onDestinationSelected: _selectTab,
              labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
              destinations: [
                NavigationDestination(
                  icon: const BottomNavIcon(NavGlyph.home),
                  label: tr(lang, 'Home', 'गृह'),
                ),
                NavigationDestination(
                  icon: const BottomNavIcon(NavGlyph.explore),
                  label: tr(lang, 'Explore', 'खोज'),
                ),
                NavigationDestination(
                  icon: const BottomNavIcon(NavGlyph.map),
                  label: tr(lang, 'Map', 'नक्सा'),
                ),
                NavigationDestination(
                  icon: const BottomNavIcon(NavGlyph.saved),
                  label: tr(lang, 'Saved', 'सुरक्षित'),
                ),
                NavigationDestination(
                  icon: const BottomNavIcon(NavGlyph.more),
                  label: tr(lang, 'More', 'थप'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class ExploreScreen extends ConsumerStatefulWidget {
  const ExploreScreen({
    super.key,
    required this.lang,
    this.initialSelection = const ExploreSelection(),
    this.mapMode = false,
  });
  final String lang;
  final ExploreSelection initialSelection;
  final bool mapMode;
  @override
  ConsumerState<ExploreScreen> createState() => _ExploreScreenState();
}

class _ExploreScreenState extends ConsumerState<ExploreScreen> {
  final _search = TextEditingController();
  final _scroll = ScrollController();
  Timer? _debounce;
  final _items = <Destination>[];
  Map<String, List<FilterTerm>> _filters = {};
  String _city = '', _type = '', _category = '';
  int _page = 0, _generation = 0;
  bool _loading = true, _hasMore = true, _failed = false;
  bool _grid = true;
  bool get _hasFilters =>
      _city.isNotEmpty || _type.isNotEmpty || _category.isNotEmpty;

  @override
  void initState() {
    super.initState();
    _city = widget.initialSelection.city;
    _type = widget.initialSelection.type;
    _category = widget.initialSelection.category;
    _fetch(reset: true);
    _loadFilters();
  }

  Future<void> _loadFilters() async {
    try {
      final filters = await ref.read(apiProvider).filters(widget.lang);
      if (mounted) setState(() => _filters = filters);
    } catch (_) {
      // Search remains usable when filter metadata is unavailable.
    }
  }

  Future<void> _fetch({required bool reset}) async {
    if (!reset && (_loading || !_hasMore)) return;
    final generation = ++_generation;
    final next = reset ? 1 : _page + 1;
    setState(() {
      _loading = true;
      _failed = false;
      if (reset) {
        _items.clear();
        _page = 0;
        _hasMore = true;
      }
    });
    try {
      final result = await ref.read(apiProvider).destinations(
            language: widget.lang,
            page: next,
            summaryOnly: true,
            query: _search.text.trim(),
            city: _city,
            type: _type,
            category: _category,
          );
      if (!mounted || generation != _generation) return;
      setState(() {
        final ids = _items.map((item) => item.id).toSet();
        _items.addAll(result.items.where((item) => ids.add(item.id)));
        _page = result.page;
        _hasMore = result.hasMore && result.items.isNotEmpty;
        _loading = false;
      });
    } catch (_) {
      if (!mounted || generation != _generation) return;
      setState(() {
        _loading = false;
        _failed = true;
      });
    }
  }

  void _searchChanged(String value) {
    _debounce?.cancel();
    if (_scroll.hasClients) _scroll.jumpTo(0);
    // Invalidate any old request immediately, not after the debounce.
    setState(() {
      _generation++;
      _loading = true;
      _failed = false;
      _items.clear();
      _page = 0;
      _hasMore = true;
    });
    _debounce = Timer(
      const Duration(milliseconds: 400),
      () => _fetch(reset: true),
    );
  }

  void _submit() {
    _debounce?.cancel();
    if (_scroll.hasClients) _scroll.jumpTo(0);
    _fetch(reset: true);
  }

  void _clearFilters({bool includeSearch = false}) {
    _city = _type = _category = '';
    if (includeSearch) _search.clear();
    _submit();
  }

  @override
  void dispose() {
    _generation++;
    _debounce?.cancel();
    _search.dispose();
    _scroll.dispose();
    super.dispose();
  }

  Widget _filter(
    String key,
    String label,
    String value,
    ValueChanged<String> onChange,
  ) {
    final options = _filters[key] ?? [];
    if (options.isEmpty) return const SizedBox.shrink();
    final selected = options.where((term) => term.slug == value);
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: PopupMenuButton<String>(
        tooltip: label,
        initialValue: value,
        onSelected: (selection) {
          onChange(selection);
          _submit();
        },
        itemBuilder: (_) => [
          PopupMenuItem(value: '', child: Text(tr(widget.lang, 'All', 'सबै'))),
          ...options.map(
            (term) => PopupMenuItem(value: term.slug, child: Text(term.name)),
          ),
        ],
        child: Chip(
          label: Text(
            value.isEmpty
                ? label
                : (selected.isEmpty ? label : selected.first.name),
          ),
          avatar: Icon(Icons.expand_more, size: 18),
          side: BorderSide(
              color: value.isEmpty
                  ? context.palette.outline
                  : context.palette.accent),
          backgroundColor:
              value.isEmpty ? context.palette.card : context.palette.selected,
        ),
      ),
    );
  }

  List<Widget> _filterChips({VoidCallback? refresh}) => [
        _filter('place_city', tr(widget.lang, 'City', 'सहर'), _city, (v) {
          _city = v;
          refresh?.call();
        }),
        _filter(
            'place_type', tr(widget.lang, 'Place type', 'ठाउँको प्रकार'), _type,
            (v) {
          _type = v;
          refresh?.call();
        }),
        _filter('outing', tr(widget.lang, 'Trip type', 'यात्राको प्रकार'),
            _category, (v) {
          _category = v;
          refresh?.call();
        }),
      ];

  void _showFilterSheet() {
    FocusManager.instance.primaryFocus?.unfocus();
    showModalBottomSheet<void>(
      context: context,
      useSafeArea: true,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (sheetContext) => StatefulBuilder(
        builder: (context, updateSheet) {
          void refresh() => updateSheet(() {});
          final lang = widget.lang;
          return SafeArea(
            top: false,
            child: ConstrainedBox(
              constraints: BoxConstraints(
                  maxHeight: MediaQuery.sizeOf(context).height * .72),
              child: SingleChildScrollView(
                padding: const EdgeInsets.fromLTRB(20, 0, 20, 24),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text(tr(lang, 'Filters and view', 'फिल्टर र दृश्य'),
                        style: const TextStyle(
                            fontSize: 21, fontWeight: FontWeight.w700)),
                    if (_filters.isNotEmpty) ...[
                      const SizedBox(height: AppSpacing.related),
                      Wrap(
                        runSpacing: AppSpacing.compact,
                        children: _filterChips(refresh: refresh),
                      ),
                    ],
                    if (_hasFilters)
                      Align(
                        alignment: Alignment.centerLeft,
                        child: TextButton.icon(
                          onPressed: () {
                            _clearFilters();
                            refresh();
                          },
                          icon: const Icon(Icons.filter_alt_off_outlined,
                              size: 18),
                          label: Text(
                              tr(lang, 'Clear filters', 'फिल्टर हटाउनुहोस्')),
                        ),
                      ),
                    if (!widget.mapMode) ...[
                      const SizedBox(height: AppSpacing.block),
                      Row(children: [
                        Expanded(child: Text(tr(lang, 'View', 'दृश्य'))),
                        CatalogViewToggle(
                            lang: lang,
                            grid: _grid,
                            onChange: (value) {
                              setState(() => _grid = value);
                              refresh();
                            }),
                      ]),
                    ],
                    const SizedBox(height: AppSpacing.block),
                    FilledButton(
                      onPressed: () => Navigator.of(sheetContext).pop(),
                      child: Text(tr(lang, 'Done', 'भयो')),
                    ),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _stickySearch(BuildContext context) {
    final lang = widget.lang;
    return ColoredBox(
      key: const ValueKey('explore-sticky-search'),
      color: context.palette.background,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 6, 20, AppSpacing.related),
        child: Row(
          children: [
            Expanded(
              child: TextField(
                controller: _search,
                autofocus: widget.initialSelection.focusSearch,
                onChanged: _searchChanged,
                onSubmitted: (_) => _submit(),
                textInputAction: TextInputAction.search,
                decoration: InputDecoration(
                  hintText: tr(lang, 'Search places', 'ठाउँ खोज्नुहोस्'),
                  prefixIcon: const Icon(Icons.search),
                  suffixIcon: IconButton(
                    icon: const Icon(Icons.clear),
                    tooltip: tr(lang, 'Clear search', 'खोज हटाउनुहोस्'),
                    onPressed: () {
                      _search.clear();
                      _submit();
                    },
                  ),
                ),
              ),
            ),
            const SizedBox(width: AppSpacing.compact),
            IconButton.filledTonal(
              tooltip: tr(lang, 'Filters and view', 'फिल्टर र दृश्य'),
              onPressed: _showFilterSheet,
              icon: const Icon(Icons.tune_rounded),
              style: IconButton.styleFrom(
                minimumSize: const Size.square(48),
                foregroundColor: context.palette.accent,
                backgroundColor: _hasFilters
                    ? context.palette.selected
                    : context.palette.card,
                side: BorderSide(
                    color: _hasFilters
                        ? context.palette.accent
                        : context.palette.outline),
                shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14)),
              ),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final lang = widget.lang;
    return RefreshIndicator(
      onRefresh: () => _fetch(reset: true),
      child: CustomScrollView(
        key: const ValueKey('explore-scroll'),
        controller: _scroll,
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(20, 12, 20, 10),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    widget.mapMode
                        ? tr(lang, 'Find places on the map',
                            'नक्सामा ठाउँ खोज्नुहोस्')
                        : tr(lang, 'Explore destinations',
                            'गन्तव्यहरू खोज्नुहोस्'),
                    style: const TextStyle(
                        fontSize: 27, fontWeight: FontWeight.w700),
                  ),
                  if (widget.mapMode) ...[
                    const SizedBox(height: 6),
                    Text(
                      tr(lang, 'Choose a destination to open in Google Maps.',
                          'गन्तव्य छान्नुहोस् र गुगल नक्सामा खोल्नुहोस्।'),
                      style: TextStyle(color: context.palette.secondary),
                    ),
                  ],
                ],
              ),
            ),
          ),
          // Only the compact search row stays at the top of the viewport.
          // The page title, filter chips, and result count scroll away.
          PinnedHeaderSliver(child: _stickySearch(context)),
          if (_filters.isNotEmpty ||
              _hasFilters ||
              (!widget.mapMode && _items.isNotEmpty))
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(20, 0, 20, AppSpacing.block),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (_filters.isNotEmpty)
                      SingleChildScrollView(
                        scrollDirection: Axis.horizontal,
                        child: Row(children: _filterChips()),
                      ),
                    if (_hasFilters) ...[
                      const SizedBox(height: AppSpacing.compact),
                      TextButton.icon(
                        onPressed: () => _clearFilters(),
                        icon:
                            const Icon(Icons.filter_alt_off_outlined, size: 18),
                        label: Text(
                            tr(lang, 'Clear filters', 'फिल्टर हटाउनुहोस्')),
                      ),
                    ],
                    if (!widget.mapMode && _items.isNotEmpty) ...[
                      const SizedBox(height: AppSpacing.related),
                      Row(children: [
                        Expanded(
                          child: Text(
                            _hasMore
                                ? tr(
                                    lang,
                                    'Showing ${_items.length} ${_items.length == 1 ? 'place' : 'places'}',
                                    '${_items.length} ठाउँहरू देखाउँदै')
                                : tr(
                                    lang,
                                    '${_items.length} ${_items.length == 1 ? 'place' : 'places'}',
                                    '${_items.length} गन्तव्यहरू'),
                            style: TextStyle(
                                color: context.palette.secondary,
                                fontWeight: FontWeight.w600),
                          ),
                        ),
                        CatalogViewToggle(
                            lang: lang,
                            grid: _grid,
                            onChange: (value) => setState(() => _grid = value)),
                      ]),
                    ],
                  ],
                ),
              ),
            ),
          if (_items.isEmpty)
            SliverFillRemaining(
              hasScrollBody: false,
              child: _loading
                  ? const Center(child: CircularProgressIndicator())
                  : StateMessage(
                      icon:
                          _failed ? Icons.cloud_off_outlined : Icons.search_off,
                      message: _failed
                          ? tr(lang, 'Could not load destinations.',
                              'गन्तव्यहरू लोड भएनन्।')
                          : tr(lang, 'No matching destinations.',
                              'मिल्ने गन्तव्य भेटिएन।'),
                      label: _failed
                          ? tr(lang, 'Try again', 'फेरि प्रयास गर्नुहोस्')
                          : (_hasFilters || _search.text.isNotEmpty)
                              ? tr(lang, 'Clear search and filters',
                                  'खोज र फिल्टर हटाउनुहोस्')
                              : null,
                      action: _failed
                          ? _submit
                          : (_hasFilters || _search.text.isNotEmpty)
                              ? () => _clearFilters(includeSearch: true)
                              : null,
                    ),
            )
          else
            DestinationRows(
              items: _items,
              grid: _grid && !widget.mapMode,
              mapMode: widget.mapMode,
              lang: lang,
              footer: _loading
                  ? const Center(
                      child: Padding(
                        padding: EdgeInsets.all(16),
                        child: CircularProgressIndicator(),
                      ),
                    )
                  : (_hasMore || _failed)
                      ? OutlinedButton(
                          onPressed: () => _fetch(reset: false),
                          child: Text(_failed
                              ? tr(lang, 'Try again', 'फेरि प्रयास गर्नुहोस्')
                              : tr(lang, 'Load more', 'अझै हेर्नुहोस्')),
                        )
                      : null,
            ),
        ],
      ),
    );
  }
}

class MapDestinationCard extends StatelessWidget {
  const MapDestinationCard(
      {super.key, required this.destination, required this.lang});
  final Destination destination;
  final String lang;

  @override
  Widget build(BuildContext context) {
    final hasPin =
        destination.latitude != null && destination.longitude != null;
    return Material(
      color: context.palette.card,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: BorderSide(color: context.palette.outline),
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        children: [
          ListTile(
            contentPadding: const EdgeInsets.fromLTRB(12, 12, 8, 4),
            leading: ClipRRect(
              borderRadius: BorderRadius.circular(10),
              child: SizedBox(
                width: 62,
                height: 62,
                child: DestinationPhoto(
                    url: destination.imageUrl,
                    mediaId: destination.imageId,
                    decodeLogicalWidth: 100,
                    alt: destination.imageAlt),
              ),
            ),
            title: Text(destination.title,
                style: TextStyle(fontWeight: FontWeight.w700)),
            subtitle: Text(destination.subtitle,
                style: TextStyle(color: context.palette.secondary)),
            trailing: Icon(Icons.chevron_right),
            onTap: () => Navigator.of(context).push(MaterialPageRoute<void>(
              builder: (_) => GuideScreen(initial: destination),
            )),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 0, 12, 12),
            child: SizedBox(
              width: double.infinity,
              child: OutlinedButton.icon(
                onPressed: () => openWeb(context, destination.mapSearchUrl),
                icon: Icon(Icons.location_on_outlined),
                label: Text(hasPin
                    ? tr(lang, 'Open in Google Maps', 'गुगल नक्सामा खोल्नुहोस्')
                    : tr(lang, 'Search on Google Maps',
                        'गुगल नक्सामा खोज्नुहोस्')),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class SavedScreen extends ConsumerStatefulWidget {
  const SavedScreen({super.key, required this.lang, required this.onExplore});
  final String lang;
  final VoidCallback onExplore;
  @override
  ConsumerState<SavedScreen> createState() => _SavedScreenState();
}

class _SavedScreenState extends ConsumerState<SavedScreen> {
  bool _grid = true;

  @override
  Widget build(BuildContext context) {
    final lang = widget.lang;
    final items = ref.watch(preferencesProvider).saved;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, AppSpacing.block),
          child: Text(
            tr(lang, 'Saved places', 'सुरक्षित गन्तव्यहरू'),
            style: TextStyle(fontSize: 27, fontWeight: FontWeight.w700),
          ),
        ),
        if (items.isNotEmpty)
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, AppSpacing.block),
            child: Row(children: [
              Expanded(
                  child: Text(
                tr(
                    lang,
                    '${items.length} saved ${items.length == 1 ? 'place' : 'places'}',
                    '${items.length} सुरक्षित ठाउँहरू'),
                style: TextStyle(
                    color: context.palette.secondary,
                    fontWeight: FontWeight.w600),
              )),
              CatalogViewToggle(
                  lang: lang,
                  grid: _grid,
                  onChange: (value) => setState(() => _grid = value)),
            ]),
          ),
        Expanded(
          child: items.isEmpty
              ? StateMessage(
                  icon: Icons.favorite_border,
                  message: tr(
                    lang,
                    'Save the places you want to visit. They will appear here.',
                    'घुम्न चाहेका गन्तव्यहरू सुरक्षित गर्नुहोस्। ती यहाँ देखिनेछन्।',
                  ),
                  label:
                      tr(lang, 'Explore destinations', 'गन्तव्यहरू खोज्नुहोस्'),
                  action: widget.onExplore,
                )
              : CustomScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  slivers: [
                    DestinationRows(items: items, grid: _grid, lang: lang)
                  ],
                ),
        ),
      ],
    );
  }
}

class CatalogViewToggle extends StatelessWidget {
  const CatalogViewToggle(
      {super.key,
      required this.lang,
      required this.grid,
      required this.onChange});
  final String lang;
  final bool grid;
  final ValueChanged<bool> onChange;

  @override
  Widget build(BuildContext context) => Material(
        color: context.palette.card,
        shape: StadiumBorder(side: BorderSide(color: context.palette.outline)),
        clipBehavior: Clip.antiAlias,
        child: Padding(
          padding: const EdgeInsets.all(3),
          child: Row(mainAxisSize: MainAxisSize.min, children: [
            for (final value in [true, false])
              Tooltip(
                message: value
                    ? tr(lang, 'Grid view', 'ग्रिड दृश्य')
                    : tr(lang, 'List view', 'सूची दृश्य'),
                child: Semantics(
                  button: true,
                  selected: grid == value,
                  child: InkWell(
                    borderRadius: BorderRadius.circular(24),
                    onTap: () => onChange(value),
                    child: AnimatedContainer(
                      duration: const Duration(milliseconds: 160),
                      width: 46,
                      height: 42,
                      alignment: Alignment.center,
                      decoration: BoxDecoration(
                        color: grid == value
                            ? context.palette.selected
                            : Colors.transparent,
                        borderRadius: BorderRadius.circular(24),
                      ),
                      child: Icon(
                        value
                            ? Icons.grid_view_rounded
                            : Icons.view_agenda_outlined,
                        size: 21,
                        color: context.palette.accent,
                      ),
                    ),
                  ),
                ),
              ),
          ]),
        ),
      );
}

/// Build only visible rows, including the pagination footer. Narrow layouts
/// and large text use one full-width card per row.
class DestinationRows extends StatelessWidget {
  const DestinationRows({
    super.key,
    required this.items,
    required this.grid,
    required this.lang,
    this.mapMode = false,
    this.footer,
  });
  final List<Destination> items;
  final bool grid, mapMode;
  final String lang;
  final Widget? footer;

  @override
  Widget build(BuildContext context) =>
      SliverLayoutBuilder(builder: (context, constraints) {
        final columns = grid &&
                !mapMode &&
                constraints.crossAxisExtent >= 320 &&
                MediaQuery.textScalerOf(context).scale(1) < 1.4
            ? 2
            : 1;
        final rows = (items.length / columns).ceil();
        return SliverPadding(
          padding: const EdgeInsets.fromLTRB(20, 0, 20, 24),
          sliver: SliverList.builder(
            itemCount: rows + (footer == null ? 0 : 1),
            itemBuilder: (context, row) {
              if (row == rows) {
                return Padding(
                  padding: const EdgeInsets.only(bottom: AppSpacing.related),
                  child: footer!,
                );
              }
              final index = row * columns;
              Widget card(int i) => mapMode
                  ? MapDestinationCard(destination: items[i], lang: lang)
                  : DestinationCard(
                      destination: items[i], compact: columns == 2);
              return Padding(
                padding: EdgeInsets.only(
                  bottom:
                      row + 1 < rows || footer != null ? AppSpacing.block : 0,
                ),
                child: columns == 1
                    ? card(index)
                    : IntrinsicHeight(
                        child: Row(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              Expanded(child: card(index)),
                              const SizedBox(width: 12),
                              Expanded(
                                  child: index + 1 < items.length
                                      ? card(index + 1)
                                      : const SizedBox()),
                            ]),
                      ),
              );
            },
          ),
        );
      });
}

class DestinationCard extends StatelessWidget {
  const DestinationCard({
    super.key,
    required this.destination,
    this.featured = false,
    this.compact = false,
  });
  final Destination destination;
  final bool featured;
  final bool compact;
  @override
  Widget build(BuildContext context) {
    final photo = DestinationPhoto(
      url: destination.imageUrl,
      mediaId: destination.imageId,
      alt: destination.imageAlt,
      decodeLogicalWidth: compact ? MediaQuery.sizeOf(context).width * .63 : null,
    );
    return Material(
      color: context.palette.card,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: BorderSide(color: context.palette.outline),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => Navigator.of(context).push(
          MaterialPageRoute<void>(
            builder: (_) => GuideScreen(initial: destination),
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            AspectRatio(
              aspectRatio: compact
                  ? 1.27
                  : featured
                      ? 1.4
                      : 2.0,
              child: Stack(
                fit: StackFit.expand,
                children: [
                  photo,
                  DestinationPhotoBadges(destination: destination),
                ],
              ),
            ),
            Padding(
              padding: EdgeInsets.all(compact ? 13 : 16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    destination.title,
                    maxLines: compact ? 2 : null,
                    overflow: compact ? TextOverflow.ellipsis : null,
                    style: TextStyle(
                      fontWeight: FontWeight.w800,
                      fontSize: compact
                          ? 16
                          : featured
                              ? 23
                              : 19,
                    ),
                  ),
                  if (destination.subtitle.isNotEmpty) ...[
                    const SizedBox(height: 9),
                    Row(
                      children: [
                        Icon(
                          Icons.location_on_outlined,
                          size: 16,
                          color: context.palette.secondary,
                        ),
                        const SizedBox(width: 4),
                        Expanded(
                          child: Text(
                            destination.subtitle,
                            maxLines: compact ? 2 : null,
                            overflow: compact ? TextOverflow.ellipsis : null,
                            style: TextStyle(
                                color: context.palette.secondary,
                                fontSize: compact ? 12 : 14),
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
}
