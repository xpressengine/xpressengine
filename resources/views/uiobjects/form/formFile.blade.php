@php
    /**
     * @var array<string, mixed> $args
     */
    /**
     * @var int $seq
     */
    /**
     * @var mixed $label
     */
    /**
     * @var mixed $description
     */
    /**
     * @var mixed $inputName
     */
    /**
     * @var string $inputBaseName
     */
    /**
     * @var bool $hasExistingFile
     */
    /**
     * @var string|null $fileName
     */
    /**
     * @var string|null $previewUrl
     */
    /**
     * @var int $previewWidth
     */
    /**
     * @var int $previewHeight
     */
    /**
     * @var string|null $accept
     */
    /**
     * @var array<array-key, string> $hiddenFileIds
     */
    /**
     * @var string $fileId
     */
    /**
     * @var bool $isAjaxEnabled
     */
    /**
     * @var bool $allowsMultipleFiles
     */
    /**
     * @var string $deleteFileMarker
     */
    /**
     * @var array<string, mixed> $uploadOptions
     */

    use Illuminate\Support\Js;

    $label = $args['label'] ?? null;
    $description = $args['description'] ?? null;
    $inputName = $args['name'];
    $inputBaseName = $args['inputBaseName'];
    $hasExistingFile = (bool) ($args['hasExistingFile'] ?? false);
    $fileName = $args['fileName'] ?? null;
    $previewUrl = $args['previewUrl'] ?? null;
    $previewWidth = (int) ($args['previewWidth'] ?? 420);
    $previewHeight = (int) ($args['previewHeight'] ?? 240);
    $accept = $args['accept'] ?? null;
    $hiddenFileIds = is_array($args['hiddenFileIds'] ?? null) ? $args['hiddenFileIds'] : [];
    $isAjaxEnabled = (bool) ($args['isAjaxEnabled'] ?? false);
    $allowsMultipleFiles = (bool) ($args['allowsMultipleFiles'] ?? false);
    $deleteFileMarker = $args['deleteFileMarker'] ?? '__delete_file__';
    $uploadOptions = $args['fileuploadOptions'] ?? [];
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

    <div class="__xe_file_values_{{ $seq }}">
        @if ($isAjaxEnabled)
            @foreach ($hiddenFileIds as $fileId)
                @if ($fileId !== '')
                    <input
                            type="hidden"
                            name="{{ $inputBaseName }}{{ $allowsMultipleFiles ? '[]' : '' }}"
                            value="{{ $fileId }}"
                    />
                @endif
            @endforeach
        @endif
    </div>

    <div class="xeuio-file __xe_filebox_{{ $seq }}">
        <label
                for="__xe_file_input_{{ $seq }}"
                class="xeuio-file__preview __xe_file_preview_{{ $seq }}"
                style="width: {{ $previewWidth }}px; height: {{ $previewHeight }}px;"
        >
            @if ($previewUrl)
                <img src="{{ $previewUrl }}" alt="{{ $fileName }}" />
            @elseif($hasExistingFile)
                <i class="xi-file-o xeuio-file__preview-icon" aria-hidden="true"></i>
            @else
                <i class="xi-file-upload-o xeuio-file__preview-icon" aria-hidden="true"></i>
                <span class="sr-only">{{ xe_trans('xe::attachFile') }}</span>
            @endif
        </label>

        <div class="xeuio-file__body">
            <div class="xeuio-file__actions">
                <label class="xeuio-file__button xeuio-file__button--primary">
                    <i class="xi-cloud-upload-o" aria-hidden="true"></i>
                    <span>{{ $hasExistingFile ? xe_trans('xe::changeFile') : xe_trans('xe::attachFile') }}</span>
                    <input
                        id="__xe_file_input_{{ $seq }}"
                        class="__xe_file_{{ $seq }}"
                        type="file"
                        @unless ($isAjaxEnabled) name="{{ $inputName }}" @endunless
                        @if ($accept) accept="{{ $accept }}" @endif
                        @if ($allowsMultipleFiles) multiple @endif
                    />
                </label>

                @if ($hasExistingFile)
                    <label
                            class="xeuio-file__button xeuio-file__button--default __xe_delete_button_{{ $seq }}"
                    >
                        <input
                                type="checkbox"
                                class="__xe_delete_file_{{ $seq }}"
                                value="{{ $deleteFileMarker }}"
                        />
                        <i class="xi-trash-o" aria-hidden="true"></i>
                        <span>{{ xe_trans('xe::delete') }}</span>
                    </label>
                @endif
            </div>

            <div class="xeuio-file__name __xe_file_info_{{ $seq }}">{{ $fileName }}
            </div>
            <div class="xeuio-file__error __xe_file_error_{{ $seq }}" role="alert">
            </div>
        </div>
    </div>
