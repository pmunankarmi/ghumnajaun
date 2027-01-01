import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/preferences.dart';
import '../core/theme.dart';
import '../core/widgets.dart';
import '../models/app_notification.dart';
import '../services/destination_api.dart';
import '../services/notification_inbox.dart';
import 'blog.dart';
import 'guide.dart';

/// In-app and system notification taps share the typed internal routes.
Future<bool> openNotificationContent(
  BuildContext context,
  DestinationApi api, {
  required String kind,
  required int id,
  required String language,
  bool Function()? canOpen,
}) async {
  try {
    final Widget screen;
    if (kind == 'destination') {
      screen = GuideScreen(initial: await api.destination(id));
    } else if (kind == 'article') {
      screen = ArticleScreen(
        lang: language,
        initialArticle: await api.blogArticle(id),
      );
    } else {
      return false;
    }
    if (!context.mounted || (canOpen != null && !canOpen())) return false;
    unawaited(
      Navigator.of(
        context,
      ).push(MaterialPageRoute<void>(settings: RouteSettings(name: kind), builder: (_) => screen)),
    );
    return true;
  } catch (_) {
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            tr(
              language,
              'Could not open the update. Please try again.',
              'जानकारी खोल्न सकिएन। फेरि प्रयास गर्नुहोस्।',
            ),
          ),
        ),
      );
    }
    return false;
  }
}

class NotificationBell extends ConsumerWidget {
  const NotificationBell({super.key, required this.lang});
  final String lang;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final count = ref.watch(notificationInboxProvider).unreadCount;
    final label = tr(lang, 'Notifications', 'सूचनाहरू');
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: IconButton(
        key: const ValueKey('notification-bell'),
        tooltip: count == 0 ? label : '$label · $count',
        onPressed: () {
          FocusManager.instance.primaryFocus?.unfocus();
          Navigator.of(context).push(
            MaterialPageRoute<void>(
              settings: const RouteSettings(name: 'notifications'),
              builder: (_) => const NotificationsScreen(),
            ),
          );
        },
        icon: Badge(
          key: const ValueKey('notification-badge'),
          isLabelVisible: count > 0,
          backgroundColor: context.palette.accent,
          textColor: context.palette.onAccent,
          label: Text(count > 99 ? '99+' : '$count'),
          child: Icon(
            Icons.notifications_none_rounded,
            size: 27,
            color: context.palette.accent,
          ),
        ),
      ),
    );
  }
}

class NotificationsScreen extends ConsumerStatefulWidget {
  const NotificationsScreen({super.key});

  @override
  ConsumerState<NotificationsScreen> createState() =>
      _NotificationsScreenState();
}

class _NotificationsScreenState extends ConsumerState<NotificationsScreen> {
  int? _opening;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) unawaited(ref.read(notificationInboxProvider).refresh());
    });
  }

  Future<void> _open(AppNotification item) async {
    if (_opening != null) return;
    final inbox = ref.read(notificationInboxProvider);
    setState(() => _opening = item.notificationId);
    final opened = await openNotificationContent(
      context,
      ref.read(apiProvider),
      kind: item.kind,
      id: item.id,
      language: item.language,
    );
    if (!mounted) return;
    if (opened) await inbox.markRead(item.notificationId);
    if (mounted) setState(() => _opening = null);
  }

  @override
  Widget build(BuildContext context) {
    final lang = ref.watch(preferencesProvider).language;
    final inbox = ref.watch(notificationInboxProvider);
    final items = inbox.items;
    return Scaffold(
      appBar: AppBar(
        title: Text(
          tr(lang, 'Notifications', 'सूचनाहरू'),
          style: const TextStyle(fontWeight: FontWeight.w700),
        ),
        actions: [
          if (inbox.unreadCount > 0)
            IconButton(
              key: const ValueKey('mark-all-notifications-read'),
              tooltip: tr(
                lang,
                'Mark all as read',
                'सबै पढिएको चिन्ह लगाउनुहोस्',
              ),
              icon: Icon(Icons.done_all_rounded, color: context.palette.accent),
              onPressed: inbox.markAllRead,
            ),
          IconButton(
            tooltip: tr(lang, 'Refresh notifications', 'सूचना ताजा गर्नुहोस्'),
            icon: const Icon(Icons.refresh_rounded),
            onPressed: inbox.loading ? null : inbox.refresh,
          ),
          const SizedBox(width: 4),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: inbox.refresh,
        child: items.isEmpty
            ? LayoutBuilder(
                builder: (context, constraints) => ListView(
                  padding: const EdgeInsets.all(24),
                  physics: const AlwaysScrollableScrollPhysics(),
                  children: [
                    SizedBox(
                      height: (constraints.maxHeight * .18)
                          .clamp(32, 112)
                          .toDouble(),
                    ),
                    if (inbox.loading || (!inbox.loaded && !inbox.failed))
                      const Center(child: CircularProgressIndicator())
                    else
                      _EmptyNotifications(
                        lang: lang,
                        failed: inbox.failed,
                        onRetry: inbox.refresh,
                      ),
                  ],
                ),
              )
            : ListView.separated(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.fromLTRB(20, 12, 20, 32),
                itemCount: items.length + (inbox.failed ? 1 : 0),
                separatorBuilder: (_, _) =>
                    const SizedBox(height: AppSpacing.related),
                itemBuilder: (context, index) {
                  if (inbox.failed && index == 0) {
                    return Text(
                      tr(
                        lang,
                        'Showing saved updates. Pull down to refresh.',
                        'सुरक्षित सूचनाहरू। ताजा गर्न तल तान्नुहोस्।',
                      ),
                      style: TextStyle(color: context.palette.secondary),
                    );
                  }
                  final item = items[index - (inbox.failed ? 1 : 0)];
                  return _NotificationCard(
                    key: ValueKey('notification-${item.notificationId}'),
                    item: item,
                    lang: lang,
                    unread: !inbox.isRead(item),
                    opening: _opening == item.notificationId,
                    onTap: _opening == null ? () => _open(item) : null,
                  );
                },
              ),
      ),
    );
  }
}

