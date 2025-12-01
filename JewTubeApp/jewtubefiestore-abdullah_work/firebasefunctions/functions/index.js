const functions = require("firebase-functions");
const admin = require("firebase-admin");
const algoliasearch = require("algoliasearch");
var AWS = require("aws-sdk");
// const axios = require('axios');
admin.initializeApp();
const db = admin.firestore();
const APP_ID = functions.config().algolia.id;
const ADIMIN_KEY = functions.config().algolia.key;

const client = algoliasearch(APP_ID, ADIMIN_KEY);
const algoliaVideoIndex = client.initIndex("videos");
const algoliaAllVideosIndex = client.initIndex("all_videos");
// const algoliaIndex = client.initIndex("videos");
const algoliaUserIndex = client.initIndex("users");

const AWS_ACCESS_KEY = functions.config().aws.accesskey;
const AWS_SECRET_KEY = functions.config().aws.secretkey;

AWS.config.update({
  accessKeyId: AWS_ACCESS_KEY,
  secretAccessKey: AWS_SECRET_KEY,
  region: "us-west-2",
});

const cloudfront = new AWS.CloudFront();

// Firebase Paths
const usersCRef = db.collection("users");
const videosCRef = db.collection("videos");
const allVideosCRef = db.collection("all_videos");

// /// Request for cloning all users to algolia with single hit.
// exports.addAllUsersCollectionDataToAlgolia = functions.https.onRequest((req, res) => {
//     var arr = [];
// ​
//     admin.firestore().collection('users').get().then((docs) => {
//         docs.forEach((rawUser) => {
//             let user = rawUser.data();
//             user.objectID = rawUser.id;
//             arr.push(user);
//         })
// ​
//         // cloning to alglolia index
//         algoliaUserIndex
//             .saveObjects(arr, { autoGenerateObjectIDIfNotExist: true })
//             .then(({ objectIDs }) => {
//                 console.log(objectIDs);
//                 res.status(200).send('success');
//             })
//             .catch(err => {
//                 console.log(err);
//                 res.status(500).send('failed');
//             });
//     })
// });

/// keep synced new user with algolia index
exports.onCreateUserAddToIndex = functions.firestore
  .document("users/{userId}")
  .onCreate(async (snapshot) => {
    try {
      const userData = snapshot.data();
      const userId = snapshot.id;
      return algoliaUserIndex.saveObject({ ...userData, userId });
    } catch (e) {
      console.log(e);
    }
  });

/// keep synced user with algolia (Update)
exports.onUpdateUserIndexToAlgolia = functions.firestore
  .document("users/{userId}")
  .onUpdate((change) => {
    const newData = change.after.data();
    const objectID = change.after.id;
    return algoliaUserIndex.saveObject({ ...newData, objectID });
  });

/// delete user from algolia index if deletes from user collection
exports.onDeleteRemoveUserFromAlgolia = functions.firestore
  .document("users/{userId}")
  .onDelete(async (snapshot, context) => {
    //delete user index from algolia
    algoliaUserIndex.deleteObject(snapshot.id);
  });

exports.addAllVideoCollectionDataToAlgolia = functions.https.onRequest(
  (req, res) => {
    var arr = [];
    allVideosCRef.get().then((docs) => {
      docs.forEach((doc) => {
        let video = doc.data();
        video.objectID = doc.id;
        
        // Add numeric uploadTimestamp for filtering
        let uploadTimestamp;
        if (video.uploadTime) {
          if (video.uploadTime._seconds) {
            uploadTimestamp = video.uploadTime._seconds;
          } else if (video.uploadTime.seconds) {
            uploadTimestamp = video.uploadTime.seconds;
          } else if (typeof video.uploadTime.toDate === 'function') {
            uploadTimestamp = Math.floor(video.uploadTime.toDate().getTime() / 1000);
          } else {
            uploadTimestamp = Math.floor(new Date(video.uploadTime).getTime() / 1000);
          }
        } else {
          uploadTimestamp = Math.floor(Date.now() / 1000);
        }
        video.uploadTimestamp = uploadTimestamp;
        
        arr.push(video);
      });
      algoliaAllVideosIndex
        .saveObjects(arr, { autoGenerateObjectIDIfNotExist: true })
        .then(({ objectID }) => {
          console.log(objectID);
          res.status(200).send("success");
        })
        .catch((err) => {
          console.log(err);
          res.status(500).send("failed");
        });
    });
  }
);

