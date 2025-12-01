import 'package:flutter/material.dart';
// import 'package:flutter/scheduler.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:shared_preferences/shared_preferences.dart';

class ThemeProviderViewModel extends BaseModel {
  late ThemeMode themeMode = ThemeMode.light;

  getThemeModeFromLocalStorage() async {
    final prefs = await SharedPreferences.getInstance();
    themeMode =
        prefs.getBool('darkMode') == true ? ThemeMode.dark : ThemeMode.light;
    notifyListeners();
  }

  setThemeModeToLocalStorage() async {
    final prefs = await SharedPreferences.getInstance();
    prefs.setBool('darkMode', themeMode == ThemeMode.dark);
    notifyListeners();
  }

  bool get isDarkMode {
    if (themeMode == ThemeMode.dark) {
      // final brightness = SchedulerBinding.instance!.window.platformBrightness;
      return true;
    } else {
      return false;
    }

    // if (themeMode == ThemeMode.system) {
    //   final brightness = SchedulerBinding.instance!.window.platformBrightness;
    //   return brightness == Brightness.dark;
    // } else {
    //   return themeMode == ThemeMode.dark;
    // }
  }

  void toggleTheme(bool isOn) {
    themeMode = isOn ? ThemeMode.dark : ThemeMode.light;
    debugPrint(themeMode.toString());
    AppData.themeMode = themeMode;
    // notifyListeners();
  }
}

class MyThemes {
  static final darkTheme = ThemeData(
    scaffoldBackgroundColor: Colors.grey.shade900,
    primaryColor: Colors.black,
    iconTheme: IconThemeData(color: Colors.white, opacity: 0.8),
    hintColor: Colors.white,
    // buttonColor: Colors.white,
    secondaryHeaderColor: Colors.white,
    appBarTheme: ThemeData.dark()
        .appBarTheme
        .copyWith(surfaceTintColor: Colors.transparent),
    dialogTheme: ThemeData.dark().dialogTheme.copyWith(
          backgroundColor: ThemeData.dark().scaffoldBackgroundColor,
          surfaceTintColor: Colors.transparent,
        ),
    drawerTheme: ThemeData.dark().drawerTheme.copyWith(
          surfaceTintColor: Colors.transparent,
          backgroundColor: ThemeData.dark().scaffoldBackgroundColor,
        ),
    colorScheme: ColorScheme.dark().copyWith(
      background: Colors.black.withOpacity(0.6),
      secondary: Colors.white,
    ),
  );

  static final lightTheme = ThemeData(
      scaffoldBackgroundColor: Colors.white,
      primaryColor: Colors.white,
      iconTheme: IconThemeData(color: Colors.red, opacity: 0.8),
      hintColor: Colors.grey,
      secondaryHeaderColor: Colors.black,
      appBarTheme: ThemeData.light()
          .appBarTheme
          .copyWith(surfaceTintColor: Colors.transparent),
      dialogTheme: ThemeData.light()
          .dialogTheme
          .copyWith(surfaceTintColor: Colors.transparent),
      drawerTheme: ThemeData.light().drawerTheme.copyWith(
            surfaceTintColor: Colors.transparent,
            backgroundColor: Colors.white,
          )

      // colorScheme: ColorScheme.light().copyWith(
      //   background: Colors.black.withOpacity(0.6),
      //   secondary: Colors.black,
      // ),
      );
}
