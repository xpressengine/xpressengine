/* global $, daum */
$(document).off('click.xePostcode', '[data-xe-postcode]').on('click.xePostcode', '[data-xe-postcode]', function () {
  const fieldId = this.dataset.fieldId
  const root = this.closest('.xe-dynamicField')
  if (this.dataset.xePostcode === 'open') {
    execDaumPostcode(fieldId, root)
  } else {
    foldDaumPostcode(fieldId, root)
  }
})

function postcodePanel (fieldId, root) {
  if (root) return root.querySelector('[data-postcode-panel]')
  const legacy = document.getElementById(fieldId + '-daumPostcodeWrap')
  if (legacy) return legacy
  const trigger = Array.from(document.querySelectorAll('[data-xe-postcode="open"]'))
    .find(button => button.dataset.fieldId === String(fieldId))
  return trigger && document.getElementById(trigger.getAttribute('aria-controls'))
}

function foldDaumPostcode (fieldId, root) {
  $(postcodePanel(fieldId, root)).hide()
}

function execDaumPostcode (fieldId, root) {
  const panel = postcodePanel(fieldId, root)
  if (!panel) return
  const field = panel.closest('.xe-dynamicField')
  const postcode = field && field.querySelector('[data-postcode-value]')
  const address = field && field.querySelector('[data-postcode-address]')
  // 현재 scroll 위치를 저장해놓는다.
  const currentScroll = Math.max(document.body.scrollTop, document.documentElement.scrollTop)
  daum.postcode.load(function () {
    new daum.Postcode({
      oncomplete: function (data) {
      // 검색결과 항목을 클릭했을때 실행할 코드를 작성하는 부분.

        // 각 주소의 노출 규칙에 따라 주소를 조합한다.
        // 내려오는 변수가 값이 없는 경우엔 공백('')값을 가지므로, 이를 참고하여 분기 한다.
        let fullAddr = data.address // 최종 주소 변수
        if (data.addressType === 'R') {
          const extraAddr = [data.bname, data.buildingName].filter(Boolean).join(', ')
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
      },
      // 우편번호 찾기 화면 크기가 조정되었을때 실행할 코드를 작성하는 부분. iframe을 넣은 element의 높이값을 조정한다.
      onresize: function (size) {
        $(panel).height(size.height)
      },
      width: '100%',
      height: '100%'
    }).embed(panel)

    // iframe을 넣은 element를 보이게 한다.
    $(panel).show()
  })
}
