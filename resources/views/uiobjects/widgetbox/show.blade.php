@php
    use Xpressengine\Permission\Instance;
    use App\Facades\XeFrontend;

    /**
     * @var string|null $id
     * @var \Xpressengine\Widget\Models\WidgetBox|null $widgetbox
     * @var \Xpressengine\Widget\Presenters\Contracts\PresenterInterface $presenter
     * @var mixed $link
     * @var \Xpressengine\Permission\Instance $editPermission
     * @var mixed $editLabel
     * @var bool $canCreateWidgetBox
     * @var string|null $editUrl
     */

    $editPermission = new Instance('widgetbox.' . $id);
    $editLabel = $link ?? $widgetbox?->title . ' ' . xe_trans('xe::editWidgetBox');
    $canCreateWidgetBox = auth()->user()?->isAdmin() === true;
    $editUrl = $widgetbox ? route('widgetbox.edit', ['id' => $id], false) : null;
@endphp

<div id="widgetbox-{{ $id }}">
    @if ($widgetbox)
        <div class="widgetbox-content">
            {!! $presenter->render() !!}
        </div>
        @can('edit', $editPermission)
            <hr>
            <div class="widget-control">
                <p>
                    <button
                            class="xe-btn widget-control__btn"
                            type="button"
                    >
                        <i class="xi-xpressengine" style="user-select: auto;"></i>
                        <span class="widget-control__btn-label">
                            {{ $editLabel }}
                        </span>
                    </button>
                    <script>
                        document.currentScript.previousElementSibling.addEventListener('click', function () {
                            const path = {{ Illuminate\Support\Js::from($editUrl) }};
                            const editor = new URL(path, window.location.origin);
                            if (editor.origin !== window.location.origin || editor.pathname !== path) return;
                            window.open(editor.href, 'widgetboxEditor',
                                'directories=no,titlebar=no,toolbar=no,location=no,status=no,menubar=no,scrollbars=no,resizable=no');
                        });
                    </script>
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

            <div class="widget-control">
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
    @php
    XeFrontend::html('widgetbox.preview')->content(
        "
<script>
    window.previewWidgetBox = function (id, html) {
      jQuery(document.getElementById('widgetbox-' + id))
        .find('.widgetbox-content')
        .html(html);
    };
</script>
",
    )->load();
@endphp
@endonce
