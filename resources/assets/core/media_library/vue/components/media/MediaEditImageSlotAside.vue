<template>
  <div class="media-library-layer-popup-detail-info">
    <div class="media-library-layer-popup-detail-info__inner">
      <div
        class="media-library-layer-popup-detail-info-content media-library-layer-popup-detail-info-content--edit-mode"
      >
        <dl v-if="!modeCommand">
          <dt>
            <label for="mediaLibraryDetailImageSize">이미지 크기 조정</label>
          </dt>
          <dd>
            <div class="media-library-layer-popup-detail-info-content__description-box">
              <p
                class="media-library-layer-popup-detail-info-content__description-text"
              >원본 이미지를 비율대로 크기를 줄일 수 있습니다.</p>
              <p class="media-library-layer-popup-detail-info-content__description-text"                >현재크기 :
                <span
                  class="media-library-layer-popup-detail-info-content__size-text"
                >{{ sourceWidth }}x{{ sourceHeight }}</span>
              </p>
            </div>
            <div class="media-library__input-group">
              <input
                type="number"
                min="1"
                :max="sourceWidth"
                aria-label="너비"
                class="media-library__input-text"
                id="mediaLibraryDetailImageSize"
                style="width: 80px;"
                :value="imageWidth"
                :disabled="!imageReady"
                @input="changeImageSize('width', $event)"
              />
            </div>
            <span class="media-library-layer-popup-detail-info-content__etc-text">x</span>
            <div class="media-library__input-group">
              <input
                type="number"
                min="1"
                :max="sourceHeight"
                aria-label="높이"
                class="media-library__input-text"
                style="width: 80px;"
                :value="imageHeight"
                :disabled="!imageReady"
                @input="changeImageSize('height', $event)"
              />
            </div>
            <button
              type="button"
              class="media-library__button media-library__button--primary media-library__button--icon"
              aria-label="크기 적용"
              :disabled="!canResize"
              @click="resizeImage"
            >
              <span class="media-library__button-icon media-library__button-icon--check"></span>
            </button>
          </dd>
        </dl>

        <dl v-if="modeCommand === 'crop'">
          <dt>
            <label for="mediaLibraryDetailImageCut">이미지 자르기</label>
          </dt>
          <dd>
            <div class="media-library-layer-popup-detail-info-content__description-box">
              <p
                v-if="false"
                class="media-library-layer-popup-detail-info-content__description-text"
              >픽셀 사이즈를 입력해서 이미지를 자를 수 있습니다. 이미지를 클릭하고 드래그하세요.</p>
            </div>

            <div class="media-library__input-group">
              <input
                @change="changeCropSize('width', $event)"
                :value="cropWidth"
                type="text"
                class="media-library__input-text"
                id="mediaLibraryDetailImageCut"
                style="width: 80px;"
                disabled
              />
            </div>
            <span class="media-library-layer-popup-detail-info-content__etc-text">x</span>
            <div class="media-library__input-group">
              <input
                @change="changeCropSize('height', $event)"
                :value="cropHeight"
                type="text"
                class="media-library__input-text"
                style="width: 80px;"
                disabled
              />
            </div>
          </dd>
        </dl>
      </div>
    </div>
    <div class="media-library-layer-popup-detail-info-footer">
      <button @click="recovery" type="button" class="media-library__button media-library__button--subtle">취소</button>
      <button @click="saveImage" :disabled="!imageReady" type="button" class="media-library__button media-library__button--primary">저장하기</button>
    </div>
  </div>
</template>

<script>
import EventBus from '../eventBus'

export default {
  props: ['media'],
  data: function () {
    return {
      modeCommand: null,
      imageWidth: null,
      imageHeight: null,
      sourceWidth: null,
      sourceHeight: null,
      imageReady: false,
      aspectRatio: NaN,
      cropWidth: null,
      cropHeight: null,
      cropLeft: 0,
      cropTop: 0
    }
  },
  mounted: function () {
    this.cropWidth = this.imageWidth = this.sourceWidth = this.media.file.width
    this.cropHeight = this.imageHeight = this.sourceHeight = this.media.file.height
    this.aspectRatio = this.sourceWidth / this.sourceHeight
    this.editorListeners = {}
    const on = (event, listener) => {
      this.editorListeners[event] = listener
      EventBus.$on(event, listener)
    }

    on('photoeditor.image.change', payload => {
      if (payload.command === 'loading') {
        this.imageReady = false
      } else if (payload.command === 'resize') {
        this.sourceWidth = this.imageWidth = payload.width
        this.sourceHeight = this.imageHeight = payload.height
        this.aspectRatio = payload.width / payload.height
        this.imageReady = true
      } else if (payload.command === 'crop') {
        this.cropWidth = this.imageWidth = payload.width
        this.cropHeight = this.imageHeight = payload.height
        this.cropLeft = payload.left
        this.cropTop = payload.top
      }
    })

    on('saved.photoeditor', payload => {
      EventBus.$emit('photoeditor.complete')
    })

    on('photoeditor.modeCommand', payload => {
      this.modeCommand = payload.command
    })
  },
  beforeDestroy() {
    Object.keys(this.editorListeners).forEach(event => {
      EventBus.$off(event, this.editorListeners[event])
    })
  },
  computed: {
    canResize() {
      const width = Number(this.imageWidth)
      const height = Number(this.imageHeight)
      return (
        this.imageReady &&
        Number.isInteger(width) &&
        Number.isInteger(height) &&
        width > 0 &&
        height > 0 &&
        width <= this.sourceWidth &&
        height <= this.sourceHeight &&
        (width !== this.sourceWidth || height !== this.sourceHeight)
      )
    }
  },
  methods: {
    changeImageSize(type, event) {
      const value = event.target.value
      this[type === 'width' ? 'imageWidth' : 'imageHeight'] = value
      const size = Number(value)
      if (!Number.isInteger(size) || size <= 0) return

      this[type === 'width' ? 'imageHeight' : 'imageWidth'] = Math.max(
        1,
        Math.round(type === 'width' ? size / this.aspectRatio : size * this.aspectRatio)
      )
    },
    resizeImage() {
      if (!this.canResize) return
      EventBus.$emit('photoeditor.resize', {
        width: Number(this.imageWidth),
        height: Number(this.imageHeight)
      })
    },
    changeCropSize(type, event) {
      EventBus.$emit('photoeditor.form.change', {
        command: 'crop',
        [type]: Math.round(event.target.value)
      })
    },
    saveImage() {
      EventBus.$emit('photoeditor.saveImage')
    },
    recovery() {
      this.$store.dispatch('media/replaceMedia', {
        id: this.$props.media.id,
        data: {
          objectURL: null
        }
      })
      EventBus.$emit('photoeditor.complete')
    }
  }
}
</script>
