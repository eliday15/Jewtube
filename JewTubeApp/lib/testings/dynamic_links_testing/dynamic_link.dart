// import 'dart:async';
// import 'package:firebase_core/firebase_core.dart';
// import 'package:firebase_dynamic_links/firebase_dynamic_links.dart';
// import 'package:flutter/material.dart';
// import 'package:flutter/services.dart';
// import 'package:jewtubefirestore/utils/router/path.constants.dart';
// import 'package:url_launcher/url_launcher.dart';

// class MainScreen extends StatefulWidget {
//   @override
//   State<StatefulWidget> createState() => MainScreenState();
// }

// class MainScreenState extends State<MainScreen> {
//   String? _linkMessage;
//   bool _isCreatingLink = false;

//   FirebaseDynamicLinks dynamicLinks = FirebaseDynamicLinks.instance;

//   @override
//   void initState() {
//     super.initState();
//     initDynamicLinks();
//   }

//   Future<void> initDynamicLinks() async {
//     dynamicLinks.onLink.listen((dynamicLinkData) {
//       final Uri uri = dynamicLinkData.link;
//       final queryParams = uri.queryParameters;
//       if (queryParams.isNotEmpty) {
//         String? videoId = queryParams["id"];
//         Navigator.pushNamed(context, dynamicLinkData.link.path,
//             arguments: {"videoId": videoId!});
//       } else {
//         Navigator.pushNamed(
//           context,
//           dynamicLinkData.link.path,
//         );
//       }
//     }).onError((error) {
//       print('onLink error');
//       print(error.message);
//     });
//   }

//   Future<void> _createDynamicLink(bool short, String link) async {
//     setState(() {
//       _isCreatingLink = true;
//     });

//     final DynamicLinkParameters parameters = DynamicLinkParameters(
//       uriPrefix: kUriPrefix,
//       link: Uri.parse(kUriPrefix + link),
//       androidParameters: const AndroidParameters(
//         // packageName: 'com.example.deeplink',
//         packageName: 'com.example.jewtubefirestore',
//         minimumVersion: 0,
//       ),
//     );

//     Uri url;
//     if (short) {
//       final ShortDynamicLink shortLink =
//           await dynamicLinks.buildShortLink(parameters);
//       url = shortLink.shortUrl;
//     } else {
//       url = await dynamicLinks.buildLink(parameters);
//     }

//     setState(() {
//       _linkMessage = url.toString();
//       _isCreatingLink = false;
//     });
//   }

//   @override
//   Widget build(BuildContext context) {
//     return Material(
//       child: Scaffold(
//         appBar: AppBar(
//           title: const Text(S.of(context).dynamic_links_example),
//         ),
//         body: Builder(
//           builder: (BuildContext context) {
//             return Center(
//               child: Column(
//                 mainAxisAlignment: MainAxisAlignment.center,
//                 children: <Widget>[
//                   ButtonBar(
//                     alignment: MainAxisAlignment.center,
//                     children: <Widget>[
//                       ElevatedButton(
//                         onPressed: !_isCreatingLink
//                             ? () => _createDynamicLink(false, kvideopageLink)
//                             : null,
//                         child: const Text(S.of(context).get_long_link),
//                       ),
//                       ElevatedButton(
//                         onPressed: !_isCreatingLink
//                             ? () => _createDynamicLink(true, kvideopageLink)
//                             : null,
//                         child: const Text(S.of(context).get_short_link),
//                       ),
//                     ],
//                   ),
//                   InkWell(
//                     onTap: () async {
//                       if (_linkMessage != null) {
//                         await launch(_linkMessage!);
//                       }
//                     },
//                     onLongPress: () {
//                       Clipboard.setData(ClipboardData(text: _linkMessage));
//                       ScaffoldMessenger.of(context).showSnackBar(
//                         const SnackBar(content: Text(S.of(context).copied_link_)),
//                       );
//                     },
//                     child: Text(
//                       _linkMessage ?? '',
//                       style: const TextStyle(color: Colors.blue),
//                     ),
//                   ),
//                 ],
//               ),
//             );
//           },
//         ),
//       ),
//     );
//   }
// }
