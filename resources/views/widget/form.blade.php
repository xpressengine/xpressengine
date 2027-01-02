@php
    /**
     * @var string $widget
     * @var mixed $title
     * @var mixed $activate
     *
     * @var array<string, string|array{
     *     text: string,
     *     value: string,
     *     checked: bool,
     *     selected: bool
     * }> $localeSelectOptions
     *
     * @var mixed $widgetForm
     * @var \Xpressengine\Skin\SkinEntity|null $skin
     * @var mixed $skinForm
     */
@endphp

<p>
    {{ xe_trans('xe::widgetSettings') }}
</p>
<hr>
<form
        id="widgetForm"
        action="{{ route('settings.widget.generate') }}"
        method="post"
>
    <input
            type="hidden"
            name="@id"
            value="{{ $widget }}"
    />

    {{ uio('formText', ['name' => '@title', 'value' => $title ?? '', 'label' => xe_trans('xe::widgetTitle'), 'class' => '__xe_widget-title']) }}

    {{ uio('formSelect', [
        'name' => '@activate',
        'label' => xe_trans('xe::visibleOption'),
        'value' => isset($activate) && $activate === 'activate' ? 'activate' : 'deactivate',
        'options' => [
            'activate' => [
                'text' => xe_trans('xe::visible'),
                'value' => 'activate',
            ],
            'deactivate' => [
                'text' => xe_trans('xe::hidden'),
                'value' => 'deactivate',
            ],
        ],
    ]) }}

    {{ uio('formSelect', [
        'name' => '@locale',
        'label' => '다국어',
        'options' => $localeSelectOptions,
        'description' => '하나 이상을 선택하지 않은 경우엔 모든 다국어 환경에서 출력됩니다.',
    ]) }}

    {!! $widgetForm !!}

    <div class="widget-skin-settings">
        @include('widget.skin-settings')
    </div>

</form>
