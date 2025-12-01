import 'dart:io';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_video_info/flutter_video_info.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/viewmodels/channel/channel_owner_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/file_picker_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/theme_provider_view_model.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:provider/provider.dart';

class UploadVideoView extends StatefulWidget {
  const UploadVideoView(this.channel, {this.video});
  final Channel channel;
  final Video? video;

  @override
  State<UploadVideoView> createState() => _UploadVideoViewState();
}

class _UploadVideoViewState extends State<UploadVideoView> {
  late Video? video = widget.video;

  // need to clear thumbnail at Navigator.pop
  late FilePickerViewModel filePickerVM;

  @override
  Widget build(BuildContext context) {
    final channelVideoModel =
        Provider.of<ChannelOwnerViewModel>(context, listen: false);

    // if video is not null that means it's edit mode

    if (video != null) {
      Future.delayed(Duration.zero, () {
        channelVideoModel.editVideoMode(video!);
      });
    }

    final themeProvider =
        Provider.of<ThemeProviderViewModel>(context, listen: false);

    return Scaffold(
      appBar: AppBar(
        leading: IconButton(
          icon: Icon(Icons.adaptive.arrow_back,
              // color: Theme.of(context).buttonColor,
              color: Theme.of(context).colorScheme.secondary),
          onPressed: () {
            filePickerVM.clearFilePickItem();
            Navigator.pop(context);
          },
        ),
        title: Text(
          "Add Details",
          textAlign: TextAlign.center,
          style: TextStyle(
            fontWeight: FontWeight.w500,
            fontSize: 22,
            color: themeProvider.isDarkMode ? Colors.white : Colors.black,
          ),
        ),
        backgroundColor: Theme.of(context).scaffoldBackgroundColor,
        elevation: 0.0,
      ),
      // resizeToAvoidBottomInset: false,
      body: Consumer<HomeViewModel>(
        builder: (_, model, __) {
          return model.isUploading
              ? UploadInProgressView(
                  homeViewModel: model,
                  isVideoUpdateOperation: video != null,
                )
              : uploadVideoView();
        },
      ),
    );
  }

