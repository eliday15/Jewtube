import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/viewmodels/channel/channel_viewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/file_picker_view_model.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/widgets/circularbutton.dart';
import 'package:provider/provider.dart';
import 'dart:io';
import 'package:flutter/foundation.dart';

class CreateNewChannelScreen extends StatefulWidget {
  const CreateNewChannelScreen({Key? key}) : super(key: key);

  @override
  _CreateNewChannelScreenState createState() => _CreateNewChannelScreenState();
}

class _CreateNewChannelScreenState extends State<CreateNewChannelScreen> {
  PlatformFile? profileImageFile;
  final channelNameController = TextEditingController();
  bool isChannelCreationInPrgoress = false;
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        leading: IconButton(
          icon: Icon(Icons.adaptive.arrow_back,
              color: Theme.of(context).colorScheme.secondary
              // color: Theme.of(context).buttonColor,
              ),
          onPressed: () {
            Navigator.pop(context);
          },
        ),
        title: Text(
          'Create Channel',
          textAlign: TextAlign.center,
          style: TextStyle(
              fontWeight: FontWeight.w500, fontSize: 22, color: Colors.black),
        ),
        backgroundColor: Theme.of(context).scaffoldBackgroundColor,
        elevation: 0.0,
      ),
      resizeToAvoidBottomInset: false,
      body: SingleChildScrollView(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 24.0, vertical: 48),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Picture',
                        style: TextStyle(
                            fontSize: 18, fontWeight: FontWeight.w400),
                      ),
                      SizedBox(height: 16.0),
                      Text(
                        'Changeyour photo or take a new one',
                        style: TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w400,
                            color: MyColors.greyColor),
                      ),
                    ],
                  ),
                  Consumer<FilePickerViewModel>(
                    builder: (context, filepicker, child) {
                      profileImageFile = filepicker.pickedFile.platformFile;
                      // print('path:' + profileImageFile?.path);

                      return ProfileImageWidget(
                        pickedFile: filepicker.pickedFile.platformFile,
                        onTap: () => Methods.chooseFileFromGallery(context,
                            fileType: FileType.image),
                      );
                    },
                  ),
                ],
              ),
              SizedBox(height: 24.0),
              Row(
                children: [
                  Text(
                    'Name',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.w400),
                  ),
                ],
              ),
              SizedBox(height: 16.0),
              TextField(
                controller: channelNameController,
                style: TextStyle(fontSize: 14.0),
                cursorColor: Colors.black,
                decoration: InputDecoration(
                  hintText: 'Channel Name...',
                  // labelStyle: TextStyle(color: _focusNode.hasFocus ? Colors.red : Theme.of(context).hintColor),
                  border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(10.0),
                      borderSide: BorderSide.none),
                  enabledBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(10.0),
                      borderSide: BorderSide.none),
                  filled: true,
                  fillColor: const Color(0xFFF2F2F2),
                  focusedBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(10.0),
                      borderSide: BorderSide.none),
                ),
              ),
              SizedBox(height: MediaQuery.of(context).size.height * 0.35),
              Row(
                // mainAxisAlignment: MainAxisAlignment.start,
                children: [
                  Icon(Icons.info, color: MyColors.greyColor, size: 18),
                  SizedBox(width: 8.0),
                  RichText(
                    // Controls visual overflow
                    overflow: TextOverflow.clip,

                    // Controls how the text should be aligned horizontally
                    textAlign: TextAlign.start,

                    // Control the text direction
                    textDirection: TextDirection.rtl,

                    // Whether the text should break at soft line breaks
                    softWrap: true,

                    // Maximum number of lines for the text to span
                    maxLines: 2,

                    // The number of font pixels for each logical pixel
                    textScaleFactor: 1,
                    text: TextSpan(
                      text: 'By tapping Create you agree to ',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w400,
                        color: MyColors.greyColor,
                      ),
                      children: <TextSpan>[
                        TextSpan(
                          text: "JewTube’s Terms of Services",
                          style: TextStyle(color: Color(0xffD74735)),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              SizedBox(height: 28.0),
              Container(
                width: double.infinity,
                child: ElevatedButton(
                  style: ElevatedButton.styleFrom(
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(8)),
                      backgroundColor: Color(0xffD74735),
                      padding:
                          EdgeInsets.symmetric(horizontal: 30, vertical: 12),
                      textStyle: TextStyle(color: Colors.white)),
                  // color: Colors.red,
                  // shape:
                  child: Text(
                    'Create', // "Preview",
                    style: TextStyle(
                      fontWeight: FontWeight.w400,
                      fontSize: 18,
                      color: Colors.white,
                    ),
                  ),
                  onPressed: () async {
                    if (channelNameController.text.isEmpty ||
                        profileImageFile == null) {
                      print('data is null');
                      var snackBar = SnackBar(
                          backgroundColor: Color(0xffD74735),
                          content: Text(
                              'To create new channel you have to fill the form first.'));
                      ScaffoldMessenger.of(context).showSnackBar(snackBar);
                      return;
                    }
                    final channelService = Provider.of<CreateChannelViewModel>(
                        context,
                        listen: false);

                    setState(() {
                      isChannelCreationInPrgoress = true;
                    });
                    debugPrint('before uploding');

                    await channelService.createChannel(
                      context,
                      channelName: channelNameController.text.trim(),
                      imagefile: profileImageFile,
                    );
                    debugPrint('after uploding');
                    Navigator.pop(context);
                  },
                ),
              ),
              // Padding(
              //   padding: const EdgeInsets.only(left: 10.0, right: 10.0),
              //   child: Row(
              //     mainAxisAlignment: MainAxisAlignment.spaceEvenly,
              //     mainAxisSize: MainAxisSize.min,
              //     children: [
              //       //
              //       Container(
              //         width: 110.0,
              //         child: TextButton(
              //           onPressed: () async {
              //             final channelService = Provider.of<ChannelsViewModel>(context, listen: false);
              //             setState(() {
              //               isChannelCreationInPrgoress = true;
              //             });
              //             debugPrint('before uploding');
              //             // if (!widget.isByChannelOwner) {
              //             Channel channelResult = await channelService.createChannel(
              //               context,
              //               channel: Channel(channelName: channelNameController.text.trim()),
              //               imagefile: profileImageFile,
              //             );
              //             debugPrint('after uploding');
              //             // } else {
              //             //   Channel channelResult = await channelService.createChannelByOwner(
              //             //     context,
              //             //     channel: Channel(channelName: channelNameController.text.trim()),
              //             //     imagefile: profileImageFile,
              //             //   );
              //             //   debugPrint('after uploding');
              //             // }
              //             Navigator.pop(context);
              //           },
              //           style: TextButton.styleFrom(backgroundColor: Colors.green),
              //           child: Text(
              //             'ADD',
              //             style: TextStyle(color: Colors.white, fontSize: 18.0),
              //           ),
              //         ),
              //       ),
              //       //
              //       SizedBox(width: 15.0),
              //       //
              //       Container(
              //         width: 110.0,
              //         child: TextButton(
              //           onPressed: () => Navigator.pop(context),
              //           style: TextButton.styleFrom(
              //             backgroundColor: Colors.green,
              //           ),
              //           child: Text(
              //             'CANCEL',
              //             style: TextStyle(color: Colors.white, fontSize: 18.0),
              //           ),
              //         ),
              //       ),
              //     ],
              //   ),
              // ),

              Visibility(
                visible: isChannelCreationInPrgoress,
                child: Padding(
                  padding: const EdgeInsets.all(15.0),
                  child: spinkitcircle,
                ),
              ),
            ],
          ),
        ),

        // Dialog(
        //   shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
        //   child: contentBox(context),
        // ),
      ),
    );
  }
}

class ProfileImageWidget extends StatelessWidget {
  final PlatformFile? pickedFile;
  final double radius;
  final VoidCallback onTap;
  ProfileImageWidget({
    required this.pickedFile,
    this.radius = 40,
    required this.onTap,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    if (pickedFile == null) {
      return defaultProfile(context);
    } else {
      return GestureDetector(
        onTap: onTap,
        child: CircleAvatar(
          radius: radius - 10,
          backgroundImage: kIsWeb
              ? MemoryImage(pickedFile!.bytes!)
              : FileImage(File(pickedFile!.path!)) as ImageProvider,
        ),
      );
    }
  }

  final redPrimaryColor = Color(0xffD74735);

  defaultProfile(context) {
    return Stack(
      children: [
        CircularButton(
          icon: Icons.person,
          iconSize: radius,
          // padding: const EdgeInsets.all(12.0),
          onPressed: onTap,
          color: redPrimaryColor.withOpacity(.15),
        ),
        Positioned(
          top: 0.0,
          left: 0.0,
          bottom: 0.0,
          right: 0.0,
          child: GestureDetector(
            onTap: onTap,
            child: Icon(
              Icons.camera_alt_outlined,
              color: Colors.white,
            ),
          ),
        )
      ],
    );
  }
}
