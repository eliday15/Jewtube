import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';

class NavBarViewModel extends BaseModel {
  double navBarHeight = 90.0;
  bool isFloatingButtonVisible = true;

  void updateNavBarHeight(double value) {
    if (value >= 0.0 && value <= 90.0) {
      navBarHeight = value;
      // debugPrint("navBarHeight: $navBarHeight");
      setState(ViewState.Idle);
    }
  }

  void toggleFloatingButton(bool value) {
    isFloatingButtonVisible = value;
    navBarHeight = 90.0;
    setState(ViewState.Idle);
  }
}
