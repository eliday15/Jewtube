import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';
import 'package:crypto/crypto.dart';
import 'package:path_provider/path_provider.dart';

/// Fast video encryption service similar to Spotify's approach
/// Only encrypts critical parts of the video for DRM protection
/// while maintaining fast access and playback performance
class FastVideoService {
  static const int HEADER_SIZE = 1024 * 1024; // 1MB header encryption
  static const int CHUNK_SIZE = 64 * 1024; // 64KB chunks for streaming
  static const String MAGIC_HEADER = "JEWTUBE_V2";
  
  // Generate unique key per video from master key and video ID
  Uint8List _generateVideoKey(String videoId) {
    final masterKey = "ECHJewTube123456".padRight(32).substring(0, 32);
    final bytes = utf8.encode('$masterKey:$videoId');
    final digest = sha256.convert(bytes);
    return Uint8List.fromList(digest.bytes);
  }

  /// Fast encryption that only protects the header
  /// Returns metadata about the encrypted file
  Future<Map<String, dynamic>> fastEncryptFile(
    String inputPath,
    String outputPath,
    String videoId,
  ) async {
    final inputFile = File(inputPath);
    if (!await inputFile.exists()) {
      throw Exception('Input file does not exist: $inputPath');
    }

    final fileSize = await inputFile.length();
    final videoKey = _generateVideoKey(videoId);
    final outputFile = File(outputPath);
    
    // Create metadata
    final metadata = {
      'version': 2,
      'videoId': videoId,
      'originalSize': fileSize,
      'encryptedHeaderSize': HEADER_SIZE.clamp(0, fileSize),
      'timestamp': DateTime.now().toIso8601String(),
    };

    final inputStream = inputFile.openRead();
    final outputSink = outputFile.openWrite();

    try {
      // Write magic header (10 bytes)
      outputSink.add(utf8.encode(MAGIC_HEADER));
      
      // Write metadata size (4 bytes)
      final metadataBytes = utf8.encode(jsonEncode(metadata));
      final metadataSizeBytes = Uint8List(4)
        ..buffer.asByteData().setUint32(0, metadataBytes.length);
      outputSink.add(metadataSizeBytes);
      
      // Write metadata
      outputSink.add(metadataBytes);
      
      int bytesProcessed = 0;
      
      await for (final chunk in inputStream) {
        final chunkData = Uint8List.fromList(chunk);
        
        if (bytesProcessed < HEADER_SIZE) {
          // Encrypt header with XOR cipher (fast)
          final encryptedChunk = _xorEncrypt(chunkData, videoKey, bytesProcessed);
          outputSink.add(encryptedChunk);
        } else {
          // Rest of the file: light obfuscation with rotating XOR
          final obfuscatedChunk = _lightObfuscate(chunkData, videoKey, bytesProcessed);
          outputSink.add(obfuscatedChunk);
        }
        
        bytesProcessed += chunk.length;
      }
      
      await outputSink.close();
      print("Fast encryption completed: $outputPath");
      print("Encrypted header: ${metadata['encryptedHeaderSize']} bytes");
      print("Total size: $bytesProcessed bytes");
      
      return metadata;
    } catch (e) {
      await outputSink.close();
      if (await outputFile.exists()) {
        await outputFile.delete();
      }
      throw e;
    }
  }

  /// Stream-based decryption for playback
  /// Returns a stream of decrypted bytes
  Stream<List<int>> decryptStream(String inputPath) async* {
    final inputFile = File(inputPath);
    if (!await inputFile.exists()) {
      throw Exception('Encrypted file does not exist: $inputPath');
    }

    final fileStream = inputFile.openRead();
    final reader = ChunkedStreamReader(fileStream);
    
    try {
      // Read and verify magic header
      final magicBytes = await reader.readBytes(MAGIC_HEADER.length);
      final magic = utf8.decode(magicBytes);
      if (magic != MAGIC_HEADER) {
        throw Exception('Invalid file format');
      }
      
      // Read metadata size
      final metadataSizeBytes = await reader.readBytes(4);
      final metadataSize = ByteData.sublistView(Uint8List.fromList(metadataSizeBytes)).getUint32(0);
      
      // Read metadata
      final metadataBytes = await reader.readBytes(metadataSize);
      final metadata = jsonDecode(utf8.decode(metadataBytes));
      
      final videoId = metadata['videoId'];
      final videoKey = _generateVideoKey(videoId);
      final encryptedHeaderSize = metadata['encryptedHeaderSize'];
      
      int bytesProcessed = 0;
      
      // Stream the rest of the file
      await for (final chunk in reader.stream) {
        final chunkData = Uint8List.fromList(chunk);
        
        if (bytesProcessed < encryptedHeaderSize) {
          // Decrypt header
          final decryptedChunk = _xorEncrypt(chunkData, videoKey, bytesProcessed);
          yield decryptedChunk;
        } else {
          // Deobfuscate rest
          final deobfuscatedChunk = _lightObfuscate(chunkData, videoKey, bytesProcessed);
          yield deobfuscatedChunk;
        }
        
        bytesProcessed += chunk.length;
      }
    } finally {
      await reader.cancel();
    }
  }

