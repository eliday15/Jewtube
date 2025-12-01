import 'dart:convert';
import 'dart:io';
import 'dart:isolate';
import 'dart:ui';
import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_downloader/flutter_downloader.dart';
import 'package:path_provider/path_provider.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../../services/courses/video_service.dart';
import '../../services/courses/fast_video_service.dart';

@pragma('vm:entry-point')
class CourseDownloadProvider with ChangeNotifier {
  final VideoService _videoService = VideoService();
  final FastVideoService _fastVideoService = FastVideoService();

  final ReceivePort _port = ReceivePort(); // Declaración del ReceivePort
  Map<String, int> _taskIdToEpisodeId = {}; // taskId -> episodeId
  Map<int, Map<String, dynamic>> _downloadedEpisodes = {}; // episodeId -> {filePath, downloadDate}
  List<int> _currentDownloadingIds = []; // episodeIds
  Map<int, int> _downloadProgress = {}; // taskId -> progress

  CourseDownloadProvider() {
    _loadDownloadedEpisodes();
    _registerCallback();
    _checkAndMigrateOldFiles();
  }

  /// Check and migrate old encrypted files to new format
  Future<void> _checkAndMigrateOldFiles() async {
    try {
      final directory = await getApplicationDocumentsDirectory();
      
      for (final episodeEntry in _downloadedEpisodes.entries) {
        final filePath = episodeEntry.value['filePath'] as String;
        final file = File(filePath);
        
        if (await file.exists()) {
          // Check if it's old format
          try {
            final bytes = await file.openRead(0, 10).first;
            final header = utf8.decode(bytes, allowMalformed: true);
            
            if (!header.startsWith('JEWTUBE_V2')) {
              print('Found old format file, migrating: $filePath');
              
              // Migrate in background
              compute(_migrateOldFile, filePath).then((_) {
                print('Migration completed for: $filePath');
              }).catchError((e) {
                print('Migration failed for $filePath: $e');
              });
            } else {
              print('File already using fast encryption: $filePath');
            }
          } catch (e) {
            // If we can't read the header, assume it's old format
            print('Cannot read header, assuming old format: $filePath');
            compute(_migrateOldFile, filePath).then((_) {
              print('Migration completed for: $filePath');
            }).catchError((e) {
              print('Migration failed for $filePath: $e');
            });
          }
        }
      }
    } catch (e) {
      print('Error checking for old files: $e');
    }
  }

  /// Migrate old encrypted file to new format
  @pragma('vm:entry-point')
  static Future<void> _migrateOldFile(String oldFilePath) async {
    final videoService = VideoService();
    final fastVideoService = FastVideoService();
    
    try {
      // Extract episode ID from filename
      final filename = oldFilePath.split('/').last;
      final episodeId = filename.replaceAll('.mp4.enc', '');
      
      // Create temporary decrypted file
      final tempDir = Directory.systemTemp;
      final tempDecryptedPath = '${tempDir.path}/temp_migrate_$episodeId.mp4';
      
      // Decrypt using old method
      final decryptedBytes = await videoService.decryptFile(oldFilePath);
      
      // Write decrypted bytes to temp file
      final tempFile = File(tempDecryptedPath);
      await tempFile.writeAsBytes(decryptedBytes);
      
      // Create new encrypted file path
      final newFilePath = oldFilePath.replaceAll('.enc', '.new.enc');
      
      // Encrypt using new fast method
      await fastVideoService.fastEncryptFile(tempDecryptedPath, newFilePath, episodeId);
      
      // Delete temp file
      await tempFile.delete();
      
      // Replace old file with new one
      await File(oldFilePath).delete();
      await File(newFilePath).rename(oldFilePath);
      
      print('Migration completed for: $oldFilePath');
    } catch (e) {
      print('Error migrating file $oldFilePath: $e');
    }
  }

  // Getters
  Map<int, Map<String, dynamic>> get downloadedEpisodes => _downloadedEpisodes;
  List<int> get currentDownloadingIds => _currentDownloadingIds;
  Map<int, int> get downloadProgress => _downloadProgress;

