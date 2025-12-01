import 'package:jewtubefirestore/utils/config/app_config.dart';

class CoursesData {
  /// Course server base URL - configured via AppConfig
  /// Change AppConfig.isProduction to switch between environments
  static String get courseServerBaseUrl => AppConfig.courseServerBaseUrl;
}
