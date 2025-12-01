import 'dart:math';
import 'package:jewtubefirestore/core/repositories/i_video_repository.dart';
import 'package:jewtubefirestore/core/services/shared_pref_service.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import '../../utils/appdata.dart';
import '../../utils/aws_path.dart';
import '../model/video.dart';

class RecommendationService {
  final IVideoRepository _videoRepository = locator<IVideoRepository>();

  RecommendationService._privateConstructor();

  static final RecommendationService instance = RecommendationService._privateConstructor();

  Future<List<Video>> recommendVideos({String? category, int startIndex = 0, bool orderByDate = false}) async {
    final selectedLanguages = SharedPreferencesService.instance.languageFilter;

    List<Video> allVideos = await loadAllVideos(selectedLanguages, category, startIndex, orderByDate);

    // Only shuffle if not ordering by date
    if (!orderByDate) {
      allVideos.shuffle(); // Shuffle the final list for added randomness
    }

    return allVideos;
  }

  Future<List<Video>> loadAllVideos(List<String> selectedLanguages, String? category, int? startIndex, bool orderByDate) async {
    List<Video> videosList = [];

    try {
      // Calculate page number from startIndex
      int page = startIndex != null && startIndex > 0 ? (startIndex ~/ 30) + 1 : 1;

      // Use appropriate API endpoint based on filters
      if (category != null) {
        // Get videos by category
        final response = await _videoRepository.getVideosByCategory(
          category,
          page: page,
          perPage: 30,
        );
        videosList = response.items;
      } else if (orderByDate) {
        // Get recent videos ordered by date
        final response = await _videoRepository.getHomeVideos(
          page: page,
          perPage: 30,
          random: false, // Don't randomize, order by date
        );
        videosList = response.items;
      } else {
        // Get random videos (default behavior)
        final response = await _videoRepository.getHomeVideos(
          page: page,
          perPage: 30,
          random: true, // Randomize
        );
        videosList = response.items;
      }

      // Filter by language if needed (backend may not support this yet)
      if (!selectedLanguages.contains('All') && selectedLanguages.isNotEmpty) {
        videosList = videosList.where((video) =>
          selectedLanguages.contains(video.language)
        ).toList();
      }

      // Filter out invalid videos
      videosList = videosList.where((video) => video.isValid).toList();

    } catch (e) {
      print('Error al obtener los videos: $e');
      rethrow;
    }

    return videosList;
  }

}
