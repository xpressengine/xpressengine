@php
    /**
     * @var string|null $icon
     */
    /**
     * @var string|null $action
     */
    /**
     * @var string|null $actionLabel
     */
    /**
     * @var string|null $message
     */
    /**
     * @var string|null $variant
     */

    /**
     * @var string $emptyIcon
     */
    $emptyIcon = isset($icon) ? $icon : 'xi-info-o';
    /**
     * @var string|null $emptyAction
     */
    $emptyAction = isset($action) ? $action : null;
    /**
     * @var string|null $emptyActionLabel
     */
    $emptyActionLabel = isset($actionLabel) ? $actionLabel : null;

    /**
     * @var string $emptyMessage
     */
    $emptyMessage = isset($message) ? $message : '';
@endphp
<div class="section-data-empty {{ isset($variant) ? 'section-data-empty--' . $variant : '' }}">
    <div class="section-data-empty__image">
        <i class="{{ $emptyIcon }}"></i>
    </div>
    <p class="section-data-empty__text">
        {{ $emptyMessage }}
    </p>
    @if ($emptyAction !== null && $emptyActionLabel !== null)
        <a href="{{ $emptyAction }}"
            class="xu-button xu-button--primary admin-button--active section-data-empty__action"
        >
            {{ $emptyActionLabel }}
        </a>
    @endif
</div>
