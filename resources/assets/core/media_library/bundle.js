import MediaLibrary from 'xe/media_library'

const XE = window.XE
if (XE && XE.MediaLibrary && typeof XE.MediaLibrary.resolve === 'function') {
  XE.MediaLibrary.resolve(new MediaLibrary())
} else if (XE && !XE.MediaLibrary) {
  XE.MediaLibrary = XE.registerApp('MediaLibrary', new MediaLibrary())
}
