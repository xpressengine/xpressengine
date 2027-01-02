import $ from 'jquery'
import XE from 'xe'
import _ from 'lodash'

// TODO:: mouseover,

const Keys = {
  ENTER: 13,
  TAB: 9,
  BACKSPACE: 8,
  UP_ARROW: 38,
  DOWN_ARROW: 40,
  ESCAPE: 27
}

function tagLabel(tag, prefix) {
  const name = tag.display_name || tag.name
  if (prefix !== '%') return prefix + name

  const description = tag.description ? ` — ${tag.description}` : ''
  return `%${name}${description} (#${tag.id})`
}

class Permission {
  constructor({ $wrapper, key, userSearchUrl, groupSearchUrl, permission, type, vgroupAll }) {
    this.$wrapper = $wrapper
    this.key = key
    this.userSearchUrl = userSearchUrl
    this.groupSearchUrl = groupSearchUrl
    this.permission = permission
    this.permission.exceptGroup = this.permission.exceptGroup || []
    this.type = type
    this.vgroupAll = vgroupAll
    this.query = ''
    this.suggestion = []
    this.placeholder = XE.Lang.trans('xe::explainIncludeUserOrGroup')
    this.selectedIndex = ''
    this.includeSelectedIndex = -1
    this.excludeSelectedIndex = -1
    this.MIN_QUERY_LENGTH = 2
  }

