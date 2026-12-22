import { expect } from 'chai'
import Request, { parseResponseData, extractErrorMessage } from 'xe/request'
import RequestError from 'xe/request/errors/request.error'
import ResponseEntity from 'xe/request/response_entity'
import Router from 'xe/router'
import moxios from 'moxios'
import sinon from 'sinon'
import XE from 'xe'

/* global describe, it, beforeEach, afterEach */

describe('Request', function () {
  let onFulfilled
  let onRejected
  const requestInstance = new Request()
  const routerInstance = new Router()

  const baseURL = 'http://localhost'

  XE.$$once('setup', ({ options }) => {
    routerInstance.boot(XE, options)
    requestInstance.boot(XE, options)
  })
  XE.setup({ baseURL })

  beforeEach(function () {
    onFulfilled = sinon.spy()
    onRejected = sinon.spy()
    moxios.install(requestInstance.axiosInstance)
  })

  afterEach(function () {
    moxios.uninstall(requestInstance.axiosInstance)
  })

  describe('response', function () {
    describe('정상 응답', function () {
      it('onFulfilled 호출하고 ResponseEntity instance를 반환해야 함', function (done) {
        moxios.stubRequest(/.+/, { status: 200, response: {} })
        requestInstance.put('res').then(onFulfilled, onRejected)
        moxios.wait(function () {
          expect(onFulfilled.called).to.be.true
          let response = onFulfilled.getCall(0).args[0]
          expect(response).to.be.an.instanceOf(ResponseEntity)
          done()
        })
      })

      it('data 및 statusText 등을 반환해야 함', function (done) {
        moxios.stubRequest(/.+/, {
          status: 200,
          statusText: 'OK',
          method: 'post',
          response: { val: 'TRUE' }
        })
        requestInstance.post('res').then(onFulfilled, onRejected)
        moxios.wait(function () {
          let response = onFulfilled.getCall(0).args[0]
          expect(response.status).to.be.equal(200)
          expect(response.statusText).to.be.equal('OK')
          expect(response.method).to.be.equal('post')
          expect(response.data.val).to.be.equal('TRUE')
          done()
        })
      })

      it('exposed가 있으면 데이터를 반환해야 함', function (done) {
        moxios.stubRequest(/.+/, {
          status: 200,
          response: { '_XE_': { assets: { js: [], css: [] } } }
        })
        requestInstance.get('res').then(onFulfilled, onRejected)
        moxios.wait(function () {
          let response = onFulfilled.getCall(0).args[0]
          expect(response.exposed).to.be.an('object')
          expect(response.exposed.assets.js).to.be.an('array')
          expect(response.exposed.assets.css).to.be.an('array')
          done()
        })
      })
    })

    describe('error', function () {
      it('onRejected 호출', function (done) {
        moxios.stubRequest(/.+/, { status: 404, response: { msg: '@@@@' } })
        requestInstance.head('/error').then(onFulfilled, onRejected)
        moxios.wait(function () {
          expect(onFulfilled.called).to.be.false
          expect(onRejected.called).to.be.true
          done()
        })
      })

      it('Error instance를 반환 함', function (done) {
        moxios.stubRequest(/.+/, { status: 404, response: { msg: '@@@@' } })
        requestInstance.delete('/error').then(onFulfilled, onRejected)
        moxios.wait(function () {
          let response = onRejected.getCall(0).args[0]
          expect(response).to.be.instanceOf(Error)
          done()
        })
      })
    })
  })

  describe('error response messages', function () {
    it('keeps network failures as rejected RequestError instances without a response', function () {
      const rejected = requestInstance.axiosInstance.interceptors.response.handlers[0].rejected
      return rejected({ message: 'Network Error', config: {} }).then(
        () => {
          throw new Error('Expected rejection')
        },
        error => {
          expect(error).to.be.instanceOf(RequestError)
          expect(error.message).to.equal('Network Error')
          expect(error.request).to.equal(null)
        }
      )
    })

    it('handles parsed JSON and non-JSON error pages without throwing', function () {
      expect(parseResponseData({ responseJSON: { message: 'Failed' } })).to.deep.equal({
        message: 'Failed'
      })
      expect(parseResponseData({ data: '{"message":"Failed"}' })).to.deep.equal({
        message: 'Failed'
      })
      expect(parseResponseData({ responseText: '<html>trace</html>' })).to.equal(null)
      expect(extractErrorMessage(null, 0, '', 'Network Error')).to.equal('Network Error')
    })

    it('escapes server validation messages and fallback messages before toast HTML insertion', function () {
      expect(
        extractErrorMessage({ errors: { file: ['<img src=x onerror=alert(1)>', 'A&B'] } }, 422)
      ).to.equal('<ul><li>&lt;img src=x onerror=alert(1)&gt;</li><li>A&amp;B</li></ul>')
      expect(extractErrorMessage({ message: '<script>bad</script>' }, 500)).to.equal(
        '&lt;script&gt;bad&lt;/script&gt;'
      )
      expect(extractErrorMessage(null, 500, '', '<b>failed</b>')).to.equal(
        '&lt;b&gt;failed&lt;/b&gt;'
      )
    })
  })

  describe('Router 연동', function () {
    it('route URI로 URL을 얻어 요청하고 응답을 받아야 함', function (done) {
      routerInstance.boot(XE)
      routerInstance.setup('http://localhost')

      routerInstance.addRoutes({
        'module/board@board.slug': {
          'uri': '{url}/{slug}',
          'methods': [],
          'params': { 'url': 'freeboard' }
        }
      })

      moxios.stubRequest('http://localhost/freeboard/slug-string', {
        status: 200,
        response: { '_XE_': { js: [] } }
      })

      requestInstance.get(['module/board@board.slug', { slug: 'slug-string' }]).then(onFulfilled)

      moxios.wait(function () {
        const response = onFulfilled.getCall(0).args[0]
        expect(onFulfilled.called).to.be.true
        done()
      })
    })
  })
})
