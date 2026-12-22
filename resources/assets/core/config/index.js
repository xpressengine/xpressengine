import Store from './store'
import { module as lang } from 'xe/lang/store'
import { module as mediaLibrary } from 'xe/media_library/store'
import { module as request } from 'xe/request/store'
import { module as router } from 'xe/router/store'
import { module as user } from 'xe/user/store'
import { module as validator } from 'xe/validator/store'

export default new Store({ lang, mediaLibrary, request, router, user, validator })
