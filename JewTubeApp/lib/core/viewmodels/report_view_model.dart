import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/report.dart';
import 'package:jewtubefirestore/core/model/user.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';
import 'package:jewtubefirestore/core/services/report_repoistory.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:provider/provider.dart';

class ReportViewModel extends BaseModel {
  ReportStatus reportStatus = ReportStatus.active;
  int selectedFilterModeIndex = 0;

  // database
  final reportRep = ReportRepository();

  // TODO: Replace with report repository query
  // This should be replaced with API call for filtered reports
  // Example: _reportRepository.getReports(status: reportStatus, page, perPage)
  // For now, this getter is disabled
  dynamic get queryReports {
    debugPrint('queryReports needs report repository implementation with status: $reportStatus');
    return null;
  }

  void applyFilter(ReportStatus reportStatus) {
    this.reportStatus = reportStatus;
    notifyListeners();
  }

  void deleteReportedVideo(context, Report report) async {
    try {
      final appUser = Provider.of<AppUser>(context, listen: false);
      await reportRep.deleteReportedVideo(report, appUser.userId!);

      Methods.showSnackbar(context, message: 'Video get deleted successfully');

      Navigator.pop(context);
    } catch (e) {
      debugPrint('deleteReportedVideo Exc: ${e.toString()}');
    }
  }

  void markReportAsResolved(context, Report report) async {
    try {
      final appUser = Provider.of<AppUser>(context, listen: false);
      await reportRep.markReportResolved(report, appUser.userId!);

      Methods.showSnackbar(context, message: 'Report marked as resolved');
    } catch (e) {
      debugPrint('deleteReportedVideo Exc: ${e.toString()}');

      Methods.showSnackbar(context,
          message: 'Failed to mark report successfull');
    }
  }
}
