import 'dart:math' as math;

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:share_plus/share_plus.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../models/destination.dart';
import 'preferences.dart';
import 'theme.dart';
import 'social_icons.dart';
import '../services/local_preview_api.dart';
import '../services/network_identity.dart';
import '../services/offline_photos.dart';
import '../services/app_analytics.dart';

String tr(String lang, String english, String nepali) =>
    lang == 'ne' ? nepali : english;

/// A shared carousel width: two complete cards and one quarter of the next.
/// Larger text gets wider cards without losing the horizontal scrolling cue.
double peekCardWidth(double viewportWidth, int itemCount, double textScale,
    {double gap = 10}) {
  if (itemCount == 0 || viewportWidth <= 0) return 0;
  final visibleCount =
      math.min(textScale > 1.3 ? 1.25 : 2.25, itemCount.toDouble());
  final width = (viewportWidth - gap * (visibleCount.ceil() - 1)) / visibleCount;
  return math.min(viewportWidth, math.max(96.0, width));
}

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

Future<PhotoRecord?> attachmentPhoto(WidgetRef ref, int id) async {
  final offline = ref.read(preferencesProvider).offlinePhoto(id);
  return offline ?? await ref.read(apiProvider).mediaPhoto(id);
}

final _offlineBytesProvider = FutureProvider.autoDispose
    .family<Uint8List?, Uri>((ref, url) => readOfflinePhoto(url));

Uri facebookShareUrl(Uri url) =>
    Uri.https('www.facebook.com', '/sharer/sharer.php', {'u': url.toString()});

Uri whatsappShareUrl(Uri url, String title) =>
    Uri.https('wa.me', '/', {'text': '$title\n$url'});

Future<void> copyShareLink(BuildContext context, Uri url, String lang) async {
  await Clipboard.setData(ClipboardData(text: url.toString()));
  if (context.mounted) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: Text(tr(lang, 'Link copied', 'लिङ्क प्रतिलिपि भयो'))));
  }
}

Future<void> shareLink(
    BuildContext context, Uri url, String title, String lang) async {
  final box = context.findRenderObject();
  try {
    await SharePlus.instance.share(ShareParams(
        text: '$title\n$url',
        subject: title,
        sharePositionOrigin: box is RenderBox
            ? box.localToGlobal(Offset.zero) & box.size
            : null));
  } catch (_) {
    if (context.mounted) await copyShareLink(context, url, lang);
  }
}

class ShareLinkButton extends StatelessWidget {
  const ShareLinkButton(
      {super.key, required this.url, required this.title, required this.lang});
  final Uri url;
  final String title, lang;
  @override
  Widget build(BuildContext context) => IconButton(
        tooltip: tr(lang, 'Share', 'साझा गर्नुहोस्'),
        icon: const Icon(Icons.share_outlined),
        onPressed: () => shareLink(context, url, title, lang),
      );
}

/// Share the canonical public URL rather than an app-only or REST API link.
/// External sharing opens a platform composer; it never posts automatically.
class SocialShareActions extends StatelessWidget {
  const SocialShareActions(
      {super.key, required this.url, required this.title, required this.lang});
  final Uri url;
  final String title, lang;

  @override
  Widget build(BuildContext context) {
    Widget action(Widget icon, String label, VoidCallback onPressed) =>
        IconButton.filled(
          tooltip: label,
          style: IconButton.styleFrom(
            fixedSize: const Size.square(48),
            padding: EdgeInsets.zero,
            backgroundColor: context.palette.accent,
            foregroundColor: context.palette.onAccent,
            tapTargetSize: MaterialTapTargetSize.padded,
          ),
          icon: icon,
          onPressed: onPressed,
        );
    return Wrap(
      spacing: 8,
      runSpacing: 4,
      children: [
        action(const SocialBrandIcon(SocialBrand.facebook), 'Facebook',
            () => openWeb(context, facebookShareUrl(url))),
        action(const SocialBrandIcon(SocialBrand.whatsapp), 'WhatsApp',
            () => openWeb(context, whatsappShareUrl(url, title))),
        action(const Icon(Icons.link, size: 21), tr(lang, 'Copy link', 'लिङ्क कपी'),
            () => copyShareLink(context, url, lang)),
        action(const Icon(Icons.share_outlined, size: 21), tr(lang, 'Share', 'साझा गर्नुहोस्'),
            () => shareLink(context, url, title, lang)),
      ],
    );
  }
}

