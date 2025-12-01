import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';
import 'package:jewtubefirestore/utils/methods.dart';

import '../../enum/channel_status.dart';
import '../../model/comment.dart';

class ReviewCommentViewModel extends BaseModel {
  ReviewStatus reviewStatus = ReviewStatus.underreview;

  // TODO: Replace with comment repository query
  // This should be replaced with API call for filtered comments
  // Example: _commentRepository.getCommentsByStatus(reviewStatus)
  // For now, this getter is disabled
  dynamic get queryCommentsWithoutCreatedAt {
    debugPrint('queryCommentsWithoutCreatedAt needs comment repository implementation');
    return null;
  }

  void applyFilter(ReviewStatus reviewStatus) {
    this.reviewStatus = reviewStatus;
    notifyListeners();
  }

  void updateCommentStatus(context, Comment comment) async {
    // TODO: Implement with comment repository
    // bool result = await _commentRepository.updateCommentStatus(comment.id!, comment.status);
    debugPrint('updateCommentStatus needs comment repository implementation');

    Navigator.pop(context);
    Navigator.pop(context);

    // For now, show error message since functionality is not yet implemented
    Methods.showSnackbar(context, message: 'Comment status update not yet implemented');
  }

  void deleteComment(context, Comment comment) async {
    try {
      // TODO: Implement with comment repository
      // await _commentRepository.deleteComment(comment.id!);
      debugPrint('deleteComment needs comment repository implementation');

      Methods.showSnackbar(context, message: 'Comment deletion not yet implemented');
    } catch (e) {
      debugPrint("deleteComment Exc: " + e.toString());
      Methods.showSnackbar(context, message: 'Failed to delete comment');
    }

    Navigator.pop(context);
  }
}
