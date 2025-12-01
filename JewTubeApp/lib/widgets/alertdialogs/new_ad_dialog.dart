import 'dart:io';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/services/form_validation_service.dart';
import 'package:jewtubefirestore/core/viewmodels/carousel_slider_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/file_picker_view_model.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:provider/provider.dart';

import '../../generated/l10n.dart';

class CreateNewBannerDialogBox extends StatefulWidget {
  const CreateNewBannerDialogBox({Key? key}) : super(key: key);

  @override
  _CreateNewBannerDialogBoxState createState() =>
      _CreateNewBannerDialogBoxState();
}

class _CreateNewBannerDialogBoxState extends State<CreateNewBannerDialogBox> {
  late CarouselSliderViewModel cSModel;
  final adTitleController = TextEditingController();
  final adLinkController = TextEditingController();
  final formKey = GlobalKey<FormState>();

  // constants
  double bannerHeight = 160;
  final bannerWidth = double.infinity;
  String? selectedMediaType;
  Uint8List? videoThumbnail;

  bool _isUploading = false;

  @override
  void dispose() {
    adTitleController.dispose();
    adLinkController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Consumer<CarouselSliderViewModel>(builder: (_, model, __) {
      cSModel = model;
      return Center(
        child: Dialog(
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
          child: contentBox(context),
        ),
      );
    });
  }

