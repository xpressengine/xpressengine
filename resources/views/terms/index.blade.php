@php
    /**
     * @var \Xpressengine\User\Models\Term $term
     */
@endphp

{{-- prettier-ignore-start --}}
<style>
    .term-content-container {margin:20px 0;}
    .term-content-container .title {}
    .term-content-container .content {padding:20px; background:#eee; border:1px solid #ccc;}
</style>
{{-- prettier-ignore-end --}}
<div class="container terms " data-term-id="{{ $term->id }}">
    <div class="term-content-container">
        <h2 class="title">
            {{ xe_trans($term->title) }}
        </h2>
        <hr />
        <div class="content">
            {!! xe_trans($term->content) !!}
        </div>
    </div>
</div>