final _attachmentPhotoProvider =
    FutureProvider.autoDispose.family<PhotoRecord?, int>((ref, id) {
  final photo = ref.read(preferencesProvider).offlinePhoto(id);
  return photo == null
      ? ref.watch(apiProvider).mediaPhoto(id)
      : Future.value(photo);
});

/// Reuse a small set of decode sizes at physical screen resolution so
/// scrolling photos do not allocate full-resolution bitmaps unnecessarily.
int photoDecodeWidth(double logicalWidth, double pixelRatio) {
  final desired = logicalWidth * pixelRatio;
  const sizes = [256, 384, 512, 768, 1024, 1280, 1536];
  return sizes.firstWhere((size) => size >= desired, orElse: () => sizes.last);
}

class DestinationPhoto extends ConsumerWidget {
  const DestinationPhoto({
    super.key,
    this.url,
    this.mediaId,
    this.alt = '',
    this.fit = BoxFit.cover,
    this.width,
    this.placeholderAspectRatio = 1.5,
    this.decodeLogicalWidth,
    this.fullResolution = false,
  });
  final Uri? url;
  final int? mediaId;
  final String alt;
  final BoxFit fit;
  final double? width;
  final double placeholderAspectRatio;
  final double? decodeLogicalWidth;
  final bool fullResolution;

  Widget placeholder(BuildContext context) {
    final child = ColoredBox(
      color: context.palette.placeholder,
      child: Center(
        child: Icon(Icons.landscape_outlined,
            size: 48, color: context.palette.accent),
      ),
    );
    return width == null
        ? child
        : SizedBox(
            width: width,
            child: AspectRatio(
              aspectRatio: placeholderAspectRatio,
              child: child,
            ),
          );
  }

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
              width: width,
              fit: fit,
              semanticLabel: resolvedAlt.isEmpty ? null : resolvedAlt,
              errorBuilder: (_, __, ___) => placeholder(context),
            );
    }
    if (!kIsWeb) {
      final logicalWidth = decodeLogicalWidth ?? width ??
          MediaQuery.sizeOf(context).width;
      final cacheWidth = fullResolution ? null : photoDecodeWidth(
          logicalWidth, MediaQuery.devicePixelRatioOf(context));
      // Most users have no offline downloads, so avoid a platform-channel
      // and disk lookup for every photo during a scrolling list.
      final hasDownloads = ref.watch(preferencesProvider.select(
          (prefs) => prefs.hasDownloadedGuides));
      final offline = hasDownloads
          ? ref.watch(_offlineBytesProvider(resolvedUrl)) : null;
      if (offline?.isLoading ?? false) return placeholder(context);
      final bytes = offline?.valueOrNull;
      if (bytes != null)
        return Image.memory(bytes,
            cacheWidth: cacheWidth,
            width: width,
            fit: fit,
            semanticLabel: resolvedAlt.isEmpty ? null : resolvedAlt,
            errorBuilder: (_, __, ___) => placeholder(context));
      return Semantics(
          image: true,
          label: resolvedAlt.isEmpty ? null : resolvedAlt,
          child: CachedNetworkImage(
              imageUrl: resolvedUrl.toString(),
              httpHeaders: nativeImageHeaders,
              memCacheWidth: cacheWidth,
              width: width,
              fit: fit,
              placeholder: (_, __) => placeholder(context),
              errorWidget: (_, __, ___) => placeholder(context)));
    }
    return Image.network(
      resolvedUrl.toString(),
      headers: nativeImageHeaders,
      // WordPress upload URLs may not include CORS response headers. On web,
      // use the browser's normal image element if byte fetching is blocked.
      webHtmlElementStrategy: WebHtmlElementStrategy.fallback,
      width: width,
      fit: fit,
      semanticLabel: resolvedAlt.isEmpty ? null : resolvedAlt,
      errorBuilder: (_, __, ___) => placeholder(context),
      loadingBuilder: (_, child, progress) =>
          progress == null ? child : placeholder(context),
    );
  }
}

