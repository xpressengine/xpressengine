import { expect } from 'chai'
import $ from 'jquery'
import Form from 'xe/form'
import FormEntity from 'xe/form/entity'

/* global describe, it */

describe('Form', function () {
  const appForm = new Form()

  describe('appName', function () {
    it('appName', function () {
      expect(Form.appName()).to.be.equal('Form')
    })
  })

  describe('instance', function () {
    it('EventEmitter 확장', function () {
      expect(appForm).to.have.property('$$on').that.is.a('function')
    })
  })

  describe('get', function () {
    it('Form Element를 FormEntity instance를 반환', function () {
      const element = document.createElement('form')
      expect(appForm.get(element)).to.be.instanceof(FormEntity)
    })

    it('shares one entity for a form and its jQuery wrapper', function () {
      const element = document.createElement('form')
      expect(appForm.get($(element))).to.equal(appForm.get(element))
      expect(appForm.get($())).to.equal(null)
    })

    it('does not silently register a parent form when given a field', function () {
      const element = document.createElement('form')
      const input = element.appendChild(document.createElement('input'))
      expect(() => appForm.get(input)).to.throw(TypeError)
    })
  })
})
