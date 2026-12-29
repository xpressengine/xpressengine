@php
    $currentStatus = request()->query('status');
    $statusTabs = [
        '' => 'xe::all',
        'activated' => 'xe::active',
        'deactivated' => 'xe::inactive',
    ];
@endphp

<div class="admin-tab-info">
    <ul class="admin-tab-info-list __status_list" role="tablist">
        @foreach ($statusTabs as $status => $label)
            @php
                $selected = $status === ($currentStatus ?? '');
            @endphp

            <li @class(['on' => $selected]) role="presentation">
                <a
                        href="#"
                        class="admin-tab-info-list__link"
                        role="tab"
                        aria-selected="{{ $selected ? 'true' : 'false' }}"
                        data-type="sale_type"
                        @if ($status !== '')
                            data-value="{{ $status }}"
                        @endif
                >
                    {{ xe_trans($label) }}
                </a>
            </li>
        @endforeach
    </ul>
</div>