double _photoBadgeHeight(BuildContext context) => math.max(
      28.0,
      MediaQuery.textScalerOf(context).scale(12) * 1.25 + 8,
    );

class SaveButton extends ConsumerWidget {
  const SaveButton(
      {super.key, required this.destination, this.compact = false});
  final Destination destination;
  final bool compact;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final prefs = ref.watch(preferencesProvider);
    final saved = prefs.isSaved(destination);
    final badgeHeight = _photoBadgeHeight(context);
    return IconButton.filledTonal(
      style: IconButton.styleFrom(
        backgroundColor: context.palette.dark
            ? const Color(0xffdce9dd)
            : const Color(0xffd8e9dc),
        foregroundColor: forest,
        // A smaller visual overlay still retains the full 48dp touch target.
        minimumSize: compact ? Size.square(badgeHeight) : null,
        fixedSize: compact ? Size.square(badgeHeight) : null,
        iconSize: compact ? 16 : null,
        padding: compact ? EdgeInsets.zero : null,
        tapTargetSize: compact ? MaterialTapTargetSize.padded : null,
        visualDensity: compact ? VisualDensity.standard : null,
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
      onPressed: () async {
        final analytics = ref.read(appAnalyticsProvider);
        final wasSaved = prefs.isSaved(destination);
        await prefs.toggleSaved(destination);
        analytics?.savedChanged(destination, !wasSaved);
      },
      icon: Icon(saved ? Icons.favorite : Icons.favorite_border),
    );
  }
}

/// Place the two visible photo badges on the same center line. The circle
/// retains the padded 48dp hit area; the pill is inset to match its edge.
class DestinationPhotoBadges extends StatelessWidget {
  const DestinationPhotoBadges({
    super.key,
    required this.destination,
    this.views,
    this.inset = 0,
  });

  final Destination destination;
  final int? views;
  final double inset;

  @override
  Widget build(BuildContext context) {
    final height = _photoBadgeHeight(context);
    final touchInset = math.max(0.0, (48 - height) / 2);
    final showViews = (views ?? 0) > 0;
    return Positioned(
      top: inset,
      left: inset,
      right: inset,
      child: Row(
        mainAxisAlignment:
            showViews ? MainAxisAlignment.spaceBetween : MainAxisAlignment.end,
        children: [
          SaveButton(
            key: ValueKey('photo-save-${destination.id}'),
            destination: destination,
            compact: true,
          ),
          if (showViews)
            Flexible(
              child: Padding(
                padding: EdgeInsets.only(right: touchInset),
                child: Align(
                  alignment: Alignment.centerRight,
                  child: Semantics(
                    label: '$views views',
                    child: Container(
                      key: ValueKey('photo-views-${destination.id}'),
                      height: height,
                      padding: const EdgeInsets.symmetric(horizontal: 8),
                      decoration: BoxDecoration(
                        color: const Color(0xdd214638),
                        borderRadius: BorderRadius.circular(height / 2),
                      ),
                      child: Row(mainAxisSize: MainAxisSize.min, children: [
                        const Icon(Icons.visibility_outlined,
                            color: Colors.white, size: 15),
                        const SizedBox(width: 4),
                        Flexible(
                          child: FittedBox(
                            fit: BoxFit.scaleDown,
                            child: Text('$views',
                                style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 12,
                                    height: 1.25,
                                    fontWeight: FontWeight.w600)),
                          ),
                        ),
                      ]),
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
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
