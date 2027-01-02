import $ from 'jquery'
import App from 'xe/app'
import { parseResponseData, extractErrorMessage } from 'xe/request'
import { LIST_MODE_ADMIN } from './store'
import { createMediaLibraryElement, store } from './lit/app'
import { loadMedia } from './lit/store'

const chunkSize = 1024 * 1024

function submitUpload(event, data) {
  if (data.files[0].size > chunkSize && window.crypto && window.crypto.getRandomValues) {
    const bytes = window.crypto.getRandomValues(new Uint8Array(16))
    const id = Array.from(bytes, byte => ('0' + byte.toString(16)).slice(-2)).join('')
    data.maxChunkSize = chunkSize
    data.headers = { ...data.headers, 'X-XE-Upload-Id': id }
    if (typeof data.formData === 'function') data.formData = data.formData(data.form)
    data.submit().fail((xhr, status) => {
      if (status === 'abort') {
        window.XE.ajax({
          url: window.XE.route('media_library.upload'),
          type: 'POST',
          data: { _token: window.XE.options.userToken },
          headers: { 'X-XE-Upload-Id': id, 'X-XE-Upload-Cancel': '1' }
        })
      }
    })
  } else {
    data.submit()
  }
}

/**
* @class 미디어 매니저
* @extends App
*/
class MediaLibrary extends App {
  constructor() {
    super()

    this.componentBooted = false
    this.componentAppInstance = null
  }

  static appName() {
    return 'MediaLibrary'
  }

  boot(XE, config) {
    if (this.booted()) {
      return Promise.resolve(this)
    }

    return super.boot(XE)
  }

  async _componentBoot(options = {}) {
    if (this.componentBooted) {
      this.componentAppInstance.clearSelectedMedia()
      await this.componentAppInstance.applyOptions(options)
      if (!this.componentAppInstance.hasLoaded) await this.componentAppInstance.loadData()
    } else {
      if (!$('#media-library').length) {
        $('body').append('<div id="media-library">')
      }
      this.$$xe.DynamicLoadManager.cssLoad('/assets/core/media_library/css/media-library.css')
      this.componentAppInstance = createMediaLibraryElement({
        listMode: LIST_MODE_ADMIN,
        ...options
      })
      $('#media-library').empty().append(this.componentAppInstance)
      this.componentBooted = true
      await this.componentAppInstance.loadData()
    }

    await this.componentAppInstance.updateComplete
    this.setupComponentDropzone()
    return this.componentAppInstance
  }

  /**
  * 페이지 내 대상 Element에 UI 출력
  * @returns {Promise}
  */
  show(options = {}) {
    return this._componentBoot({
      renderMode: 'inline',
      listMode: LIST_MODE_ADMIN,
      ...options
    })
  }

  /**
  * 팝업 UI로 열기
  * @returns {Promise}
  */
  open(options = {}) {
    var config = {
      renderMode: 'modal',
      ...options
    }
    return this._componentBoot(config).then(instance => {
      if (instance.renderMode === 'modal') {
        $('#media-manager-modal-container').show()
        $('#media-manager-modal-container').find('.media-library-upload').addClass('active')
      }
      return instance
    })
  }

  setupComponentDropzone() {
    if (!this.componentAppInstance || this.componentAppInstance.renderMode === 'widget') return
    const $input = $('.media-library .form-control--file')
    if (!$input.length || $input.data('xeMediaLibraryDropzoneBound')) return
    $input.data('xeMediaLibraryDropzoneBound', true)
    this.setupDropzone($input, { dropZone: $('.media-library') })
  }

  createUploader($el, data, options) {
    var that = this
    var formData = $.extend({ _token: window.XE.options.userToken }, data)
    // FormData에서 null이 문자열 'null'로 바뀌면 서버가 인스턴스 권한을 검사한다.
    if (formData.instance_id == null) formData.instance_id = ''

    $(function () {
      var setup = {
        url: window.XE.route('media_library.upload'),
        dataType: 'json',
        sequentialUploads: true,
        formData: formData,
        progressall: function (e, data) {
          if (data.loaded === data.total) {
            that.$$emit('done.progress.editor', { data })
          } else {
            that.$$emit('update.progress.editor', { data })
          }
        },
        add: submitUpload,
        done: function (e, data) {
          $($el.prevObject[0]).trigger('done.upload.editor', {
            file: data.result[0],
            form: data.form,
            target: $el.prevObject[0]
          })
          // @deprecated
          that.$$emit('done.upload.editor', {
            file: data.result[0],
            form: data.form
          })
        },
        fail: function (e, data) {
          const xhr = data.jqXHR || {}
          window.XE.toast(
            'danger',
            extractErrorMessage(
              parseResponseData(xhr),
              xhr.status,
              xhr.statusText,
              data.errorThrown
            )
          )
          that.$$emit('done.progress.editor', { data })
        }
      }

      setup = { ...setup, ...options }

      if (typeof $.fn.fileupload !== 'undefined') {
        $el.fileupload(setup)
      } else {
        console.error('파일 업로더가 초기화되지 않음')
      }
    })
  }

  setupDropzone($el, options) {
    var that = this
    var $dropZone = $('.media-library')
    const getCurrentFolderId = () => {
      const folder = store.getters['media/currentFolder']
      return folder ? folder.id : null
    }
    $(function () {
      var setup = {
        url: window.XE.route('media_library.upload'),
        dataType: 'json',
        sequentialUploads: true,
        formData: () => {
          return [
            {
              name: '_token',
              value: window.XE.options.userToken
            },
            {
              name: 'folder_id',
              value: getCurrentFolderId()
            }
          ]
        },
        progressall: function (e, data) {
          if (data.loaded === data.total) {
            that.$$emit('done.progress', { data })
          } else {
            that.$$emit('update.progress', { data })
          }
        },
        add: submitUpload,
        done: function (e, data) {
          $.each(data.result.files, function (index, file) {
            $('<p/>').text(file.name).appendTo(document.body)
            window.XE.MediaLibrary.$$emit('media.uploaded', file)
          })
          loadMedia('refreshData').then(loaded => {
            if (!loaded) return
            const media = store.getters['media/media'](data.result[0].id)
            if (media) window.XE.MediaLibrary.$$emit('media.uploaded', media)
          })
          that.$$emit('done.upload', data.result[0])
        },
        fail: function (e, data) {
          const xhr = data.jqXHR || {}
          window.XE.toast(
            'danger',
            extractErrorMessage(
              parseResponseData(xhr),
              xhr.status,
              xhr.statusText,
              data.errorThrown
            )
          )
          that.$$emit('done.progress', { data })
        },
        dropZone: $dropZone,
        dragover: function () {
          that.$$emit('on.dropzone')
        },
        dragleave: function () {
          that.$$emit('off.dropzone')
        },
        drop: function () {
          that.$$emit('off.dropzone')
        }
      }

      that.$$on('on.dropzone', function () {
        $dropZone.addClass('dropzone--active')
      })
      that.$$on('off.dropzone', function () {
        $dropZone.removeClass('dropzone--active')
      })

      $.extend(setup, options)

      if (typeof $.fn.fileupload !== 'undefined') {
        $el.fileupload(setup)
      } else {
        console.error('파일 업로더가 없음')
      }
    })
  }
}

export default MediaLibrary
