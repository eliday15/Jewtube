enum AdType { whatsapp, instagram, jewtube, browser }

String adTypeToString(AdType adType) {
  switch (adType) {
    case AdType.whatsapp:
      return 'whatsapp';
    case AdType.instagram:
      return 'instagram';
    case AdType.jewtube:
      return 'jewtube';
    default:
      return 'browser';
  }
}

AdType adTypeFromString(String adType) {
  switch (adType.toLowerCase()) {
    case 'whatsapp':
      return AdType.whatsapp;
    case 'instagram':
      return AdType.instagram;
    case 'jewtube':
      return AdType.jewtube;
    default:
      return AdType.browser;
  }
}
