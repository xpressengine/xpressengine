var KAKAO_POSTCODE_SRC = 'https://t1.kakaocdn.net/mapjsapi/bundle/postcode/prod/postcode.v2.js'
var kakaoPostcodeCallbacks = null

function getPostcodeConstructor() {
  return (window.kakao && window.kakao.Postcode) || (window.daum && window.daum.Postcode) || null
}

function loadKakaoPostcode(callback) {
  var Postcode = getPostcodeConstructor()
  if (Postcode) {
    callback(Postcode)
    return
  }
  if (kakaoPostcodeCallbacks) {
    kakaoPostcodeCallbacks.push(callback)
    return
  }
  kakaoPostcodeCallbacks = [callback]
  var script = document.createElement('script')
  script.src = KAKAO_POSTCODE_SRC
  var complete = function (Postcode, error) {
    var callbacks = kakaoPostcodeCallbacks
    kakaoPostcodeCallbacks = null
    callbacks.forEach(function (fn) {
      fn(Postcode, error)
    })
  }
  script.onload = function () {
    var Postcode = getPostcodeConstructor()
    complete(Postcode, Postcode ? null : new Error('우편번호 서비스를 불러오지 못했습니다.'))
  }
  script.onerror = function () {
    complete(null, new Error('우편번호 서비스를 불러오지 못했습니다.'))
  }
  document.head.appendChild(script)
}

$(document)
  .off('click.xePostcode', '[data-xe-postcode]')
  .on('click.xePostcode', '[data-xe-postcode]', function () {
    var fieldId = this.getAttribute('data-field-id')
    var root = $(this).closest('.xe-dynamicField')[0]
    if (this.getAttribute('data-xe-postcode') === 'open') {
      execDaumPostcode(fieldId, root)
    } else {
      foldDaumPostcode(fieldId, root)
    }
  })

function postcodePanel(fieldId, root) {
  if (root) return root.querySelector('[data-postcode-panel]')
  var legacy = document.getElementById(fieldId + '-daumPostcodeWrap')
  if (legacy) return legacy
  var trigger = $('[data-xe-postcode="open"]').filter(function () {
    return this.getAttribute('data-field-id') === String(fieldId)
  })[0]
  return trigger && document.getElementById(trigger.getAttribute('aria-controls'))
}

function foldDaumPostcode(fieldId, root) {
  $(postcodePanel(fieldId, root)).hide()
}

function execDaumPostcode(fieldId, root) {
  loadKakaoPostcode(function (Postcode, error) {
    if (error) {
      window.XE.toast('danger', error.message)
      return
    }
    openPostcode(fieldId, root, Postcode)
  })
}
function openPostcode(fieldId, root, Postcode) {
  var panel = postcodePanel(fieldId, root)
  if (!panel) return
  var field = $(panel).closest('.xe-dynamicField')[0]
  var postcode = field && field.querySelector('[data-postcode-value]')
  var address = field && field.querySelector('[data-postcode-address]')
  var currentScroll = Math.max(document.body.scrollTop, document.documentElement.scrollTop)
  new Postcode({
    oncomplete: function (data) {
      // 검색결과 항목을 클릭했을때 실행할 코드를 작성하는 부분.

      // 각 주소의 노출 규칙에 따라 주소를 조합한다.
      // 내려오는 변수가 값이 없는 경우엔 공백('')값을 가지므로, 이를 참고하여 분기 한다.
      var fullAddr = data.address // 최종 주소 변수
      if (data.addressType === 'R') {
        var extraAddr = [data.bname, data.buildingName].filter(Boolean).join(', ')
        if (extraAddr) {
          fullAddr += ' (' + extraAddr + ')'
        }
      }

      // 우편번호와 주소 정보를 해당 필드에 넣는다.
      $(postcode || document.getElementsByName(fieldId + '_postcode')).val(data.zonecode)
      $(address || document.getElementsByName(fieldId + '_address1')).val(fullAddr)

      // iframe을 넣은 element를 안보이게 한다.
      // (autoClose:false 기능을 이용한다면, 아래 코드를 제거해야 화면에서 사라지지 않는다.)
      $(panel).hide()

      // 우편번호 찾기 화면이 보이기 이전으로 scroll 위치를 되돌린다.
      document.body.scrollTop = currentScroll
      $(
        field
          ? field.querySelector('[data-postcode-detail]') ||
              field.querySelector('[name="' + fieldId + '_address2"]')
          : document.getElementsByName(fieldId + '_address2')
      ).trigger('focus')
    },
    width: '100%',
    height: '100%'
  }).embed(panel)

  // iframe을 넣은 element를 보이게 한다.
  $(panel).show()
}
$(document)
  .off('click.xePostcodeReadonly', '.xe-df-address input[readonly]:not([disabled])')
  .on('click.xePostcodeReadonly', '.xe-df-address input[readonly]:not([disabled])', function () {
    var field = $(this).closest('.xe-dynamicField')[0]
    var address = $(this).closest('.xe-df-address')[0]
    execDaumPostcode(address.getAttribute('data-field-id'), field)
  })
