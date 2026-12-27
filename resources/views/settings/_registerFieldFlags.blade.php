@foreach (['use', 'require'] as $flag)
    <td class="text-align--center">
        <label @class([
            'xu-label-checkradio',
            'xu-label-checkradio--disabled' => $fieldName === null || $flag === 'require',
        ])>
            <input
                    type="checkbox"
                    @if ($fieldName !== null)
                        name="{{ $flag }}_{{ $fieldName }}"
                    @endif
                    @checked($enabled)
            />
            <span class="xu-label-checkradio__helper"></span>
        </label>
    </td>
@endforeach
