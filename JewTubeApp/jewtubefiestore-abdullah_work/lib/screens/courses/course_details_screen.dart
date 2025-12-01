import 'dart:convert';
import 'dart:io';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:jewtubefirestore/widgets/course_image_widget.dart';
import 'package:flutter/cupertino.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_stripe/flutter_stripe.dart' hide Card;
import 'package:jewtubefirestore/core/model/courses/course.dart';
import 'package:jewtubefirestore/core/model/courses/episode.dart';
import 'package:jewtubefirestore/core/services/courses/course_service.dart';
import 'package:jewtubefirestore/core/services/courses/normal_user_service.dart';
import 'package:jewtubefirestore/core/services/courses/video_service.dart';
import 'package:jewtubefirestore/core/services/courses/stream_video_player_service.dart';
import 'package:jewtubefirestore/core/services/courses/fast_video_service.dart';
import 'package:jewtubefirestore/core/viewmodels/courses/course_download_provider.dart';
import 'package:jewtubefirestore/screens/courses/course_play_screen.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/methods.dart';
import 'package:jewtubefirestore/widgets/modern_dialogs.dart';
import 'package:provider/provider.dart';

import '../../core/services/courses/payment_service.dart';
import '../../core/viewmodels/theme_provider_view_model.dart';
import 'jewtubecoins_screen.dart';

class CourseDetailsScreen extends StatefulWidget {
  final Course course;

  CourseDetailsScreen({Key? key, required this.course}) : super(key: key);
  @override
  State<CourseDetailsScreen> createState() => _CourseDetailsScreenState();
}

class _CourseDetailsScreenState extends State<CourseDetailsScreen> {
  late Future<double> _coinsFuture;
  late Future<List<Episode>> _episodesFuture;
  final StreamVideoPlayerService _streamService = StreamVideoPlayerService();

  bool _loadingPayment = false;
  List<Episode> _episodes = [];
  bool _isLoadingDialogOpen = false;

  @override
  void initState() {
    super.initState();

    _coinsFuture = NormalUserService().getCoins();
    _episodesFuture =
        CourseService().fetchEpisodes(widget.course.id!.toString());
    
    // Preload trailer URL in background for instant playback
    _preloadTrailerUrl();
  }
  
  // Preload trailer URL to make button click instant
  Future<void> _preloadTrailerUrl() async {
    try {
      // This will cache the URL for instant access when button is clicked
      await CourseService().generateTrailerUrl(
        widget.course.id!,
        trailerPath: widget.course.trailerPath,
      );
      print("Trailer URL preloaded successfully");
    } catch (e) {
      // Silently fail - will retry when button is clicked
      // Some courses may not have trailers
      if (!e.toString().contains('has no trailer') && !e.toString().contains('404')) {
        print("Failed to preload trailer URL: $e");
      }
    }
  }

  @override
  void dispose() {
    // Clean up streaming server when leaving the screen
    _streamService.stopStreamingServer();
    super.dispose();
  }

