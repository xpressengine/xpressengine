import { expect } from 'chai'
import XE from 'xe'
import { xeSetupOptions } from './sample'
import { createMediaLibraryElement, store } from 'xe/media_library/lit/app'

/* global describe, it, beforeEach, afterEach */

describe('Media library after an upload', function () {
  const url = '/photo.jpe?size=large#picture'
  const thumbnail = '/thumb.jpg'
  let root, original, toast, media

  beforeEach(async function () {
    XE.setup(xeSetupOptions)
    original = { ...store.state.media }
    toast = window.XE.toast
    window.XE.toast = () => {}
    media = { id: 'photo', ext: 'JPE', file: { url, thumbnail_url: thumbnail, mime: 'image/jpeg' } }
    store.state.media.media = [media]
    root = createMediaLibraryElement({ renderMode: 'settings' })
    document.body.appendChild(root)
    root.showDetailMedia(media.id)
    await root.updateComplete
  })

  afterEach(function () {
    root.remove()
    Object.assign(store.state.media, original)
    window.XE.toast = toast
  })

  it('reloads saved JPE pixels on every edit and preserves the canonical URL', async function () {
    const save = async () => {
      root.querySelector('.media-library-layer-popup-detail-view__button-update').click()
      await root.updateComplete
      await root.saveMedia(root.currentMedia, async () => ({ data: { media } }))
      await root.updateComplete
      return root.querySelector('.media-library-layer-popup-detail-view__image').getAttribute('src')
    }
    const first = await save()
    expect(first).to.match(/^\/photo\.jpe\?size=large&[^#]+#picture$/)
    expect(root.currentMedia.file.url).to.equal(url)
    const firstThumbnail = root.mediaPreviewUrl(media)
    expect(firstThumbnail).not.to.equal(thumbnail)
    root.closeDetailModal()
    store.commit('media/SET_MEDIA_LIST', [{ ...media }])
    root.showDetailMedia(media.id)
    root.startEditImage()
    await root.updateComplete
    expect(root.querySelector('#image-preview').getAttribute('src')).to.equal(first)
    root.completeEditImage()
    await root.updateComplete
    expect(await save()).not.to.equal(first)
    expect(root.mediaPreviewUrl(media)).not.to.equal(firstThumbnail)
    const signed = '/image?X-Amz-Signature=existing'
    expect(root.mediaDetailUrl({ ...media, file: { url: signed } })).to.equal(signed)
    expect(root.mediaDetailUrl({ id: 'other', file: { url } })).to.equal(url)
  })

  it('keeps the caption but reads the saved image dimensions after navigating away', async function () {
    const input = root.querySelector('#mediaLibraryDetailFileCaption')
    input.value = 'Unsubmitted caption'
    input.dispatchEvent(new Event('input', { bubbles: true }))
    root.startEditImage()
    let finish
    const pending = root.saveMedia(root.currentMedia, () => new Promise(resolve => { finish = resolve }))
    const other = { id: 'other', file: { clientname: 'other.txt' } }
    store.commit('media/ADD_MEDIA', other)
    root.showDetailMedia(other.id)
    const updated = { ...media, file: { ...media.file, width: 80, height: 50 } }
    finish({ data: { media: updated } })
    await pending
    expect(root.currentMedia).to.equal(other)
    root.showDetailMedia(media.id)
    await root.updateComplete
    expect(root.currentMedia.caption).to.equal('Unsubmitted caption')
    expect(root.querySelector('.media-library-layer-popup-detail-info-file').textContent).to.include('80x50')
  })

  it('keeps edits when a refresh moves the open item off the current page', async function () {
    store.commit('media/SET_MEDIA_LIST', [])
    const input = root.querySelector('#mediaLibraryDetailFileCaption')
    input.value = 'Still editing'
    input.dispatchEvent(new Event('input', { bubbles: true }))
    await root.updateComplete
    root.querySelector('.media-library-layer-popup--media-detail').click()
    expect(root.currentMedia.caption).to.equal('Still editing')
    expect(root.mediaItems).to.be.empty
  })
})
