class RoutingData {
  final String route;
  final Map<String, Object> _queryParameters;
  RoutingData({
    required this.route,
    required Map<String, Object> queryParameters,
  }) : _queryParameters = queryParameters;
  operator [](String key) => _queryParameters[key];
}
