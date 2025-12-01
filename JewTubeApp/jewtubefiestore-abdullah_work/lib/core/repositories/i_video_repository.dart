import '../model/video.dart';
import '../services/api_service.dart';

/// Interface for video data operations
/// Abstracts the data source (Firebase vs REST API)
abstract class IVideoRepository {
  /// Get home feed videos (paginated)
  /// Set [random] to true for randomized content discovery
  Future<PaginatedApiResponse<Video>> getHomeVideos({
    int page = 1,
    int perPage = 20,
    bool random = true, // Default to random for varied content
  });

  /// Get trending videos sorted by view count (paginated)
  Future<PaginatedApiResponse<Video>> getTrendingVideos({
    int page = 1,
    int perPage = 20,
  });

  /// Search videos by query (paginated)
  Future<PaginatedApiResponse<Video>> searchVideos(
    String query, {
    int page = 1,
    int perPage = 20,
    String? categoryId,
    bool? audioOnly,
  });

  /// Get video by ID
  Future<Video> getVideoById(String id);

  /// Get videos by category (paginated)
  Future<PaginatedApiResponse<Video>> getVideosByCategory(
    String categoryId, {
    int page = 1,
    int perPage = 20,
  });

  /// Increment video view count
  Future<void> incrementView(String videoId);

  /// Toggle like status for a video
  /// Returns the new like status (true = liked, false = unliked)
  Future<bool> toggleLike(String videoId);

  /// Get user's liked videos (paginated)
  Future<PaginatedApiResponse<Video>> getLikedVideos({
    int page = 1,
    int perPage = 20,
  });

  /// Get user's watch history (paginated)
  Future<PaginatedApiResponse<Video>> getWatchHistory({
    int page = 1,
    int perPage = 20,
  });

  /// Remove video from watch history
  Future<bool> removeFromWatchHistory(String videoId);

  /// Delete a video (admin only)
  Future<void> deleteVideo(String videoId);
}
