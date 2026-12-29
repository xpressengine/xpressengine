import App from 'xe/app'
import Translator from 'xe-common/translator' // @FIXME https://github.com/xpressengine/xpressengine/issues/765
import $ from 'jquery'
import * as $$ from 'xe/utils'

/**
 * @class
 * @extends App
 * @requires Translator
 */
class Lang extends App {
  constructor() {
    super()

    Translator.placeHolderPrefix = ':'
    Translator.placeHolderSuffix = ''
  }

  static appName() {
    return 'Lang'
  }

  boot(XE, options) {
    if (this.booted()) {
      return Promise.resolve(this)
    }

    return new Promise(resolve => {
      const boot = super.boot(XE)
      if (options.translation.locales) {
        this.$$config.dispatch('lang/setLocales', {
          locales: options.translation.locales,
          default: options.defaultLocale,
          current: options.locale
        })
        if (options.translation.locales.length) {
          Translator.locale = this.getCurrentLocale()
          Translator.fallback = options.translation.fallback || options.defaultLocale || Translator.locale
        }
      }

      if (options.translation) {
        this.set(options.translation.terms)
      }

      resolve(boot)
    })
  }

  /**
  * 번역리스트를 Translator 객체에 담는다.
  * @param {object} items
  */
  set(items) {
    $.each(items, function (key, value) {
      Translator.add(key, value)
    })
  }

  /**
  * Locale을 세팅한다.
  * @param {locales} locales
  */
  setLocales(locales) {
    this.$$config.dispatch('lang/setLocales', { locales })
    const languages = this.$$config.getters['lang/locales']
    Translator.locale = languages.length ? languages[0].code : 'en'
  }

  /**
  * language code를 반환한다.
  * @param {string} locale
  * @return {string}
  */
  getLangCode(locale) {
    return locale ? _items[locale] : _items
  }

  /**
  * 현재 선택된 locale 정보를 반환한다.
  * @return {string}
  */
  getCurrentLocale() {
    return this.$$config.getters['lang/current'].code
  }

  /**
  * 등록된 번역 id에 대한 번역 메시지를 반환한다.
  * @param {string} id
  * @param {object} parameters
  * @return {string}
  */
  trans(id, parameters) {
    return Translator.trans(id, parameters)
  }

  lookupLocales() {
    const getters = this.$$config.getters
    const locales = getters['lang/locales'].map(locale => locale.code)
    if (!locales.length) return locales

    const order = new Set([this.getCurrentLocale()])
    if (locales.includes(Translator.fallback)) order.add(Translator.fallback)
    order.add(getters['lang/default'].code)
    locales.forEach(locale => order.add(locale))
    return order
  }

  /**
  * 동적으로 번역 id에 해당하는 메시지를 가져와 callback으로 반환한다.
  * @param {string} id
  * @param {object} parameters
  * @param {function} callback @deprecated
  * @return {Promise}
  */
  requestTrans(id, parameters, callback) {
    const item = id.split('::')[1]
    return this.$$xe.get('/lang/lines/' + encodeURIComponent(id)).then(response => {
      const line = resolveLine(response.data, this.lookupLocales())
      if (line) Translator.add(id, line.value)
      if (typeof callback === 'function') callback(item, line) // @deprecated
      return line
    })
  }

  /**
  * id list로 번역리스트를 요청한다.
  * @param {array} langKeys
  * @param {function} callback @deprecated
  * @return {Promise}
  */
  requestTransAll(langKeys, callback) {
    const translationsByKey = {}

    return this.$$xe
      .post(this.$$config.getters['router/origin'] + '/lang/lines/many', { keys: langKeys })
      .then(response => {
        const locales = this.lookupLocales()
        $$.forEach(response.data, (localizedLines, translationKey) => {
          const line = resolveLine(localizedLines, locales)
          if (line) {
            translationsByKey[translationKey] = line.value
            Translator.add(translationKey, line.value)
          }
        })

        if (typeof callback === 'function') {
          callback(response.data, translationsByKey) // @deprecated
        }
        return translationsByKey
      })
  }

  /**
  * number에 따라 번역을 선택하여 주어진 메시지를 전달한다.
  * @param {string} id
  * @param {number} number
  * @param {object} parameters
  */
  transChoice(id, number, parameters) {
    return Translator.transChoice(id, number, parameters)
  }
}

export default Lang

function resolveLine(lines, locales) {
  if (!Array.isArray(lines)) return

  for (const locale of locales) {
    const line = lines.find(line => line.locale === locale && typeof line.value === 'string' && line.value.trim() !== '')
    if (line) return line
  }
}

const _items = {
  af: 'af-ZA',
  ar: 'ar-SA',
  az: 'az-AZ',
  be: 'be-BY',
  bg: 'bg-BG',
  bs: 'bs-BA',
  ca: 'ca-ES',
  cs: 'cs-CZ',
  cy: 'cy-GB',
  da: 'da-DK',
  de: 'de-DE',
  dv: 'dv-MV',
  el: 'el-GR',
  en: 'en-US',
  es: 'es-ES',
  et: 'et-EE',
  eu: 'eu-ES',
  fa: 'fa-IR',
  fi: 'fi-FI',
  fo: 'fo-FO',
  fr: 'fr-FR',
  gl: 'gl-ES',
  gu: 'gu-IN',
  he: 'he-IL',
  hi: 'hi-IN',
  hr: 'hr-HR',
  hu: 'hu-HU',
  hy: 'hy-AM',
  id: 'id-ID',
  is: 'is-IS',
  it: 'it-IT',
  ja: 'ja-JP',
  ka: 'ka-GE',
  kk: 'kk-KZ',
  kn: 'kn-IN',
  ko: 'ko-KR',
  kok: 'kok-IN',
  ky: 'ky-KG',
  lt: 'lt-LT',
  lv: 'lv-LV',
  mi: 'mi-NZ',
  mk: 'mk-MK',
  mn: 'mn-MN',
  mr: 'mr-IN',
  ms: 'ms-MY',
  mt: 'mt-MT',
  nb: 'nb-NO',
  nl: 'nl-NL',
  nn: 'nn-NO',
  ns: 'ns-ZA',
  pa: 'pa-IN',
  pl: 'pl-PL',
  ps: 'ps-AR',
  pt: 'pt-PT',
  qu: 'qu-EC',
  ro: 'ro-RO',
  ru: 'ru-RU',
  sa: 'sa-IN',
  se: 'se-SE',
  sk: 'sk-SK',
  sl: 'sl-SI',
  sq: 'sq-AL',
  sr: 'sr-SP',
  sv: 'sv-SE',
  sw: 'sw-KE',
  syr: 'syr-SY',
  ta: 'ta-IN',
  te: 'te-IN',
  th: 'th-TH',
  tl: 'tl-PH',
  tn: 'tn-ZA',
  tr: 'tr-TR',
  tt: 'tt-RU',
  uk: 'uk-UA',
  ur: 'ur-PK',
  uz: 'uz-UZ',
  vi: 'vi-VN',
  xh: 'xh-ZA',
  zh: 'zh-CN',
  zu: 'zu-ZA'
}
