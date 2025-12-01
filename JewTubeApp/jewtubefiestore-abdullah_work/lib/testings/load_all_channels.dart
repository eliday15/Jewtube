import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/utils/dumydata.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';

import '../generated/l10n.dart';

class LoadAllChannelsScreen extends StatefulWidget {
  const LoadAllChannelsScreen({super.key});

  @override
  State<LoadAllChannelsScreen> createState() => _LoadAllChannelsScreenState();
}

class _LoadAllChannelsScreenState extends State<LoadAllChannelsScreen> {
  // TODO: Replace with API - final database = FirestoreService();
  List<Channel> channelsList = [];
  @override
  void initState() {
    loadChannelList();
    super.initState();
  }

  loadChannelList() async {
    // TODO: Load channels via API repository
    // channelsList = await _channelRepository.getChannels();
    debugPrint("loadChannelList needs API implementation");
    setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(S.of(context).channels)),
      body: SingleChildScrollView(child: channelListView()),
    );
  }

  channelListView() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: channelsList
          .map((channel) => InkWell(
                onTap: () {},
                child: Padding(
                  padding: const EdgeInsets.all(10.0),
                  child: Row(
                    children: [
                      ClipRRect(
                        borderRadius: BorderRadius.circular(200.0),
                        child: Container(
                          width: 60,
                          height: 60,
                          child: CachedNetworkImage(
                            fit: BoxFit.cover,
                            memCacheHeight: 200,
                            memCacheWidth: 200,
                            imageUrl: channel.profileurl != null
                                ? AWSPath.channelAvatarURL(channel.id)
                                : DumyData.exampleProfileUrl,
                          ),
                        ),
                      ),
                      SizedBox(width: 10.0),
                      Flexible(
                        child: Text(
                          channel.channelName,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      Spacer(),
                      channel.ownerID == null
                          ? TextButton(onPressed: () {}, child: Text(S.of(context).old))
                          : SizedBox.shrink(),
                    ],
                  ),
                ),
              ))
          .toList(),
    );
  }
}
