import { expect } from 'chai'
import Form from 'xe/form'
import { module as media } from 'xe/media_library/store'
import { module as lang } from 'xe/lang/store'
import Lang from 'xe/lang'
import Translator from 'xe-common/translator'

/* global describe, it */

describe('Common frontend edge cases', function () {
  it('rejects the Form promise on plugin boot failure', function () {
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

  it('preserves fallback locales across fields', function () {
    const locales = [{ code: 'ko' }, { code: 'en' }, { code: 'ja' }]
    const state = { locales, default: 'en', current: 'ko' }
    expect(lang.getters.fallback(state)).to.deep.equal([{ code: 'ko' }, { code: 'ja' }])
    expect(lang.getters.fallback(state)).to.deep.equal([{ code: 'ko' }, { code: 'ja' }])
    expect(state.locales).to.equal(locales)
    expect(state.locales).to.deep.equal([{ code: 'ko' }, { code: 'en' }, { code: 'ja' }])
  })

  it('resolves single and batch requests by language without losing zero or using disabled translations', async function () {
    const instance = Object.create(Lang.prototype)
    const locales = [{ code: 'ko' }, { code: 'fr' }, { code: 'en' }]
    instance.$$config = { getters: {
      'lang/current': locales[0],
      'lang/default': locales[1],
      'lang/locales': locales,
      'router/origin': ''
    } }
    const label = [{ locale: 'ko', value: ' ' }, { locale: 'fr', value: 'Oui' }, { locale: 'en', value: 'Yes' }]
    instance.$$xe = {
      get: async () => ({ data: label }),
      post: async () => ({ data: {
        'edge::label': label,
        'edge::zero': [{ locale: 'ko', value: '0' }, ...label],
        'edge::disabled': [{ locale: 'ja', value: 'はい' }]
      } })
    }

    const previous = Translator.fallback
    try {
      Translator.fallback = 'en'
      expect(await instance.requestTrans('edge::label')).to.equal(label[2])
      expect(await instance.requestTransAll(['edge::label', 'edge::zero', 'edge::disabled'])).to.deep.equal({
        'edge::label': 'Yes',
        'edge::zero': '0'
      })
    } finally {
      Translator.fallback = previous
    }
  })

  it('clears locales through the public setter', function () {
    const state = { locales: [{ code: 'ko' }], default: 'ko', current: 'ko' }
    lang.mutations.STORE_LOCALE(state, { locales: [] })
    expect(state).to.deep.equal({ locales: [], default: null, current: null })
  })

  it('keeps single and batch uploads flat', function () {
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

  it('ignores stale file and folder IDs', function () {
    const state = { media: [{ id: 'keep' }], folder: [{ id: 'folder' }] }
    media.mutations.DELETE_FILE(state, 'missing')
    media.mutations.DELETE_FOLDER(state, 'missing')
    expect(state.media).to.deep.equal([{ id: 'keep' }])
    expect(state.folder).to.deep.equal([{ id: 'folder' }])
    media.mutations.DELETE_FOLDER(state, 'folder')
    expect(state.folder).to.deep.equal([])
  })

  it('normalizes keyed lists and skips stale updates', function () {
    const state = { media: [] }
    media.mutations.SET_MEDIA_LIST(state, { a: { id: 'a', title: 'Old' } })
    media.mutations.SET_MEDIA(state, { id: 'missing', data: { title: 'Wrong' } })
    media.mutations.SET_MEDIA(state, { id: 'a', data: { title: 'New' } })
    expect(state.media).to.deep.equal([{ id: 'a', title: 'New' }])
  })

  it('rejects failed media navigation', function () {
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
