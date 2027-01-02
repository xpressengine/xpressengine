@php
    use Illuminate\Support\Js;
    use Xpressengine\User\Rating;
    use Xpressengine\User\UserHandler;
    use App\Facades\XeFrontend;
    use Illuminate\Support\Facades\Request;
    use Illuminate\Support\Arr;
    use Xpressengine\User\Models\User;

    /**
     * @var \Illuminate\Pagination\LengthAwarePaginator<int, \Xpressengine\User\Models\User>|null $users
     * @var int|null $allUserCount
     * @var array<string, string> $dateErrors
     * @var \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\User\Models\UserGroup> $groups
     * @var int $key
     * @var \Xpressengine\User\Models\UserGroup $group
     * @var array<array-key, array<string, mixed>> $ratings
     * @var array<string, mixed> $rating
     * @var \Xpressengine\Config\ConfigEntity $config
     * @var string $name
     * @var mixed $value
     * @var \Xpressengine\User\Models\User $user
     * @var \Xpressengine\User\Models\UserAccount $account
     * @var \Illuminate\Contracts\Support\Htmlable $pagination
     */

    XeFrontend::js('assets/core/xe-ui-component/js/xe-page.js')->load();

    XeFrontend::js('assets/vendor/jqueryui/jquery-ui.min.js')->load();

    XeFrontend::css('assets/vendor/jqueryui/jquery-ui.min.css')->load();
@endphp

