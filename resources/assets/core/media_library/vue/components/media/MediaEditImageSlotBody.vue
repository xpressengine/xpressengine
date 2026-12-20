<template>
  <div class="media-library-layer-popup-detail-view" style="position: relative;">
    <div
      class="media-library-layer-popup-detail-view__inner"
      style="padding: 10px; padding-bottom: 60px;"
    >
      <div class="media-library-layer-popup-detail-view__image-box" style="width: 100%;">
        <img
          ref="image"
          id="image-preview"
          :src="srcUrl"
          @load="imageLoaded"
          class="media-library-layer-popup-detail-view__image"
          style="max-width: 100%;"
        />
      </div>
    </div>

    <div
      v-if="modeCommand"
      class="editor-toolbar"
      style="position: absolute; bottom: 20px; left: 0; width: 100%; text-align: center;"
    >
      <div v-if="modeCommand === 'crop'">
        <button @click="completeCrop" type="button">자르기</button>
      </div>
    </div>
  </div>
</template>

<script>
import Cropper from 'cropperjs'
import EventBus from '../eventBus'

export default {
  props: ['media'],
  data: function () {
    return {
      modeCommand: null,
      srcUrl: null,
      editorClosed: false
    }
  },
  methods: {
    imageLoaded() {
      const image = this.$refs.image
      EventBus.$emit('photoeditor.image.change', {
        command: 'resize',
        width: image.naturalWidth,
        height: image.naturalHeight
      })
    },
    resizeImage({ width, height }) {
      const canvas = convertImageToCanvas(this.$refs.image, width, height)
      EventBus.$emit('photoeditor.image.change', { command: 'loading' })
      canvas.toBlob(blob => {
        if (this.editorClosed) return
        const objectURL = URL.createObjectURL(blob)
        this.$store.dispatch('media/replaceMedia', {
          id: this.media.id,
          data: { objectURL }
        })
        this.srcUrl = objectURL
      })
    },
    setMode(mode) {
      EventBus.$emit('photoeditor.setMode', mode)
    },
    completeCrop() {
      EventBus.$emit('photoeditor.image.change', { command: 'loading' })
      this.cropper.getCroppedCanvas().toBlob(blob => {
        const objectURL = URL.createObjectURL(blob)

        this.$store.dispatch('media/replaceMedia', {
          id: this.$props.media.id,
          data: {
            objectURL
          }
        })

        this.srcUrl = objectURL

        this.cropper.destroy()
        this.cropper = null
        this.modeCommand = null
      })

      EventBus.$emit('photoeditor.modeCommand', {
        command: null
      })
    },
    enableCrop() {
      this.modeCommand = 'crop'
      EventBus.$emit('photoeditor.modeCommand', {
        command: 'crop'
      })

      if (this.cropper) {
        return
      }

      const that = this
      const image = document.getElementById('image-preview')

      this.cropper = new Cropper(image, {
        viewMode: 2,
        dragMode: 'move',
        zoomable: false,
        autoCropArea: 1,
        ready() {
          that.aspectRatio = this.naturalWidth / this.naturalHeight
          that.zoomRatio = this.width / this.naturalWidth
        },
        zoom(event) {
          that.zoomRatio = event.detail.ratio
        },
        crop(event) {
          const cropData = event.detail

          EventBus.$emit('photoeditor.image.change', {
            command: 'crop',
            width: Math.round(cropData.width),
            height: Math.round(cropData.height),
            left: Math.round(cropData.x),
            top: Math.round(cropData.y)
          })
        }
      })
    }
  },
  mounted: function () {
    this.srcUrl = this.thumbnailUrl
    const that = this
    const image = this.$refs.image
    this.cropper = null

    window.cropper = this.cropper

    this.editorListeners = {}
    const on = (event, listener) => {
      this.editorListeners[event] = listener
      EventBus.$on(event, listener)
    }
    on('photoeditor.resize', this.resizeImage)

    on('photoeditor.setMode', function (mode) {
      if (mode === 'crop') {
        that.cropper.enable()
      } else if (mode === 'resize') {
        that.cropper.destroy()
      }
    })

    on('photoeditor.cropper.crop', payload => {
      this.enableCrop()

      let cropboxRatio = NaN
      const imageData = this.cropper.getImageData()
      const width = imageData.naturalWidth * this.zoomRatio
      const height = imageData.naturalHeight * this.zoomRatio * payload.ratio

      if (payload.ratio === 'original') {
        cropboxRatio = this.aspectRatio
      } else if (payload.ratio === 'free') {
        cropboxRatio = NaN
      } else if (payload.ratio) {
        cropboxRatio = payload.ratio
      }
      this.cropper.setAspectRatio(cropboxRatio)
      this.cropper.crop()
    })

    on('photoeditor.form.change', function (payload) {
      this.enableCrop()

      let width = payload.width || null
      let height = payload.height || null

      if (width) {
        width = width * that.zoomRatio
      }

      if (height) {
        height = height * that.zoomRatio
      }

      that.cropper.setCropBoxData({
        width: width || null,
        height: height || null,
        left: payload.left || null,
        top: payload.top || null
      })
    })

    on('photoeditor.cropper.setDragMode', function (mode) {
      that.cropper.setDragMode(mode)
    })

    on('photoeditor.cropper.rotate', function (degree) {
      const canvas = rotateImage(image, degree)
      EventBus.$emit('photoeditor.image.change', { command: 'loading' })

      canvas.toBlob(blob => {
        const objectURL = URL.createObjectURL(blob)
        that.srcUrl = objectURL
      })
    })

    on('photoeditor.saveImage', () => {
      const canvas = convertImageToCanvas(document.getElementById('image-preview'))
      const dataUrl = canvas.toDataURL('image/jpeg')
      const blob = dataURItoBlob(dataUrl)
      blob.name = 'test.jpg'

      let formData = new FormData()
      formData.append('file', blob, 'test.jpg')

      XE.Request.axiosInstance
        .request({
          url: window.XE.route('media_library.modify_file', {
            mediaLibraryFileId: this.$props.media.id
          }),
          data: formData,
          method: 'post',
          headers: {
            'X-CSRF-TOKEN': XE.options.userToken,
            'Content-Type': `multipart/form-data`
          }
        })
        .then(res => {
          EventBus.$emit('photoeditor.complete')
          XE.toast('success', '저장했습니다.')
        })
    })
  },
  beforeDestroy() {
    this.editorClosed = true
    Object.keys(this.editorListeners).forEach(event => {
      EventBus.$off(event, this.editorListeners[event])
    })
    if (this.cropper) this.cropper.destroy()
  },
  computed: {
    thumbnailUrl() {
      return this.$props.media.file.url
    }
  }
}

