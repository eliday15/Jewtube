enum FileExtension { png, mp4, avif }

String fileExtensionToString(FileExtension extension) {
  switch (extension) {
    case FileExtension.png:
      return '.png';
    case FileExtension.mp4:
      return '.mp4';
    case FileExtension.avif:
      return '.avif';
  }
}
