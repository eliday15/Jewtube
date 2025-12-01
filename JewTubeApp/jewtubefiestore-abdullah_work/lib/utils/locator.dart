import 'package:get_it/get_it.dart';
import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';
import 'package:jewtubefirestore/core/viewmodels/channelpagemodel.dart';
import 'package:jewtubefirestore/core/viewmodels/subscriptionmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/channel/channel_viewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/searchviewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/categoryviewmodel.dart';
import 'package:jewtubefirestore/core/viewmodels/video_download_provider.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';
import 'package:jewtubefirestore/core/repositories/i_video_repository.dart';
import 'package:jewtubefirestore/core/repositories/api_video_repository.dart';
import 'package:jewtubefirestore/core/repositories/i_channel_repository.dart';
import 'package:jewtubefirestore/core/repositories/api_channel_repository.dart';
import 'package:jewtubefirestore/core/repositories/i_category_repository.dart';
import 'package:jewtubefirestore/core/repositories/api_category_repository.dart';
import 'package:jewtubefirestore/core/repositories/i_comment_repository.dart';
import 'package:jewtubefirestore/core/repositories/api_comment_repository.dart';
import 'package:jewtubefirestore/core/repositories/api_report_repository.dart';
import 'package:jewtubefirestore/core/repositories/api_ad_repository.dart';
import 'package:jewtubefirestore/core/repositories/api_user_repository.dart';
import 'naviation_services.dart';

GetIt locator = GetIt.instance;

void setupLocator() {
  // Core services
  locator.registerLazySingleton(() => NavigationService());
  locator.registerLazySingleton(() => ApiService());

  // Download provider (singleton for app-wide download management)
  locator.registerLazySingleton(() => VideoDownloadProvider());

  // Repositories
  // Register concrete implementations
  locator.registerLazySingleton(() => ApiVideoRepository(locator<ApiService>()));
  locator.registerLazySingleton(() => ApiChannelRepository(locator<ApiService>()));
  locator.registerLazySingleton(() => ApiCategoryRepository(locator<ApiService>()));
  locator.registerLazySingleton(() => ApiCommentRepository(locator<ApiService>()));
  locator.registerLazySingleton(() => ApiReportRepository(locator<ApiService>()));
  locator.registerLazySingleton(() => AdApiRepository(locator<ApiService>()));
  locator.registerLazySingleton(() => ApiUserRepository(locator<ApiService>()));

  // Register interface types (for existing code that uses interfaces)
  locator.registerLazySingleton<IVideoRepository>(
    () => locator<ApiVideoRepository>(),
  );
  locator.registerLazySingleton<IChannelRepository>(
    () => locator<ApiChannelRepository>(),
  );
  locator.registerLazySingleton<ICategoryRepository>(
    () => locator<ApiCategoryRepository>(),
  );
  locator.registerLazySingleton<ICommentRepository>(
    () => locator<ApiCommentRepository>(),
  );

  // ViewModels
  locator.registerFactory(() => HomeViewModel(
        locator<IVideoRepository>(),
        locator<IChannelRepository>(),
      ));
  locator.registerFactory(() => VideoPlayViewModel(
        locator<IVideoRepository>(),
        locator<IChannelRepository>(),
        locator<ICommentRepository>(),
      ));
  locator.registerFactory(() => ChannelViewModel(
        locator<IChannelRepository>(),
      ));
  locator.registerFactory(() => SubscriptionViewModel(
        locator<IChannelRepository>(),
      ));
  locator.registerFactory(() => CreateChannelViewModel(
        locator<IChannelRepository>(),
      ));
  locator.registerFactory(() => SearchViewModel(
        locator<IVideoRepository>(),
      ));
  locator.registerFactory(() => CategoryViewModel(
        locator<ICategoryRepository>(),
        locator<IVideoRepository>(),
      ));
}
