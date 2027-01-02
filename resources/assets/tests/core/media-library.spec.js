import { expect } from 'chai'
import XE from 'xe'
import { xeSetupOptions } from './sample'
import { createMediaLibraryElement, store } from 'xe/media_library/lit/app'

/* global describe, it, beforeEach, afterEach */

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
const settle = () => new Promise(resolve => setTimeout(resolve, 0))
const input = (element, value) => {
  element.value = value
  element.dispatchEvent(new Event('input', { bubbles: true }))
}

let originalMedia
const setupMedia = () => {
  setup()
  originalMedia = { ...store.state.media }
  Object.assign(store.state.media, {
    listMode: 1,
    importMode: 'download',
    disk: [],
    path: [{ id: 'folder' }],
    folder: [],
    media: [{ id: 'image', ext: 'png', file: { width: 120, height: 80, url: '/test-image.png' } }],
    paginate: {},
    filter: { folder_id: 'folder', index_mode: 1, page: 3, file_page: 3, keyword: 'match' }
  })
}
const mount = () => {
  const root = createMediaLibraryElement({ renderMode: 'settings' })
  document.body.appendChild(root)
  return root
}

describe('Media library controls', function () {
  let root, originalGet, requests
  const files = [{ id: 'match' }, { id: 'other' }]

  beforeEach(async function () {
    setupMedia()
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
    root = mount()
    await root.updateComplete
  })

  afterEach(function () {
    root.remove()
    Object.assign(store.state.media, originalMedia)
    window.XE.get = originalGet
  })

  it('names both views and keeps the selected view on repeated activation', async function () {
    const cards = root.querySelector('[aria-label="카드형 보기"]')
    const list = root.querySelector('[aria-label="목록형 보기"]')
    expect(cards.getAttribute('aria-pressed')).to.equal('true')
    list.click()
    await root.updateComplete
    list.click()
    await root.updateComplete
    expect(cards.getAttribute('aria-pressed')).to.equal('false')
    expect(list.getAttribute('aria-pressed')).to.equal('true')
  })

  it('uses the site upload date for folders, files and details across UTC midnight', async function () {
    const script = document.createElement('script')
    script.dataset.mediaTimezone = 'Asia/Seoul'
    document.head.prepend(script)
    try {
      const created = '2026-12-27T18:42:27.000000Z'
      const expected = new Intl.DateTimeFormat('ko', {
        timeZone: 'Asia/Seoul', year: 'numeric', month: '2-digit', day: '2-digit'
      }).format(new Date(created))
      store.state.media.folder = [{ id: 'child', name: 'Child', created_at: created }]
      Object.assign(store.state.media.media[0], { created_at: created, updated_at: '2026-12-30' })
      root.changeListType('list')
      root.showDetailMedia('image')
      await root.updateComplete
      const dates = Array.from(root.querySelectorAll('.media-library-content-list__date'), el => el.textContent.trim())
      expect(dates.filter(Boolean)).to.deep.equal([expected, expected])
      expect(root.querySelector('.media-library-layer-popup-detail-info-file').textContent).to.include(expected)
    } finally {
      script.remove()
    }
  })

  it('wraps focus both ways in file details and restores the opener', async function () {
    const opener = root.querySelector('[aria-label="카드형 보기"]')
    opener.focus()
    root.showDetailMedia('image')
    await root.updateComplete
    const dialog = root.querySelector('[role="dialog"][aria-modal="true"]')
    const close = dialog.querySelector('.media-library-layer-popup__button-close')
    const save = dialog.querySelector('.media-library-layer-popup-detail-info-footer .media-library__button--primary')
    const tab = shiftKey => document.activeElement.dispatchEvent(new KeyboardEvent('keydown', {
      key: 'Tab', shiftKey, bubbles: true, cancelable: true
    }))
    expect(document.activeElement).to.equal(close)
    tab(true)
    expect(document.activeElement).to.equal(save)
    tab(false)
    expect(document.activeElement).to.equal(close)
    close.click()
    expect(document.activeElement).to.equal(opener)
  })

  it('renders English media actions and details without translating the file title', async function () {
    const previousLanguage = document.documentElement.lang
    try {
      document.documentElement.lang = 'en'
      XE.setup({ ...xeSetupOptions, locale: 'ko' })
      root.user = { id: 'admin', rating: 'super' }
      store.state.media.media[0].title = '사용자 제목'
      root.showDetailMedia('image')
      await root.updateComplete
      expect(root.textContent).to.include('New folder').and.include('Upload').and.include('My recent files')
      const details = root.querySelector('[aria-label="File details"]')
      expect(details.textContent).to.include('Alternative text').and.include('Cancel').and.include('Save')
      expect(details.querySelector('#mediaLibraryDetailFileTitle').value).to.equal('사용자 제목')
    } finally {
      document.documentElement.lang = previousLanguage
      setup()
    }
  })

  for (const mode of ['card', 'list']) {
    it(`clears single and multiple selections only on blank ${mode} space`, async function () {
      store.commit('media/ADD_MEDIA', { id: 'other', file: { clientname: 'other.txt' } })
      root.changeListType(mode)
      await root.updateComplete
      const list = root.querySelector(`.media-library-content__${mode}-type .media-library-content-list`)
      const [first, second] = list.children
      const actions = () => root.querySelector('.media-library-header__button-box--state-item-check')
      const expectCleared = () => {
        expect(list.querySelector('li.active')).to.equal(null)
        expect(list.querySelector('input:checked')).to.equal(null)
        expect(actions()).to.equal(null)
      }

      first.querySelector('.media-library-content-list__text-ellipsis').click()
      await root.updateComplete
      expect(first.classList.contains('active')).to.equal(true)
      expect(first.querySelector('input').checked).to.equal(true)
      expect(actions()).not.to.equal(null)
      list.click()
      await root.updateComplete
      expectCleared()

      first.click()
      second.querySelector('input').click()
      await root.updateComplete
      expect(list.querySelectorAll('li.active')).to.have.length(2)
      expect(list.querySelectorAll('input:checked')).to.have.length(2)
      root.querySelector('.media-library-content').click()
      await root.updateComplete
      expectCleared()
      expect(requests).to.have.length(0)
    })
  }

  it('keeps folder selection and follows folder and page controls', async function () {
    store.commit('media/SET_FOLDER_LIST', [{ id: 'child', name: 'Child' }])
    store.commit('media/SET_PAGINATE', { current_page: 1, last_page: 2 })
    await root.updateComplete
    const folder = root.querySelector('.media-library-content-list__item--folder')
    root.querySelector('.media-library-content-list__icon-preview').click()
    folder.querySelector('.media-library-content-list__icon-folder').click()
    await root.updateComplete
    expect(root.querySelectorAll('.media-library-content-list li.active')).to.have.length(2)
    folder.querySelector('.media-library-content-list__title span').click()
    await settle()
    expect(requests[0].folder_id).to.equal('child')
    store.commit('media/SET_PAGINATE', { current_page: 1, last_page: 2 })
    await root.updateComplete
    root.querySelector('.media-library-paging-item--next i').click()
    await settle()
    expect(requests[1]).to.include({ folder_id: 'child', file_page: 2 })
    expect(requests).to.have.length(2)
  })

  it('dismisses details from the backdrop, not the panel, and retains the list selection', async function () {
    const file = root.querySelector('.media-library-content-list li')
    file.click()
    file.dispatchEvent(new MouseEvent('dblclick', { bubbles: true }))
    await root.updateComplete
    const backdrop = root.querySelector('.media-library-layer-popup--media-detail')
    backdrop.querySelector('.media-library-layer-popup-content').click()
    backdrop.querySelector('.media-library-layer-popup-detail-view__image').click()
    await root.updateComplete
    expect(backdrop.isConnected).to.equal(true)
    backdrop.click()
    await root.updateComplete
    expect(backdrop.isConnected).to.equal(false)
    expect(file.classList.contains('active')).to.equal(true)
    expect(root.currentMedia).to.equal(null)
  })

  it('keeps unsaved metadata open across navigation until the edit is reverted', async function () {
    store.commit('media/ADD_MEDIA', { id: 'other', file: { clientname: 'other.txt' } })
    root.showDetailMedia('image')
    await root.updateComplete
    const backdrop = root.querySelector('.media-library-layer-popup--media-detail')
    const caption = backdrop.querySelector('#mediaLibraryDetailFileCaption')
    input(caption, 'Draft')
    await root.updateComplete
    backdrop.querySelector('.media-library-layer-popup-detail-view__button-left').click()
    await root.updateComplete
    expect(caption.value).to.equal('')
    backdrop.querySelector('.media-library-layer-popup-detail-view__button-right').click()
    await root.updateComplete
    backdrop.click()
    await root.updateComplete
    expect(backdrop.isConnected).to.equal(true)
    expect(caption.value).to.equal('Draft')
    input(caption, '')
    backdrop.click()
    await root.updateComplete
    expect(backdrop.isConnected).to.equal(false)
  })

  it('protects newer edits made while metadata is saving', async function () {
    const originalPut = window.XE.put
    const originalToast = window.XE.toast
    const writes = []
    window.XE.put = (route, fields) => {
      writes.push(fields.title)
      const media = { ...store.getters['media/media']('image'), title: fields.title }
      return Promise.resolve({ data: { message: 'Saved', media } })
    }
    window.XE.toast = () => {}
    try {
      root.showDetailMedia('image')
      await root.updateComplete
      const backdrop = root.querySelector('.media-library-layer-popup--media-detail')
      const title = backdrop.querySelector('#mediaLibraryDetailFileTitle')
      input(title, 'First')
      const saving = root.saveCurrentMedia()
      root.saveCurrentMedia()
      input(title, 'Second')
      await saving
      expect(writes).to.deep.equal(['First'])
      expect(store.getters['media/media']('image').title).to.equal('First')
      backdrop.click()
      await root.updateComplete
      expect(backdrop.isConnected).to.equal(true)
      expect(title.value).to.equal('Second')
      await root.saveCurrentMedia()
      expect(writes).to.deep.equal(['First', 'Second'])
      expect(store.getters['media/media']('image').title).to.equal('Second')
      backdrop.click()
      await root.updateComplete
      expect(backdrop.isConnected).to.equal(false)
    } finally {
      window.XE.put = originalPut
      window.XE.toast = originalToast
    }
  })

  it('coalesces the same search and ignores an older response after a refresh', async function () {
    const pending = []
    window.XE.get = () => new Promise(resolve => pending.push(resolve))
    const result = id => ({ data: {
      folder: [], path: [{ id }], file: { data: [{ id }], total: 1 }
    } })
    const first = store.dispatch('media/loadData')
    const second = store.dispatch('media/loadData')
    const refresh = store.dispatch('media/refreshData')
    expect(pending).to.have.length(2)
    pending[1](result('new'))
    await refresh
    pending[0](result('old'))
    await Promise.all([first, second])
    expect(store.state.media.media.map(file => file.id)).to.deep.equal(['new'])
    expect(store.state.media.path[0].id).to.equal('new')
  })

  it('does not restore deleted files or folders from a pending listing', async function () {
    const pending = []
    window.XE.get = () => new Promise(resolve => pending.push(resolve))
    const stale = store.dispatch('media/loadData')
    store.commit('media/DELETE_FILE', 'image')
    store.commit('media/DELETE_FOLDER', 'deleted')
    const fresh = store.dispatch('media/loadData')
    expect(pending).to.have.length(2)
    pending[0]({ data: { folder: [{ id: 'deleted' }], file: { data: [{ id: 'image' }] } } })
    await stale
    expect(root.mediaItems).to.be.empty
    expect(root.folderList).to.be.empty
    expect(store.state.media.loading).to.equal(true)
    pending[1]({ data: { folder: [], file: { data: [{ id: 'new' }] } } })
    await fresh
    expect(root.mediaItems.map(item => item.id)).to.deep.equal(['new'])
    expect(store.state.media.loading).to.equal(false)
  })

  it('keeps the newest error or results when searches settle in reverse order', async function () {
    const pending = []
    window.XE.get = () => new Promise((resolve, reject) => pending.push({ resolve, reject }))
    const run = keyword => {
      root.searchKeyword = keyword
      return root.search()
    }
    const first = run('first')
    const second = run('second')
    pending[1].reject(new Error('offline'))
    await second
    pending[0].resolve({ data: { folder: [], file: { data: [{ id: 'old' }] } } })
    await first
    await root.updateComplete
    expect(root.querySelector('[role="alert"]')).not.to.equal(null)
    const third = run('third')
    const fourth = run('fourth')
    pending[3].resolve({ data: { folder: [], file: { data: [{ id: 'new' }] } } })
    await fourth
    pending[2].reject(new Error('late'))
    await third
    await root.updateComplete
    expect(root.querySelector('[role="alert"]')).to.equal(null)
    expect(root.mediaItems.map(item => item.id)).to.deep.equal(['new'])
  })

  it('keeps rejected drafts private and restores server metadata even across a stale refresh', async function () {
    const originalPut = window.XE.put
    const originalToast = window.XE.toast
    const messages = []
    window.XE.toast = type => messages.push(type)
    try {
      root.showDetailMedia('image')
      await root.updateComplete
      const title = root.querySelector('#mediaLibraryDetailFileTitle')
      input(title, 'Draft')
      window.XE.put = () => Promise.reject(new Error('offline'))
      await root.saveCurrentMedia()
      expect(title.value).to.equal('Draft')
      expect(root.mediaItems[0].title).to.equal(undefined)
      let respond
      window.XE.get = () => new Promise(resolve => { respond = resolve })
      const refresh = store.dispatch('media/refreshData')
      const saved = { id: 'image', title: 'Draft-1', file: { clientname: 'server.png' } }
      window.XE.put = () => Promise.resolve({ data: { media: saved } })
      await root.saveCurrentMedia()
      respond({ data: { folder: [], file: { data: [{ id: 'image', title: 'before' }] } } })
      await refresh
      await root.updateComplete
      expect(root.mediaItems[0]).to.deep.equal(saved)
      expect(title.value).to.equal('Draft-1')
      expect(messages).to.deep.equal(['danger', 'success'])
    } finally {
      window.XE.put = originalPut
      window.XE.toast = originalToast
    }
  })

  it('discards filtered drafts and keeps a late save out of a reopened editor', async function () {
    const originalPut = window.XE.put
    const originalToast = window.XE.toast
    const messages = []
    let respond
    window.XE.put = () => new Promise(resolve => { respond = resolve })
    window.XE.toast = type => messages.push(type)
    try {
      root.showDetailMedia('image')
      await root.updateComplete
      input(root.querySelector('#mediaLibraryDetailFileCaption'), 'Discarded')
      const write = root.saveCurrentMedia()
      store.commit('media/SET_FILTER', { filter: { keyword: 'new' } })
      await root.updateComplete
      expect(root.querySelector('#mediaLibraryDetailFileCaption')).to.equal(null)
      root.showDetailMedia('image')
      await root.updateComplete
      const caption = root.querySelector('#mediaLibraryDetailFileCaption')
      expect(caption.value).to.equal('')
      input(caption, 'New session')
      respond({ data: { media: { id: 'image', caption: 'Saved', file: { clientname: 'old.png' } } } })
      await write
      expect(root.mediaItems[0].caption).to.equal('Saved')
      expect(caption.value).to.equal('New session')
      expect(root.currentMedia.file.clientname).to.equal(undefined)
      expect(messages).to.be.empty
    } finally {
      window.XE.put = originalPut
      window.XE.toast = originalToast
    }
  })

  it('offers retry after a failed search and clears the error after recovery', async function () {
    const get = window.XE.get
    window.XE.get = () => Promise.reject(new Error('offline'))
    root.searchKeyword = 'offline'
    await root.search()
    await root.updateComplete
    const retry = root.querySelector('[role="alert"] button')
    expect(retry.textContent).to.equal('다시 시도')
    window.XE.get = get
    retry.click()
    await settle()
    expect(root.querySelector('[role="alert"] button')).to.equal(null)
    expect(store.state.media.media[0].id).to.equal('match')
  })
  it('keeps clear visible on blur and restores folders', async function () {
    const style = document.createElement('style')
    style.textContent =
      '.media-library__input-group > .media-library__button-text-remove { display: none; }'
    root.appendChild(style)
    root.querySelector('.media-library__search input').blur()
    const clear = root.querySelector('[aria-label="검색어 지우기"]')
    expect(window.getComputedStyle(clear).display).not.to.equal('none')
    clear.click()
    await settle()
    expect(root.querySelector('.media-library__search input').value).to.equal('')
    expect(store.state.media.media).to.deep.equal(files)
    expect(requests).to.have.length(1)
    expect(requests[0]).to.include({ keyword: null, page: 1, file_page: 1, folder_id: 'folder', index_mode: 1 })
  })
  ;['', '   '].forEach(query => {
    it(`restores the first folder page when Enter submits ${JSON.stringify(
      query
    )}`, async function () {
      const field = root.querySelector('.media-library__search input')
      input(field, query)
      field.dispatchEvent(new KeyboardEvent('keyup', { key: 'Enter', keyCode: 13, bubbles: true }))
      await settle()
      expect(store.state.media.media).to.deep.equal(files)
      expect(store.state.media.filter).to.include({ keyword: null, page: 1, folder_id: 'folder' })
    })
  })

  it('searches the same folder from page one after trimming', async function () {
    input(root.querySelector('.media-library__search input'), ' new query ')
    root.querySelector('.media-library__button-icon--search').click()
    await settle()
    expect(requests[0]).to.include({ keyword: 'new query', page: 1, file_page: 1, folder_id: 'folder' })
    expect(root.querySelector('.media-library__search input').value).to.equal('new query')
    expect(store.state.media.media).to.deep.equal(files.slice(0, 1))
  })

  it('dismisses mobile actions and toggles the upload area exactly once per click', async function () {
    const trigger = root.querySelector('.media-library-header-mobile-upload-button')
    const panel = root.querySelector('.media-library__button-group--state-upload')
    const area = root.querySelector('.media-library-upload')
    trigger.click()
    await root.updateComplete
    expect(panel.classList.contains('open')).to.equal(true)
    root.querySelector('.media-library-dimmed').click()
    await root.updateComplete
    expect(trigger.getAttribute('aria-expanded')).to.equal('false')
    trigger.click()
    await root.updateComplete
    panel.querySelector('.xi-upload').click()
    await root.updateComplete
    expect(root.querySelector('.media-library-dimmed')).to.equal(null)
    expect(area.classList.contains('active')).to.equal(true)
    panel.querySelector('.xi-upload').click()
    expect(area.classList.contains('active')).to.equal(false)
  })

  it('opens mobile search without fetching folders', async function () {
    store.commit('media/SET_FILTER', { filter: { keyword: null } })
    await settle()
    root.querySelector('.media-library__button-icon--search').click()
    expect(
      root.querySelector('.media-library__search').classList.contains('search-open')
    ).to.equal(true)
    expect(requests).to.have.length(0)
    expect(store.state.media.filter.folder_id).to.equal('folder')
  })

  it('preserves draft queries during pagination', async function () {
    input(root.querySelector('.media-library__search input'), 'pending query')
    store.commit('media/SET_PAGINATE', { current_page: 2 })
    await settle()
    expect(root.querySelector('.media-library__search input').value).to.equal('pending query')
    store.commit('media/SET_FILTER', { filter: { keyword: 'external query' } })
    await settle()
    expect(root.querySelector('.media-library__search input').value).to.equal('external query')
  })
})