  bindEvents() {
    var _this = this

    this.$wrapper.on('change', '.chkModeAble', function (e) {
      var $target = $(e.target)
      var checked = $target.is(':checked')

      if (checked) {
        _this.$wrapper.find('input:not(.chkModeAble)').prop('disabled', true)
      } else {
        _this.$wrapper.find('input:not(.chkModeAble)').prop('disabled', false)
      }
    })

    this.$wrapper.on('keydown', '.inputUserGroup', function (e) {
      var query = e.target.value.trim()
      var $this = $(this)
      var keyCode = e.keyCode
      var $ul = $this.parent().find('.ReactTags__suggestions ul')
      var dataInput = $this.data('input') // include, exclude

      if (query.length >= _this.MIN_QUERY_LENGTH) {
        if ($ul.length > 0) {
          var index = parseInt($this.data('index'), 10)
          var focusedIndex = 0

          switch (keyCode) {
            case Keys.UP_ARROW:
              if (index == 0) {
                focusedIndex = $ul.find('li').length - 1
              } else {
                focusedIndex = index - 1
              }

              $this.data('index', focusedIndex)
              $ul.find('li').eq(focusedIndex).addClass('active').siblings().removeClass('active')

              break
            case Keys.DOWN_ARROW:
              if (index == $ul.find('li').length - 1) {
                focusedIndex = 0
              } else {
                focusedIndex = index + 1
              }

              $this.data('index', focusedIndex)
              $ul.find('li').eq(focusedIndex).addClass('active').siblings().removeClass('active')

              break
            case Keys.ENTER:
            case Keys.TAB:
              e.preventDefault()

              if ($ul.find('li.active').length > 0) {
                var tag = $ul.find('li.active').data('tag')
                var name = ''
                var pType = ''
                var prefix = ''

                // user
                if ($ul.data('target') === 'user') {
                  // include
                  if (dataInput === 'include') {
                    name = _this.type + 'User'
                    pType = 'user'
                    prefix = '@'
                    // exclude
                  } else {
                    name = _this.type + 'Except'
                    pType = 'except'
                    prefix = '@'
                  }
                  // group
                } else {
                  name = _this.type + (dataInput === 'include' ? 'Group' : 'ExceptGroup')
                  pType = dataInput === 'include' ? 'group' : 'exceptGroup'
                  prefix = '%'
                }

                var pTypes = _this.permission[pType]
                var bSameWord = false

                if (pTypes.length > 0) {
                  pTypes.forEach(function (type, i) {
                    if (type.id === tag.id) {
                      bSameWord = true
                    }
                  })

                  if (!bSameWord) {
                    _this.permission[pType].push(tag)
                  }
                } else {
                  _this.permission[pType].push(tag)
                }

                var ids = _this.permission[pType].map(function (tag) {
                  return tag.id
                })

                if (!bSameWord) {
                  $ul
                    .closest('.ReactTags__tags')
                    .find('[name=' + name + ']')
                    .val(ids.join().trim())
                  $ul
                    .closest('.ReactTags__tags')
                    .find('.' + pType + 'Wrap')
                    .append(
                      `<span class="ReactTags__tag">${_.escape(
                        tagLabel(tag, prefix)
                      )}<a class="ReactTags__remove btnRemoveTag" data-id="${_.escape(
                        tag.id
                      )}">x</a></span>`
                    )
                }

                $ul.remove()
                $this.val('').data('index', -1).focus()
              }

              e.preventDefault() // prevent tab

              break
            case Keys.ESCAPE:
              _this[dataInput + 'SelectedIndex'] = 0
              $ul.parent().empty()
              $this.focus()
              break
          }
        }
      } else {
        if (Keys.BACKSPACE === keyCode) {
          var $tag = $this.closest('.ReactTags__tags').find('.ReactTags__selected span')
          if (!query && $tag.length > 0) {
            _this.removeTag($tag.eq($tag.length - 1))
          }
        }
      }
    })

    this.$wrapper.find('.ReactTags__suggestions').on('mouseenter', 'li', function () {
      var $this = $(this)

      $this.addClass('active').siblings().removeClass('active')
    })

    this.$wrapper.find('.ReactTags__suggestions').on('click', 'li', function () {
      var $this = $(this)
      var tag = $this.data('tag')
      var $ul = $this.closest('ul')
      var $input = $this.closest('.ReactTags__tagInput').find('input:text')
      var dataInput = $input.data('input')
      var name = ''
      var pType = ''
      var prefix = ''

      if ($ul.data('target') === 'user') {
        // include
        if (dataInput === 'include') {
          name = _this.type + 'User'
          pType = 'user'
          prefix = '@'
          // exclude
        } else {
          name = _this.type + 'Except'
          pType = 'except'
          prefix = '@'
        }
        // group
      } else {
        name = _this.type + (dataInput === 'include' ? 'Group' : 'ExceptGroup')
        pType = dataInput === 'include' ? 'group' : 'exceptGroup'
        prefix = '%'
      }

      var pTypes = _this.permission[pType]
      var bSameWord = false

      if (pTypes.length > 0) {
        pTypes.forEach(function (type, i) {
          if (type.id === tag.id) {
            bSameWord = true
          }
        })

        if (!bSameWord) {
          _this.permission[pType].push(tag)
        }
      } else {
        _this.permission[pType].push(tag)
      }

      var ids = _this.permission[pType].map(function (tag) {
        return tag.id
      })

      if (!bSameWord) {
        $ul
          .closest('.ReactTags__tags')
          .find('[name=' + name + ']')
          .val(ids.join().trim())
        $ul
          .closest('.ReactTags__tags')
          .find('.' + pType + 'Wrap')
          .append(
            `<span class="ReactTags__tag">${_.escape(
              tagLabel(tag, prefix)
            )}<a class="ReactTags__remove btnRemoveTag" data-id="${_.escape(tag.id)}">x</a></span>`
          )
      }

      $ul.remove()
      $input.val('').data('index', -1).focus()
    })

    this.$wrapper.on('keyup', '.inputUserGroup', function (e) {
      var query = e.target.value.trim()
      var $this = $(this)
      var keyCode = e.keyCode

      if (query.length >= _this.MIN_QUERY_LENGTH) {
        if (
          [Keys.ENTER, Keys.TAB, Keys.UP_ARROW, Keys.DOWN_ARROW, Keys.ESCAPE, 37, 39].indexOf(
            keyCode
          ) == -1
        ) {
          var permissionMarkup = ''
          permissionMarkup += `<ul>`
          permissionMarkup += `<li>Searching ... <span class="spinner" role="spinner"><span class="spinner-icon"></span></span></li>`
          permissionMarkup += `</ul>`

          $this.parent().find('.ReactTags__suggestions').html(permissionMarkup)

          var identifier = query.substr(0, 1)
          switch (identifier) {
            case '@':
              query = query.substr(1, query.length)
              _this.searchUser($this, query)
              break

            case '%':
              query = query.substr(1, query.length)
              _this.searchGroup($this, query)
              break

            default:
              break
          }
        }
      } else {
        $this.parent().find('.ReactTags__suggestions').empty()
      }
    })

    this.$wrapper.on('click', '.btnRemoveTag', function (e) {
      e.preventDefault()

      _this.removeTag($(this).closest('span'))
    })
  }

