/// This enum is used to represent status of channels and videos
enum ReviewStatus { underreview, approved, rejected }

statusToString(ReviewStatus status) {
  switch (status) {
    case ReviewStatus.underreview:
      return 'underreview';
    case ReviewStatus.approved:
      return 'approved';
    case ReviewStatus.rejected:
      return 'rejected';
  }
}

reviewStatusToSpaceString(ReviewStatus channelStatus) {
  switch (channelStatus) {
    case ReviewStatus.underreview:
      return 'Under review';
    case ReviewStatus.approved:
      return 'Approved';
    case ReviewStatus.rejected:
      return 'Rejected';
  }
}

reviewStatusFromString(String channelStatus) {
  switch (channelStatus) {
    case 'underreview':
      return ReviewStatus.underreview;
    case 'approved':
      return ReviewStatus.approved;
    case 'rejected':
      return ReviewStatus.rejected;
  }
}
