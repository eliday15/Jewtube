// ignore_for_file: public_member_api_docs, sort_constructors_first
import 'dart:convert';

import 'package:jewtubefirestore/core/model/user.dart';
import 'package:jewtubefirestore/core/model/video.dart';

enum ReportStatus { active, resolved }

ReportStatus reportStatusFromString(String value) {
  switch (value) {
    case 'active':
      return ReportStatus.active;
    default:
      return ReportStatus.resolved;
  }
}

class Report {
  final String id;
  final AppUser reportedBy;
  final Video video;
  final String reason;
  // enum
  final ReportStatus status;
  final DateTime reportedAt;
  Report({
    required this.id,
    required this.reportedBy,
    required this.video,
    required this.reason,
    required this.reportedAt,
    this.status = ReportStatus.active,
  });

  Report copyWith({
    String? id,
    AppUser? reportedBy,
    Video? video,
    String? reason,
    ReportStatus? status,
    DateTime? reportedAt,
  }) {
    return Report(
      id: id ?? this.id,
      reportedBy: reportedBy ?? this.reportedBy,
      video: video ?? this.video,
      reason: reason ?? this.reason,
      status: status ?? this.status,
      reportedAt: reportedAt ?? this.reportedAt,
    );
  }

  Map<String, dynamic> toMap() {
    return <String, dynamic>{
      'id': id,
      'reportedBy': reportedBy.basicInfoToMap(),
      'video': video.toJson(),
      'reason': reason,
      'status': status.name,
      'reportedAt': reportedAt,
    };
  }

  factory Report.fromMap(map) {
    return Report(
      id: map['id'] as String,
      reportedBy: AppUser.fromMap(map['reportedBy'] as Map<String, dynamic>),
      video: Video.fromJson(map['video'] as Map<String, dynamic>),
      reason: map['reason'] as String,
      status: reportStatusFromString(map['status']),
      reportedAt: map['reportedAt'].toDate(),
    );
  }

  String toJson() => json.encode(toMap());

  factory Report.fromJson(String source) =>
      Report.fromMap(json.decode(source) as Map<String, dynamic>);


  @override
  String toString() {
    return 'Report(id: $id, reportedBy: $reportedBy, video: $video, reason: $reason, status: $status, reportedAt: $reportedAt)';
  }

  @override
  bool operator ==(covariant Report other) {
    if (identical(this, other)) return true;

    return other.id == id &&
        other.reportedBy == reportedBy &&
        other.video == video &&
        other.reason == reason &&
        other.status == status &&
        other.reportedAt == reportedAt;
  }

  @override
  int get hashCode {
    return id.hashCode ^
        reportedBy.hashCode ^
        video.hashCode ^
        reason.hashCode ^
        status.hashCode ^
        reportedAt.hashCode;
  }
}
