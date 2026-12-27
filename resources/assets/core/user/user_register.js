/* global $, XE */
$(function () {
  var $container = $('.user--signup, .user--reset-password, .__xe_settingPassword')
  var langs = {
    'min': function (rule) {
      return XE.Lang.trans('xe::validatorMin', {
        charCount: rule.options[0]
      })
    },
    'numeric': function () {
      return XE.Lang.trans('xe::passwordIncludeNumber')
    },
    'alpha': function () {
      return XE.Lang.trans('xe::passwordIncludeCharacter')
    },
    'special_char': function () {
      return XE.Lang.trans('xe::passwordIncludeSpecialCharacter')
    }
  }
  var evaluator = {
    min: function (val) {
      var item = XE._.find(passwordRules, function (o) {
        return o.type === 'min'
      })
      var min = Number(item.options[0])
      return val.length >= min ? 'success' : 'error'
    },
    numeric: function (val) {
      return val.search(/[0-9]/) !== -1 ? 'success' : 'error'
    },
    alpha: function (val) {
      return val.search(/[a-z]/i) !== -1 ? 'success' : 'error'
    },
    special_char: function (val) {
      return val.search(/[-_!@#$%^&*()+=|~`{}\[\]:";'<>?,.\/\\]/) !== -1 ? 'success' : 'error'
    }
  }
  var passwordRules = (function () {
    var rules = String(window.XE.options.passwordRules) || 'min:6'
    rules = rules.split('|')

    XE._.forEach(rules, function (rule, key) {
      rule = rule.split(':')
      var type = rule.shift()
      rules[key] = {
        type: type,
        options: rule,
        message: langs[type]({ type: type, options: rule })
      }
    })

    return rules
  })()

  if ($container.length) {
    bindEvent()
  }

  $('.xu-form-group').addClass('xu-form-group--large')

  function bindEvent() {
    $container.find('input').on('focusout', function () {
      var $this = $(this)
      var $form = $this.closest('form')
      var fieldName = $this.attr('name')
      if (
        $form.data('rule') &&
        typeof XE.Validator.rules[$form.data('rule')][fieldName] !== 'undefined'
      ) {
        XE.Validator.validate(
          $form,
          fieldName,
          XE.Validator.rules[$form.data('rule')][fieldName]
        ).then(
          function () {
            // if (!$this.is('[name=email]') && !$this.is('[name=display_name]') && !$this.is('[name=password]')) {
            if (!$this.is('[name=password],[name=password_confirmation]')) {
              $this.closest('.xu-form-group').find('.xu-form-group__validation').remove()
            }
          },
          function () {}
        )
      }
    })

    var $signup = $container.find('form[data-rule="join"]')
    $signup.find('[name=email]').on('focusout change', function () {
      var that = this
      var $this = $(this)
      var $form = $this.closest('form')

      XE.Validator.validate($form, 'email', XE.Validator.rules[$form.data('rule')].email).then(
        function (r) {
          // 메시지 제거
          $this.closest('.xu-form-group').find('.xu-form-group__validation').remove()

          if ($this.val().length) {
            checkDuplicate('email', 'email', that.value).then(
              function (result) {
                XE.Griper.form.fn.message(
                  $this,
                  result.data.message,
                  result.data.valid ? 'success' : 'error'
                )
              },
              function (e) {}
            )
          }
        },
        function () {}
      )
    })

    $signup.find('[name=login_id]').on('focusout change', function () {
      var that = this
      var $this = $(this)
      var $form = $this.closest('form')

      XE.Validator.validate(
        $form,
        'login_id',
        XE.Validator.rules[$form.data('rule')].login_id
      ).then(
        function (r) {
          // 메시지 제거
          $this.closest('.xu-form-group').find('.xu-form-group__validation').remove()

          if ($this.val().length) {
            checkDuplicate('login_id', 'login_id', that.value).then(
              function (result) {
                XE.Griper.form.fn.message(
                  $this,
                  result.data.message,
                  result.data.valid ? 'success' : 'error'
                )
              },
              function (e) {}
            )
          }
        },
        function () {}
      )
    })

    $signup.find('[name=display_name]').on('focusout change', function () {
      var that = this
      var $this = $(this)
      var $form = $this.closest('form')

      XE.Validator.validate(
        $form,
        'display_name',
        XE.Validator.rules[$form.data('rule')].display_name
      ).then(
        function (r) {
          // 메시지 제거
          $this.closest('.xu-form-group').find('.xu-form-group__validation').remove()

          if ($this.val().length) {
            checkDuplicate('name', 'display_name', that.value).then(
              function (result) {
                XE.Griper.form.fn.message(
                  $this,
                  result.data.message,
                  result.data.valid ? 'success' : 'error'
                )
              },
              function (e) {}
            )
          }
        },
        function () {}
      )
    })

    $('[name=password],[name=password_confirmation]').on(
      'focusin focusout keyup change',
      function (e) {
        var $this = $(this)

        // 메시지 제거
        $this.closest('.xu-form-group').find('.xu-form-group__validation').remove()

        var passwordStatuses = validatePassword(String($this.val()))

        if ($this.is('[name=password_confirmation]')) {
          var confirmation =
            $container.find('[name=password_confirmation]').val() &&
            $container.find('[name=password]').val() ===
              $container.find('[name=password_confirmation]').val()
              ? 'success'
              : 'error'
          XE.Griper.form.fn.message(
            $this,
            XE.Lang.trans('xe::enterPasswordConfirmation'),
            confirmation
          )
          $('body').stop()
        } else {
          XE._.forEach(passwordRules, function (rule) {
            XE.Griper.form.fn.message($this, rule.message, passwordStatuses[rule.type], false)
            $('body').stop()
          })
        }
      }
    )
  }

  function validatePassword(password) {
    var ruleStatuses = {
      confirmation: null
    }

    XE._.forEach(passwordRules, function (item) {
      ruleStatuses[item.type] = password ? evaluator[item.type](password) : null
    })

    return ruleStatuses
  }

  function checkDuplicate(column, fieldName, fieldValue) {
    var requestData = {}
    requestData[fieldName] = fieldValue

    return window.XE.post('auth/register/check/' + column, requestData)
  }
})

// 약관
$(function ($) {
  $('.__xe-register-agreements').each(function () {
    var $container = $(this)
    var $all = $container.find('.__xe-register-agreement-all')
    var $items = $container.find(
      '.__xe-register-agreement--require,.__xe-register-agreement--optional'
    )

    function syncAll() {
      $all.prop('checked', $items.length > 0 && !$items.is(':not(:checked)'))
    }

    $container.on('changed.register-agreement', syncAll)
    $container.on('all.register-agreement', function () {
      $items.prop('checked', $all.is(':checked'))
    })

    $all.on('change', function () {
      $container.trigger('all.register-agreement')
    })
    $items.on('change', function () {
      $container.trigger('changed.register-agreement')
    })

    syncAll()
  })
})
