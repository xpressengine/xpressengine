import $ from 'jquery'
import config from 'xe/config'
import _ from 'lodash'

/**
 * @private
 * @FIXME
 * @description
 * <pre>
 * 다국어 입력 컴포넌트를 만드는 방식 2가지
 * 1)DOM data속성을 사용하여 document ready상태일 경우 ajax로 한번에 다국어를 요청하여 컴포넌트를 만든다.
 * - ajax이후 langEditorBoxRender 사용시 type이 'obj'로 들어감.
 *
 * 2)langEditorBoxRender:fn 외부에서 직접호출하여 컴포넌트를 만든다
 * - 컴포넌트 state에 다국어 정보가 없으면 하나의 컴포넌트에 대한 다국어 정보를 ajax로 요청하여 상태를 갱신한다.
 * </pre>
 * */
class LangEditorBox {
  constructor({
    $wrapper,
    seq,
    name,
    langKey,
    multiline,
    lines,
    autocomplete,
    placeholder,
    required
  }) {
    this.$wrapper = $wrapper
    this.seq = seq
    this.name = name
    this.langKey = langKey
    this.multiline = multiline
    this.lines = lines || []
    this.autocomplete = autocomplete
    this.placeholder = placeholder
    this.required = required

    var that = this
    window.XE.app('Lang').then(appLang => {
      $(function () {
        that.init()
      })
    })
  }

  init() {
    if (this.langKey && this.lines.length === 0) {
      window.XE.ajax({
        type: 'get',
        dataType: 'json',
        url: config.getters['router/origin'] + '/lang/lines/' + this.langKey,
        success: function (result) {
          this.setLines(result)
          this.render()
          this.bindEvents()
        }.bind(this)
      })
    } else {
      this.render()
      this.bindEvents()
    }
  }

  bindEvents() {
    this.$wrapper
      .off('focus.xeLangEditor', 'input, textarea')
      .on('focus.xeLangEditor', 'input, textarea', () => {
        const sub = this.$wrapper.find('.sub')
        if (sub.is(':hidden')) sub.slideDown('fast')
      })

    if (this.autocomplete) {
      this.$wrapper.find('input[type=text]:first,textarea:first').autocomplete({
        source: '/lang/search/' + config.getters['lang/current'].code,
        minLength: 1,
        focus: function (event, ui) {
          event.preventDefault()
        },

        select: function (event, ui) {
          this.setLines(ui.item.lines)
        }
      })
    }
  }

  render() {
    if (this.$wrapper.data('direct-inputs')) {
      this.renderDirectInputs()
      return
    }

    var _this = this
    var locale = config.getters['lang/default']
    var fallback = config.getters['lang/fallback']
    var resource = 'xe_lang_preprocessor://lang/seq/' + this.seq
    var value = this.getValueFromLinesWithLocale(locale.code) || ''
    var inputClass = this.multiline ? 'textarea' : 'text'
    var multiline = this.multiline
      ? `<input type="hidden" name="${resource + '/multiline'}" value="true" />`
      : ''

    var editor = this.getEditor(resource, locale.code, value)
    var subTemplate = ''

    fallback.forEach(function (locale, i) {
      var value = _this.getValueFromLinesWithLocale(locale.code) || ''
      var editor = _this.getEditor(resource, locale.code, value)

      subTemplate += [
        `<div key="${locale.code}" class="input-group">`,
        `${editor}`,
        `<span class="input-group-addon">`,
        `<span class="flag-code"><i class="${locale.code + ' xe-flag'}"></i>${
          locale.nativeName
        }</span>`,
        `</span>`,
        `</div>`
      ].join('\n')
    })

    var template = [
      `<div class="${inputClass}">`,
      `<input type="hidden" name="xe_use_request_preprocessor" value="Y"/>`,
      `<input type="hidden" name="${resource + '/name'}" value="${this.name}" />`,
      `<input type="hidden" name="${resource + '/key'}" value="${this.langKey || ''}" />`,
      `${multiline}`,
      `<input type="hidden" name="${this.name}" value="${this.langKey || ''}" />`,
      `<div key="${locale.code}" class="input-group">`,
      `${editor}`,
      `<span class="input-group-addon">`,
      `<span class="flag-code"><i class="${locale.code + ' xe-flag'}"></i>${
        locale.nativeName
      }</span>`,
      `</span>`,
      `</div>`,
      `<div class="sub">${subTemplate}</div>`,
      `</div>`
    ].join('\n')

    this.$wrapper.html(template)
    this.applyFieldMetadata()
  }

