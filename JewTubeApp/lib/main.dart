import 'dart:async';

import 'package:app_links/app_links.dart';
import 'package:awesome_notifications/awesome_notifications.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_crashlytics/firebase_crashlytics.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_downloader/flutter_downloader.dart';
import 'package:flutter_easy_dialogs/flutter_easy_dialogs.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_stripe/flutter_stripe.dart';
import 'package:jewtubefirestore/core/services/algolia_service.dart';
import 'package:jewtubefirestore/core/services/shared_pref_service.dart';
import 'package:jewtubefirestore/core/services/search_history_service.dart';
import 'package:jewtubefirestore/core/viewmodels/channel/review_channel_list_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/courses/course_download_provider.dart';
import 'package:jewtubefirestore/core/viewmodels/nav_bar_viewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/report_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/users_account_list_viewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/carousel_slider_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/channel/channel_owner_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/channelpagemodel.dart';
import 'package:jewtubefirestore/core/viewmodels/download_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/explore_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/file_picker_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/firebase_auth_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/searchviewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/theme_provider_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/categoryviewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';
import 'package:jewtubefirestore/screens/auth/auth_widget.dart';
import 'package:jewtubefirestore/screens/video_player_2/player/player_controller.dart';
import 'package:jewtubefirestore/utils/appdata.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/utils/naviation_services.dart';
import 'package:jewtubefirestore/utils/prefs.dart';
import 'package:jewtubefirestore/utils/router/router.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'core/model/user.dart';
import 'core/viewmodels/channel/channel_viewmodel.dart';
import 'package:http/http.dart' as http;
import 'core/viewmodels/comment/review_comment_list_view_model.dart';
import 'core/viewmodels/subscriptionmodel.dart';
import 'core/viewmodels/videoplayer/video_player_event_listener.dart';
import 'core/viewmodels/videoplayer/videoplaymodel.dart';
import 'firebase_options.dart';
import 'utils/methods.dart';
import 'generated/l10n.dart';
import 'utils/memory_manager.dart';
import 'utils/app_optimizer.dart';
import 'core/services/notification_service.dart';
import 'utils/config/app_config.dart';

const debug = true;

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await Firebase.initializeApp(
    options: DefaultFirebaseOptions.currentPlatform,
  );

  FlutterError.onError = FirebaseCrashlytics.instance.recordFlutterFatalError;

  await SharedPreferencesService.instance.initialize();
  await Prefs.init();

  // Initialize AWS/CloudFront configuration from centralized config
  baseUrl = AppConfig.cdnBaseUrl;
  accessKey = ''; // Not needed for CloudFront public reads
  secretKey = ''; // Not needed for CloudFront public reads
  bucketName = AppConfig.videoBucketName;

  // TODO: Load admin data from API instead of Firestore
  // This functionality will need to be implemented via API endpoint
  await loadThemFromLocalStorage();
  if (!kIsWeb && ((defaultTargetPlatform == TargetPlatform.iOS) ||
      (defaultTargetPlatform == TargetPlatform.android))) {
    await FlutterDownloader.initialize(debug: debug);
  }

  setupLocator();

  await SystemChrome.setPreferredOrientations([
    DeviceOrientation.portraitUp,
    DeviceOrientation.portraitDown,
  ]);

  // Initialize app optimizer for performance management
  await AppOptimizer.instance.initialize();
  
  // Initialize Algolia service with Jewish synonyms
  await AlgoliaService.initialize();
  
  // Configure CachedNetworkImage settings
  CachedNetworkImage.logLevel = CacheManagerLogLevel.none;

  // Initialize Awesome Notifications with static handlers
  AwesomeNotifications().initialize(
    'resource://drawable/logo',
    [
      NotificationChannel(
        channelKey: 'gaya_general_channel',
        channelName: 'Gaya General Channel',
        channelDescription: 'Notification channel for general notifications',
        defaultColor: Colors.blue,
        ledColor: Colors.blue,
        importance: NotificationImportance.High,
        playSound: true,
        enableLights: true,
        enableVibration: true,
      ),
    ],
    debug: false,
  );
  
  // Set the static notification listeners
  AwesomeNotifications().setListeners(
    onActionReceivedMethod: onActionReceivedMethod,
    onNotificationCreatedMethod: onNotificationCreatedMethod,
    onNotificationDisplayedMethod: onNotificationDisplayedMethod,
    onDismissActionReceivedMethod: onDismissActionReceivedMethod,
  );

  Stripe.publishableKey = /*"pk_test_51MyIVHKkI1Fdlp8kexVICATGwr45hnhSmGs925FYV4A8hugtX31J9xI99QlPsi7NctEbZ811xN9bU79SurVaSUMl00oFdVi7Ad";*/ "pk_live_51MyIVHKkI1Fdlp8kQNqrXoQaUGP0leb7sACggDEbuWiRrUzUaRK9VV3bNr4u5VKNgmzbFjNizHzTCC85O1oXBO4h004z5M6tn8";
  Stripe.merchantIdentifier = "merchant.com.ech.jewtube";
  Stripe.instance.applySettings();

  runApp(MyApp());
}

loadThemFromLocalStorage() async {
  final prefs = await SharedPreferences.getInstance();
  AppData.themeMode =
  prefs.getBool('darkMode') == true ? ThemeMode.dark : ThemeMode.light;
}

