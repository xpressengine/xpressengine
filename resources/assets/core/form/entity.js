import * as $$ from 'xe/utils'
import bindAjaxForm from './ajax'

/**
* @class
*/
class formEntity {
  /**
   * @param {HTMLFormElement} element
   */
  constructor(element) {
    if (!(element instanceof HTMLFormElement)) {
      throw new TypeError('element must be an HTMLFormElement')
    }

    $$.eventify(this)
    this.preventedSubmit = false
    this.initialized = false
    this.element = element

    this.init()
  }

  /**
   * @private
   */
  init() {
    if (this.initialized) return

    this.initialized = true
    this.submitting = false
    this.element.addEventListener('submit', event => {
      if (!this.$$hasListener('submit')) return
      event.preventDefault()
      if (this.submitting) return

      this.submitting = true
      this.preventedSubmit = false
      this.$$emit('submit', {
        element: this.element,
        event,
        preventSubmit: this.preventSubmit.bind(this)
      })
        .then(() => {
          if (!this.submitPrevented()) this.submit()
        })
        .finally(() => {
          this.submitting = false
        })
    })

    // ajax 폼 전송
    bindAjaxForm(this)
  }

  submit() {
    this.element.submit()
  }

  preventSubmit() {
    this.preventedSubmit = true
  }

  submitPrevented() {
    return this.preventedSubmit
  }
}

export default formEntity
