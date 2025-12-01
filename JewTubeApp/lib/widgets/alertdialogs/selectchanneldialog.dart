import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/viewmodels/channel/channel_viewmodel.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:provider/provider.dart';

import '../../generated/l10n.dart';

class SelectChannelDialogBox extends StatefulWidget {
  final Function(Channel) onChannelSelection;
  const SelectChannelDialogBox({required this.onChannelSelection, Key? key})
      : super(key: key);

  @override
  _SelectChannelDialogBoxState createState() => _SelectChannelDialogBoxState();
}

class _SelectChannelDialogBoxState extends State<SelectChannelDialogBox> {
  final channelNameController = TextEditingController();
  final searchTextController = TextEditingController();

  @override
  Widget build(BuildContext context) {
    return Dialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: contentBox(context),
    );
  }

  contentBox(context) {
    return SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.all(10.0),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            SizedBox(height: 10.0),
            Text(
              'SELECT CHANNEL',
              style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
            ),
            SizedBox(height: 10.0),
            Consumer<CreateChannelViewModel>(
              builder: (context, channelservice, child) {
                List<Channel>? channelsList = channelservice.channelsList;
                if (channelsList == null) {
                  channelservice.loadChannelList();
                  return Center(child: spinkitcircle);
                }
                if (channelsList.length == 0) {
                  return Center(child: Text(S.of(context).no_channel_added));
                }
                return Center(
                  child: StatefulBuilder(
                      // You need this, notice the parameters below:
                      builder: (BuildContext context, StateSetter setState) {
                    return Column(
                      children: [
                        Material(
                          borderRadius: BorderRadius.circular(15.0),
                          child: TextFormField(
                            controller: searchTextController,
                            onChanged: (value) {
                              print('object');
                              setState(() {});
                            },
                            cursorColor: Colors.orange[200],
                            decoration: InputDecoration(
                              contentPadding: EdgeInsets.all(18.0),
                              suffix: Icon(Icons.search,
                                  color: Colors.orange[200], size: 20),
                              hintText: 'Search Channel',
                              border: OutlineInputBorder(
                                  borderRadius: BorderRadius.circular(15.0),
                                  borderSide: BorderSide.none),
                            ),
                          ),
                        ),
                        SizedBox(height: 10.0),
                        (searchTextController.text.isNotEmpty)
                            ? channelSearchListView(channelsList)
                            : channelListView(channelsList)
                      ],
                    );
                  }),
                );
              },
            ),
          ],
        ),
      ),
    );
  }

  channelSearchListView(List<Channel> channelsList) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: channelsList
          .where((e) => e.channelName
              .toLowerCase()
              .contains(searchTextController.text.toLowerCase()))
          .toList()
          .map((channel) => InkWell(
                onTap: () => widget.onChannelSelection(channel),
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
                            imageUrl: AWSPath.channelAvatarURL(
                              channel.id,
                              avatarUrl: channel.profileurl,
                            ),
                          ),
                        ),
                      ),
                      SizedBox(width: 10.0),
                      Flexible(
                        child: Text(channel.channelName,
                            overflow: TextOverflow.ellipsis),
                      ),
                    ],
                  ),
                ),
              ))
          .toList(),
    );
  }

  channelListView(List<Channel> channelsList) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: channelsList
          .map((channel) => InkWell(
                onTap: () => widget.onChannelSelection(channel),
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
                            imageUrl: AWSPath.channelAvatarURL(
                              channel.id,
                              avatarUrl: channel.profileurl,
                            ),
                          ),
                        ),
                      ),
                      SizedBox(width: 10.0),
                      Flexible(
                        child: Text(channel.channelName,
                            overflow: TextOverflow.ellipsis),
                      ),
                    ],
                  ),
                ),
              ))
          .toList(),
    );
  }
}
