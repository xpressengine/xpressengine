import { expect } from 'chai'
import Vue from 'vue'
import Vuex from 'vuex'
import XE from 'xe'
import { xeSetupOptions } from './sample'
import { module as mediaModule } from 'xe/media_library/store'
import EventBus from 'xe/media_library/vue/components/eventBus'
import Header from 'xe/media_library/vue/components/settings/header-tool.vue'
import ImageBody from 'xe/media_library/vue/components/media/MediaEditImageSlotBody.vue'
import ImageAside from 'xe/media_library/vue/components/media/MediaEditImageSlotAside.vue'

/* global describe, it, beforeEach, afterEach */

Vue.use(Vuex)

const setup = () => {
  XE.setup(xeSetupOptions)
  XE.Router.addRoutes({
    'media_library.modify_file': {
      uri: 'test/media/{mediaLibraryFileId}',
      methods: ['POST'],
      params: ['mediaLibraryFileId']
    }
  })
}
const settle = () => Vue.nextTick().then(() => Vue.nextTick())
const input = (element, value) => {
  element.value = value
  element.dispatchEvent(new Event('input', { bubbles: true }))
}
const file = { id: 'image', file: { width: 120, height: 80, url: '/test-image.png' } }
const createStore = (filter = {}) =>
  new Vuex.Store({
    modules: {
      media: {
        ...mediaModule,
        state: {
          listMode: 1,
          importMode: 'download',
          disk: [],
          path: [{ id: 'folder' }],
          folder: [],
          media: [{ ...file }],
          paginate: {},
          filter: { folder_id: 'folder', index_mode: 1, page: 3, keyword: 'match', ...filter }
        }
      }
    }
  })

const mount = (store, render) => {
  const root = new Vue({
    store,
    data: () => ({ listType: 'card', selectedMedia: [] }),
    render
  }).$mount()
  document.body.appendChild(root.$el)
  return root
}
const destroy = root => {
  root.$destroy()
  root.$el.remove()
}

describe('Media library search controls', function () {
  let root, store, originalGet, requests
  const files = [{ id: 'match' }, { id: 'other' }]

  beforeEach(function () {
    setup()
    store = createStore()
    requests = []
    originalGet = window.XE.get
    window.XE.get = (route, filter) => {
      requests.push({ ...filter })
      const items = filter.keyword ? files.slice(0, 1) : files
      return Promise.resolve({
        data: {
          folder: [],
          path: [{ id: 'folder' }],
          file: { data: items, total: items.length }
        }
      })
    }
    root = mount(store, h => h(Header, { props: { indexMode: 1, renderMode: 'settings' } }))
  })

  afterEach(function () {
    destroy(root)
    window.XE.get = originalGet
  })

  it('keeps the populated clear control visible after blur and restores the folder list', async function () {
    const style = document.createElement('style')
    style.textContent =
      '.media-library__input-group > .media-library__button-text-remove { display: none; }'
    root.$el.appendChild(style)
    root.$el.querySelector('input').blur()
    const clear = root.$el.querySelector('[aria-label="검색어 지우기"]')
    expect(window.getComputedStyle(clear).display).not.to.equal('none')
    clear.click()
    await settle()
    expect(root.$el.querySelector('input').value).to.equal('')
    expect(store.state.media.media).to.deep.equal(files)
    expect(requests).to.have.length(1)
    expect(requests[0]).to.include({ keyword: null, page: 1, folder_id: 'folder', index_mode: 1 })
  })
  ;['', '   '].forEach(query => {
    it(`restores the first folder page when Enter submits ${JSON.stringify(
      query
    )}`, async function () {
      const field = root.$el.querySelector('input')
      input(field, query)
      field.dispatchEvent(new KeyboardEvent('keyup', { key: 'Enter', keyCode: 13, bubbles: true }))
      await settle()
      expect(store.state.media.media).to.deep.equal(files)
      expect(store.state.media.filter).to.include({ keyword: null, page: 1, folder_id: 'folder' })
    })
  })

  it('submits a trimmed query from the first page without changing its folder', async function () {
    input(root.$el.querySelector('input'), ' new query ')
    root.$el.querySelector('.media-library__button-icon--search').click()
    await settle()
    expect(requests[0]).to.include({ keyword: 'new query', page: 1, folder_id: 'folder' })
    expect(root.$el.querySelector('input').value).to.equal('new query')
    expect(store.state.media.media).to.deep.equal(files.slice(0, 1))
  })

  it('opens an empty mobile search without requesting or changing the current folder', async function () {
    store.commit('media/SET_FILTER', { filter: { keyword: null } })
    await settle()
    root.$el.querySelector('.media-library__button-icon--search').click()
    expect(
      root.$el.querySelector('.media-library__search').classList.contains('search-open')
    ).to.equal(true)
    expect(requests).to.have.length(0)
    expect(store.state.media.filter.folder_id).to.equal('folder')
  })

  it('does not overwrite an unsent query when pagination data arrives', async function () {
    input(root.$el.querySelector('input'), 'pending query')
    store.commit('media/SET_PAGINATE', { current_page: 2 })
    await settle()
    expect(root.$el.querySelector('input').value).to.equal('pending query')
    store.commit('media/SET_FILTER', { filter: { keyword: 'external query' } })
    await settle()
    expect(root.$el.querySelector('input').value).to.equal('external query')
  })
})

