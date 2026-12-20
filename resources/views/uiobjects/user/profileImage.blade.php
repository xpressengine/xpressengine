@php
    /**
     * @var array<string, mixed> $args
     */
    /**
     * @var int $seq
     */

    use Illuminate\Support\Arr;
@endphp


<div class="__xe_imagebox_{{ $seq }}">
    <div class="__xe_file_preview_{{ $seq }}">
        <img
                class="__thumbnail"
                alt="{{ xe_trans('xe::profileImage') }}"
                src="{{ $args['image'] }}"
                style="width:{{ $args['width'] }}px; height:{{ $args['height'] }}px;"
        >
    </div>
    <div class="__xe_inputBtn fileinput-button btn-file __xe_imgUploadBox" style="display: none;">
        <input
                class="__xe_file_{{ $seq }}"
                type="file"
                name="{{ Arr::get($args, 'name', 'imagebox') }}"
        />
    </div>
</div>

{{-- blade-formatter-disable --}}<script>
    jQuery(function ($) {
        const $box = $('.__xe_imagebox_{{ $seq }}');
        const $preview = $box.find('.__xe_file_preview_{{ $seq }}');
        $box.fileupload({
            fileInput: $box.find('input[type="file"]'),
            previewMaxWidth: {{ (int) $args['width'] }},
            previewMaxHeight: {{ (int) $args['height'] }},
            previewCrop: true,
            autoUpload: false,
            acceptFileTypes: /[./](?:gif|jpe?g|png)$/i,
            maxFileSize: 5000000, // 5 MB
            replaceFileInput: false,
            disableImageResize: true,
            imageCrop: false,
            dropZone: $box
        }).on('fileuploadadd', function () {
            $preview.empty();
        }).on('fileuploadprocessalways', function (_event, data) {
            /**
             * @type {File & {
             *     error?: string,
             *     preview?: HTMLElement
             * } }
             */
            const file = data.files[data.index];
            if (file.error) {
                $preview.empty().append($('<span class="text-danger">').text(file.error));
            } else if (file.preview) {
                $preview.empty().append(file.preview);
            }
        });
    });
</script>{{-- blade-formatter-enable --}}