  contentBox(context) {
    return SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 20),
        child: Form(
          key: formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              SizedBox(height: 16.0),
              Text(
                'ADD AD/BANNER',
                style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
              ),
              SizedBox(height: 16.0),
              DropdownButton<String>(
                isExpanded: true,
                underline: Container(
                  color: Colors.grey,
                  height: 1,
                ),
                hint: Text(S.of(context).select_media_type),
                value: selectedMediaType,
                items: ['Image', 'Video'].map((String value) {
                  return DropdownMenuItem<String>(
                      value: value, child: Text(value));
                }).toList(),
                onChanged: (value) {
                  setState(() {
                    selectedMediaType = value;
                    videoThumbnail = null;
                    clearPickedFile(); // Add this line to clear the picked file
                  });
                },
              ),
              if (selectedMediaType != null) ...[
                SizedBox(height: 16.0),
                Consumer<FilePickerViewModel>(
                  builder: (context, filepicker, child) {
                    PlatformFile? pickedFile = filepicker.pickedFile.platformFile;
                    cSModel.profileImageFile = pickedFile;

                    return GestureDetector(
                      onTap: () async {
                        Methods.chooseFileFromGallery(
                          context,
                          fileType: selectedMediaType == 'Image'
                              ? FileType.image
                              : FileType.video,
                        ).then((value) async {
                          pickedFile = filepicker.pickedFile.platformFile;
                          if (selectedMediaType == 'Video' && pickedFile != null) {
                            videoThumbnail = await Methods.generateVideoThumbnail(
                              pickedFile!.path!,
                            );
                            setState(() {});
                          }
                        });
                      },
                      child: pickedFile != null
                          ? kIsWeb
                          ? selectedMediaType == 'Image'
                          ? Image.memory(
                        pickedFile.bytes!,
                        height: bannerHeight,
                        width: bannerWidth,
                      )
                          : videoThumbnail != null
                          ? Image.memory(
                        videoThumbnail!,
                        height: bannerHeight,
                        width: bannerWidth,
                        fit: BoxFit.cover,
                      )
                          : Container(
                        height: bannerHeight,
                        width: bannerWidth,
                        child: Icon(Icons.videocam,
                            size: 50, color: Colors.grey),
                        decoration: BoxDecoration(
                          borderRadius:
                          BorderRadius.circular(12),
                          border: Border.all(
                              color: Colors.black
                                  .withOpacity(0.4)),
                          color: Colors.black
                              .withOpacity(0.2),
                        ),
                      )
                          : selectedMediaType == 'Image'
                          ? Image.file(
                        File(pickedFile.path!),
                        height: bannerHeight,
                        width: bannerWidth,
                        fit: BoxFit.cover,
                      )
                          : videoThumbnail != null
                          ? Image.memory(
                        videoThumbnail!,
                        height: bannerHeight,
                        width: bannerWidth,
                        fit: BoxFit.cover,
                      )
                          : Container(
                        height: bannerHeight,
                        width: bannerWidth,
                        child: Icon(Icons.videocam,
                            size: 50, color: Colors.grey),
                        decoration: BoxDecoration(
                          borderRadius:
                          BorderRadius.circular(12),
                          border: Border.all(
                              color: Colors.black
                                  .withOpacity(0.4)),
                          color: Colors.black
                              .withOpacity(0.2),
                        ),
                      )
                          : Stack(
                        children: [
                          Container(
                            height: bannerHeight,
                            width: bannerWidth,
                            decoration: BoxDecoration(
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(
                                  color: Colors.black.withOpacity(0.4)),
                              color: Colors.black.withOpacity(0.2),
                            ),
                          ),
                          Positioned.fill(
                            child: Center(
                              child: Text(
                                selectedMediaType == 'Image'
                                    ? "Thumbnail"
                                    : "Video",
                                style: TextStyle(
                                  fontWeight: FontWeight.w500,
                                ),
                              ),
                            ),
                          )
                        ],
                      ),
                    );
                  },
                ),
                SizedBox(height: 10.0),
                TextFormField(
                  controller: adTitleController,
                  decoration: InputDecoration(hintText: 'Ad Title'),
                  validator: FormValidation.checkEmpty,
                ),
                // Ad Thumbnail
                SizedBox(height: 10.0),
                DropdownButton<String>(
                  isExpanded: true,
                  underline: Container(
                    color: Colors.grey,
                    height: 1,
                  ),
                  hint: Text(S.of(context).ad_type),
                  value: cSModel.selectedAdType,
                  items: AppData.adsTypeList.map((String value) {
                    return DropdownMenuItem<String>(
                        value: value, child: Text(value));
                  }).toList(),
                  onChanged: (value) => cSModel.selectAdType(value),
                ),
                SizedBox(height: 10.0),
                TextFormField(
                  controller: adLinkController,
                  decoration:
                  InputDecoration(hintText: hintAccordintToAdType()),
                  validator: FormValidation.checkEmpty,
                ),
                SizedBox(height: 10.0),
              ],
              // Row: Buttons: (Add, Cancel)
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                mainAxisSize: MainAxisSize.min,
                children: [
                  //
                  Container(
                    width: 110.0,
                    child: TextButton(
                      onPressed: () => !_isUploading ? addBanner() : null,
                      style:
                      TextButton.styleFrom(backgroundColor: !_isUploading ? Colors.green : Colors.green.withOpacity(0.5)),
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
                      onPressed: () => !_isUploading ? Navigator.pop(context) : null,
                      style: TextButton.styleFrom(
                        backgroundColor: !_isUploading ? Colors.red : Colors.red.withOpacity(0.5),
                      ),
                      child: Text(
                        'CANCEL',
                        style: TextStyle(color: Colors.white, fontSize: 18.0),
                      ),
                    ),
                  ),
                ],
              ),
              Visibility(
                visible: cSModel.state == ViewState.Busy,
                child: Padding(
                  padding: const EdgeInsets.all(15.0),
                  child: spinkitcircle,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void clearPickedFile() {
    final filePicker = Provider.of<FilePickerViewModel>(context, listen: false);
    filePicker.clearFilePickItem();
    cSModel.profileImageFile = null;
  }

  hintAccordintToAdType() {
    if (cSModel.selectedAdType?.toLowerCase() == 'whatsapp') {
      return 'Enter Whatsapp number';
    } else if (cSModel.selectedAdType?.toLowerCase() == 'instagram') {
      return 'Enter Instagram username';
    } else if (cSModel.selectedAdType?.toLowerCase() == 'jewtube') {
      return 'Enter Video ID';
    } else {
      return 'Enter Web URL';
    }
  }

  addBanner() async {
    // First do validation
    if (formKey.currentState!.validate()) {
      if (cSModel.profileImageFile == null) {
        Methods.showToast(
            message: "Attach ${selectedMediaType == 'Image' ? 'Image' : 'Video'}");
      } else if (cSModel.selectedAdType == null) {
        Methods.showToast(message: "Select AdType");
      } else {
        _isUploading = true;

        await cSModel.createAd(
          context,
          adTitle: adTitleController.text.trim(),
          adLink: adLinkController.text.trim(),
          selectedMediaType: selectedMediaType,
        );

        _isUploading = false;

        Navigator.pop(context);
      }
    }
  }
}
