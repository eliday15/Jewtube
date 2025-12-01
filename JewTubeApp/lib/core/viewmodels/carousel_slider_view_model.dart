import 'package:carousel_slider/carousel_controller.dart';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/cupertino.dart';
import 'package:flutter/foundation.dart';
import 'package:jewtubefirestore/core/enum/ad_type.dart';
import 'package:jewtubefirestore/core/enum/extension.dart';
import 'package:jewtubefirestore/core/enum/uploadFileType.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/model/ad_model.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';
import 'package:jewtubefirestore/core/repositories/api_ad_repository.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/utils/locator.dart';

class CarouselSliderViewModel extends BaseModel {
  CarouselSliderController? carouselController;
  List<AdModel> imageAdsList = [];
  List<AdModel> videoAdsList = [];
  List<AdModel> allAdsList = [];
  int currentIndex = 0;
  final _adRepository = locator<AdApiRepository>();

  //Ad creation variables
  PlatformFile? profileImageFile;
  String? selectedAdType;

  changeIndex(int index) {
    currentIndex = index;
    setState(ViewState.Idle);
  }

  /// Get carousel ads for home screen (from Laravel API)
  getAllCarouselImages() async {
    try {
      imageAdsList = await _adRepository.getCarouselAds(limit: 10);
      if (imageAdsList.isNotEmpty) {
        setState(ViewState.Idle);
      }
    } catch (e) {
      print('Failed to load carousel ads: $e');
      imageAdsList = [];
      setState(ViewState.Idle);
    }
  }

  /// Get video ads (from Laravel API)
  getAllVideos() async {
    try {
      videoAdsList = await _adRepository.getVideoAds(page: 1, perPage: 20);
      if (videoAdsList.isNotEmpty) {
        setState(ViewState.Idle);
      }
    } catch (e) {
      print('Failed to load video ads: $e');
      videoAdsList = [];
      setState(ViewState.Idle);
    }
  }

  /// Get all ads for admin screen (from Laravel API)
  Future<void> getAllAds({
    String filter = 'all',
    String sortBy = 'created_at',
    int page = 1,
  }) async {
    try {
      final result = await _adRepository.getAllAdsAdmin(
        filter: filter,
        sortBy: sortBy,
        page: page,
        perPage: 20,
      );

      allAdsList = result['ads'] as List<AdModel>;

      // Also populate filtered lists for backward compatibility
      imageAdsList = allAdsList.where((ad) => !ad.isVideo).toList();
      videoAdsList = allAdsList.where((ad) => ad.isVideo).toList();

      setState(ViewState.Idle);
    } catch (e) {
      print('Failed to load all ads: $e');
      allAdsList = [];
      setState(ViewState.Idle);
    }
  }

  /// ****** Ad creation Start *****
  void selectAdType(String? value) {
    selectedAdType = value;
    setState(ViewState.Idle);
  }

  Future<void> createAd(
    context, {
    required String adTitle,
    required String adLink,
    required String? selectedMediaType,
  }) async {
    setState(ViewState.Busy);

    // TODO: Implement file upload to AWS S3 directly from client
    // For now, this functionality is disabled until we implement:
    // 1. AWS S3 upload from Flutter
    // 2. API endpoint to create ad with uploaded URLs

    try {
      // Upload to AWS S3 (needs implementation)
      String? downloadUrl;
      String videoThumbnailUrl = '';

      // Placeholder - need to implement AWS S3 upload
      if (selectedMediaType == "Image") {
        // TODO: Upload image to S3 and get URL
        downloadUrl = null; // Placeholder
      } else if (selectedMediaType == "Video") {
        // TODO: Generate thumbnail and upload both to S3
        final thumbnail = await Methods.generateVideoThumbnail(profileImageFile!.path!);
        final thumbnailPath = await Methods.saveFileToDisk(thumbnail!, 'thumbnail');
        // Upload thumbnail and video to S3
        videoThumbnailUrl = ''; // Placeholder
        downloadUrl = null; // Placeholder
      }

      if (downloadUrl != null) {
        // Create ad via API
        final adModel = await _adRepository.createAd(
          title: adTitle,
          imageUrl: selectedMediaType == "Image" ? downloadUrl : videoThumbnailUrl,
          videoUrl: selectedMediaType == "Video" ? downloadUrl : null,
          isVideo: selectedMediaType == "Video",
          linkUrl: adLink,
          adType: selectedAdType!,
        );

        if (adModel != null) {
          allAdsList.add(adModel);
          if (adModel.isVideo) {
            videoAdsList.add(adModel);
          } else {
            imageAdsList.add(adModel);
          }
          Methods.showToast(message: 'Ad created successfully');
        } else {
          Methods.showToast(message: 'Failed to create ad');
        }
      } else {
        Methods.showToast(message: 'Failed to upload file');
      }
    } catch (e) {
      debugPrint('Error creating ad: $e');
      Methods.showToast(message: 'Failed to add Ad: $e');
    }

    setState(ViewState.Idle);
    return;
  }

  /// Record ad impression (Laravel API)
  Future<void> incrementAdImpression(String adID) async {
    try {
      await _adRepository.recordImpression(adID);
    } catch (e) {
      print('Failed to record ad impression: $e');
    }
  }

  /// Record ad click (Laravel API)
  Future<void> incrementAdClick(String adID) async {
    try {
      await _adRepository.recordClick(adID);
    } catch (e) {
      print('Failed to record ad click: $e');
    }
  }

  /// Delete ad (Laravel API)
  deleteAd(context, {required AdModel adModel}) async {
    try {
      final success = await _adRepository.deleteAd(adModel.id!);
      if (success) {
        debugPrint('before Deleted');

        // Remove from all lists
        allAdsList.removeWhere((ad) => ad.id == adModel.id);
        imageAdsList.removeWhere((ad) => ad.id == adModel.id);
        videoAdsList.removeWhere((ad) => ad.id == adModel.id);

        debugPrint('Deleted');
        setState(ViewState.Idle);
      } else {
        Methods.showToast(message: 'Failed to delete ad');
      }
    } catch (e) {
      print('Failed to delete ad: $e');
      Methods.showToast(message: 'Failed to delete ad: $e');
    }
  }

  String? selectedFilter;
  String? selectedOrderBy;

  void applyFilter(String? filter) {
    selectedFilter = filter;
    notifyListeners(); // Notify listeners to update the UI

    // Reload ads with new filter
    _reloadAdsWithFilters();
  }

  void applyOrderBy(String? orderBy) {
    selectedOrderBy = orderBy;
    notifyListeners(); // Notify listeners to update the UI

    // Reload ads with new sorting
    _reloadAdsWithFilters();
  }

  /// Reload ads with current filters (replaces Firestore query)
  Future<void> _reloadAdsWithFilters() async {
    String filter = 'all';
    if (selectedFilter == 'Video') {
      filter = 'video';
    } else if (selectedFilter == 'Image') {
      filter = 'image';
    }

    String sortBy = 'created_at';
    if (selectedOrderBy == 'Impressions') {
      sortBy = 'impressions';
    } else if (selectedOrderBy == 'Clicks') {
      sortBy = 'clicks';
    }

    await getAllAds(filter: filter, sortBy: sortBy);
  }

  /// ****** Ad creation End *****
}
