import $ from 'jquery'
import moment from 'moment'
import filesize from 'filesize'
import Cropper from 'cropperjs'
import { LitElement, html, nothing } from 'lit'
import { classMap } from 'lit/directives/class-map.js'
import { styleMap } from 'lit/directives/style-map.js'
import { extractErrorMessage } from 'xe/request'
import store, { loadMedia } from './store'
import { en, ko } from './labels'

const LIST_MODE_ADMIN = 1
const LIST_MODE_USER = 2

const defineOnce = (name, element) => {
  if (!customElements.get(name)) {
    customElements.define(name, element)
  }
}

const normalizeList = (items) => {
  if (!items) {
    return []
  }

  return Array.isArray(items) ? items : Object.values(items)
}

class MediaLibraryLitApp extends LitElement {
  static get properties () {
    return {
      headerTitle: { type: String },
      hasLoaded: { state: true },
      uploadMenuOpen: { state: true },
      renderMode: { type: String },
      importMode: { type: String },
      listMode: { type: Number },
      listType: { type: String },
      selectedMedia: { type: Array },
      currentMedia: { type: Object },
      showModal: { type: Boolean },
      dialog: { type: String },
      deleteTargetIds: { type: Array },
      user: { type: Object },
      orderTarget: { type: Number },
      orderType: { type: String },
      searchKeyword: { type: String },
      imageReady: { state: true },
      previewUrl: { state: true },
      editMode: { type: Boolean },
      editModeCommand: { type: String },
      imageWidth: { type: Number },
      imageHeight: { type: Number },
      cropWidth: { type: Number },
      cropHeight: { type: Number }
    }
  }

  constructor () {
    super()
    this.headerTitle = ''
    this.renderMode = 'inline'
    this.importMode = 'download'
    this.fileFilter = []
    this.listMode = LIST_MODE_ADMIN
    this.listType = 'card'
    this.selectedMedia = []
    this.currentMedia = null
    this.drafts = new Map()
    this.imageVersions = new Map()
    this.previewSession = Date.now()
    this.showModal = false
    this.dialog = null
    this.deleteTargetIds = null
    this.user = { id: null, rating: 'guest' }
    this.orderTarget = 1
    this.orderType = 'up'
    this.searchKeyword = ''
    this.selected = null
    this.imageReady = false
    this.closeUploadMenu = this.closeUploadMenu.bind(this)
    this.previewUrl = null
    this.editMode = false
    this.editModeCommand = null
    this.imageWidth = null
    this.imageHeight = null
    this.cropWidth = null
    this.cropHeight = null
    this.cropper = null
    this.editorSession = 0
    this.hasLoaded = false
  }

  createRenderRoot () {
    return this
  }

  connectedCallback () {
    super.connectedCallback()
    this.uploadMenuOpen = false
    this.tablet = window.matchMedia?.('(min-width: 768px)')
    this.tablet?.addEventListener('change', this.closeUploadMenu)
    this.refreshFromStore()
    const onChange = ({ type }) => {
      if (type === 'media/SET_FILTER') {
        this.clearSelectedMedia()
        if (this.showModal) {
          this.closeDialog()
          this.closeDetailModal()
        }
      }
      this.refreshFromStore()
    }
    this.unsubscribeMutation = store.subscribe(onChange)
    this.unsubscribeConfig = window.XE.config?.subscribe(({ type }) => {
      if (type.startsWith('mediaLibrary/')) onChange({ type: type.replace('mediaLibrary/', 'media/') })
    })
  }

  closeUploadMenu () {
    this.uploadMenuOpen = false
  }

  disconnectedCallback () {
    super.disconnectedCallback()
    this.tablet?.removeEventListener('change', this.closeUploadMenu)
    this.closeDetailModal()

    if (this.unsubscribeMutation) {
      this.unsubscribeMutation()
    }

    this.unsubscribeConfig?.()
  }

  applyOptions (options = {}) {
    const nextImportMode = options.importMode || this.importMode || 'download'
    const nextListMode = options.listMode || this.listMode || LIST_MODE_ADMIN
    const importModeChanged = !!options.importMode && this.hasLoaded && store.state.media.importMode !== nextImportMode
    const listModeChanged = this.hasLoaded && store.state.media.listMode !== nextListMode

    Object.assign(this, {
      importMode: nextImportMode,
      listMode: nextListMode,
      user: options.user || this.user || { id: null, rating: 'guest' },
      ...options
    })

    this.headerTitle = this.listMode === LIST_MODE_ADMIN ? 'Main Assets' : this.labels.recent
    store.commit('media/SET_LIST_MODE', this.listMode)

    let optionsApplied = Promise.resolve()

    if (listModeChanged) {
      if (importModeChanged) {
        store.commit('media/SET_IMPORT_MODE', this.importMode)
      }

      optionsApplied = optionsApplied.then(() => loadMedia('changeListMode', this.listMode))
    } else if (importModeChanged) {
      optionsApplied = optionsApplied.then(() => loadMedia('changeImportMode', this.importMode))
    } else {
      optionsApplied = optionsApplied.then(() => {
        store.commit('media/SET_IMPORT_MODE', this.importMode)
        if (this.hasLoaded) {
          return loadMedia('loadData')
        }
      })
    }

    this.requestUpdate()

    return optionsApplied
  }

  loadData () {
    return Promise.all([window.XE.Router, window.XE.Lang]).then(() => {
      return loadMedia('loadData', { ...store.state.media.filter, fileFilter: this.importMode })
    }).then(loaded => {
      if (!loaded || this.hasLoaded) return
      this.hasLoaded = true
      this.clearSelectedMedia()
      window.XE.MediaLibrary.$$emit('data.loaded')
    })
  }

  refreshFromStore () {
    const keyword = store.getters['media/filter'].keyword || ''
    if (keyword !== this.filterKeyword) {
      this.searchKeyword = this.filterKeyword = keyword
    }
    this.requestUpdate()
  }

  get labels () {
    return /^ko(?:[-_]|$)/i.test(document.documentElement.lang || window.XE.locale) ? ko : en
  }

  get mediaItems () {
    return normalizeList(store.state.media.media)
  }

  get folderList () {
    return normalizeList(store.state.media.folder)
  }

  get pathItems () {
    return normalizeList(store.state.media.path)
  }

  get parentFolder () {
    return store.getters['media/parentFolder'] || {}
  }

  get paginate () {
    return store.getters['media/paginate']
  }

  get indexMode () {
    return store.getters['media/listMode']
  }

  isSelected (id) {
    return this.selectedMedia.indexOf(id) !== -1
  }

  toggleSelected (id) {
    if (this.isSelected(id)) {
      this.selectedMedia = this.selectedMedia.filter(item => item !== id)
    } else {
      this.selectedMedia = [...this.selectedMedia, id]
    }
  }

  putSelectedMedia (item) {
    if (item.folder) {
      this.addSelectedMedia(item.folder.id)
    }

    if (item.media) {
      this.addSelectedMedia(item.media.id)
    }
  }

  addSelectedMedia (id) {
    if (!this.isSelected(id)) {
      this.selectedMedia = [...this.selectedMedia, id]
    }
  }

