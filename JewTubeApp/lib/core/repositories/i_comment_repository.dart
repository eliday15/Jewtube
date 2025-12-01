import 'package:jewtubefirestore/core/model/comment.dart';

/// Repository interface for comment operations
/// Defines all comment-related data operations for the app
abstract class ICommentRepository {
  /// Get all comments for a video (paginated)
  /// Returns list of top-level comments (excluding replies)
  Future<CommentsResponse> getCommentsForVideo(
    String videoId, {
    int page = 1,
    int perPage = 20,
  });

  /// Get replies for a specific comment (paginated)
  Future<CommentsResponse> getRepliesForComment(
    String commentId, {
    int page = 1,
    int perPage = 20,
  });

  /// Post a new comment on a video
  /// Returns the created comment
  Future<Comment> createComment({
    required String videoId,
    required String commentText,
  });

  /// Reply to an existing comment
  /// Returns the created reply
  Future<Comment> replyToComment({
    required String commentId,
    required String commentText,
  });

  /// Update an existing comment (owner only)
  /// Returns the updated comment
  Future<Comment> updateComment({
    required String commentId,
    required String commentText,
  });

  /// Delete a comment (owner or video owner only)
  /// Returns true if successful
  Future<bool> deleteComment(String commentId);

  /// Toggle like/unlike on a comment
  /// Returns the new like state and count
  Future<LikeResponse> toggleLike(String commentId);

  /// Get list of users who liked a comment (paginated)
  Future<LikesResponse> getLikesForComment(
    String commentId, {
    int page = 1,
    int perPage = 20,
  });
}

/// Response object for paginated comments
class CommentsResponse {
  final List<Comment> items;
  final int currentPage;
  final int perPage;
  final int total;
  final int lastPage;
  final bool hasMore;

  CommentsResponse({
    required this.items,
    required this.currentPage,
    required this.perPage,
    required this.total,
    required this.lastPage,
    required this.hasMore,
  });

  factory CommentsResponse.fromJson(Map<String, dynamic> json) {
    final data = json['data'] as List;
    final pagination = json['pagination'] as Map<String, dynamic>;

    return CommentsResponse(
      items: data.map((item) => Comment.fromJson(item)).toList(),
      currentPage: pagination['current_page'] as int,
      perPage: pagination['per_page'] as int,
      total: pagination['total'] as int,
      lastPage: pagination['last_page'] as int,
      hasMore: pagination['has_more'] as bool,
    );
  }
}

/// Response object for like operations
class LikeResponse {
  final bool isLiked;
  final int likeCount;

  LikeResponse({
    required this.isLiked,
    required this.likeCount,
  });

  factory LikeResponse.fromJson(Map<String, dynamic> json) {
    return LikeResponse(
      isLiked: json['is_liked'] as bool,
      likeCount: json['like_count'] as int,
    );
  }
}

/// Response object for likes list
class LikesResponse {
  final List<CommentLikeUser> items;
  final int currentPage;
  final int perPage;
  final int total;
  final int lastPage;
  final bool hasMore;

  LikesResponse({
    required this.items,
    required this.currentPage,
    required this.perPage,
    required this.total,
    required this.lastPage,
    required this.hasMore,
  });

  factory LikesResponse.fromJson(Map<String, dynamic> json) {
    final data = json['data'] as List;
    final pagination = json['pagination'] as Map<String, dynamic>;

    return LikesResponse(
      items: data.map((item) => CommentLikeUser.fromJson(item)).toList(),
      currentPage: pagination['current_page'] as int,
      perPage: pagination['per_page'] as int,
      total: pagination['total'] as int,
      lastPage: pagination['last_page'] as int,
      hasMore: pagination['has_more'] as bool,
    );
  }
}

/// User who liked a comment
class CommentLikeUser {
  final String id;
  final String name;
  final String? avatarUrl;
  final String likedAt;

  CommentLikeUser({
    required this.id,
    required this.name,
    this.avatarUrl,
    required this.likedAt,
  });

  factory CommentLikeUser.fromJson(Map<String, dynamic> json) {
    return CommentLikeUser(
      id: json['id'] as String,
      name: json['name'] as String,
      avatarUrl: json['avatar_url'] as String?,
      likedAt: json['liked_at'] as String,
    );
  }
}
