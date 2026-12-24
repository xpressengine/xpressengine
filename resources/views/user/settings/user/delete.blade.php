@php
    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\User\Models\User> $users
     * @var \Xpressengine\User\Models\User $user
     */
@endphp

<form action="{{ route('settings.user.destroy') }}" method="post">
    @csrf
    @method('delete')

    <div class="xe-modal-header">
        <button
                type="button"
                class="btn-close"
                data-dismiss="xe-modal"
                aria-label="{{ xe_trans('xe::close') }}"
        >
            <i class="xi-close" aria-hidden="true"></i>
        </button>
        <strong class="xe-modal-title">
            {{ xe_trans('xe::user') }}
            {{ xe_trans('xe::delete') }}
        </strong>
    </div>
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
    <div class="xe-modal-footer">
        <button
                type="button"
                class="xe-btn xe-btn-secondary"
                data-dismiss="xe-modal"
        >
            {{ xe_trans('xe::cancel') }}
        </button>

        <button type="submit" class="xe-btn xe-btn-primary">
            {{ xe_trans('xe::delete') }}
        </button>
    </div>
</form>
