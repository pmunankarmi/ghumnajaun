import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/preferences.dart';
import '../core/widgets.dart';
import '../models/destination.dart';

/// The viewer loads only the current/adjacent images; gallery URLs come from
/// the same public attachment endpoint used for thumbnails.
class PhotoViewer extends ConsumerStatefulWidget {
  const PhotoViewer.single({
    super.key,
    required PhotoRecord this.photo,
    required this.lang,
    this.creditsUrl,
  })  : attachmentIds = const [],
        initialIndex = 0;

  PhotoViewer.gallery({
    super.key,
    required List<int> ids,
    required this.lang,
    this.initialIndex = 0,
    this.creditsUrl,
  })  : attachmentIds = List.unmodifiable(ids),
        photo = null,
        assert(
            ids.isNotEmpty && initialIndex >= 0 && initialIndex < ids.length);

  final PhotoRecord? photo;
  final List<int> attachmentIds;
  final int initialIndex;
  final String lang;
  final Uri? creditsUrl;

  @override
  ConsumerState<PhotoViewer> createState() => _PhotoViewerState();
}

class _PhotoViewerState extends ConsumerState<PhotoViewer> {
  late final PageController _pages;
  late int _index;
  bool _zoomed = false;
  int get _length => widget.photo != null ? 1 : widget.attachmentIds.length;

  @override
  void initState() {
    super.initState();
    _index = widget.initialIndex;
    _pages = PageController(initialPage: _index);
  }

  @override
  void dispose() {
    _pages.dispose();
    super.dispose();
  }

  void _move(int delta) {
    final next = _index + delta;
    if (next < 0 || next >= _length) return;
    _pages.animateToPage(next,
        duration: const Duration(milliseconds: 240), curve: Curves.easeOut);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        backgroundColor: const Color(0xff10271e),
        appBar: AppBar(
          backgroundColor: const Color(0xff10271e),
          foregroundColor: Colors.white,
          title: Text(tr(widget.lang, 'Photos', 'तस्बिरहरू')),
        ),
        body: SafeArea(
          child: Column(
            children: [
              Expanded(
                child: PageView.builder(
                  controller: _pages,
                  physics: _zoomed
                      ? const NeverScrollableScrollPhysics()
                      : const PageScrollPhysics(),
                  itemCount: _length,
                  onPageChanged: (index) => setState(() {
                    _index = index;
                    _zoomed = false;
                  }),
                  itemBuilder: (context, index) => _PhotoPage(
                    key: ValueKey(index),
                    photo: widget.photo,
                    attachmentId: widget.photo == null
                        ? widget.attachmentIds[index]
                        : null,
                    lang: widget.lang,
                    creditsUrl: widget.creditsUrl,
                    onZoom: (zoomed) {
                      if (_index == index && zoomed != _zoomed) {
                        setState(() => _zoomed = zoomed);
                      }
                    },
                  ),
                ),
              ),
              if (_length > 1)
                Padding(
                  padding: const EdgeInsets.fromLTRB(20, 6, 20, 12),
                  child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        IconButton(
                          tooltip: tr(
                              widget.lang, 'Previous photo', 'अघिल्लो तस्बिर'),
                          color: Colors.white,
                          disabledColor: Colors.white38,
                          onPressed: _index == 0 ? null : () => _move(-1),
                          icon:
                              const Icon(Icons.chevron_left_rounded, size: 34),
                        ),
                        Text('${_index + 1} / $_length',
                            style: const TextStyle(color: Colors.white)),
                        IconButton(
                          tooltip:
                              tr(widget.lang, 'Next photo', 'अर्को तस्बिर'),
                          color: Colors.white,
                          disabledColor: Colors.white38,
                          onPressed:
                              _index == _length - 1 ? null : () => _move(1),
                          icon:
                              const Icon(Icons.chevron_right_rounded, size: 34),
                        ),
                      ]),
                ),
            ],
          ),
        ),
      );
}

class _PhotoPage extends ConsumerStatefulWidget {
  const _PhotoPage(
      {super.key,
      this.photo,
      this.attachmentId,
      required this.lang,
      this.creditsUrl,
      required this.onZoom});
  final PhotoRecord? photo;
  final int? attachmentId;
  final String lang;
  final Uri? creditsUrl;
  final ValueChanged<bool> onZoom;
  @override
  ConsumerState<_PhotoPage> createState() => _PhotoPageState();
}

