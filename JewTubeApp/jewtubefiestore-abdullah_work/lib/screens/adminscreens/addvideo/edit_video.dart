import 'dart:io';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_video_info/flutter_video_info.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/viewmodels/file_picker_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:provider/provider.dart';

class EditVideoScreen extends StatefulWidget {
  EditVideoScreen(this.video);

  final Video video;

  @override
  _EditVideoScreenState createState() => _EditVideoScreenState();
}

class _EditVideoScreenState extends State<EditVideoScreen> {
  FocusNode _focusNode = new FocusNode();
  // bool isFileUploading = true;
  bool _titleEditEnable = true;
  TextEditingController _txtTitle = TextEditingController();
  bool init = false;
  PlatformFile? videofile, thumbFile;

  String? selectedCategory;
  String? selectedLanguage;
  //for video durattion
  final videoInfo = FlutterVideoInfo();

  void uploadVideo(BuildContext context) async {
    Video video = widget.video;

    if (_txtTitle.text.isEmpty && thumbFile == null) {
      if (_txtTitle.text.isEmpty) {
        Methods.showToast(message: "Please enter a title");
      } else if (thumbFile == null) {
        Methods.showToast(message: "Please select custom thumbnail for video");
      }
    } else {
      final videoVM = Provider.of<HomeViewModel>(context, listen: false);

      if (_txtTitle.text.isNotEmpty) {
        video.videoTitle = _txtTitle.text.trim();
      }

      // //video file Info
      // String? path = videofile!.path;
      // var videoFileInfo = await videoInfo.getVideoInfo(path!);
      // // calculate total file size (Video + Thumbnail)
      // videoVM.totalFileBytes = videoFileInfo!.filesize! + thumbFile!.size;
      // setState(() => isFileUploading = true);

      /////////////////////////////////////////

      // Channel channel = widget.channel;
      // Video video = widget.video;
      // Video(
      //     channelID: channel.id,
      //     channelName: channel.channelName,
      //     channelImage: channel.profileurl,
      //     videoTitle: _txtTitle.text.trim(),
      //     language: selectedLanguage!,
      //     videoduration: videoFileInfo.duration,
      //     category: selectedCategory!,
      //     views: 0);
      /////////////////////////////////////////
      // try {
      print(thumbFile?.path ?? 'no thumb file');
      await videoVM.editVideo(context, video, thumbFile);
      Provider.of<FilePickerViewModel>(context, listen: false)
          .clearFilePickItemsWhenEditingVideo();
      // } catch (e) {
      //   print('uploading failed');
      //   debugPrint(e.toString());
      //   Methods.showSnackbar(
      //       scafoldKey: AppData.scaffoldKey, message: 'Uploading failed');
      // }
      // setState(() => isFileUploading = false);
      Navigator.pop(context);
      Navigator.pop(context);
    }
  }

  @override
  Widget build(BuildContext context) {
    final filePickerViewModel =
        Provider.of<FilePickerViewModel>(context, listen: false);

    return WillPopScope(
      onWillPop: () async {
        filePickerViewModel.clearFilePickItemsWhenEditingVideo();
        return true;
      },
      child: SafeArea(
          child: Scaffold(
              appBar: AppBar(
                leading: IconButton(
                  icon: Icon(Icons.adaptive.arrow_back,
                      // color: Theme.of(context).buttonColor,
                      color: Theme.of(context).colorScheme.secondary),
                  onPressed: () {
                    filePickerViewModel.clearFilePickItemsWhenEditingVideo();

                    Navigator.pop(context);
                  },
                ),
                // title: Text("ADD VIDEO", style: TextStyle(color: Colors.black)),
                backgroundColor: Theme.of(context).scaffoldBackgroundColor,
                elevation: 0.0,
              ),
              resizeToAvoidBottomInset: false,
              body: Consumer<HomeViewModel>(builder: (_, model, __) {
                return
                    //model.isUploading
                    //?   UploadInProgressView(homeViewModel: model)
                    //:
                    uploadVideoView();
              }))),
    );
  }

