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
    return state.locales.find(el => el.code === state.current) || null
  },
  fallback: state => {
    if (!state.default) return state.locales.slice(1)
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

    state.locales = typeof payload.locales[0] === 'string'
      ? payload.locales.map(code => ({ code, nativeName: code }))
      : payload.locales
    state.default = hasLocale(state, payload.default) ? payload.default : state.locales[0].code
    state.current = hasLocale(state, payload.current) ? payload.current : state.default
  },
  [CHANGE_LOCALE]: (state, locale) => {
    if (hasLocale(state, locale)) {
      state.current = locale
    }
  },
  [STORE_TERMS]: (state, terms) => {
    state.terms = terms
  }
}

function hasLocale(state, code) {
  return state.locales.some(locale => locale.code === code)
}

const storeModule = {
  namespaced: true,
  state,
  getters,
  actions,
  mutations
}

export { storeModule as module }
