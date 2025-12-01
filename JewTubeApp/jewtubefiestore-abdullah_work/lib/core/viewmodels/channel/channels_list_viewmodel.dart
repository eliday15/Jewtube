// import 'package:algolia/algolia.dart';
// import 'package:easy_refresh/easy_refresh.dart';
// import 'package:flutter/cupertino.dart';
// import 'package:jewtubefirestore/core/viewmodels/searchviewmodel.dart';
// import '../../utils/appdata.dart';
// import '../model/user.dart';

// enum ChannelFilterType { all, verified, nonverified }

// /// This ViewModel handle [ChannelListScreen]
// /// It also handle search functionality
// class ChannelListViewModel extends ChangeNotifier {
//   /// Below code is needed for filtering the channels *********

//   // ChannelFilterType filterType = ChannelFilterType.all;
//   // int selectedFilterModeIndex = 0;

//   // Query get queryChannels {
//   //   switch (filterType) {
//   //     case ChannelFilterType.verified:
//   //       return AWSPath.channelC
//   //           // .where("isChannelOwner", isEqualTo: true)
//   //           .orderBy('recentUploadTime');
//   //     case ChannelFilterType.nonverified:
//   //       return AWSPath.channelC
//   //           // .where("isChannelOwner", isEqualTo: false)
//   //           .orderBy('recentUploadTime');
//   //     default:
//   //       return AWSPath.channelC.orderBy('recentUploadTime');
//   //   }
//   // }

//   // void setFilterType(ChannelFilterType type) {
//   //   filterType = type;
//   //   notifyListeners();
//   // }

//   // void setFilterModeIndex(int index) {
//   //   selectedFilterModeIndex = index;
//   // }

//   /// Above code is needed fro filtering the channels *********

//   /// Search with Algolia implementations
//   List<AppUser> searchResultList = [];
//   List<AppUser> autosuggestionList = [];
//   SearchMode searchMode = SearchMode.AUTOCOMPLETE;

//   /// Pagination variables.
//   int currentPage = 0;
//   bool hasMore = true;
//   final int totalHitsPerPage = 10;

//   /// Initiate Algolia in your project
//   Algolia algolia = AppData.algolia;

//   resetPagination() {
//     currentPage = 0;
//     hasMore = true;
//   }

//   EasyRefreshController easyRefreshController = EasyRefreshController();

//   searchUsersInAlgolia(String searchQuery, {bool isInitialHit = false}) async {
//     searchMode = SearchMode.SEARCHRESULTVIEW;
//     //===================== Code by Waqar ======================\\
//     if (isInitialHit) searchResultList = [];
//     notifyListeners();
//     //===================== Ends here ======================\\

//     // Checking if it is the first hit or not (tapping on submit, search or enter button)
//     if (isInitialHit == false) {
//       increamentCurrentPage();
//     } else {
//       resetPagination();
//     }

//     if (searchQuery.isNotEmpty && hasMore) {
//       AlgoliaQuery query = algolia.instance
//           .index('users')
//           .query(searchQuery)
//           .setHitsPerPage(totalHitsPerPage)
//           .setPage(currentPage);
//       AlgoliaQuerySnapshot snap = await query.getObjects();

//       // Checking if has [AlgoliaQuerySnapshot]
//       print('Hits count: ${snap.hits.length}');
//       print('Hits count: $snap');

//       if (snap.hits.length == totalHitsPerPage) {
//         hasMore = true;
//       } else {
//         hasMore = false;
//       }

//       if (isInitialHit) {
//         searchResultList = snap.hits.map((snapshot) {
//           return AppUser.fromMapAlgolia(snapshot.data);
//         }).toList();
//       } else {
//         searchResultList.addAll(snap.hits.map((snapshot) {
//           return AppUser.fromMapAlgolia(snapshot.data);
//         }).toList());
//       }

//       notifyListeners();
//     }
//   }

// // should increament the page number and return true if there is more data to be fetched
//   void increamentCurrentPage() {
//     currentPage = currentPage + 1;
//   }

//   void autoSuggestAlgolia(String searchQuery) async {
//     searchMode = SearchMode.AUTOCOMPLETE;
//     if (searchQuery.isNotEmpty) {
//       /// Initiate Algolia in your project
//       Algolia algolia = AppData.algolia;
//       AlgoliaQuery query =
//           algolia.instance.index('users').query(searchQuery).setHitsPerPage(5);

//       AlgoliaQuerySnapshot snap = await query.getObjects();

//       // Checking if has [AlgoliaQuerySnapshot]
//       print('Hits count: ${snap.nbHits}');
//       autosuggestionList = snap.hits
//           .map((snapshot) => AppUser.fromMapAlgolia(snapshot.data))
//           .toList();
//       notifyListeners();
//     }
//   }
// }
