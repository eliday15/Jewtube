import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/viewmodels/subscriptionmodel.dart';
import 'package:jewtubefirestore/screens/subscription/local_widgets/subscription_item_view.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/utils/router/routing_names.dart';
import 'package:jewtubefirestore/widgets/memory_network_image_view.dart';
import 'package:provider/provider.dart';

class SubscriptionScreen extends StatefulWidget {
  SubscriptionScreen({Key? key}) : super(key: key);

  @override
  _SubscriptionScreenState createState() => _SubscriptionScreenState();
}

class _SubscriptionScreenState extends State<SubscriptionScreen> {
  late SubscriptionViewModel subscriptionViewModel;
  late BuildContext buildContext;

  final scrollController = ScrollController();

  @override
  void initState() {
    scrollController.addListener(() {
      if (scrollController.position.maxScrollExtent ==
          scrollController.offset) {
        if (subscriptionViewModel.state == ViewState.Idle) {
          // print('load requested');
          subscriptionViewModel.loadSubscribedChannelsList(buildContext);
        }
      }
    });
    super.initState();
    Future.delayed(Duration.zero, () {
      loadSubscribedChannelsList();
    });
  }

  loadSubscribedChannelsList() {
    debugPrint('isSignedIn: ' + AppData.isSignedIn.toString());
    if (AppData.isSignedIn) {
      debugPrint('start loading subscribed channels data');
      subscriptionViewModel.loadSubscribedChannelsList(context,
          clearCachedData: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    buildContext = context;
    // isUserSignedIn();
    return Consumer<SubscriptionViewModel>(
      builder: (_, model, __) {
        subscriptionViewModel = model;
        if (model.subscribedChannelsList.length == 0 &&
            model.state == ViewState.Busy) {
          // return Center(child: spinkitcircle);
          return SizedBox.shrink();
        }
        int subChannelListLength = model.subscribedChannelsList.length;
        if (subChannelListLength == 0) {
          return Center(
            child: Text('No Subscribed Channels'),
          );
        }
        return RefreshIndicator(
          onRefresh: () {
            return model.loadSubscribedChannelsList(context,
                clearCachedData: true);
          },
          child: SingleChildScrollView(
            controller: scrollController,
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  //horizontal channel list
                  SizedBox(
                    height: 60.0,
                    child: ListView.builder(
                      itemCount:
                          subChannelListLength < 7 ? subChannelListLength : 8,
                      shrinkWrap: true,
                      scrollDirection: Axis.horizontal,
                      itemBuilder: (context, index) {
                        if (index <= 6) {
                          Channel channel = model.subscribedChannelsList[index];

                          return CircularBorderContainer(
                            onTap: () =>
                                moveToChannelPage(context, channel: channel),
                            child: FadeInNetworkImageView(
                              url: AWSPath.channelAvatarURL(channel.id),
                            ),
                          );
                        } else {
                          return TextButton(
                            onPressed: () => Navigator.pushNamed(
                                context, ChannelListScreenRoute),
                            child: Text(
                              'ALL',
                              style: TextStyle(
                                fontWeight: FontWeight.bold,
                                color: MyColors.pinkBlueColor,
                              ),
                            ),
                          );
                        }
                      },
                    ),
                  ),
                  //channel video views
                  Column(
                    children: [
                      ListView.builder(
                        itemCount: model.subscribedChannelsList.length,
                        shrinkWrap: true,
                        physics: NeverScrollableScrollPhysics(),
                        itemBuilder: (context, index) {
                          Channel channel = model.subscribedChannelsList[index];
                          if (channel.recentVideosList.length > 0) {
                            return SubscriptionItemView(channel: channel);
                          }
                          return Container(width: 0.0, height: 0.0);
                        },
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }
}

class CircularBorderContainer extends StatelessWidget {
  final Widget child;
  final void Function()? onTap;
  const CircularBorderContainer({required this.child, this.onTap, Key? key})
      : super(key: key);

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        margin: EdgeInsets.only(right: 8.0),
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          border: Border.all(color: Colors.blueAccent, width: 3.0),
        ),
        child: Padding(
          padding: const EdgeInsets.all(2.0),
          child: child,
        ),
      ),
    );
  }
}
