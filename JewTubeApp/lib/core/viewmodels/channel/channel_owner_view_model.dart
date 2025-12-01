import 'dart:convert';
import 'dart:io';
import 'package:flutter/foundation.dart' hide Category;
import 'package:http/http.dart' as http;
import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:flutter_video_info/flutter_video_info.dart';
import 'package:jewtubefirestore/core/enum/channel_status.dart';
import 'package:jewtubefirestore/core/enum/extension.dart';
import 'package:jewtubefirestore/core/enum/uploadFileType.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/model/category.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/user.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/repositories/i_channel_repository.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';
import 'package:jewtubefirestore/core/viewmodels/file_picker_view_model.dart';
import 'package:jewtubefirestore/screens/channel_owner/upload_video_screen.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/config/app_config.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/utils/router/router.dart';
import 'package:mime/mime.dart';
import 'package:path_provider/path_provider.dart';
import 'package:provider/provider.dart';

import '../../../utils/methods.dart';

class ChannelOwnerViewModel extends BaseModel {
  final IChannelRepository _channelRepository = locator<IChannelRepository>();

  late String channelID;
  List<Video> channelVideoList = [];
  //lazy loading
  //database
  TextEditingController titleTextField = TextEditingController();
  PlatformFile? videofile, thumbFile;
  //for video durattion
  final videoInfo = FlutterVideoInfo();

  // channels list
  List<Channel>? userChannelsList;

  Channel? ownerChannel;
  Channel? selectedChannel;

  bool isUploading = false;
  int language = -1;
  String category = '';

  File? userVideoFile;

  Future<void> newUploadToChannel(BuildContext context,
      {Channel? channel}) async {
    // TODO: Load categories list from API
    // For now, skip category loading
    // AppData.categoriesList = await _categoryRepository.getCategories();

    // Call the picker dialog
    Uint8List? result = await getPickerDialog(context, pop: true);

    // Process the result
    if (result != null) {
      if (channel != null) {
        userVideoFile = await writeToFile(result);
        navigateTo(context, page: UploadVideoView(channel));
      } else {
        debugPrint("ownerChannel == null");
        if (ownerChannel == null) {
          ownerChannel = await loadOwnerChannel(context);
        }
        if (ownerChannel != null) {
          userVideoFile = File.fromRawPath(result);
          navigateTo(context, page: UploadVideoView(ownerChannel!));
        } else {
          debugPrint("ownerChannel record is null :(");
        }
      }
    } else {
      print("User cancelled the dialog or no video was picked.");
    }
  }

  Future<File> writeToFile(Uint8List data) async {
    final buffer = data.buffer;
    Directory tempDir = await getTemporaryDirectory();
    String tempPath = tempDir.path;

    // Detectar el tipo MIME y asignar la extensión adecuada
    String? mimeType = lookupMimeType('', headerBytes: data);
    String extension = '';
    if (mimeType != null) {
      extension = extensionFromMime(mimeType) ?? '';
    } else {
      extension = ".mp4";
    }

    // Crear la ruta completa con la extensión
    var filePath =
        '$tempPath/${DateTime.now().millisecondsSinceEpoch}.$extension';

    return File(filePath).writeAsBytes(
        buffer.asUint8List(data.offsetInBytes, data.lengthInBytes));
  }

// Función auxiliar para obtener la extensión desde MIME
  String? extensionFromMime(String mimeType) {
    switch (mimeType) {
      case 'video/mp4':
        return 'mp4';
      case 'image/jpeg':
        return 'jpg';
      case 'image/png':
        return 'png';
      case 'application/pdf':
        return 'pdf';
      // Añade otros tipos MIME según sea necesario
      default:
        return null;
    }
  }

