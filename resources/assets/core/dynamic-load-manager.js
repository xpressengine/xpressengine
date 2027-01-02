import App from 'xe/app'
import * as $$ from 'xe/utils'

const bundledScripts = new Set()
const pending = new Map()

function loadAsset(asset, script) {
  const { url, integrity, crossorigin } = typeof asset === 'string' ? { url: asset } : asset
  // asset() canonicalizes the path but drops version and signature parameters.
  const suffix = url.search(/[?#]/)
  const src = $$.asset(url) + (suffix < 0 ? '' : url.slice(suffix))
  const key = JSON.stringify([script, src, integrity, crossorigin])
  if (pending.has(key)) return pending.get(key)

  if (script && bundledScripts.has(src) && integrity == null && crossorigin == null) {
    return Promise.resolve(src)
  }

  const target = script ? 'src' : 'href'
  const selector = script ? 'script[src]' : 'link[rel="stylesheet"][href]'
  const absolute = new URL(src, document.baseURI).href
  for (const existing of document.querySelectorAll(selector)) {
    if (existing[target] === absolute &&
        (integrity == null || existing.getAttribute('integrity') === integrity) &&
        (crossorigin == null || existing.getAttribute('crossorigin') === crossorigin)) {
      return Promise.resolve(src)
    }
  }

  const request = new Promise((resolve, reject) => {
    const el = document.createElement(script ? 'script' : 'link')
    if (script) el.async = true
    else el.rel = 'stylesheet'
    if (integrity != null) el.setAttribute('integrity', integrity)
    if (crossorigin != null) el.setAttribute('crossorigin', crossorigin)
    el.onload = () => {
      pending.delete(key)
      resolve(src)
    }
    el.onerror = event => {
      pending.delete(key)
      el.remove()
      reject(event)
    }
    el[target] = src
    document.head.appendChild(el)
  })
  pending.set(key, request)
  return request
}

export default class DynamicLoadManager extends App {
  constructor() {
    super()

    $$.eventify(this)
  }

  boot(XE) {
    return new Promise(resolve => {
      if (this.booted()) {
        resolve(this)
      } else {
        const boot = super.boot(XE)
        bundledScripts.add(this.$$config.getters['router/origin'] + '/assets/vendor.js')
        bundledScripts.add(this.$$config.getters['router/origin'] + '/assets/common.js')
        bundledScripts.add(
          this.$$config.getters['router/origin'] + '/assets/core/common/js/xe.bundle.js'
        )
        resolve(boot)
      }
    })
  }

  static appName() {
    return 'DynamicLoadManager'
  }

  /**
  * 여러개의 js 파일을 동적으로 로드합니다.
  * @memberof DynamicLoadManager
  * @param {array} arrjs
  * @param {object}} callbackObj
  * <pre>
  *     - load
  *     - error
  *     - complete
  * </pre>
  */
  async jsLoadMultiple(arrjs, callbackObj = {}) {
    let failed = false
    for (const script of arrjs) {
      try {
        await loadAsset(script, true)
      } catch (event) {
        failed = true
        if (callbackObj.error) callbackObj.error(event)
        continue
      }
      if (callbackObj.load) callbackObj.load()
    }
    if (!failed && callbackObj.complete) callbackObj.complete()
  }

  /**
  * js 파일을 동적으로 로드합니다.
  * @memberof DynamicLoadManager
  * @param {string|object} url
  * @param {function} load
  * @param {function} error
  */
  jsLoad(url, load, error) {
    const request = loadAsset(url, true)
    if (load || error) request.then(load, error)
    return request
  }

  /**
  * css 파일을 동적으로 로드합니다.
  * @memberof DynamicLoadManager
  * @param {string|object} url
  * @param {function} load
  * @param {function} error
  */
  cssLoad(url, load, error) {
    const request = loadAsset(url, false)
    if (load || error) request.then(load, error)
    return request
  }
}
