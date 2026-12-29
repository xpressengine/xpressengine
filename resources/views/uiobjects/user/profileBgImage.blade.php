@php
    use Illuminate\Support\Arr;

    /**
     * @var array<string, mixed> $args
     * @var int $seq
     */

@endphp

<div @class(['__xe_imagebox_'.e($seq)])>
    <div
            class="__xe_inputBtn fileinput-button btn_file __xe_imgUploadBox"
            style="display: none;"
    >
        <strong>
            {{ xe_trans('xe::update') }}
        </strong>

        <input
                @class(['__xe_file_'.e($seq)])
                type="file"
                name="{{ Arr::get($args, 'name', 'imagebox') }}"
        />
    </div>
</div>

<script>
    jQuery(function ($) {
        const $box = $('.__xe_imagebox_{{ $seq }}');
        const $preview = $('<div role="alert">').appendTo($box);

        $box
            .fileupload({
                fileInput: $box.find('input[type="file"]'),
                previewMaxWidth: {{ (int) $args['width'] }},
                previewMaxHeight: {{ (int) $args['height'] }},
                previewCrop: false,
                autoUpload: false,
                acceptFileTypes: /[./](?:gif|jpe?g|png)$/i,
                maxFileSize: 5000000, // 5 MB
                replaceFileInput: false,
                disableImageResize: true,
                imageCrop: false,
                dropZone: $box
            })
            .on('fileuploadadd', function () {
                $preview.empty();
            })
            .on('fileuploadprocessalways', function (_event, data) {
                /**
                 * @type {File & {
                 *     error?: string,
                 *     preview?: HTMLCanvasElement
                 * } }
                 */
                const file = data.files[data.index];

                if (file.error) {
                    $preview
                        .empty()
                        .append($('<span class="text-danger">').text(file.error));
                } else if (file.preview) {
                    const url = file.preview.toDataURL();

                    $('.__xe_profilePage').css('background-image', 'url(' + url + ')');
                }
            });
    });
</script>