class MyApp extends StatefulWidget {
  @override
  _MyAppState createState() => _MyAppState();
}

class _MyAppState extends State<MyApp> with WidgetsBindingObserver {
  late final AppLinks _appLinks;
  StreamSubscription? _sub;
  final MemoryManager _memoryManager = MemoryManager();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _handleIncomingLinks();
    _memoryManager.startPeriodicCleanup();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _sub?.cancel();
    _memoryManager.dispose();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.paused) {
      // App is in background, clear some memory
      _memoryManager.trimImageCache();
    } else if (state == AppLifecycleState.resumed) {
      // App is back in foreground
      debugPrint('App resumed');
    }
  }

  void _handleIncomingLinks() {
    _appLinks = AppLinks();

    _sub = _appLinks.uriLinkStream.listen((Uri uri) {
      if (uri.host == 'paySuccess') {
        final sessionId = uri.queryParameters['session_id'];
        // TODO: handle success, close browser
      } else if (uri.host == 'payCancel') {
        // TODO: handle cancel
      }
    }, onError: (err) {
      print('Error al recibir link: $err');
    });
  }

  Widget build(BuildContext context) {
    Methods.isMobileDevice(context);

    return MultiProvider(
      providers: [
        ChangeNotifierProvider(create: (_) => FirebaseAuthViewModel()),
        ChangeNotifierProvider(create: (_) => AppUser()),
        ChangeNotifierProvider(create: (_) => locator<ChannelViewModel>()),
        ChangeNotifierProvider(create: (_) => FilePickerViewModel()),
        ChangeNotifierProvider(create: (_) => locator<HomeViewModel>()),
        ChangeNotifierProvider(create: (_) => locator<VideoPlayViewModel>()),
        ChangeNotifierProvider(create: (_) => VideoPlayEventListenerProvider()),
        ChangeNotifierProvider(create: (_) => locator<CategoryViewModel>()),
        ChangeNotifierProvider(create: (_) => locator<SearchViewModel>()),
        ChangeNotifierProvider(create: (_) => SearchHistoryService()),
        ChangeNotifierProvider(create: (_) => locator<SubscriptionViewModel>()),
        ChangeNotifierProvider(create: (_) => locator<CreateChannelViewModel>()),
        ChangeNotifierProvider(create: (_) => DownloadViewModel()),
        ChangeNotifierProvider(create: (_) => ThemeProviderViewModel()),
        ChangeNotifierProvider(create: (_) => CarouselSliderViewModel()),
        ChangeNotifierProvider(create: (_) => ChannelOwnerViewModel()),
        ChangeNotifierProvider(create: (_) => UsersAccountListViewModel()),
        ChangeNotifierProvider(create: (_) => ReviewChannelViewModel()),
        ChangeNotifierProvider(create: (_) => ReviewCommentViewModel()),
        ChangeNotifierProvider(create: (_) => NavBarViewModel()),
        ChangeNotifierProvider(create: (_) => ReportViewModel()),
        ChangeNotifierProvider(create: (_) => CourseDownloadProvider()),
        ChangeNotifierProvider(create: (_) => PlayerController()),
        ChangeNotifierProvider(create: (_) => ExploreViewModel()),
      ],
      builder: (context, _) {
        final themeProvider =
        Provider.of<ThemeProviderViewModel>(context, listen: false);
        themeProvider.themeMode = AppData.themeMode ?? ThemeMode.light;

        return MaterialApp(
          title: 'JewTube',
          builder: FlutterEasyDialogs.builder(),
          debugShowCheckedModeBanner: false,
          themeMode: Provider.of<ThemeProviderViewModel>(context).themeMode,
          theme: MyThemes.lightTheme,
          darkTheme: MyThemes.darkTheme,
          home: landingPage(),
          navigatorKey: locator<NavigationService>().navigatorKey,
          onGenerateRoute: generateRoute,
          localizationsDelegates: [
            S.delegate,
            GlobalMaterialLocalizations.delegate,
            GlobalWidgetsLocalizations.delegate,
            GlobalCupertinoLocalizations.delegate,
          ],
          supportedLocales: S.delegate.supportedLocales,
          localeResolutionCallback: (locale, supportedLocales) {
            if (locale == null) {
              debugPrint("*language locale is null!!!");
              return supportedLocales.first;
            }

            for (var supportedLocale in supportedLocales) {
              if (supportedLocale.languageCode == locale.languageCode) {
                return supportedLocale;
              }
            }

            // If the locale of the device is not supported, use the first one
            // from the list (English, in this case).
            return supportedLocales.first;
          },
        );
      },
    );
  }
}

Widget landingPage() {
  return AuthWidget();
}

class HTTPVIEW extends StatelessWidget {
  const HTTPVIEW({Key? key}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Center(
        child: TextButton(
          onPressed: () async {
            var url = Uri.parse(
                'https://us-central1-jewtube-77fb7.cloudfunctions.net/addAllVideoCollectionDataToAlgolia');
            var response = await http.get(url);
            print('Response status: ${response.statusCode}');
            print('Response body: ${response.body}');
          },
          child: Text(S.of(context).trigger_http_function),
        ),
      ),
    );
  }
}