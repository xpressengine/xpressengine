import $ from 'jquery'
import App from 'xe/app'
import FormEntity from 'xe/form/entity'

const formElements = new WeakMap()

/**
 * @class
 */
class Form extends App {
  static appName() {
    return 'Form'
  }

  boot(XE) {
    if (this.booted()) {
      return Promise.resolve(this)
    }

    return super.boot(XE)
  }

  /**
   * @param {HTMLFormElement|jQuery} element
   * @returns {FormEntity|null}
   */
  get(element) {
    if (element instanceof $) element = element[0]
    if (!element) return null

    if (!formElements.has(element)) {
      formElements.set(element, new FormEntity(element))
    }

    return formElements.get(element)
  }
}

export default Form
