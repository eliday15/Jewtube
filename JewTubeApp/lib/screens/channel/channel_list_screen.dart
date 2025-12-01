import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/viewmodels/channel/channel_viewmodel.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/widgets/memory_network_image_view.dart';
import 'package:provider/provider.dart';

import '../../generated/l10n.dart';

class ChannelListScreen extends StatefulWidget {
  @override
  State<ChannelListScreen> createState() => _ChannelListScreenState();
}

class _ChannelListScreenState extends State<ChannelListScreen> {
  TextEditingController searchTextController = TextEditingController();
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: Theme.of(context).scaffoldBackgroundColor,
        leading: IconButton(
          icon: Icon(
            Icons.adaptive.arrow_back,
            color: Theme.of(context).colorScheme.secondary,
            // color: Theme.of(context).buttonColor,
          ),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          'All Channels',
          style: TextStyle(color: Theme.of(context).colorScheme.secondary),
        ),
        centerTitle: true,
        elevation: kAppBarElevation,
      ),
      body: SingleChildScrollView(
        child: Column(
          children: [
            Container(
              margin: EdgeInsets.only(left: 24, right: 24, bottom: 8, top: 16),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(15.0),
                border: Border(
                  bottom: BorderSide(color: Colors.grey[300]!),
                  top: BorderSide(color: Colors.grey[300]!),
                  left: BorderSide(color: Colors.grey[300]!),
                  right: BorderSide(color: Colors.grey[300]!),
                ),
              ),
              child: TextFormField(
                controller: searchTextController,
                onChanged: (value) {
                  setState(() {});
                },
                cursorColor: Colors.orange[200],
                decoration: InputDecoration(
                  contentPadding: EdgeInsets.all(18.0),
                  hintText: 'Search Channel',
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(15.0),
                    borderSide: BorderSide.none,
                  ),
                ),
              ),
            ),
            Container(
              child: Consumer<CreateChannelViewModel>(
                  builder: (context, channelservice, child) {
                    List<Channel>? channelsList = channelservice.channelsList;
                    if (channelsList == null) {
                      channelservice.loadChannelList();
                      return Center(child: spinkitcircle);
                    }
                    if (channelsList.length == 0) {
                      return Center(child: Text(S.of(context).no_channel_added));
                    }
                    return Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        ...channelsList
                            .where((e) =>
                            e.channelName.toLowerCase().contains(
                                searchTextController.text.toLowerCase()))
                            .map((channel) => Padding(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 24, vertical: 10),
                          child: InkWell(
                            onTap: () => moveToChannelPage(context, channel: channel),
                            child: Padding(
                              padding: const EdgeInsets.only(bottom: 10.0),
                              child: Row(
                                children: [
                                  FadeInNetworkImageView(
                                    url: AWSPath.channelAvatarURL(
                                      channel.id,
                                      avatarUrl: channel.profileurl,
                                    ),
                                    radius: 50.0,
                                  ),
                                  SizedBox(width: 15.0),
                                  Expanded(
                                    child: Text(
                                      channel.channelName,
                                      style: TextStyle(
                                          fontWeight: FontWeight.bold),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ))
                            .toList(),
                      ],
                    );
                  }),
            )
          ],
        ),
      ),
    );
  }
}

class ChannelsListTile extends StatelessWidget {
  final Channel channel;
  const ChannelsListTile({required this.channel, Key? key}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Container(
      // width: MediaQuery.of(context).size.width * 0.85,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 10.0, vertical: 10.0),
        child: Row(
          children: [
            FadeInNetworkImageView(
              url: AWSPath.channelAvatarURL(
                channel.id,
                avatarUrl: channel.profileurl,
              ),
              radius: 50.0,
            ),
            SizedBox(width: 15.0),
            Expanded(
              child: Text(
                channel.channelName,
                style: TextStyle(fontWeight: FontWeight.bold),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
