import 'dart:io';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_video_info/flutter_video_info.dart';
import 'package:fluttericon/font_awesome5_icons.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/viewmodels/file_picker_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:provider/provider.dart';

import '../../../generated/l10n.dart';

class AddVideoScreen extends StatefulWidget {
  AddVideoScreen(this.channel);

  final Channel channel;

  @override
  _AddVideoScreenState createState() => _AddVideoScreenState();
}

class _AddVideoScreenState extends State<AddVideoScreen> {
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
    if (videofile == null) {
      Methods.showToast(message: "No Video Selected");
    } else if (_txtTitle.text.isEmpty) {
      Methods.showToast(message: "Please enter a title");
    } else if (selectedCategory == null) {
      Methods.showToast(message: "Please select category");
    } else if (thumbFile == null) {
      Methods.showToast(message: "Please select custom thumbnail for video");
    } else if (selectedLanguage == null) {
      Methods.showToast(message: "Please select language for this video");
    } else {
      final videoVM = Provider.of<HomeViewModel>(context, listen: false);

      //video file Info
      String? path = videofile!.path;
      var videoFileInfo = await videoInfo.getVideoInfo(path!);

      // calculate total file size (Video + Thumbnail)
      videoVM.totalFileBytes = videoFileInfo!.filesize! + thumbFile!.size;

      // setState(() => isFileUploading = true);

      Channel channel = widget.channel;
      Video video = Video(
        channelID: channel.id,
        channelName: channel.channelName,
        channelImage: channel.profileurl,
        videoTitle: _txtTitle.text.trim(),
        language: selectedLanguage!,
        videoduration: videoFileInfo.duration,
        category: selectedCategory!,
        views: 0,
      );
      // try {
      await videoVM.uploadVideo(context, path, video, channel, thumbFile!);
      // } catch (e) {
      //   print('uploading failed');
      //   debugPrint(e.toString());
      //   Methods.showSnackbar(
      //       scafoldKey: AppData.scaffoldKey, message: 'Uploading failed');
      // }
      // setState(() => isFileUploading = false);
      Navigator.pop(context);
    }
  }

  @override
  Widget build(BuildContext context) {
    return SafeArea(
        child: Scaffold(
            appBar: AppBar(
              leading: IconButton(
                icon: Icon(
                  Icons.adaptive.arrow_back,
                  // color: Theme.of(context).buttonColor,
                ),
                onPressed: () {
                  Navigator.pop(context);
                },
              ),
              // title: Text("ADD VIDEO", style: TextStyle(color: Colors.black)),
              backgroundColor: Theme.of(context).scaffoldBackgroundColor,
              elevation: 0.0,
            ),
            resizeToAvoidBottomInset: false,
            body: Consumer<HomeViewModel>(builder: (_, model, __) {
              return model.isUploading
                  ? UploadInProgressView(homeViewModel: model)
                  : uploadVideoView();
            })));
  }

  uploadVideoView() {
    final homeProvider = Provider.of<HomeViewModel>(context, listen: false);

    return SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.all(10.0),
        child: Column(
          children: <Widget>[
            TextField(
              focusNode: _focusNode,
              enabled: _titleEditEnable,
              controller: _txtTitle,
              cursorColor: Colors.red,
              decoration: InputDecoration(
                labelText: "TITLE",
                labelStyle: TextStyle(
                    color: _focusNode.hasFocus
                        ? Colors.red
                        : Theme.of(context).hintColor),
                focusedBorder: UnderlineInputBorder(
                  borderSide: BorderSide(color: Colors.red),
                ),
              ),
            ),
            SizedBox(height: 20),
            DropdownButtonHideUnderline(
              child: DropdownButton<String>(
                hint: Text(S.of(context).please_choose_a_category),
                value: selectedCategory,
                items: homeProvider.categoryNamesList.map((String value) {
                  return new DropdownMenuItem<String>(
                    value: value,
                    child: new Text(value),
                  );
                }).toList(),
                onChanged: (value) {
                  print(value);
                  setState(() {
                    selectedCategory = value;
                  });
                },
              ),
            ),
            //choose language
            SizedBox(height: 20),
            DropdownButtonHideUnderline(
              child: DropdownButton<String>(
                hint: Text(S.of(context).please_choose_a_language),
                value: selectedLanguage,
                items: AppData.listOfLanguages.map((String value) {
                  return DropdownMenuItem<String>(
                      value: value, child: Text(value));
                }).toList(),
                onChanged: (value) {
                  print(value);
                  setState(() {
                    selectedLanguage = value;
                  });
                },
              ),
            ),
            SizedBox(height: 30),
            Consumer<FilePickerViewModel>(
              builder: (context, filepickerservice, child) {
                return Row(
                  children: [
                    Expanded(
                      child: Container(
                        decoration: BoxDecoration(
                            border: Border.all(
                          color: Colors.red,
                          width: 1,
                        )),
                        child: Material(
                          color: Colors.transparent,
                          child: InkWell(
                            onTap: () async {
                              bool result = await filepickerservice
                                  .pickVideoFileForUpload(
                                      fileType: FileType.any);
                              if (result) {
                                videofile = filepickerservice.videoFile;
                              }
                            },
                            child: filepickerservice.videoThumbnailFile == null
                                ? Container(
                                    height: 200,
                                    child: Icon(
                                      FontAwesome5.video,
                                      size: 50,
                                      color: Theme.of(context).hintColor,
                                    ),
                                  )
                                : kIsWeb
                                    ? Container(
                                        height: 200,
                                        child: Center(
                                            child: Text(S.of(context).file_selected)),
                                      )
                                    : Image.memory(
                                        filepickerservice.videoThumbnailFile!,
                                        height: 200,
                                        fit: BoxFit.fitWidth,
                                      ),
                          ),
                        ),
                      ),
                    ),
                    SizedBox(width: 10),
                    Expanded(
                      child: Container(
                        decoration: BoxDecoration(
                            border: Border.all(
                          color: Colors.red,
                          width: 1,
                        )),
                        child: Material(
                          color: Colors.transparent,
                          child: InkWell(
                            onTap: () async {
                              bool result = await filepickerservice.pickFile(
                                  fileType: FileType.image);
                              if (result)
                                thumbFile =
                                    filepickerservice.customthumbnailFile;
                            },
                            child: filepickerservice.customthumbnailFile == null
                                ? Container(
                                    height: 200,
                                    alignment: Alignment.center,
                                    child: Column(
                                      mainAxisAlignment:
                                          MainAxisAlignment.center,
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
                                  )
                                : kIsWeb
                                    ? Image.memory(filepickerservice
                                        .customthumbnailFile!.bytes!)
                                    : Image.file(
                                        File(filepickerservice
                                            .customthumbnailFile!.path!),
                                        height: 200,
                                        fit: BoxFit.fitWidth,
                                      ),
                          ),
                        ),
                      ),
                    ),
                  ],
                );
              },
            ),
            SizedBox(
              height: 30,
            ),
            Container(
              child: ElevatedButton(
                style: ElevatedButton.styleFrom(
                    shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(4)),
                    backgroundColor: Colors.red,
                    padding: EdgeInsets.symmetric(horizontal: 30, vertical: 15),
                    textStyle: TextStyle(color: Colors.white)),
                // color: Colors.red,
                // shape:
                child: Text(
                  "SUBMIT",
                  style: TextStyle(color: Colors.white),
                ),
                onPressed: () {
                  uploadVideo(context);
                },
              ),
            )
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
          Text(
            "2 files, total ${formatBytes(homeViewModel.totalFileBytes, 1)}",
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 16.0),
          ),
          SizedBox(height: screenSize.height / 18),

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
