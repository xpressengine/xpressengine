@php
    use Illuminate\Support\Js;

    /**
     * @var array<string, mixed> $args
     * @var int $seq
     * @var bool $browser
     *
     * @var array<int, array{
     *     file_id: string,
     *     mime: string,
     *     preview: string
     * }> $files
     *
     * @var array<string, mixed> $options
     */

    $browser = (bool) ($args['browser'] ?? false);
    $files = is_array($args['files'] ?? null) ? $args['files'] : [];

    $options = [
        'elementFileId' => '__xeuio-file-' . $seq,
        'valueTarget' => $args['valueTarget'] ?? null,
        'name' => $args['name'] ?? null,
        'limit' => $args['limit'] ?? null,
        'field' => $args['field'] ?? null,
        'renderMode' => $args['renderMode'] ?? null,
    ];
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
                            @if (filled($args['fileLabel'] ?? null))
                                aria-label="{{ $args['fileLabel'] }}"
                            @endif
                    />
                    <i class="xi-plus"></i>
                    <span class="xeuio-ml__label">
                        추가
                    </span>
                </label>
            </div>
        @endif

        @if (!$browser)
            <div class="xeuio-ml__add-item">
                <button
                        type="button"
                        class="xeuio-ml__button xeuio-ml__add"
                        @if (filled($args['fileLabel'] ?? null))
                            aria-label="{{ $args['fileLabel'] }}"
                        @endif
                >
                    <i class="xi-plus"></i>
                    <span class="xeuio-ml__label">
                        추가
                    </span>
                </button>
            </div>
        @endif

        <ul class="xeuio-ml__preview"></ul>
    </section>
</div>

<script>
    $(function () {
        var $element = $('#__xeuio-{{ $seq }}');

        var options = {{ Js::from($options) }};
        options.files = {{ Js::from($files) }};
        @if($browser)
            options.browser = true;
        @endif
        $element.uioMedialibraryImage(options);
    });
</script>
