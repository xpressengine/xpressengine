@use('Illuminate\Support\Arr')

<div class="form-group">
    @if ($label = Arr::get($args, 'label'))<label>{!! $label !!}
            @if ($description = Arr::get($args, 'description'))
                <small>{!! $description !!}</small>
            @endif
        </label>@endif
    <div class="__xe_filebox_{{ $seq }} clearfix panel panel-default">
        <div class="panel-body">
            <div class="row">
                <div class="col-md-2 col-sm-3">
                    <span class="btn btn-default btn-sm fileinput-button">
                        @isset($args['file'])
                            <span>{{ xe_trans('xe::modify') }}</span>
                        @else
                            <span>{{ xe_trans('xe::register') }}</span>
                        @endisset
                        <input
                            class="__xe_file_{{ $seq }}"
                            type="file"
                            name="{{ Arr::get($args, 'name', 'filebox') }}"
                        />
                    </span>
                    @isset($args['file'])
                        <label>
                            <span class="btn btn-default btn-sm">
                                <input
                                    type="checkbox"
                                    class="__xe_delete_file_{{ $seq }}"
                                    value="__delete_file__"
                                /> {{ xe_trans('xe::delete') }}
                            </span>
                        </label>
                    @endisset
                </div>
                <div class="col-md-10 col-sm-9 text-right">
                    <div class="__xe_file_info_{{ $seq }}">
                    </div>
                    <div class="__xe_file_preview_{{ $seq }}">
                        @isset($args['value'])
                            {{ Arr::get($args, 'value.filename') }}
                        @elseif(isset($args['file']))
                            {{ $args['file'] }}
                        @endisset
                    </div>
                </div>
            </div>
        </div>
    </div>
    <p class="help-block">{{ Arr::get($args, 'description') }}</p>
</div>

<script>
    jQuery(function ($) {
        const $box = $('.__xe_filebox_{{ $seq }}');
        if ($box.data('xeFileReady')) return;
        const $preview = $box.find('.__xe_file_preview_{{ $seq }}');
        const $info = $box.find('.__xe_file_info_{{ $seq }}');
        const $button = $box.find('.fileinput-button');
        const originalName = $preview.text();
        const $error = $('<span class="text-danger" role="alert">').insertAfter($preview);
        const options = {{ Illuminate\Support\Js::from($args['fileuploadOptions']) }};
        options.acceptFileTypes = new RegExp(options.acceptFileTypes, 'i');
        options.dropZone = $box;
        let pendingFile;

        $box.fileupload(options)
            .on('fileuploadadd', function (_event, data) {
                pendingFile = data.files[0];
                $info.text(pendingFile.name);
                $error.empty();
            })
            .on('fileuploadprocessalways', function (_event, data) {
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
                    $button.find('input[type="file"]').val('');
                    $info.empty();
                    $preview.text(originalName);
                    $error.text(file.error);
                    return;
                }

                $preview.empty();
                if (file.preview) {
                    $preview.append(file.preview);
                }
            });
        $box.data('xeFileReady', true);

        $box.find('.__xe_delete_file_{{ $seq }}').on('change', function () {
            const input = $button.find('input[type="file"]')[0];
            $button.toggleClass('disabled', this.checked);
            input.disabled = this.checked;
            if (this.checked) {
                this.name = input.name;
            } else {
                this.removeAttribute('name');
            }
        });
    });
</script>
