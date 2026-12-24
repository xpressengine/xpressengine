@php
    use Illuminate\Support\Arr;

    /**
     * @var \Xpressengine\Plugin\PluginEntity $plugin
     * @var string $pluginId
     * @var array<string, mixed>|null $author
     * @var mixed $release
     */

    $pluginId = $plugin->getId();
@endphp

<li class="list-group-item off">
    <div class="list-group-item-checkbox">
        <label class="xe-label">
            <input
                    type="checkbox"
                    name="plugin[{{ $pluginId }}][update]"
                    value="1"
            />
            <span class="xe-input-helper"></span>
            <span class="xe-label-text xe-sr-only">
                체크박스
            </span>
        </label>
    </div>
    <div class="left-group">
        <span class="plugin-title">
            {{ $plugin->getTitle() }}
        </span>
        <dl>
            <dt class="sr-only">
                version
            </dt>
            <dd>
                Version {{ $plugin->getVersion() }}
            </dd>
            <dt class="sr-only">
                {{ xe_trans('xe::author') }}
            </dt>
            <dd>By
                @if ($author = Arr::first($plugin->getAuthors()))
                    <a href="{{ Arr::get($author, 'homepage', Arr::get($author, 'email')) }}">
                        {{ $author['name'] }}
                    </a>
                @endif
            </dd>
            <dt class="sr-only">
                {{ xe_trans('xe::installPath') }}
            </dt>
            <dd>
                plugins/{{ $pluginId }}
            </dd>
        </dl>
        <p class="ellipsis">
            {{ $plugin->getDescription() }}
        </p>

        <hr>
        <p>
            {{ xe_trans('xe::updateVersion') }}:
            <select name="plugin[{{ $pluginId }}][version]">
                @foreach (array_reverse($plugin->getVersions()) as $release)
                    <option value="{{ $release->version }}">
                        ver.{{ $release->version }}
                    </option>
                @endforeach
            </select>
        </p>

    </div>
</li>