  uploadVideoView() {
    final homeProvider = Provider.of<HomeViewModel>(context, listen: false);

    return SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.all(10.0),
        child: Column(
          children: <Widget>[
            Container(
              margin: EdgeInsets.only(
                left: 8,
                right: 8,
              ),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(8.0),
                border: Border(
                  bottom: BorderSide(color: Colors.grey[300]!),
                  top: BorderSide(color: Colors.grey[300]!),
                  left: BorderSide(color: Colors.grey[300]!),
                  right: BorderSide(color: Colors.grey[300]!),
                ),
              ),
              child: TextField(
                focusNode: _focusNode,
                enabled: _titleEditEnable,
                controller: _txtTitle,
                cursorColor: Colors.red,
                decoration: InputDecoration(
                  hintText: 'Title',
                  // labelStyle: TextStyle(color: _focusNode.hasFocus ? Colors.red : Theme.of(context).hintColor),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(15.0),
                    borderSide: BorderSide.none,
                  ),
                ),
              ),
            ),
            SizedBox(height: 30),
            Consumer<FilePickerViewModel>(
              builder: (context, filepickerservice, child) {
                return Container(
                  margin: EdgeInsets.only(left: 8, right: 8),
                  decoration: BoxDecoration(
                      border: Border.all(
                    color: Colors.red,
                    width: 1,
                  )),
                  child: Material(
                    color: Colors.transparent,
                    child: filepickerservice.customthumbnailFile == null ||
                            widget.video.thumbNail == null
                        ? InkWell(
                            onTap: () async {
                              bool result = await filepickerservice.pickFile(
                                  fileType: FileType.image);
                              if (result)
                                thumbFile =
                                    filepickerservice.customthumbnailFile;
                            },
                            child: Container(
                              height: 200,
                              alignment: Alignment.center,
                              child: Column(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: <Widget>[
                                  Icon(
                                    Icons.add_circle,
                                    color: Colors.red,
                                    size: 48,
                                  ),
                                  SizedBox(height: 8),
                                  Text(
                                    "Add Custom\nThumbnail",
                                    textAlign: TextAlign.center,
                                  )
                                ],
                              ),
                            ),
                          )
                        : widget.video.thumbNail != null &&
                                widget.video.thumbNail != '' &&
                                filepickerservice.customthumbnailFile == null
                            ? Stack(
                                children: [
                                  CachedNetworkImage(
                                    fit: BoxFit.cover,
                                    width:
                                        MediaQuery.of(context).size.width - 48,
                                    height: 200,
                                    imageUrl: AWSPath.thumbnailFromVideoData(
                                        widget.video),
                                    placeholder: (context, url) => Container(
                                      // height: 200.0,
                                      color: MyColors.lightGreyColor,
                                      child: Center(
                                        child: Column(
                                          mainAxisAlignment:
                                              MainAxisAlignment.center,
                                          children: [
                                            Icon(Icons.image),
                                            SizedBox(height: 6.0),
                                            Text(
                                              'Loading...',
                                              style: TextStyle(
                                                  fontSize: 12.0,
                                                  color: MyColors.greyColor),
                                            ),
                                          ],
                                        ),
                                      ),
                                    ),
                                    errorWidget: (context, url, error) =>
                                        Icon(Icons.error),
                                  ),
                                  Positioned(
                                    child: InkWell(
                                      highlightColor: Colors.transparent,
                                      onTap: () async {
                                        bool result = await filepickerservice
                                            .pickFile(fileType: FileType.image);
                                        if (result)
                                          thumbFile = filepickerservice
                                              .customthumbnailFile;
                                      },
                                      child: Container(
                                        padding: const EdgeInsets.all(4),
                                        alignment: Alignment.center,
                                        decoration: BoxDecoration(
                                            shape: BoxShape.circle,
                                            color: Colors.white),
                                        child: Icon(
                                          Icons.edit,
                                          color: Colors.blue,
                                          size: 20,
                                        ),
                                      ),
                                    ),
                                    right: 6,
                                    top: 6,
                                  ),
                                ],
                              )
                            : kIsWeb
                                ? Stack(
                                    children: [
                                      Image.memory(filepickerservice
                                          .customthumbnailFile!.bytes!),
                                      Positioned(
                                        child: InkWell(
                                          highlightColor: Colors.transparent,
                                          onTap: () async {
                                            bool result =
                                                await filepickerservice
                                                    .pickFile(
                                                        fileType:
                                                            FileType.image);
                                            if (result)
                                              thumbFile = filepickerservice
                                                  .customthumbnailFile;
                                          },
                                          child: Container(
                                            padding: const EdgeInsets.all(4),
                                            alignment: Alignment.center,
                                            decoration: BoxDecoration(
                                                shape: BoxShape.circle,
                                                color: Colors.white),
                                            child: Icon(
                                              Icons.edit,
                                              color: Colors.blue,
                                              size: 20,
                                            ),
                                          ),
                                        ),
                                        right: 6,
                                        top: 6,
                                      ),
                                    ],
                                  )
                                : Stack(
                                    children: [
                                      Image.file(
                                        File(filepickerservice
                                            .customthumbnailFile!.path!),
                                        height: 200,
                                        fit: BoxFit.fitWidth,
                                      ),
                                      Positioned(
                                        child: InkWell(
                                          highlightColor: Colors.transparent,
                                          onTap: () async {
                                            bool result =
                                                await filepickerservice
                                                    .pickFile(
                                                        fileType:
                                                            FileType.image);
                                            if (result)
                                              thumbFile = filepickerservice
                                                  .customthumbnailFile;
                                          },
                                          child: Container(
                                            padding: const EdgeInsets.all(4),
                                            alignment: Alignment.center,
                                            decoration: BoxDecoration(
                                                shape: BoxShape.circle,
                                                color: Colors.white),
                                            child: Icon(
                                              Icons.edit,
                                              color: Colors.blue,
                                              size: 20,
                                            ),
                                          ),
                                        ),
                                        right: 6,
                                        top: 6,
                                      ),
                                    ],
                                  ),
                  ),
                );
              },
            ),
            SizedBox(
              height: 30,
            ),
            Consumer<HomeViewModel>(builder: (_, model, __) {
              return Container(
                child: ElevatedButton(
                  style: ElevatedButton.styleFrom(
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(4)),
                      backgroundColor: Colors.red,
                      padding:
                          EdgeInsets.symmetric(horizontal: 30, vertical: 15),
                      textStyle: TextStyle(color: Colors.white)),
                  // color: Colors.red,
                  // shape:
                  child: Text(
                    model.isUploading ? 'Uploading..' : "SUBMIT",
                    style: TextStyle(color: Colors.white),
                  ),
                  onPressed: () {
                    uploadVideo(context);
                  },
                ),
              );
            })
          ],
        ),
      ),
    );
  }
}

class UploadInProgressView extends StatelessWidget {
  final HomeViewModel homeViewModel;
  const UploadInProgressView({required this.homeViewModel, Key? key})
      : super(key: key);

  @override
  Widget build(BuildContext context) {
    final screenSize = MediaQuery.of(context).size;
    return Center(
      child: Column(
        children: <Widget>[
          SizedBox(height: 20),
          Text(
            "Uploading",
            textAlign: TextAlign.center,
            style: TextStyle(fontWeight: FontWeight.w600, fontSize: 22.0),
          ),
          SizedBox(height: screenSize.height / 20),
          // Text(
          //   "2 files, total ${formatBytes(homeViewModel.totalFileBytes, 1)}",
          //   textAlign: TextAlign.center,
          //   style: TextStyle(fontSize: 16.0),
          // ),
          // SizedBox(height: screenSize.height / 18),

          // CircularProgressIndicator(value: model.getProgress()),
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
                    child: Text(homeViewModel.getInprogressPercentage())),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
