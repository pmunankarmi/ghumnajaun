import 'package:flutter/gestures.dart';
import 'package:flutter/material.dart';

/// Switch tabs on a deliberate horizontal drag, but let descendant
/// horizontal scrollers and vertical scroll views win their own gestures.
class TabSwipeRegion extends StatefulWidget {
  const TabSwipeRegion({super.key, required this.child, this.onSwipe});

  final Widget child;
  final ValueChanged<int>? onSwipe;

  @override
  State<TabSwipeRegion> createState() => _TabSwipeRegionState();
}

class _TabSwipeRegionState extends State<TabSwipeRegion> {
  double _distance = 0;

  @override
  Widget build(BuildContext context) => GestureDetector(
        behavior: HitTestBehavior.opaque,
        dragStartBehavior: DragStartBehavior.down,
        onHorizontalDragStart:
            widget.onSwipe == null ? null : (_) => _distance = 0,
        onHorizontalDragUpdate: widget.onSwipe == null
            ? null
            : (details) => _distance += details.primaryDelta ?? 0,
        onHorizontalDragEnd: widget.onSwipe == null
            ? null
            : (_) {
                final distance = _distance;
                _distance = 0;
                // Follow the physical swipe: left advances, right returns.
                if (distance.abs() >= 36) {
                  widget.onSwipe?.call(distance < 0 ? 1 : -1);
                }
              },
        onHorizontalDragCancel:
            widget.onSwipe == null ? null : () => _distance = 0,
        child: widget.child,
      );
}
