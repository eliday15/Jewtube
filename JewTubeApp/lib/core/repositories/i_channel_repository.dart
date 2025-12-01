import '../model/channel.dart';
import '../model/video.dart';
import '../services/api_service.dart';

/// Response from subscription toggle operation
class SubscriptionResponse {
  final bool isSubscribed;
  final int subscriberCount;

  SubscriptionResponse({
    required this.isSubscribed,
    required this.subscriberCount,
  });
}

/// Interface for channel data operations
/// Abstracts the data source (Firebase vs REST API)
abstract class IChannelRepository {
  /// Get all approved channels (paginated)
  Future<PaginatedApiResponse<Channel>> getChannels({
    int page = 1,
    int perPage = 20,
  });

  /// Search channels by name (paginated)
  Future<PaginatedApiResponse<Channel>> searchChannels(
    String query, {
    int page = 1,
    int perPage = 20,
  });

  /// Get channel by ID
  Future<Channel> getChannelById(String id);

  /// Get videos from a specific channel (paginated)
  Future<PaginatedApiResponse<Video>> getChannelVideos(
    String channelId, {
    int page = 1,
    int perPage = 20,
  });

  /// Toggle subscription status for a channel
  /// Returns SubscriptionResponse with new subscription status and updated subscriber count
  Future<SubscriptionResponse> toggleSubscription(String channelId);

  /// Get user's subscribed channels (paginated)
  Future<PaginatedApiResponse<Channel>> getSubscriptions({
    int page = 1,
    int perPage = 20,
  });

  /// Get videos from subscribed channels (subscription feed)
  Future<PaginatedApiResponse<Video>> getSubscriptionFeed({
    int page = 1,
    int perPage = 20,
  });

  /// Create a new channel
  /// Returns the created channel
  Future<Channel> createChannel({
    required String channelName,
    String? description,
    String? avatarPath,
    String? bannerPath,
  });

  /// Get user's own channels (channels they own)
  /// Requires authentication
  Future<List<Channel>> getMyChannels();
}
