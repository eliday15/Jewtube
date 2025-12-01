// import 'package:cached_network_image/cached_network_image.dart';
// import 'package:flutter/material.dart';
// import 'package:jewtubefirestore/core/viewmodels/theme_provider_view_model.dart';
// import 'package:jewtubefirestore/screens/auth/local_widgets/customelevatedbtn.dart';
// import 'package:jewtubefirestore/utils/custom_colors.dart';
// import 'package:jewtubefirestore/utils/aws_path.dart';
// import 'package:jewtubefirestore/utils/router/router.dart';
// import 'package:provider/provider.dart';

// import '../../core/model/user.dart';
// import '../../core/viewmodels/userchannel_viewmodel.dart';
// import 'my_channel_screen.dart';

// final redPrimaryColor = Color(0xffD74735);
// final greyColor = Color(0xff727272);

// final textStyle = TextStyle(fontWeight: FontWeight.w500, fontSize: 18);

// class UserAdminControlScreen extends StatelessWidget {
//   final AppUser user;

//   const UserAdminControlScreen({Key? key, required this.user})
//       : super(key: key);

//   @override
//   Widget build(BuildContext context) {
//     // final bool isVerified = true;
//     return ChangeNotifierProvider(
//       create: (context) => UserChannelViewModel(user: user),
//       child: Scaffold(
//         appBar: AppBar(
//           leading: IconButton(
//             icon: Icon(
//               Icons.adaptive.arrow_back,
//               color: Theme.of(context).buttonColor,
//             ),
//             onPressed: () => Navigator.pop(context),
//           ),
//           title: Text(
//             user.firstname ?? '',
//             textAlign: TextAlign.center,
//             style: TextStyle(
//                 fontWeight: FontWeight.w500,
//                 fontSize: 22,
//                 color:
//                     Provider.of<ThemeProviderViewModel>(context, listen: false)
//                             .isDarkMode
//                         ? Colors.white
//                         : Colors.black),
//           ),
//           backgroundColor: Theme.of(context).scaffoldBackgroundColor,
//           elevation: 0.0,
//         ),
//         resizeToAvoidBottomInset: false,
//         body: Container(
//           height: MediaQuery.of(context).size.height * .85,
//           child: Column(
//             children: [
//               SizedBox(height: 30),
//               // channel header
//               Column(
//                 children: [
//                   CircleAvatar(
//                     maxRadius: 50,
//                     child: ClipOval(
//                         child: CachedNetworkImage(
//                       imageUrl: user.profileurl ?? '',
//                       placeholder: (context, url) => Container(
//                         height: 138,
//                         decoration: BoxDecoration(
//                           shape: BoxShape.circle,
//                           color: MyColors.lightGreyColor,
//                         ),
//                       ),
//                       errorWidget: (context, url, error) => Container(
//                           height: 138,
//                           decoration: BoxDecoration(
//                             shape: BoxShape.circle,
//                             color: MyColors.lightGreyColor,
//                           ),
//                           child: Center(
//                               child: Icon(
//                             Icons.person,
//                             size: 40,
//                             color: Colors.red,
//                           ))),
//                     )),
//                   ),
//                   SizedBox(height: 16),
//                   Text(user.firstname ?? '', style: textStyle),
//                   SizedBox(height: 16),
//                   // User Email
//                   Text(
//                     user.email ?? '',
//                     style: TextStyle(
//                       fontWeight: FontWeight.normal,
//                       fontSize: 14,
//                       color: Colors.black.withOpacity(0.6),
//                     ),
//                   ),
//                 ],
//               ),
//               SizedBox(height: 30),
//               //Setting Heading
//               Padding(
//                 padding: const EdgeInsets.all(20),
//                 child: Row(
//                   children: [
//                     Icon(Icons.settings, color: greyColor),
//                     SizedBox(width: 12),
//                     Text(
//                       "Admin Control",
//                       style:
//                           TextStyle(fontWeight: FontWeight.w500, fontSize: 18),
//                     )
//                   ],
//                 ),
//               ),
//               //Setting Body
//               Padding(
//                 padding: const EdgeInsets.symmetric(horizontal: 24),
//                 child: Column(
//                   children: [
//                     Selector<UserChannelViewModel, bool>(
//                       selector: (context, UserChannelViewModel user) =>
//                           user.isChannelOwner,
//                       builder: (context, isChannelOwner, child) {
//                         return ToggleListTile(
//                           isActive: isChannelOwner,
//                           title: "User can create channel",
//                           onToggle: (value) {
//                             UserChannelViewModel userChannelViewModel =
//                                 Provider.of<UserChannelViewModel>(context,
//                                     listen: false);
//                             userChannelViewModel.toggleCreateChannel();
//                             _changeUserCreateChannelToggle(value);
//                           },
//                         );
//                       },
//                     ),
//                     ToggleListTile(
//                         title: "Videos visible to public", onToggle: (_) {}),
//                     // ToggleListTile(title: "Disable channel", onToggle: (_) {}),
//                   ],
//                 ),
//               ),