  // Check and request storage permissions
  Future<bool> _checkAndRequestStoragePermission() async {
    if (Platform.isAndroid) {
      final androidInfo = await DeviceInfoPlugin().androidInfo;
      if (androidInfo.version.sdkInt >= 33) {
        // Android 13+ doesn't need storage permission for app-specific directories
        return true;
      } else if (androidInfo.version.sdkInt >= 30) {
        // Android 11-12
        final status = await Permission.manageExternalStorage.status;
        if (!status.isGranted) {
          final result = await Permission.manageExternalStorage.request();
          return result.isGranted;
        }
        return true;
      } else {
        // Android 10 and below
        final status = await Permission.storage.status;
        if (!status.isGranted) {
          final result = await Permission.storage.request();
          return result.isGranted;
        }
        return true;
      }
    }
    // iOS doesn't need special permissions for app documents directory
    return true;
  }

  // Descargar y encriptar un episodio
  Future<void> downloadEpisode(int episodeId, String videoUrl, String fileName) async {
    try {
      // Check permissions first
      final hasPermission = await _checkAndRequestStoragePermission();
      if (!hasPermission) {
        print("Storage permission denied");
        return;
      }

      final directory = await getApplicationDocumentsDirectory();
      final savePath = "${directory.path}/$fileName";

      // Check if the file already exists
      final file = File(savePath);
      if (await file.exists()) {
        await file.delete();
      }

      print("Starting download for episode $episodeId");
      print("Download URL: $videoUrl");
      print("Save path: $savePath");

      // Enqueue descarga con FlutterDownloader
      final taskId = await FlutterDownloader.enqueue(
        url: videoUrl,
        savedDir: directory.path,
        fileName: fileName,
        showNotification: true,
        openFileFromNotification: false,
        saveInPublicStorage: false,  // Use app-specific directory
        requiresStorageNotLow: false,  // Don't check for storage
        timeout: 10800000,  // 3 hours timeout
      );

      if (taskId != null) {
        print("Download task created with ID: $taskId");
        _taskIdToEpisodeId[taskId] = episodeId;
        _currentDownloadingIds.add(episodeId);
        _downloadProgress[episodeId] = 0;
        notifyListeners();
      } else {
        print("Failed to create download task");
      }
    } catch (e) {
      print("Error al descargar el episodio: $e");
      _currentDownloadingIds.remove(episodeId);
      notifyListeners();
    }
  }

  // Cargar episodios descargados desde almacenamiento local
  Future<void> _loadDownloadedEpisodes() async {
    final prefs = await SharedPreferences.getInstance();
    final jsonEpisodes = prefs.getString('downloadedEpisodes') ?? "{}";
    final Map<String, dynamic> stringifiedEpisodes = Map<String, dynamic>.from(json.decode(jsonEpisodes));
    _downloadedEpisodes = stringifiedEpisodes.map(
          (key, value) => MapEntry(
        int.parse(key),
        {
          'filePath': value['filePath'],
          'downloadDate': DateTime.parse(value['downloadDate']),
        },
      ),
    );
    notifyListeners();
  }

  // Guardar episodios descargados en almacenamiento local
  Future<void> _saveDownloadedEpisodes() async {
    final prefs = await SharedPreferences.getInstance();
    final Map<String, Map<String, dynamic>> stringifiedEpisodes = _downloadedEpisodes.map(
          (key, value) => MapEntry(
        key.toString(),
        {'filePath': value['filePath'], 'downloadDate': value['downloadDate'].toIso8601String()},
      ),
    );
    prefs.setString('downloadedEpisodes', json.encode(stringifiedEpisodes));
  }

  Future<void> deleteEpisode(int episodeId) async {
    if (_downloadedEpisodes.containsKey(episodeId)) {
      final filePath = _downloadedEpisodes[episodeId]!['filePath'];
      final file = File(filePath);

      if (file.existsSync()) {
        await file.delete();
      }

      _downloadedEpisodes.remove(episodeId);
      await _saveDownloadedEpisodes();
      notifyListeners();
    }
  }