// exports.searchAlgolia = functions.https.onRequest((req, res) => {
//     index
//         .search("Fo")
//         .then(({ hits }) => {
//             console.log(hits);
//         })
//         .catch(err => {
//             console.log(err);
//         });
// });

exports.addVideoAlgoliaToIndex = functions.firestore
  .document("all_videos/{videouid}")
  .onCreate(async (snapshot, context) => {
    try {
      const data = snapshot.data();
      const objectID = snapshot.id;

      // console.log('objectID: ' + objectID);
      // console.log('APP_ID:' + APP_ID);

      // send notification to admin when user upload a video.
      var videoID = context.params.videouid;
      console.log("Newly uploaded video: " + videoID);
      sendNofificationToAdmin(data);

      // Add numeric uploadTimestamp for filtering
      let uploadTimestamp;
      if (data.uploadTime) {
        if (data.uploadTime._seconds) {
          uploadTimestamp = data.uploadTime._seconds;
        } else if (data.uploadTime.seconds) {
          uploadTimestamp = data.uploadTime.seconds;
        } else if (typeof data.uploadTime.toDate === 'function') {
          uploadTimestamp = Math.floor(data.uploadTime.toDate().getTime() / 1000);
        } else {
          uploadTimestamp = Math.floor(new Date(data.uploadTime).getTime() / 1000);
        }
      } else {
        uploadTimestamp = Math.floor(Date.now() / 1000);
      }

      return algoliaAllVideosIndex.saveObject({ ...data, objectID, uploadTimestamp })
        .then(() => {
          console.log("Algolia saveObject success", objectID);
        })
        .catch((error) => {
          console.error("Algolia saveObject error", error.message, error);
        });
    } catch (e) {
      console.log(e);
    }
  });

exports.updateVideoData = functions.firestore
  .document("all_videos/{videouid}")
  .onUpdate(async (change) => {
    console.log("Log 1: Before oldData and newData");

    var oldData = change.before.data();
    var newData = change.after.data();

    console.log("Log 2: After oldData and newData");

    const objectID = newData.id;

    // send notification to all subscribers when video get approved
    if (oldData.isPublic == false && newData.isPublic == true) {
      const channelID = newData.channelID;

      var channelData = await db.collection("channels").doc(channelID).get();
      if (!channelData.exists) {
        console.log("channel does not exist");
      } else {
        // console.log('channelName: ' + newData.channelName);

        var subscribersList = channelData.get("subscriberlist");
        if (
          subscribersList != undefined &&
          subscribersList != null &&
          subscribersList.length > 0 &&
          subscribersList != []
        ) {
          console.log("subscribersList length: " + subscribersList.length);
          await sendNotificationtoSubscribers(newData, subscribersList);
        } else {
          console.log("subscribersList else case");
        }
      }
    }

    // Add numeric uploadTimestamp for filtering
    let uploadTimestamp;
    if (newData.uploadTime) {
      if (newData.uploadTime._seconds) {
        uploadTimestamp = newData.uploadTime._seconds;
      } else if (newData.uploadTime.seconds) {
        uploadTimestamp = newData.uploadTime.seconds;
      } else if (typeof newData.uploadTime.toDate === 'function') {
        uploadTimestamp = Math.floor(newData.uploadTime.toDate().getTime() / 1000);
      } else {
        uploadTimestamp = Math.floor(new Date(newData.uploadTime).getTime() / 1000);
      }
    } else {
      uploadTimestamp = Math.floor(Date.now() / 1000);
    }

    // Update both indexes
    await algoliaVideoIndex.saveObject({ ...newData, objectID, uploadTimestamp });
    return algoliaAllVideosIndex.saveObject({ ...newData, objectID, uploadTimestamp });
  });

