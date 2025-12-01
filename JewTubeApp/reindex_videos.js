const admin = require('firebase-admin');
const algoliasearch = require('algoliasearch');

// Initialize Firebase Admin
const serviceAccount = require('./firebasefunctions/functions/serviceAccountKey.json');
admin.initializeApp({
  credential: admin.credential.cert(serviceAccount)
});

// Initialize Algolia
const algoliaClient = algoliasearch('8VY198OYNW', '2bbb583c6beca229053f5f9a5f287864');
const index = algoliaClient.initIndex('all_videos');

async function reindexVideos() {
  console.log('Starting re-indexing process...\n');
  
  try {
    // Get a sample of videos from Firestore
    const videosSnapshot = await admin.firestore()
      .collection('all_videos')
      .where('isPublic', '==', true)
      .limit(10) // Just re-index 10 videos as a test
      .get();
    
    console.log(`Found ${videosSnapshot.size} videos to re-index\n`);
    
    const batch = [];
    
    videosSnapshot.forEach((doc) => {
      const videoData = doc.data();
      const videoId = doc.id;
      
      // Extract timestamp properly
      let uploadTimestamp;
      if (videoData.uploadTime) {
        if (videoData.uploadTime._seconds) {
          // Firestore Timestamp
          uploadTimestamp = videoData.uploadTime._seconds;
        } else if (videoData.uploadTime.seconds) {
          // Alternative Firestore Timestamp format
          uploadTimestamp = videoData.uploadTime.seconds;
        } else if (videoData.uploadTime.toDate) {
          // Firestore Timestamp with toDate method
          uploadTimestamp = Math.floor(videoData.uploadTime.toDate().getTime() / 1000);
        } else {
          // Try parsing as date string
          uploadTimestamp = Math.floor(new Date(videoData.uploadTime).getTime() / 1000);
        }
      } else {
        uploadTimestamp = Math.floor(Date.now() / 1000);
      }
      
      const videoObject = {
        objectID: videoId,
        id: videoId,
        videoTitle: videoData.videoTitle || '',
        category: videoData.category || '',
        language: videoData.language || 'English',
        channelName: videoData.channelName || '',
        channelID: videoData.channelID || '',
        channelImage: videoData.channelImage || '',
        videoURL: videoData.videoURL || '',
        audioURL: videoData.audioURL || '',
        thumbNail: videoData.thumbNail || '',
        videoduration: videoData.videoduration || 0,
        views: videoData.views || 0,
        uploadTime: videoData.uploadTime,
        uploadTimestamp: uploadTimestamp, // Add numeric timestamp
        isPublic: videoData.isPublic || false,
        isMp4: videoData.isMp4 !== undefined ? videoData.isMp4 : true,
        random: videoData.random || Math.floor(Math.random() * 1000000),
      };
      
      console.log(`Processing: ${videoObject.videoTitle}`);
      console.log(`  uploadTimestamp: ${uploadTimestamp} (${new Date(uploadTimestamp * 1000)})`);
      
      batch.push(videoObject);
    });
    
    // Update Algolia
    console.log('\nSending to Algolia...');
    await index.saveObjects(batch);
    
    console.log(`\n✅ Successfully re-indexed ${batch.length} videos with uploadTimestamp field`);
    
    // Verify the update
    console.log('\nVerifying update...');
    const { hits } = await index.search('', { 
      hitsPerPage: 1,
      filters: 'uploadTimestamp > 0'
    });
    
    if (hits.length > 0 && hits[0].uploadTimestamp) {
      console.log('✅ Verification successful! uploadTimestamp field is now available.');
      console.log(`   Sample: ${hits[0].videoTitle} has uploadTimestamp: ${hits[0].uploadTimestamp}`);
    } else {
      console.log('⚠️  Verification failed. uploadTimestamp might not be properly indexed.');
    }
    
  } catch (error) {
    console.error('Error during re-indexing:', error);
  }
  
  process.exit(0);
}

reindexVideos();