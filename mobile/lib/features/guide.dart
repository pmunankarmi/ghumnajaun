import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_html/flutter_html.dart';
import 'package:html/parser.dart' as html;
import 'package:html/dom.dart' as dom;
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/preferences.dart';
import '../core/theme.dart';
import '../core/widgets.dart';
import '../models/destination.dart';
import 'photo_viewer.dart';
import '../services/offline_guide.dart';
import '../services/app_analytics.dart';

class GuideScreen extends ConsumerStatefulWidget {
  const GuideScreen({super.key, required this.initial});
  final Destination initial;
  @override
  ConsumerState<GuideScreen> createState() => _GuideScreenState();
}

class _GuideScreenState extends ConsumerState<GuideScreen> {
  late Destination _destination;
  bool _refreshing = true, _offline = false, _downloading = false;
  final Map<String, GlobalKey> _sectionKeys = {};

  @override
  void initState() {
    super.initState();
    _destination = ref.read(preferencesProvider).downloadedGuide(widget.initial)
        ?? widget.initial;
    ref.read(appAnalyticsProvider)?.destinationViewed(_destination);
    _refresh();
  }

  Future<void> _refresh() async {
    if (!_refreshing || _offline) {
      setState(() {
        _refreshing = true;
        _offline = false;
      });
    }
    final lang = ref.read(preferencesProvider).language;
    try {
      final refreshed = await ref
          .read(apiProvider)
          .destination(widget.initial.translationId(lang));
      if (!mounted) return;
      // Replace the summary and remove loading state in one rebuild.
      setState(() {
        _destination = refreshed;
        _refreshing = false;
        _offline = false;
      });
      await ref.read(preferencesProvider).refreshSaved(refreshed);
    } catch (_) {
      if (mounted) setState(() {
        _offline = true;
        _refreshing = false;
      });
    }
  }