  makeIt(itemName, query) {
    var escapedRegex = query.trim().replace(/[-\\^$*+?.()|[\]{}]/g, '\\$&')
    var r = RegExp(escapedRegex, 'gi')
    var html = ''
    var lastIndex = 0
    itemName.replace(r, function (match, index) {
      html += _.escape(itemName.slice(lastIndex, index)) + '<mark>' + _.escape(match) + '</mark>'
      lastIndex = index + match.length
      return match
    })
    return html + _.escape(itemName.slice(lastIndex))
  }

  removeTag($target) {
    var _this = this
    var pType = $target.closest('.ReactTags__selected').data('ptype')
    var id = $target.find('.btnRemoveTag').attr('data-id')
    var name = ''

    switch (pType) {
      case 'user':
        name = _this.type + 'User'
        break
      case 'except':
        name = _this.type + 'Except'
        break
      case 'group':
        name = _this.type + 'Group'
        break
      case 'exceptGroup':
        name = _this.type + 'ExceptGroup'
        break
    }

    var pTypes = _this.permission[pType]

    var index = pTypes.findIndex(tag => String(tag.id) === String(id))
    if (index !== -1) pTypes.splice(index, 1)

    var ids = _this.permission[pType].map(function (tag) {
      return tag.id
    })

    $target
      .closest('.ReactTags__tags')
      .find('[name=' + name + ']')
      .val(ids.join().trim())
    $target.remove()
  }

  searchUser($input, keyword) {
    var _this = this
    var searchUserUrl = _this.userSearchUrl

    XE.ajax({
      url: searchUserUrl + '/' + encodeURIComponent(keyword),
      method: 'get',
      dataType: 'json',
      cache: false,
      success: function (data) {
        if (data.length > 0) {
          var permissionMarkup = ''
          permissionMarkup += `<ul data-target="user">`

          data.forEach(function (item, i) {
            permissionMarkup += `<li class="" data-tag='${_.escape(JSON.stringify(item))}'>`
            permissionMarkup += `<span>${_this.makeIt(item.display_name || item.name, keyword)}</span>`
            permissionMarkup += `</li>`
          })

          permissionMarkup += `</ul>`

          $input.parent().find('.ReactTags__suggestions').html(permissionMarkup)
        } else {
          $input.parent().find('.ReactTags__suggestions').empty()
        }
      },
      error: function (xhr, status, err) {}
    })
  }

  searchGroup($input, keyword) {
    var _this = this
    var searchGroupUrl = _this.groupSearchUrl

    XE.ajax({
      url: searchGroupUrl + '/' + encodeURIComponent(keyword),
      method: 'get',
      dataType: 'json',
      cache: false,
      success: function (data) {
        // TODO:: view renderin
        if (data.length > 0) {
          var permissionMarkup = ''
          permissionMarkup += `<ul data-target="group">`

          data.forEach(function (item, i) {
            const label = tagLabel(item, '%')
            permissionMarkup += `<li title="${_.escape(label)}" data-tag='${_.escape(JSON.stringify(item))}'>`
            permissionMarkup += `<span>${_this.makeIt(label, keyword)}</span>`
            permissionMarkup += `</li>`
          })

          permissionMarkup += `</ul>`

          $input.parent().find('.ReactTags__suggestions').html(permissionMarkup)
        } else {
          $input.parent().find('.ReactTags__suggestions').empty()
        }
      },
      error: function (xhr, status, err) {}
    })
  }

