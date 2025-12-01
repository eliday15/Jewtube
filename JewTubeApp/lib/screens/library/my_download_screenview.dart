import 'dart:io';
import 'dart:isolate';
import 'dart:ui';
import 'package:flutter/material.dart';
import 'package:open_file/open_file.dart';
import 'package:path_provider/path_provider.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../core/viewmodels/homeviewmodel.dart';
import '../../core/viewmodels/videoplayer/videoplaymodel.dart';
import '../video_player_2/player/player_controller.dart';
import '../video_player_2/player/download_task.dart';
import 'local_widgets/mydownload_item.dart';

class MyDownloadScreen extends StatefulWidget {
  const MyDownloadScreen({Key? key}) : super(key: key);

  @override
  State<MyDownloadScreen> createState() => _MyDownloadScreenState();
}

class _MyDownloadScreenState extends State<MyDownloadScreen> {
  final ReceivePort _port = ReceivePort();
  late Future<void> _loadFuture;

  late HomeViewModel videosViewModel;
  late PlayerController playerController;

  @override
  void initState() {
    super.initState();
    _bindBackgroundIsolate();
    _loadFuture = _loadTasks();
  }

  @override
  void dispose() {
    _unbindBackgroundIsolate();
    super.dispose();
  }

  Future<void> _loadTasks() async {
    final controller = Provider.of<PlayerController>(context, listen: false);
    // Ensure downloads are initialized (synchronized across multiple callers)
    await controller.ensureInitialized();
  }

  @override
  Widget build(BuildContext context) {
    videosViewModel = Provider.of<HomeViewModel>(context, listen: false);
    playerController = Provider.of<PlayerController>(context);

    return Scaffold(
      appBar: AppBar(
        centerTitle: true,
        leading: IconButton(
          icon: Icon(Icons.arrow_back,
              color: Theme.of(context).colorScheme.secondary),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          'Downloads',
          style: TextStyle(color: Theme.of(context).colorScheme.secondary),
        ),
        elevation: 0.0,
        backgroundColor: Colors.transparent,
      ),
      body: FutureBuilder<void>(
        future: _loadFuture,
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done) {
            return const Center(child: CircularProgressIndicator());
          }

          final tasks = playerController.downloadTasks;

          if (tasks.isEmpty) {
            return const Center(child: Text('No downloads'));
          }

          return ListView.builder(
            padding: const EdgeInsets.only(bottom: 16),
            itemCount: tasks.length,
            itemBuilder: (context, index) {
              final task = tasks[index];
              return MyDownloadItem(
                downloadTask: task,
                onItemClick: (_) async {
                  if (task.type == DownloadType.video) {
                    final videoId = task.id.replaceAll('_video', '');
                    final video = task.video;
                    final channel = task.channel;

                    final videoModelService =
                    Provider.of<VideoPlayViewModel>(context, listen: false);
                    videoModelService.playDownloadedVideoFromAnyScreen(context, downloadTask: task, video: video, channel: channel);
                  }
                  else if (task.type == DownloadType.audio) {
                    // Play on local installed audio player
                    // Use platform-appropriate directory (Android: external, iOS: documents)
                    Directory? dir;
                    if (Platform.isIOS) {
                      dir = await getApplicationDocumentsDirectory();
                    } else {
                      dir = await getExternalStorageDirectory();
                    }
                    if (dir == null) {
                      print('Failed to get download directory');
                      return;
                    }
                    final file = File('${dir.path}/${task.fileName}');

                    if (await file.exists()) {
                      final result = await OpenFile.open(file.path);
                      print('OpenFile result: ${result.message}');
                    } else {
                      print('File not found: ${file.path}');
                    }
                  }
                },
                onActionClick: (t) {
                  if (t.status == DownloadTaskStatus.paused) {
                    playerController.resumeDownload(t.id);
                  } else if (t.status == DownloadTaskStatus.running) {
                    playerController.pauseDownload(t.id);
                  }
                },
                onDissmisibleAction: (t) {
                  playerController.deleteDownload(t.id);
                },
              );
            },
          );
        },
      ),
    );
  }

  void _bindBackgroundIsolate() {
    bool isSuccess = IsolateNameServer.registerPortWithName(
        _port.sendPort, 'downloader_send_port');
    if (!isSuccess) {
      _unbindBackgroundIsolate();
      _bindBackgroundIsolate();
      return;
    }
    _port.listen((dynamic data) {
      final String id = data[0];
      final DownloadTaskStatus status = DownloadTaskStatus.fromInt(data[1]);
      final int progress = data[2];

      final controller = Provider.of<PlayerController>(context, listen: false);
      final task = controller.getDownload(id);
      if (task != null) {
        task.status = status;
        task.progress = progress;
        controller.notifyListeners();
      }
    });
  }

  void _unbindBackgroundIsolate() {
    IsolateNameServer.removePortNameMapping('downloader_send_port');
  }

  @pragma('vm:entry-point')
  static void downloadCallback(String id, int status, int progress) {
    final SendPort? send =
    IsolateNameServer.lookupPortByName('downloader_send_port');
    send?.send([id, status, progress]);
  }
}