  Future<void> _playTrailer() async {
    try {
      print("Starting trailer playback...");

      // Track that dialog is opening
      _isLoadingDialogOpen = true;

      // Show loading dialog without awaiting - just fire and forget
      ModernDialogs.showLoadingDialog(context, message: "Loading trailer...").then((_) {
        // Dialog was closed
        _isLoadingDialogOpen = false;
      });
      print("Loading dialog shown");

      // Wait for dialog to render
      await Future.delayed(Duration(milliseconds: 200));

      // Get the URL (already cached, so this is fast)
      final url = await CourseService().generateTrailerUrl(
        widget.course.id!,
        trailerPath: widget.course.trailerPath,
      ).timeout(
        Duration(seconds: 10),
        onTimeout: () {
          throw Exception('Failed to load trailer. Please try again.');
        }
      );

      print("Got trailer URL: ${url.length > 50 ? url.substring(0, 50) : url}...");

      // Close the dialog using rootNavigator to ensure we get the right one
      if (_isLoadingDialogOpen && mounted) {
        Navigator.of(context, rootNavigator: true).pop();
        _isLoadingDialogOpen = false;
        print("Dialog closed");
      }

      // Small wait for dialog to close
      await Future.delayed(Duration(milliseconds: 100));

      // Now navigate to the player
      if (mounted) {
        print("Navigating to CoursePlayScreen...");
        await Navigator.push(
          context,
          MaterialPageRoute(
            builder: (context) => CoursePlayScreen(videoUrl: url),
          ),
        );
        print("Returned from CoursePlayScreen");
      }
    } catch (e) {
      print("Error in _playTrailer: $e");

      // Close only the dialog if it's open
      if (_isLoadingDialogOpen && mounted) {
        Navigator.pop(context);
        _isLoadingDialogOpen = false;
      }

      await Future.delayed(Duration(milliseconds: 200));

      if (mounted) {
        await ModernDialogs.showErrorDialog(
          context,
          title: "Trailer Error",
          message: e.toString().contains('has no trailer')
            ? "This course doesn't have a trailer available."
            : "Unable to load trailer. Please try again.",
        );
      }
    }
  }

  Future<void> _playEpisode(Episode episode) async {
    try {
      // Track dialog state
      _isLoadingDialogOpen = true;

      // Show loading dialog without awaiting
      ModernDialogs.showLoadingDialog(context, message: "Loading episode...").then((_) {
        _isLoadingDialogOpen = false;
      });

      // Small delay to let dialog render
      await Future.delayed(Duration(milliseconds: 100));

      print("Generating video URL for episode ${episode.id}...");
      final videoUrl = await CourseService().generateVideoUrl(
        widget.course.id!,
        episode.id!
      ).timeout(
        Duration(seconds: 15),
        onTimeout: () {
          throw Exception('Episode loading timed out. Please check your connection.');
        }
      );

      print("Episode URL generated successfully");

      // Close the dialog using rootNavigator
      if (_isLoadingDialogOpen && mounted) {
        Navigator.of(context, rootNavigator: true).pop();
        _isLoadingDialogOpen = false;
        print("Dialog closed");
      }

      // Small wait for dialog to close
      await Future.delayed(Duration(milliseconds: 100));

      // Now navigate to the player
      if (mounted) {
        print("Navigating to CoursePlayScreen...");
        await Navigator.push(
          context,
          MaterialPageRoute(
            builder: (context) => CoursePlayScreen(videoUrl: videoUrl)
          )
        );
        print("Returned from CoursePlayScreen");
      }
    } catch (e) {
      print("Episode playback error: $e");

      // Close dialog if still open
      if (mounted && Navigator.canPop(context)) {
        Navigator.pop(context);
      }

      await Future.delayed(Duration(milliseconds: 100));

      String errorMessage = "Unable to play episode. Please try again.";
      if (e.toString().contains('timeout')) {
        errorMessage = "Episode loading timed out. Please check your internet connection.";
      } else if (e.toString().contains('404')) {
        errorMessage = "Episode not found on server. Please contact support.";
      } else if (e.toString().contains('403')) {
        errorMessage = "Access denied. Please verify your course purchase.";
      } else if (e.toString().contains('not authenticated')) {
        errorMessage = "Please sign in to watch this episode.";
      }

      if (mounted) {
        await ModernDialogs.showErrorDialog(
          context,
          title: "Playback Error",
          message: errorMessage,
        );
      }
    }
  }

