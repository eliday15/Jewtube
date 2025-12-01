
class Category {
  String? id;
  String categoryName;
  String? imageUrl;
  int? totalVideos = 0;

  Category({
    this.id,
    required this.categoryName,
    this.imageUrl,
    this.totalVideos,
  });

  Map<String, dynamic> toMap() {
    return {
      'id': id,
      'categoryName': categoryName,
      'imageUrl': imageUrl ?? '',
      'totalVideos': totalVideos,
    };
  }

  /// Factory constructor for API responses
  factory Category.fromJson(Map<String, dynamic> json) {
    return Category(
      id: json['firebase_id'] ?? json['id'],
      categoryName: json['name'] ?? '',
      imageUrl: json['image_url'],
      totalVideos: json['video_count'] ?? 0,
    );
  }
}
