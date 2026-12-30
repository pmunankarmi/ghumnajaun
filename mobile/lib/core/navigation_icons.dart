import 'package:flutter/material.dart';

enum NavGlyph { home, explore, map, saved, more }

/// A consistent rounded-outline icon family for the five bottom tabs.
/// NavigationBar supplies the selected/unselected color through IconTheme.
class BottomNavIcon extends StatelessWidget {
  const BottomNavIcon(this.glyph, {super.key});

  final NavGlyph glyph;

  @override
  Widget build(BuildContext context) {
    final theme = IconTheme.of(context);
    final size = theme.size ?? 24;
    return CustomPaint(
      size: Size.square(size),
      painter: _NavGlyphPainter(glyph, theme.color ?? Colors.white),
    );
  }
}

class _NavGlyphPainter extends CustomPainter {
  const _NavGlyphPainter(this.glyph, this.color);

  final NavGlyph glyph;
  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    canvas.save();
    canvas.scale(size.width / 24, size.height / 24);
    final stroke = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.9
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round;

    final path = Path();
    switch (glyph) {
      case NavGlyph.home:
        path
          ..moveTo(3, 11)
          ..lineTo(12, 3.5)
          ..lineTo(21, 11)
          ..moveTo(5.5, 9.5)
          ..lineTo(5.5, 20)
          ..quadraticBezierTo(5.5, 21, 6.5, 21)
          ..lineTo(10, 21)
          ..lineTo(10, 14)
          ..lineTo(14, 14)
          ..lineTo(14, 21)
          ..lineTo(17.5, 21)
          ..quadraticBezierTo(18.5, 21, 18.5, 20)
          ..lineTo(18.5, 9.5);
      case NavGlyph.explore:
        canvas.drawCircle(const Offset(12, 12), 9, stroke);
        path
          ..moveTo(16, 8)
          ..lineTo(13.8, 13.8)
          ..lineTo(8, 16)
          ..lineTo(10.2, 10.2)
          ..close();
      case NavGlyph.map:
        path
          ..moveTo(3, 5.5)
          ..lineTo(9, 3.5)
          ..lineTo(15, 6)
          ..lineTo(21, 4)
          ..lineTo(21, 18.5)
          ..lineTo(15, 20.5)
          ..lineTo(9, 18)
          ..lineTo(3, 20)
          ..close()
          ..moveTo(9, 3.5)
          ..lineTo(9, 18)
          ..moveTo(15, 6)
          ..lineTo(15, 20.5);
      case NavGlyph.saved:
        path
          ..moveTo(12, 20.5)
          ..cubicTo(10.5, 19.2, 3, 13.5, 3, 8.7)
          ..cubicTo(3, 4, 8.9, 2.5, 12, 6.8)
          ..cubicTo(15.1, 2.5, 21, 4, 21, 8.7)
          ..cubicTo(21, 13.5, 13.5, 19.2, 12, 20.5)
          ..close();
      case NavGlyph.more:
        path
          ..moveTo(4, 8)
          ..lineTo(20, 8)
          ..moveTo(4, 15.5)
          ..lineTo(14, 15.5);
    }
    canvas.drawPath(path, stroke);
    canvas.restore();
  }

  @override
  bool shouldRepaint(_NavGlyphPainter oldDelegate) =>
      oldDelegate.glyph != glyph || oldDelegate.color != color;
}
