import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';
import 'package:encrypt/encrypt.dart';
import 'package:firebase_auth/firebase_auth.dart';
import 'package:path_provider/path_provider.dart';
import 'package:http/http.dart' as http;
import 'package:jewtubefirestore/utils/config/app_config.dart';

class VideoService {
  final Key key;

  // Callback for audio conversion progress
  void Function(String videoId, int progress, String phase)? onConversionProgress;

  VideoService()
      : key = Key.fromUtf8("ECHJewTube123456".padRight(32).substring(0, 32));

  @pragma('vm:entry-point')
  Future<void> encryptFileWrapper(List<dynamic> args) async {
    final videoService = VideoService();
    final inputPath = args[0] as String;
    final outputPath = args[1] as String;
    await videoService.encryptFile(inputPath, outputPath);
  }

  /// Encripta un archivo de video por chunks.
  Future<void> encryptFile(String inputPath, String outputPath) async {
    final encrypter = Encrypter(AES(key, mode: AESMode.gcm));
    final iv = IV.fromLength(12); // IV de 12 bytes recomendado para GCM
    print("IV usado para encriptación: ${iv.base16}");

    final inputFile = File(inputPath);
    final outputFile = File(outputPath);

    if (!await inputFile.exists()) {
      throw Exception('El archivo de entrada no existe: $inputPath');
    }

    final inputStream = inputFile.openRead();
    final outputSink = outputFile.openWrite();

    try {
      // Escribir el IV al inicio del archivo
      outputSink.add(iv.bytes);
      print("IV escrito en el archivo de salida");

      await for (final chunk in inputStream) {
        // Encriptar el chunk
        final encryptedChunk = encrypter.encryptBytes(chunk, iv: iv);

        // Escribir el tamaño del chunk encriptado (4 bytes)
        final chunkSize = Uint8List(4)
          ..buffer.asByteData().setUint32(0, encryptedChunk.bytes.length);
        outputSink.add(chunkSize);

        // Escribir el chunk encriptado
        outputSink.add(encryptedChunk.bytes);
      }
    } finally {
      await outputSink.close();
      print("Archivo encriptado guardado en: ${outputFile.path}");
      print("Tamaño del archivo encriptado: ${await outputFile.length()} bytes");
    }
  }

  Future<List<int>> decryptFileWrapper(List<dynamic> args) async {
    final inputPath = args[0] as String;

    final encrypter = Encrypter(AES(key, mode: AESMode.gcm));
    final inputFile = File(inputPath);

    if (!await inputFile.exists()) {
      throw Exception('El archivo de entrada no existe: $inputPath');
    }

    final inputStream = inputFile.openRead();
    final decryptedBytes = <int>[]; // Lista para almacenar los bytes desencriptados
    late IV iv;
    bool isFirstChunk = true;
    final chunkSizeBuffer = Uint8List(4); // Buffer para leer el tamaño del chunk
    List<int> buffer = []; // Buffer para acumular datos incompletos

    await for (final chunk in inputStream) {
      buffer.addAll(chunk);

      while (buffer.length >= 4) {
        if (isFirstChunk) {
          if (buffer.length < 16) {
            break; // Espera hasta tener al menos 16 bytes
          }
          iv = IV(Uint8List.fromList(buffer.sublist(0, 12)));
          print("IV usado en desencriptación: ${iv.base16}");
          buffer = buffer.sublist(12);
          isFirstChunk = false;
        } else {
          chunkSizeBuffer.setRange(0, 4, buffer.sublist(0, 4));
          final encryptedChunkSize = ByteData.sublistView(chunkSizeBuffer).getUint32(0);

          if (buffer.length < 4 + encryptedChunkSize) {
            break; // Espera hasta tener suficientes datos
          }

          final encryptedChunk = buffer.sublist(4, 4 + encryptedChunkSize);
          final decryptedChunk = encrypter.decryptBytes(Encrypted(Uint8List.fromList(encryptedChunk)), iv: iv);
          decryptedBytes.addAll(decryptedChunk);

          buffer = buffer.sublist(4 + encryptedChunkSize);
        }
      }
    }

    print("Desencriptación completada. Tamaño de los datos: ${decryptedBytes.length} bytes");
    return decryptedBytes;
  }

