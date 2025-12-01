import 'package:shared_preferences/shared_preferences.dart';

class Prefs {
  static late SharedPreferences _prefs;

  /// Llamar desde `main()` antes de correr la app
  static Future<void> init() async {
    _prefs = await SharedPreferences.getInstance();
  }

  static bool contains(String key) => _prefs.containsKey(key);

  static String? getString(String key) => _prefs.getString(key);

  static int? getInt(String key) => _prefs.getInt(key);

  static bool? getBool(String key) => _prefs.getBool(key);

  static List<String>? getStringList(String key) => _prefs.getStringList(key);

  static Future<bool> setString(String key, String value) => _prefs.setString(key, value);

  static Future<bool> setInt(String key, int value) => _prefs.setInt(key, value);

  static Future<bool> setBool(String key, bool value) => _prefs.setBool(key, value);

  static Future<bool> setStringList(String key, List<String> value) => _prefs.setStringList(key, value);

  static Future<bool> remove(String key) => _prefs.remove(key);

  static Future<bool> clear() => _prefs.clear();
}
