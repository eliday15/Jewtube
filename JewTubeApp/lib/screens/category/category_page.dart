import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/model/videocategory.dart';
import 'package:jewtubefirestore/core/viewmodels/categoryviewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/customalertdialog.dart';
import 'package:jewtubefirestore/widgets/videoItemWidget.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:provider/provider.dart';

import '../../core/model/channel.dart';
import '../../generated/l10n.dart';

class CategoryPage extends StatefulWidget {
  @override
  State<StatefulWidget> createState() {
    return CategoryPageState();
  }
}

class CategoryPageState extends State<CategoryPage> {
  late CategoryViewModel categoryViewModel;
  final scrollController = ScrollController();

  @override
  void initState() {
    scrollController.addListener(() {
      if (scrollController.position.atEdge) {
        print('end reach');

        if (categoryViewModel.state == ViewState.Idle) {
          print('load requested');
          categoryViewModel.filterVideoByCategory(
              category: categoryViewModel.selectedCategory!);
        }
      }
    });
    super.initState();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Consumer<CategoryViewModel>(
        builder: (context, model, child) {
          categoryViewModel = model;
          // By default, show a loading spinner.
          return Column(
            children: [
              CategoryOptionsGridView(
                selectedCategoryTitle: model.selectedCategory ?? '',
                onTap: (categoryname) => model.filterVideoByCategory(
                    clearCachedData: true, category: categoryname),
              ),
              SizedBox(height: 15.0),
              categorPageContentScreen(model),
              model.state == ViewState.Busy
                  ? Center(child: CircularProgressIndicator())
                  : Container(width: 0.0, height: 20.0),
              // SizedBox(height: 30),
            ],
          );
        },
      ),
    );
  }

  categorPageContentScreen(CategoryViewModel model) {
    if (model.categoryVideosList == null) {
      model.filterVideoByCategory(clearCachedData: true);
      return Padding(
        padding: const EdgeInsets.only(top: 30.0),
        child: Center(child: CircularProgressIndicator()),
      );
    } else if (model.categoryVideosList!.length == 0) {
      return Center(child: Text(S.of(context).no_video_found));
    }
    return Expanded(
      child: ListView.builder(
        shrinkWrap: true,
        itemCount: model.categoryVideosList!.length,
        controller: scrollController,
        itemBuilder: (context, index) {
          final video = model.categoryVideosList![index];
          // TODO: Replace with API - final database = FirestoreService();

          return Padding(
            padding: const EdgeInsets.only(bottom: 10.0),
            child: VideoItemView(
              video: video,
              onPlay: () {
                // TODO: Load channel data if needed via API
                // For now, pass null for channel - playVideo will handle it
                Provider.of<VideoPlayViewModel>(context, listen: false)
                    .playVideoFromAnyScreen(context, video: video, channel: null);
              },
              onChannelAvatarClick: (video) =>
                  moveToChannelPage(context, video: video),
              onDeletePressed: (video) =>
                  deleteAlertDialog(context, video, model),
            ),
          );
        },
      ),
    );
  }

  deleteAlertDialog(context, Video video, CategoryViewModel model) {
    Methods.showAlertDialog(
      context: context,
      dialog: CustomAlertDialog(
        content: 'Are you sure you want to delete this video',
        onConfirmClick: () {
          Navigator.pop(context);
          //delete
          model.deleteVideo(context, video: video);
        },
      ),
    );
  }
}

class CategoryOptionsGridView extends StatelessWidget {
  final String selectedCategoryTitle;
  final Function(String) onTap;
  const CategoryOptionsGridView({
    required this.selectedCategoryTitle,
    required this.onTap,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return GridView.count(
      crossAxisCount: 2,
      shrinkWrap: true,
      childAspectRatio: 2.5,
      physics: NeverScrollableScrollPhysics(),
      children: List.generate(4, (index) {
        VideoCategory videoCategory = AppData.videosCategoriesList[index];
        return GestureDetector(
          onTap: () => onTap(videoCategory.title),
          child: Container(
            // alignment: Alignment.center,
            decoration: BoxDecoration(
              color: Theme.of(context).scaffoldBackgroundColor,
              // borderRadius: BorderRadius.circular(4),
              border: Border.all(
                color: videoCategory.title == selectedCategoryTitle
                    ? Theme.of(context).colorScheme.secondary
                    // Theme.of(context).buttonColor
                    : Colors.transparent,
                width: 2,
              ),
              boxShadow: [
                BoxShadow(
                    blurRadius: 0.1,
                    color: Theme.of(context).colorScheme.secondary
                    // Theme.of(context).buttonColor,
                    )
              ],
            ),
            constraints: BoxConstraints(minHeight: 60),
            child: Padding(
              padding: const EdgeInsets.all(8.0),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(
                    videoCategory.iconData,
                    color: videoCategory.title == selectedCategoryTitle
                        ? AppData.selectedColor
                        : Theme.of(context).hintColor,
                    // AppData.unselectedColor,
                  ),
                  SizedBox(width: 5.0),
                  Flexible(
                    child: Text(
                      videoCategory.title,
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        color: videoCategory.title == selectedCategoryTitle
                            ? AppData.selectedColor
                            : Theme.of(context).hintColor,

                        // AppData.unselectedColor,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                  )
                ],
              ),
            ),
          ),
        );
      }),
    );
  }
}
