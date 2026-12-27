@php
    use Illuminate\Support\Js;
    use App\Facades\XeFrontend;

    /**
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

    XeFrontend::js('/assets/core/common/js/xe.tree.js')
        ->appendTo('body')
        ->load();

    XeFrontend::js('/assets/core/category/Category.js')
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
        {{ xe_trans('xe::category') }}
    </h2>
@endsection

@section('page_description')
    {{ xe_trans('xe::categoryModifyDescription', ['name' => $category->name]) }}
@endsection

<div id="__xe_category-tree-container" class="panel board-category">
</div>

<script type="text/javascript">
    $(function () {
        Category.init({
            defaultLocale: {{ Js::from(xe_trans()->getDefaultLocale()) }},
            load: {{ Js::from((string) route('manage.category.edit.item.children', ['id' => $category->id])) }},
            add: {{ Js::from((string) route('manage.category.edit.item.store', ['id' => $category->id])) }},
            modify: {{ Js::from((string) route('manage.category.edit.item.update', ['id' => $category->id])) }},
            remove: {{ Js::from((string) route('manage.category.edit.item.destroy', [
                'id' => $category->id,
                'force' => false,
            ])) }},
            removeAll: {{ Js::from((string) route('manage.category.edit.item.destroy', [
                'id' => $category->id,
                'force' => true,
            ])) }},
            move: {{ Js::from((string) route('manage.category.edit.item.move', ['id' => $category->id])) }}
        });
    });
</script>
