const vm = require('node:vm')
const assert = require('node:assert/strict')
const fs = require('node:fs')
const fixture = JSON.parse(fs.readFileSync(0, 'utf8'))

function control (html, initialIds = []) {
  const events = {}
  const input = { disabled: false, files: [], name: 'uploads[]' }
  const hidden = initialIds.map(value => ({ type: 'hidden', name: 'uploads[]', value }))
  let changes = 0
  let options
  function element (kind, attributes = {}, domNode = null) {
    const state = { text: '', html: '', data: {}, attributes }
    const target = domNode || (kind === 'input' ? input : attributes)
    const result = {
      0: target,
      length: 1,
      attributes,
      find (selector) {
        if (selector.includes('input[type=')) return inputElement
        if (selector.includes('preview')) return preview
        if (selector.includes('info')) return info
        if (selector.includes('error')) return error
        if (selector.includes('fileinput-button') || selector.includes('__xe_inputBtn')) return button
        return element('other')
      },
      data (name, value) {
        if (arguments.length === 1) return state.data[name]
        state.data[name] = value
        return result
      },
      text (value) {
        if (!arguments.length) return state.text
        state.text = value
        return result
      },
      html (value) {
        if (!arguments.length) return state.html
        state.html = value
        return result
      },
      empty () {
        if (kind === 'ids') hidden.splice(0)
        state.text = ''
        state.html = ''
        return result
      },
      append (child) {
        if (kind === 'ids' && child.attributes?.type === 'hidden') hidden.push(child.attributes)
        return result
      },
      appendTo () { hidden.push(attributes); return result },
      insertAfter () { return result },
      val (value) {
        if (!arguments.length) return target.value
        target.value = value
        if (kind === 'input' && value === '') input.files = []
        return result
      },
      prop (key, value) {
        if (typeof key === 'object') Object.assign(target, key)
        else if (arguments.length === 1) return target[key]
        else target[key] = value
        return result
      },
      children () { return element('child') },
      attr (key, value) {
        if (arguments.length === 1) return target[key]
        target[key] = key === 'disabled' ? true : value
        return result
      },
      removeAttr (key) {
        if (key === 'disabled') target.disabled = false
        else delete target[key]
        return result
      },
      closest () { return result },
      addClass () { return result },
      removeClass () { return result },
      css () { return result },
      toggleClass () { return result },
      trigger (event) { if (kind === 'input' && event === 'change') changes++; return result },
      fileupload (value) { options = value; return result },
      on (event, callback) { events[event] = callback; return result },
      change (callback) { events.change = callback; return result }
    }
    return result
  }
  const inputElement = element('input')
  const preview = element('preview')
  const info = element('info')
  const error = element('error')
  const button = element('button')
  const ids = element('ids')
  const box = element('box')
  function $ (selector, attributes) {
    if (typeof selector === 'function') return selector($)
    if (typeof selector === 'object') return element('dom', {}, selector)
    if (selector.startsWith('<')) return element('new', attributes)
    if (/__xe_(?:file_ids|file_values|image_values)_/.test(selector)) return ids
    if (selector.includes('__xe_file_preview_')) return preview
    if (selector.includes('__xe_file_info_')) return info
    if (selector.includes('__xe_file_error_')) return error
    if (selector.startsWith('.__xe_file_')) return inputElement
    return box
  }
  $.map = (items, callback) => Array.from(items).map(callback).filter(value => value != null)
  $.each = (items, callback) => Array.from(items).forEach((item, index) => callback(index, item))
  const context = {
    jQuery: $,
    DataTransfer: class {
      constructor () {
        this.files = []
        this.items = { add: file => this.files.push(file) }
      }
    }
  }
  const scripts = Array.from(html.matchAll(/<script[^>]*>([\s\S]*?)<\/script>/g), match => match[1])
  assert.equal(scripts.length, 1)
  vm.runInNewContext(scripts[0], context)
  return { events, input, hidden, options, context, changes: () => changes }
}

const ajax = control(fixture.ajax, ['file-one', 'file-two'])
assert.equal(ajax.options.url, '/media_library/file')
assert.equal(ajax.options.autoUpload, true)
assert.equal(ajax.options.paramName, 'file')
ajax.events.fileuploaddone({}, { result: [{ file_id: 'uploaded-one' }, { file_id: 'uploaded-two' }] })
assert.deepEqual(ajax.hidden.map(item => item.value), ['file-one', 'file-two', 'uploaded-one', 'uploaded-two'])
assert.ok(ajax.hidden.every(item => item.name === 'uploads[]'))
ajax.events.fileuploaddone({}, { result: [{}] })
assert.equal(ajax.hidden.length, 4)
const deletion = { checked: true, removeAttribute (name) { delete this[name] } }
ajax.events.change.call(deletion)
assert.equal(deletion.name, 'uploads')
deletion.checked = false
ajax.events.change.call(deletion)
assert.equal(deletion.name, undefined)

const single = control(fixture.single, ['old-id'])
single.events.fileuploaddone({}, { result: [{ file_id: 'replacement' }] })
assert.deepEqual(single.hidden.map(item => item.value), ['replacement'])
assert.equal(single.hidden[0].name, 'upload')

const native = control(fixture.native)
const first = { name: 'one.txt' }
const second = { name: 'two.txt' }
assert.equal(native.events.fileuploaddrop({}, { files: [first, second] }), false)
assert.deepEqual(native.input.files, [first, second])
assert.equal(native.changes(), 1)
native.input.disabled = true
native.events.fileuploaddrop({}, { files: [{ name: 'ignored.txt' }] })
assert.deepEqual(native.input.files, [first, second])
assert.equal(native.changes(), 1)
const image = control(fixture.image)
assert.equal(image.events.fileuploaddrop({}, { files: [first, second] }), false)
assert.deepEqual(image.input.files, [first])
assert.equal(image.changes(), 1)
image.events.fileuploadadd({}, { files: [first] })
image.events.fileuploadprocessalways({}, { files: [first], index: 0 })
assert.deepEqual(image.hidden.map(item => item.value), [])
const imageDeletion = { checked: true, removeAttribute (name) { delete this[name] } }
image.events.change.call(imageDeletion)
assert.deepEqual(image.input.files, [])
assert.deepEqual(image.hidden.map(item => item.value), [])
imageDeletion.checked = false
image.events.change.call(imageDeletion)
assert.deepEqual(image.hidden.map(item => item.value), ['file-one'])
const invalid = { name: 'bad.txt', error: 'Invalid image' }
image.events.fileuploadadd({}, { files: [invalid] })
image.events.fileuploadprocessalways({}, { files: [invalid], index: 0 })
assert.deepEqual(image.hidden.map(item => item.value), ['file-one'])

const legacy = control(fixture.native)
delete legacy.context.DataTransfer
assert.equal(legacy.events.fileuploaddrop({}, { files: [first] }), false)
assert.deepEqual(legacy.input.files, [])
assert.equal(legacy.changes(), 0)
console.log('AJAX hidden submission, replacement, multiple selection and native drop synchronization passed')
