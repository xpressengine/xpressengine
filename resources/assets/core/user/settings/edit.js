var EmailBox = (function (XE, $) {
  var _this
  var _$wrapper = $()
  var _mails = []
  var _email = ''
  var _userId = ''

  var _bindEvents = function () {
    _$wrapper.on('click', '.btnDeleteEmail', function (e) {
      e.preventDefault()

      var $this = $(this)

      $this.css({ display: 'none' }).siblings().css({ display: 'inline-block' })
    })

    _$wrapper.on('click', '.btnDeleteEmailConfirm', function (e) {
      e.preventDefault()

      var $this = $(this)
      var email = $this.closest('li.list-group-item').find('[name=email]').val()

      _this.delete(email)
    })

    _$wrapper.on('click', '.btnDeleteEmailCancel', function (e) {
      e.preventDefault()

      var $this = $(this)

      $this.siblings().addBack().hide()
      $this.parent().find('.btnDeleteEmail').show()
    })

    _$wrapper.on('click', '#__xe_emailAddBtn', function () {
      var $input = $('#__xe_addedEmailInput')
      var email = $input.val()
      if (!email) {
        return
      }

      $input.val('')

      _this.add(email)
    })

    _$wrapper.on('change', '[name=email]', function (e) {
      var $this = $(this)
      var $liWrapper = $this.closest('li.list-group-item')
      var $ul = $liWrapper.closest('ul')

      $liWrapper.siblings().each(function () {
        var $li = $(this)

        if (!$li.find('> span.pull-right').length) {
          var emailActionsMarkup = '<span class="pull-right">'
          emailActionsMarkup +=
            '<a href="#" class="btn btn-sm btn-link btnDeleteEmail" style="display: inline-block;">삭제</a>'
          emailActionsMarkup +=
            '<a href="#" class="btn btn-sm btn-link btnDeleteEmailConfirm" style="display: none;">삭제확인</a>'
          emailActionsMarkup +=
            '<a href="#" class="btn btn-sm btn-link btnDeleteEmailCancel" style="display: none;">취소</a>'
          emailActionsMarkup += '</span>'

          $li.append(emailActionsMarkup)
        }
      })

      if ($liWrapper.find('> span.pull-right').length > 0) {
        $liWrapper.find('> span.pull-right').remove()
      }

      $ul.prepend($liWrapper.detach())
    })
  }

  return {
    init: function (opt) {
      _this = this
      _$wrapper = opt.$wrapper
      _email = opt.email
      _userId = opt.userId

      _bindEvents()

      _this.getEmailList()

      return this
    },

    getEmailList: function () {
      XE.get('settings.user.mail.list', { userId: _userId })
        .then(response => {
          _mails = response.data.mails
          _this.render(response.data.mails)
        })
        .catch(error => {
          XE.toast('danger', error, '.__xe_alertEmailModal')
        })
    },

    delete: function (email) {
      XE.post('settings.user.mail.delete', { userId: _userId, address: email })
        .then(response => {
          var i = _mails.indexOf(email)
          _mails.splice(i, 1)
          _this.render(_mails)
          XE.toast('success', '삭제하였습니다.', '.__xe_alertEmailModal')
        })
        .catch(error => {
          XE.toast('danger', error, '.__xe_alertEmailModal')
        })
    },

    add: function (email) {
      XE.post('settings.user.mail.add', { userId: _userId, address: email })
        .then(response => {
          var email = response.data.mail

          _mails.push(email)

          _this.render(_mails)

          XE.toast('success', '추가되었습니다.', '.__xe_alertEmailModal')
        })
        .catch(error => {
          XE.toast('danger', error, '.__xe_alertEmailModal')
        })
    },

    render: function (emails) {
      var $content = $('<div>')

      if (emails.length > 0) {
        var $list = $('<ul class="list-group">').appendTo($content)
        emails.forEach(function (email) {
          var selected = email.address === _email
          var $item = $('<li class="list-group-item clearfix">').appendTo($list)
          var $radio = $('<input type="radio" name="email">').val(email.address).prop('checked', selected)
          $('<label>').text(' ' + email.address).prepend($radio).appendTo($item)

          if (!selected) {
            $item.append(
              '<span class="pull-right">' +
                '<a href="#" class="btn btn-sm btn-link btnDeleteEmail" style="display: inline-block;">삭제</a>' +
                '<a href="#" class="btn btn-sm btn-link btnDeleteEmailConfirm" style="display: none;">삭제확인</a>' +
                '<a href="#" class="btn btn-sm btn-link btnDeleteEmailCancel" style="display: none;">취소</a>' +
              '</span>'
            )
          }
        })
      }

      $content.append(
        '<div class="input-group input-group-sm" style="margin-bottom: 20px;">' +
          '<input type="text" class="form-control" id="__xe_addedEmailInput" placeholder="이메일을 입력하세요">' +
          '<span class="input-group-btn"><button id="__xe_emailAddBtn" class="btn btn-default" type="button">추가</button></span>' +
        '</div>'
      )
      _$wrapper.empty().append($content)
    }
  }
})(window.XE, window.jQuery)

window.jQuery(function ($) {
  $('.__xe_settingEmail').click(function () {
    $('.__xe_emailView').slideToggle()
    $('#__xe_emailSetting').slideToggle()
  })

  EmailBox.init({
    $wrapper: $('#__xe_emailSetting'),
    userId: $('#__xe_emailSetting').data('user-id'),
    email: $('#__xe_emailSetting').data('email')
  })
})
