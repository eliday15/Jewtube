import 'dart:async';
import 'dart:io';
import 'dart:typed_data';
import 'package:path_provider/path_provider.dart';
import 'fast_video_service.dart';

/// Service for streaming encrypted videos with on-the-fly decryption
/// This enables instant playback without waiting for full decryption
class StreamVideoPlayerService {
  static const int BUFFER_SIZE = 2 * 1024 * 1024; // 2MB buffer
  final FastVideoService _fastVideoService = FastVideoService();
  
  HttpServer? _server;
  int? _serverPort;
  final Map<String, StreamController<List<int>>> _activeStreams = {};

  /// Start local HTTP server for streaming
  Future<int> startStreamingServer() async {
    if (_server != null) {
      return _serverPort!;
    }

    // Start server on random available port
    _server = await HttpServer.bind(InternetAddress.loopbackIPv4, 0);
    _serverPort = _server!.port;
    
    _server!.listen((HttpRequest request) async {
      await _handleRequest(request);
    });

    print('Streaming server started on port $_serverPort');
    return _serverPort!;
  }

  /// Stop the streaming server
  Future<void> stopStreamingServer() async {
    if (_server != null) {
      await _server!.close(force: true);
      _server = null;
      _serverPort = null;
      
      // Close all active streams
      for (final controller in _activeStreams.values) {
        await controller.close();
      }
      _activeStreams.clear();
    }
  }

  /// Get streaming URL for encrypted video
  Future<String> getStreamingUrl(String encryptedFilePath) async {
    final port = await startStreamingServer();
    final fileId = encryptedFilePath.hashCode.toString();
    
    // Store the file path for later retrieval
    _activeStreams[fileId] = StreamController<List<int>>.broadcast();
    
    return 'http://localhost:$port/stream/$fileId';
  }

  /// Handle HTTP requests for streaming
  Future<void> _handleRequest(HttpRequest request) async {
    final uri = request.uri;
    final pathSegments = uri.pathSegments;
    
    if (pathSegments.isEmpty || pathSegments[0] != 'stream') {
      request.response
        ..statusCode = HttpStatus.notFound
        ..write('Not Found')
        ..close();
      return;
    }

    if (pathSegments.length < 2) {
      request.response
        ..statusCode = HttpStatus.badRequest
        ..write('Bad Request')
        ..close();
      return;
    }

    final fileId = pathSegments[1];
    
    // Find the encrypted file path based on fileId
    final encryptedFilePath = await _findFilePathById(fileId);
    
    if (encryptedFilePath == null) {
      request.response
        ..statusCode = HttpStatus.notFound
        ..write('Video not found')
        ..close();
      return;
    }

    try {
      await _streamVideo(request, encryptedFilePath);
    } catch (e) {
      print('Error streaming video: $e');
      request.response
        ..statusCode = HttpStatus.internalServerError
        ..write('Internal Server Error')
        ..close();
    }
  }

  /// Stream the video with range support
  Future<void> _streamVideo(HttpRequest request, String encryptedFilePath) async {
    final file = File(encryptedFilePath);
    if (!await file.exists()) {
      request.response
        ..statusCode = HttpStatus.notFound
        ..write('File not found')
        ..close();
      return;
    }

    // Get metadata to know the original file size
    final metadata = await _fastVideoService.getMetadata(encryptedFilePath);
    final originalSize = metadata['originalSize'] as int;
    
    // Handle range requests for seeking
    final rangeHeader = request.headers.value('range');
    int start = 0;
    int end = originalSize - 1;
    
    if (rangeHeader != null) {
      final matches = RegExp(r'bytes=(\d+)-(\d*)').firstMatch(rangeHeader);
      if (matches != null) {
        start = int.parse(matches.group(1)!);
        if (matches.group(2)!.isNotEmpty) {
          end = int.parse(matches.group(2)!);
        }
      }
    }

    // Set response headers
    request.response
      ..statusCode = rangeHeader != null ? HttpStatus.partialContent : HttpStatus.ok
      ..headers.contentType = ContentType('video', 'mp4')
      ..headers.set('Accept-Ranges', 'bytes')
      ..headers.set('Content-Length', (end - start + 1).toString());

    if (rangeHeader != null) {
      request.response.headers.set(
        'Content-Range',
        'bytes $start-$end/$originalSize',
      );
    }

    // Stream decrypted content
    try {
      await _streamDecryptedContent(
        request.response,
        encryptedFilePath,
        start,
        end,
      );
    } catch (e) {
      print('Error during streaming: $e');
    } finally {
      await request.response.close();
    }
  }

  /// Stream decrypted content with seeking support
  Future<void> _streamDecryptedContent(
    HttpResponse response,
    String encryptedFilePath,
    int start,
    int end,
  ) async {
    int bytesWritten = 0;
    int currentPosition = 0;
    
    await for (final chunk in _fastVideoService.decryptStream(encryptedFilePath)) {
      final chunkEnd = currentPosition + chunk.length - 1;
      
      // Check if this chunk is within the requested range
      if (chunkEnd >= start && currentPosition <= end) {
        int chunkStart = 0;
        int chunkLength = chunk.length;
        
        // Adjust for partial first chunk
        if (currentPosition < start) {
          chunkStart = start - currentPosition;
          chunkLength -= chunkStart;
        }
        
        // Adjust for partial last chunk
        if (chunkEnd > end) {
          chunkLength = end - currentPosition + 1;
        }
        
        // Write the chunk to response
        final dataToWrite = chunk.sublist(chunkStart, chunkStart + chunkLength);
        response.add(dataToWrite);
        bytesWritten += dataToWrite.length;
        
        // Flush periodically for smooth playback
        if (bytesWritten % BUFFER_SIZE == 0) {
          await response.flush();
        }
        
        // Stop if we've sent all requested data
        if (currentPosition + chunk.length > end) {
          break;
        }
      }
      
      currentPosition += chunk.length;
      
      // Skip ahead if we haven't reached the start yet
      if (currentPosition < start) {
        continue;
      }
    }
  }

  /// Find encrypted file path by ID
  Future<String?> _findFilePathById(String fileId) async {
    // Get app documents directory
    final directory = await getApplicationDocumentsDirectory();
    
    // Look for encrypted video files
    final files = directory.listSync();
    for (final file in files) {
      if (file is File && file.path.endsWith('.enc')) {
        if (file.path.hashCode.toString() == fileId) {
          return file.path;
        }
      }
    }
    
    return null;
  }

  /// Create a temporary decrypted file for compatibility
  /// Only use this when streaming is not supported
  Future<String> createTemporaryDecryptedFile(String encryptedFilePath) async {
    final tempDir = await getTemporaryDirectory();
    final tempFile = File('${tempDir.path}/temp_video_${DateTime.now().millisecondsSinceEpoch}.mp4');
    
    await _fastVideoService.fastDecryptFile(encryptedFilePath, tempFile.path);
    
    // Schedule deletion after some time
    Timer(Duration(hours: 1), () async {
      if (await tempFile.exists()) {
        await tempFile.delete();
      }
    });
    
    return tempFile.path;
  }
}