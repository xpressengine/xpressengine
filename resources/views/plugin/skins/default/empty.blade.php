@php
    /**
     * @var string|null $icon
     * @var string|null $action
     * @var string|null $actionLabel
     * @var string|null $message
     * @var string|null $variant
     */

    $emptyIcon = $icon ?? 'xi-info-o';
    $emptyAction = $action ?? null;
    $emptyActionLabel = $actionLabel ?? null;
    $emptyMessage = $message ?? '';
@endphp

<div
        @class(['section-data-empty', isset($variant) ? e('section-data-empty--'.$variant) : ''])
>
    <div class="section-data-empty__image">
        <i @class([e($emptyIcon)])></i>
    </div>
    <p class="section-data-empty__text">
        {{ $emptyMessage }}
    </p>
    @if ($emptyAction !== null && $emptyActionLabel !== null)
        <a
                href="{{ $emptyAction }}"
                class="xu-button xu-button--primary admin-button--active section-data-empty__action"
        >
            {{ $emptyActionLabel }}
        </a>
    @endif
</div>
