import _ from 'lodash'

export const STORE_LOCALE = 'STORE_LOCALE'
export const CHANGE_LOCALE = 'CHANGE_LOCALE'
export const STORE_TERMS = 'STORE_TERMS'

const state = {
  locales: [],
  default: null,
  current: null,
  terms: []
}

const getters = {
  locales: state => {
    return state.locales
  },
  default: state => {
    return state.locales.find(el => el.code === state.default)
  },
  current: state => {
    return state.locales.find(el => el.code === state.current) || state.current
  },
  fallback: state => {
    return state.locales.filter(locale => locale.code !== state.default)
  }
}

const actions = {
  setLocales: ({ commit }, payload) => {
    commit(STORE_LOCALE, payload)
  },
  changeLocale: ({ commit }, locale) => {
    commit(CHANGE_LOCALE, locale)
  },
  setTerms: ({ commit }, terms) => {
    const termEntries = []
    Object.entries(terms).forEach(termEntry => {
      termEntries.push({ id: termEntry[0], message: termEntry[1] })
    })

    commit(STORE_TERMS, termEntries)
  }
}

const mutations = {
  [STORE_LOCALE]: (state, payload) => {
    if (!payload.locales.length) {
      state.locales = []
      state.default = null
      state.current = null
      return
    }

    if (typeof payload.locales[0] === 'string') {
      payload.locales.forEach((locale, localeIndex) => {
        payload.locales[localeIndex] = { code: locale, nativeName: locale }
      })
    }

    if (_.isNil(payload.default)) {
      payload.default = payload.locales[0].code
    }

    state.locales = payload.locales
    state.default = payload.default
    state.current = findLocale(payload.current) ? payload.current : payload.default
  },
  [CHANGE_LOCALE]: (state, locale) => {
    if (typeof findLocale(locale) !== 'undefined') {
      state.current = locale
    }
  },
  [STORE_TERMS]: (state, terms) => {
    state.terms = terms
  }
}

function findLocale(locale) {
  return state.locales.find(item => {
    return item.code === locale
  })
}

const storeModule = {
  namespaced: true,
  state,
  getters,
  actions,
  mutations
}

export { storeModule as module }
