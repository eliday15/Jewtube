import 'package:shared_preferences/shared_preferences.dart';

class SharedPreferencesService {
  late SharedPreferences _prefs;

  SharedPreferencesService._privateConstructor();

  static final SharedPreferencesService instance =
      SharedPreferencesService._privateConstructor();

  Future<void> initialize() async {
    _prefs = await SharedPreferences.getInstance();
  }

  // Getter and setter methods for your shared preferences go here
  List<String> get languageFilter => _prefs.getStringList('languagefilter') ?? [];

  set languageFilter(List<String> value) {
    _prefs.setStringList('languagefilter', value);
  }
}
