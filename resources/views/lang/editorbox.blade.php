@php
    use App\Facades\XeFrontend;

    /**
     * @var string|null $name
     */
    /**
     * @var string|null $langKey
     */
    /**
     * @var bool|int|string|null $multiline
     */
    /**
     * @var array<int, object>|null $lines
     */

    XeFrontend::js('/assets/vendor/jqueryui/jquery-ui.min.js')->appendTo('head')->load();

    XeFrontend::css('/assets/vendor/jqueryui/jquery-ui.min.css')->load();

    XeFrontend::js('/assets/core/lang/langEditorBox.bundle.js')->appendTo('head')->load();

    XeFrontend::css('/assets/core/lang/langEditorBox.css')->load();
@endphp
<div
        class="lang-editor-box"
        data-name="{!! isset($name) ? htmlspecialchars($name, ENT_QUOTES, 'UTF-8') : '' !!}"
        data-lang-key="{!! isset($langKey) ? htmlspecialchars($langKey, ENT_QUOTES, 'UTF-8') : '' !!}"
        data-multiline="{!! isset($multiline) ? htmlspecialchars($multiline, ENT_QUOTES, 'UTF-8') : 'false' !!}"
        data-lines="{!! isset($lines) ? htmlspecialchars(json_enc($lines), ENT_QUOTES, 'UTF-8') : '' !!}"
>
</div>
