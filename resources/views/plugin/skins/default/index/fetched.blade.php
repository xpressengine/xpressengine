<style>
    .plugin-list-fetched .panel > .list-group.list-plugin > li {
        overflow: unset;
    }
</style>

@include($_skin::view('index.listing'), ['installType' => 'fetched'])