  Future<void> _download() async {
    setState(() => _downloading = true);
    final prefs = ref.read(preferencesProvider);
    final lang = prefs.language;
    final api = ref.read(apiProvider);
    try {
      final d = await api.destination(_destination.translationId(lang));
      // Store guide text immediately, even if some photos cannot download.
      await prefs.saveOffline(d, {});
      final result = await downloadGuidePhotos(d, api);
      await prefs.saveOffline(d, result.photos);
      if (!mounted) return;
      setState(() => _destination = d);
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(result.complete
              ? tr(lang, 'Guide downloaded for offline reading.',
                  'अफलाइन पढ्न गाइड डाउनलोड भयो।')
              : tr(lang, 'Guide saved. Some photos could not be downloaded.',
                  'गाइड सुरक्षित भयो। केही फोटो डाउनलोड भएनन्।'))));
    } catch (_) {
      if (mounted)
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
            content: Text(tr(
                lang,
                'Unable to download the guide. Try again online.',
                'गाइड डाउनलोड भएन। इन्टरनेटमा फेरि प्रयास गर्नुहोस्।'))));
    } finally {
      if (mounted) setState(() => _downloading = false);
    }
  }

  Future<void> _jumpTo(List<_GuideSection> sections, String lang) async {
    final selected = await showModalBottomSheet<GlobalKey>(
      context: context,
      useSafeArea: true,
      showDragHandle: true,
      isScrollControlled: true,
      builder: (sheetContext) => SafeArea(
        child: ConstrainedBox(
          constraints: BoxConstraints(
              maxHeight: MediaQuery.sizeOf(sheetContext).height * .72),
          child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(20, 0, 20, 10),
                  child: Text(tr(lang, 'In this guide', 'यो गाइडमा'),
                      style:
                          TextStyle(fontSize: 23, fontWeight: FontWeight.w800)),
                ),
                Flexible(
                  child: ListView.separated(
                    shrinkWrap: true,
                    itemCount: sections.length,
                    separatorBuilder: (_, __) =>
                        Divider(height: 1, color: context.palette.outline),
                    itemBuilder: (context, index) => ListTile(
                      title: Text(sections[index].title),
                      trailing: Icon(Icons.arrow_downward_rounded,
                          size: 20, color: context.palette.accent),
                      onTap: () => Navigator.pop(
                          sheetContext, sections[index].key as GlobalKey),
                    ),
                  ),
                ),
              ]),
        ),
      ),
    );
    if (!mounted || selected == null) return;
    final target = selected.currentContext;
    if (target != null && target.mounted) {
      await Scrollable.ensureVisible(target,
          alignment: .04,
          duration: const Duration(milliseconds: 350),
          curve: Curves.easeOut);
    }
  }

  @override
  Widget build(BuildContext context) {
    final d = _destination;
    final lang = ref.watch(preferencesProvider).language;
    String t(String en, String ne) => tr(lang, en, ne);
    String h(String key, String en, String ne) => d.heading(key, t(en, ne));
    Widget rich(String data) => GuideHtml(data: data, base: d.url);
    final preview = ref.watch(localPreviewProvider);
    final creditsUrl = preview
        ? null
        : Uri.https(
            d.url?.host ?? 'ghumnajaun.com',
            lang == 'ne' ? '/ne/photo-credits/' : '/photo-credits/',
          );
    _GuideSection section(String id, String title, List<Widget> children) =>
        _GuideSection(
          key: _sectionKeys.putIfAbsent(id, () => GlobalKey()),
          title: title,
          children: children,
        );
    _GuideSection? contentSection(
      String field,
      String heading,
      String en,
      String ne,
    ) =>
        d.text(field).isEmpty
            ? null
            : section(field, h(heading, en, ne), [rich(d.text(field))]);
    _GuideSection? rowsSection(
      String field,
      String heading,
      String en,
      String ne,
      String titleKey,
      String descriptionKey, {
      String? imageKey,
      String? linkKey,
      String? introKey,
    }) {
      final rows = d
          .rows(field)
          .where(
            (row) =>
                plainText(row[titleKey]).isNotEmpty ||
                stringValue(row[descriptionKey]).isNotEmpty ||
                (imageKey != null && (intValue(row[imageKey]) ?? 0) > 0),
          )
          .toList();
      final intro = introKey == null ? '' : d.text(introKey);
      if (rows.isEmpty && intro.isEmpty) return null;
      return section(field, h(heading, en, ne), [
        if (intro.isNotEmpty) rich(intro),
        for (final (index, row) in rows.indexed)
          DecoratedBox(
            key: ValueKey('$field-card-$index'),
            decoration: BoxDecoration(
              color: context.palette.card,
              border: Border.all(color: context.palette.outline),
              borderRadius: BorderRadius.circular(14),
            ),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                spacing: AppSpacing.related,
                children: [
                  if (imageKey != null && (intValue(row[imageKey]) ?? 0) > 0)
                    Padding(
                      padding: EdgeInsets.only(
                          bottom: plainText(row[titleKey]).isNotEmpty ||
                                  stringValue(row[descriptionKey]).isNotEmpty ||
                                  (linkKey != null &&
                                      webUri(row[linkKey], base: d.url) != null)
                              ? 6
                              : 0),
                      child: AttachmentImage(
                        id: intValue(row[imageKey])!,
                        lang: lang,
                        creditsUrl: creditsUrl,
                      ),
                    ),
                  if (plainText(row[titleKey]).isNotEmpty) ...[
                    Text(
                      plainText(row[titleKey]),
                      style: const TextStyle(
                        fontSize: 21,
                        height: 1.32,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ],
                  if (stringValue(row[descriptionKey]).isNotEmpty)
                    rich(stringValue(row[descriptionKey])),
                  if (linkKey != null &&
                      webUri(row[linkKey], base: d.url) != null)
                    TextButton.icon(
                      onPressed: () => openWeb(
                        context,
                        webUri(row[linkKey], base: d.url)!,
                      ),
                      icon: Icon(Icons.open_in_new, size: 16),
                      label: Text(t('Open link', 'लिङ्क खोल्नुहोस्')),
                    ),
                ],
              ),
            ),
          ),
      ]);
    }

    final facts = d
        .rows('facts')
        .where(
          (r) =>
              plainText(r['fact_label']).isNotEmpty &&
              plainText(r['fact_value']).isNotEmpty,
        )
        .toList();
    final info = d
        .rows('quick_info')
        .where(
          (r) =>
              plainText(r['quick_info_label']).isNotEmpty &&
              plainText(r['quick_info_value']).isNotEmpty,
        )
        .toList();
    final faqs = d
        .rows('faqs')
        .where(
          (r) =>
              plainText(r['faq_question']).isNotEmpty &&
              plainText(r['faq_answer']).isNotEmpty,
        )
        .toList();
    final guideSections = <_GuideSection?>[
      if (info.isNotEmpty || d.text('quick_info_note').isNotEmpty)
        section(
          'quick_info',
          h(
            'quick_info_heading',
            'Quick Visitor Information',
            'छोटो भ्रमण जानकारी',
          ),
          [
            if (info.isNotEmpty)
              _GuidePanel(key: const ValueKey('quick-info-panel'), children: [
                for (var i = 0; i < info.length; i++) ...[
                  if (i > 0)
                    Divider(height: 20, color: context.palette.outline),
                  Text(plainText(info[i]['quick_info_label']),
                      style: TextStyle(
                          fontSize: 12, color: context.palette.secondary)),
                  const SizedBox(height: 4),
                  Text(plainText(info[i]['quick_info_value']),
                      style:
                          TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
                ],
              ]),
            if (d.text('quick_info_note').isNotEmpty)
              rich(d.text('quick_info_note')),
          ],
        ),
      if (d.text('important_notice_content').isNotEmpty)
        section(
          'important_notice',
          h(
            'important_notice_heading',
            'Important Notice',
            'महत्त्वपूर्ण सूचना',
          ),
          [
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: context.palette.notice,
                borderRadius: BorderRadius.circular(12),
              ),
              child: rich(d.text('important_notice_content')),
            ),
          ],
        ),
      if (d.text('destination_description').isNotEmpty)
        section(
          'about',
          h('about_heading', 'About this destination', 'गन्तव्यको बारेमा'),
          [rich(d.text('destination_description'))],
        )
      else if (stringValue(d.raw['content']).isNotEmpty || d.summary.isNotEmpty)
        section(
          'about',
          h('about_heading', 'About this destination', 'गन्तव्यको बारेमा'),
          [
            rich(
              stringValue(d.raw['content']).isNotEmpty
                  ? stringValue(d.raw['content'])
                  : d.summary,
            ),
          ],
        ),
      rowsSection(
        'stops',
        'things_heading',
        'Places to visit',
        'घुम्नुपर्ने ठाउँहरू',
        'stop_title',
        'stop_description',
        imageKey: 'stop_image',
      ),
      contentSection(
        'best_time_content',
        'best_time_heading',
        'Best Time to Visit',
        'घुम्न जाने उत्तम समय',
      ),
      contentSection(
        'travel_tips_content',
        'travel_tips_heading',
        'Travel Tips',
        'यात्रा सुझावहरू',
      ),
      rowsSection(
        'activities',
        'activities_heading',
        'Things to do',
        'गर्न सकिने गतिविधिहरू',
        'activity_title',
        'activity_description',
        introKey: 'activities_intro',
      ),
      contentSection('history', 'history_heading', 'History', 'इतिहास'),
      if (d.galleryIds.isNotEmpty)
        section('gallery',
            h('gallery_heading', 'Photo gallery', 'तस्बिर ग्यालरी'), [
          SizedBox(
            height: 180,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: d.galleryIds.length,
              separatorBuilder: (_, __) => const SizedBox(width: 10),
              itemBuilder: (_, i) => SizedBox(
                width: 245,
                child: AttachmentImage(
                  id: d.galleryIds[i],
                  lang: lang,
                  creditsUrl: creditsUrl,
                  onOpen: () =>
                      Navigator.of(context).push(MaterialPageRoute<void>(
                    builder: (_) => PhotoViewer.gallery(
                        ids: d.galleryIds,
                        lang: lang,
                        initialIndex: i,
                        creditsUrl: creditsUrl),
                  )),
                ),
              ),
            ),
          ),
          OutlinedButton.icon(
            onPressed: () => Navigator.of(context).push(MaterialPageRoute<void>(
              builder: (_) => PhotoViewer.gallery(
                  ids: d.galleryIds, lang: lang, creditsUrl: creditsUrl),
            )),
            icon: Icon(Icons.photo_library_outlined),
            label: Text(t('View all ${d.galleryIds.length} photos',
                'सबै ${d.galleryIds.length} तस्बिरहरू हेर्नुहोस्')),
          ),
        ]),
      if (d.text('visit_notes').isNotEmpty || d.text('facilities').isNotEmpty)
        section('visit', h('visit_heading', 'Plan your visit', 'भ्रमण योजना'), [
          if (d.text('visit_notes').isNotEmpty) rich(d.text('visit_notes')),
          if (d.text('facilities').isNotEmpty) rich(d.text('facilities')),
        ]),
      if ([
        'transport_intro',
        'bus',
        'car',
        'motorcycle',
        'transport_tips',
        'transport_pin_query',
      ].any((key) => d.text(key).isNotEmpty))
        section('transport',
            h('transport_heading', 'Getting there', 'कसरी पुग्ने'), [
          if (d.text('transport_intro').isNotEmpty)
            rich(d.text('transport_intro')),
          for (final option in d.transportModes)
            if (d.text(option).isNotEmpty) ...[
              _GuidePanel(children: [
                Row(children: [
                  Icon(
                      switch (option) {
                        'bus' => Icons.directions_bus_outlined,
                        'motorcycle' => Icons.two_wheeler,
                        _ => Icons.directions_car_outlined,
                      },
                      color: context.palette.accent),
                  const SizedBox(width: 10),
                  Expanded(
                      child: Text(
                          switch (option) {
                            'bus' => h('bus_heading', 'By bus', 'बसबाट'),
                            'motorcycle' => h('motorcycle_heading',
                                'By motorcycle', 'मोटरसाइकलबाट'),
                            _ => h('car_heading', 'By car or taxi',
                                'कार वा ट्याक्सीबाट'),
                          },
                          style: TextStyle(
                              fontWeight: FontWeight.w800, fontSize: 20))),
                ]),
                const SizedBox(height: AppSpacing.related),
                rich(d.text(option)),
                if (option == 'bus' &&
                    webUri(d.text('bus_source_url'), base: d.url) != null) ...[
                  const SizedBox(height: AppSpacing.compact),
                  TextButton.icon(
                    onPressed: () => openWeb(context,
                        webUri(d.text('bus_source_url'), base: d.url)!),
                    icon: Icon(Icons.open_in_new, size: 16),
                    label: Text(d.heading('bus_source_label',
                        t('Bus reference', 'बसको जानकारी'))),
                  ),
                ],
              ]),
            ],
          if (plainText(d.text('transport_tips')).isNotEmpty) ...[
            _GuidePanel(
              color: context.palette.selected,
              children: [
                Text(
                    h('transport_tips_heading', 'Travel tips',
                        'यात्रा सुझावहरू'),
                    style:
                        TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
                const SizedBox(height: AppSpacing.related),
                rich(d.text('transport_tips')),
              ],
            ),
          ],
          if (d.text('transport_pin_query').isNotEmpty)
            OutlinedButton.icon(
              onPressed: () => openWeb(
                  context,
                  Uri.https('www.google.com', '/maps/search/', {
                    'api': '1',
                    'query': d.text('transport_pin_query'),
                  })),
              icon: Icon(Icons.place_outlined),
              label: Text(d.heading('transport_pin_label',
                  t('Transport stop', 'यातायात बिसौनी'))),
            ),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              OutlinedButton.icon(
                onPressed: () =>
                    openWeb(context, d.nearbyServiceSearchUrl('petrol pump')),
                icon: Icon(Icons.local_gas_station_outlined),
                label: Text(t('Petrol pumps', 'पेट्रोल पम्प')),
              ),
              OutlinedButton.icon(
                onPressed: () => openWeb(
                    context, d.nearbyServiceSearchUrl('EV charging station')),
                icon: Icon(Icons.ev_station_outlined),
                label: Text(t('EV charging', 'ईभी चार्जिङ')),
              ),
            ],
          ),
        ]),
      rowsSection(
        'dining_stays',
        'eat_stay_heading',
        'Eat & stay',
        'खानपान र बसाइ',
        'venue_title',
        'venue_description',
        introKey: 'meal_note',
        linkKey: 'venue_url',
      ),
      rowsSection(
        'day_plan',
        'day_plan_heading',
        'Make a day of it',
        'एकदिने योजना',
        'stage_title',
        'stage_description',
        linkKey: 'stage_link_url',
      ),
      rowsSection(
        'nearby_stops',
        'nearby_heading',
        'Nearby stops',
        'नजिकका ठाउँहरू',
        'nearby_label',
        'nearby_description',
        imageKey: 'nearby_image',
        linkKey: 'nearby_url',
        introKey: 'nearby_note',
      ),
      if (faqs.isNotEmpty)
        section(
          'faqs',
          h(
            'faq_heading',
            'Frequently asked questions',
            'प्रायः सोधिने प्रश्नहरू',
          ),
          [
            for (final row in faqs)
              GuideFaqTile(
                question: plainText(row['faq_question']),
                answer: stringValue(row['faq_answer']),
                base: d.url,
              ),
          ],
        ),
    ];
    final sections = guideSections.whereType<_GuideSection>().toList();
    final directions = d.directionsUrl;
    final hero = d.primaryPhoto;
    return Scaffold(
      appBar: AppBar(
        title: Text(d.title, maxLines: 1, overflow: TextOverflow.ellipsis),
        actions: [
          if (d.url != null)
            ShareLinkButton(url: d.url!, title: d.title, lang: lang),
          SaveButton(destination: d),
          const SizedBox(width: 12),
        ],
      ),
      bottomNavigationBar: Material(
        color: forest,
        child: SafeArea(
          top: false,
          child: Padding(
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
            child: Row(children: [
              Expanded(
                  flex: 3,
                  child: FilledButton.icon(
                    style: FilledButton.styleFrom(
                      foregroundColor: forest,
                      backgroundColor: paper,
                      minimumSize: const Size(0, 48),
                      padding: const EdgeInsets.symmetric(
                          horizontal: 10, vertical: 12),
                    ),
                    onPressed: () {
                      ref.read(appAnalyticsProvider)?.directionsTapped(d);
                      openWeb(context, directions ?? d.mapSearchUrl);
                    },
                    icon: Icon(
                        directions != null
                            ? Icons.directions_outlined
                            : Icons.map_outlined,
                        size: 20),
                    label: Text(directions != null
                        ? t('Get directions', 'बाटो हेर्नुहोस्')
                        : t('Find on map', 'नक्सामा खोज्नुहोस्')),
                  )),
              if (sections.isNotEmpty) ...[
                const SizedBox(width: 10),
                Expanded(
                  flex: 2,
                  child: OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(
                      foregroundColor: Colors.white,
                      side: BorderSide(color: navigationInactive),
                      minimumSize: const Size(0, 48),
                      padding: const EdgeInsets.symmetric(
                          horizontal: 8, vertical: 12),
                    ),
                    onPressed: () => _jumpTo(sections, lang),
                    icon: Icon(Icons.format_list_bulleted_rounded, size: 19),
                    label: Text(t('Sections', 'खण्डहरू')),
                  ),
                ),
              ],
            ]),
          ),
        ),
      ),
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.only(bottom: 32),
          children: [
            if (_refreshing) const LinearProgressIndicator(minHeight: 2),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 8, 20, 0),
              child: _OpenablePhoto(
                photo: hero,
                lang: lang,
                aspectRatio: 1.42,
                onOpen: hero == null
                    ? null
                    : () => Navigator.of(context).push(
                          MaterialPageRoute<void>(
                              builder: (_) => PhotoViewer.single(
                                    photo: hero,
                                    lang: lang,
                                    creditsUrl: creditsUrl,
                                  )),
                        ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    d.title,
                    style: TextStyle(
                      fontSize: 30,
                      height: 1.15,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  if (d.subtitle.isNotEmpty) ...[
                    const SizedBox(height: 8),
                    Row(children: [
                      Icon(Icons.location_on_outlined,
                          color: context.palette.accent, size: 19),
                      const SizedBox(width: 5),
                      Expanded(
                          child: Text(d.subtitle,
                              style: TextStyle(
                                  fontSize: 15,
                                  color: context.palette.secondary))),
                    ]),
                  ],
                  if (d.url != null) ...[
                    const SizedBox(height: AppSpacing.block),
                    SocialShareActions(url: d.url!, title: d.title, lang: lang),
                  ],
                  if (_offline) ...[
                    const SizedBox(height: 12),
                    Text(
                      t(
                        'Showing the previously loaded guide. Pull down to refresh.',
                        'पहिले लोड गरिएको जानकारी देखाइएको छ। पुनः लोड गर्नुहोस्।',
                      ),
                      style: TextStyle(color: context.palette.secondary),
                    ),
                  ],
                  if (!kIsWeb && !preview) ...[
                    const SizedBox(height: 18),
                    OutlinedButton.icon(
                      onPressed: _downloading || _refreshing ? null : _download,
                      icon: _downloading
                          ? const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(strokeWidth: 2))
                          : Icon(ref.watch(preferencesProvider).isOffline(d)
                              ? Icons.download_done
                              : Icons.download_outlined),
                      label: Text(_downloading
                          ? t('Downloading guide…', 'गाइड डाउनलोड हुँदैछ…')
                          : ref.watch(preferencesProvider).isOffline(d)
                              ? t('Update offline guide', 'अफलाइन गाइड अपडेट')
                              : t('Download for offline',
                                  'अफलाइनका लागि डाउनलोड')),
                    ),
                  ],
                  if (facts.isNotEmpty) ...[
                    const SizedBox(height: 16),
                    GuideFactsCarousel(facts: facts, base: d.url),
                  ],
                  ...sections,
                  if (d.url != null) ...[
                    const SizedBox(height: 24),
                    OutlinedButton.icon(
                      onPressed: () => openWeb(context, d.url!),
                      icon: Icon(Icons.open_in_new),
                      label: Text(
                        t(
                          'View full guide on website',
                          'वेबसाइटमा पूरा गाइड हेर्नुहोस्',
                        ),
                      ),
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

/// Quick facts are one horizontally scrolling row, with a peek at the next
/// card rather than stacking vertically and consuming the guide viewport.
class GuideFactsCarousel extends StatelessWidget {
  const GuideFactsCarousel({super.key, required this.facts, this.base});
  final List<Map<String, dynamic>> facts;
  final Uri? base;

  @override
  Widget build(BuildContext context) => LayoutBuilder(
      builder: (context, constraints) {
        if (facts.isEmpty) return const SizedBox.shrink();
        const gap = 10.0;
        final cardWidth = peekCardWidth(constraints.maxWidth, facts.length,
            MediaQuery.textScalerOf(context).scale(1), gap: gap);
        return SingleChildScrollView(
          key: const ValueKey('guide-facts-carousel'),
          scrollDirection: Axis.horizontal,
          child: IntrinsicHeight(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                for (final (index, row) in facts.indexed) ...[
                  if (index > 0) const SizedBox(width: gap),
                  Container(
                    key: ValueKey('guide-fact-$index'),
                    width: cardWidth,
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    decoration: BoxDecoration(
                      color: context.palette.card,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: context.palette.outline),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      spacing: 4,
                      children: [
                        Text(plainText(row['fact_label']),
                            style: TextStyle(fontSize: 12, color: context.palette.secondary)),
                        Text(plainText(row['fact_value']),
                            style: const TextStyle(fontWeight: FontWeight.w700)),
                        if (plainText(row['fact_note']).isNotEmpty)
                          InkWell(
                            onTap: webUri(row['fact_note_url'], base: base) == null
                                ? null : () => openWeb(context,
                                    webUri(row['fact_note_url'], base: base)!),
                            child: Text(plainText(row['fact_note']),
                                style: TextStyle(fontSize: 12, color: context.palette.secondary)),
                          ),
                      ],
                    ),
                  ),
                ],
              ],
            ),
          ),
        );
      },
    );
}

class _GuideSection extends StatelessWidget {
  const _GuideSection({super.key, required this.title, required this.children});
  final String title;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(top: AppSpacing.section),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Divider(height: 1, color: context.palette.outline),
            const SizedBox(height: AppSpacing.block),
            Text(title,
                style: TextStyle(
                    fontSize: 24, fontWeight: FontWeight.w800, height: 1.3)),
            const SizedBox(height: 16),
            Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: AppSpacing.block,
              children: children,
            ),
          ],
        ),
      );
}

