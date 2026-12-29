import XeError from 'xe/error'
/**
 * @module XeError/RequestError
 * @extends XeError
 */
class RequestError extends XeError {
  constructor(
    message,
    request = null,
    responseData = null,
    responseHeaders = null,
    response = null
  ) {
    super(typeof message === 'string' ? message : '')

    this.name = this.constructor.name

    this.request = request
    this.status =
      response && response.status !== undefined ? response.status : request && request.status
    this.statusText =
      response && response.statusText !== undefined
        ? response.statusText
        : request && request.statusText

    this.data = responseData
    this.headers = responseHeaders
  }
}

export default RequestError
