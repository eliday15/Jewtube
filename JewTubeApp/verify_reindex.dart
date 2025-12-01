import 'package:algolia/algolia.dart';

void main() async {
  // Initialize Algolia
  final algolia = Algolia.init(
    applicationId: '8VY198OYNW',
    apiKey: '2bbb583c6beca229053f5f9a5f287864',
  );

  print('=== Verifying Re-index ===\n');
  
  var query = algolia.instance.index('all_videos')
      .query('')
      .setHitsPerPage(5);
  var snap = await query.getObjects();
  
  int count = 0;
  for (var hit in snap.hits) {
    if (hit.data['uploadTimestamp'] != null) {
      count++;
      var timestamp = hit.data['uploadTimestamp'];
      var date = DateTime.fromMillisecondsSinceEpoch(timestamp * 1000);
      print('✓ ${hit.data['videoTitle']}');
      print('  uploadTimestamp: $timestamp (${date.toString()})');
    }
  }
  
  if (count > 0) {
    print('\n✅ SUCCESS! Found $count videos with uploadTimestamp');
    print('Upload time filters should now work!');
  } else {
    print('\n❌ No videos have uploadTimestamp yet');
    print('Please trigger the re-index URL');
  }
}