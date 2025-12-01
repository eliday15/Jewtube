class Course {
  final int? id;
  final String title;
  final double price;
  final String thumbnailPath;
  final String? thumbnailUrl;
  final String insideThumbnailPath;
  final String? insideThumbnailUrl;
  final String trailerPath;
  final String? description;
  final bool published;
  final String? episodeOrder;
  final int categoryId;
  bool purchased;

  Course({
    this.id,
    required this.title,
    required this.price,
    required this.thumbnailPath,
    required this.thumbnailUrl,
    required this.insideThumbnailPath,
    required this.insideThumbnailUrl,
    required this.trailerPath,
    required this.description,
    required this.published,
    this.episodeOrder,
    required this.categoryId,
    required this.purchased,
  });

  factory Course.fromMap(Map<String, dynamic> map) {
    return Course(
      id: map['id'],
      title: map['title'],
      price: double.parse(map['price'].toString()),
      thumbnailPath: map['thumbnail_path'] ?? '',
      thumbnailUrl: map['thumbnailUrl'] ?? map['thumbnail_url'], // Support both API response formats
      insideThumbnailPath: map['inside_thumbnail_path'] ?? '',
      insideThumbnailUrl: map['insideThumbnailUrl'] ?? map['inside_thumbnail_url'],
      trailerPath: map['trailer_path'] ?? '',
      description: map['description'],
      published: map['published'] == 1 || map['published'] == true,
      episodeOrder: map['episode_order'],
      categoryId: map['category_id'],
      purchased: map['purchased'] == 1 || map['purchased'] == true,
    );
  }

  Map<String, dynamic> toMap() {
    return {
      'id': id,
      'title': title,
      'price': price,
      'thumbnail_path': thumbnailPath,
      'thumbnail_url': thumbnailUrl,
      'inside_thumbnail_path': insideThumbnailPath,
      'inside_thumbnail_url': insideThumbnailUrl,
      'trailer_path': trailerPath,
      'description': description,
      'published': published ? 1 : 0,
      'episode_order': episodeOrder,
      'category_id': categoryId,
      'purchased': purchased ? 1 : 0
    };
  }
}