async function sendNotificationtoSubscribers(video, subscribersList) {
  try {
    subscribersList.forEach(async (subscriber) => {
      const userData = await usersCRef.doc(subscriber).get();
      if (userData.exists) {
        const tokens = userData.data().tokens;
        if (tokens == undefined) {
          console.log("userID: " + userData.data().id);
          console.log("token is undefined");
        } else {
          console.log("tokens: " + tokens);
          await admin.messaging().sendMulticast({
            data: {
              videoID: video.id,
            },
            tokens: tokens,
            notification: {
              title: "New video from " + video.channelName,
              body: video.videoTitle,
            },
            android: {
              notification: {
                // title: "Check out this new video",
                // body: "A new video has been uploaded by " + channelName,
                title: "New video from " + video.channelName,
                body: video.videoTitle,
                sound: "default",
              },
            },
            apns: {
              payload: {
                aps: {
                  sound: "default",
                },
              },
            },
          });
        }
      } else {
        console.log("user does not exist");
      }
    });
  } catch (e) {
    console.log(e);
  }
}

async function sendNofificationToAdmin(video) {
  const adminIDs = [
    "d9AVV0HBB0hxx8yMgvDdIrt1J6w2",
    "j64Yrc0YO7XG4a8WPgqQj3TMGHr2"
  ];

  let allTokens = [];

  for (const adminID of adminIDs) {
    const userData = await usersCRef.doc(adminID).get();
    if (userData.exists) {
      const tokens = userData.data().tokens;
      if (Array.isArray(tokens)) {
        allTokens.push(...tokens);
      } else {
        console.log(`No tokens for adminID: ${adminID}`);
      }
    } else {
      console.log(`Admin user not found: ${adminID}`);
    }
  }

  // Limpiar tokens duplicados y no válidos
  allTokens = [...new Set(allTokens.filter(t => typeof t === "string" && t.length > 10))];

  if (allTokens.length === 0) {
    console.log("No valid tokens found for admins.");
    return;
  }

  console.log(`Sending notifications to ${allTokens.length} tokens`);

  // Envío paralelo
  await Promise.all(
    allTokens.map(async (token) => {
      try {
        await admin.messaging().send({
          token: token,
          data: {
            videoID: String(video.id),
          },
          notification: {
            title: "Review newly uploaded video",
            body: "New video from " + video.channelName,
          },
          android: {
            notification: {
              title: "Review newly uploaded video",
              body: video.videoTitle,
              sound: "default",
            },
          },
          apns: {
            payload: {
              aps: {
                sound: "default",
              },
            },
          },
        });
        console.log(`Notification sent to token: ${token}`);
      } catch (err) {
        console.error(`Error sending to token ${token}:`, err.message);
      }
    })
  );
}

// exports.deleteFromIndex = functions.firestore.document('videos/{videouid}')
//     .onDelete(snapshot => algoliaIndex.deleteObject(snapshot.id));

exports.deleteChannel = functions.firestore
  .document("channels/{channelid}")
  .onDelete(async (snapshot, context) => {
    const channelID = snapshot.id;

    const videosSnapshot = await allVideosCRef
      .where("channelID", "==", channelID)
      .get();

    videosSnapshot.docs.map((video) => allVideosCRef.doc(video.id).delete());

    //delete channel avatar
    var avatarKey = `${channelID}/avatar/${channelID}.png`;

    var adminData = await db
      .collection("admin")
      .doc("0o0hODIuOSbrKjosaNaY")
      .get();

    var accessKey = adminData.get("accessKey");
    var secretKey = adminData.get("secretKey");
    var bucketName = adminData.get("bucketname");

    var s3 = new AWS.S3({
      accessKeyId: accessKey,
      secretAccessKey: secretKey,
      Bucket: bucketName,
      region: "us-west-2",
    });

    var params = { Bucket: bucketName, Key: avatarKey };

    s3.deleteObject(params, function (err, data) {
      if (err) console.log(err, err.stack); // error
      else console.log("channel avatar deleted successfully"); // deleted
    });
  });

