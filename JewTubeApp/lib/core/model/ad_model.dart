// ignore_for_file: public_member_api_docs, sort_constructors_first

import 'package:jewtubefirestore/core/enum/ad_type.dart';

class AdModel {
  final String? id;
  final String title;
  final String imageUrl;
  final String videoUrl;
  final bool isVideo;
  final String linkUrl;
  //enum
  final AdType adType;
  final DateTime? createdAt;

  // Stats
  final int impressions;
  final int clicks;

  const AdModel({
    required this.id,
    required this.title,
    required this.imageUrl,
    required this.videoUrl,
    required this.isVideo,
    required this.linkUrl,
    required this.adType,
    required this.createdAt,
    required this.impressions,
    required this.clicks,
    // this.reference,
  });

  Map<String, dynamic> toMap() {
    return {
      'id': id,
      'title': title,
      'imageUrl': imageUrl,
      'videoUrl': videoUrl,
      'isVideo': isVideo,
      'linkUrl': linkUrl,
      'adType': adTypeToString(adType),
      'createdAt': createdAt,
      'impressions': impressions,
      'clicks': clicks,
    };
  }


  /// Factory constructor for API JSON response (Laravel backend)
  factory AdModel.fromApi(Map<String, dynamic> json) {
    return AdModel(
      id: json['firebase_id']?.toString() ?? json['id']?.toString(),
      title: json['title']?.toString() ?? '',
      imageUrl: json['image_url']?.toString() ?? '',
      videoUrl: json['video_url']?.toString() ?? '',
      isVideo: json['is_video'] == true || json['is_video'] == 1,
      linkUrl: json['link_url']?.toString() ?? '',
      adType: adTypeFromString(json['ad_type']?.toString() ?? 'browser'),
      createdAt: json['created_at'] != null
          ? DateTime.parse(json['created_at'])
          : null,
      impressions: json['impression_count'] ?? 0,
      clicks: json['click_count'] ?? 0,
    );
  }

  AdModel copyWith({
    String? id,
    String? title,
    String? imageUrl,
    String? linkUrl,
    AdType? adType,
    DateTime? createdAt,
  }) {
    return AdModel(
      id: id ?? this.id,
      title: title ?? this.title,
      imageUrl: imageUrl ?? this.imageUrl,
      videoUrl: videoUrl,
      isVideo: isVideo,
      linkUrl: linkUrl ?? this.linkUrl,
      adType: adType ?? this.adType,
      createdAt: createdAt ?? this.createdAt,
      impressions: impressions,
      clicks: clicks,
    );
  }
}
