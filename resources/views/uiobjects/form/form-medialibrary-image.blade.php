@use('Illuminate\Support\Arr')

@php
    $browser = Arr::get($args, 'browser', false);
@endphp

<div class="xe-form-group">
    <section
        class="xeuio-medialibrary xeuio-medialibrary--image __xeuio-medialibrary-image"
        id="__xeuio-{{ $seq }}"
        data-uio-seq="{{ $seq }}"
    >
        @if ($browser)
            <div class="xeuio-ml__add-item">
                <label class="xeuio-ml__button xeuio-ml__add">
                    <input
                        id="__xeuio-file-{{ $seq }}"
                        type="file"
                        class="xe-hidden"
                        name="file"
                        multiple
                    />
                    <i class="xi-plus"></i>
                    <span class="xeuio-ml__label">추가</span>
                </label>
            </div>
        @else
            <div class="xeuio-ml__add-item">
                <button type="button" class="xeuio-ml__button xeuio-ml__add">
                    <i class="xi-plus"></i>
                    <span class="xeuio-ml__label">추가</span>
                </button>
            </div>
        @endif
        <ul class="xeuio-ml__preview"></ul>
    </section>
</div>

<script defer>
    $(function () {
        const $element = $('#__xeuio-{{ $seq }}')
        const options = {
            elementFileId: "__xeuio-file-{{ $seq }}",
            valueTarget: 'file_id',
            name: {{ Illuminate\Support\Js::from((string) (Arr::get($args, 'name', 'image[]'))) }}, // field name
            limit: {{ Illuminate\Support\Js::from((string) (Arr::get($args, 'limit', 0))) }},
            @if ($files = Arr::get($args, 'files')) files: {{ Illuminate\Support\Js::from($files) }}, @endif
                @if ($field = Arr::get($args, 'field')) field: {{ Illuminate\Support\Js::from((string) ($field)) }}, @endif
                @if ($renderMode = Arr::get($args, 'renderMode')) renderMode: {{ Illuminate\Support\Js::from((string) ($renderMode)) }}, @endif
                @if ($browser) browser: true, @endif
        }
        $element.uioMedialibraryImage(options)
    })
</script>
