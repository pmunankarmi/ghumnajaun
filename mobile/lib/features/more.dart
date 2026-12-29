import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/preferences.dart';
import '../core/theme.dart';
import '../core/widgets.dart';
import 'blog.dart';

class MoreScreen extends ConsumerWidget {
  const MoreScreen({super.key, required this.lang, required this.onExplore});

  final String lang;
  final VoidCallback onExplore;

  static const _site = String.fromEnvironment(
    'GJ_SITE_URL',
    defaultValue: 'https://ghumnajaun.com',
  );

  Uri _url(String path) => Uri.parse(
        '${_site.replaceFirst(RegExp(r'/+$'), '')}${lang == 'ne' ? '/ne' : ''}$path',
      );

  Widget _heading(BuildContext context, String label) => Padding(
        padding: const EdgeInsets.fromLTRB(4, 22, 4, 8),
        child: Text(label,
            style: TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w700,
              color: context.palette.secondary,
            )),
      );

  Widget _group(BuildContext context, List<Widget> children) => Material(
        color: context.palette.card,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(18),
          side: BorderSide(color: context.palette.outline),
        ),
        clipBehavior: Clip.antiAlias,
        child: Column(
          children: [
            for (var i = 0; i < children.length; i++) ...[
              if (i > 0)
                Divider(height: 1, indent: 56, color: context.palette.outline),
              children[i],
            ],
          ],
        ),
      );

  Widget _item(BuildContext context, IconData icon, String title,
          VoidCallback action,
          {bool external = false}) =>
      ListTile(
        leading: Icon(icon, color: context.palette.accent),
        title: Text(title, style: TextStyle(fontWeight: FontWeight.w600)),
        minTileHeight: 58,
        trailing: Icon(external ? Icons.open_in_new : Icons.chevron_right,
            size: 19, color: context.palette.secondary),
        onTap: action,
      );

  Widget _link(
          BuildContext context, IconData icon, String title, String path) =>
      _item(context, icon, title, () => openWeb(context, _url(path)),
          external: true);

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final prefs = ref.watch(preferencesProvider);
    return ListView(
      padding: const EdgeInsets.fromLTRB(20, 8, 20, 28),
      children: [
        Text(
          tr(lang, 'More', 'थप'),
          style: TextStyle(fontSize: 27, fontWeight: FontWeight.w700),
        ),
        _heading(context, tr(lang, 'Discover', 'घुमघाम')),
        _group(context, [
          _item(
              context,
              Icons.explore_outlined,
              tr(lang, 'Travel guides & tips', 'यात्रा जानकारी र सुझाव'),
              onExplore),
          _item(
              context,
              Icons.article_outlined,
              tr(lang, 'Travel articles', 'यात्रा लेखहरू'),
              () => openBlog(context, lang)),
        ]),
        _heading(context, tr(lang, 'Preferences', 'प्राथमिकताहरू')),
        _group(context, [
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(children: [
                  Icon(Icons.palette_outlined, color: context.palette.accent),
                  const SizedBox(width: 12),
                  Expanded(
                      child: Text(tr(lang, 'Appearance', 'देखावट'),
                          style: const TextStyle(fontWeight: FontWeight.w600))),
                ]),
                const SizedBox(height: 12),
                Wrap(
                  spacing: 8,
                  runSpacing: 6,
                  children: [
                    for (final mode in AppAppearance.values)
                      ChoiceChip(
                        label: Text(switch (mode) {
                          AppAppearance.light => tr(lang, 'Light', 'उज्यालो'),
                          AppAppearance.dark => tr(lang, 'Dark', 'अँध्यारो'),
                          AppAppearance.system => tr(lang, 'System', 'प्रणाली'),
                        }),
                        selected: prefs.appearance == mode,
                        onSelected: (_) => prefs.setAppearance(mode),
                      ),
                  ],
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(children: [
                  Icon(Icons.language, color: context.palette.accent),
                  const SizedBox(width: 12),
                  Text(tr(lang, 'Language', 'भाषा'),
                      style: TextStyle(fontWeight: FontWeight.w600)),
                ]),
                const SizedBox(height: 12),
                SegmentedButton<String>(
                  segments: const [
                    ButtonSegment(value: 'en', label: Text('English')),
                    ButtonSegment(value: 'ne', label: Text('नेपाली')),
                  ],
                  selected: {lang},
                  onSelectionChanged: (selection) =>
                      prefs.setLanguage(selection.first),
                ),
              ],
            ),
          ),
        ]),
        _heading(context, tr(lang, 'About & help', 'हाम्रो बारेमा र सहयोग')),
        _group(context, [
          _link(context, Icons.info_outline,
              tr(lang, 'About Ghumna Jaun', 'घुम्न जाऔँको बारेमा'), '/about/'),
          _link(
              context,
              Icons.help_outline,
              tr(lang, 'Frequently asked questions',
                  'बारम्बार सोधिने प्रश्नहरू'),
              '/faq/'),
          _link(context, Icons.mail_outline,
              tr(lang, 'Contact us', 'सम्पर्क गर्नुहोस्'), '/contact/'),
          _link(context, Icons.privacy_tip_outlined,
              tr(lang, 'Privacy policy', 'गोपनीयता नीति'), '/privacy-policy/'),
          _link(context, Icons.description_outlined,
              tr(lang, 'Terms of use', 'प्रयोगका सर्तहरू'), '/terms-of-use/'),
          _item(context, Icons.copy,
              tr(lang, 'Copy website link', 'वेबसाइटको लिङ्क कपी गर्नुहोस्'),
              () async {
            await Clipboard.setData(ClipboardData(text: _url('/').toString()));
            if (context.mounted) {
              ScaffoldMessenger.of(context).showSnackBar(SnackBar(
                content: Text(tr(
                    lang, 'Website link copied.', 'वेबसाइटको लिङ्क कपी भयो।')),
              ));
            }
          }),
        ]),
      ],
    );
  }
}
