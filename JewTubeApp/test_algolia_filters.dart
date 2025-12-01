import 'package:algolia/algolia.dart';

void main() async {
  // Initialize Algolia
  final algolia = Algolia.init(
    applicationId: '8VY198OYNW',
    apiKey: '2bbb583c6beca229053f5f9a5f287864',
  );

  // Test basic search
  print('Testing basic search...');
  var query = algolia.instance.index('all_videos').query('');
  var snap = await query.getObjects();
  print('Total videos without filters: ${snap.nbHits}');
  
  // Test with category filter
  print('\nTesting with category filter...');
  query = algolia.instance.index('all_videos')
      .query('')
      .facetFilter('category:Torah Classes');
  snap = await query.getObjects();
  print('Videos with category "Torah Classes": ${snap.nbHits}');
  
  // Test with isPublic filter
  print('\nTesting with isPublic filter...');
  query = algolia.instance.index('all_videos')
      .query('')
      .facetFilter('isPublic:true');
  snap = await query.getObjects();
  print('Public videos: ${snap.nbHits}');
  
  // Test with multiple filters
  print('\nTesting with multiple filters...');
  query = algolia.instance.index('all_videos')
      .query('')
      .facetFilter('isPublic:true')
      .facetFilter('category:Torah Classes');
  snap = await query.getObjects();
  print('Public Torah Classes videos: ${snap.nbHits}');
  
  // Test with numeric filter
  print('\nTesting with duration filter...');
  query = algolia.instance.index('all_videos')
      .query('')
      .setNumericFilter('videoduration < 300');
  snap = await query.getObjects();
  print('Videos shorter than 5 minutes: ${snap.nbHits}');
  
  // Print sample data to see field names
  if (snap.hits.isNotEmpty) {
    print('\nSample video data fields:');
    print(snap.hits.first.data.keys.toList());
    
    print('\nSample category values:');
    for (var i = 0; i < (snap.hits.length < 5 ? snap.hits.length : 5); i++) {
      print('  - ${snap.hits[i].data['category']}');
    }
  }
}