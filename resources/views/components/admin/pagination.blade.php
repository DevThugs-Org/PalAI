@if($paginator->hasPages())
<nav class="row" aria-label="{{ __('admin.pages') }}">
<span>@if($paginator->previousPageUrl())<x-admin.button size="sm" rel="prev" icon="left" :href="$paginator->previousPageUrl()">{{ __('admin.previous') }}</x-admin.button>@endif</span>
<span class="muted">{{ __('admin.page',['n'=>$paginator->currentPage(),'total'=>$paginator->lastPage()]) }}</span>
<span>@if($paginator->nextPageUrl())<x-admin.button size="sm" rel="next" :href="$paginator->nextPageUrl()">{{ __('admin.next') }}</x-admin.button>@endif</span>
</nav>
@endif
