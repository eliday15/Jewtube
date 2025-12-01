import 'package:algolia/algolia.dart';

void main() async {
  // Initialize Algolia
  final algolia = Algolia.init(
    applicationId: '8VY198OYNW',
    apiKey: '2bbb583c6beca229053f5f9a5f287864',
  );

  print('=== FINAL Upload Time Filter Check ===\n');
  
  // 1. Check if uploadTimestamp exists
  print('1. Checking for uploadTimestamp field...');
  var query = algolia.instance.index('all_videos')
      .query('')
      .setHitsPerPage(10);
  var snap = await query.getObjects();
  
  bool hasTimestamp = false;
  for (var hit in snap.hits) {
    if (hit.data['uploadTimestamp'] != null) {
      hasTimestamp = true;
      print('✓ Found uploadTimestamp: ${hit.data['uploadTimestamp']} in video: ${hit.data['videoTitle']}');
      break;
    }
  }
  
  if (!hasTimestamp) {
    print('✗ No uploadTimestamp field found in any videos');
    print('\nThe field needs to be added. Options:');
    print('1. Trigger re-index: https://us-central1-jewtube-77fb7.cloudfunctions.net/addAllVideoCollectionDataToAlgolia');
    print('2. Wait for videos to be updated naturally');
    print('3. Manually update a test video in Firebase\n');
  }
  
  // 2. Check what format uploadTime is in
  print('\n2. Current uploadTime format in Algolia:');
  for (int i = 0; i < 3 && i < snap.hits.length; i++) {
    var hit = snap.hits[i];
    print('   Video ${i+1}: uploadTime = ${hit.data['uploadTime']}');
    
    // Try to extract seconds from the map
    if (hit.data['uploadTime'] is Map) {
      var uploadTimeMap = hit.data['uploadTime'] as Map;
      var seconds = uploadTimeMap['_seconds'] ?? uploadTimeMap['seconds'];
      if (seconds != null) {
        var date = DateTime.fromMillisecondsSinceEpoch(seconds * 1000);
        print('      → Date: $date');
      }
    }
  }
  
  // 3. Test if we can use a workaround with the existing data
  print('\n3. Testing workaround with uploadTime._seconds...');
  
  // This won't work with standard Algolia, but let's try
  try {
    // We can't filter on nested fields in Algolia
    print('   Note: Algolia does not support filtering on nested fields like uploadTime._seconds');
    print('   A numeric uploadTimestamp field at the root level is required');
  } catch (e) {
    print('   Error: $e');
  }
  
  // 4. Show the solution
  print('\n=== SOLUTION ===');
  print('To make upload time filters work:');
  print('');
  print('Step 1: Ensure Firebase functions are deployed with the uploadTimestamp fix');
  print('Step 2: Trigger a full re-index by visiting:');
  print('   https://us-central1-jewtube-77fb7.cloudfunctions.net/addAllVideoCollectionDataToAlgolia');
  print('');
  print('Step 3: Configure Algolia Dashboard:');
  print('   - Go to your Algolia Dashboard');
  print('   - Select the "all_videos" index');
  print('   - Go to Configuration > Searchable Attributes');
  print('   - Go to Configuration > Attributes for Faceting');
  print('   - Add "uploadTimestamp" to filtering attributes');
  print('');
  print('Step 4: Test the filter in the app');
}