class _GuidePanel extends StatelessWidget {
  const _GuidePanel({super.key, required this.children, this.color});
  final List<Widget> children;
  final Color? color;
  @override
  Widget build(BuildContext context) => Container(
        decoration: BoxDecoration(
          color: color ?? context.palette.card,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: context.palette.outline),
        ),
        padding: const EdgeInsets.all(17),
        child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch, children: children),
      );
}

/// Shared FAQ presentation for guides and travel articles.
class GuideFaqTile extends StatelessWidget {
  const GuideFaqTile(
      {super.key, required this.question, required this.answer, this.base});
  final String question, answer;
  final Uri? base;
  @override
  Widget build(BuildContext context) => Material(
        color: context.palette.card,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(14),
          side: BorderSide(color: context.palette.outline),
        ),
        clipBehavior: Clip.antiAlias,
        child: ExpansionTile(
          tilePadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
          childrenPadding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
          title: Text(question,
              style: const TextStyle(
                  fontSize: 16, fontWeight: FontWeight.w700, height: 1.4)),
          children: [GuideHtml(data: answer, base: base)],
        ),
      );
}

class _OpenablePhoto extends StatelessWidget {
  const _OpenablePhoto(
      {required this.photo,
      required this.lang,
      this.aspectRatio = 1.6,
      this.onOpen});
  final PhotoRecord? photo;
  final String lang;
  final double aspectRatio;
  final VoidCallback? onOpen;

