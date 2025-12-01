import 'package:algolia/algolia.dart';

void main() async {
  // Initialize Algolia
  final algolia = Algolia.init(
    applicationId: '8VY198OYNW',
    apiKey: '2bbb583c6beca229053f5f9a5f287864',
  );

  print('=== Checking if uploadTimestamp Field Exists ===\n');
  
  // Get sample videos to check if uploadTimestamp exists
  var query = algolia.instance.index('all_videos')
      .query('')
      .setHitsPerPage(5);
  var snap = await query.getObjects();
  
  print('Checking first 5 videos for uploadTimestamp field:\n');
  
  bool hasUploadTimestamp = false;
  
  for (var hit in snap.hits) {
    var title = hit.data['videoTitle'];
    var uploadTime = hit.data['uploadTime'];
    var uploadTimestamp = hit.data['uploadTimestamp'];
    
    print('Video: ${title?.toString().substring(0, title.length > 40 ? 40 : title.length)}...');
    print('  uploadTime: $uploadTime');
    print('  uploadTimestamp: $uploadTimestamp');
    
    if (uploadTimestamp != null) {
      hasUploadTimestamp = true;
      print('  ✓ Has uploadTimestamp!');
      
      // Convert to readable date
      if (uploadTimestamp is num) {
        var date = DateTime.fromMillisecondsSinceEpoch(uploadTimestamp.toInt() * 1000);
        print('  Date: $date');
      }
    }
    print('');
  }
  
  if (!hasUploadTimestamp) {
    print('❌ No videos have uploadTimestamp field yet.');
    print('   You need to re-index your videos or wait for them to update.');
    return;
  }
  
  print('=== Testing Upload Time Filters ===\n');
  
  // Calculate timestamps for filters (in seconds)
  final now = DateTime.now();
  final todayTimestamp = DateTime(now.year, now.month, now.day).millisecondsSinceEpoch ~/ 1000;
  final weekTimestamp = now.subtract(Duration(days: 7)).millisecondsSinceEpoch ~/ 1000;
  final monthTimestamp = now.subtract(Duration(days: 30)).millisecondsSinceEpoch ~/ 1000;
  final yearTimestamp = now.subtract(Duration(days: 365)).millisecondsSinceEpoch ~/ 1000;
  
  print('Current time: ${now}');
  print('Timestamp filters (in seconds):');
  print('  Today: > $todayTimestamp (${DateTime.fromMillisecondsSinceEpoch(todayTimestamp * 1000)})');
  print('  Week: > $weekTimestamp (${DateTime.fromMillisecondsSinceEpoch(weekTimestamp * 1000)})');
  print('  Month: > $monthTimestamp (${DateTime.fromMillisecondsSinceEpoch(monthTimestamp * 1000)})');
  print('  Year: > $yearTimestamp (${DateTime.fromMillisecondsSinceEpoch(yearTimestamp * 1000)})');
  
  print('\nTesting filters:');
  
  // Test today
  try {
    query = algolia.instance.index('all_videos')
        .query('')
        .setNumericFilter('uploadTimestamp > $todayTimestamp')
        .facetFilter('isPublic:true');
    snap = await query.getObjects();
    print('Videos uploaded today: ${snap.nbHits}');
  } catch (e) {
    print('Error filtering today: $e');
  }
  
  // Test this week
  try {
    query = algolia.instance.index('all_videos')
        .query('')
        .setNumericFilter('uploadTimestamp > $weekTimestamp')
        .facetFilter('isPublic:true');
    snap = await query.getObjects();
    print('Videos uploaded this week: ${snap.nbHits}');
  } catch (e) {
    print('Error filtering week: $e');
  }
  
  // Test this month
  try {
    query = algolia.instance.index('all_videos')
        .query('')
        .setNumericFilter('uploadTimestamp > $monthTimestamp')
        .facetFilter('isPublic:true');
    snap = await query.getObjects();
    print('Videos uploaded this month: ${snap.nbHits}');
  } catch (e) {
    print('Error filtering month: $e');
  }
  
  // Test this year
  try {
    query = algolia.instance.index('all_videos')
        .query('')
        .setNumericFilter('uploadTimestamp > $yearTimestamp')
        .facetFilter('isPublic:true');
    snap = await query.getObjects();
    print('Videos uploaded this year: ${snap.nbHits}');
  } catch (e) {
    print('Error filtering year: $e');
  }
  
  // Test if the field needs to be configured as numeric
  print('\n=== Testing Alternative: Check Recent Videos ===');
  
  // Get all videos and check their timestamps
  query = algolia.instance.index('all_videos')
      .query('')
      .setHitsPerPage(100)
      .facetFilter('isPublic:true');
  snap = await query.getObjects();
  
  int recentCount = 0;
  int hasTimestampCount = 0;
  
  for (var hit in snap.hits) {
    var uploadTimestamp = hit.data['uploadTimestamp'];
    if (uploadTimestamp != null) {
      hasTimestampCount++;
      if (uploadTimestamp is num && uploadTimestamp > yearTimestamp) {
        recentCount++;
      }
    }
  }
  
  print('Out of ${snap.hits.length} videos:');
  print('  ${hasTimestampCount} have uploadTimestamp field');
  print('  ${recentCount} were uploaded in the last year');
}