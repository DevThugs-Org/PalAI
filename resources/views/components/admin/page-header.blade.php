@props(['title','purpose'=>null,'links'=>null,'icon'=>null])
@php($links ??= [__('admin.dashboard')=>route('admin.dashboard')])
<div class="page-header">
    @if($links)
        <nav class="crumbs" aria-label="{{ __('admin.breadcrumb') }}"><ol>
            @foreach($links as $label=>$url)<li><a href="{{ $url }}">{{ $label }}</a></li>@endforeach
            <li>{{ $title }}</li>
        </ol></nav>
    @endif
    <div class="row">
        <div>
            <div class="title">@if($icon)<span class="tile large" aria-hidden="true"><x-admin.icon :name="$icon" size="24"/></span>@endif<h1>{{ $title }}</h1>{{ $badge ?? '' }}</div>
            @if(filled($purpose))<p class="muted">{{ $purpose }}</p>@endif
            {{ $slot }}
        </div>
        @isset($action)<div class="actions">{{ $action }}</div>@endisset
    </div>
</div>