  PlatformFile? channelProfilePhoto;
  // String channelProfileUrl = '';
  Future<bool> uploadChannelProfileImage(context,
      {required Channel channel}) async {
    try {
      debugPrint("uploadChannelProfileImage");
      final filePickerService =
          Provider.of<FilePickerViewModel>(context, listen: false);
      bool result = await filePickerService.pickFile(fileType: FileType.image);
      if (result) {
        isUploading = true;
        notifyListeners();

        channelProfilePhoto = filePickerService.customthumbnailFile;
        if (channelProfilePhoto == null) return false;

        /// Call cloud function, delete the path and clear it's cache
        final response = await http.delete(
          Uri.parse(AppConfig.updateChannelAvatarUrl),
          body: {
            "path": '${channel.id}/avatar/${channel.id}.png',
            "channelID": channel.id,
          },
        );

        // debugPrint("response: ${response.body}");
        // debugPrint("statusCode: ${response.statusCode}");

        // final response = await deletePathInAws(
        //     '${ownerChannel?.id}/avatar/${ownerChannel?.id}.png');
        if (response.statusCode == 200) {
          await uplaodPhotoToDB(context);

          // if channel status are rejected then change it to underreview
          debugPrint("channel.status: ${channel.status}");
          if (channel.status == ReviewStatus.rejected) {
            channel.status = ReviewStatus.underreview;
            // for local changes
            channel.rejectionReasonList = [];
            ownerChannel = channel;
            // TODO: Implement with channel repository
            // await _channelRepository.updateChannelStatus(channel.id!, ReviewStatus.underreview);
            debugPrint(
                'updateChannelStatus needs channel repository implementation');
          }
        } else if (response.statusCode == 503) {
        } else {}
      }
      isUploading = false;
      channelProfilePhoto = null;
      notifyListeners();
      return true;
    } catch (e) {
      isUploading = false;
      channelProfilePhoto = null;
      notifyListeners();
      debugPrint('uploadChannelProfileImage Error' + e.toString());
      return false;
    }
  }

  // Future<bool> uploadChannelProfileImage(context,
  //     {required Channel channel}) async {
  //   try {
  //     debugPrint("uploadChannelProfileImage");
  //     final filepickerservice =
  //         Provider.of<FilePickerViewModel>(context, listen: false);
  //     bool result = await filepickerservice.pickFile(fileType: FileType.image);
  //     if (result) {
  //       isUploading = true;
  //       notifyListeners();

  //       channelProfilePhoto = filepickerservice.customthumbnailFile;
  //       if (channelProfilePhoto == null) return false;
  //       if (ownerChannel == null) {
  //         await loadOwnerChannel(context);
  //       }

  //       if (ownerChannel?.id != null) {
  //         /// Call cloud function, delete the path and clear it's catche
  //         final response = await http.delete(
  //           Uri.parse(
  //               "https://us-central1-jewtube-77fb7.cloudfunctions.net/updateChannelAvatar"),
  //           body: {
  //             "path": '${ownerChannel?.id}/avatar/${ownerChannel?.id}.png',
  //             "channelID": ownerChannel?.id,
  //           },
  //         );

  //         debugPrint("response: ${response.body}");
  //         debugPrint("statusCode: ${response.statusCode}");

  //         // final response = await deletePathInAws(
  //         //     '${ownerChannel?.id}/avatar/${ownerChannel?.id}.png');
  //         if (response.statusCode == 200) {
  //           await uplaodPhotoToDB(context);
  //         } else if (response.statusCode == 503) {
  //         } else {}
  //       }
  //     }
  //     isUploading = false;
  //     channelProfilePhoto = null;
  //     notifyListeners();
  //     return true;
  //   } catch (e) {
  //     isUploading = false;
  //     channelProfilePhoto = null;
  //     notifyListeners();
  //     debugPrint('uploadChannelProfileImage Error' + e.toString());
  //     return false;
  //   }
  // }

  uplaodPhotoToDB(context) async {
    // TODO: Implement AWS S3 upload from Flutter
    // For now, disable this functionality
    debugPrint('uploadPhotoToDB needs AWS S3 upload implementation');
    return;
    PaintingBinding.instance.imageCache.clear();
    // it will be same as old url so no need to change
    // await db
    //     .collection("channels")
    //     .doc(ownerChannel?.id)
    //     .update({'profileurl': downloadUrl});

    // debugPrint("downloadUrl: $downloadUrl");

    // ownerChannel?.profileurl = downloadUrl;
  }

  // deleteOwnerChannel(context) {
  //   final user = Provider.of<AppUser>(context, listen: false);

  //   await db.collection("videos").where('channelID', isEqualTo: channelID)

  // }

  /// This method will auto populate fields in [UploadVideoView]
  editVideoMode(Video video) {
    titleTextField.text = video.videoTitle;
    language = AppData.listOfLanguages.indexOf(video.language);
    category = video.category;

    notifyListeners();
  }

  setNewVideoLanguage(int index) {
    language = index;
    notifyListeners();
  }

  setNewVideoCategory(String videoCategory) {
    category = videoCategory;
    notifyListeners();
  }