exports.onVideoRecordDeleted = functions.firestore
  .document("all_videos/{videoId}")
  .onDelete(async (snapshot, context) => {
    //delete index from algolia
    algoliaVideoIndex.deleteObject(snapshot.id);

    var videoData = snapshot.data();

    console.log("channelID: " + videoData.channelID);
    console.log("videoID: " + context.params.videoId);

    //video and thumbnail keys to delete from aws
    var videokey = `${videoData.channelID}/videos/${videoData.id}.mp4`;
    var thumbnailkey = `${videoData.channelID}/thumbnails/${videoData.id}.png`;

    console.log("videokey: " + videokey);
    console.log("thumbnailkey: " + thumbnailkey);

    var adminData = await db
      .collection("admin")
      .doc("0o0hODIuOSbrKjosaNaY")
      .get();

    var accessKey = adminData.get("accessKey");
    var secretKey = adminData.get("secretKey");
    var bucketName = adminData.get("bucketname");

    // console.log('accessKey: ' + accessKey);
    // console.log('secretKey: ' + secretKey);

    var s3 = new AWS.S3({
      accessKeyId: accessKey,
      secretAccessKey: secretKey,
      Bucket: bucketName,
      region: "us-west-2",
    });

    var params1 = { Bucket: bucketName, Key: videokey };
    var params2 = { Bucket: bucketName, Key: thumbnailkey };

    s3.deleteObject(params1, function (err, data) {
      if (err) console.log(err, err.stack); // error
      else {
        console.log("video deleted successfully");
        clearCloudFrontCache();
      }
    });

    s3.deleteObject(params2, function (err, data) {
      if (err) console.log(err, err.stack); // error
      else console.log("video thumbnail deleted successfully"); // deleted
    });
  });

// exports.videoHandlerCallback = functions.https.onRequest(async (req, res) => {
//  // contains the data sent by the client
//         const event = req.body;
//         console.log('event body: ' + event);
//         console.log('event in json Stringify: ' + JSON.stringify(event));
//         try{
//             const url = "https://api.videobox.dev/tasks/" + event.id;
//             console.log("url to hit: " + url);
//             //get the video data from api
//             const httpGetRequest = await axios.get(url);
//             console.log("httpGetRequest  reponse: " + httpGetRequest);
//             const responseBody =  httpGetRequest.data;
//             console.log(responseBody)
//             console.log("data: " + responseBody.data);
//              //////////////// below 4 lines are for proper private bucket video url ////////////////
//             const baseUrl = "https://video-origin-cdn.s3-us-west-2.amazonaws.com";
//             const videoFolderPath = "videos";
//             //Example of Private bucket video url below
//             // https://video-origin-cdn.s3-us-west-2.amazonaws.com/BsBgKh7chzXDnuHG1uAD/videos/00dlKnCS3YZbGHEL3cUD.mp4
// ​
//             const channelID =  event.metadata.channelId;  // example: "6agq3QaD9cyo20lPqUFB"; // which is dummy channel id and the correct one will be included the event object
//             const docID = event.metadata.docId;  // example: "00dlKnCS3YZbGHEL3cUD"; // which is dummy document id and the correct one will be included the event object
//             const data = Object.keys(event.files);
//             console.log(event.files)
//             var mp3Url = ""
//             var mp4Url = ""
//             if(data[0].includes(".mp3")){
//              mp3Url =   event.files[data[0]];
//             }if(data[1].includes(".mp4")){
//                 mp4Url =      event.files[data[1]];
//             }
// ​
//             //populate the video url and audio url in the database
//             db.collection('videos').doc(docID).set({
//                 audioURL: baseUrl +"/"+channelID+"/"+videoFolderPath+"/"+mp3Url,
//                 videoURL: baseUrl +"/"+channelID+"/"+videoFolderPath+"/"+ mp4Url,
//                 isVideoInProcess: false,
//             }, {merge: true});
//             //whatever your query is
//             // db.collection('videos').doc(event.videoId).update({});
//         }catch(e){
//             console.log(e);
//             res.status(401).send('error');
//         }
//     })