  render() {
    var _this = this
    var mode = this.permission.mode
    var rating = this.permission.rating
    var modeEnable = false
    var permissionTypes = [
      { value: 'super', name: XE.Lang.trans('xe::userRatingAdministrator') },
      { value: 'manager', name: XE.Lang.trans('xe::userRatingManager') },
      { value: 'user', name: XE.Lang.trans('xe::user') },
      { value: 'guest', name: XE.Lang.trans('xe::guest') }
    ]

    var disabled = false

    if (mode === 'manual' || mode === 'inherit') {
      modeEnable = true
      if (mode !== 'manual') {
        disabled = true
      }
    }

    var includeGroups = this.permission.group.map(function (group) {
      return group.id
    })

    var includeUsers = this.permission.user.map(function (user) {
      return user.id
    })

    var excludeUsers = this.permission.except.map(function (user) {
      return user.id
    })

    var excludeGroups = this.permission.exceptGroup.map(function (group) {
      return group.id
    })

    var permissionMarkup = ''
    permissionMarkup += `<div>`

    if (modeEnable) {
      var checked = mode === 'inherit' ? 'checked="checked"' : ''

      permissionMarkup += `<div class="form-group">`
      permissionMarkup += `<div class="checkbox">`
      permissionMarkup += `<label><input type="checkbox" name="${
        this.type + 'Mode'
      }" class="chkModeAble" value="inherit" ${checked} /> ${_.escape(
        XE.Lang.trans('xe::inheritMode')
      )}</label>`
      permissionMarkup += `</div>`
      permissionMarkup += `</div>`
    }

    permissionMarkup += `<div class="form-group">`
    permissionMarkup += `<label>${_.escape(XE.Lang.trans('xe::userRating'))}</label>`
    permissionMarkup += '<div class="radio">'
    permissionTypes.forEach(function (permissionType) {
      var checked = permissionType.value == rating ? 'checked' : ''

      permissionMarkup += `<label><input type="radio" ${disabled ? 'disabled="disabled"' : ''} name="${
        _this.type + 'Rating'
      }" value="${permissionType.value}" ${checked ? 'checked="checked"' : ''} /> ${
        _.escape(permissionType.name)
      } &nbsp;</label>`
    })
    permissionMarkup += `</div>`
    permissionMarkup += `</div>`
    permissionMarkup += `<div class="form-group">`
    permissionMarkup += `<label>${_.escape(XE.Lang.trans('xe::includeUserOrGroup'))}</label>`
    permissionMarkup += `<div class="ReactTags__tags">`

    permissionMarkup += `<div class="ReactTags__selected groupWrap" data-ptype="group">`
    this.permission.group.forEach(function (g) {
      var tag = g
      var label = tagLabel(tag, '%')

      permissionMarkup += `<span class="ReactTags__tag">${_.escape(
        label
      )}<a href="#" class="ReactTags__remove btnRemoveTag" data-id="${_.escape(
        tag.id
      )}">x</a></span>`
    })
    permissionMarkup += '</div>'

    permissionMarkup += '<div class="ReactTags__selected userWrap" data-ptype="user">'
    this.permission.user.forEach(function (tag) {
      var label = '@' + (tag.display_name || tag.name)

      permissionMarkup += `<span class="ReactTags__tag">${_.escape(
        label
      )}<a href="#" class="ReactTags__remove btnRemoveTag" data-id="${_.escape(
        tag.id
      )}">x</a></span>`
    })
    permissionMarkup += `</div>`

    permissionMarkup += `<div class="ReactTags__tagInput">`
    permissionMarkup += `<input type="text" placeholder="${_.escape(
      this.placeholder
    )}" class="form-control inputUserGroup" data-input="include" ${
      disabled ? 'disabled="disabled"' : ''
    } value="${_.escape(this.query)}" data-index="-1" />` // TODO:: PermissionInclude handleKeyDown
    permissionMarkup += `<div class="ReactTags__suggestions" data-input="include"></div>`
    permissionMarkup += `</div>` // ReactTags__tagInput
    permissionMarkup += `<input type="hidden" name="${_.escape(
      this.type + 'Group'
    )}" class="form-control includeGroups" value="${_.escape(includeGroups.join().trim())}" />`
    permissionMarkup += `<input type="hidden" name="${_.escape(
      this.type + 'User'
    )}" class="form-control includeUsers" value="${_.escape(includeUsers.join().trim())}" />`
    permissionMarkup += `</div>` // ReactTags__tags
    permissionMarkup += `</div>` // form-group

    if (this.vgroupAll.length >= 1) {
      permissionMarkup += `<div class="form-group">`
      permissionMarkup += `<label>${_.escape(XE.Lang.trans('xe::includeVGroup'))}</label>`

      permissionMarkup += _this.vgroupAll.map(function (data) {
        var checked = false

        var inArray = function (val, arr) {
          for (var i = 0; i < arr.length; i++) {
            if (arr[i] == val) {
              return i
            }
          }

          return -1
        }

        if (inArray(data.id, this.permission.vgroup) != -1) {
          checked = true
        }

        return `<label><input type="checkbox" ${
          disabled ? 'disabled="disabled"' : ''
        } name="${_this.type + 'VGroup[]'}" value="${_.escape(data.id)}" ${checked ? 'checked="checked"' : ''} /> ${_.escape(data.title)} &nbsp;</label>`
      })

      permissionMarkup += '</div>'
    }

    permissionMarkup += `<div class="form-group">`
    permissionMarkup += `<label>${_.escape(XE.Lang.trans('xe::excludeUserOrGroup'))}</label>`
    permissionMarkup += `<div class="ReactTags__tags">`
    permissionMarkup += `<div class="ReactTags__selected exceptWrap" data-ptype="except">`

    this.permission.except.forEach(function (tag) {
      var label = tag.display_name || tag.name
      label = '@' + label

      permissionMarkup += `<span class="ReactTags__tag">${_.escape(
        label
      )}<a href="#" class="ReactTags__remove btnRemoveTag" data-id="${_.escape(
        tag.id
      )}">x</a></span>`
    })

    permissionMarkup += `</div>`
    permissionMarkup += `<div class="ReactTags__selected exceptGroupWrap" data-ptype="exceptGroup">`
    this.permission.exceptGroup.forEach(function (tag) {
      var label = tagLabel(tag, '%')
      permissionMarkup += `<span class="ReactTags__tag">${_.escape(
        label
      )}<a href="#" class="ReactTags__remove btnRemoveTag" data-id="${_.escape(
        tag.id
      )}">x</a></span>`
    })
    permissionMarkup += `</div>`
    permissionMarkup += `<div class="ReactTags__tagInput">`
    permissionMarkup += `<input type="text" placeholder="${_.escape(
      XE.Lang.trans('xe::explainExcludeUserOrGroup')
    )}" class="form-control inputUserGroup" data-input="exclude" ${
      disabled ? 'disabled="disabled"' : ''
    } data-index="-1" />` // TODO:: PermissionExclude handleKeyDown
    permissionMarkup += `<div class="ReactTags__suggestions" data-input="exclude"></div>`
    permissionMarkup += `</div>` // ReactTags__tagInput
    permissionMarkup += `<input type="hidden" name="${_.escape(
      this.type + 'Except'
    )}" class="form-control excludeUsers" value="${_.escape(excludeUsers.join().trim())}" />`
    permissionMarkup += `<input type="hidden" name="${_.escape(
      this.type + 'ExceptGroup'
    )}" class="form-control excludeGroups" value="${_.escape(excludeGroups.join().trim())}" />`
    permissionMarkup += `</div>` // ReactTags__tags
    permissionMarkup += `</div>` // form-group

    permissionMarkup += `</div>`

    this.$wrapper.html(permissionMarkup)
  }
}

$('.__xe__uiobject_permission').each(function (i) {
  var $this = $(this)
  var permission = $this.data('data')

  var key = $this.data('key')
  var type = $this.data('type')
  var userSearchUrl = $this.data('userUrl')
  var groupSearchUrl = $this.data('groupUrl')
  var vgroupAll = $this.data('vgroupAll')

  var p = new Permission({
    $wrapper: $this,
    key,
    userSearchUrl,
    groupSearchUrl,
    permission,
    type,
    vgroupAll
  })
  p.render()
  p.bindEvents()
})
