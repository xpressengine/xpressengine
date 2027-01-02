@php
    use App\Facades\XeFrontend;

    /**
     * @var array<string, class-string<\Xpressengine\Widget\Constructs\AbstractWidget>> $widgets
     * @var string $targetId
     * @var array<string, string> $widgetOptions
     * @var string $widgetId
     * @var class-string<\Xpressengine\Widget\Constructs\AbstractWidget> $widgetClass
     */

    XeFrontend::js([
        'assets/core/xe-ui-component/js/xe-page.js',
        'assets/core/uiobject/widget/generator.js',
    ])->load();

    $widgetOptions = ['' => xe_trans('xe::selectWidget')];

    foreach ($widgets as $widgetId => $widgetClass) {
        $widgetOptions[$widgetId] =
            $widgetClass::getComponentInfo('name') .
            ' - ' .
            $widgetClass::getComponentInfo('description');
    }
@endphp

<div
        class="widget-generator"
        id="__xe_widgetList"
        data-target-id="{{ $targetId }}"
>
    <p class="desc-text">
        {{ xe_trans('xe::selectWidgetDescription') }}
    </p>

    <div class="widget-inputs" data-url="{{ route('settings.widget.setup') }}">
        @include('widget.setup', ['widgets' => $widgetOptions])
    </div>

    <button
            type="button"
            class="btn btn-primary __xe_generate_code"
            disabled
    >
        코드생성
    </button>
</div>

<script>
    $(function () {
        const $list = $('#__xe_widgetList');
        const button = $list.find('.__xe_generate_code')[0];
        const form = $list.find('.widget-form')[0];

        new MutationObserver(() => {
            button.disabled = !form.querySelector('#widgetForm [name="@skin-id"]');
        }).observe(form, {
            childList: true,
            subtree: true
        });

        $list.widgetGenerator(
            {},
            /**
             * @param { {
             *     code: string
             * } } data
             */
            function (data) {
                document.getElementById($list[0].dataset.targetId).value = data.code;
            }
        );
    });
</script>