class _PhotoPageState extends ConsumerState<_PhotoPage> {
  late Future<PhotoRecord?> _future;
  final _transform = TransformationController();
  bool _zoomed = false;

  void _showCredits(PhotoRecord photo) {
    final source = photo.source ?? widget.creditsUrl;
    showModalBottomSheet<void>(
      context: context,
      useSafeArea: true,
      showDragHandle: true,
      isScrollControlled: true,
      builder: (sheetContext) => SafeArea(
        child: ConstrainedBox(
          constraints: BoxConstraints(
              maxHeight: MediaQuery.sizeOf(sheetContext).height * .7),
          child: SingleChildScrollView(
            padding: const EdgeInsets.fromLTRB(22, 0, 22, 24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(tr(widget.lang, 'Photo credits', 'तस्बिरको श्रेय'),
                    style: Theme.of(sheetContext).textTheme.titleLarge),
                if (photo.author.isNotEmpty) ...[
                  const SizedBox(height: 14),
                  Text(photo.author,
                      style: Theme.of(sheetContext).textTheme.titleMedium),
                ],
                if (photo.license.isNotEmpty) ...[
                  const SizedBox(height: 6),
                  Text(photo.license),
                ],
                if (source != null) ...[
                  const SizedBox(height: 14),
                  OutlinedButton.icon(
                    onPressed: () => openWeb(sheetContext, source),
                    icon: const Icon(Icons.open_in_new, size: 18),
                    label: Text(photo.source != null
                        ? tr(widget.lang, 'Photo source', 'तस्बिरको स्रोत')
                        : tr(widget.lang, 'Photo credits on website',
                            'वेबसाइटमा तस्बिरको श्रेय')),
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }

  @override
  void initState() {
    super.initState();
    _future = widget.photo != null
        ? Future.value(widget.photo)
        : ref.read(apiProvider).mediaPhoto(widget.attachmentId!);
    _transform.addListener(_zoomChanged);
  }

  void _zoomChanged() {
    final value = _transform.value.getMaxScaleOnAxis() > 1.02;
    if (value != _zoomed && mounted) {
      setState(() => _zoomed = value);
      widget.onZoom(value);
    }
  }

  @override
  void dispose() {
    _transform.removeListener(_zoomChanged);
    _transform.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<PhotoRecord?>(
        future: _future,
        builder: (context, snapshot) {
          final photo = snapshot.data;
          if (snapshot.connectionState != ConnectionState.done) {
            return const Center(
                child: CircularProgressIndicator(color: Colors.white));
          }
          if (photo == null) {
            return Center(
                child: Text(
              tr(widget.lang, 'Photo unavailable', 'तस्बिर उपलब्ध छैन'),
              style: const TextStyle(color: Colors.white),
            ));
          }
          final hasCredits = photo.author.isNotEmpty ||
              photo.license.isNotEmpty ||
              photo.source != null ||
              widget.creditsUrl != null;
          return Column(
            children: [
              Expanded(
                child: GestureDetector(
                  onDoubleTap: () {
                    if (_zoomed) {
                      _transform.value = Matrix4.identity();
                    } else {
                      _transform.value = Matrix4.diagonal3Values(2, 2, 1);
                    }
                  },
                  child: InteractiveViewer(
                    transformationController: _transform,
                    minScale: 1,
                    maxScale: 4,
                    panEnabled: _zoomed,
                    child: SizedBox.expand(
                        child: DestinationPhoto(
                      url: photo.fullUrl,
                      alt: photo.alt,
                      fit: BoxFit.contain,
                    )),
                  ),
                ),
              ),
              if (photo.caption.isNotEmpty || hasCredits)
                Padding(
                  padding: const EdgeInsets.fromLTRB(20, 12, 20, 4),
                  child: Column(
                    children: [
                      if (photo.caption.isNotEmpty)
                        Text(photo.caption,
                            textAlign: TextAlign.center,
                            style: const TextStyle(color: Colors.white)),
                      if (hasCredits)
                        TextButton.icon(
                          onPressed: () => _showCredits(photo),
                          icon: const Icon(Icons.info_outline,
                              size: 16, color: Colors.white70),
                          label: Text(
                              tr(widget.lang, 'Photo credits',
                                  'तस्बिरको श्रेय'),
                              style: const TextStyle(color: Colors.white70)),
                        ),
                    ],
                  ),
                ),
            ],
          );
        },
      );
}
