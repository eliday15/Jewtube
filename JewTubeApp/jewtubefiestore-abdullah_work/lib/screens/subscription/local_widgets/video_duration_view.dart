import 'package:flutter/material.dart';
import 'package:jewtubefirestore/utils/methods.dart';

class VideoDurationView extends StatelessWidget {
  final double duration;
  final double fontSize;
  const VideoDurationView(
      {required this.duration, this.fontSize = 12.0, Key? key})
      : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
          color: Colors.white, borderRadius: BorderRadius.circular(6.0)),
      child: Padding(
        padding:
            const EdgeInsets.only(left: 8.0, right: 8.0, top: 5.0, bottom: 5.0),
        child: Text(
          Methods.secondsToHMS(duration),
          style: TextStyle(
            color: Colors.black,
            fontSize: fontSize,
            fontWeight: FontWeight.bold,
          ),
        ),
      ),
    );
  }
}
