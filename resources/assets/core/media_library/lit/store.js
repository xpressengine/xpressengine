import Store from 'xe/config/store'
import { module as media } from '../store'

// The separately compiled bundle must use the state already populated by XE.
const state = window.XE?.config?.state.mediaLibrary || media.state
const store = new Store({ media: { ...media, state } })

// Store actions reject for API consumers. Lit event handlers render the store's error instead.
export function loadMedia(action, payload) {
  return store.dispatch(`media/${action}`, payload).catch(error => {
    if (error !== state.loadError) throw error
    return false
  })
}

export default store
