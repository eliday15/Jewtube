import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:path_provider/path_provider.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'video_service.dart';
import 'fast_video_service.dart';
import 'dart:convert';

/// Service to migrate from old slow encryption to new fast encryption
class EncryptionMigrationService {
  final VideoService _oldVideoService = VideoService();
  final FastVideoService _fastVideoService = FastVideoService();

  /// Check if migration is needed
  Future<bool> isMigrationNeeded() async {
    final prefs = await SharedPreferences.getInstance();
    final migrationVersion = prefs.getInt('encryption_version') ?? 1;
    return migrationVersion < 2;
  }

  /// Get list of files that need migration
  Future<List<String>> getFilesToMigrate() async {
    final directory = await getApplicationDocumentsDirectory();
    final files = directory.listSync();
    final oldEncryptedFiles = <String>[];

    for (final file in files) {
      if (file is File && file.path.endsWith('.mp4.enc')) {
        // Check if it's old format by trying to read the header
        try {
          final bytes = await file.openRead(0, 10).first;
          final header = utf8.decode(bytes, allowMalformed: true);
          
          // New format starts with JEWTUBE_V2
          if (!header.startsWith('JEWTUBE_V2')) {
            oldEncryptedFiles.add(file.path);
          }
        } catch (e) {
          // If we can't read it properly, it's probably old format
          oldEncryptedFiles.add(file.path);
        }
      }
    }

    return oldEncryptedFiles;
  }

  /// Migrate a single file
  Future<void> migrateFile(String oldFilePath) async {
    print('Migrating file: $oldFilePath');
    
    try {
      // Extract episode ID from filename
      final filename = oldFilePath.split('/').last;
      final episodeId = filename.replaceAll('.mp4.enc', '');
      
      // Create temporary decrypted file
      final tempDir = await getTemporaryDirectory();
      final tempDecryptedPath = '${tempDir.path}/temp_$episodeId.mp4';
      
      // Decrypt using old method
      print('Decrypting with old method...');
      final decryptedBytes = await compute(
        _oldVideoService.decryptFileWrapper,
        [oldFilePath],
      );
      
      // Write decrypted bytes to temp file
      final tempFile = File(tempDecryptedPath);
      await tempFile.writeAsBytes(decryptedBytes);
      
      // Create new encrypted file path
      final newFilePath = oldFilePath.replaceAll('.mp4.enc', '.v2.enc');
      
      // Encrypt using new fast method
      print('Encrypting with new fast method...');
      await compute(
        FastVideoService.fastEncryptFileWrapper,
        [tempDecryptedPath, newFilePath, episodeId],
      );
      
      // Delete temp file
      await tempFile.delete();
      
      // Delete old encrypted file
      await File(oldFilePath).delete();
      
      // Rename new file to match old naming convention
      await File(newFilePath).rename(oldFilePath);
      
      print('Migration completed for: $oldFilePath');
    } catch (e) {
      print('Error migrating file $oldFilePath: $e');
      throw e;
    }
  }

  /// Migrate all old encrypted files
  Future<void> migrateAllFiles({
    Function(int current, int total)? onProgress,
  }) async {
    final filesToMigrate = await getFilesToMigrate();
    
    if (filesToMigrate.isEmpty) {
      print('No files to migrate');
      return;
    }

    print('Found ${filesToMigrate.length} files to migrate');
    
    for (int i = 0; i < filesToMigrate.length; i++) {
      onProgress?.call(i + 1, filesToMigrate.length);
      await migrateFile(filesToMigrate[i]);
    }

    // Mark migration as complete
    final prefs = await SharedPreferences.getInstance();
    await prefs.setInt('encryption_version', 2);
    
    print('Migration completed successfully');
  }

  /// Check if a file is using the new format
  Future<bool> isNewFormat(String filePath) async {
    try {
      final file = File(filePath);
      if (!await file.exists()) {
        return false;
      }

      final bytes = await file.openRead(0, 10).first;
      final header = utf8.decode(bytes, allowMalformed: true);
      return header.startsWith('JEWTUBE_V2');
    } catch (e) {
      return false;
    }
  }
}