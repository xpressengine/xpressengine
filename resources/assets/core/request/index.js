import App from 'xe/app'
import Axios from 'axios'
// import Qs from 'qs'
import { stringify } from 'qs'
import { eventify } from 'xe/utils'
import $ from 'jquery'

import Config from './config'
import RequestEntity from './request_entity'
import ResponseEntity from './response_entity'
import RequestError from './errors/request.error'

import { STORE_TOKEN } from './store'

export const parseResponseData = response => {
  if (!response) return null
  if (response.responseJSON !== undefined) return response.responseJSON

  const responseData = response.data
  if (responseData !== undefined && typeof responseData !== 'string') return responseData

  const responseText = response.responseText !== undefined ? response.responseText : responseData
  if (typeof responseText !== 'string' || responseText.trim() === '') return null

  try {
    return JSON.parse(responseText)
  } catch (e) {
    return null
  }
}

const escapeHtml = value =>
  String(value)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;')

export const extractErrorMessage = (data, status, statusText, fallbackMessage) => {
  if (status === 422 && data && data.errors && typeof data.errors === 'object') {
    const messages = []
    Object.keys(data.errors).forEach(key => {
      const values = Array.isArray(data.errors[key]) ? data.errors[key] : [data.errors[key]]
      values.forEach(value => messages.push(`<li>${escapeHtml(value)}</li>`))
    })
    if (messages.length) return `<ul>${messages.join('')}</ul>`
  }

  if (data && typeof data.message === 'string' && data.message.trim())
    return escapeHtml(data.message)
  if (typeof data === 'string' && data.trim()) return escapeHtml(data)
  if (typeof statusText === 'string' && statusText.trim()) return escapeHtml(statusText)
  if (typeof fallbackMessage === 'string' && fallbackMessage.trim())
    return escapeHtml(fallbackMessage)
  return status ? `Request failed (${status})` : 'Request failed'
}

/**
 * @class
 * @extends App
 */
class Request extends App {
  constructor() {
    super()
    eventify(this)

    this.config = new Config()
    this.options = {
      headers: {
        'X-CSRF-TOKEN': this.$$config.getters['request/xsrfToken']
      }
    }
  }

  static appName() {
    return 'Request'
  }

  boot(XE, config111) {
    if (this.booted()) {
      return Promise.resolve(this)
    }

    return new Promise(resolve => {
      const boot = super.boot(XE)
      this.options.headers['X-CSRF-TOKEN'] = this.$$config.getters['request/xsrfToken']

      this.$$config.subscribe((mutation, state) => {
        if (mutation.type === `request/${STORE_TOKEN}`) {
          this.options.headers['X-CSRF-TOKEN'] = this.$$config.getters['request/xsrfToken']
        }
      })

      this.axiosInstance = Axios.create({
        baseURL: this.$$config.getters['router/origin']
      })

      this.axiosInstance.interceptors.response.use(
        response => {
          const responseEntity = new ResponseEntity(response)
          this.$$emit('success', responseEntity)

          if (responseEntity.exposed) {
            this.$$emit('exposed', responseEntity.exposed)
            responseEntity.removeExposed()
          }

          return responseEntity
        },
        error => {
          const response = error && error.response
          const request = (response && response.request) || (error && error.request) || null
          const requestError = new RequestError(
            error && error.message,
            request,
            parseResponseData(response),
            response && response.headers,
            response
          )
          requestError._axiosConfig = (error && error.config) || {}
          this.$$emit('error', requestError)
          return Promise.reject(requestError)
        }
      )

      this.config.set(config111)

      if (config111 && config111.userToken) {
        this.$$config.dispatch('request/setXsrfToken', config111.userToken)
      }
      this.setup(config111)
      resolve(boot)
    })
  }

  /**
  * ajax 옵션을 세팅한다.
  * @param {object} options jQuery ajax options
  */
  setup(options) {}

  /**
   *
   * @param {string} url
   * @param {*} options
   * @param {*} axiosConfig
   * @return {Axios}
   */
  async request(url, options, axiosConfig = {}) {
    this.$$emit(
      'start',
      new RequestEntity({
        method: options.method === 'delete' ? 'post' : options.method,
        container: options.container ? options.container : $('body')
      })
    )

    axiosConfig = Object.assign({}, axiosConfig)
    axiosConfig.url = await this.resolveRoute(url)
    axiosConfig.method = options.method || 'get'
    axiosConfig.data = options.data
    axiosConfig.params = options.params
    if (options.useXeToast === false) axiosConfig.useXeToast = false
    axiosConfig.headers = Object.assign(
      {},
      this.axiosInstance.defaults.headers[axiosConfig.method],
      options.headers
    )
    // The XSRF cookie can belong to a different XE installation on the same host.
    if (
      /^(post|put|patch|delete)$/i.test(axiosConfig.method) &&
      new URL(
        axiosConfig.url,
        new URL(
          axiosConfig.baseURL || this.axiosInstance.defaults.baseURL || '/',
          window.location.href
        )
      ).origin === window.location.origin &&
      !Object.keys(axiosConfig.headers).some(key => key.toLowerCase() === 'x-csrf-token') &&
      this.options.headers['X-CSRF-TOKEN']
    ) {
      axiosConfig.headers['X-CSRF-TOKEN'] = this.options.headers['X-CSRF-TOKEN']
    }
    axiosConfig.container = options.container ? options.container : $('body')

    return this.axiosInstance.request(axiosConfig)
  }

  /**
  *
  * @param {string} url
  * @param {object} params
  * @param {object} config
  * @return {Promise}
  */
  get(url, params = null, config = {}) {
    config.method = 'get'
    return this.request(url, Object.assign({}, { params }, config))
  }

  /**
  * ajax를 method post 방식으로 호출한다.
  * @param {string} url
  * @param {object} data
  * @param {function} success
  * @param {string} dataType
  * @return {Promise}
  */
  post(url, data, config = {}) {
    config.method = 'post'
    return this.request(url, Object.assign({}, { data: this.prepareData(data) }, config))
  }

  /**
  *
  * @param {string} url
  * @param {object} data
  * @param {object} config
  * @return {Promise}
  */
  delete(url, params = null, config = {}) {
    config.method = 'delete'
    return this.request(url, Object.assign({}, { params }, config))
  }

  /**
  *
  * @param {string} url
  * @param {object} data
  * @param {object} config
  * @return {Promise}
  */
  put(url, data, config = {}) {
    config.method = 'put'
    return this.request(url, Object.assign({}, { data: this.prepareData(data) }, config))
  }

  /**
  *
  * @param {string} url
  * @param {object} data
  * @param {object} headers
  * @param {object} config
  * @return {Promise}
  */
  head(url, params = null, headers = null, config = {}) {
    config.method = 'head'
    return this.request(url, Object.assign({}, { params, headers }, config))
  }

  prepareData(data) {
    if (typeof data === 'string') {
      return data
    } else {
      return stringify(data)
    }
  }

  async resolveRoute(uri) {
    let routeName
    let routeParameters = {}
    let url

    if (Array.isArray(uri)) {
      routeName = uri[0]
      routeParameters = uri[1] || {}
    } else {
      routeName = uri
    }

    const appRouter = await this.$$xe.app('Router')

    if (appRouter.has(routeName)) {
      url = appRouter.get(routeName).url(routeParameters)
    } else {
      url = uri
    }

    return url
  }
}

export default Request
export const requestInstance = new Request()
