import 'package:flutter/material.dart';

class VideoPage extends StatelessWidget {
  final String? videoId;
  const VideoPage({Key? key, this.videoId}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Center(
        child: Text(
          "Video Id:- " + videoId!,
          style: Theme.of(context).textTheme.titleLarge,
        ),
      ),
    );
  }
}
