/** @name jQuery widgetGenerator plugin */
;(function (exports, XE, $) {
  'use strict'

  var widgetForm = '#widgetForm'
  var skinForm = '#skinForm'
  var selectWidget = '.__xe_select_widget'
  var selectWidgetSkin = '.__xe_select_widgetskin'
  var widgetCodeSel = '.__xe_widget_code'
  var widgetInputs = '.widget-inputs'
  var setupCode = '.__xe_setup_code'
  var generateCode = '.__xe_generate_code'
  var _this

  // @deprecated ???
  $.fn.serializeObject = function () {
    var o = {}
    var a = this.serializeArray()
    $.each(a, function () {
      if (o[this.name]) {
        if (!o[this.name].push) {
          o[this.name] = [o[this.name]]
        }

        o[this.name].push(this.value || '')
      } else {
        o[this.name] = this.value || ''
      }
    })

    return o
  }

  var _applyPlugins = function () {
    $.fn.widgetGenerator = function (opt, cb) {
      var _this = this

      var _bindEvents = function () {
        _this.on('change', selectWidget, function () {
          var widget = this.value
          var $inputs = $(this).closest(widgetInputs)
          var $skins = $inputs.find('.widget-skins').empty()
          $inputs.find('.widget-form').empty()
          if (widget) {
            XE.page($skins.data('url'), $('<div>').appendTo($skins), { type: 'post', data: { widget: widget } })
          } else {
            _this.find(widgetCodeSel).val('')
          }
        })

        _this.on('change', selectWidgetSkin, function () {
          if (this.value === 'select-skin') return

          var $inputs = $(this).closest(widgetInputs)
          var $form = $inputs.find('.widget-form')
          if ($form.find('[name="@skin-id"]').val() === this.value) return

          var $settings = $form.find('.widget-skin-settings')
          var data = {}
          if ($settings.length) {
            data.skin_only = 1
          } else {
            var $skins = $(this).closest('.widget-skins')
            var code = $skins.attr('data-code')
            if (code && $skins.attr('data-widget') === $inputs.find(selectWidget).val()) {
              data.code = JSON.parse(code)
            }
          }

          // A late response must not replace a newer selection or a reopened form.
          var $target = $('<div>').appendTo(($settings.length ? $settings : $form).empty())
          XE.page($(this).find('option:selected').data('url'), $target, { type: 'post', data: data })
        })

        _this.on('click', setupCode, function () {
          var code = $(widgetCodeSel).val()
          var url = $(widgetInputs).data('url')

          WidgetCode.reset({
            url: url,
            target: '.widget-inputs',
            code: code
          })
        })

        _this.on('click', generateCode, function () {
          WidgetCode.generate(
            {
              widgetForm: '#widgetForm',
              skinForm: '#skinForm'
            },
            cb
          )
        })

        _this.data('widgetGeneratorBound', true)
      }

      if (!_this.data('widgetGeneratorBound')) {
        _bindEvents()
      }

      switch (typeof opt) {
        case 'string':
          // switch
          switch (opt) {
            case 'code':
              return _this.find(widgetCodeSel).val()
              break

            case 'generate':
              WidgetCode.generate(
                {
                  widgetForm: widgetForm,
                  skinForm: skinForm
                },
                cb
              )
              break

            case 'data':
              return _this.find(widgetForm).serializeObject()
              break
          }

          break
      }

      this.generate = function (cb) {
        WidgetCode.generate(
          {
            widgetForm: widgetForm,
            skinForm: skinForm
          },
          cb
        )
      }

      this.reset = function (code, callback) {
        WidgetCode.reset({
          url: $(widgetInputs).data('url'),
          code: code,
          target: widgetInputs,
          callback: callback
        })
      }

      return this
    }
  }

  var WidgetCode = (function () {
    return {
      /**
       * @private
       * @param {object} options
       * <pre>
       *     - {string} widgetForm selector
       *     - {string} skinForm selector
       * </pre>
       * @param {function} cb callback
       * */
      generate: function (options, cb) {
        var $form = $(options.widgetForm)
        var serializedForm = $form.serialize()

        XE.ajax({
          url: $form.attr('action'),
          type: $form.attr('method'),
          cache: false,
          data: serializedForm,
          dataType: 'json',
          success: function (data) {
            $('.__xe_widget_code').val(data.code)

            if (cb) {
              cb(data)
            }

            $('.widget-form').empty()
            $(selectWidget).find('option:eq(0)').prop('selected', 'selected').trigger('change')
          },

          error: function (data) {
            XE.toast(data.type, data.message)
          }
        })
      },
      /**
       * @private
       * @param {object} options
       * <pre>
       *     - {string} url
       *     - {string} target selector
       *     - {string} code
       * </pre>
       * */
      reset: function (options) {
        var url = options.url
        var code = options.code
        var target = options.target

        XE.page(
          url,
          target,
          {
            type: 'post',
            data: {
              code: code
            }
          },
          options.callback
        )
      },

      init: function () {
        _this = this

        _applyPlugins()

        return this
      }
    }
  })().init()
})(window, window.XE, window.jQuery)