  videoThumbnailPositionedWidget(FilePickerViewModel filePickerService) {
    return Positioned(
      left: 0,
      right: 0,
      top: 0,
      bottom: 0,
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Image.asset('assets/empty_image.png'),
          const SizedBox(height: 27),
          Text(
            filePickerService.customthumbnailFile == null
                ? "Click to add thumbnail"
                : "Change thumbnail",
            textAlign: TextAlign.center,
            style: TextStyle(
              fontWeight: FontWeight.w400,
              fontFamily: 'Poppins',
              fontSize: 18,
              color: Colors.white,
            ),
          ),
        ],
      ),
    );
  }

  uploadVideoView() {
    final channelOwnerProvider =
        Provider.of<ChannelOwnerViewModel>(context, listen: false);
    final themeProvider =
        Provider.of<ThemeProviderViewModel>(context, listen: false);

    return SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.only(left: 24.0, right: 24.0, bottom: 16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Consumer<FilePickerViewModel>(
                builder: (context, filepickerservice, child) {
              filePickerVM = filepickerservice;
              return GestureDetector(
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(8.0),
                  child: Container(
                    height: 246,
                    width: 380,
                    child: Stack(
                      children: [
                        filepickerservice.customthumbnailFile == null
                            ? video != null
                                ? Image.network(
                                    AWSPath.thumbnailFromVideoData(video!),
                                    height: 246,
                                    width: 380,
                                    fit: BoxFit.cover,
                                  )
                                : Container(
                                    height: 246,
                                    width: 380,
                                    decoration: BoxDecoration(
                                      borderRadius: BorderRadius.circular(12),
                                      color: Colors.black,
                                      image: DecorationImage(
                                        image:
                                            AssetImage('assets/thumbnail.png'),
                                        opacity: 0.5,
                                        fit: BoxFit.cover,
                                      ),
                                    ),
                                  )
                            : kIsWeb
                                ? Image.memory(
                                    filepickerservice
                                        .customthumbnailFile!.bytes!,
                                    height: 246,
                                    width: 380,
                                  )
                                : Image.file(
                                    File(filepickerservice
                                        .customthumbnailFile!.path!),
                                    height: 246,
                                    width: 380,
                                    fit: BoxFit.cover,
                                  ),
                        videoThumbnailPositionedWidget(filepickerservice),
                      ],
                    ),
                  ),
                ),
                onTap: () async {
                  bool result = await filepickerservice.pickFile(
                      fileType: FileType.image);
                  if (result)
                    channelOwnerProvider.thumbFile =
                        filepickerservice.customthumbnailFile;
                },
              );
            }),
            const SizedBox(height: 24.0),
            Text(
              "Add a title",
              textAlign: TextAlign.center,
              style: TextStyle(
                fontWeight: FontWeight.w400,
                fontSize: 18,
                color: themeProvider.isDarkMode ? Colors.white : Colors.black,
              ),
            ),
            const SizedBox(height: 16.0),
            Material(
              borderRadius: BorderRadius.circular(15.0),
              child: TextFormField(
                controller: channelOwnerProvider.titleTextField,
                onChanged: (value) {},
                cursorColor: Colors.black,
                decoration: InputDecoration(
                  contentPadding: EdgeInsets.all(18.0),
                  hintText: 'Your title here...',
                  border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(15.0),
                      borderSide: BorderSide.none),
                ),
              ),
            ),
            const SizedBox(height: 24.0),
            Text(
              "Select Language",
              textAlign: TextAlign.center,
              style: TextStyle(
                fontWeight: FontWeight.w400,
                fontSize: 18,
                color: themeProvider.isDarkMode ? Colors.white : Colors.black,
              ),
            ),
            const SizedBox(height: 16.0),
            languagesFilterListView(),
            const SizedBox(height: 24.0),
            Text(
              "Select Category",
              textAlign: TextAlign.center,
              style: TextStyle(
                fontWeight: FontWeight.w400,
                fontSize: 18,
                color: themeProvider.isDarkMode ? Colors.white : Colors.black,
              ),
            ),
            const SizedBox(height: 16.0),
            categoriesFilterListView(),
            const SizedBox(height: 24.0),
            Container(
              width: double.infinity,
              child: ElevatedButton(
                style: ElevatedButton.styleFrom(
                    shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(8)),
                    backgroundColor: Color(0xffD74735),
                    padding: EdgeInsets.symmetric(horizontal: 30, vertical: 12),
                    textStyle: TextStyle(color: Colors.white)),
                // color: Colors.red,
                // shape:
                child: Text(
                  video == null ? 'Upload' : 'Update', // "Preview",
                  style: TextStyle(
                    fontWeight: FontWeight.w400,
                    fontSize: 18,
                    color: Colors.white,
                  ),
                ),
                onPressed: () {
                  uploadOrUpdateVideo(context, channelOwnerProvider, video);
                },
              ),
            )
          ],
        ),
      ),
    );
  }

  languagesFilterListView() {
    var themeProvider = Provider.of<ThemeProviderViewModel>(context);
    return Consumer<ChannelOwnerViewModel>(
        builder: (context, channelOwnerProvider, child) {
      return Container(
        height: 30,
        margin: const EdgeInsets.only(left: 8, right: 8),
        child: ListView.builder(
          itemCount: AppData.listOfLanguages.length,
          scrollDirection: Axis.horizontal,
          shrinkWrap: true,
          itemBuilder: (_, index) {
            return Padding(
              padding: const EdgeInsets.only(right: 8),
              child: GestureDetector(
                onTap: () {
                  channelOwnerProvider.setNewVideoLanguage(index);
                },
                child: Container(
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(10),
                    color: themeProvider.isDarkMode
                        ? index == channelOwnerProvider.language
                            ? Theme.of(context).colorScheme.secondary
                            // Theme.of(context).buttonColor
                            : Theme.of(context).colorScheme.background
                        : index == channelOwnerProvider.language
                            ? Colors.black.withOpacity(0.6)
                            : MyColors.lightGreyColor,
                  ),
                  child: Center(
                    child: Padding(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 8.0, vertical: 4.0),
                      child: Text(
                        AppData.listOfLanguages[index],
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w500,
                          color: themeProvider.isDarkMode
                              ? index == channelOwnerProvider.language
                                  ? Colors.black
                                  : Colors.white
                              : index == channelOwnerProvider.language
                                  ? Colors.white
                                  : Colors.black,
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            );
          },
        ),
      );
    });
  }

  categoriesFilterListView() {
    var themeProvider = Provider.of<ThemeProviderViewModel>(context);
    return Consumer<ChannelOwnerViewModel>(
        builder: (context, channelOwnerProvider, child) {
      return Container(
        margin: const EdgeInsets.only(left: 8, right: 8),
        child: Wrap(
          children: AppData.categoriesList.map((category) {
            String categoryName = category.categoryName;
            return Padding(
              padding: const EdgeInsets.only(right: 8, bottom: 8),
              child: GestureDetector(
                child: Container(
                  padding: EdgeInsets.only(bottom: 4, top: 4),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(10),
                    //  color: Theme.of(context).backgroundColor
                    color: themeProvider.isDarkMode
                        ? categoryName == channelOwnerProvider.category
                            ? Theme.of(context).colorScheme.secondary
                            // Theme.of(context).buttonColor
                            : Theme.of(context).colorScheme.background
                        : categoryName == channelOwnerProvider.category
                            ? Colors.black.withOpacity(0.6)
                            : MyColors.lightGreyColor,
                  ),
                  child: Padding(
                    padding: const EdgeInsets.symmetric(
                        horizontal: 8.0, vertical: 4.0),
                    child: Text(
                      categoryName,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w500,
                        color: themeProvider.isDarkMode
                            ? categoryName == channelOwnerProvider.category
                                ? Colors.black
                                : Colors.white
                            : categoryName == channelOwnerProvider.category
                                ? Colors.white
                                : Colors.black,
                      ),
                    ),
                  ),
                ),
                onTap: () =>
                    channelOwnerProvider.setNewVideoCategory(categoryName),
              ),
            );
          }).toList(),
        ),
      );
    });
  }

  /// If editVideo is not null that means it's Edit Video Operation
  void uploadOrUpdateVideo(
      context, ChannelOwnerViewModel channelOwnerVM, Video? editVideo) async {
    if (channelOwnerVM.userVideoFile == null && editVideo == null) {
      Methods.showToast(message: "No Video Selected");
    } else if (channelOwnerVM.titleTextField.text.isEmpty) {
      Methods.showToast(message: "Please enter a title");
    } else if (channelOwnerVM.category == '') {
      Methods.showToast(message: "Please select category");
    } else if (channelOwnerVM.thumbFile == null && editVideo == null) {
      Methods.showToast(message: "Please select custom thumbnail for video");
    } else if (channelOwnerVM.language == -1) {
      Methods.showToast(message: "Please select language for this video");
    } else {
      // Open loading dialog
      Methods.showLoadingDialog(context: context);

      final videoVM = Provider.of<HomeViewModel>(context, listen: false);

      Channel channel = widget.channel;

      if (editVideo == null) {
        VideoData? videoFileInfo;
        String? path;
        //video file Info
        path = channelOwnerVM.userVideoFile!.path;
        videoFileInfo = await channelOwnerVM.videoInfo.getVideoInfo(path);

        // calculate total file size (Video + Thumbnail)
        videoVM.totalFileBytes =
            videoFileInfo!.filesize! + channelOwnerVM.thumbFile!.size;

        Video video = Video(
          channelID: channel.id,
          channelName: channel.channelName,
          channelImage: channel.profileurl,
          videoTitle: channelOwnerVM.titleTextField.text.trim(),
          language: AppData.listOfLanguages[channelOwnerVM.language],
          videoduration: videoFileInfo.duration,
          category: channelOwnerVM.category,
          views: 0,
        );

        Navigator.pop(context);

        await videoVM.uploadVideo(
            context, path, video, channel, channelOwnerVM.thumbFile!);

        channelOwnerVM.incrmentChannelVideoCounterLocally();
      } else {
        // During update totalFileBytes will be 0 or thumbnail because user can only change thumbnail or video which is optional
        videoVM.totalFileBytes = 1;
        if (filePickerVM.customthumbnailFile != null) {
          videoVM.totalFileBytes = filePickerVM.customthumbnailFile!.size;
        }

        final updatedVideo = editVideo.copyWith(
          channelID: channel.id,
          channelName: channel.channelName,
          channelImage: channel.profileurl,
          videoTitle: channelOwnerVM.titleTextField.text.trim(),
          language: AppData.listOfLanguages[channelOwnerVM.language],
          category: channelOwnerVM.category,
        );

        await videoVM.editVideo(
            context, updatedVideo, filePickerVM.customthumbnailFile);
      }

      channelOwnerVM.clearFields();
      filePickerVM.clearFilePickItem();
      Navigator.pop(context);
    }
  }
}

