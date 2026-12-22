import { expect } from 'chai'
import Form from 'xe/form'
import { module as media } from 'xe/media_library/store'
import { module as lang } from 'xe/lang/store'

/* global describe, it */

describe('Common frontend edge cases', function () {
  it('propagates plugin boot failures through the public Form app promise', function () {
    class FailingForm extends Form {
      static appName() {
        return 'FailingForm'
      }
    }
    const form = new FailingForm()
    form.registerPlugin({
      name: 'failed-plugin',
      booted: false,
      boot() {
        throw new Error('Plugin failed')
      }
    })
    return form.boot({}).then(
      () => {
        throw new Error('Expected boot rejection')
      },
      error => {
        expect(error).to.be.instanceOf(Error)
        expect(error.message).to.include('failed-plugin')
        expect(error.message).to.include('Plugin failed')
        expect(form.booted()).to.equal(false)
      }
    )
  })

  it('does not consume configured fallback locales when multiple localized fields render', function () {
    const locales = [{ code: 'ko' }, { code: 'en' }, { code: 'ja' }]
    const state = { locales }
    expect(lang.getters.fallback(state)).to.deep.equal([{ code: 'en' }, { code: 'ja' }])
    expect(lang.getters.fallback(state)).to.deep.equal([{ code: 'en' }, { code: 'ja' }])
    expect(state.locales).to.equal(locales)
    expect(state.locales).to.deep.equal([{ code: 'ko' }, { code: 'en' }, { code: 'ja' }])
  })

  it('can clear locales through the existing public locale setter contract', function () {
    const state = { locales: [{ code: 'ko' }], default: 'ko', current: 'ko' }
    lang.mutations.STORE_LOCALE(state, { locales: [] })
    expect(state).to.deep.equal({ locales: [], default: null, current: null })
  })

  it('keeps uploaded media flat for both individual and batch additions', function () {
    const state = { media: [{ id: 'existing' }] }
    media.mutations.ADD_MEDIA(state, { id: 'single' })
    media.mutations.ADD_MEDIA(state, [{ id: 'batch-a' }, { id: 'batch-b' }])
    expect(state.media.map(item => item.id)).to.deep.equal([
      'batch-a',
      'batch-b',
      'single',
      'existing'
    ])
  })

  it('does not delete a different file or folder when a stale id is removed', function () {
    const state = { media: [{ id: 'keep' }], folder: [{ id: 'folder' }] }
    media.mutations.DELETE_FILE(state, 'missing')
    media.mutations.DELETE_FOLDER(state, 'missing')
    expect(state.media).to.deep.equal([{ id: 'keep' }])
    expect(state.folder).to.deep.equal([{ id: 'folder' }])
    media.mutations.DELETE_FOLDER(state, 'folder')
    expect(state.folder).to.deep.equal([])
  })

  it('normalizes keyed server lists and ignores stale updates without corrupting the list', function () {
    const state = { media: [] }
    media.mutations.SET_MEDIA_LIST(state, { a: { id: 'a', title: 'Old' } })
    media.mutations.SET_MEDIA(state, { id: 'missing', data: { title: 'Wrong' } })
    media.mutations.SET_MEDIA(state, { id: 'a', data: { title: 'New' } })
    expect(state.media).to.deep.equal([{ id: 'a', title: 'New' }])
  })

  it('rejects failed media requests instead of leaving navigation pending', function () {
    const original = window.XE.get
    const failure = new Error('Network failed')
    window.XE.get = () => Promise.reject(failure)
    return media.actions
      .loadData({ state: { listMode: 1, importMode: 'download' }, commit() {} })
      .then(
        () => {
          throw new Error('Expected request rejection')
        },
        error => {
          expect(error).to.equal(failure)
        }
      )
      .then(
        () => {
          window.XE.get = original
        },
        error => {
          window.XE.get = original
          throw error
        }
      )
  })
})
