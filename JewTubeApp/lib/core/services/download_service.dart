import 'dart:io';

import 'package:dio/dio.dart';
import 'package:path_provider/path_provider.dart';

class DownloadService {
  final Dio _dio = Dio();

  Future<void> downloadFile({
    required String url,
    required String fileName,
    required Function(int received, int total) onProgress,
    required CancelToken cancelToken,
    int resumeFrom = 0,
  }) async {
    final dir = await getApplicationDocumentsDirectory();
    final file = File('${dir.path}/$fileName');

    final Map<String, dynamic> headers = resumeFrom > 0
        ? {"range": "bytes=$resumeFrom-"}
        : {};

    final response = await _dio.download(
      url,
      file.path,
      options: Options(headers: headers, responseType: ResponseType.bytes),
      cancelToken: cancelToken,
      onReceiveProgress: onProgress,
      deleteOnError: true,
    );
  }
}