  renderDirectInputs() {
    const fields = Object.entries(this.$wrapper.data('direct-inputs'))
    const defaultLocale = config.getters['lang/default'].code
    const explicitPrimary = fields.findIndex(([, field]) => field.primary)
    const primary =
      explicitPrimary === -1
        ? fields.findIndex(([code]) => code === defaultLocale)
        : explicitPrimary
    if (primary > 0) fields.unshift(...fields.splice(primary, 1))

    const label = this.$wrapper.prev('label')
    const sub = $('<div class="sub">')
    const rows = $('<div>').addClass(this.multiline ? 'textarea' : 'text')
    fields.forEach(([code, field], index) => {
      const id = field.id || `input-${this.seq}-${code}`
      const input = $(
        this.multiline
          ? '<textarea class="form-control">'
          : '<input type="text" class="form-control">'
      )
        .attr({
          id,
          name: field.name,
          placeholder: field.placeholder,
          required: field.required || undefined,
          maxlength: this.$wrapper.data('maxlength'),
          'aria-label': `${field.ariaLabel || label.text().trim()} (${field.label})`
        })
        .prop('defaultValue', field.value == null ? '' : field.value)
      const flag = $('<span class="flag-code">')
      if (!field.primary) flag.append($('<i>').addClass(`${code} xe-flag`))
      flag.append(document.createTextNode(field.label))
      const row = $('<div class="input-group">').append(
        input,
        $('<span class="input-group-addon">').append(flag)
      )
      if (index === 0) {
        label.attr('for', id)
        rows.append(row)
      } else {
        sub.append(row)
      }
    })
    this.$wrapper.empty().append(rows.append(sub))
    this.applyFieldMetadata()
  }

  ensureElementId($element, suffix) {
    var id = $element.attr('id')
    if (!id) {
      id = 'lang-editor-' + this.seq + '-' + suffix
      $element.attr('id', id)
    }

    return id
  }

  labelElement() {
    var $formGroup = this.$wrapper.closest('.form-group')
    var $label = $formGroup.find('label:first')

    return $label.length > 0 ? $label : $()
  }

  descriptionElement() {
    var $formGroup = this.$wrapper.closest('.form-group')
    var $description = $formGroup.find('small, .help-block, .description, .desc').first()

    return $description.length > 0 ? $description : $()
  }

  applyFieldMetadata() {
    var logicalName = this.name || this.$wrapper.data('name') || ''
    var labelId = ''
    var descriptionId = ''
    var $label = this.labelElement()
    var $description = this.descriptionElement()

    if ($label.length > 0) {
      labelId = this.ensureElementId($label, 'label')
    }

    if ($description.length > 0) {
      descriptionId = this.ensureElementId($description, 'description')
    }

    this.$wrapper.find('input:not([type=hidden]), textarea').each(function () {
      var $field = $(this)
      if (labelId && !$field.attr('aria-label')) {
        $field.attr('aria-labelledby', labelId)
      } else if (logicalName && !$field.attr('aria-label')) {
        $field.attr('aria-label', logicalName)
      }

      if (descriptionId) {
        var describedBy = $field.attr('aria-describedby') || ''
        if ((' ' + describedBy + ' ').indexOf(' ' + descriptionId + ' ') === -1) {
          $field.attr(
            'aria-describedby',
            describedBy ? describedBy + ' ' + descriptionId : descriptionId
          )
        }
      }
    })
  }

  setLines(lines) {
    var _this = this
    this.lines = lines

    config.getters['lang/locales'].forEach(function (locale) {
      var selector = '#input-' + _this.seq + '-' + locale.code
      var value = _this.getValueFromLinesWithLocale(locale.code)
      $(selector).val(value)
    })
  }

  getValueFromLinesWithLocale(locale) {
    var lines = this.lines
    var i = lines.length
    var l = {}

    while (i--) {
      l = lines[i]
      if (l.locale == locale) {
        return l.value
      }
    }
  }

