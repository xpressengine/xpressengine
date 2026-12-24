@php
    $toolClass = $item['class'];
    $toolDescription = $toolClass::getComponentInfo('description');
    $hasToolDescription = filled($toolDescription);
    $toolControlId = $toolControlPrefix . md5((string) $id);
    $toolTitleId = $toolControlId . '-label';
    $toolDescriptionId = $toolControlId . '-description';
@endphp

<li class="list-group-item">
    <div style="display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 12px;">
        <span class="btn handler" aria-hidden="true" style="margin-right: 0;">
            <i class="xi-drag-vertical"></i>
        </span>

        <div style="overflow-wrap: anywhere;">
            <strong id="{{ $toolTitleId }}" class="item-title">
                {{ $toolClass::getComponentInfo('name') }}
            </strong>

            @if ($hasToolDescription)
                <div id="{{ $toolDescriptionId }}" class="text-muted">
                    {{ $toolDescription }}
                </div>
            @endif
        </div>

        <div style="display: flex; align-items: center; gap: 8px;">
            @if ($toolSettingsUri)
                <a href="{{ $toolSettingsUri }}">
                    {{ xe_trans('xe::setup') }}
                </a>
            @endif

            <div class="xe-btn-toggle">
                <label>
                    <input
                            id="{{ $toolControlId }}"
                            type="checkbox"
                            name="tools[]"
                            value="{{ $id }}"
                            aria-labelledby="{{ $toolTitleId }}"
                            @if ($hasToolDescription)
                                aria-describedby="{{ $toolDescriptionId }}"
                            @endif
                            @checked($item['activated'])
                    >
                    <span class="toggle" aria-hidden="true"></span>
                </label>
            </div>
        </div>
    </div>
</li>
