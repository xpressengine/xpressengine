import { expect } from 'chai'
import 'xe'
import '../../core/uiobject/widget/generator'

/* global describe, it, beforeEach, afterEach */
describe('Widget editor skin changes', function () {
  const $ = window.jQuery
  let editor, page, requests
  const skins = `<select class="__xe_select_widgetskin">
    <option value="select-skin">Choose</option>
    <option value="a" data-url="/form/a" selected>A</option>
    <option value="b" data-url="/form/b">B</option>
  </select>`
  const selectSkin = id => editor.find('.__xe_select_widgetskin').val(id).trigger('change')

  beforeEach(function () {
    requests = []
    page = window.XE.page
    window.XE.page = (url, target, options) => {
      requests.push({ data: options.data, render: html => $(target).html(html) })
    }
    editor = $(`<div><div class="widget-inputs">
      <select class="__xe_select_widget"><option>html</option><option>board</option></select>
      <div class="widget-skins" data-widget="html" data-url="/skins">${skins}</div>
      <div class="widget-form"><form id="widgetForm">
        <input name="@title" value="Saved title">
        <textarea name="content">Saved text</textarea>
        <div class="widget-skin-settings"><input type="hidden" name="@skin-id" value="a"></div>
      </form></div>
    </div></div>`).appendTo(document.body)
    editor.find('.widget-skins').attr('data-code', JSON.stringify('Saved text'))
    editor.widgetGenerator()
  })

  afterEach(function () {
    editor.remove()
    window.XE.page = page
  })

  it('keeps edited and cleared fields through placeholder and same-skin selection', function () {
    editor.find('textarea').val('수정 중 &amp; <strong>본문</strong>')
    editor.find('[name="@title"]').val('')
    selectSkin('select-skin')
    selectSkin('a')
    expect(requests).to.be.empty
    expect(editor.widgetGenerator('data')).to.deep.equal({
      '@title': '', content: '수정 중 &amp; <strong>본문</strong>', '@skin-id': 'a'
    })
  })

  it('keeps typing during a skin request and ignores late responses', function () {
    editor.find('textarea').val('')
    selectSkin('b')
    selectSkin('a')
    editor.find('[name="@title"]').val('New title')
    requests[1].render('<input name="@skin-id" value="a">')
    requests[0].render('<input name="@skin-id" value="b">')
    expect(editor.widgetGenerator('data')).to.deep.equal({ '@title': 'New title', content: '', '@skin-id': 'a' })
  })

  it('does not carry a draft or saved HTML to a different widget', function () {
    editor.find('textarea').val('Draft')
    selectSkin('b')
    editor.find('.__xe_select_widget').val('board').trigger('change')
    requests[1].render(skins)
    selectSkin('a')
    expect(requests[2].data).not.to.have.property('code')
    requests[2].render('<form id="widgetForm"><input name="board_id" value="news"></form>')
    requests[0].render('<input name="@skin-id" value="b">')
    expect(editor.widgetGenerator('data')).to.deep.equal({ board_id: 'news' })
  })
})