class UploadInProgressView extends StatelessWidget {
  final HomeViewModel homeViewModel;
  final bool isVideoUpdateOperation;
  const UploadInProgressView({
    required this.homeViewModel,
    this.isVideoUpdateOperation = false,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    final screenSize = MediaQuery.of(context).size;
    return Center(
      child: Column(
        children: <Widget>[
          SizedBox(height: 20),
          Text(
            isVideoUpdateOperation ? "Updating" : "Uploading",
            textAlign: TextAlign.center,
            style: TextStyle(fontWeight: FontWeight.w600, fontSize: 22.0),
          ),
          SizedBox(height: screenSize.height / 20),
          Text(
            "1 file, total ${formatBytes(homeViewModel.totalFileBytes, 1)}",
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 16.0),
          ),
          SizedBox(height: screenSize.height / 18),
          Stack(
            children: [
              SizedBox(
                width: screenSize.width - 180,
                height: screenSize.width - 180,
                child: CircularProgressIndicator(
                  backgroundColor: MyColors.lightGreyColor,
                  color: MyColors.primaryColor,
                  value: homeViewModel.getInprogressValue(),
                ),
              ),
              Positioned(
                left: 0.0,
                right: 0.0,
                top: 0.0,
                bottom: 0.0,
                child: Center(
                  child: Text(homeViewModel.getInprogressPercentage()),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
