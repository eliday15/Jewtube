import 'dart:async';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/channel_status.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/repositories/api_channel_repository.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/CustomAlertDialog.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/reject_channel_dialog.dart';
import 'package:jewtubefirestore/widgets/status_container_widget.dart';

import 'local_widgets/channel_list_tile.dart';

class ReviewChannelListAdminScreen extends StatefulWidget {
  @override
  State<ReviewChannelListAdminScreen> createState() =>
      _ReviewChannelListAdminScreenState();
}

class _ReviewChannelListAdminScreenState
    extends State<ReviewChannelListAdminScreen> {
  final ApiChannelRepository _channelRepository = locator<ApiChannelRepository>();

  List<Channel> _channels = [];
  bool _isLoading = false;
  bool _hasMore = true;
  int _currentPage = 1;
  final int _perPage = 20;

  ReviewStatus _selectedStatus = ReviewStatus.underreview;
  String _searchQuery = '';
  Timer? _searchDebounce;

  final ScrollController _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    _loadChannels();
    _scrollController.addListener(_onScroll);
  }

  @override
  void dispose() {
    _scrollController.dispose();
    _searchDebounce?.cancel();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >=
        _scrollController.position.maxScrollExtent - 200) {
      if (!_isLoading && _hasMore) {
        _loadMoreChannels();
      }
    }
  }

  /// Convert ReviewStatus enum to API status string
  String _statusToApiString(ReviewStatus status) {
    switch (status) {
      case ReviewStatus.underreview:
        return 'pending';
      case ReviewStatus.approved:
        return 'approved';
      case ReviewStatus.rejected:
        return 'rejected';
    }
  }

  Future<void> _loadChannels() async {
    if (_isLoading) return;

    setState(() {
      _isLoading = true;
      _currentPage = 1;
    });

    try {
      final result = await _channelRepository.getPendingChannels(
        status: _statusToApiString(_selectedStatus),
        search: _searchQuery.isNotEmpty ? _searchQuery : null,
        page: 1,
        perPage: _perPage,
      );

      final channels = result['channels'] as List<Channel>;
      final pagination = result['pagination'] as Map<String, dynamic>;

      setState(() {
        _channels = channels;
        _hasMore = pagination['current_page'] < pagination['last_page'];
        _isLoading = false;
      });
    } catch (e) {
      setState(() {
        _isLoading = false;
      });
      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to load channels: $e');
      }
    }
  }

  Future<void> _loadMoreChannels() async {
    if (_isLoading || !_hasMore) return;

    setState(() {
      _isLoading = true;
    });

    try {
      final result = await _channelRepository.getPendingChannels(
        status: _statusToApiString(_selectedStatus),
        search: _searchQuery.isNotEmpty ? _searchQuery : null,
        page: _currentPage + 1,
        perPage: _perPage,
      );

      final channels = result['channels'] as List<Channel>;
      final pagination = result['pagination'] as Map<String, dynamic>;

      setState(() {
        _channels.addAll(channels);
        _currentPage = pagination['current_page'];
        _hasMore = pagination['current_page'] < pagination['last_page'];
        _isLoading = false;
      });
    } catch (e) {
      setState(() {
        _isLoading = false;
      });
      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to load more channels: $e');
      }
    }
  }

  void _applyFilter(ReviewStatus status) {
    setState(() {
      _selectedStatus = status;
    });
    _loadChannels();
  }

  void _applySearch(String query) {
    _searchQuery = query;

    // Debounce search to avoid too many API calls
    if (_searchDebounce?.isActive ?? false) _searchDebounce!.cancel();
    _searchDebounce = Timer(const Duration(milliseconds: 500), () {
      _loadChannels();
    });
  }

  Future<void> _approveChannel(Channel channel) async {
    try {
      // Show loading indicator
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => const Center(child: CircularProgressIndicator()),
      );

      final result = await _channelRepository.approveChannel(channel.id);

      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (result['success'] == true) {
        // Remove channel from list
        setState(() {
          _channels.removeWhere((c) => c.id == channel.id);
        });

        if (mounted) {
          Methods.showSnackbar(
            context,
            message: result['message'] ?? 'Channel approved successfully',
          );
        }
      }
    } catch (e) {
      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to approve channel: $e');
      }
    }
  }

  Future<void> _rejectChannel(Channel channel, List<String> reasons) async {
    try {
      // Show loading indicator
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => const Center(child: CircularProgressIndicator()),
      );

      final result = await _channelRepository.rejectChannel(channel.id, reasons);

      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (result['success'] == true) {
        // Remove channel from list
        setState(() {
          _channels.removeWhere((c) => c.id == channel.id);
        });

        if (mounted) {
          Methods.showSnackbar(
            context,
            message: result['message'] ?? 'Channel rejected successfully',
          );
        }
      }
    } catch (e) {
      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to reject channel: $e');
      }
    }
  }

  Future<void> _deleteChannel(Channel channel) async {
    try {
      // Show loading indicator
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => const Center(child: CircularProgressIndicator()),
      );

      final result = await _channelRepository.deleteChannel(channel.id);

      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (result['success'] == true) {
        // Remove channel from list
        setState(() {
          _channels.removeWhere((c) => c.id == channel.id);
        });

        if (mounted) {
          Methods.showSnackbar(
            context,
            message: result['message'] ?? 'Channel deleted successfully',
          );
        }
      }
    } catch (e) {
      // Close loading indicator
      if (mounted) Navigator.pop(context);

      if (mounted) {
        Methods.showSnackbar(context, message: 'Failed to delete channel: $e');
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: Theme.of(context).scaffoldBackgroundColor,
        elevation: kAppBarElevation,
        leading: IconButton(
          icon: Icon(Icons.adaptive.arrow_back,
              color: Theme.of(context).colorScheme.secondary),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          'Channels',
          style: TextStyle(color: Theme.of(context).colorScheme.secondary),
        ),
      ),
      body: Column(
        children: [
          // Status filter tabs
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 16),
            child: Row(
              children: [
                StatusContainer(
                  text: 'Pending',
                  textColor: _selectedStatus == ReviewStatus.underreview
                      ? Colors.white
                      : Colors.black,
                  backgroundColor: _selectedStatus == ReviewStatus.underreview
                      ? MyColors.primaryColor
                      : MyColors.lightGreyColor,
                  fontSize: 12.0,
                  onTap: () => _applyFilter(ReviewStatus.underreview),
                ),
                SizedBox(width: 16.0),
                StatusContainer(
                  text: 'Approved',
                  textColor: _selectedStatus == ReviewStatus.approved
                      ? Colors.white
                      : Colors.black,
                  backgroundColor: _selectedStatus == ReviewStatus.approved
                      ? MyColors.primaryColor
                      : MyColors.lightGreyColor,
                  fontSize: 12.0,
                  onTap: () => _applyFilter(ReviewStatus.approved),
                ),
                SizedBox(width: 16.0),
                StatusContainer(
                  text: 'Rejected',
                  textColor: _selectedStatus == ReviewStatus.rejected
                      ? Colors.white
                      : Colors.black,
                  backgroundColor: _selectedStatus == ReviewStatus.rejected
                      ? MyColors.primaryColor
                      : MyColors.lightGreyColor,
                  fontSize: 12.0,
                  onTap: () => _applyFilter(ReviewStatus.rejected),
                ),
              ],
            ),
          ),

          // Search bar
          Padding(
            padding: const EdgeInsets.fromLTRB(15, 0, 15, 0),
            child: SearchBar(
              hintText: 'Search channel',
              onChanged: (text) => _applySearch(text),
              leading: const Icon(Icons.search),
            ),
          ),
          SizedBox(height: 16.0),

          // Channel list
          Expanded(
            child: RefreshIndicator(
              onRefresh: _loadChannels,
              child: _channels.isEmpty && !_isLoading
                  ? Center(
                      child: Text(
                        'No channels found',
                        style: TextStyle(
                          fontSize: 16,
                          color: Theme.of(context).textTheme.bodyLarge?.color,
                        ),
                      ),
                    )
                  : ListView.builder(
                      controller: _scrollController,
                      padding: EdgeInsets.only(bottom: 64),
                      itemCount: _channels.length + (_hasMore ? 1 : 0),
                      itemBuilder: (context, index) {
                        // Show loading indicator at bottom
                        if (index == _channels.length) {
                          return const Center(
                            child: Padding(
                              padding: EdgeInsets.all(16.0),
                              child: CircularProgressIndicator(),
                            ),
                          );
                        }

                        final channel = _channels[index];
                        return ChannelListTile(
                          channel: channel,
                          onTap: () => _showActionSheet(channel),
                        );
                      },
                    ),
            ),
          ),
        ],
      ),
    );
  }

  void _showActionSheet(Channel channel) {
    showModalBottomSheet(
      context: context,
      elevation: 0,
      backgroundColor: Colors.transparent,
      builder: (context) => AdminChannelActionView(
        channel: channel,
        onApprove: () {
          Navigator.pop(context);
          _approveChannel(channel);
        },
        onReject: (reasons) {
          Navigator.pop(context);
          _rejectChannel(channel, reasons);
        },
        onDelete: () {
          Navigator.pop(context);
          _deleteChannel(channel);
        },
      ),
    );
  }
}