  @override
  Widget build(BuildContext context) => Material(
        color: context.palette.card,
        borderRadius: BorderRadius.circular(17),
        clipBehavior: Clip.antiAlias,
        child: AspectRatio(
          aspectRatio: aspectRatio,
          child: Stack(fit: StackFit.expand, children: [
            DestinationPhoto(url: photo?.url, alt: photo?.alt ?? ''),
            if (onOpen != null) ...[
              Positioned.fill(
                  child: Material(
                color: Colors.transparent,
                child: InkWell(
                  onTap: onOpen,
                  child: const SizedBox.expand(),
                ),
              )),
              Positioned(
                right: 10,
                bottom: 10,
                child: IconButton.filledTonal(
                  tooltip: tr(lang, 'Enlarge photo', 'तस्बिर ठूलो हेर्नुहोस्'),
                  onPressed: onOpen,
                  icon: Icon(Icons.open_in_full_rounded, size: 19),
                ),
              ),
            ],
          ]),
        ),
      );
}

class GuideHtml extends StatefulWidget {
  const GuideHtml({
    super.key,
    required this.data,
    this.base,
    this.responsiveImages = false,
  });
  final String data;
  final Uri? base;
  final bool responsiveImages;

  @override
  State<GuideHtml> createState() => _GuideHtmlState();
}

