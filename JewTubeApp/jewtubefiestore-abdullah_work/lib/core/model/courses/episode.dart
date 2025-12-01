class Episode {
  final int? id;
  final int courseId;
  final String title;
  final String thumbnailPath;
  final String? thumbnailUrl;
  final String videoPath;
  final int duration;
  final String description;

  Episode({
    this.id,
    required this.courseId,
    required this.title,
    required this.thumbnailPath,
    required this.thumbnailUrl,
    required this.videoPath,
    required this.duration,
    required this.description,
  });

  factory Episode.fromMap(Map<String, dynamic> map) {
    return Episode(
      id: map['id'],
      courseId: map['course_id'],
      title: map['title'],
      thumbnailPath: map['thumbnail_path'] ?? '',
      thumbnailUrl: map['thumbnailUrl'] ?? map['thumbnail_url'], // Support both API response formats
      videoPath: map['video_path'] ?? '',
      duration: map['duration'] is int ? map['duration'] : int.parse(map['duration'].toString()),
      description: map['description'] ?? '',
    );
  }

  Map<String, dynamic> toMap() {
    return {
      'id': id,
      'course_id': courseId,
      'title': title,
      'thumbnail_path': thumbnailPath,
      'thumbnail_url': thumbnailUrl,
      'video_path': videoPath,
      'duration': duration,
      'description': description,
    };
  }
}
