class AutocompleteModel {
  String query;
  int popularity;

  AutocompleteModel.fromMap(Map<String, dynamic> map)
      : query = map['query'],
        popularity = map['popularity'];
}
