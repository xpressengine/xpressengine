@php
    use Illuminate\Support\Js;

    /**
     * @var array<string, mixed> $args
     * @var int $seq
     * @var mixed $label
     * @var mixed $description
     * @var mixed $inputName
     * @var string|null $previewImagePath
     * @var bool $hasExistingImage
     * @var string|null $hiddenFileId
     * @var bool $isAjaxEnabled
     * @var bool $keepsValue
     * @var string|null $uploadUrl
     * @var string $deleteFileMarker
     * @var int $previewWidth
     * @var int $previewHeight
     * @var int $maxFileSize
     */

    $label = $args['label'] ?? null;
    $description = $args['description'] ?? null;
    $inputName = $args['name'];
    $previewImagePath = $args['imagePath'] ?? null;
    $hasExistingImage = (bool) ($args['hasExistingImage'] ?? false);
    $hiddenFileId = $args['hiddenFileId'] ?? null;
    $isAjaxEnabled = (bool) ($args['isAjaxEnabled'] ?? false);
    $keepsValue = (bool) ($args['keepsValue'] ?? false);
    $uploadUrl = $args['uploadUrl'] ?? null;
    $deleteFileMarker = $args['deleteFileMarker'] ?? '__delete_file__';
    $previewWidth = (int) ($args['previewWidth'] ?? 80);
    $previewHeight = (int) ($args['previewHeight'] ?? 80);
    $maxFileSize = $args['maxSize'] ?? 5000000;
@endphp

<div class="form-group">
    @if ($label)
        <label>
            {!! $label !!}
        </label>
        @if ($description)
            <small>
                {!! $description !!}
            </small>
        @endif
    @endif

    <div @class(['__xe_image_values_'.e($seq)])>
        @if (($isAjaxEnabled || $keepsValue) && $hiddenFileId !== null && $hiddenFileId !== '')
            <input
                    type="hidden"
                    name="{{ $inputName }}"
                    value="{{ $hiddenFileId }}"
            />
        @endif
    </div>

    @if ($args['classic'] ?? false)
        <div class="__xe_imagebox_{{ $seq }} clearfix list-group-item">
            <div class="btn-group" role="group" aria-label="{{ xe_trans('xe::image') }}" style="display: inline-flex">
                <label class="btn btn-default fileinput-button" style="position: relative; overflow: hidden; display: flex; align-items: center; justify-content: center; min-width: 68px">
                    {{ xe_trans($hasExistingImage ? 'xe::change' : 'xe::register') }}
                    <input
                            class="__xe_file_{{ $seq }}"
                            type="file"
                            @unless ($isAjaxEnabled)
                                name="{{ $inputName }}"
                            @endunless
                            accept="image/gif,image/jpeg,image/png"
                            style="position: absolute; inset: 0; width: 100%; opacity: 0; cursor: pointer"
                    />
                </label>
                <label class="btn btn-default __xe_delete_button_{{ $seq }} @if (!$hasExistingImage) disabled @endif"
                       style="display: flex; align-items: center; justify-content: center; min-width: 68px; gap: 4px">
                    <input type="checkbox" class="__xe_delete_file_{{ $seq }}"
                           value="{{ $deleteFileMarker }}" style="margin: 0" @disabled(!$hasExistingImage)>
                    {{ xe_trans('xe::delete') }}
                </label>
            </div>
            <div class="__xe_file_preview_{{ $seq }} text-center" style="padding: 10px 0">
                @if ($previewImagePath)
                    <img class="img-responsive center-block" src="{{ asset($previewImagePath) }}" alt="">
                @endif
            </div>
            <div class="__xe_file_info_{{ $seq }} text-muted"></div>
            <div class="__xe_file_error_{{ $seq }} text-danger" role="alert"></div>
        </div>
    @else
    <div @class(['xeuio-file __xe_imagebox_'.e($seq)])>
        <label
                for="__xe_image_input_{{ $seq }}"
                @class(['xeuio-file__preview __xe_file_preview_'.e($seq)])
                @style(['width: '.e($previewWidth).'px', 'height: '.e($previewHeight).'px'])
        >
            @if ($previewImagePath)
                <img src="{{ asset($previewImagePath) }}" alt=""/>
            @else
                <i
                        class="xi-file-image-o xeuio-file__preview-icon"
                        aria-hidden="true"
                ></i>

                <span class="sr-only">
                    {{ xe_trans('xe::attachFile') }}
                </span>
            @endif
        </label>

        <div class="xeuio-file__body">
            <div class="xeuio-file__actions">
                <label class="xeuio-file__button xeuio-file__button--primary">
                    <i class="xi-cloud-upload-o" aria-hidden="true"></i>

                    <span>
                        {{ $hasExistingImage ? xe_trans('xe::changeFile') : xe_trans('xe::attachFile') }}
                    </span>

                    <input
                            id="__xe_image_input_{{ $seq }}"
                            @class(['__xe_file_'.e($seq)])
                            type="file"
                            @unless ($isAjaxEnabled)
                                name="{{ $inputName }}"
                            @endunless
                            accept="image/gif,image/jpeg,image/png"
                    />
                </label>

                @if ($hasExistingImage)
                    <label
                            @class(['xeuio-file__button xeuio-file__button--default __xe_delete_button_'.e($seq)])
                    >
                        <input
                                type="checkbox"
                                @class(['__xe_delete_file_'.e($seq)])
                                value="{{ $deleteFileMarker }}"
                        />
                        <i class="xi-trash-o" aria-hidden="true"></i>
                        <span>
                            {{ xe_trans('xe::delete') }}
                        </span>
                    </label>
                @endif
            </div>

            <div @class(['xeuio-file__name __xe_file_info_'.e($seq)])></div>
            <div @class(['xeuio-file__error __xe_file_error_'.e($seq)]) role="alert">
            </div>
        </div>
    </div>
    @endif