  clearFields() {
    language = -1;
    category = '';
    userVideoFile = null;
    thumbFile = null;
    titleTextField.clear();
    notifyListeners();
  }

  void incrmentChannelVideoCounterLocally() {
    ownerChannel?.numberofcounts += 1;
    notifyListeners();
  }

  Future<Channel?> loadOwnerChannel(context, {bool notify = true}) async {
    try {
      if (notify) setState(ViewState.Busy);
      final channels = await _channelRepository.getMyChannels();
      if (channels.isNotEmpty) {
        ownerChannel = channels.first;
        debugPrint(
            'loadOwnerChannel: loaded channel ${ownerChannel?.channelName}');
      } else {
        ownerChannel = null;
        debugPrint('loadOwnerChannel: no channels found');
      }
      if (notify) setState(ViewState.Idle);
      return ownerChannel;
    } catch (e) {
      debugPrint('loadOwnerChannel Error: $e');
      if (notify) setState(ViewState.Idle);
      return null;
    }
  }

  Future<Channel?> loadUserChannel(AppUser user, {bool notify = true}) async {
    // TODO: Implement with channel repository
    // Need: _channelRepository.getChannelsByOwner(userId)
    debugPrint('loadUserChannel needs channel repository implementation');
    return null;
  }

  Future<void> loadUserChannelList(context) async {
    try {
      setState(ViewState.Busy);
      userChannelsList = await _channelRepository.getMyChannels();
      debugPrint(
          'loadUserChannelList: loaded ${userChannelsList?.length ?? 0} channels');
      setState(ViewState.Idle);
    } catch (e) {
      debugPrint('loadUserChannelList Error: $e');
      userChannelsList = [];
      setState(ViewState.Idle);
    }
  }

  loadMyChannel(context) async {
    if (ownerChannel == null) {
      await loadOwnerChannel(context);
      notifyListeners();
    }
  }

  loadChannelVideosById({bool clearCachedData = false}) async {
    // TODO: Implement with video repository
    // Need: _videoRepository.getVideosByChannel(channelId, page, perPage)
    debugPrint('loadChannelVideosById needs video repository implementation');
    setState(ViewState.Busy);
    if (clearCachedData) {
      channelVideoList = [];
    }
    setState(ViewState.Idle);
  }

  deleteVideo(context, {required Video video}) async {
    // TODO: Implement with video repository
    // Need: _videoRepository.deleteVideo(video.id!)
    debugPrint('deleteVideo needs video repository implementation');
    channelVideoList.remove(video);
    notifyListeners();
  }

  // moveToChannelPage(context, Video video) async {
  //   debugPrint('moveToChannelPage');
  //   channelID = video.channelID;
  //   loadChannelVideosById(clearCachedData: true);

  //   Channel? channel = await loadChannelRecord(channelID);

  //   if (channel != null) {
  //     navigateToForVideosAndChannel(
  //       context,
  //       page: ChannelPage(channel: channel),
  //     );
  //   }
  // }

  // moveToChannelPage2(context, Channel channel) async {
  //   debugPrint('moveToChannelPage');
  //   channelID = channel.id;
  //   loadChannelVideosById(clearCachedData: true);

  //   navigateToForVideosAndChannel(
  //     context,
  //     page: ChannelPage(channel: channel),
  //   );
  // }

  // Future<Channel?> loadChannelRecord(String channelID) async {
  //   setState(ViewState.Busy);
  //   try {
  //     final result = await db.collection("channels").doc(channelID).get();

  //     final channel = Channel.fromSnapshot(result);
  //     return channel;
  //   } catch (e) {
  //     debugPrint("loadChannelRecord Exc: " + e.toString());
  //     return null;
  //   }
  // }

  // loadChannelSubscribers({required String channelId}) async {
  //   setState(ViewState.Busy);
  //   try {
  //     final result = await db.collection("channels").doc(channelId).get();

  //     if (result.exists) {
  //       final channel = Channel.fromSnapshot(result);
  //       return channel.subscriberlist?.length ?? 0;
  //     } else {
  //       return 0;
  //     }
  //   } catch (e) {
  //     debugPrint('lsubscriobers list Exception: ');
  //     debugPrint(e.toString());
  //     return 0;
  //   }
  // }

  Future<http.Response> deletePathInAws(String path) async {
    return http.post(
      Uri.parse(AppConfig.deleteAwsPathUrl),
      headers: <String, String>{'Content-Type': 'application/json'},
      body: jsonEncode(<String, String>{'path': path}),
    );
  }
}
