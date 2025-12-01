import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/channel_status.dart';

class MyColors {
  static const Color primaryColor = Color(0xffE93628);
  static Color lightBlueColor = Color(0xFFADD8E6);
  static Color lightGreyColor = Color(0xFFE6E6E6);
  static Color backgrondColor = Color(0xFFe0f2f1);
  static Color pinkBlueColor = Color(0xff8B3AF6);
  static Color greyColor = Color(0xff898989);

  //
  static Color watchTimeColor = Colors.red;

  static Color statusColor(ReviewStatus status) {
    switch (status) {
      case ReviewStatus.underreview:
        return Color(0xffD0A700);
      case ReviewStatus.approved:
        return Color(0xff64A338);
      default:
        return MyColors.primaryColor;
    }
  }
}
