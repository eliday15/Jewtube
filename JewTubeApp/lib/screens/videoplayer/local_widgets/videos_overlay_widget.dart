// import 'package:flutter/material.dart';
// import 'package:jewtubefirestore/core/viewmodels/overlay_handler.dart';
// import 'package:jewtubefirestore/utils/appdata.dart';
// import 'package:provider/provider.dart';

// // import 'package:jewtubefirestore/widgets/drag/drag_custom.dart' as dc;

// class VideoOverlayWidget extends StatefulWidget {
//   final VoidCallback? onClear;
//   final Widget widget;

//   VideoOverlayWidget({this.onClear, required this.widget});

//   @override
//   _VideoOverlayWidgetState createState() => _VideoOverlayWidgetState();
// }

// class _VideoOverlayWidgetState extends State<VideoOverlayWidget> {
//   double? width;
//   double? oldWidth;
//   double? oldHeight;
//   double? height;

//   bool isInPipMode = false;

//   Offset offset = Offset(0, 0);

//   Widget? player;

//   _onExitPipMode() {
//     Future.microtask(() {
//       setState(() {
//         isInPipMode = false;
//         width = oldWidth;
//         height = oldHeight;
//         offset = Offset(0, 0);
//       });
//     });
//     Future.delayed(Duration(milliseconds: 250), () {
//       Provider.of<OverlayHandlerProvider>(context, listen: false).disablePip();
//     });
//   }

//   _onPipMode() {
//     double aspectRatio =
//         Provider.of<OverlayHandlerProvider>(context, listen: false).aspectRatio;

//     print("true   $aspectRatio");
// //    Provider.of<OverlayHandlerProvider>(context, listen: false).enablePip();
//     Future.delayed(Duration(milliseconds: 100), () {
//       print("true   Future.microtask");

//       setState(() {
//         isInPipMode = true;
//         width = VIDEO_HEIGHT_PIP;
//         height = (VIDEO_HEIGHT_PIP / aspectRatio) + 33;
//         offset = Offset(
//             oldWidth! - width!, oldHeight! - height! - BOTTOM_PADDING_PIP);
//       });
//     });
//   }

//   @override
//   Widget build(BuildContext context) {
//     if (width == null || height == null) {
//       oldWidth = width = MediaQuery.of(context).size.width;
//       oldHeight = height = MediaQuery.of(context).size.height;
//     }
//     return Consumer<OverlayHandlerProvider>(
//         builder: (context, overlayProvider, _) {
//       print("video_overlay_widget ${overlayProvider.inPipMode}");
//       if (overlayProvider.inPipMode != isInPipMode) {
//         isInPipMode = overlayProvider.inPipMode;
//         if (isInPipMode)
//           _onPipMode();
//         else
//           _onExitPipMode();
//       }
//       return AnimatedPositioned(
//         duration: Duration(milliseconds: 150),
//         left: offset.dx,
//         top: offset.dy,
//         child: Draggable(
//           feedback: Container(),
//           onDragStarted: () {
//             print("onDragStarted");
//           },
//           onDragUpdate: (off) {
//             if (!isInPipMode) return;
//             if (off.delta.dx >= 0 &&
//                 off.delta.dx < (oldWidth! - VIDEO_HEIGHT_PIP) &&
//                 off.delta.dy >= 48.0 &&
//                 off.delta.dy <
//                     (oldHeight! - VIDEO_HEIGHT_PIP - BOTTOM_PADDING_PIP)) {
// //            print("Inside DragUpdate If");
//               setState(() {
//                 offset = off as Offset;
//               });
//             }
//           },
//           onDragEnd: (DraggableDetails details) {
//             print("onDragEnd");
//             if (details.velocity.pixelsPerSecond.dx < -1000) {
//               if (widget.onClear != null) widget.onClear!();
//             }
//           },
//           child: AnimatedContainer(
//             height: height,
//             width: width,
//             child: widget.widget,
//             duration: Duration(milliseconds: 250),
//           ),
//         ),
//       );
//     });
//   }
// }
