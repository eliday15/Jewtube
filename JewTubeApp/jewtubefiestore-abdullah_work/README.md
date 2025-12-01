# JewTube | Video sharing and social media Platform

JewTube Is A Video-Sharing App For Jewish Creators And Viewers, Featuring A Vast Library Of Diverse Content On Jewish Culture, History, Education, And Entertainment. With Intuitive Navigation And Robust Privacy Policies, JewTube Provides A Safe And Inclusive Space For All Things Jewish. Explore, Connect, And Share With JewTube.

# Features

### Authentication
* Social Logins:  Google and Apple
* Email and Password Authentication
* Auto Login: We keep user LoggedIn until user Signout themeself.
### Search
* Search with Algolia
* Auto suggestion like YouTube
### MiniPlayer
* If user want to scroll more videos while watching one, user can pull down the video and it will smoothly coverted into mini player.
* **Nested Navigation:** For acheiving miniplayer functionality Facebook, YouTube are using Nested Navigation.
### PIP Feature
* With help of this feature, users can watch video while app is in background.
### Download
* Download any videos locally
* Show progress while downloading
### Admin Portal
* Admin can review channels, videos, reports.
* Ask for more information for review process
* Delete channel, video
### Channels
* Create channels, Upload Videos, Subscribe Channels
### Push Notification
* Subscribers receive notification when new video get uploaded to channel.
* **Dynamic Links:** When user click on video, it lead them into that video in the app.

# Backend
## Firebase
* Firestore for data storage
* Cloud Functions for notification, algolia, etc
* Push Notification
* Crashlytics

## AWS
* Video, Thumbnail storage in cloudfront bucket
* AWS CDN (Low-Latency Content Delivery Network) for fast data loading, it catch data at server near you which help load content quickly.


