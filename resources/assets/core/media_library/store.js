
const types = {
  SET_FILTER: 'SET_FILTER',
  SET_LOAD_STATE: 'SET_LOAD_STATE',
  SET_FOLDER_LIST: 'SET_FOLDER_LIST',
  SET_MEDIA_LIST: 'SET_MEDIA_LIST',
  SET_PATH: 'SET_PATH',
  SET_PAGINATE: 'SET_PAGINATE',
  DELETE_FILE: 'DELETE_FILE',
  DELETE_FOLDER: 'DELETE_FOLDER',
  ADD_FOLDER: 'ADD_FOLDER',
  ADD_MEDIA: 'ADD_MEDIA',
  SET_MEDIA: 'SET_MEDIA',
  SET_SAVING: 'SET_SAVING',
  SET_LIST_MODE: 'SET_LIST_MODE',
  SET_IMPORT_MODE: 'SET_IMPORT_MODE'
}

const normalizeList = items => {
  if (!items) return []
  return Array.isArray(items) ? items : Object.values(items)
}

const embedFilter = ['image/gif', 'image/jpeg', 'image/png', 'audio/%', 'video/%']

export const LIST_MODE_ADMIN = 1
export const LIST_MODE_USER = 2

/**
 * 필터 초기 값
 */
const initialFilter = {
  folder_id: null,
  index_mode: 2,
  page: 1,
  mime: null
}

const state = {
  // XE.config and the lazy bundle share state, but not module-local request caches.
  pendingLoad: null,
  loading: false,
  loadError: null,
  saving: new Set(),
  listMode: LIST_MODE_USER,
  importMode: 'download',
  disk: [
    {
      title: 'Main Assets',
      pathName: 'media',
      rootFolder: null
    }
  ],
  path: [],
  folder: [],
  media: [],
  paginate: {},
  filter: initialFilter
}

const getters = {
  listMode: state => {
    return state.listMode
  },
  disk:
    state =>
    (pathName = null) => {
      if (pathName !== null) {
        return state.disk.find(v => v.pathName === pathName)
      }

      return state.disk
    },
  currentDisk: state => {
    state.disk.find(v => v.pathName === 'media') // @FIXME
  },
  currentRoot: state => {
    return state.path[0]
  },
  filter: state => {
    return state.filter
  },
  media:
    state =>
    (id = null) => {
      if (id !== null) {
        return state.media.find(v => v.id === id)
      }

      return state.media
    },
  prevMedia: state => id => {
    let mediaIndex = 0

    mediaIndex = state.media.findIndex(v => {
      if (v.id === id) {
        return true
      }
    })

    mediaIndex = mediaIndex - 1

    if (mediaIndex < 0) {
      mediaIndex = 0
    }

    return state.media[mediaIndex]
  },
  nextMedia: state => id => {
    let mediaIndex = 0

    mediaIndex = state.media.findIndex(v => {
      if (v.id === id) {
        return true
      }
    })

    mediaIndex = mediaIndex + 1

    if (mediaIndex > state.media.length - 1) {
      mediaIndex = state.media.length - 1
    }

    return state.media[mediaIndex]
  },
  folder(state) {
    return state.folder
  },
  path(state) {
    return state.path
  },
  currentFolder(state) {
    return state.path[state.path.length - 1]
  },
  parentFolder(state) {
    if (state.path.length <= 1) {
      return {}
    }

    return state.path[state.path.length - 2]
  },
  paginate(state) {
    const paginate = state.paginate
    return {
      current: paginate.current_page,
      last: paginate.last_page,
      perpage: paginate.per_page,
      path: paginate.path,
      totalCount: paginate.total,
      from: paginate.from,
      to: paginate.to,
      firstUrl: paginate.first_page_url,
      lastUrl: paginate.last_page_url,
      prevUrl: paginate.prev_page_url,
      nextUrl: paginate.next_page_url
    }
  }
}

function invalidateList(state) {
  state.pendingLoad = null
  state.loading = false
}

function loadList({ commit, state }, filter, refresh = false) {
  const query = {
    ...filter,
    index_mode: state.listMode,
    mime: state.importMode === 'embed' ? embedFilter : null
  }
  const key = JSON.stringify(Object.keys(query).sort().map(name => [name, query[name]]))
  const pending = state.pendingLoad
  if (!refresh && pending && pending.key === key) return pending.promise

  const request = { key }
  state.pendingLoad = request
  commit(types.SET_LOAD_STATE, { loading: true })
  request.promise = fetchList()
  return request.promise

  async function fetchList() {
    try {
      const { data } = await window.XE.get('media_library.index', query, { useXeToast: false })
      if (state.pendingLoad !== request) return false

      commit(types.SET_FOLDER_LIST, data.folder)
      commit(types.SET_MEDIA_LIST, data.file.data)
      commit(types.SET_PAGINATE, data.file)
      commit(types.SET_PATH, data.path)
    } catch (error) {
      if (state.pendingLoad !== request) return false
      state.pendingLoad = null
      commit(types.SET_LOAD_STATE, { loading: false, error })
      throw error
    }

    state.pendingLoad = null
    commit(types.SET_LOAD_STATE, { loading: false })
    return true
  }
}

