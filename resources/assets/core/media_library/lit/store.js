import Store from 'xe/config/store'
import { module as media } from '../store'

// The separately compiled bundle must use the state already populated by XE.
const state = window.XE?.config?.state.mediaLibrary || media.state
export default new Store({ media: { ...media, state } })
