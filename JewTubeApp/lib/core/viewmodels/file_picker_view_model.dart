import 'dart:io';
import 'dart:math';
import 'dart:typed_data';
import 'package:flutter/cupertino.dart';
import 'package:flutter/foundation.dart';
import 'package:file_picker/file_picker.dart';
import 'package:flutter_easy_dialogs/flutter_easy_dialogs.dart';
import 'package:fluttertoast/fluttertoast.dart';
import 'package:gallery_picker/gallery_picker.dart';
import 'package:gallery_picker/models/media_file.dart';
import 'package:image_picker/image_picker.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:video_thumbnail/video_thumbnail.dart';
import 'package:wechat_assets_picker/wechat_assets_picker.dart';

class FilePickerViewModel extends BaseModel {
  PickedFile _pickedFile = PickedFile(
      platformFile: null, pickedFileStatus: PickedFileStatus.NoStarted);
  PlatformFile? videoFile;
  File? userVideoFile;

  Uint8List? videoThumbnailFile;
  PlatformFile? customthumbnailFile;

  //Getter
  PickedFile get pickedFile => _pickedFile;

  //setter
  void clearFilePickItem() {
    _pickedFile = PickedFile(
        platformFile: null, pickedFileStatus: PickedFileStatus.NoStarted);
    videoFile = null;
    videoThumbnailFile = null;
    customthumbnailFile = null;
    notifyListeners();
  }

  Future<bool> pickVideoFileForUpload({required FileType fileType}) async {
    try {
      FilePickerResult? result =
          await FilePicker.platform.pickFiles(type: fileType);

      if (result != null) {
        PlatformFile platformfile = result.files.first;
        print(platformfile.extension);
        if (platformfile.extension == 'mp4' ||
            platformfile.extension == 'MP4') {
          videoFile = result.files.single;
          if (!kIsWeb) {
            String? path = videoFile!.path;
            videoThumbnailFile = await VideoThumbnail.thumbnailData(
              video: path!,
              imageFormat: ImageFormat.JPEG,
              maxWidth: 250,
              maxHeight: 250,
              quality: 50,
            );
          } else {
            videoThumbnailFile = Uint8List(1);
          }
          notifyListeners();
          return true;
        } else {
          Methods.showToast(
            toastLenght: Toast.LENGTH_LONG,
            message:
                "Please select mp4 file or convert your file to mp4 formate",
          );
        }
      }
      return false;
    } catch (e) {
      print(e.toString());
      return false;
    }
  }

  void clearFilePickItemsWhenEditingVideo() {
    _pickedFile = PickedFile(
        platformFile: null, pickedFileStatus: PickedFileStatus.NoStarted);
    videoFile = null;
    videoThumbnailFile = null;
    customthumbnailFile = null;
  }

  Future<bool> pickFile({required FileType fileType}) async {
    // print('filetype: ' + fileType.toString());
    try {
      _pickedFile = PickedFile(
          platformFile: null, pickedFileStatus: PickedFileStatus.InProgress);
      FilePickerResult? result =
          await FilePicker.platform.pickFiles(type: fileType);

      if (result != null) {
        PlatformFile file = result.files.single;

        customthumbnailFile = file;
        _pickedFile = PickedFile(
            platformFile: file, pickedFileStatus: PickedFileStatus.Completed);
        notifyListeners();

        return true;
      } else {
        // User canceled the picker
        _pickedFile = PickedFile(
            platformFile: null, pickedFileStatus: PickedFileStatus.NoStarted);
        notifyListeners();

        return false;
      }
    } catch (e) {
      print(e.toString());
      notifyListeners();

      return false;
    }
  }


  Future<MediaFile?> pickVideoFromGallery(BuildContext context) async {
    final PermissionStatus status = await Permission.photos.request();

    if (status == PermissionStatus.granted) {
      // Get videos from gallery
      final List<MediaFile>? singleMedia = await GalleryPicker.pickMedia(context: context, singleMedia: true, startWithRecent: true);
      final MediaFile? singleMediaFile = singleMedia?.first;

      return singleMediaFile;
    } else if (status == PermissionStatus.denied ||
        status == PermissionStatus.permanentlyDenied) {
      FlutterEasyDialogs.show(getDeniedPermissionDialog("Gallery permission denied"));
    }
    return null;
  }

  Future<XFile?> pickVideoFromCamera(BuildContext context) async {
    final PermissionStatus status = await Permission.camera.request();
    print('status: ' + status.toString());

    if (status == PermissionStatus.granted) {
      final XFile? pickedFile = await ImagePicker().pickVideo(source: ImageSource.camera);

      return pickedFile;
    }
    else if (status == PermissionStatus.denied ||
        status == PermissionStatus.permanentlyDenied) {
      await openAppSettings();
    }
    return null;
  }

  Future<FilePickerResult?> pickVideoFromFiles(BuildContext context) async {
    if (Platform.isIOS) {
      final PermissionStatus status = await Permission.storage.request();

      if (status != PermissionStatus.granted) {
        await openAppSettings();
        return null;
      }
    }

    final FilePickerResult? result = await FilePicker.platform.pickFiles(
      type: FileType.video,
      allowMultiple: false,
    );

    if (result != null && result.files.isNotEmpty) {
      return result;
    }

    return null;
  }
}

enum PickedFileStatus {
  NoStarted,
  InProgress,
  Completed,
}

class PickedFile {
  PlatformFile? platformFile;
  PickedFileStatus pickedFileStatus;

  PickedFile({this.platformFile, required this.pickedFileStatus});
}