  // Registrar el callback para FlutterDownloader
  void _registerCallback() {
    IsolateNameServer.removePortNameMapping('downloader_send_port1');
    IsolateNameServer.registerPortWithName(_port.sendPort, 'downloader_send_port1');

    _port.listen((dynamic data) async {
      final String id = data[0];
      final int status = data[1];
      final int progress = data[2];

      // Find the episode ID from the task ID mapping
      final episodeId = _taskIdToEpisodeId[id];
      if (episodeId == null) {
        print("Warning: Received update for unknown task ID: $id");
        return;
      }

      if (DownloadTaskStatus.fromInt(status) == DownloadTaskStatus.complete) {
        try {
          print("Download completed for episode: $episodeId");
          
          // Buscar el episodio correspondiente
          final directory = await getApplicationDocumentsDirectory();
          final savePath = "${directory.path}/$episodeId.mp4";
          final encryptedPath = "${directory.path}/$episodeId.enc";  // New format uses .enc

          // Verify the downloaded file exists
          final downloadedFile = File(savePath);
          if (!await downloadedFile.exists()) {
            print("Error: Downloaded file does not exist at $savePath");
            _currentDownloadingIds.remove(episodeId);
            _downloadProgress.remove(episodeId);
            _taskIdToEpisodeId.remove(id);
            notifyListeners();
            return;
          }

          print("File size before encryption: ${await downloadedFile.length()} bytes");

          // Use fast encryption instead of slow AES-GCM
          print("Starting fast encryption for episode $episodeId");
          await compute(FastVideoService.fastEncryptFileWrapper, [savePath, encryptedPath, episodeId.toString()]);
          print("Fast encryption completed for episode $episodeId");

          // Verify encrypted file was created
          final encryptedFile = File(encryptedPath);
          if (!await encryptedFile.exists()) {
            print("Error: Encrypted file was not created at $encryptedPath");
            _currentDownloadingIds.remove(episodeId);
            _downloadProgress.remove(episodeId);
            _taskIdToEpisodeId.remove(id);
            notifyListeners();
            return;
          }

          print("Encrypted file size: ${await encryptedFile.length()} bytes");

          // Eliminar el archivo original
          if (downloadedFile.existsSync()) {
            await downloadedFile.delete();
            print("Original file deleted");
          }

          // Guardar el episodio descargado
          _downloadedEpisodes[episodeId] = {
            'filePath': encryptedPath,
            'downloadDate': DateTime.now(),
          };
          await _saveDownloadedEpisodes();
          _currentDownloadingIds.remove(episodeId);
          _downloadProgress.remove(episodeId);
          _taskIdToEpisodeId.remove(id);
          notifyListeners();
          
          print("Episode $episodeId saved successfully to downloads");
        } catch (e) {
          print("Error processing downloaded episode: $e");
          _currentDownloadingIds.remove(episodeId);
          _downloadProgress.remove(episodeId);
          _taskIdToEpisodeId.remove(id);
          notifyListeners();
        }
      }
      else if (DownloadTaskStatus.fromInt(status) == DownloadTaskStatus.failed) {
        print("Download failed for episode: $episodeId");
        _currentDownloadingIds.remove(episodeId);
        _downloadProgress.remove(episodeId);
        _taskIdToEpisodeId.remove(id);
        notifyListeners();
      }
      else if (DownloadTaskStatus.fromInt(status) == DownloadTaskStatus.canceled) {
        print("Download canceled for episode: $episodeId");
        _currentDownloadingIds.remove(episodeId);
        _downloadProgress.remove(episodeId);
        _taskIdToEpisodeId.remove(id);
        notifyListeners();
      }
      else {
        _downloadProgress[episodeId] = progress;
        notifyListeners();
      }
    });

    FlutterDownloader.registerCallback(downloadCallback);
  }

  // Callback de nivel superior para FlutterDownloader
  @pragma('vm:entry-point')
  static void downloadCallback(String id, int status, int progress) {
    final SendPort? send = IsolateNameServer.lookupPortByName('downloader_send_port1');
    send?.send([id, status, progress]);
  }

  // Liberar recursos al destruir el Provider
  @override
  void dispose() {
    IsolateNameServer.removePortNameMapping('downloader_send_port1');
    super.dispose();
  }
}