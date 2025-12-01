import 'package:flutter/material.dart';
import 'package:jewtubefirestore/screens/home/local_widgets/subscribewidget.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/widgets/memory_network_image_view.dart';

class ChannelProfileWidget extends StatefulWidget {
  final String channelName;
  final String channelId;
  final int channelSubscribers;
  final String? avatarUrl;

  ChannelProfileWidget({
    required this.channelName,
    required this.channelId,
    required this.channelSubscribers,
    this.avatarUrl,
  });

  @override
  _ChannelProfileWidgetState createState() => _ChannelProfileWidgetState();
}

class _ChannelProfileWidgetState extends State<ChannelProfileWidget> {
  bool _progress = false;
  late int _subscriberCount;

  @override
  void initState() {
    super.initState();
    _subscriberCount = widget.channelSubscribers;
  }

  @override
  Widget build(BuildContext context) {
    double width = MediaQuery.of(context).size.width;
    return _progress
        ? Center(child: CircularProgressIndicator())
        : Center(
            child: Container(
              width: width,
              child: Column(
                children: [
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16.0),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.start,
                      children: <Widget>[
                        //channel profile image
                        FadeInNetworkImageView(
                          url: AWSPath.channelAvatarURL(
                            widget.channelId,
                            avatarUrl: widget.avatarUrl,
                          ),
                          radius: 70.0,
                        ),
                        SizedBox(width: 20),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: <Widget>[
                            Container(
                              width: width / 1.5,
                              child: Padding(
                                padding: const EdgeInsets.only(left: 8.0),
                                child: Text(
                                  widget.channelName,
                                  style: TextStyle(fontSize: 20),
                                  overflow: TextOverflow.clip,
                                ),
                              ),
                            ),
                            Container(
                              width: width / 1.5,
                              padding: const EdgeInsets.only(left: 8.0),
                              child: Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  Text(
                                    '$_subscriberCount subscribers',
                                    style: TextStyle(fontSize: 12),
                                  ),
                                  SubscribeWidget(
                                    channelID: widget.channelId,
                                    onSubscriberCountChanged: (newCount) {
                                      setState(() {
                                        _subscriberCount = newCount;
                                      });
                                    },
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          );
  }
}
