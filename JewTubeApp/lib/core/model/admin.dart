
class AdminData {
  String uid;
  String accessKey;
  String secretKey;
  String baseUrl;
  String bucketName;

  Map<String, dynamic> toMap() {
    return {'accessKey': accessKey, 'secretKey': secretKey};
  }

  AdminData.fromMap(map, {required this.uid})
      : accessKey = map['accessKey'],
        secretKey = map['secretKey'],
        baseUrl = map['baseurl'],
        bucketName = map['bucketname'];

}
