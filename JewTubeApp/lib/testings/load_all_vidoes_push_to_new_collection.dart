// import 'package:cloud_firestore/cloud_firestore.dart';
// import 'package:flutter/material.dart';
// import 'package:jewtubefirestore/core/model/video.dart';
// import 'package:jewtubefirestore/core/services/firestoreservice.dart';
// import 'package:jewtubefirestore/utils/aws_path.dart';

// class LoadAllVideosPushToNewCollection extends StatefulWidget {
//   const LoadAllVideosPushToNewCollection({super.key});

//   @override
//   State<LoadAllVideosPushToNewCollection> createState() =>
//       _LoadAllVideosPushToNewCollectionState();
// }

// class _LoadAllVideosPushToNewCollectionState
//     extends State<LoadAllVideosPushToNewCollection> {
//   List<Video> videosList = [];
//   bool processing = false;
//   @override
//   Widget build(BuildContext context) {
//     return Scaffold(
//       appBar: AppBar(title: Text(S.of(context).add_videos_to__all_videos__collection)),
//       body: Center(
//         child: Column(
//           children: [
//             TextButton(
//               child: Text(S.of(context).Load All Videos),
//               onPressed: () async {
//                 processing = true;
//                 setState(() {});
//                 await loadAllVideosAndAddToAnotherCollection();
//                 processing = false;
//                 setState(() {});
//               },
//             ),
//             TextButton(
//               child: Text(S.of(context).Transfer data at 'all_videos' collection),
//               onPressed: () async {
//                 processing = true;
//                 setState(() {});
//                 await transferDataToAnotherCollection();
//                 processing = false;
//                 setState(() {});
//               },
//             ),
//             processing ? CircularProgressIndicator() : SizedBox.shrink(),
//           ],
//         ),
//       ),
//     );
//   }

//   Future<void> loadAllVideosAndAddToAnotherCollection() async {
//     QuerySnapshot querySnapshot = await FirebasePath.videosC.get();

//     videosList = querySnapshot.docs.map((snapshot) {
//       return Video.fromSnapshot(snapshot);
//     }).toList();

//     debugPrint("videosList length: " + videosList.length.toString());
//   }

//   Future<void> transferDataToAnotherCollection() async {
//     var fS = FirestoreService();

//     for (var video in videosList) {
//       await fS.addVideoToFirebase(video);
//     }
//   }
// }
