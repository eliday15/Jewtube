enum UploadFileType { video, thumbnail, avatar }

fileTypeToString(UploadFileType fileType) {
  switch (fileType) {
    case UploadFileType.video:
      return 'videos';
    case UploadFileType.thumbnail:
      return 'thumbnails';
    case UploadFileType.avatar:
      return 'avatar';
  }
}