/// deletes path from AWS
exports.deletePathAWS = functions.https.onRequest(async (req, res) => {
  const path = req.body.path;

  var adminData = await db
    .collection("admin")
    .doc("0o0hODIuOSbrKjosaNaY")
    .get();

  var accessKey = adminData.get("accessKey");
  var secretKey = adminData.get("secretKey");
  var bucketName = adminData.get("bucketname");
  var s3 = new AWS.S3({
    accessKeyId: accessKey,
    secretAccessKey: secretKey,
    Bucket: bucketName,
    region: "us-west-2",
  });

  var params = { Bucket: bucketName, Key: path };
  try {
    s3.deleteObject(params, function (err, data) {
      if (err) {
        console.log(err, err.stack);

        res.status(503).send("error: " + err);
      } // error
      else {
        console.log("Path deleted successfully");
        res.status(200).send("success");
      } // deleted
    });
  } catch (e) {
    res.status(501).send({
      error: e,
    });
  }
});

exports.updateChannelAvatar = functions.https.onRequest(async (req, res) => {
  const path = req.body.path;
  const channelID = req.body.channelID;

  console.log(`path: ${path}`);
  console.log(`channelID: ${channelID}`);
  console.log(`req.body: ${req.body}`);

  // channel avatar key
  var avatarKey = `${channelID}/avatar/${channelID}.png`;
  console.log("avatarKey: " + avatarKey);

  var adminData = await db
    .collection("admin")
    .doc("0o0hODIuOSbrKjosaNaY")
    .get();

  var accessKey = adminData.get("accessKey");
  var secretKey = adminData.get("secretKey");
  var bucketName = adminData.get("bucketname");
  var baseUrl = adminData.get("baseurl");

  console.log("accessKey: " + accessKey);
  console.log("secretKey: " + secretKey);
  console.log("AWS_ACCESS_KEY: " + AWS_ACCESS_KEY);
  console.log("AWS_SECRET_KEY: " + AWS_SECRET_KEY);

  var s3 = new AWS.S3({
    accessKeyId: accessKey,
    secretAccessKey: secretKey,
    Bucket: bucketName,
    region: "us-west-2",
  });

  var params = { Bucket: bucketName, Key: avatarKey };

  s3.deleteObject(params, async function (err, data) {
    if (err) {
      console.log(err, err.stack);
      res.status(500).send(JSON.stringify({ message: `${err.stack}` }));
    } else {
      console.log("Avatar deleted successfully");

      // first find distributionId
      const p = {
        MaxItems: "100",
      };

      cloudfront.listDistributions(p, (err, data) => {
        if (err) {
          console.log(err, err.stack);
          res.status(500).send("Error retrieving CloudFront distributions.");
        } else {
          const distributions = data.DistributionList.Items;
          console.log("distributions:" + distributions[0]);
          const distribution = distributions.find(
            (d) => d.DomainName === "dpaskz9rj5m2w.cloudfront.net"
          );

          if (!distribution) {
            res.status(404).send("CloudFront distribution not found.");
          } else {
            const distributionId = distribution.Id;
            console.log(`distributionId: ${distributionId}`);

            //clear the catche

            const param = {
              DistributionId: distributionId,
              InvalidationBatch: {
                CallerReference: Date.now().toString(),
                Paths: {
                  Quantity: 1,
                  Items: [`/${path}`],
                },
              },
            };
            cloudfront.createInvalidation(param, function (err, data) {
              if (err) {
                console.log(err, err.stack);
                res
                  .status(500)
                  .send(JSON.stringify({ message: `${err.stack}` }));
              } else {
                console.log("invalidation data: " + data);
                res.status(200).send({
                  message: `Deleted ${path} and invalidated cache for ${distributionId}`,
                });
              }
            });
          }
        }
      });
    }
  });
});
