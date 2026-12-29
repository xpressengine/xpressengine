import $ from 'jquery'
import moment from 'moment'
import filesize from 'filesize'
import Cropper from 'cropperjs'
import { LitElement, html, nothing } from 'lit'
import { classMap } from 'lit/directives/class-map.js'
import { styleMap } from 'lit/directives/style-map.js'
import store from './store'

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
    this.showModal = false
    this.dialog = null
    this.deleteTargetIds = null
    this.user = { id: null, rating: 'guest' }
    this.orderTarget = 1
    this.orderType = 'up'
    this.searchKeyword = ''
    this.selected = null
    this.imageReady = false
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
    this.refreshFromStore()
    this.unsubscribeMutation = store.subscribe((mutation) => {
      if (mutation.type === 'media/SET_FILTER') {
        this.clearSelectedMedia()
      }

      this.refreshFromStore()
    })
    this.unsubscribeAction = store.subscribeAction({ after: () => this.refreshFromStore() })
  }

  firstUpdated () {
    this.bindMobilePanelEvents()
  }

  updated (changedProperties) {
    if (changedProperties.has('renderMode')) {
      this.bindMobilePanelEvents()
    }
  }

  bindMobilePanelEvents () {
    const $mediaLibrary = $(this).find('.media-library')

    $mediaLibrary.off('hide.mobilePanel.lit')
    $mediaLibrary.off('click.mediaLibraryDimmed')

    $mediaLibrary.on('hide.mobilePanel.lit', function () {
      $mediaLibrary.find('.media-library-dimmed').hide()
    })

    $mediaLibrary.on('click.mediaLibraryDimmed', '.media-library-dimmed', function () {
      $mediaLibrary.trigger('hide.mobilePanel')
    })
  }

  disconnectedCallback () {
    super.disconnectedCallback()
    this.completeEditImage()

    if (this.unsubscribeMutation) {
      this.unsubscribeMutation()
    }

    if (this.unsubscribeAction) {
      this.unsubscribeAction()
    }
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

    this.headerTitle = this.listMode === LIST_MODE_ADMIN ? 'Main Assets' : '내 최근 파일'
    store.commit('media/SET_LIST_MODE', this.listMode)

    let optionsApplied = Promise.resolve()

    if (listModeChanged) {
      if (importModeChanged) {
        store.commit('media/SET_IMPORT_MODE', this.importMode)
      }

      optionsApplied = optionsApplied.then(() => store.dispatch('media/changeListMode', this.listMode))
    } else if (importModeChanged) {
      optionsApplied = optionsApplied.then(() => store.dispatch('media/changeImportMode', this.importMode))
    } else {
      optionsApplied = optionsApplied.then(() => {
        store.commit('media/SET_IMPORT_MODE', this.importMode)
        if (this.hasLoaded) {
          return store.dispatch('media/loadData', store.state.media.filter)
        }
      })
    }

    this.requestUpdate()

    return optionsApplied
  }

  loadData () {
    return Promise.all([window.XE.Router, window.XE.Lang]).then(() => {
      return store.dispatch('media/loadData', { fileFilter: this.importMode })
    }).then(() => {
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

  viewMyFiles (subject) {
    this.listMode = LIST_MODE_USER
    this.headerTitle = subject
    return store.dispatch('media/changeListMode', LIST_MODE_USER)
  }

  viewDisk (disk, subject) {
    this.listMode = LIST_MODE_ADMIN
    this.headerTitle = subject
    return store.dispatch('media/changeListMode', LIST_MODE_ADMIN)
  }

  viewFolder (folderId) {
    return store.dispatch('media/viewFolder', folderId)
  }

  viewParentFolder () {
    const parentFolder = store.getters['media/parentFolder']

    if (parentFolder && parentFolder.id) {
      return store.dispatch('media/viewFolder', parentFolder.id)
    }
  }

  pageMove (page) {
    const paginate = this.paginate

    if (!paginate || !paginate.last) {
      return
    }

    const nextPage = Math.max(1, Math.min(page, paginate.last))
    return store.dispatch('media/setFilter', { filter: { file_page: nextPage } })
  }

  search () {
    const keyword = this.searchKeyword.trim()
    if (keyword) {
      this.searchKeyword = keyword
      return store.dispatch('media/setFilter', { filter: { keyword, page: 1, file_page: 1 } })
    }
    if (this.filterKeyword) return this.clearSearch()
    this.querySelector('.media-library__search').classList.add('search-open')
  }

  clearSearch () {
    this.searchKeyword = ''
    this.querySelector('.media-library__search').classList.remove('search-open')
    return store.dispatch('media/setFilter', { filter: { keyword: null, page: 1, file_page: 1 } })
  }

  changeListType (type = null) {
    if (type) {
      this.listType = type
      return
    }

    this.listType = this.listType === 'list' ? 'card' : 'list'
  }

  toggleAttachArea () {
    $(this).find('.media-library').trigger('hide.mobilePanel')
    $(this).find('.media-library-upload').toggleClass('active')
  }

  showMobileUploadPanel () {
    const $panel = $(this).find('.media-library__button-group--state-upload')
    $panel.addClass('open')
    $(this).find('.media-library-dimmed').show()
    $(this).find('.media-library').one('hide.mobilePanel', () => $panel.removeClass('open'))
  }

  openCreateFolderDialog () {
    $(this).find('.media-library').trigger('hide.mobilePanel')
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
      return store.dispatch('media/loadData', { folder_id: response.data[0].parent_id })
    })
  }

  removeConfirm (targetIds = null) {
    this.deleteTargetIds = targetIds ? (Array.isArray(targetIds) ? targetIds : [targetIds]) : null
    this.dialog = 'delete-file'
  }

  closeDialog () {
    this.dialog = null
    this.deleteTargetIds = null
  }

  deleteMedia (id) {
    return this.dropMedia([id]).then(() => {
      store.dispatch('media/deleteMedia', id)
      window.XE.toast('success', '삭제했습니다.')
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
    })
  }

  dropMedia (targetIds) {
    return window.XE.delete('media_library.drop', { target_ids: targetIds })
  }

  showDetailMedia (id) {
    const media = store.getters['media/media'](id)

    if (!media) {
      return
    }

    this.completeEditImage()
    this.currentMedia = media
    this.showModal = true
  }

  closeDetailModal () {
    this.completeEditImage()
    this.currentMedia = null
    this.showModal = false
  }

  hideDetailMedia () {
    this.closeDetailModal()
  }

  closeModal () {
    $('#media-manager-modal-container').hide()
  }

  showPrevMedia () {
    if (this.currentMedia && this.currentMedia.id) {
      const media = store.getters['media/prevMedia'](this.currentMedia.id)

      if (media) {
        this.currentMedia = media
      }
    }
  }

  showNextMedia () {
    if (this.currentMedia && this.currentMedia.id) {
      const media = store.getters['media/nextMedia'](this.currentMedia.id)

      if (media) {
        this.currentMedia = media
      }
    }
  }

  saveCurrentMedia () {
    const media = this.currentMedia

    if (!media) {
      return Promise.resolve()
    }

    return window.XE.put(['media_library.update_file', { mediaLibraryFileId: media.id }], {
      file_id: media.id,
      title: media.title,
      caption: media.caption,
      alt_text: media.alt_text,
      description: media.description
    }).then((response) => {
      window.XE.toast('success', response.data.message)
    })
  }

  startEditImage () {
    if (!this.currentMedia) {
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

  saveEditedImage () {
    if (!this.imageReady || this.editModeCommand) return
    const session = this.editorSession
    const media = this.currentMedia
    const canvas = convertImageToCanvas(this.querySelector('#image-preview'))
    const formData = new FormData()
    formData.append('file', dataURItoBlob(canvas.toDataURL('image/jpeg')), 'test.jpg')
    this.imageReady = false
    return window.XE.Request.axiosInstance.request({
      url: window.XE.route('media_library.modify_file', { mediaLibraryFileId: media.id }),
      data: formData,
      method: 'post',
      headers: {
        'X-CSRF-TOKEN': window.XE.options.userToken,
        'Content-Type': 'multipart/form-data'
      }
    }).then(() => {
      if (session !== this.editorSession) return
      if (this.previewUrl) {
        const data = {
          file: { ...media.file, width: canvas.width, height: canvas.height },
          objectURL: this.previewUrl
        }
        this.previewUrl = null
        if (media.objectURL) URL.revokeObjectURL(media.objectURL)
        this.currentMedia = { ...media, ...data }
        store.dispatch('media/replaceMedia', { id: media.id, data })
      }
      this.completeEditImage()
      window.XE.toast('success', '저장했습니다.')
    }).finally(() => {
      if (session === this.editorSession) this.imageReady = true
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

  mediaPreviewUrl (media) {
    if (media.objectURL) {
      return media.objectURL
    }

    if (media.file && typeof media.file.thumbnail_url !== 'undefined') {
      return media.file.thumbnail_url
    }

    if (media.file && typeof media.file.url !== 'undefined') {
      return media.file.url
    }

    return null
  }

  mediaDetailUrl (media) {
    if (media.objectURL) {
      return media.objectURL
    }

    return media.file && media.file.url ? media.file.url : this.mediaPreviewUrl(media)
  }

  formatFileSize (size) {
    return filesize(size || 0)
  }

  formatDate (date) {
    return date ? moment(date).format('L') : ''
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

    this.currentMedia = {
      ...this.currentMedia,
      [field]: event.target.value
    }
    store.dispatch('media/replaceMedia', {
      id: this.currentMedia.id,
      data: { [field]: event.target.value }
    })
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
            <h3 class="blind">미디어 라이브러리</h3>
          </div>
          <div class="media-library-layer-popup-body">
            ${this.renderMainContainer()}
          </div>
          <div class="media-library-layer-popup-footer">
            <button @click=${() => this.closeModal()} type="button" class="media-library__button media-library__button--subtle">닫기</button>
            <button @click=${() => this.importMedia()} type="button" class="media-library__button media-library__button--primary">삽입</button>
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
            <span class="update-message">여기에 선택한 파일을 드래그해 업로드 하거나 파일을 선택하세요.</span>
            <br>
            <div class="media-library__button media-library__button--primary fileinput-button">
              파일선택
              <input type="file" name="file" multiple class="form-control--file">
            </div>
          </form>
        </div>

        <div class="media-library-box">
          ${this.user && this.user.rating === 'super' ? this.renderDiskList() : nothing}
          ${this.renderMediaList()}
        </div>

        <div class="media-library-dimmed" style="display: none;"></div>
      </div>
    `
  }

  renderDiskList () {
    return html`
      <div class="media-library-aside">
        <div class="media-library-aside-inner">
          <h3 class="media-library-aside__title">저장소</h3>
          <div class="media-library-aside__content">
            <ul class="media-library-aside__list">
              <li class=${classMap({ on: this.listMode === LIST_MODE_ADMIN })}>
                <button type="button" @click=${() => this.viewDisk('media', 'Main Assets')} class="media-library-aside__button">Main Assets</button>
              </li>
            </ul>
            <hr>
            <ul class="media-library-aside__list">
              <li class=${classMap({ on: this.listMode === LIST_MODE_USER })}>
                <button type="button" @click=${() => this.viewMyFiles('내 최근 파일')} class="media-library-aside__button">내 최근 파일</button>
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
        <div class="media-library-content" style="display: block;">
          <h3 class="blind">파일정보 리스트형, 카드형</h3>
          <div class="media-library-content__${this.listType}-type">
            <div class="media-library-content-header">
              <div class="media-library-content-header__title">
                <button type="button" class="media-library-content-header__button">제목 <span class="media-library-sort-arrow"><span class="blind">정렬 화살표</span></span></button>
              </div>
              <div class="media-library-content-header__writer">
                <button type="button" class="media-library-content-header__button">글쓴이 <span class="media-library-sort-arrow"><span class="blind">정렬 화살표</span></span></button>
              </div>
              <div class="media-library-content-header__size">
                <button type="button" class="media-library-content-header__button">파일 크기 <span class="media-library-sort-arrow"><span class="blind">정렬 화살표</span></span></button>
              </div>
              <div class="media-library-content-header__date">
                <button type="button" class="media-library-content-header__button">날짜 <span class="media-library-sort-arrow"><span class="blind">정렬 화살표</span></span></button>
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
                  ${this.filterKeyword ? '검색 결과가 없습니다.' : '등록된 파일이나 폴더가 없습니다.'}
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
              placeholder="미디어 검색..."
            >
            <button type="button" class="media-library__button-text-remove" aria-label="검색어 지우기"
              style=${styleMap({ display: this.searchKeyword ? 'block' : 'none' })}
              @click=${() => this.clearSearch()}></button>
          </div>
          <button @click=${() => this.search()} type="button" class="media-library__button media-library__button-icon media-library__button-icon--search">
            <i class="xi-search"></i>
          </button>
          <button @click=${() => this.clearSearch()} type="button" class="media-library__button media-library__button-search-cancel">취소</button>
        </div>

        ${this.selectedMedia && this.selectedMedia.length ? html`
          <div class="media-library-header__button-box media-library-header__button-box--state-item-check open">
            <div class="media-library-header__button-box-inner">
              <button @click=${() => this.removeConfirm()} type="button" class="media-library__button media-library__button--danger">
                <span class="media-library__icon media-library__icon-delete"></span>
                삭제
              </button>
              <div class="media-library__button-group">
                <button type="button" @click=${() => this.clearSelectedMedia()} class="media-library__button media-library__button--default">
                  <span class="media-library__icon media-library__icon-deselect"></span>
                  선택해제
                </button>
              </div>
            </div>
          </div>
        ` : nothing}

        <div class="media-library__button-group-radio">
          <button type="button" class=${classMap({ 'media-library__button': true, 'media-library__button-icon': true, 'button-selected': this.listType === 'card' })} @click=${() => this.changeListType()}>
            <i class="xi-view-module"></i>
          </button>
          <button type="button" class=${classMap({ 'media-library__button': true, 'media-library__button-icon': true, 'button-selected': this.listType === 'list' })} @click=${() => this.changeListType()}>
            <i class="xi-view-list"></i>
          </button>
        </div>

        <div class="media-library__button-group media-library__button-group--state-upload">
          <div class="media-library__button-group-inner">
            ${this.indexMode === LIST_MODE_ADMIN ? html`
              <button @click=${() => this.openCreateFolderDialog()} type="button" class="media-library__button media-library__button--default">
                <i class="xi-folder-o"></i>
                새폴더
              </button>
            ` : nothing}
            ${this.renderMode !== 'modal' ? html`
              <button @click=${() => this.toggleAttachArea()} type="button" class="media-library__button media-library__button--default">
                <i class="xi-upload"></i>
                업로드
              </button>
            ` : nothing}
          </div>
        </div>

        <button @click=${() => this.showMobileUploadPanel()} type="button" class="media-library-header-mobile-upload-button open">
          <span class="blind">모바일 화면 새폴더, 업로드 팝업 노출</span>
        </button>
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
            <span class="media-library-content-list__text">${folder.file_count} 개</span>
          </div>
          <div class="media-library-content-list__date">
            <span class="media-library-content-list__text">${folder.created_at}</span>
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
      <li class=${classMap({ active: selected })} @dblclick=${() => this.showDetailMedia(media.id)} @click=${() => this.toggleSelected(media.id)}>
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
            <button type="button" class="media-library-content-list__text">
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
            <span class="media-library-content-list__text">${this.formatDate(media.updated_at)}</span>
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
        <h3 class="blind">현재 폴더 정보</h3>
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

    const editable = ['image/gif', 'image/png', 'image/jpeg'].includes(media.file.mime) ||
      ['gif', 'png', 'jpeg', 'jpg'].includes(media.ext)

    return html`
      <div class="media-library-layer-popup media-library-layer-popup--align-center media-library-layer-popup--media-detail">
        <div class="media-library-layer-popup-content">
          <div class="media-library-layer-popup-content-inner">
            <div class="media-library-layer-popup-header">
              <h3 class="media-library-layer-popup-header__title">
                ${this.editMode ? '이미지 편집' : '파일 상세정보'}
                <span class="blind">레이어 팝업</span>
              </h3>
              <button @click=${() => this.closeDetailModal()} type="button" class="media-library-layer-popup__button-close">
                <span class="blind">파일 상세정보 레이어 팝업 닫기</span>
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
                      <li><button type="button" class="media-library-button-data__button">새 창에서 열기</button></li>
                      <li><button type="button" class="media-library-button-data__button">이동</button></li>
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
            <i class="xi-angle-left-min"><span class="blind">이전 파일 보기</span></i>
          </button>

          ${editable && previewUrl ? html`
            <div class="media-library-layer-popup-detail-view__image-box">
              <img src=${previewUrl} class="media-library-layer-popup-detail-view__image" alt="">
            </div>
          ` : html`
            <div class="media-library-layer-popup-detail-view__image-box">
              <p>${media.file.clientname}</p>
            </div>
          `}

          <button @click=${() => this.showNextMedia()} type="button" class="media-library-layer-popup-detail-view__button-right">
            <i class="xi-angle-right-min"><span class="blind">다음 파일 보기</span></i>
          </button>

          ${editable ? html`
            <button @click=${() => this.startEditImage()} type="button" class="media-library-layer-popup-detail-view__button-update">이미지 편집</button>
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
            <li><button @click=${() => this.startCrop('free')} type="button" class="media-library-button-data__button">임의</button></li>
            <li><button @click=${() => this.startCrop('original')} type="button" class="media-library-button-data__button">원본 비율</button></li>
            <li><button @click=${() => this.startCrop(1)} type="button" class="media-library-button-data__button">정사각형</button></li>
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

        <button @click=${() => this.completeEditImage()} type="button" class="media-library__button media-library__button--subtle">재설정</button>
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
            <button @click=${() => this.completeCrop()} type="button">자르기</button>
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
                <dt><label for="mediaLibraryDetailImageSize">이미지 크기 조정</label></dt>
                <dd>
                  <div class="media-library-layer-popup-detail-info-content__description-box">
                    <p class="media-library-layer-popup-detail-info-content__description-text">원본 이미지를 비율대로 크기를 줄일 수 있습니다.</p>
                    <p class="media-library-layer-popup-detail-info-content__description-text">
                      원본크기 :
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
                      aria-label="너비"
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
                      aria-label="높이"
                      ?disabled=${!this.imageReady}
                      @input=${event => this.updateImageSize('height', event)}
                    >
                  </div>
                  <button
                    aria-label="크기 적용"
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
                <dt><label for="mediaLibraryDetailImageCut">이미지 자르기</label></dt>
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
          <button @click=${() => this.completeEditImage()} type="button" class="media-library__button media-library__button--subtle">취소</button>
          <button @click=${() => this.saveEditedImage()} ?disabled=${!this.imageReady || !!this.editModeCommand} type="button" class="media-library__button media-library__button--primary">저장하기</button>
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
              <dt>파일명</dt>
              <dd>${media.file.clientname}</dd>
              <dt>파일 형식</dt>
              <dd>${media.file.mime}</dd>
              <dt>파일 크기</dt>
              <dd>${this.formatFileSize(media.file.size)}</dd>
              ${media.file.url ? html`
                <dt>파일 URL</dt>
                <dd>
                  <div class="media-library__input-group">
                    <input @click=${event => this.urlCopy(event, media.file.url)} type="text" class="media-library__input-text" .value=${media.file.url} readonly>
                  </div>
                </dd>
              ` : nothing}
              <dt>업로드 날짜</dt>
              <dd>${media.created_at}</dd>
              ${media.file.width && media.file.height ? html`
                <dt>규격</dt>
                <dd>${media.file.width}x${media.file.height}</dd>
              ` : nothing}
            </dl>
          </div>
          <div class="media-library-layer-popup-detail-info-content">
            <dl>
              <dt><label for="mediaLibraryDetailFileTitle">제목</label></dt>
              <dd>
                <div class="media-library__input-group">
                  <input type="text" class="media-library__input-text" id="mediaLibraryDetailFileTitle" placeholder="제목 입력..." .value=${media.title || ''} @input=${event => this.updateCurrentMediaField('title', event)}>
                </div>
              </dd>
              <dt><label for="mediaLibraryDetailFileAltText">대체 텍스트</label></dt>
              <dd>
                <div class="media-library__input-group">
                  <input type="text" class="media-library__input-text" id="mediaLibraryDetailFileAltText" placeholder="대체 텍스트 입력..." .value=${media.alt_text || ''} @input=${event => this.updateCurrentMediaField('alt_text', event)}>
                </div>
              </dd>
              <dt><label for="mediaLibraryDetailFileCaption">캡션</label></dt>
              <dd>
                <div class="media-library__input-group">
                  <textarea class="media-library__textarea" id="mediaLibraryDetailFileCaption" rows="3" placeholder="캡션 입력..." .value=${media.caption || ''} @input=${event => this.updateCurrentMediaField('caption', event)}></textarea>
                </div>
              </dd>
              <dt><label for="mediaLibraryDetailFileDescription">설명</label></dt>
              <dd>
                <div class="media-library__input-group">
                  <input type="text" class="media-library__input-text" id="mediaLibraryDetailFileDescription" placeholder="설명 입력..." .value=${media.description || ''} @input=${event => this.updateCurrentMediaField('description', event)}>
                </div>
              </dd>
            </dl>
          </div>
        </div>
        <div class="media-library-layer-popup-detail-info-footer">
          <button @click=${() => this.closeDetailModal()} type="button" class="media-library__button media-library__button--subtle">취소</button>
          <button @click=${() => this.saveCurrentMedia()} type="button" class="media-library__button media-library__button--primary">저장하기</button>
        </div>
      </div>
    `
  }

  renderDialog () {
    if (!this.dialog) {
      return nothing
    }

    return html`
      <div class="media-library-dialog-popup">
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
          <h3 class="media-library-dialog-popup-header__title">새 폴더</h3>
        </div>
        <div class="media-library-dialog-popup-body">
          <div class="media-library__input-group-box">
            <span class="media-library__input-group-title">
              <label for="createFolderName">폴더 이름</label>
            </span>
            <div class="media-library__input-group">
              <input id="createFolderName" type="text" class="media-library__input-text" data-media-library-folder-name>
            </div>
          </div>
        </div>
        <div class="media-library-dialog-popup-footer">
          <button @click=${() => this.closeDialog()} type="button" class="media-library__button media-library__button--subtle">취소</button>
          <button @click=${() => this.createFolder()} type="button" class="media-library__button media-library__button--subtle">만들기</button>
        </div>
      </div>
    `
  }

  renderDeleteDialog () {
    return html`
      <div class="media-library-dialog-popup-content">
        <div class="media-library-dialog-popup-header">
          <h3 class="media-library-dialog-popup-header__title">파일 삭제</h3>
        </div>
        <div class="media-library-dialog-popup-body">
          <div class="media-library__input-group-box">
            <span class="media-library__input-group-title">
              <p>파일을 삭제하시겠습니까?<br>삭제한 파일은 복구할 수 없습니다.</p>
            </span>
          </div>
        </div>
        <div class="media-library-dialog-popup-footer">
          <button @click=${() => this.closeDialog()} type="button" class="media-library__button media-library__button--subtle">취소</button>
          <button @click=${() => this.removeSelectedItems()} type="button" class="media-library__button media-library__button--subtle">삭제</button>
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

function dataURItoBlob (dataURI) {
  const byteString = atob(dataURI.split(',')[1])
  const mimeString = dataURI.split(',')[0].split(':')[1].split(';')[0]
  const ab = new ArrayBuffer(byteString.length)
  const ia = new Uint8Array(ab)

  for (let i = 0; i < byteString.length; i += 1) {
    ia[i] = byteString.charCodeAt(i)
  }

  return new Blob([ab], { type: mimeString })
}
