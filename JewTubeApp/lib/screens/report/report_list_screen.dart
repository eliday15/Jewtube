import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/repositories/api_report_repository.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/customalertdialog.dart';
import 'package:jewtubefirestore/widgets/status_container_widget.dart';
import 'package:jewtubefirestore/widgets/recommended_video_thumbnail.dart';
import 'package:jiffy/jiffy.dart';

class ReportListScreen extends StatefulWidget {
  const ReportListScreen({super.key});

  @override
  State<ReportListScreen> createState() => _ReportListScreenState();
}

class _ReportListScreenState extends State<ReportListScreen> {
  final ApiReportRepository _reportRepository = locator<ApiReportRepository>();

  List<ReportWithData> _reports = [];
  bool _isLoading = false;
  bool _hasMore = true;
  int _currentPage = 1;
  final int _perPage = 20;

  String _selectedStatus = 'pending'; // 'pending', 'resolved', 'all'

  final ScrollController _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    _loadReports();
    _scrollController.addListener(_onScroll);
  }

  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >=
        _scrollController.position.maxScrollExtent - 200) {
      if (!_isLoading && _hasMore) {
        _loadMoreReports();
      }
    }
  }

  Future<void> _loadReports() async {
    if (_isLoading) return;

    setState(() {
      _isLoading = true;
      _currentPage = 1;
    });

    try {
      final result = await _reportRepository.getAllReports(
        status: _selectedStatus == 'all' ? null : _selectedStatus,
        page: 1,
        perPage: _perPage,
      );

      final reportsData = result['reports'] as List;
      final pagination = result['pagination'] as Map<String, dynamic>;

      // Parse reports from API response
      final reportsWithData = reportsData.map((reportJson) {
        return ReportWithData.fromJson(reportJson);
      }).toList();

      setState(() {
        _reports = reportsWithData;
        _hasMore = pagination['current_page'] < pagination['last_page'];
        _isLoading = false;
      });
    } catch (e) {
      setState(() {
        _isLoading = false;
      });
      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to load reports: $e');
      }
    }
  }

  Future<void> _loadMoreReports() async {
    if (_isLoading || !_hasMore) return;

    setState(() {
      _isLoading = true;
    });

    try {
      final result = await _reportRepository.getAllReports(
        status: _selectedStatus == 'all' ? null : _selectedStatus,
        page: _currentPage + 1,
        perPage: _perPage,
      );

      final reportsData = result['reports'] as List;
      final pagination = result['pagination'] as Map<String, dynamic>;

      // Parse reports from API response
      final reportsWithData = reportsData.map((reportJson) {
        return ReportWithData.fromJson(reportJson);
      }).toList();

      setState(() {
        _reports.addAll(reportsWithData);
        _currentPage = pagination['current_page'];
        _hasMore = pagination['current_page'] < pagination['last_page'];
        _isLoading = false;
      });
    } catch (e) {
      setState(() {
        _isLoading = false;
      });
      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to load more reports: $e');
      }
    }
  }

  void _applyFilter(String status) {
    setState(() {
      _selectedStatus = status;
    });
    _loadReports();
  }

  Future<void> _deleteReportedVideo(ReportWithData report) async {
    try {
      // Show loading indicator
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => const Center(child: CircularProgressIndicator()),
      );

      final result = await _reportRepository.deleteReportedVideo(report.id);

      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (result['success'] == true) {
        // Remove report from list
        setState(() {
          _reports.removeWhere((r) => r.id == report.id);
        });

        if (mounted) {
          Methods.showSnackbar(
            context,
            message: result['message'] ?? 'Video deleted successfully',
          );
        }
      } else {
        if (mounted) {
          Methods.showSnackbar(
            context,
            message: result['error'] ?? 'Failed to delete video',
          );
        }
      }
    } catch (e) {
      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to delete video: $e');
      }
    }
  }

  Future<void> _resolveReport(ReportWithData report) async {
    try {
      // Show loading indicator
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => const Center(child: CircularProgressIndicator()),
      );

      final result = await _reportRepository.resolveReport(report.id);

      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (result['success'] == true) {
        // Remove report from list if status filter is active
        if (_selectedStatus != 'all') {
          setState(() {
            _reports.removeWhere((r) => r.id == report.id);
          });
        } else {
          // Update status in list
          setState(() {
            final index = _reports.indexWhere((r) => r.id == report.id);
            if (index != -1) {
              _reports[index] = _reports[index].copyWith(status: 'resolved');
            }
          });
        }

        if (mounted) {
          Methods.showSnackbar(
            context,
            message: result['message'] ?? 'Report marked as resolved',
          );
        }
      } else {
        if (mounted) {
          Methods.showSnackbar(
            context,
            message: result['error'] ?? 'Failed to resolve report',
          );
        }
      }
    } catch (e) {
      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to resolve report: $e');
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: Theme.of(context).scaffoldBackgroundColor,
        leading:
            BackButton(color: Theme.of(context).textTheme.titleMedium?.color),
        elevation: kAppBarElevation,
        title: Text(
          'Reports',
          style:
              TextStyle(color: Theme.of(context).textTheme.titleMedium?.color),
        ),
      ),
      body: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 24),
        child: Column(
          children: [
            SizedBox(height: 16.0),
            Row(
              children: [
                StatusContainer(
                  text: 'Pending',
                  textColor: _selectedStatus == 'pending'
                      ? Colors.white
                      : Colors.black,
                  backgroundColor: _selectedStatus == 'pending'
                      ? MyColors.primaryColor
                      : MyColors.lightGreyColor,
                  fontSize: 12.0,
                  onTap: () => _applyFilter('pending'),
                ),
                SizedBox(width: 16.0),
                StatusContainer(
                  text: 'Resolved',
                  textColor: _selectedStatus == 'resolved'
                      ? Colors.white
                      : Colors.black,
                  backgroundColor: _selectedStatus == 'resolved'
                      ? MyColors.primaryColor
                      : MyColors.lightGreyColor,
                  fontSize: 16.0,
                  onTap: () => _applyFilter('resolved'),
                ),
                SizedBox(width: 16.0),
                StatusContainer(
                  text: 'All',
                  textColor: _selectedStatus == 'all'
                      ? Colors.white
                      : Colors.black,
                  backgroundColor: _selectedStatus == 'all'
                      ? MyColors.primaryColor
                      : MyColors.lightGreyColor,
                  fontSize: 16.0,
                  onTap: () => _applyFilter('all'),
                ),
              ],
            ),
            SizedBox(height: 16.0),
            Expanded(
              child: RefreshIndicator(
                onRefresh: _loadReports,
                child: _reports.isEmpty && !_isLoading
                    ? Center(
                        child: Text(
                          'No reports found',
                          style: TextStyle(
                            fontSize: 16,
                            color: Theme.of(context).textTheme.bodyLarge?.color,
                          ),
                        ),
                      )
                    : ListView.builder(
                        controller: _scrollController,
                        padding: const EdgeInsets.only(top: 12.0, bottom: 64),
                        itemCount: _reports.length + (_hasMore ? 1 : 0),
                        itemBuilder: (context, index) {
                          // Show loading indicator at bottom
                          if (index == _reports.length) {
                            return const Center(
                              child: Padding(
                                padding: EdgeInsets.all(16.0),
                                child: CircularProgressIndicator(),
                              ),
                            );
                          }

                          final report = _reports[index];
                          return Padding(
                            padding: const EdgeInsets.only(bottom: 24.0),
                            child: ReportListTile(
                              report,
                              onDelete: () => _showDeleteDialog(report),
                              onResolve: () => _resolveReport(report),
                            ),
                          );
                        },
                      ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _showDeleteDialog(ReportWithData report) {
    Methods.showAlertDialog(
      context: context,
      dialog: CustomAlertDialog(
        content: 'Are you sure you want to delete this video?',
        onConfirmClick: () => _deleteReportedVideo(report),
      ),
    );
  }
}

/// Helper class to hold report with associated data from API
class ReportWithData {
  final int id;
  final String reason;
  final String? description;
  final String status;
  final DateTime reportedAt;
  final String reporterName;
  final Video? video;
  final Channel? channel;

  ReportWithData({
    required this.id,
    required this.reason,
    this.description,
    required this.status,
    required this.reportedAt,
    required this.reporterName,
    this.video,
    this.channel,
  });

  factory ReportWithData.fromJson(Map<String, dynamic> json) {
    return ReportWithData(
      id: json['id'] as int,
      reason: json['reason'] as String,
      description: json['description'] as String?,
      status: json['status'] as String,
      reportedAt: DateTime.parse(json['created_at'] as String),
      reporterName: json['reported_by']?['name'] ?? 'Anonymous',
      video: json['video'] != null ? Video.fromApi(json['video']) : null,
      channel: json['video']?['channel'] != null
          ? Channel.fromApi(json['video']['channel'])
          : null,
    );
  }

  ReportWithData copyWith({
    int? id,
    String? reason,
    String? description,
    String? status,
    DateTime? reportedAt,
    String? reporterName,
    Video? video,
    Channel? channel,
  }) {
    return ReportWithData(
      id: id ?? this.id,
      reason: reason ?? this.reason,
      description: description ?? this.description,
      status: status ?? this.status,
      reportedAt: reportedAt ?? this.reportedAt,
      reporterName: reporterName ?? this.reporterName,
      video: video ?? this.video,
      channel: channel ?? this.channel,
    );
  }
}

class ReportListTile extends StatelessWidget {
  final ReportWithData report;
  final VoidCallback? onDelete;
  final VoidCallback? onResolve;

  const ReportListTile(this.report, {this.onDelete, this.onResolve, super.key});

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        color: Theme.of(context).scaffoldBackgroundColor,
        borderRadius: BorderRadius.all(Radius.circular(12)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withAlpha(20),
            spreadRadius: 2,
            blurRadius: 4,
          ),
        ],
      ),
      child: Padding(
        padding: const EdgeInsets.all(12.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // report status -------- dateTime
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                //
                Text(
                  report.status.toUpperCase(),
                  style: TextStyle(
                    color: report.status == 'pending'
                        ? Colors.orange
                        : report.status == 'resolved'
                            ? Colors.green
                            : MyColors.primaryColor,
                  ),
                ),
                //
                Text(
                  Jiffy.parse(report.reportedAt.toString()).fromNow(),
                  style: TextStyle(color: MyColors.greyColor),
                ),
              ],
            ),
            // reason text
            Padding(
              padding: const EdgeInsets.only(top: 12),
              child: Text(
                report.reason,
                style: TextStyle(fontSize: 18.0),
              ),
            ),

            // Description if available
            if (report.description != null && report.description!.isNotEmpty)
              Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Text(
                  report.description!,
                  style: TextStyle(fontSize: 14.0, color: MyColors.greyColor),
                ),
              ),

            //
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                //
                Text(
                  'Reported by ${report.reporterName}',
                  style: TextStyle(color: MyColors.greyColor),
                ),
                //
                if (report.channel != null)
                  TextButton(
                    onPressed: () {
                      moveToChannelPage(context, channel: report.channel!);
                    },
                    child: Text(
                      'View Channel',
                      style: TextStyle(color: MyColors.primaryColor),
                    ),
                  ),
              ],
            ),
            //
            if (report.video != null && report.channel != null)
              VideoItemWidget3(
                video: report.video!,
                channel: report.channel!,
                showIconMore: false,
                margin: EdgeInsets.zero,
              ),

            // Show message if video is not available
            if (report.video == null)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 12.0),
                child: Text(
                  'Video not available (may have been deleted)',
                  style: TextStyle(
                    color: MyColors.greyColor,
                    fontStyle: FontStyle.italic,
                  ),
                ),
              ),

            //
            if (report.status == 'pending')
              Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Expanded(
                    child: TextButton(
                      onPressed: onDelete,
                      style: TextButton.styleFrom(
                        minimumSize: Size(double.infinity, 40),
                        backgroundColor: MyColors.primaryColor,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(8),
                        ),
                      ),
                      child: Text(
                        'DELETE',
                        style: TextStyle(color: Colors.white),
                      ),
                    ),
                  ),
                  SizedBox(width: 12),
                  Expanded(
                    child: TextButton(
                      onPressed: onResolve,
                      style: TextButton.styleFrom(
                        minimumSize: Size(double.infinity, 40),
                        side: BorderSide(color: MyColors.primaryColor),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(8),
                        ),
                      ),
                      child: Text(
                        'CLEAN',
                        style: TextStyle(color: MyColors.primaryColor),
                      ),
                    ),
                  ),
                ],
              ),
          ],
        ),
      ),
    );
  }
}