class _GuideHtmlState extends State<GuideHtml> {
  late dom.Document _document;

  @override
  void initState() {
    super.initState();
    _document = _mobileHtml(widget.data);
  }

  @override
  void didUpdateWidget(covariant GuideHtml oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.data != oldWidget.data) _document = _mobileHtml(widget.data);
  }

  // Desktop WordPress floats and caption widths must not constrain photos
  // in the app. Keep text, links, captions and source URLs intact.
  dom.Document _mobileHtml(String data) {
    final document = html.parse(data);
    for (final image in document.querySelectorAll('img')) {
      image.attributes.remove('style');
      var parent = image.parent;
      while (parent != null &&
          const {
            'a',
            'p',
            'div',
            'span',
            'figure',
          }.contains(parent.localName)) {
        final imageOnly =
            parent.text.trim().isEmpty &&
            parent.querySelectorAll('img').length == 1;
        final captionContainer =
            parent.localName == 'figure' ||
            parent.classes.contains('wp-caption') ||
            parent.classes.contains('wp-block-image');
        if (!imageOnly && !captionContainer) break;
        parent.attributes.remove('style');
        parent.attributes.remove('width');
        parent.attributes.remove('height');
        parent = parent.parent;
      }
    }
    return document;
  }

  @override
  Widget build(BuildContext context) => LayoutBuilder(
    builder: (context, constraints) => Html.fromDom(
      document: _document,
      extensions: [
        TagExtension(
          tagsToExtend: const {'img'},
          builder: (imageContext) {
            final attrs = imageContext.attributes;
            final width = double.tryParse(attrs['width'] ?? '');
            final height = double.tryParse(attrs['height'] ?? '');
            final ratio =
                width != null &&
                    height != null &&
                    width.isFinite &&
                    height.isFinite &&
                    width > 0 &&
                    height > 0
                ? (width / height).clamp(0.35, 4.0).toDouble()
                : 1.5;
            final available = constraints.hasBoundedWidth
                ? constraints.maxWidth
                : MediaQuery.sizeOf(context).width - 40;
            return Padding(
              padding: const EdgeInsets.only(top: 8, bottom: 16),
              child: ClipRRect(
                borderRadius: BorderRadius.circular(12),
                child: SizedBox(
                  width: available,
                  child: DestinationPhoto(
                    url: webUri(attrs['src'], base: widget.base),
                    alt: attrs['alt'] ?? '',
                    width: available,
                    placeholderAspectRatio: ratio,
                    fit: BoxFit.fitWidth,
                  ),
                ),
              ),
            );
          },
        ),
      ],
      onLinkTap: (url, _, __) {
        final uri = webUri(url, base: widget.base);
        if (uri != null) openWeb(context, uri);
      },
      style: {
        'a': Style(color: context.palette.accent),
        'p': Style(
          margin: Margins.only(top: 0, bottom: 12),
          lineHeight: const LineHeight(1.58),
        ),
        'h2': Style(
          fontSize: FontSize(23),
          fontWeight: FontWeight.w800,
          lineHeight: const LineHeight(1.3),
          margin: Margins.only(top: 24, bottom: 12),
        ),
        'h3': Style(
          fontSize: FontSize(20),
          fontWeight: FontWeight.w800,
          lineHeight: const LineHeight(1.35),
          margin: Margins.only(top: 20, bottom: 10),
        ),
        'h4': Style(
          fontSize: FontSize(18),
          fontWeight: FontWeight.w700,
          margin: Margins.only(top: 16, bottom: 8),
        ),
        'li': Style(
          lineHeight: const LineHeight(1.55),
          margin: Margins.only(bottom: 6),
        ),
        'figure, .wp-caption, .wp-block-image': Style(
          margin: Margins.zero,
          padding: HtmlPaddings.zero,
          width: Width.auto(),
        ),
        'figcaption, .wp-caption-text': Style(
          fontSize: FontSize(13),
          fontStyle: FontStyle.italic,
          color: context.palette.secondary,
          margin: Margins.only(bottom: 16),
        ),
        'body': Style(
          margin: Margins.zero,
          padding: HtmlPaddings.zero,
          fontSize: FontSize(16),
          lineHeight: const LineHeight(1.58),
          color: context.palette.text,
        ),
      },
    ),
  );
}

