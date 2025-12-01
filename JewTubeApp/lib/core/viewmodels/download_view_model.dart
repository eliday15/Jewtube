import 'package:flutter/widgets.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';

import '../../screens/video_player_2/player/download_task.dart';

class DownloadViewModel extends BaseModel {
  List<CDownloadTask>? downloadTaskList = [];

  Future<void> loadDownloadedFilesList() async {
    //downloadTaskList = await FlutterDownloader.loadTasks();
    // Defer notification to after build phase to avoid "setState during build" error
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _state = ViewState.Idle;
      notifyListeners();
    });
  }

  // Direct state setter without notification (for internal use)
  ViewState _state = ViewState.Idle;

  Future<void> removeDownloadedTask(String taskId) async {
    //await FlutterDownloader.remove(taskId: taskId);
    loadDownloadedFilesList();
  }
}
