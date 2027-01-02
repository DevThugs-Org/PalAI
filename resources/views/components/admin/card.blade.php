@props(['title'=>null,'description'=>null,'icon'=>null])
<section {{ $attributes->class('card') }}>
    @if($title !== null)
        <header>@if($icon)<h2 class="card-title"><span class="tile" aria-hidden="true"><x-admin.icon :name="$icon"/></span>{{ $title }}</h2>@else<h2>{{ $title }}</h2>@endif{{ $actions ?? '' }}</header>
    @endif
    @if($description)<p class="muted">{{ $description }}</p>@endif
    {{ $slot }}
</section>