class AttachmentImage extends ConsumerStatefulWidget {
  const AttachmentImage({
    super.key,
    required this.id,
    required this.lang,
    this.creditsUrl,
    this.onOpen,
  });
  final int id;
  final String lang;
  final Uri? creditsUrl;
  final VoidCallback? onOpen;
  @override
  ConsumerState<AttachmentImage> createState() => _AttachmentImageState();
}

class _AttachmentImageState extends ConsumerState<AttachmentImage> {
  late Future<PhotoRecord?> _image;
  @override
  void initState() {
    super.initState();
    _image = attachmentPhoto(ref, widget.id);
  }

  @override
  void didUpdateWidget(covariant AttachmentImage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.id != widget.id) {
      _image = attachmentPhoto(ref, widget.id);
    }
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<PhotoRecord?>(
        future: _image,
        builder: (context, snapshot) {
          final photo = snapshot.data;
          return _OpenablePhoto(
            photo: photo,
            lang: widget.lang,
            onOpen: photo == null
                ? null
                : widget.onOpen ??
                    () => Navigator.of(context).push(
                          MaterialPageRoute<void>(
                              builder: (_) => PhotoViewer.single(
                                    photo: photo,
                                    lang: widget.lang,
                                    creditsUrl: widget.creditsUrl,
                                  )),
                        ),
          );
        },
      );
}
