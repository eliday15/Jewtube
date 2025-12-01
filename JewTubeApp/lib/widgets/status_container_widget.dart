import 'package:flutter/material.dart';

class StatusContainer extends StatelessWidget {
  final String text;
  final Color? textColor;
  final Color? backgroundColor;
  final double borderRadius;
  final double? fontSize;
  final VoidCallback? onTap;
  const StatusContainer({
    required this.text,
    this.textColor,
    this.backgroundColor,
    this.borderRadius = 8.0,
    this.fontSize = 12,
    this.onTap,
    super.key,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        decoration: BoxDecoration(
          color: backgroundColor,
          borderRadius: BorderRadius.circular(borderRadius),
        ),
        padding: const EdgeInsets.symmetric(vertical: 4, horizontal: 8),
        child: Text(
          text,
          style: TextStyle(color: textColor, fontSize: fontSize),
        ),
      ),
    );
  }
}
