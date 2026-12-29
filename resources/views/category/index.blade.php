@php
    use App\Facades\XeFrontend;

    /**
     * @var \Illuminate\Database\Eloquent\Collection<int, \Xpressengine\Category\Models\Category> $categories
     * @var \Xpressengine\Category\Models\Category $category
     */

    XeFrontend::css([
        '/assets/core/lang/langEditorBox.css',
        '/assets/core/xe-ui-component/xe-ui-component.css',
    ])->load();

    XeFrontend::css('/assets/core/settings/css/admin_menu.css')
        ->after('/assets/core/settings/css/admin.css')
        ->load();

    XeFrontend::js(['/assets/core/lang/langEditorBox.bundle.js'])
        ->appendTo('head')
        ->load();

    XeFrontend::js(['/assets/core/common/js/xe.tree.js', '/assets/core/category/Category.js'])
        ->appendTo('body')
        ->load();

    XeFrontend::translation([
        'xe::required',
        'xe::addItem',
        'xe::create',
        'xe::createChild',
        'xe::edit',
        'xe::unknown',
        'xe::word',
        'xe::description',
        'xe::save',
        'xe::delete',
        'xe::close',
        'xe::subCategoryDestroy',
        'xe::confirmDelete',
    ]);
@endphp

@section('page_title')
    <h2>
        {{ xe_trans('xe::categoryManagement') }}
    </h2>
@endsection

<div class="container-fluid container-fluid--part">
    <div class="row">
        <div class="col-sm-12">
            <div class="panel-group">
                <div class="panel">
                    <div class="panel-heading">
                        <div class="pull-left">
                            <h3 class="panel-title">
                                {{ xe_trans('xe::categoryManagement') }}<small>{{ xe_trans('xe::categoryManagementSummary', ['count' => count($categories)]) }}</small>
                            </h3>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th scope="col">{{ xe_trans('xe::categoryName') }}</th>
                                    <th style="width: 10%;" scope="col">
                                        {{ xe_trans('xe::count') }}
                                    </th>
                                    <th style="width: 10%;" scope="col">
                                        {{ xe_trans('xe::management') }}
                                    </th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($categories as $category)
                                    <tr>
                                        <td>{{ $category->name }}</td>
                                        <td>{{ $category->count }}</td>
                                        <td>
                                            <a
                                                    href="{{ route('manage.category.show', $category->id) }}"
                                                    class="btn btn-default"
                                            >
                                                {{ xe_trans('xe::management') }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted" style="padding: 32px 12px">
                                            <span role="status">{{ xe_trans('xe::noRegisteredCategories') }}</span>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