  getEditor(resource, locale, value) {
    var edit = null
    var id = 'input-' + this.seq + '-' + locale
    var name = resource + '/locale/' + locale
    var placeholder = this.placeholder || ''
    if (_.isArray(placeholder)) {
      const translated = _.find(placeholder, item => item.locale === locale)
      placeholder = translated ? translated.value : ''
    }
    const required =
      this.required === 'required' ||
      this.required === 'true' ||
      this.required === true ||
      this.required === 1
    const label = this.$wrapper.prev('label').text().trim()
    edit = $(
      this.multiline
        ? '<textarea class="form-control">'
        : '<input type="text" class="form-control">'
    )
      .attr({ id, name, placeholder, required: required || undefined })
      .attr('data-origin-value', value)
    if (this.multiline) {
      edit.text(value)
    } else {
      edit.attr('value', value)
    }
    if (label) edit.attr('aria-label', label)

    return edit.prop('outerHTML')
  }
}

var seq = 0
/**
 * target element에 LangEditorBox를 랜더링함.
 * @FIXME
 * @global
 * @function langEditorBoxRender
 * */
window.langEditorBoxRender = function ($data, type) {
  if (type === 'obj') {
    // { name, langKey, multiline, lines, autocomplete, target }
    let name = $data.name
    let langKey = $data.langKey
    let multiline = $data.multiline
    let lines = $data.lines
    let autocomplete = $data.autocomplete
    let target = $data.target
    let placeholder = $data.placeholder
    let required = $data.required
    new LangEditorBox({
      $wrapper: $($data.target),
      seq,
      name,
      langKey,
      multiline,
      lines,
      autocomplete,
      placeholder,
      required
    })
  } else {
    var name = $data.data('name')
    var langKey = $data.data('lang-key')
    var multiline = $data.data('multiline')
    var lines = $data.data('lines')
    var autocomplete = $data.data('autocomplete')
    var placeholder = $data.data('placeholder')
    var required = $data.data('required')

    new LangEditorBox({
      $wrapper: $data,
      seq,
      name,
      langKey,
      multiline,
      lines,
      autocomplete,
      placeholder,
      required
    })
  }

  seq++
}

// @FIXME
$(function () {
  renderLangEditorBox()
})

// @FIXME
function renderLangEditorBox() {
  let translationKeys = []
  let langObj = {}
  let editorConfigs = []
  let idx = 0

  if ($('.lang-editor-box').length > 0) {
    $('.lang-editor-box').each(function (key, i) {
      let $this = $(this)

      let name = $this.data('name')
      let langKey = $this.data('lang-key')
      let multiline = $this.data('multiline')
      let lines = $this.data('lines')
      let autocomplete = $this.data('autocomplete')
      let placeholder = $this.data('placeholder')
      let required = $this.data('required')

      if (langKey) {
        translationKeys.push(langKey)
      }

      if (placeholder) {
        translationKeys.push(placeholder)
      }

      editorConfigs.push({
        name,
        langKey,
        multiline,
        lines,
        autocomplete,
        placeholder,
        required,
        target: $this[0]
      })

      idx++
    })

    if (translationKeys.length > 0) {
      window.XE.ajax({
        type: 'post',
        dataType: 'json',
        url: config.getters['router/origin'] + '/lang/lines/many',
        data: {
          keys: translationKeys
        },
        success: function (translationsByKey) {
          $.each(translationsByKey, (translationKey, localizedLines) => {
            $.each(editorConfigs, function () {
              if (translationKey === this.langKey) {
                this.lines = localizedLines
              }
            })
          })
          $.each(editorConfigs, function () {
            if (_.hasIn(translationsByKey, this.placeholder) && !_.isEmpty(translationsByKey[this.placeholder])) {
              this.placeholder = translationsByKey[this.placeholder]
            }
            window.langEditorBoxRender(this, 'obj') // @FIXME
          })
        }
      })
    } else {
      $.each(editorConfigs, function () {
        window.langEditorBoxRender(this, 'obj') // @FIXME
      })
    }
  }

  window.XE.Validator.put('langrequired', function ($dst, parameters) {
    var $box = $dst.closest('.lang-editor-box')
    var direct = $box.data('direct-inputs')
    var field = direct && direct[config.getters['lang/default'].code]
    var $input = direct
      ? $box
          .find('input[type="text"], textarea')
          .filter(function () {
            return !field || this.name === field.name
          })
          .first()
      : $box.find("input[name^='xe_lang_preprocessor']:not(:hidden):first")
    var value = direct && !field ? '' : $input.val()
    var name = $box.data('valid-name') || $box.data('name')

    if (value === '' || (direct && typeof value === 'string' && value.trim() === '')) {
      window.XE.Validator.error(
        $input,
        window.XE.Lang.trans('validation.required', { attribute: name })
      )
      return false
    }

    return true
  })
}