describe('Media image resize editor', function () {
  let root, originalContext, originalToBlob, originalObjectURL, originalRevoke
  let originalRequest, originalToast, canvases, pendingBlobs, uploads

  const open = async () => {
    root = mount()
    root.showDetailMedia('image')
    root.startEditImage()
    await root.updateComplete
  }
  const loaded = async (width, height) => {
    const image = root.querySelector('#image-preview')
    Object.defineProperties(image, {
      naturalWidth: { value: width, configurable: true },
      naturalHeight: { value: height, configurable: true }
    })
    image.dispatchEvent(new Event('load'))
    await settle()
  }
  const apply = async (axis, size) => {
    input(root.querySelector(`[aria-label="${axis}"]`), size)
    await settle()
    root.querySelector('[aria-label="크기 적용"]').click()
    await settle()
  }

  beforeEach(async function () {
    setupMedia()
    canvases = []
    pendingBlobs = []
    uploads = []
    originalContext = HTMLCanvasElement.prototype.getContext
    originalToBlob = HTMLCanvasElement.prototype.toBlob
    originalObjectURL = URL.createObjectURL
    originalRevoke = URL.revokeObjectURL
    URL.revokeObjectURL = url => expect(url).to.equal('blob:resized-test-image')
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
    HTMLCanvasElement.prototype.toBlob = function (callback, type) {
      pendingBlobs.push((blob = new Blob(['pixels'], { type })) => callback(blob))
    }
    URL.createObjectURL = () => 'blob:resized-test-image'
    window.XE.Request.axiosInstance.request = request => {
      uploads.push(request)
      const media = { id: 'image', file: { ...root.currentMedia.file, width: 60, height: 40, size: 897 } }
      return Promise.resolve({ data: { message: 'Saved', media } })
    }
    window.XE.toast = () => {}
    await open()
  })

  afterEach(function () {
    root.remove()
    Object.assign(store.state.media, originalMedia)
    HTMLCanvasElement.prototype.getContext = originalContext
    HTMLCanvasElement.prototype.toBlob = originalToBlob
    if (originalObjectURL) URL.createObjectURL = originalObjectURL
    else delete URL.createObjectURL
    if (originalRevoke) URL.revokeObjectURL = originalRevoke
    else delete URL.revokeObjectURL
    window.XE.Request.axiosInstance.request = originalRequest
    window.XE.toast = originalToast
  })

  it('keeps pending and unsaved resizes when the backdrop is clicked', async function () {
    await loaded(120, 80)
    await apply('너비', '60')
    const backdrop = root.querySelector('.media-library-layer-popup--media-detail')
    backdrop.click()
    await root.updateComplete
    expect(backdrop.isConnected).to.equal(true)
    pendingBlobs.shift()(new Blob(['resized']))
    await loaded(60, 40)
    backdrop.click()
    await root.updateComplete
    expect(backdrop.querySelector('#image-preview').src).to.equal('blob:resized-test-image')
    expect(backdrop.querySelector('[aria-label="너비"]').value).to.equal('60')
    backdrop.querySelector('.media-library-layer-popup__button-close').click()
    await root.updateComplete
    expect(backdrop.isConnected).to.equal(false)
    expect(uploads).to.have.length(0)
  })

  it('saves resized pixels at the original aspect ratio', async function () {
    await loaded(120, 80)
    await apply('너비', '60')
    const record = canvases[0]
    expect([record.canvas.width, record.canvas.height]).to.deep.equal([60, 40])
    expect(record.drawn[0].slice(1)).to.deep.equal([0, 0, 60, 40])
    expect(root.querySelector('[aria-label="높이"]').value).to.equal('40')
    const save = Array.from(root.querySelectorAll('button')).find(
      b => b.textContent === '저장하기'
    )
    expect(save.disabled).to.equal(true)
    pendingBlobs.shift()(new Blob(['pixels'], { type: 'image/png' }))
    await loaded(60, 40)
    expect(save.disabled).to.equal(false)
    save.click()
    pendingBlobs.shift()()
    await settle()
    expect(uploads).to.have.length(1)
    expect(uploads[0].data.get('file').type).to.equal('image/png')
    expect(uploads[0].data.get('file').name).to.equal('image.png')
    expect(store.getters['media/media']('image').file.size).to.equal(897)
    const saved = canvases[1]
    expect([saved.canvas.width, saved.canvas.height]).to.deep.equal([60, 40])
  })

  it('keeps JPEG encoding for uppercase extensions', async function () {
    await loaded(120, 80)
    root.currentMedia = { ...root.currentMedia, ext: 'JPEG' }
    const saving = root.saveEditedImage()
    pendingBlobs.shift()()
    await saving
    expect(uploads[0].data.get('file').type).to.equal('image/jpeg')
    expect(uploads[0].data.get('file').name).to.equal('image.jpg')
  })

  it('does not upload a fallback format or a stale encoding', async function () {
    await loaded(120, 80)
    const saving = root.saveEditedImage()
    pendingBlobs.shift()(new Blob(['pixels'], { type: 'image/jpeg' }))
    await saving
    expect(root.imageReady).to.equal(true)
    const retry = root.saveEditedImage()
    root.remove()
    pendingBlobs.shift()()
    await retry
    expect(uploads).to.have.length(0)
  })

  it('resizes by height using rotated dimensions', async function () {
    await loaded(120, 80)
    root.querySelector('.media-library__button-icon--rotation').closest('button').click()
    expect([canvases[0].canvas.width, canvases[0].canvas.height]).to.deep.equal([80, 120])
    pendingBlobs.shift()(new Blob(['rotated']))
    await loaded(80, 120)
    await apply('높이', '60')
    expect(root.querySelector('[aria-label="너비"]').value).to.equal('40')
    expect([canvases[1].canvas.width, canvases[1].canvas.height]).to.deep.equal([40, 60])
  })

  it('rejects invalid or enlarged dimensions', async function () {
    await loaded(120, 80)
    for (const value of ['', '0', '-1', '1.5', '121']) {
      await apply('너비', value)
      expect(root.querySelector('[aria-label="크기 적용"]').disabled).to.equal(true)
    }
    expect(canvases).to.have.length(0)
  })

  it('clears pending resizes and save handlers on close', async function () {
    await loaded(120, 80)
    await apply('너비', '60')
    const pending = pendingBlobs.shift()
    root.remove()
    pending(new Blob(['discarded']))
    expect(store.state.media.media[0].objectURL).to.equal(undefined)
    await open()
    await loaded(120, 80)
    const save = Array.from(root.querySelectorAll('button')).find(
      b => b.textContent === '저장하기'
    )
    save.click()
    pendingBlobs.shift()()
    await settle()
    expect(uploads).to.have.length(1)
  })
})
