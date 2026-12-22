import { expect } from 'chai'
import $ from 'jquery'
import Toast from 'xe/griper/plugin.toast'
import { extractErrorMessage } from 'xe/request'

/* global describe, it */

describe('griper', function () {
  it('danger와 warning 오류를 접근 가능한 알림과 안전한 텍스트로 표시', function () {
    const toast = new Toast()
    const box = $('<div>')
    toast.container = () => box
    const message = '<img src=x onerror="unsafe()">'
    const escaped = extractErrorMessage({ message }, 500)

    toast.create('danger', escaped, 'center')
    toast.create('warning', escaped, 'center')

    expect(box.find('.xe-alert[role="alert"]').length).to.equal(2)
    expect(box.find('img').length).to.equal(0)
    expect(box.text()).to.contain(message)
  })
})
