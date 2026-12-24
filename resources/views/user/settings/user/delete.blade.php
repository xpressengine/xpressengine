@php
    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\User\Models\User> $users
     * @var \Xpressengine\User\Models\User $user
     */
@endphp

<form action="{{ route('settings.user.destroy') }}" method="post">
    @csrf
    @method('delete')

    @include('common._modalHeader', ['modalTitle' => xe_trans('xe::user').' '.xe_trans('xe::delete')])
    <div class="xe-modal-body">

        {{ xe_trans('xe::confirmDeleteUsers') }}

        <hr>

        <ul>
            @foreach ($users as $user)
                <li>
                    {{ $user->getDisplayName() }}({{ $user->email }})
                    <input
                            type="hidden"
                            name="userId[]"
                            value="{{ $user->id }}"
                    />
                </li>
            @endforeach
        </ul>

    </div>
    @include('common._modalFooter', ['submitLabel' => xe_trans('xe::delete')])
</form>
