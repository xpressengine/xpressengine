@use('Illuminate\Support\Arr')

<div class="form-group">
    @if ($label = Arr::get($args, 'label'))
        <label>{!! $label !!}</label>
    @endif
    <div class="__xe_imagebox_{{ $seq }} clearfix list-group-item">

        <div
            class="btn-group"
            role="group"
            aria-label="{{ xe_trans('xe::profileImage') }}"
        >
            <span class="btn btn-default __xe_inputBtn fileinput-button"
                data-change-label="{{ xe_trans('xe::change') }}"
            >
                @if ($path = Arr::get($args, 'value.path', Arr::get($args, 'image')))
                    <span>{{ xe_trans('xe::change') }}</span>
                @else
                    <span>{{ xe_trans('xe::register') }}</span>
                @endif
                <input
                    class="__xe_file_{{ $seq }}"
                    type="file"
                    name="{{ Arr::get($args, 'name', 'image') }}"
                />
            </span>
            <label @class(['btn btn-default', 'disabled' => !$path])>
                <input
                    type="checkbox"
                    class="__xe_delete_file_{{ $seq }}"
                    @disabled(!$path)
                    value="__delete_file__"
                >
                {{ xe_trans('xe::delete') }}
            </label>
        </div>

        <div class="__xe_file_preview_{{ $seq }}" style="padding: 10px 0">
            @if ($path)
                <img
                    class="__thumbnail center-block"
                    src="{{ asset($path) }}"
                    alt="{{ xe_trans('xe::preview') }}"
                    style="max-width: 100%; height:auto;"
                >
            @endif
        </div>
    </div>
    <p class="help-block">{{ Arr::get($args, 'description') }}</p>
</div>

<script>
    jQuery(function ($) {
        const $box = $('.__xe_imagebox_{{ $seq }}');
        if ($box.data('xeImageReady')) return;
        const $preview = $box.find('.__xe_file_preview_{{ $seq }}');
        const $button = $box.find('.__xe_inputBtn');
        const $input = $button.find('input[type="file"]');
        const $delete = $box.find('.__xe_delete_file_{{ $seq }}');
        const $original = $preview.children('img');
        const $caption = $button.children('span');
        const originalCaption = $caption.text();
        const $error = $('<span class="text-danger" role="alert">').insertAfter($preview);
        let pendingFile;

        $box.fileupload({
            fileInput: $input,
            previewMaxWidth: {{ (int) $args['width'] }},
            previewMaxHeight: {{ (int) $args['height'] }},
            previewCrop: false,
            previewCanvas: false,
            autoUpload: false,
            acceptFileTypes: /[./](?:gif|jpe?g|png)$/i,
            maxFileSize: {{ (int) Arr::get($args, 'maxSize', 5000000) }},
            replaceFileInput: false,
            disableImageResize: true,
            imageCrop: false,
            dropZone: $box
        }).on('fileuploadadd', function (_event, data) {
            pendingFile = data.files[0];
            $error.empty();
        }).on('fileuploadprocessalways', function (_event, data) {
            /**
             * @type {File & {
             *     error?: string,
             *     preview?: HTMLElement
             * } }
             */
            const file = data.files[data.index];
            if (file !== pendingFile) return;
            pendingFile = null;
            if (file.error) {
                $input.val('');
                $caption.text(originalCaption);
                $preview.empty().append($original);
                if (!$original.length) {
                    $delete.prop({ checked: false, disabled: true }).trigger('change');
                    $delete.closest('label').addClass('disabled');
                }
                $error.text(file.error);
                return;
            }

            $caption.text($button.attr('data-change-label'));
            $preview.empty();

            if (file.preview) {
                $preview.append($(file.preview).css({
                    margin: '0 auto',
                    display: 'block',
                    'max-width': '100%',
                    height: 'auto'
                }));
            }
            $delete.prop('disabled', false).closest('label').removeClass('disabled');
        });
        $box.data('xeImageReady', true);

        $delete.on('change', function () {
            $button.toggleClass('disabled', this.checked);
            $input.prop('disabled', this.checked);
            if (this.checked) {
                this.name = $input[0].name;
            } else {
                this.removeAttribute('name');
            }
        });
    });
</script>
