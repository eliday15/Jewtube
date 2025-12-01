/* eslint-disable indent */

const functions = require("firebase-functions");
const admin = require("firebase-admin");

admin.initializeApp();

exports.sendNotificationOnFirestoreChange = functions.firestore
    .document("channels/{channelId}")
    .onCreate((snap, context) => {
        const document = snap.data();

        if (!document) {
            console.log("No document found");
            return null;
        }

        const payload = {
            notification: {
                title: document.title,
                body: document.body,
                sound: "default",
            },
        };

        return admin.messaging().sendToTopic("notifications", payload)
            .then((response) => {
                console.log("Successfully sent message:", response);
            })
            .catch((error) => {
                console.log("Error sending message:", error);
            });
    });
