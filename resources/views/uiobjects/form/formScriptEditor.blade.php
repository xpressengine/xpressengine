@php
    use Illuminate\Support\Arr;

    /**
     * @var array<string, mixed> $args
     */

@endphp


<div id="monaco"></div>
<textarea
        id="monaco_value"
        name="content"
        type="text"
        hidden
>
{{ Arr::get($args, 'value', '') }}
</textarea>

<style>
    #monaco {
        height: 500px;
    }
</style>

{{-- blade-formatter-disable --}}
<script>
    window.require.config({ paths: { vs: '/assets/vendor/monaco-editor/min/vs' } });
    window.require(['vs/editor/editor.main'], function () {
        var editor = window.monaco.editor.create(document.getElementById('monaco'), {
            theme: 'vs-dark',
            fontFamily: 'Nanum Gothic Coding',
            automaticLayout: true,
            language: 'html',
            value: ''
        });
        window.editor = editor;
        editor.onDidChangeModelContent(function () {
            $('#monaco_value').val(editor.getValue());
        });
        editor.setValue($('#monaco_value').val());
    });
</script>
{{-- blade-formatter-enable --}}
