import 'package:algolia/algolia.dart';

void main() async {
  // Initialize Algolia
  final algolia = Algolia.init(
    applicationId: '8VY198OYNW',
    apiKey: '2bbb583c6beca229053f5f9a5f287864',
  );

  print('=== Checking Upload Time Format ===\n');
  
  // Get sample videos to check uploadTime format
  var query = algolia.instance.index('all_videos')
      .query('')
      .setHitsPerPage(10);
  var snap = await query.getObjects();
  
  print('Sample videos with uploadTime:\n');
  
  for (var hit in snap.hits) {
    var title = hit.data['videoTitle'];
    var uploadTime = hit.data['uploadTime'];
    var uploadTimestamp = hit.data['uploadTimestamp'];
    
    print('Video: ${title?.toString().substring(0, title.length > 40 ? 40 : title.length)}...');
    print('  uploadTime: $uploadTime (type: ${uploadTime.runtimeType})');
    print('  uploadTimestamp: $uploadTimestamp (type: ${uploadTimestamp?.runtimeType ?? "null"})');
    
    // Try to parse the uploadTime
    if (uploadTime != null && uploadTime is String) {
      try {
        var date = DateTime.parse(uploadTime);
        print('  Parsed date: ${date.toString()}');
        print('  Days ago: ${DateTime.now().difference(date).inDays}');
      } catch (e) {
        print('  Could not parse as date: $e');
      }
    }
    print('');
  }
  
  // Check if uploadTimestamp field exists and works
  print('\n=== Testing uploadTimestamp Numeric Filter ===');
  
  // Calculate timestamps for different time ranges
  final now = DateTime.now();
  final todayTimestamp = DateTime(now.year, now.month, now.day).millisecondsSinceEpoch;
  final weekTimestamp = now.subtract(Duration(days: 7)).millisecondsSinceEpoch;
  final monthTimestamp = now.subtract(Duration(days: 30)).millisecondsSinceEpoch;
  final yearTimestamp = now.subtract(Duration(days: 365)).millisecondsSinceEpoch;
  
  print('Timestamp ranges:');
  print('  Today: > $todayTimestamp');
  print('  This week: > $weekTimestamp');
  print('  This month: > $monthTimestamp');
  print('  This year: > $yearTimestamp');
  
  // Test if uploadTimestamp field exists
  print('\nTesting with uploadTimestamp field:');
  
  try {
    query = algolia.instance.index('all_videos')
        .query('')
        .setNumericFilter('uploadTimestamp > $weekTimestamp')
        .facetFilter('isPublic:true');
    snap = await query.getObjects();
    print('Videos uploaded in last week (using uploadTimestamp): ${snap.nbHits}');
  } catch (e) {
    print('Error with uploadTimestamp filter: $e');
    print('uploadTimestamp field probably does not exist in the index');
  }
  
  // Test string comparison (won't work for filtering but let's see)
  print('\n=== Alternative: Get All Videos and Filter Locally ===');
  
  query = algolia.instance.index('all_videos')
      .query('')
      .setHitsPerPage(100)
      .facetFilter('isPublic:true');
  snap = await query.getObjects();
  
  int todayCount = 0;
  int weekCount = 0;
  int monthCount = 0;
  int yearCount = 0;
  
  for (var hit in snap.hits) {
    var uploadTime = hit.data['uploadTime'];
    if (uploadTime != null && uploadTime is String) {
      try {
        var date = DateTime.parse(uploadTime);
        var diff = DateTime.now().difference(date);
        
        if (diff.inDays == 0) todayCount++;
        if (diff.inDays <= 7) weekCount++;
        if (diff.inDays <= 30) monthCount++;
        if (diff.inDays <= 365) yearCount++;
      } catch (e) {
        // Ignore parsing errors
      }
    }
  }
  
  print('From sample of ${snap.hits.length} videos:');
  print('  Uploaded today: $todayCount');
  print('  Uploaded this week: $weekCount');
  print('  Uploaded this month: $monthCount');
  print('  Uploaded this year: $yearCount');
}