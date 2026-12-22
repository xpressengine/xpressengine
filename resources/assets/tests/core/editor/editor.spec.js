import { expect } from 'chai'
import Editor from 'xe/editor'
import { EditorDefineError } from 'xe/editor/errors/editor.error'
import { requireOptions } from '../../../core/editor/editorValidation'
import EditorDefine from '../../../core/editor/editorDefine'
import { EditorToolDefineError } from '../../../core/editor/errors/editor.error'
import sinon from 'sinon'

/* global describe, it, before, beforeEach, afterEach */

describe('Editor', function () {
  describe('legacy instance', function () {
    // @deprecated
    it('window.XEeditor를 노출해야 함', function () {
      expect(window.XEeditor).to.be.an.instanceof(Editor)
    })
    // it('tools define/get 메소드를 가짐', function () {
    //   expect(window.XEeditor.tools).to.be.an('object')
    //   expect(window.XEeditor.tools).to.respondTo('define')
    //   expect(window.XEeditor.tools).to.respondTo('get')
    // })
    // it('몇가지 메소드를 유지해야 함', function () {
    //   expect(window.XEeditor).to.respondTo('getDomSelector')
    // })
  })

  // describe('instance', function () {
  //   it('instance', function () {
  //     expect(Editor).to.be.an.instanceof(Editor.constructor)
  //   })
  // })

  describe('interface', function () {
    beforeEach(function () {
      sinon.stub(console, 'error')
    })

    afterEach(function () {
      console.error.restore()
    })

    describe('Editor 정의', function () {
      const editorInstance = new Editor()
      it('validation 실패 시 에디터 등록 이벤트를 내보내지 않음', function () {
        const emitted = sinon.spy(editorInstance, '$$emit')
        try {
          editorInstance.define({ editorSettings: {}, interfaces: {} })
          expect(emitted.calledWith('editor.define')).to.be.false
        } finally {
          emitted.restore()
        }
      })

      before(function () {
        const editorOptions = {
          editorSettings: { name: 'MyEditor' },
          interfaces: {}
        }
        Object.entries(requireOptions.interfaces).forEach(element => {
          editorOptions.interfaces[element[1]] = () => {}
        })

        editorInstance.define(editorOptions)
      })

      describe('이름으로 정의된 에디터를 가져올 수 있음', function () {
        it('다른 에디터가 먼저 정의되어도 요청한 에디터를 기다림', async function () {
          const pending = editorInstance.getEditor('LateEditor')
          const interfaces = {}
          requireOptions.interfaces.forEach(name => {
            interfaces[name] = () => {}
          })

          editorInstance.define({ editorSettings: { name: 'OtherEditor' }, interfaces })
          editorInstance.define({ editorSettings: { name: 'LateEditor' }, interfaces })

          expect((await pending).name).to.equal('LateEditor')
        })

        it('getEditor()는 Promise를 반환 함', function () {
          expect(editorInstance.getEditor('MyEditor')).to.be.an.instanceof(Promise)
        })

        it('getEditor() onFulfilled 시 EditorDefine instance를 argument로 전달 받음', function (done) {
          editorInstance.getEditor('MyEditor').then(isEditorInstance => {
            expect(isEditorInstance).to.be.an.instanceof(EditorDefine)
            done()
          })
        })
      })
    })

    describe('EditorTool 정의', function () {
      const editorInstance = new Editor()
      const editorToolOptions = {
        id: 'MyEditorTool',
        events: {}
      }
      Object.entries(requireOptions.tools.events).forEach(element => {
        editorToolOptions.events[element[1]] = () => {}
      })

      it('validation 실패하면 console error 출력', function () {
        editorInstance.defineTool({})
        expect(console.error.called).to.be.true
      })
    })
  })
})