class AdminChannelActionView extends StatelessWidget {
  final Channel channel;
  final VoidCallback onApprove;
  final Function(List<String>) onReject;
  final VoidCallback onDelete;

  const AdminChannelActionView({
    required this.channel,
    required this.onApprove,
    required this.onReject,
    required this.onDelete,
    super.key,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      height: 320,
      decoration: BoxDecoration(
        color: Theme.of(context).scaffoldBackgroundColor,
        borderRadius: BorderRadius.only(
          topLeft: const Radius.circular(10.0),
          topRight: const Radius.circular(10.0),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.all(16.0),
            child: Text(
              'Change Status',
              style: TextStyle(fontWeight: FontWeight.w600, fontSize: 20.0),
            ),
          ),
          Divider(),
          Center(
            child: Column(
              children: [
                GestureDetector(
                  onTap: () {
                    Navigator.pop(context);
                    moveToChannelPage(context, channel: channel);
                  },
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: 10.0),
                    child: Text(
                      'Open Channel',
                      style: TextStyle(
                        fontSize: 18.0,
                        color: MyColors.primaryColor,
                      ),
                    ),
                  ),
                ),
                Divider(),
                GestureDetector(
                  onTap: onApprove,
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: 10.0),
                    child: Text(
                      'Approved',
                      style: TextStyle(
                        fontSize: 18.0,
                        color: MyColors.primaryColor,
                      ),
                    ),
                  ),
                ),
                Divider(),
                GestureDetector(
                  onTap: () {
                    showDialog(
                      context: context,
                      builder: (context) => RejectChannelDialogBox(
                        onRejectSend: (reasons) {
                          Navigator.pop(context); // Close dialog
                          onReject(reasons);
                        },
                      ),
                    );
                  },
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: 10.0),
                    child: Text(
                      'Reject',
                      style: TextStyle(
                        fontSize: 18.0,
                        color: MyColors.primaryColor,
                      ),
                    ),
                  ),
                ),
                Divider(),
                GestureDetector(
                  onTap: () {
                    showDialog(
                      context: context,
                      builder: (context) => CustomAlertDialog(
                        content: 'Are you sure? All videos will be deleted!',
                        onConfirmClick: () {
                          Navigator.pop(context); // Close dialog
                          onDelete();
                        },
                      ),
                    );
                  },
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: 10.0),
                    child: Text(
                      'Delete (All videos will be deleted!)',
                      style: TextStyle(
                        fontSize: 18.0,
                        color: MyColors.primaryColor,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
