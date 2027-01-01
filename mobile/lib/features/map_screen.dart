import 'dart:math' as math;

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:geolocator/geolocator.dart';
import 'package:latlong2/latlong.dart';

import '../core/preferences.dart';
import '../services/app_analytics.dart';
import '../core/theme.dart';
import '../core/tab_swipe.dart';
import '../core/widgets.dart';
import '../models/destination.dart';
import 'guide.dart';

final mapTilesProvider = Provider<bool>(
  (ref) => !ref.read(localPreviewProvider),
);
final nearbyLocationProvider = Provider<NearbyLocation>(
  (ref) => NearbyLocation(),
);

class NearbyLocation {
  Future<LatLng> locate() async {
    if (!await Geolocator.isLocationServiceEnabled()) {
      throw StateError('disabled');
    }
    var permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
    }
    if (permission != LocationPermission.whileInUse &&
        permission != LocationPermission.always) {
      throw StateError('permission');
    }
    final position = await Geolocator.getCurrentPosition(
      locationSettings: const LocationSettings(
        accuracy: LocationAccuracy.medium,
        timeLimit: Duration(seconds: 15),
      ),
    );
    return LatLng(position.latitude, position.longitude);
  }
}

LatLng? destinationPoint(Destination d) {
  final lat = d.latitude, lng = d.longitude;
  return lat != null && lng != null ? LatLng(lat, lng) : null;
}

double distanceKm(LatLng a, LatLng b) {
  double rad(double deg) => deg * math.pi / 180;
  final h =
      math.pow(math.sin(rad(b.latitude - a.latitude) / 2), 2) +
      math.cos(rad(a.latitude)) *
          math.cos(rad(b.latitude)) *
          math.pow(math.sin(rad(b.longitude - a.longitude) / 2), 2);
  return 6371 * 2 * math.asin(math.sqrt(h.clamp(0, 1)));
}

class DestinationMapScreen extends ConsumerStatefulWidget {
  const DestinationMapScreen({super.key, required this.lang, this.onTabSwipe});
  final String lang;
  final ValueChanged<int>? onTabSwipe;
  @override
  ConsumerState<DestinationMapScreen> createState() =>
      _DestinationMapScreenState();
}

class _DestinationMapScreenState extends ConsumerState<DestinationMapScreen> {
  final _controller = MapController();
  final _search = TextEditingController();
  final _searchFocus = FocusNode(debugLabel: 'Map search');
  final _scrollController = ScrollController();
  late Future<List<Destination>> _request;
  LatLng? _location;
  int? _selected;
  bool _locating = false, _mapReady = false;
  String? _notice;

  String t(String en, String ne) => tr(widget.lang, en, ne);

  @override
  void initState() {
    super.initState();
    _request = _load();
    _searchFocus.addListener(_revealSearch);
  }

  void _revealSearch() {
    if (_searchFocus.hasFocus &&
        _scrollController.hasClients &&
        _scrollController.offset > 0) {
      _scrollController.jumpTo(0);
    }
  }

  Future<List<Destination>> _load() => ref.read(localPreviewProvider)
      ? ref
            .read(apiProvider)
            .destinations(language: widget.lang, perPage: 50)
            .then((p) => p.items)
      : ref.read(apiProvider).mapDirectory(widget.lang);

  @override
  void dispose() {
    _search.dispose();
    _searchFocus.removeListener(_revealSearch);
    _searchFocus.dispose();
    _scrollController.dispose();
    _controller.dispose();
    super.dispose();
  }