  /// Fast decryption for the entire file (for export or sharing)
  Future<void> fastDecryptFile(
    String inputPath,
    String outputPath,
  ) async {
    final outputFile = File(outputPath);
    final outputSink = outputFile.openWrite();
    
    try {
      await for (final chunk in decryptStream(inputPath)) {
        outputSink.add(chunk);
      }
      await outputSink.close();
      print("Fast decryption completed: $outputPath");
    } catch (e) {
      await outputSink.close();
      if (await outputFile.exists()) {
        await outputFile.delete();
      }
      throw e;
    }
  }

  /// Get just the metadata without decrypting
  Future<Map<String, dynamic>> getMetadata(String inputPath) async {
    final inputFile = File(inputPath);
    if (!await inputFile.exists()) {
      throw Exception('File does not exist: $inputPath');
    }

    final fileStream = inputFile.openRead();
    final reader = ChunkedStreamReader(fileStream);
    
    try {
      // Skip magic header
      await reader.readBytes(MAGIC_HEADER.length);
      
      // Read metadata size
      final metadataSizeBytes = await reader.readBytes(4);
      final metadataSize = ByteData.sublistView(Uint8List.fromList(metadataSizeBytes)).getUint32(0);
      
      // Read metadata
      final metadataBytes = await reader.readBytes(metadataSize);
      return jsonDecode(utf8.decode(metadataBytes));
    } finally {
      await reader.cancel();
    }
  }

  // XOR encryption (very fast)
  Uint8List _xorEncrypt(Uint8List data, Uint8List key, int offset) {
    final result = Uint8List(data.length);
    for (int i = 0; i < data.length; i++) {
      final keyIndex = (offset + i) % key.length;
      result[i] = data[i] ^ key[keyIndex];
    }
    return result;
  }

  // Light obfuscation for non-critical parts
  Uint8List _lightObfuscate(Uint8List data, Uint8List key, int offset) {
    final result = Uint8List(data.length);
    final obfuscationByte = key[(offset ~/ CHUNK_SIZE) % key.length];
    for (int i = 0; i < data.length; i++) {
      result[i] = data[i] ^ obfuscationByte;
    }
    return result;
  }

  /// Wrapper for compute isolate
  @pragma('vm:entry-point')
  static Future<void> fastEncryptFileWrapper(List<dynamic> args) async {
    final service = FastVideoService();
    await service.fastEncryptFile(
      args[0] as String, // inputPath
      args[1] as String, // outputPath
      args[2] as String, // videoId
    );
  }

  /// Wrapper for compute isolate
  @pragma('vm:entry-point')
  static Future<void> fastDecryptFileWrapper(List<dynamic> args) async {
    final service = FastVideoService();
    await service.fastDecryptFile(
      args[0] as String, // inputPath
      args[1] as String, // outputPath
    );
  }
}

/// Helper class for reading streams in chunks
class ChunkedStreamReader {
  final Stream<List<int>> _stream;
  final StreamController<List<int>> _controller = StreamController<List<int>>();
  late StreamSubscription _subscription;
  final List<int> _buffer = [];
  bool _isDone = false;

  ChunkedStreamReader(this._stream) {
    _subscription = _stream.listen(
      (data) {
        _buffer.addAll(data);
        _controller.add(data);
      },
      onDone: () {
        _isDone = true;
        _controller.close();
      },
      onError: (e) {
        _controller.addError(e);
      },
    );
  }

  Stream<List<int>> get stream => _controller.stream;

  Future<List<int>> readBytes(int count) async {
    while (_buffer.length < count && !_isDone) {
      await Future.delayed(Duration(milliseconds: 10));
    }
    
    if (_buffer.length < count) {
      throw Exception('Unexpected end of stream');
    }
    
    final result = _buffer.sublist(0, count);
    _buffer.removeRange(0, count);
    return result;
  }

  Future<void> cancel() async {
    await _subscription.cancel();
    await _controller.close();
  }
}