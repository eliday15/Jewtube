import 'package:file_picker/file_picker.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/viewmodels/channel/channel_owner_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/file_picker_view_model.dart';

import '../../utils/methods.dart';

class AddChannelScreen extends StatefulWidget {
  AddChannelScreen({Key? key}) : super(key: key);

  @override
  _AddChannelScreenState createState() => _AddChannelScreenState();
}

class _AddChannelScreenState extends State<AddChannelScreen> {
  @override
  Widget build(BuildContext context) {
    final size = MediaQuery.of(context).size;
    return
        // Consumer<ChannelOwnerViewModel>(
        //   builder: (_, model, __) {
        // bool isAdmin =
        //     Provider.of<AppUser>(context, listen: false).isAdmin ?? false;
        // final filePickerService =
        //     Provider.of<FilePickerViewModel>(context, listen: false);
        // return
        RefreshIndicator(
      onRefresh: () async {
        // TODO: Implement the logic
      },
      child: SizedBox(
        height: MediaQuery.of(context).size.height * 0.8,
        child: Center(
          child: Container(
            height: size.height * 0.06,
            padding: EdgeInsets.only(
              left: size.width / 12.0,
              right: size.width / 12.0,
            ),
            // child:
            // CustomElevatedButton(
            //   isGradientactive: false,
            //   onPressed: () async {
            //     try {
            //       if (!AppData.isSignedIn) {
            //         locator<NavigationService>().navigateTo(LoginRoute);
            //       } else if (isAdmin) {
            //         Methods.showAlertDialog(
            //           context: context,
            //           dialog: SelectChannelDialogBox(
            //             onChannelSelection: (channel) {
            //               Navigator.pop(context);

            //               pickFileAndNavigateToVideoUploadUI(
            //                   filePickerService, model,
            //                   channel: channel);
            //             },
            //           ),
            //         );
            //       } else if (model.ownerChannel == null) {
            //         filePickerService.clearFilePickItem();
            //         navigateTo(context, page: CreateNewChannelScreen());
            //       } else {
            //         pickFileAndNavigateToVideoUploadUI(
            //             filePickerService, model);
            //       }
            //     } catch (e) {
            //       Methods.showToast(message: e.toString());
            //     }
            //   },
            //   title: AppData.isSignedIn
            //       ? isAdmin
            //           ? 'Upload Video'
            //           : model.ownerChannel != null
            //               ? 'Upload Video'
            //               : 'Create channel'
            //       : 'Login',
            //   width: size.width * 0.4,
            //   fontSize: 16,
            // ),
          ),
        ),
      ),
    );
    //   },
    // );
  }

  pickFileAndNavigateToVideoUploadUI(ChannelOwnerViewModel model,
      {Channel? channel}) async {
    try {
      model.newUploadToChannel(context, channel: channel);
    } catch (e) {
      debugPrint("Exception (Add Video): $e");
    }
  }
}
