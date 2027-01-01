import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/preferences.dart';
import '../core/widgets.dart';
import '../services/push_notifications.dart';
import '../services/notification_inbox.dart';
import 'notifications.dart';

class NotificationShell extends ConsumerStatefulWidget {
  const NotificationShell({super.key, required this.child});
  final Widget child;

  @override
  ConsumerState<NotificationShell> createState() => _NotificationShellState();
}

class _NotificationShellState extends ConsumerState<NotificationShell>
    with WidgetsBindingObserver {
  PushNotifications? _push;
  StreamSubscription<ContentNotification>? _foreground, _opened;
  bool _opening = false;

  @override
  void initState() {
    super.initState();
    _push = ref.read(pushNotificationsProvider);
    WidgetsBinding.instance.addObserver(this);
    _foreground = _push?.transport.foreground.listen(_show);
    _opened = _push?.transport.opened.listen(_open);
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      if (!mounted) return;
      unawaited(ref.read(notificationInboxProvider).refresh());
      if (_push == null) return;
      unawaited(_push!.reconcile());
      try {
        final message = await _push!.transport.initial();
        if (message != null) await _open(message);
      } catch (_) {
        // Notification startup cannot interrupt normal browsing.
      }
    });
  }

  bool _accept(ContentNotification message) {
    if (!mounted) return false;
    final prefs = ref.read(preferencesProvider);
    return prefs.notificationsEnabled && prefs.language == message.language;
  }

  void _show(ContentNotification message) {
    if (!_accept(message)) return;
    unawaited(ref.read(notificationInboxProvider).refresh());
    final lang = message.language;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          message.title.isNotEmpty
              ? message.title
              : tr(lang, 'New travel update', 'नयाँ यात्रा जानकारी'),
        ),
        action: SnackBarAction(
          label: tr(lang, 'View', 'हेर्नुहोस्'),
          onPressed: () => unawaited(_open(message)),
        ),
      ),
    );
  }

  Future<void> _open(ContentNotification message) async {
    if (!_accept(message) || _opening) return;
    _opening = true;
    final inbox = ref.read(notificationInboxProvider);
    try {
      final opened = await openNotificationContent(
        context,
        ref.read(apiProvider),
        kind: message.kind,
        id: message.id,
        language: message.language,
        canOpen: () => _accept(message),
      );
      if (mounted && opened) {
        await inbox.markOpened(
          message.kind,
          message.id,
          notificationId: message.notificationId,
        );
      }
    } finally {
      _opening = false;
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      unawaited(ref.read(notificationInboxProvider).refresh());
      if (_push != null) unawaited(_push!.reconcile());
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    unawaited(_foreground?.cancel());
    unawaited(_opened?.cancel());
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => widget.child;
}