</div>

<script>
    "use strict";
    jQuery(function ($) {
        var fileInput = $('.__xe_imagebox_{{ $seq }}');
        if (fileInput.data('xeImageReady')) return;
        fileInput.data('xeImageReady', true);
        var preview = $('.__xe_file_preview_{{ $seq }}');
        var fileInfo = $('.__xe_file_info_{{ $seq }}');
        var fileError = $('.__xe_file_error_{{ $seq }}');
        var initialPreview = preview.html();
        var hiddenFieldContainer = $('.__xe_image_values_{{ $seq }}');
        var isAjaxEnabled = {{ Js::from($isAjaxEnabled) }};
        var keepsValue = {{ Js::from($keepsValue) }};
        var inputName = {{ Js::from($inputName) }};
        var uploadUrl = {{ Js::from($uploadUrl) }};
        var initialHiddenFileId = {{ Js::from($hiddenFileId) }};
        var hiddenFileId = initialHiddenFileId;
        var pendingFile;

        var syncHiddenInput = function () {
            hiddenFieldContainer.empty();

            if ((!isAjaxEnabled && !keepsValue) || !hiddenFileId) {
                return;
            }

            hiddenFieldContainer.append(
                $('<input>', {
                    type: 'hidden',
                    name: inputName,
                    value: hiddenFileId,
                }),
            );
        };

        var restorePreview = function () {
            preview.html(initialPreview);
            fileInfo.empty();
        };

        syncHiddenInput();

        var fileUploadOptions = {
            fileInput: $('.__xe_file_{{ $seq }}'),
            previewMaxWidth: {{ $previewWidth }},
            previewMaxHeight: {{ $previewHeight }},
            previewCrop: false,
            previewCanvas: false,
            autoUpload: isAjaxEnabled,
            acceptFileTypes: /(\.|\/)(gif|jpe?g|png)$/i,
            maxFileSize: {{ $maxFileSize }},
            replaceFileInput: false,
            disableImageResize: true,
            imageCrop: false,
            dropZone: fileInput,
        };

        if (isAjaxEnabled) {
            fileUploadOptions.url = uploadUrl;
            fileUploadOptions.paramName = 'file';
        }

        fileInput.fileupload(fileUploadOptions)
            .on('fileuploadadd', function (_event, data) {
                pendingFile = data.files[0];
                fileError.empty();
            })
            .on('fileuploadprocessalways', function (e, data) {
                var file = data.files[data.index];

                if (file.error) {
                    fileUploadOptions.fileInput.val('');
                    hiddenFileId = initialHiddenFileId;
                    syncHiddenInput();
                    restorePreview();
                    fileError.text(file.error);

                    return;
                }

                if (!isAjaxEnabled) {
                    hiddenFileId = null;
                    syncHiddenInput();
                }
                if (file.preview) {
                    preview.empty().append(file.preview);
                }

                fileInfo.text(file.name);
            })
            .on('fileuploaddrop', function (e, data) {
                fileInput.removeClass('is-dragover');

                if (isAjaxEnabled) {
                    return;
                }

                var input = $('.__xe_file_{{ $seq }}');

                if (input.prop('disabled') || !data.files.length || typeof DataTransfer === 'undefined') {
                    return false;
                }

                var transfer = new DataTransfer();
                transfer.items.add(data.files[0]);

                input[0].files = transfer.files;
                input.trigger('change');

                return false;
            })
            .on('fileuploaddragover', function () {
                fileInput.addClass('is-dragover');
            })
            .on('dragleave drop', function () {
                fileInput.removeClass('is-dragover');
            })
            .on('fileuploaddone', function (e, data) {
                if (!isAjaxEnabled) {
                    return;
                }

                var uploadedFile = data.result && data.result[0] ? data.result[0] : null;
                var uploadedFileId = uploadedFile ? uploadedFile.file_id : null;

                if (!uploadedFileId) {
                    return;
                }

                hiddenFileId = String(uploadedFileId);
                syncHiddenInput();
            })
            .on('fileuploadfail', function (_event, data) {
                fileError.text(data.errorThrown || data.textStatus);
            });

        $('input.__xe_delete_file_{{ $seq }}').change(function () {
            var file = $('.__xe_file_{{ $seq }}');

            fileInput.toggleClass('is-deleting', this.checked);
            $('.__xe_delete_button_{{ $seq }}').toggleClass('is-active', this.checked);

            if (this.checked) {
                file.val('').attr('disabled', 'disabled');
                $(this).attr('name', inputName);
                restorePreview();
                fileError.empty();
                hiddenFileId = null;
                syncHiddenInput();

                return;
            }

            file.removeAttr('disabled');
            $(this).removeAttr('name');
            hiddenFileId = initialHiddenFileId;
            syncHiddenInput();
        });
    });
</script>
