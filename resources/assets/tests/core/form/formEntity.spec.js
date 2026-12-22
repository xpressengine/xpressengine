import { expect } from 'chai'
import $ from 'jquery'
import FormEntity from 'xe/form/entity'

/* global describe, it */

describe('FormEntity', function () {
  const formEl = document.createElement('form')

  describe('instance', function () {
    const form = new FormEntity(formEl)

    it('EventEmitter 확장', function () {
      expect(form).to.have.property('$$on').that.is.a('function')
    })

    it('requires a native form, not a field or a jQuery wrapper', function () {
      const element = document.createElement('form')
      const input = element.appendChild(document.createElement('input'))
      expect(form.element).to.equal(formEl)
      expect(() => new FormEntity(input)).to.throw(TypeError)
      expect(() => new FormEntity($(element))).to.throw(TypeError)
    })
  })

  describe('asynchronous submission', function () {
    it('waits for listeners and suppresses duplicate submissions while validation is pending', function (done) {
      const element = document.createElement('form')
      const instance = new FormEntity(element)
      let finish
      let submissions = 0
      let validations = 0
      element.submit = function () {
        submissions++
      }
      instance.$$on('submit', function () {
        validations++
        return new Promise(resolve => {
          finish = resolve
        })
      })
      const event = new Event('submit', { cancelable: true })
      element.dispatchEvent(event)
      element.dispatchEvent(new Event('submit', { cancelable: true }))
      expect(event.defaultPrevented).to.be.true
      expect(submissions).to.equal(0)
      Promise.resolve()
        .then(() => {
          expect(validations).to.equal(1)
          finish()
          setTimeout(() => {
            try {
              expect(submissions).to.equal(1)
              done()
            } catch (error) {
              done(error)
            }
          }, 0)
        })
        .catch(done)
    })

    it('resets cancellation for the next submission after asynchronous validation fails', function (done) {
      const element = document.createElement('form')
      const instance = new FormEntity(element)
      let attempts = 0
      let submissions = 0
      element.submit = function () {
        submissions++
      }
      instance.$$on('submit', function (eventName, { preventSubmit }) {
        return Promise.resolve().then(() => {
          if (attempts++ === 0) preventSubmit()
        })
      })
      element.dispatchEvent(new Event('submit', { cancelable: true }))
      setTimeout(() => {
        try {
          expect(submissions).to.equal(0)
          element.dispatchEvent(new Event('submit', { cancelable: true }))
          setTimeout(() => {
            try {
              expect(submissions).to.equal(1)
              done()
            } catch (error) {
              done(error)
            }
          }, 0)
        } catch (error) {
          done(error)
        }
      }, 0)
    })
  })

  it('passes the native submit event to listeners', function () {
    const element = document.createElement('form')
    const instance = new FormEntity(element)
    const event = new Event('submit', { cancelable: true })
    let received
    instance.$$on('submit', (name, payload) => {
      received = payload
      payload.preventSubmit()
    })
    element.dispatchEvent(event)
    return Promise.resolve().then(() => {
      expect(received.event).to.equal(event)
      expect(received.element).to.equal(element)
      expect(instance.submitPrevented()).to.be.true
    })
  })
})
