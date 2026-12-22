@php
    /**
     * @var string|null $id
     */
    /**
     * @var \Xpressengine\Widget\Models\WidgetBox|null $widgetbox
     */
    /**
     * @var \Xpressengine\Widget\Presenters\Contracts\PresenterInterface $presenter
     */
    /**
     * @var mixed $link
     */
    /**
     * @var \Xpressengine\Permission\Instance $editPermission
     */
    /**
     * @var mixed $editLabel
     */
    /**
     * @var bool $canCreateWidgetBox
     */
    /**
     * @var string|null $editUrl
     */

    use Xpressengine\Permission\Instance;
    use App\Facades\XeFrontend;

    $editPermission = new Instance('widgetbox.' . $id);
    $editLabel = $link ?? $widgetbox?->title . ' ' . xe_trans('xe::editWidgetBox');
    $canCreateWidgetBox = auth()->user()?->isAdmin() === true;
    $editUrl = $widgetbox ? route('widgetbox.edit', ['id' => $id]) : null;
@endphp

<div id="widgetbox-{{ $id }}">
    @if ($widgetbox)
        <div class="widgetbox-content">
            {!! $presenter->render() !!}
        </div>
        @can('edit', $editPermission)
            <hr>
            <div class="widget-controll">
                <p>
                    <button
                            class="xe-btn widget-controll__btn"
                            type="button"
                            data-widgetbox-editor="{{ $editUrl }}"
                            data-edit-url="{{ $editUrl }}"
                            data-window-features="directories=no,titlebar=no,toolbar=no,location=no,status=no,menubar=no,scrollbars=no,resizable=no"
                    >
                        <i class="xi-xpressengine" style="user-select: auto;"></i>
                        <span class="widget-controll__btn-label">{{ $editLabel }}</span>
                    </button>
                </p>
            </div>
        @endcan
    @else
        @if ($canCreateWidgetBox)
            @php
                XeFrontend::js([
                    'assets/core/xe-ui-component/js/xe-page.js',
                    'assets/core/xe-ui-component/js/xe-form.js',
                ])->load();
            @endphp

            <div class="widget-controll">
                <p>{{ xe_trans('xe::notFoundWidgetBox', ['id' => $id]) }} <a
                        href="#"
                        data-url="{{ route('widgetbox.create', ['id' => $id]) }}"
                        data-toggle="xe-page-modal"
                    >{{ xe_trans('xe::createNow') }}</a></p>
            </div>
        @endif
    @endif
</div>

@once('widgetbox-preview-script')
    {{-- blade-formatter-disable --}}@php
    XeFrontend::html('widgetbox.preview')->content(
        "
<script>
jQuery(document).off('click.xeWidgetbox', '[data-widgetbox-editor]').on('click.xeWidgetbox', '[data-widgetbox-editor]', function () {
    window.open(this.dataset.editUrl, 'widgetboxEditor', this.dataset.windowFeatures);
});
window.previewWidgetBox = function (id, html) {
    jQuery(document.getElementById('widgetbox-' + id)).find('.widgetbox-content').html(html);
};
</script>
",
    )->load();
@endphp{{-- blade-formatter-enable --}}
@endonce
