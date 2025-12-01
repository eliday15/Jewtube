class CourseCategory {
  final int? id;
  final String name;
  final bool enabled;

  CourseCategory({
    this.id,
    required this.name,
    required this.enabled,
  });

  factory CourseCategory.fromMap(Map<String, dynamic> map) {
    return CourseCategory(
      id: map['id'],
      name: map['name'],
      enabled: map['enabled'] == 1,
    );
  }

  Map<String, dynamic> toMap() {
    return {
      'id': id,
      'name': name,
      'enabled': enabled ? 1 : 0,
    };
  }
}
