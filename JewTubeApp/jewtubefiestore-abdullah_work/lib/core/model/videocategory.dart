import 'package:flutter/material.dart';

class VideoCategory {
  IconData iconData;
  String title;
  bool isSelected;

  VideoCategory({
    required this.iconData,
    required this.title,
    this.isSelected = false,
  });
}