class _EmptyNotifications extends StatelessWidget {
  const _EmptyNotifications({
    required this.lang,
    required this.failed,
    required this.onRetry,
  });
  final String lang;
  final bool failed;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) => Column(
    children: [
      Container(
        width: 76,
        height: 76,
        decoration: BoxDecoration(
          color: context.palette.selected,
          shape: BoxShape.circle,
        ),
        child: Icon(
          failed ? Icons.cloud_off_outlined : Icons.notifications_none_rounded,
          color: context.palette.accent,
          size: 36,
        ),
      ),
      const SizedBox(height: 20),
      Text(
        failed
            ? tr(lang, 'Could not load notifications', 'सूचनाहरू लोड भएनन्')
            : tr(lang, 'No notifications yet', 'अहिलेसम्म कुनै सूचना छैन'),
        textAlign: TextAlign.center,
        style: const TextStyle(fontSize: 21, fontWeight: FontWeight.w700),
      ),
      const SizedBox(height: 8),
      Text(
        failed
            ? tr(
                lang,
                'Check your connection and try again.',
                'इन्टरनेट जाँच गरी फेरि प्रयास गर्नुहोस्।',
              )
            : tr(
                lang,
                'New destinations and travel articles will appear here.',
                'नयाँ गन्तव्य र यात्रा लेखहरू यहाँ देखिनेछन्।',
              ),
        textAlign: TextAlign.center,
        style: TextStyle(
          fontSize: 15,
          height: 1.5,
          color: context.palette.secondary,
        ),
      ),
      if (failed) ...[
        const SizedBox(height: 20),
        OutlinedButton(
          onPressed: onRetry,
          child: Text(tr(lang, 'Try again', 'फेरि प्रयास गर्नुहोस्')),
        ),
      ],
    ],
  );
}

class _NotificationCard extends StatelessWidget {
  const _NotificationCard({
    super.key,
    required this.item,
    required this.lang,
    required this.unread,
    required this.opening,
    required this.onTap,
  });
  final AppNotification item;
  final String lang;
  final bool unread, opening;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final palette = context.palette;
    final localizations = MaterialLocalizations.of(context);
    final date = item.publishedAt?.toLocal();
    final dateText = date == null
        ? tr(lang, 'Earlier update', 'पुरानो सूचना')
        : '${localizations.formatMediumDate(date)} · ${localizations.formatTimeOfDay(TimeOfDay.fromDateTime(date))}';
    final isDestination = item.kind == 'destination';
    return Semantics(
      label: unread ? tr(lang, 'Unread notification', 'नपढिएको सूचना') : null,
      child: Material(
        color: unread ? palette.selected : palette.card,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: BorderSide(color: palette.outline),
        ),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.all(15),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 42,
                  height: 42,
                  decoration: BoxDecoration(
                    color: unread ? palette.card : palette.selected,
                    shape: BoxShape.circle,
                  ),
                  child: Icon(
                    isDestination
                        ? Icons.place_outlined
                        : Icons.article_outlined,
                    color: palette.accent,
                    size: 22,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        isDestination
                            ? tr(lang, 'New destination', 'नयाँ गन्तव्य')
                            : tr(lang, 'New travel article', 'नयाँ यात्रा लेख'),
                        style: TextStyle(
                          color: palette.accent,
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      const SizedBox(height: 5),
                      Text(
                        item.title,
                        style: TextStyle(
                          fontSize: 16,
                          height: 1.35,
                          fontWeight: unread
                              ? FontWeight.w700
                              : FontWeight.w600,
                        ),
                      ),
                      const SizedBox(height: 7),
                      Text(
                        dateText,
                        style: TextStyle(
                          color: palette.secondary,
                          fontSize: 12,
                          height: 1.4,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                if (opening)
                  const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                else
                  Column(
                    children: [
                      if (unread)
                        Container(
                          width: 8,
                          height: 8,
                          decoration: BoxDecoration(
                            color: palette.accent,
                            shape: BoxShape.circle,
                          ),
                        ),
                      const SizedBox(height: 8),
                      Icon(
                        Icons.chevron_right_rounded,
                        size: 19,
                        color: palette.secondary,
                      ),
                    ],
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