const actions = {
  changeListMode({ commit, dispatch }, mode = LIST_MODE_USER) {
    commit(types.SET_LIST_MODE, mode)
    return dispatch('setFilter', {
      filter: { index_mode: mode },
      reset: true
    })
  },
  changeImportMode({ state, commit, dispatch }, mode = 'embed') {
    if (state.importMode !== mode) {
      commit(types.SET_IMPORT_MODE, mode)
      const mime = mode === 'embed' ? embedFilter : null

      return dispatch('setFilter', {
        filter: {
          mime: mime
        }
      })
    }
  },
  setFilter({ commit, dispatch, state }, payload = { filter: {}, reset: false }) {
    commit(types.SET_FILTER, payload)
    return dispatch('loadData', state.filter)
  },
  loadData(context, filter = context.state.filter) {
    return loadList(context, filter)
  },
  refreshData(context) {
    // A read started before an upload or folder creation cannot include that write.
    return loadList(context, context.state.filter, true)
  },
  addMedia({ commit }, payload) {
    commit(types.ADD_MEDIA, payload)
  },
  replaceMedia({ commit }, payload) {
    commit(types.SET_MEDIA, payload)
  },
  deleteMedia({ commit }, payload) {
    commit(types.DELETE_FILE, payload)
  },
  viewFolder({ dispatch, getters }, payload) {
    return dispatch('setFilter', { filter: { folder_id: payload, page: 1, file_page: 1 } })
      .then(loaded => loaded && getters['parentFolder'])
  },
  addFolder({ commit }, payload) {
    commit(types.ADD_FOLDER, payload)
  },
  deleteFolder({ commit }, folderId) {
    return window.XE.delete('media_library.drop', {
      target_ids: [folderId]
    }).then(() => {
      commit(types.DELETE_FOLDER, folderId)
    })
  },
  viewDisk({ dispatch, getters }, payload) {
    const root = getters['currentRoot']
    return dispatch('setFilter', { filter: { folder_id: root ? root.id : null } })
  }
}

const mutations = {
  [types.SET_LOAD_STATE](state, { loading, error = null }) {
    state.loading = loading
    state.loadError = error
  },
  [types.SET_FILTER](state, payload) {
    if (typeof payload.filter === 'undefined' || !payload.filter) {
      payload.filter = {}
    }

    if (typeof payload.reset === 'undefined') {
      payload.reset = false
    }

    if (payload.filter.index_mode) {
      state.listMode = payload.filter.index_mode
    }

    if (payload.reset) {
      state.filter = { ...initialFilter, ...payload.filter, index_mode: state.listMode }
    } else {
      state.filter = { ...state.filter, ...payload.filter }
    }
  },
  [types.SET_FOLDER_LIST](state, payload) {
    state.folder = normalizeList(payload)
  },
  [types.SET_MEDIA_LIST](state, payload) {
    state.media = normalizeList(payload)
    const edits = state.pendingLoad?.edits
    if (edits) {
      state.media.forEach((item, index) => {
        if (edits.has(item.id)) state.media[index] = { ...item, ...edits.get(item.id) }
      })
    }
  },
  [types.SET_PAGINATE](state, payload) {
    state.paginate = payload
  },
  [types.SET_PATH](state, payload) {
    state.path = normalizeList(payload)
  },
  [types.DELETE_FILE](state, payload) {
    invalidateList(state)
    let target = payload

    if (!Array.isArray(target)) {
      target = [target]
    }

    target.forEach(id => {
      const index = state.media.findIndex(item => item.id === id)
      if (index !== -1) state.media.splice(index, 1)
    })
  },
  [types.DELETE_FOLDER](state, payload) {
    invalidateList(state)
    let target = payload

    if (!Array.isArray(target)) {
      target = [target]
    }

    target.forEach(id => {
      const index = state.folder.findIndex(item => item.id === id)
      if (index !== -1) state.folder.splice(index, 1)
    })
  },
  [types.ADD_FOLDER](state, payload) {
    invalidateList(state)
    state.folder.push(payload)
  },
  [types.ADD_MEDIA](state, payload) {
    invalidateList(state)
    const media = Array.isArray(payload) ? payload : [payload]
    state.media.unshift(...media)
  },
  [types.SET_SAVING](state, { id, saving }) {
    if (saving) state.saving.add(id)
    else state.saving.delete(id)
  },
  [types.SET_MEDIA](state, payload) {
    // An older listing can still arrive after a save, including during folder navigation.
    const pending = state.pendingLoad
    if (pending) {
      if (!pending.edits) pending.edits = new Map()
      pending.edits.set(payload.id, payload.data)
    }
    const mediaIndex = state.media.findIndex(item => item.id === payload.id)
    if (mediaIndex !== -1) {
      state.media[mediaIndex] = { ...state.media[mediaIndex], ...payload.data }
    }
  },
  [types.SET_LIST_MODE](state, mode = LIST_MODE_USER) {
    state.listMode = mode
  },
  [types.SET_IMPORT_MODE](state, mode = 'embed') {
    state.importMode = mode
  }
}

const storeModule = {
  namespaced: true,
  state,
  getters,
  actions,
  mutations
}

export { storeModule as module }