  Future<List<int>> decryptFile(String inputPath) async {
    final encrypter = Encrypter(AES(key, mode: AESMode.gcm));
    final inputFile = File(inputPath);

    if (!await inputFile.exists()) {
      throw Exception('El archivo de entrada no existe: $inputPath');
    }

    final inputStream = inputFile.openRead();
    final decryptedBytes = <int>[]; // Lista para almacenar los bytes desencriptados
    late IV iv;
    bool isFirstChunk = true;
    final chunkSizeBuffer = Uint8List(4); // Buffer para leer el tamaño del chunk
    List<int> buffer = []; // Buffer para acumular datos incompletos

    await for (final chunk in inputStream) {
      buffer.addAll(chunk);

      while (buffer.length >= 4) {
        if (isFirstChunk) {
          // Leer el IV (primeros 12 bytes)
          if (buffer.length < 16) {
            break; // Espera hasta tener al menos 16 bytes
          }
          iv = IV(Uint8List.fromList(buffer.sublist(0, 12)));
          print("IV usado en desencriptación: ${iv.base16}");
          buffer = buffer.sublist(12);
          isFirstChunk = false;
        } else {
          // Leer el tamaño del chunk encriptado (4 bytes)
          chunkSizeBuffer.setRange(0, 4, buffer.sublist(0, 4));
          final encryptedChunkSize = ByteData.sublistView(chunkSizeBuffer).getUint32(0);

          // Verifica si el buffer tiene suficiente para procesar el chunk
          if (buffer.length < 4 + encryptedChunkSize) {
            break; // Espera hasta tener suficientes datos
          }

          // Leer y desencriptar el chunk
          final encryptedChunk = buffer.sublist(4, 4 + encryptedChunkSize);
          final decryptedChunk = encrypter.decryptBytes(Encrypted(Uint8List.fromList(encryptedChunk)), iv: iv);
          decryptedBytes.addAll(decryptedChunk);

          // Eliminar los datos procesados del buffer
          buffer = buffer.sublist(4 + encryptedChunkSize);
        }
      }
    }

    print("Desencriptación completada. Tamaño de los datos: ${decryptedBytes.length} bytes");

    // Retorna los bytes desencriptados
    return decryptedBytes;
  }

  Future<String> convertVideoToMp3(String videoURL, String videoID, String channelID) async {
    try {
      // Notify conversion started
      onConversionProgress?.call(videoID, 0, 'starting');

      print('====== AUDIO CONVERSION DEBUG ======');
      print('Video URL: $videoURL');
      print('Video ID: $videoID');
      print('Channel ID: $channelID');

      // Use Laravel V1 API endpoint - configured via AppConfig
      final uri = Uri.parse('${AppConfig.apiBaseUrl}/videos/$videoID/download-audio');

      print('Converter endpoint: $uri');

      // Notify sending request
      onConversionProgress?.call(videoID, 10, 'sending_request');

      // Get Firebase auth token
      final user = FirebaseAuth.instance.currentUser;
      String? authToken;
      if (user != null) {
        authToken = await user.getIdToken();
        print('Firebase auth token retrieved: ${authToken?.substring(0, 20)}...');
      } else {
        print('Warning: No Firebase user authenticated');
      }

      // Notify preparing conversion (give user feedback before long wait)
      onConversionProgress?.call(videoID, 20, 'preparing');

      // Set a timeout for the conversion (10 minutes for Laravel)
      print('Sending request to converter...');

      // Start progress simulation timer (since Laravel is synchronous, we simulate progress)
      int simulatedProgress = 20;
      Timer? progressTimer;

      try {
        progressTimer = Timer.periodic(Duration(seconds: 2), (timer) {
          if (simulatedProgress < 90) {
            simulatedProgress += 10;
            onConversionProgress?.call(videoID, simulatedProgress, 'converting');
          }
        });

        final response = await http.post(
          uri,
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            if (authToken != null) 'Authorization': 'Bearer $authToken',
          },
        ).timeout(
          const Duration(minutes: 10),
          onTimeout: () {
            print('Request timed out after 10 minutes');
            throw TimeoutException('Audio conversion timed out after 10 minutes');
          },
        );

        // Stop the progress simulation timer
        progressTimer.cancel();

      print('Response status: ${response.statusCode}');
      print('Response body: ${response.body}');
      print('Response headers: ${response.headers}');

      // Laravel returns 200 for both success and some errors, check JSON response
      final jsonResponse = json.decode(response.body);

      if (response.statusCode == 200 && jsonResponse['success'] == true) {
        // Laravel returns nested structure: {success: true, data: {audioUrl: "...", cached: false}}
        final data = jsonResponse['data'] as Map<String, dynamic>;
        final audioURL = data['audioUrl'] as String;
        final cached = data['cached'] as bool;

        print('Audio URL received: $audioURL');
        print('Cached: $cached');

        // Notify conversion complete
        onConversionProgress?.call(videoID, 100, 'complete');

        return audioURL;
      } else {
        // Server returned error
        print('====== SERVER ERROR ======');
        print('Status code: ${response.statusCode}');
        print('Raw response: ${response.body}');

        // Laravel returns error in 'message' field
        String errorDetails = 'HTTP ${response.statusCode}';
        try {
          print('Parsed error response: $jsonResponse');

          if (jsonResponse['message'] != null) {
            errorDetails = jsonResponse['message'];
          } else if (jsonResponse['error'] != null) {
            errorDetails = jsonResponse['error'];
          } else if (jsonResponse['details'] != null) {
            errorDetails = jsonResponse['details'];
          }
        } catch (parseError) {
          // If JSON parsing fails, use raw response body
          print('Failed to parse error JSON: $parseError');
          errorDetails = response.body.isNotEmpty
              ? response.body.substring(0, response.body.length > 200 ? 200 : response.body.length)
              : 'HTTP ${response.statusCode} - No error details';
        }

        print('Final error message: $errorDetails');
        throw Exception('Server error: $errorDetails');
      }
      } finally {
        // Ensure timer is always cancelled
        progressTimer?.cancel();
      }
    } on TimeoutException catch (e) {
      onConversionProgress?.call(videoID, 0, 'timeout');
      throw Exception('Conversion timeout: $e');
    } catch (e) {
      onConversionProgress?.call(videoID, 0, 'error');
      throw Exception('Error al convertir el video: $e');
    }
  }
}
