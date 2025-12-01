import 'package:firebase_auth/firebase_auth.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/scheduler.dart';
import 'package:jewtubefirestore/core/viewmodels/carousel_slider_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/channel/channel_viewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/download_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/firebase_auth_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/theme_provider_view_model.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/utils/naviation_services.dart';
import 'package:jewtubefirestore/utils/router/routing_names.dart';
import 'package:provider/provider.dart';

import '../../core/model/user.dart';
import '../../core/repositories/api_user_repository.dart';
import '../../utils/appdata.dart';

class AuthWidget extends StatefulWidget {
  @override
  _AuthWidgetState createState() => _AuthWidgetState();
}

class _AuthWidgetState extends State<AuthWidget> {
  @override
  void initState() {
    super.initState();
    // Load data after the first frame
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final provider = Provider.of<DownloadViewModel>(context, listen: false);
      provider.loadDownloadedFilesList();
      final homeProvider = Provider.of<HomeViewModel>(context, listen: false);
      homeProvider.loadAllCategories();
      Provider.of<CreateChannelViewModel>(context, listen: false)
          .loadChannelList();
      final homeSliderProvider =
          Provider.of<CarouselSliderViewModel>(context, listen: false);
      homeSliderProvider.getAllCarouselImages();
    });
  }

  @override
  Widget build(BuildContext context) {
    final authVM = Provider.of<FirebaseAuthViewModel>(context, listen: false);

    return StreamBuilder<User?>(
      stream: authVM.authStateChanges,
      builder: (context, snapshot) {
        // Show loading screen while checking auth state
        if (snapshot.connectionState == ConnectionState.waiting) {
          return WaitingScreen();
        }

        // Check if user is authenticated
        if (snapshot.hasData && snapshot.data != null) {
          final firebaseUser = snapshot.data!;
          debugPrint('User authenticated: ${firebaseUser.uid}');

          // Fetch user profile from API to get admin status
          _fetchUserProfileAndNavigate(context, firebaseUser);

          return WaitingScreen();
        } else {
          // User not authenticated, navigate to login
          debugPrint('User not authenticated, navigating to login');
          SchedulerBinding.instance.addPostFrameCallback((_) {
            locator<NavigationService>().navigateAndReplaceTo(LoginRoute);
          });

          return WaitingScreen();
        }
      },
    );
  }

  // Flag to prevent multiple navigation calls
  bool _hasNavigated = false;

  /// Fetch user profile from API and navigate to home
  Future<void> _fetchUserProfileAndNavigate(
      BuildContext context, User firebaseUser) async {
    // Prevent multiple calls
    if (_hasNavigated) return;
    _hasNavigated = true;

    try {
      // Get user repository
      final userRepository = locator<ApiUserRepository>();

      // Fetch user profile from API
      debugPrint('🔍 Fetching user profile from API...');
      final userProfile = await userRepository.getUserProfile();

      if (userProfile != null) {
        debugPrint('✅ User profile loaded: ${userProfile.email}');
        debugPrint('   Admin status: ${userProfile.isAdmin}');

        // Update global AppData flags
        AppData.isAdmin = userProfile.isAdmin ?? false;
        AppData.isSignedIn = true;

        // Update AppUser provider
        if (context.mounted) {
          final appUserProvider = Provider.of<AppUser>(context, listen: false);
          appUserProvider.updateCurrentUserData(userProfile, isNotify: true);

          debugPrint('✅ AppData.isAdmin set to: ${AppData.isAdmin}');
          debugPrint('✅ AppData.isSignedIn set to: ${AppData.isSignedIn}');
          debugPrint('✅ AppUser provider updated');
        }
      } else {
        debugPrint('⚠️ Failed to load user profile from API');
        // Still allow navigation, user is signed in but profile failed to load
        AppData.isAdmin = false;
        AppData.isSignedIn = true; // User is still authenticated via Firebase
      }

      // Navigate to home screen
      if (context.mounted) {
        SchedulerBinding.instance.addPostFrameCallback((_) {
          Navigator.pushNamedAndRemoveUntil(
              context, MyBottomNavBarRoute, (route) => false);
        });
      }
    } catch (e) {
      debugPrint('❌ Error fetching user profile: $e');
      // Still allow navigation on error
      AppData.isAdmin = false;

      if (context.mounted) {
        SchedulerBinding.instance.addPostFrameCallback((_) {
          Navigator.pushNamedAndRemoveUntil(
              context, MyBottomNavBarRoute, (route) => false);
        });
      }
    }
  }
}

class WaitingScreen extends StatelessWidget {
  const WaitingScreen({Key? key}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Container(
      color:
          Provider.of<ThemeProviderViewModel>(context, listen: false).isDarkMode
              ? Theme.of(context).scaffoldBackgroundColor
              : Colors.white,
      child: Center(
        child: CircleAvatar(
          radius: 80,
          backgroundColor:
              Provider.of<ThemeProviderViewModel>(context, listen: false)
                      .isDarkMode
                  ? Theme.of(context).scaffoldBackgroundColor
                  : Colors.white,
          backgroundImage: AssetImage('assets/logo.jpg'),
          // child: Image.asset('assets/logo.jpg'),
        ),
        //spinkitcircle
        //CircularProgressIndicator()
      ),
    );
  }
}