</div>

{{-- blade-formatter-disable --}}<script>
    jQuery(function ($) {
        var fileInput = $('.__xe_filebox_{{ $seq }}');
        if (fileInput.data('xeFileReady')) return;
        fileInput.data('xeFileReady', true);
        var preview = $('.__xe_file_preview_{{ $seq }}');
        var fileInfo = $('.__xe_file_info_{{ $seq }}');
        var fileError = $('.__xe_file_error_{{ $seq }}');
        var initialPreview = preview.html();
        var initialFileName = fileInfo.text();
        var options = {{ Js::from($uploadOptions) }};
        var hiddenFieldContainer = $('.__xe_file_values_{{ $seq }}');
        var isAjaxEnabled = {{ Js::from($isAjaxEnabled) }};
        var allowsMultipleFiles = {{ Js::from($allowsMultipleFiles) }};
        var inputBaseName = {{ Js::from($inputBaseName) }};
        var initialHiddenFileIds = {{ Js::from($hiddenFileIds) }};
        var hiddenFileIds = initialHiddenFileIds.slice();
        var objectUrl = null;

        options.acceptFileTypes = new RegExp(options.acceptFileTypes, 'i');
        options.dropZone = fileInput;
        options.fileInput = fileInput.find('input[type=file]');
        var pendingFiles = [];

        var syncHiddenInputs = function () {
            hiddenFieldContainer.empty();

            if (!isAjaxEnabled) {
                return;
            }

            var normalizedFileIds = hiddenFileIds.filter(function (fileId) {
                return fileId !== null && fileId !== '';
            });
            var hiddenInputName = allowsMultipleFiles ? inputBaseName + '[]' : inputBaseName;

            normalizedFileIds.forEach(function (fileId) {
                hiddenFieldContainer.append(
                    $('<input>', {
                        type: 'hidden',
                        name: hiddenInputName,
                        value: fileId,
                    }),
                );
            });
        };

        var revokeObjectUrl = function () {
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = null;
            }
        };

        // load-image가 미리보기를 만들지 못하는 이미지(.ico 등)는 브라우저가 직접 그리게 한다.
        var renderPreview = function (file) {
            revokeObjectUrl();
            preview.empty();

            if (file.preview) {
                preview.append(file.preview);

                return;
            }

            if (/^image\//.test(file.type || '') && window.URL) {
                objectUrl = URL.createObjectURL(file);
                preview.append($('<img>', { src: objectUrl, alt: file.name }));

                return;
            }

            preview.append('<i class="xi-file-o xeuio-file__preview-icon" aria-hidden="true"></i>');
        };

        syncHiddenInputs();

        fileInput.fileupload(options)
            .on('fileuploadadd', function (_event, data) {
                pendingFiles = data.originalFiles || data.files;
                fileError.empty();
            })
            .on('fileuploadprocessalways', function (e, data) {
                var file = data.files[data.index];

                if (file.error) {
                    options.fileInput.val('');
                    revokeObjectUrl();
                    preview.html(initialPreview);
                    fileInfo.text(initialFileName);
                    fileError.text(file.error);

                    return;
                }

                renderPreview(file);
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
                var droppedFiles = allowsMultipleFiles ? data.files : [data.files[0]];

                droppedFiles.forEach(function (file) {
                    transfer.items.add(file);
                });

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

                var uploadedFiles = Array.isArray(data.result) ? data.result : [];
                var uploadedIds = uploadedFiles.filter(function (file) {
                    return file && file.file_id;
                }).map(function (file) { return String(file.file_id); });
                if (!uploadedIds.length) return;
                if (!allowsMultipleFiles) hiddenFileIds.splice(0, hiddenFileIds.length);
                uploadedIds.forEach(function (fileId) { hiddenFileIds.push(fileId); });
                syncHiddenInputs();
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
                $(this).attr('name', inputBaseName);
                revokeObjectUrl();
                preview.html(initialPreview);
                fileInfo.text(initialFileName);
                fileError.empty();
                hiddenFileIds.splice(0, hiddenFileIds.length);
                syncHiddenInputs();

                return;
            }

            file.removeAttr('disabled');
            $(this).removeAttr('name');
            hiddenFileIds.splice(0, hiddenFileIds.length);
            initialHiddenFileIds.forEach(function (fileId) { hiddenFileIds.push(fileId); });
            syncHiddenInputs();
        });
    });
</script>{{-- blade-formatter-enable --}}
