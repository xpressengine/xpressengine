import { expect } from 'chai'
import XE from 'xe'
import { xeSetupOptions } from './sample'
import { createMediaLibraryElement, store } from 'xe/media_library/lit/app'

/* global describe, it */

describe('Media file keyboard navigation', function () {
  it('returns focus to the opened file after cancelling a nested confirmation', async function () {
    XE.setup(xeSetupOptions)
    const state = store.state.media
    const previous = { ...state }
    const root = createMediaLibraryElement({ renderMode: 'settings' })
    try {
      state.media = [{ id: 'file', title: 'Photo', file: { clientname: 'photo.jpg' } }]
      state.folder = []
      state.path = []
      document.body.appendChild(root)
      await root.updateComplete
      const row = root.querySelector('.media-library-content-list li')
      const title = row.querySelector('.media-library-content-list__title button')
      row.dispatchEvent(new MouseEvent('dblclick', { bubbles: true }))
      await root.updateComplete
      const trash = root.querySelector('.media-library__button-icon--trash').closest('button')
      trash.focus()
      trash.click()
      await root.updateComplete
      const [cancel, confirm] = root.querySelectorAll('.media-library-dialog-popup-footer button')
      expect(document.activeElement).to.equal(cancel)
      cancel.dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab', shiftKey: true, bubbles: true, cancelable: true }))
      expect(document.activeElement).to.equal(confirm)
      cancel.click()
      await root.updateComplete
      expect(document.activeElement).to.equal(trash)
      root.querySelector('.media-library-layer-popup__button-close').click()
      expect(document.activeElement).to.equal(title)
      title.click()
      await root.updateComplete
      expect(document.activeElement).to.equal(root.querySelector('.media-library-layer-popup__button-close'))
    } finally {
      root.remove()
      Object.assign(state, previous)
    }
  })
})
