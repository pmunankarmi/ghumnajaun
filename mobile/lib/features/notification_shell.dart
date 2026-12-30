import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/preferences.dart';
import '../core/widgets.dart';
import '../services/push_notifications.dart';
import 'blog.dart';
import 'guide.dart';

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
    if (_push == null) return;
    WidgetsBinding.instance.addObserver(this);
    _foreground = _push!.transport.foreground.listen(_show);
    _opened = _push!.transport.opened.listen(_open);
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      if (!mounted) return;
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
    final lang = message.language;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(
      content: Text(message.title.isNotEmpty
          ? message.title
          : tr(lang, 'New travel update', 'नयाँ यात्रा जानकारी')),
      action: SnackBarAction(
        label: tr(lang, 'View', 'हेर्नुहोस्'),
        onPressed: () => unawaited(_open(message)),
      ),
    ));
  }

  Future<void> _open(ContentNotification message) async {
    if (!_accept(message) || _opening) return;
    _opening = true;
    final api = ref.read(apiProvider);
    try {
      final Widget screen;
      if (message.kind == 'destination') {
        screen = GuideScreen(initial: await api.destination(message.id));
      } else {
        screen = ArticleScreen(
            lang: message.language,
            initialArticle: await api.blogArticle(message.id));
      }
      if (!mounted || !_accept(message)) return;
      unawaited(Navigator.of(context).push(MaterialPageRoute<void>(
        builder: (_) => screen,
      )));
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(tr(
              message.language,
              'Could not open the update. Please try again.',
              'जानकारी खोल्न सकिएन। फेरि प्रयास गर्नुहोस्।')),
        ));
      }
    } finally {
      _opening = false;
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && _push != null) {
      unawaited(_push!.reconcile());
    }
  }

  @override
  void dispose() {
    if (_push != null) WidgetsBinding.instance.removeObserver(this);
    unawaited(_foreground?.cancel());
    unawaited(_opened?.cancel());
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => widget.child;
}
