import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/preferences.dart';
import '../core/theme.dart';
import '../core/widgets.dart';
import 'blog.dart';
import '../services/push_notifications.dart';
import '../services/app_analytics.dart';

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
        padding: const EdgeInsets.fromLTRB(
            4, AppSpacing.section, 4, AppSpacing.related),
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
        minTileHeight: 64,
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
    final push = ref.watch(pushNotificationsProvider);
    final analytics = ref.watch(appAnalyticsProvider);
    return ListView(
      padding: const EdgeInsets.fromLTRB(20, 12, 20, 32),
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
          if (analytics != null) ...[
            SwitchListTile(
              secondary: Icon(Icons.analytics_outlined, color: context.palette.accent),
              title: Text(tr(lang, 'Usage analytics', 'प्रयोग तथ्याङ्क'),
                  style: const TextStyle(fontWeight: FontWeight.w600)),
              subtitle: Text(analytics.failed
                  ? tr(lang, 'Could not update. Tap to retry.', 'परिवर्तन गर्न सकिएन। फेरि प्रयास गर्नुहोस्।')
                  : tr(lang, 'Optional: share usage statistics to improve the app.',
                      'वैकल्पिक: एप सुधार्न प्रयोग तथ्याङ्क साझा गर्नुहोस्।')),
              value: analytics.enabled,
              onChanged: analytics.busy ? null : analytics.setEnabled,
            ),
            if (analytics.failed)
              TextButton(onPressed: analytics.busy ? null : analytics.retry,
                  child: Text(tr(lang, 'Retry analytics setup', 'फेरि प्रयास गर्नुहोस्'))),
          ],
          if (push != null) ...[
            SwitchListTile(
              secondary: Icon(Icons.notifications_outlined,
                  color: context.palette.accent),
              title: Text(tr(lang, 'Push notifications', 'सूचनाहरू'),
                  style: const TextStyle(fontWeight: FontWeight.w600)),
              subtitle: Text(push.denied
                  ? tr(lang, 'Allow notifications in Android settings.',
                      'Android सेटिङमा सूचना अनुमति दिनुहोस्।')
                  : push.failed
                      ? tr(
                          lang,
                          'Could not sync. Tap to retry or change preference.',
                          'सूचना मिलाउन सकिएन। फेरि प्रयास गर्नुहोस्।')
                      : tr(lang, 'New destinations and travel articles',
                          'नयाँ गन्तव्य र यात्रा लेखहरू')),
              value: prefs.notificationsEnabled,
              onChanged: push.busy ? null : push.setEnabled,
            ),
            if (push.failed)
              TextButton(
                  onPressed: push.busy ? null : push.reconcile,
                  child: Text(tr(lang, 'Retry notification setup',
                      'फेरि प्रयास गर्नुहोस्'))),
          ],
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
          _item(context, Icons.privacy_tip_outlined,
              tr(lang, 'Privacy & location', 'गोपनीयता र स्थान'), () {
            Navigator.of(context).push(MaterialPageRoute<void>(
                settings: const RouteSettings(name: 'privacy'),
                builder: (_) => Scaffold(
                      appBar: AppBar(
                          title: Text(tr(
                              lang, 'Privacy & location', 'गोपनीयता र स्थान'))),
                      body: ListView(
                          padding: const EdgeInsets.fromLTRB(20, 16, 20, 32),
                          children: [
                            Text(tr(lang, 'Your location', 'तपाईंको स्थान'),
                                style: const TextStyle(
                                    fontSize: 22, fontWeight: FontWeight.w800)),
                            const SizedBox(height: 12),
                            Text(
                                tr(
                                    lang,
                                    'Nearby uses your location only when you request it. Distances are calculated on your device. Map tiles are fetched from a map provider and may reveal the area displayed. You can deny location access and still browse destinations.',
                                    'नजिकका ठाउँ खोज्दा मात्र स्थान प्रयोग हुन्छ। दूरी तपाईंको उपकरणमै गणना हुन्छ। नक्सा सेवामा देखाइएको क्षेत्रको जानकारी जान सक्छ। स्थान अनुमति नदिई पनि गन्तव्य हेर्न सकिन्छ।'),
                                style:
                                    const TextStyle(fontSize: 16, height: 1.6)),
                            const SizedBox(height: 28),
                            Text(tr(lang, 'Saved guides', 'सुरक्षित गाइडहरू'),
                                style: const TextStyle(
                                    fontSize: 22, fontWeight: FontWeight.w800)),
                            const SizedBox(height: 12),
                            Text(
                                tr(
                                    lang,
                                    'Favorites, preferences and downloaded guides are stored on this device. Downloaded photos use up to 250 MB. Removing a favorite removes its saved guide; photos may remain locally until you clear app storage.',
                                    'मनपर्ने ठाउँ, सेटिङ र डाउनलोड गरिएका गाइड यसै उपकरणमा सुरक्षित हुन्छन्। डाउनलोड भएका फोटोले २५० एमबीसम्म ठाउँ लिन सक्छन्। एपको भण्डारण हटाएपछि फोटोहरू हट्छन्।'),
                                style:
                                    const TextStyle(fontSize: 16, height: 1.6)),
                            const SizedBox(height: 28),
                            Text(tr(lang, 'Notifications', 'सूचनाहरू'),
                                style: const TextStyle(
                                    fontSize: 22, fontWeight: FontWeight.w800)),
                            const SizedBox(height: 12),
                            Text(
                                tr(
                                    lang,
                                    'When enabled, Firebase Cloud Messaging uses a device registration token and your selected language to deliver new travel updates. Turn notifications off in Preferences or Android settings.',
                                    'सूचना चालु गर्दा Firebase Cloud Messaging ले उपकरणको दर्ता टोकन र रोजिएको भाषा प्रयोग गर्छ। प्राथमिकता वा Android सेटिङमा सूचना बन्द गर्न सकिन्छ।'),
                                style:
                                    const TextStyle(fontSize: 16, height: 1.6)),
                            const SizedBox(height: 28),
                            Text(tr(lang, 'Usage analytics', 'प्रयोग तथ्याङ्क'),
                                style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
                            const SizedBox(height: 12),
                            Text(tr(lang,
                                'If you enable Usage analytics, Google Analytics receives app activity, an app instance identifier, device and app information, and approximate region. We do not send your search text, GPS coordinates, or advertising ID. You can turn it off in Preferences at any time.',
                                'प्रयोग तथ्याङ्क चालु गरेमा Google Analytics ले एप गतिविधि, एपको पहिचान, उपकरण र एप जानकारी तथा अनुमानित क्षेत्र प्राप्त गर्छ। खोजेको शब्द, GPS स्थान वा विज्ञापन ID पठाइँदैन। प्राथमिकताबाट जुनसुकै बेला बन्द गर्न सक्नुहुन्छ।'),
                                style: const TextStyle(fontSize: 16, height: 1.6)),
                            const SizedBox(height: 28),
                            OutlinedButton.icon(
                                onPressed: () =>
                                    openWeb(context, _url('/privacy-policy/')),
                                icon: const Icon(Icons.open_in_new),
                                label: Text(tr(lang, 'Website privacy policy',
                                    'वेबसाइटको गोपनीयता नीति'))),
                          ]),
                    )));
          }),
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
