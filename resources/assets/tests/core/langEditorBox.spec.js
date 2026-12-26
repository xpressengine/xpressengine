import { expect } from 'chai'
import XE from 'xe'
import $ from 'jquery'
import 'xe/lang/LangEditorBox'

/* global describe, it */

describe('LangEditorBox direct inputs', function () {
  for (const multiline of [false, true]) {
    it(`restores each ${multiline ? 'textarea' : 'input'} on repeated resets`, async function () {
      await XE.app('Lang')
      const previous = { ...XE.config.state.lang }
      const form = $('<form><label>제목</label><div></div></form>').appendTo(document.body)
      const target = form.find('div')[0]
      const values = [multiline ? '첫째\n둘째' : '공지 & <안내>', 'Notice "A"', '']
      const fields = ['ko', 'en', 'ja']
      const inputs = {}
      fields.forEach((name, index) => {
        inputs[name] = { name, value: values[index], label: name, primary: index === 0 }
      })
      $(target).data('direct-inputs', inputs)
      try {
        await XE.config.dispatch('lang/setLocales', { locales: fields.slice(), default: 'ko' })
        await new Promise(resolve => {
          const observer = new MutationObserver(() => {
            observer.disconnect()
            resolve()
          })
          observer.observe(target, { childList: true })
          window.langEditorBoxRender({ target, multiline }, 'obj')
        })
        const controls = Array.from(form[0].elements)
        expect(controls.map(control => control.value)).to.deep.equal(values)
        for (let i = 0; i < 2; i++) {
          controls.forEach(control => { control.value = '수정' })
          form[0].reset()
          expect(controls.map(control => control.value)).to.deep.equal(values)
        }
      } finally {
        form.remove()
        await XE.config.dispatch('lang/setLocales', previous)
      }
    })
  }
})