describe('Media image resize editor', function () {
  let root, store, originalContext, originalToBlob, originalToDataURL, originalObjectURL
  let originalRequest, originalToast, canvases, pendingBlobs, uploads

  const open = () => {
    root = mount(store, h =>
      h('div', [
        h(ImageBody, { props: { media: store.state.media.media[0] } }),
        h(ImageAside, { props: { media: store.state.media.media[0] } })
      ])
    )
  }
  const loaded = async (width, height) => {
    const image = root.$el.querySelector('#image-preview')
    Object.defineProperties(image, {
      naturalWidth: { value: width, configurable: true },
      naturalHeight: { value: height, configurable: true }
    })
    image.dispatchEvent(new Event('load'))
    await settle()
  }
  const apply = async (axis, size) => {
    input(root.$el.querySelector(`[aria-label="${axis}"]`), size)
    await settle()
    root.$el.querySelector('[aria-label="크기 적용"]').click()
    await settle()
  }

  beforeEach(function () {
    setup()
    store = createStore()
    canvases = []
    pendingBlobs = []
    uploads = []
    originalContext = HTMLCanvasElement.prototype.getContext
    originalToBlob = HTMLCanvasElement.prototype.toBlob
    originalToDataURL = HTMLCanvasElement.prototype.toDataURL
    originalObjectURL = URL.createObjectURL
    originalRequest = window.XE.Request.axiosInstance.request
    originalToast = window.XE.toast
    HTMLCanvasElement.prototype.getContext = function () {
      const record = { canvas: this, drawn: [] }
      canvases.push(record)
      return {
        save() {},
        restore() {},
        translate() {},
        rotate() {},
        drawImage(...args) {
          record.drawn.push(args)
        }
      }
    }
    HTMLCanvasElement.prototype.toBlob = function (callback) {
      pendingBlobs.push(callback)
    }
    HTMLCanvasElement.prototype.toDataURL = () => 'data:image/jpeg;base64,AA=='
    URL.createObjectURL = () => 'blob:resized-test-image'
    window.XE.Request.axiosInstance.request = request => {
      uploads.push(request)
      return Promise.resolve({})
    }
    window.XE.toast = () => {}
    open()
  })

  afterEach(function () {
    destroy(root)
    HTMLCanvasElement.prototype.getContext = originalContext
    HTMLCanvasElement.prototype.toBlob = originalToBlob
    HTMLCanvasElement.prototype.toDataURL = originalToDataURL
    if (originalObjectURL) URL.createObjectURL = originalObjectURL
    else delete URL.createObjectURL
    window.XE.Request.axiosInstance.request = originalRequest
    window.XE.toast = originalToast
  })

  it('keeps the aspect ratio, draws the resized pixels and saves the resized dimensions', async function () {
    await loaded(120, 80)
    await apply('너비', '60')
    const record = canvases[0]
    expect([record.canvas.width, record.canvas.height]).to.deep.equal([60, 40])
    expect(record.drawn[0].slice(1)).to.deep.equal([0, 0, 60, 40])
    expect(root.$el.querySelector('[aria-label="높이"]').value).to.equal('40')
    const save = Array.from(root.$el.querySelectorAll('button')).find(
      b => b.textContent === '저장하기'
    )
    expect(save.disabled).to.equal(true)
    pendingBlobs.shift()(new Blob(['pixels'], { type: 'image/png' }))
    await loaded(60, 40)
    expect(save.disabled).to.equal(false)
    save.click()
    await settle()
    expect(uploads).to.have.length(1)
    expect(uploads[0].data.get('file').type).to.equal('image/jpeg')
    const saved = canvases[1]
    expect([saved.canvas.width, saved.canvas.height]).to.deep.equal([60, 40])
  })

  it('uses rotated natural dimensions when a height input drives the resize', async function () {
    await loaded(120, 80)
    EventBus.$emit('photoeditor.cropper.rotate', -90)
    expect([canvases[0].canvas.width, canvases[0].canvas.height]).to.deep.equal([80, 120])
    pendingBlobs.shift()(new Blob(['rotated']))
    await loaded(80, 120)
    await apply('높이', '60')
    expect(root.$el.querySelector('[aria-label="너비"]').value).to.equal('40')
    expect([canvases[1].canvas.width, canvases[1].canvas.height]).to.deep.equal([40, 60])
  })

  it('rejects blank, nonpositive, fractional and enlarged dimensions', async function () {
    await loaded(120, 80)
    for (const value of ['', '0', '-1', '1.5', '121']) {
      await apply('너비', value)
      expect(root.$el.querySelector('[aria-label="크기 적용"]').disabled).to.equal(true)
    }
    expect(canvases).to.have.length(0)
  })

  it('discards an unfinished resize on close and does not retain old editor save handlers', async function () {
    await loaded(120, 80)
    await apply('너비', '60')
    const pending = pendingBlobs.shift()
    destroy(root)
    pending(new Blob(['discarded']))
    expect(store.state.media.media[0].objectURL).to.equal(undefined)
    open()
    await loaded(120, 80)
    const save = Array.from(root.$el.querySelectorAll('button')).find(
      b => b.textContent === '저장하기'
    )
    save.click()
    await settle()
    expect(uploads).to.have.length(1)
  })
})