  Future<void> _playEpisodeFromFile(String localPath) async {
    // Show loading dialog without awaiting
    ModernDialogs.showLoadingDialog(context, message: "Preparing video...");

    try {
      // Get streaming URL for instant playback
      final streamUrl = await _streamService.getStreamingUrl(localPath);

      // Close the loading dialog using rootNavigator
      if (mounted) {
        Navigator.of(context, rootNavigator: true).pop();
        await Future.delayed(Duration(milliseconds: 100));
      }

      // Play from streaming URL - instant playback!
      if (mounted) {
        Navigator.push(
          context,
          MaterialPageRoute(
            builder: (context) => CoursePlayScreen(videoUrl: streamUrl),
          ),
        );
      }
    } catch (e) {
      // Close dialog using rootNavigator if still open
      if (mounted) {
        Navigator.of(context, rootNavigator: true).pop();
      }

      await Future.delayed(Duration(milliseconds: 100));

      if (mounted) {
        await ModernDialogs.showErrorDialog(
          context,
          title: "Playback Error",
          message: "Unable to play video. Please try again.",
        );
      }
    }
  }

  Future<void> _downloadEpisode(Episode episode, CourseDownloadProvider provider) async {
    // Show loading dialog without awaiting
    ModernDialogs.showLoadingDialog(context, message: "Preparing download...");

    try {
      // Generate URL with longer expiration for downloads - with timeout
      print("Generating download URL for episode ${episode.id}...");
      final videoUrl = await CourseService().generateVideoUrl(
        widget.course.id!,
        episode.id!,
        forDownload: true
      ).timeout(
        Duration(seconds: 30),
        onTimeout: () {
          throw Exception('Download preparation timed out. Please check your connection.');
        }
      );

      print("URL generated successfully: ${videoUrl.length > 50 ? videoUrl.substring(0, 50) : videoUrl}...");
      // Close the loading dialog using rootNavigator
      Navigator.of(context, rootNavigator: true).pop();

      String fileName = '${episode.id}.mp4';
      await provider.downloadEpisode(episode.id!, videoUrl, fileName);

      await ModernDialogs.showSuccessDialog(
        context,
        title: "Download Started",
        message: "Your episode is downloading in the background.",
      );
    } catch (e) {
      print("Download preparation error: $e");
      // Close the loading dialog using rootNavigator if error
      Navigator.of(context, rootNavigator: true).pop();
      
      String errorMessage = "Unable to start download. Please try again.";
      if (e.toString().contains('timeout')) {
        errorMessage = "Download preparation timed out. Please check your internet connection.";
      } else if (e.toString().contains('404')) {
        errorMessage = "Episode not found on server. Please contact support.";
      } else if (e.toString().contains('403')) {
        errorMessage = "Access denied. Please verify your course purchase.";
      }
      
      await ModernDialogs.showErrorDialog(
        context,
        title: "Download Failed",
        message: errorMessage,
      );
    }
  }

