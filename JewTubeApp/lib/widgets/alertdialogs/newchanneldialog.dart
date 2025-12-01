import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/viewmodels/channel/channel_viewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/file_picker_view_model.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:provider/provider.dart';
import '../myavatar.dart';

class CreateNewChannelDialogBox extends StatefulWidget {
  // final bool isByChannelOwner;
  const CreateNewChannelDialogBox({
    Key? key,
    // required this.isByChannelOwner,
  }) : super(key: key);

  @override
  _CreateNewChannelDialogBoxState createState() =>
      _CreateNewChannelDialogBoxState();
}

class _CreateNewChannelDialogBoxState extends State<CreateNewChannelDialogBox> {
  PlatformFile? profileImageFile;
  final channelNameController = TextEditingController();
  bool isChannelCreationInPrgoress = false;
  @override
  Widget build(BuildContext context) {
    return Center(
      child: Dialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
        child: contentBox(context),
      ),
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
              'ADD A CHANNEL',
              style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
            ),
            SizedBox(height: 10.0),
            Consumer<FilePickerViewModel>(
              builder: (context, filepicker, child) {
                profileImageFile = filepicker.pickedFile.platformFile;
                // print('path:' + profileImageFile?.path);

                return MyAvatar(
                  pickedFile: filepicker.pickedFile.platformFile,
                  onTap: () => Methods.chooseFileFromGallery(context,
                      fileType: FileType.image),
                );
              },
            ),
            SizedBox(height: 10.0),
            Padding(
              padding: const EdgeInsets.only(left: 10.0, right: 10.0),
              child: TextFormField(
                controller: channelNameController,
                decoration: InputDecoration(hintText: 'Channel Name'),
              ),
            ),
            SizedBox(height: 10.0),
            Padding(
              padding: const EdgeInsets.only(left: 10.0, right: 10.0),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                mainAxisSize: MainAxisSize.min,
                children: [
                  //
                  Container(
                    width: 110.0,
                    child: TextButton(
                      onPressed: () async {
                        if (profileImageFile == null) {
                          Methods.showSnackbar(
                            context,
                            message: 'Please choose a profile image',
                          );
                          return;
                        }

                        final channelService =
                            Provider.of<CreateChannelViewModel>(context,
                                listen: false);

                        setState(() {
                          isChannelCreationInPrgoress = true;
                        });
                        debugPrint('before uploading');

                        try {
                          await channelService.createChannel(
                            context,
                            channelName: channelNameController.text.trim(),
                            imagefile: profileImageFile,
                          );
                          debugPrint('after uploading');

                          if (context.mounted) {
                            Methods.showSnackbar(
                              context,
                              message: 'Channel created! Pending admin approval.',
                            );
                            Navigator.pop(context);
                          }
                        } catch (e) {
                          debugPrint('Channel creation error: $e');
                          setState(() {
                            isChannelCreationInPrgoress = false;
                          });
                          if (context.mounted) {
                            Methods.showSnackbar(
                              context,
                              message: 'Failed to create channel: ${e.toString()}',
                            );
                          }
                          return;
                        }
                      },
                      style:
                          TextButton.styleFrom(backgroundColor: Colors.green),
                      child: Text(
                        'ADD',
                        style: TextStyle(color: Colors.white, fontSize: 18.0),
                      ),
                    ),
                  ),
                  //
                  SizedBox(width: 15.0),

                  //
                  Container(
                    width: 110.0,
                    child: TextButton(
                      onPressed: () => Navigator.pop(context),
                      style: TextButton.styleFrom(
                        backgroundColor: Colors.green,
                      ),
                      child: Text(
                        'CANCEL',
                        style: TextStyle(color: Colors.white, fontSize: 18.0),
                      ),
                    ),
                  ),
                ],
              ),
            ),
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
    );
  }
}
