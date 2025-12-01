import 'package:flutter/material.dart';
import 'package:jewtubefirestore/utils/methods.dart';

import '../../video_player_2/player/download_task.dart';

class MyDownloadItem extends StatelessWidget {
  final CDownloadTask? downloadTask;
  final Function(String?)? onItemClick;
  final Function(CDownloadTask)? onActionClick;
  final Function(CDownloadTask)? onDissmisibleAction;

  const MyDownloadItem({
    this.downloadTask,
    this.onItemClick,
    this.onActionClick,
    this.onDissmisibleAction,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    // print('download video path: ' + downloadTask!.filename.toString());
    return Container(
      padding: const EdgeInsets.only(left: 20.0, right: 10.0),
      child: InkWell(
        onTap: downloadTask!.status == DownloadTaskStatus.complete
            ? () => onItemClick!(downloadTask!.id)
            : null,
        child: Stack(
          children: <Widget>[
            SizedBox(
              width: double.infinity,
              height: 64.0,
              child: Dismissible(
                key: UniqueKey(),
                direction: DismissDirection.endToStart,
                onDismissed: (_) {
                  onDissmisibleAction!(downloadTask!);
                  // cartController.dismissItem(index);
                },
                background: Container(
                  color: Colors.red,
                  height: 100.0,
                  // margin: EdgeInsets.symmetric(horizontal: 15),
                  alignment: Alignment.centerRight,
                  child: Padding(
                    padding: EdgeInsets.symmetric(horizontal: 15.0),
                    child: const Icon(
                      Icons.delete,
                      color: Colors.white,
                    ),
                  ),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: <Widget>[
                    Expanded(
                      child:
                          // downloadTask!.status == DownloadTaskStatus.failed
                          //     ?
                          Container(
                        height: 50,
                        alignment: Alignment.centerLeft,
                        child: Text(
                          downloadTask!.status == DownloadTaskStatus.complete
                              ? downloadTask!.fileName!
                              : downloadTask!.status ==
                                      DownloadTaskStatus.failed
                                  ? 'Download failed'
                                  : downloadTask!.status ==
                                          DownloadTaskStatus.paused
                                      ? 'Download paused'
                                      : 'Downloading...',
                          maxLines: 1,
                          softWrap: true,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      // : Text(
                      //     downloadTask!.status == DownloadTaskStatus.complete
                      //         ? downloadTask!.filename!
                      //         : 'Download in progress...',
                      //     maxLines: 1,
                      //     softWrap: true,
                      //     overflow: TextOverflow.ellipsis,
                      //   ),
                    ),
                    Padding(
                      padding: const EdgeInsets.only(left: 8.0),
                      child: _buildActionForTask(downloadTask!),
                    ),
                  ],
                ),
              ),
            ),
          ].toList(),
        ),
      ),
    );
  }

  Widget? _buildActionForTask(CDownloadTask task) {
    if (task.status == DownloadTaskStatus.undefined) {
      return RawMaterialButton(
        onPressed: () => onActionClick!(task),
        child: const Icon(Icons.file_download),
        shape: CircleBorder(),
        constraints: BoxConstraints(minHeight: 32.0, minWidth: 32.0),
      );
    } else if (task.status == DownloadTaskStatus.running) {
      return Row(
        mainAxisSize: MainAxisSize.min,
        mainAxisAlignment: MainAxisAlignment.end,
        children: [
          // Text('${task.progress} %', style: TextStyle(color: Colors.green)),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceEvenly,
            children: [
              RawMaterialButton(
                onPressed: () {
                  onActionClick!(task);
                },
                child: Icon(Icons.pause, color: Colors.red),
                shape: CircleBorder(),
                constraints: BoxConstraints(minHeight: 32.0, minWidth: 32.0),
              ),
              Text('${task.progress} %', style: TextStyle(color: Colors.red)),
            ],
          ),
        ],
      );
    } else if (task.status == DownloadTaskStatus.paused) {
      return Row(
        mainAxisAlignment: MainAxisAlignment.spaceEvenly,
        children: [
          RawMaterialButton(
            onPressed: () {
              onActionClick!(task);
            },
            child: Icon(Icons.play_arrow, color: Colors.green),
            shape: CircleBorder(),
            constraints: BoxConstraints(minHeight: 32.0, minWidth: 32.0),
          ),
          Text('${task.progress} %', style: TextStyle(color: Colors.red)),
        ],
      );
    } else if (task.status == DownloadTaskStatus.complete) {
      final downloadType = task.fileName?.split('.').last == 'mp4' ? DownloadType.video : DownloadType.audio;

      return Row(
        mainAxisSize: MainAxisSize.min,
        mainAxisAlignment: MainAxisAlignment.end,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceEvenly,
            children: [
              RawMaterialButton(
                onPressed: () => shareFile(task.url),
                child: const Icon(Icons.share, color: Colors.grey),
                shape: const CircleBorder(),
                constraints:
                    const BoxConstraints(minHeight: 32.0, minWidth: 32.0),
              ),
              Icon(downloadType == DownloadType.video ? Icons.play_arrow : Icons.music_note, color: Colors.red),
              Text('Done', style: TextStyle(color: Colors.red)),
            ],
          ),
          // RawMaterialButton(
          //   onPressed: () {
          //     onActionClick!(task);
          //   },
          //   child: const Icon(Icons.delete_forever, color: Colors.red),
          //   shape: const CircleBorder(),
          //   constraints: const BoxConstraints(minHeight: 32.0, minWidth: 32.0),
          // )
        ],
      );
    } else if (task.status == DownloadTaskStatus.canceled) {
      return const Text('Canceled', style: TextStyle(color: Colors.red));
    } else if (task.status == DownloadTaskStatus.failed) {
      return Row(
        mainAxisSize: MainAxisSize.min,
        mainAxisAlignment: MainAxisAlignment.end,
        children: [
          const Text('Failed', style: TextStyle(color: Colors.red)),
          RawMaterialButton(
            onPressed: () {
              onActionClick!(task);
            },
            child: const Icon(
              Icons.refresh,
              color: Colors.green,
            ),
            shape: const CircleBorder(),
            constraints: const BoxConstraints(minHeight: 32.0, minWidth: 32.0),
          )
        ],
      );
    } else if (task.status == DownloadTaskStatus.enqueued) {
      return const Text('Pending', style: TextStyle(color: Colors.orange));
    } else {
      return null;
    }
  }
}