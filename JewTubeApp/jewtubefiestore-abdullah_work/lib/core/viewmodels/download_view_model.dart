import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';

import '../../screens/video_player_2/player/download_task.dart';

class DownloadViewModel extends BaseModel {
  List<CDownloadTask>? downloadTaskList = [];

  Future<void> loadDownloadedFilesList() async {
    //downloadTaskList = await FlutterDownloader.loadTasks();
    setState(ViewState.Idle);
    // notifyListeners();
  }

  Future<void> removeDownloadedTask(String taskId) async {
    //await FlutterDownloader.remove(taskId: taskId);
    loadDownloadedFilesList();
  }
}
