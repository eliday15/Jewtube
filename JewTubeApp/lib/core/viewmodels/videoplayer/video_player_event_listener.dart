import 'package:better_player/better_player.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';

class VideoPlayEventListenerProvider extends BaseModel {
  Duration? progress;
  Duration? duration;

  // Video Player Progress Start
  void onPlayerEvent(BetterPlayerEvent event) {
    if (_checkIfCanProcessPlayerEvent(event)) {
      progress = event.parameters!['progress'];
      duration = event.parameters!['duration'];

      Future.delayed(Duration.zero, () => setState(ViewState.Idle));
    }
  }

  bool _checkIfCanProcessPlayerEvent(BetterPlayerEvent event) {
    return event.betterPlayerEventType == BetterPlayerEventType.progress &&
        event.parameters != null &&
        event.parameters!['progress'] != null &&
        event.parameters!['duration'] != null;
  }
}