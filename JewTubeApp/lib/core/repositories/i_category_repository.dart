import '../model/category.dart' as model;
import '../model/video.dart';
import '../services/api_service.dart';

/// Interface for category data operations
/// Abstracts the data source (Firebase vs REST API)
abstract class ICategoryRepository {
  /// Get all categories
  Future<List<model.Category>> getCategories();

  /// Get category by ID
  Future<model.Category> getCategoryById(String id);

  /// Get videos by category (paginated)
  Future<PaginatedApiResponse<Video>> getVideosByCategory(
    String categoryId, {
    int page = 1,
    int perPage = 20,
  });

  /// Delete a category (admin only)
  Future<void> deleteCategory(String categoryId);
}
