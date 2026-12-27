import * as $$ from 'xe/utils'

const bundlePath = '/assets/core/media_library/media-library.bundle.js'
const passthroughMethods = ['show', 'open', 'createUploader', 'setupDropzone']
const proxyFields = ['$$xe', '$$config', 'app', 'registeredApp', 'loading']

class MediaLibraryProxy {
  constructor() {
    $$.eventify(this)
    this.$$xe = null
    this.$$config = null
    this.app = null
    this.registeredApp = null
    this.loading = null

    passthroughMethods.forEach(method => {
      this[method] = (...args) => this.load().then(app => app[method](...args))
    })
  }

  boot(XE, config) {
    if (!this.$$xe) {
      this.$$xe = XE
      this.$$config = config
    }
    return Promise.resolve(this)
  }

  load() {
    if (this.app) return Promise.resolve(this.app)
    if (this.loading) return this.loading
    if (!this.$$xe) {
      return Promise.reject(new Error('MediaLibrary cannot be loaded before XE is booted.'))
    }

    this.loading = Promise.resolve()
      .then(() => this.registeredApp || this.loadBundle())
      .then(app => {
        this.sync(app)
        return Promise.resolve(app.boot(this.$$xe, this.$$config)).then(() => app)
      })
      .then(app => {
        this.app = app
        this.$$xe.MediaLibrary = app
        this.loading = null
        return app
      })
      .catch(error => {
        // A registered bundle can retry boot without evaluating its modules again.
        this.loading = null
        throw error
      })
    return this.loading
  }

  loadBundle() {
    // DynamicLoadManager caches script URLs before load, including failed requests.
    return new Promise((resolve, reject) => {
      const script = document.createElement('script')
      const options = this.$$xe.options || this.$$config || {}
      script.src = options.mediaLibraryBundleUrl || $$.asset(bundlePath)
      script.async = true
      script.onload = () => {
        if (this.registeredApp) {
          resolve(this.registeredApp)
        } else {
          script.remove()
          reject(new Error('MediaLibrary bundle loaded without registering the app.'))
        }
      }
      script.onerror = () => {
        script.remove()
        reject(new Error(`Failed to load MediaLibrary bundle: ${script.src}`))
      }
      document.head.appendChild(script)
    })
  }

  sync(app = this.app) {
    if (!app) return
    // EventEmitter binds its methods to one emitter. Keep listeners added before loading.
    Object.keys(this).forEach(key => {
      if (proxyFields.includes(key)) return
      if (key.startsWith('$$') || typeof this[key] !== 'function') app[key] = this[key]
    })
  }

  resolve(app) {
    this.registeredApp = app
  }
}

export default MediaLibraryProxy