<div class="row">
    <div class="col-sm-12">
        <div class="panel-group">
            <div class="panel">
                <div class="panel-heading">
                    <div class="pull-left">
                        <h3 class="panel-title">
                            {{ xe_trans('xe::userList') }}
                        </h3>
                        @if ($users !== null)
                            ( {{ xe_trans('xe::searchUserCount') }} : {{ $users->total() }} /
                            {{ xe_trans('xe::allUserCount') }} : {{ $allUserCount }} )
                        @endif
                    </div>
                    <div class="pull-right">
                        <a href="{{ route('settings.user.create') }}" class="btn btn-primary">
                            <i class="xi-plus"></i>
                            <span>{{ xe_trans('xe::addNewUser') }}</span>
                        </a>
                    </div>
                </div>

                <div class="panel-heading">

                    <div class="pull-left">
                        <div class="btn-group btn-fillter" role="group">
                            <button
                                    type="button"
                                    class="btn btn-default dropdown-toggle"
                                    data-toggle="dropdown"
                                    aria-expanded="false"
                            >
                                <span class="caret"></span>
                            </button>
                            <ul class="dropdown-menu" role="menu">
                                <li>
                                    <strong>
                                        {{ xe_trans('xe::approve') }}/{{ xe_trans('xe::deny') }}
                                    </strong>
                                </li>
                                <li @class(['active' => !Request::query('status')])>
                                    <a
                                            href="{{ route('settings.user.index', Request::except('status')) }}"
                                    >
                                        {{ xe_trans('xe::all') }}
                                    </a>
                                </li>
                                <li
                                        @class([
                                            'active' => Request::query('status') === User::STATUS_ACTIVATED,
                                        ])
                                >
                                    <a
                                            href="{{ route('settings.user.index', array_merge(Request::all(), ['status' => User::STATUS_ACTIVATED])) }}"
                                    >
                                        {{ xe_trans('xe::permitted') }}
                                    </a>
                                </li>
                                <li @class(['active' => Request::query('status') === User::STATUS_DENIED])>
                                    <a
                                            href="{{ route('settings.user.index', array_merge(Request::all(), ['status' => User::STATUS_DENIED])) }}"
                                    >
                                        {{ xe_trans('xe::rejected') }}
                                    </a>
                                </li>
                                <li
                                        @class([
                                            'active' => Request::query('status') === User::STATUS_PENDING_ADMIN,
                                        ])
                                >
                                    <a
                                            href="{{ route('settings.user.index', array_merge(Request::all(), ['status' => User::STATUS_PENDING_ADMIN])) }}"
                                    >
                                        {{ xe_trans('xe::pending_admin') }}
                                    </a>
                                </li>
                                <li
                                        @class([
                                            'active' => Request::query('status') === User::STATUS_PENDING_EMAIL,
                                        ])
                                >
                                    <a
                                            href="{{ route('settings.user.index', array_merge(Request::all(), ['status' => User::STATUS_PENDING_EMAIL])) }}"
                                    >
                                        {{ xe_trans('xe::pending_email') }}
                                    </a>
                                </li>

                                <li class="divider"></li>

                                <li>
                                    <strong>
                                        {{ xe_trans('xe::group') }}
                                    </strong>
                                </li>
                                <li @class(['active' => !Request::query('group')])>
                                    <a
                                            href="{{ route('settings.user.index', Request::except(['group'])) }}"
                                    >
                                        <span>{{ xe_trans('xe::allGroup') }}</span>
                                    </a>
                                </li>
                                @foreach ($groups as $key => $group)
                                    <li @class(['active' => Request::query('group') === $group->id])>
                                        <a
                                                href="{{ route('settings.user.index', array_merge(Request::all(), ['group' => $group->id])) }}"
                                        >
                                            {{ $group->name }}{{ $group->description ? ' — '.$group->description : '' }} (#{{ $group->id }})
                                        </a>
                                    </li>
                                @endforeach

                                <li>
                                    <strong>
                                        {{ xe_trans('xe::userRating') }}
                                    </strong>
                                </li>
                                <li @class(['active' => !Request::query('rating')])>
                                    <a
                                            href="{{ route('settings.user.index', Request::except(['rating'])) }}"
                                    >
                                        <span>{{ xe_trans('xe::allRating') }}</span>
                                    </a>
                                </li>
                                @foreach ($ratings as $rating)
                                    <li @class(['active' => Request::query('rating') === $rating['value']])>
                                        <a
                                                href="{{ route('settings.user.index', array_merge(Request::all(), ['rating' => $rating['value']])) }}"
                                        >
                                            {{ $rating['text'] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-default __xe_remove">
                                {{ xe_trans('xe::deleteSelected') }}
                            </button>
                        </div>
                    </div>
                    <div class="pull-right">
                        <div class="input-group search-group">
                            <form
                                    method="GET"
                                    action="{{ route('settings.user.index') }}"
                                    accept-charset="UTF-8"
                                    role="form"
                                    id="_search-form"
                                    class="form-inline"
                            >
                                <div class="form-group">
                                    <div class="input-group-btn">
                                        <button
                                                type="button"
                                                class="btn btn-default dropdown-toggle"
                                                data-toggle="dropdown"
                                                aria-expanded="false"
                                        >
                                            <span class="__xe_selectedKeyfield">
                                                @if (Request::query('keyfield') === 'display_name')
                                                    {{ xe_trans($config->get('display_name_caption')) }}
                                                @elseif (Request::query('keyfield') === 'login_id')
                                                    {{ xe_trans('xe::id') }}
                                                @elseif (Request::query('keyfield') === 'email')
                                                    {{ xe_trans('xe::email') }}
                                                @else
                                                    {{ xe_trans('xe::select') }}
                                                @endif
                                            </span>
                                            <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu" role="menu">
                                            <li>
                                                <a
                                                        href="#"
                                                        class="__xe_selectKeyfield"
                                                        data-value="display_name"
                                                >
                                                    {{ xe_trans($config->get('display_name_caption')) }}
                                                </a>
                                            </li>
                                            <li>
                                                <a
                                                        href="#"
                                                        class="__xe_selectKeyfield"
                                                        data-value="login_id"
                                                >
                                                    {{ xe_trans('xe::id') }}
                                                </a>
                                            </li>
                                            <li>
                                                <a
                                                        href="#"
                                                        class="__xe_selectKeyfield"
                                                        data-value="email"
                                                >
                                                    {{ xe_trans('xe::email') }}
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="search-input-group">
                                        <input
                                                type="text"
                                                name="keyword"
                                                class="form-control"
                                                aria-label="Text input with dropdown button"
                                                placeholder="{{ xe_trans('xe::enterKeyword') }}"
                                                value="{{ Request::query('keyword') }}"
                                        />
                                        <button type="submit" class="btn-link">
                                            <i class="xi-search"></i>
                                            <span
                                                    class="sr-only"
                                            >
                                                {{ xe_trans('xe::search') }}
                                            </span>
                                        </button>
                                    </div>
                                </div>

                                <div class="form-group input-group-btn">
                                    <div class="input-group">
                                        <span
                                                class="input-group-addon"
                                        >
                                            {{ xe_trans('xe::signUpDate') }}
                                        </span>
                                        <input
                                                type="text"
                                                id="startDatePicker"
                                                name="startDate"
                                                class="form-control"
                                                value="{{ is_string(Request::query('startDate')) ? Request::query('startDate') : '' }}"
                                                @isset($dateErrors['startDate']) aria-invalid="true" aria-describedby="startDate-error" @endisset
                                                placeholder="{{ xe_trans('xe::enterStartDate') }}"
                                        >
                                        <input
                                                type="text"
                                                id="endDatePicker"
                                                name="endDate"
                                                class="form-control"
                                                value="{{ is_string(Request::query('endDate')) ? Request::query('endDate') : '' }}"
                                                @isset($dateErrors['endDate']) aria-invalid="true" aria-describedby="endDate-error" @endisset
                                                placeholder="{{ xe_trans('xe::enterEndDate') }}"
                                        />
                                    </div>
                                </div>
                                @foreach (Request::except(['keyfield', 'keyword', 'page', 'startDate', 'endDate']) as $name => $value)
                                    <input
                                            type="hidden"
                                            name="{{ $name }}"
                                            value="{{ $value }}"
                                    />
                                @endforeach
                                <input
                                        type="hidden"
                                        class="__xe_keyfield"
                                        name="keyfield"
                                        value="{{ Request::query('keyfield') }}"
                                />
                            </form>
                        </div>
                    </div>
                </div>
                @if ($dateErrors)
                    <div class="alert alert-danger" role="alert">
                        @foreach ($dateErrors as $field => $message)
                            <div id="{{ $field }}-error">{{ $message }}</div>
                        @endforeach
                    </div>
                @else
                <div>
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th scope="col">
                                    <input type="checkbox" class="__xe_check-all">
                                </th>

                                @if ($config->get('use_display_name') === true || app(UserHandler::class)->isUseLoginId() === true)
                                    <th scope="col">
                                        @if ($config->get('use_display_name') === true)
                                            {{ xe_trans($config->get('display_name_caption')) }}
                                        @else
                                            {{ xe_trans('xe::id') }}
                                        @endif
                                    </th>
                                @endif

                                <th scope="col" class="text-center">
                                    {{ xe_trans('xe::account') }}</th>
                                <th scope="col">{{ xe_trans('xe::email') }}</th>
                                <th scope="col">{{ xe_trans('xe::signUpDate') }}</th>
                                <th scope="col">{{ xe_trans('xe::latestLogin') }}</th>
                                <th scope="col">{{ xe_trans('xe::userGroup') }}</th>
                                <th scope="col">{{ xe_trans('xe::status') }}</th>
                                <th scope="col">{{ xe_trans('xe::management') }}</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($users as $user)
                                <tr>
                                    <td>
                                        <input
                                                name="userId[]"
                                                class="__xe_checkbox"
                                                type="checkbox"
                                                value="{{ $user->getId() }}"
                                                @disabled($user->rating === Rating::SUPER)
                                        >
                                    </td>

                                    @if ($config->get('use_display_name') === true || app(UserHandler::class)->isUseLoginId() === true)
                                        <td>
                                            <img
                                                    data-toggle="xe-page-toggle-menu"
                                                    data-url="{{ route('toggleMenuPage') }}"
                                                    data-data='{!! json_encode(['id' => $user->getId(), 'type' => 'user']) !!}'
                                                    src="{{ $user->getProfileImage() }}"
                                                    width="30"
                                                    height="30"
                                                    alt="{{ xe_trans('xe::profileImage') }}"
                                                    class="user-profile"
                                            >
                                            <span>
                                                <a
                                                        href="#"
                                                        data-toggle="xe-page-toggle-menu"
                                                        data-url="{{ route('toggleMenuPage') }}"
                                                        data-data='{!! json_encode(['id' => $user->getId(), 'type' => 'user']) !!}'
                                                        data-text="{{ $user->getDisplayName() }}"
                                                >
                                                    {{ $user->getDisplayName() }}
                                                </a>
                                            </span>
                                        </td>
                                    @endif

                                    <td class="text-center">
                                        @forelse ($user->accounts as $account)
                                            <span
                                                    data-toggle="tooltip"
                                                    class="badge black"
                                                    title="{{ $account->provider }}"
                                            >
                                                {{ $account->provider }}
                                            </span>
                                        @empty
                                            <span
                                                    data-toggle="tooltip"
                                                    class="badge black"
                                                    title="기본"
                                            >xe</span>
                                        @endforelse
                                    </td>
                                    <td>{{ data_get($user, 'email', xe_trans('xe::empty')) }}</td>
                                    <td>{{ $user->created_at?->format('y-m-d') ?? '-' }}
                                    </td>
                                    <td>{{ $user->login_at?->format('y-m-d') ?? '-' }}
                                    </td>
                                    <td>
                                        @if ($user->groups !== null)
                                            {{ implode(', ', Arr::pluck($user->groups, 'name')) }}
                                        @endif
                                    </td>
                                    <td>
                                        @if ($user->status === User::STATUS_ACTIVATED)
                                            <label
                                                    class="label label-green"
                                            >
                                                {{ xe_trans('xe::permitted') }}
                                            </label>
                                        @elseif ($user->status === User::STATUS_PENDING_ADMIN || $user->status === User::STATUS_PENDING_EMAIL)
                                            <label
                                                    class="label label-blue"
                                            >
                                                {{ xe_trans('xe::pending') }}
                                            </label>
                                        @else
                                            <label
                                                    class="label label-danger"
                                            >
                                                {{ xe_trans('xe::rejected') }}
                                            </label>
                                        @endif
                                    </td>
                                    <td>
                                        <a
                                                href="{{ route('settings.user.edit', ['id' => $user->getId()]) }}"
                                                class="btn btn-default"
                                        >
                                            {{ xe_trans('xe::management') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($pagination = $users->render())
                    <div class="panel-footer">
                        <div class="pull-left">
                            <nav>
                                {!! $pagination !!}
                            </nav>
                        </div>
                    </div>
                @endif
                @endif
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(function () {
        $("#startDatePicker").datepicker({
            dateFormat: "yy-mm-dd",
            maxDate: 0,
        });

        $("#endDatePicker").datepicker({
            dateFormat: "yy-mm-dd",
        });

        $("#startDatePicker").on('change', function () {
            const start = $(this).datepicker('getDate');
            if (start && $.datepicker.formatDate('yy-mm-dd', start) === this.value) {
                setEndDatePickerMinDate(start);
                setEndDatePickerSetDate(start);
            }

            $(this).closest('form').submit();
        });

        $("#endDatePicker").on('change', function () {
            $(this).closest('form').submit();
        });

        if (!$('#_search-form [aria-invalid="true"]').length && $('#startDatePicker').val()) {
            setEndDatePickerMinDate($('#startDatePicker').datepicker('getDate'));
        }
    });

    function setEndDatePickerSetDate(newDate) {
        newDate.setMonth(newDate.getMonth() + 1);
        $("#endDatePicker").datepicker("setDate", newDate);
    }

    function setEndDatePickerMinDate(minDate) {
        $("#endDatePicker").datepicker('option', {minDate: minDate});
    }

    window.UserList = (function() {
        let self;

        return {
            init: function() {
                self = this;

                $(function () {
                    self.cache();
                    self.bindEvents();
                });

                return this;
            },
            cache: function() {
                self.$selectKeyfield = $('.__xe_selectKeyfield');
                self.$selectedKeyfield = $('.__xe_selectedKeyfield');
                self.$keyfield = $('.__xe_keyfield');
                self.$checkAll = $('.__xe_check-all');
                self.$remove = $('.__xe_remove');
                self.$tooltip = $('[data-toggle=tooltip]');
                self.$dropdownToggle = $('.dropdown-toggle');
            },
            bindEvents: function() {
                //tooltip;
                self.$tooltip.tooltip();

                //dropdown toggle
                self.$dropdownToggle.dropdown();

                self.$selectKeyfield.on('click', self.selectKeyfield);
                self.$checkAll.on('change', self.checkAll);
                self.$remove.on('click', self.remove);
            },
            selectKeyfield: function (event) {
                event.preventDefault();

                const $option = $(this);
                const value = $option.attr('data-value');
                const label = $option.text();

                self.$selectedKeyfield.text(label);
                self.$keyfield.val(value);
            },

            checkAll: function () {
                $('input.__xe_checkbox:enabled').prop('checked', this.checked);
            },

            remove: function () {
                const $checked = $('input.__xe_checkbox:checked');

                if (!$checked.length) {
                    return false;
                }

                const userIds = $checked
                    .map(function () {
                        return this.value;
                    })
                    .get()
                    .join();

                const options = {
                    'data' : {
                        'userIds': userIds
                    }
                };

                XE.pageModal({{ Js::from((string) route('settings.user.delete')) }}, options);
            }
        }
    })().init();
</script>