  removeSelectedMedia (item) {
    if (item.folder) {
      this.selectedMedia = this.selectedMedia.filter(id => id !== item.folder.id)
    }

    if (item.media) {
      this.selectedMedia = this.selectedMedia.filter(id => id !== item.media.id)
    }

  }

  clearSelectedMedia () {
    this.selectedMedia = []
  }

  handleListClick (event) {
    if (this.selectedMedia.length && event.target.matches(
      '.media-library-content, .media-library-content__card-type, .media-library-content__list-type, ' +
      '.media-library-content-list-box, .media-library-content-list'
    )) {
      this.clearSelectedMedia()
    }
  }

  viewMyFiles (subject) {
    this.listMode = LIST_MODE_USER
    this.headerTitle = subject
    return loadMedia('changeListMode', LIST_MODE_USER)
  }

  viewDisk (disk, subject) {
    this.listMode = LIST_MODE_ADMIN
    this.headerTitle = subject
    return loadMedia('changeListMode', LIST_MODE_ADMIN)
  }

  viewFolder (folderId) {
    return loadMedia('viewFolder', folderId)
  }

  viewParentFolder () {
    const parentFolder = store.getters['media/parentFolder']

    if (parentFolder && parentFolder.id) {
      return this.viewFolder(parentFolder.id)
    }
  }

  pageMove (page) {
    const paginate = this.paginate

    if (!paginate || !paginate.last) {
      return
    }

    const nextPage = Math.max(1, Math.min(page, paginate.last))
    return loadMedia('setFilter', { filter: { file_page: nextPage } })
  }

  search () {
    const keyword = this.searchKeyword.trim()
    if (keyword) {
      this.searchKeyword = keyword
      return loadMedia('setFilter', { filter: { keyword, page: 1, file_page: 1 } })
    }
    if (this.filterKeyword) return this.clearSearch()
    this.querySelector('.media-library__search').classList.add('search-open')
  }

  clearSearch () {
    this.searchKeyword = ''
    this.querySelector('.media-library__search').classList.remove('search-open')
    return loadMedia('setFilter', { filter: { keyword: null, page: 1, file_page: 1 } })
  }

  changeListType (type = null) {
    if (type) {
      this.listType = type
      return
    }

    this.listType = this.listType === 'list' ? 'card' : 'list'
  }

  toggleAttachArea () {
    this.closeUploadMenu()
    $(this).find('.media-library-upload').toggleClass('active')
  }

  openCreateFolderDialog () {
    this.closeUploadMenu()
    this.dialog = 'create-folder'
  }

  showDialog (dialog) {
    this.dialog = dialog
  }

  createFolder () {
    const input = this.querySelector('[data-media-library-folder-name]')
    const folderName = input ? input.value : ''
    const currentFolder = store.getters['media/currentFolder'] || {}

    return window.XE.post('media_library.store_folder', {
      name: folderName,
      parent_id: currentFolder.id || null,
      disk: 'media'
    }).then((response) => {
      this.dialog = null
      return loadMedia('refreshData')
    })
  }

  removeConfirm (targetIds = null) {
    this.deleteTargetIds = targetIds ? (Array.isArray(targetIds) ? targetIds : [targetIds]) : null
    this.dialog = 'delete-file'
    this.dialogOpener = document.activeElement
    this.updateComplete.then(() => {
      this.querySelector('.media-library-dialog-popup-footer button')?.focus()
    })
  }

  closeDialog () {
    this.dialog = null
    this.deleteTargetIds = null
    this.dialogOpener?.focus()
    this.dialogOpener = null
  }

  deleteMedia (id) {
    return this.dropMedia([id]).then(() => {
      store.dispatch('media/deleteMedia', id)
      window.XE.toast('success', this.labels.deleted)
    })
  }

  removeSelectedItems () {
    const targetIds = this.deleteTargetIds || this.selectedMedia

    if (!targetIds.length) {
      return
    }

    return this.dropMedia(targetIds).then(() => {
      store.commit('media/DELETE_FILE', targetIds)
      store.commit('media/DELETE_FOLDER', targetIds)

      this.selectedMedia = this.selectedMedia.filter(id => targetIds.indexOf(id) === -1)

      this.closeDialog()
      this.closeDetailModal()
      return loadMedia('refreshData')
    })
  }

  async dropMedia (targetIds) {
    const result = await window.XE.delete('media_library.drop', { target_ids: targetIds })
    targetIds.forEach(id => this.imageVersions.delete(id))
    return result
  }

  showDetailMedia (id, opener = document.activeElement) {
    const media = store.getters['media/media'](id)

    if (!media) {
      return
    }

    this.completeEditImage()
    const draft = this.drafts.get(id)
    // Drafts own the text fields, not the file replaced while another item was open.
    if (draft) draft.file = media.file
    this.currentMedia = draft || media
    if (!this.showModal) {
      this.detailOpener = opener
      this.showModal = true
      this.updateComplete.then(() => {
        const dialog = this.querySelector('.media-library-layer-popup--media-detail')
        if (dialog && !this.dialog) this.dialogControls(dialog)[0]?.focus()
      })
    }
  }

  handleDetailBackdropClick (event) {
    if (event.target !== event.currentTarget || this.editMode || this.dialog || this.saving || this.drafts.size) return

    this.closeDetailModal()
  }

  closeDetailModal () {
    this.completeEditImage()
    this.drafts.clear()
    this.currentMedia = null
    this.showModal = false
    const opener = this.detailOpener
    this.detailOpener = null
    if (opener && this.isConnected) {
      opener.focus()
      this.updateComplete.then(() => {
        if (!opener.isConnected && this.isConnected && !this.showModal && document.activeElement === document.body) {
          this.querySelector('.media-library-header [aria-pressed="true"]')?.focus()
        }
      })
    }
  }

  dialogControls (dialog) {
    // Desktop layouts hide the mobile close button.
    return Array.from(dialog.querySelectorAll(
      'a[href], button, input, textarea, select, [tabindex]'
    )).filter(element => element.tabIndex >= 0 && !element.matches(':disabled') &&
      !element.closest('[hidden], [inert]') && element.checkVisibility?.({ visibilityProperty: true }) !== false)
  }

  handleDetailKeydown (event) {
    if (event.key !== 'Tab' || (this.dialog && event.currentTarget.classList.contains('media-library-layer-popup--media-detail'))) return
    const controls = this.dialogControls(event.currentTarget)
    const first = controls[0]
    const last = controls[controls.length - 1]
    if (event.target === (event.shiftKey ? first : last)) {
      event.preventDefault()
      const destination = event.shiftKey ? last : first
      destination.focus()
    }
  }

  hideDetailMedia () {
    this.closeDetailModal()
  }

  closeModal () {
    this.closeDetailModal()
    $('#media-manager-modal-container').hide()
  }

  showPrevMedia () {
    if (this.currentMedia && this.currentMedia.id) {
      const media = store.getters['media/prevMedia'](this.currentMedia.id)

      if (media && media.id !== this.currentMedia.id) this.showDetailMedia(media.id)
    }
  }

  showNextMedia () {
    if (this.currentMedia && this.currentMedia.id) {
      const media = store.getters['media/nextMedia'](this.currentMedia.id)

      if (media && media.id !== this.currentMedia.id) this.showDetailMedia(media.id)
    }
  }

