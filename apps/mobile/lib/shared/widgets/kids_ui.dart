import 'package:flutter/material.dart';

import '../../app/theme/app_theme.dart';

/// The kids' look's own pieces, from the LMS's games (whose islands are not in this app): the navy ink, the type
/// and the button that sinks when pressed.

/// The navy of the kids' outlines, their buttons and words.
const gwInk = Color(0xFF13294B);


/// The islands' own type: the look's heading font, navy.
TextStyle gwText(BuildContext context, double size, {FontWeight weight = FontWeight.w800, Color color = gwInk, double? height}) =>
    TextStyle(fontFamily: context.shape.headingFont, fontSize: size, fontWeight: weight, color: color, height: height);

/// A button of the islands: white (or [color]), a navy outline and a shadow
/// under it that it sinks into when pressed.
class Button3d extends StatefulWidget {
  const Button3d({
    super.key,
    required this.child,
    required this.onTap,
    this.color = Colors.white,
    this.ink = gwInk,
    this.radius = 999,
    this.depth = 3,
    this.border = 3,
    this.padding = EdgeInsets.zero,
    this.width,
    this.height,
    this.label,
    this.enabled = true,
    this.shrink = false,
  });

  final Widget child;
  final VoidCallback? onTap;
  final Color color;
  final Color ink;
  final double radius;
  final double depth;
  final double border;
  final EdgeInsetsGeometry padding;
  final double? width;
  final double? height;
  final String? label;
  final bool enabled;

  /// As wide as its words (a chip), not as wide as it may be.
  final bool shrink;

  @override
  State<Button3d> createState() => _Button3dState();
}

class _Button3dState extends State<Button3d> {
  bool _down = false;

  @override
  Widget build(BuildContext context) {
    final on = widget.enabled && widget.onTap != null;
    final sink = _down && on ? widget.depth - 1 : 0.0;
    return Semantics(
      button: true,
      enabled: on,
      label: widget.label,
      child: GestureDetector(
        onTapDown: on ? (_) => setState(() => _down = true) : null,
        onTapCancel: () => setState(() => _down = false),
        onTapUp: on ? (_) => setState(() => _down = false) : null,
        onTap: on ? widget.onTap : null,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 80),
          width: widget.width,
          height: widget.height,
          padding: widget.padding,
          transform: Matrix4.translationValues(0, sink, 0),
          decoration: BoxDecoration(
            color: widget.color,
            borderRadius: BorderRadius.circular(widget.radius),
            border: Border.all(color: widget.ink, width: widget.border),
            boxShadow: on && widget.depth > 0 ? [BoxShadow(color: widget.ink, offset: Offset(0, widget.depth - sink))] : null,
          ),
          alignment: widget.shrink ? null : Alignment.center,
          child: widget.shrink ? Center(widthFactor: 1, heightFactor: widget.height == null ? 1 : null, child: widget.child) : widget.child,
        ),
      ),
    );
  }
}
