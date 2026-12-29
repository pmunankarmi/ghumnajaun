import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../models/destination.dart';
import 'preferences.dart';
import 'theme.dart';
import '../services/local_preview_api.dart';
import '../services/network_identity.dart';

String tr(String lang, String english, String nepali) =>
    lang == 'ne' ? nepali : english;

Future<void> openWeb(BuildContext context, Uri url) async {
  if (url.scheme != 'http' && url.scheme != 'https') return;
  try {
    if (await launchUrl(url, mode: LaunchMode.externalApplication)) return;
  } catch (_) {
    // Report an unavailable browser instead of failing silently.
  }
  if (context.mounted) {
    ScaffoldMessenger.of(
      context,
    ).showSnackBar(const SnackBar(content: Text('Could not open this link.')));
  }
}

final _attachmentPhotoProvider =
    FutureProvider.autoDispose.family<PhotoRecord?, int>((ref, id) {
  return ref.watch(apiProvider).mediaPhoto(id);
});

class DestinationPhoto extends ConsumerWidget {
  const DestinationPhoto({
    super.key,
    this.url,
    this.mediaId,
    this.alt = '',
    this.fit = BoxFit.cover,
  });
  final Uri? url;
  final int? mediaId;
  final String alt;
  final BoxFit fit;

  Widget placeholder(BuildContext context) => ColoredBox(
        color: context.palette.placeholder,
        child: Center(
          child: Icon(Icons.landscape_outlined,
              size: 48, color: context.palette.accent),
        ),
      );

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final attachment = url == null && mediaId != null
        ? ref.watch(_attachmentPhotoProvider(mediaId!)).valueOrNull
        : null;
    final resolvedUrl = url ?? attachment?.url;
    final resolvedAlt = alt.isEmpty ? attachment?.alt ?? '' : alt;
    if (resolvedUrl == null) return placeholder(context);
    if (resolvedUrl.host == localPreviewHost) {
      final asset = ref.watch(localPreviewProvider)
          ? localPreviewImageAsset(resolvedUrl)
          : null;
      return asset == null
          ? placeholder(context)
          : Image.asset(
              asset,
              fit: fit,
              semanticLabel: resolvedAlt.isEmpty ? null : resolvedAlt,
              errorBuilder: (_, __, ___) => placeholder(context),
            );
    }
    return Image.network(
      resolvedUrl.toString(),
      headers: nativeImageHeaders,
      // WordPress upload URLs may not include CORS response headers. On web,
      // use the browser's normal image element if byte fetching is blocked.
      webHtmlElementStrategy: WebHtmlElementStrategy.fallback,
      fit: fit,
      semanticLabel: resolvedAlt.isEmpty ? null : resolvedAlt,
      errorBuilder: (_, __, ___) => placeholder(context),
      loadingBuilder: (_, child, progress) =>
          progress == null ? child : placeholder(context),
    );
  }
}

class SaveButton extends ConsumerWidget {
  const SaveButton({super.key, required this.destination});
  final Destination destination;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final prefs = ref.watch(preferencesProvider);
    final saved = prefs.isSaved(destination);
    return IconButton.filledTonal(
      style: IconButton.styleFrom(
        backgroundColor: context.palette.dark
            ? const Color(0xffdce9dd)
            : const Color(0xffd8e9dc),
        foregroundColor: forest,
      ),
      tooltip: saved
          ? tr(
              prefs.language,
              'Remove saved destination',
              'सुरक्षित सूचीबाट हटाउनुहोस्',
            )
          : tr(
              prefs.language,
              'Save destination',
              'गन्तव्य सुरक्षित गर्नुहोस्',
            ),
      onPressed: () => prefs.toggleSaved(destination),
      icon: Icon(saved ? Icons.favorite : Icons.favorite_border),
    );
  }
}

class StateMessage extends StatelessWidget {
  const StateMessage({
    super.key,
    required this.message,
    this.action,
    this.label,
    this.icon = Icons.explore_outlined,
  });
  final String message;
  final VoidCallback? action;
  final String? label;
  final IconData icon;
  @override
  Widget build(BuildContext context) => Center(
        child: SingleChildScrollView(
          child: Padding(
            padding: const EdgeInsets.all(28),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(icon, size: 44, color: context.palette.accent),
                const SizedBox(height: 12),
                Text(message, textAlign: TextAlign.center),
                if (action != null) ...[
                  const SizedBox(height: 12),
                  FilledButton(
                      onPressed: action, child: Text(label ?? 'Retry')),
                ],
              ],
            ),
          ),
        ),
      );
}