const convertImageToCanvas = function (
  image,
  width = image.naturalWidth,
  height = image.naturalHeight
) {
  const canvas = document.createElement('canvas')
  canvas.width = width
  canvas.height = height

  const context = canvas.getContext('2d')
  context.save()
  context.drawImage(image, 0, 0, width, height)
  context.restore()

  return canvas
}

const rotateImage = function (image, degree) {
  const canvas = document.createElement('canvas')
  const width = image.naturalWidth
  const height = image.naturalHeight
  canvas.width = height
  canvas.height = width

  const context = canvas.getContext('2d')
  context.save()
  context.translate(canvas.width / 2, canvas.height / 2)
  context.rotate((degree * Math.PI) / 180)
  context.drawImage(image, -width / 2, -height / 2)
  context.restore()

  return canvas
}

function dataURItoBlob(dataURI) {
  var byteString = atob(dataURI.split(',')[1])
  var mimeType = dataURI.split(',')[0].split(':')[1].split(';')[0]
  var buffer = new ArrayBuffer(byteString.length)
  var bytes = new Uint8Array(buffer)
  for (var i = 0; i < byteString.length; i++) {
    bytes[i] = byteString.charCodeAt(i)
  }

  var blob = new Blob([buffer], { type: mimeType })
  return blob
}
</script>