  get saving () {
    return store.state.media.saving.has(this.currentMedia?.id)
  }

  saveCurrentMedia () {
    const media = this.currentMedia
    if (!media || this.saving || this.editMode) return

    return this.saveMedia(media, () => window.XE.put(['media_library.update_file', { mediaLibraryFileId: media.id }], {
      file_id: media.id,
      title: media.title,
      caption: media.caption,
      alt_text: media.alt_text,
      description: media.description
    }, { useXeToast: false }))
  }

  async saveMedia (submitted, request) {
    const { id } = submitted
    const session = this.editorSession
    const image = this.editMode
    store.commit('media/SET_SAVING', { id, saving: true })
    try {
      const response = await request()
      if (!response && this.editorSession !== session) return
      const saved = response.data.media
      if (saved?.id !== id || !saved.file) throw new Error(this.labels.saveError)
      if (image) this.imageVersions.set(id, (this.imageVersions.get(id) || 0) + 1)
      store.commit('media/SET_MEDIA', { id, data: saved })
      // A server response belongs to the submitted version, not a newer draft.
      if (!image && this.drafts.get(id) === submitted) this.drafts.delete(id)
      if (session !== this.editorSession || this.currentMedia?.id !== id) return
      const draft = this.drafts.get(id)
      this.currentMedia = draft ? { ...draft, file: saved.file } : saved
      if (draft) this.drafts.set(id, this.currentMedia)
      if (image) this.completeEditImage()
      window.XE.toast('success', response.data.message)
    } catch (error) {
      if (session !== this.editorSession) return
      if (image) this.imageReady = true
      window.XE.toast('danger', extractErrorMessage(error.data, error.status, error.statusText, error.message))
    } finally {
      store.commit('media/SET_SAVING', { id, saving: false })
    }
  }

  startEditImage () {
    if (!this.currentMedia || this.saving) {
      return
    }

    this.completeEditImage()
    this.editMode = true
    this.imageWidth = this.currentMedia.file.width
    this.imageHeight = this.currentMedia.file.height
  }

  completeEditImage () {
    this.editorSession++
    this.destroyCropper()
    if (this.previewUrl) URL.revokeObjectURL(this.previewUrl)
    this.previewUrl = null
    this.imageReady = false
    this.editMode = false
    this.editModeCommand = null
  }

  imageLoaded (event) {
    const image = event.currentTarget
    if (!this.editMode || !image.naturalWidth || !image.naturalHeight) return
    this.sourceWidth = this.imageWidth = image.naturalWidth
    this.sourceHeight = this.imageHeight = image.naturalHeight
    this.imageReady = true
  }

  startCrop (ratio) {
    if (!this.imageReady) return
    this.editModeCommand = 'crop'
    const aspectRatio = ratio === 'original'
      ? this.sourceWidth / this.sourceHeight
      : ratio === 'free' ? NaN : ratio
    if (this.cropper) {
      this.cropper.setAspectRatio(aspectRatio)
      return
    }
    this.cropper = new Cropper(this.querySelector('#image-preview'), {
      aspectRatio,
      viewMode: 2,
      dragMode: 'move',
      zoomable: false,
      autoCropArea: 1,
      crop: ({ detail }) => {
        this.cropWidth = Math.round(detail.width)
        this.cropHeight = Math.round(detail.height)
      }
    })
  }

  toggleCropDropdown (event) {
    const $list = $(event.currentTarget).siblings('ul')
    $list.one('click', () => $list.hide()).show()
  }

  completeCrop () {
    const canvas = this.cropper && this.cropper.getCroppedCanvas()
    if (!canvas) return
    this.destroyCropper()
    this.editModeCommand = null
    this.previewCanvas(canvas)
  }

  rotateEditImage () {
    if (!this.imageReady) return
    this.previewCanvas(rotateImage(this.querySelector('#image-preview'), -90))
  }

  previewCanvas (canvas) {
    const session = this.editorSession
    this.imageReady = false
    canvas.toBlob(blob => {
      if (session !== this.editorSession) return
      if (!blob) {
        this.imageReady = true
        return
      }
      if (this.previewUrl) URL.revokeObjectURL(this.previewUrl)
      this.previewUrl = URL.createObjectURL(blob)
    })
  }

  updateImageSize (type, event) {
    const value = event.target.value
    const widthChanged = type === 'width'
    this[widthChanged ? 'imageWidth' : 'imageHeight'] = value
    const size = Number(value)
    if (!Number.isInteger(size) || size <= 0) return
    const ratio = this.sourceWidth / this.sourceHeight
    this[widthChanged ? 'imageHeight' : 'imageWidth'] = Math.max(1,
      Math.round(widthChanged ? size / ratio : size * ratio))
  }

  get canResize () {
    const width = Number(this.imageWidth)
    const height = Number(this.imageHeight)
    return this.imageReady && Number.isInteger(width) && Number.isInteger(height) &&
      width > 0 && height > 0 && width <= this.sourceWidth && height <= this.sourceHeight &&
      (width !== this.sourceWidth || height !== this.sourceHeight)
  }

  applyResize () {
    if (!this.canResize) return
    this.previewCanvas(convertImageToCanvas(this.querySelector('#image-preview'),
      Number(this.imageWidth), Number(this.imageHeight)))
  }

  async saveEditedImage () {
    if (!this.editMode || !this.imageReady || this.editModeCommand || this.saving) return
    const session = this.editorSession
    const media = this.currentMedia
    const canvas = convertImageToCanvas(this.querySelector('#image-preview'))
    const mime = editorMime(media)
    if (!mime) return
    this.imageReady = false
    return this.saveMedia(media, async () => {
      const blob = await new Promise(resolve => canvas.toBlob(resolve, mime))
      if (session !== this.editorSession) return
      if (!blob || blob.type !== mime) throw new Error(this.labels.saveError)
      const formData = new FormData()
      formData.append('file', blob, mime === 'image/png' ? 'image.png' : 'image.jpg')
      return window.XE.Request.axiosInstance.request({
        url: window.XE.route('media_library.modify_file', { mediaLibraryFileId: media.id }),
        data: formData,
        method: 'post',
        useXeToast: false,
        headers: {
          'X-CSRF-TOKEN': window.XE.options.userToken,
          Accept: 'application/json'
        }
      })
    })
  }

  destroyCropper () {
    if (this.cropper) {
      this.cropper.destroy()
      this.cropper = null
    }
  }

  importMedia () {
    const mediaList = []

    this.selectedMedia.forEach((id) => {
      const media = store.getters['media/media'](id)

      if (typeof media !== 'undefined') {
        media.thumbnailUrl = media.file.thumbnail_url || media.file.url
        mediaList.push(media)
      }
    })

    window.XE.MediaLibrary.$$emit('media.import', mediaList, {
      importMode: this.importMode
    })

    if (typeof this.selected === 'function') {
      this.selected(mediaList)
    }

    if (this.renderMode === 'modal') {
      $('#media-manager-modal-container').hide()
    }

    this.clearSelectedMedia()
  }