  Future<void> _nearby() async {
    if (_locating) return;
    setState(() {
      _locating = true;
      _notice = null;
    });
    try {
      final point = await ref.read(nearbyLocationProvider).locate();
      if (!mounted) return;
      setState(() {
        _location = point;
        _selected = null;
      });
      if (_mapReady) _controller.move(point, 12);
    } catch (_) {
      if (mounted) {
        setState(
          () => _notice = t(
            'Location unavailable. Enable location and allow access, then try again.',
            'स्थान उपलब्ध भएन। स्थान सेवा र अनुमति सक्रिय गरेर फेरि प्रयास गर्नुहोस्।',
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _locating = false);
    }
  }

  void _select(Destination d) {
    FocusManager.instance.primaryFocus?.unfocus();
    setState(() => _selected = d.id);
    final point = destinationPoint(d);
    if (_mapReady && point != null) _controller.move(point, 13);
  }

  void _open(Destination d) => Navigator.of(
    context,
  ).push(MaterialPageRoute<void>(settings: const RouteSettings(name: 'destination'), builder: (_) => GuideScreen(initial: d)));

  @override
  Widget build(BuildContext context) => FutureBuilder<List<Destination>>(
    future: _request,
    builder: (context, snapshot) {
      if (snapshot.hasError)
        return StateMessage(
          icon: Icons.cloud_off_outlined,
          message: t('Could not load the map.', 'नक्सा लोड गर्न सकिएन।'),
          label: t('Try again', 'फेरि प्रयास गर्नुहोस्'),
          action: () => setState(() => _request = _load()),
        );
      if (!snapshot.hasData)
        return const Center(child: CircularProgressIndicator());
      final query = _search.text.trim().toLowerCase();
      final all = snapshot.data!;
      final items = all
          .where(
            (d) => '${d.title} ${d.subtitle} ${d.text('address')}'
                .toLowerCase()
                .contains(query),
          )
          .toList();
      if (_location != null) {
        double distance(Destination d) => destinationPoint(d) == null
            ? double.infinity
            : distanceKm(_location!, destinationPoint(d)!);
        items.sort((a, b) => distance(a).compareTo(distance(b)));
      }
      final pins = items.where((d) => destinationPoint(d) != null).toList();
      final selected = items.where((d) => d.id == _selected).firstOrNull;
      final tiles = ref.watch(mapTilesProvider);
      return LayoutBuilder(
        builder: (context, constraints) {
          final compact = constraints.maxHeight < 440;
          if (constraints.maxHeight < 115) return const SizedBox.shrink();
          final ordered = selected == null
              ? items
              : [selected, ...items.where((d) => d.id != selected.id)];
          final mapHeight = (constraints.maxHeight * .32)
              .clamp(140.0, 240.0)
              .toDouble();
          return CustomScrollView(
            key: const ValueKey('map-scroll-view'),
            controller: _scrollController,
            slivers: [
              SliverFloatingHeader(
                key: const ValueKey('map-floating-header'),
                snapMode: FloatingHeaderSnapMode.scroll,
                animationStyle: const AnimationStyle(
                  duration: Duration(milliseconds: 280),
                  reverseDuration: Duration(milliseconds: 240),
                  curve: Curves.easeOutCubic,
                  reverseCurve: Curves.easeOutCubic,
                ),
                child: ColoredBox(
                  color: context.palette.background,
                  child: Column(
                    key: const ValueKey('map-header-content'),
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Padding(
                        padding: const EdgeInsets.fromLTRB(20, 10, 20, 12),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            if (!compact) ...[
                              Text(
                                t(
                                  'Find places on the map',
                                  'नक्सामा ठाउँहरू खोज्नुहोस्',
                                ),
                                style: const TextStyle(
                                  fontSize: 24,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                              const SizedBox(height: AppSpacing.block),
                            ],
                            TextField(
                              // Keep the same editable element and focus when the
                              // platform IME shrinks this layout and hides its heading.
                              key: const ValueKey('map-search-field'),
                              controller: _search,
                              focusNode: _searchFocus,
                              textInputAction: TextInputAction.search,
                              onSubmitted: (value) {
                                _searchFocus.unfocus();
                                if (value.trim().isNotEmpty) {
                                  ref.read(appAnalyticsProvider)?.searchCompleted('map', items.length);
                                }
                              },
                              onChanged: (_) =>
                                  setState(() => _selected = null),
                              decoration: InputDecoration(
                                hintText: t('Search places', 'ठाउँ खोज्नुहोस्'),
                                prefixIcon: const Icon(Icons.search),
                                suffixIcon: _search.text.isEmpty
                                    ? null
                                    : IconButton(
                                        tooltip: t(
                                          'Clear search',
                                          'खोज हटाउनुहोस्',
                                        ),
                                        icon: const Icon(Icons.close),
                                        onPressed: () => setState(() {
                                          _search.clear();
                                          _selected = null;
                                        }),
                                      ),
                              ),
                            ),
                            if (!compact) ...[
                              const SizedBox(height: AppSpacing.related),
                              Row(
                                children: [
                                  Expanded(
                                    child: OutlinedButton.icon(
                                      onPressed: _locating ? null : _nearby,
                                      icon: _locating
                                          ? const SizedBox(
                                              width: 18,
                                              height: 18,
                                              child: CircularProgressIndicator(
                                                strokeWidth: 2,
                                              ),
                                            )
                                          : const Icon(
                                              Icons.my_location,
                                              size: 19,
                                            ),
                                      label: Text(t('Nearby', 'नजिकका ठाउँ')),
                                    ),
                                  ),
                                  if (_location != null) ...[
                                    const SizedBox(width: 10),
                                    TextButton(
                                      onPressed: () =>
                                          setState(() => _location = null),
                                      child: Text(t('All places', 'सबै ठाउँ')),
                                    ),
                                  ],
                                ],
                              ),
                              if (_notice != null) ...[
                                const SizedBox(height: 8),
                                Text(
                                  _notice!,
                                  style: TextStyle(
                                    color: context.palette.secondary,
                                    fontSize: 13,
                                  ),
                                ),
                              ],
                            ],
                          ],
                        ),
                      ),
                      if (!compact)
                        SizedBox(
                          height: mapHeight,
                          child: Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 20),
                            child: ClipRRect(
                              borderRadius: BorderRadius.circular(18),
                              child: Stack(
                                children: [
                                  FlutterMap(
                                    mapController: _controller,
                                    options: MapOptions(
                                      initialCenter: const LatLng(27.70, 85.32),
                                      initialZoom: 10,
                                      minZoom: 4,
                                      maxZoom: 19,
                                      interactionOptions:
                                          const InteractionOptions(
                                            flags:
                                                InteractiveFlag.all &
                                                ~InteractiveFlag.rotate,
                                          ),
                                      onMapReady: () {
                                        _mapReady = true;
                                      },
                                    ),
                                    children: [
                                      if (tiles) const _MapTiles(),
                                      MarkerLayer(
                                        markers: [
                                          for (final d in pins)
                                            Marker(
                                              point: destinationPoint(d)!,
                                              width: 40,
                                              height: 44,
                                              child: Semantics(
                                                button: true,
                                                label: d.title,
                                                child: GestureDetector(
                                                  onTap: () => _select(d),
                                                  child: Icon(
                                                    Icons.location_on,
                                                    size: _selected == d.id
                                                        ? 40
                                                        : 32,
                                                    color: _selected == d.id
                                                        ? const Color(
                                                            0xffd1713b,
                                                          )
                                                        : forest,
                                                    shadows: const [
                                                      Shadow(
                                                        color: Colors.white,
                                                        blurRadius: 3,
                                                      ),
                                                    ],
                                                  ),
                                                ),
                                              ),
                                            ),
                                          if (_location != null)
                                            Marker(
                                              point: _location!,
                                              width: 32,
                                              height: 32,
                                              child: const Icon(
                                                Icons.my_location,
                                                color: Colors.blue,
                                                size: 30,
                                              ),
                                            ),
                                        ],
                                      ),
                                    ],
                                  ),
                                  if (tiles)
                                    Positioned(
                                      right: 3,
                                      bottom: 3,
                                      child: Material(
                                        color: Colors.white.withValues(
                                          alpha: .94,
                                        ),
                                        child: InkWell(
                                          onTap: () => openWeb(
                                            context,
                                            Uri.parse(
                                              'https://www.openstreetmap.org/copyright',
                                            ),
                                          ),
                                          child: const Padding(
                                            padding: EdgeInsets.all(4),
                                            child: Text(
                                              String.fromEnvironment(
                                                'GJ_MAP_ATTRIBUTION',
                                                defaultValue:
                                                    '© OpenStreetMap contributors',
                                              ),
                                              style: TextStyle(
                                                fontSize: 10,
                                                color: Colors.black87,
                                              ),
                                            ),
                                          ),
                                        ),
                                      ),
                                    ),
                                  Positioned(
                                    top: 8,
                                    right: 8,
                                    child: FloatingActionButton.small(
                                      heroTag: 'fit-map',
                                      tooltip: t(
                                        'Show matching places',
                                        'मिल्ने ठाउँ देखाउनुहोस्',
                                      ),
                                      onPressed: pins.isEmpty
                                          ? null
                                          : () {
                                              if (pins.length == 1) {
                                                _controller.move(
                                                  destinationPoint(pins.first)!,
                                                  13,
                                                );
                                              } else {
                                                _controller.fitCamera(
                                                  CameraFit.bounds(
                                                    bounds: LatLngBounds.fromPoints(
                                                      pins
                                                          .map(
                                                            (d) =>
                                                                destinationPoint(
                                                                  d,
                                                                )!,
                                                          )
                                                          .toList(),
                                                    ),
                                                    padding:
                                                        const EdgeInsets.all(
                                                          36,
                                                        ),
                                                    maxZoom: 13,
                                                  ),
                                                );
                                              }
                                            },
                                      child: const Icon(
                                        Icons.center_focus_strong,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      Padding(
                        padding: const EdgeInsets.fromLTRB(
                          20,
                          AppSpacing.related,
                          20,
                          AppSpacing.related,
                        ),
                        child: Text(
                          _location != null
                              ? t(
                                  '${items.length} places · straight-line distance',
                                  '${items.length} ठाउँ · सीधा दूरी',
                                )
                              : t(
                                  '${pins.length} mapped · ${items.length} places',
                                  '${pins.length} नक्सामा · ${items.length} ठाउँ',
                                ),
                          style: TextStyle(
                            color: context.palette.secondary,
                            fontWeight: FontWeight.w600,
                            fontSize: 13,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              if (items.isEmpty)
                SliverFillRemaining(
                  hasScrollBody: false,
                  child: TabSwipeRegion(
                    onSwipe: widget.onTabSwipe,
                    child: StateMessage(
                      message: t('No matching places.', 'मिल्ने ठाउँ भेटिएन।'),
                    ),
                  ),
                )
              else
                SliverPadding(
                  padding: const EdgeInsets.fromLTRB(20, 0, 20, 18),
                  sliver: SliverList.separated(
                    itemCount: ordered.length,
                    separatorBuilder: (_, __) =>
                        const SizedBox(height: AppSpacing.related),
                    itemBuilder: (context, index) {
                      final d = ordered[index], point = destinationPoint(d);
                      final distance = _location != null && point != null
                          ? distanceKm(_location!, point).toStringAsFixed(1)
                          : null;
                      return TabSwipeRegion(
                        key: ValueKey('map-result-${d.id}'),
                        onSwipe: widget.onTabSwipe,
                        child: Material(
                          color: d.id == _selected
                              ? context.palette.selected
                              : context.palette.card,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(15),
                            side: BorderSide(color: context.palette.outline),
                          ),
                          child: ListTile(
                            minVerticalPadding: 12,
                            contentPadding: const EdgeInsets.symmetric(
                              horizontal: 14,
                              vertical: 2,
                            ),
                            leading: Icon(
                              point == null
                                  ? Icons.search
                                  : Icons.location_on_outlined,
                              color: context.palette.accent,
                            ),
                            title: Text(
                              d.title,
                              style: const TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.w700,
                                height: 1.3,
                              ),
                            ),
                            subtitle:
                                d.subtitle.isEmpty &&
                                    distance == null &&
                                    point != null
                                ? null
                                : Padding(
                                    padding: const EdgeInsets.only(top: 4),
                                    child: Text(
                                      [
                                        if (d.subtitle.isNotEmpty) d.subtitle,
                                        if (distance != null) '$distance km',
                                        if (point == null)
                                          t(
                                            'Search on Google Maps',
                                            'Google Maps मा खोज्नुहोस्',
                                          ),
                                      ].join(' · '),
                                      style: const TextStyle(height: 1.35),
                                    ),
                                  ),
                            onTap: () => _open(d),
                            trailing: IconButton(
                              tooltip: t('Get directions', 'बाटो हेर्नुहोस्'),
                              icon: const Icon(Icons.directions_outlined),
                              onPressed: () => openWeb(
                                context,
                                d.directionsUrl ?? d.mapSearchUrl,
                              ),
                            ),
                          ),
                        ),
                      );
                    },
                  ),
                ),
            ],
          );
        },
      );
    },
  );
}

class _MapTiles extends StatefulWidget {
  const _MapTiles();
  @override
  State<_MapTiles> createState() => _MapTilesState();
}

class _MapTilesState extends State<_MapTiles> {
  late final _provider = NetworkTileProvider(
    headers: kIsWeb
        ? {}
        : {'User-Agent': 'GhumnaJaun/0.9.6 (https://ghumnajaun.com/contact/)'},
    silenceExceptions: true,
  );
  @override
  Widget build(BuildContext context) => TileLayer(
    urlTemplate: const String.fromEnvironment(
      'GJ_MAP_TILE_URL',
      defaultValue: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
    ),
    userAgentPackageName: 'com.ghumnajaun.app',
    tileProvider: _provider,
    panBuffer: 0,
    keepBuffer: 1,
    maxNativeZoom: 19,
  );
}
