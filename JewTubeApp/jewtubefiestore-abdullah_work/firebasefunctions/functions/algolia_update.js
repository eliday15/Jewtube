// Add this to your Firebase functions index.js to ensure proper indexing

// Helper function to ensure all required fields are present
function prepareVideoForAlgolia(videoData, videoId) {
  return {
    objectID: videoId || videoData.id,
    id: videoId || videoData.id,
    
    // Text fields for searching
    videoTitle: videoData.videoTitle || '',
    category: videoData.category || '',
    language: videoData.language || 'English',
    channelName: videoData.channelName || '',
    
    // Additional fields for filtering and display
    channelID: videoData.channelID || '',
    channelImage: videoData.channelImage || '',
    videoURL: videoData.videoURL || '',
    audioURL: videoData.audioURL || '',
    thumbNail: videoData.thumbNail || '',
    
    // Numeric fields for filtering
    videoduration: videoData.videoduration || 0,
    views: videoData.views || 0,
    
    // Date fields
    uploadTime: videoData.uploadTime || new Date().toISOString(),
    // Add numeric timestamp for filtering (in seconds to match Firestore)
    // Handle Firestore Timestamp objects that have _seconds field
    uploadTimestamp: videoData.uploadTime?._seconds || 
                     videoData.uploadTime?.seconds || 
                     (videoData.uploadTime ? Math.floor(new Date(videoData.uploadTime).getTime() / 1000) : Math.floor(Date.now() / 1000)),
    
    // Boolean fields
    isPublic: videoData.isPublic || false,
    isMp4: videoData.isMp4 !== undefined ? videoData.isMp4 : true,
    
    // For randomization
    random: videoData.random || Math.floor(Math.random() * 1000000),
  };
}

// Update your onCreate function
exports.addVideoToAlgolia = functions.firestore
  .document("all_videos/{videouid}")
  .onCreate(async (snapshot, context) => {
    try {
      const data = snapshot.data();
      const videoId = context.params.videouid;
      
      // Prepare video data with all required fields
      const videoObject = prepareVideoForAlgolia(data, videoId);
      
      console.log("Indexing video to Algolia:", videoId);
      console.log("Video fields:", Object.keys(videoObject));
      
      // Index to Algolia
      return algoliaAllVideosIndex.saveObject(videoObject)
        .then(() => {
          console.log("✅ Algolia indexing success:", videoId);
          console.log("Indexed fields:", Object.keys(videoObject).join(', '));
        })
        .catch((error) => {
          console.error("❌ Algolia indexing error:", error.message);
        });
    } catch (e) {
      console.error("Error in addVideoToAlgolia:", e);
    }
  });

// Update your onUpdate function similarly
exports.updateVideoInAlgolia = functions.firestore
  .document("all_videos/{videouid}")
  .onUpdate(async (change, context) => {
    const newData = change.after.data();
    const oldData = change.before.data();
    const videoId = context.params.videouid;
    
    // Prepare video data with all required fields
    const videoObject = prepareVideoForAlgolia(newData, videoId);
    
    console.log("Updating video in Algolia:", videoId);
    
    // Update in Algolia
    return algoliaAllVideosIndex.saveObject(videoObject)
      .then(() => {
        console.log("✅ Algolia update success:", videoId);
      })
      .catch((error) => {
        console.error("❌ Algolia update error:", error.message);
      });
  });

// One-time function to re-index all videos (call via HTTP trigger)
exports.reindexAllVideosToAlgolia = functions.https.onRequest(async (req, res) => {
  try {
    const videosSnapshot = await admin.firestore()
      .collection('all_videos')
      .where('isPublic', '==', true)
      .get();
    
    const batch = [];
    
    videosSnapshot.forEach((doc) => {
      const videoObject = prepareVideoForAlgolia(doc.data(), doc.id);
      batch.push(videoObject);
    });
    
    // Index in batches
    const batchSize = 100;
    let indexed = 0;
    
    for (let i = 0; i < batch.length; i += batchSize) {
      const chunk = batch.slice(i, i + batchSize);
      await algoliaAllVideosIndex.saveObjects(chunk);
      indexed += chunk.length;
      console.log(`Indexed ${indexed}/${batch.length} videos...`);
    }
    
    // Configure index settings
    await algoliaAllVideosIndex.setSettings({
      searchableAttributes: [
        'videoTitle',
        'category', 
        'channelName',
        'language'
      ],
      attributesForFaceting: [
        'filterOnly(isPublic)',
        'category',
        'language',
        'channelName',
        'searchable(videoduration)'
      ],
      customRanking: [
        'desc(views)',
        'desc(uploadTime)'
      ],
      typoTolerance: true,
      ignorePlurals: true,
      removeStopWords: ['en']
    });
    
    res.status(200).send(`Successfully re-indexed ${indexed} videos to Algolia`);
  } catch (error) {
    console.error('Error re-indexing videos:', error);
    res.status(500).send('Error: ' + error.message);
  }
});