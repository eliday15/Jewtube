import '../../../generated/l10n.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/viewmodels/nav_bar_viewmodel.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:provider/provider.dart';

const double navIconSize = 25;

class BottomNavBarWidget extends StatelessWidget {
  final void Function(int index) onItemTap;
  final int selectedIndex;

  const BottomNavBarWidget({
    required this.onItemTap,
    required this.selectedIndex,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Consumer<NavBarViewModel>(builder: (_, model, __) {
      // debugPrint("BottomNavBarWidget height: ${model.navBarHeight}");
      return AnimatedContainer(
        decoration: BoxDecoration(
          color: Theme.of(context).scaffoldBackgroundColor,
          boxShadow: <BoxShadow>[
            BoxShadow(
              color: Colors.black.withOpacity(0.1),
              blurRadius: 14,
            ),
          ],
        ),
        duration: const Duration(milliseconds: 200),
        height: model.navBarHeight,
        padding: const EdgeInsets.symmetric(horizontal: 16),
        child: Wrap(
          children: [
            ClipRRect(
              child: BottomNavigationBar(
                type: BottomNavigationBarType.fixed,
                selectedItemColor: MyColors.primaryColor,
                selectedLabelStyle: TextStyle(fontSize: 11),
                unselectedLabelStyle: TextStyle(fontSize: 11),
                items: <BottomNavigationBarItem>[
                  bottomNavigationBarItem(
                    icon:
                        Icon(Icons.home, color: getColor(0), size: navIconSize),
                    label: S.of(context).home,
                  ),
                  bottomNavigationBarItem(
                    icon: Icon(Icons.explore,
                        color: getColor(1), size: navIconSize),
                    label: S.of(context).explore,
                    right: 16.0,
                  ),
                  bottomNavigationBarItem(
                    icon: Container(
                      child: Icon(Icons.add, size: 32.0),
                      padding: EdgeInsets.all(4.0),
                      // margin: EdgeInsets.fromLTRB(0, 10.0, 0, 0.0),
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.all(Radius.circular(100.0)),
                        border: Border.all(color: getColor(2)),
                      ),
                    ),
                    label: '',
                  ),
                  bottomNavigationBarItem(
                    icon: Icon(Icons.subscriptions,
                        color: getColor(3), size: navIconSize),
                    label: S.of(context).subscriptions,
                    left: 16.0,
                  ),
                  bottomNavigationBarItem(
                    icon: Icon(Icons.video_library,
                        color: getColor(4), size: navIconSize),
                    label: S.of(context).downloads,
                  ),
                ],
                currentIndex: selectedIndex,
                elevation: 20.0,
                backgroundColor: Theme.of(context).scaffoldBackgroundColor,
                onTap: (index) => onItemTap(index),
              ),
            )
          ],
        ),
      );
    });
  }

  BottomNavigationBarItem bottomNavigationBarItem({
    required Widget icon,
    required String label,
    double left = 0.0,
    double right = 0.0,
  }) {
    return BottomNavigationBarItem(
      icon: Padding(
        padding: EdgeInsets.only(
          bottom: label.isEmpty ? 0.0 : 8.0,
          top: label.isEmpty ? 8.0 : 0.0,
        ),
        child: icon,
      ),
      label: label,
    );
  }

  getColor(int index) {
    if (index == selectedIndex) {
      return MyColors.primaryColor;
    } else {
      return MyColors.greyColor;
    }
  }
}
