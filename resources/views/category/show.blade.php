@use('App\Facades\XeFrontend')

@php
    XeFrontend::css([
        '/assets/core/lang/langEditorBox.css',
        '/assets/core/xe-ui-component/xe-ui-component.css',
    ])->load();
    XeFrontend::css('/assets/core/settings/css/admin_menu.css')
        ->before('/assets/core/settings/css/admin.css')
        ->load();
    XeFrontend::js(['/assets/core/lang/langEditorBox.bundle.js'])
        ->appendTo('head')
        ->load();
    XeFrontend::js('/assets/core/common/js/xe.tree.js')->appendTo('body')->load();
    XeFrontend::js('/assets/core/category/Category.js')->appendTo('body')->load();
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
    <h2>{{ xe_trans('xe::category') }}</h2>
@endsection

@section('page_description')
    {{ xe_trans('xe::categoryModifyDescription', ['name' => xe_trans($category->name)]) }}
@endsection

<div id="__xe_category-tree-container" class="panel board-category">
</div>

<script type="text/javascript">
    $(function () {
        Category.init({
            load: {{ Illuminate\Support\Js::from((string) (route('manage.category.edit.item.children', ['id' => $category->id]))) }},
            add: {{ Illuminate\Support\Js::from((string) (route('manage.category.edit.item.store', ['id' => $category->id]))) }},
            modify: {{ Illuminate\Support\Js::from((string) (route('manage.category.edit.item.update', ['id' => $category->id]))) }},
            remove: {{ Illuminate\Support\Js::from((string) (route('manage.category.edit.item.destroy', ['id' => $category->id, 'force' => false]))) }},
            removeAll: {{ Illuminate\Support\Js::from((string) (route('manage.category.edit.item.destroy', ['id' => $category->id, 'force' => true]))) }},
            move: {{ Illuminate\Support\Js::from((string) (route('manage.category.edit.item.move', ['id' => $category->id]))) }}
        });
    });
</script>