  imageDisplayUrl (media, url) {
    // An image swap replaces bytes at the same paths. Keep the copy/download URL canonical.
    const version = this.imageVersions.get(media.id)
    if (!url || (!version && !media.origin_file_id) || /^(blob|data):|[?&](?:x-amz-|signature=|x-goog-)/i.test(url)) {
      return url
    }
    const [path, fragment] = url.split(/#(.*)/)
    return `${path}${path.includes('?') ? '&' : '?'}xe_image=${this.previewSession}-${version || 0}${fragment === undefined ? '' : '#' + fragment}`
  }

  mediaPreviewUrl (media) {
    if (media.objectURL) {
      return media.objectURL
    }

    if (media.file && typeof media.file.thumbnail_url !== 'undefined') {
      return this.imageDisplayUrl(media, media.file.thumbnail_url)
    }

    if (media.file && typeof media.file.url !== 'undefined') {
      return this.imageDisplayUrl(media, media.file.url)
    }

    return null
  }

  mediaDetailUrl (media) {
    if (media.objectURL) {
      return media.objectURL
    }

    return media.file && media.file.url ? this.imageDisplayUrl(media, media.file.url) : this.mediaPreviewUrl(media)
  }

  formatFileSize (size) {
    return filesize(size || 0)
  }

  formatDate (date) {
    if (!date) return ''
    const locale = document.documentElement.lang || window.XE.locale
    if (!this.siteDates) {
      const timeZone = document.querySelector('script[data-media-timezone]')?.dataset.mediaTimezone || 'UTC'
      this.siteDates = new Intl.DateTimeFormat(locale?.replaceAll('_', '-') || 'en', {
        timeZone, year: 'numeric', month: '2-digit', day: '2-digit'
      })
    }
    // SQL dates already represent site wall time.
    if (/^\d{4}-\d\d-\d\d(?: |$)/.test(date)) return moment(date).locale(locale).format('L')
    const instant = new Date(date)
    return Number.isFinite(instant.getTime()) ? this.siteDates.format(instant) : ''
  }

  paginationItems (current, last) {
    const marginPages = 1
    const pageRange = 3
    const pages = []
    const selectedRangeLow = Math.max(1, current - Math.floor(pageRange / 2))
    const selectedRangeHigh = Math.min(last, selectedRangeLow + pageRange - 1)
    const normalizedRangeLow = Math.max(1, Math.min(selectedRangeLow, selectedRangeHigh - pageRange + 1))

    for (let page = 1; page <= last; page += 1) {
      const inMargin = page <= marginPages || page > last - marginPages
      const inSelectedRange = page >= normalizedRangeLow && page <= selectedRangeHigh

      if (inMargin || inSelectedRange) {
        pages.push({ type: 'page', page })
      } else if (pages[pages.length - 1] && pages[pages.length - 1].type !== 'break') {
        pages.push({ type: 'break' })
      }
    }

    return pages
  }

  updateCurrentMediaField (field, event) {
    if (!this.currentMedia) {
      return
    }

    const draft = { ...this.currentMedia, [field]: event.target.value }
    const original = store.getters['media/media'](draft.id)
    // A background upload can move the open item off the current page.
    const changed = !original || ['title', 'alt_text', 'caption', 'description'].some(
      key => (draft[key] || '') !== (original[key] || '')
    )
    if (changed || this.saving) this.drafts.set(draft.id, draft)
    else this.drafts.delete(draft.id)
    this.currentMedia = draft
  }

  urlCopy (event, url) {
    $(event.target).select()

    if (typeof document.execCommand === 'function') {
      document.execCommand('copy')
    } else if (window.clipboardData) {
      window.clipboardData.setData('Text', url)
    }
  }

  render () {
    return html`
      ${this.renderMode === 'modal' ? this.renderModalShell() : this.renderMainContainer()}
      ${this.renderDetailModal()}
      ${this.renderDialog()}
    `
  }

  renderModalShell () {
    return html`
      <div
        id="media-manager-modal-container"
        class=${classMap({
    'media-library-layer-popup': true,
    'media-library-layer-popup--media-library': true,
    'media-library-layer-popup--sidebar': this.user && this.user.rating === 'super',
    'media-library-layer-popup--upload': true
  })}
        tabindex="-1"
        role="dialog"
      >
        <div class="media-library-layer-popup-content">
          <div class="media-library-layer-popup-header">
            <h3 class="blind">${this.labels.library}</h3>
          </div>
          <div class="media-library-layer-popup-body">
            ${this.renderMainContainer()}
          </div>
          <div class="media-library-layer-popup-footer">
            <button @click=${() => this.closeModal()} type="button" class="media-library__button media-library__button--subtle">${this.labels.close}</button>
            <button @click=${() => this.importMedia()} type="button" class="media-library__button media-library__button--primary">${this.labels.insert}</button>
          </div>
        </div>
      </div>
    `
  }

  renderMainContainer () {
    return html`
      <div class="media-library">
        <div class="media-library-upload">
          <form method="post" enctype="multipart/form-data">
            <span class="update-message">${this.labels.drop}</span>
            <br>
            <div class="media-library__button media-library__button--primary fileinput-button">
              ${this.labels.choose}
              <input type="file" name="file" multiple class="form-control--file">
            </div>
          </form>
        </div>

        <div class="media-library-box">
          ${this.user && this.user.rating === 'super' ? this.renderDiskList() : nothing}
          ${this.renderMediaList()}
        </div>

        ${this.uploadMenuOpen ? html`
          <div class="media-library-dimmed" style="display:block" @click=${this.closeUploadMenu}></div>
        ` : nothing}
      </div>
    `
  }

  renderDiskList () {
    return html`
      <div class="media-library-aside">
        <div class="media-library-aside-inner">
          <h3 class="media-library-aside__title">${this.labels.storage}</h3>
          <div class="media-library-aside__content">
            <ul class="media-library-aside__list">
              <li class=${classMap({ on: this.listMode === LIST_MODE_ADMIN })}>
                <button type="button" @click=${() => this.viewDisk('media', 'Main Assets')} class="media-library-aside__button">Main Assets</button>
              </li>
            </ul>
            <hr>
            <ul class="media-library-aside__list">
              <li class=${classMap({ on: this.listMode === LIST_MODE_USER })}>
                <button type="button" @click=${() => this.viewMyFiles(this.labels.recent)} class="media-library-aside__button">${this.labels.recent}</button>
              </li>
            </ul>
          </div>
        </div>
      </div>
    `
  }

  renderMediaList () {
    const folders = this.folderList
    const files = this.mediaItems
    return html`
      <div class="media-library-main">
        ${this.renderHeaderTool()}
        <div class="media-library-content" style="display: block;" aria-busy=${store.state.media.loading} @click=${this.handleListClick}>
          ${store.state.media.loadError ? html`
            <div role="alert">
              ${this.labels.loadError}
              <button type="button" @click=${this.loadData}>${this.labels.retry}</button>
            </div>` : nothing}
          <h3 class="blind">${this.labels.views}</h3>
          <div class="media-library-content__${this.listType}-type">
            <div class="media-library-content-header">
              <div class="media-library-content-header__title">
                <button type="button" class="media-library-content-header__button">${this.labels.title} <span class="media-library-sort-arrow"><span class="blind">${this.labels.sort}</span></span></button>
              </div>
              <div class="media-library-content-header__writer">
                <button type="button" class="media-library-content-header__button">${this.labels.author} <span class="media-library-sort-arrow"><span class="blind">${this.labels.sort}</span></span></button>
              </div>
              <div class="media-library-content-header__size">
                <button type="button" class="media-library-content-header__button">${this.labels.size} <span class="media-library-sort-arrow"><span class="blind">${this.labels.sort}</span></span></button>
              </div>
              <div class="media-library-content-header__date">
                <button type="button" class="media-library-content-header__button">${this.labels.date} <span class="media-library-sort-arrow"><span class="blind">${this.labels.sort}</span></span></button>
              </div>
              <div class="media-library-content-header__more"></div>
            </div>
            <div class="media-library-content-list-box">
              <ul class="media-library-content-list">
                ${this.parentFolder && this.parentFolder.id ? this.renderParentFolderItem() : nothing}
                ${folders.map(folder => this.renderFolderItem(folder))}
                ${files.map(media => this.renderMediaItem(media))}
              </ul>
              ${this.hasLoaded && !folders.length && !files.length ? html`
                <div role="status" style="padding: 32px 12px; text-align: center; color: #6b778c;">
                  ${this.filterKeyword ? this.labels.noResults : this.labels.empty}
                </div>
              ` : nothing}
            </div>
          </div>
          ${this.renderPagination()}
        </div>
        ${this.renderPathBreadcrumb()}
      </div>
    `
  }

  renderHeaderTool () {
    return html`
      <div class="media-library-header">
        <h3 class="media-library-header__title">${this.headerTitle}</h3>
        <div class="media-library__search">
          <div class="media-library__input-group">
            <input
              .value=${this.searchKeyword || ''}
              @input=${event => { this.searchKeyword = event.target.value }}
              @keyup=${event => { if (event.key === 'Enter' || event.keyCode === 13) this.search() }}
              type="text"
              class="media-library__input-text"
              placeholder=${this.labels.search}
            >
            <button type="button" class="media-library__button-text-remove" aria-label=${this.labels.clear}
              style=${styleMap({ display: this.searchKeyword ? 'block' : 'none' })}
              @click=${() => this.clearSearch()}></button>
          </div>
          <button @click=${() => this.search()} type="button" class="media-library__button media-library__button-icon media-library__button-icon--search">
            <i class="xi-search"></i>
          </button>
          <button @click=${() => this.clearSearch()} type="button" class="media-library__button media-library__button-search-cancel">${this.labels.cancel}</button>
        </div>

        ${this.selectedMedia && this.selectedMedia.length ? html`
          <div class="media-library-header__button-box media-library-header__button-box--state-item-check open">
            <div class="media-library-header__button-box-inner">
              <button @click=${() => this.removeConfirm()} type="button" class="media-library__button media-library__button--danger">
                <span class="media-library__icon media-library__icon-delete"></span>
                ${this.labels.delete}
              </button>
              <div class="media-library__button-group">
                <button type="button" @click=${() => this.clearSelectedMedia()} class="media-library__button media-library__button--default">
                  <span class="media-library__icon media-library__icon-deselect"></span>
                  ${this.labels.deselect}
                </button>
              </div>
            </div>
          </div>
        ` : nothing}

        <div class="media-library__button-group-radio">
          <button type="button" aria-label=${this.labels.cards} aria-pressed=${String(this.listType === 'card')}
            class=${classMap({ 'media-library__button': true, 'media-library__button-icon': true, 'button-selected': this.listType === 'card' })} @click=${() => this.changeListType('card')}>
            <i aria-hidden="true" class="xi-view-module"></i>
          </button>
          <button type="button" aria-label=${this.labels.list} aria-pressed=${String(this.listType === 'list')}
            class=${classMap({ 'media-library__button': true, 'media-library__button-icon': true, 'button-selected': this.listType === 'list' })} @click=${() => this.changeListType('list')}>
            <i aria-hidden="true" class="xi-view-list"></i>
          </button>
        </div>

        <div class=${classMap({
          'media-library__button-group': true,
          'media-library__button-group--state-upload': true,
          open: this.uploadMenuOpen
        })}>
          <div class="media-library__button-group-inner">
            ${this.indexMode === LIST_MODE_ADMIN ? html`
              <button @click=${() => this.openCreateFolderDialog()} type="button" class="media-library__button media-library__button--default">
                <i class="xi-folder-o"></i>
                ${this.labels.newFolder}
              </button>
            ` : nothing}
            ${this.renderMode !== 'modal' ? html`
              <button @click=${() => this.toggleAttachArea()} type="button" class="media-library__button media-library__button--default">
                <i class="xi-upload"></i>
                ${this.labels.upload}
              </button>
            ` : nothing}
          </div>
        </div>

        ${this.renderMode !== 'modal' || this.indexMode === LIST_MODE_ADMIN ? html`
          <button @click=${() => { this.uploadMenuOpen = !this.uploadMenuOpen }}
            type="button" class="media-library-header-mobile-upload-button"
            aria-expanded=${String(this.uploadMenuOpen)} aria-label=${this.labels.actions}></button>
        ` : nothing}
        <div class="media-library-header-mobile-search-area"></div>
      </div>
    `
  }

  renderParentFolderItem () {
    return html`
      <li @dblclick=${() => this.viewParentFolder()} class="media-library-content-list__item--folder-depth-up">
        <div class="media-library__input-group media-library-content-list__checkbox">
          <label class="media-library__label">
            <input type="checkbox" class="media-library__input-checkbox">
            <span class="media-library__input-helper"></span>
          </label>
        </div>
        <div @click=${() => this.viewParentFolder()} class="media-library-content-list__icon">
          <div class="media-library-content-list__icon-thumb media-library-content-list__icon-folder"></div>
        </div>
        <div class="media-library-content-list__content-box">
          <div class="media-library-content-list__title">
            <span @click=${() => this.viewParentFolder()} class="media-library-content-list__text">..</span>
          </div>
          <div class="media-library-content-list__writer"><span class="media-library-content-list__text"></span></div>
          <div class="media-library-content-list__size"><span class="media-library-content-list__text"></span></div>
          <div class="media-library-content-list__date"><span class="media-library-content-list__text"></span></div>
        </div>
      </li>
    `
  }

  renderFolderItem (folder) {
    const selected = this.isSelected(folder.id)

    return html`
      <li class=${classMap({ 'media-library-content-list__item--folder': true, active: selected })}>
        <div class="media-library__input-group media-library-content-list__checkbox">
          <label class="media-library__label" @click=${event => event.stopPropagation()}>
            <input type="checkbox" class="media-library__input-checkbox" .checked=${selected} @click=${event => event.stopPropagation()} @change=${() => this.toggleSelected(folder.id)}>
            <span class="media-library__input-helper"></span>
          </label>
        </div>
        <div @dblclick=${() => this.viewFolder(folder.id)} @click=${() => this.toggleSelected(folder.id)} class="media-library-content-list__icon">
          <div class="media-library-content-list__icon-thumb media-library-content-list__icon-folder"></div>
        </div>
        <div class="media-library-content-list__content-box">
          <div class="media-library-content-list__title">
            <span @click=${() => this.viewFolder(folder.id)} class="media-library-content-list__text">${folder.name}</span>
          </div>
          <div class="media-library-content-list__writer"></div>
          <div class="media-library-content-list__size">
            <span class="media-library-content-list__text">${folder.file_count} ${this.labels.items}</span>
          </div>
          <div class="media-library-content-list__date">
            <span class="media-library-content-list__text">${this.formatDate(folder.created_at)}</span>
          </div>
        </div>
      </li>
    `
  }

  renderMediaItem (media) {
    if (!media.file) {
      return nothing
    }

    const previewUrl = this.mediaPreviewUrl(media)
    const selected = this.isSelected(media.id)
    const userName = media.user ? media.user.display_name || '' : ''

    return html`
      <li class=${classMap({ active: selected })}
        @dblclick=${event => this.showDetailMedia(media.id, event.currentTarget.querySelector('.media-library-content-list__title button'))}
        @click=${() => this.toggleSelected(media.id)}>
        <div class="media-library__input-group media-library-content-list__checkbox">
          <label class="media-library__label" @click=${event => event.stopPropagation()}>
            <input type="checkbox" class="media-library__input-checkbox" .checked=${selected} @click=${event => event.stopPropagation()} @change=${event => { event.stopPropagation(); this.toggleSelected(media.id) }}>
            <span class="media-library__input-helper"></span>
          </label>
        </div>
        <div class="media-library-content-list__icon">
          <div
            class=${classMap({
    'media-library-content-list__icon-thumb': true,
    'media-library-content-list__icon-preview': !!previewUrl,
    'media-library-content-list__icon-etc': !previewUrl
  })}
            style=${styleMap(previewUrl ? { backgroundImage: `url(${JSON.stringify(previewUrl)})` } : {})}
          >${previewUrl ? '' : media.ext}</div>
        </div>
        <div class="media-library-content-list__content-box">
          <div class="media-library-content-list__title">
            <button type="button" class="media-library-content-list__text"
              @click=${event => {
                if (event.target === event.currentTarget && event.detail === 0) {
                  event.stopPropagation()
                  this.showDetailMedia(media.id, event.currentTarget)
                }
              }}>
              <span class="media-library-content-list__text-ellipsis">${media.title}</span>
            </button>
          </div>
          <div class="media-library-content-list__writer">
            <span class="media-library-content-list__text">${userName}</span>
          </div>
          <div class="media-library-content-list__size">
            <span class="media-library-content-list__text">${this.formatFileSize(media.file.size)}</span>
          </div>
          <div class="media-library-content-list__date">
            <span class="media-library-content-list__text">${this.formatDate(media.created_at)}</span>
          </div>
        </div>
      </li>
    `
  }

  renderPagination () {
    const paginate = this.paginate

    if (!paginate || !paginate.last) {
      return nothing
    }

    const currentPage = paginate.current || 1
    const lastPage = paginate.last || 1
    const pages = this.paginationItems(currentPage, lastPage)

    return html`
      <div class="media-library-paging">
        <ul class="media-library-paging__box media-library-paging__box--normal">
          <li class="media-library-paging-item media-library-paging-item--prev">
            <a href="#" class="media-library-paging-item" @click=${event => { event.preventDefault(); this.pageMove(currentPage - 1) }}><i class="xi-angle-left-min"></i></a>
          </li>
          ${pages.map(item => item.type === 'break'
    ? html`<li class="media-library-paging-item media-library-paging-item--disabled"><span class="media-library-paging-item">...</span></li>`
    : html`
              <li class=${classMap({ 'media-library-paging-item': true, 'media-library-paging-item--active': item.page === currentPage })}>
                <a href="#" class="media-library-paging-item" @click=${event => { event.preventDefault(); this.pageMove(item.page) }}>${item.page}</a>
              </li>
            `)}
          <li class="media-library-paging-item media-library-paging-item--next">
            <a href="#" class="media-library-paging-item" @click=${event => { event.preventDefault(); this.pageMove(currentPage + 1) }}><i class="xi-angle-right-min"></i></a>
          </li>
        </ul>
      </div>
    `
  }

  renderPathBreadcrumb () {
    if (this.indexMode !== LIST_MODE_ADMIN) {
      return nothing
    }

    return html`
      <div class="media-library-breadcrumbs">
        <h3 class="blind">${this.labels.currentFolder}</h3>
        <div class="media-library-breadcrumbs-info">
          <span class="media-library-breadcrumbs-info__image"></span>
          ${this.pathItems.map(path => html`
            <a href="#" class="media-library-breadcrumbs-info__link" @click=${event => { event.preventDefault(); this.viewFolder(path.id) }}>
              <span class="media-library-breadcrumbs-info__link-text">${path.name === '/' ? '/root' : path.name}</span>
            </a>
          `)}
        </div>
      </div>
    `
  }

  renderDetailModal () {
    const media = this.currentMedia

    if (!this.showModal || !media) {
      return nothing
    }

    const editable = !!editorMime(media)

    return html`
      <div class="media-library-layer-popup media-library-layer-popup--align-center media-library-layer-popup--media-detail"
        role="dialog" aria-modal="true" aria-label=${this.editMode ? this.labels.edit : this.labels.details}
        @keydown=${this.handleDetailKeydown} @click=${this.handleDetailBackdropClick}>
        <div class="media-library-layer-popup-content">
          <div class="media-library-layer-popup-content-inner">
            <div class="media-library-layer-popup-header">
              <h3 class="media-library-layer-popup-header__title">
                ${this.editMode ? this.labels.edit : this.labels.details}
                <span class="blind">${this.labels.popup}</span>
              </h3>
              <button @click=${() => this.closeDetailModal()} type="button" class="media-library-layer-popup__button-close">
                <span class="blind">${this.labels.closeDetails}</span>
                <span class="media-library-layer-popup__button-close-image"></span>
              </button>
              ${this.editMode ? this.renderImageEditorToolbar() : html`
                <div class="media-library-layer-popup_button-box" style="display: flex;">
                  ${editable ? html`
                    <button @click=${() => this.startEditImage()} type="button" class="media-library__button media-library__button--subtle media-library__button--icon">
                      <span class="media-library__button-icon media-library__button-icon--edit"></span>
                    </button>
                  ` : nothing}
                  <button @click=${() => { window.location.href = media.file.download_url }} type="button" class="media-library__button media-library__button--subtle media-library__button--icon">
                    <span class="media-library__button-icon media-library__button-icon--download"></span>
                  </button>
                  <button @click=${() => this.removeConfirm([media.id])} type="button" class="media-library__button media-library__button--subtle media-library__button--icon">
                    <span class="media-library__button-icon media-library__button-icon--trash"></span>
                  </button>
                  <div class="media-library-button-data">
                    <button type="button" class="media-library__button media-library__button--subtle media-library__button--icon">
                      <span class="media-library__button-icon media-library__button-icon--ellipsis"></span>
                    </button>
                    <ul class="media-library-button-data__list">
                      <li><button type="button" class="media-library-button-data__button">${this.labels.open}</button></li>
                      <li><button type="button" class="media-library-button-data__button">${this.labels.move}</button></li>
                    </ul>
                  </div>
                </div>
              `}
            </div>

            <div class="media-library-layer-popup-body">
              <div class="media-library-layer-popup-detail">
                ${this.editMode ? this.renderImageEditorBody(media) : this.renderDetailBody(media, editable)}
                ${this.editMode ? this.renderImageEditorAside(media) : this.renderDetailAside(media)}
              </div>
            </div>
          </div>
        </div>
      </div>
    `
  }

  renderDetailBody (media, editable) {
    const previewUrl = this.mediaDetailUrl(media)

    return html`
      <div class="media-library-layer-popup-detail-view">
        <div class="media-library-layer-popup-detail-view__inner">
          <button @click=${() => this.showPrevMedia()} type="button" class="media-library-layer-popup-detail-view__button-left">
            <i class="xi-angle-left-min"><span class="blind">${this.labels.previous}</span></i>
          </button>

          ${previewUrl && (editable || media.file.mime === 'image/gif' || media.ext === 'gif') ? html`
            <div class="media-library-layer-popup-detail-view__image-box">
              <img src=${previewUrl} class="media-library-layer-popup-detail-view__image" alt="">
            </div>
          ` : html`
            <div class="media-library-layer-popup-detail-view__image-box">
              <p>${media.file.clientname}</p>
            </div>
          `}

          <button @click=${() => this.showNextMedia()} type="button" class="media-library-layer-popup-detail-view__button-right">
            <i class="xi-angle-right-min"><span class="blind">${this.labels.next}</span></i>
          </button>

          ${editable ? html`
            <button @click=${() => this.startEditImage()} type="button" class="media-library-layer-popup-detail-view__button-update">${this.labels.edit}</button>
          ` : nothing}
        </div>
      </div>
    `
  }

  renderImageEditorToolbar () {
    return html`
      <div class="media-library-layer-popup_button-box" style="display: flex;">
        <div class="media-library-button-data">
          <button
            ?disabled=${!this.imageReady}
            @click=${event => this.toggleCropDropdown(event)}
            type="button"
            class="media-library__button media-library__button--subtle media-library__button--icon"
          >
            <span class="media-library__button-icon media-library__button-icon--crop"></span>
          </button>
          <ul class="media-library-button-data__list">
            <li><button @click=${() => this.startCrop('free')} type="button" class="media-library-button-data__button">${this.labels.free}</button></li>
            <li><button @click=${() => this.startCrop('original')} type="button" class="media-library-button-data__button">${this.labels.originalRatio}</button></li>
            <li><button @click=${() => this.startCrop(1)} type="button" class="media-library-button-data__button">${this.labels.square}</button></li>
            <li><button @click=${() => this.startCrop(1.777777778)} type="button" class="media-library-button-data__button">16:9</button></li>
            <li><button @click=${() => this.startCrop(1.333333333)} type="button" class="media-library-button-data__button">4:3</button></li>
            <li><button @click=${() => this.startCrop(1.5)} type="button" class="media-library-button-data__button">3:2</button></li>
          </ul>
        </div>

        ${!this.editModeCommand ? html`
          <button
            ?disabled=${!this.imageReady}
            @click=${() => this.rotateEditImage()}
            type="button"
            class="media-library__button media-library__button--subtle media-library__button--icon"
          >
            <span class="media-library__button-icon media-library__button-icon--rotation"></span>
          </button>
        ` : nothing}

        <button @click=${() => this.completeEditImage()} type="button" class="media-library__button media-library__button--subtle">${this.labels.reset}</button>
      </div>
    `
  }

  renderImageEditorBody (media) {
    const previewUrl = this.previewUrl || this.mediaDetailUrl(media)

    return html`
      <div class="media-library-layer-popup-detail-view" style="position: relative;">
        <div class="media-library-layer-popup-detail-view__inner" style="padding: 10px; padding-bottom: 60px;">
          <div class="media-library-layer-popup-detail-view__image-box" style="width: 100%;">
            <img
              id="image-preview"
              @load=${this.imageLoaded}
              src=${previewUrl}
              class="media-library-layer-popup-detail-view__image"
              style="max-width: 100%;"
              alt=""
            >
          </div>
        </div>

        ${this.editModeCommand === 'crop' ? html`
          <div class="editor-toolbar" style="position: absolute; bottom: 20px; left: 0; width: 100%; text-align: center;">
            <button @click=${() => this.completeCrop()} type="button">${this.labels.crop}</button>
          </div>
        ` : nothing}
      </div>
    `
  }

  renderImageEditorAside (media) {
    return html`
      <div class="media-library-layer-popup-detail-info">
        <div class="media-library-layer-popup-detail-info__inner">
          <div class="media-library-layer-popup-detail-info-content media-library-layer-popup-detail-info-content--edit-mode">
            ${!this.editModeCommand ? html`
              <dl>
                <dt><label for="mediaLibraryDetailImageSize">${this.labels.resize}</label></dt>
                <dd>
                  <div class="media-library-layer-popup-detail-info-content__description-box">
                    <p class="media-library-layer-popup-detail-info-content__description-text">${this.labels.resizeDescription}</p>
                    <p class="media-library-layer-popup-detail-info-content__description-text">
                      ${this.labels.originalSize}
                      <span class="media-library-layer-popup-detail-info-content__size-text">${media.file.width}x${media.file.height}</span>
                    </p>
                  </div>
                  <div class="media-library__input-group">
                    <input
                      type="text"
                      class="media-library__input-text"
                      id="mediaLibraryDetailImageSize"
                      style="width: 80px;"
                      .value=${String(this.imageWidth || '')}
                      aria-label=${this.labels.width}
                      ?disabled=${!this.imageReady}
                      @input=${event => this.updateImageSize('width', event)}
                    >
                  </div>
                  <span class="media-library-layer-popup-detail-info-content__etc-text">x</span>
                  <div class="media-library__input-group">
                    <input
                      type="text"
                      class="media-library__input-text"
                      style="width: 80px;"
                      .value=${String(this.imageHeight || '')}
                      aria-label=${this.labels.height}
                      ?disabled=${!this.imageReady}
                      @input=${event => this.updateImageSize('height', event)}
                    >
                  </div>
                  <button
                    aria-label=${this.labels.apply}
                    ?disabled=${!this.canResize}
                    @click=${() => this.applyResize()}
                    type="button"
                    class="media-library__button media-library__button--primary media-library__button--icon"
                  >
                    <span class="media-library__button-icon media-library__button-icon--check"></span>
                  </button>
                </dd>
              </dl>
            ` : nothing}

            ${this.editModeCommand === 'crop' ? html`
              <dl>
                <dt><label for="mediaLibraryDetailImageCut">${this.labels.cropImage}</label></dt>
                <dd>
                  <div class="media-library__input-group">
                    <input .value=${String(this.cropWidth || '')} type="text" class="media-library__input-text" id="mediaLibraryDetailImageCut" style="width: 80px;" disabled>
                  </div>
                  <span class="media-library-layer-popup-detail-info-content__etc-text">x</span>
                  <div class="media-library__input-group">
                    <input .value=${String(this.cropHeight || '')} type="text" class="media-library__input-text" style="width: 80px;" disabled>
                  </div>
                </dd>
              </dl>
            ` : nothing}
          </div>
        </div>
        <div class="media-library-layer-popup-detail-info-footer">
          <button @click=${() => this.completeEditImage()} type="button" class="media-library__button media-library__button--subtle">${this.labels.cancel}</button>
          <button @click=${() => this.saveEditedImage()} ?disabled=${!this.imageReady || !!this.editModeCommand} type="button" class="media-library__button media-library__button--primary">${this.labels.save}</button>
        </div>
      </div>
    `
  }

  renderDetailAside (media) {
    return html`
      <div class="media-library-layer-popup-detail-info">
        <div class="media-library-layer-popup-detail-info__inner">
          <div class="media-library-layer-popup-detail-info-file">
            <dl>
              <dt>${this.labels.filename}</dt>
              <dd>${media.file.clientname}</dd>
              <dt>${this.labels.type}</dt>
              <dd>${media.file.mime}</dd>
              <dt>${this.labels.size}</dt>
              <dd>${this.formatFileSize(media.file.size)}</dd>
              ${media.file.url ? html`
                <dt>${this.labels.url}</dt>
                <dd>
                  <div class="media-library__input-group">
                    <input @click=${event => this.urlCopy(event, media.file.url)} type="text" class="media-library__input-text" .value=${media.file.url} readonly>
                  </div>
                </dd>
              ` : nothing}
              <dt>${this.labels.uploaded}</dt>
              <dd>${this.formatDate(media.created_at)}</dd>
              ${media.file.width && media.file.height ? html`
                <dt>${this.labels.dimensions}</dt>
                <dd>${media.file.width}x${media.file.height}</dd>
              ` : nothing}
            </dl>
          </div>
          <div class="media-library-layer-popup-detail-info-content">
            <dl>
              <dt><label for="mediaLibraryDetailFileTitle">${this.labels.title}</label></dt>
              <dd>
                <div class="media-library__input-group">
                  <input type="text" class="media-library__input-text" id="mediaLibraryDetailFileTitle" placeholder=${this.labels.enterTitle} .value=${media.title || ''} @input=${event => this.updateCurrentMediaField('title', event)}>
                </div>
              </dd>
              <dt><label for="mediaLibraryDetailFileAltText">${this.labels.alt}</label></dt>
              <dd>
                <div class="media-library__input-group">
                  <input type="text" class="media-library__input-text" id="mediaLibraryDetailFileAltText" placeholder=${this.labels.enterAlt} .value=${media.alt_text || ''} @input=${event => this.updateCurrentMediaField('alt_text', event)}>
                </div>
              </dd>
              <dt><label for="mediaLibraryDetailFileCaption">${this.labels.caption}</label></dt>
              <dd>
                <div class="media-library__input-group">
                  <textarea class="media-library__textarea" id="mediaLibraryDetailFileCaption" rows="3" placeholder=${this.labels.enterCaption} .value=${media.caption || ''} @input=${event => this.updateCurrentMediaField('caption', event)}></textarea>
                </div>
              </dd>
              <dt><label for="mediaLibraryDetailFileDescription">${this.labels.description}</label></dt>
              <dd>
                <div class="media-library__input-group">
                  <input type="text" class="media-library__input-text" id="mediaLibraryDetailFileDescription" placeholder=${this.labels.enterDescription} .value=${media.description || ''} @input=${event => this.updateCurrentMediaField('description', event)}>
                </div>
              </dd>
            </dl>
          </div>
        </div>
        <div class="media-library-layer-popup-detail-info-footer">
          <button @click=${() => this.closeDetailModal()} type="button" class="media-library__button media-library__button--subtle">${this.labels.cancel}</button>
          <button @click=${() => this.saveCurrentMedia()} ?disabled=${this.saving} type="button" class="media-library__button media-library__button--primary">${this.labels.save}</button>
        </div>
      </div>
    `
  }

  renderDialog () {
    if (!this.dialog) {
      return nothing
    }

    return html`
      <div class="media-library-dialog-popup" role="dialog" aria-modal="true" @keydown=${this.handleDetailKeydown}>
        <div class="media-library-dialog-popup-table">
          <div class="media-library-dialog-popup-table-cell">
            <div class="media-library-dialog-popup-content-box">
              ${this.dialog === 'create-folder' ? this.renderCreateFolderDialog() : this.renderDeleteDialog()}
            </div>
          </div>
        </div>
      </div>
    `
  }

  renderCreateFolderDialog () {
    return html`
      <div class="media-library-dialog-popup-content">
        <div class="media-library-dialog-popup-header">
          <h3 class="media-library-dialog-popup-header__title">${this.labels.folder}</h3>
        </div>
        <div class="media-library-dialog-popup-body">
          <div class="media-library__input-group-box">
            <span class="media-library__input-group-title">
              <label for="createFolderName">${this.labels.folderName}</label>
            </span>
            <div class="media-library__input-group">
              <input id="createFolderName" type="text" class="media-library__input-text" data-media-library-folder-name>
            </div>
          </div>
        </div>
        <div class="media-library-dialog-popup-footer">
          <button @click=${() => this.closeDialog()} type="button" class="media-library__button media-library__button--subtle">${this.labels.cancel}</button>
          <button @click=${() => this.createFolder()} type="button" class="media-library__button media-library__button--subtle">${this.labels.create}</button>
        </div>
      </div>
    `
  }

  renderDeleteDialog () {
    return html`
      <div class="media-library-dialog-popup-content">
        <div class="media-library-dialog-popup-header">
          <h3 class="media-library-dialog-popup-header__title">${this.labels.deleteFile}</h3>
        </div>
        <div class="media-library-dialog-popup-body">
          <div class="media-library__input-group-box">
            <span class="media-library__input-group-title">
              <p>${this.labels.confirmDelete}<br>${this.labels.irreversible}</p>
            </span>
          </div>
        </div>
        <div class="media-library-dialog-popup-footer">
          <button @click=${() => this.closeDialog()} type="button" class="media-library__button media-library__button--subtle">${this.labels.cancel}</button>
          <button @click=${() => this.removeSelectedItems()} type="button" class="media-library__button media-library__button--subtle">${this.labels.delete}</button>
        </div>
      </div>
    `
  }
}

defineOnce('xe-media-library-lit-app', MediaLibraryLitApp)

export { store }

export function createMediaLibraryElement (options = {}) {
  const element = document.createElement('xe-media-library-lit-app')
  element.applyOptions(options)

  return element
}

function convertImageToCanvas (image, width = image.naturalWidth, height = image.naturalHeight) {
  const canvas = document.createElement('canvas')
  const context = canvas.getContext('2d')

  canvas.width = width
  canvas.height = height
  context.save()
  context.drawImage(image, 0, 0, width, height)
  context.restore()

  return canvas
}

function rotateImage (image, degree) {
  const canvas = document.createElement('canvas')
  const width = image.naturalWidth || image.width
  const height = image.naturalHeight || image.height
  const context = canvas.getContext('2d')

  canvas.width = height
  canvas.height = width
  context.save()
  context.translate(canvas.width / 2, canvas.height / 2)
  context.rotate((degree * Math.PI) / 180)
  context.drawImage(image, -width / 2, -height / 2)
  context.restore()

  return canvas
}

function editorMime (media) {
  // Canvas cannot encode GIF. Prefer the retained extension over stale MIME metadata.
  switch ((media.ext || '').toLowerCase()) {
    case 'png': return 'image/png'
    case 'jpg':
    case 'jpe':
    case 'jpeg': return 'image/jpeg'
    case '': return ['image/png', 'image/jpeg'].includes(media.file.mime) ? media.file.mime : null
    default: return null
  }
}
