// import 'package:flutter/material.dart';
// import 'package:easy_refresh/easy_refresh.dart';
// import 'package:jewtubefirestore/core/viewmodels/searchviewmodel.dart';
// import 'package:jewtubefirestore/screens/channel_owner/user_admin_control_screen.dart';
// import 'package:jewtubefirestore/utils/constant/constants.dart';
// import 'package:jewtubefirestore/utils/custom_colors.dart';
// import 'package:jewtubefirestore/utils/router/router.dart';
// import 'package:provider/provider.dart';

// import '../../core/model/user.dart';
// import '../../core/viewmodels/users_account_list_viewmodel.dart';
// import 'local_widgets/user_list_tile.dart';
// import 'users_account_list_screen.dart';

// class UserChannelSearchView extends StatefulWidget {
//   const UserChannelSearchView({Key? key}) : super(key: key);

//   @override
//   State<UserChannelSearchView> createState() => _UserChannelSearchViewState();
// }

// class _UserChannelSearchViewState extends State<UserChannelSearchView> {
//   final searchTextController = TextEditingController();

//   @override
//   Widget build(BuildContext context) {
//     final searchViewModel =
//         Provider.of<UsersAccountListViewModel>(context, listen: false);
//     searchViewModel.searchMode = SearchMode.AUTOCOMPLETE;

//     return Scaffold(
//       appBar: AppBar(
//         backgroundColor: Theme.of(context).scaffoldBackgroundColor,
//         leading: IconButton(
//           icon: Icon(
//             Icons.adaptive.arrow_back,
//             color: Theme.of(context).buttonColor,
//           ),
//           onPressed: () {
//             Navigator.pop(context);
//           },
//         ),
//         title: TextField(
//           style: TextStyle(
//             color: Theme.of(context).buttonColor,
//           ),
//           onSubmitted: (value) =>
//               searchViewModel.searchUsersInAlgolia(value, isInitialHit: true),
//           onChanged: (value) => searchViewModel.autoSuggestAlgolia(value),
//           controller: searchTextController,
//           textInputAction: TextInputAction.search,
//           decoration: InputDecoration(
//             border: InputBorder.none,
//             hintText: 'Search',
//             hintStyle: TextStyle(color: MyColors.greyColor),
//           ),
//           autofocus: true,
//           cursorColor: Theme.of(context).buttonColor,
//         ),
//       ),
//       body: Consumer<UsersAccountListViewModel>(
//         builder: (context, model, child) {
//           if (model.searchMode == SearchMode.AUTOCOMPLETE)
//             return AutoSuggestionUserView(
//               model: model,
//               onTap: (query) {
//                 searchTextController.text = query;
//                 searchTextController.selection = TextSelection.fromPosition(
//                     TextPosition(offset: searchTextController.text.length));
//                 model.searchUsersInAlgolia(query, isInitialHit: true);
//               },
//             );
//           else
//             return (model.searchResultList.isEmpty)
//                 ? Center(child: spinkitcircle)
//                 : EasyRefresh.builder(
//                     simultaneously: true,
//                     noMoreLoad: false,
//                     controller: model.easyRefreshController,
//                     header: MaterialHeader(
//                         backgroundColor: Colors.white, color: Colors.black),
//                     footer: ClassicFooter(
//                         processedText: "",
//                         succeededIcon:
//                             Icon(Icons.check, color: Colors.transparent),
//                         showMessage: false,
//                         triggerWhenReach: true,
//                         noMoreText: "You've all caught up"),
//                     onLoad: () async {
//                       await model.searchUsersInAlgolia(
//                           searchTextController.text,
//                           isInitialHit: false);
//                       return IndicatorMode.processing;
//                     },
//                     childBuilder: (context, physics) {
//                       return SearchResultView(
//                           users: model.searchResultList, physics: physics);
//                     },
//                   );
//         },
//       ),
//     );
//   }
// }

// class AutoSuggestionUserView extends StatelessWidget {
//   final UsersAccountListViewModel model;
//   final Function(String) onTap;

//   const AutoSuggestionUserView(
//       {required this.model, required this.onTap, Key? key})
//       : super(key: key);

//   @override
//   Widget build(BuildContext context) {
//     return Container(
//       height: MediaQuery.of(context).size.height,
//       width: MediaQuery.of(context).size.width,
//       child: ListView.builder(
//         itemCount: model.autosuggestionList.length,
//         itemBuilder: (context, index) {
//           final autocomplete = model.autosuggestionList[index];
//           return ListTile(
//             leading: Icon(Icons.search),
//             title: Text(autocomplete.firstname ?? ''),
//             trailing: Icon(Icons.call_received, size: 20),
//             onTap: () => onTap(autocomplete.firstname ?? ''),
//           );
//         },
//       ),
//     );
//   }
// }

// class SearchResultView extends StatelessWidget {
//   final List<AppUser> users;
//   final ScrollPhysics physics;

//   const SearchResultView({required this.users, Key? key, required this.physics})
//       : super(key: key);

//   @override
//   Widget build(BuildContext context) {
//     return ListView.builder(
//       itemCount: users.length,
//       padding: EdgeInsets.symmetric(horizontal: 20),
//       physics: physics,
//       itemBuilder: (context, index) {
//         final user = users[index];
//         return GestureDetector(
//           onTap: () {
//             navigateTo(context, page: UserAdminControlScreen(user: user));
//           },
//           child: UsersListTile(appUser: user),
//         );
//       },
//     );
//   }
// }