//               Spacer(flex: 3),
//               // view channel
//               Padding(
//                 padding: const EdgeInsets.symmetric(horizontal: 24),
//                 child: CustomElevatedButtonJewTube(
//                   backgroundColor: MyColors.lightGreyColor,
//                   textColor: Colors.black,
//                   isGradientactive: false,
//                   onPressed: () =>
//                       navigateTo(context, page: MyChannelView(user: user)),
//                   title: 'View Channel',
//                   width: double.infinity,
//                   fontSize: 16,
//                 ),
//               ),
//               //delete channel button
//               Padding(
//                 padding: const EdgeInsets.all(24),
//                 child: CustomElevatedButtonJewTube(
//                   backgroundColor: redPrimaryColor.withOpacity(.15),
//                   textColor: redPrimaryColor,
//                   isGradientactive: false,
//                   onPressed: () async {},
//                   title: 'Delete Channel',
//                   width: double.infinity,
//                   fontSize: 16,
//                 ),
//               ),
//               Spacer(flex: 1),
//             ],
//           ),
//         ),
//       ),
//     );
//   }

//   Future<void> _changeUserCreateChannelToggle(bool? value) async {
//     try {
//       await FirebasePath.userDoc(user.userId)
//           .set({'isChannelOwner': value}, SetOptions(merge: true));
//     } catch (e) {
//       print(e);
//     }
//   }
// }

// class JewTubeOutlinedButton extends StatelessWidget {
//   final String name;
//   final VoidCallback onTap;

//   const JewTubeOutlinedButton(
//       {Key? key, required this.name, required this.onTap})
//       : super(key: key);

//   @override
//   Widget build(BuildContext context) {
//     return OutlinedButton(
//       style: OutlinedButton.styleFrom(
//         visualDensity: VisualDensity(vertical: -3),
//         padding: EdgeInsets.symmetric(vertical: 0, horizontal: 6),
//         side: BorderSide(color: redPrimaryColor),
//         shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(15)),
//       ),
//       onPressed: onTap,
//       child: Text(
//         name,
//         style: TextStyle(color: redPrimaryColor, fontSize: 12),
//       ),
//     );
//   }
// }

// class ToggleListTile extends StatelessWidget {
//   bool isActive;
//   final String title;
//   final Function(bool?)? onToggle;

//   ToggleListTile(
//       {Key? key,
//       this.isActive = false,
//       required this.title,
//       required this.onToggle})
//       : super(key: key);

//   @override
//   Widget build(BuildContext context) {
//     return StatefulBuilder(builder: (context, setState) {
//       return SwitchListTile(
//         contentPadding: EdgeInsets.zero,
//         title: Text(title),
//         value: isActive,
//         activeColor: redPrimaryColor,
//         onChanged: (bool value) => setState(() {
//           isActive = value;
//           if (onToggle != null) onToggle!(value);
//         }),
//       );
//     });
//   }
// }