  Future<void> _deleteEpisode(Episode episode, CourseDownloadProvider provider) async {
    final confirm = await ModernDialogs.showConfirmationDialog(
      context,
      title: "Delete Download",
      message: "Are you sure you want to delete this downloaded episode?",
      confirmText: "Delete",
      cancelText: "Cancel",
      confirmColor: Colors.red,
      icon: Icons.delete_outline,
    );
    
    if (confirm == true) {
      await provider.deleteEpisode(episode.id!);
      await ModernDialogs.showSuccessDialog(
        context,
        title: "Deleted",
        message: "Episode removed from downloads.",
        buttonText: "OK",
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final themeProvider = Provider.of<ThemeProviderViewModel>(context, listen: false);

    return AnnotatedRegion<SystemUiOverlayStyle>(
        value: SystemUiOverlayStyle.light,
        child: Scaffold(
        extendBodyBehindAppBar: true,
      body: SingleChildScrollView(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Imagen grande del curso
            Stack(
              children: [
                Container(
                  height: 250,
                  width: double.infinity,
                  child: CourseImageWidget(
                    imageUrl: widget.course.insideThumbnailUrl,
                    fit: BoxFit.cover,
                    errorWidget: Container(
                      decoration: BoxDecoration(
                        gradient: LinearGradient(
                          begin: Alignment.topCenter,
                          end: Alignment.bottomCenter,
                          colors: [
                            Colors.grey.shade800,
                            Colors.grey.shade900,
                          ],
                        ),
                      ),
                      child: Center(
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(
                              Icons.video_library,
                              size: 60,
                              color: Colors.white.withOpacity(0.5),
                            ),
                            SizedBox(height: 10),
                            Text(
                              widget.course.title ?? 'Course',
                              style: TextStyle(
                                color: Colors.white.withOpacity(0.7),
                                fontSize: 16,
                                fontWeight: FontWeight.bold,
                              ),
                              textAlign: TextAlign.center,
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
                Positioned(
                  top: 10,
                  right: 10,
                  child: Container(
                    width: 40,
                    height: 40,
                    decoration: BoxDecoration(
                      color: Colors.black.withOpacity(0.8),
                      shape: BoxShape.circle,
                    ),
                    child: Center(
                      child: IconButton(
                        icon: Icon(
                          Icons.close,
                          color: Colors.white,
                          size: 18,
                        ),
                        onPressed: () {
                          Navigator.pop(context);
                        },
                      ),
                    ),
                  ),
                ),
              ],
            ),

           SizedBox(height: 8),
           Center(child: Text(widget.course.title!, style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18),),),

            // Botón de ver trailer - mejorado
            SizedBox(height: 8),
            Container(
              width: double.infinity,
              height: 48,
              padding: const EdgeInsets.symmetric(horizontal: 10.0),
              child: Material(
                color: Colors.transparent,
                child: InkWell(
                  onTap: _playTrailer,
                  child: Container(
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        colors: [Colors.red.shade700, Colors.red.shade900],
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                      ),
                      borderRadius: BorderRadius.circular(8),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.red.withOpacity(0.3),
                          blurRadius: 8,
                          offset: Offset(0, 4),
                        ),
                      ],
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(Icons.play_circle_outline, color: Colors.white, size: 24),
                        SizedBox(width: 8),
                        Text(
                          'WATCH TRAILER',
                          style: TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.bold,
                            fontSize: 15,
                            letterSpacing: 0.5,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),

            // Botón de compra
            SizedBox(
              width: double.infinity,
              child: Padding(
                padding: const EdgeInsets.only(left: 10.0, right: 10.0),
                child: widget.course.purchased ?
                (_episodes.isEmpty ?
                    Container()
                    : Container(
                  height: 48,
                  child: Material(
                    color: Colors.transparent,
                    child: InkWell(
                      onTap: () async {
                    try {
                      // Play first episode - show dialog without awaiting
                      bool isDialogOpen = true;
                      ModernDialogs.showLoadingDialog(context, message: "Loading first episode...").then((_) {
                        isDialogOpen = false;
                      });

                      // Small delay to let dialog render
                      await Future.delayed(Duration(milliseconds: 100));

                      final episode = _episodes[0];
                      final videoUrl = await CourseService().generateVideoUrl(
                        widget.course.id!,
                        episode.id!,
                      ).timeout(
                        Duration(seconds: 10),
                        onTimeout: () {
                          throw Exception('Failed to load episode. Please try again.');
                        }
                      );

                      // Close dialog using rootNavigator
                      if (isDialogOpen && mounted) {
                        Navigator.of(context, rootNavigator: true).pop();
                      }

                      // Wait for dialog to close
                      await Future.delayed(Duration(milliseconds: 100));

                      // Navigate to player
                      if (mounted) {
                        await Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (context) => CoursePlayScreen(videoUrl: videoUrl),
                          ),
                        );
                      }
                    } catch (e) {
                      // Close dialog if still open
                      if (Navigator.canPop(context)) {
                        Navigator.of(context, rootNavigator: true).pop();
                      }

                      await Future.delayed(Duration(milliseconds: 100));

                      if (mounted) {
                        await ModernDialogs.showErrorDialog(
                          context,
                          title: "Playback Error",
                          message: "Unable to play episode. Please try again.",
                        );
                      }
                    }
                  },
                      child: Container(
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            colors: [Colors.green.shade600, Colors.green.shade800],
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                          ),
                          borderRadius: BorderRadius.circular(8),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.green.withOpacity(0.3),
                              blurRadius: 8,
                              offset: Offset(0, 4),
                            ),
                          ],
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(Icons.play_circle_fill, color: Colors.white, size: 24),
                            SizedBox(width: 8),
                            Text(
                              'START WATCHING',
                              style: TextStyle(
                                color: Colors.white,
                                fontWeight: FontWeight.bold,
                                fontSize: 15,
                                letterSpacing: 0.5,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ))
                    : Container(
                  height: 48,
                  child: Material(
                    color: Colors.transparent,
                    child: InkWell(
                      onTap: _loadingPayment ? null : () async {
                        setState(() {
                          _loadingPayment = true;
                        });

                    // Purchase for free courses
                    if (widget.course.price == 0) {
                      final Map<String, dynamic> data = await PaymentService.instance.verifyFreePayment(widget.course.id!.toString());
                      bool error = data['error'];
                      String message = data['message'];

                      if (error) {
                        await ModernDialogs.showErrorDialog(
                          context,
                          title: "Payment Failed",
                          message: message,
                        );

                        setState(() {
                          _loadingPayment = false;
                        });
                        return;
                      }

                      await ModernDialogs.showSuccessDialog(
                        context,
                        title: "Payment Successful",
                        message: "You now have access to this course!",
                        buttonText: "Start Learning",
                      );

                      setState(() {
                        widget.course.purchased = true;
                        _loadingPayment = false;
                      });
                      return;
                    }

                    await PaymentService.instance.openStripePayment(widget.course, (result) async {
                      bool error = result['error'];
                      String message = result['message'];
                      FailureCode? code = result['code'];

                      if (error) {
                        setState(() {
                          _loadingPayment = false;
                        });

                        if (code == null || code != FailureCode.Canceled) {
                          await ModernDialogs.showErrorDialog(
                            context,
                            title: "Payment Failed",
                            message: message,
                          );
                        }
                        return;
                      }

                      await ModernDialogs.showPaymentProcessingDialog(context);

                      Map<String, dynamic> data;
                      if (Platform.isAndroid) {
                        data = await PaymentService.instance.verifyPayment(result['id'], widget.course.id!.toString());
                      }
                      else if (Platform.isIOS) {
                        data = await PaymentService.instance.verifyCheckoutSessionPayment(result['id'], widget.course.id!.toString());
                      }
                      else {
                        setState(() {
                          _loadingPayment = false;
                        });
                        return;
                      }

                      error = data['error'];
                      message = data['message'];

                      if (error) {
                        Navigator.of(context).pop(); // Close processing dialog
                        await ModernDialogs.showErrorDialog(
                          context,
                          title: "Payment Failed",
                          message: message,
                        );

                        setState(() {
                          _loadingPayment = false;
                        });
                        return;
                      }

                      Navigator.of(context).pop(); // Close processing dialog
                      await ModernDialogs.showSuccessDialog(
                        context,
                        title: "Payment Complete!",
                        message: "Welcome to ${widget.course.title}! You can now access all episodes.",
                        buttonText: "Start Learning",
                      );

                      setState(() {
                        widget.course.purchased = true;
                        _loadingPayment = false;
                      });
                    });
                  },
                      child: Container(
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            colors: widget.course.price == 0
                              ? [Colors.blue.shade600, Colors.blue.shade800]
                              : [Colors.amber.shade700, Colors.amber.shade900],
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                          ),
                          borderRadius: BorderRadius.circular(8),
                          boxShadow: [
                            BoxShadow(
                              color: (widget.course.price == 0 ? Colors.blue : Colors.amber).withOpacity(0.3),
                              blurRadius: 8,
                              offset: Offset(0, 4),
                            ),
                          ],
                        ),
                        child: Center(
                          child: _loadingPayment
                            ? SizedBox(
                                width: 20,
                                height: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                                ),
                              )
                            : Row(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  Icon(
                                    widget.course.price == 0 ? Icons.lock_open : Icons.shopping_cart,
                                    color: Colors.white,
                                    size: 24,
                                  ),
                                  SizedBox(width: 8),
                                  Text(
                                    widget.course.price == 0 ? 'GET FREE ACCESS' : 'BUY FOR \$${widget.course.price} MXN',
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontWeight: FontWeight.bold,
                                      fontSize: 15,
                                      letterSpacing: 0.5,
                                    ),
                                  ),
                                ],
                              ),
                        ),
                      ),
                    ),
                  ),
                ),
              )
            ),

            // Descripción
            Padding(
              padding: const EdgeInsets.all(16.0),
              child: Text(
                widget.course.description ?? 'No description available.',
                style: TextStyle(fontSize: 16),
              ),
            ),

            // Botón de EPISODES
            SizedBox(
              width: double.infinity,
              child: Padding(
                padding: const EdgeInsets.only(left: 10.0, right: 10.0),
                child: Container(
                  decoration: BoxDecoration(
                    border: Border(
                      bottom: BorderSide(
                        color: Colors.grey,
                        width: 1.0,
                      ),
                    )
                  ),
                  child: TextButton(
                    onPressed: () {
                      // Acción para mostrar episodios
                    },
                    child: Text(
                      'EPISODES',
                      style: TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.bold,
                        color: themeProvider.isDarkMode ? Colors.white : Colors.black,
                      ),
                    ),
                    style: ButtonStyle(
                      shape: WidgetStateProperty.all<RoundedRectangleBorder>(
                        RoundedRectangleBorder(
                          borderRadius: BorderRadius.zero,
                        ),
                      ),
                      backgroundColor: WidgetStateProperty.resolveWith(
                        (Set<WidgetState> states) {
                          return Colors.transparent;
                        },
                      )
                    ),
                  ),
                ),
              ),
            ),

            // Lista de episodios
            Padding(
              padding: const EdgeInsets.all(16.0),
              child: FutureBuilder<List<Episode>>(
                future: _episodesFuture,
                builder: (context, snapshot) {
                  if (snapshot.connectionState == ConnectionState.waiting) {
                    return Center(child: spinkitcircle);
                  } else if (snapshot.hasError) {
                    return Text('Error loading episodes: ${snapshot.error}');
                  } else if (!snapshot.hasData || snapshot.data!.isEmpty) {
                    return Text('No episodes found.');
                  }
                  else {
                    final episodes = snapshot.data!;

                    WidgetsBinding.instance.addPostFrameCallback((_){
                      setState(() {
                        _episodes = episodes;
                      });
                    });

                    return ListView.builder(
                      shrinkWrap: true,
                      physics: NeverScrollableScrollPhysics(),
                      itemCount: episodes.length,
                      itemBuilder: (context, index) {
                        final episode = episodes[index];
                        return Consumer<CourseDownloadProvider>(
                          builder: (context, downloadProvider, _) {
                            final purchased = widget.course.purchased;
                            final isDownloaded = downloadProvider.downloadedEpisodes[episode.id] != null;
                            final localPath = isDownloaded ? downloadProvider.downloadedEpisodes[episode.id]!['filePath'] : null;
                            final isDownloading = downloadProvider.currentDownloadingIds.contains(episode.id);
                            final progress = isDownloading
                                ? downloadProvider.downloadProgress[episode.id] ?? 0
                                : 0;

                            return Card(
                              color: Colors.transparent,
                              elevation: 0.0,
                              margin: const EdgeInsets.symmetric(vertical: 8),
                              child: Padding(
                                padding: const EdgeInsets.all(8.0),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      crossAxisAlignment: CrossAxisAlignment.center, // Alinea todo al centro vertical
                                      children: [
                                        // Imagen
                                        GestureDetector(
                                          onTap: () {
                                            if (purchased) {
                                              if (isDownloaded) {
                                                _playEpisodeFromFile(localPath!);
                                              } else {
                                                _playEpisode(episode);
                                              }
                                            }
                                          },
                                          child: ClipRRect(
                                            borderRadius: BorderRadius.circular(0.0),
                                            child: Stack(
                                              children: [
                                                CourseImageWidget(
                                                  imageUrl: episode.thumbnailUrl,
                                                  width: 120,
                                                  height: 70,
                                                  fit: BoxFit.cover,
                                                ),
                                                Positioned(
                                                  bottom: 4,
                                                  right: 4,
                                                  child: Icon(
                                                    purchased ? Icons.play_circle_fill : Icons.lock,
                                                    color: themeProvider.isDarkMode ? Colors.white70 : Colors.black87,
                                                    size: 28,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                        ),
                                        SizedBox(width: 16),

                                        // Información y botón alineados
                                        Expanded(
                                          child: Row(
                                            crossAxisAlignment: CrossAxisAlignment.center,
                                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                            children: [
                                              // Título + duración centrados
                                              Expanded(
                                                child: Column(
                                                  mainAxisSize: MainAxisSize.min,
                                                  crossAxisAlignment: CrossAxisAlignment.start,
                                                  children: [
                                                    Text(
                                                      episode.title ?? 'Sin título',
                                                      style: TextStyle(
                                                        fontSize: 18,
                                                        fontWeight: FontWeight.bold,
                                                        color: themeProvider.isDarkMode ? Colors.white : Colors.black,
                                                      ),
                                                    ),
                                                    SizedBox(height: 4),
                                                    Text(
                                                      millisecondsToPrettyTime(episode.duration) ?? 'N/A',
                                                      style: TextStyle(
                                                        color: themeProvider.isDarkMode ? Colors.white : Colors.black,
                                                      ),
                                                    ),
                                                  ],
                                                ),
                                              ),
                                              SizedBox(width: 8),

                                              // Botón centrado con respecto a columna
                                              if (purchased && isDownloaded)
                                                GestureDetector(
                                                  onTap: () => _deleteEpisode(episode, downloadProvider),
                                                  child: Icon(Icons.delete, size: 20, color: Colors.red),
                                                )
                                              else if (isDownloading)
                                                Row(
                                                  children: [
                                                    SizedBox(
                                                      width: 20,
                                                      height: 20,
                                                      child: CircularProgressIndicator(
                                                        value: progress / 100,
                                                        strokeWidth: 2,
                                                        color: themeProvider.isDarkMode ? Colors.white : Colors.black,
                                                      ),
                                                    ),
                                                    SizedBox(width: 8),
                                                    Text(
                                                      progress < 100 ? "$progress%" : "Encrypting...",
                                                      overflow: TextOverflow.ellipsis,
                                                    ),
                                                  ],
                                                )
                                              else if (purchased)
                                                  GestureDetector(
                                                    onTap: () => _downloadEpisode(episode, downloadProvider),
                                                    child: Icon(Icons.download,
                                                        size: 20,
                                                        color: themeProvider.isDarkMode ? Colors.white : Colors.black),
                                                  )
                                                else
                                                  GestureDetector(
                                                    onTap: () {},
                                                    child: Icon(Icons.lock, size: 20, color: Colors.red),
                                                  ),
                                            ],
                                          ),
                                        ),
                                      ],
                                    ),

                                    SizedBox(height: 10),
                                    Padding(
                                      padding: EdgeInsets.symmetric(horizontal: 5.0),
                                      child: Text(
                                        episode.description ?? 'No description',
                                        style: TextStyle(color: themeProvider.isDarkMode ? Colors.white : Colors.black),
                                        overflow: TextOverflow.ellipsis,
                                        maxLines: 2,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            );
                          },
                        );
                      },
                    );
                  }
                },
              ),
            ),
          ],
        ),
      ),
        ),
    );
  }
}
