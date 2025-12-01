import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/report.dart';
import 'package:jewtubefirestore/core/repositories/i_video_repository.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';

abstract class BaseReportRepository {
  Future<void> markReportResolved(Report report, String appUserID);
  Future<void> deleteReportedVideo(Report report, String appUserID);
}

class ReportRepository extends BaseReportRepository {
  final IVideoRepository _videoRepository = locator<IVideoRepository>();
  final ApiService _apiService = locator<ApiService>();

  @override
  Future<void> deleteReportedVideo(Report report, String appUserID) async {
    try {
      // Delete the video via API
      await _videoRepository.deleteVideo(report.video.id!);

      // Mark report as resolved
      await markReportResolved(report, appUserID);
    } catch (e) {
      debugPrint('deleteReportedVideo error: ${e.toString()}');
      rethrow;
    }
  }

  @override
  Future<void> markReportResolved(Report report, String appUserID) async {
    try {
      // Update report status via API
      await _apiService.dio.put(
        '/reports/${report.id}',
        data: {
          'status': 'resolved',
          'resolvedBy': appUserID,
        },
      );
    } catch (e) {
      debugPrint('markReportResolved error: ${e.toString()}');
      rethrow;
    }
  }
}
