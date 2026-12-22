import { expect } from 'chai'
import $ from 'jquery'
import '../../core/dynamic_fields/address/address'

/* global describe, it, beforeEach, afterEach */

describe('Scoped postcode fields', function () {
  let fixture
  let calls
  let originals
  let Postcode
  const flush = () => new Promise(resolve => setTimeout(resolve, 0))

  beforeEach(function () {
    originals = {
      kakao: window.kakao,
      daum: window.daum,
      append: document.head.appendChild,
      toast: window.XE.toast
    }
    calls = []
    Postcode = function (options) {
      this.embed = panel => {
        calls.push({ options, panel })
      }
    }
    window.kakao = undefined
    window.daum = { Postcode }
    fixture = document.createElement('div')
    fixture.innerHTML = ['first', 'second']
      .map(
        id => `
      <div class="xe-dynamicField xe-df-address" data-field-id="address">
        <input readonly data-postcode-value value="old-${id}">
        <input readonly data-postcode-address>
        <input data-postcode-detail>
        <button type="button" data-xe-postcode="open" data-field-id="address" aria-controls="${id}-panel">open</button>
        <div id="${id}-panel" data-postcode-panel style="display:none">
          <button type="button" data-xe-postcode="close" data-field-id="address">close</button>
        </div>
      </div>`
      )
      .join('')
    document.body.appendChild(fixture)
  })

  afterEach(function () {
    fixture.remove()
    window.kakao = originals.kakao
    window.daum = originals.daum
    window.XE.toast = originals.toast
    document.head.appendChild = originals.append
  })

  it('opens readonly fields and writes the selected address only into their own form', function () {
    const fields = fixture.querySelectorAll('.xe-dynamicField')
    fields[1].querySelector('[data-postcode-value]').click()
    return flush().then(() => {
      expect(calls).to.have.lengthOf(1)
      expect(calls[0].panel).to.equal(fields[1].querySelector('[data-postcode-panel]'))
      calls[0].options.oncomplete({
        address: 'Main road',
        addressType: 'R',
        bname: 'Town',
        buildingName: 'Building',
        zonecode: '01234'
      })
      expect(fields[1].querySelector('[data-postcode-value]').value).to.equal('01234')
      expect(fields[1].querySelector('[data-postcode-address]').value).to.equal(
        'Main road (Town, Building)'
      )
      expect(fields[0].querySelector('[data-postcode-value]').value).to.equal('old-first')
      expect(fields[0].querySelector('[data-postcode-address]').value).to.equal('')
      expect(document.activeElement).to.equal(fields[1].querySelector('[data-postcode-detail]'))
      expect(fields[1].querySelector('[data-postcode-panel]').style.display).to.equal('none')
    })
  })

  it('supports the Kakao constructor and closes the selected panel', function () {
    window.kakao = { Postcode }
    window.daum = undefined
    fixture.querySelector('[data-xe-postcode="open"]').click()
    return flush().then(() => {
      expect(calls).to.have.lengthOf(1)
      expect(calls[0].panel.style.display).not.to.equal('none')
      fixture.querySelector('[data-xe-postcode="close"]').click()
      expect(calls[0].panel.style.display).to.equal('none')
    })
  })

  it('does not launch the finder from disabled readonly fields', function () {
    const input = fixture.querySelector('[data-postcode-value]')
    input.disabled = true
    input.click()
    return flush().then(() => {
      expect(calls).to.deep.equal([])
    })
  })

  it('reports loader failure and shares one retry request across concurrent forms', function () {
    window.daum = undefined
    const scripts = []
    const errors = []
    window.XE.toast = (type, message) => errors.push({ type, message })
    document.head.appendChild = function (script) {
      scripts.push(script)
      return script
    }
    fixture.querySelector('[data-xe-postcode="open"]').click()
    expect(scripts).to.have.lengthOf(1)
    scripts[0].onerror()
    return flush()
      .then(() => {
        expect(errors).to.deep.equal([
          { type: 'danger', message: '우편번호 서비스를 불러오지 못했습니다.' }
        ])
        expect(calls).to.deep.equal([])
        fixture.querySelectorAll('[data-xe-postcode="open"]').forEach(button => button.click())
        expect(scripts).to.have.lengthOf(2)
        window.daum = { Postcode }
        scripts[1].onload()
        return flush()
      })
      .then(() => {
        expect(calls).to.have.lengthOf(2)
        expect(calls[0].panel).to.equal(fixture.querySelectorAll('[data-postcode-panel]')[0])
        expect(calls[1].panel).to.equal(fixture.querySelectorAll('[data-postcode-panel]')[1])
      })
  })
})
